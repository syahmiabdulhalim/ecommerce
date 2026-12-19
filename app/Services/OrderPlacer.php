<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Support\CurrentStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPlacer
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private CartQuoter $quoter) {}

    /**
     * Prices, totals and shipping are always recomputed here; nothing money-related from the browser is used.
     *
     * @param array{lines:list<array>,zone_id:int,buyer_name:string,buyer_phone:string,buyer_email?:?string,address?:?string,landmark?:?string,plus_code?:?string,notes?:?string,recipient?:?array,payment_method_key:string,idempotency_key:string} $v phones already normalized
     */
    public function place(array $v): Order
    {
        if ($existing = Order::where('idempotency_key', $v['idempotency_key'])->first()) {
            return $existing;
        }

        $store = app(CurrentStore::class)->get();
        $quote = $this->quoter->quote($v['lines'], $v['zone_id']);
        if ($quote->shipping === null) {
            throw $this->reject('zone_id', __('checkout.choose_area_for_shipping'), $quote);
        }
        if (! $quote->canCheckout) {
            throw $this->reject('lines', __('checkout.cannot_checkout'), $quote);
        }
        if ($quote->hasPriceChanges) {
            throw $this->reject('lines', __('cart.price_changed'), $quote);
        }
        $method = collect($store->settings->payment_methods)->firstWhere('key', $v['payment_method_key']);
        if (! $method || ! ($method['enabled'] ?? false)) {
            throw $this->reject('payment_method_key', __('checkout.payment_method_invalid'), $quote);
        }

        $zone = \App\Models\ShippingZone::active()->findOrFail($v['zone_id']);
        $products = ProductVariant::whereIn('id', array_column($quote->lines, 'variantId'))->pluck('product_id', 'id');
        // A variant deleted after the quote was built must be a validation error, not an undefined-index 500.
        if (count($products) !== count($quote->lines)) {
            throw $this->reject('lines', __('checkout.cannot_checkout'), $quote);
        }
        $recipient = $v['recipient'] ?? null;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return DB::transaction(function () use ($v, $store, $quote, $zone, $products, $recipient, $method) {
                    $order = Order::create([
                        'number' => $this->number(),
                        'mode' => 'whatsapp',
                        'status' => 'pending_payment',
                        'buyer_name' => $v['buyer_name'],
                        'buyer_phone' => $v['buyer_phone'],
                        'buyer_email' => $v['buyer_email'] ?? null,
                        'recipient' => $recipient ? [
                            'name' => $recipient['name'], 'phone' => $recipient['phone'], 'area' => $recipient['area'],
                            'landmark' => $recipient['landmark'] ?? null, 'plus_code' => $recipient['plus_code'] ?? null,
                        ] : null,
                        'shipping_zone_id' => $zone->id,
                        'shipping_snapshot' => [
                            'zone_name' => $zone->name, 'type' => $zone->type, 'eta_text' => $quote->shipping->etaText,
                            'address' => $v['address'] ?? null, 'landmark' => $v['landmark'] ?? null, 'plus_code' => $v['plus_code'] ?? null,
                        ],
                        'notes' => $v['notes'] ?? null,
                        'subtotal_minor' => $quote->subtotalMinor,
                        'shipping_minor' => $quote->shipping->feeMinor,
                        'total_minor' => $quote->totalMinor,
                        'currency_code' => $store->settings->currency_code,
                        'payment_method_key' => $method['key'],
                        'idempotency_key' => $v['idempotency_key'],
                    ]);
                    foreach ($quote->lines as $l) {
                        $order->items()->create([
                            'product_id' => $products[$l->variantId], 'variant_id' => $l->variantId, 'product_name' => $l->productName,
                            'variant_name' => $l->variantName, 'unit_price_minor' => $l->unitPriceMinor, 'qty' => $l->qty, 'line_total_minor' => $l->lineTotalMinor,
                        ]);
                    }
                    Payment::create([
                        'order_id' => $order->id, 'mode' => 'whatsapp', 'method_key' => $method['key'], 'holder_name' => $method['holder_name'] ?? null,
                        'account_number' => $method['account_number'] ?? null, 'reference' => $order->number, 'status' => 'pending', 'amount_minor' => $order->total_minor,
                    ]);

                    return $order;
                });
            } catch (UniqueConstraintViolationException $e) {
                // Double-submit race returns the winner; otherwise the order number collided, so try a new one.
                if ($existing = Order::where('idempotency_key', $v['idempotency_key'])->first()) {
                    return $existing;
                }
            }
        }

        throw new \RuntimeException('Could not generate a unique order number.');
    }

    private function number(): string
    {
        $s = '';
        for ($i = 0; $i < 6; $i++) {
            $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'ORD-'.$s;
    }

    /** 422 that also carries the fresh quote so the page can show what changed. */
    private function reject(string $field, string $message, CartQuote $quote): ValidationException
    {
        $e = ValidationException::withMessages([$field => $message]);
        $e->response = response()->json(['message' => $message, 'errors' => $e->errors(), 'quote' => $quote->toArray()], 422);

        return $e;
    }
}
