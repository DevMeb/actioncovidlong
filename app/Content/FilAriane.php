<?php

namespace App\Content;

use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;

/**
 * Fil d'Ariane d'une page ou d'un article : accueil › pages parentes › page.
 * Un article est rattaché à la page de sa première rubrique.
 */
class FilAriane
{
    /** @return list<array{titre: string, url: string}> Vide pour l'accueil. */
    public static function pour(?Entry $entree): array
    {
        if (! $entree || $entree->url() === '/') {
            return [];
        }

        $etapes = collect(self::ancetres($entree))->push($entree)
            ->prepend(Entries::query()->where('collection', 'pages')->where('slug', 'accueil')->first())
            ->filter()
            ->unique(fn (Entry $e) => $e->id())
            ->values();

        return $etapes->map(fn (Entry $e) => [
            'titre' => $e->url() === '/' ? 'Accueil' : (string) $e->get('title'),
            'url' => (string) $e->url(),
        ])->all();
    }

    /** @return list<Entry> */
    private static function ancetres(Entry $entree): array
    {
        if ($entree->collectionHandle() === 'articles') {
            return array_filter([Rubriques::pageParente($entree)]);
        }

        $ancetres = [];
        for ($parent = $entree->parent(); $parent; $parent = $parent->parent()) {
            array_unshift($ancetres, $parent);
        }

        return $ancetres;
    }
}
