<?php

use App\Http\Middleware\EnforceViewerReadOnly;
use App\Http\Middleware\EnsureUserBelongsToStore;
use App\Http\Middleware\ResolveStore;
use App\Support\ErrorPage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Demo/Console'])
    ->withSchedule(fn (Schedule $s) => $s->command('demo:prune')->hourly())
    ->withMiddleware(function (Middleware $middleware): void {
        // The store must resolve (410 when expired) before auth can redirect guests; guests go to the store login page.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, ResolveStore::class);
        $middleware->alias(['store.member' => EnsureUserBelongsToStore::class, 'admin.readonly' => EnforceViewerReadOnly::class]);
        $middleware->redirectGuestsTo(fn () => route('store.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // An admin (Inertia) visit that fails gets the branded Error page instead of Inertia's raw HTML modal;
        // an expired form (419) goes back with a message. Debug 500s keep Laravel's own page.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();
            if (! $request->header('X-Inertia') || ! in_array($status, [403, 404, 419, 429, 500, 503], true) || ($status === 500 && config('app.debug'))) {
                return $response;
            }
            if ($status === 419) {
                return back()->with('error', __('errors.419.hint'));
            }

            return Inertia::render('Error', ErrorPage::props($status, $request))->toResponse($request)->setStatusCode($status);
        });
    })->create();
