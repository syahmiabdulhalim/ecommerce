<?php

namespace App\Services;

final readonly class ShippingQuote
{
    public function __construct(
        public int $feeMinor,
        public bool $isFree,
        public string $etaText,
        public ?string $cutoffTime,
    ) {}
}
