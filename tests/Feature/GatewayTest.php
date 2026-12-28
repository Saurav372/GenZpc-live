<?php

namespace Tests\Feature;

use App\Commerce;
use App\Gateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.payu.key' => 'merchant', 'services.payu.salt' => 'sandbox']);
        $u = User::factory()->create(['mobile' => '9876543210', 'mobile_verified_at' => now()]);
        $this->actingAs($u)->postJson('/shopping', ['version' => 0, 'cart' => [['id' => 1, 'qty' => 1]], 'wish' => [], 'rigs' => []])->assertOk();
    }

    private function startPayment(): array
    {
        $this->post('/checkout', ['mode' => 'pickup', 'accept' => 1, 'digest' => hash('sha256', json_encode(Commerce::plan('pickup')))])->assertSessionHasNoErrors();
        $o = DB::table('orders')->first();
        $this->post('/payu/'.$o->id)->assertOk()->assertSee('test.payu.in');
        $a = DB::table('payment_attempts')->first();
        $d = Gateway::payload($o, $a);
        Http::fake(['test.payu.in/*' => Http::response(['transaction_details' => [$a->txnid => ['txnid' => $a->txnid, 'amt' => $d['amount'], 'mihpayid' => 'provider001', 'status' => 'success', 'unmappedstatus' => 'captured']]])]);
        $hash = hash('sha512', implode('|', ['sandbox', 'success', ...array_fill(0, 10, ''), $d['email'], $d['firstname'], $d['productinfo'], $d['amount'], $d['txnid'], 'merchant']));

        return ['txnid' => $a->txnid, 'hash' => $hash, 'status' => 'success'];
    }

    public function test_callback_verification_and_replay(): void
    {
        $data = $this->startPayment();
        $this->post('/payu/callback', ['hash' => str_repeat('a', 128)] + $data)->assertForbidden();
        $this->post('/payu/callback', $data)->assertRedirect('/account');
        $this->post('/payu/callback', $data)->assertRedirect('/account');
        Http::assertSentCount(1);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('orders', ['paid' => 639900, 'status' => 'Processing']);
    }

    public function test_late_payment(): void
    {
        $data = $this->startPayment();
        $this->travel(20)->minutes();
        Commerce::expire();
        DB::table('variants')->where('id', 1)->update(['stock' => 0]);
        $this->post('/payu/callback', $data)->assertRedirect('/account');
        $this->assertDatabaseHas('orders', ['status' => 'Awaiting stock', 'paid' => 639900]);
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 0]);
        DB::table('variants')->where('id', 1)->update(['stock' => 1]);
        Commerce::restock(1);
        $this->assertDatabaseHas('orders', ['status' => 'Processing']);
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 1]);
    }

    public function test_delivery_uses_package_rate(): void
    {
        config(['services.shiprocket' => ['user' => 'test', 'password' => 'example', 'pin' => '110019']]);
        Http::fake(['*/auth/login' => Http::response(['token' => 'example']), '*/courier/serviceability/*' => Http::response(['data' => ['available_courier_companies' => [['etd' => '10 Jan', 'rate' => 9999]]]])]);
        DB::table('preferences')->insert(['name' => 'freight_rules', 'value' => json_encode([['class' => 'STANDARD', 'prefix' => '11', 'rate' => 100, 'handling' => 10, 'insurance' => 10, 'max_kg' => 10, 'divisor' => 5000, 'gst' => 18]])]);
        DB::table('variants')->where('id', 1)->update(['parcel' => json_encode(['class' => 'STANDARD', 'length' => 50, 'width' => 20, 'height' => 20, 'kg' => 1])]);
        $g = Commerce::plan('delivery', null, false, '110001')[0];
        $this->assertEquals(4, $g['freight'][0]['kg']);
        $this->assertSame(12000, $g['shipping']);
        $this->assertNull(Commerce::plan('delivery', null, false, '400001')[0]['shipping']);
    }

    public function test_mobile_provider(): void
    {
        config(['services.whatsapp' => ['version' => 'v25.0', 'phone' => '123', 'token' => 'test', 'template' => 'login', 'language' => 'en_US']]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'example']]])]);
        Gateway::deliverCode('mobile', '9876543210', '123456', 'test');
        Http::assertSent(fn ($r) => $r['to'] === '919876543210' && $r['template']['components'][0]['parameters'][0]['text'] === '123456');
    }
}
