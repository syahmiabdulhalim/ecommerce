<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class OrderAdminTest extends AdminTestCase
{
    private function scope(): void
    {
        app(CurrentStore::class)->set($this->store);
    }

    private function order(array $over = [], int $qty = 1, int $stock = 10): Order
    {
        $this->scope();
        $v = Product::firstOrFail()->variants()->firstOrFail();
        $v->update(['stock' => $stock]);
        $o = Order::create($over + [
            'number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'Awa Jallow', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => ['zone_name' => 'Serrekunda'], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
        ]);
        $o->items()->create(['product_id' => $v->product_id, 'variant_id' => $v->id, 'product_name' => 'Rice', 'variant_name' => 'Default', 'unit_price_minor' => 100, 'qty' => $qty, 'line_total_minor' => 100 * $qty]);
        Payment::create(['order_id' => $o->id, 'method_key' => 'wave', 'reference' => $o->number, 'amount_minor' => 100]);

        return $o;
    }

    private function owner()
    {
        return $this->actingAs($this->userWithRole('owner'));
    }

    public function test_confirm_from_admin_deducts_stock(): void
    {
        $o = $this->order([], 3, 10);
        $this->owner()->post($this->url("/orders/{$o->id}/confirm"))->assertSessionHasNoErrors();

        $this->assertSame('processing', $o->fresh()->status);
        $this->assertSame(7, ProductVariant::findOrFail($o->items->first()->variant_id)->stock);
    }

    public function test_confirm_insufficient_stock_shows_item_error(): void
    {
        $o = $this->order([], 5, 2);
        $this->owner()->post($this->url("/orders/{$o->id}/confirm"))->assertSessionHasErrors(['order' => 'Not enough stock for Rice.']);

        $this->assertSame('pending_payment', $o->fresh()->status);
        $this->assertSame(2, ProductVariant::findOrFail($o->items->first()->variant_id)->stock);
    }

    public function test_status_change_records_who_and_when(): void
    {
        $o = $this->order(['status' => 'processing']);
        $user = $this->userWithRole('staff');
        $this->actingAs($user)->patch($this->url("/orders/{$o->id}/status"), ['status' => 'shipped'])->assertSessionHasNoErrors();

        $this->assertSame('shipped', $o->fresh()->status);
        $log = AuditLog::where('subject_id', $o->id)->where('action', 'order.shipped')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertNotNull($log->created_at);
        $this->actingAs($user)->get($this->url("/orders/{$o->id}"))->assertInertia(fn (Assert $p) => $p
            ->component('Orders/Show')->where('history.0.user', $user->name)->where('history.0.label', 'On the way'));
    }

    public function test_status_change_validation(): void
    {
        $o = $this->order(['status' => 'processing']);
        $this->owner()->patch($this->url("/orders/{$o->id}/status"), [])->assertSessionHasErrors('status');
        $this->owner()->patch($this->url("/orders/{$o->id}/status"), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->owner()->patch($this->url("/orders/{$o->id}/status"), ['status' => 'bogus'])->assertSessionHasErrors('status');
        // Known target but not reachable from the current status: an error, never a 500.
        $this->owner()->patch($this->url("/orders/{$o->id}/status"), ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame('processing', $o->fresh()->status);
    }

    public function test_tracking_validation_and_cancelled_refusal(): void
    {
        $o = $this->order(['status' => 'processing']);
        $this->owner()->put($this->url("/orders/{$o->id}/tracking"), [])->assertSessionHasErrors(['tracking_company', 'tracking_number']);
        $this->owner()->put($this->url("/orders/{$o->id}/tracking"), ['tracking_company' => str_repeat('a', 61), 'tracking_number' => str_repeat('1', 61)])->assertSessionHasErrors(['tracking_company', 'tracking_number']);
        $this->owner()->put($this->url("/orders/{$o->id}/tracking"), ['tracking_company' => 'DHL', 'tracking_number' => 'AB123'])->assertSessionHasNoErrors();
        $this->assertSame('AB123', $o->fresh()->tracking_number);

        $c = $this->order(['status' => 'cancelled']);
        $this->owner()->put($this->url("/orders/{$c->id}/tracking"), ['tracking_company' => 'DHL', 'tracking_number' => 'X1'])->assertSessionHasErrors('tracking_number');
        $this->assertNull($c->fresh()->tracking_number);
    }

    public function test_payment_received_refused_on_cancelled(): void
    {
        $c = $this->order(['status' => 'cancelled']);
        $this->owner()->post($this->url("/orders/{$c->id}/payment-received"))->assertSessionHasErrors('order');
        $this->assertSame('pending', $c->payment()->first()->status);

        $o = $this->order();
        $this->owner()->post($this->url("/orders/{$o->id}/payment-received"))->assertSessionHasNoErrors();
        $this->assertSame('received', $o->payment()->first()->status);
    }

    public function test_cancel_and_invalid_cancel(): void
    {
        $o = $this->order();
        $this->owner()->post($this->url("/orders/{$o->id}/cancel"))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->owner()->post($this->url("/orders/{$o->id}/cancel"))->assertSessionHasErrors('order');
    }

    public function test_internal_note_saved_audited_and_validated(): void
    {
        $o = $this->order();
        $this->owner()->put($this->url("/orders/{$o->id}/notes"), ['internal_notes' => str_repeat('x', 2001)])->assertSessionHasErrors('internal_notes');
        $this->owner()->put($this->url("/orders/{$o->id}/notes"), ['internal_notes' => ['a']])->assertSessionHasErrors('internal_notes');
        $this->owner()->put($this->url("/orders/{$o->id}/notes"), ['internal_notes' => 'Call before delivery'])->assertSessionHasNoErrors();
        $this->assertSame('Call before delivery', $o->fresh()->internal_notes);
        $this->assertSame(1, AuditLog::where('subject_id', $o->id)->where('action', 'order.note_updated')->count());
    }

    public function test_viewer_can_read_but_not_write(): void
    {
        $o = $this->order();
        $viewer = $this->userWithRole('viewer');
        $this->actingAs($viewer)->get($this->url('/orders'))->assertOk();
        $this->actingAs($viewer)->get($this->url("/orders/{$o->id}"))->assertOk();
        $this->actingAs($viewer)->post($this->url("/orders/{$o->id}/confirm"))->assertForbidden();
        $this->actingAs($viewer)->put($this->url("/orders/{$o->id}/notes"), ['internal_notes' => 'x'])->assertForbidden();
    }

    public function test_cannot_view_other_store_order_by_id(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = Order::create([
            'number' => 'ORD-ZZZ', 'buyer_name' => 'X', 'buyer_phone' => '+2207000000', 'shipping_snapshot' => [], 'subtotal_minor' => 1, 'shipping_minor' => 0,
            'total_minor' => 1, 'currency_code' => 'GMD', 'payment_method_key' => 'wave', 'idempotency_key' => 'k1',
        ]);
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get($this->url("/orders/{$foreign->id}"))->assertNotFound();
        $this->actingAs($owner)->post($this->url("/orders/{$foreign->id}/confirm"))->assertNotFound();
        $this->actingAs($owner)->post($this->url("/orders/{$foreign->id}/cancel"))->assertNotFound();
        $this->actingAs($owner)->put($this->url("/orders/{$foreign->id}/notes"), ['internal_notes' => 'x'])->assertNotFound();
        $this->assertSame('pending_payment', Order::withoutGlobalScopes()->find($foreign->id)->status);
    }

    public function test_search_by_phone_any_format(): void
    {
        $a = $this->order(['buyer_phone' => '+2207012345', 'buyer_name' => 'Awa', 'number' => 'ORD-998877']);
        // B's phone contains the digits of A's order number: a number search must not match phones.
        $b = $this->order(['buyer_phone' => '+2209998877', 'buyer_name' => 'Bintou']);
        foreach (['7012345', '+220 701 2345', '00220 7012345', '012345', 'Awa', $a->number] as $q) {
            $this->owner()->get($this->url('/orders?q='.urlencode($q)))->assertInertia(fn (Assert $p) => $p
                ->has('orders.data', 1)->where('orders.data.0.id', $a->id));
        }
        $this->owner()->get($this->url('/orders?q=zzzz'))->assertInertia(fn (Assert $p) => $p->has('orders.data', 0));
        $this->assertNotSame($a->id, $b->id);
    }

    public function test_filter_by_status_and_newest_first(): void
    {
        $first = $this->order(['status' => 'paid']);
        $second = $this->order(['status' => 'paid']);
        $this->order(['status' => 'shipped']);
        $this->owner()->get($this->url('/orders?status=paid'))->assertInertia(fn (Assert $p) => $p
            ->has('orders.data', 2)->where('orders.data.0.id', $second->id)->where('orders.data.1.id', $first->id));
        // Unknown status is ignored, not an error.
        $this->owner()->get($this->url('/orders?status=bogus'))->assertOk()->assertInertia(fn (Assert $p) => $p->has('orders.data', 3));
    }

    public function test_show_has_whatsapp_status_link_to_buyer(): void
    {
        $o = $this->order(['status' => 'shipped']);
        $this->owner()->get($this->url("/orders/{$o->id}"))->assertInertia(function (Assert $p) use ($o) {
            $p->component('Orders/Show')->where('order.id', $o->id)->where('whatsappUrl', fn ($u) => str_starts_with($u, 'https://wa.me/2207012345?text=')
                && str_contains(urldecode($u), $o->number) && str_contains(urldecode($u), '/track'));
        });
    }

    public function test_index_pages_by_eight(): void
    {
        foreach (range(1, 11) as $i) {
            $this->order();
        }
        $this->owner()->get($this->url('/orders'))->assertInertia(fn (Assert $p) => $p->has('orders.data', 8)->where('orders.total', 11)->where('orders.last_page', 2));
        $this->owner()->get($this->url('/orders?page=2'))->assertInertia(fn (Assert $p) => $p->has('orders.data', 3));
    }
}
