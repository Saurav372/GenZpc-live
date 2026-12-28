<?php

namespace Tests\Feature;

use App\Jobs\ExportStore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_version_guards(): void
    {
        $u = User::factory()->create(['admin' => true, 'role' => 'owner']);
        $this->actingAs($u)->withSession(['staff_verified' => $u->id])->get('/admin?tab=Data')->assertOk();
        $id = $this->postJson('/admin/data/preview', ['rows' => [['sku' => 'DEMO-1001', 'price' => 50000, 'stock' => 9]]])->assertOk()->json('id');
        $this->assertDatabaseHas('variants', ['id' => 1, 'stock' => 10]);
        $this->post("/admin/data/apply/$id", ['action' => 'apply'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('variants', ['id' => 1, 'stock' => 9, 'price' => 5000000]);
        DB::table('variants')->where('id', 1)->increment('version');
        $this->postJson("/admin/data/apply/$id", ['action' => 'rollback'])->assertUnprocessable();
        $this->assertDatabaseCount('stock_events', 1);
    }

    public function test_matching_and_rollback(): void
    {
        $u = User::factory()->create(['admin' => true, 'role' => 'owner']);
        $this->actingAs($u)->withSession(['staff_verified' => $u->id]);
        DB::table('variants')->whereIn('id', [1, 2])->update(['manufacturer' => 'Fixture', 'part_number' => 'A1']);
        DB::table('variants')->where('id', 1)->update(['revision' => 'R']);
        $row = ['manufacturer' => 'Fixture', 'part_number' => 'A1', 'stock' => 8];
        $this->postJson('/admin/data/preview', ['rows' => [$row]])->assertUnprocessable();
        $id = $this->postJson('/admin/data/preview', ['rows' => [$row + ['revision' => 'R']]])->assertOk()->json('id');
        $this->post("/admin/data/apply/$id", ['action' => 'apply'])->assertSessionHasNoErrors();
        $this->post("/admin/data/apply/$id", ['action' => 'rollback'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('variants', ['id' => 1, 'stock' => 10, 'version' => 3]);
    }

    public function test_archive_excludes_secrets(): void
    {
        Storage::fake('local');
        $u = User::factory()->create(['admin' => true, 'role' => 'owner']);
        $id = DB::table('data_runs')->insertGetId(['type' => 'full', 'user_id' => $u->id, 'status' => 'queued', 'created_at' => now()]);
        (new ExportStore($id))->handle();
        $run = DB::table('data_runs')->find($id);
        $zip = new \PharData(Storage::disk('local')->path($run->file));
        $this->assertStringNotContainsString('password', $zip['users.csv']->getContent());
        $this->assertStringNotContainsString('mfa_secret', $zip['users.csv']->getContent());
        $this->assertTrue(isset($zip['manifest.json']));
        $this->assertFalse(isset($zip['sessions.csv']));
    }
}
