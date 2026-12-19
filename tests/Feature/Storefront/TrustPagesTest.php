<?php

namespace Tests\Feature\Storefront;

use App\Models\Page;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_trust_pages_linked_in_footer(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        $html = $this->get("/s/{$store->ref_code}")->assertOk()->getContent();
        foreach (['about', 'faq', 'shipping', 'returns', 'payment_safety', 'terms', 'privacy'] as $key) {
            $this->assertStringContainsString("/s/{$store->ref_code}/page/{$key}", $html);
            $this->get("/s/{$store->ref_code}/page/{$key}")->assertOk();
        }
        $this->assertStringContainsString("/s/{$store->ref_code}/contact", $html);
        $this->get("/s/{$store->ref_code}/page/contact")->assertNotFound();
        $this->get("/s/{$store->ref_code}/page/nope")->assertNotFound();
    }

    public function test_page_markdown_strips_raw_html(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        Page::where('key', 'about')->update(['body' => "**bold** <script>alert(1)</script> [x](javascript:alert(1))"]);
        $html = $this->get("/s/{$store->ref_code}/page/about")->assertOk()->getContent();
        $this->assertStringContainsString('<strong>bold</strong>', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function test_contact_shows_hours_and_whatsapp(): void
    {
        $store = $this->inDemoStore();
        app(CurrentStore::class)->set($store);
        $store->settings->update(['whatsapp_number' => '+2207012345', 'opening_hours' => 'Mon-Sat 8-20', 'plus_code' => 'ABCD+12', 'email' => 'hi@example.test']);
        $this->get("/s/{$store->ref_code}/contact")->assertOk()
            ->assertSee('Mon-Sat 8-20')->assertSee('ABCD+12')->assertSee('hi@example.test')->assertSee('wa.me/2207012345', false);
    }
}
