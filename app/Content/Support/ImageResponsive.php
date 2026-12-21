<?php

namespace App\Content\Support;

use Statamic\Contracts\Assets\Asset;
use Statamic\Facades\Image;
use Statamic\Fields\Value;

/**
 * Attributs d'une image responsive en WebP (presets Glide webp-480/960/1600).
 */
class ImageResponsive
{
    private const LARGEURS = [480, 960, 1600];

    /** @return array{src: string, srcset: string, width: ?int, height: ?int, alt: string, position: ?string}|null */
    public static function depuis(mixed $asset): ?array
    {
        if ($asset instanceof Value) {
            $asset = $asset->value();
        }

        if (! $asset instanceof Asset || ! $asset->isImage()) {
            return null;
        }

        $largeurOriginale = (int) $asset->width();
        $largeurs = array_values(array_filter(self::LARGEURS, fn ($l) => $largeurOriginale === 0 || $l <= $largeurOriginale)) ?: [480];
        $urls = collect($largeurs)->mapWithKeys(fn ($l) => [$l => Image::manipulate($asset, ['p' => 'webp-'.$l])]);

        return [
            'src' => $urls[$largeurs[min(1, count($largeurs) - 1)]],
            'srcset' => $urls->map(fn ($url, $l) => $url.' '.$l.'w')->implode(', '),
            'width' => $asset->width() ? (int) $asset->width() : null,
            'height' => $asset->height() ? (int) $asset->height() : null,
            'alt' => (string) $asset->get('alt'),
            'position' => self::position($asset->get('focus')),
        ];
    }

    /**
     * Point focal réglé dans l'admin (« x-y-zoom », en %) → valeur CSS object-position ; null si absent ou invalide
     * (l'image reste alors centrée). Le zoom est ignoré : seul le cadrage compte ici.
     */
    private static function position(mixed $focus): ?string
    {
        if (! is_string($focus) || ! preg_match('/^(\d+(?:\.\d+)?)-(\d+(?:\.\d+)?)(?:-[\d.]+)?$/', $focus, $m)) {
            return null;
        }
        if ((float) $m[1] > 100 || (float) $m[2] > 100) {
            return null;
        }

        return ((float) $m[1]).'% '.((float) $m[2]).'%';
    }

    /**
     * Image de marque générée par `npm run images` (repli quand l'admin n'a rien choisi).
     *
     * @param  list<int>  $largeurs
     * @return array{src: string, srcset: string, width: int, height: int, alt: string, position: null}
     */
    public static function marque(string $nom, array $largeurs, int $largeur, int $hauteur, string $alt): array
    {
        return [
            'src' => "/images/{$nom}-{$largeurs[min(1, count($largeurs) - 1)]}.webp",
            'srcset' => collect($largeurs)->map(fn ($l) => "/images/{$nom}-{$l}.webp {$l}w")->implode(', '),
            'width' => $largeur,
            'height' => $hauteur,
            'alt' => $alt,
            'position' => null,
        ];
    }
}
