<?php

namespace App\Site\Console;

use Illuminate\Console\Command;
use Statamic\Facades\User;

/**
 * Change le mot de passe d'un compte de l'admin, en remplacement de « Mot de passe oublié » (coupé,
 * config site.reinitialisation_mot_de_passe). Saisie masquée, confirmation, 12 caractères au moins.
 * Sans adresse, prend le seul compte existant (Statamic Solo n'en permet qu'un).
 * Usage (production) : docker exec -it -u www-data -w /var/www/html acl_app php artisan admin:mot-de-passe
 */
class ChangerMotDePasseAdmin extends Command
{
    public const LONGUEUR_MINIMALE = 12;

    protected $signature = 'admin:mot-de-passe {email? : Adresse du compte (facultative s\'il n\'y a qu\'un compte)}';

    protected $description = 'Change le mot de passe d\'un compte de l\'administration (saisie masquée)';

    public function handle(): int
    {
        $email = $this->argument('email');
        $comptes = User::all();

        $compte = $email ? User::findByEmail($email) : ($comptes->count() === 1 ? $comptes->first() : null);
        if (! $compte) {
            $this->error($email
                ? "Aucun compte avec l'adresse {$email}."
                : 'Précisez l\'adresse du compte. Comptes existants : '.$comptes->map->email()->implode(', '));

            return self::FAILURE;
        }

        $this->line("Compte : {$compte->email()}");
        $motDePasse = (string) $this->secret('Nouveau mot de passe (rien ne s\'affiche pendant la saisie)');
        if (mb_strlen($motDePasse) < self::LONGUEUR_MINIMALE) {
            $this->error('Mot de passe trop court : '.self::LONGUEUR_MINIMALE.' caractères au moins. Rien n\'a été modifié.');

            return self::FAILURE;
        }
        if ($motDePasse !== (string) $this->secret('Retapez-le')) {
            $this->error('Les deux saisies sont différentes. Rien n\'a été modifié.');

            return self::FAILURE;
        }

        $compte->password($motDePasse)->save();
        $this->info("Mot de passe changé pour {$compte->email()}.");

        return self::SUCCESS;
    }
}
