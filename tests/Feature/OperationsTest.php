<?php

namespace Tests\Feature;

use App\Commerce;
use App\Models\User;
use App\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OTPHP\TOTP;
use Symfony\Component\HttpKernel\Exception\HttpException;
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
        $this->post('/admin/announcement')->assertForbidden();
        $this->post('/admin/reports')->assertForbidden();
        $this->operator();
        foreach (['Staff', 'Inventory', 'Rules', 'Reports', 'Promotions', 'Settings'] as $name) {
            $this->get('/admin?tab='.$name)->assertOk();
        }
        $this->get('/')->assertOk()->assertSee('id="announceBar"', false)->assertSee('Upgrade Now, Pay Later!');
        $this->post('/admin/announcement', ['enabled' => '1', 'lines' => "Flash Deal: RTX 50-Series Ready\nSame-Day NCR Dispatch"])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee('Flash Deal: RTX 50-Series Ready')->assertSee('Same-Day NCR Dispatch');
        $this->post('/admin/announcement', ['lines' => 'Hidden line'])->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSee('id="announceBar"', false);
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
        $this->get('/admin?tab=Rules')
            ->assertOk()
            ->assertSee('Test PC configuration')
            ->assertSee('Add rule')
            ->assertSee('Auto-fill AMD AM5 build')
            ->assertSee('id="rule-drawer"', false)
            ->assertSee('id="rig-picker-modal"', false);
        $ids = [2, 3, 4, 5, 1, 14, 16, 18];
        $form = ['rules' => json_encode(Shop::rules()), 'ids' => $ids];
        $this->postJson('/admin/rules', $form + ['action' => 'publish'])->assertUnprocessable();
        $this->post('/admin/rules', $form + ['action' => 'test'])->assertSessionHasNoErrors();
        $this->post('/admin/rules', $form + ['action' => 'publish'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('rule_history', 1);
        $quoteRes = $this->postJson('/builds', ['kind' => 'quote', 'ids' => $ids])->assertOk();
        $share = $quoteRes->json('share');
        $quoteId = $quoteRes->json('id');
        $quoteCode = 'GP-QT-'.str_pad((string) $quoteId, 3, '0', STR_PAD_LEFT);

        $this->get("/quotes/$share/print?name=Rahul+Sharma&contact=%2B91+9876543210")
            ->assertOk()
            ->assertSee($quoteCode)
            ->assertSee('Rahul Sharma')
            ->assertSee('+91 9876543210')
            ->assertSee('Processor (CPU)')
            ->assertSee('Insured Shipping / Same Day Delivery')
            ->assertSee('Booking Advance (10%):')
            ->assertSee('Remaining Balance (90%):')
            ->assertSee('SUBTOTAL (EXCL. GST)')
            ->assertSee('GST TAX AMOUNT (18%)')
            ->assertSee('GRAND TOTAL')
            ->assertSee('TERMS & CONDITIONS');

        $pdf = $this->get("/quotes/$share/pdf?name=Rahul+Sharma")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdfBytes = $pdf->streamedContent();
        $this->assertStringStartsWith('%PDF', $pdfBytes);
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdfBytes));

        $this->travel(25)->hours();
        $this->get("/quotes/$share/pdf")->assertNotFound();
        $this->get("/quotes/$share/print")->assertNotFound();

        $this->operator('sales');
        $this->get("/admin/quotes/$quoteId/print")->assertOk()->assertSee($quoteCode);
        $adminPdf = $this->get("/admin/quotes/$quoteId/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $adminPdf->streamedContent());

        $this->operator('warehouse');
        $this->get("/admin/quotes/$quoteId/pdf")->assertForbidden();
    }

    public function test_compatibility_engine_handles_numeric_strings_12v_connectors_and_builder_visibility(): void
    {
        $baseRig = [
            ['category' => 'Processors', 'specs' => ['Socket' => 'AM5', 'Power (W)' => '120']],
            ['category' => 'Motherboards', 'specs' => ['Socket' => 'AM5', 'Form factor' => 'ATX', 'Memory type' => 'DDR5', 'RAM slots' => 2, 'Max RAM (GB)' => 96, 'Drive formats' => 'M.2 2230, M.2 2280, 2.5 SATA', 'M.2 slots' => 2, 'SATA ports' => 4, 'PCIe x16 slots' => 1, 'CPU power plugs' => 1, 'Power (W)' => 55]],
            ['category' => 'Memory', 'specs' => ['Type' => 'DDR5', 'Capacity (GB)' => 32, 'Modules' => 2, 'Speed (MT/s)' => 6000, 'Power (W)' => 10]],
            ['category' => 'Storage', 'specs' => ['Form factor' => 'M.2 2230', 'Capacity (GB)' => 1000, 'Power (W)' => 6]],
            ['category' => 'Graphics cards', 'specs' => ['Length (mm)' => '315', 'Slot width' => 3, 'Power connector' => '12V-2x6', '8-pin plugs' => 0, 'Power (W)' => 250]],
            ['category' => 'Cooling', 'specs' => ['Type' => 'Air', 'Supported sockets' => 'AM4, AM5, LGA1700, LGA1851', 'Height (mm)' => '158', 'Power (W)' => 6]],
            ['category' => 'Power supplies', 'specs' => ['Output (W)' => '750', 'Form factor' => 'ATX', 'Length (mm)' => '150', 'GPU connectors' => '8-pin, 12VHPWR', '8-pin plugs' => 2, 'CPU power plugs' => 2]],
            ['category' => 'Cases', 'specs' => ['Board formats' => 'ATX, Micro-ATX, Mini-ITX', 'PSU formats' => 'ATX, SFX, SFX-L', 'GPU clearance (mm)' => '360', 'GPU slots' => 7, 'PSU clearance (mm)' => '180', 'Cooler clearance (mm)' => '165', 'Power (W)' => 15]],
        ];

        // 12VHPWR PSU + 12V-2x6 GPU + M.2 2230 + numeric strings should pass cleanly
        Shop::compatible($baseRig);

        // Numeric string "90" must NOT pass >= "315" via alphabetical string comparison
        $tooShortCase = $baseRig;
        $tooShortCase[7]['specs']['GPU clearance (mm)'] = '90';
        try {
            Shop::compatible($tooShortCase);
            $this->fail('Expected GPU length conflict when case clearance is 90mm vs 315mm GPU.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertSame('GPU length', $e->getMessage());
        }

        // 4 RAM modules must fail on a 2-slot motherboard
        $fourDimms = $baseRig;
        $fourDimms[2]['specs']['Modules'] = 4;
        try {
            Shop::compatible($fourDimms);
            $this->fail('Expected RAM slots conflict for 4 modules on a 2-slot board.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertSame('RAM slots', $e->getMessage());
        }

        // Laptop SO-DIMM and External USB drives remain in storefront catalog but flag hiddenFromBuilder
        DB::table('variants')->insert([
            'sku' => 'TEST-SODIMM-16',
            'name' => '16GB DDR5 Laptop SO-DIMM',
            'brand' => 'TestBrand',
            'manufacturer' => 'TestBrand',
            'category' => 'Memory',
            'price' => 450000,
            'regular' => 500000,
            'stock' => 5,
            'reserved' => 0,
            'threshold' => 2,
            'cap' => 5,
            'gst' => 18,
            'published' => true,
            'version' => 1,
            'data' => json_encode(['option' => '16 GB DDR5 SO-DIMM', 'description' => 'Laptop memory.', 'image' => '/part-3.webp', 'specs' => ['Type' => 'DDR5 SO-DIMM', 'Capacity (GB)' => 16, 'Modules' => 1]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $items = collect(Shop::catalog()['items']);
        $sodimm = $items->firstWhere('sku', 'TEST-SODIMM-16');
        $this->assertNotNull($sodimm);
        $this->assertTrue($sodimm['hiddenFromBuilder']);
        $desktopRam = $items->firstWhere('sku', 'DEMO-1004');
        $this->assertFalse($desktopRam['hiddenFromBuilder']);
    }

    public function test_fuzzy_elastic_search_matches_typos_compounds_and_specs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="builderSearch"', false)
            ->assertSee('/home/search.js', false);

        // Typo tolerance: "ryzn 7800" finds "Ryzen 7 7800X3D"
        $res1 = $this->getJson('/api/v1/products?category=Processors&q=ryzn+7800')->assertOk()->json('data');
        $this->assertNotEmpty($res1);
        $this->assertSame('DEMO-1002', $res1[0]['sku']);

        // Compound token without space: "rtx5070" finds "GeForce RTX 5070 Solid OC"
        $res2 = $this->getJson('/api/v1/products?category=Graphics+cards&q=rtx5070')->assertOk()->json('data');
        $this->assertNotEmpty($res2);
        $this->assertSame('DEMO-1001', $res2[0]['sku']);

        // Spec & synonym matching: "am5 ddr5" finds AM5 DDR5 motherboards
        $res3 = $this->getJson('/api/v1/products?category=Motherboards&q=am5+ddr5')->assertOk()->json('data');
        $this->assertCount(2, $res3);

        // Admin panel includes GenZSearch and global Ctrl+K omnibox across tabs
        $this->operator();
        $this->get('/admin?tab=Products')
            ->assertOk()
            ->assertSee('id="omni-results"', false)
            ->assertSee('/home/search.js', false)
            ->assertSee('data-elastic=', false);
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
