<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidTransitionException;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\DB;

class OrderWorkflow
{
    private const TRANSITIONS = ['processing' => ['shipped'], 'shipped' => ['completed'], 'completed' => ['returned']];

    private const CANCELLABLE = ['pending_payment', 'paid', 'processing'];

    public function confirm(Order $o, User $by): void
    {
        $this->locked($o, function () use ($o, $by) {
            if ($o->status !== 'pending_payment' || $o->confirmed_at) {
                throw new InvalidTransitionException($o->status, 'processing');
            }
            foreach ($o->items()->get() as $item) {
                $variant = $item->variant_id ? ProductVariant::find($item->variant_id) : null;
                if (! $variant) {
                    throw new InsufficientStockException($item->product_name);
                }
                $preorder = Product::whereKey($variant->product_id)->value('allow_preorder');
                // Single conditional UPDATE: atomic in MySQL, so two confirms cannot both take the last unit.
                $taken = ProductVariant::whereKey($variant->id)
                    ->when(! $preorder, fn ($q) => $q->where('stock', '>=', $item->qty))
                    ->update(['stock' => DB::raw('GREATEST(CAST(stock AS SIGNED) - '.(int) $item->qty.', 0)')]); // shortcut: preorder clamps at 0, movement still logs full qty; refine if preorder stock accounting matters
                if ($taken === 0 && ! $preorder) { // MySQL reports 0 changed rows when a preorder clamps 0 to 0
                    throw new InsufficientStockException($item->product_name);
                }
                InventoryMovement::create(['variant_id' => $variant->id, 'change' => -$item->qty, 'reason' => 'order_confirmed', 'order_id' => $o->id, 'user_id' => $by->id]);
            }
            $this->move($o, 'processing', ['confirmed_at' => now()], 'order.confirmed');
        });
    }

    public function markPaymentReceived(Order $o, User $by): void
    {
        $this->locked($o, function () use ($o) {
            $payment = $o->payment()->firstOrFail();
            $old = $payment->status;
            $payment->update(['status' => 'received']);
            AuditLog::record('order.payment_received', $o, ['payment' => $old], ['payment' => 'received']);
        });
    }

    public function transition(Order $o, string $to, User $by): void
    {
        $this->locked($o, function () use ($o, $to) {
            if (! in_array($to, self::TRANSITIONS[$o->status] ?? [], true)) {
                throw new InvalidTransitionException($o->status, $to);
            }
            $this->move($o, $to, [], 'order.'.$to);
        });
    }

    public function setTracking(Order $o, string $company, string $number, User $by): void
    {
        $this->locked($o, function () use ($o, $company, $number) {
            $old = ['tracking_company' => $o->tracking_company, 'tracking_number' => $o->tracking_number];
            $new = ['tracking_company' => $company, 'tracking_number' => $number];
            $o->update($new);
            AuditLog::record('order.tracking_set', $o, $old, $new);
        });
    }

    public function cancel(Order $o, User $by): void
    {
        $this->locked($o, function () use ($o, $by) {
            if (! in_array($o->status, self::CANCELLABLE, true)) {
                throw new InvalidTransitionException($o->status, 'cancelled');
            }
            if ($o->confirmed_at) {
                foreach ($o->items()->whereNotNull('variant_id')->get() as $item) {
                    if (ProductVariant::whereKey($item->variant_id)->update(['stock' => DB::raw('stock + '.(int) $item->qty)])) {
                        InventoryMovement::create(['variant_id' => $item->variant_id, 'change' => $item->qty, 'reason' => 'order_cancelled', 'order_id' => $o->id, 'user_id' => $by->id]);
                    }
                }
            }
            $this->move($o, 'cancelled', ['cancelled_at' => now()], 'order.cancelled');
        });
    }

    private function move(Order $o, string $to, array $extra, string $action): void
    {
        $from = $o->status;
        $o->update(['status' => $to] + $extra);
        AuditLog::record($action, $o, ['status' => $from], ['status' => $to]);
    }

    /** Store check, then a transaction holding the order row lock; $o is refreshed so stale copies cannot act twice. */
    private function locked(Order $o, \Closure $fn): void
    {
        $current = app(CurrentStore::class);
        if ($current->has() && (int) $o->store_id !== $current->id()) {
            throw new \LogicException('Order belongs to another store.');
        }
        DB::transaction(function () use ($o, $fn) {
            $o->setRawAttributes(Order::lockForUpdate()->findOrFail($o->id)->getAttributes(), true);
            $fn();
        });
    }
}
