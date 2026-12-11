<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/delai-reponse-contact.php
// Script à usage unique (11/12/2026) : page Contact, champ « Réponse : texte » (delai_texte). Remplace seulement
// « [délai à préciser par l'association] » par « dans les plus brefs délais » (choix de l'association).
// Si le texte entre crochets n'y est plus (champ modifié dans l'admin), rien n'est touché.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PROVISOIRE = "[délai à préciser par l'association]";
const DELAI = 'dans les plus brefs délais';

$contact = Entry::query()->where('collection', 'pages')->where('slug', 'contact')->first();
if (! $contact) {
    exit("ARRÊT, rien n'a été modifié : page Contact introuvable\n");
}

$actuel = (string) $contact->get('delai_texte');
if (! str_contains($actuel, PROVISOIRE)) {
    exit("ARRÊT, rien n'a été modifié : le texte entre crochets n'est plus dans le champ :\n  {$actuel}\n");
}

$contact->set('delai_texte', str_replace(PROVISOIRE, DELAI, $actuel))->save();

echo "Délai de réponse remplacé.\n  Avant : {$actuel}\n  Après : ".Entry::find($contact->id())->get('delai_texte')."\n";
