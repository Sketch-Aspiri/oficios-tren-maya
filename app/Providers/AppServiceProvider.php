<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Temayin IA: cada pregunta llama a un proveedor externo (con la clave de la persona).
        RateLimiter::for('temayin-chat', fn (Request $request) => Limit::perMinute((int) config('ecosistema.temayin.limite_por_minuto', 6))->by((string) ($request->user()?->id ?: $request->ip())));
        RateLimiter::for('ecosistema-puente', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        //
    }
}
