<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Services\WhatsApp;
use App\Support\Money;

class WhatsAppMessageTest extends CheckoutTestCase
{
    public function test_message_matches_order_page(): void
    {
        $placed = $this->place(['landmark' => 'Near the mosque', 'plus_code' => '6CGM+X8', 'recipient' => ['name' => 'Mum', 'phone' => '7012345', 'area' => 'Brikama']])->assertOk();
        $o = Order::first();
        $total = Money::format($o->total_minor, $this->store->settings);
        $msg = WhatsApp::orderMessage($o);

        $this->assertStringContainsString($total, $msg);
        foreach ([$o->number, 'Near the mosque', '6CGM+X8', 'Mum', 'Wave', 'Awa Jallow', '+2207012345'] as $s) {
            $this->assertStringContainsString($s, $msg);
        }
        $page = $this->get($placed->json('redirect_url'));
        $page->assertOk()->assertSee($total)->assertSee($o->number)
            ->assertSee('Check the account holder name before paying')
            ->assertSee('We will never ask you to pay a different number or for your OTP')
            ->assertSee('Sample Shop Ltd (EXAMPLE)');
    }

    public function test_order_page_requires_signature(): void
    {
        $this->place()->assertOk();
        $this->get($this->url('orders/'.Order::first()->number))->assertForbidden();
    }
}
