<?php

namespace App\Console\Commands;

use App\Commerce;
use App\Shop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportCatalogue extends Command
{
    protected $signature = 'shop:import-catalogue {source=storage/app/private/genzpc-import.json} {--keep-demo : Keep existing DEMO-* placeholder variants}';

    protected $description = 'Import or update sanitized hardware variants into the GENZPC catalogue';

    public function handle(): int
    {
        $argument = (string) $this->argument('source');
        $path = is_file($argument) ? $argument : base_path($argument);
        if (! is_file($path)) {
            $this->error("Import file not found: {$argument}");

            return 1;
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (! is_array($items) || count($items) === 0) {
            $this->error('Import file must contain a non-empty JSON array of variants.');

            return 1;
        }

        foreach ($items as $index => $item) {
            if (empty($item['sku']) || empty($item['name']) || ! in_array($item['category'] ?? '', Shop::CATEGORIES, true)) {
                $this->error("Invalid variant at index {$index}.");

                return 1;
            }
        }

        $inserted = 0;
        $updated = 0;
        $removedDemo = 0;
        $now = now();

        DB::transaction(function () use ($items, $now, &$inserted, &$updated, &$removedDemo): void {
            if (! $this->option('keep-demo')) {
                $demos = DB::table('variants')->where('sku', 'like', 'DEMO-%')->get(['id', 'reserved']);
                foreach ($demos as $demo) {
                    $referenced = $demo->reserved > 0
                        || DB::table('order_lines')->where('variant_id', $demo->id)->exists()
                        || DB::table('stock_events')->where('variant_id', $demo->id)->exists()
                        || DB::table('variant_revisions')->where('variant_id', $demo->id)->exists();
                    if ($referenced) {
                        DB::table('variants')->where('id', $demo->id)->update(['published' => false, 'updated_at' => $now]);
                    } else {
                        DB::table('variants')->where('id', $demo->id)->delete();
                        $removedDemo++;
                    }
                }
            }

            $existing = DB::table('variants')->get(['id', 'sku', 'reserved', 'version', 'data'])->keyBy('sku');
            $batch = [];

            foreach ($items as $item) {
                $sku = (string) $item['sku'];
                $verifiedAt = ! empty($item['verified']) ? $now : null;
                $parcel = isset($item['parcel']) ? json_encode($item['parcel'], JSON_UNESCAPED_UNICODE) : null;
                $meta = $item['data'];
                $meta['categoryId'] = array_search($item['category'], Shop::CATEGORIES, true) + 1;

                if ($current = $existing->get($sku)) {
                    $currentData = json_decode($current->data ?? '{}', true) ?: [];
                    if (isset($currentData['product'])) {
                        $meta['product'] = $currentData['product'];
                    }
                    $stock = max((int) $current->reserved, (int) $item['stock']);
                    DB::table('variants')->where('id', $current->id)->update([
                        'name' => $item['name'],
                        'brand' => $item['brand'],
                        'category' => $item['category'],
                        'manufacturer' => $item['manufacturer'] ?? $item['brand'],
                        'part_number' => $item['part_number'] ?? null,
                        'model' => $item['model'] ?? null,
                        'price' => (int) $item['price'],
                        'regular' => (int) $item['regular'],
                        'mrp' => isset($item['mrp']) ? (int) $item['mrp'] : null,
                        'stock' => $stock,
                        'threshold' => (int) ($item['threshold'] ?? 3),
                        'cap' => (int) ($item['cap'] ?? 10),
                        'gst' => $item['gst'] ?? 18,
                        'hsn' => $item['hsn'] ?? null,
                        'published' => (bool) ($item['published'] ?? true),
                        'spec_verified_at' => $verifiedAt,
                        'parcel' => $parcel,
                        'data' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                        'version' => (int) $current->version + 1,
                        'updated_at' => $now,
                    ]);
                    $updated++;
                } else {
                    $batch[] = [
                        'sku' => $sku,
                        'name' => $item['name'],
                        'brand' => $item['brand'],
                        'category' => $item['category'],
                        'manufacturer' => $item['manufacturer'] ?? $item['brand'],
                        'part_number' => $item['part_number'] ?? null,
                        'model' => $item['model'] ?? null,
                        'price' => (int) $item['price'],
                        'regular' => (int) $item['regular'],
                        'mrp' => isset($item['mrp']) ? (int) $item['mrp'] : null,
                        'stock' => (int) $item['stock'],
                        'reserved' => 0,
                        'threshold' => (int) ($item['threshold'] ?? 3),
                        'cap' => (int) ($item['cap'] ?? 10),
                        'gst' => $item['gst'] ?? 18,
                        'hsn' => $item['hsn'] ?? null,
                        'published' => (bool) ($item['published'] ?? true),
                        'spec_verified_at' => $verifiedAt,
                        'parcel' => $parcel,
                        'data' => json_encode($meta, JSON_UNESCAPED_UNICODE),
                        'version' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (count($batch) >= 200) {
                        DB::table('variants')->insert($batch);
                        $inserted += count($batch);
                        $batch = [];
                    }
                }
            }

            if (count($batch) > 0) {
                DB::table('variants')->insert($batch);
                $inserted += count($batch);
            }

            Commerce::log('Catalogue imported', 'Variants', [
                'inserted' => $inserted,
                'updated' => $updated,
                'removed_demo' => $removedDemo,
            ]);
        });

        $this->info("Catalogue import complete: {$inserted} inserted, {$updated} updated, {$removedDemo} demo items removed.");

        return 0;
    }
}
