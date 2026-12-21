<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/covid-long-pediatrique-et-accueil.php
// Script à usage unique (21/12/2026), demandes de l'association du 21/12/2026 :
//   1. « COVID long pédiatrique » : cinq pages enfants, dans l'ordre. Pages 1 à 4 : textes de Nora mot pour mot,
//      intertitres en Titre 2 (sommaire), sources et références, actualisation décembre 2026, publiées.
//      Page 5 : vide, en brouillon (texte pas encore reçu).
//   2. « Le COVID long (adultes) » : 5e page « Les répercussions sur la vie quotidienne », vide, en brouillon,
//      placée après « Le COVID long en chiffres ».
//   3. Accueil, photos des mobilisations : la photo du t-shirt et celle de l'affiche « Les Oubliés du Covid »
//      échangent leur place.
//   4. Textes alternatifs : ceux de la photo de la personne allongée et de l'affiche « Les Oubliés du Covid » étaient
//      inversés ; chacun revient à sa photo.
//   5. Photo de l'Hôtel-Dieu : point focal sur les pancartes (bas de la photo), pour qu'elles restent visibles
//      quand la case de la mosaïque recadre la photo. Réglable ensuite dans l'admin (Ressources › photo › Point focal).
//
// Avant toute modification : copie de content/ et des métadonnées des images dans storage/sauvegardes-scripts/
// (volume Docker acl_storage, conservé par les déploiements) ; après : empreinte des fichiers (etat-apres.json).
// Retour arrière : covid-long-pediatrique-et-accueil-retour.php.
// Relançable : une page déjà présente (même titre) n'est pas recréée ; une page déjà remplie (texte, chapô ou
// sources) n'est jamais modifiée ; chaque changement de l'accueil et des images vérifie d'abord l'état attendu et,
// s'il a changé dans l'admin entre-temps, n'y touche pas.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Statamic\Facades\Asset;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const ADULTES = '1f316847-f545-4564-ab4d-6cc26f4aeab6';      // « Le COVID long (adultes) »
const PEDIATRIQUE = '71526627-b579-4c97-b8f5-831bd73b3941';  // « COVID long pédiatrique »
const TITRE_ADULTES_5 = 'Les répercussions sur la vie quotidienne';
const APRES_ADULTES = 'Le COVID long en chiffres';
const ACTUALISATION = [12, 2026];                             // décembre 2026

// Adresses (slugs) choisies : uniques dans la collection Pages (« les-mecanismes-de-la-maladie » est déjà pris
// par la page adulte).
const SLUGS = [
    'qu-est-ce-que-le-covid-long-pediatrique',
    'symptomes-et-manifestations-cliniques',
    'les-mecanismes-de-la-maladie-pediatrique',
    'le-covid-long-pediatrique-en-chiffres',
    'les-repercussions-sur-la-vie-quotidienne-et-le-developpement-de-l-enfant',
];
const SLUG_ADULTES_5 = 'les-repercussions-sur-la-vie-quotidienne';

// Photos de l'accueil (fichiers du conteneur « images »)
const ALLONGEE = 'photo-2026-12-09-19-28-18.jpg';
const TSHIRT = 'photo-2026-12-09-19-27-34.jpg';
const AFFICHE = 'photo-2026-12-09-19-26-18.jpg';
const HOTEL_DIEU = 'photo-2026-12-09-19-27-00.jpg';
const ALT_ALLONGEE = 'Action sur une place : une personne allongée au sol entourée de manifestants';
const ALT_AFFICHE = 'Affiche « Les Oubliés du Covid » et boîtes de Doliprane épinglées sur un pull';
const POINT_FOCAL_HOTEL_DIEU = '50-85-1'; // pancartes entre 68 % et 89 % de la hauteur de la photo

