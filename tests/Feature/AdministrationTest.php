<?php

namespace Tests\Feature;

use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    private function cp(string $chemin): string
    {
        return '/'.config('statamic.cp.route').'/'.$chemin;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::make()->id('admin-test')->email('admin@example.test')->makeSuper());
    }

    public function test_les_formulaires_de_creation_s_affichent(): void
    {
        foreach ([
            'collections/pages/entries/create/default?blueprint=page',
            'collections/articles/entries/create/default',
            'collections/ressources/entries/create/default',
            'taxonomies/rubriques/terms/create/default',
        ] as $chemin) {
            $this->get($this->cp($chemin))->assertOk();
        }
    }

    public function test_les_pages_existantes_s_editent(): void
    {
        foreach (['accueil', 'l-association', 'contact', 'mentions-legales'] as $slug) {
            $entry = Entry::query()->where('collection', 'pages')->where('slug', $slug)->first();
            $this->get($this->cp("collections/pages/entries/{$entry->id()}"))->assertOk();
        }
    }

    public function test_les_globals_la_navigation_le_formulaire_et_les_medias_s_affichent(): void
    {
        foreach ([
            'globals/association', 'globals/avertissement_medical',
            'navigation/main', 'navigation/pied_de_page',
            'forms', 'forms/contact/builder', 'assets/browse/images', 'assets/browse/documents',
        ] as $chemin) {
            $reponse = $this->get($this->cp($chemin));
            $this->assertSame(200, $reponse->status(), "{$chemin} → ".$reponse->headers->get('Location'));
        }
    }
}
