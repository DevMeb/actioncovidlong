<?php

namespace Tests\Feature;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Pages enfants des sous-rubriques (« Le COVID long (adultes) », « COVID long pédiatrique ») et sommaire
 * généré à partir des intertitres H2 : colonne collante sur ordinateur, bloc replié sur mobile.
 */
class SousPagesEtSommaireTest extends TestCase
{
    private const ADULTES = '1f316847-f545-4564-ab4d-6cc26f4aeab6';

    private const PEDIATRIQUE = '71526627-b579-4c97-b8f5-831bd73b3941';

    /** @var list<string> */
    private array $aSupprimer = [];

    protected function tearDown(): void
    {
        $arbre = Collection::find('pages')->structure()->in('default');
        foreach ($this->aSupprimer as $id) {
            $arbre->remove(Entry::find($id));
            Entry::find($id)?->delete();
        }
        $arbre->save();

        parent::tearDown();
    }

    private function pageEnfant(string $parent, string $slug, bool $publiee, array $texte = []): \Statamic\Contracts\Entries\Entry
    {
        $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug($slug)
            ->published($publiee)->data(['title' => 'Titre '.$slug, 'intro' => 'Chapô de '.$slug.'.', 'content' => $texte]);
        $page->save();
        $arbre = Collection::find('pages')->structure()->in('default');
        $arbre->appendTo($parent, $page)->save();
        $this->aSupprimer[] = $page->id();

        return Entry::find($page->id());
    }

    public function test_une_page_enfant_publiee_s_affiche_sous_sa_sous_rubrique_avec_un_fil_d_ariane_complet(): void
    {
        $page = $this->pageEnfant(self::ADULTES, 'essai-enfant-publie', true);
        $this->pageEnfant(self::ADULTES, 'essai-enfant-brouillon', false);

        $this->assertSame('/comprendre-le-covid-long/le-covid-long/essai-enfant-publie', $page->url());

        $parent = $this->get('/comprendre-le-covid-long/le-covid-long')->assertOk();
        $parent->assertSee('Titre essai-enfant-publie')->assertSee('Chapô de essai-enfant-publie.');
        $parent->assertDontSee('Titre essai-enfant-brouillon');

        $html = $this->get($page->url())->assertOk()->getContent();
        preg_match('#<nav aria-label="Fil d’Ariane".*?</nav>#su', $html, $fil);
        foreach (['Accueil', 'Comprendre le COVID long', 'Le COVID long (adultes)', 'Titre essai-enfant-publie'] as $etape) {
            $this->assertStringContainsString($etape, $fil[0] ?? $html);
        }

        // Un brouillon n'est pas visible du public.
        $this->get('/comprendre-le-covid-long/le-covid-long/essai-enfant-brouillon')->assertNotFound();
    }

    public function test_la_meme_structure_est_prete_pour_le_pediatrique(): void
    {
        $page = $this->pageEnfant(self::PEDIATRIQUE, 'essai-enfant-pediatrique', true);

        $this->assertSame('/comprendre-le-covid-long/covid-long-pediatrique/essai-enfant-pediatrique', $page->url());
        $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->assertOk()->assertSee('Titre essai-enfant-pediatrique');
    }

    public function test_une_page_avec_sous_pages_n_annonce_pas_une_liste_de_publications_vide(): void
    {
        // Sans sous-page : le message d'attente reste (la page n'aurait sinon rien sous son titre).
        $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->assertOk()->assertSee('Aucune publication pour le moment');

        $this->pageEnfant(self::PEDIATRIQUE, 'essai-carte', true);
        $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->assertOk()
            ->assertSee('Titre essai-carte')
            ->assertDontSee('Aucune publication pour le moment')
            ->assertDontSee('Publications : COVID long pédiatrique');

        // Dès qu'un article est rattaché à la rubrique, la liste réapparaît sous les cartes.
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')->slug('essai-article-pediatrique')
            ->date('2026-12-01')->published(true)->data(['title' => 'Article essai pédiatrique', 'type' => 'article',
                'rubriques' => ['covid-long-pediatrique'], 'excerpt' => 'Résumé.']);
        $article->save();
        try {
            $this->get('/comprendre-le-covid-long/covid-long-pediatrique')->assertOk()
                ->assertSee('Publications : COVID long pédiatrique')->assertSee('Article essai pédiatrique');
        } finally {
            $article->delete();
        }
    }

    public function test_une_page_parente_montre_son_introduction_puis_les_cartes_puis_ses_sources(): void
    {
        $parent = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug('essai-parente')->published(true)
            ->data(['title' => 'Parente', 'show_articles' => false,
                'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Introduction de la rubrique.']]]],
                'sources' => [['id' => 'g', 'groupe' => 'HAS', 'references' => [['id' => 'r', 'titre' => 'Guide du parcours de soins']]]]]);
        $parent->save();
        Collection::find('pages')->structure()->in('default')->appendTo(null, $parent)->save();
        $this->aSupprimer[] = $parent->id();
        $this->pageEnfant($parent->id(), 'essai-ordre', true);

        $html = $this->get('/essai-parente')->assertOk()->getContent();
        $intro = strpos($html, 'Introduction de la rubrique.');
        $cartes = strpos($html, 'aria-label="Pages de cette rubrique"');
        $sources = strpos($html, 'aria-label="Sources et références"');
        $this->assertTrue($intro !== false && $cartes !== false && $sources !== false);
        $this->assertTrue($intro < $cartes && $cartes < $sources, 'ordre attendu : introduction, cartes, sources');
    }

    public function test_le_sommaire_est_replie_sur_mobile_et_collant_sur_ordinateur(): void
    {
        $texte = [
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Définition']]],
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Texte.']]],
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Ce que l’on sait']]],
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Texte.']]],
        ];
        $page = $this->pageEnfant(self::ADULTES, 'essai-sommaire', true, $texte);

        $html = $this->get($page->url())->assertOk()->getContent();

        // Mobile : bloc dépliable fermé par défaut (pas d'attribut open), liens vers les intertitres.
        $this->assertMatchesRegularExpression('#<details class="group[^"]*lg:hidden">\s*<summary#', $html);
        $this->assertDoesNotMatchRegularExpression('#<details[^>]*\bopen\b#', $html);
        // Ordinateur : colonne de gauche collante.
        $this->assertMatchesRegularExpression('#<nav aria-labelledby="titre-sommaire" class="max-lg:hidden lg:sticky#', $html);
        $this->assertSame(2, substr_count($html, 'href="#definition"'));
        $this->assertStringContainsString('<h2 id="definition">', $html);
        $this->assertStringContainsString('<h2 id="ce-que-lon-sait">', $html);
    }
}
