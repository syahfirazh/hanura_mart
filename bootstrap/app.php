<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetAuthArea;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Percayai reverse proxy (seperti ngrok) agar HTTPS & IP klien terbaca tepat
        $middleware->trustProxies(at: '*');

        // Alias middleware RBAC: role:admin | owner | stokis | pac
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Header keamanan untuk seluruh respons web
        $middleware->appendToGroup('web', SecurityHeaders::class);

        // Menentukan guard (peran) aktif berdasarkan area URL: /admin, /owner, /stokis, selainnya = publik/PAC
        $middleware->appendToGroup('web', SetAuthArea::class);

        // Webhook payment gateway dikirim server-ke-server (tanpa CSRF token),
        // keabsahannya diverifikasi lewat signature_key.
        $middleware->preventRequestForgery(except: [
            'payment/webhook/midtrans',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();