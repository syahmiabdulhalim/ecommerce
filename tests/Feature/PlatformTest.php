<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    private function platformUser(): User
    {
        return User::factory()->create(['role' => 'platform', 'store_id' => null, 'email' => 'boss@syahmilab.test']);
    }

    public function test_lists_demo_stores_with_counts_and_tag(): void
    {
        $s = $this->inDemoStore('ali-banjul');
        $this->inDemoStore('ali-banjul');
        $products = $s->products()->withoutGlobalScopes()->count();
        $this->assertGreaterThan(0, $products);

        $this->actingAs($this->platformUser())->get('/platform')->assertOk()
            ->assertSee('noindex', false)
            ->assertSee($s->ref_code)
            ->assertSee('ali-banjul: 2')
            ->assertSee("<td>{$products}</td>", false)
            ->assertDontSee('>TEMPLATE<', false);
    }

    public function test_guest_redirected_to_platform_login(): void
    {
        $this->inDemoStore();
        $this->get('/platform')->assertRedirect('/platform/login');
    }

    public function test_owner_of_demo_store_forbidden(): void
    {
        $s = $this->inDemoStore();
        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();
        $this->actingAs($owner)->get('/platform')->assertForbidden();
    }

    public function test_store_owner_visiting_platform_login_is_not_redirected_to_forbidden(): void
    {
        $s = $this->inDemoStore();
        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();
        $this->actingAs($owner)->get('/platform/login')->assertOk();
    }

    public function test_not_available_in_client_mode(): void
    {
        config(['store.mode' => 'client']);
        $this->reloadRoutes();
        $this->actingAs($this->platformUser())->get('/platform')->assertNotFound();
        $this->get('/platform/login')->assertNotFound();
    }

    public function test_login_success_and_logout(): void
    {
        $this->inDemoStore();
        $this->platformUser()->update(['password' => 'correct-horse-battery']);
        $this->post('/platform/login', ['email' => 'boss@syahmilab.test', 'password' => 'correct-horse-battery'])->assertRedirect('/platform');
        $this->assertAuthenticated();
        $this->post('/platform/logout')->assertRedirect('/platform/login');
        $this->assertGuest();
    }

    public function test_login_invalid_input_and_wrong_credentials(): void
    {
        $this->inDemoStore();
        $this->platformUser();
        $this->post('/platform/login', ['email' => 'nope', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->post('/platform/login', ['email' => str_repeat('a', 250).'@x.com', 'password' => 'x'])->assertSessionHasErrors('email');
        $this->post('/platform/login', ['email' => 'boss@syahmilab.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_store_owner_cannot_log_in_to_platform(): void
    {
        $s = $this->inDemoStore();
        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();
        $owner->update(['password' => 'correct-horse-battery']);
        $this->post('/platform/login', ['email' => $owner->email, 'password' => 'correct-horse-battery'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled(): void
    {
        $this->inDemoStore();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/platform/login', ['email' => 'boss@syahmilab.test', 'password' => 'x'])->assertSessionHasErrors('email');
        }
        $this->post('/platform/login', ['email' => 'boss@syahmilab.test', 'password' => 'x'])->assertStatus(429);
    }

    public function test_platform_command_creates_user(): void
    {
        $this->artisan('platform:admin', ['email' => 'boss@syahmilab.test'])
            ->expectsQuestion(__('platform.cmd_password_prompt'), 'a-long-password-1')
            ->expectsQuestion(__('platform.cmd_password_confirm'), 'a-long-password-1')
            ->assertSuccessful();
        $u = User::where('email', 'boss@syahmilab.test')->firstOrFail();
        $this->assertSame('platform', $u->role);
        $this->assertNull($u->store_id);

        // Running again updates the same user instead of duplicating it.
        $this->artisan('platform:admin', ['email' => 'boss@syahmilab.test', '--generate' => true])->assertSuccessful();
        $this->assertSame(1, User::where('email', 'boss@syahmilab.test')->count());
    }

    public function test_platform_command_rejects_invalid_input(): void
    {
        $this->artisan('platform:admin', ['email' => 'not-an-email'])->assertFailed();
        $this->artisan('platform:admin', ['email' => 'boss@syahmilab.test'])
            ->expectsQuestion(__('platform.cmd_password_prompt'), 'short')->assertFailed();
        $this->artisan('platform:admin', ['email' => 'boss@syahmilab.test'])
            ->expectsQuestion(__('platform.cmd_password_prompt'), 'a-long-password-1')
            ->expectsQuestion(__('platform.cmd_password_confirm'), 'different-password-2')->assertFailed();
        $this->assertSame(0, User::where('role', 'platform')->count());
    }
}
