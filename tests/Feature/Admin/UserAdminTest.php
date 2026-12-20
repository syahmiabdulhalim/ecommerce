<?php

namespace Tests\Feature\Admin;

use App\Demo\DemoStoreCloner;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class UserAdminTest extends AdminTestCase
{
    private function owner(): User
    {
        return User::where('store_id', $this->store->id)->where('role', 'owner')->firstOrFail();
    }

    private function body(array $over = []): array
    {
        return $over + ['name' => 'Fatou', 'email' => 'fatou@shop.test', 'role' => 'staff'];
    }

    public function test_owner_creates_staff_who_can_log_in(): void
    {
        $r = $this->actingAs($this->owner())->post($this->url('/users'), $this->body())->assertRedirect(url($this->url('/users')));
        $created = session('created_user');
        $this->assertSame('fatou@shop.test', $created['email']);
        $this->assertGreaterThanOrEqual(16, strlen($created['password']));
        $this->assertDatabaseHas('users', ['store_id' => $this->store->id, 'email' => 'fatou@shop.test', 'role' => 'staff']);
        $this->assertSame('user.created', AuditLog::latest('id')->value('action'));
        $this->assertStringNotContainsString($created['password'], json_encode(AuditLog::latest('id')->first()->toArray()));

        Auth::logout();
        $this->post($this->url('/login'), ['email' => 'fatou@shop.test', 'password' => $created['password']])->assertRedirect();
        $this->assertSame('staff', Auth::user()->role);
    }

    public function test_index_lists_only_this_stores_users(): void
    {
        $other = app(DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $this->actingAs($this->owner())->get($this->url('/users'))->assertOk()
            ->assertInertia(fn ($p) => $p->component('Users/Index')->has('users', 3));
        $this->assertSame(3, User::where('store_id', $other->id)->count());
    }

    public function test_invalid_input_is_rejected(): void
    {
        $o = $this->actingAs($this->owner());
        $count = User::count();
        $o->post($this->url('/users'), [])->assertSessionHasErrors(['name', 'email', 'role']);
        $o->post($this->url('/users'), $this->body(['name' => str_repeat('a', 101), 'email' => 'nope']))->assertSessionHasErrors(['name', 'email']);
        $o->post($this->url('/users'), $this->body(['role' => 'owner']))->assertSessionHasErrors('role');
        $o->post($this->url('/users'), $this->body(['role' => 'platform']))->assertSessionHasErrors('role');
        $o->post($this->url('/users'), $this->body(['email' => ['x'], 'name' => ['y']]))->assertSessionHasErrors(['email', 'name']);
        $this->assertSame($count, User::count());
    }

    public function test_duplicate_email_in_same_store_rejected_but_other_store_allowed(): void
    {
        $o = $this->actingAs($this->owner());
        $o->post($this->url('/users'), $this->body(['email' => $this->owner()->email]))->assertSessionHasErrors('email');

        $other = app(DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $email = User::where('store_id', $other->id)->value('email');
        $o->post($this->url('/users'), $this->body(['email' => $email]))->assertSessionHasNoErrors();
    }

    public function test_staff_and_viewer_cannot_use_users_page(): void
    {
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/users'))->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->post($this->url('/users'), $this->body())->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'fatou@shop.test']);
    }

    public function test_owner_deletes_member_with_audit(): void
    {
        $staff = $this->userWithRole('staff');
        $this->actingAs($this->owner())->delete($this->url("/users/{$staff->id}"))->assertRedirect();
        $this->assertNull(User::find($staff->id));
        $this->assertSame('user.deleted', AuditLog::latest('id')->value('action'));
    }

    public function test_cannot_delete_self_or_owner_or_other_store_user(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->delete($this->url("/users/{$owner->id}"))->assertForbidden();
        $this->assertNotNull(User::find($owner->id));

        $secondOwner = $this->userWithRole('owner');
        $this->actingAs($owner)->delete($this->url("/users/{$secondOwner->id}"))->assertForbidden();

        $other = app(DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $foreign = User::where('store_id', $other->id)->first();
        $this->actingAs($owner)->delete($this->url("/users/{$foreign->id}"))->assertNotFound();
        $this->actingAs($owner)->delete($this->url('/users/999999'))->assertNotFound();
        $this->assertNotNull(User::find($foreign->id));
    }
}
