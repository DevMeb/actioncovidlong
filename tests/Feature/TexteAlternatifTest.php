<?php

namespace Tests\Feature;

use App\Content\Rules\TexteAlternatifRenseigne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Statamic\Facades\Asset;
use Statamic\Facades\Collection;
use Tests\TestCase;

class TexteAlternatifTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('images');
    }

    private function image(string $nom, ?string $alt): string
    {
        Storage::disk('images')->putFileAs('', UploadedFile::fake()->image($nom, 10, 10), $nom);
        $asset = Asset::make()->container('images')->path($nom);
        $asset->set('alt', $alt)->save();

        return $asset->id();
    }

    private function valide(array $valeur): bool
    {
        return Validator::make(['image' => $valeur], ['image' => [new TexteAlternatifRenseigne]])->passes();
    }

    public function test_une_image_avec_texte_alternatif_est_acceptee(): void
    {
        $this->assertTrue($this->valide([$this->image('manif.jpg', 'Manifestation devant le ministère de la Santé')]));
    }

    public function test_une_image_sans_texte_alternatif_est_refusee_avec_un_message_clair(): void
    {
        $validateur = Validator::make(
            ['image' => [$this->image('sans-alt.jpg', null)]],
            ['image' => [new TexteAlternatifRenseigne]],
        );

        $this->assertTrue($validateur->fails());
        $this->assertStringContainsString('sans-alt.jpg', $validateur->errors()->first('image'));
    }

    public function test_le_chemin_seul_est_aussi_reconnu_et_un_champ_vide_est_accepte(): void
    {
        $this->image('chemin.jpg', null);

        $this->assertFalse($this->valide(['chemin.jpg']));
        $this->assertTrue($this->valide([]));
    }

    public function test_l_administration_refuse_un_article_dont_l_image_n_a_pas_de_texte_alternatif(): void
    {
        $fields = Collection::find('articles')->entryBlueprint('article')->fields()->addValues([
            'title' => 'Essai', 'excerpt' => 'Résumé', 'date' => '2026-12-01T09:00:00.000Z', 'type' => 'article',
            'rubriques' => ['actualites'], 'featured_image' => [$this->image('une.jpg', null)],
        ]);

        try {
            $fields->validator()->validate();
            $this->fail('La validation aurait dû échouer.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('featured_image', $e->errors(), json_encode($e->errors(), JSON_UNESCAPED_UNICODE));
        }
    }
}
