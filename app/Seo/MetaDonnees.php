<?php

namespace App\Seo;

use Illuminate\Support\Str;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Entries\Entry;
use Statamic\Facades\Image;

/**
 * Titre, description, URL canonique et image de partage d'une page,
 * avec valeurs par défaut quand les champs SEO ne sont pas remplis (SPEC §9).
 */
class MetaDonnees
{
    public const IMAGE_PAR_DEFAUT = '/images/partage-defaut.png';

    public function __construct(
        public readonly string $titre,
        public readonly string $description,
        public readonly string $canonique,
        public readonly string $image,
        public readonly string $imageAlt,
        public readonly ?int $imageLargeur,
        public readonly ?int $imageHauteur,
        public readonly string $type,
        public readonly ?string $publieLe = null,
        public readonly ?string $modifieLe = null,
    ) {}

    public static function pour(?Entry $entree, ?Association $association = null): self
    {
        $association ??= new Association;
        $site = (string) config('app.name');

        $titre = (string) ($entree?->get('seo_title') ?: $entree?->get('title') ?: $association->nom());
        $titreComplet = Str::contains($titre, $site) ? $titre : $titre.' – '.$site;

        $description = (string) ($entree?->get('seo_description')
            ?: $entree?->get('intro')
            ?: $entree?->get('excerpt')
            ?: $association->presentation());

        $estArticle = $entree?->collectionHandle() === 'articles';
        [$image, $alt, $largeur, $hauteur] = self::image($entree, $association);

        return new self(
            titre: $titreComplet,
            description: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($description))), 157, '…', preserveWords: true),
            canonique: Url::absolue($entree?->url() ?? '/'),
            image: $image,
            imageAlt: $alt,
            imageLargeur: $largeur,
            imageHauteur: $hauteur,
            type: $estArticle ? 'article' : 'website',
            publieLe: $estArticle ? $entree->date()?->toIso8601String() : null,
            modifieLe: $estArticle ? $entree->lastModified()?->toIso8601String() : null,
        );
    }

    /** @return array{0: string, 1: string, 2: ?int, 3: ?int} */
    private static function image(?Entry $entree, Association $association): array
    {
        foreach (['og_image', 'featured_image', 'hero_image'] as $champ) {
            $asset = $entree?->augmentedValue($champ)->value();

            if ($asset instanceof Asset && $asset->isImage()) {
                return [
                    Url::absolue(Image::manipulate($asset, ['w' => 1200, 'h' => 630, 'fit' => 'crop_focal'])),
                    (string) $asset->get('alt'),
                    1200,
                    630,
                ];
            }
        }

        return [Url::absolue(self::IMAGE_PAR_DEFAUT), $association->nom(), 1200, 630];
    }
}
