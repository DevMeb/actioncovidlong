<?php

namespace App\Seo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sur une adresse provisoire (SITE_INDEXABLE=false), demande aux moteurs de ne rien indexer.
 */
class BloquerIndexation
{
    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        if (! config('site.indexable')) {
            $reponse->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $reponse;
    }
}
