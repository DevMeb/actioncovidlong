<?php

namespace App\Site\Console;

use Illuminate\Console\Command;

/**
 * Contrôle du .env de production, lancé par deploy.sh AVANT la mise en ligne :
 * un échec laisse l'ancienne version en service.
 */
class VerifierConfiguration extends Command
{
    protected $signature = 'site:verifier';

    protected $description = 'Vérifie la configuration de production (.env) avant un déploiement';

    public function handle(): int
    {
        $erreurs = array_keys(array_filter([
            'APP_ENV doit valoir production' => config('app.env') !== 'production',
            'APP_DEBUG doit valoir false' => (bool) config('app.debug'),
            'APP_URL doit commencer par https://' => ! str_starts_with((string) config('app.url'), 'https://'),
            'APP_LOCALE doit valoir fr' => config('app.locale') !== 'fr',
            "CP_ROUTE doit être une adresse d'administration non évidente (pas « cp » ni « admin »)" => in_array(strtolower((string) config('statamic.cp.route')), ['', 'cp', 'admin', 'administration'], true),
            'SESSION_SECURE_COOKIE doit valoir true' => ! config('session.secure'),
            'LOG_CHANNEL doit valoir stderr (journaux visibles dans docker logs)' => config('logging.default') !== 'stderr',
            'MAIL_MAILER doit valoir smtp (notifications du formulaire de contact)' => config('mail.default') !== 'smtp',
            'MAIL_HOST, MAIL_USERNAME et MAIL_PASSWORD doivent être renseignés' => blank(config('mail.mailers.smtp.host')) || blank(config('mail.mailers.smtp.username')) || blank(config('mail.mailers.smtp.password')),
            'MAIL_FROM_ADDRESS doit être une adresse valide' => ! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL),
        ]));

        foreach ($erreurs as $erreur) {
            $this->error('✗ '.$erreur);
        }

        if ($erreurs) {
            return self::FAILURE;
        }

        $this->info('Configuration de production valide'.(config('site.indexable') ? '.' : ' (indexation bloquée : SITE_INDEXABLE=false).'));

        return self::SUCCESS;
    }
}
