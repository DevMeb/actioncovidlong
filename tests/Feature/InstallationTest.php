<?php

namespace Tests\Feature;

use Statamic\Facades\Site;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    public function test_la_page_de_connexion_de_l_administration_repond(): void
    {
        $this->get('/'.config('statamic.cp.route').'/auth/login')->assertOk();
    }

    public function test_le_site_est_en_francais(): void
    {
        $this->assertSame('fr', app()->getLocale());
        $this->assertSame('fr', Site::default()->lang());
    }

    public function test_statamic_reste_en_edition_solo_avec_utilisateurs_en_fichiers(): void
    {
        $this->assertFalse(config('statamic.editions.pro'));
        $this->assertSame('file', config('statamic.users.repository'));
    }

    public function test_une_page_inexistante_renvoie_une_404(): void
    {
        $this->get('/page-qui-n-existe-pas')->assertNotFound();
    }
}
