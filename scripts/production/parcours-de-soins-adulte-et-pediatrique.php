<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/parcours-de-soins-adulte-et-pediatrique.php
// Script à usage unique (22/12/2026), demandes et textes de l'association du 22/12/2026 (mot pour mot,
// sauf « chez sept enfants » au lieu de « chez des enfants », étude sur la TEP cérébrale, accord de Nora) :
//   1. « Parcours de soins » en deux parties : « Parcours de soins adulte » (/parcours-de-soins/adulte), qui regroupe les
//      13 sous-rubriques existantes (contenu et ordre inchangés : seule leur place dans l'arborescence change), et
//      « Parcours de soins pédiatrique » (/parcours-de-soins/pediatrique) avec ses 3 pages, publiées.
//      Anciennes adresses des 13 pages notées dans content/redirections.yaml : une seule 301 vers l'adresse actuelle,
//      y compris depuis /parcours-de-soins-et-accompagnement/….
//      Menu principal : les deux parties et leurs pages (la navigation passe à 3 niveaux).
//   2. « Qu'est-ce que le COVID long pédiatrique ? » : une phrase remplacée (définition de l'OMS), dans le fichier, sans
//      réenregistrer la page.
//
// Tout est contrôlé avant la première écriture. Avant : copie de content/ dans storage/sauvegardes-scripts/ (volume
// acl_storage) ; après : empreinte des fichiers (etat-apres.json). Retour arrière :
// parcours-de-soins-adulte-et-pediatrique-retour.php.
// Relançable : rien n'est créé, déplacé ou remplacé deux fois ; une page déjà remplie n'est jamais modifiée ; sans
// rien à faire, aucune sauvegarde ni écriture.
use App\Content\Redirections;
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

const PARCOURS = 'ff88c3f2-57a2-41a3-82d1-888836fef17e';     // « Parcours de soins »
const DEFINITION = '566fc7b2-cd94-485a-8ae2-bac0d6c57858';   // « Qu'est-ce que le COVID long pédiatrique ? »
const ADULTE = ['titre' => 'Parcours de soins adulte', 'slug' => 'adulte'];
const PEDIATRIQUE = ['titre' => 'Parcours de soins pédiatrique', 'slug' => 'pediatrique'];
const ANCIENNES_RUBRIQUES = ['/parcours-de-soins', '/parcours-de-soins-et-accompagnement'];
const ACTUALISATION = [12, 2026];                             // décembre 2026
const PHRASE_AVANT = 'Ils ne doivent pas être entièrement expliqués par un autre diagnostic.';
const PHRASE_APRES = 'Le bilan médical peut révéler d’autres diagnostics, mais cela n’exclut pas le diagnostic de COVID long.';

// Les 13 sous-rubriques existantes, dans l'ordre (identifiant => adresse).
const SOUS_RUBRIQUES = [
    'd535d041-78ea-41bb-bbf7-9775602ff739' => 'l-acces-aux-soins-des-personnes-atteintes-de-covid-long',
    '51b08215-3679-4abf-9a13-6dea4b76b240' => 'la-plateforme-nationale-de-referencement-et-de-prise-en-charge-du-covid-long',
    '0f774ea9-00a1-4b3f-8ec4-492c27a70ae1' => 'a-qui-s-adresser',
    '5f0a2c4e-4388-4475-b056-41aba9c69a71' => 'le-diagnostic-et-les-examens-medicaux',
    'f08a28a7-ca6a-447e-a5a1-4bfc20022b73' => 'les-dispositifs-d-acces-aux-soins-et-de-coordination',
    '1f4f4f08-1c2a-46eb-8f2a-7b7846be97c0' => 'les-centres-de-competence-et-les-structures-de-soins-specialisees',
    '3ccd46b1-3c0d-421b-a5c0-a6b6adbfc31c' => 'une-prise-en-charge-personnalisee-et-pluridisciplinaire',
    '34d0ee41-8c28-49d1-9cf8-77a8e5d4f518' => 'les-dispositifs-complementaires-d-accompagnement',
    'e661bbd1-9a33-4f6c-9043-4da2411db444' => 'la-prevention-au-sein-des-parcours-de-soins',
    '85dd8a2a-1df7-41d6-af57-48088b6cc981' => 'l-errance-medicale-et-les-difficultes-d-acces-aux-soins',
    '64951a1d-8eaa-4cb3-a4bc-27bd84fbc1c2' => 'le-role-des-reseaux-de-malades-et-des-associations',
    '6e25ab36-11d3-4721-8193-82a7e5ed0034' => 'les-ressources-et-liens-utiles',
    '5243daae-afa4-4876-8b30-727ee62810ce' => 'les-ressources-de-soins-par-territoire',
];

