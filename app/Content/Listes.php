<?php

namespace App\Content;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Statamic\Facades\Collection as Collections;
use Statamic\Facades\Entry;

/**
 * Listes paginées et filtrables des articles et des ressources (SPEC §7).
 */
class Listes
{
    public const PAR_PAGE = 12;

    /** Articles publiés, éventuellement d'une rubrique et d'un type, 12 par page. */
    public static function articles(?string $rubrique = null, ?string $type = null): LengthAwarePaginator
    {
        $requete = Entry::query()->where('collection', 'articles')->whereStatus('published')
            ->when($rubrique, fn ($q) => $q->whereTaxonomy('rubriques::'.$rubrique))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('date');

        return self::paginer($requete, 'page');
    }

    /** Types de publication présents (pour n'afficher que les filtres utiles). */
    public static function typesPresents(?string $rubrique = null): Collection
    {
        $options = self::options('articles', 'article', 'type');
        $presents = Entry::query()->where('collection', 'articles')->whereStatus('published')
            ->when($rubrique, fn ($q) => $q->whereTaxonomy('rubriques::'.$rubrique))
            ->get()->map(fn ($article) => $article->get('type'))->filter()->unique();

        return collect($options)->only($presents->all());
    }

    /** Filtre de la page « Actualités et ressources » qui regroupe la collection Ressources. */
    public const FILTRE_RESSOURCES = 'ressources';

    /**
     * Filtres de la page « Actualités et ressources » (valeur => libellé) : les catégories proposées aux articles
     * (champ « actualites_categorie »), puis les ressources. « Toutes » n'en fait pas partie.
     *
     * @return array<string, string>
     */
    public static function filtresActualites(): array
    {
        return self::options('articles', 'article', 'actualites_categorie')
            + [self::FILTRE_RESSOURCES => 'Ressources et documents utiles'];
    }

    /**
     * Page « Actualités et ressources » : articles auxquels une catégorie a été donnée (les autres, plaidoyers
     * compris, restent dans leur rubrique) et ressources, du plus récent au plus ancien, 12 par page.
     */
    public static function actualitesEtRessources(?string $filtre = null): LengthAwarePaginator
    {
        $categories = array_keys(self::options('articles', 'article', 'actualites_categorie'));
        $articles = $filtre === self::FILTRE_RESSOURCES ? collect() : Entry::query()
            ->where('collection', 'articles')->whereStatus('published')
            ->whereIn('actualites_categorie', $filtre ? [$filtre] : $categories)
            ->get();
        $ressources = $filtre && $filtre !== self::FILTRE_RESSOURCES ? collect() : Entry::query()
            ->where('collection', 'ressources')->whereStatus('published')->get();

        $tout = $articles->concat($ressources)->sortByDesc(fn ($entree) => $entree->date()?->timestamp)->values();
        $page = Paginator::resolveCurrentPage('page');

        return (new Paginator($tout->forPage($page, self::PAR_PAGE)->values(), $tout->count(), self::PAR_PAGE, $page, [
            'path' => request()->url(),
            'pageName' => 'page',
        ]))->withQueryString();
    }

    /** @return array<string, string> */
    public static function options(string $collection, string $blueprint, string $champ): array
    {
        return Collections::find($collection)->entryBlueprint($blueprint)->field($champ)->get('options') ?? [];
    }

    private static function paginer($requete, string $parametre): LengthAwarePaginator
    {
        return $requete->paginate(self::PAR_PAGE, ['*'], $parametre)
            ->withPath(request()->url())
            ->withQueryString();
    }
}
