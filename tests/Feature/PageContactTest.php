<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Stache;
use Tests\TestCase;

/**
 * Page Contact (maquette du 10/12/2026) : portes pour l'objet, ordre de la conversation,
 * colonne « Avant d'écrire », brouillon, états d'envoi et de confirmation.
 */
class PageContactTest extends TestCase
{
    private string $dossierTemporaire;

    protected function setUp(): void
    {
        parent::setUp();

        // Contenu, globals et messages dans un dossier jetable : le vrai contenu n'est jamais modifié.
        $this->dossierTemporaire = sys_get_temp_dir().'/acl-tests-'.uniqid();
        File::copyDirectory(base_path('content/collections'), $this->dossierTemporaire.'/collections');
        File::copyDirectory(base_path('content/globals/default'), $this->dossierTemporaire.'/globals/default');
        Stache::store('entries')->directory($this->dossierTemporaire.'/collections');
        Stache::store('global-variables')->directory($this->dossierTemporaire.'/globals');
        Stache::store('form-submissions')->directory($this->dossierTemporaire.'/forms');
        GlobalSet::find('association')->in('default')->set('email', 'contact@association.test')->set('facebook', 'https://www.facebook.com/page.test')->save();

        Entry::query()->where('collection', 'pages')->where('slug', 'contact')->first()->merge([
            'champs_requis' => 'Tous les champs sont nécessaires pour vous répondre.',
            'question_objet' => 'De quoi voulez-vous nous parler ?',
            'objet_temoignage' => "Raconter ce que vous vivez. Votre récit n'est jamais publié sans votre accord.",
            'aide_message' => 'Écrivez à votre rythme, en plusieurs fois si besoin : quelques lignes suffisent.',
            'avant_titre' => "Avant d'écrire",
            'urgence_titre' => "Nous ne pouvons pas donner d'avis médical.",
            'urgence_texte' => "En cas d'urgence, appelez le 15 (SAMU) ou le 112.",
            'delai_titre' => 'Une équipe de bénévoles',
            'delai_texte' => "Chaque message est lu par une personne de l'association.",
            'email_titre' => "Vous préférez l'e-mail ?",
            'reseaux_titre' => 'Nous suivre',
            'confirmation_titre' => 'Message envoyé',
            'confirmation_suite' => "La réponse arrivera à l'adresse e-mail que vous avez indiquée.",
        ])->save();

        RateLimiter::clear('envoi-minute:127.0.0.1');
        RateLimiter::clear('envoi-jour:127.0.0.1');
        Mail::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossierTemporaire);

        parent::tearDown();
    }

    public function test_l_objet_est_la_premiere_question_en_portes_avec_leur_explication(): void
    {
        $html = $this->get('/contact')->assertOk()->getContent();

        $this->assertStringContainsString('De quoi voulez-vous nous parler', $html);
        $this->assertStringContainsString('type="radio" class="sr-only peer" name="objet" value="temoignage"', $html);
        $this->assertStringContainsString('Votre récit n&#039;est jamais publié sans votre accord.', $html);
        // Ordre de la conversation : sujet, message, puis identité.
        $this->assertLessThan(strpos($html, 'name="message"'), strpos($html, 'name="objet"'));
        $this->assertLessThan(strpos($html, 'name="nom"'), strpos($html, 'name="message"'));
        // Une seule phrase au lieu de « (obligatoire) » répété sur chaque champ.
        $this->assertStringContainsString('Tous les champs sont nécessaires pour vous répondre.', $html);
        $this->assertStringNotContainsString('(obligatoire)', $html);
    }

    public function test_la_colonne_avant_d_ecrire_remplace_le_doublon_des_coordonnees(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('Avant d&#039;écrire', false)
            ->assertSee('Nous ne pouvons pas donner d&#039;avis médical.', false)
            ->assertSee('En cas d&#039;urgence, appelez le 15 (SAMU) ou le 112.', false)
            ->assertSee('Une équipe de bénévoles')
            ->assertSee('href="mailto:contact@association.test"', false)
            ->assertSee('Nous suivre');
    }

    public function test_le_message_est_garde_en_brouillon_et_le_bouton_annonce_l_envoi(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('Écrivez à votre rythme')
            ->assertSee('acl-contact-brouillon')
            ->assertSee('Effacer le brouillon')
            ->assertSee('Envoi en cours…');
    }

    public function test_apres_l_envoi_la_confirmation_remplace_le_formulaire(): void
    {
        $html = $this->followingRedirects()->from('/contact')->post('/!/forms/contact', [
            'nom' => 'Camille Martin', 'email' => 'camille@example.test', 'objet' => 'temoignage',
            'message' => 'Bonjour.', 'consentement' => ['accepte'],
            '_redirect' => '/contact#confirmation', '_error_redirect' => '/contact#erreurs',
        ])->assertOk()->getContent();

        $this->assertStringContainsString('Message envoyé', $html);
        $this->assertStringContainsString('La réponse arrivera à l&#039;adresse e-mail que vous avez indiquée.', $html);
        $this->assertStringNotContainsString('name="message"', $html);
    }
}
