<?php

namespace App\Seo;

use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Entry as Entries;

/**
 * Données structurées JSON-LD (SPEC §9) : NGO sur l'accueil, Article sur les
 * articles, fil d'Ariane (BreadcrumbList) sur toutes les autres pages.
 */
class DonneesStructurees
{
    public function __construct(private Association $association = new Association) {}

    /** @return array<string, mixed>|null */
    public function pour(?Entry $entree, MetaDonnees $meta): ?array
    {
        if (! $entree) {
            return null;
        }

        $graphe = match (true) {
            $entree->url() === '/' => [$this->organisation()],
            $entree->collectionHandle() === 'articles' => [$this->article($entree, $meta), $this->filAriane($entree)],
            default => [$this->filAriane($entree)],
        };

        return ['@context' => 'https://schema.org', '@graph' => array_values(array_filter($graphe))];
    }

    /** @return array<string, mixed> */
    public function organisation(): array
    {
        return array_filter([
            '@type' => 'NGO',
            '@id' => Url::absolue('/#organisation'),
            'name' => $this->association->nom(),
            'alternateName' => 'ACL',
            'url' => Url::absolue('/'),
            'logo' => Url::absolue('/icon-512.png'),
            'slogan' => $this->association->get('slogan'),
            'description' => $this->association->presentation(),
            'email' => $this->association->email(),
            'sameAs' => $this->association->reseaux() ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    private function article(Entry $article, MetaDonnees $meta): array
    {
        $auteur = (string) $article->get('author');

        return array_filter([
            '@type' => 'Article',
            'headline' => (string) $article->get('title'),
            'description' => $meta->description,
            'image' => [$meta->image],
            'datePublished' => $meta->publieLe,
            'dateModified' => $meta->modifieLe,
            'inLanguage' => 'fr-FR',
            'mainEntityOfPage' => $meta->canonique,
            'articleSection' => $article->augmentedValue('rubriques')->value()?->get()->map->title()->all() ?: null,
            'author' => $auteur !== ''
                ? ['@type' => 'Person', 'name' => $auteur]
                : ['@id' => Url::absolue('/#organisation'), '@type' => 'NGO', 'name' => $this->association->nom()],
            'publisher' => [
                '@type' => 'NGO',
                '@id' => Url::absolue('/#organisation'),
                'name' => $this->association->nom(),
                'logo' => ['@type' => 'ImageObject', 'url' => Url::absolue('/icon-512.png')],
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    private function filAriane(Entry $entree): ?array
    {
        $etapes = collect($this->ancetres($entree))->push($entree)
            ->prepend(Entries::query()->where('collection', 'pages')->where('slug', 'accueil')->first())
            ->filter()
            ->unique(fn (Entry $e) => $e->id())
            ->values();

        if ($etapes->count() < 2) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $etapes->map(fn (Entry $e, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $e->url() === '/' ? 'Accueil' : (string) $e->get('title'),
                'item' => Url::absolue($e->url()),
            ])->all(),
        ];
    }

    /** @return list<Entry> Pages parentes, de la plus haute à la plus proche. */
    private function ancetres(Entry $entree): array
    {
        if ($entree->collectionHandle() === 'articles') {
            return array_filter([$this->pageDeRubrique($entree)]);
        }

        $ancetres = [];
        for ($parent = $entree->parent(); $parent; $parent = $parent->parent()) {
            array_unshift($ancetres, $parent);
        }

        return $ancetres;
    }

    /** Page qui liste la première rubrique de l'article (repli : Actualités et ressources). */
    private function pageDeRubrique(Entry $article): ?Entry
    {
        $rubrique = collect($article->get('rubriques'))->first();

        return ($rubrique ? Entries::query()->where('collection', 'pages')->where('rubrique', $rubrique)->first() : null)
            ?? Entries::query()->where('collection', 'pages')->where('slug', 'actualites-et-ressources')->first();
    }
}
