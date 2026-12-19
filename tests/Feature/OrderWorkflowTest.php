<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidTransitionException;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderWorkflow;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private User $user;

    private OrderWorkflow $wf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = $this->inDemoStore();
        app(CurrentStore::class)->set($this->store);
        $this->user = User::factory()->create(['store_id' => $this->store->id, 'role' => 'owner']);
        $this->actingAs($this->user);
        $this->wf = app(OrderWorkflow::class);
    }

    private function variant(int $stock): ProductVariant
    {
        $v = Product::firstOrFail()->variants()->firstOrFail();
        $v->update(['stock' => $stock]);

        return $v->fresh();
    }

    private function order(ProductVariant $v, int $qty = 1): Order
    {
        $o = Order::create([
            'number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345',
            'shipping_snapshot' => [], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid(),
        ]);
        $o->items()->create([
            'product_id' => $v->product_id, 'variant_id' => $v->id, 'product_name' => 'Rice', 'variant_name' => 'Default',
            'unit_price_minor' => 100, 'qty' => $qty, 'line_total_minor' => 100 * $qty,
        ]);
        Payment::create(['order_id' => $o->id, 'method_key' => 'wave', 'reference' => $o->number, 'amount_minor' => 100]);

        return $o;
    }

    public function test_confirm_deducts_stock_and_logs_movement(): void
    {
        $v = $this->variant(5);
        $o = $this->order($v, 2);
        $this->wf->confirm($o, $this->user);
        $this->assertSame(3, $v->fresh()->stock);
        $this->assertSame('processing', $o->fresh()->status);
        $this->assertNotNull($o->fresh()->confirmed_at);
        $m = InventoryMovement::where('order_id', $o->id)->firstOrFail();
        $this->assertSame([-2, 'order_confirmed'], [$m->change, $m->reason]);
    }

    public function test_last_item_cannot_be_sold_twice(): void
    {
        $v = $this->variant(1);
        $a = $this->order($v);
        $b = $this->order($v);
        $this->wf->confirm($a, $this->user);
        try {
            $this->wf->confirm($b, $this->user);
            $this->fail('expected InsufficientStockException');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('Rice', $e->getMessage());
        }
        $this->assertSame(0, $v->fresh()->stock);
        $this->assertSame('pending_payment', $b->fresh()->status);
        $this->assertNull($b->fresh()->confirmed_at);
    }

    public function test_stock_guard_is_single_conditional_update(): void
    {
        $v = $this->variant(1);
        $a = $this->order($v);
        // Same order loaded twice (stale copies): only one confirm may win.
        $copy = Order::findOrFail($a->id);
        $this->wf->confirm($a, $this->user);
        $this->expectException(InvalidTransitionException::class);
        try {
            $this->wf->confirm($copy, $this->user);
        } finally {
            $this->assertSame(0, $v->fresh()->stock);
            $this->assertSame(1, InventoryMovement::where('order_id', $a->id)->count());
        }
    }

    public function test_preorder_takes_only_stock_on_hand_and_cancel_returns_exactly_that(): void
    {
        $v = $this->variant(1);
        $v->product->update(['allow_preorder' => true]);
        $o = $this->order($v, 3);
        $this->wf->confirm($o, $this->user);
        $this->assertSame('processing', $o->fresh()->status);
        $this->assertSame(0, $v->fresh()->stock);
        $this->assertSame(-1, InventoryMovement::where('order_id', $o->id)->where('reason', 'order_confirmed')->value('change'));
        $this->wf->cancel($o->fresh(), $this->user);
        $this->assertSame(1, $v->fresh()->stock);
        $this->assertSame(1, InventoryMovement::where('order_id', $o->id)->where('reason', 'order_cancelled')->value('change'));
    }

    public function test_deleted_variant_line_fails_naming_snapshot(): void
    {
        $v = $this->variant(5);
        $o = $this->order($v);
        $o->items()->update(['variant_id' => null]);
        $this->expectException(InsufficientStockException::class);
        $this->expectExceptionMessage('Rice');
        $this->wf->confirm($o, $this->user);
    }

    public function test_cancel_after_confirm_returns_stock(): void
    {
        $v = $this->variant(5);
        $o = $this->order($v, 2);
        $this->wf->confirm($o, $this->user);
        $this->wf->cancel($o->fresh(), $this->user);
        $this->assertSame(5, $v->fresh()->stock);
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->assertNotNull($o->fresh()->cancelled_at);
        $this->assertSame(1, InventoryMovement::where('order_id', $o->id)->where('reason', 'order_cancelled')->where('change', 2)->count());
        $this->expectException(InvalidTransitionException::class);
        $this->wf->cancel($o->fresh(), $this->user);
    }

    public function test_cancel_before_confirm_leaves_stock(): void
    {
        $v = $this->variant(5);
        $o = $this->order($v, 2);
        $this->wf->cancel($o, $this->user);
        $this->assertSame(5, $v->fresh()->stock);
        $this->assertSame('cancelled', $o->fresh()->status);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_cannot_cancel_after_shipped(): void
    {
        $o = $this->order($this->variant(5));
        $this->wf->confirm($o, $this->user);
        $this->wf->transition($o->fresh(), 'shipped', $this->user);
        $this->expectException(InvalidTransitionException::class);
        $this->wf->cancel($o->fresh(), $this->user);
    }

    public function test_invalid_transition_rejected(): void
    {
        $o = $this->order($this->variant(5));
        $this->wf->confirm($o, $this->user);
        foreach ([['completed'], ['returned'], ['pending_payment']] as [$to]) {
            try {
                $this->wf->transition($o->fresh(), $to, $this->user);
                $this->fail("processing -> $to should be rejected");
            } catch (InvalidTransitionException) {
            }
        }
        $this->wf->transition($o->fresh(), 'shipped', $this->user);
        $this->wf->transition($o->fresh(), 'completed', $this->user);
        $this->wf->transition($o->fresh(), 'returned', $this->user);
        $this->assertSame('returned', $o->fresh()->status);
        $this->expectException(InvalidTransitionException::class);
        $this->wf->confirm($o->fresh(), $this->user);
    }

    public function test_foreign_store_order_rejected(): void
    {
        $o = $this->order($this->variant(5));
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $this->expectException(\LogicException::class);
        $this->wf->confirm($o, $this->user);
    }

    public function test_every_action_writes_audit_log(): void
    {
        $o = $this->order($this->variant(5));
        $this->wf->markPaymentReceived($o, $this->user);
        $this->wf->confirm($o, $this->user);
        $this->wf->setTracking($o->fresh(), 'DHL', 'TRK1', $this->user);
        $this->wf->transition($o->fresh(), 'shipped', $this->user);
        $o2 = $this->order($this->variant(5));
        $this->wf->cancel($o2, $this->user);

        $this->assertSame('received', $o->payment()->first()->status);
        $this->assertSame(['DHL', 'TRK1'], [$o->fresh()->tracking_company, $o->fresh()->tracking_number]);
        $this->assertEqualsCanonicalizing(
            ['order.payment_received', 'order.confirmed', 'order.tracking_set', 'order.shipped', 'order.cancelled'],
            AuditLog::pluck('action')->all()
        );
        $log = AuditLog::where('action', 'order.shipped')->firstOrFail();
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame($this->store->id, $log->store_id);
        $this->assertSame(['status' => 'processing'], $log->old);
        $this->assertSame(['status' => 'shipped'], $log->new);
    }
}
