<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageAssociationTest extends TestCase
{
    private static function texte(string $html): string
    {
        $texte = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $texte));
    }

    public function test_la_page_reprend_les_annexes_b_et_c_mot_pour_mot(): void
    {
        $spec = file_get_contents(base_path('SPEC.md'));
        preg_match('/^## Annexe B — (.+?)$(.*?)^---$/msu', $spec, $b);
        preg_match('/^## Annexe C — (.+?)$(.*?)\z/msu', $spec, $c);
        $attendu = self::texte($b[1].' '.$b[2].' '.$c[1].' '.$c[2]);

        $html = $this->get('/l-association')->assertOk()->getContent();
        preg_match('#<div class="texte-riche">(.*?)</div>#s', $html, $contenu);

        $this->assertSame($attendu, self::texte($contenu[1]));
    }

    public function test_un_sommaire_mene_aux_deux_sections(): void
    {
        $this->get('/l-association')
            ->assertSee('id="titre-sommaire"', false)
            ->assertSee('<a href="#qui-sommes-nous"', false)
            ->assertSee('<a href="#notre-ambition"', false)
            ->assertSee('<h2 id="qui-sommes-nous">', false)
            ->assertSee('<h2 id="notre-ambition">', false);
    }
}
