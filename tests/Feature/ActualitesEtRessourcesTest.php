<?php

namespace Tests\Feature;

use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Page « Actualités et ressources » : une seule liste filtrable (Toutes, Actualités, Recherche et avancées
 * scientifiques, Ressources et documents utiles) ; les plaidoyers n'y figurent pas.
 */
class ActualitesEtRessourcesTest extends TestCase
{
    /** @var list<string> */
    private array $aSupprimer = [];

    protected function tearDown(): void
    {
        foreach ($this->aSupprimer as $id) {
            Entry::find($id)?->delete();
        }

        parent::tearDown();
    }

    private function article(string $slug, string $type, ?string $categorie, string $date): void
    {
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')->slug($slug)
            ->date($date)->published(true)->data(array_filter([
                'title' => 'Titre '.$slug, 'type' => $type, 'rubriques' => ['actions-et-plaidoyers'],
                'excerpt' => 'Résumé.', 'actualites_categorie' => $categorie,
            ]));
        $article->save();
        $this->aSupprimer[] = $article->id();
    }

    private function ressource(string $slug, string $date): void
    {
        $ressource = Entry::make()->collection('ressources')->blueprint('ressource')->locale('default')->slug($slug)
            ->date($date)->published(true)->data(['title' => 'Titre '.$slug, 'kind' => 'guide', 'url' => 'https://exemple.fr/guide']);
        $ressource->save();
        $this->aSupprimer[] = $ressource->id();
    }

    private function titres(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#>Titre (essai-[a-z-]+)<#', $html, $m);

        return $m[1];
    }

    public function test_les_quatre_filtres_sont_proposes_dans_l_ordre_demande(): void
    {
        $html = $this->get('/actualites-et-ressources')->assertOk()->getContent();
        preg_match('#<nav aria-label="Filtrer les publications".*?</nav>#s', $html, $nav);
        preg_match_all('#<a href="[^"]*"[^>]*>([^<]+)</a>#u', $nav[0], $libelles);

        $this->assertSame(['Toutes', 'Actualités', 'Recherche et avancées scientifiques', 'Ressources et documents utiles'], $libelles[1]);
        $this->assertStringNotContainsString('Plaidoyer', $nav[0]);
    }

    public function test_la_liste_melange_articles_classes_et_ressources_sans_les_plaidoyers(): void
    {
        $this->article('essai-actualite', 'actualite', 'actualites', '2026-11-03');
        $this->article('essai-recherche', 'analyse', 'recherche', '2026-11-02');
        $this->article('essai-plaidoyer', 'plaidoyer', null, '2026-11-04');
        $this->ressource('essai-ressource', '2026-11-01');

        // Toutes : du plus récent au plus ancien, plaidoyer exclu.
        $this->assertSame(['essai-actualite', 'essai-recherche', 'essai-ressource'], $this->titres('/actualites-et-ressources'));
        $this->assertSame(['essai-actualite'], $this->titres('/actualites-et-ressources?filtre=actualites'));
        $this->assertSame(['essai-recherche'], $this->titres('/actualites-et-ressources?filtre=recherche'));
        $this->assertSame(['essai-ressource'], $this->titres('/actualites-et-ressources?filtre=ressources'));

        // Filtre actif annoncé ; filtre inconnu = Toutes.
        $this->assertMatchesRegularExpression(
            '#<a href="[^"]*\?filtre=recherche\#liste-publications"\s+class="bouton bouton-sombre"\s+aria-current="true"#',
            $this->get('/actualites-et-ressources?filtre=recherche')->getContent(),
        );
        $this->assertCount(3, $this->titres('/actualites-et-ressources?filtre=plaidoyer'));

        // Le plaidoyer reste dans sa rubrique.
        $this->get('/nos-actions-et-plaidoyers')->assertSee('Titre essai-plaidoyer');
    }

    public function test_un_filtre_vide_l_indique(): void
    {
        $this->get('/actualites-et-ressources?filtre=recherche')->assertOk()
            ->assertSee('Rien dans cette catégorie pour le moment');
    }
}
