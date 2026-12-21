<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/liens-oms-quest-ce-que-le-covid-long.php
// Script à usage unique (21/12/2026) : page « Qu'est-ce que le COVID long ? » (adultes), bloc « Sources et références ».
// Complète les 3 liens de l'OMS tronqués au copier-coller (404). Adresses vérifiées le 21/12/2026.
//
// Rien d'autre ne change sur la page de Nora : les 3 valeurs sont remplacées telles quelles dans le fichier (la page
// n'est pas réenregistrée par Statamic, qui récrirait tout le fichier), puis le script contrôle que les données de la
// page sont identiques à l'exception de ces 3 liens. Un lien qui n'a plus sa valeur tronquée (déjà corrigé dans l'admin)
// n'est pas touché.
// Avant : copie de content/ dans storage/sauvegardes-scripts/ ; après : empreinte du fichier de la page (retour
// arrière : liens-oms-quest-ce-que-le-covid-long-retour.php).
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Entry;
use Statamic\Facades\YAML;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PAGE = '45b88e4f-0544-4d41-8586-781f0a28d8b2'; // « Qu'est-ce que le COVID long ? »
const LIENS = [
    'https://www.who.int/fr/publications-detail/WHO-2019-nCoV-Post_COVID-' => 'https://www.who.int/fr/publications/i/item/WHO-2019-nCoV-Post_COVID-19_condition-Clinical_case_definition-2021.1',
    'https://www.who.int/publications/i/item/WHO-2019-nCoV-Post-COVID-19-condition-CA-' => 'https://www.who.int/publications/i/item/WHO-2019-nCoV-Post-COVID-19-condition-CA-Clinical-case-definition-2023-1',
    'https://www.who.int/fr/news-room/fact-' => 'https://www.who.int/fr/news-room/fact-sheets/detail/post-covid-19-condition-(long-covid)',
];

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");

$page = Entry::find(PAGE) ?? $arret("page « Qu'est-ce que le COVID long ? » introuvable");
$fichier = $page->path();
$avant = File::get($fichier);

// 1. Liens à corriger : la valeur tronquée doit figurer une seule fois, en entier, comme valeur d'un champ « lien ».
$ligne = fn (string $url) => "lien: '".str_replace("'", "''", $url)."'\n";
$apres = $avant;
$faits = [];
foreach (LIENS as $tronque => $complet) {
    $n = substr_count($avant, $ligne($tronque));
    if ($n === 0) {
        echo "Non touché (valeur tronquée absente, déjà corrigé ?) : {$tronque}\n";

        continue;
    }
    if ($n > 1) {
        $arret("le lien {$tronque} figure {$n} fois");
    }
    $apres = str_replace($ligne($tronque), $ligne($complet), $apres);
    $faits[$tronque] = $complet;
}
if ($faits === []) {
    exit("Rien à faire : aucun des 3 liens tronqués n'est présent.\n");
}

// 2. Contrôle avant écriture : mêmes données, à l'exception des liens remplacés.
$donnees = fn (string $texte) => YAML::parse($texte);
$attendu = $donnees($avant);
array_walk_recursive($attendu, function (&$v, $cle) use ($faits) {
    if ($cle === 'lien' && isset($faits[$v])) {
        $v = $faits[$v];
    }
});
if ($donnees($apres) !== $attendu) {
    $arret('le contrôle des données a échoué (autre chose que les liens aurait changé)');
}
$lignesChangees = count(array_diff_assoc(explode("\n", $avant), explode("\n", $apres)));
if ($lignesChangees !== count($faits)) {
    $arret("{$lignesChangees} ligne(s) changée(s) au lieu de ".count($faits));
}

// 3. Sauvegarde, écriture, prise en compte par Statamic
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-liens-oms-quest-ce-que-le-covid-long');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    $arret("sauvegarde impossible dans {$sauvegarde}");
}
echo "Sauvegarde : {$sauvegarde}\n";
File::put($fichier, $apres);
File::put($sauvegarde.'/etat-apres.json', json_encode([
    'fichier' => str_replace(base_path().'/', '', $fichier),
    'sha256' => hash_file('sha256', $fichier),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

foreach ($faits as $tronque => $complet) {
    echo "Corrigé : {$tronque}\n       → {$complet}\n";
}
echo count($faits)." lien(s) corrigé(s), aucune autre donnée de la page modifiée.\nTerminé.\n";
