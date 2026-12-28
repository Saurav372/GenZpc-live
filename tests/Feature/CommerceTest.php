<?php

namespace Tests\Feature;

use App\Commerce;
use App\Models\User;
use App\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommerceTest extends TestCase
{
    use RefreshDatabase;

    private function user(bool $admin = false): User
    {
        $user = User::factory()->create(['admin' => $admin, 'role' => $admin ? 'owner' : 'customer', 'mobile' => '9'.fake()->unique()->numerify('#########'), 'mobile_verified_at' => now()]);
        if ($admin) {
            $this->withSession(['staff_verified' => $user->id]);
        }

return $user;
    }

    private function cart(User $u, int $qty = 1, array $rigs = []): void
    {
        $this->actingAs($u)->postJson('/shopping', ['cart' => [['id' => 1, 'qty' => $qty]], 'wish' => [], 'rigs' => $rigs, 'version' => 0])->assertOk();
    }

    private function order(string $mode = 'pickup'): array
    {
        return ['address' => 'Test street', 'pin' => '110019', 'mode' => $mode, 'digest' => hash('sha256', json_encode(Commerce::plan($mode))), 'accept' => 1];
    }

    public function test_admin_sections_and_products(): void
    {
        $this->actingAs($this->user(true));
        foreach (['Orders', 'Products', 'Inventory', 'Customers', 'Quotes', 'Inbox', 'Reviews', 'Payments', 'Outbox', 'Audit', 'Settings'] as $tab) {
            $this->get("/admin?tab=$tab&edit=1")->assertOk();
        }
        $v = DB::table('variants')->first();
        $data = ['id' => 1, 'version' => 1, 'sku' => $v->sku, 'name' => 'Updated graphics', 'category' => $v->category, 'brand' => 'Test', 'manufacturer' => 'Test', 'stock' => 12, 'threshold' => 2, 'cap' => 2, 'price' => 1000, 'regular' => 1100, 'gst' => 18, 'description' => 'Example', 'specs' => '{}', 'published' => 'on'];
        $this->post('/admin/save', $data)->assertSessionHasNoErrors();
        $this->assertSame(100000, Shop::catalog()['items'][0]['price']);
        $this->postJson('/admin/save', $data)->assertUnprocessable();
        $this->get('/')->assertSee('Updated graphics');
    }

    public function test_checkout_pickup_and_reviews(): void
    {
        $u = $this->user();
        $a = $this->user(true);
        $this->cart($u);
        $this->get('/checkout')->assertOk()->assertSee('Place local test order');
        $data = $this->order();
        $this->post('/checkout', $data)->assertSessionHasNoErrors()->assertRedirect('/account');
        $this->postJson('/checkout', $data)->assertUnprocessable();
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 1]);
        $this->get('/account')->assertOk()->assertSee('Awaiting payment');
        $this->postJson('/reviews/1', ['rating' => 5, 'body' => 'Good'])->assertForbidden();
        $this->post('/orders/'.DB::table('orders')->value('id'), ['action' => 'Simulate payment'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['paid' => 639900, 'status' => 'Processing']);
        $this->actingAs($this->user())->postJson('/orders/'.DB::table('orders')->value('id'), ['action' => 'Request cancellation'])->assertForbidden();
        $this->actingAs($a);
        foreach (['Pack complete order', 'Ready for pickup', 'Mark paid', 'Mark picked up'] as $action) {
            $this->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => $action, 'note' => 'REF01'])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('orders', ['status' => 'Collected', 'paid' => 6399000]);
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 0, 'stock' => 9]);
        $this->actingAs($u)->postJson('/reviews/1', ['rating' => 5, 'body' => 'Good'])->assertOk();
        $this->actingAs($a)->post('/admin/reviews/1')->assertRedirect();
        $this->assertCount(1, Shop::catalog()['items'][0]['reviews']);
    }

    public function test_mixed_checkout_requires_fresh_approval(): void
    {
        $u = $this->user();
        $a = $this->user(true);
        $ids = [2, 3, 4, 5, 1, 14, 16, 18];
        $this->cart($u, 1, [['key' => (string) str()->uuid(), 'ids' => $ids]]);
        $this->postJson('/checkout', $this->order())->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->postJson('/builds', compact('ids') + ['kind' => 'quote'])->assertOk();
        $this->actingAs($a)->post('/admin/requests/'.DB::table('requests')->value('id'))->assertSessionHasNoErrors();
        $this->actingAs($u)->postJson('/builds/'.DB::table('requests')->value('id').'/decision', ['status' => 'approved'])->assertOk();
        $this->post('/checkout', $this->order())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(1, DB::table('orders')->distinct()->count('batch'));
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 2]);
        $this->travel(16)->minutes();
        Commerce::expire();
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 0]);
    }

    public function test_cancel_hold_and_refund(): void
    {
        $u = $this->user();
        $a = $this->user(true);
        $this->cart($u);
        $this->post('/checkout', $this->order());
        $this->post('/orders/'.DB::table('orders')->value('id'), ['action' => 'Simulate payment']);
        $this->post('/orders/'.DB::table('orders')->value('id'), ['action' => 'Request cancellation']);
        $this->actingAs($a)->postJson('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Pack complete order'])->assertUnprocessable();
        $this->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Reject cancellation', 'note' => 'Customer withdrew request']);
        $this->assertDatabaseHas('orders', ['status' => 'Processing']);
        $this->actingAs($u)->post('/orders/'.DB::table('orders')->value('id'), ['action' => 'Request cancellation']);
        $this->actingAs($a)->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Accept cancellation']);
        $this->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Confirm full refund', 'note' => 'R-01']);
        $this->assertDatabaseHas('orders', ['status' => 'Refunded', 'paid' => 0]);
        $this->assertDatabaseHas('variants', ['id' => 1, 'reserved' => 0]);
    }

    public function test_contact_codes(): void
    {
        Storage::fake('local');
        $u = User::factory()->unverified()->create();
        $this->cart($u);
        $this->postJson('/checkout', $this->order())->assertUnprocessable();
        foreach (['email', 'mobile'] as $channel) {
            $this->post('/verify', ['channel' => $channel, 'mobile' => '9876543210'])->assertSessionHasNoErrors();
            $code = Storage::disk('local')->get("verify-{$u->id}-$channel.txt");
            $this->post('/verify', compact('channel', 'code'))->assertSessionHasNoErrors();
        }
        $this->post('/checkout', $this->order())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_delivery_and_dispatch(): void
    {
        $admin = $this->user(true);
        $customer = $this->user();
        $this->actingAs($admin)->post('/admin/settings', ['timeout' => 25, 'parts_freight' => 99, 'pc_freight' => 500])->assertSessionHasNoErrors();
        $this->cart($customer);
        $this->post('/checkout', $this->order('delivery'))->assertSessionHasNoErrors();
        $this->post('/orders/'.DB::table('orders')->value('id'), ['action' => 'Simulate payment'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['paid' => 6408900, 'shipping' => 9900]);
        $this->actingAs($admin)->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Pack complete order']);
        $this->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Record courier collection', 'note' => 'Parcel A'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->postJson('/orders/'.DB::table('orders')->value('id'), ['action' => 'Request cancellation'])->assertUnprocessable();
        $this->actingAs($admin)->post('/admin/orders/'.DB::table('orders')->value('id'), ['action' => 'Confirm delivery']);
        $this->assertDatabaseHas('orders', ['status' => 'Delivered']);
    }

    public function test_restock(): void
    {
        $id = 6;
        $data = ['email' => 'buyer@example.test', 'consent' => 'on'];
        $this->postJson('/restock/6', $data)->assertOk();
        $this->postJson('/restock/6', $data)->assertOk();
        $this->assertDatabaseCount('requests', 1);
        DB::table('variants')->where('id', 6)->update(['stock' => 1, 'reserved' => 1]);
        Commerce::restock($id);
        $this->assertDatabaseCount('messages', 1);
        DB::table('variants')->where('id', 6)->update(['reserved' => 0]);
        Commerce::restock($id);
        Commerce::restock($id);
        $this->assertDatabaseCount('messages', 2);
        $this->post('/unsubscribe/'.DB::table('requests')->value('share'))->assertRedirect();
        $this->assertDatabaseHas('requests', ['status' => 'unsubscribed']);
    }

    public function test_promotion_and_expiry(): void
    {
        $a = $this->user(true);
        $this->actingAs($a)->post('/admin/promotions', ['code' => 'WINTER', 'percent' => 10, 'minimum' => 500, 'capacity' => 2, 'per_customer' => 1, 'ends' => now()->addDays(5)->toDateString(), 'automatic' => 1])->assertSessionHasNoErrors();
        $this->get('/admin?tab=Promotions')->assertOk()->assertSee('WINTER');
        $this->cart($this->user());
        $this->post('/checkout', $this->order())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['discount' => 639900, 'total' => 5759100]);
        $this->travel(20)->minutes();
        Commerce::expire();
        Commerce::expire();
        $this->assertSame(1, DB::table('journal')->where('action', 'Campaign usage restored')->count());
    }

    public function test_incompatible_quote(): void
    {
        $this->postJson('/builds', ['kind' => 'quote', 'ids' => [8, 3, 4, 5, 1, 14, 16, 18]])->assertUnprocessable();
    }
}
