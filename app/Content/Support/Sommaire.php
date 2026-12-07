<?php

namespace App\Content\Support;

use Illuminate\Support\Str;

/**
 * Ajoute des ancres aux intertitres H2 d'un contenu riche et en extrait le sommaire
 * (pages longues, SPEC §7-8).
 */
class Sommaire
{
    /** @var list<array{id: string, titre: string}> */
    private array $entrees = [];

    /** @var array<string, int> */
    private array $utilises = [];

    public function ancrer(string $html): string
    {
        return preg_replace_callback('#<h2([^>]*)>(.*?)</h2>#s', function (array $m) {
            $titre = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $id = Str::slug($titre) ?: 'partie';
            $this->utilises[$id] = ($this->utilises[$id] ?? 0) + 1;
            $id .= $this->utilises[$id] > 1 ? '-'.$this->utilises[$id] : '';
            $this->entrees[] = ['id' => $id, 'titre' => $titre];

            return '<h2'.$m[1].' id="'.$id.'">'.$m[2].'</h2>';
        }, $html);
    }

    /** @return list<array{id: string, titre: string}> */
    public function entrees(): array
    {
        return $this->entrees;
    }

    /** Un sommaire n'aide que sur une page longue. */
    public function estUtile(): bool
    {
        return count($this->entrees) >= 2;
    }
}
