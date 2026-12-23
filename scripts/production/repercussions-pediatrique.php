<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/repercussions-pediatrique.php
// Script à usage unique (23/12/2026), texte de l'association mot pour mot : page 5 de « COVID long pédiatrique »,
// jusqu'ici vide et en brouillon. Nouveau titre et adresse assortie, texte (intertitres en Titre 2 : sommaire), encadré
// « Constat de terrain – ACL », sources, actualisation décembre 2026, publication.
//
// Tout est contrôlé avant la première écriture. Avant : copie de content/ dans storage/sauvegardes-scripts/ (volume
// acl_storage) ; après : empreinte des fichiers (etat-apres.json). Retour arrière : repercussions-pediatrique-retour.php.
// Relançable : page déjà en place, rien n'est écrit ; page remplie ou renommée autrement dans l'admin, arrêt.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Statamic\Facades\Entry;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PAGE = '7f389aa4-18ea-4ccf-8e8e-95b81f48516d';
const TITRE_AVANT = 'Les répercussions sur la vie quotidienne et le développement de l’enfant';
const TITRE = 'Les répercussions sur la vie quotidienne et le développement de l’enfant et de l’adolescent';
const ADRESSE = 'les-repercussions-sur-la-vie-quotidienne-et-le-developpement-de-l-enfant-et-de-l-adolescent';
const ACTUALISATION = [12, 2026]; // décembre 2026

// --- Texte de l'association (annexe du 23/12/2026), mot pour mot : « ## » = Titre 2, sinon paragraphe ---
const TEXTE = <<<'TXT'
Le COVID long pédiatrique ne se limite pas à la persistance de symptômes. Il peut bouleverser l’ensemble de la vie de l’enfant et de l’adolescent, à une période déterminante de leur développement.

L’enfance et l’adolescence sont des périodes d’acquisition de compétences, d’apprentissage, de socialisation, de construction de l’identité et d’accès progressif à l’autonomie.

La survenue d’une maladie chronique multisystémique à ces étapes de la vie peut perturber ces différents processus et modifier profondément le quotidien de l’enfant et de l’adolescent.

La particularité du COVID long pédiatrique réside notamment dans le fait que la maladie intervient au cours d’un développement encore en construction. Elle peut non seulement remettre en cause des acquis antérieurs, mais également restreindre les possibilités de nouvelles acquisitions, d’expériences et d’apprentissages.

Les répercussions de la maladie ne concernent pas uniquement leur santé. Elles peuvent également toucher leur scolarité, leurs relations sociales, leurs loisirs, leur autonomie, leur épanouissement et leur vie familiale.

Le COVID long peut entraîner des situations de handicap, bouleverser les trajectoires de vie et compromettre la réalisation de projets personnels, scolaires et, à plus long terme, professionnels. Ces répercussions ne concernent pas uniquement les formes les plus sévères de la maladie.

L’importance de ces répercussions varie selon l’âge, les symptômes de la maladie, leur sévérité, leur durée, mais également selon les réponses sanitaires, éducatives, sociales et médico-sociales apportées aux enfants et aux adolescents.

Aux conséquences directement liées à la maladie peuvent s’ajouter celles engendrées par le manque de reconnaissance, les difficultés d’accès aux soins et l’inadaptation des réponses éducatives, sociales et médico-sociales.

Comprendre les conséquences du COVID long pédiatrique nécessite donc de considérer l’enfant et l’adolescent dans leur globalité, en tenant compte de leurs besoins, de leur développement et de leurs conditions de vie.

Il s’agit d’un enjeu majeur de santé publique, mais également d’éducation, d’inclusion, d’égalité des chances et de respect des droits fondamentaux de l’enfant.

## Les répercussions sur la vie quotidienne et l’autonomie

Le COVID long peut profondément bouleverser la vie quotidienne de l’enfant et de l’adolescent, en réduisant leur capacité à réaliser des activités qu’ils accomplissaient auparavant sans difficulté.

