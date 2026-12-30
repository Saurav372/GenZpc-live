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

    public function test_staff_and_customer_guard_separation_and_account_preferences(): void
    {
        $staff = User::factory()->create([
            'name' => 'Owner',
            'email' => 'owner@genzpc.test',
            'password' => 'staff-password-1234',
            'admin' => true,
            'role' => 'owner',
        ]);

        // Staff accounts cannot sign in through customer /account
        $this->post('/account', ['email' => 'owner@genzpc.test', 'password' => 'staff-password-1234'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(auth('web')->check());

        // Staff signs in via /admin/login: storefront & /shopping remain Guest
        $this->post('/admin/login', ['email' => 'owner@genzpc.test', 'password' => 'staff-password-1234'])
            ->assertRedirect('/admin');
        $this->withSession(['staff_verified' => $staff->id]);
        $this->get('/admin')->assertOk();
        $this->getJson('/shopping')
            ->assertOk()
            ->assertJsonPath('account', false)
            ->assertJsonPath('customer', null);
        $this->get('/account')
            ->assertOk()
            ->assertSee('Sign in to your account')
            ->assertSee('Create customer account');

        // Customer registers in the same browser session while staff remains logged in
        $this->post('/account', [
            'register' => '1',
            'name' => 'Aarav Mehta',
            'email' => 'aarav@example.com',
            'mobile' => '9876543210',
            'password' => 'customer-pass-1234',
            'marketing_emails' => '1',
        ])->assertRedirect('/account');

        $customer = User::where('email', 'aarav@example.com')->firstOrFail();
        $this->assertTrue(auth('web')->check());
        $this->assertTrue(auth('staff')->check());
        $this->getJson('/shopping')
            ->assertOk()
            ->assertJsonPath('account', true)
            ->assertJsonPath('customer.name', 'Aarav Mehta');

        // Verify email & mobile, then update preferences
        $customer->forceFill(['email_verified_at' => now(), 'mobile_verified_at' => now()])->save();
        $this->post('/account/preferences', [
            'name' => 'Aarav M.',
            'address' => '42 Nehru Place',
            'city' => 'New Delhi',
            'state' => 'Delhi',
            'pin' => '110019',
            'gstin' => '07aaaaa0000a1z5',
            'cart_reminders' => '1',
        ])->assertRedirect('/account?section=preferences');

        $fresh = $customer->fresh();
        $this->assertSame('Aarav M.', $fresh->name);
        $this->assertTrue((bool) $fresh->cart_reminders);
        $this->assertSame('110019', json_decode($fresh->address)->pin);
        $this->assertSame('07AAAAA0000A1Z5', json_decode($fresh->address)->gstin);

        // Changing mobile resets mobile_verified_at while keeping email_verified_at intact
        $this->post('/account/contact', [
            'password' => 'customer-pass-1234',
            'email' => 'aarav@example.com',
            'mobile' => '9123456789',
        ])->assertRedirect('/account?section=preferences');

        $fresh = $customer->fresh();
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertNull($fresh->mobile_verified_at);
        $this->assertSame('9123456789', $fresh->mobile);

        // Signing out of /admin/logout leaves the customer signed in on /account
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertFalse(auth('staff')->check());
        $this->assertTrue(auth('web')->check());
        $this->get('/account')->assertOk()->assertSee('Aarav M.');
    }
}
