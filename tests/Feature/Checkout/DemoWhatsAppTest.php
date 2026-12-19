<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Services\WhatsApp;
use Illuminate\Support\Facades\URL;

class DemoWhatsAppTest extends CheckoutTestCase
{
    private function placedPageUrl(): string
    {
        return $this->place()->json('redirect_url');
    }

    public function test_panel_shown_without_number_and_post_saves_and_redirects(): void
    {
        $this->get($this->placedPageUrl())->assertOk()
            ->assertSee('Enter your WhatsApp number to receive this order like a shop owner');

        $o = Order::first();
        $signed = URL::signedRoute('store.demo.whatsapp', ['number' => $o->number, 'ref' => $this->store->ref_code]);
        $r = $this->post($signed, ['whatsapp_number' => '701 2345']);
        $this->assertSame('+2207012345', $this->store->settings->fresh()->whatsapp_number);
        $r->assertRedirect(WhatsApp::link('+2207012345', WhatsApp::orderMessage($o)));
        $this->assertStringStartsWith('https://wa.me/2207012345?text=', $r->headers->get('Location'));
    }

    public function test_requires_signature_and_valid_number(): void
    {
        $this->place()->assertOk();
        $o = Order::first();
        $this->post($this->url("orders/{$o->number}/whatsapp"), ['whatsapp_number' => '7012345'])->assertForbidden();
        $signed = URL::signedRoute('store.demo.whatsapp', ['number' => $o->number, 'ref' => $this->store->ref_code]);
        $this->post($signed, ['whatsapp_number' => '12'])->assertSessionHasErrors('whatsapp_number');
        $this->post($signed, [])->assertSessionHasErrors('whatsapp_number');
        $this->post($signed, ['whatsapp_number' => str_repeat('7', 31)])->assertSessionHasErrors('whatsapp_number');
        $this->post($signed, ['whatsapp_number' => ['7012345']])->assertSessionHasErrors('whatsapp_number');
        $this->assertNull($this->store->settings->fresh()->whatsapp_number);
    }

    public function test_route_404_in_client_mode(): void
    {
        config(['store.mode' => 'client']);
        $this->reloadRoutes();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('store.demo.whatsapp'));
    }
}
