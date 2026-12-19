<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Support\CurrentStore;
use App\Support\Money;

/** Server-side cart pricing: the browser only keeps variant ids and quantities. */
class CartQuoter
{
    private const MAX_QTY = 99;

    public function __construct(private ShippingQuoter $shipping) {}

    /** @param list<array{variant_id:int,qty:int,seen_unit_price_minor?:?int}> $lines */
    public function quote(array $lines, ?int $zoneId): CartQuote
    {
        $settings = app(CurrentStore::class)->get()->settings;
        $lines = $this->mergeDuplicates($lines);
        $variants = ProductVariant::with('product.images')->whereIn('id', array_column($lines, 'variant_id'))->get()->keyBy('id');

        $out = [];
        $subtotal = 0;
        $grams = 0;
        $unavailable = false;
        $changed = false;
        foreach ($lines as $l) {
            $v = $variants[$l['variant_id']] ?? null;
            $line = $this->line($v, $l, $settings);
            $out[] = $line;
            if ($line->available) {
                $subtotal += $line->lineTotalMinor;
                $grams += $v->product->weight_grams * $line->qty;
            } else {
                $unavailable = true;
            }
            $changed = $changed || $line->priceChanged;
        }

        $zone = $zoneId === null ? null : ShippingZone::active()->find($zoneId);
        $shipping = $zone === null ? null : $this->shipping->quote($zone, $subtotal, $grams, $settings);
        $minRemaining = max(0, (int) $settings->min_order_minor - $subtotal);
        $threshold = $settings->free_delivery_threshold_minor;

        return new CartQuote(
            $out, $subtotal, $shipping, $subtotal + ($shipping->feeMinor ?? 0), $minRemaining,
            $threshold === null ? null : max(0, $threshold - $subtotal),
            $out !== [] && ! $unavailable && $minRemaining === 0, $changed, $settings,
        );
    }

    /** The same variant twice (e.g. two tabs) becomes one line with summed quantity. */
    private function mergeDuplicates(array $lines): array
    {
        $merged = [];
        foreach ($lines as $l) {
            $id = $l['variant_id'];
            if (isset($merged[$id])) {
                $merged[$id]['qty'] += $l['qty'];
                $merged[$id]['seen_unit_price_minor'] ??= $l['seen_unit_price_minor'] ?? null;
            } else {
                $merged[$id] = $l;
            }
        }

        return array_values($merged);
    }

    private function line(?ProductVariant $v, array $l, $settings): CartQuoteLine
    {
        if ($v === null || $v->product->status !== 'active' || ! $v->isAvailable()) {
            return new CartQuoteLine($l['variant_id'], $v?->product->name, $v?->name, null, $l['qty'], 0, 0, false, 0, false, __('cart.unavailable'));
        }

        $max = $v->stock > 0 && ! $v->product->allow_preorder ? $v->stock : self::MAX_QTY;
        $max = min($max, self::MAX_QTY);
        $qty = min($l['qty'], $max);
        $unit = Pricing::unitPrice($v);

        return new CartQuoteLine(
            $v->id, $v->product->name, $v->name, $v->product->images->first()?->url('sm'), $qty, $unit, $unit * $qty, true, $max,
            ($l['seen_unit_price_minor'] ?? null) !== null && $l['seen_unit_price_minor'] !== $unit,
            $qty < $l['qty'] ? __('cart.qty_clamped', ['max' => $max]) : null,
            Money::format($unit, $settings), Money::format($unit * $qty, $settings),
        );
    }
}
