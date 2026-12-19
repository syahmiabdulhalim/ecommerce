<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Owner-only team management. User is not store-scoped by a trait, so every query filters by the current store here. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Users/Index', [
            'me' => $request->user()->id,
            'storeUrl' => route('admin.users.store'),
            'users' => User::where('store_id', app(CurrentStore::class)->id())->orderBy('name')->get()
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'destroyUrl' => route('admin.users.destroy', $u->id)])->all(),
            // Shown once: the generated password is flashed, never stored in plain text.
            'created' => $request->session()->get('created_user'),
        ]);
    }

    public function store(Request $request)
    {
        $storeId = app(CurrentStore::class)->id();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->where('store_id', $storeId)],
            'role' => ['required', 'in:staff,viewer'],
        ]);
        $password = Str::password(16, symbols: false);
        $user = User::create($data + ['store_id' => $storeId, 'password' => $password]);
        AuditLog::record('user.created', $user, [], ['email' => $user->email, 'role' => $user->role]);

        return redirect()->route('admin.users.index')->with('created_user', ['email' => $user->email, 'password' => $password])
            ->with('success', __('admin.users.added'));
    }

    public function destroy(Request $request, int $id)
    {
        $user = User::where('store_id', app(CurrentStore::class)->id())->findOrFail($id);
        abort_if($user->id === $request->user()->id || $user->role === 'owner', 403);
        AuditLog::record('user.deleted', $user, ['email' => $user->email, 'role' => $user->role]);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', __('admin.users.deleted'));
    }
}
