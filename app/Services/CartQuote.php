<?php

namespace App\Services;

use App\Models\StoreSettings;
use App\Support\Money;

final readonly class CartQuote
{
    /** @param list<CartQuoteLine> $lines */
    public function __construct(
        public array $lines,
        public int $subtotalMinor,
        public ?ShippingQuote $shipping,
        public int $totalMinor,
        public int $minOrderRemainingMinor,
        public ?int $freeDeliveryRemainingMinor,
        public bool $canCheckout,
        public bool $hasPriceChanges,
        public StoreSettings $settings,
    ) {}

    /** Every money value also comes as *_text so the browser never formats money. */
    public function toArray(): array
    {
        $m = fn (int $minor) => Money::format($minor, $this->settings);
        $s = $this->shipping;

        return [
            'lines' => array_map(fn (CartQuoteLine $l) => $l->toArray(), $this->lines),
            'subtotal_minor' => $this->subtotalMinor,
            'subtotal_text' => $m($this->subtotalMinor),
            'shipping' => $s === null ? null : [
                'fee_minor' => $s->feeMinor,
                'fee_text' => $m($s->feeMinor),
                'is_free' => $s->isFree,
                'eta_text' => $s->etaText,
                'cutoff_time' => $s->cutoffTime,
            ],
            'shipping_text' => match (true) {
                $s === null => __('checkout.choose_area_for_shipping'),
                $s->feeMinor === 0 => __('cart.free'),
                default => $m($s->feeMinor),
            },
            'total_minor' => $this->totalMinor,
            'total_text' => $m($this->totalMinor),
            'min_order_remaining_minor' => $this->minOrderRemainingMinor,
            'min_order_remaining_text' => $m($this->minOrderRemainingMinor),
            'free_delivery_remaining_minor' => $this->freeDeliveryRemainingMinor,
            'free_delivery_remaining_text' => $this->freeDeliveryRemainingMinor === null ? null : $m($this->freeDeliveryRemainingMinor),
            'can_checkout' => $this->canCheckout,
            'has_price_changes' => $this->hasPriceChanges,
        ];
    }
}
