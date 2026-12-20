<?php

namespace Tests\Feature\Admin;

use Inertia\Testing\AssertableInertia as Assert;

class ShopPreviewTest extends AdminTestCase
{
    public function test_admin_pages_share_the_storefront_home_url(): void
    {
        $this->actingAs($this->userWithRole('viewer'))->get($this->url())
            ->assertInertia(fn (Assert $p) => $p->where('shopUrl', url('/s/'.$this->store->ref_code)));
    }
}
