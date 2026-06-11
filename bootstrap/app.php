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
    ->withCommands([
        \App\Console\Commands\SendObligationReminders::class,
        \App\Console\Commands\ArchiveContractAgreementReport::class,
        \App\Console\Commands\ArchiveAdvisoryReport::class,
        \App\Console\Commands\ArchiveDisputeReport::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'legal.role' => \App\Http\Middleware\RequireRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
