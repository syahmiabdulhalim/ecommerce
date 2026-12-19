<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\CurrentStore;
use App\Support\Phone;
use Illuminate\Http\Request;

class TrackOrderController extends Controller
{
    public function show()
    {
        return view('store.track', ['order' => null, 'searched' => false]);
    }

    public function check(Request $request)
    {
        $data = $request->validate(['number' => ['required', 'string', 'max:20'], 'phone' => ['required', 'string', 'max:30']]);
        $phone = Phone::normalize($data['phone'], app(CurrentStore::class)->get()->settings->phone_country_code);
        $order = $phone === null ? null
            : Order::where('number', trim($data['number']))->where('buyer_phone', $phone)->with('items')->first();

        return view('store.track', ['order' => $order, 'searched' => true]);
    }
}
