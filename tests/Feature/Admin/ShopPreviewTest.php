<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class ShopPreviewTest extends AdminTestCase
{
    public function test_admin_pages_share_the_storefront_home_url(): void
    {
        $this->actingAs($this->userWithRole('viewer'))->get($this->url())
            ->assertInertia(fn (Assert $p) => $p->where('shopUrl', url('/s/'.$this->store->ref_code)));
    }

    public function test_preview_page_renders_for_every_role(): void
    {
        foreach (['owner', 'staff', 'viewer'] as $role) {
            $this->actingAs($this->userWithRole($role))->get($this->url('/preview'))->assertOk()
                ->assertInertia(fn (Assert $p) => $p->component('Preview')
                    ->where('device', null)->where('page', 'home')
                    ->where('pages.0.src', url('/s/'.$this->store->ref_code))
                    ->where('pages', fn ($pages) => collect($pages)->pluck('key')->all() === ['home', 'category', 'product', 'cart']));
        }
    }

    public function test_preview_page_refuses_guests_and_other_stores(): void
    {
        $this->get($this->url('/preview'))->assertRedirect();
        $other = $this->inDemoStore('other');
        $this->actingAs(User::factory()->create(['store_id' => $other->id, 'role' => 'owner']))
            ->get($this->url('/preview'))->assertForbidden();
    }

    public function test_preview_params_are_validated(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner)->get($this->url('/preview?device=tablet&page=cart'))
            ->assertInertia(fn (Assert $p) => $p->where('device', 'tablet')->where('page', 'cart'));
        foreach (['?device=watch&page=admin', '?device[]=phone&page[]=cart', '?device=<b>&page=%00'] as $q) {
            $this->actingAs($owner)->get($this->url('/preview'.$q))->assertOk()
                ->assertInertia(fn (Assert $p) => $p->where('device', null)->where('page', 'home'));
        }
    }

    public function test_shop_may_be_framed_by_its_own_origin_only(): void
    {
        $this->get('/s/'.$this->store->ref_code)->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }
}