// --- Données générées depuis l'annexe du 22/12/2026 (textes de l'association, mot pour mot) : page d'entrée, puis les 3 pages ---
const PAGES = <<<'DONNEES'
[
 {
  "titre": "Parcours de soins pédiatrique",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En mars 2022, la Haute Autorité de santé (HAS) a publié une fiche de réponses rapides consacrée aux symptômes prolongés à la suite d’une infection au SARS-CoV-2 chez l’enfant et l’adolescent."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ce document constitue un outil d’aide destiné aux professionnels de santé pour la reconnaissance des symptômes, la démarche diagnostique, la réalisation des examens complémentaires et la prise en charge du COVID long pédiatrique."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les fiches élaborées par la HAS concernant le COVID long de l’adulte peuvent également constituer des ressources complémentaires, selon les manifestations cliniques présentées par l’enfant."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En raison du caractère multisystémique de la maladie, le COVID long pédiatrique nécessite une prise en charge individualisée, pluridisciplinaire et coordonnée, tenant compte de l’âge de l’enfant, de son développement, de son état de santé et des répercussions de la maladie sur sa vie quotidienne."
     }
    ]
   }
  ],
  "sources": [
   {
    "id": "pp0-g1",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "pp0-r2",
      "titre": "Mars 2022 – Symptômes prolongés à la suite d’une COVID-19 de l’enfant et de l’adolescent.",
      "lien": "https://www.has-sante.fr/jcms/p_3327568/fr/symptomes-prolonges-a-la-suite-d-une-covid-19-de-l-enfant-et-de-l-adolescent"
     },
     {
      "id": "pp0-r3",
      "titre": "Fiche de réponses rapides",
      "lien": "https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf"
     }
    ]
   }
  ]
 },
 {
  "titre": "Le médecin traitant, le pédiatre et les médecins spécialistes",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant ou le pédiatre constitue le premier interlocuteur dans le parcours de soins de l’enfant."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il peut notamment :"
     }
    ]
   },
   {
    "type": "bulletList",
    "content": [
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Réaliser une première évaluation médicale."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Établir le diagnostic."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Prescrire des examens médicaux."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Proposer une prise en charge adaptée."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Orienter l’enfant vers des consultations spécialisées."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Assurer le suivi médical et la coordination des soins."
         }
        ]
       }
      ]
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Selon les symptômes et les atteintes identifiées, le recours à un ou plusieurs médecins spécialistes peut être nécessaire : cardiologie, neurologie, pneumologie, gastro-entérologie, infectiologie pédiatrique, etc."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prise en compte de la parole de l’enfant et de ses parents est essentielle à chaque étape du parcours de soins."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "pp1-1",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Malgré l’existence de recommandations nationales, le COVID long reste insuffisamment connu et pris en considération dans l’ensemble du système de soins, tant en médecine de ville qu’en milieu hospitalier. Cette problématique est particulièrement préoccupante dans le champ de la pédiatrie.\n\nLa méconnaissance de la maladie, le manque de professionnels formés et l’insuffisance de l’offre de soins adaptée aux enfants et aux adolescents constituent des obstacles majeurs à l’accès aux soins.\n\nÀ ce jour, l’offre de soins hospitalière spécifiquement dédiée au COVID long pédiatrique demeure très insuffisante et ne permet pas de répondre aux besoins des enfants et des adolescents malades. En l’absence d’un parcours hospitalier pédiatrique suffisamment structuré, les familles se retrouvent souvent sans solution de prise en charge spécialisée et sans interlocuteur médical clairement identifié.\n\nCertaines familles sont amenées à solliciter des structures initialement destinées aux adultes, à effectuer des déplacements importants ou à rechercher elles-mêmes des professionnels susceptibles de prendre en charge leur enfant.\n\nElles sont également parfois contraintes de transmettre aux professionnels de santé les recommandations existantes et les connaissances scientifiques relatives à la maladie.\n\nEn mai 2024, lors de la publication du parcours de soins de l’adulte présentant des symptômes prolongés de la COVID-19, la Haute Autorité de santé a annoncé que le parcours de soins des enfants de moins de 15 ans ferait l’objet de travaux ultérieurs.\n\nLa structuration d’un parcours de soins adapté aux spécificités du COVID long pédiatrique reste aujourd’hui un enjeu majeur de santé publique, d’égalité d’accès aux soins et de protection de la santé des enfants."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "pp1-g2",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "pp1-r3",
      "titre": "Mars 2022 – Symptômes prolongés à la suite d’une COVID-19 de l’enfant et de l’adolescent.",
      "lien": "https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf"
     },
     {
      "id": "pp1-r4",
      "titre": "Mai 2024 – Parcours de soins de l’adulte avec des symptômes prolongés de la COVID-19.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/parcours-de-soins-de-l-adulte-avec-des-symptomes-prolonges-de-la-covid-19"
     }
    ]
   }
  ]
 },
 {
  "titre": "La démarche diagnostique et les examens médicaux",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "La démarche diagnostique"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Selon la Haute Autorité de santé, lorsque des symptômes persistent plus d’un mois après une infection au SARS-CoV-2 et perturbent le quotidien de l’enfant et de sa famille, la démarche diagnostique repose sur :"
     }
    ]
   },
   {
    "type": "bulletList",
    "content": [
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Un interrogatoire médical approfondi permettant de retracer l’apparition et l’évolution des symptômes."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Un examen clinique de l’enfant, dont les résultats peuvent être normaux malgré les difficultés rapportées par l’enfant et sa famille."
         }
        ]
       }
      ]
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le diagnostic peut être envisagé avant trois mois, après une infection documentée ou probable au SARS-CoV-2."
     }
    ]
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Les examens médicaux"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La HAS indique qu’un bilan complémentaire peut être réalisé :"
     }
    ]
   },
   {
    "type": "bulletList",
    "content": [
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "En l’absence d’amélioration des symptômes dans un délai de quatre semaines."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Lorsque les symptômes ont des répercussions importantes sur la vie quotidienne."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Lorsqu’une anomalie est identifiée au cours de l’évaluation médicale."
         }
        ]
       }
      ]
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ce bilan vise à rechercher d’éventuelles complications de l’infection ou d’autres maladies pouvant expliquer les symptômes."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les examens complémentaires sont déterminés en fonction des manifestations cliniques, de leur évolution et des résultats du bilan initial."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans les formes complexes ou prolongées, des investigations plus approfondies peuvent être nécessaires."
     }
    ]
   },
   {
    "type": "heading",
    "attrs": {
     "level": 3
    },
    "content": [
     {
      "type": "text",
      "text": "La TEP cérébrale au 18F-FDG"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La tomographie par émission de positons (TEP cérébrale au 18F-FDG) est un examen d’imagerie médicale permettant d’étudier le métabolisme cérébral."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les travaux de recherche du professeur Éric Guedj et de ses collaborateurs ont mis en évidence des anomalies du métabolisme cérébral chez sept enfants présentant des symptômes persistants après une infection au SARS-CoV-2, avec des profils d’hypométabolisme similaires à ceux observés chez les adultes atteints de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La TEP cérébrale peut ainsi contribuer à objectiver certaines atteintes cérébrales associées au COVID long."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "pp2-1",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Les situations rapportées à notre association mettent en évidence des difficultés persistantes dans l’accès au diagnostic et aux investigations médicales nécessaires à l’identification des différentes atteintes associées au COVID long pédiatrique.\n\nÀ ce jour, l’obtention d’un diagnostic de COVID long reste difficile pour de nombreuses familles. Le manque de professionnels formés aux spécificités de cette maladie chez l’enfant, les difficultés d’accès aux consultations spécialisées et la méconnaissance des manifestations cliniques constituent autant d’obstacles à sa reconnaissance médicale.\n\nL’offre de soins demeure particulièrement restreinte en pédiatrie. Les difficultés d’accès à des structures et à des consultations spécialisées accueillant les enfants et les adolescents accentuent les inégalités d’accès au diagnostic et aux soins.\n\nCertains enfants restent ainsi sans diagnostic, parfois pendant plusieurs mois, voire plusieurs années, malgré la persistance des symptômes.\n\nLa normalité des premiers examens médicaux conduit parfois à interrompre prématurément les investigations, malgré la persistance des symptômes et leurs répercussions importantes sur la vie quotidienne de l’enfant.\n\nUn examen négatif n’élimine pas le diagnostic d’une entité multisystémique telle que le COVID long.\n\nCertaines familles se retrouvent ainsi contraintes de multiplier les consultations et les démarches pour obtenir une reconnaissance de la maladie et une prise en charge adaptée.\n\nCette errance diagnostique peut également compromettre l’accès aux aménagements scolaires, à la reconnaissance des situations de handicap et aux dispositifs d’accompagnement auxquels les enfants pourraient prétendre.\n\nAu-delà du retard de prise en charge médicale, ces situations peuvent accentuer l’isolement de l’enfant, fragiliser son parcours scolaire et épuiser les familles."
     }
    }
   },
   {
    "type": "set",
    "attrs": {
     "id": "pp2-2",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "vigilance",
      "titre": null,
      "texte": "La normalité des examens médicaux courants ne signifie pas l’absence de maladie et ne permet pas, à elle seule, d’exclure un COVID long.\n\nL’absence d’anomalies détectées ne constitue pas une preuve de l’origine psychologique des symptômes.\n\nLes répercussions psychologiques liées à la maladie, à l’isolement, aux ruptures de scolarité ou à l’errance médicale doivent être prises en considération, sans être confondues avec les causes de la maladie.\n\nL’attribution prématurée des symptômes à des causes psychologiques peut constituer un obstacle à la poursuite des investigations médicales, retarder le diagnostic et compromettre l’accès à une prise en charge adaptée.\n\nLa parole de l’enfant et celle de ses parents doivent être entendues et prises en considération tout au long de la démarche diagnostique."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "pp2-g3",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "pp2-r4",
      "titre": "Mars 2022 – Symptômes prolongés à la suite d’une COVID-19 de l’enfant et de l’adolescent.",
      "lien": "https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf"
     }
    ]
   },
   {
    "id": "pp2-g5",
    "groupe": "Publications scientifiques",
    "references": [
     {
      "id": "pp2-r6",
      "titre": "Morand A., Guedj E. et al. – Similar patterns of [18F]-FDG brain PET hypometabolism in paediatric and adult patients with long COVID: a paediatric case series.",
      "lien": "https://pmc.ncbi.nlm.nih.gov/articles/PMC8376118/"
     }
    ]
   },
   {
    "id": "pp2-g7",
    "groupe": "Académie nationale de médecine",
    "references": [
     {
      "id": "pp2-r8",
      "titre": "L’hypométabolisme cérébral en TEP au 18F-FDG dans le COVID long.",
      "lien": "https://www.academie-medecine.fr/lhypometabolisme-cerebral-en-tep-au-18f-fdg-dans-le-covid-long/"
     }
    ]
   }
  ]
 },
 {
  "titre": "La prise en charge du COVID long pédiatrique",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Une prise en charge précoce, individualisée et pluridisciplinaire"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans ses recommandations de mars 2022, la Haute Autorité de santé (HAS) souligne l’importance d’intervenir précocement afin de réduire les conséquences de la maladie sur la vie de l’enfant et de sa famille."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La Haute Autorité de santé insiste également sur l’importance de ne pas rejeter ou délégitimer les vécus et les ressentis de l’enfant et de sa famille. Elle souligne que cette délégitimation retarde la mise en place d’une prise en charge optimale."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant assure la coordination du suivi et sollicite, selon les besoins, des spécialistes et d’autres professionnels de santé."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La HAS structure cet accompagnement autour de cinq axes :"
     }
    ]
   },
   {
    "type": "bulletList",
    "content": [
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "La définition d’objectifs personnalisés, adaptés aux capacités et aux besoins de l’enfant."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "L’adaptation des activités quotidiennes, des temps de repos, du sommeil et de l’alimentation."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Le soutien de l’enfant et de sa famille, avec un accompagnement psychologique si nécessaire."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "L’adaptation de la vie sociale et scolaire, notamment par la mise en place d’un projet d’accueil individualisé (PAI)."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Le recours à des traitements médicamenteux adaptés aux symptômes."
         }
        ]
       }
      ]
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les objectifs sont définis avec l’enfant et ses parents, puis adaptés progressivement au cours du suivi."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans les formes complexes, sévères ou prolongées, la HAS recommande un suivi multidisciplinaire ou hospitalier. Les fiches consacrées au COVID long de l’adulte peuvent également apporter des informations complémentaires selon les manifestations cliniques."
     }
    ]
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Le malaise post-effort, la rééducation et l’activité physique"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La Haute Autorité de santé identifie le malaise post-effort et l’intolérance à l’effort parmi les manifestations cliniques du COVID long pédiatrique."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans ses recommandations de mars 2022, elle préconise :"
     }
    ]
   },
   {
    "type": "bulletList",
    "content": [
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Une adaptation du rythme des activités et des périodes de repos."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Le respect des besoins de repos de l’enfant."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Le fractionnement des activités quotidiennes."
         }
        ]
       }
      ]
     },
     {
      "type": "listItem",
      "content": [
       {
        "type": "paragraph",
        "content": [
         {
          "type": "text",
          "text": "Une rééducation douce, respectant les capacités et les seuils de tolérance de l’enfant."
         }
        ]
       }
      ]
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La HAS précise que toute progression éventuelle doit tenir compte de l’état de santé de l’enfant, sans programme de progression imposé."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elle indique explicitement :"
     }
    ]
   },
   {
    "type": "blockquote",
    "content": [
     {
      "type": "paragraph",
      "content": [
       {
        "type": "text",
        "text": "« La rééducation ne doit pas déclencher d’exacerbation des symptômes post-effort. »"
       }
      ]
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "pp3-1",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "sous_titre": "Les insuffisances de la prise en charge du COVID long pédiatrique",
      "texte": "L’obtention d’un diagnostic de COVID long ne garantit pas pour autant l’accès à une prise en charge adaptée aux besoins de l’enfant.\n\nLes situations rapportées à notre association mettent en évidence des prises en charge encore insuffisamment coordonnées, une méconnaissance des spécificités de la maladie et des pratiques thérapeutiques parfois inadaptées.\n\nLe malaise post-effort, l’intolérance à l’effort et les différentes atteintes associées au COVID long ne sont pas toujours suffisamment pris en compte dans les modalités de prise en charge proposées.\n\nCertaines familles se retrouvent ainsi confrontées à des recommandations contradictoires, voire à des pratiques délétères susceptibles d’aggraver l’état de santé de leur enfant.\n\nNous alertons sur la gravité de ces situations, qui exposent les enfants à des risques d’aggravation de la maladie, de dégradation durable de leur état de santé et d’accentuation des situations de handicap.\n\nFace à ces insuffisances, les parents sont souvent amenés à rechercher eux-mêmes des informations, à sensibiliser les professionnels aux spécificités de la maladie et à assurer la coordination entre les différents intervenants.\n\nCette situation fait peser sur les familles une responsabilité qui devrait relever d’un parcours de soins structuré et coordonné.\n\nL’insuffisance de la prise en charge médicale et de l’accompagnement social et scolaire peut accentuer les situations de handicap, favoriser les ruptures de scolarité, renforcer l’isolement de l’enfant et contribuer à l’épuisement familial.\n\nCes situations ne peuvent être banalisées. Elles soulèvent des enjeux majeurs de protection de la santé, de respect des droits fondamentaux de l’enfant et d’égalité d’accès aux soins."
     }
    }
   },
   {
    "type": "set",
    "attrs": {
     "id": "pp3-2",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "vigilance",
      "titre": null,
      "sous_titre": "Le réentraînement à l’effort",
      "texte": "Nous alertons sur le caractère délétère du réentraînement à l’effort imposé dans la prise en charge du COVID long pédiatrique.\n\nL’absence de malaise post-effort identifié ne constitue pas une garantie d’innocuité de ces pratiques.\n\nLes programmes imposant une augmentation progressive de l’activité physique, sans tenir compte des atteintes et des seuils de tolérance de l’enfant, exposent celui-ci à une aggravation des symptômes et à une dégradation durable de son état de santé.\n\nL’intolérance à l’effort ne doit pas être systématiquement assimilée à un déconditionnement physique.\n\nNous rappelons que la protection de la santé de l’enfant, le respect de ses capacités et la prévention des aggravations doivent impérativement primer sur tout objectif de progression physique."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "pp3-g3",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "pp3-r4",
      "titre": "Mars 2022 – Symptômes prolongés à la suite d’une COVID-19 de l’enfant et de l’adolescent.",
      "lien": "https://www.has-sante.fr/upload/docs/application/pdf/2022-03/reco459_symptomes_prolonges_enfant_mel.pdf"
     }
    ]
   }
  ]
 }
]
DONNEES;

