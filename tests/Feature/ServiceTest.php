<?php

namespace Tests\Feature;

use App\Commerce;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_selection_is_not_an_order_until_customer_checks_out(): void
    {
        $a = User::factory()->create(['admin' => true, 'role' => 'sales']);
        $c = User::factory()->create(['mobile_verified_at' => now(), 'mobile' => '9123456789']);
        $this->actingAs($a)->withSession(['staff_verified' => $a->id])->post('/admin/draft', ['email' => $c->email, 'type' => 'parts', 'items' => [1 => 1]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 0);
        $id = DB::table('drafts')->value('id');
        $this->actingAs($c)->post("/drafts/$id")->assertRedirect('/checkout');
        $this->post("/drafts/$id")->assertNotFound();
        $this->actingAs($c->fresh())->post('/checkout', ['mode' => 'pickup', 'accept' => 1, 'digest' => hash('sha256', json_encode(Commerce::plan('pickup')))])->assertSessionHasNoErrors();
        $order = DB::table('orders')->value('id');
        $this->post('/logout');
        Storage::fake('local');
        $this->post('/support', ['order' => $order, 'mobile' => $c->mobile])->assertRedirect();
        $code = Storage::disk('local')->get("support-$order.txt");
        $this->post('/support', ['code' => $code, 'mobile' => $c->mobile, 'order' => $order, 'message' => 'Need setup assistance'])->assertSessionHasNoErrors();
        $ticket = DB::table('requests')->value('id');
        $this->actingAs($a)->withSession(['staff_verified' => $a->id])->post("/admin/tickets/$ticket", ['message' => 'hello'])->assertForbidden();
        $this->actingAs($c)->post("/tickets/$ticket", ['message' => 'Update'])->assertSessionHasNoErrors();
        $this->get('/account')->assertSee('Update');
    }

    public function test_public_catalog_and_sharing(): void
    {
        $this->getJson('/api/v1/products?category=Cases')->assertOk()->assertJsonPath('total', 2);
        foreach (['merchant', 'sitemap'] as $type) {
            $this->assertNotFalse(simplexml_load_string($this->get("/$type.xml")->assertOk()->getContent()));
        }
        $id = $this->postJson('/configuration', ['ids' => [2, 3, 4]])->assertOk()->json('share');
        $this->getJson("/configuration/$id")->assertJsonCount(3, 'ids');
        $this->travel(25)->hours();
        $this->getJson("/configuration/$id")->assertNotFound();
    }
}
