<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Pricing;
use App\Services\CartQuoter;
use App\Support\CurrentStore;

class PlaceOrderTest extends CheckoutTestCase
{
    public function test_guest_order_with_phone_only_email_optional_no_postcode(): void
    {
        $r = $this->place()->assertOk();
        $o = Order::firstOrFail();
        $this->assertMatchesRegularExpression('/^ORD-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{6}$/', $o->number);
        $this->assertSame('+2207012345', $o->buyer_phone);
        $this->assertNull($o->buyer_email);
        $this->assertSame('pending_payment', $o->status);
        $this->assertSame('whatsapp', $o->mode);
        $this->assertStringContainsString("/orders/{$o->number}", $r->json('redirect_url'));
        $this->assertStringContainsString('signature=', $r->json('redirect_url'));
    }

    public function test_totals_recomputed_on_server_ignore_client_total(): void
    {
        $this->place(['total_minor' => 1, 'subtotal_minor' => 1, 'lines' => [['variant_id' => $this->variant()->id, 'qty' => 3, 'unit_price_minor' => 1]]])->assertOk();
        $o = Order::firstOrFail();
        $this->assertSame(3 * Pricing::unitPrice($this->variant()), $o->subtotal_minor);
        $this->assertSame($o->subtotal_minor + $o->shipping_minor, $o->total_minor);
        $this->assertEquals($o->subtotal_minor, $o->items()->sum('line_total_minor'));
    }

    public function test_rejects_below_min_order(): void
    {
        $this->place(['lines' => [['variant_id' => $this->variant()->id, 'qty' => 1]]])->assertStatus(422)->assertJsonStructure(['quote' => ['total_text']]);
        $this->assertSame(0, Order::count());
    }

    public function test_price_change_requires_acknowledgement(): void
    {
        $v = $this->variant();
        $lines = [['variant_id' => $v->id, 'qty' => 3, 'seen_unit_price_minor' => Pricing::unitPrice($v) - 500]];
        $this->place(['lines' => $lines])->assertStatus(422)->assertJsonPath('quote.has_price_changes', true);
        $this->assertSame(0, Order::count());
        // Accepting = the client now reports the price it saw; an extra accept flag must not bypass the guard.
        $this->place(['lines' => $lines, 'accept_price_changes' => true])->assertStatus(422);
        $seen = [['variant_id' => $v->id, 'qty' => 3, 'seen_unit_price_minor' => Pricing::unitPrice($v)]];
        $this->place(['lines' => $seen])->assertOk();
        $this->assertSame(1, Order::count());
    }

    public function test_price_change_after_accepting_is_rejected_again(): void
    {
        $v = $this->variant();
        $seen = [['variant_id' => $v->id, 'qty' => 3, 'seen_unit_price_minor' => Pricing::unitPrice($v)]];
        $v->product->update(['price_minor' => $v->product->price_minor + 700]);
        $this->place(['lines' => $seen])->assertStatus(422)->assertJsonPath('quote.has_price_changes', true);
        $this->assertSame(0, Order::count());
    }

    public function test_unavailable_line_is_rejected_with_quote(): void
    {
        $this->place(['lines' => [['variant_id' => 999999, 'qty' => 3]]])->assertStatus(422)->assertJsonPath('quote.lines.0.available', false);
    }

    public function test_recipient_fields_structured_when_toggle_on(): void
    {
        $this->place(['recipient' => ['name' => 'Mum', 'phone' => '+220 701-2345', 'area' => 'Brikama', 'landmark' => 'Blue gate']])->assertOk();
        $this->assertSame(['name' => 'Mum', 'phone' => '+2207012345', 'area' => 'Brikama', 'landmark' => 'Blue gate', 'plus_code' => null], Order::first()->recipient);

        $this->place(['recipient' => ['name' => 'Mum', 'phone' => '12']])->assertStatus(422)->assertJsonValidationErrors(['recipient.phone', 'recipient.area']);
    }

    public function test_same_idempotency_key_returns_same_order(): void
    {
        $p = $this->payload();
        $a = $this->postJson($this->url('checkout'), $p)->assertOk();
        $b = $this->postJson($this->url('checkout'), $p)->assertOk();
        $this->assertSame(1, Order::count());
        $this->assertSame($a->json('redirect_url'), $b->json('redirect_url'));
    }

    public function test_snapshot_survives_product_price_change(): void
    {
        $this->place()->assertOk();
        $before = Order::first()->items()->first()->unit_price_minor;
        $this->variant()->update(['price_minor' => 1]);
        Product::where('slug', 'rice-5kg-sample')->update(['name' => 'Renamed']);
        $item = Order::first()->items()->first();
        $this->assertSame($before, $item->unit_price_minor);
        $this->assertNotSame('Renamed', $item->product_name);
    }

    public function test_stock_not_deducted_on_place(): void
    {
        $stock = $this->variant()->stock;
        $this->place()->assertOk();
        $this->assertSame($stock, $this->variant()->fresh()->stock);
    }

    public function test_payment_row_has_holder_number_and_reference(): void
    {
        $this->place()->assertOk();
        $o = Order::first();
        $p = Payment::firstOrFail();
        $this->assertSame($o->number, $p->reference);
        $this->assertSame('wave', $p->method_key);
        $this->assertSame('Sample Shop Ltd (EXAMPLE)', $p->holder_name);
        $this->assertSame('+220 000 0000 (EXAMPLE)', $p->account_number);
        $this->assertSame($o->total_minor, $p->amount_minor);
        $this->assertSame('pending', $p->status);
    }

    public function test_unknown_or_disabled_payment_method_rejected(): void
    {
        $this->place(['payment_method_key' => 'bitcoin'])->assertStatus(422)->assertJsonValidationErrors('payment_method_key');
    }

    public function test_requires_name_phone_and_zone(): void
    {
        $this->place(['buyer_name' => '', 'buyer_phone' => '12', 'zone_id' => null])->assertStatus(422)->assertJsonValidationErrors(['buyer_name', 'buyer_phone', 'zone_id']);
    }

    public function test_quoter_merges_duplicate_variant_lines(): void
    {
        $v = $this->variant();
        app(CurrentStore::class)->set($this->store);
        $q = app(CartQuoter::class)->quote([['variant_id' => $v->id, 'qty' => 1], ['variant_id' => $v->id, 'qty' => 2]], null);
        $this->assertCount(1, $q->lines);
        $this->assertSame(3, $q->lines[0]->qty);
        $this->assertSame(3 * Pricing::unitPrice($v), $q->subtotalMinor);
    }
}
