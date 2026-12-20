<?php

namespace App\Support;

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Unsaved theme colours shown in the shop to one admin. The storefront URL carries the colours, the user and the store,
 * signed with an expiry (URL::temporarySignedRoute), and is honoured only for that user, logged in, on that store.
 * Nothing is saved; other visitors and tampered or expired links get the saved colours.
 */
class ThemePreview
{
    public const MINUTES = 15;

    public static function url(string $route, array $params, array $theme, User $user, Store $store): string
    {
        return URL::temporarySignedRoute($route, now()->addMinutes(self::MINUTES), $params + [
            'draft' => $theme, 'draft_user' => $user->id, 'draft_store' => $store->id,
        ]);
    }

    /** The draft theme this request may see, or null for the saved one. */
    public static function fromRequest(Request $request, Store $store): ?array
    {
        $draft = $request->query('draft');
        $user = $request->user();
        if (! is_array($draft) || ! $user || (int) $user->store_id !== $store->id
            || $request->query('draft_user') !== (string) $user->id || $request->query('draft_store') !== (string) $store->id
            || ! URL::hasValidSignature($request)) {
            return null;
        }
        try {
            return Theme::validate($draft);
        } catch (ValidationException) {
            return null;
        }
    }
}
