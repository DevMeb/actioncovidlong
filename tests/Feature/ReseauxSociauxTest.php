<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Stache;
use Tests\TestCase;

class ReseauxSociauxTest extends TestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();

        // Globals écrits dans un dossier jetable : le contenu réel n'est jamais modifié.
        $this->dossierTemporaire = sys_get_temp_dir().'/acl-tests-'.uniqid();
        File::copyDirectory(base_path('content/globals/default'), $this->dossierTemporaire.'/globals/default');
        Stache::store('global-variables')->directory($this->dossierTemporaire.'/globals');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    public function test_le_pied_de_page_affiche_tiktok_et_le_groupe_de_soutien(): void
    {
        GlobalSet::find('association')->in('default')
            ->set('facebook', 'https://www.facebook.com/page.test')
            ->set('facebook_groupe', 'https://www.facebook.com/groups/groupe.test')
            ->set('tiktok', 'https://www.tiktok.com/@compte.test')
            ->save();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="https://www.facebook.com/groups/groupe.test"', $html);
        $this->assertStringContainsString('Groupe de soutien (Facebook)', $html);
        $this->assertStringContainsString('href="https://www.tiktok.com/@compte.test"', $html);
        $this->assertStringContainsString('>TikTok<', $html);
    }

    public function test_le_groupe_de_soutien_n_est_pas_un_compte_de_l_association_en_json_ld(): void
    {
        GlobalSet::find('association')->in('default')
            ->set('facebook_groupe', 'https://www.facebook.com/groups/groupe.test')
            ->set('tiktok', 'https://www.tiktok.com/@compte.test')
            ->save();

        $html = $this->get('/')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocs);
        $sameAs = collect($blocs[1])->map(fn ($json) => json_decode($json, true))
            ->flatMap(fn ($donnees) => $donnees['@graph'] ?? [$donnees])
            ->flatMap(fn ($noeud) => $noeud['sameAs'] ?? [])
            ->all();

        $this->assertContains('https://www.tiktok.com/@compte.test', $sameAs);
        $this->assertNotContains('https://www.facebook.com/groups/groupe.test', $sameAs);
    }
}
