<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/mise-en-forme-quest-ce-que-le-covid-long-2.php
// Script à usage unique (14/12/2026), à lancer après mise-en-forme-quest-ce-que-le-covid-long.php : deuxième passe de
// mise en forme de la page « Qu'est-ce que le COVID long ? ». Texte inchangé, mot pour mot, dans le même ordre :
//   - « Une maladie complexe et multisystémique » passe de Titre 3 à Titre 2 (entrée du sommaire) ;
//   - paragraphes longs coupés en deux (définition pédiatrique de l'OMS, dysautonomie, étude MEGALONG) ;
//   - lien vers la page « COVID long pédiatrique » ;
//   - quelques termes clés en gras (200 symptômes, dysautonomie, hypométabolisme cérébral, persistance virale, MEGALONG) ;
//   - malaise post-effort (fuchsia) et handicap invisible (bleu) en encadrés ;
//   - dernière phrase (« Par sa complexité… enjeu majeur de santé publique. ») en citation.
// Les neuf changements se font tous ensemble ou pas du tout : s'il manque un paragraphe attendu (modifié dans
// l'admin) ou si le contrôle du texte échoue, rien n'est modifié.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PAGE = '45b88e4f-0544-4d41-8586-781f0a28d8b2';
const SOUS_TITRE = 'Une maladie complexe et multisystémique';
const CONCLUSION = 'Par sa complexité, sa chronicité et ses répercussions sanitaires, familiales, sociales, professionnelles et économiques, le COVID long constitue un enjeu majeur de santé publique.';

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");

$page = Entry::find(PAGE) ?? $arret("page « Qu'est-ce que le COVID long ? » introuvable");
$pediatrique = Entry::query()->where('collection', 'pages')->where('slug', 'covid-long-pediatrique')->first()
    ?? $arret('page « COVID long pédiatrique » introuvable');
$noeuds = $page->get('content') ?? [];

$texteDe = fn (array $n) => implode('', array_map(fn ($c) => $c['text'] ?? '', $n['content'] ?? []));
// Paragraphe d'un seul texte sans mise en forme (état laissé par le premier script).
$simple = fn (array $n) => ($n['type'] ?? '') === 'paragraph' && count($n['content'] ?? []) === 1
    && ($n['content'][0]['type'] ?? '') === 'text' && empty($n['content'][0]['marks']);

// Paragraphe dont certains passages reçoivent une marque (gras, lien) : première occurrence de chacun, dans l'ordre.
$p = function (string $texte, array $marques = []) use ($arret): array {
    $contenu = [];
    foreach ($marques as $passage => $marque) {
        $position = mb_strpos($texte, $passage);
        if ($position === false) {
            $arret("passage « {$passage} » introuvable");
        }
        if ($position > 0) {
            $contenu[] = ['type' => 'text', 'text' => mb_substr($texte, 0, $position)];
        }
        $contenu[] = ['type' => 'text', 'marks' => [$marque], 'text' => $passage];
        $texte = mb_substr($texte, $position + mb_strlen($passage));
    }
    if ($texte !== '') {
        $contenu[] = ['type' => 'text', 'text' => $texte];
    }

    return ['type' => 'paragraph', 'content' => $contenu];
};
$gras = ['type' => 'bold'];
$lien = ['type' => 'link', 'attrs' => ['href' => 'statamic://entry::'.$pediatrique->id()]];
$encadre = fn (string $couleur, string $texte) => ['type' => 'set', 'attrs' => ['id' => Str::lower(Str::random(8)), 'enabled' => true,
    'values' => ['type' => 'encadre', 'couleur' => $couleur, 'titre' => null, 'texte' => $texte]]];
// Coupe un paragraphe devant $debut (qui doit y figurer une seule fois, en début de phrase).
$couper = function (string $texte, string $debut) use ($arret): array {
    if (substr_count($texte, ' '.$debut) !== 1) {
        $arret("coupure impossible devant « {$debut} »");
    }

    [$avant, $apres] = explode(' '.$debut, $texte, 2);

    return [$avant, $debut.$apres];
};

