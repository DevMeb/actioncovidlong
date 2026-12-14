<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/mosaique-accueil-intervertir.php
// Script à usage unique (14/12/2026) : page d'accueil, champ « Photos des mobilisations » (mobilisations_photos).
// Intervertit la photo de l'Hôtel-Dieu (1re) et celle de la personne allongée (4e), demande de l'association
// du 12/12/2026. Les autres photos gardent leur place. Si l'ordre n'est plus celui attendu (modifié dans
// l'admin), rien n'est touché.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const HOTEL_DIEU = 'photo-2026-12-09-19-27-00.jpg';
const ALLONGEE = 'photo-2026-12-09-19-28-18.jpg';

$accueil = Entry::query()->where('collection', 'pages')->where('slug', 'accueil')->first();
if (! $accueil) {
    exit("ARRÊT, rien n'a été modifié : page d'accueil introuvable\n");
}

$photos = array_values((array) $accueil->get('mobilisations_photos'));
$position = fn (string $fichier) => array_search($fichier, array_map('basename', $photos), true);
$hotelDieu = $position(HOTEL_DIEU);
$allongee = $position(ALLONGEE);

if ($hotelDieu === 3 && $allongee === 0) {
    exit("Rien à faire : les deux photos sont déjà interverties.\n");
}
if ($hotelDieu !== 0 || $allongee !== 3) {
    exit("ARRÊT, rien n'a été modifié : ordre inattendu des photos :\n  ".implode("\n  ", $photos)."\n");
}

[$photos[0], $photos[3]] = [$photos[3], $photos[0]];
$accueil->set('mobilisations_photos', $photos)->save();

echo "Photos interverties. Nouvel ordre :\n  ".implode("\n  ", (array) Entry::find($accueil->id())->get('mobilisations_photos'))."\n";