La fatigue intense, l’épuisement, les douleurs, les vertiges, les troubles cognitifs, l’intolérance à l’effort et le malaise post-effort peuvent rendre difficiles, voire impossibles, certains actes de la vie quotidienne, tels que se lever, se laver, s’habiller, prendre ses repas ou se déplacer.

Des gestes ordinaires, habituellement réalisés sans difficulté, peuvent devenir particulièrement éprouvants et nécessiter des temps de récupération importants.

Les enfants et les adolescents peuvent ainsi être amenés à réduire, à fractionner ou à renoncer à certaines activités afin de préserver leur état de santé.

Selon la sévérité de la maladie, certains enfants et adolescents peuvent connaître une perte d’autonomie et nécessiter une aide dans les actes de la vie quotidienne.

Dans les formes les plus sévères, les situations de handicap peuvent être majeures. Certains enfants et adolescents peuvent être contraints de rester à leur domicile, voire alités, et nécessiter une aide importante pour accomplir les actes essentiels de la vie quotidienne.

Alors que l’enfance et l’adolescence sont des périodes d’acquisition progressive de l’autonomie, la maladie peut freiner cette progression, mais également remettre en cause des acquis antérieurs.

Cette perte d’autonomie constitue un bouleversement majeur à des âges où l’enfant apprend progressivement à faire seul et où l’adolescent aspire à davantage d’indépendance.

Le caractère souvent invisible du handicap peut conduire à une sous-estimation des difficultés rencontrées et des besoins réels d’aide et d’adaptation.

Les familles adaptent le quotidien en fonction de l’état de santé et des besoins de leur enfant. Toutefois, la mise en place des aides et des adaptations nécessaires ne peut reposer sur les seules familles. Elle nécessite également la mobilisation de l’ensemble des acteurs sanitaires, éducatifs et sociaux, afin d’apporter des réponses adaptées aux besoins des enfants et des adolescents, dans le respect de leur état de santé.

La reconnaissance de ces situations de handicap est essentielle pour permettre l’accès aux aides nécessaires. Les enfants et les adolescents ne doivent en aucun cas être contraints de dépasser leurs capacités au détriment de leur santé.

## Les répercussions sur la scolarité et les apprentissages

Le COVID long peut avoir des répercussions importantes sur la scolarité et les apprentissages de l’enfant et de l’adolescent.

La fatigue intense, l’épuisement, les douleurs, les troubles de l’attention, de la concentration et de la mémorisation, ainsi que le malaise post-effort, peuvent rendre difficile, voire impossible, le suivi des enseignements et la réalisation du travail scolaire.

Les déplacements, le maintien prolongé en position assise, le bruit, la lumière, les sollicitations cognitives et le rythme d’une journée scolaire peuvent également constituer des sources de difficultés et d’épuisement.

Selon la sévérité et les symptômes de la maladie, les enfants et les adolescents peuvent être confrontés à un absentéisme répété, à une réduction du temps de présence en classe, voire à une impossibilité de fréquenter leur établissement scolaire.

L’enseignement à domicile ou à distance peut également nécessiter des adaptations spécifiques, notamment du rythme, de la durée et des modalités d’apprentissage, en fonction de l’état de santé de l’enfant ou de l’adolescent.

Ces situations peuvent entraîner des ruptures dans la continuité des apprentissages, des difficultés dans l’acquisition de nouvelles connaissances et une baisse des résultats scolaires, indépendamment des capacités intellectuelles, de la motivation ou de l’investissement de l’élève.

Ces difficultés ne doivent en aucun cas être interprétées comme un manque de volonté, un désinvestissement scolaire ou un refus d’apprendre. Elles peuvent être la conséquence directe de la maladie.

Les répercussions peuvent être particulièrement importantes lors des périodes de transition scolaire, des examens et des choix d’orientation, notamment à l’adolescence.

La poursuite de la scolarité peut nécessiter des aménagements portant sur les horaires, la charge de travail, les modalités d’apprentissage et d’évaluation, ainsi que les temps de repos.

