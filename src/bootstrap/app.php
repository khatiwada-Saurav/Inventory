<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// ── Handler functions ─────────────────────────────────────────────────────────
// Extracted to named functions so the withExceptions closure stays simple
// and each handler can be read/tested in isolation.

function isApiRequest(Request $request): bool
{
    return $request->is('api/*');
}

// 401 — No token or expired token
function handleUnauthenticated(AuthenticationException $_, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    return response()->json(['message' => 'Unauthenticated. Please login to get a token.'], 401);
}

// 404 — Route Model Binding could not find the record
function handleModelNotFound(ModelNotFoundException $e, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    $model = class_basename($e->getModel()); // "App\Models\Product" → "Product"
    return response()->json(['message' => "{$model} not found."], 404);
}

// 404 — No matching route
function handleRouteNotFound(NotFoundHttpException $_, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    return response()->json(['message' => 'The requested endpoint does not exist.'], 404);
}

// 405 — Wrong HTTP verb for this route
function handleMethodNotAllowed(MethodNotAllowedHttpException $_, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    return response()->json(['message' => 'HTTP method not allowed for this endpoint.'], 405);
}

// 422 — Validation failed
function handleValidation(ValidationException $e, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    return response()->json([
        'message' => 'Validation failed.',
        'errors'  => $e->errors(),
    ], 422);
}

// 500 — Anything else (hides details in production)
function handleServerError(Throwable $e, Request $request): ?JsonResponse
{
    if (!isApiRequest($request)) {
        return null;
    }
    $debug = config('app.debug');
    return response()->json([
        'message' => $debug ? $e->getMessage() : 'An unexpected server error occurred.',
        'error'   => $debug ? class_basename($e) : null,
        'trace'   => $debug ? collect($e->getTrace())->take(5) : null,
    ], 500);
}

// ── Application bootstrap ─────────────────────────────────────────────────────

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // HandleCors must run before any route logic so preflight OPTIONS
        // requests get the correct headers and are not rejected by auth checks.
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        // redirectGuestsTo() prevents Laravel from calling route('login') when an
        // unauthenticated request hits a protected route. Without this, Laravel
        // throws RouteNotFoundException → 500. We pass a static string '/login'
        // so it never tries to resolve a named route. The actual 401 JSON response
        // is returned by the handleUnauthenticated exception handler below.
        $middleware->redirectGuestsTo('/login');

        // Remove SubstituteBindings from the default 'api' middleware group.
        // By default Laravel runs it there — BEFORE any route middleware, which
        // means route model binding fires before our 'tenant' middleware can set
        // the database connection, resulting in "No database selected" errors.
        // We re-add it per-group in api.php, placed explicitly after 'tenant'.
        $middleware->api(remove: [
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        // Register custom middleware aliases so routes can use short names like:
        //   ->middleware('tenant')        instead of the full class name
        //   ->middleware('role:admin')    for role-based access control
        //   ->middleware('bindings')      instead of the full SubstituteBindings class
        $middleware->alias([
            'tenant'   => \App\Http\Middleware\EnsureUserHasTenant::class,
            'role'     => \App\Http\Middleware\CheckRole::class,
            'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(handleUnauthenticated(...));
        $exceptions->render(handleModelNotFound(...));
        $exceptions->render(handleRouteNotFound(...));
        $exceptions->render(handleMethodNotAllowed(...));
        $exceptions->render(handleValidation(...));
        $exceptions->render(handleServerError(...));
    })->create();
