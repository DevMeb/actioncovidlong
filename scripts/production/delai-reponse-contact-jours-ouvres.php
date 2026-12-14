<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/delai-reponse-contact-jours-ouvres.php
// Script à usage unique (14/12/2026) : page Contact, champ « Réponse : texte » (delai_texte). Remplace
// « dans les plus brefs délais » par « sous 3 à 5 jours ouvrés » (demande de l'association du 12/12/2026).
// Si l'expression n'y est plus (champ modifié dans l'admin), rien n'est touché.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const ANCIEN = 'dans les plus brefs délais';
const NOUVEAU = 'sous 3 à 5 jours ouvrés';

$contact = Entry::query()->where('collection', 'pages')->where('slug', 'contact')->first();
if (! $contact) {
    exit("ARRÊT, rien n'a été modifié : page Contact introuvable\n");
}

$actuel = (string) $contact->get('delai_texte');
if (str_contains($actuel, NOUVEAU)) {
    exit('Rien à faire : le délai est déjà « '.NOUVEAU." ».\n");
}
if (substr_count($actuel, ANCIEN) !== 1) {
    exit("ARRÊT, rien n'a été modifié : « ".ANCIEN." » n'est pas une fois et une seule dans le champ :\n  {$actuel}\n");
}

$contact->set('delai_texte', str_replace(ANCIEN, NOUVEAU, $actuel))->save();

echo "Délai de réponse remplacé.\n  Avant : {$actuel}\n  Après : ".Entry::find($contact->id())->get('delai_texte')."\n";