Toutefois, les aménagements scolaires, même lorsqu’ils sont adaptés, ne permettent pas toujours de compenser les répercussions de la maladie.

Le maintien de la scolarité en présentiel ne doit jamais se faire au détriment de la santé de l’enfant ou de l’adolescent. Les modalités de scolarisation et les exigences scolaires doivent s’adapter à son état de santé.

L’absence, l’insuffisance ou l’inadaptation des aménagements scolaires peuvent accentuer les conséquences de la maladie, engendrer des ruptures supplémentaires dans le parcours éducatif et renforcer les inégalités d’accès à l’éducation.

L’enjeu est de permettre à chaque enfant et adolescent de poursuivre ses apprentissages dans des conditions compatibles avec son état de santé, tout en préservant ses possibilités d’orientation et ses perspectives d’avenir.

Le droit à l’éducation ne doit pas se transformer en une obligation de performance scolaire au détriment du droit à la santé.

## Les répercussions sur la vie sociale et la participation à la vie collective

La participation à la vie sociale et collective constitue une dimension essentielle du développement, de la socialisation et de l’épanouissement de l’enfant et de l’adolescent.

Le COVID long peut profondément modifier les possibilités de participation à la vie collective, qu’il s’agisse des relations amicales, des sorties, des loisirs ou des activités sportives, culturelles et créatives.

Les symptômes du COVID long peuvent réduire considérablement les possibilités de participation à la vie sociale et collective. Pour certains enfants et adolescents, la maladie rend impossible toute participation aux activités sportives, culturelles, de loisirs ou aux sorties.

Ces renoncements ne relèvent pas d’un choix, mais des restrictions imposées par la maladie.

Les absences scolaires répétées ou prolongées, associées à la réduction des activités collectives, peuvent contribuer à fragiliser les liens amicaux et à accentuer progressivement l’isolement social.

L’isolement social peut ainsi être une conséquence directe de la maladie, accentuée par sa méconnaissance, l’incompréhension des restrictions qu’elle impose et le manque de reconnaissance du handicap.

Le caractère souvent invisible du handicap peut conduire à une incompréhension des besoins de ces enfants et adolescents, à une remise en question de leurs difficultés, voire à leur mise à l’écart.

La réduction de leur participation à la vie sociale ne signifie pas pour autant une diminution de leurs envies, de leurs centres d’intérêt ou de leurs aspirations.

L’inclusion ne doit pas se traduire par une injonction à participer. La place de ces enfants et adolescents dans la société ne doit en aucun cas être conditionnée par leurs capacités à réaliser des activités ou à participer à la vie collective.

Les restrictions imposées par la maladie ne doivent en aucun cas devenir des motifs d’exclusion.

Le droit à la participation sociale et aux loisirs doit être reconnu et respecté, sans que son exercice se fasse au détriment de la santé.

## Les répercussions sur la vie familiale

Le COVID long pédiatrique peut bouleverser profondément et durablement la vie de l’ensemble de la famille.

Les symptômes de la maladie, les besoins de repos, les difficultés de déplacement, la perte d’autonomie et les contraintes liées aux soins peuvent nécessiter une réorganisation importante du quotidien familial.

Les rythmes de vie, les activités partagées, les sorties, les vacances et les projets familiaux doivent parfois être repensés en fonction de l’état de santé de l’enfant ou de l’adolescent.

L’accompagnement quotidien de l’enfant ou de l’adolescent malade peut également nécessiter des aménagements professionnels pour les parents, une réduction du temps de travail, voire une interruption de l’activité professionnelle.

Les pertes de revenus, auxquelles peuvent s’ajouter les dépenses liées aux soins, aux déplacements et aux besoins spécifiques de l’enfant ou de l’adolescent, peuvent avoir des conséquences économiques importantes pour les familles.

La dimension familiale du COVID long pédiatrique doit donc être pleinement intégrée dans les réponses sanitaires, sociales et médico-sociales, afin de préserver les conditions de vie, la qualité de vie et les projets de l’ensemble de la famille.

