<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_creates_client_store_with_name_tag_and_keep_until(): void
    {
        $this->inDemoStore();
        $boss = $this->platformUser();

        $this->actingAs($boss)->get('/platform/stores/create')->assertOk();
        $this->actingAs($boss)->post('/platform/stores', ['name' => 'Kedai Ali', 'tag' => 'ali', 'keep_until' => now()->addDays(10)->toDateString()])
            ->assertRedirect('/platform')->assertSessionHas('success');

        $s = Store::where('name', 'Kedai Ali')->firstOrFail();
        $this->assertTrue($s->is_demo);
        $this->assertSame('ali', $s->prospect_tag);
        $this->assertSame('Kedai Ali', $s->settings->business_name);
        $this->assertTrue($s->keep_until->isSameDay(now()->addDays(10)));
        $this->assertGreaterThan(0, Product::withoutGlobalScopes()->where('store_id', $s->id)->count());
        $this->assertSame(3, User::where('store_id', $s->id)->count());
    }

    public function test_creates_empty_store_without_sample_products(): void
    {
        $this->inDemoStore();
        $this->actingAs($this->platformUser())->post('/platform/stores', ['name' => 'Empty Shop', 'empty' => '1'])->assertRedirect('/platform');

        $s = Store::where('name', 'Empty Shop')->firstOrFail();
        $this->assertSame(0, Product::withoutGlobalScopes()->where('store_id', $s->id)->count());
        $this->assertNull($s->keep_until);
    }

    public function test_create_and_update_validate_input(): void
    {
        $s = $this->inDemoStore();
        $boss = $this->platformUser();
        $this->actingAs($boss)->post('/platform/stores', ['name' => '', 'tag' => str_repeat('x', 65), 'keep_until' => now()->subDay()->toDateString()])
            ->assertSessionHasErrors(['name', 'tag', 'keep_until']);
        $this->actingAs($boss)->put("/platform/stores/{$s->ref_code}", ['name' => 'x', 'keep_until' => now()->addYears(2)->toDateString()])
            ->assertSessionHasErrors('keep_until');
    }

    public function test_updates_store(): void
    {
        $s = $this->inDemoStore();
        $boss = $this->platformUser();
        $this->actingAs($boss)->get("/platform/stores/{$s->ref_code}/edit")->assertOk();
        $this->actingAs($boss)->put("/platform/stores/{$s->ref_code}", ['name' => 'Renamed', 'tag' => 'bob', 'keep_until' => ''])->assertRedirect('/platform');

        $s->refresh();
        $this->assertSame('Renamed', $s->name);
        $this->assertSame('bob', $s->prospect_tag);
        $this->assertSame('Renamed', $s->settings->business_name);
        $this->assertNull($s->keep_until);
    }

    public function test_deletes_store_rows_and_files(): void
    {
        $s = $this->inDemoStore();
        Storage::disk('public')->put("stores/{$s->id}/x.txt", 'x');

        $this->actingAs($this->platformUser())->delete("/platform/stores/{$s->ref_code}")->assertRedirect('/platform');

        $this->assertNull(Store::find($s->id));
        $this->assertSame(0, User::where('store_id', $s->id)->count());
        $this->assertSame(0, Product::withoutGlobalScopes()->where('store_id', $s->id)->count());
        Storage::disk('public')->assertMissing("stores/{$s->id}/x.txt");
    }

    public function test_template_cannot_be_edited_deleted_or_managed(): void
    {
        $this->inDemoStore();
        $ref = config('store.demo.template_ref');
        $boss = $this->platformUser();
        $this->actingAs($boss)->get("/platform/stores/{$ref}/edit")->assertNotFound();
        $this->actingAs($boss)->put("/platform/stores/{$ref}", ['name' => 'x'])->assertNotFound();
        $this->actingAs($boss)->delete("/platform/stores/{$ref}")->assertNotFound();
        $this->actingAs($boss)->post("/platform/stores/{$ref}/manage")->assertNotFound();
        $this->assertNotNull(Store::where('ref_code', $ref)->first());
    }

    public function test_manage_signs_in_as_owner_and_return_restores_platform_user(): void
    {
        $s = $this->inDemoStore();
        $s->update(['last_activity_at' => now()->subDays(2), 'keep_until' => null]); // expired: manage must reopen it
        $boss = $this->platformUser();
        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();

        $this->actingAs($boss)->post("/platform/stores/{$s->ref_code}/manage")->assertRedirect("/s/{$s->ref_code}/admin");
        $this->assertAuthenticatedAs($owner);
        $this->get("/s/{$s->ref_code}/admin")->assertOk()
            ->assertInertia(fn ($page) => $page->where('platformReturnUrl', url('/platform/return')));

        $this->post('/platform/return', [], ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location', url('/platform'));
        $this->assertAuthenticatedAs($boss);
        $this->get('/platform')->assertOk();
    }

    public function test_return_without_manage_session_is_forbidden(): void
    {
        $s = $this->inDemoStore();
        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();
        $this->actingAs($owner)->get("/s/{$s->ref_code}/admin")->assertInertia(fn ($page) => $page->where('platformReturnUrl', null));
        $this->actingAs($owner)->post('/platform/return')->assertForbidden();
        $this->assertAuthenticatedAs($owner);
        $this->post('/platform/return')->assertForbidden();
    }

    public function test_guests_and_store_owners_cannot_use_store_actions(): void
    {
        $s = $this->inDemoStore();
        $ref = $s->ref_code;
        $this->post('/platform/stores', ['name' => 'x'])->assertRedirect('/platform/login');
        $this->delete("/platform/stores/{$ref}")->assertRedirect('/platform/login');

        $owner = User::where('store_id', $s->id)->where('role', 'owner')->firstOrFail();
        $this->actingAs($owner)->get('/platform/stores/create')->assertForbidden();
        $this->actingAs($owner)->post('/platform/stores', ['name' => 'x'])->assertForbidden();
        $this->actingAs($owner)->put("/platform/stores/{$ref}", ['name' => 'x'])->assertForbidden();
        $this->actingAs($owner)->delete("/platform/stores/{$ref}")->assertForbidden();
        $this->actingAs($owner)->post("/platform/stores/{$ref}/manage")->assertForbidden();
        $this->assertNotNull(Store::find($s->id));
    }
}
