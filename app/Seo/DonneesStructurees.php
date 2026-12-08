<?php

namespace App\Seo;

use App\Content\FilAriane;
use Statamic\Contracts\Entries\Entry;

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
            'logo' => Url::absolue('/images/logo-acl-sceau.png'),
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
                'logo' => ['@type' => 'ImageObject', 'url' => Url::absolue('/images/logo-acl-sceau.png')],
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    private function filAriane(Entry $entree): ?array
    {
        $etapes = FilAriane::pour($entree);

        if (count($etapes) < 2) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($etapes)->map(fn (array $etape, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $etape['titre'],
                'item' => Url::absolue($etape['url']),
            ])->all(),
        ];
    }
}
