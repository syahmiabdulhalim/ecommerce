<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Admin\AdminTestCase;

/** Branded error pages (shop and admin) and the success flash that becomes the admin's toast. */
class UiStatesTest extends AdminTestCase
{
    private function inertia(): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()), 'X-Requested-With' => 'XMLHttpRequest'];
    }

    public function test_unknown_shop_page_is_a_branded_404_with_a_way_home(): void
    {
        $this->get("/s/{$this->store->ref_code}/no-such-page")
            ->assertNotFound()
            ->assertSee(__('errors.404.title'))
            ->assertSee(__('errors.back_home'))
            ->assertSee('href="'.url("s/{$this->store->ref_code}").'"', false);
    }

    public function test_each_status_has_its_own_message(): void
    {
        Route::get('__ui/{code}', fn (int $code) => $code === 419 ? throw new TokenMismatchException : abort($code));
        config(['app.debug' => false]);
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->get("/__ui/$code")->assertStatus($code)->assertSee(__("errors.$code.title"))->assertSee(__('errors.back_start'));
        }
    }

    public function test_admin_403_is_the_inertia_error_page_with_a_way_back(): void
    {
        $this->actingAs($this->userWithRole('staff'));
        $this->get($this->url('/settings'), $this->inertia())
            ->assertForbidden()
            ->assertJsonPath('component', 'Error')
            ->assertJsonPath('props.status', 403)
            ->assertJsonPath('props.title', __('errors.403.title'))
            ->assertJsonPath('props.backUrl', url("s/{$this->store->ref_code}/admin"));

        // without Inertia the same refusal is the Blade page
        $this->get($this->url('/settings'))->assertForbidden()->assertSee(__('errors.403.title'))->assertSee(__('errors.back_admin'));
    }

    public function test_expired_admin_form_goes_back_with_a_message(): void
    {
        Route::post('__ui/expired', fn () => throw new TokenMismatchException);
        $this->from($this->url('/products'))->post('/__ui/expired', [], $this->inertia())
            ->assertRedirect($this->url('/products'))
            ->assertSessionHas('error', __('errors.419.hint'));
    }

    public function test_saves_flash_a_success_message_for_the_toast(): void
    {
        $this->actingAs($this->userWithRole('owner'));
        $this->post($this->url('/users'), ['name' => 'Awa', 'email' => 'awa@example.test', 'role' => 'staff'])
            ->assertSessionHas('success', __('admin.users.added'));
        $this->post($this->url('/shipping'), ['name' => 'Bakau', 'type' => 'delivery', 'fee' => '50', 'sort' => 0, 'is_active' => true])
            ->assertSessionHas('success', __('admin.shipping.saved'));

        // and the flash reaches the admin page as a shared prop
        $this->withSession(['success' => 'Saved.'])->get($this->url('/products'), $this->inertia())->assertJsonPath('props.flash.success', 'Saved.');
    }

    public function test_invalid_save_flashes_no_success_and_keeps_errors(): void
    {
        $this->actingAs($this->userWithRole('owner'));
        $this->post($this->url('/users'), ['name' => '', 'email' => 'not-an-email', 'role' => 'boss'])
            ->assertSessionHasErrors(['name', 'email', 'role'])
            ->assertSessionMissing('success');
        $this->assertDatabaseMissing('users', ['email' => 'not-an-email']);
    }
}
