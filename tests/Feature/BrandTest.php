<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GaMaWorks on the platform layer only; shops keep their own name, with a quiet credit in the demo banner. */
class BrandTest extends TestCase
{
    use RefreshDatabase;

    private const LOGO = '<img src="'.'%s/brand/gamaworks-mark.png" width="40" height="40" alt="GaMaWorks logo">';

    private function seesBrand(string $html): void
    {
        $this->assertStringContainsString(sprintf(self::LOGO, url('')), $html);
        $this->assertStringContainsString('<span>GaMaWorks</span>', $html);
        $this->assertMatchesRegularExpression('#<title>[^<]+ · GaMaWorks</title>#', $html);
        $this->assertStringContainsString('apple-touch-icon.png', $html);
        $this->assertStringContainsString('class="site platform"', $html);
    }

    public function test_landing_expired_and_platform_pages_carry_the_brand(): void
    {
        $store = $this->inDemoStore();
        $this->seesBrand($this->get('/')->assertOk()->getContent());
        $this->seesBrand($this->get('/platform/login')->assertOk()->getContent());

        $platform = User::factory()->create(['role' => 'platform', 'store_id' => null]);
        $this->seesBrand($this->actingAs($platform)->get('/platform')->assertOk()->getContent());

        $store->forceFill(['last_activity_at' => now()->subDays(3)])->save();
        auth()->logout();
        $this->seesBrand($this->get("/s/{$store->ref_code}")->assertStatus(410)->getContent());
    }

    public function test_shops_keep_their_own_name_and_the_demo_banner_credits_gamaworks_in_demo_mode_only(): void
    {
        $store = $this->inDemoStore();
        $html = $this->get("/s/{$store->ref_code}")->assertOk()->getContent();
        $this->assertStringContainsString(__('store.demo_by'), $html);
        $this->assertStringNotContainsString('gamaworks-mark.png', $html);
        $this->assertStringNotContainsString('class="site platform"', $html);

        config(['store.mode' => 'client']);
        $banner = view('store.partials.demo-banner')->render();
        $this->assertStringContainsString(__('store.demo_banner'), $banner);
        $this->assertStringNotContainsString(__('store.demo_by'), $banner);
    }

    public function test_brand_files_exist(): void
    {
        foreach (['brand/gamaworks-mark.png', 'brand/gamaworks-mark-512.png', 'brand/gamaworks-logo.png', 'favicon.ico', 'apple-touch-icon.png', 'og-demo.png'] as $f) {
            $this->assertFileExists(public_path($f));
        }
        [$w, $h] = getimagesize(public_path('og-demo.png'));
        $this->assertSame([1200, 630], [$w, $h]);
    }
}
