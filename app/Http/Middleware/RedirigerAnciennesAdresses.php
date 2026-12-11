<?php

namespace App\Http\Middleware;

use App\Content\Redirections;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Page introuvable à une ancienne adresse (slug modifié dans l'admin) : redirection permanente (301)
 * vers l'adresse actuelle, en gardant les paramètres de l'adresse (filtres, pagination).
 */
class RedirigerAnciennesAdresses
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        if ($reponse->getStatusCode() !== 404 || ! $request->isMethodSafe()) {
            return $reponse;
        }

        $cible = Redirections::cible($request->getPathInfo());
        if (! $cible) {
            return $reponse;
        }

        $parametres = $request->getQueryString();

        return redirect($cible.($parametres ? '?'.$parametres : ''), 301);
    }
}
