<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\ThemePreview;
use Illuminate\Support\Facades\URL;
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

    private const DRAFT = ['primary' => '#6A1B9A', 'accent' => '#F48FB1', 'background' => '#FFFFFF', 'primary_text' => 'white', 'accent_text' => 'black'];

    private function draftSrc(User $user, string $page = 'home'): string
    {
        $props = $this->actingAs($user)->get($this->url('/preview?'.http_build_query(['primary' => '6a1b9a', 'accent' => '#f48fb1', 'background' => '#fff', 'page' => $page])))
            ->assertInertia(fn (Assert $p) => $p->where('draft', true)->where('draftInvalid', false))
            ->viewData('page')['props'];

        return collect($props['pages'])->firstWhere('key', $page)['src'];
    }

    public function test_shop_shows_draft_colours_only_to_the_admin_with_a_valid_link(): void
    {
        $owner = $this->userWithRole('owner');
        $saved = $this->store->settings->theme;
        $src = $this->draftSrc($owner);

        $this->actingAs($owner)->get($src)->assertOk()->assertSee('--brand:#6A1B9A', false)->assertSee(__('store.preview_bar'))
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertSame($saved, $this->store->settings->fresh()->theme, 'a preview never saves');

        // Staff and viewers can preview too; the signed link is theirs only.
        $staff = $this->userWithRole('staff');
        $this->actingAs($staff)->get($this->draftSrc($staff, 'cart'))->assertSee('--brand:#6A1B9A', false);
        $this->actingAs($staff)->get($src)->assertDontSee('--brand:#6A1B9A', false)->assertDontSee(__('store.preview_bar'));
    }

    public function test_shop_ignores_drafts_for_guests_other_stores_tampering_and_expiry(): void
    {
        $owner = $this->userWithRole('owner');
        $src = $this->draftSrc($owner);
        $dont = fn ($r) => $r->assertOk()->assertDontSee('--brand:#6A1B9A', false)->assertDontSee(__('store.preview_bar'));

        auth()->logout();
        $dont($this->get($src));

        $other = $this->inDemoStore('other');
        $dont($this->actingAs(User::factory()->create(['store_id' => $other->id, 'role' => 'owner']))->get($src));

        $dont($this->actingAs($owner)->get(str_replace('6A1B9A', '000000', $src)));
        $dont($this->actingAs($owner)->get(preg_replace('/draft_user=\d+/', 'draft_user=999', $src)));
        $dont($this->actingAs($owner)->get('/s/'.$this->store->ref_code.'?'.http_build_query(['draft' => self::DRAFT, 'draft_user' => $owner->id, 'draft_store' => $this->store->id])));

        $this->travel(ThemePreview::MINUTES + 1)->minutes();
        $dont($this->actingAs($owner)->get($src));
    }

    public function test_signed_link_for_another_store_is_ignored(): void
    {
        $owner = $this->userWithRole('owner');
        $other = $this->inDemoStore('other');
        // A correctly signed link naming the other store (or a user of it) still shows saved colours here.
        $src = URL::temporarySignedRoute('store.home', now()->addMinutes(5), ['ref' => $this->store->ref_code, 'draft' => self::DRAFT, 'draft_user' => $owner->id, 'draft_store' => $other->id]);
        $this->actingAs($owner)->get($src)->assertDontSee('--brand:#6A1B9A', false);
    }

    public function test_invalid_draft_colours_are_ignored_with_a_notice(): void
    {
        $owner = $this->userWithRole('owner');
        foreach (['primary=zzz&accent=%23F48FB1&background=%23FFFFFF', 'primary=%23FFFF00&accent=%23F48FB1&background=%23FFFFFF&primary_text=white', 'primary[]=x', 'primary=%236A1B9A&accent=%23F48FB1&background=%23000000'] as $q) {
            $this->actingAs($owner)->get($this->url('/preview?'.$q))->assertOk()
                ->assertInertia(fn (Assert $p) => $p->where('draft', false)->where('draftInvalid', true)
                    ->where('pages.0.src', url('/s/'.$this->store->ref_code)));
        }
    }
}
