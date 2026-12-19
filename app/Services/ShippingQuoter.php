<?php

namespace App\Services;

use App\Models\ShippingZone;
use App\Models\StoreSettings;

class ShippingQuoter
{
    public function quote(ShippingZone $z, int $subtotalMinor, int $weightGrams, StoreSettings $s): ShippingQuote
    {
        $eta = (string) $z->eta_text;
        $cutoff = $z->cutoff_time;

        if ($z->type === 'pickup') {
            return new ShippingQuote(0, false, $eta, $cutoff);
        }

        $threshold = $s->free_delivery_threshold_minor;
        if ($threshold !== null && $subtotalMinor >= $threshold) {
            return new ShippingQuote(0, true, $eta, $cutoff);
        }

        $fee = $z->fee_minor + (int) ceil($weightGrams / 1000) * (int) $z->per_kg_minor;

        return new ShippingQuote($fee, false, $eta, $cutoff);
    }
}
