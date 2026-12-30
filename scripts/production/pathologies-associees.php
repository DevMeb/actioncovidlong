<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/pathologies-associees.php
// Script à usage unique (30/12/2026), texte de l'association mot pour mot : page « Pathologies et syndromes associés au
// COVID long », commune aux adultes et aux enfants, donc placée directement sous « Comprendre le COVID long » (choix de
// l'association), après « COVID long pédiatrique ». Page publiée, ajoutée au même endroit dans le menu principal.
//
// Tout est contrôlé avant la première écriture. Avant : copie de content/ dans storage/sauvegardes-scripts/ (volume
// acl_storage) ; après : empreinte des fichiers (etat-apres.json). Retour arrière : pathologies-associees-retour.php.
// Relançable : page déjà en place, rien n'est écrit ; page modifiée dans l'admin, arrêt.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Nav;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PAGE = '2248576e-d2f7-4ef9-a337-e11595d53d41'; // identifiant fixe de la nouvelle page
const COMPRENDRE = '9c490f84-40cd-4ad3-8621-6f87c6e16b06';
const PEDIATRIQUE = '71526627-b579-4c97-b8f5-831bd73b3941';
const TITRE = 'Pathologies et syndromes associés au COVID long';
const ADRESSE = 'pathologies-et-syndromes-associes-au-covid-long';
const ACTUALISATION = [12, 2026]; // décembre 2026

// --- Texte de l'association (30/12/2026), mot pour mot : « * » = puce, « ** » = gras (mise en forme), sinon paragraphe ---
const TEXTE = <<<'TXT'
Le COVID long ne se limite pas à la persistance de symptômes après une infection par le SARS-CoV-2. Il peut également s’accompagner de différentes pathologies et de syndromes nécessitant des examens, un suivi médical et une prise en charge spécifiques.

Certaines pathologies peuvent apparaître à la suite de l’infection, tandis que d’autres, préexistantes, peuvent s’aggraver.

Parmi les pathologies, syndromes et troubles décrits dans le contexte du COVID long et des suites de l’infection figurent notamment :

* **Le syndrome d’activation mastocytaire (SAMA)** : un dysfonctionnement lié à une activation inappropriée des mastocytes, cellules impliquées dans les réactions immunitaires et inflammatoires.
* **L’intolérance à l’histamine** : des manifestations pouvant être liées à une difficulté de l’organisme à dégrader l’histamine, rapportées chez certains malades.
* **Les dysautonomies, dont le syndrome de tachycardie orthostatique posturale (STOP/POTS)** : des troubles du système nerveux autonome, qui régule notamment la fréquence cardiaque, la pression artérielle, la digestion et la température corporelle.
* **La neuropathie des petites fibres** : une atteinte des petites fibres nerveuses pouvant entraîner des douleurs, des troubles sensitifs et des dysfonctionnements du système nerveux autonome.
* **L’encéphalomyélite myalgique / syndrome de fatigue chronique (EM/SFC)** : une maladie chronique multisystémique dont l’une des manifestations caractéristiques est le malaise post-effort.
* Les maladies auto-immunes et inflammatoires, notamment les vascularites, le lupus, la polyarthrite rhumatoïde et le syndrome de Gougerot-Sjögren.
* Les maladies inflammatoires chroniques de l’intestin (MICI).
* Le diabète.
* Les troubles du métabolisme lipidique, notamment l’hyperlipidémie.
* Les pathologies cardiovasculaires, notamment les myocardites, les péricardites et les troubles du rythme cardiaque.
* Les maladies thromboemboliques.
* Les pathologies pulmonaires, notamment les pneumopathies interstitielles.
* Les maladies rénales.

Cette liste n’est pas exhaustive. Ces pathologies et syndromes ne sont pas systématiquement présents chez toutes les personnes atteintes de COVID long. Leur nature, leur nombre et leur sévérité peuvent varier d’une personne à l’autre.

