<?php

namespace App\Seo\Http\Controllers;

use App\Seo\Association;
use App\Seo\Publications;
use Illuminate\Http\Response;

class FluxRssController
{
    public function __invoke(Publications $publications, Association $association): Response
    {
        return response()
            ->view('seo.flux', [
                'articles' => $publications->articles(20),
                'nom' => $association->nom(),
                'description' => $association->presentation(),
            ])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
