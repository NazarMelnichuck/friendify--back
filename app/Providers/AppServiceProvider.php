<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\UseSessionForWebSocket;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
//        Route::middlewareGroup('web', [
//            \Illuminate\Session\Middleware\StartSession::class,
//            UseSessionForWebSocket::class,
//        ]);
    }
}
