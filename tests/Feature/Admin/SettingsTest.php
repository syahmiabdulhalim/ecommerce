<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Support\Contrast;
use App\Support\Theme;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SettingsTest extends AdminTestCase
{
    private function owner()
    {
        return $this->actingAs($this->userWithRole('owner'));
    }

    private function general(array $over = []): array
    {
        return $over + ['business_name' => 'Kairaba Mart', 'tagline' => 'Fresh', 'email' => 'a@b.gm', 'phone' => '7012345', 'whatsapp_number' => '7012345',
            'address' => 'Kairaba Ave', 'plus_code' => '', 'opening_hours' => 'Mon-Sat', 'hero_text' => '', 'currency_code' => 'GMD',
            'currency_symbol' => 'D', 'currency_format' => '{code} {amount}', 'currency_display_decimals' => 0];
    }

    public function test_contrast_ratio(): void
    {
        $this->assertEqualsWithDelta(21.0, Contrast::ratio('#000000', '#FFFFFF'), 0.001);
    }

    public function test_theme_low_contrast_rejected_and_good_theme_saved(): void
    {
        // Yellow can carry black text but not white: an override to white fails with a message naming the text.
        $bad = ['primary' => '#FFFF00', 'accent' => '#C66B1B', 'background' => '#FFFFFF', 'primary_text' => 'white'];
        $this->owner()->post($this->url('/settings/theme'), $bad)->assertSessionHasErrors(['primary' => __('admin.settings.contrast_primary', ['text' => 'white', 'ratio' => '1.0', 'min' => 4.5])]);
        $this->assertNull($this->store->settings->fresh()->theme['primary_text'] ?? null);

        $this->owner()->post($this->url('/settings/theme'), ['primary_text' => ''] + $bad)->assertSessionHasNoErrors();
        $this->assertSame('#FFFF00', $this->store->settings->fresh()->theme['primary']);
        $this->assertSame('black', $this->store->settings->fresh()->theme['primary_text']);
        $this->assertTrue(AuditLog::where('action', 'settings.theme_updated')->exists());
    }

    public function test_theme_invalid_input(): void
    {
        $this->owner()->post($this->url('/settings/theme'), ['primary' => 'red', 'accent' => '#12', 'background' => '', 'primary_text' => 'pink', 'accent_text' => 'grey'])
            ->assertSessionHasErrors(['primary' => __('admin.settings.hex_invalid'), 'accent', 'background', 'primary_text', 'accent_text']);
    }

    public function test_theme_hex_normalised_before_saving(): void
    {
        $this->owner()->post($this->url('/settings/theme'), ['primary' => '2e7d32', 'accent' => '#f29', 'background' => ' fff '])->assertSessionHasNoErrors();
        $theme = $this->store->settings->fresh()->theme;
        $this->assertSame(['#2E7D32', '#FF2299', '#FFFFFF'], [$theme['primary'], $theme['accent'], $theme['background']]);
    }

    public function test_mid_tone_accent_passes_with_automatic_black_text(): void
    {
        $this->owner()->post($this->url('/settings/theme'), ['primary' => '#2E7D32', 'accent' => '#F29C0C', 'background' => '#FFFFFF'])->assertSessionHasNoErrors();
        $theme = $this->store->settings->fresh()->theme;
        $this->assertSame(['white', 'black'], [$theme['primary_text'], $theme['accent_text']]);
        $this->assertStringContainsString('--on-accent:#000000', $this->get('/s/'.$this->store->ref_code)->getContent());
        // The form shows an automatic choice as Auto, an override as itself.
        $this->owner()->get($this->url('/settings/theme'))->assertInertia(fn ($p) => $p->where('values.accent_text', '')->has('presets', 6));
    }

    public function test_dark_background_rejected(): void
    {
        $this->owner()->post($this->url('/settings/theme'), ['primary' => '#2E7D32', 'accent' => '#F29C0C', 'background' => '#333333'])->assertSessionHasErrors('background');
    }

    public function test_every_preset_saves(): void
    {
        foreach (Theme::PRESETS as $key => $preset) {
            $this->owner()->post($this->url('/settings/theme'), $preset)->assertSessionHasNoErrors();
            $this->assertSame($preset['primary'], $this->store->settings->fresh()->theme['primary'], $key);
            $this->assertNotNull(__("admin.settings.preset_names.$key"));
        }
    }

    public function test_old_theme_with_one_button_text_still_renders(): void
    {
        $this->store->settings->update(['theme' => ['primary' => '#FFFF00', 'accent' => '#FFEE00', 'background' => '#FFFFFF', 'button_text' => 'black']]);
        $html = $this->get('/s/'.$this->store->ref_code)->assertOk()->getContent();
        $this->assertStringContainsString('--on-brand:#000000;--on-accent:#000000', $html);
        $this->store->settings->update(['theme' => ['primary' => '#2E7D32']]);
        $this->assertStringContainsString('--on-brand:#FFFFFF', $this->get('/s/'.$this->store->ref_code)->getContent());
    }

    public function test_general_saved_normalized_and_visible_on_storefront_immediately(): void
    {
        $this->get('/s/'.$this->store->ref_code)->assertDontSee('Kairaba Mart');
        $this->owner()->post($this->url('/settings/general'), $this->general())->assertSessionHasNoErrors();
        $this->assertSame('+2207012345', $this->store->settings->fresh()->whatsapp_number);
        $this->get('/s/'.$this->store->ref_code)->assertSee('Kairaba Mart');
        $this->assertTrue(AuditLog::where('action', 'settings.general_updated')->exists());
    }

    public function test_general_invalid_input(): void
    {
        $this->owner()->post($this->url('/settings/general'), $this->general(['business_name' => '', 'whatsapp_number' => '123', 'email' => 'nope',
            'currency_code' => 'gmd1', 'currency_format' => 'no placeholder', 'currency_display_decimals' => 5]))
            ->assertSessionHasErrors(['business_name', 'whatsapp_number', 'email', 'currency_code', 'currency_format', 'currency_display_decimals']);
        $this->owner()->post($this->url('/settings/general'), $this->general(['business_name' => str_repeat('x', 121), 'address' => str_repeat('x', 300)]))
            ->assertSessionHasErrors(['business_name', 'address']);
    }

    public function test_logo_upload_and_invalid_logo(): void
    {
        $this->owner()->post($this->url('/settings/general'), $this->general(['logo' => UploadedFile::fake()->create('x.txt', 5, 'text/plain')]))->assertSessionHasErrors('logo');
        $this->owner()->post($this->url('/settings/general'), $this->general(['logo' => UploadedFile::fake()->image('l.png', 200, 200)]))->assertSessionHasNoErrors();
        $path = $this->store->settings->fresh()->logo_path;
        $this->assertStringStartsWith("stores/{$this->store->id}/", $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_checkout_money_parsed_and_invalid_rejected(): void
    {
        $ok = ['min_order' => '12.50', 'free_delivery_threshold' => '', 'tax_rate' => '15', 'prices_include_tax' => true];
        $this->owner()->post($this->url('/settings/checkout'), $ok)->assertSessionHasNoErrors();
        $s = $this->store->settings->fresh();
        $this->assertSame(1250, $s->min_order_minor);
        $this->assertNull($s->free_delivery_threshold_minor);
        $this->assertSame(1500, $s->tax_rate_bp);

        $this->owner()->post($this->url('/settings/checkout'), ['min_order' => '-5', 'free_delivery_threshold' => '1.234', 'tax_rate' => '101'])
            ->assertSessionHasErrors(['min_order', 'free_delivery_threshold', 'tax_rate']);
        $this->owner()->post($this->url('/settings/checkout'), ['min_order' => 'abc', 'tax_rate' => 'x'])->assertSessionHasErrors(['min_order', 'tax_rate']);
        $this->assertSame(1250, $s->fresh()->min_order_minor);
    }

    private function methods(array $over = []): array
    {
        return ['methods' => [
            ['key' => 'cod', 'enabled' => true, 'holder_name' => '', 'account_number' => ''],
            array_merge(['key' => 'wave', 'enabled' => true, 'holder_name' => 'Awa', 'account_number' => '+2207000111'], $over),
        ]];
    }

    public function test_payments_saved_and_validated(): void
    {
        $this->owner()->post($this->url('/settings/payments'), $this->methods())->assertSessionHasNoErrors();
        $wave = collect($this->store->settings->fresh()->payment_methods)->firstWhere('key', 'wave');
        $this->assertSame('Awa', $wave['holder_name']);
        $this->assertSame('Wave', $wave['label']);

        $this->owner()->post($this->url('/settings/payments'), $this->methods(['holder_name' => '']))->assertSessionHasErrors('methods.1.holder_name');
        $this->owner()->post($this->url('/settings/payments'), $this->methods(['account_number' => '']))->assertSessionHasErrors('methods.1.account_number');
        $this->owner()->post($this->url('/settings/payments'), $this->methods(['holder_name' => str_repeat('a', 101), 'account_number' => str_repeat('1', 41)]))
            ->assertSessionHasErrors(['methods.1.holder_name', 'methods.1.account_number']);
        $this->owner()->post($this->url('/settings/payments'), $this->methods(['key' => 'bitcoin']))->assertSessionHasErrors('methods.1.key');
        $this->owner()->post($this->url('/settings/payments'), ['methods' => 'x'])->assertSessionHasErrors('methods');
        // A disabled method needs no account details.
        $this->owner()->post($this->url('/settings/payments'), $this->methods(['enabled' => false, 'holder_name' => '', 'account_number' => '']))->assertSessionHasNoErrors();
    }

    public function test_staff_forbidden_and_viewer_cannot_write(): void
    {
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/settings'))->assertForbidden();
        $this->actingAs($this->userWithRole('staff'))->post($this->url('/settings/theme'), [])->assertForbidden();
        foreach (['general', 'theme', 'payments', 'checkout'] as $s) {
            $this->actingAs($this->userWithRole('viewer'))->post($this->url("/settings/$s"), [])->assertForbidden();
        }
        $this->actingAs($this->userWithRole('owner'))->get($this->url('/settings'))->assertOk();
        foreach (['theme', 'payments', 'checkout'] as $s) {
            $this->actingAs($this->userWithRole('owner'))->get($this->url("/settings/$s"))->assertOk();
        }
        $this->actingAs($this->userWithRole('owner'))->get($this->url('/settings/bogus'))->assertNotFound();
    }

    public function test_black_button_text_and_accent_contrast_reach_storefront(): void
    {
        $theme = ['primary' => '#FFFF00', 'accent' => '#FFEE00', 'background' => '#FFFFFF'];
        $this->owner()->post($this->url('/settings/theme'), array_merge($theme, ['accent' => '#222222', 'accent_text' => 'black']))->assertSessionHasErrors('accent');
        $this->owner()->post($this->url('/settings/theme'), $theme)->assertSessionHasNoErrors();
        $html = $this->get('/s/'.$this->store->ref_code)->assertOk()->getContent();
        $this->assertStringContainsString('--on-brand:#000000', $html);
        $this->assertDoesNotMatchRegularExpression('/bg-(brand|accent)[^"]*text-white|text-white[^"]*bg-(brand|accent)/', $html);
        $this->assertStringContainsString('text-on-brand', $html);
    }

    public function test_uploaded_logo_rendered_in_storefront_header(): void
    {
        $this->owner()->post($this->url('/settings/general'), $this->general(['logo' => UploadedFile::fake()->image('l.png', 200, 200)]))->assertSessionHasNoErrors();
        $path = $this->store->settings->fresh()->logo_path;
        $this->get('/s/'.$this->store->ref_code)->assertSee(Storage::disk('public')->url($path), false);
    }
}
