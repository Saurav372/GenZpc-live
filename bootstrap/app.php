<?php

use App\Http\Middleware\AdminHost;
use App\Http\Middleware\SeparateGuards;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['part_number', 'rows.*.part_number']);
        $middleware->web(prepend: [AdminHost::class], append: [SeparateGuards::class]);
        $middleware->preventRequestForgery(except: ['payu/callback']);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*', 'staff/*') ? '/admin/login' : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['otp', 'proof', 'code', 'initial']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
