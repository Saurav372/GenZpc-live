<?php

namespace App\Jobs;

use App\Commerce;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use Throwable;

class ExportStore implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 70;

    public function __construct(public int $id) {}

    public function handle(): void
    {
        $run = DB::table('data_runs')->find($this->id);
        if (! $run || $run->status !== 'queued') {
            return;
        }
        $user = DB::table('users')->find($run->user_id);
        if (! $user->admin || ($run->type === 'full' && $user->role !== 'owner')) {
            throw new \RuntimeException('Access withdrawn');
        }
        $disk = Storage::disk('local');
        $disk->makeDirectory('exports');
        $name = 'exports/'.Str::uuid().'.zip';
        $tables = ['variants', 'orders', 'order_lines', 'transactions', 'promotions', 'bundles', 'reviews', 'shipments', 'stock_events', 'cancellations', 'drafts', 'ticket_events', 'variant_revisions'];
        if ($run->type === 'full') {
            $tables = array_merge($tables, ['users', 'requests', 'preferences', 'rule_history', 'journal', 'payment_attempts']);
        }
        try {
            DB::transaction(function () use ($disk, $name, $tables, $user) {
                $zip = new PharData($disk->path($name));
                $manifest = ['generated' => now()->toIso8601String(), 'files' => []];
                foreach ($tables as $table) {
                    $columns = array_values(array_diff(DB::getSchemaBuilder()->getColumnListing($table), ['password', 'remember_token', 'mfa_secret', 'last_step', 'recovery_hash', 'share', 'subscription', 'bag', 'token']));
                    $stream = fopen('php://temp', 'w+b');
                    fputcsv($stream, $columns, ',', '"', '');
                    $count = 0;
                    foreach (DB::table($table)->select($columns)->cursor() as $row) {
                        $fields = array_map(fn ($value) => is_string($value) && preg_match('/^[\s]*[=+@-]/', $value) ? "'".$value : $value, array_values((array) $row));
                        fputcsv($stream, $fields, ',', '"', '');
                        $count++;
                    }
                    rewind($stream);
                    $csv = stream_get_contents($stream);
                    fclose($stream);
                    $zip["$table.csv"] = $csv;
                    $manifest['files']["$table.csv"] = ['rows' => $count, 'sha256' => hash('sha256', $csv)];
                }
                $zip['manifest.json'] = json_encode($manifest, JSON_PRETTY_PRINT);
                unset($zip);
                DB::table('data_runs')->where('id', $this->id)->update(['file' => $name, 'status' => 'ready', 'expires' => now()->addHour(), 'updated_at' => now()]);
                Commerce::log('Export ready', "Run $this->id");
                Commerce::mail($user->email, 'GENZPC export ready', 'Sign in to download your private archive within one hour.');
            });
        } catch (Throwable $e) {
            $disk->delete($name);
            Commerce::log('Export attempt failed', "Run $this->id");
            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        $run = DB::table('data_runs')->find($this->id);
        DB::table('data_runs')->where('id', $this->id)->update(['status' => 'failed', 'updated_at' => now()]);
        Commerce::mail(DB::table('users')->where('id',$run->user_id)->value('email'), 'GENZPC export failed', 'Review the data operations history.');
    }
}
