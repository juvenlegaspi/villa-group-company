<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\RestrictShippingTvAccount::class]);
        $middleware->validateCsrfTokens(except: [
            'vessel-location/*/automatic',
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'division' => \App\Http\Middleware\DivisionMiddleware::class,
            'password.changed' => \App\Http\Middleware\EnsurePasswordIsChanged::class,
            'active' => \App\Http\Middleware\EnsureActiveUser::class,
            'user.manager' => \App\Http\Middleware\UserManagementMiddleware::class,
            'owner.dashboard-only' => \App\Http\Middleware\OwnerDashboardOnly::class,
            'module.access' => \App\Http\Middleware\EnsureModuleAccess::class,
            'villa-group.access' => \App\Http\Middleware\EnsureVillaGroupAccess::class,
            'villa-group.access' => \App\Http\Middleware\EnsureVillaGroupAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
