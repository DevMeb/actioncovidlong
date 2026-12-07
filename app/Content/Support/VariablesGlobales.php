<?php

namespace App\Content\Support;

use Statamic\Facades\GlobalSet;

/**
 * Remplace, dans un texte HTML saisi dans l'admin, les variables {{ globale:champ }}
 * par les valeurs des globals (ex. {{ association:adresse }}).
 *
 * Les informations de l'association ne sont ainsi saisies qu'une fois (Globals) et
 * reprises dans les pages légales. Une variable inconnue reste affichée telle quelle,
 * pour que l'oubli se voie.
 */
class VariablesGlobales
{
    private const MOTIF = '/\{\{\s*([a-z_]+):([a-z_]+)\s*\}\}/';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $valeurs = null;

    /**
     * @param  array<string, array<string, mixed>>|null  $valeurs  Valeurs par globale ; lues dans Statamic si absent.
     */
    public function __construct(?array $valeurs = null)
    {
        $this->valeurs = $valeurs;
    }

    public function remplacer(?string $html): string
    {
        return preg_replace_callback(self::MOTIF, function (array $variable) {
            [$texte, $globale, $champ] = $variable;
            $valeur = $this->valeurs()[$globale][$champ] ?? null;

            if (! is_string($valeur) && ! is_numeric($valeur)) {
                return $texte;
            }

            $valeur = (string) $valeur;

            if ($champ === 'email' && filter_var($valeur, FILTER_VALIDATE_EMAIL)) {
                return '<a href="mailto:'.e($valeur).'">'.e($valeur).'</a>';
            }

            return nl2br(e($valeur), false);
        }, (string) $html);
    }

    /** @return array<string, array<string, mixed>> */
    private function valeurs(): array
    {
        return $this->valeurs ??= GlobalSet::all()
            ->mapWithKeys(fn ($set) => [$set->handle() => $set->in('default')?->data()->all() ?? []])
            ->all();
    }
}
