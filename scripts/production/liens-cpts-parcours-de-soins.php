<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/liens-cpts-parcours-de-soins.php
// Script à usage unique (21/12/2026), accord de Nora : l'annuaire des CPTS de Santé.fr remplace la cartographie de
// l'Assurance maladie, sur deux pages de « Parcours de soins » :
//   - « Les dispositifs d'accès aux soins et de coordination » : lien utile (intitulé et adresse) et phrase
//     « … peuvent consulter la cartographie des CPTS. » → « … peuvent consulter l’annuaire des CPTS. » ;
//   - « Les ressources et liens utiles » : lien utile (intitulé et adresse).
//
// Rien d'autre ne change : les valeurs sont remplacées telles quelles dans les fichiers (les pages ne sont pas
// réenregistrées par Statamic), puis le script contrôle que seules ces valeurs diffèrent. Si un passage n'a plus son
// texte d'origine (modifié par Nora), rien n'est modifié ; un passage déjà remplacé est laissé tel quel.
// Avant : copie de content/ dans storage/sauvegardes-scripts/ ; après : empreinte des 2 fichiers (retour arrière :
// liens-cpts-parcours-de-soins-retour.php).
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Statamic\Facades\Entry;
use Statamic\Facades\YAML;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const ANCIEN_LIEN = 'https://rezonecpts.ameli.fr/cartoCpts.html';
const NOUVEAU_LIEN = 'https://www.sante.fr/categories/communaute-professionnelle-territoriale-de-sante-cpts';

// Par page (slug) : [champ, ancienne valeur, nouvelle valeur]. Le lien est remplacé dans la même ligne de liens
// utiles que son intitulé (les deux lignes YAML se suivent).
$pages = [
    'les-dispositifs-d-acces-aux-soins-et-de-coordination' => [
        ['text', 'Pour identifier la CPTS de leur territoire, les malades et leurs proches peuvent consulter la cartographie des CPTS.',
            'Pour identifier la CPTS de leur territoire, les malades et leurs proches peuvent consulter l’annuaire des CPTS.'],
        ['titre', 'Assurance maladie – Cartographie des CPTS.', 'Santé.fr – Annuaire des CPTS par département.'],
    ],
    'les-ressources-et-liens-utiles' => [
        ['titre', 'Cartographie des CPTS.', 'Annuaire des CPTS par département.'],
    ],
];

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");
$q = fn (string $v) => "'".str_replace("'", "''", $v)."'";
// Valeur scalaire de chaque feuille du YAML (chemin => valeur), pour comparer avant et après.
$feuilles = function (array $d, string $p = '') use (&$feuilles): array {
    $r = [];
    foreach ($d as $k => $v) {
        is_array($v) ? $r += $feuilles($v, "{$p}/{$k}") : $r["{$p}/{$k}"] = $v;
    }

    return $r;
};

// 1. Préparation de chaque fichier, sans rien écrire
$ecritures = [];
$bilan = [];
foreach ($pages as $slug => $changements) {
    $page = Entry::query()->where('collection', 'pages')->where('slug', $slug)->first() ?? $arret("page « {$slug} » introuvable");
    $fichier = $page->path();
    $avant = File::get($fichier);
    $apres = $avant;
    $attendus = [];
    foreach ($changements as [$champ, $ancien, $nouveau]) {
        // Ligne de l'intitulé, suivie de celle du lien pour un lien utile
        $motif = fn (string $titre, string $lien) => $champ === 'titre'
            ? '/^(\s*)titre: '.preg_quote($q($titre), '/').'\n\1lien: '.preg_quote($q($lien), '/').'$/mu'
            : '/^(\s*)text: '.preg_quote($q($titre), '/').'$/mu';
        $nAncien = preg_match_all($motif($ancien, ANCIEN_LIEN), $apres);
        $nNouveau = preg_match_all($motif($nouveau, NOUVEAU_LIEN), $apres);
        if ($nAncien === 0 && $nNouveau === 1) {
            $bilan[] = "Déjà remplacé ({$slug}) : {$nouveau}";

            continue;
        }
        if ($nAncien !== 1) {
            $arret("« {$ancien} » introuvable tel quel sur « {$page->get('title')} » (modifié dans l'admin ?)");
        }
        $apres = preg_replace_callback($motif($ancien, ANCIEN_LIEN), fn ($m) => $champ === 'titre'
            ? "{$m[1]}titre: {$q($nouveau)}\n{$m[1]}lien: {$q(NOUVEAU_LIEN)}"
            : "{$m[1]}text: {$q($nouveau)}", $apres);
        $attendus[] = [$ancien, $nouveau];
        if ($champ === 'titre') {
            $attendus[] = [ANCIEN_LIEN, NOUVEAU_LIEN];
        }
        $bilan[] = "Remplacé ({$slug}) : {$ancien} → {$nouveau}";
    }
    if ($apres === $avant) {
        continue;
    }

    // Contrôle : seules les valeurs attendues ont changé.
    $f1 = $feuilles(YAML::parse($avant));
    $f2 = $feuilles(YAML::parse($apres));
    $differences = array_keys(array_diff_assoc($f2, $f1) + array_diff_assoc($f1, $f2));
    $constates = array_map(fn ($c) => [$f1[$c] ?? null, $f2[$c] ?? null], $differences);
    usort($constates, fn ($a, $b) => strcmp((string) $a[0], (string) $b[0]));
    usort($attendus, fn ($a, $b) => strcmp((string) $a[0], (string) $b[0]));
    if ($constates !== $attendus) {
        $arret("le contrôle des données de « {$slug} » a échoué (autre chose aurait changé)");
    }
    $ecritures[$fichier] = $apres;
}

if ($ecritures === []) {
    exit(implode("\n", $bilan)."\nRien à faire : les remplacements sont déjà faits.\n");
}

// 2. Sauvegarde, écriture, prise en compte par Statamic
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-liens-cpts-parcours-de-soins');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    $arret("sauvegarde impossible dans {$sauvegarde}");
}
echo "Sauvegarde : {$sauvegarde}\n";
$etat = [];
foreach ($ecritures as $fichier => $texte) {
    File::put($fichier, $texte);
    $etat[Str::after($fichier, base_path().'/')] = hash_file('sha256', $fichier);
}
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

echo implode("\n", $bilan)."\n".count($ecritures)." page(s) modifiée(s), aucune autre donnée changée.\nTerminé.\n";
