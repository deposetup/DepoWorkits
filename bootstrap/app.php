<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'lisans' => \App\Http\Middleware\EnsureLicenseActive::class,
            'ilac-api' => \App\Http\Middleware\EnsureIlacApiAnahtari::class,
            'bildirim' => \App\Http\Middleware\EnsureBildirimYetkisi::class,
            'kvkk' => \App\Http\Middleware\EnsureKvkk::class,
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'musteri-gozu' => \App\Http\Middleware\MusteriGozuKoruma::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