$arret = fn (string $raison) => exit("ARRÊT, rien n'a été modifié : {$raison}\n");
$pages = json_decode(PAGES, true, 512, JSON_THROW_ON_ERROR);
$bilan = [];
$avertissements = [];

// ─── Outils ───────────────────────────────────────────────────────────────────────────────────────────────────
$slugDe = fn (string $titre) => Str::slug(str_replace(["'", '’'], ' ', $titre), '-', 'fr');
$enfantsDe = function (array $branches, string $parent) use (&$enfantsDe): ?array {
    foreach ($branches as $b) {
        if (($b['entry'] ?? null) === $parent) {
            return $b['children'] ?? [];
        }
        if (($trouve = $enfantsDe($b['children'] ?? [], $parent)) !== null) {
            return $trouve;
        }
    }

    return null;
};
$avecEnfants = function (array $branches, string $parent, array $enfants) use (&$avecEnfants): array {
    foreach ($branches as $i => $b) {
        if (($b['entry'] ?? null) === $parent) {
            $branches[$i]['children'] = $enfants;
        } elseif (isset($b['children'])) {
            $branches[$i]['children'] = $avecEnfants($b['children'], $parent, $enfants);
        }
    }

    return $branches;
};
$ids = fn (array $branches) => array_column($branches, 'entry');
$parAdresse = fn (?string $parent, string $slug) => $parent === null ? null : collect($enfantsDe(Collection::find('pages')->structure()->in('default')->tree(), $parent) ?? [])
    ->map(fn ($b) => Entry::find($b['entry'] ?? ''))->filter()->first(fn ($e) => $e->slug() === $slug);