// Changements, repérés par le début du paragraphe (texte simple, sans mise en forme : état laissé par le premier script)
$changements = [
    'Les symptômes peuvent persister' => function (string $t) use ($couper, $p, $lien) {
        [$a, $b] = $couper($t, 'Le 16 février 2023');

        return [$p($a), $p($b, ['COVID long pédiatrique' => $lien])];
    },
    'Des manifestations dermatologiques' => function (string $t) use ($couper, $p, $gras) {
        [$a, $b] = $couper($t, 'Le fonctionnement du système nerveux autonome');

        return [$p($a), $p($b, ['dysautonomie' => $gras])];
    },
    'Plus de 200 symptômes différents' => fn (string $t) => [$p($t, ['Plus de 200 symptômes différents' => $gras])],
    'Même minime, un effort physique' => fn (string $t) => [$encadre('fuchsia', $t)],
    'Depuis 2020, les travaux de recherche' => fn (string $t) => [$p($t, ['hypométabolisme cérébral' => $gras, 'persistance virale' => $gras])],
    'Dès 2021, des travaux' => function (string $t) use ($couper, $p, $gras) {
        [$a, $b] = $couper($t, 'En novembre 2026');

        return [$p($a), $p($b, ['MEGALONG' => $gras])];
    },
    'Le caractère souvent invisible du handicap' => fn (string $t) => [$encadre('bleu', $t)],
    // Dernier paragraphe : la phrase finale passe en citation ; ce qui la précède (répétitions à supprimer par
    // l'association) reste un paragraphe.
    'Par sa complexité, sa chronicité' => function (string $t) use ($p, $arret) {
        if (! str_ends_with($t, CONCLUSION)) {
            $arret('le dernier paragraphe ne se termine plus par la phrase de conclusion');
        }
        $avant = trim(mb_substr($t, 0, mb_strlen($t) - mb_strlen(CONCLUSION)));
        $citation = ['type' => 'blockquote', 'content' => [$p(CONCLUSION)]];

        return $avant === '' ? [$citation] : [$p($avant), $citation];
    },
];

// Déjà passé : l'intertitre est en Titre 2 et le malaise post-effort en encadré.
$dejaFait = collect($noeuds)->contains(fn ($n) => ($n['type'] ?? '') === 'heading' && ($n['attrs']['level'] ?? null) === 2 && $texteDe($n) === SOUS_TITRE)
    && collect($noeuds)->contains(fn ($n) => str_starts_with((string) ($n['attrs']['values']['texte'] ?? ''), 'Même minime, un effort physique'));
if ($dejaFait) {
    exit("Rien à faire : la page est déjà mise en forme.\n");
}

// 1. Reconstruction
$faits = [];
$nouveaux = [];
foreach ($noeuds as $n) {
    if (($n['type'] ?? '') === 'heading' && ($n['attrs']['level'] ?? null) === 3 && $texteDe($n) === SOUS_TITRE) {
        $nouveaux[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => $n['content']];
        $faits[] = 'sous-titre';

        continue;
    }
    if ($simple($n)) {
        $texte = $texteDe($n);
        foreach ($changements as $debut => $changer) {
            if (str_starts_with($texte, $debut)) {
                if (in_array($debut, $faits, true)) {
                    $arret("deux paragraphes commencent par « {$debut} »");
                }
                array_push($nouveaux, ...$changer($texte));
                $faits[] = $debut;

                continue 2;
            }
        }
    }
    $nouveaux[] = $n;
}

// 2. Tous les changements ou aucun (déjà fait)
$attendus = count($changements) + 1;
if (count($faits) !== $attendus) {
    $manquants = array_diff([...array_keys($changements), 'sous-titre'], $faits);
    $arret('paragraphes introuvables : « '.implode(' », « ', $manquants).' »');
}

// 3. Contrôle : le texte de l'association est intact (mêmes mots, dans le même ordre)
$mots = function (array $liste) use (&$mots, $texteDe): array {
    $tout = [];
    foreach ($liste as $n) {
        $texte = match ($n['type'] ?? '') {
            'paragraph', 'heading' => $texteDe($n),
            'set' => (string) ($n['attrs']['values']['texte'] ?? ''),
            default => implode(' ', $mots($n['content'] ?? [])),
        };
        array_push($tout, ...preg_split('/\s+/u', trim($texte), -1, PREG_SPLIT_NO_EMPTY));
    }

    return $tout;
};
if ($mots($noeuds) !== $mots($nouveaux)) {
    $arret('le contrôle du texte a échoué');
}

$page->set('content', $nouveaux)->save();
echo 'Page « Qu’est-ce que le COVID long ? » : '.$attendus.' changements, '.count($noeuds).' blocs avant, '.count($nouveaux)." après\n";
echo "Texte de l'association : intact (mêmes mots, même ordre)\n";
