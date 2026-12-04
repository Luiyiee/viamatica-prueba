<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // El enlace de recuperacion apunta al FRONTEND, no a una ruta de Laravel.
        ResetPassword::createUrlUsing(function ($usuario, string $token) {
            return config('app.frontend_url')
                . '/reset-password?token=' . $token
                . '&email=' . urlencode($usuario->email);
        });
    }
}
