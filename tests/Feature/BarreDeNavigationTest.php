<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Statamic\Facades\Entry;
use Statamic\Facades\Stache;
use Tests\TestCase;

/**
 * Barre de navigation (maquette du 10/12/2026) : nom en blanc à côté du logo, intitulés complets
 * en minuscules, sous-menu avec chapô, sous-pages visibles sur mobile, barre compacte.
 */
class BarreDeNavigationTest extends TestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();

        // Contenu dans un dossier jetable : le vrai contenu n'est jamais modifié.
        $this->dossierTemporaire = sys_get_temp_dir().'/acl-tests-'.uniqid();
        File::copyDirectory(base_path('content/collections'), $this->dossierTemporaire.'/collections');
        Stache::store('entries')->directory($this->dossierTemporaire.'/collections');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    private function enTete(string $url = '/droits-et-enjeux-sociaux'): string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));
    }

    public function test_le_nom_de_l_association_est_en_blanc_a_cote_du_logo_fond_sombre(): void
    {
        $enTete = $this->enTete();

        $this->assertStringContainsString('logo-acl-fond-sombre', $enTete);
        $this->assertStringNotContainsString('logo-acl-sceau', $enTete);
        // Demande de l'association (11/12/2026) : nom en blanc, le logo porte déjà les couleurs.
        $this->assertMatchesRegularExpression('#<span class="[^"]*\btext-white\b[^"]*">Action Covid Long</span>#', $enTete);
        $this->assertDoesNotMatchRegularExpression('#<span class="[^"]*text-(fuchsia|bleu|vert)-\d+[^"]*">(Action|Covid|Long)</span>#', $enTete);
        $this->assertStringContainsString('Les Oubliés du Covid', $enTete);
    }

    public function test_les_intitules_du_menu_sont_complets_et_en_minuscules(): void
    {
        $enTete = $this->enTete();
        $menu = substr($enTete, strpos($enTete, 'id="menu-principal"'));

        $this->assertStringContainsString('Parcours de soins et accompagnement', $menu);
        $this->assertStringNotContainsString(' uppercase', substr($menu, 0, strpos($menu, '<li')));
        $this->assertStringContainsString('aria-current="page"', $menu);
    }

    public function test_le_sous_menu_affiche_le_chapo_des_sous_pages(): void
    {
        Entry::query()->where('collection', 'pages')->where('slug', 'covid-long-pediatrique')->first()
            ->set('intro', 'Les enfants et les adolescents aussi.')->save();

        $this->assertStringContainsString('Les enfants et les adolescents aussi.', $this->enTete());
    }

    public function test_la_barre_se_retire_en_descendant_et_reapparait_en_remontant(): void
    {
        $enTete = $this->enTete();

        $this->assertStringContainsString('sticky top-0', $enTete);
        $this->assertStringContainsString('@focusin="masquee = false"', $enTete);
        $this->assertStringContainsString('motion-reduce:transition-none', $enTete);
    }
}
