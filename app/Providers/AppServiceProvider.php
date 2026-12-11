<?php

namespace App\Providers;

use App\Content\NoterAnciennesAdresses;
use App\Http\Middleware\DesactiverReinitialisationMotDePasse;
use App\Site\DonneesDuSite;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Statamic\Events\EntrySaving;
use Statamic\Statamic;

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

        // Slug modifié dans l'admin : l'ancienne adresse est notée pour être redirigée (301).
        Event::listen(EntrySaving::class, NoterAnciennesAdresses::class);

        $this->couperMotDePasseOublie();
    }

    /**
     * « Mot de passe oublié » coupé (config site.reinitialisation_mot_de_passe) : adresses en 404 dans l'admin
     * et sur le site public, lien masqué sur la page de connexion de l'admin.
     */
    private function couperMotDePasseOublie(): void
    {
        $routeur = $this->app['router'];
        $routeur->pushMiddlewareToGroup('statamic.cp', DesactiverReinitialisationMotDePasse::class);
        $routeur->pushMiddlewareToGroup('web', DesactiverReinitialisationMotDePasse::class);

        if (! config('site.reinitialisation_mot_de_passe')) {
            $css = public_path('css/admin-statamic.css');
            Statamic::externalStyle('/css/admin-statamic.css?v='.(is_file($css) ? filemtime($css) : 0));
        }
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
