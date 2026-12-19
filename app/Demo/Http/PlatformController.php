<?php

namespace App\Demo\Http;

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PlatformController
{
    public function showLogin()
    {
        return Auth::user()?->role === 'platform' ? redirect()->route('platform.index') : view('demo.platform-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('role', 'platform')->whereNull('store_id')->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('platform.login_failed')]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('platform.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }

    public function index()
    {
        $stores = Store::where('is_demo', true)->where('is_template', false)
            ->withCount([
                'products' => fn ($q) => $q->withoutGlobalScopes(),
                'orders' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->orderByDesc('last_activity_at')->paginate(50);

        $tags = Store::where('is_demo', true)->where('is_template', false)
            ->selectRaw('prospect_tag, count(*) as total')->groupBy('prospect_tag')->orderByDesc('total')->get();

        return view('demo.platform', ['stores' => $stores, 'tags' => $tags, 'ttl' => config('store.demo.ttl_hours')]);
    }
}