Les conséquences professionnelles, économiques et sociales du COVID long pédiatrique ne doivent pas être supportées par les seules familles. Elles doivent être pleinement reconnues et prises en compte dans les réponses apportées par les pouvoirs publics.

## Les répercussions sur le développement de l’enfant et de l’adolescent

L’enfance et l’adolescence sont des périodes déterminantes du développement moteur, cognitif, langagier, affectif et social. Ces différentes dimensions se construisent progressivement, au fil des expériences, des apprentissages, des découvertes et des interactions avec les autres.

La survenue d’une maladie chronique au cours de ces périodes peut perturber les conditions dans lesquelles ce développement se poursuit.

Les symptômes du COVID long, la réduction des activités, les difficultés de concentration et de mémorisation ainsi que les besoins importants de repos peuvent restreindre les possibilités d’exploration, d’expérimentation et d’apprentissage.

Chez l’enfant, le jeu, les déplacements, les échanges avec les autres et la découverte du monde qui l’entoure constituent des supports essentiels à l’acquisition de nouvelles compétences.

Chez l’adolescent, les expériences individuelles et collectives, les relations avec les jeunes du même âge, la prise d’initiatives et l’accès progressif à l’indépendance occupent une place importante dans la construction de son identité et la préparation à la vie adulte.

Lorsque la maladie réduit considérablement ou empêche l’accès à ces expériences, ce ne sont pas uniquement des activités auxquelles l’enfant et l’adolescent doivent renoncer, mais également des occasions d’apprendre, d’expérimenter, de développer de nouvelles compétences et de construire leur autonomie.

Les enjeux diffèrent selon l’âge, le stade de développement, les acquisitions antérieures et les répercussions de la maladie.

La durée de la maladie constitue également un enjeu majeur. Plusieurs mois, voire plusieurs années de maladie représentent une part importante de la vie d’un enfant ou d’un adolescent.

Le COVID long peut profondément modifier les conditions et le rythme du développement. Les repères habituellement associés à l’âge ne peuvent constituer les seules références pour apprécier le développement d’un enfant ou d’un adolescent atteint de COVID long. Son état de santé et les restrictions imposées par la maladie doivent être pleinement pris en compte.

Les possibilités d’apprentissage, d’expérimentation, de découverte et d’échange avec les autres varient selon les symptômes de la maladie, leur intensité et l’état de santé de chaque enfant et adolescent.

Malgré les adaptations mises en place et la mobilisation des parents, la maladie peut imposer des restrictions importantes auxquelles il n’est pas toujours possible de remédier.

Dans les formes les plus sévères du COVID long pédiatrique, ces restrictions peuvent être considérables. Certains enfants et adolescents peuvent être contraints de rester à leur domicile, voire alités durant de longues périodes, avec des possibilités d’activité, de découverte et d’échange avec les autres extrêmement réduites.

Les enjeux liés au développement de l’enfant et de l’adolescent ne doivent en aucun cas servir à justifier des exigences éducatives ou des sollicitations incompatibles avec leur état de santé. La nécessité de poursuivre les apprentissages et les acquisitions ne saurait primer sur la préservation de leur santé.

La prise en compte du développement dans l’accompagnement du COVID long pédiatrique ne doit pas conduire à imposer un rythme d’acquisition ou des objectifs d’activité, mais à reconnaître et à respecter la singularité du parcours de chaque enfant et adolescent.

En France, les répercussions du COVID long sur le développement de l’enfant et de l’adolescent, notamment à long terme, restent insuffisamment documentées. Le développement de recherches spécifiques est indispensable pour mieux comprendre ces répercussions et apporter des réponses adaptées aux besoins des enfants, des adolescents et de leurs familles.
TXT;

