<?php

namespace App\Demo\Http;

use App\Demo\DemoStoreCloner;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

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

        return view('demo.platform', ['stores' => $stores, 'tags' => $tags]);
    }

    /** Session key holding the platform user's id while they manage a store as its owner. */
    public const MANAGING = 'platform_user_id';

    public function create()
    {
        return view('demo.platform-form', ['store' => null, 'keepUntil' => now()->addDays(30)->toDateString()]);
    }

    public function store(Request $request, DemoStoreCloner $cloner)
    {
        $data = $this->validated($request) + $request->validate(['empty' => ['sometimes', 'boolean']]);
        $template = Store::where('ref_code', config('store.demo.template_ref'))->where('is_template', true)->firstOrFail();
        $store = $cloner->clone($template, $data['tag'] ?? null, [
            'name' => $data['name'],
            'keep_until' => $this->keepUntil($data),
            'empty' => $request->boolean('empty'),
        ])['store'];
        Log::info('platform: store created', ['by' => $request->user()->email, 'ref' => $store->ref_code]);

        return redirect()->route('platform.index')->with('success', __('platform.created_msg', ['ref' => $store->ref_code]));
    }

    public function edit(string $ref)
    {
        $store = $this->demoStore($ref);

        return view('demo.platform-form', ['store' => $store, 'keepUntil' => $store->keep_until?->toDateString()]);
    }

    public function update(Request $request, string $ref)
    {
        $store = $this->demoStore($ref);
        $data = $this->validated($request);
        $store->update(['name' => $data['name'], 'prospect_tag' => $data['tag'] ?? null, 'keep_until' => $this->keepUntil($data)]);
        $store->settings()->update(['business_name' => $data['name']]);
        Log::info('platform: store updated', ['by' => $request->user()->email, 'ref' => $store->ref_code]);

        return redirect()->route('platform.index')->with('success', __('platform.updated_msg', ['ref' => $store->ref_code]));
    }

    public function destroy(Request $request, string $ref, DemoStoreCloner $cloner)
    {
        $store = $this->demoStore($ref);
        $cloner->delete($store);
        Log::info('platform: store deleted', ['by' => $request->user()->email, 'ref' => $ref]);

        return redirect()->route('platform.index')->with('success', __('platform.deleted_msg', ['ref' => $ref]));
    }

    /** Signs in as the store's owner to fill the store in its own admin; return() brings the platform user back. */
    public function manage(Request $request, string $ref)
    {
        $store = $this->demoStore($ref);
        $owner = User::where('store_id', $store->id)->where('role', 'owner')->firstOrFail();
        $platformId = $request->user()->id;
        Log::info('platform: managing store', ['by' => $request->user()->email, 'ref' => $ref]);

        Auth::login($owner);
        $request->session()->regenerate();
        $request->session()->put(self::MANAGING, $platformId);
        $store->forceFill(['last_activity_at' => now()])->saveQuietly(); // an expired store would answer 410

        return redirect()->route('admin.home', ['ref' => $store->ref_code]);
    }

    public function return(Request $request)
    {
        $user = User::where('role', 'platform')->whereNull('store_id')->find($request->session()->pull(self::MANAGING));
        abort_if($user === null, Response::HTTP_FORBIDDEN);

        Auth::login($user);
        $request->session()->regenerate();

        // Called from the Inertia admin; /platform is a plain Blade page, so ask for a full page load.
        return Inertia::location(route('platform.index'));
    }

    /** Only client-facing demo stores; never the template. */
    private function demoStore(string $ref): Store
    {
        return Store::where('is_demo', true)->where('is_template', false)->where('ref_code', $ref)->firstOrFail();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tag' => ['nullable', 'string', 'max:64'],
            'keep_until' => ['nullable', 'date', 'after:today', 'before:'.now()->addYear()->toDateString()],
        ]);
    }

    private function keepUntil(array $data): ?Carbon
    {
        return filled($data['keep_until'] ?? null) ? Carbon::parse($data['keep_until'])->endOfDay() : null;
    }
}
