<?php

namespace Tests\Feature;

use App\Content\Redirections;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Blink;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Renommer une rubrique dans l'admin (titre, slug) ne casse pas les liens : le menu et le fil d'Ariane suivent
 * le titre, et les anciennes adresses (la page et ses sous-pages) sont redirigées en 301.
 */
class RenommagesEtRedirectionsTest extends TestCase
{
    private const PARCOURS = 'ff88c3f2-57a2-41a3-82d1-888836fef17e';

    private string $fichier;

    /** @var list<string> */
    private array $aSupprimer = [];

    private array $avant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fichier = storage_path('framework/testing/redirections-'.uniqid().'.yaml');
        config(['site.redirections' => $this->fichier]);
        $page = Entry::find(self::PARCOURS);
        $this->avant = ['slug' => $page->slug(), 'data' => $page->data()->all()];
    }

    protected function tearDown(): void
    {
        $arbre = Collection::find('pages')->structure()->in('default');
        foreach ($this->aSupprimer as $id) {
            $arbre->remove(Entry::find($id));
            Entry::find($id)?->delete();
        }
        $arbre->save();
        Entry::find(self::PARCOURS)->slug($this->avant['slug'])->published(true)->data($this->avant['data'])->saveQuietly();
        File::delete($this->fichier);

        parent::tearDown();
    }

    /** Les adresses des sous-pages sont gardées en cache le temps d'une requête : on simule la suivante. */
    private function nouvelleRequete(): void
    {
        Blink::store('entry-uris')->flush();
    }

    public function test_renommer_le_titre_change_le_menu_sans_changer_l_adresse(): void
    {
        Entry::find(self::PARCOURS)->set('title', 'Parcours de soins')->save();

        $html = $this->get('/parcours-de-soins-et-accompagnement')->assertOk()->getContent();
        preg_match('#<nav id="menu-principal".*?</nav>#s', $html, $menu);
        $texteMenu = preg_replace('/\s+/u', ' ', strip_tags($menu[0]));
        $this->assertStringContainsString('Parcours de soins', $texteMenu);
        $this->assertStringNotContainsString('accompagnement', $texteMenu);
        $this->assertFileDoesNotExist($this->fichier);
    }

    public function test_changer_le_slug_redirige_l_ancienne_adresse_et_celles_des_sous_pages(): void
    {
        $enfant = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug('essai-sous-page')
            ->published(true)->data(['title' => 'Essai sous-page']);
        $enfant->save();
        Collection::find('pages')->structure()->in('default')->appendTo(self::PARCOURS, $enfant)->save();
        $this->aSupprimer[] = $enfant->id();

        // Comme dans l'admin : l'entrée est relue, son slug modifié, puis enregistrée.
        $page = Entry::find(self::PARCOURS);
        $page->url();
        $page->slug('parcours-de-soins')->set('title', 'Parcours de soins')->save();
        $this->nouvelleRequete();

        $this->get('/parcours-de-soins')->assertOk();
        $this->get('/parcours-de-soins-et-accompagnement')->assertStatus(301)->assertRedirect('/parcours-de-soins');
        $this->get('/parcours-de-soins-et-accompagnement/?page=2')->assertStatus(301)->assertRedirect('/parcours-de-soins?page=2');
        // Sous-page : son ancienne adresse est notée (la redirection HTTP a été vérifiée entre deux vraies
        // requêtes ; dans un même processus de test, Statamic garde l'ancienne adresse dans son index).
        $this->assertSame($enfant->id(), Redirections::toutes()['/parcours-de-soins-et-accompagnement/essai-sous-page'] ?? null);

        // Deuxième renommage : pas de chaîne, l'adresse d'origine mène directement à la dernière.
        Entry::find(self::PARCOURS)->slug('parcours')->save();
        $this->nouvelleRequete();
        $this->get('/parcours-de-soins-et-accompagnement')->assertRedirect('/parcours');
        $this->get('/parcours-de-soins')->assertRedirect('/parcours');

        // Retour à l'ancien slug : la page répond directement, sans boucle.
        Entry::find(self::PARCOURS)->slug('parcours-de-soins-et-accompagnement')->save();
        $this->nouvelleRequete();
        $this->get('/parcours-de-soins-et-accompagnement')->assertOk();
        $this->get('/parcours')->assertRedirect('/parcours-de-soins-et-accompagnement');
    }

    public function test_une_sous_page_creee_apres_le_renommage_repond_aussi_sous_l_ancienne_adresse(): void
    {
        // Rubrique renommée avant la création de ses sous-pages (Parcours de soins, 21/12/2026) : un lien vers
        // l'ancienne adresse d'une sous-page mène à son adresse actuelle.
        $page = Entry::find(self::PARCOURS);
        $page->url();
        $page->slug('parcours-de-soins')->save();
        $this->nouvelleRequete();

        $enfant = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug('essai-apres-renommage')
            ->published(true)->data(['title' => 'Essai après renommage']);
        $enfant->save();
        Collection::find('pages')->structure()->in('default')->appendTo(self::PARCOURS, $enfant)->save();
        $this->aSupprimer[] = $enfant->id();
        $this->nouvelleRequete();

        $this->get('/parcours-de-soins/essai-apres-renommage')->assertOk();
        $this->get('/parcours-de-soins-et-accompagnement/essai-apres-renommage')->assertStatus(301)
            ->assertRedirect('/parcours-de-soins/essai-apres-renommage');
        // Une sous-page qui n'existe pas sous la nouvelle adresse reste en 404 (pas de redirection vers la rubrique).
        $this->get('/parcours-de-soins-et-accompagnement/page-inconnue')->assertNotFound();
        // Brouillon : pas de redirection.
        Entry::find($enfant->id())->published(false)->save();
        $this->nouvelleRequete();
        $this->get('/parcours-de-soins-et-accompagnement/essai-apres-renommage')->assertNotFound();
    }

    public function test_un_article_renomme_est_redirige_et_une_adresse_inconnue_reste_en_404(): void
    {
        $article = Entry::make()->collection('articles')->blueprint('article')->locale('default')->slug('essai-ancien-slug')
            ->date('2026-11-20')->published(true)->data(['title' => 'Essai', 'type' => 'article', 'rubriques' => ['actualites'], 'excerpt' => 'Résumé.']);
        $article->save();
        $this->aSupprimer[] = $article->id();

        Entry::find($article->id())->slug('essai-nouveau-slug')->save();

        $this->get('/articles/essai-ancien-slug')->assertStatus(301)->assertRedirect('/articles/essai-nouveau-slug');
        $this->get('/articles/adresse-inconnue')->assertNotFound();
    }

    public function test_une_page_depubliee_n_est_pas_cible_d_une_redirection(): void
    {
        Entry::find(self::PARCOURS)->slug('parcours-de-soins')->save();
        Entry::find(self::PARCOURS)->published(false)->save();

        $this->get('/parcours-de-soins-et-accompagnement')->assertNotFound();
    }
}
