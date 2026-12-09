<?php

namespace App\Site\Console;

use Illuminate\Console\Command;
use Statamic\Facades\FormSubmission;

/**
 * Supprime les messages des formulaires au-delà de la durée de conservation annoncée
 * dans la politique de confidentialité (config site.conservation_messages_mois).
 * Planifiée chaque nuit (routes/console.php), exécutée par le container scheduler.
 */
class PurgerMessages extends Command
{
    protected $signature = 'formulaires:purger';

    protected $description = 'Supprime les messages des formulaires plus anciens que la durée de conservation';

    public function handle(): int
    {
        $mois = (int) config('site.conservation_messages_mois');
        $limite = now()->subMonths($mois);

        $anciens = FormSubmission::all()->filter(fn ($soumission) => $soumission->date()->lt($limite));
        $anciens->each->delete();

        $this->info("{$anciens->count()} message(s) de plus de {$mois} mois supprimé(s).");

        return self::SUCCESS;
    }
}
