<?php

namespace App\Providers;

use App\Site\DonneesDuSite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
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
        $this->limiterLesEnvoisDeFormulaires();

        // Templates de page + layout : en-tête, pied de page, globals.
        View::composer(['layout', 'home', 'contact', 'plan-du-site', 'errors.*'], DonneesDuSite::class);
    }

    /**
     * Remplace la limite de Statamic (10 envois/minute) par une limite adaptée
     * à un formulaire de contact associatif : anti-spam (SPEC §4.8).
     */
    private function limiterLesEnvoisDeFormulaires(): void
    {
        RateLimiter::for('statamic.forms', function (Request $request) {
            if ($request->isPrecognitive()) {
                return Limit::perMinute(30)->by('precognition:'.$request->ip());
            }

            return [
                Limit::perMinute(3)->by('envoi-minute:'.$request->ip()),
                Limit::perDay(20)->by('envoi-jour:'.$request->ip()),
            ];
        });
    }
}
