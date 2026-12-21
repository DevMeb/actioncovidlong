<?php

// Usage (VPS) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/liens-oms-quest-ce-que-le-covid-long-retour.php
// Retour arrière de liens-oms-quest-ce-que-le-covid-long.php : remet le fichier de la page « Qu'est-ce que le COVID
// long ? » tel qu'il était avant le dernier passage du script. Protection : si la page a été modifiée depuis (dans
// l'admin), rien n'est restauré et le script s'arrête en le signalant.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été restauré : {$raison}\n");

$dossiers = glob(storage_path('sauvegardes-scripts/*-liens-oms-quest-ce-que-le-covid-long'), GLOB_ONLYDIR) ?: [];
sort($dossiers);
$sauvegarde = end($dossiers) ?: $arret('aucune sauvegarde du script dans storage/sauvegardes-scripts/');
$etat = json_decode((string) @file_get_contents($sauvegarde.'/etat-apres.json'), true);
$relatif = $etat['fichier'] ?? $arret("sauvegarde incomplète ({$sauvegarde})");
$fichier = base_path($relatif);
$copie = $sauvegarde.'/'.$relatif;
echo 'Sauvegarde : '.basename($sauvegarde)."\n";

if (! File::exists($copie)) {
    $arret("copie de la page absente de la sauvegarde ({$relatif})");
}
if (! File::exists($fichier) || hash_file('sha256', $fichier) !== $etat['sha256']) {
    $arret("la page « Qu'est-ce que le COVID long ? » a été modifiée dans l'admin depuis le passage du script ({$relatif}) : ces modifications seraient perdues, à décider avec Mehdi");
}

File::copy($copie, $fichier);
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');
File::moveDirectory($sauvegarde, $sauvegarde.'-restauree');
echo "Page remise dans son état d'avant le script ({$relatif}).\nTerminé.\n";
