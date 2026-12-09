<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Statamic\Facades\Asset;
use Statamic\Facades\Entry;
use Tests\TestCase;

/**
 * Blocs de mise en forme du texte (proposition « L'association », 09/12/2026) :
 * cartes, texte et photo, bandeau de fin de page.
 */
class BlocsDeMiseEnFormeTest extends TestCase
{
    private ?\Statamic\Contracts\Entries\Entry $page = null;

    protected function tearDown(): void
    {
        $this->page?->delete();

        parent::tearDown();
    }

    private function page(array $donnees, string $slug = 'tpl-blocs'): string
    {
        $this->page = Entry::make()->collection('pages')->blueprint('page')->locale('default')
            ->slug($slug)->published(true)->data(array_merge(['title' => 'Page de test des blocs'], $donnees));
        $this->page->save();

        return $this->get('/'.$slug)->assertOk()->getContent();
    }

    private function set(string $id, array $valeurs): array
    {
        return ['type' => 'set', 'attrs' => ['id' => $id, 'values' => $valeurs]];
    }

    public function test_le_bloc_cartes_affiche_chaque_carte_avec_son_titre_son_texte_et_sa_couleur(): void
    {
        $html = $this->page(['content' => [
            $this->set('c', ['type' => 'cartes', 'cartes' => [
                ['id' => 'c1', 'titre' => 'Plaidoyer', 'texte' => 'Nous menons des actions.', 'couleur' => 'fuchsia'],
                ['id' => 'c2', 'titre' => 'Prévention', 'texte' => "Premier paragraphe.\n\nSecond paragraphe.", 'couleur' => 'vert'],
            ]]),
        ]]);

        $this->assertStringContainsString('Plaidoyer', $html);
        $this->assertStringContainsString('Nous menons des actions.', $html);
        $this->assertStringContainsString('border-t-fuchsia-500', $html);
        $this->assertStringContainsString('border-t-vert-500', $html);
        // Une ligne vide dans le texte d'une carte = un nouveau paragraphe.
        $this->assertStringContainsString('<p class="m-0">Premier paragraphe.</p>', $html);
        $this->assertStringContainsString('<p class="m-0">Second paragraphe.</p>', $html);
        // Titres de cartes : niveau 3 (sous l'intertitre de la page), pas dans le sommaire.
        $this->assertMatchesRegularExpression('#<h3[^>]*>\s*Plaidoyer\s*</h3>#', $html);
    }

    public function test_le_bloc_texte_et_photo_place_la_photo_du_cote_choisi_avec_son_texte_alternatif(): void
    {
        Storage::fake('images');
        Storage::disk('images')->put('mobilisation.jpg', file_get_contents(public_path('images/escargot-480.webp')));
        Asset::make()->container('images')->path('mobilisation.jpg')->set('alt', 'Rassemblement devant un hôpital')->save();

        $html = $this->page(['content' => [
            $this->set('t', ['type' => 'texte_photo', 'image' => 'mobilisation.jpg', 'position' => 'droite',
                'texte' => "Nous sommes aussi une association de terrain.\n\nNous privilégions la coopération."]),
        ]]);

        $this->assertStringContainsString('alt="Rassemblement devant un hôpital"', $html);
        $this->assertStringContainsString('@2xl:order-last', $html);
        $this->assertStringContainsString('<p class="m-0">Nous sommes aussi une association de terrain.</p>', $html);
        $this->assertStringContainsString('<p class="m-0">Nous privilégions la coopération.</p>', $html);
    }

    public function test_le_bandeau_de_fin_de_page_affiche_ses_trois_lignes(): void
    {
        $html = $this->page([
            'conclusion_titre' => 'Agir pour et avec les personnes vivant avec un COVID long.',
            'conclusion_ligne' => 'Sensibiliser – Informer – Prévenir',
            'conclusion_signature' => "S'unir pour agir, Ensemble pour la reconnaissance.",
        ]);

        $this->assertStringContainsString('id="bandeau-conclusion"', $html);
        $this->assertStringContainsString('Agir pour et avec les personnes vivant avec un COVID long.', $html);
        $this->assertStringContainsString('Sensibiliser – Informer – Prévenir', $html);
        $this->assertStringContainsString('S&#039;unir pour agir, Ensemble pour la reconnaissance.', $html);
    }

    public function test_sans_phrase_principale_la_page_n_a_pas_de_bandeau_de_fin(): void
    {
        $this->assertStringNotContainsString('id="bandeau-conclusion"', $this->page([]));
    }
}
