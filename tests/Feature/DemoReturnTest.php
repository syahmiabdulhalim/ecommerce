<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DemoReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_sets_the_store_cookie(): void
    {
        $this->inDemoStore();
        $r = $this->post('/demo/start');
        $new = Store::where('is_demo', true)->latest('id')->first();
        $r->assertCookie('demo_store', $new->ref_code);
        $this->assertTrue($r->getCookie('demo_store', false)->isHttpOnly());
    }

    public function test_landing_offers_continue_for_a_live_store_only(): void
    {
        $s = $this->inDemoStore();
        $this->withCookie('demo_store', $s->ref_code)->get('/')
            ->assertSee(__('store.demo_continue'))->assertSee(__('store.demo_start_fresh'))
            ->assertSee("/s/{$s->ref_code}/admin", false)->assertSee('24 hours');

        $template = config('store.demo.template_ref');
        foreach (['NOPE2345', $template, 'bad ref!'] as $ref) {
            $this->withCookie('demo_store', $ref)->get('/')->assertDontSee(__('store.demo_continue'))->assertCookieExpired('demo_store');
        }
        $this->withUnencryptedCookie('demo_store', $s->ref_code)->get('/')->assertDontSee(__('store.demo_continue'));

        $s->update(['last_activity_at' => now()->subHours(25)]);
        $this->withCookie('demo_store', $s->ref_code)->get('/')->assertDontSee(__('store.demo_continue'));

        $client = Store::factory()->create(['is_demo' => false, 'ref_code' => 'CLNTSHP2']);
        StoreSettings::factory()->create(['store_id' => $client->id]);
        $this->withCookie('demo_store', $client->ref_code)->get('/')->assertDontSee(__('store.demo_continue'));
    }

    public function test_plain_start_with_live_cookie_returns_without_cloning_or_limiting(): void
    {
        $s = $this->inDemoStore();
        $this->withCookie('demo_store', $s->ref_code)->post('/demo/start')->assertRedirect("/s/{$s->ref_code}/admin");
        $this->assertSame(2, Store::count());
        $this->assertSame(0, RateLimiter::attempts('demo-start:127.0.0.1'));
        $this->assertGuest();
    }

    public function test_fresh_start_clones_and_fresh_must_be_boolean(): void
    {
        $s = $this->inDemoStore();
        $this->withCookie('demo_store', $s->ref_code)->post('/demo/start', ['fresh' => 'yes please'])->assertSessionHasErrors('fresh');
        $this->assertSame(2, Store::count());

        $r = $this->withCookie('demo_store', $s->ref_code)->post('/demo/start', ['fresh' => '1']);
        $new = Store::where('is_demo', true)->latest('id')->first();
        $this->assertNotSame($s->id, $new->id);
        $r->assertRedirect("/s/{$new->ref_code}")->assertCookie('demo_store', $new->ref_code);
    }
}
