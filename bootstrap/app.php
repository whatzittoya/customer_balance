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
        $middleware->alias([
            'store'    => \App\Http\Middleware\ResolveClient::class,
            'staff'    => \App\Http\Middleware\RequireStaff::class,
            'customer' => \App\Http\Middleware\RequireCustomer::class,
            'nohistory' => \App\Http\Middleware\NoHistory::class,
        ]);
        // The sync API stores POS rows exactly as sent: a leading space in a
        // name or member code, or an empty e-mail, must not change on the way.
        $syncApi = fn (\Illuminate\Http\Request $r) => $r->is('api/sync/*');
        $middleware->trimStrings(except: [$syncApi]);
        $middleware->convertEmptyStringsToNull(except: [$syncApi]);
        // Only super admins use Laravel's auth guard.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.clients'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
