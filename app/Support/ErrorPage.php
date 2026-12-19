<?php

namespace App\Support;

use Illuminate\Http\Request;

/** What an error page says and where its one link goes: the admin's dashboard, the shop's home, or the site root. */
class ErrorPage
{
    public static function props(int $status, Request $request): array
    {
        $known = trans()->has("errors.$status") ? $status : ($status >= 500 ? 500 : 404);
        // demo shops live under /s/{ref}; a client shop's admin is /admin on its own host
        preg_match('#^(s/[^/]+)?/?(admin)?#', $request->path(), $m);
        $base = $m[1] ?? '';
        [$url, $label] = match (true) {
            ! empty($m[2]) => [url(trim($base.'/admin', '/')), __('errors.back_admin')],
            $base !== '' || config('store.mode') !== 'demo' => [url($base), __('errors.back_home')],
            default => [url('/'), __('errors.back_start')],
        };

        return ['status' => $status, 'title' => __("errors.$known.title"), 'hint' => __("errors.$known.hint"), 'backUrl' => $url, 'backLabel' => $label];
    }
}
