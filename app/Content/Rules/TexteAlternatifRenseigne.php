<?php

namespace App\Content\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Statamic\Facades\Asset;

/**
 * Refuse l'enregistrement si une image choisie n'a pas de texte alternatif (WCAG).
 *
 * Le texte alternatif est stocké sur l'image (médiathèque) : il se saisit une seule fois,
 * puis sert partout où l'image est utilisée.
 */
class TexteAlternatifRenseigne implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (array_filter((array) $value) as $reference) {
            $asset = Asset::find(str_contains($reference, '::') ? $reference : 'images::'.$reference);

            if ($asset && blank($asset->get('alt'))) {
                $fail("L'image « {$asset->basename()} » n'a pas de texte alternatif : cliquez sur l'image puis renseignez « Texte alternatif ».");
            }
        }
    }
}
