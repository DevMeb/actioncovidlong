<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Stache;
use Statamic\Forms\Email;
use Tests\TestCase;

class FormulaireContactTest extends TestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();

        // Soumissions et globals écrits dans un dossier jetable : le contenu réel n'est jamais modifié.
        $this->dossierTemporaire = sys_get_temp_dir().'/acl-tests-'.uniqid();
        File::copyDirectory(base_path('content/globals/default'), $this->dossierTemporaire.'/globals/default');
        Stache::store('form-submissions')->directory($this->dossierTemporaire.'/forms');
        Stache::store('global-variables')->directory($this->dossierTemporaire.'/globals');

        GlobalSet::find('association')->in('default')->set('email', 'contact@association.test')->save();

        RateLimiter::clear('envoi-minute:127.0.0.1');
        Mail::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    private function donneesValides(array $remplacements = []): array
    {
        return array_merge([
            'nom' => 'Camille Martin',
            'email' => 'camille@example.test',
            'objet' => 'information',
            'message' => 'Bonjour, je souhaite des informations sur le COVID long pédiatrique.',
            'consentement' => ['accepte'],
        ], $remplacements);
    }

    public function test_un_message_valide_est_envoye_a_l_adresse_des_globals(): void
    {
        $this->from('/contact')->post('/!/forms/contact', $this->donneesValides())
            ->assertRedirect('/contact')
            ->assertSessionHasNoErrors();

        Mail::assertSent(Email::class, function (Email $mail) {
            $mail->build();

            return $mail->hasTo('contact@association.test') && $mail->hasReplyTo('camille@example.test');
        });
    }

    public function test_le_consentement_et_les_champs_obligatoires_sont_exiges(): void
    {
        $this->from('/contact')->post('/!/forms/contact', $this->donneesValides(['consentement' => [], 'email' => 'pas-un-email']))
            ->assertSessionHasErrorsIn('form.contact', ['consentement', 'email']);

        Mail::assertNothingSent();
    }

    public function test_un_robot_qui_remplit_le_pot_de_miel_n_envoie_rien(): void
    {
        $this->from('/contact')->post('/!/forms/contact', $this->donneesValides(['site_web' => 'http://spam.test']))
            ->assertRedirect('/contact');

        Mail::assertNothingSent();
    }

    public function test_les_envois_sont_limites_a_trois_par_minute(): void
    {
        foreach (range(1, 3) as $i) {
            $this->from('/contact')->post('/!/forms/contact', $this->donneesValides())->assertRedirect();
        }

        $this->from('/contact')->post('/!/forms/contact', $this->donneesValides())->assertTooManyRequests();
    }
}
