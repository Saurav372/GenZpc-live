<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TransferStore extends Command
{
    protected $signature = 'shop:import-sqlite {source}';

    protected $description = 'Import a GENZPC SQLite snapshot into a freshly migrated MariaDB database';

    public function handle(): int
    {
        $path = realpath($this->argument('source'));
        if (! $path || config('database.default') !== 'mariadb' || DB::table('users')->exists() || DB::table('orders')->exists() || DB::table('shop')->where('revision', '>', 0)->exists()) {
            $this->error('Requires a snapshot and a fresh MariaDB destination.');

            return 1;
        }
        config(['database.connections.snapshot' => array_replace(config('database.connections.sqlite'), ['database' => $path, 'url' => null])]);
        $source = DB::connection('snapshot');
        $tables = ['users', 'password_reset_tokens', 'sessions', 'shop', 'variants', 'requests', 'promotions', 'orders', 'order_lines', 'transactions', 'journal', 'reviews', 'preferences', 'messages', 'jobs', 'job_batches', 'failed_jobs', 'bundles', 'rule_history', 'shipments', 'payment_attempts', 'recoveries', 'data_runs', 'stock_events', 'cancellations', 'drafts', 'ticket_events', 'variant_revisions'];
        DB::transaction(function () use ($source, $tables) {
            foreach ($tables as $name) {
                if (! $source->getSchemaBuilder()->hasTable($name)) {
                    continue;
                }
                $keys = $source->getSchemaBuilder()->getColumnListing($name);
                $rows = $source->table($name)->get();
                if (in_array($name, ['variants', 'shop'])) {
                    if (DB::table($name)->count() > 19 || DB::table('variants')->where('version', '>', 1)->exists()) {
                        throw new \RuntimeException('Destination already modified');
                    }
                    DB::table($name)->delete();
                }
                foreach ($rows->chunk(100) as $chunk) {
                    DB::table($name)->insert($chunk->map(fn ($row) => (array) $row)->all());
                }
                $canonical = function ($records) use ($keys) {
                    return $records->map(function ($row) use ($keys) {
                        $values = [];
                        foreach ($keys as $k) {
                            $v = $row->$k;
                            $values[] = $v === null ? null : ($k === 'gst' ? number_format($v, 2, '.', '') : (string) $v);
                        }

                        return hash('sha256', serialize($values));
                    })->sort()->values()->all();
                };
                if ($canonical($rows) !== $canonical(DB::table($name)->get())) {
                    throw new \RuntimeException("Verification failed for $name");
                }
                $this->line("$name verified: ".count($rows));
            }
        });

        return 0;
    }
}
