<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Statamic\Facades\Asset;
use Statamic\Facades\Entry;
use Tests\TestCase;

class TemplatesTest extends TestCase
{
    /** @var list<\Statamic\Contracts\Entries\Entry> */
    private array $aSupprimer = [];

    protected function tearDown(): void
    {
        foreach ($this->aSupprimer as $entree) {
            $entree->delete();
        }

        parent::tearDown();
    }

    private function article(string $slug, string $type, string $rubrique, array $donnees = [])
    {
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')->slug($slug)
            ->date('2026-11-20')->published(true)->data(array_merge([
                'title' => 'Article '.$slug, 'type' => $type, 'rubriques' => [$rubrique],
                'excerpt' => 'Résumé de '.$slug.'.',
            ], $donnees));
        $article->save();

        return $this->aSupprimer[] = $article;
    }

    public function test_l_accueil_reprend_la_maquette_et_le_texte_de_l_annexe_a(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Association loi 1901', $html);
        $this->assertStringContainsString('Née du vécu et des souffrances des personnes malades', $html);
        $this->assertStringContainsString('Agir pour et avec les personnes malades.', $html);
        $this->assertStringContainsString('Nos engagements', $html);
        // Images de repli de la marque tant que l'admin n'en a pas choisi.
        $this->assertStringContainsString('/images/mosaique-actions-960.webp', $html);
        $this->assertStringContainsString('/images/escargot-960.webp', $html);
        $this->assertStringContainsString('href="/comprendre-le-covid-long/covid-long-pediatrique"', $html);
        $this->assertStringContainsString('Agir pour et avec les personnes vivant avec un COVID long.', $html);
    }

    public function test_les_dernieres_publications_apparaissent_sur_l_accueil(): void
    {
        $this->article('tpl-accueil', 'plaidoyer', 'droits-et-enjeux-sociaux');
        Entry::find($this->aSupprimer[0]->id())->date(now()->format('Y-m-d'))->save();

        $this->get('/')->assertSee('id="titre-publications"', false)
            ->assertSee('Article tpl-accueil')
            ->assertSee('<span class="pastille pastille-fuchsia">Plaidoyer</span>', false);
    }

    public function test_un_article_affiche_resume_sommaire_elements_documents_partage_et_avertissement(): void
    {
        Storage::fake('documents');
        Storage::disk('documents')->put('guide.pdf', str_repeat('%PDF', 300));
        Asset::make()->container('documents')->path('guide.pdf')->save();

        $contenu = [
            ...collect(['Première', 'Deuxième', 'Troisième'])->flatMap(fn ($t) => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => $t.' partie']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Texte.']]],
            ])->all(),
            ['type' => 'set', 'attrs' => ['id' => 'a', 'values' => ['type' => 'encadre', 'couleur' => 'vert', 'titre' => 'À retenir', 'texte' => 'Message clé.']]],
            ['type' => 'set', 'attrs' => ['id' => 'b', 'values' => ['type' => 'video', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'titre' => 'Témoignage']]],
        ];
        $this->article('tpl-article', 'analyse', 'parcours-de-soins', ['content' => $contenu, 'documents' => ['guide.pdf'], 'author' => 'Camille Martin']);

        $html = $this->get('/articles/tpl-article')->getContent();
        // L'iframe n'existe que dans un <template> inerte : rien n'est chargé avant le clic.
        $this->assertSame(1, substr_count($html, '<iframe'));
        $this->assertMatchesRegularExpression('#<template x-if="lancee">\s*<iframe#', $html);

        $this->get('/articles/tpl-article')->assertOk()
            ->assertSee('En bref')
            ->assertSee('Résumé de tpl-article.')
            ->assertSee('min de lecture')
            ->assertSee('Par Camille Martin')
            ->assertSee('href="#premiere-partie"', false)
            ->assertSee('<h2 id="deuxieme-partie">', false)
            ->assertSee('bg-vert-100', false)
            ->assertSee('À retenir')
            ->assertSee('Lire la vidéo : Témoignage')
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('guide.pdf')
            ->assertSee('PDF · 1 Ko')
            ->assertSee('Partager cet article')
            ->assertSee('ne remplacent en aucun cas l', false)
            ->assertSee('href="/parcours-de-soins-et-accompagnement"', false);
    }

    public function test_la_page_de_rubrique_liste_ses_articles_et_les_filtre_par_type(): void
    {
        $this->article('tpl-plaidoyer', 'plaidoyer', 'droits-et-enjeux-sociaux');
        $this->article('tpl-analyse', 'analyse', 'droits-et-enjeux-sociaux');
        $this->article('tpl-ailleurs', 'analyse', 'parcours-de-soins');

        $this->get('/droits-et-enjeux-sociaux')->assertOk()
            ->assertSee('Article tpl-plaidoyer')->assertSee('Article tpl-analyse')->assertDontSee('Article tpl-ailleurs')
            ->assertSee('?type=analyse', false);

        $this->get('/droits-et-enjeux-sociaux?type=analyse')
            ->assertSee('Article tpl-analyse')->assertDontSee('Article tpl-plaidoyer');

        // Un type inconnu est ignoré (pas d'erreur, liste complète).
        $this->get('/droits-et-enjeux-sociaux?type=inconnu')->assertOk()->assertSee('Article tpl-plaidoyer');
    }

    public function test_une_rubrique_sans_article_affiche_un_etat_vide(): void
    {
        // Rubrique sans article (aucun article de démonstration n'y est rattaché).
        $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->assertOk()->assertSee('Aucune publication pour le moment');
    }

    public function test_la_page_parente_propose_ses_sous_pages(): void
    {
        $this->get('/comprendre-le-covid-long')->assertOk()
            ->assertSee('href="/comprendre-le-covid-long/le-covid-long"', false)
            ->assertSee('COVID long pédiatrique');
    }

    public function test_actualites_et_ressources_affiche_publications_et_ressources(): void
    {
        $this->get('/actualites-et-ressources')->assertOk()
            ->assertSee('Dernières publications')
            ->assertSee('Aucune publication pour le moment');
    }

    public function test_la_page_404_est_en_francais_avec_le_site_autour_et_non_indexee(): void
    {
        $this->get('/page-qui-n-existe-pas')->assertNotFound()
            ->assertSee('<title>Page introuvable – Action Covid Long</title>', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertSee('Retour à l’accueil')
            ->assertSee('id="menu-principal"', false);
    }

    public function test_chaque_page_a_un_seul_h1_et_un_lien_d_evitement(): void
    {
        foreach (['/', '/l-association', '/comprendre-le-covid-long', '/actualites-et-ressources', '/contact', '/mentions-legales', '/plan-du-site'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $url);
            $this->assertStringContainsString('href="#contenu"', $html, $url);
        }
    }
}