// --- Données générées depuis covid-long-pediatrique.md (textes de l'association, mot pour mot) ---
const PAGES_PEDIATRIQUES = [
    [
        'titre' => 'Qu’est-ce que le COVID long pédiatrique ?',
        'texte' => <<<'TXT'
Si les enfants et les adolescents développent généralement des formes légères ou asymptomatiques de la COVID-19 lors de la phase aiguë de l’infection, ils peuvent néanmoins développer un COVID long.

Longtemps associé à la population adulte, le COVID long touche également la population pédiatrique, avec des particularités propres à l’âge et aux différentes étapes du développement de l’enfant.

## Une définition reconnue à l’échelle internationale

Le 16 février 2023, l’Organisation mondiale de la santé (OMS) a publié une définition clinique du COVID long spécifique aux enfants et aux adolescents.

Selon cette définition, le COVID long pédiatrique survient à la suite d’une infection confirmée ou probable par le SARS-CoV-2. Les symptômes apparaissent dans les trois mois suivant l’infection aiguë et persistent pendant au moins deux mois.

Ils peuvent persister depuis l’infection initiale ou apparaître après une période de rétablissement apparent. Ils ne doivent pas être entièrement expliqués par un autre diagnostic.

## Une maladie chronique post-infectieuse et multisystémique

Comme chez l’adulte, le COVID long pédiatrique est une maladie post-infectieuse pouvant devenir chronique et affecter simultanément plusieurs systèmes de l’organisme.

Il ne se limite pas à la persistance de symptômes respiratoires après une infection. Il peut notamment affecter les systèmes nerveux, immunitaire, cardiovasculaire et digestif.

## Une maladie qui peut survenir à tout âge de l’enfance

Le COVID long peut toucher les enfants et les adolescents, y compris les plus jeunes, indépendamment de la gravité de l’infection initiale.

Les manifestations de la maladie peuvent différer selon l’âge de l’enfant, son stade de développement et sa capacité à identifier et à exprimer ses symptômes.

## Une évolution propre à chaque enfant

L’évolution du COVID long varie d’un enfant à l’autre. Si certains retrouvent progressivement leur état de santé antérieur, d’autres présentent des symptômes persistants et des rechutes pouvant s’inscrire dans la durée.

Dans les formes les plus sévères, la maladie peut entraîner des situations de handicap importantes, souvent invisibles.

Les conséquences du COVID long pédiatrique doivent être appréhendées dans leur globalité, en tenant compte des besoins spécifiques de l’enfant et de son développement.
TXT,
        'sources' => [
            ['Organisation mondiale de la santé (OMS)', [
                ['Définition clinique de l’affection post-COVID-19 chez les enfants et les adolescents, 16 février 2023.', 'https://www.who.int/publications/i/item/WHO-2019-nCov-Post-Covid-19-condition-CA-Clinical-case-definition-2023-1'],
                ['Affection post-COVID-19, 26 février 2025.', 'https://www.who.int/fr/news-room/fact-sheets/detail/post-Covid-19-condition-(long-Covid)'],
            ]],
            ['Haute Autorité de santé (HAS)', [
                ['Symptômes prolongés à la suite d’une Covid-19 de l’enfant et de l’adolescent, mars 2022.', 'https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf'],
            ]],
            ['Inserm', [
                ['Interminable – C’est quoi le COVID long ?, 26 juin 2023.', 'https://www.inserm.fr/c-est-quoi/interminable-cest-quoi-le-covid-long/'],
            ]],
            ['ANRS – Maladies infectieuses émergentes (ANRS MIE)', [
                ['Le COVID long de l’enfant.', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
            ]],
        ],
    ],
    [
        'titre' => 'Symptômes et manifestations cliniques',
        'texte' => <<<'TXT'
## Une maladie aux manifestations cliniques multiples

Plus de 200 symptômes différents ont été rapportés dans le COVID long, toutes populations confondues, selon l’Organisation mondiale de la santé (OMS).

Comme chez l’adulte, la maladie se caractérise chez l’enfant et l’adolescent par une grande diversité de symptômes, dont la nature et l’intensité peuvent varier d’un individu à l’autre.

Les manifestations peuvent notamment être neurologiques, cognitives, cardiovasculaires, respiratoires, digestives, musculaires, articulaires ou sensorielles.

Elles peuvent se traduire par une fatigue pouvant aller jusqu’à l’épuisement profond, des difficultés de concentration, des maux de tête, des vertiges, des douleurs musculaires et articulaires, des palpitations cardiaques, des douleurs thoraciques, un essoufflement, des douleurs abdominales, des perturbations du sommeil ainsi qu’une altération du goût et de l’odorat.

Des troubles de la déglutition, une perte de poids, une toux persistante, une intolérance à l’effort ainsi que des manifestations de dysautonomie, notamment une accélération anormale du rythme cardiaque en position debout (tachycardie orthostatique), sont également rapportés.

Certains enfants et adolescents présentent des malaises post-effort (MPE), caractérisés par une aggravation des symptômes à la suite d’un effort physique ou cognitif, parfois même minime. Cette aggravation peut être différée et nécessiter un temps de récupération prolongé.

Les malaises post-effort ne doivent pas être confondus avec une simple fatigue consécutive à une activité.

Dans les formes sévères de la maladie, certains enfants et adolescents peuvent également présenter des difficultés motrices importantes.

Les manifestations cliniques peuvent différer selon l’âge et le stade de développement de l’enfant. Chez les plus jeunes, l’identification des symptômes peut être particulièrement complexe en raison de leurs difficultés à exprimer et à décrire ce qu’ils ressentent.

Un examen clinique normal n’exclut pas la présence de symptômes importants. La Haute Autorité de santé souligne la nécessité de ne pas attribuer d’emblée ces manifestations à une origine fonctionnelle ou psychologique.

Ces symptômes peuvent coexister, être permanents ou intermittents et évoluer au fil du temps, avec des périodes d’amélioration, d’aggravation ou de rechute.

Ils peuvent persister durant plusieurs mois, parfois plusieurs années, et avoir des répercussions importantes sur l’autonomie, la vie quotidienne, la scolarité et le développement de l’enfant.
TXT,
        'sources' => [
            ['Organisation mondiale de la santé (OMS)', [
                ['Affection post-COVID-19, 26 février 2025.', 'https://www.who.int/fr/news-room/fact-sheets/detail/post-Covid-19-condition-(long-Covid)'],
            ]],
            ['OMS Europe', [
                ['Affection post-COVID-19 : manifestations cliniques.', ''],
            ]],
            ['Haute Autorité de santé (HAS)', [
                ['Réponses rapides dans le cadre du COVID-19 – Symptômes prolongés à la suite d’une Covid-19 de l’enfant et de l’adolescent, mars 2022.', 'https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf'],
            ]],
            ['Assurance maladie', [
                ['COVID long chez les enfants et les adolescents, 15 janvier 2025.', 'https://www.ameli.fr/assure/sante/themes/covid-19/covid-19-long/covid-long-chez-les-enfants-et-les-adolescents'],
            ]],
            ['ANRS – Maladies infectieuses émergentes (ANRS MIE)', [
                ['Le COVID long de l’enfant.', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
            ]],
        ],
    ],
    [
        'titre' => 'Les mécanismes de la maladie',
        'texte' => <<<'TXT'
## Une maladie aux mécanismes biologiques multiples

Les mécanismes biologiques à l’origine du COVID long font l’objet de nombreux travaux de recherche en France et à l’international.

Les connaissances scientifiques actuelles suggèrent que plusieurs mécanismes peuvent intervenir dans le développement et la persistance de la maladie. Ces mécanismes ne sont pas nécessairement indépendants et peuvent interagir entre eux.

Parmi les principales pistes étudiées figurent :

- La persistance du SARS-CoV-2 ou de certains de ses composants dans l’organisme.
- Les dérèglements du système immunitaire.
- L’inflammation persistante.
- Les phénomènes d’auto-immunité.
- Les atteintes vasculaires et les anomalies de la microcirculation.
- Les perturbations du métabolisme énergétique cellulaire et du fonctionnement mitochondrial.
- Les déséquilibres du microbiote intestinal.
- La réactivation d’autres virus présents dans l’organisme.

Si ces mécanismes sont étudiés dans le COVID long, leur rôle respectif et leurs interactions chez l’enfant et l’adolescent restent à approfondir.

## Des anomalies du métabolisme cérébral mises en évidence chez l’enfant

En France, les travaux menés par l’équipe du Pr Éric Guedj à l’hôpital de la Timone, à Marseille, ont mis en évidence des anomalies du métabolisme cérébral chez des enfants présentant un COVID long suspecté, au moyen de la tomographie par émission de positons au 18F-FDG (TEP-scan cérébral).

Cette étude, publiée en 2021 et portant sur sept enfants, a identifié des zones d’hypométabolisme cérébral présentant des similitudes avec celles observées chez les adultes atteints de COVID long.

Ces observations contribuent à une meilleure compréhension des manifestations neurologiques de la maladie.

Le TEP-scan cérébral au 18F-FDG permet, chez certains patients, d’objectiver une atteinte du métabolisme cérébral.

Dans une publication de 2023 consacrée au COVID long, le Pr Éric Guedj, la Pr Dominique Salmon-Céron et leurs coauteurs précisent :

> « Un examen cérébral négatif ne pourrait en aucun cas éliminer le diagnostic d’une entité multisystémique. »

L’absence d’hypométabolisme cérébral à cet examen ne permet donc pas d’exclure un COVID long.

## Une recherche pédiatrique à approfondir

Si les travaux scientifiques permettent de mieux comprendre les mécanismes biologiques du COVID long, les connaissances spécifiques à la population pédiatrique restent encore insuffisantes.

Le développement de recherches spécifiquement pédiatriques est essentiel pour mieux comprendre la maladie, identifier des biomarqueurs, améliorer le diagnostic et permettre le développement de traitements adaptés aux enfants et aux adolescents.
TXT,
        'sources' => [
            ['ANRS – Maladies infectieuses émergentes (ANRS MIE)', [
                ['COVID long : symptômes, physiopathologie et recherche.', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
            ]],
            ['Inserm', [
                ['Interminable – C’est quoi le COVID long ?.', 'https://www.inserm.fr/c-est-quoi/interminable-cest-quoi-le-covid-long/'],
            ]],
            ['Institut Pasteur', [
                ['Le temps long des pathogènes et des maladies infectieuses.', 'https://www.pasteur.fr/fr/en-ce-moment/nos-actualites/dossiers/le-temps-long-des-pathogenes-et-des-maladies-infectieuses'],
            ]],
            ['Publications scientifiques', [
                ['Morand, Guedj et al. – Similar patterns of 18F-FDG brain PET hypometabolism in paediatric and adult patients with long COVID: a paediatric case series, European Journal of Nuclear Medicine and Molecular Imaging, 2021-2022.', 'https://pmc.ncbi.nlm.nih.gov/articles/PMC8376118'],
                ['Guedj, Salmon-Céron et al. – L’hypométabolisme cérébral en TEP au 18F-FDG dans le COVID long, Bulletin de l’Académie nationale de médecine, 2023.', 'https://www.academie-medecine.fr/lhypometabolisme-cerebral-en-tep-au-18f-fdg-dans-le-covid-long/'],
            ]],
        ],
    ],
    [
        'titre' => 'Le COVID long pédiatrique en chiffres',
        'texte' => <<<'TXT'
## Une maladie encore sous-estimée

Plus de six ans après le début de la pandémie, nous ne disposons toujours pas de données nationales permettant de connaître précisément le nombre d’enfants et d’adolescents atteints de COVID long en France.

En mars 2022, la Haute Autorité de santé (HAS) rapportait une fréquence des symptômes prolongés comprise entre 2 et 5 % dans les études comportant un groupe témoin, avec des estimations plus élevées dans les autres études.

L’ANRS – Maladies infectieuses émergentes rapporte des estimations comprises entre 1 et 27 % selon la durée du suivi et souligne que le COVID long pédiatrique reste sous-estimé.

Les différences de définition de la maladie, de méthodes de recherche et de durée de suivi rendent difficile une évaluation précise du nombre d’enfants concernés.

## Un recensement national toujours attendu

En France, la loi du 24 janvier 2022 prévoit la création d’une plateforme nationale permettant aux personnes atteintes de COVID long de se faire référencer et d’être orientées vers une prise en charge adaptée. Cette loi concerne aussi bien les adultes que les enfants.

Le 1er juillet 2025, le Conseil d’État a enjoint au Premier ministre de publier le décret d’application de cette loi dans un délai de douze mois.

Pourtant, en décembre 2026, soit près de cinq ans après l’adoption de la loi, cette plateforme reste attendue.

## Un enjeu majeur de santé publique

Derrière ces chiffres encore incertains, il y a des enfants et des adolescents dont la santé, la scolarité, la vie sociale et le développement sont affectés par la maladie.

Mieux connaître le nombre d’enfants malades, la sévérité et l’évolution de leur maladie est indispensable pour identifier leurs besoins et ceux de leurs familles.

Le recensement des personnes atteintes de COVID long et le développement de recherches spécifiquement consacrées à la population pédiatrique constituent des enjeux majeurs pour adapter les parcours de soins, les dispositifs d’accompagnement et les politiques de santé publique.
TXT,
        'sources' => [
            ['Haute Autorité de santé (HAS)', [
                ['COVID-19 : repérer et prendre en charge les symptômes prolongés chez l’enfant et l’adolescent, 18 mars 2022.', 'https://has-sante.fr/jcms/p_3325012/fr/covid-19-reperer-et-prendre-en-charge-les-symptomes-prolonges-chez-l-enfant-et-l-adolescent'],
            ]],
            ['ANRS – Maladies infectieuses émergentes (ANRS MIE)', [
                ['Le COVID long de l’enfant.', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
            ]],
            ['Légifrance', [
                ['Loi n° 2022-53 du 24 janvier 2022.', 'https://www.legifrance.gouv.fr/eli/loi/2022/1/24/2022-53/jo/article_1'],
            ]],
            ['Conseil d’État', [
                ['Décision n° 498369 du 1er juillet 2025.', 'https://www.conseil-etat.fr/fr/arianeweb/CE/decision/2025-07-01/498369'],
            ]],
        ],
    ],
];
const TITRE_PEDIATRIQUE_5 = 'Les répercussions sur la vie quotidienne et le développement de l’enfant';

$bilan = [];
$avertissements = [];

// ─── 0. Sauvegarde ────────────────────────────────────────────────────────────────────────────────────────────
// Horodatage à la microseconde (largeur fixe : l'ordre alphabétique reste chronologique) ; jamais d'écrasement.
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-covid-long-pediatrique-et-accueil');
$meta = public_path('assets/images/.meta');
if (File::exists($sauvegarde)) {
    exit("ARRÊT, rien n'a été modifié : la sauvegarde {$sauvegarde} existe déjà\n");
}
if (! File::copyDirectory(base_path('content'), $sauvegarde.'/content')
    || (File::isDirectory($meta) && ! File::copyDirectory($meta, $sauvegarde.'/images-meta'))) {
    exit("ARRÊT, rien n'a été modifié : sauvegarde impossible dans {$sauvegarde}\n");
}
echo "Sauvegarde : {$sauvegarde}\n";

// ─── Outils ───────────────────────────────────────────────────────────────────────────────────────────────────
// Texte de l'association → blocs Bard : « ## » Titre 2, lignes « - » liste à puces, « > » citation, sinon paragraphe.
$texte = fn (string $t) => [['type' => 'text', 'text' => $t]];
$blocs = function (string $source) use ($texte): array {
    $blocs = [];
    foreach (preg_split("/\n\s*\n/u", trim($source)) as $bloc) {
        $lignes = explode("\n", trim($bloc));
        if (str_starts_with($lignes[0], '## ')) {
            $blocs[] = ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => $texte(substr($lignes[0], 3))];
        } elseif (collect($lignes)->every(fn ($l) => str_starts_with($l, '- '))) {
            $blocs[] = ['type' => 'bulletList', 'content' => array_map(fn ($l) => ['type' => 'listItem',
                'content' => [['type' => 'paragraph', 'content' => $texte(substr($l, 2))]]], $lignes)];
        } elseif (str_starts_with($lignes[0], '> ')) {
            $blocs[] = ['type' => 'blockquote', 'content' => [['type' => 'paragraph', 'content' => $texte(substr($lignes[0], 2))]]];
        } else {
            $blocs[] = ['type' => 'paragraph', 'content' => $texte(implode(' ', $lignes))];
        }
    }

    return $blocs;
};
// Contrôle : mots du contenu enregistré, dans l'ordre.
$mots = function (array $noeuds) use (&$mots): array {
    $tout = [];
    foreach ($noeuds as $n) {
        if (isset($n['text'])) {
            array_push($tout, ...preg_split('/\s+/u', trim($n['text']), -1, PREG_SPLIT_NO_EMPTY));
        }
        array_push($tout, ...$mots($n['content'] ?? []));
    }

    return $tout;
};
$motsSource = fn (string $s) => preg_split('/\s+/u', trim(preg_replace('/^(## |- |> )/mu', '', $s)), -1, PREG_SPLIT_NO_EMPTY);
$sources = fn (array $groupes) => array_map(fn ($g) => ['id' => Str::random(8), 'groupe' => $g[0],
    'references' => array_map(fn ($r) => array_filter(['id' => Str::random(8), 'titre' => $r[0], 'lien' => $r[1]]), $g[1])], $groupes);
$normaliser = fn (?string $t) => Str::lower(trim(str_replace('’', "'", (string) $t)));
$remplie = fn ($e) => filled($e->get('content')) || filled($e->get('intro')) || filled($e->get('sources'));

$collection = Collection::find('pages');
$arbre = $collection->structure()->in('default');

// Applique $f aux sous-pages (liste de branches) de $parent, dans l'arbre de la collection.
$modifierEnfants = function (array $branches, string $parent, callable $f) use (&$modifierEnfants): array {
    foreach ($branches as $i => $b) {
        if (($b['entry'] ?? null) === $parent) {
            $branches[$i]['children'] = $f($b['children'] ?? []);
        } elseif (isset($b['children'])) {
            $branches[$i]['children'] = $modifierEnfants($b['children'], $parent, $f);
        }
    }

    return $branches;
};

// Sous-pages d'un parent, par titre normalisé.
$enfants = fn (string $parent) => collect(Entry::find($parent)?->page()?->pages()->all() ?? [])
    ->map(fn ($p) => $p->entry())->filter()->keyBy(fn ($e) => $normaliser($e->get('title')));

// Crée (ou remplit, si elle existe vide) une sous-page. Retourne l'entrée créée, ou null si rien n'a été créé.
$preparer = function (string $parent, string $titre, string $slug, bool $publiee, array $donnees) use ($enfants, $normaliser, $remplie, &$bilan, &$avertissements) {
    $existante = $enfants($parent)->get($normaliser($titre));
    if ($existante) {
        if ($donnees === [] || $remplie($existante)) {
            $bilan[] = "Déjà présente, non modifiée : {$titre}";

            return null;
        }
        $existante->merge($donnees)->published($publiee)->save();
        $bilan[] = 'Remplie (page existante vide) : '.$titre.($publiee ? ' — publiée' : ' — brouillon');

        return null;
    }
    if (Entry::query()->where('collection', 'pages')->where('slug', $slug)->first()) {
        $avertissements[] = "Adresse « {$slug} » déjà prise par une autre page : « {$titre} » n'a pas été créée.";

        return null;
    }
    $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug($slug)->published($publiee)
        ->data(['title' => $titre, 'show_articles' => false, 'afficher_sceau' => false] + $donnees);
    $page->save();

    return $page;
};

// ─── 1. COVID long pédiatrique ────────────────────────────────────────────────────────────────────────────────
$verifications = [];
if (! Entry::find(PEDIATRIQUE) || ! Entry::find(ADULTES)) {
    $avertissements[] = 'Page « COVID long pédiatrique » ou « Le COVID long (adultes) » introuvable : aucune page créée.';
} else {
    $nouvelles = [];
    $ordre = [];
    foreach ([...PAGES_PEDIATRIQUES, ['titre' => TITRE_PEDIATRIQUE_5]] as $i => $p) {
        $avecTexte = isset($p['texte']);
        $donnees = $avecTexte ? [
            'content' => $blocs($p['texte']),
            'sources' => $sources($p['sources']),
            'actualisation_mois' => ACTUALISATION[0],
            'actualisation_annee' => ACTUALISATION[1],
        ] : [];
        if ($page = $preparer(PEDIATRIQUE, $p['titre'], SLUGS[$i], $avecTexte, $donnees)) {
            $arbre->appendTo(PEDIATRIQUE, $page);
            $nouvelles[] = $page->id();
        }
        $ordre[] = $page?->id() ?? $enfants(PEDIATRIQUE)->get($normaliser($p['titre']))?->id();
        if ($avecTexte) {
            $verifications[$p['titre']] = $p['texte'];
        }
    }
    // Ordre du fichier pour les cinq pages (une page déjà présente resterait sinon avant les nouvelles) ;
    // d'éventuelles autres sous-pages suivent, dans leur ordre actuel.
    $arbre->tree($modifierEnfants($arbre->tree(), PEDIATRIQUE, fn (array $c) => collect($c)
        ->sortBy(fn ($b, $i) => ($r = array_search($b['entry'] ?? null, $ordre, true)) === false ? 100 + $i : $r)
        ->values()->all()));

    // ─── 2. COVID long adulte : 5e page, après « Le COVID long en chiffres » ───────────────────────────────────
    if ($page = $preparer(ADULTES, TITRE_ADULTES_5, SLUG_ADULTES_5, false, [])) {
        $apres = $enfants(ADULTES)->get($normaliser(APRES_ADULTES))?->id();
        // Lu par Statamic, l'arbre reçoit à la racine toute page qui n'y figure pas encore : on l'en retire.
        $racine = array_values(array_filter($arbre->tree(), fn ($b) => ($b['entry'] ?? null) !== $page->id()));
        $arbre->tree($modifierEnfants($racine, ADULTES, function (array $c) use ($apres, $page) {
            $position = collect($c)->search(fn ($b) => ($b['entry'] ?? null) === $apres);
            array_splice($c, $position === false ? count($c) : $position + 1, 0, [['entry' => $page->id()]]);

            return $c;
        }));
        $nouvelles[] = $page->id();
        if (! $apres) {
            $avertissements[] = '« '.APRES_ADULTES.' » introuvable : « '.TITRE_ADULTES_5.' » placée en dernier.';
        }
    }
    $arbre->save();

    // Adresses lues après l'enregistrement de l'arbre : elles dépendent de la place de la page.
    foreach ($nouvelles as $id) {
        $e = Entry::find($id);
        $bilan[] = 'Créée ('.($e->published() ? 'publiée' : 'brouillon').') : '.$e->get('title').' → '.$e->uri();
    }

    // Contrôle du texte enregistré : mêmes mots, même ordre que le texte de l'association.
    foreach ($verifications as $titre => $source) {
        $e = $enfants(PEDIATRIQUE)->get($normaliser($titre));
        $ok = $e && $mots($e->get('content') ?? []) === $motsSource($source);
        $bilan[] = ($ok ? 'Texte identique au fichier : ' : 'ÉCART de texte (page déjà remplie dans l’admin ?) : ').$titre;
    }
}

// ─── 3. Accueil : t-shirt ↔ affiche « Les Oubliés du Covid » ───────────────────────────────────────────────────
$accueil = Entry::query()->where('collection', 'pages')->where('slug', 'accueil')->first();
if (! $accueil) {
    $avertissements[] = "Page d'accueil introuvable : photos non modifiées.";
} else {
    $photos = array_values((array) $accueil->get('mobilisations_photos'));
    $ordre = array_map('basename', $photos);
    $t = array_search(TSHIRT, $ordre, true);
    $a = array_search(AFFICHE, $ordre, true);
    echo "Ordre des photos avant :\n  ".implode("\n  ", $photos)."\n";
    if ($t === 6 && $a === 4) {
        $bilan[] = 'Photos de l’accueil : déjà interverties, rien à faire.';
    } elseif ($t !== 4 || $a !== 6) {
        $avertissements[] = 'Photos de l’accueil : ordre inattendu (modifié dans l’admin ?), rien n’a été touché.';
    } else {
        [$photos[$t], $photos[$a]] = [$photos[$a], $photos[$t]];
        $accueil->set('mobilisations_photos', $photos)->save();
        $bilan[] = "Photos de l’accueil : t-shirt et affiche « Les Oubliés du Covid » interverties. Nouvel ordre :\n  "
            .implode("\n  ", (array) Entry::find($accueil->id())->get('mobilisations_photos'));
    }
}

// ─── 4. Textes alternatifs inversés ────────────────────────────────────────────────────────────────────────────
$allongee = Asset::find('images::'.ALLONGEE);
$affiche = Asset::find('images::'.AFFICHE);
if (! $allongee || ! $affiche) {
    $avertissements[] = 'Photo de la personne allongée ou de l’affiche introuvable : textes alternatifs non modifiés.';
} elseif ($allongee->get('alt') === ALT_ALLONGEE && $affiche->get('alt') === ALT_AFFICHE) {
    $bilan[] = 'Textes alternatifs : déjà corrects, rien à faire.';
} elseif ($allongee->get('alt') === ALT_AFFICHE && $affiche->get('alt') === ALT_ALLONGEE) {
    $allongee->set('alt', ALT_ALLONGEE)->save();
    $affiche->set('alt', ALT_AFFICHE)->save();
    $bilan[] = 'Textes alternatifs : remis sur leurs photos (personne allongée, affiche « Les Oubliés du Covid »).';
} else {
    $avertissements[] = 'Textes alternatifs modifiés dans l’admin entre-temps : rien n’a été touché.';
}

// ─── 5. Point focal de la photo de l'Hôtel-Dieu ────────────────────────────────────────────────────────────────
$hotelDieu = Asset::find('images::'.HOTEL_DIEU);
if (! $hotelDieu) {
    $avertissements[] = 'Photo de l’Hôtel-Dieu introuvable : point focal non réglé.';
} elseif (filled($hotelDieu->get('focus'))) {
    $bilan[] = 'Hôtel-Dieu : point focal déjà réglé ('.$hotelDieu->get('focus').'), non modifié.';
} else {
    $hotelDieu->set('focus', POINT_FOCAL_HOTEL_DIEU)->save();
    $bilan[] = 'Hôtel-Dieu : point focal réglé sur les pancartes ('.POINT_FOCAL_HOTEL_DIEU.').';
}

// État après passage (empreinte de chaque fichier) : le retour arrière s'en sert pour refuser d'écraser une
// modification faite ensuite dans l'admin.
$etat = [];
foreach ([base_path('content'), $meta] as $dossier) {
    foreach (File::isDirectory($dossier) ? File::allFiles($dossier, true) : [] as $f) {
        $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
    }
}
ksort($etat);
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo "\n".implode("\n", $bilan)."\n";
if ($avertissements) {
    echo "\nÀ VÉRIFIER :\n- ".implode("\n- ", $avertissements)."\n";
}
echo "\nTerminé.\n";
