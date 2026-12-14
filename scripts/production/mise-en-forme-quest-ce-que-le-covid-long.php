<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/mise-en-forme-quest-ce-que-le-covid-long.php
// Script à usage unique (14/12/2026) : mise en forme de la page « Qu'est-ce que le COVID long ? » (sous « Le COVID
// long (adultes) »), saisie par l'association. Texte inchangé, mot pour mot, dans le même ordre :
//   1. intertitres (Titre 2) sans le gras collé avec le texte ;
//   2. gras parasites retirés (« L » isolé, espaces en gras) et espaces en début et fin de paragraphe ;
//   3. « Une maladie complexe et multisystémique », intertitre resté dans un paragraphe, passe en Titre 3 ;
//   4. critères de l'OMS et systèmes touchés en listes à puces, nom de chaque système en gras.
// S'arrête sans rien modifier si un paragraphe attendu est introuvable ou si le contrôle du texte échoue.
use Illuminate\Contracts\Console\Kernel;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PAGE = '45b88e4f-0544-4d41-8586-781f0a28d8b2';
const CRITERES = 'Les principaux critères retenus par l’OMS :';
const SYSTEMES = 'Elle peut notamment toucher :';
const SOUS_TITRE = 'Une maladie complexe et multisystémique';

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");

$page = Entry::find(PAGE) ?? $arret("page « Qu'est-ce que le COVID long ? » introuvable");
$noeuds = $page->get('content') ?? [];

$t = fn (string $texte) => ['type' => 'text', 'text' => $texte];
$g = fn (string $texte) => ['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => $texte];
$p = fn (array $contenu) => ['type' => 'paragraph', 'content' => $contenu];
$liste = fn (array $elements) => ['type' => 'bulletList', 'content' => array_map(
    fn (array $contenu) => ['type' => 'listItem', 'content' => [$p($contenu)]], $elements)];
$texteDe = fn (array $n) => implode('', array_map(fn ($c) => $c['text'] ?? '', $n['content'] ?? []));

// Paragraphe fait seulement de texte, sans lien ni autre marque qu'un gras parasite (≤ 2 caractères) : texte simple.
$simple = function (array $n): bool {
    foreach ($n['content'] ?? [] as $c) {
        if (($c['type'] ?? '') !== 'text') {
            return false;
        }
        $marques = array_column($c['marks'] ?? [], 'type');
        if ($marques !== [] && ($marques !== ['bold'] || mb_strlen(trim($c['text'])) > 2)) {
            return false;
        }
    }

    return true;
};

// 1. Reconstruction
$trouves = [];
$nouveaux = [];
foreach ($noeuds as $n) {
    $type = $n['type'] ?? '';
    // Intertitre fait seulement de texte : on garde le texte, sans gras ni espaces aux extrémités.
    if ($type === 'heading' && array_unique(array_column($n['content'] ?? [], 'type')) === ['text']) {
        $nouveaux[] = ['type' => 'heading', 'attrs' => ['level' => $n['attrs']['level'] ?? 2], 'content' => [$t(trim($texteDe($n)))]];

        continue;
    }
    if ($type !== 'paragraph' || ! $simple($n)) {
        $nouveaux[] = $n;

        continue;
    }

    $texte = trim(preg_replace('/\s+/u', ' ', $texteDe($n)));

    if (str_contains($texte, ' '.CRITERES.' ')) {
        [$avant, $criteres] = explode(' '.CRITERES.' ', $texte, 2);
        $criteres = preg_split('/(?<=\.) (?=\p{Lu})/u', $criteres);
        if (count($criteres) !== 4) {
            $arret('critères de l’OMS : 4 attendus, '.count($criteres).' trouvés');
        }
        array_push($nouveaux, $p([$t($avant.' '.CRITERES)]), $liste(array_map(fn ($c) => [$t($c)], $criteres)));
        $trouves['criteres'] = true;

        continue;
    }
    if (str_contains($texte, ' '.SOUS_TITRE.' Le caractère multisystémique')) {
        [$avant, $apres] = explode(' '.SOUS_TITRE.' ', $texte, 2);
        array_push($nouveaux, $p([$t($avant)]), ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [$t(SOUS_TITRE)]], $p([$t($apres)]));
        $trouves['sous_titre'] = true;

        continue;
    }
    if (str_starts_with($texte, SYSTEMES.' Le système ')) {
        $systemes = preg_split('/ (?=Le système )/u', substr($texte, strlen(SYSTEMES.' ')));
        if (count($systemes) !== 10) {
            $arret('systèmes touchés : 10 attendus, '.count($systemes).' trouvés');
        }
        $elements = array_map(function (string $s) use ($t, $g, $arret) {
            $position = mb_strpos($s, ' : ') ?: $arret("système sans « : » : {$s}");

            return [$g(mb_substr($s, 0, $position)), $t(mb_substr($s, $position))];
        }, $systemes);
        array_push($nouveaux, $p([$t(SYSTEMES)]), $liste($elements));
        $trouves['systemes'] = true;

        continue;
    }

    $nouveaux[] = $texte === '' ? $n : $p([$t($texte)]);
}

// 2. Les trois paragraphes à restructurer : tous ou aucun (déjà fait)
if ($trouves === []) {
    exit("Rien à faire : la page est déjà mise en forme (ou ses paragraphes ont changé dans l'admin).\n");
}
if (count($trouves) !== 3) {
    $arret('paragraphes trouvés : '.implode(', ', array_keys($trouves)).' (3 attendus)');
}

// 3. Contrôle : le texte de l'association est intact (mêmes mots, dans le même ordre)
$mots = function (array $liste) use (&$mots, $texteDe): array {
    $tout = [];
    foreach ($liste as $n) {
        $texte = in_array($n['type'] ?? '', ['paragraph', 'heading'], true) ? $texteDe($n) : implode(' ', $mots($n['content'] ?? []));
        array_push($tout, ...preg_split('/\s+/u', trim($texte), -1, PREG_SPLIT_NO_EMPTY));
    }

    return $tout;
};
if ($mots($noeuds) !== $mots($nouveaux)) {
    $arret('le contrôle du texte a échoué');
}

$page->set('content', $nouveaux)->save();
echo 'Page « Qu’est-ce que le COVID long ? » mise en forme : '.count($noeuds).' blocs avant, '.count($nouveaux)." après\n";
echo "Texte de l'association : intact (mêmes mots, même ordre)\n";