const ENCADRE_SOUS_TITRE = 'Une enfance et une adolescence qui ne peuvent être mises entre parenthèses';
const ENCADRE = <<<'TXT'
Notre association alerte sur l’insuffisante prise en compte des enjeux liés au développement de l’enfant et de l’adolescent dans les réponses apportées au COVID long pédiatrique.

Le temps de la maladie est aussi celui de leur développement. L’enfance et l’adolescence ne peuvent être mises entre parenthèses dans l’attente d’un diagnostic, d’une prise en charge ou d’une reconnaissance administrative.

Notre association alerte également sur le déni de la maladie, la disqualification de la parole des enfants, des adolescents et de leurs parents, ainsi que la psychiatrisation injustifiée des symptômes et de la maladie elle-même.

Ces pratiques ne sont pas sans conséquences. Elles peuvent retarder l’accès aux soins, exposer les enfants et les adolescents à des prises en charge inadaptées, aggraver leur état de santé et ajouter de la souffrance à celle déjà engendrée par la maladie.

Sur le plan scolaire, le manque de reconnaissance de la maladie et des situations de handicap, les exigences incompatibles avec l’état de santé des élèves et l’insuffisance des réponses éducatives peuvent compromettre la continuité des apprentissages, les parcours scolaires et les perspectives d’avenir.

Il est inacceptable que la maladie devienne un facteur supplémentaire d’inégalité et d’exclusion en raison de réponses institutionnelles insuffisantes ou inadaptées.

Ces défaillances ne sauraient être réduites à de simples difficultés organisationnelles. Elles interrogent directement la responsabilité des institutions et des pouvoirs publics dans la protection de la santé, la garantie de l’égalité des chances et le respect effectif des droits fondamentaux de l’enfant.

La reconnaissance des situations de handicap doit permettre l’accès aux droits et non servir à justifier leur restriction. La gravité de la maladie, la perte d’autonomie ou l’impossibilité de participer à la vie collective ne doivent en aucun cas remettre en cause ces droits.

Notre association rappelle que la protection de la santé et des droits des enfants et des adolescents atteints de COVID long relève d’une responsabilité collective et institutionnelle qui ne peut être reportée sur les seules familles.

Être malade ne doit pas signifier être privé de ses droits, de son enfance, de son adolescence ou de ses perspectives d’avenir.
TXT;

// Groupe => [référence, lien]. Encadré 2 de la HAS : page 4 du PDF (vérifié dans le document le 23/12/2026).
const SOURCES = [
    'Organisation mondiale de la santé (OMS)' => [
        ['16 février 2023 – Définition clinique du COVID long chez l’enfant et l’adolescent.', 'https://www.who.int/publications/i/item/WHO-2019-nCoV-Post-COVID-19-condition-CA-Clinical-case-definition-2023-1'],
    ],
    'Haute Autorité de santé (HAS)' => [
        ['17 mars 2022 – Symptômes prolongés à la suite d’une Covid-19 de l’enfant et de l’adolescent.', 'https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf'],
    ],
    'ANRS Maladies infectieuses émergentes (ANRS MIE)' => [
        ['Mise à jour du 7 octobre 2026 – Dossier COVID long, section « Le Covid long de l’enfant ».', 'https://anrs.fr/recherche/maladies-pathogenes/covid-long/'],
    ],
    'Office for National Statistics (ONS), Royaume-Uni' => [
        ['2021 – COVID-19 Schools Infection Survey, England. Répercussions des symptômes persistants sur les activités quotidiennes.', 'https://backup.ons.gov.uk/wp-content/uploads/sites/3/2021/09/COVID-19-Schools-Infection-Survey-England_-Prevalence-of-ongoing-symptoms-following-coronavirus-COVID-19-infec.pdf#page=4'],
    ],
    'Références institutionnelles complémentaires' => [
        ['Haute Autorité de santé (HAS), 17 mars 2022 – Symptômes prolongés à la suite d’une Covid-19 de l’enfant et de l’adolescent, encadré 2 « Formes prolongées et graves ».', 'https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf#page=4'],
        ['Organisation de coopération et de développement économiques (OCDE), 2026 – Addressing the Costs and Care for Long COVID, section 4.3 relative à la reconnaissance du COVID long pédiatrique.', 'https://www.oecd.org/en/publications/addressing-the-costs-and-care-for-long-covid_87a0c171-en/full-report/surveyed-oecd-countries-have-advanced-initiatives-for-recognition-and-surveillance-of-long-covid-but-progress-remains-uneven_95d1a251.html'],
    ],
];

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");

