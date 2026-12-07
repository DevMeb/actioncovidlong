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

        $this->definirEmailAssociation('contact@association.test');

        RateLimiter::clear('envoi-minute:127.0.0.1');
        RateLimiter::clear('envoi-jour:127.0.0.1');
        Mail::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    private function definirEmailAssociation(string $email): void
    {
        GlobalSet::find('association')->in('default')->set('email', $email)->save();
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

    private function envoyer(array $donnees)
    {
        // Champs de redirection ajoutés par le formulaire de la page Contact.
        return $this->from('/contact')->post('/!/forms/contact', $donnees + [
            '_redirect' => '/contact#confirmation',
            '_error_redirect' => '/contact#erreurs',
        ]);
    }

    public function test_un_message_valide_est_envoye_a_l_adresse_des_globals_avec_un_sujet_lisible(): void
    {
        $this->envoyer($this->donneesValides())->assertRedirect('/contact#confirmation')->assertSessionHasNoErrors();

        Mail::assertSent(Email::class, function (Email $mail) {
            $html = $mail->render();

            return $mail->hasTo('contact@association.test')
                && $mail->hasReplyTo('camille@example.test')
                && $mail->subject === "Message du site : Demande d'information – Camille Martin"
                && str_contains($html, 'Objet de votre message')
                && str_contains($html, 'COVID long pédiatrique');
        });
    }

    public function test_tant_que_l_e_mail_des_globals_est_un_placeholder_le_message_part_vers_l_adresse_technique(): void
    {
        $this->definirEmailAssociation('[E-mail de contact]');
        config(['mail.from.address' => 'noreply@actioncovidlong.test']);

        $this->envoyer($this->donneesValides())->assertRedirect('/contact#confirmation');

        Mail::assertSent(Email::class, function (Email $mail) {
            $mail->build();

            return $mail->hasTo('noreply@actioncovidlong.test');
        });
    }

    public function test_apres_l_envoi_le_message_de_confirmation_est_annonce(): void
    {
        $this->followingRedirects()->envoyer($this->donneesValides())
            ->assertOk()
            ->assertSee('<div id="confirmation" role="status" tabindex="-1"', false)
            ->assertSee('Merci, votre message a bien été envoyé.');
    }

    public function test_les_erreurs_sont_resumees_liees_aux_champs_et_la_saisie_conservee(): void
    {
        $donnees = $this->donneesValides(['consentement' => [], 'email' => 'pas-un-email']);

        $this->envoyer($donnees)->assertRedirect('/contact#erreurs')
            ->assertSessionHasErrorsIn('form.contact', ['consentement', 'email']);
        Mail::assertNothingSent();

        $this->followingRedirects()->envoyer($donnees)
            ->assertSee('<div id="erreurs" role="alert" tabindex="-1"', false)
            ->assertSee('href="#contact-form-email-field"', false)
            ->assertSee('href="#contact-form-consentement-field-accepte"', false)
            ->assertSee('aria-describedby="contact-form-email-field-aide contact-form-email-field-erreur"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('<p id="contact-form-email-field-erreur">', false)
            ->assertSee('value="Camille Martin"', false);
    }

    public function test_un_robot_qui_remplit_le_pot_de_miel_n_envoie_rien(): void
    {
        $this->envoyer($this->donneesValides(['site_web' => 'http://spam.test']))->assertRedirect();

        Mail::assertNothingSent();
    }

    public function test_les_envois_sont_limites_a_trois_par_minute_avec_une_page_en_francais(): void
    {
        foreach (range(1, 3) as $i) {
            $this->envoyer($this->donneesValides())->assertRedirect();
        }

        $this->envoyer($this->donneesValides())->assertTooManyRequests()->assertSee('Trop d’envois en peu de temps');
    }

    public function test_la_page_contact_affiche_la_case_rgpd_le_pot_de_miel_et_la_mention_sur_les_donnees(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('type="checkbox" id="contact-form-consentement-field-accepte" name="consentement[]"', false)
            ->assertSee('name="site_web"', false)
            ->assertSee('href="/politique-de-confidentialite"', false)
            ->assertSee('Envoyer le message');
    }
}
