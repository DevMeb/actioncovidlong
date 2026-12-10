<?php

namespace App\Site;

use Statamic\Facades\Entry;
use Statamic\Facades\Nav;

/**
 * Menus du site (navigations Statamic « main » et « pied_de_page »), réduits à
 * ce dont les templates ont besoin : intitulé, chapô de la page (sous-menu), adresse, état actif, bouton, enfants.
 */
class Menu
{
    /** @return list<array{titre: string, chapo: string, url: string, actif: bool, courant: bool, bouton: bool, enfants: list<array>}> */
    public static function liens(string $navigation, string $cheminCourant): array
    {
        $arbre = Nav::find($navigation)?->in('default')?->tree() ?? [];

        return self::convertir($arbre, '/'.ltrim($cheminCourant, '/'));
    }

    private static function convertir(array $elements, string $courant): array
    {
        $liens = [];

        foreach ($elements as $element) {
            $entree = isset($element['entry']) ? Entry::find($element['entry']) : null;

            if ($entree && ! $entree->published()) {
                continue;
            }

            $url = $entree?->url() ?? ($element['url'] ?? null);
            if (! $url) {
                continue;
            }

            $enfants = self::convertir($element['children'] ?? [], $courant);
            $estCourant = rtrim($url, '/') === rtrim($courant, '/') || ($url === '/' && $courant === '/');

            $liens[] = [
                'titre' => (string) ($element['title'] ?? $entree?->get('title')),
                'chapo' => (string) $entree?->get('intro'),
                'url' => $url,
                'courant' => $estCourant,
                // Rubrique active : la page elle-même ou l'une de ses sous-pages.
                'actif' => $estCourant || ($url !== '/' && str_starts_with($courant, rtrim($url, '/').'/')),
                'bouton' => (bool) ($element['data']['bouton'] ?? false),
                'enfants' => $enfants,
            ];
        }

        return $liens;
    }
}
