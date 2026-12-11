<?php

namespace Tests\Feature;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Bloc facultatif « Sources et références » et date de dernière actualisation, en bas des pages et des articles.
 */
class SourcesEtReferencesTest extends TestCase
{
    /** @var list<string> */
    private array $aSupprimer = [];

    private const SOURCES = [
        ['groupe' => 'Organisation mondiale de la santé', 'references' => [
            ['titre' => 'Définition clinique du COVID long', 'lien' => 'https://www.who.int/exemple', 'annee' => 2021],
            ['titre' => 'Rapport sans lien', 'lien' => null, 'annee' => null],
        ]],
        ['groupe' => 'Haute Autorité de santé', 'references' => [
            ['titre' => 'Recommandations', 'lien' => 'https://www.has-sante.fr/exemple'],
        ]],
    ];

    protected function tearDown(): void
    {
        foreach ($this->aSupprimer as $id) {
            Entry::find($id)?->delete();
        }

        parent::tearDown();
    }

    private function article(array $donnees): \Statamic\Contracts\Entries\Entry
    {
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')
            ->slug('essai-sources-'.count($this->aSupprimer))->date('2026-11-20')->published(true)
            ->data(array_merge(['title' => 'Essai sources', 'type' => 'article', 'rubriques' => ['actualites'], 'excerpt' => 'Résumé.'], $donnees));
        $article->save();
        $this->aSupprimer[] = $article->id();

        return $article;
    }

    private function bloc(string $html): ?string
    {
        return preg_match('#<section aria-label="Sources et références".*?</section>#su', $html, $m) ? $m[0] : null;
    }

    public function test_les_sources_s_affichent_repliees_avec_la_date_visible_et_les_liens_externes_signales(): void
    {
        $article = $this->article(['sources' => self::SOURCES, 'actualisation_mois' => '3', 'actualisation_annee' => 2026]);

        $bloc = $this->bloc($this->get($article->url())->assertOk()->getContent());
        $this->assertNotNull($bloc);

        // Fermé par défaut ; la date est dans le <summary>, donc visible bloc fermé.
        $this->assertMatchesRegularExpression('#<details class="group[^"]*">#', $bloc);
        $this->assertDoesNotMatchRegularExpression('#<details[^>]*\bopen\b#', $bloc);
        $this->assertMatchesRegularExpression('#<summary.*Sources et références.*\(3\).*Dernière actualisation : <time datetime="2026-03">mars 2026</time>.*</summary>#su', $bloc);

        // Groupes, références, années, liens externes annoncés.
        $this->assertStringContainsString('Organisation mondiale de la santé', $bloc);
        $this->assertStringContainsString('Haute Autorité de santé', $bloc);
        $this->assertMatchesRegularExpression('#<a href="https://www.who.int/exemple" rel="noopener"[^>]*>Définition clinique du COVID long.*?<span class="sr-only"> \(site externe\)</span></a>\s*<span[^>]*>\(2021\)</span>#su', $bloc);
        $this->assertMatchesRegularExpression('#<li>\s*Rapport sans lien\s*</li>#u', $bloc);
    }

    public function test_la_date_seule_s_affiche_sans_bloc_depliable(): void
    {
        $article = $this->article(['actualisation_mois' => 11, 'actualisation_annee' => 2026]);

        $bloc = $this->bloc($this->get($article->url())->getContent());
        $this->assertStringContainsString('Dernière actualisation : <time datetime="2026-11">novembre 2026</time>', $bloc);
        $this->assertStringNotContainsString('<details', $bloc);
    }

    public function test_sans_sources_ni_date_rien_ne_s_affiche(): void
    {
        $article = $this->article([]);

        $this->assertNull($this->bloc($this->get($article->url())->getContent()));
        $this->assertNull($this->bloc($this->get('/l-association')->getContent()));
    }

    public function test_une_page_de_contenu_affiche_ses_sources(): void
    {
        $page = Entry::find('1f316847-f545-4564-ab4d-6cc26f4aeab6');
        $avant = $page->data()->all();
        try {
            $page->set('sources', self::SOURCES)->set('actualisation_mois', '1')->set('actualisation_annee', 2027)->save();

            $bloc = $this->bloc($this->get($page->url())->assertOk()->getContent());
            $this->assertStringContainsString('janvier 2027', $bloc);
            $this->assertStringContainsString('Recommandations', $bloc);
        } finally {
            $page->data($avant)->save();
        }
    }

    public function test_les_champs_sont_proposes_dans_l_admin_des_pages_et_des_articles(): void
    {
        foreach ([['pages', 'page'], ['articles', 'article']] as [$collection, $blueprint]) {
            $champs = Collection::find($collection)->entryBlueprint($blueprint)->fields()->all();
            foreach (['sources', 'actualisation_mois', 'actualisation_annee'] as $champ) {
                $this->assertTrue($champs->has($champ), "$champ manque dans $blueprint");
                $this->assertNotEmpty($champs->get($champ)->instructions(), "$champ sans consigne");
            }
        }
    }
}
