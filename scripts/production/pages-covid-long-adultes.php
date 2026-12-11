<?php

// Usage (VPS, après déploiement et sauvegarde) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/pages-covid-long-adultes.php
// Script à usage unique (11/12/2026) : crée sous « Le COVID long (adultes) » les quatre pages enfants demandées par
// l'association, en brouillon et sans texte (Nora les remplit dans l'admin). Titres fournis par l'association.
// Relançable sans risque : une page déjà présente sous le parent (même titre) n'est ni recréée ni modifiée.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PARENT_ID = '1f316847-f545-4564-ab4d-6cc26f4aeab6'; // « Le COVID long (adultes) »

$titres = [
    "Qu'est-ce que le COVID long ?",
    'Les symptômes et manifestations cliniques',
    'Les mécanismes de la maladie',
    'Le COVID long en chiffres',
];

$parent = Entry::find(PARENT_ID);
if (! $parent || $parent->collectionHandle() !== 'pages') {
    exit("ARRÊT, rien n'a été modifié : page « Le COVID long (adultes) » introuvable\n");
}

$collection = Collection::find('pages');
$profondeur = (int) $collection->structure()->maxDepth();
$niveauParent = count(explode('/', trim((string) $parent->uri(), '/')));
if ($profondeur && $niveauParent + 1 > $profondeur) {
    exit("ARRÊT, rien n'a été modifié : la collection Pages n'accepte que {$profondeur} niveaux\n");
}

$arbre = $collection->structure()->in('default');
$existants = collect($parent->page()?->pages()->all() ?? [])
    ->map(fn ($page) => (string) $page->entry()?->get('title'))->all();

$nouvelles = [];
foreach ($titres as $titre) {
    if (in_array($titre, $existants, true)) {
        echo "Déjà présente : {$titre}\n";

        continue;
    }

    $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')
        ->slug(Str::slug(str_replace(["'", '’'], ' ', $titre), '-', 'fr'))
        ->published(false)
        ->data(['title' => $titre, 'show_articles' => false]);
    $page->save();
    $arbre->appendTo(PARENT_ID, $page);
    $nouvelles[] = $page->id();
}
$arbre->save();

// Adresses lues après l'enregistrement de l'arbre : elles dépendent de la place de la page.
foreach ($nouvelles as $id) {
    $page = Entry::find($id);
    echo "Créée (brouillon) : {$page->get('title')} → {$page->uri()}\n";
}

echo count($nouvelles)." page(s) créée(s) sous « {$parent->get('title')} ».\n";
