<?php

namespace Tests\Feature;

use App\Content\Support\ImageResponsive;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Statamic\Facades\Asset;
use Tests\TestCase;

/**
 * Point focal d'une image (réglé dans l'admin : Ressources › image › « Point focal ») : une image recadrée par
 * object-cover garde visible la zone choisie (demande du 21/12/2026 : pancartes de la photo de l'Hôtel-Dieu).
 */
class PointFocalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('images');
    }

    private function image(?string $focus): \Statamic\Contracts\Assets\Asset
    {
        Storage::disk('images')->putFileAs('', UploadedFile::fake()->image('photo.jpg', 40, 50), 'photo.jpg');
        $asset = Asset::make()->container('images')->path('photo.jpg');
        $asset->set('alt', 'Une photo')->set('focus', $focus)->save();

        return $asset;
    }

    public function test_le_point_focal_devient_une_position_css(): void
    {
        $this->assertSame('50% 85%', ImageResponsive::depuis($this->image('50-85-1'))['position']);
        $this->assertSame('12.5% 0%', ImageResponsive::depuis($this->image('12.5-0-2.4'))['position']);
    }

    public function test_sans_point_focal_ou_avec_une_valeur_invalide_l_image_reste_centree(): void
    {
        $this->assertNull(ImageResponsive::depuis($this->image(null))['position']);
        $this->assertNull(ImageResponsive::depuis($this->image('150-20-1'))['position']);
        $this->assertNull(ImageResponsive::depuis($this->image('haut'))['position']);
    }

    public function test_le_composant_image_applique_le_point_focal(): void
    {
        $avec = Blade::render('<x-image :image="$image" class="object-cover" />', ['image' => ImageResponsive::depuis($this->image('50-85-1'))]);
        $this->assertStringContainsString('style="object-position: 50% 85%"', $avec);

        $sans = Blade::render('<x-image :image="$image" />', ['image' => ImageResponsive::depuis($this->image(null))]);
        $this->assertStringNotContainsString('object-position', $sans);
    }
}
