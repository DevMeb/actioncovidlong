<?php

namespace App\Content;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    public static function ressources(?string $genre = null): LengthAwarePaginator
    {
        $requete = Entry::query()->where('collection', 'ressources')->whereStatus('published')
            ->when($genre, fn ($q) => $q->where('kind', $genre))
            ->orderByDesc('date');

        return self::paginer($requete, 'page_ressources');
    }

    public static function genresPresents(): Collection
    {
        $presents = Entry::query()->where('collection', 'ressources')->whereStatus('published')
            ->get()->map(fn ($ressource) => $ressource->get('kind'))->filter()->unique();

        return collect(self::options('ressources', 'ressource', 'kind'))->only($presents->all());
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
