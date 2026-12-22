<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Statamic\Facades\Entry;
use Statamic\Facades\Nav;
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

    public function test_un_sous_menu_long_passe_sur_deux_colonnes_et_se_replie_sur_telephone(): void
    {
        $navigation = Nav::find('main')->in('default');
        $avant = $navigation->tree();
        $parent = 'ff88c3f2-57a2-41a3-82d1-888836fef17e'; // « Parcours de soins »
        $ids = [];
        foreach (range(1, 13) as $i) {
            $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug('essai-menu-'.$i)
                ->published(true)->data(['title' => 'Sous-rubrique au titre assez long numéro '.$i]);
            $page->save();
            $ids[] = $page->id();
        }
        $navigation->tree(array_map(fn ($b) => ($b['entry'] ?? null) === $parent
            ? $b + ['children' => array_map(fn ($id) => ['entry' => $id], $ids)] : $b, $avant))->save();

        try {
            $enTete = $this->enTete();
            preg_match('#<ul id="sous-menu-(\d+)"[^>]*>#', substr($enTete, strpos($enTete, 'Parcours de soins')), $ul);
            // Deux colonnes de 7 rangées sur grand écran, lues de haut en bas ; repliable sur téléphone.
            $this->assertStringContainsString('grid-template-rows: repeat(7, auto)', $ul[0]);
            $this->assertStringContainsString('nav:grid-flow-col', $ul[0]);
            $this->assertStringContainsString("'max-nav:hidden'", $ul[0]);
            $this->assertMatchesRegularExpression('#<button type="button" class="[^"]*\bflex\b[^"]*"[^>]*aria-controls="sous-menu-'.$ul[1].'"#', $enTete);
            // Intitulés complets, dans l'ordre.
            $this->assertSame(range(1, 13), array_map('intval', preg_match_all('#numéro (\d+)#u', $enTete, $m) ? $m[1] : []));
            // Un sous-menu court reste sur une colonne et toujours visible sur téléphone.
            $this->assertStringContainsString('nav:w-[27.5rem]', $enTete);
        } finally {
            $navigation->tree($avant)->save();
            foreach ($ids as $id) {
                Entry::find($id)?->delete();
            }
        }
    }

    public function test_un_sous_menu_a_deux_niveaux_affiche_les_parties_et_leurs_pages(): void
    {
        $navigation = Nav::find('main')->in('default');
        $avant = $navigation->tree();
        $parent = 'ff88c3f2-57a2-41a3-82d1-888836fef17e'; // « Parcours de soins »
        $creer = function (string $slug, string $titre): string {
            $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug($slug)
                ->published(true)->data(['title' => $titre]);
            $page->save();

            return $page->id();
        };
        $adulte = $creer('essai-adulte', 'Partie adulte');
        $pediatrique = $creer('essai-pediatrique', 'Partie pédiatrique');
        $pages = array_map(fn ($i) => $creer('essai-page-'.$i, 'Page de partie numéro '.$i), range(1, 10));
        $visitee = Entry::query()->where('collection', 'pages')->where('slug', 'droits-et-enjeux-sociaux')->first()->id();
        $entrees = fn (array $ids) => array_map(fn ($id) => ['entry' => $id], $ids);
        $navigation->tree(array_map(fn ($b) => ($b['entry'] ?? null) === $parent ? $b + ['children' => [
            ['entry' => $adulte, 'children' => $entrees(array_slice($pages, 0, 7))],
            ['entry' => $pediatrique, 'children' => $entrees([...array_slice($pages, 7), $visitee])],
        ]] : $b, $avant))->save();

        try {
            $enTete = $this->enTete();
            $panneau = substr($enTete, strpos($enTete, 'grid-template-columns: minmax'));
            // La partie longue occupe deux colonnes sur trois ; ordre de lecture = ordre du code.
            $this->assertStringContainsString('grid-template-columns: minmax(0, 2fr) minmax(0, 1fr)', $enTete);
            $this->assertStringContainsString('grid-template-rows: repeat(4, auto)', $enTete);
            $this->assertSame(range(1, 10), array_map('intval', preg_match_all('#numéro (\d+)#u', $enTete, $m) ? $m[1] : []));
            // Téléphone : un bouton de repli nommé par partie ; la page en cours est signalée.
            $this->assertStringContainsString('Pages de « Partie adulte »', $enTete);
            $this->assertStringContainsString('Pages de « Partie pédiatrique »', $enTete);
            $this->assertMatchesRegularExpression('#href="/droits-et-enjeux-sociaux"\s+aria-current="page"[^>]*text-fuchsia-300#', $panneau);

            // Plan du site : les trois niveaux.
            $plan = $this->get('/plan-du-site')->assertOk()->getContent();
            $plan = substr($plan, strpos($plan, 'id="plan-rubriques"'));
            $this->assertStringContainsString('Partie adulte', $plan);
            $this->assertStringContainsString('Page de partie numéro 10', $plan);
        } finally {
            $navigation->tree($avant)->save();
            foreach ([$adulte, $pediatrique, ...$pages] as $id) {
                Entry::find($id)?->delete();
            }
        }
    }
}
