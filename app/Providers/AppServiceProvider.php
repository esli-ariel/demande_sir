<?php

namespace App\Providers;

use Illuminate\Auth\Events\{Failed, Lockout, Login, Logout, PasswordReset};
use Illuminate\Support\Facades\{Event, Log};
use Illuminate\Support\ServiceProvider;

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
        \Illuminate\Support\Facades\Auth::provider('active_eloquent', fn ($app, array $config) => new \App\Auth\ActiveUserProvider($app['hash'], $config['model']));

        foreach ([Login::class => 'login', Logout::class => 'logout', Failed::class => 'login_failed', Lockout::class => 'lockout', PasswordReset::class => 'password_reset'] as $event => $name) {
            Event::listen($event, fn (object $e) => Log::channel('security')->info($name, [
                'user_id' => ($e->user ?? null)?->getAuthIdentifier(),
                'email' => $e instanceof Failed ? ($e->credentials['email'] ?? null) : null,
                'ip' => request()->ip(),
            ]));
        }
    }
}
