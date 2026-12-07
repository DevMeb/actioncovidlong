<?php

namespace App\Content;

use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Blink;
use Statamic\Facades\Entry as Entries;

/**
 * Lien entre rubriques (taxonomie), pages de rubrique et couleurs d'affichage.
 */
class Rubriques
{
    /** Couleur (fuchsia, bleu, vert) associée à chaque type de publication. */
    public const COULEUR_PAR_TYPE = [
        'plaidoyer' => 'fuchsia',
        'prise-de-position' => 'fuchsia',
        'communique' => 'fuchsia',
        'analyse' => 'bleu',
        'reflexion' => 'bleu',
        'article' => 'bleu',
        'actualite' => 'vert',
    ];

    public static function couleurDuType(?string $type): string
    {
        return self::COULEUR_PAR_TYPE[$type] ?? 'bleu';
    }

    /** Page qui liste les articles de la rubrique, s'il y en a une. */
    public static function pagePour(?string $rubrique): ?Entry
    {
        if (! $rubrique) {
            return null;
        }

        return Blink::once('page-rubrique-'.$rubrique, fn () => Entries::query()
            ->where('collection', 'pages')->where('rubrique', $rubrique)->whereStatus('published')->first());
    }

    /** Page de la première rubrique d'un article, sinon « Actualités et ressources ». */
    public static function pageParente(Entry $article): ?Entry
    {
        return self::pagePour(collect($article->get('rubriques'))->first())
            ?? Entries::query()->where('collection', 'pages')->where('slug', 'actualites-et-ressources')->first();
    }
}