// ─── 1. Contenu attendu (identifiants fixes : deux passages donnent le même contenu) ──────────────────────────
$contenu = [];
foreach (preg_split("/\n\s*\n/u", trim(TEXTE)) as $bloc) {
    $contenu[] = str_starts_with($bloc, '## ')
        ? ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => substr($bloc, 3)]]]
        : ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $bloc]]];
}
$contenu[] = ['type' => 'set', 'attrs' => ['id' => 'rp5-1', 'enabled' => true, 'values' => [
    'type' => 'encadre_acl', 'genre' => 'constat', 'titre' => null, 'sous_titre' => ENCADRE_SOUS_TITRE, 'texte' => ENCADRE,
]]];
$sources = [];
foreach (SOURCES as $groupe => $references) {
    $g = count($sources) + 1;
    $sources[] = ['id' => "rp5-g{$g}", 'groupe' => $groupe, 'references' => array_map(
        fn ($r, $i) => ['id' => "rp5-g{$g}-r".($i + 1), 'titre' => $r[0], 'lien' => $r[1]], $references, array_keys($references))];
}
$donnees = [
    'title' => TITRE,
    'content' => $contenu,
    'sources' => $sources,
    'actualisation_mois' => ACTUALISATION[0],
    'actualisation_annee' => ACTUALISATION[1],
];
$enPlace = fn ($e) => $e->published() && $e->slug() === ADRESSE
    && collect($donnees)->every(fn ($valeur, $champ) => $e->get($champ) == $valeur);

// ─── 2. Contrôles, sans rien écrire ───────────────────────────────────────────────────────────────────────────
$page = Entry::find(PAGE) ?? $arret('page 5 de « COVID long pédiatrique » introuvable');
if ($enPlace($page)) {
    exit("Rien à faire : la page est déjà en place.\n{$page->uri()}\nTerminé.\n");
}
if (filled($page->get('content')) || filled($page->get('intro')) || filled($page->get('sources'))) {
    $arret('la page contient déjà un texte différent de celui du script (modifiée dans l’admin ?)');
}
if (! in_array(str_replace("'", '’', (string) $page->get('title')), [TITRE_AVANT, TITRE], true)) {
    $arret('titre modifié dans l’admin : « '.$page->get('title').' »');
}
if (Entry::query()->where('collection', 'pages')->where('slug', ADRESSE)->get()->contains(fn ($e) => $e->id() !== PAGE)) {
    $arret('adresse « '.ADRESSE.' » déjà prise par une autre page');
}

// ─── 3. Sauvegarde ────────────────────────────────────────────────────────────────────────────────────────────
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-repercussions-pediatrique');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    $arret("sauvegarde impossible dans {$sauvegarde}");
}
echo "Sauvegarde : {$sauvegarde}\n";

// ─── 4. Page ──────────────────────────────────────────────────────────────────────────────────────────────────
$page->merge($donnees)->slug(ADRESSE)->published(true)->save();
Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

// ─── 5. Contrôle et empreinte des fichiers, pour le retour arrière protégé ────────────────────────────────────
$page = Entry::find(PAGE);
$conforme = $page && $enPlace($page);
$etat = [];
foreach (File::allFiles(base_path('content'), true) as $f) {
    $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
}
ksort($etat);
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo $conforme
    ? 'Remplie et publiée : '.TITRE."\nAdresse : {$page->uri()}\n\nTerminé.\n"
    : "\nÀ VÉRIFIER : le contenu enregistré diffère du texte attendu.\n";
