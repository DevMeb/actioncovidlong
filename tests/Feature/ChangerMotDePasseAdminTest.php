<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Statamic\Facades\User;
use Tests\TestCase;

/**
 * Commande admin:mot-de-passe (remplace « Mot de passe oublié », coupé) : saisie masquée, confirmation,
 * longueur minimale, compte unique pris par défaut.
 */
class ChangerMotDePasseAdminTest extends TestCase
{
    private const EMAIL = 'essai-commande@example.test';

    protected function setUp(): void
    {
        parent::setUp();
        User::make()->id('essai-commande')->email(self::EMAIL)->password('ancien-mot-de-passe-123')->save();
    }

    protected function tearDown(): void
    {
        User::findByEmail(self::EMAIL)?->delete();
        parent::tearDown();
    }

    private function motDePasseValide(string $essai): bool
    {
        return Hash::check($essai, User::findByEmail(self::EMAIL)->password());
    }

    public function test_change_le_mot_de_passe_apres_confirmation(): void
    {
        $this->artisan('admin:mot-de-passe', ['email' => self::EMAIL])
            ->expectsQuestion('Nouveau mot de passe (rien ne s\'affiche pendant la saisie)', 'nouveau-mot-de-passe-456')
            ->expectsQuestion('Retapez-le', 'nouveau-mot-de-passe-456')
            ->expectsOutput('Mot de passe changé pour '.self::EMAIL.'.')
            ->assertSuccessful();

        $this->assertTrue($this->motDePasseValide('nouveau-mot-de-passe-456'));
    }

    public function test_refuse_un_mot_de_passe_trop_court_ou_mal_confirme(): void
    {
        $this->artisan('admin:mot-de-passe', ['email' => self::EMAIL])
            ->expectsQuestion('Nouveau mot de passe (rien ne s\'affiche pendant la saisie)', 'court')
            ->assertFailed();

        $this->artisan('admin:mot-de-passe', ['email' => self::EMAIL])
            ->expectsQuestion('Nouveau mot de passe (rien ne s\'affiche pendant la saisie)', 'nouveau-mot-de-passe-456')
            ->expectsQuestion('Retapez-le', 'autre-mot-de-passe-789')
            ->assertFailed();

        $this->assertTrue($this->motDePasseValide('ancien-mot-de-passe-123'));
    }

    public function test_une_adresse_inconnue_ne_modifie_rien(): void
    {
        $this->artisan('admin:mot-de-passe', ['email' => 'inconnu@example.test'])
            ->expectsOutput('Aucun compte avec l\'adresse inconnu@example.test.')
            ->assertFailed();
    }

    public function test_sans_adresse_avec_plusieurs_comptes_demande_laquelle(): void
    {
        // Deuxième compte créé par le test lui-même : le résultat ne dépend pas des comptes présents sur la machine.
        $autre = User::make()->id('essai-commande-2')->email('essai-commande-2@example.test');
        $autre->save();

        try {
            $this->artisan('admin:mot-de-passe')->assertFailed();
            $this->assertTrue($this->motDePasseValide('ancien-mot-de-passe-123'));
        } finally {
            $autre->delete();
        }
    }
}
