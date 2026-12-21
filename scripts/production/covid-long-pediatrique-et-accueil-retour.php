<?php

// Usage (VPS) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/covid-long-pediatrique-et-accueil-retour.php
// Retour arrière de covid-long-pediatrique-et-accueil.php (21/12/2026) : remet content/ et les métadonnées des images
// dans l'état d'avant le premier passage du script (sauvegarde la plus ancienne de storage/sauvegardes-scripts/).
//
// Protection : la restauration supprimerait les pages ajoutées et écraserait les modifications faites depuis. Si un
// fichier diffère de l'état laissé par le script (etat-apres.json), rien n'est restauré : le script s'arrête et liste
// ce qui serait perdu.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été restauré : {$raison}\n");

$dossiers = glob(storage_path('sauvegardes-scripts/*-covid-long-pediatrique-et-accueil'), GLOB_ONLYDIR) ?: [];
sort($dossiers);
$sauvegarde = $dossiers[0] ?? $arret('aucune sauvegarde du script dans storage/sauvegardes-scripts/');
$attendu = json_decode((string) @file_get_contents($sauvegarde.'/etat-apres.json'), true);
if (! is_array($attendu) || ! File::isDirectory($sauvegarde.'/content')) {
    $arret("sauvegarde incomplète ({$sauvegarde}) : le script ne s'est pas terminé, retour arrière à faire à la main");
}
echo 'Sauvegarde : '.basename($sauvegarde)."\n";

// Correspondance entre chemins du site et chemins dans la sauvegarde
$meta = 'public/assets/images/.meta';
$dansSauvegarde = fn (string $chemin) => $sauvegarde.'/'.(str_starts_with($chemin, $meta.'/') ? 'images-meta/'.Str::after($chemin, $meta.'/') : $chemin);
$etat = function (array $racines): array {
    $etat = [];
    foreach ($racines as $dossier) {
        foreach (File::isDirectory($dossier) ? File::allFiles($dossier, true) : [] as $f) {
            $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
        }
    }
    ksort($etat);

    return $etat;
};

// 1. Contrôle : rien n'a changé depuis le passage du script
$actuel = $etat([base_path('content'), base_path($meta)]);
$ajoutes = array_keys(array_diff_key($actuel, $attendu));
$supprimes = array_keys(array_diff_key($attendu, $actuel));
$modifies = array_keys(array_filter(array_intersect_key($actuel, $attendu), fn ($h, $c) => $attendu[$c] !== $h, ARRAY_FILTER_USE_BOTH));
if ($ajoutes || $supprimes || $modifies) {
    $titre = function (string $chemin): string {
        $texte = @file_get_contents(base_path($chemin));

        return $texte !== false && preg_match('/^title:\s*(.+)$/m', $texte, $m) ? ' — « '.trim($m[1], " '\"").' »' : '';
    };
    echo "Modifié dans l'admin depuis le passage du script (serait perdu) :\n";
    foreach (['Ajouté' => $ajoutes, 'Modifié' => $modifies, 'Supprimé' => $supprimes] as $nature => $chemins) {
        foreach ($chemins as $c) {
            echo "  {$nature} : {$c}".($nature === 'Supprimé' ? '' : $titre($c))."\n";
        }
    }
    $arret('à décider avec Mehdi (refaire ces modifications après le retour, ou annuler à la main)');
}

// 2. Restauration : fichiers ajoutés par le script supprimés, fichiers d'avant remis
$cheminsAvant = [];
foreach (['content' => $sauvegarde.'/content', $meta => $sauvegarde.'/images-meta'] as $prefixe => $dossier) {
    foreach (File::isDirectory($dossier) ? File::allFiles($dossier, true) : [] as $f) {
        $cheminsAvant[] = $prefixe.'/'.$f->getRelativePathname();
    }
}
$retires = $remis = 0;
foreach (array_keys($actuel) as $c) {
    if (! in_array($c, $cheminsAvant, true)) {
        File::delete(base_path($c));
        echo "Retiré : {$c}\n";
        $retires++;
    }
}
foreach ($cheminsAvant as $c) {
    if (! File::exists(base_path($c)) || hash_file('sha256', base_path($c)) !== hash_file('sha256', $dansSauvegarde($c))) {
        File::ensureDirectoryExists(dirname(base_path($c)));
        File::copy($dansSauvegarde($c), base_path($c)) || $arret("copie impossible : {$c} (restauration partielle : ne pas relancer, prévenir Claude)");
        echo "Remis : {$c}\n";
        $remis++;
    }
}

Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

// Toutes les sauvegardes de ce script sont marquées : un nouveau passage repartira d'une sauvegarde neuve.
foreach ($dossiers as $dossier) {
    File::moveDirectory($dossier, $dossier.'-restauree');
}
echo "{$retires} fichier(s) retiré(s), {$remis} remis. Contenu revenu à l'état d'avant le script.\nTerminé.\n";
