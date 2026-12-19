<?php

namespace App\Demo\Http;

use App\Demo\DemoStoreCloner;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class DemoStartController
{
    public function __invoke(Request $request, DemoStoreCloner $cloner)
    {
        $data = $request->validate(['p' => ['nullable', 'string', 'max:64']]);

        $key = 'demo-start:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, config('store.demo.create_limit_per_ip_per_hour'))) {
            // Show the landing again with a reason, not a blank 429 page.
            return response()->view('demo.landing', app(DemoLandingController::class)->viewData($data['p'] ?? null) + [
                'limitMinutes' => max(1, (int) ceil(RateLimiter::availableIn($key) / 60)),
            ], 429);
        }
        RateLimiter::hit($key, 3600);

        $template = Store::where('ref_code', config('store.demo.template_ref'))->where('is_template', true)->firstOrFail();
        $made = $cloner->clone($template, $data['p'] ?? null);

        Auth::login($made['owner'], remember: true); // the demo outlives the 2h session; prospects return the next day
        $request->session()->regenerate();

        return redirect()->route('store.home', ['ref' => $made['store']->ref_code])
            ->with('demo_credentials', ['email' => $made['owner']->email, 'password' => $made['password']]);
    }
}
