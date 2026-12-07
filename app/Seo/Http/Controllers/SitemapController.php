<?php

namespace App\Seo\Http\Controllers;

use App\Seo\Publications;
use Illuminate\Http\Response;

class SitemapController
{
    public function __invoke(Publications $publications): Response
    {
        return response()
            ->view('seo.sitemap', ['entrees' => $publications->pages()->concat($publications->articles())])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
