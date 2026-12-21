<?php

namespace Tests\Feature;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Form;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;
use Statamic\Facades\Taxonomy;
use Statamic\Fields\Blueprint;
use Tests\TestCase;

class ModeleDeContenuTest extends TestCase
{
    public function test_les_pages_forment_une_arborescence_dont_l_accueil_est_la_racine(): void
    {
        $pages = Collection::find('pages');

        $this->assertTrue($pages->hasStructure());
        $this->assertSame('/', Entry::query()->where('collection', 'pages')->where('slug', 'accueil')->first()->url());
        $this->assertSame(
            '/comprendre-le-covid-long/covid-long-pediatrique',
            Entry::query()->where('collection', 'pages')->where('slug', 'covid-long-pediatrique')->first()->url(),
        );
    }

    public function test_les_articles_sont_dates_planifiables_et_classes_par_rubrique(): void
    {
        $articles = Collection::find('articles');

        $this->assertTrue($articles->dated());
        $this->assertSame('/articles/{slug}', $articles->route('default'));
        $this->assertSame('private', $articles->futureDateBehavior());
        $this->assertSame(['rubriques'], $articles->taxonomies()->map->handle()->all());
    }

    public function test_les_ressources_n_ont_pas_de_page_propre(): void
    {
        $this->assertNull(Collection::find('ressources')->route('default'));
    }

    public function test_la_taxonomie_rubriques_contient_les_termes_du_cahier_des_charges(): void
    {
        $this->assertEqualsCanonicalizing([
            'comprendre-le-covid-long', 'covid-long-pediatrique', 'parcours-de-soins',
            'droits-et-enjeux-sociaux', 'prevention-sante-publique', 'actions-et-plaidoyers', 'actualites',
        ], Taxonomy::find('rubriques')->queryTerms()->get()->map->slug()->all());
    }

    public function test_les_blueprints_contiennent_les_champs_du_cahier_des_charges(): void
    {
        $attendus = [
            'pages.page' => ['title', 'intro', 'content', 'hero_image', 'rubrique', 'show_articles', 'seo_title', 'seo_description', 'og_image'],
            'pages.home' => ['title', 'hero_boutons', 'presentation', 'phrase_forte', 'engagements', 'comprendre_accroche', 'comprendre_image', 'comprendre_liens', 'publications_nombre', 'mobilisations_photos', 'mobilisations_lien', 'seo_title'],
            'articles.article' => ['title', 'date', 'type', 'rubriques', 'excerpt', 'featured_image', 'content', 'documents', 'author', 'seo_title', 'seo_description', 'og_image'],
            'ressources.ressource' => ['title', 'kind', 'file', 'url', 'description', 'rubriques', 'date'],
        ];

        foreach ($attendus as $cle => $champs) {
            [$collection, $handle] = explode('.', $cle);
            $blueprint = Collection::find($collection)->entryBlueprint($handle);

            $this->assertInstanceOf(Blueprint::class, $blueprint, "Blueprint {$cle} introuvable");
            foreach ($champs as $champ) {
                $this->assertTrue($blueprint->hasField($champ), "Champ {$champ} absent du blueprint {$cle}");
            }
        }
    }

    public function test_l_editeur_propose_uniquement_les_elements_prevus(): void
    {
        $bard = Collection::find('articles')->entryBlueprint('article')->field('content');

        $this->assertEqualsCanonicalizing(
            ['image', 'document', 'bouton', 'encadre', 'encadre_acl', 'liens_utiles', 'etablissements', 'video', 'cartes', 'texte_photo'],
            array_keys($bard->fieldtype()->flattenedSetsConfig()->all()),
        );
        $this->assertNotContains('image', $bard->get('buttons'), 'Pas d’image hors set (alt et légende obligatoires)');
        $this->assertFalse($bard->get('save_html'));
    }

    public function test_tous_les_champs_de_l_administration_ont_un_libelle_francais(): void
    {
        $blueprints = Collection::all()->flatMap->entryBlueprints()
            ->merge(Taxonomy::all()->flatMap->termBlueprints())
            ->merge(GlobalSet::all()->map->blueprint());

        foreach ($blueprints as $blueprint) {
            foreach ($blueprint->fields()->all() as $handle => $field) {
                $this->assertNotEmpty(
                    $field->config()['display'] ?? null,
                    "Le champ {$handle} ({$blueprint->handle()}) n'a pas de libellé",
                );
            }
        }
    }

    public function test_le_menu_principal_reprend_l_arborescence_validee_avec_les_intitules_complets(): void
    {
        $tree = Nav::find('main')->in('default')->tree();
        $titres = collect($tree)->map(fn ($item) => $item['title'] ?? Entry::find($item['entry'])->title)->all();

        $this->assertSame([
            'Accueil', "L'association", 'Comprendre le COVID long',
            'Parcours de soins et accompagnement', 'Droits et enjeux sociaux', 'Prévention et santé publique',
            'Nos actions et plaidoyers', 'Actualités et ressources', 'Contact',
        ], $titres);
        $this->assertCount(2, $tree[2]['children']);
        $this->assertTrue(collect($tree)->last()['data']['bouton']);
    }

    public function test_les_globals_ont_les_valeurs_par_defaut_du_cahier_des_charges(): void
    {
        $association = GlobalSet::find('association')->in('default');

        $this->assertSame("S'unir pour agir, Ensemble pour la reconnaissance", $association->get('slogan'));
        $this->assertSame(['Sensibiliser', 'Informer', 'Prévenir'], array_column($association->get('axes'), 'libelle'));
        $this->assertStringStartsWith(
            'Les informations publiées sur ce site',
            GlobalSet::find('avertissement_medical')->in('default')->get('texte'),
        );
    }

    public function test_le_formulaire_de_contact_a_les_champs_prevus_un_pot_de_miel_et_une_notification(): void
    {
        $form = Form::find('contact');

        $this->assertSame(['nom', 'email', 'objet', 'message', 'consentement'], $form->blueprint()->fields()->all()->keys()->all());
        $this->assertSame('site_web', $form->honeypot());
        $this->assertStringContainsString('association:email', $form->email()[0]['to']);
    }
}