// ─── 1. Contrôles, sans rien écrire ───────────────────────────────────────────────────────────────────────────
$arbre = Collection::find('pages')->structure()->in('default');
$menu = Nav::find('main')?->in('default') ?? $arret('menu principal introuvable');
if (Entry::find(PARCOURS)?->uri() !== ANCIENNES_RUBRIQUES[0]) {
    $arret('page « Parcours de soins » introuvable à l’adresse '.ANCIENNES_RUBRIQUES[0]);
}
foreach (SOUS_RUBRIQUES as $id => $slug) {
    if (Entry::find($id)?->slug() !== $slug) {
        $arret("sous-rubrique « {$slug} » introuvable, ou adresse modifiée dans l'admin");
    }
}
$adulte = $parAdresse(PARCOURS, ADULTE['slug']);
$pediatrique = $parAdresse(PARCOURS, PEDIATRIQUE['slug']);
$attendus = array_keys(SOUS_RUBRIQUES);
$directs = $ids($enfantsDe($arbre->tree(), PARCOURS) ?? []);
$places = array_filter([$adulte?->id(), $pediatrique?->id()]);
$inconnues = array_diff($directs, $attendus, $places);
if ($inconnues) {
    $arret('page ajoutée sous « Parcours de soins » depuis le 22/12 (à ranger d’abord) : '.collect($inconnues)->map(fn ($id) => Entry::find($id)?->get('title') ?? $id)->implode(', '));
}
$aDeplacer = array_values(array_intersect($directs, $attendus));
$dejaPlacees = $adulte ? $ids($enfantsDe($arbre->tree(), $adulte->id()) ?? []) : [];
if (array_diff($attendus, $aDeplacer, $dejaPlacees)) {
    $arret('une des 13 sous-rubriques a été déplacée hors de « Parcours de soins »');
}

