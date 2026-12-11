<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/accroche-comprendre-accueil.php
// Script à usage unique (11/12/2026) : accroche du bloc « Comprendre le COVID long » de l'accueil (champ
// « Accroche », comprendre_accroche), texte fourni par l'association, mot pour mot. Le titre du bloc n'est pas modifié.
// Ne remplace l'accroche que si elle contient encore le texte provisoire : une saisie faite dans l'admin n'est jamais écrasée.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const NOUVELLE = "Le COVID long, également appelé affection post-COVID-19, est une maladie post-infectieuse, chronique, complexe et multisystémique, qui survient à la suite d'une infection par le SARS-CoV-2.";
const PROVISOIRE = "[Courte accroche à rédiger par l'association.]";

$accueil = Entry::query()->where('collection', 'pages')->where('slug', 'accueil')->first();
if (! $accueil) {
    exit("ARRÊT, rien n'a été modifié : page d'accueil introuvable\n");
}

$actuelle = (string) $accueil->get('comprendre_accroche');
if ($actuelle === NOUVELLE) {
    exit("Rien à faire : l'accroche est déjà la nouvelle.\n");
}
if (! str_contains($actuelle, PROVISOIRE)) {
    exit("ARRÊT, rien n'a été modifié : l'accroche a déjà été changée dans l'admin :\n  {$actuelle}\n");
}

$accueil->set('comprendre_accroche', NOUVELLE)->save();

echo "Accroche remplacée.\n  Avant : {$actuelle}\n  Après : ".Entry::find($accueil->id())->get('comprendre_accroche')."\n";
echo 'Titre du bloc inchangé : '.$accueil->get('comprendre_titre')."\n";
