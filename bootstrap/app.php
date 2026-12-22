<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\ActiveUser::class,
        ]);
        $middleware->alias([
            'owner' => \App\Http\Middleware\OwnerOnly::class,
            'driver.only' => \App\Http\Middleware\DriverOnly::class,
            'rider.only' => \App\Http\Middleware\RiderOnly::class,
            'barista.only' => \App\Http\Middleware\BaristaOnly::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
