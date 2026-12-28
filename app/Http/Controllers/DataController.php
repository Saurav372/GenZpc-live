<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Jobs\ExportStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OTPHP\TOTP;

class DataController extends Controller
{
    public function export(Request $r)
    {
        $r->validate(['type' => 'required|in:full,business', 'password' => 'required|current_password', 'code' => 'required|digits:6']);
        $u = $r->user();
        abort_unless($u->role === 'owner' || ($u->role === 'admin' && $r->type === 'business'), 403);
        Commerce::check($u->mfa_secret && TOTP::createFromSecret($u->mfa_secret)->verify($r->code), 'Confirm the current authenticator code.');
        DB::transaction(function () use ($u, $r) {
            DB::table('shop')->lockForUpdate()->first();
            $step = intdiv(time(), 30);
            Commerce::check(DB::table('users')->where('id', $u->id)->where(fn ($q) => $q->whereNull('last_step')->orWhere('last_step', '<', $step))->update(['last_step' => $step]) === 1, 'Wait for a fresh code.');
            $runs = DB::table('data_runs')->whereIn('type', ['full', 'business']);
            Commerce::check(! (clone $runs)->where('status', 'queued')->exists() && $runs->where('created_at', '>', now()->subDay())->count() < 2, 'Only one concurrent export and two per 24 hours are allowed.');
            $id = DB::table('data_runs')->insertGetId(['type' => $r->type, 'user_id' => $u->id, 'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]);
            Commerce::log('Private export requested', "Run $id");
            Commerce::mail($u->email, 'GENZPC export requested', 'A private data export was requested from your account.');
            ExportStore::dispatch($id)->afterCommit();
        });

        return back()->with('notice', 'Export queued. Refresh the history for its status.');
    }

    public function download(int $id)
    {
        $row = DB::table('data_runs')->where(['user_id' => auth()->id(), 'status' => 'ready'])->where('expires', '>', now())->find($id);
        abort_unless($row && ($row->type === 'business' || auth()->user()->role === 'owner'), 404);
        Commerce::log('Downloaded archive', "Run $id");

        return Storage::disk('local')->download($row->file, "GENZPC-$id.zip", ['Cache-Control' => 'private, no-store']);
    }

    public function preview(Request $r)
    {
        $r->validate(['rows' => 'required|array|list|min:1|max:1000', 'rows.*' => 'array:sku,price,stock,manufacturer,part_number,revision', 'rows.*.sku' => 'nullable|string|max:80', 'rows.*.manufacturer' => 'nullable|string|max:100', 'rows.*.part_number' => 'nullable|string|max:150', 'rows.*.revision' => 'nullable|string|max:80', 'rows.*.price' => 'nullable|numeric|min:1|max:20000000|decimal:0,2', 'rows.*.stock' => 'nullable|integer|min:0|max:1000000']);
        $changes = [];
        $seen = [];
        $variants = DB::table('variants')->get()->keyBy('sku');
        foreach ($r->rows as $index => $row) {
            $number = $index + 2;
            if (filled($row['sku'] ?? null)) {
                $v = $variants->get($row['sku']);
                Commerce::check((bool) $v, "Unknown SKU on row $number");
            } else {
                Commerce::check(filled($row['manufacturer'] ?? null) && filled($row['part_number'] ?? null), "Missing identifiers on row $number");
                $matches = $variants->filter(fn ($item) => $item->manufacturer === $row['manufacturer'] && $item->part_number === $row['part_number'] && (! filled($row['revision'] ?? null) || $item->revision === $row['revision']));
                Commerce::check($matches->count() === 1, "Ambiguous or unknown part on row $number");
                $v = $matches->first();
            }
            Commerce::check(! isset($seen[$v->id]), "Duplicate item on row $number");
            $seen[$v->id] = true;
            $stock = $row['stock'] ?? $v->stock;
            $price = isset($row['price']) ? (int) round($row['price'] * 100) : $v->price;
            Commerce::check($stock >= $v->reserved && $price <= $v->regular, 'Check reservations and regular price for '.$v->sku);
            if ($stock != $v->stock || $price != $v->price) {
                $changes[] = ['id' => $v->id, 'sku' => $v->sku, 'version' => $v->version, 'before' => ['stock' => $v->stock, 'price' => $v->price], 'after' => ['stock' => (int) $stock, 'price' => $price]];
            }
        }
        Commerce::check(count($changes) > 0, 'No changes found.');
        $id = DB::table('data_runs')->insertGetId(['type' => 'import', 'user_id' => auth()->id(), 'status' => 'preview', 'changes' => json_encode($changes), 'expires' => now()->addMinutes(30), 'created_at' => now(), 'updated_at' => now()]);

        return ['id' => $id];
    }

    public function apply(Request $r, int $id)
    {
        $rollback = $r->input('action') === 'rollback';
        DB::transaction(function () use ($rollback, $id) {
            $run = DB::table('data_runs')->where(['type' => 'import', 'status' => $rollback ? 'applied' : 'preview'])->lockForUpdate()->find($id);
            abort_unless($run && ($rollback || now()->lt($run->expires)), 409);
            foreach (collect(json_decode($run->changes, true))->sortBy('id') as $change) {
                $v = DB::table('variants')->lockForUpdate()->find($change['id']);
                $patch = $change[$rollback ? 'before' : 'after'];
                $prior = $change[$rollback ? 'after' : 'before'];
                Commerce::check($v->version === $change['version'] + (int) $rollback && $v->stock === $prior['stock'] && $v->price === $prior['price'] && $v->reserved <= $patch['stock'], 'Newer changes or reservations block this run: '.$v->sku);
                DB::table('variants')->where('id', $v->id)->update($patch + ['version' => $v->version + 1, 'updated_at' => now()]);
                Commerce::movement($v, "Spreadsheet run $id");
                Commerce::restock($v->id);
            }
            DB::table('data_runs')->where('id', $id)->update(['status' => $rollback ? 'reverted' : 'applied', 'updated_at' => now()]);
            Commerce::log($rollback ? 'Reverted spreadsheet' : 'Applied spreadsheet',"Run $id");
        });

        return back()->with('notice','Update committed.');
    }
}
