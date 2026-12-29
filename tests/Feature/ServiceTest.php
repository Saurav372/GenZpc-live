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

    public function test_staff_can_prepare_a_selection_for_an_unregistered_customer_through_a_private_link(): void
    {
        $staff = User::factory()->create(['admin' => true, 'role' => 'sales']);
        $response = $this->actingAs($staff)->withSession(['staff_verified' => $staff->id])->post('/admin/draft', ['audience' => 'link', 'name' => 'Rahul', 'mobile' => '9876543210', 'type' => 'parts', 'items' => [1 => 2]]);
        $response->assertSessionHasNoErrors()->assertSessionHas('share');
        $draft = DB::table('drafts')->first();
        $this->assertNull($draft->user_id);
        $this->assertStringContainsString('Rahul', $draft->label);
        $link = '/s/'.$draft->token;
        $this->assertSame(url($link), session('share')['url']);
        $this->post('/logout');

        $this->get($link)->assertRedirect('/account');
        $this->assertSame(url($link), session('url.intended'));
        $this->assertNull(DB::table('drafts')->value('user_id'));

        $customer = User::factory()->create();
        $this->actingAs($customer)->get($link)->assertRedirect('/account')->assertSessionHas('notice');
        $this->assertSame($customer->id, (int) DB::table('drafts')->value('user_id'));
        $this->get('/account')->assertSee('Selection from Sales');

        $other = User::factory()->create();
        $this->actingAs($other)->get($link)->assertRedirect('/account')->assertSessionHasErrors('link');
        $this->assertSame($customer->id, (int) DB::table('drafts')->value('user_id'));
    }

    public function test_expired_or_unknown_selection_links_are_refused_and_staff_cannot_claim_them(): void
    {
        $staff = User::factory()->create(['admin' => true, 'role' => 'sales']);
        $this->actingAs($staff)->withSession(['staff_verified' => $staff->id])->post('/admin/draft', ['audience' => 'link', 'type' => 'parts', 'items' => [1 => 1]])->assertSessionHasNoErrors();
        $token = DB::table('drafts')->value('token');
        $this->get("/s/$token")->assertForbidden();
        $this->assertNull(DB::table('drafts')->value('user_id'));
        $this->post('/logout');

        $this->get('/s/'.fake()->uuid())->assertNotFound();
        DB::table('drafts')->update(['expires' => now()->subMinute()]);
        $customer = User::factory()->create();
        $this->actingAs($customer)->get("/s/$token")->assertRedirect('/account')->assertSessionHasErrors('link');
        $this->assertNull(DB::table('drafts')->value('user_id'));
    }

    public function test_registered_customer_selection_still_requires_a_registered_email(): void
    {
        $staff = User::factory()->create(['admin' => true, 'role' => 'sales']);
        $this->actingAs($staff)->withSession(['staff_verified' => $staff->id])->post('/admin/draft', ['audience' => 'registered', 'email' => 'nobody@example.com', 'type' => 'parts', 'items' => [1 => 1]])->assertSessionHasErrors();
        $this->assertDatabaseCount('drafts', 0);
    }
}
