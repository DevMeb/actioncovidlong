<?php

namespace App\Content\Support;

use Illuminate\Support\Collection;
use Statamic\Contracts\Query\Builder;
use Statamic\Fields\Value;

class Valeurs
{
    /**
     * Liste d'éléments d'un champ multiple (assets, entrées, termes), que Statamic
     * fournisse un tableau, une requête ou une valeur augmentée.
     */
    public static function liste(mixed $valeur): Collection
    {
        if ($valeur instanceof Value) {
            $valeur = $valeur->value();
        }

        if ($valeur instanceof Builder) {
            return $valeur->get();
        }

        return collect($valeur ?? [])->filter()->values();
    }
}
