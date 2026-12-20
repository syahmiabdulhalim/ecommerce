<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    private const DEMO_ROLES = ['owner', 'staff', 'viewer'];

    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('admin.home');
        }
        $store = app(CurrentStore::class)->get();
        $isDemo = config('store.mode') === 'demo' && $store->is_demo; // demo routes (demo.landing) exist only in demo mode
        // Demo stores: remind a returning prospect which account to use (never the password).
        $demo = $isDemo ? [
            'email' => User::where('store_id', $store->id)->where('role', 'owner')->value('email'),
            'startUrl' => route('demo.landing'),
        ] : null;

        // Demo deployment only: the store's sample accounts, so a prospect can get back in from any device.
        $demoAccounts = $isDemo && $store->demo_password
            ? User::where('store_id', $store->id)->whereIn('email', array_map(fn ($r) => $r.'@'.strtolower($store->ref_code).'.demo', self::DEMO_ROLES))
                ->get(['email', 'role'])->sortBy(fn ($u) => array_search($u->role, self::DEMO_ROLES))
                ->map(fn ($u) => ['role' => $u->role, 'email' => $u->email, 'password' => $store->demo_password])->values()->all()
            : null;

        return Inertia::render('Login', ['demo' => $demo, 'demoAccounts' => $demoAccounts]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'string'], 'password' => ['required', 'string']]);

        // Scoped to the current store: the same email in another store (or a platform user) never matches.
        $user = User::where('store_id', app(CurrentStore::class)->id())->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('admin.login_failed')]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('store.login');
    }
}
