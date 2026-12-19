<?php

namespace App\Demo\Http;

use Illuminate\Http\Request;

class DemoLandingController
{
    // Read-only on purpose: WhatsApp link-preview bots GET this URL and must not create stores.
    public function __invoke(Request $request)
    {
        return view('demo.landing', ['prospect' => ($p = $request->query('p')) && is_string($p) ? mb_substr($p, 0, 64) : null]);
    }
}
