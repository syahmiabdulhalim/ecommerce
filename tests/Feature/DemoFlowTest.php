<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Store;
use App\Models\User;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoFlowTest extends TestCase
{
    use RefreshDatabase;

    private function seedTemplateOnly(): void
    {
        config(['store.mode' => 'demo']);
        $this->reloadRoutes();
        Storage::fake('public');
        app(TemplateStoreSeeder::class)->withImageSize(240)->run();
    }

    public function test_landing_does_not_create_store(): void
    {
        $this->seedTemplateOnly();
        $this->get('/')->assertOk()->assertSee('og:title', false);
        $this->assertSame(1, Store::count());
    }

    public function test_start_creates_store_logs_in_owner_and_keeps_tag(): void
    {
        $this->seedTemplateOnly();
        $r = $this->post('/demo/start', ['p' => 'ali-banjul']);
        $s = Store::where('is_demo', true)->first();
        $r->assertRedirect("/s/{$s->ref_code}");
        $this->assertSame('ali-banjul', $s->prospect_tag);
        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'owner@'.strtolower($s->ref_code).'.demo')->value('remember_token'));
        $r->assertCookie(\Auth::guard()->getRecallerName());
        $this->get("/s/{$s->ref_code}")->assertOk()->assertSee('owner@'.strtolower($s->ref_code).'.demo');
    }

    public function test_start_with_bad_tag_never_errors(): void
    {
        $this->seedTemplateOnly();
        $this->post('/demo/start', ['p' => str_repeat('a', 65)])->assertSessionHasErrors('p');
        $this->post('/demo/start', ['p' => ['x']])->assertSessionHasErrors('p');
        $this->assertSame(1, Store::count());
        $this->get('/?p[]=x')->assertOk();
        $this->get('/?p='.str_repeat('a', 100))->assertOk()->assertDontSee(str_repeat('a', 65));
    }

    public function test_start_is_rate_limited_per_ip(): void
    {
        $this->seedTemplateOnly();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/demo/start')->assertRedirect();
        }
        $this->post('/demo/start')->assertStatus(429)->assertSee('Too many demos were started from this connection', false);
    }

    public function test_template_not_reachable(): void
    {
        $this->seedTemplateOnly();
        $this->get('/s/TEMPLATE')->assertNotFound();
        $this->get('/s/NOPE1234')->assertNotFound();
    }

    public function test_expired_store_shows_expired_page_not_error(): void
    {
        $s = $this->inDemoStore();
        $s->update(['last_activity_at' => now()->subHours(25)]);
        $this->get("/s/{$s->ref_code}")->assertStatus(410)->assertSee(__('store.demo_expired_cta'));
        $this->get("/s/{$s->ref_code}/admin")->assertStatus(410);
        $this->get("/s/{$s->ref_code}/whatever")->assertStatus(410);
        $this->post("/s/{$s->ref_code}/admin")->assertStatus(410);
    }

    public function test_activity_is_touched_at_most_every_five_minutes(): void
    {
        $s = $this->inDemoStore();
        $s->update(['last_activity_at' => now()->subHours(2)]);
        $this->get("/s/{$s->ref_code}")->assertOk();
        $this->assertTrue($s->fresh()->last_activity_at->gt(now()->subMinute()));

        $recent = now()->subMinutes(2)->startOfSecond();
        $s->update(['last_activity_at' => $recent]);
        $this->get("/s/{$s->ref_code}")->assertOk();
        $this->assertTrue($s->fresh()->last_activity_at->equalTo($recent));
    }

    public function test_prune_deletes_rows_and_files_of_expired_stores_only(): void
    {
        $old = $this->inDemoStore();
        $fresh = app(\App\Demo\DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $old->update(['last_activity_at' => now()->subHours(25)]);
        Store::where('is_template', true)->update(['last_activity_at' => now()->subDays(30)]);
        Storage::disk('public')->put("stores/{$old->id}/x.txt", 'x');
        Storage::disk('public')->put("stores/{$fresh->id}/x.txt", 'x');

        Artisan::call('demo:prune');

        $this->assertNull(Store::find($old->id));
        $this->assertSame(0, Category::withoutGlobalScopes()->where('store_id', $old->id)->count());
        $this->assertSame(0, User::where('store_id', $old->id)->count());
        $this->assertSame(0, \App\Models\Product::withoutGlobalScopes()->where('store_id', $old->id)->count());
        Storage::disk('public')->assertMissing("stores/{$old->id}/x.txt");
        $this->assertNotNull(Store::find($fresh->id));
        $this->assertGreaterThan(0, Category::withoutGlobalScopes()->where('store_id', $fresh->id)->count());
        Storage::disk('public')->assertExists("stores/{$fresh->id}/x.txt");
        $this->assertNotNull(Store::where('is_template', true)->first());
    }

    public function test_kept_store_survives_prune_and_stays_open_until_keep_until(): void
    {
        $kept = $this->inDemoStore();
        $kept->update(['last_activity_at' => now()->subDays(3), 'keep_until' => now()->addDay()]);

        Artisan::call('demo:prune');
        $this->assertNotNull(Store::find($kept->id));
        $this->get("/s/{$kept->ref_code}")->assertOk();

        $this->travel(2)->days();
        $this->get("/s/{$kept->ref_code}")->assertStatus(410);
        Artisan::call('demo:prune');
        $this->assertNull(Store::find($kept->id));
    }

    public function test_demo_pages_have_banner_and_noindex(): void
    {
        $s = $this->inDemoStore();
        $this->get("/s/{$s->ref_code}")->assertSee('DEMO')->assertSee('noindex', false);
        $this->actingAs(User::where('store_id', $s->id)->first())
            ->get("/s/{$s->ref_code}/admin")->assertOk()->assertSee('DEMO')->assertSee('noindex', false);
    }

    public function test_client_mode_resolves_store_by_domain(): void
    {
        $store = Store::factory()->create(['domain' => 'shop.example.test', 'is_demo' => false]);
        \App\Models\StoreSettings::factory()->create(['store_id' => $store->id]);
        config(['store.mode' => 'client']);
        $this->reloadRoutes();

        $this->get('http://shop.example.test/')->assertOk()->assertDontSee('noindex', false);
        $this->get('http://unknown.example.test/')->assertNotFound();
    }

    public function test_admin_is_refused_to_users_of_other_stores_and_platform_users(): void
    {
        $a = $this->inDemoStore();
        $b = app(\App\Demo\DemoStoreCloner::class)->clone(Store::where('is_template', true)->first(), null)['store'];
        $ownerA = User::where('store_id', $a->id)->first();

        $this->actingAs($ownerA)->get("/s/{$a->ref_code}/admin")->assertOk();
        $this->actingAs($ownerA)->get("/s/{$b->ref_code}/admin")->assertForbidden();
        $platform = User::factory()->create(['store_id' => null]);
        $this->actingAs($platform)->get("/s/{$a->ref_code}/admin")->assertForbidden();
    }

    public function test_every_admin_route_requires_store_membership(): void
    {
        $this->inDemoStore();
        $admin = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with((string) $r->getName(), 'admin.'));
        $this->assertNotEmpty($admin);
        foreach ($admin as $route) {
            $this->assertContains('store.member', $route->gatherMiddleware(), $route->getName());
            $this->assertContains('auth', $route->gatherMiddleware(), $route->getName());
        }
    }

    public function test_og_image_exists(): void
    {
        $this->assertFileExists(public_path('og-demo.png'));
    }
}