Les connaissances scientifiques concernant ces différentes associations restent variables et continuent d’évoluer.

Plusieurs pathologies et syndromes peuvent également coexister chez une même personne et complexifier son état de santé ainsi que son parcours de soins.
TXT;

const ENCADRE_TITRE = 'Le constat d’ACL : ne pas perdre de vue le COVID long';
const ENCADRE = <<<'TXT'
L’identification d’une pathologie ou d’un syndrome associé est essentielle pour permettre une prise en charge adaptée.

Cependant, le diagnostic d’une pathologie associée ne doit pas conduire à occulter le COVID long ni à limiter la prise en charge à cette seule pathologie.

Il est indispensable de considérer l’ensemble des atteintes et des besoins de la personne malade, dans le cadre d’une prise en charge globale, individualisée et coordonnée.
TXT;

// Groupe => [référence, lien]
const SOURCES = [
    'Haute Autorité de santé (HAS)' => [
        ['Symptômes prolongés suite à une COVID-19 de l’adulte – Diagnostic et prise en charge.', 'https://www.has-sante.fr/jcms/p_3237041/'],
    ],
    'ANRS – Maladies infectieuses émergentes (ANRS-MIE)' => [
        ['COVID long.', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
    ],
    'Organisation mondiale de la santé (OMS)' => [
        ['Affection post-COVID-19 (COVID long) – 26 février 2025.', 'https://www.who.int/fr/news-room/fact-sheets/detail/post-covid-19-condition-(long-covid)'],
    ],
    'Académies nationales américaines des sciences, de l’ingénierie et de la médecine (NASEM)' => [
        ['Définition du COVID long – 2024, version française.', 'https://nap.nationalacademies.org/resource/27768/LC_Definition_One_Pager_French.pdf'],
    ],
];

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");

// ─── 1. Contenu attendu (identifiants fixes : deux passages donnent le même contenu) ──────────────────────────
$paragraphe = function (string $texte): array {
    $morceaux = [];
    foreach (preg_split('/\*\*(.+?)\*\*/u', $texte, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $t) {
        if ($t !== '') {
            $morceaux[] = ['type' => 'text'] + ($i % 2 ? ['marks' => [['type' => 'bold']]] : []) + ['text' => $t];
        }
    }

    return ['type' => 'paragraph', 'content' => $morceaux];
};
$contenu = [];
foreach (preg_split("/\n\s*\n/u", trim(TEXTE)) as $bloc) {
    $contenu[] = str_starts_with($bloc, '* ')
        ? ['type' => 'bulletList', 'content' => array_map(
            fn ($ligne) => ['type' => 'listItem', 'content' => [$paragraphe(substr($ligne, 2))]], explode("\n", $bloc))]
        : $paragraphe($bloc);
}
$contenu[] = ['type' => 'set', 'attrs' => ['id' => 'pa-1', 'enabled' => true, 'values' => [
    'type' => 'encadre_acl', 'genre' => 'constat', 'titre' => ENCADRE_TITRE, 'sous_titre' => null, 'texte' => ENCADRE,
]]];
$sources = [];
foreach (SOURCES as $groupe => $references) {
    $g = count($sources) + 1;
    $sources[] = ['id' => "pa-g{$g}", 'groupe' => $groupe, 'references' => array_map(
        fn ($r, $i) => ['id' => "pa-g{$g}-r".($i + 1), 'titre' => $r[0], 'lien' => $r[1]], $references, array_keys($references))];
}
$donnees = [
    'title' => TITRE,
    'show_articles' => false,
    'afficher_sceau' => false,
    'content' => $contenu,
    'sources' => $sources,
    'actualisation_mois' => ACTUALISATION[0],
    'actualisation_annee' => ACTUALISATION[1],
];

// Place la page sous « Comprendre le COVID long », juste après « COVID long pédiatrique » (à la fin sinon).
$enfants = fn (array $arbre): ?array => ($b = collect($arbre)->firstWhere('entry', COMPRENDRE)) ? ($b['children'] ?? []) : null;
$estPlacee = fn (array $arbre): bool => in_array(PAGE, array_column($enfants($arbre) ?? [], 'entry'), true);
$placer = function (array $arbre): array {
    // Lu par Statamic, l'arbre reçoit à la racine toute page qui n'y figure pas encore : on l'en retire.
    $arbre = array_values(array_filter($arbre, fn ($b) => ($b['entry'] ?? null) !== PAGE));
    foreach ($arbre as $i => $b) {
        if (($b['entry'] ?? null) === COMPRENDRE) {
            $liste = array_values($b['children'] ?? []);
            $rang = array_search(PEDIATRIQUE, array_map(fn ($e) => $e['entry'] ?? null, $liste), true);
            array_splice($liste, $rang === false ? count($liste) : $rang + 1, 0, [['entry' => PAGE]]);
            $arbre[$i]['children'] = $liste;
        }
    }

    return $arbre;
};
$pages = fn () => Collection::find('pages')->structure()->in('default');
$menu = fn () => Nav::find('main')?->in('default');
$conforme = fn ($e) => $e && $e->published() && $e->slug() === ADRESSE
    && collect($donnees)->every(fn ($valeur, $champ) => $e->get($champ) == $valeur);

// ─── 2. Contrôles, sans rien écrire ───────────────────────────────────────────────────────────────────────────
$parent = Entry::find(COMPRENDRE) ?? $arret('page « Comprendre le COVID long » introuvable');
$menu() ?? $arret('menu principal introuvable');
$enfants($pages()->tree()) ?? $arret('« Comprendre le COVID long » absente de la racine de l’arborescence');
$enfants($menu()->tree()) ?? $arret('« Comprendre le COVID long » absente de la racine du menu principal');
if ($page = Entry::find(PAGE)) {
    if ($conforme($page) && $estPlacee($pages()->tree()) && $estPlacee($menu()->tree())) {
        exit("Rien à faire : la page est déjà en place.\n{$page->uri()}\nTerminé.\n");
    }
    $arret('la page existe déjà, mais elle a été modifiée ou déplacée dans l’admin');
}
$doublon = Entry::query()->where('collection', 'pages')->get()
    ->first(fn ($e) => $e->slug() === ADRESSE || Str::slug((string) $e->get('title')) === Str::slug(TITRE));
if ($doublon) {
    $arret("une page porte déjà ce titre ou cette adresse : {$doublon->uri()}");
}

// ─── 3. Sauvegarde ────────────────────────────────────────────────────────────────────────────────────────────
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-pathologies-associees');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    $arret("sauvegarde impossible dans {$sauvegarde}");
}
echo "Sauvegarde : {$sauvegarde}\n";

// ─── 4. Page, arborescence et menu ────────────────────────────────────────────────────────────────────────────
Entry::make()->id(PAGE)->collection('pages')->blueprint('page')->locale('default')
    ->slug(ADRESSE)->published(true)->data($donnees)->save();
$arbre = $pages();
$arbre->tree($placer($arbre->tree()))->save();
$arbreMenu = $menu();
$arbreMenu->tree($placer($arbreMenu->tree()))->save();
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

// ─── 5. Contrôle et empreinte des fichiers, pour le retour arrière protégé ────────────────────────────────────
$page = Entry::find(PAGE);
$reussi = $conforme($page) && $estPlacee($pages()->tree()) && $estPlacee($menu()->tree())
    && $page->uri() === $parent->uri().'/'.ADRESSE;
$etat = [];
foreach (File::allFiles(base_path('content'), true) as $f) {
    $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
}
ksort($etat);
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo $reussi
    ? 'Créée et publiée : '.TITRE."\nAdresse : {$page->uri()}\n\nTerminé.\n"
    : "\nÀ VÉRIFIER : le contenu ou l'emplacement enregistré diffère de ce qui est attendu.\n";
