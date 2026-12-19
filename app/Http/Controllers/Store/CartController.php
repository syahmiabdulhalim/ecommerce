<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\ShippingZone;
use App\Services\CartQuoter;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show()
    {
        return view('store.cart', ['zones' => ShippingZone::active()->get(['id', 'name', 'type'])]);
    }

    public function quote(Request $request, CartQuoter $quoter)
    {
        $data = $request->validate([
            'lines' => ['present', 'array', 'max:50'],
            'lines.*.variant_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
            'lines.*.seen_unit_price_minor' => ['nullable', 'integer'],
            'zone_id' => ['nullable', 'integer'],
        ]);

        return response()->json($quoter->quote($data['lines'], $data['zone_id'] ?? null)->toArray());
    }
}
