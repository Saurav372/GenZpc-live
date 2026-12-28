<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_needs_proof_approval_and_reverification(): void
    {
        Storage::fake('local');
        $u = User::factory()->create(['password' => 'a long password', 'mobile' => '9234567891', 'mobile_verified_at' => now()]);
        $this->actingAs($u)->post('/account/recovery', ['password' => 'a long password', 'method' => 'code'])->assertSessionHasNoErrors();
        $secret = str(session('notice'))->afterLast(' ')->toString();
        $this->post('/logout');
        $data = ['email' => $u->email, 'replacement' => 'replacement@example.test', 'method' => 'manual', 'proof' => $secret];
        $this->post('/recover', ['proof' => 'incorrect'] + $data);
        $this->assertDatabaseCount('recoveries', 0);
        $this->post('/recover', $data);
        $this->post('/recover', $data);
        $this->assertDatabaseCount('recoveries', 1);
        $id = DB::table('recoveries')->value('id');
        $this->post('/recover', ['method' => 'finish', 'email' => $u->email]);
        Storage::disk('local')->assertMissing("recovery-finish-$u->id.txt");
        $admin = User::factory()->create(['role' => 'admin', 'admin' => true, 'password' => 'admin-password']);
        $this->actingAs($admin)->withSession(['staff_verified' => $admin->id])->get('/admin?tab=Recovery')->assertOk();
        $this->post("/admin/recovery/$id", ['password' => 'admin-password', 'decision' => 'approved'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/recover', ['method' => 'finish', 'email' => $u->email])->assertSessionHasNoErrors();
        $otp = Storage::disk('local')->get("recovery-finish-$u->id.txt");
        $this->post('/recover/complete', ['purpose' => 'finish', 'otp' => $otp, 'password' => 'a new password', 'password_confirmation' => 'a new password'])->assertRedirect('/account')->assertSessionHasNoErrors();
        $this->assertSame('replacement@example.test', $u->fresh()->email);
        $this->assertNull($u->fresh()->mobile_verified_at);
        $this->assertTrue(Hash::check('a new password', $u->fresh()->password));
    }
}
