<?php

namespace App\Seo;

use Illuminate\Support\Collection;
use Statamic\Facades\Entry;

/**
 * Contenus publiés et visibles (les articles programmés sont exclus).
 */
class Publications
{
    public function pages(): Collection
    {
        return Entry::query()->where('collection', 'pages')->whereStatus('published')->get()
            ->filter(fn ($page) => $page->url() !== null)
            // Pages légales hors sitemap : sans intérêt pour la recherche.
            ->reject(fn ($page) => $page->blueprint()->handle() === 'legal')
            ->values();
    }

    public function articles(?int $nombre = null): Collection
    {
        return Entry::query()->where('collection', 'articles')->whereStatus('published')
            ->orderByDesc('date')
            ->when($nombre, fn ($requete) => $requete->limit($nombre))
            ->get();
    }
}
