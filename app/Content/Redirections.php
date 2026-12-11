<?php

namespace App\Content;

use Illuminate\Support\Facades\File;
use Statamic\Facades\Entry;
use Statamic\Facades\YAML;

/**
 * Anciennes adresses des entrées (adresse => identifiant), pour rediriger (301) un lien ancien vers
 * l'adresse actuelle après un changement de slug dans l'admin. L'identifiant suffit : la cible est toujours
 * l'adresse du moment, sans chaîne de redirections, même après plusieurs renommages.
 */
class Redirections
{
    /** @return array<string, string> */
    public static function toutes(): array
    {
        $fichier = config('site.redirections');

        return File::exists($fichier) ? (array) YAML::parse(File::get($fichier)) : [];
    }

    public static function noter(string $ancienne, string $id): void
    {
        $ancienne = '/'.trim($ancienne, '/');
        if ($ancienne === '/') {
            return;
        }

        $toutes = self::toutes();
        if (($toutes[$ancienne] ?? null) === $id) {
            return;
        }
        $toutes[$ancienne] = $id;
        ksort($toutes);

        $fichier = config('site.redirections');
        File::ensureDirectoryExists(dirname($fichier));
        File::put($fichier, "# Anciennes adresses du site => identifiant de la page ou de l'article (notées automatiquement).\n".YAML::dump($toutes));
    }

    /** Adresse actuelle vers laquelle rediriger un chemin ancien, ou null. */
    public static function cible(string $chemin): ?string
    {
        $chemin = '/'.trim(rawurldecode($chemin), '/');
        $id = self::toutes()[$chemin] ?? null;
        $entree = $id ? Entry::find($id) : null;

        if (! $entree || ! $entree->published() || ! $entree->url() || rtrim($entree->url(), '/') === $chemin) {
            return null;
        }

        return $entree->url();
    }
}