// Phrase de la définition : exactement une occurrence dans le fichier de la page.
$definition = Entry::find(DEFINITION) ?? $arret('page « Qu’est-ce que le COVID long pédiatrique ? » introuvable');
$fichierDefinition = $definition->path();
$texteDefinition = File::get($fichierDefinition);
$remplacer = substr_count($texteDefinition, PHRASE_AVANT) === 1;
if (! $remplacer) {
    if (str_contains($texteDefinition, PHRASE_APRES)) {
        $bilan[] = 'Définition pédiatrique : phrase déjà remplacée.';
    } else {
        $avertissements[] = 'Définition pédiatrique : phrase d’origine introuvable telle quelle (modifiée dans l’admin ?), non remplacée.';
    }
}

// Pages pédiatriques : absentes, ou présentes et laissées telles quelles.
$entreePediatrique = array_shift($pages);
$aCreer = array_values(array_filter($pages, fn ($p) => ! $parAdresse($pediatrique?->id(), $slugDe($p['titre']))));

$dansMenu = $enfantsDe($menu->tree(), PARCOURS) ?? $arret('« Parcours de soins » absente du menu principal');
$ajoutsMenu = array_diff($ids($dansMenu), $attendus, $places);
$menuAFaire = ! $adulte || ! $pediatrique || $aCreer !== [] || Nav::find('main')->maxDepth() < 3
    || array_intersect($ids($dansMenu), $attendus) !== [];

