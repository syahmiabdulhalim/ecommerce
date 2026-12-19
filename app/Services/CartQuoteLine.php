<?php

namespace App\Services;

final readonly class CartQuoteLine
{
    public function __construct(
        public int $variantId,
        public ?string $productName,
        public ?string $variantName,
        public ?string $imageSm,
        public int $qty,
        public int $unitPriceMinor,
        public int $lineTotalMinor,
        public bool $available,
        public int $maxQty,
        public bool $priceChanged,
        public ?string $unavailableReason,
        public string $unitPriceText = '',
        public string $lineTotalText = '',
    ) {}

    public function toArray(): array
    {
        return [
            'variant_id' => $this->variantId,
            'product_name' => $this->productName,
            'variant_name' => $this->variantName,
            'image_sm' => $this->imageSm,
            'qty' => $this->qty,
            'unit_price_minor' => $this->unitPriceMinor,
            'unit_price_text' => $this->unitPriceText,
            'line_total_minor' => $this->lineTotalMinor,
            'line_total_text' => $this->lineTotalText,
            'available' => $this->available,
            'max_qty' => $this->maxQty,
            'price_changed' => $this->priceChanged,
            'unavailable_reason' => $this->unavailableReason,
        ];
    }
}
