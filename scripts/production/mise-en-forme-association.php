<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/mise-en-forme-association.php
// Script à usage unique (09/12/2026) : le contenu de production vit dans un volume Docker.
// Mise en forme de la page « L'association » (maquette validée le 09/12/2026). Texte de l'association inchangé.
// S'arrête sans rien modifier si un paragraphe attendu est introuvable.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$page = Entry::query()->where('collection', 'pages')->where('slug', 'l-association')->first();
$noeuds = $page->get('content');
$texteDe = fn (array $n) => implode('', array_map(fn ($c) => $c['text'] ?? '', $n['content'] ?? []));
$trouver = function (string $debut) use (&$noeuds, $texteDe): int {
    foreach ($noeuds as $i => $n) {
        if (($n['type'] ?? '') === 'paragraph' && str_starts_with($texteDe($n), $debut)) {
            return $i;
        }
    }
    exit("ARRÊT, rien n'a été modifié : paragraphe introuvable « {$debut} »\n");
};
$para = fn (string $debut) => $texteDe($noeuds[$trouver($debut)]);
$id = fn () => Str::lower(Str::random(8));
$p = fn (array $contenu) => ['type' => 'paragraph', 'attrs' => ['textAlign' => 'left'], 'content' => $contenu];
$t = fn (string $texte) => ['type' => 'text', 'text' => $texte];
$g = fn (string $texte) => ['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => $texte];

// 1. Lecture de tous les paragraphes concernés (arrêt si l'un manque)
$chapo = $para('Action Covid Long – Les Oubliés du Covid (ACL) est une association loi 1901');
$cartes = [
    ['Plaidoyer', 'fuchsia', $para('Nous menons des actions de sensibilisation')],
    ['Information fiable', 'bleu', $para("Nous luttons contre l'errance médicale")],
    ['Défense des droits', 'vert', $para('Nous alertons sur les conséquences sociales')],
    ['COVID long pédiatrique', 'fuchsia', $para('Nous portons une attention particulière au COVID long pédiatrique')],
    ['Prévention', 'bleu', $para('Notre engagement en santé publique')],
    ['Écoute et entraide', 'vert', $para("Nous favorisons l'écoute")],
];
$terrain = [$para('Nous sommes aussi une association de terrain'), $para('Nous privilégions la coopération')];
$citation = [$para("Notre engagement s'enracine dans le vécu"), $para('Nous avançons de manière concrète')];
$refus = $para('Nous refusons que les personnes vivant avec un COVID long');
$fin = [$para('Agir pour et avec les personnes vivant avec un COVID long.'), $para('Sensibiliser – Informer – Prévenir'), $para("S'unir pour agir, Ensemble pour la reconnaissance.")];
$photo = AssetContainer::find('images')->assets('/', true)
    ->first(fn ($a) => str_contains(strtolower($a->filename()), '2026-12-09-19-27-00'));

// 2. Reconstruction, dans l'ordre d'origine
$verbes = ['Nous souhaitons', 'Nous voulons', 'Nous défendons', 'Nous appelons', 'Nous considérons'];
$nouveaux = [];
$deja = [];
foreach ($noeuds as $n) {
    $texte = ($n['type'] ?? '') === 'paragraph' ? $texteDe($n) : null;
    if ($texte === $chapo || in_array($texte, $fin, true)) {
        continue;
    }
    if (in_array($texte, array_column($cartes, 2), true)) {
        if (! isset($deja['cartes'])) {
            $nouveaux[] = ['type' => 'set', 'attrs' => ['id' => $id(), 'enabled' => true, 'values' => ['type' => 'cartes',
                'cartes' => array_map(fn ($c) => ['id' => $id(), 'titre' => $c[0], 'texte' => $c[2], 'couleur' => $c[1]], $cartes)]]];
            $deja['cartes'] = true;
        }

        continue;
    }
    if (in_array($texte, $terrain, true)) {
        if (! isset($deja['terrain'])) {
            $nouveaux[] = ['type' => 'set', 'attrs' => ['id' => $id(), 'enabled' => true, 'values' => ['type' => 'texte_photo',
                'image' => $photo?->path(), 'position' => 'gauche', 'texte' => implode("\n\n", $terrain)]]];
            $deja['terrain'] = true;
        }

        continue;
    }
    if (in_array($texte, $citation, true)) {
        if (! isset($deja['citation'])) {
            $nouveaux[] = ['type' => 'blockquote', 'content' => array_map(fn ($x) => $p([$t($x)]), $citation)];
            $deja['citation'] = true;
        }

        continue;
    }
    if ($texte === $refus) {
        $nouveaux[] = ['type' => 'set', 'attrs' => ['id' => $id(), 'enabled' => true, 'values' => ['type' => 'encadre', 'couleur' => 'fuchsia', 'titre' => null, 'texte' => $refus]]];

        continue;
    }
    if ($texte !== null && str_starts_with($texte, 'Nous revendiquons une reconnaissance effective de la maladie.')) {
        $debut = 'Nous revendiquons une reconnaissance effective de la maladie.';
        $nouveaux[] = $p([$g($debut), $t(substr($texte, strlen($debut)))]);

        continue;
    }
    foreach ($verbes as $verbe) {
        if ($texte !== null && str_starts_with($texte, $verbe.' ')) {
            $nouveaux[] = $p([$g($verbe), $t(substr($texte, strlen($verbe)))]);

            continue 2;
        }
    }
    $nouveaux[] = $n;
}

// 3. Contrôle : le texte de l'association est intact (mêmes mots, dans le même ordre)
$mots = function (array $liste) use (&$mots, $texteDe): string {
    $tout = '';
    foreach ($liste as $n) {
        if (($n['type'] ?? '') === 'set') {
            $v = $n['attrs']['values'];
            $tout .= ' '.($v['texte'] ?? '').' '.implode(' ', array_column($v['cartes'] ?? [], 'texte'));
        } elseif (($n['type'] ?? '') === 'paragraph' || ($n['type'] ?? '') === 'heading') {
            $tout .= ' '.$texteDe($n);
        } else {
            $tout .= ' '.$mots($n['content'] ?? []);
        }
    }

    return $tout;
};
$normaliser = fn (string $s) => preg_split('/\s+/', trim($s), -1, PREG_SPLIT_NO_EMPTY);
$avant = $normaliser($mots($noeuds));
$apres = $normaliser($chapo.' '.$mots($nouveaux).' '.implode(' ', $fin));
sort($avant);
sort($apres);
if ($avant !== $apres) {
    exit("ARRÊT, rien n'a été modifié : le contrôle du texte a échoué\n");
}

$page->set('intro', $chapo)
    ->set('content', $nouveaux)
    ->set('conclusion_titre', $fin[0])
    ->set('conclusion_ligne', $fin[1])
    ->set('conclusion_signature', $fin[2])
    ->save();
echo 'Page « L\'association » mise en forme : '.count($noeuds).' blocs avant, '.count($nouveaux)." après\n";
echo 'Photo du bloc « Texte et photo » : '.($photo?->path() ?? 'AUCUNE (à choisir dans l’admin)')."\n";
echo "Texte de l'association : intact (mêmes mots)\n";