if ($adulte && $pediatrique && ! $aDeplacer && ! $aCreer && ! $remplacer && ! $menuAFaire) {
    exit(implode("\n", [...$bilan, ...$avertissements])."\nRien à faire : tout est déjà en place.\nTerminé.\n");
}

// ─── 2. Sauvegarde ────────────────────────────────────────────────────────────────────────────────────────────
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-parcours-de-soins-adulte-et-pediatrique');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    $arret("sauvegarde impossible dans {$sauvegarde}");
}
echo "Sauvegarde : {$sauvegarde}\n";

// ─── 3. Pages et arborescence ─────────────────────────────────────────────────────────────────────────────────
$creer = function (string $titre, string $slug, array $p = []) use (&$bilan) {
    $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug($slug)->published(true)
        ->data(['title' => $titre, 'show_articles' => false, 'afficher_sceau' => false] + ($p ? [
            'content' => $p['content'],
            'sources' => $p['sources'],
            'actualisation_mois' => ACTUALISATION[0],
            'actualisation_annee' => ACTUALISATION[1],
        ] : []));
    $page->save();
    $bilan[] = "Créée (publiée) : {$titre}";

    return $page;
};
$nouvelles = [];
$adulte ??= $nouvelles[] = $creer(ADULTE['titre'], ADULTE['slug']);
$pediatrique ??= $nouvelles[] = $creer(PEDIATRIQUE['titre'], PEDIATRIQUE['slug'], $entreePediatrique);
$creees = [];
foreach ($aCreer as $p) {
    $creees[] = $nouvelles[] = $creer($p['titre'], $slugDe($p['titre']), $p);
}

