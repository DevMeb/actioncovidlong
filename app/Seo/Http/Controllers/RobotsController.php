<?php

namespace App\Seo\Http\Controllers;

use App\Seo\Url;
use Illuminate\Http\Response;

class RobotsController
{
    public function __invoke(): Response
    {
        // Adresse provisoire : rien ne doit être indexé.
        if (! config('site.indexable')) {
            return response("User-agent: *\nDisallow: /\n")->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        // L'adresse de l'administration n'est volontairement pas listée (elle doit rester discrète).
        $contenu = implode("\n", [
            'User-agent: *',
            'Disallow: /!/',
            '',
            'Sitemap: '.Url::absolue('/sitemap.xml'),
            '',
        ]);

        return response($contenu)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
