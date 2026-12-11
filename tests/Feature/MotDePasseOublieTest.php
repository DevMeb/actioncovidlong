<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Statamic\Facades\User;
use Tests\TestCase;

/**
 * « Mot de passe oublié » coupé (config site.reinitialisation_mot_de_passe, faux par défaut) : aucune adresse
 * n'envoie de lien de réinitialisation, et le lien est masqué sur la page de connexion de l'admin.
 */
class MotDePasseOublieTest extends TestCase
{
    private function cp(string $chemin): string
    {
        return '/'.config('statamic.cp.route').'/'.$chemin;
    }

    public function test_les_adresses_de_reinitialisation_repondent_404_et_aucun_e_mail_ne_part(): void
    {
        Notification::fake();
        $compte = User::make()->id('essai-mdp')->email('essai-mdp@example.test');
        $compte->save();

        try {
            $this->get($this->cp('auth/password/reset'))->assertNotFound();
            $this->post($this->cp('auth/password/email'), ['email' => 'essai-mdp@example.test'])->assertNotFound();
            $this->get($this->cp('auth/password/reset/jeton-quelconque'))->assertNotFound();
            $this->post($this->cp('auth/password/reset'), ['token' => 'x', 'email' => 'essai-mdp@example.test', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'])->assertNotFound();
            // Mêmes fonctions côté site public.
            $this->post('/!/auth/password/email', ['email' => 'essai-mdp@example.test'])->assertNotFound();
            $this->get('/!/auth/password/reset/jeton-quelconque')->assertNotFound();
            $this->post('/!/auth/password/reset', ['token' => 'x'])->assertNotFound();

            Notification::assertNothingSent();
        } finally {
            $compte->delete();
        }
    }

    public function test_la_page_de_connexion_reste_accessible_et_charge_le_style_qui_masque_le_lien(): void
    {
        $html = $this->get($this->cp('auth/login'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<link href="/css/admin-statamic\.css\?v=\d+" rel="stylesheet">#', $html);
        $this->assertStringContainsString('a[href$="/auth/password/reset"]', file_get_contents(public_path('css/admin-statamic.css')));
    }

    public function test_l_interrupteur_retablit_la_reinitialisation(): void
    {
        config(['site.reinitialisation_mot_de_passe' => true]);

        $this->get($this->cp('auth/password/reset'))->assertOk();
    }
}
