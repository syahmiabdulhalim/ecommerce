<?php

namespace Tests\Feature\Admin;

use App\Models\Store;
use App\Models\StoreSettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

class DemoAccountsTest extends AdminTestCase
{
    private function demoUser(string $role): User
    {
        return User::where('store_id', $this->store->id)->where('role', $role)->sole();
    }

    public function test_clone_creates_three_role_accounts_sharing_an_encrypted_password(): void
    {
        $ref = strtolower($this->store->ref_code);
        $password = $this->store->fresh()->demo_password;

        $this->assertSame(12, strlen($password));
        $this->assertNotSame($password, DB::table('stores')->where('id', $this->store->id)->value('demo_password'));
        $this->assertArrayNotHasKey('demo_password', $this->store->fresh()->toArray());
        foreach (['owner', 'staff', 'viewer'] as $role) {
            $u = $this->demoUser($role);
            $this->assertSame("$role@$ref.demo", $u->email);
            $this->assertTrue(Hash::check($password, $u->password));
        }
        $this->assertNull(Store::where('is_template', true)->value('demo_password'));
    }

    public function test_login_page_lists_accounts_in_demo_mode_but_never_in_shared_props(): void
    {
        $password = $this->store->fresh()->demo_password;
        $this->get($this->url('/login'))->assertInertia(fn (Assert $p) => $p
            ->has('demoAccounts', 3)
            ->where('demoAccounts.0.role', 'owner')
            ->where('demoAccounts.1.email', $this->demoUser('staff')->email)
            ->where('demoAccounts.2.password', $password)
            ->where('store', fn ($s) => ! str_contains(json_encode($s), $password))
        );
        // Other pages never carry it.
        $this->actingAs($this->demoUser('owner'))->get($this->url())->assertDontSee($password, false);
    }

    public function test_no_accounts_without_a_stored_password(): void
    {
        $this->store->update(['demo_password' => null]);
        $this->get($this->url('/login'))->assertInertia(fn (Assert $p) => $p->where('demoAccounts', null)->has('demo.email'));
    }

    public function test_no_accounts_in_client_mode(): void
    {
        $store = Store::factory()->create(['domain' => 'shop.example.test', 'is_demo' => true, 'demo_password' => 'should-not-leak']);
        StoreSettings::factory()->create(['store_id' => $store->id]);
        config(['store.mode' => 'client']);
        $this->reloadRoutes();

        $this->get('http://shop.example.test/admin/login')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('demoAccounts', null))
            ->assertDontSee('should-not-leak', false);
    }

    public function test_each_demo_account_logs_in_and_viewer_stays_read_only(): void
    {
        $password = $this->store->fresh()->demo_password;
        foreach (['owner', 'staff', 'viewer'] as $role) {
            $u = $this->demoUser($role);
            $this->post($this->url('/login'), ['email' => $u->email, 'password' => $password])->assertRedirect(url($this->url()));
            $this->assertAuthenticatedAs($u);
            $this->post($this->url('/logout'));
        }

        $this->actingAs($this->demoUser('viewer'))->post($this->url('/products'), ['name' => 'X'])->assertForbidden();
    }
}
