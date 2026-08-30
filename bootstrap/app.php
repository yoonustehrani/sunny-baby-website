<?php

use App\Jobs\{CancelDanglingOrders, CheckForPendingOrders, FinalizeSuspendedOrdersThatAreDue};
use Illuminate\Console\Scheduling\Schedule;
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
    ->withMiddleware(function (Middleware $middleware) {
        // $middleware->trustHosts(['*']);
        $middleware->trustProxies('*');
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->withEvents(discover: [
        __DIR__.'/../app/Listeners',
    ])->withSchedule(function (Schedule $schedule) {
        $schedule->job(CancelDanglingOrders::class)->everyMinute();
        $schedule->job(CheckForPendingOrders::class)->everyFiveMinutes();
        $schedule->job(FinalizeSuspendedOrdersThatAreDue::class)->hourly();
    })->create();
