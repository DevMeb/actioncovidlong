<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * « Mot de passe oublié » coupé tant que config('site.reinitialisation_mot_de_passe') est faux : les adresses
 * de l'admin et du site public qui envoient ou utilisent le lien de réinitialisation répondent 404.
 */
class DesactiverReinitialisationMotDePasse
{
    public const ROUTES = [
        'statamic.cp.password.request',
        'statamic.cp.password.email',
        'statamic.cp.password.reset',
        'statamic.cp.password.reset.action',
        'statamic.password.email',
        'statamic.password.reset',
        'statamic.password.reset.action',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('site.reinitialisation_mot_de_passe') && in_array($request->route()?->getName(), self::ROUTES, true)) {
            abort(404);
        }

        return $next($request);
    }
}
