<?php

// Usage (VPS) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/liens-cpts-parcours-de-soins-retour.php
// Retour arrière de liens-cpts-parcours-de-soins.php : remet les pages modifiées telles qu'elles étaient avant le
// dernier passage du script. Protection : si l'une d'elles a été modifiée depuis (dans l'admin), rien n'est restauré.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été restauré : {$raison}\n");

$dossiers = glob(storage_path('sauvegardes-scripts/*-liens-cpts-parcours-de-soins'), GLOB_ONLYDIR) ?: [];
sort($dossiers);
$sauvegarde = end($dossiers) ?: $arret('aucune sauvegarde du script dans storage/sauvegardes-scripts/');
$etat = json_decode((string) @file_get_contents($sauvegarde.'/etat-apres.json'), true);
if (! is_array($etat) || $etat === []) {
    $arret("sauvegarde incomplète ({$sauvegarde})");
}
echo 'Sauvegarde : '.basename($sauvegarde)."\n";

foreach ($etat as $relatif => $empreinte) {
    if (! File::exists($sauvegarde.'/'.$relatif)) {
        $arret("copie absente de la sauvegarde ({$relatif})");
    }
    if (! File::exists(base_path($relatif)) || hash_file('sha256', base_path($relatif)) !== $empreinte) {
        $arret("{$relatif} a été modifié dans l'admin depuis le passage du script : ces modifications seraient perdues, à décider avec Mehdi");
    }
}
foreach (array_keys($etat) as $relatif) {
    File::copy($sauvegarde.'/'.$relatif, base_path($relatif));
    echo "Remis : {$relatif}\n";
}
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');
File::moveDirectory($sauvegarde, $sauvegarde.'-restauree');
echo "Pages remises dans leur état d'avant le script.\nTerminé.\n";