// Lu par Statamic, l'arbre reçoit à la racine toute page qui n'y figure pas encore : on l'en retire.
$idsNouvelles = array_map(fn ($e) => $e->id(), $nouvelles);
$racine = array_values(array_filter($arbre->tree(), fn ($b) => ! in_array($b['entry'] ?? null, $idsNouvelles, true)));
$branche = fn (string $id) => ['entry' => $id];
$enfantsAdulte = $enfantsDe($racine, $adulte->id()) ?? [];
$enfantsPediatrique = $enfantsDe($racine, $pediatrique->id()) ?? [];
$enfantsAdulte = [...$enfantsAdulte, ...array_values(array_filter($enfantsDe($racine, PARCOURS) ?? [], fn ($b) => in_array($b['entry'] ?? null, $attendus, true)))];
$enfantsPediatrique = [...$enfantsPediatrique, ...array_map(fn ($e) => $branche($e->id()), $creees)];
$arbre->tree($avecEnfants($racine, PARCOURS, [
    $branche($adulte->id()) + ['children' => $enfantsAdulte],
    $branche($pediatrique->id()) + ['children' => $enfantsPediatrique],
]))->save();
$bilan[] = count($aDeplacer).' sous-rubrique(s) rangée(s) sous « '.ADULTE['titre'].' ».';

