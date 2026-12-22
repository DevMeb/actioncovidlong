<?php

namespace Tests\Feature;

use Statamic\Facades\Blueprint;
use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Blocs de la rubrique « Parcours de soins » (21/12/2026) : encadrés de l'association (constat de terrain, point de
 * vigilance), liens utiles visibles dans le texte, fiches d'établissements de soins.
 */
class EncadresEtLiensUtilesTest extends TestCase
{
    private ?\Statamic\Contracts\Entries\Entry $page = null;

    protected function tearDown(): void
    {
        $this->page?->delete();

        parent::tearDown();
    }

    private function page(array $contenu, string $slug = 'tpl-encadres'): string
    {
        $this->page = Entry::make()->collection('pages')->blueprint('page')->locale('default')
            ->slug($slug)->published(true)->data(['title' => 'Page de test des encadrés', 'content' => $contenu]);
        $this->page->save();

        return $this->get('/'.$slug)->assertOk()->getContent();
    }

    private function set(string $id, array $valeurs): array
    {
        return ['type' => 'set', 'attrs' => ['id' => $id, 'values' => $valeurs]];
    }

    private function h2(string $texte): array
    {
        return ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $texte]]];
    }

    public function test_les_blocs_sont_proposes_dans_l_editeur_des_pages_et_des_articles_avec_une_consigne(): void
    {
        foreach (['pages' => 'page', 'articles' => 'article'] as $collection => $modele) {
            $sets = collect(Blueprint::find("collections.{$collection}.{$modele}")->field('content')->config()['sets'])
                ->flatMap(fn ($groupe) => $groupe['sets']);
            foreach (['encadre_acl', 'liens_utiles', 'etablissements'] as $handle) {
                $this->assertArrayHasKey($handle, $sets->all(), "{$handle} absent de {$collection}");
                $this->assertNotEmpty($sets[$handle]['instructions'] ?? null, "{$handle} sans consigne");
            }
        }
    }

    public function test_l_encadre_constat_a_son_titre_par_defaut_et_ses_paragraphes(): void
    {
        $html = $this->page([
            $this->set('a', ['type' => 'encadre_acl', 'genre' => 'constat', 'titre' => null,
                'texte' => "Premier constat.\n\nSecond constat."]),
        ]);

        $this->assertMatchesRegularExpression('#<div role="note" aria-labelledby="(encadre-[a-z0-9-]+)" class="encadre-acl encadre-constat[^"]*">\s*<p id="\1"[^>]*>Constat de terrain – ACL</p>#u', $html);
        $this->assertStringContainsString('<p class="m-0">Premier constat.</p>', $html);
        $this->assertStringContainsString('<p class="m-0">Second constat.</p>', $html);
    }

    public function test_l_encadre_vigilance_peut_remplacer_son_titre_et_n_entre_pas_au_sommaire(): void
    {
        $html = $this->page([
            $this->h2('Première partie'),
            $this->set('b', ['type' => 'encadre_acl', 'genre' => 'vigilance', 'titre' => 'POINT DE VIGILANCE – RÉENTRAÎNEMENT À L’EFFORT',
                'texte' => 'Un texte.']),
            $this->h2('Seconde partie'),
            $this->set('c', ['type' => 'encadre_acl', 'genre' => 'vigilance', 'texte' => 'Autre texte.']),
        ]);

        $this->assertStringContainsString('encadre-vigilance', $html);
        $this->assertStringContainsString('>POINT DE VIGILANCE – RÉENTRAÎNEMENT À L’EFFORT</p>', $html);
        $this->assertStringContainsString('>Point de vigilance – ACL</p>', $html);
        $this->assertStringNotContainsString('Constat de terrain', $html);
        // Sommaire : les deux intertitres seulement (hors lien d'évitement « #contenu »).
        preg_match_all('#href="\#([a-z0-9-]+)"#', $html, $ancres);
        $this->assertSame(['premiere-partie', 'seconde-partie'], array_values(array_diff(array_unique($ancres[1]), ['contenu'])));
    }

    public function test_l_encadre_peut_avoir_un_sous_titre_sous_le_titre_par_defaut(): void
    {
        $html = $this->page([
            $this->set('d', ['type' => 'encadre_acl', 'genre' => 'vigilance', 'titre' => null,
                'sous_titre' => 'Le réentraînement à l’effort', 'texte' => 'Un texte.']),
        ]);

        $this->assertMatchesRegularExpression('#>Point de vigilance – ACL</p>.*<p class="[^"]*font-bold[^"]*">Le réentraînement à l’effort</p>\s*<p class="m-0">Un texte\.</p>#su', $html);
    }

    public function test_les_liens_utiles_restent_visibles_avec_leur_intitule(): void
    {
        $html = $this->page([
            $this->set('l', ['type' => 'liens_utiles', 'intitule' => 'Sources et liens utiles :', 'liens' => [
                ['id' => 'l1', 'titre' => 'Cartographie nationale des DAC.', 'lien' => 'https://sante.gouv.fr/cartographie'],
                ['id' => 'l2', 'titre' => 'Sans adresse', 'lien' => null],
            ]]),
            $this->set('m', ['type' => 'liens_utiles', 'intitule' => null, 'liens' => [
                ['id' => 'm1', 'titre' => 'Guide du parcours de soins.', 'lien' => 'https://www.has-sante.fr/guide'],
            ]]),
        ]);

        $this->assertMatchesRegularExpression('#<div class="liens-utiles[^"]*">\s*<p id="(liens-[a-z0-9-]+)"[^>]*>Sources et liens utiles :</p>\s*<ul[^>]*aria-labelledby="\1"#u', $html);
        $this->assertMatchesRegularExpression('#<a href="https://sante.gouv.fr/cartographie"[^>]*>Cartographie nationale des DAC\.#u', $html);
        $this->assertStringContainsString('(site externe)', $html);
        $this->assertStringContainsString('Sans adresse', $html);
        $this->assertStringContainsString('href="https://www.has-sante.fr/guide"', $html);
        // Pas dans le bloc dépliable des sources.
        $this->assertStringNotContainsString('<details class="group rounded-carte', $html);
    }

    public function test_les_fiches_d_etablissements_affichent_nom_service_adresse_et_site(): void
    {
        $html = $this->page([
            $this->h2('Val-de-Marne (94)'),
            $this->set('e', ['type' => 'etablissements', 'etablissements' => [
                ['id' => 'e1', 'nom' => 'Hôpital de Saint-Maurice', 'service' => 'Dispositif COVID long',
                    'adresse' => "14, rue du Val-d’Osne\n94410 Saint-Maurice", 'telephone' => null, 'site' => 'https://hpevm.fr/covid-long/5/138/198', 'precisions' => null],
                ['id' => 'e2', 'nom' => 'Centre municipal de santé Maurice-Ténine', 'service' => null,
                    'adresse' => "15, rue Marcel-et-Georgette-Sembat\n94500 Champigny-sur-Marne", 'telephone' => '01 23 45 67 89', 'site' => null, 'precisions' => 'Sur rendez-vous.'],
            ]]),
        ]);

        $this->assertMatchesRegularExpression('#<h4[^>]*>Hôpital de Saint-Maurice</h4>#u', $html);
        $this->assertStringContainsString('Dispositif COVID long', $html);
        $this->assertStringContainsString('14, rue du Val-d’Osne<br>', $html);
        $this->assertMatchesRegularExpression('#Site internet :\s*<a href="https://hpevm.fr/covid-long/5/138/198"#u', $html);
        $this->assertStringContainsString('href="tel:0123456789"', $html);
        $this->assertStringContainsString('Sur rendez-vous.', $html);
        $this->assertSame(2, substr_count($html, '<address'));
    }
}
