<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Demo/Console'])
    ->withSchedule(fn (\Illuminate\Console\Scheduling\Schedule $s) => $s->command('demo:prune')->hourly())
    ->withMiddleware(function (Middleware $middleware): void {
        // The store must resolve (410 when expired) before auth can redirect guests; guests go to the store login page.
        $middleware->prependToPriorityList(\Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, \App\Http\Middleware\ResolveStore::class);
        $middleware->alias(['store.member' => \App\Http\Middleware\EnsureUserBelongsToStore::class, 'admin.readonly' => \App\Http\Middleware\EnforceViewerReadOnly::class]);
        // Behind a reverse proxy, trust it so $request->ip() (rate limit) is the real client. Comma list or '*'.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        $middleware->redirectGuestsTo(fn () => route('store.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