// ─── 4. Redirections : les adresses d'avant, chacune directement vers la page (identifiant) ───────────────────
foreach ($aDeplacer as $id) {
    foreach (ANCIENNES_RUBRIQUES as $rubrique) {
        Redirections::noter($rubrique.'/'.SOUS_RUBRIQUES[$id], $id);
    }
}

// ─── 5. Menu principal : mêmes parties, mêmes pages, même ordre ───────────────────────────────────────────────
if ($menuAFaire) {
    // Une entrée déjà présente garde ses réglages (intitulé propre au menu, par exemple).
    $existantes = collect($dansMenu)->flatMap(fn ($b) => [$b, ...($b['children'] ?? [])])->keyBy('entry');
    $reprendre = fn (string $id) => collect($existantes->get($id) ?? $branche($id))->except('children')->all();
    $menu->tree($avecEnfants($menu->tree(), PARCOURS, [
        $reprendre($adulte->id()) + ['children' => array_map($reprendre, $ids($enfantsAdulte))],
        $reprendre($pediatrique->id()) + ['children' => array_map($reprendre, $ids($enfantsPediatrique))],
        ...array_values(array_filter($dansMenu, fn ($b) => ! isset($b['entry']) || in_array($b['entry'], $ajoutsMenu, true))),
    ]))->save();
    Nav::find('main')->maxDepth(3)->save();
    $bilan[] = 'Menu principal : deux parties sous « Parcours de soins », avec leurs pages.';
}

// ─── 6. Phrase de la définition pédiatrique ───────────────────────────────────────────────────────────────────
if ($remplacer) {
    File::put($fichierDefinition, str_replace(PHRASE_AVANT, PHRASE_APRES, $texteDefinition));
    $bilan[] = 'Définition pédiatrique : phrase remplacée.';
}

Artisan::call('statamic:stache:refresh');
Artisan::call('cache:clear');

// ─── 7. Contrôle ──────────────────────────────────────────────────────────────────────────────────────────────
foreach ([[$pediatrique, $entreePediatrique], ...array_map(null, $creees, $aCreer)] as [$e, $p]) {
    $e = Entry::find($e->id());
    if ($e->get('content') !== $p['content'] || $e->get('sources') !== $p['sources']) {
        $avertissements[] = 'Écart de texte (page déjà remplie dans l’admin ?) : '.$p['titre'];
    }
}
$adresses = array_map(fn ($id) => Entry::find($id)->uri(), [$adulte->id(), ...$attendus, $pediatrique->id(), ...$ids($enfantsPediatrique)]);

// État après passage (empreinte de chaque fichier), pour le retour arrière protégé.
$etat = [];
foreach (File::allFiles(base_path('content'), true) as $f) {
    $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
}
ksort($etat);
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo "\n".implode("\n", $bilan)."\n\nAdresses :\n".implode("\n", $adresses)."\n";
if ($avertissements) {
    echo "\nÀ VÉRIFIER :\n- ".implode("\n- ", $avertissements)."\n";
}
echo "\nTerminé.\n";
