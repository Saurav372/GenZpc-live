<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_access()
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->postJson('/admin/save')->assertForbidden();
        $user->admin = true;
        $user->role = 'owner';
        $this->withSession(['staff_verified' => $user->id]);
        $user->save();
        $this->get('/admin')->assertOk();
        $this->get('/account')->assertOk();
    }

    public function test_cart()
    {
        $data = ['cart' => [['id' => 1, 'qty' => 2]], 'wish' => [2], 'rigs' => [], 'version' => 0];
        $this->postJson('/shopping', $data)->assertOk();
        $this->getJson('/shopping')->assertJsonPath('cart.0.qty', 2);
        $this->postJson('/shopping', $data)->assertStatus(409);
    }

    public function test_contact()
    {
        $this->postJson('/build-inquiries', ['name' => 'Tester', 'contact' => 'test@example.com', 'budget' => '80000'])->assertOk();
        $this->assertDatabaseHas('requests', ['kind' => 'Enquiry']);
        $this->postJson('/newsletter', ['email' => 'invalid'])->assertUnprocessable();
    }

    public function test_quote()
    {
        $response = $this->postJson('/builds', ['kind' => 'quote', 'ids' => [2, 3, 4, 5, 1, 14, 16, 18], 'total' => 1])->assertOk();
        $url = '/quotes/'.$response->json('share');
        $this->getJson($url)->assertJsonPath('total', 6399000 + 3699000 + 1999000 + 1049000 + 999000 + 719000 + 849000 + 649000);
        $this->travel(25)->hours();
        $this->getJson($url)->assertNotFound();
    }
}
