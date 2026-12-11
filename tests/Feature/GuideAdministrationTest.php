<?php

namespace Tests\Feature;

use Statamic\Facades\User;
use Tests\TestCase;

/**
 * Le guide d'administration (docs/guide-administration.md) s'affiche sur le tableau de bord de l'administration.
 */
class GuideAdministrationTest extends TestCase
{
    /** @return list<array{html: string}> */
    private function widgets(): array
    {
        $this->actingAs(User::make()->id('admin-test')->email('admin@example.test')->makeSuper());
        $html = $this->get('/'.config('statamic.cp.route').'/dashboard')->assertOk()->getContent();
        preg_match('/data-page="([^"]*)"/', $html, $m);

        return json_decode(html_entity_decode($m[1]), true)['props']['widgets'];
    }

    public function test_le_guide_s_affiche_sur_le_tableau_de_bord_une_partie_par_bloc_depliable(): void
    {
        $guide = collect($this->widgets())->pluck('html')->first(fn ($h) => str_contains($h, 'guide-acl'));
        $this->assertNotNull($guide);

        preg_match_all('/^## (.+)$/m', file_get_contents(base_path('docs/guide-administration.md')), $titres);
        $this->assertGreaterThanOrEqual(8, count($titres[1]));
        foreach ($titres[1] as $titre) {
            $this->assertStringContainsString('<summary', $guide);
            $this->assertStringContainsString(e(trim($titre)), $guide);
        }
        $this->assertSame(count($titres[1]), substr_count($guide, '<details'));
        $this->assertStringNotContainsString('<details open', $guide);
    }

    public function test_le_html_echappe_a_la_compilation_vue_du_tableau_de_bord(): void
    {
        $guide = collect($this->widgets())->pluck('html')->first(fn ($h) => str_contains($h, 'guide-acl'));

        // Le tableau de bord compile ce HTML en gabarit Vue : sans v-pre, « {{ association:adresse }} » le casse.
        $this->assertMatchesRegularExpression('#^\s*<div v-pre class="guide-acl#', $guide);
        $this->assertStringContainsString('{{ association:adresse }}', $guide);
        // Les balises <style> y sont retirées : styles en attributs.
        $this->assertStringNotContainsString('<style', $guide);
    }

    public function test_le_guide_est_embarque_dans_l_image_de_production(): void
    {
        $regles = file(base_path('.dockerignore'), FILE_IGNORE_NEW_LINES);

        $this->assertContains('docs', $regles);
        $this->assertContains('!docs/guide-administration.md', $regles);
        // L'exception doit venir après les exclusions qui la concernent (« docs » et « *.md »).
        $exception = array_search('!docs/guide-administration.md', $regles);
        $this->assertGreaterThan(array_search('docs', $regles), $exception);
        $this->assertGreaterThan(array_search('*.md', $regles), $exception);
    }
}
