<?php

namespace Tests\Feature;

use App\Commerce;
use App\Models\User;
use App\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OTPHP\TOTP;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private function operator(string $role = 'owner'): User
    {
        $u = User::factory()->create(['admin' => true, 'role' => $role]);
        $this->actingAs($u)->withSession(['staff_verified' => $u->id]);

        return $u;
    }

    public function test_authenticator_enrolment_and_replay(): void
    {
        $u = User::factory()->create(['admin' => true, 'role' => 'owner', 'password' => 'test-long-password']);
        $this->actingAs($u)->get('/admin')->assertRedirect('/staff/verify');
        $this->get('/staff/verify')->assertOk()->assertSee('Set up your authenticator')->assertSee('aria-label="Authenticator QR code"', false);
        $key = session("enroll-$u->id");
        $code = TOTP::createFromSecret($key)->now();
        $this->post('/staff/verify', ['password' => 'test-long-password', 'code' => $code])->assertRedirect('/admin');
        $this->assertSame($key, $u->fresh()->mfa_secret);
        $this->actingAs($u->fresh())->get('/admin')->assertOk();
        $this->postJson('/staff/verify', ['code' => $code])->assertUnprocessable();
    }

    public function test_permissions_and_screens(): void
    {
        $this->operator('sales');
        $this->get('/admin?tab=Catalogue')->assertOk();
        $this->get('/admin?tab=Payments')->assertForbidden();
        $this->post('/admin/save')->assertForbidden();
        $this->post('/admin/settings')->assertForbidden();
        $this->post('/admin/reports')->assertForbidden();
        $this->operator();
        foreach (['Staff', 'Inventory', 'Rules', 'Reports', 'Promotions'] as $name) {
            $this->get('/admin?tab='.$name)->assertOk();
        }
    }

    public function test_staff_sign_in_page_has_no_public_registration_and_rejects_customers(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/staff/verify')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Staff sign in')->assertDontSee('Create account')->assertDontSee('register');

        $customer = User::factory()->create(['password' => 'customer-password']);
        $this->post('/admin/login', ['email' => $customer->email, 'password' => 'customer-password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $staff = User::factory()->create(['admin' => true, 'role' => 'sales', 'password' => 'staff-password-123']);
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'staff-password-123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($staff);
        $this->post('/logout')->assertRedirect('/admin/login');
    }

    public function test_admin_is_served_only_on_its_own_host_when_configured(): void
    {
        config(['app.admin_domain' => 'admin.example.test', 'app.url' => 'https://example.test']);

        $this->get('http://example.test/admin?tab=Orders')->assertRedirect('http://admin.example.test/admin?tab=Orders');
        $this->get('http://example.test/staff/verify')->assertRedirect('http://admin.example.test/staff/verify');
        $this->get('http://example.test/account')->assertOk();

        $this->get('http://admin.example.test/')->assertRedirect('/admin');
        $this->get('http://admin.example.test/account')->assertRedirect('https://example.test/account');
        $this->get('http://admin.example.test/admin/login')->assertOk()->assertSee('Staff sign in')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('http://admin.example.test/admin')->assertRedirect('/admin/login');

        $staff = User::factory()->create(['admin' => true, 'role' => 'sales', 'password' => 'staff-password-123']);
        $this->post('http://admin.example.test/admin/login', ['email' => $staff->email, 'password' => 'staff-password-123'])->assertRedirect('/admin');
    }

    public function test_customer_links_use_the_storefront_host_not_the_admin_host(): void
    {
        config(['app.admin_domain' => 'admin.example.test', 'app.url' => 'https://example.test']);
        $staff = User::factory()->create(['admin' => true, 'role' => 'sales']);
        $this->actingAs($staff)->withSession(['staff_verified' => $staff->id])->post('http://admin.example.test/admin/draft', ['audience' => 'link', 'type' => 'parts', 'items' => [1 => 1]])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('https://example.test/s/', session('share')['url']);
    }

    public function test_catalogue_import_command_replaces_unused_demos_and_upserts_variants(): void
    {
        $payload = [
            [
                'sku' => 'TEST-CPU-9800X3D',
                'name' => 'Ryzen 7 9800X3D Desktop Processor',
                'brand' => 'AMD',
                'manufacturer' => 'AMD',
                'category' => 'Processors',
                'part_number' => '100-100001084WOF',
                'model' => '9800X3D',
                'price' => 4799900,
                'regular' => 5299900,
                'mrp' => 5299900,
                'stock' => 10,
                'threshold' => 3,
                'cap' => 5,
                'gst' => 18,
                'hsn' => '847330',
                'published' => true,
                'verified' => true,
                'parcel' => ['class' => 'STANDARD', 'kg' => 0.6, 'length' => 14, 'width' => 13, 'height' => 10],
                'data' => [
                    'option' => '8 Cores · AM5',
                    'description' => 'Eight-core gaming processor with 3D V-Cache.',
                    'image' => '/part-1.webp',
                    'specs' => ['Socket' => 'AM5', 'Cores' => 8, 'Threads' => 16, 'Power (W)' => 120],
                ],
            ],
        ];
        $tmp = storage_path('app/private/test-import.json');
        @mkdir(dirname($tmp), 0775, true);
        file_put_contents($tmp, json_encode($payload));

        try {
            $this->artisan('shop:import-catalogue', ['source' => $tmp])->assertSuccessful();
            $this->assertDatabaseMissing('variants', ['sku' => 'DEMO-1001']);
            $this->assertDatabaseHas('variants', ['sku' => 'TEST-CPU-9800X3D', 'price' => 4799900, 'stock' => 10]);

            DB::table('variants')->where('sku', 'TEST-CPU-9800X3D')->update(['reserved' => 4]);
            $payload[0]['price'] = 4699900;
            $payload[0]['stock'] = 2;
            file_put_contents($tmp, json_encode($payload));

            $this->artisan('shop:import-catalogue', ['source' => $tmp])->assertSuccessful();
            $this->assertDatabaseHas('variants', ['sku' => 'TEST-CPU-9800X3D', 'price' => 4699900, 'stock' => 4, 'reserved' => 4]);
        } finally {
            @unlink($tmp);
        }
    }

    public function test_customer_selection_picker_lists_products_and_customers(): void
    {
        $customer = User::factory()->create(['name' => 'Picker Customer']);
        $this->operator('sales');
        $this->get('/admin?tab=Quotes')->assertOk()->assertSee('Create order for customer')->assertSee('data-draft-search', false)->assertSee($customer->email)->assertSee('DEMO-1001');
        $this->operator('support');
        $this->get('/admin?tab=Inbox')->assertOk()->assertDontSee('data-draft-search', false);
    }

    public function test_dashboard_summarises_collections_for_permitted_staff(): void
    {
        $customer = User::factory()->create();
        $order = DB::table('orders')->insertGetId(['batch' => fake()->uuid(), 'user_id' => $customer->id, 'kind' => 'Parts', 'mode' => 'delivery', 'status' => 'Processing', 'contact' => json_encode(['name' => 'Asha Rao']), 'total' => 15000000, 'initial' => 15000000, 'paid' => 15000000, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('transactions')->insert(['order_id' => $order, 'reference' => 'TX-1', 'channel' => 'PayU', 'amount' => 15000000, 'created_at' => now()]);
        $this->operator();
        $this->get('/admin?range=14')->assertOk()->assertSee('Net collections')->assertSee('₹1,50,000')->assertSee('vs prior 14 days')->assertSee('Asha Rao');
        $this->operator('sales');
        $this->get('/admin')->assertOk()->assertDontSee('Net collections')->assertDontSee('Asha Rao');
    }

    public function test_quotes_and_rule_publication(): void
    {
        $this->operator();
        $ids = [2, 3, 4, 5, 1, 14, 16, 18];
        $form = ['rules' => json_encode(Shop::rules()), 'ids' => $ids];
        $this->postJson('/admin/rules', $form + ['action' => 'publish'])->assertUnprocessable();
        $this->post('/admin/rules', $form + ['action' => 'test'])->assertSessionHasNoErrors();
        $this->post('/admin/rules', $form + ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('rule_history', 1);
        $share = $this->postJson('/builds', ['kind' => 'quote', 'ids' => $ids])->assertOk()->json('share');
        $pdf = $this->get("/quotes/$share/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->streamedContent());
        $this->travel(25)->hours();
        $this->get("/quotes/$share/pdf")->assertNotFound();
    }

    public function test_shared_demand_and_allocations(): void
    {
        $this->operator();
        $form = ['name' => 'CPU kit', 'description' => 'Test components', 'method' => 'fixed', 'amount' => 50000, 'starts' => now()->subDay()->toDateString(), 'ends' => now()->addDays(3)->toDateString(), 'cap' => 2, 'items' => [2 => 1, 3 => 1]];
        $this->post('/admin/bundles', $form)->assertSessionHasNoErrors();
        $this->post('/admin/promotions', ['code' => 'AUTO', 'automatic' => 1, 'percent' => 10, 'minimum' => 1, 'capacity' => 5, 'per_customer' => 1, 'ends' => now()->addDays(5)->toDateString()])->assertSessionHasNoErrors();
        $id = DB::table('bundles')->value('id');
        $u = User::factory()->create(['mobile' => '9876543210', 'mobile_verified_at' => now()]);
        $this->actingAs($u)->postJson('/shopping', ['cart' => [['id' => 2, 'qty' => 1]], 'bundles' => [['id' => $id, 'qty' => 1]], 'wish' => [], 'rigs' => [], 'version' => 0])->assertOk();
        $groups = Commerce::plan('pickup');
        $this->assertSame(5000000 + 3329100, $groups[0]['total']);
        $this->assertSame($groups[0]['total'], collect($groups[0]['lines'])->sum(fn ($l) => json_decode($l['snapshot'])->final));
        $data = ['mode' => 'pickup', 'accept' => 1, 'digest' => hash('sha256', json_encode($groups))];
        DB::table('variants')->where('id', 2)->update(['stock' => 1]);
        $this->postJson('/checkout', $data)->assertUnprocessable();
        DB::table('variants')->where('id', 2)->update(['stock' => 2]);
        $this->post('/checkout', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('variants', ['id' => 2, 'reserved' => 2]);
        $this->operator('accounts');
        $range = ['from' => now()->subDay()->toDateString(), 'to' => now()->addDay()->toDateString()];
        $this->postJson('/admin/reports', $range)->assertOk()->assertJsonCount(4)->assertJsonCount(4, 'Order Items')->assertJsonPath('Order Items.1.3', null);
        $this->postJson('/admin/reports', ['from' => '2025-01-01', 'to' => '2025-04-01'])->assertUnprocessable();
    }
}
