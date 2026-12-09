<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionTest extends TestCase
{
    private function configurationValide(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://actioncovidlong.fr',
            'app.locale' => 'fr',
            'statamic.cp.route' => 'gestion-acl',
            'session.secure' => true,
            'logging.default' => 'stderr',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'mail.soboothparis.com',
            'mail.mailers.smtp.username' => 'noreply@actioncovidlong.fr',
            'mail.mailers.smtp.password' => 'secret',
            'mail.from.address' => 'noreply@actioncovidlong.fr',
        ]);
    }

    public function test_une_configuration_de_production_complete_est_acceptee(): void
    {
        $this->configurationValide();

        $this->artisan('site:verifier')->assertSuccessful();
    }

    public function test_les_reglages_dangereux_bloquent_le_deploiement(): void
    {
        foreach ([
            ['app.debug', true, 'APP_DEBUG'],
            ['app.url', 'http://actioncovidlong.fr', 'APP_URL'],
            ['statamic.cp.route', 'cp', 'CP_ROUTE'],
            ['session.secure', false, 'SESSION_SECURE_COOKIE'],
            ['mail.mailers.smtp.password', null, 'MAIL_PASSWORD'],
        ] as [$cle, $valeur, $message]) {
            $this->configurationValide();
            config([$cle => $valeur]);

            $this->artisan('site:verifier')->expectsOutputToContain($message)->assertFailed();
        }
    }

    public function test_sur_l_adresse_provisoire_rien_n_est_indexe(): void
    {
        config(['site.indexable' => false]);

        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('/robots.txt')->getContent());
    }

    public function test_sur_le_domaine_definitif_le_site_est_indexable(): void
    {
        config(['site.indexable' => true]);

        $this->get('/')->assertHeaderMissing('X-Robots-Tag')->assertDontSee('noindex', false);
        $this->assertStringContainsString('Sitemap:', $this->get('/robots.txt')->getContent());
    }
}
