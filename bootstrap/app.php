<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use App\Http\Middleware\SchoolScopeMiddleware;
use App\Http\Middleware\CheckSchoolSubscription;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',   // ← make sure this line exists
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
    ->withMiddleware(function (Middleware $middleware) {
    $middleware->statefulApi();

    $middleware->alias([
        'school.scope'        => SchoolScopeMiddleware::class,
        'school.subscription' => CheckSchoolSubscription::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
