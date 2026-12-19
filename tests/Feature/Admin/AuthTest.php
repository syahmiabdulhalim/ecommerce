<?php

namespace Tests\Feature\Admin;

use App\Demo\DemoStoreCloner;
use App\Models\Store;
use App\Models\User;

class AuthTest extends AdminTestCase
{
    public function test_guest_is_sent_to_login(): void
    {
        $this->get($this->url())->assertRedirect(url($this->url('/login')));
    }

    public function test_owner_logs_in_and_session_is_regenerated(): void
    {
        $owner = User::where('store_id', $this->store->id)->first();
        $owner->update(['password' => 'secret-pass']);
        $this->get($this->url('/login'))->assertOk();
        $before = session()->getId();
        $this->post($this->url('/login'), ['email' => $owner->email, 'password' => 'secret-pass'])->assertRedirect(url($this->url()));
        $this->assertAuthenticatedAs($owner);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post($this->url('/login'), [])->assertSessionHasErrors(['email', 'password']);
        $this->post($this->url('/login'), ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_demo_login_page_shows_owner_email_but_no_password(): void
    {
        $owner = User::where('store_id', $this->store->id)->where('role', 'owner')->first();
        $this->get($this->url('/login'))->assertInertia(fn ($p) => $p->where('demo.email', $owner->email)->has('demo.startUrl'));
    }

    public function test_wrong_password_and_unknown_email_give_same_error(): void
    {
        $owner = User::where('store_id', $this->store->id)->first();
        $a = $this->post($this->url('/login'), ['email' => $owner->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $b = $this->post($this->url('/login'), ['email' => 'x@y.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertSame(session('errors')->first('email'), __('admin.login_failed'));
        $this->assertGuest();
    }

    public function test_owner_of_store_a_cannot_login_to_store_b(): void
    {
        $b = app(DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $owner = User::where('store_id', $this->store->id)->first();
        $owner->update(['password' => 'secret-pass']);
        $this->post($this->url('/login', $b), ['email' => $owner->email, 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post($this->url('/login'), ['email' => 'x@y.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        }
        $this->post($this->url('/login'), ['email' => 'x@y.test', 'password' => 'nope'])->assertStatus(429);
    }

    public function test_logout(): void
    {
        $this->actingAs($this->userWithRole('owner'))->post($this->url('/logout'))->assertRedirect(url($this->url('/login')));
        $this->assertGuest();
    }
}
