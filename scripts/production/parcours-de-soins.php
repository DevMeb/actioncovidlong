<?php

// Usage (VPS, après déploiement) :
//   docker exec -i -u www-data -w /var/www/html acl_app php < /var/www/actioncovidlong/scripts/production/parcours-de-soins.php
// Script à usage unique (21/12/2026), textes de l'association reçus le 21/12/2026 (mot pour mot) :
//   1. « Parcours de soins » : introduction et sources de la page parente (seulement si elle est encore vide : son titre
//      et ses réglages, modifiés par Nora, ne sont pas touchés) ; 13 sous-rubriques publiées, dans l'ordre du fichier,
//      avec intertitres (sommaire), encadrés, liens utiles, fiches d'établissements, sources et actualisation
//      décembre 2026 ; les 13 sous-rubriques dans le menu principal, sous « Parcours de soins ».
//      Adresse de la rubrique : /parcours-de-soins-et-accompagnement devient /parcours-de-soins, avant la création des
//      sous-rubriques (l'ancienne adresse est notée dans content/redirections.yaml : redirection 301).
//   2. « Comprendre le COVID long » : sous-rubrique « Recherche et avancées scientifiques », vide, en brouillon, après
//      « COVID long pédiatrique » (et dans le menu, où elle n'apparaîtra qu'une fois publiée).
//
// Avant toute modification : copie de content/ dans storage/sauvegardes-scripts/ (volume acl_storage) ; après :
// empreinte des fichiers (etat-apres.json). Retour arrière : parcours-de-soins-retour.php.
// Relançable : une page déjà présente (même titre) n'est pas recréée ; une page déjà remplie (texte, chapô ou
// sources) n'est jamais modifiée ; le menu n'est complété que des entrées manquantes.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Nav;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const PARCOURS = 'ff88c3f2-57a2-41a3-82d1-888836fef17e';     // « Parcours de soins »
const COMPRENDRE = '9c490f84-40cd-4ad3-8621-6f87c6e16b06';   // « Comprendre le COVID long »
const PEDIATRIQUE = '71526627-b579-4c97-b8f5-831bd73b3941';  // « COVID long pédiatrique »
const ANCIEN_SLUG = 'parcours-de-soins-et-accompagnement';
const NOUVEAU_SLUG = 'parcours-de-soins';
const TITRE_RECHERCHE = 'Recherche et avancées scientifiques';
const ACTUALISATION = [12, 2026];                             // décembre 2026

// --- Données générées depuis parcours-de-soins.md (textes de l'association, mot pour mot) : page parente, puis les 13 sous-rubriques ---
const PAGES = <<<'DONNEES'
[
 {
  "titre": "Parcours de soins",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le caractère multisystémique du COVID long, la diversité de ses manifestations cliniques et leurs répercussions sur la vie quotidienne nécessitent une prise en charge médicale individualisée, pluridisciplinaire et coordonnée."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En France, la loi n° 2022-53 du 24 janvier 2022 prévoit la création d’une plateforme nationale de référencement et de prise en charge des personnes atteintes de COVID long, adultes comme enfants. À ce jour, cette plateforme n’a toujours pas été mise en œuvre."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Des recommandations nationales ont également été élaborées et des dispositifs territoriaux ont été prévus afin de faciliter le diagnostic, l’orientation, la prise en charge et le suivi des personnes atteintes de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cependant, les constats de terrain mettent en évidence un écart important entre les orientations définies au niveau national et leur mise en œuvre effective. L’offre de soins dédiée au COVID long demeure largement insuffisante, voire inexistante sur certains territoires."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "À travers cette rubrique, Action COVID Long – Les Oubliés du Covid souhaite informer et sensibiliser les malades, leurs proches, les professionnels de santé, les acteurs institutionnels et le grand public sur l’organisation des parcours de soins, faciliter l’identification des ressources existantes et mettre en lumière les réalités rencontrées sur le terrain."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’expérience des malades et les constats associatifs permettent également d’identifier les besoins insuffisamment couverts et les perspectives d’amélioration des parcours de soins."
     }
    ]
   }
  ],
  "sources": [
   {
    "id": "ps0-g1",
    "groupe": "Légifrance",
    "references": [
     {
      "id": "ps0-r2",
      "titre": "Loi n° 2022-53 du 24 janvier 2022",
      "lien": "https://www.legifrance.gouv.fr/eli/loi/2022/1/24/2022-53/jo/article_1"
     }
    ]
   },
   {
    "id": "ps0-g3",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps0-r4",
      "titre": "Parcours de soins de l’adulte avec des symptômes prolongés de la COVID-19, 2024",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   },
   {
    "id": "ps0-g5",
    "groupe": "Conseil d’État",
    "references": [
     {
      "id": "ps0-r6",
      "titre": "Décision du 1er juillet 2025",
      "lien": "https://www.conseil-etat.fr/fr/arianeweb/CE/decision/2025-07-01/498369"
     }
    ]
   }
  ]
 },
 {
  "titre": "L’accès aux soins des personnes atteintes de COVID long",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En avril 2024, la Haute Autorité de santé (HAS) a élaboré un guide relatif au parcours de soins des adultes présentant des symptômes prolongés de la COVID-19, publié le 2 mai 2024. Ce guide concerne les adultes et les adolescents à partir de 15 ans."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ce guide définit une organisation des soins à plusieurs niveaux, selon l’état de santé et les besoins de chaque malade."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cette organisation repose sur différents professionnels et dispositifs :"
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
          "text": "Les médecins généralistes et les professionnels de santé de proximité."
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
          "text": "Les médecins spécialistes."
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
          "text": "Les centres de compétence dédiés au COVID long."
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
          "text": "Les dispositifs d’appui à la coordination (DAC)."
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
          "text": "Les cellules de coordination post-COVID."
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
          "text": "Les équipes de rééducation et de réadaptation."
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
      "text": "Ces différents acteurs sont appelés à travailler ensemble afin de faciliter l’accès au diagnostic, aux examens médicaux, à une prise en charge adaptée et à un suivi régulier."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le parcours de soins doit tenir compte des symptômes, des atteintes identifiées, de la gravité de la maladie et de ses conséquences sur l’autonomie et la vie quotidienne."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps1-7",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "L’existence de recommandations nationales ne garantit pas leur application ni l’accès à des soins adaptés.\n\nLe manque de professionnels formés au COVID long, l’insuffisance des structures spécialisées et les difficultés de coordination entre les professionnels constituent des obstacles majeurs dans les parcours de soins.\n\nDe nombreux malades restent sans diagnostic, sans suivi médical adapté ou sans solution de prise en charge. Ils sont souvent amenés à multiplier les consultations et à rechercher eux-mêmes des professionnels connaissant la maladie.\n\nL’organisation des soins prévue par les recommandations nationales reste éloignée de la réalité vécue par de nombreux malades."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps1-g8",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps1-r9",
      "titre": "Parcours de soins de l’adulte avec des symptômes prolongés de la COVID-19, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   }
  ]
 },
 {
  "titre": "La plateforme nationale de référencement et de prise en charge du COVID long",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "La loi du 24 janvier 2022"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La loi n° 2022-53 du 24 janvier 2022 prévoit la création d’une plateforme nationale gratuite de référencement et de prise en charge des personnes atteintes de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cette plateforme doit permettre aux personnes souffrant ou ayant souffert de symptômes persistants à la suite d’une infection par le SARS-CoV-2 de se faire recenser, sur la base du volontariat."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La loi prévoit également :"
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
          "text": "L’organisation de la prise en charge des adultes et des enfants."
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
          "text": "Un suivi par le médecin traitant dans le cadre d’un protocole défini."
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
          "text": "Une orientation vers des unités de soins post-COVID pour les situations médicales plus lourdes."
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
          "text": "Le développement d’unités de soins post-COVID dans les établissements hospitaliers de proximité, avec les moyens humains et financiers nécessaires."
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
      "text": "Cette plateforme doit également contribuer au recensement des personnes atteintes de COVID long en France, à une meilleure connaissance du nombre de malades et au développement de la recherche sur la maladie."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Sa mise en œuvre nécessite la publication d’un décret en Conseil d’État, après avis de la Commission nationale de l’informatique et des libertés (CNIL)."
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
      "text": "La décision du Conseil d’État du 1er juillet 2025"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le 1er juillet 2025, le Conseil d’État a considéré que le retard pris dans la publication du décret d’application dépassait le délai raisonnable laissé au Gouvernement pour appliquer la loi."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il a annulé le refus implicite du Premier ministre de prendre ce décret et lui a ordonné de le prendre dans un délai de douze mois à compter de la notification de sa décision."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le Conseil d’État a également considéré que les dispositifs existants et les recommandations nationales ne répondaient pas à l’ensemble des objectifs fixés par la loi, notamment en matière de recensement, de surveillance et de recherche sur le COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Au 20 décembre 2026, aucune publication du décret d’application n’a été retrouvée dans les sources officielles consultées."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps2-10",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Près de cinq ans après la promulgation de la loi du 24 janvier 2022, les malades restent dans l’attente de sa mise en œuvre effective.\n\nMalgré la décision du Conseil d’État du 1er juillet 2025 et l’injonction faite au Gouvernement de publier le décret d’application, les dispositions prévues par cette loi ne sont toujours pas mises en œuvre.\n\nL’absence de la plateforme nationale prive les personnes atteintes de COVID long d’un dispositif prévu par la loi pour faciliter leur recensement, leur orientation et leur prise en charge.\n\nElle constitue également un obstacle à une meilleure connaissance du nombre de personnes concernées, de leurs besoins et de leurs parcours de soins.\n\nL’existence d’un cadre législatif ne peut constituer une réponse suffisante tant que les dispositions qu’il prévoit ne se traduisent pas par des mesures concrètes pour les malades."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps2-g11",
    "groupe": "Sources officielles",
    "references": [
     {
      "id": "ps2-r12",
      "titre": "Légifrance – Loi n° 2022-53 du 24 janvier 2022.",
      "lien": "https://www.legifrance.gouv.fr/eli/loi/2022/1/24/2022-53/jo/article_1"
     },
     {
      "id": "ps2-r13",
      "titre": "Conseil d’État – Décision n° 498369 du 1er juillet 2025.",
      "lien": "https://www.conseil-etat.fr/fr/arianeweb/CE/decision/2025-07-01/498369"
     },
     {
      "id": "ps2-r14",
      "titre": "Sénat – Contrôle de l’application de la loi.",
      "lien": "https://www.senat.fr/application-des-lois/ppl21-229.html"
     }
    ]
   }
  ]
 },
 {
  "titre": "À qui s’adresser ?",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant constitue, selon les recommandations nationales, le premier interlocuteur dans le parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il peut procéder à une première évaluation des symptômes, prescrire des examens médicaux, proposer une prise en charge, assurer le suivi médical et orienter le malade vers des consultations spécialisées."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le diagnostic de COVID long peut être établi par un médecin généraliste ou par un médecin spécialiste."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant assure également un suivi dans la durée, permettant de réévaluer l’état de santé du malade, l’évolution de la maladie et ses besoins en matière de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le médecin traitant joue également un rôle dans la coordination des soins et dans certaines démarches liées aux conséquences de la maladie, notamment les demandes d’affection de longue durée (ALD), les arrêts de travail et les démarches de reconnaissance du handicap."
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
      "text": "Les médecins spécialistes"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En fonction des symptômes et des atteintes présentées, le recours à un ou plusieurs médecins spécialistes peut être nécessaire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ces professionnels peuvent contribuer à établir le diagnostic de COVID long, approfondir les examens médicaux, identifier les atteintes associées à la maladie et proposer une prise en charge relevant de leur spécialité."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les consultations en médecine interne et en infectiologie peuvent notamment permettre une évaluation globale de l’état de santé du malade, selon l’expertise du professionnel consulté."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps3-15",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "La connaissance du COVID long et les possibilités de prise en charge restent variables selon les professionnels de santé.\n\nCertains malades, bien qu’ayant un médecin traitant, rencontrent des difficultés pour obtenir un diagnostic, accéder aux examens médicaux nécessaires ou être orientés vers des consultations spécialisées.\n\nÀ ces difficultés s’ajoutent le manque de professionnels formés à la maladie, les délais de consultation et l’insuffisance de coordination entre les différents spécialistes.\n\nLa multiplication des consultations ne garantit pas pour autant une prise en charge globale et coordonnée de la maladie."
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "En l’absence de médecin traitant ou en cas de difficultés d’accès aux soins"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les personnes rencontrant des difficultés pour accéder aux soins peuvent se tourner vers différents interlocuteurs :"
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
          "text": "Les centres de santé."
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
          "text": "Les maisons de santé pluriprofessionnelles."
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
          "text": "Les communautés professionnelles territoriales de santé (CPTS)."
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
          "text": "La mission accompagnement santé (MAS) de l’Assurance maladie."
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
          "text": "Les dispositifs d’appui à la coordination (DAC)."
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
          "text": "Les cellules de coordination post-COVID, lorsqu’elles sont encore présentes sur le territoire."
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
          "text": "Les associations et les réseaux de malades."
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
      "text": "Ces différents interlocuteurs peuvent, selon leurs missions et les ressources disponibles localement, faciliter l’accès à l’information, l’orientation vers des professionnels de santé et l’organisation du parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les personnes rencontrant des difficultés pour trouver un médecin traitant peuvent également solliciter leur caisse d’Assurance maladie, depuis la messagerie de leur compte ameli, par téléphone au 36 46 ou directement à l’accueil de leur caisse."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps3-16",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "L’absence de médecin traitant constitue un obstacle supplémentaire dans le parcours de soins des personnes atteintes de COVID long.\n\nElle complique l’accès aux examens médicaux, aux consultations spécialisées, au suivi médical et à certaines démarches liées à la maladie.\n\nSi des dispositifs existent pour faciliter l’accès aux soins, ils restent dépendants de la disponibilité des professionnels de santé sur le territoire.\n\nLes difficultés d’accès à un médecin traitant viennent ainsi s’ajouter aux difficultés d’accès à des professionnels connaissant le COVID long."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps3-g17",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps3-r18",
      "titre": "Guide du parcours de soins, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   },
   {
    "id": "ps3-g19",
    "groupe": "Assurance maladie",
    "references": [
     {
      "id": "ps3-r20",
      "titre": "COVID long : diagnostic et prise en charge.",
      "lien": "https://www.ameli.fr/medecin/sante-prevention/pathologies/covid-long-quel-diagnostic-et-prise-en-charge"
     },
     {
      "id": "ps3-r21",
      "titre": "COVID long : comment se faire aider ?",
      "lien": "https://www.ameli.fr/assure/sante/themes/covid-19/covid-long-ou-symptomes-prolonges-du-covid-19/covid-long-aide"
     },
     {
      "id": "ps3-r22",
      "titre": "Mission accompagnement santé.",
      "lien": "https://www.ameli.fr/assure/droits-demarches/difficultes-acces-droits-soins/mission-accompagnement-sante"
     }
    ]
   }
  ]
 },
 {
  "titre": "Le diagnostic et les examens médicaux",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "L’établissement du diagnostic"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le diagnostic du COVID long repose principalement sur une évaluation clinique approfondie, prenant en compte :"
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
          "text": "L’histoire médicale du malade."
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
          "text": "Les antécédents d’infection par le SARS-CoV-2."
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
          "text": "L’apparition, la persistance et l’évolution des symptômes."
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
          "text": "Les différentes atteintes de l’organisme."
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
          "text": "Les répercussions de la maladie sur l’autonomie et la vie quotidienne."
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
      "text": "L’absence de test positif lors de l’infection initiale ne constitue pas un motif suffisant pour écarter un diagnostic de COVID long. Une infection probable peut également être prise en compte dans l’établissement du diagnostic."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "À ce jour, il n’existe pas de test diagnostique spécifique validé permettant, à lui seul, de confirmer ou d’exclure un COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le diagnostic peut être établi par un médecin généraliste ou par un médecin spécialiste. La complexité et le caractère multisystémique de la maladie peuvent nécessiter plusieurs avis médicaux."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La documentation du diagnostic, des symptômes et des atteintes liés à la maladie, des résultats des examens et de l’évolution de l’état de santé dans le dossier médical contribue à assurer la continuité des soins, la coordination entre les professionnels de santé et le suivi du malade."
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
      "text": "Le rôle des examens médicaux"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les examens médicaux occupent une place importante dans l’évaluation et la prise en charge du COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Différents examens biologiques, d’imagerie médicale et examens spécialisés peuvent permettre de mettre en évidence certaines atteintes de l’organisme."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ils contribuent notamment à :"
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
          "text": "Identifier les atteintes organiques."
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
          "text": "Évaluer leur nature et leur gravité."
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
          "text": "Rechercher d’éventuelles complications."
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
          "text": "Identifier les pathologies associées."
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
          "text": "Rechercher d’autres causes médicales susceptibles d’expliquer certains symptômes."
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
          "text": "Orienter la prise en charge et le suivi médical."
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
      "text": "La présence d’une autre pathologie n’exclut pas nécessairement l’existence d’un COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les examens doivent être adaptés aux manifestations de la maladie et à la situation médicale de chaque malade."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La persistance des symptômes, l’apparition de nouveaux symptômes ou l’aggravation de l’état de santé doivent être prises en compte dans le suivi médical et peuvent nécessiter des examens complémentaires."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps4-23",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "vigilance",
      "titre": null,
      "texte": "L’absence d’anomalies détectées lors des examens réalisés ne signifie pas l’absence de maladie.\n\nDes résultats d’examens dans les normes ne permettent pas, à eux seuls, d’exclure un COVID long.\n\nLes résultats doivent être interprétés au regard de l’ensemble des manifestations cliniques, de l’histoire médicale du malade et des connaissances scientifiques actualisées."
     }
    }
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps4-24",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Les difficultés d’accès aux examens spécialisés et le manque de professionnels formés aux différentes atteintes du COVID long retardent le diagnostic et la prise en charge médicale.\n\nLes examens médicaux couramment réalisés ne permettent pas toujours de mettre en évidence l’ensemble des atteintes liées à la maladie.\n\nLe recours aux examens spécialisés, lorsqu’ils sont médicalement indiqués, reste insuffisant, tout comme l’intégration des avancées scientifiques dans les pratiques médicales, au regard des situations rapportées par les malades.\n\nDes malades rapportent également des situations dans lesquelles des résultats d’examens dans les normes conduisent à l’interruption des investigations médicales, à une remise en question de leurs symptômes ou à leur attribution à une origine psychologique.\n\nL’absence d’anomalies détectées ne doit pas conduire à nier la réalité de la maladie ni à attribuer, sans fondement médical suffisant, les symptômes à une origine psychologique."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps4-g25",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps4-r26",
      "titre": "Diagnostic et prise en charge des symptômes prolongés de la COVID-19",
      "lien": "https://www.has-sante.fr/jcms/p_3237041/fr"
     }
    ]
   },
   {
    "id": "ps4-g27",
    "groupe": "Assurance maladie",
    "references": [
     {
      "id": "ps4-r28",
      "titre": "COVID long : diagnostic et prise en charge",
      "lien": "https://www.ameli.fr/medecin/sante-prevention/pathologies/covid-long-quel-diagnostic-et-prise-en-charge"
     }
    ]
   }
  ]
 },
 {
  "titre": "Les dispositifs d’accès aux soins et de coordination",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Les dispositifs d’appui à la coordination (DAC)"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les dispositifs d’appui à la coordination (DAC) accompagnent les personnes dont la situation de santé nécessite l’intervention de plusieurs professionnels ou présente des difficultés particulières."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ils peuvent intervenir quels que soient l’âge, la maladie ou la situation de handicap de la personne."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leurs principales missions sont :"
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
          "text": "Informer sur les ressources médicales, sociales et médico-sociales disponibles sur le territoire."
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
          "text": "Évaluer les besoins de la personne."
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
          "text": "Faciliter l’orientation vers les professionnels et les structures de soins."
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
          "text": "Favoriser la coordination entre les différents intervenants."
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
          "text": "Accompagner les parcours de soins complexes."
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
          "text": "Faciliter l’organisation des soins et des aides à domicile."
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
      "text": "Les DAC peuvent être sollicités par les professionnels de santé, mais également directement par les malades et leurs proches."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leur intervention ne se substitue pas au suivi médical ni à une prise en charge spécialisée."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Pour identifier et contacter le DAC de leur territoire, les malades et leurs proches peuvent consulter la cartographie nationale des DAC ou le site de leur agence régionale de santé (ARS)."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps5-31",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": "Sources et liens utiles :",
      "liens": [
       {
        "id": "ps5-l29",
        "titre": "Ministère de la Santé – Tout comprendre des dispositifs d’appui à la coordination.",
        "lien": "https://sante.gouv.fr/systeme-de-sante/structures-de-soins/les-dispositifs-d-appui-a-la-coordination-dac/article/tout-comprendre-des-dispositifs-d-appui-a-la-coordination"
       },
       {
        "id": "ps5-l30",
        "titre": "Cartographie nationale des DAC.",
        "lien": "https://sante.gouv.fr/la-cartographie-des-dac"
       }
      ]
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Les communautés professionnelles territoriales de santé (CPTS)"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les communautés professionnelles territoriales de santé (CPTS) regroupent des professionnels de santé exerçant sur un même territoire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elles ont notamment pour missions de faciliter l’accès aux soins, d’accompagner la recherche d’un médecin traitant, de favoriser la coordination entre les professionnels de santé et de développer des actions de prévention."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les personnes rencontrant des difficultés d’accès aux soins peuvent se renseigner auprès de la CPTS couvrant leur lieu de résidence."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les CPTS ne sont toutefois pas des structures spécialisées dans la prise en charge du COVID long. Leurs possibilités d’orientation dépendent notamment des ressources médicales disponibles sur leur territoire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Pour identifier la CPTS de leur territoire, les malades et leurs proches peuvent consulter la cartographie des CPTS."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps5-33",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": "Lien utile :",
      "liens": [
       {
        "id": "ps5-l32",
        "titre": "Assurance maladie – Cartographie des CPTS.",
        "lien": "https://rezonecpts.ameli.fr/cartoCpts.html"
       }
      ]
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Les cellules de coordination post-COVID"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Des cellules de coordination post-COVID ont été créées pour faciliter l’organisation du parcours de soins des personnes atteintes de COVID long dont l’état de santé nécessite l’intervention de plusieurs professionnels."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elles sont principalement rattachées aux dispositifs d’appui à la coordination (DAC)."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leurs missions consistent notamment à :"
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
          "text": "Identifier les besoins du malade."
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
          "text": "Faciliter l’accès aux examens et aux consultations spécialisées."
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
          "text": "Orienter vers les professionnels et les structures de soins."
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
          "text": "Coordonner les différentes interventions."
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
          "text": "Favoriser les échanges entre les professionnels de santé."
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
          "text": "Réduire l’errance diagnostique et thérapeutique."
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
          "text": "Assurer un suivi de l’accompagnement et prévenir les ruptures dans le parcours de soins."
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
      "text": "Ces cellules peuvent être sollicitées par les professionnels de santé, les malades et leurs proches, lorsqu’elles sont encore opérationnelles sur leur territoire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Pour connaître les possibilités d’accompagnement, il est possible de contacter le DAC de son territoire et de se renseigner auprès de l’agence régionale de santé (ARS)."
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
      "text": "La mission accompagnement santé de l’Assurance maladie (MAS)"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En cas de difficultés d’accès aux droits et aux soins, la mission accompagnement santé de l’Assurance maladie peut également être sollicitée."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ce dispositif propose un accompagnement individuel dans les démarches et l’orientation vers les ressources existantes."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il ne dispose toutefois pas d’une mission spécifique de prise en charge du COVID long."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps5-35",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": "Lien utile :",
      "liens": [
       {
        "id": "ps5-l34",
        "titre": "Assurance maladie – Mission accompagnement santé.",
        "lien": "https://www.ameli.fr/assure/droits-demarches/difficultes-acces-droits-soins/mission-accompagnement-sante"
       }
      ]
     }
    }
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps5-36",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "La multiplicité des dispositifs d’accès aux soins et de coordination ne garantit pas l’accès à une prise en charge adaptée au COVID long.\n\nLe fonctionnement, les moyens et les possibilités d’accompagnement de ces dispositifs restent variables selon les territoires.\n\nCertains dispositifs spécifiquement consacrés au COVID long, notamment des cellules de coordination post-COVID, ne sont aujourd’hui plus en activité.\n\nMalgré les missions qui leur sont confiées, les possibilités d’orientation de ces dispositifs restent dépendantes de la présence de professionnels formés au COVID long et de structures de soins adaptées.\n\nÀ ces difficultés s’ajoutent des délais d’attente parfois particulièrement longs pour obtenir un rendez-vous, retardant davantage la prise en charge médicale des malades.\n\nLes malades peuvent ainsi être orientés successivement vers différents interlocuteurs, sans pour autant obtenir de réponse concrète à leurs besoins médicaux.\n\nOrienter un malade vers un dispositif ne signifie pas nécessairement lui permettre d’accéder aux soins dont il a besoin.\n\nLa coordination des soins ne peut, à elle seule, pallier l’insuffisance de l’offre de soins."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps5-g37",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps5-r38",
      "titre": "Guide du parcours de soins, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   },
   {
    "id": "ps5-g39",
    "groupe": "Assurance maladie",
    "references": [
     {
      "id": "ps5-r40",
      "titre": "COVID long : diagnostic et prise en charge.",
      "lien": "https://www.ameli.fr/medecin/sante-prevention/pathologies/covid-long-quel-diagnostic-et-prise-en-charge"
     }
    ]
   }
  ]
 },
 {
  "titre": "Les centres de compétence et les structures de soins spécialisées",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Les centres de compétence COVID long"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans son guide de parcours de soins publié en mai 2024, la Haute Autorité de santé (HAS) préconise le recours à des centres de compétence COVID long lorsque la situation médicale du malade nécessite une expertise spécialisée ou lorsque les soins proposés à proximité ne permettent pas de répondre à ses besoins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ces centres doivent réunir des professionnels de différentes spécialités, formés aux particularités du COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leurs principales missions sont :"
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
          "text": "Réaliser une évaluation globale de l’état de santé du malade."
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
          "text": "Approfondir les examens médicaux et rechercher les atteintes associées à la maladie."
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
          "text": "Mobiliser les compétences de différents spécialistes."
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
          "text": "Élaborer un plan de soins personnalisé en concertation avec le malade."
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
          "text": "Assurer un suivi médical et favoriser la coordination des soins."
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
          "text": "Contribuer à l’amélioration des connaissances sur la maladie."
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
      "text": "Selon les recommandations de la HAS, ces centres peuvent être organisés au sein d’un même établissement ou sous la forme d’un réseau de professionnels coordonnés sur un territoire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les centres de compétence COVID long correspondent à une organisation des soins préconisée par la Haute Autorité de santé. Leur existence effective et leur accessibilité doivent être distinguées des recommandations nationales."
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
      "text": "Les consultations et les structures de soins spécialisées"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En complément des centres de compétence préconisés par la HAS, différentes structures peuvent intervenir dans le parcours de soins des personnes atteintes de COVID long :"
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
          "text": "Les consultations hospitalières dédiées au COVID long."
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
          "text": "Les services de médecine interne et de maladies infectieuses."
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
          "text": "Les consultations médicales spécialisées."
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
          "text": "Les hôpitaux de jour (HDJ), permettant notamment de regrouper plusieurs évaluations et examens médicaux."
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
          "text": "Les services de soins médicaux et de réadaptation (SMR)."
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
          "text": "Les équipes mobiles pouvant intervenir au domicile des malades."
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
      "text": "Les missions, les compétences, les modalités d’accès et les possibilités de prise en charge diffèrent selon les structures."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il convient de se renseigner auprès des services concernés afin de connaître les soins proposés et les conditions d’admission."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Selon les structures, l’accès à une consultation ou à une prise en charge spécialisée peut nécessiter un courrier d’orientation du médecin traitant ou d’un médecin spécialiste."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps6-41",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "En France, l’offre de soins spécialisée dans la prise en charge du COVID long demeure largement insuffisante au regard des besoins des malades.\n\nLes disparités territoriales et les délais d’attente particulièrement longs pour accéder aux consultations spécialisées accentuent les difficultés rencontrées dans les parcours de soins.\n\nCertains malades sont contraints de parcourir de longues distances pour accéder à une consultation spécialisée.\n\nÀ ces difficultés s’ajoutent la diversité des pratiques médicales, des connaissances sur la maladie et des prises en charge proposées au sein des différentes structures.\n\nL’existence d’une consultation ou d’une structure dédiée au COVID long ne garantit pas une expertise dans l’ensemble des atteintes liées à la maladie.\n\nDe nombreux malades sont ainsi amenés à multiplier les consultations auprès de différents spécialistes et établissements, sans pour autant bénéficier d’une prise en charge globale et coordonnée.\n\nL’accès à une structure spécialisée dans le COVID long ne garantit pas, à lui seul, une prise en charge médicale adaptée à l’ensemble des atteintes de la maladie."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps6-g42",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps6-r43",
      "titre": "Guide du parcours de soins du COVID long, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   }
  ]
 },
 {
  "titre": "Une prise en charge personnalisée et pluridisciplinaire",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le COVID long est une maladie multisystémique dont les manifestations peuvent toucher différents organes et systèmes de l’organisme."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prise en charge doit être individualisée et adaptée aux symptômes, aux atteintes identifiées, aux pathologies associées et à l’état de santé de chaque malade."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elle peut nécessiter l’intervention de professionnels issus de différentes spécialités médicales et paramédicales."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’objectif est de soulager les symptômes, de prendre en charge les atteintes identifiées, de prévenir les aggravations et de préserver autant que possible l’autonomie et la qualité de vie des malades."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cependant, en l’absence de traitement curatif spécifique du COVID long, les traitements symptomatiques proposés ne sont pas efficaces chez tous les malades. Certains restent confrontés à des symptômes persistants et invalidants malgré les soins apportés."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La coordination entre les différents professionnels est essentielle pour permettre une prise en charge globale de la maladie et assurer la continuité du suivi médical."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prise en charge doit également tenir compte de l’évolution de la maladie, de l’expérience du malade, de ses besoins et de ses capacités. Elle doit être régulièrement réévaluée et adaptée à son état de santé."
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
      "text": "Les professionnels pouvant intervenir dans la prise en charge"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Selon les symptômes et les atteintes identifiées, différents professionnels de santé peuvent intervenir dans le parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prise en charge peut notamment mobiliser des compétences en médecine interne, infectiologie, cardiologie, neurologie, pneumologie, gastro-entérologie, endocrinologie, rhumatologie, allergologie, médecine de la douleur, etc."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Des professionnels paramédicaux, tels que les kinésithérapeutes, les ergothérapeutes et les orthophonistes, peuvent également intervenir en fonction des besoins du malade."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cette prise en charge doit être construite en concertation avec le patient, dans le respect de son état de santé, de ses capacités et de son expérience de la maladie."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les différents professionnels intervenant dans le parcours de soins doivent être sensibilisés et formés aux spécificités du COVID long, afin de proposer des soins adaptés et de prévenir les risques d’aggravation de l’état de santé."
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
      "text": "Les traitements et la prise en charge médicamenteuse"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "À ce jour, en France, il n’existe aucun traitement curatif spécifique validé permettant de guérir le COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prise en charge médicamenteuse repose principalement sur :"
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
          "text": "Les traitements symptomatiques."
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
          "text": "Le traitement des atteintes de l’organisme identifiées lors des examens médicaux, lorsqu’un traitement est possible."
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
          "text": "La prise en charge des complications et des pathologies associées."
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
      "text": "Les traitements prescrits doivent être adaptés à l’état de santé de chaque malade, en tenant compte des différentes manifestations de la maladie, des contre-indications, des effets indésirables et des interactions médicamenteuses."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leur efficacité et leur tolérance doivent faire l’objet d’une évaluation médicale régulière."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "En France et à l’international, des travaux de recherche sont menés afin de mieux comprendre les mécanismes du COVID long et d’identifier de nouvelles cibles thérapeutiques."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Des essais cliniques médicamenteux sont également menés afin d’évaluer de nouvelles pistes thérapeutiques et de développer des traitements spécifiques du COVID long."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps7-44",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Plusieurs années après l’apparition du COVID long, les malades restent dans l’attente de traitements spécifiques capables d’agir sur les mécanismes de la maladie.\n\nLes traitements actuellement proposés ne permettent pas toujours de soulager suffisamment les symptômes ni de répondre à l’ensemble des atteintes liées à la maladie.\n\nDe nombreux malades restent ainsi confrontés à des douleurs persistantes, à une souffrance intense, à un épuisement profond, à une perte d’autonomie et à des situations de handicap, malgré les prises en charge proposées.\n\nLe traitement des symptômes ne doit pas être confondu avec le traitement de la maladie elle-même.\n\nL’absence de traitement curatif ne doit pas conduire à une absence de prise en charge médicale."
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "La rééducation, la réadaptation et l’activité physique adaptée (APA)"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La rééducation et la réadaptation peuvent être proposées dans le cadre du parcours de soins, lorsqu’elles sont médicalement indiquées."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’activité physique adaptée (APA) consiste à proposer une activité physique tenant compte de l’état de santé et des capacités de la personne."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ces interventions doivent tenir compte des particularités du COVID long, des différentes atteintes de l’organisme et des risques d’aggravation de l’état de santé."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le malaise post-effort (MPE) se caractérise par une aggravation des symptômes ou l’apparition de nouveaux symptômes à la suite d’un effort physique, cognitif ou émotionnel, même minime. Cette aggravation peut survenir immédiatement ou de manière retardée et persister plusieurs jours, voire plusieurs semaines."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Il ne s’agit pas d’une simple fatigue après un effort. Des activités ordinaires de la vie quotidienne peuvent suffire à déclencher un malaise post-effort."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’indication, les modalités et les objectifs de ces prises en charge doivent être définis à partir d’une évaluation médicale individualisée."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps7-45",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "vigilance",
      "titre": "POINT DE VIGILANCE – RÉENTRAÎNEMENT À L’EFFORT",
      "texte": "Le réentraînement à l’effort ne constitue pas une réponse thérapeutique adaptée à l’ensemble des personnes atteintes de COVID long.\n\nS’il peut être bénéfique pour certains malades, il peut également être délétère pour d’autres et entraîner une aggravation importante et durable de leur état de santé.\n\nL’intolérance à l’effort liée au COVID long ne doit pas être systématiquement attribuée à un déconditionnement physique ou à un manque d’activité.\n\nLa présence de malaises post-effort, les différentes atteintes de l’organisme et les éventuelles contre-indications médicales doivent être prises en compte.\n\nL’absence de malaises post-effort ne suffit pas à justifier la mise en place d’un programme de réentraînement à l’effort.\n\nUne évaluation médicale préalable, le respect des seuils de tolérance individuels et la prise en compte de la parole du malade sont indispensables.\n\nEn présence de malaises post-effort, toute augmentation systématique et prédéfinie de l’activité physique doit être évitée.\n\nToute aggravation de l’état de santé liée aux séances doit conduire à une réévaluation médicale du programme."
     }
    }
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps7-46",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Les témoignages de malades relayés au sein des réseaux associatifs font état de prises en charge inadaptées dans le cadre de programmes de réentraînement à l’effort.\n\nDes patients rapportent une intensification de leurs symptômes, l’apparition de nouveaux symptômes, une perte d’autonomie ainsi qu’une dégradation parfois importante et durable de leur état de santé.\n\nCertains malades rapportent également une insuffisance des investigations médicales préalables et une absence de prise en compte des aggravations signalées au cours des séances.\n\nLes bénéfices observés chez certains malades ne doivent pas conduire à minimiser les conséquences délétères constatées chez d’autres.\n\nCes retours d’expérience constituent des signaux d’alerte qui doivent être entendus, documentés et pris en compte dans l’élaboration et l’évaluation des protocoles de soins.\n\nNotre association alerte sur les risques liés aux pratiques inadaptées et rappelle l’importance de la prise en compte de la parole des malades.\n\nUne prise en charge destinée à améliorer l’état de santé des malades ne doit pas contribuer à sa dégradation."
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "La prise en charge des formes sévères et très sévères"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le COVID long peut entraîner une perte importante d’autonomie, allant jusqu’à une situation de dépendance dans les actes essentiels de la vie quotidienne."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Certaines personnes atteintes de formes sévères ou très sévères de la maladie ne sont plus en capacité de se déplacer, de quitter leur domicile ou de se rendre à des consultations médicales. Certaines sont contraintes de rester alitées."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Leur état de santé nécessite une adaptation du parcours de soins et des conditions de prise en charge."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Selon les besoins du malade, différentes possibilités peuvent être envisagées :"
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
          "text": "Les consultations médicales à domicile."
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
          "text": "Les téléconsultations, lorsque celles-ci sont adaptées."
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
          "text": "L’intervention d’équipes mobiles."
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
          "text": "La coordination des soins à domicile."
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
          "text": "L’adaptation des conditions et de la durée des consultations et des examens médicaux."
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
          "text": "La mise en place d’aides humaines et techniques."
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
      "text": "La Haute Autorité de santé prévoit notamment la possibilité d’interventions à domicile et recommande une coordination renforcée pour les malades présentant une forme sévère et ne pouvant accéder à une prise en charge en hôpital de jour."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps7-47",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Les personnes présentant les formes les plus invalidantes du COVID long sont également celles qui peuvent rencontrer les plus grandes difficultés pour accéder aux soins.\n\nSi les recommandations nationales prévoient des possibilités de prise en charge à domicile, leur mise en œuvre reste largement insuffisante au regard des besoins des malades.\n\nL’écart entre les recommandations et la réalité du terrain laisse de nombreux malades et leurs proches livrés à eux-mêmes, sans accompagnement médical adapté à la gravité de leur état de santé.\n\nLes malades qui ne peuvent plus quitter leur domicile ou qui sont contraints de rester alités sont particulièrement exposés à une invisibilisation de leur situation et de leurs besoins médicaux.\n\nFace au manque de médecins formés au COVID long et à l’éloignement géographique des consultations spécialisées, certains malades sont contraints de recourir à la téléconsultation pour bénéficier d’un suivi médical. Cette solution permet de maintenir un accès aux soins, mais ne répond pas à l’ensemble de leurs besoins médicaux.\n\nFace à l’insuffisance des dispositifs de soins et d’accompagnement, les proches aidants sont souvent amenés à pallier ces manques, au risque de leur propre épuisement.\n\nL’insuffisance des dispositifs de soins à domicile accentue les situations d’isolement, de perte d’autonomie et de rupture de soins.\n\nLa gravité de la maladie ne devrait jamais constituer un obstacle à l’accès aux soins."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps7-g48",
    "groupe": "Les traitements et la prise en charge médicamenteuse",
    "references": [
     {
      "id": "ps7-r49",
      "titre": "Assurance maladie – COVID long chez l’adulte : symptômes et traitements.",
      "lien": "https://www.ameli.fr/assure/sante/themes/covid-19/covid-long-ou-symptomes-prolonges-du-covid-19/covid-long-symptomes-prolonges-covid-19"
     },
     {
      "id": "ps7-r50",
      "titre": "ANRS MIE – Action coordonnée COVID long (AC54).",
      "lien": "https://anrs.fr/recherche/groupes-animation-scientifique/ac-covid-long-ac54/"
     }
    ]
   },
   {
    "id": "ps7-g51",
    "groupe": "La rééducation, la réadaptation et l’activité physique adaptée (APA)",
    "references": [
     {
      "id": "ps7-r52",
      "titre": "HAS – Diagnostic et prise en charge des symptômes prolongés de la COVID-19.",
      "lien": "https://www.has-sante.fr/jcms/p_3237041/fr/"
     },
     {
      "id": "ps7-r53",
      "titre": "HAS – Guide du parcours de soins, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     },
     {
      "id": "ps7-r54",
      "titre": "OMS – Recommandations relatives à la prise en charge clinique de la COVID-19.",
      "lien": "https://www.who.int/publications/i/item/b09467"
     }
    ]
   },
   {
    "id": "ps7-g55",
    "groupe": "La prise en charge des formes sévères et très sévères",
    "references": [
     {
      "id": "ps7-r56",
      "titre": "HAS – Guide du parcours de soins du COVID long, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     },
     {
      "id": "ps7-r57",
      "titre": "OMS – Affection post-COVID-19.",
      "lien": "https://www.who.int/fr/news-room/fact-sheets/detail/post-covid-19-condition-%28long-covid%29"
     }
    ]
   }
  ]
 },
 {
  "titre": "Les dispositifs complémentaires d’accompagnement",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "L’éducation thérapeutique du patient (ETP)"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’éducation thérapeutique du patient (ETP) est une démarche d’accompagnement proposée aux personnes vivant avec une maladie chronique."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elle vise à leur apporter des connaissances et des outils leur permettant de mieux comprendre leur maladie, de prévenir certaines complications et d’adapter leur quotidien à leur état de santé."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans le cadre du COVID long, la Haute Autorité de santé préconise des programmes pouvant aborder différentes thématiques :"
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
          "text": "La compréhension de la maladie et de ses symptômes."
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
          "text": "La gestion de l’énergie."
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
          "text": "La prévention des aggravations."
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
          "text": "L’adaptation des activités quotidiennes."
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
          "text": "Le partage des connaissances et des expériences entre malades."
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
      "text": "Ces programmes peuvent prendre la forme d’ateliers individuels ou collectifs, animés par des professionnels formés et, dans certains cas, des patients partenaires."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La participation à ces programmes relève du libre choix du malade."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Conformément à l’article L. 1161-1 du Code de la santé publique, l’éducation thérapeutique ne peut être imposée au malade ni conditionner le taux de remboursement de ses soins et de ses médicaments."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps8-58",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "vigilance",
      "titre": null,
      "texte": "L’éducation thérapeutique constitue un accompagnement complémentaire et ne se substitue pas à une prise en charge médicale adaptée.\n\nLes contenus proposés doivent tenir compte des connaissances scientifiques actualisées, des spécificités du COVID long et des risques d’aggravation.\n\nLes programmes doivent être adaptés aux besoins, aux capacités et aux seuils de tolérance de chaque malade.\n\nL’éducation thérapeutique ne doit pas conduire à banaliser les symptômes, la souffrance ou les situations de handicap vécues par les malades.\n\nApprendre à vivre avec la maladie ne doit pas conduire à renoncer à la recherche de solutions thérapeutiques.\n\nL’accompagnement vers l’autonomie ne doit pas non plus conduire à faire porter aux malades la responsabilité de leur prise en charge médicale ou de l’évolution de leur état de santé."
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "La pair-aidance et la reconnaissance du savoir expérientiel"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La pair-aidance repose sur l’entraide entre personnes partageant une expérience commune de la maladie."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Dans le cadre du COVID long, elle constitue une démarche complémentaire d’accompagnement qui contribue à l’information des malades, au développement de leurs connaissances sur la maladie, à leur orientation dans le système de santé et au soutien dans leur parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Elle peut s’exercer de manière informelle, au sein des réseaux de malades et des associations, ou dans un cadre organisé au sein des structures de soins et d’accompagnement."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Issue des mouvements d’entraide et de solidarité entre personnes concernées, la pair-aidance s’est progressivement développée en France, notamment sous l’impulsion du monde associatif."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "À partir des années 2000, le renforcement des droits et de la participation des usagers du système de santé a contribué à une reconnaissance progressive de cette démarche au sein des secteurs sanitaire, social et médico-social."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La pair-aidance s’appuie sur le savoir expérientiel, c’est-à-dire l’ensemble des connaissances et des compétences acquises et développées à travers l’expérience vécue de la maladie."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Fondée sur la reconnaissance mutuelle, la réciprocité et le partage, elle contribue également à rompre l’isolement et à créer un espace d’écoute et de compréhension."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le partage de ce savoir permet aux malades de mieux comprendre leur maladie et de renforcer leur pouvoir d’agir dans leur parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le savoir expérientiel constitue une véritable ressource, complémentaire aux savoirs médicaux, scientifiques et professionnels."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Au-delà de la pair-aidance, la reconnaissance de cette expertise permet également aux malades de contribuer à la formation des professionnels de santé, à l’amélioration des pratiques, à la construction des parcours de soins et à l’évolution des dispositifs d’accompagnement."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les malades ne sont ainsi pas uniquement destinataires des soins et de l’accompagnement, mais également acteurs à part entière de leur évolution."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La pair-aidance peut également faire partie des missions du patient expert ou du patient partenaire. Elle ne se substitue toutefois pas à une prise en charge médicale."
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
      "text": "Le patient expert et le patient partenaire"
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le patient expert dispose de connaissances et de compétences développées à travers son expérience de la maladie. Cette expertise peut également être enrichie par des formations spécifiques."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le patient partenaire mobilise ce savoir expérientiel dans une démarche de collaboration avec les professionnels de santé."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cette collaboration peut prendre différentes formes :"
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
          "text": "L’accompagnement et l’information des malades."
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
          "text": "La participation aux programmes d’éducation thérapeutique."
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
          "text": "La formation et la sensibilisation des professionnels de santé."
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
          "text": "La contribution à l’élaboration et à l’évaluation des parcours de soins."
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
          "text": "La participation aux travaux de recherche."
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
          "text": "L’amélioration de la qualité des soins et des pratiques professionnelles."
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
      "text": "Dans le cadre du COVID long, cette expertise constitue une ressource importante pour mieux comprendre les manifestations de la maladie, ses répercussions sur la vie quotidienne et les difficultés rencontrées dans les parcours de soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La complémentarité des savoirs médicaux, scientifiques et expérientiels contribue à une meilleure prise en compte des réalités vécues par les malades."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps8-59",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "La reconnaissance institutionnelle du savoir expérientiel constitue une avancée. Toutefois, les modalités de participation des malades soulèvent également la question de la représentativité et de la diversité des expériences prises en compte.\n\nLa reconnaissance du savoir expérientiel ne doit pas se limiter aux malades ayant suivi une formation spécifique ou bénéficiant d’une reconnaissance institutionnelle. L’expérience vécue de la maladie constitue également une source de connaissances et d’expertise.\n\nLa participation de patients sélectionnés pour contribuer aux travaux institutionnels ne garantit pas, à elle seule, la prise en compte de l’ensemble des réalités vécues par les malades.\n\nLa parole des malades ne doit pas se limiter à celle des personnes désignées pour les représenter.\n\nLa diversité des parcours, des formes de la maladie, des expériences de soins et des points de vue doit être entendue, y compris lorsque ceux-ci questionnent les recommandations institutionnelles ou les pratiques existantes.\n\nLa reconnaissance du savoir expérientiel suppose une véritable ouverture à la pluralité de la parole des malades."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps8-g60",
    "groupe": "L’éducation thérapeutique du patient (ETP)",
    "references": [
     {
      "id": "ps8-r61",
      "titre": "HAS – Guide du parcours de soins du COVID long.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     },
     {
      "id": "ps8-r62",
      "titre": "Code de la santé publique – Article L. 1161-1.",
      "lien": "https://www.legifrance.gouv.fr/codes/article_lc/LEGIARTI000045630195"
     }
    ]
   },
   {
    "id": "ps8-g63",
    "groupe": "La pair-aidance et la reconnaissance du savoir expérientiel",
    "references": [
     {
      "id": "ps8-r64",
      "titre": "HAS – La pair-aidance dans les organisations sanitaires, sociales et médico-sociales, janvier 2025.",
      "lien": "https://www.has-sante.fr/jcms/p_3578946/fr/la-pair-aidance-dans-les-organisations-sanitaires-sociales-et-medico-sociales-note-de-cadrage"
     }
    ]
   },
   {
    "id": "ps8-g65",
    "groupe": "Le patient expert et le patient partenaire",
    "references": [
     {
      "id": "ps8-r66",
      "titre": "HAS – Partenariat en santé et patients partenaires.",
      "lien": "https://www.has-sante.fr/jcms/p_4121582/fr/partenariat-en-sante-et-patients-partenaires"
     }
    ]
   }
  ]
 },
 {
  "titre": "La prévention au sein des parcours de soins",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La prévention des infections et des réinfections par le SARS-CoV-2 doit faire partie intégrante du parcours de soins des personnes atteintes de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les consultations médicales, les salles d’attente, les examens médicaux, les hospitalisations et les séances de rééducation constituent des situations d’exposition possible au virus."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La protection des malades, des professionnels de santé et des accompagnants repose notamment sur :"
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
          "text": "Le port de masques offrant une protection adaptée, notamment les masques FFP2."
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
          "text": "L’aération et la ventilation des espaces intérieurs."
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
          "text": "L’amélioration de la qualité de l’air dans les lieux de soins."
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
          "text": "La prévention de la transmission du virus entre patients, professionnels de santé et visiteurs."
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
          "text": "L’adaptation des conditions d’accueil et de consultation aux besoins des malades."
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
      "text": "La prévention du risque infectieux fait partie intégrante de la qualité et de la sécurité des soins. Elle relève d’une responsabilité individuelle mais également collective et institutionnelle."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps9-67",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "En France, malgré les recommandations nationales, les mesures de prévention des infections respiratoires demeurent insuffisantes dans de nombreux lieux de soins, au regard des situations rapportées par les malades.\n\nDes professionnels de santé ne portent pas de masque, y compris lors de la prise en charge de personnes atteintes de COVID long ou d’autres maladies chroniques.\n\nLes malades sont alors amenés à demander eux-mêmes aux professionnels de santé de porter un masque. Certains rapportent également des refus ou une minimisation des risques liés aux réinfections.\n\nCette insuffisance des mesures de protection expose les malades à un risque de réinfection et d’aggravation de leur état de santé, dans des lieux pourtant destinés à les soigner.\n\nElle constitue également un obstacle à l’accès aux soins, conduisant certains malades à reporter des examens, à annuler des consultations ou à renoncer à des soins.\n\nLa prévention du risque infectieux relève de la responsabilité des professionnels et des établissements de santé. Elle ne doit pas reposer uniquement sur les malades.\n\nLes malades ne devraient pas avoir à choisir entre accéder aux soins et protéger leur santé."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps9-g68",
    "groupe": "Société française d’hygiène hospitalière",
    "references": [
     {
      "id": "ps9-r69",
      "titre": "Guide de prévention de la transmission par voie respiratoire, 2024.",
      "lien": "https://www.sf2h.net/publications/guide-de-prevention-de-la-transmission-par-voie-respiratoire.html"
     }
    ]
   },
   {
    "id": "ps9-g70",
    "groupe": "Ministère de la Santé",
    "references": [
     {
      "id": "ps9-r71",
      "titre": "DGS-Urgent.",
      "lien": "https://sante.gouv.fr/professionnels/article/dgs-urgent"
     }
    ]
   },
   {
    "id": "ps9-g72",
    "groupe": "Organisation mondiale de la santé (OMS)",
    "references": [
     {
      "id": "ps9-r73",
      "titre": "Affection post-COVID-19.",
      "lien": "https://www.who.int/fr/news-room/fact-sheets/detail/post-covid-19-condition-%28long-covid%29"
     }
    ]
   }
  ]
 },
 {
  "titre": "L’errance médicale et les difficultés d’accès aux soins",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Malgré les avancées de la recherche et les recommandations nationales, l’accès à un diagnostic et à une prise en charge médicale adaptée reste difficile en France pour de nombreuses personnes atteintes de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "L’errance médicale ne se limite pas aux difficultés rencontrées pour obtenir un diagnostic. Elle peut se poursuivre après sa reconnaissance, lorsque les malades ne bénéficient pas d’un suivi médical adapté ou de réponses aux différentes manifestations de la maladie."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Plusieurs obstacles peuvent être rencontrés au cours du parcours de soins :"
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
          "text": "La méconnaissance du COVID long et de ses mécanismes."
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
          "text": "Le manque de professionnels de santé formés à la maladie."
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
          "text": "La remise en question des symptômes rapportés par les malades."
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
          "text": "L’interprétation de certains symptômes comme étant d’origine psychologique, sans évaluation médicale suffisante."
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
          "text": "Les difficultés d’accès aux examens médicaux et aux consultations spécialisées."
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
          "text": "L’insuffisance des structures de soins dédiées."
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
          "text": "Le manque de coordination entre les professionnels de santé."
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
          "text": "L’éloignement géographique des structures spécialisées."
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
          "text": "Les obstacles financiers et les difficultés de déplacement."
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
      "text": "Ces difficultés peuvent conduire à des retards de diagnostic et de prise en charge, à des ruptures dans le suivi médical, voire à un renoncement aux soins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les conséquences de cette errance peuvent être importantes, tant sur l’état de santé et l’autonomie des malades que sur leur vie familiale, sociale, professionnelle et financière."
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps10-74",
     "enabled": true,
     "values": {
      "type": "encadre_acl",
      "genre": "constat",
      "titre": null,
      "texte": "Au-delà de la maladie elle-même, les personnes atteintes de COVID long doivent souvent faire face à un parcours de soins particulièrement éprouvant.\n\nLa recherche de professionnels connaissant la maladie, la multiplication des consultations, les déplacements, les démarches administratives et la nécessité de faire reconnaître la réalité de leurs symptômes mobilisent une énergie dont les malades disposent parfois très peu.\n\nCertains finissent par renoncer aux soins, non par absence de besoins, mais par épuisement, par manque de moyens ou faute de réponses adaptées.\n\nÀ la charge de la maladie s’ajoute ainsi celle d’un parcours de soins que les malades sont souvent contraints de construire eux-mêmes.\n\nCes situations mettent en évidence les insuffisances de l’organisation actuelle des soins et leurs conséquences sur la santé et la qualité de vie des malades."
     }
    }
   }
  ],
  "sources": [
   {
    "id": "ps10-g75",
    "groupe": "Haute Autorité de santé (HAS)",
    "references": [
     {
      "id": "ps10-r76",
      "titre": "Guide du parcours de soins du COVID long, 2024.",
      "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
     }
    ]
   },
   {
    "id": "ps10-g77",
    "groupe": "Assurance maladie",
    "references": [
     {
      "id": "ps10-r78",
      "titre": "COVID long : diagnostic et prise en charge.",
      "lien": "https://www.ameli.fr/medecin/sante-prevention/pathologies/covid-long-quel-diagnostic-et-prise-en-charge"
     }
    ]
   }
  ]
 },
 {
  "titre": "Le rôle des réseaux de malades et des associations",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Malgré les recommandations nationales et les dispositifs mis en place, les personnes atteintes de COVID long rencontrent encore des difficultés pour trouver des réponses adaptées à leurs besoins."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Face à ces difficultés, de nombreux malades sont amenés à construire eux-mêmes leur parcours de soins, en s’appuyant notamment sur les réseaux de patients, les collectifs et les associations."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Le partage d’expériences et d’informations permet d’identifier des professionnels sensibilisés au COVID long, de mieux connaître les ressources existantes et de faciliter l’orientation vers les structures de soins et d’accompagnement."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ces réseaux de solidarité et d’entraide constituent une ressource essentielle pour les malades et leurs proches."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "La place qu’occupent aujourd’hui ces réseaux dans les parcours de soins témoigne aussi des insuffisances des dispositifs existants et des besoins auxquels ils ne répondent pas encore."
     }
    ]
   }
  ],
  "sources": []
 },
 {
  "titre": "Les ressources et liens utiles",
  "content": [
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Haute Autorité de santé (HAS)"
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps12-81",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": null,
      "liens": [
       {
        "id": "ps12-l79",
        "titre": "Guide du parcours de soins du COVID long.",
        "lien": "https://www.has-sante.fr/jcms/p_3507843/fr/"
       },
       {
        "id": "ps12-l80",
        "titre": "Diagnostic et prise en charge des symptômes prolongés de la COVID-19.",
        "lien": "https://www.has-sante.fr/jcms/p_3237041/fr/"
       }
      ]
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Assurance maladie"
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps12-85",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": null,
      "liens": [
       {
        "id": "ps12-l82",
        "titre": "COVID long chez l’adulte : symptômes et traitements.",
        "lien": "https://www.ameli.fr/assure/sante/themes/covid-19/covid-long-ou-symptomes-prolonges-du-covid-19/covid-long-symptomes-prolonges-covid-19"
       },
       {
        "id": "ps12-l83",
        "titre": "COVID long : comment se faire aider ?",
        "lien": "https://www.ameli.fr/assure/sante/themes/covid-19/covid-long-ou-symptomes-prolonges-du-covid-19/covid-long-aide"
       },
       {
        "id": "ps12-l84",
        "titre": "Mission accompagnement santé.",
        "lien": "https://www.ameli.fr/assure/droits-demarches/difficultes-acces-droits-soins/mission-accompagnement-sante"
       }
      ]
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Dispositifs territoriaux"
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps12-88",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": null,
      "liens": [
       {
        "id": "ps12-l86",
        "titre": "Cartographie nationale des DAC.",
        "lien": "https://sante.gouv.fr/la-cartographie-des-dac"
       },
       {
        "id": "ps12-l87",
        "titre": "Cartographie des CPTS.",
        "lien": "https://rezonecpts.ameli.fr/cartoCpts.html"
       }
      ]
     }
    }
   },
   {
    "type": "heading",
    "attrs": {
     "level": 2
    },
    "content": [
     {
      "type": "text",
      "text": "Organisation mondiale de la santé (OMS)"
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps12-91",
     "enabled": true,
     "values": {
      "type": "liens_utiles",
      "intitule": null,
      "liens": [
       {
        "id": "ps12-l89",
        "titre": "Affection post-COVID-19.",
        "lien": "https://www.who.int/fr/news-room/fact-sheets/detail/post-covid-19-condition-%28long-covid%29"
       },
       {
        "id": "ps12-l90",
        "titre": "Recommandations relatives à la prise en charge clinique de la COVID-19.",
        "lien": "https://www.who.int/publications/i/item/b09467"
       }
      ]
     }
    }
   }
  ],
  "sources": []
 },
 {
  "titre": "Les ressources de soins par territoire",
  "content": [
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Implantée dans le Val-de-Marne, Action COVID Long – Les Oubliés du Covid souhaite informer les malades et leurs proches sur les ressources de soins existantes sur le territoire."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Cette rubrique a pour objectif de répertorier les établissements de santé, les consultations médicales, les dispositifs d’orientation, de coordination et d’accompagnement, ainsi que les contacts utiles dans le parcours de soins des personnes atteintes de COVID long."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Les informations présentées concernent les ressources identifiées à ce jour par notre association."
     }
    ]
   },
   {
    "type": "paragraph",
    "content": [
     {
      "type": "text",
      "text": "Ce recensement, non exhaustif, sera enrichi et actualisé progressivement, en fonction des informations recueillies."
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
      "text": "Val-de-Marne (94)"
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
      "text": "Les établissements et consultations médicales"
     }
    ]
   },
   {
    "type": "set",
    "attrs": {
     "id": "ps13-94",
     "enabled": true,
     "values": {
      "type": "etablissements",
      "etablissements": [
       {
        "id": "ps13-e92",
        "nom": "Hôpital de Saint-Maurice",
        "service": "Dispositif COVID long",
        "adresse": "14, rue du Val-d’Osne\n94410 Saint-Maurice",
        "telephone": null,
        "site": "https://hpevm.fr/covid-long/5/138/198",
        "precisions": null
       },
       {
        "id": "ps13-e93",
        "nom": "Centre municipal de santé Maurice-Ténine",
        "service": null,
        "adresse": "15, rue Marcel-et-Georgette-Sembat\n94500 Champigny-sur-Marne",
        "telephone": null,
        "site": "https://www.champignysurmarne.fr/vivre-champigny/sante/centres-municipaux-de-sante",
        "precisions": null
       }
      ]
     }
    }
   }
  ],
  "sources": []
 }
]
DONNEES;

$pages = json_decode(PAGES, true, 512, JSON_THROW_ON_ERROR);
$parente = array_shift($pages);
$bilan = [];
$avertissements = [];

// ─── 0. Sauvegarde ────────────────────────────────────────────────────────────────────────────────────────────
$sauvegarde = storage_path('sauvegardes-scripts/'.now()->format('Y-m-d-His-u').'-parcours-de-soins');
if (File::exists($sauvegarde) || ! File::copyDirectory(base_path('content'), $sauvegarde.'/content')) {
    exit("ARRÊT, rien n'a été modifié : sauvegarde impossible dans {$sauvegarde}\n");
}
echo "Sauvegarde : {$sauvegarde}\n";

// ─── Outils ───────────────────────────────────────────────────────────────────────────────────────────────────
$normaliser = fn (?string $t) => Str::lower(trim(str_replace('’', "'", (string) $t)));
$remplie = fn ($e) => filled($e->get('content')) || filled($e->get('intro')) || filled($e->get('sources'));
$donnees = fn (array $p) => array_filter([
    'content' => $p['content'],
    'sources' => $p['sources'] ?: null,
    'actualisation_mois' => ACTUALISATION[0],
    'actualisation_annee' => ACTUALISATION[1],
], fn ($v) => $v !== null);
$enfants = fn (string $parent) => collect(Entry::find($parent)?->page()?->pages()->all() ?? [])
    ->map(fn ($p) => $p->entry())->filter()->keyBy(fn ($e) => $normaliser($e->get('title')));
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
// Crée (ou remplit, si elle existe vide) une sous-page ; retourne l'entrée créée, ou null.
$preparer = function (string $parent, string $titre, bool $publiee, array $data) use ($enfants, $normaliser, $remplie, &$bilan, &$avertissements) {
    $existante = $enfants($parent)->get($normaliser($titre));
    if ($existante) {
        if ($data === [] || $remplie($existante)) {
            $bilan[] = "Déjà présente, non modifiée : {$titre}";
        } else {
            $existante->merge($data)->published($publiee)->save();
            $bilan[] = 'Remplie (page existante vide) : '.$titre;
        }

        return null;
    }
    $slug = Str::slug(str_replace(["'", '’'], ' ', $titre), '-', 'fr');
    if (Entry::query()->where('collection', 'pages')->where('slug', $slug)->first()) {
        $avertissements[] = "Adresse « {$slug} » déjà prise : « {$titre} » n'a pas été créée.";

        return null;
    }
    $page = Entry::make()->collection('pages')->blueprint('page')->locale('default')->slug($slug)->published($publiee)
        ->data(['title' => $titre, 'show_articles' => false, 'afficher_sceau' => false] + $data);
    $page->save();

    return $page;
};

$arbre = Collection::find('pages')->structure()->in('default');
$nouvelles = [];

// ─── 1. Page parente « Parcours de soins » ────────────────────────────────────────────────────────────────────
$parcours = Entry::find(PARCOURS);
if (! $parcours || ! Entry::find(COMPRENDRE)) {
    exit("ARRÊT, rien n'a été modifié : page « Parcours de soins » ou « Comprendre le COVID long » introuvable\n");
}
if ($remplie($parcours)) {
    $bilan[] = 'Page parente « '.$parcours->get('title').' » déjà remplie, non modifiée.';
} else {
    $parcours->merge($donnees($parente))->save();
    $bilan[] = 'Page parente « '.$parcours->get('title').' » : introduction et sources ajoutées (titre et réglages inchangés).';
}

// Adresse de la rubrique, avant la création des sous-rubriques. Le changement de slug note l'ancienne adresse (et
// celles d'éventuelles sous-pages) dans les redirections (App\Content\NoterAnciennesAdresses).
$parcours = Entry::find(PARCOURS);
if ($parcours->slug() === NOUVEAU_SLUG) {
    $bilan[] = 'Adresse de la rubrique : déjà /'.NOUVEAU_SLUG.'.';
} elseif ($parcours->slug() !== ANCIEN_SLUG) {
    $avertissements[] = 'Adresse de la rubrique modifiée entre-temps (« '.$parcours->slug().' ») : non changée.';
} elseif (Entry::query()->where('collection', 'pages')->where('slug', NOUVEAU_SLUG)->first()) {
    $avertissements[] = 'Adresse « '.NOUVEAU_SLUG.' » déjà prise par une autre page : adresse de la rubrique non changée.';
} else {
    $parcours->slug(NOUVEAU_SLUG)->save();
    $bilan[] = 'Adresse de la rubrique : /'.ANCIEN_SLUG.' → '.Entry::find(PARCOURS)->url().' (ancienne adresse redirigée).';
}

// ─── 2. Les 13 sous-rubriques ─────────────────────────────────────────────────────────────────────────────────
$ordre = [];
foreach ($pages as $p) {
    if ($page = $preparer(PARCOURS, $p['titre'], true, $donnees($p))) {
        $arbre->appendTo(PARCOURS, $page);
        $nouvelles[] = $page->id();
    }
    $ordre[] = $page?->id() ?? $enfants(PARCOURS)->get($normaliser($p['titre']))?->id();
}
$arbre->tree($modifierEnfants($arbre->tree(), PARCOURS, fn (array $c) => collect($c)
    ->sortBy(fn ($b, $i) => ($r = array_search($b['entry'] ?? null, $ordre, true)) === false ? 100 + $i : $r)
    ->values()->all()));

// ─── 3. « Recherche et avancées scientifiques », après « COVID long pédiatrique » ────────────────────────────
$recherche = $preparer(COMPRENDRE, TITRE_RECHERCHE, false, []);
if ($recherche) {
    // Lu par Statamic, l'arbre reçoit à la racine toute page qui n'y figure pas encore : on l'en retire.
    $racine = array_values(array_filter($arbre->tree(), fn ($b) => ($b['entry'] ?? null) !== $recherche->id()));
    $arbre->tree($modifierEnfants($racine, COMPRENDRE, function (array $c) use ($recherche) {
        $position = collect($c)->search(fn ($b) => ($b['entry'] ?? null) === PEDIATRIQUE);
        array_splice($c, $position === false ? count($c) : $position + 1, 0, [['entry' => $recherche->id()]]);

        return $c;
    }));
    $nouvelles[] = $recherche->id();
}
$arbre->save();
$idRecherche = $recherche?->id() ?? $enfants(COMPRENDRE)->get($normaliser(TITRE_RECHERCHE))?->id();

foreach ($nouvelles as $id) {
    $e = Entry::find($id);
    $bilan[] = 'Créée ('.($e->published() ? 'publiée' : 'brouillon').') : '.$e->get('title').' → '.$e->uri();
}

// ─── 4. Menu principal ────────────────────────────────────────────────────────────────────────────────────────
$menu = Nav::find('main')?->in('default');
if (! $menu) {
    $avertissements[] = 'Menu principal introuvable : sous-rubriques non ajoutées au menu.';
} else {
    $dansLeMenu = fn (array $branches) => collect($branches)->flatMap(fn ($b) => [$b['entry'] ?? null, ...collect($b['children'] ?? [])->pluck('entry')])->filter()->all();
    $presents = $dansLeMenu($menu->tree());
    $ajouts = 0;
    $menuArbre = $modifierEnfants($menu->tree(), PARCOURS, function (array $c) use ($ordre, $presents, &$ajouts) {
        foreach (array_filter($ordre) as $id) {
            if (! in_array($id, $presents, true)) {
                $c[] = ['entry' => $id];
                $ajouts++;
            }
        }

        return $c;
    });
    if ($idRecherche && ! in_array($idRecherche, $presents, true)) {
        $menuArbre = $modifierEnfants($menuArbre, COMPRENDRE, function (array $c) use ($idRecherche) {
            $position = collect($c)->search(fn ($b) => ($b['entry'] ?? null) === PEDIATRIQUE);
            array_splice($c, $position === false ? count($c) : $position + 1, 0, [['entry' => $idRecherche]]);

            return $c;
        });
        $ajouts++;
    }
    if ($ajouts) {
        $menu->tree($menuArbre)->save();
    }
    $bilan[] = "Menu principal : {$ajouts} entrée(s) ajoutée(s).";
}

// ─── 5. Contrôle : contenu enregistré identique au texte de l'association ─────────────────────────────────────
$verifier = function ($e, array $p) use (&$bilan) {
    $ok = $e && $e->get('content') === $p['content'] && ($e->get('sources') ?? []) === $p['sources'];
    $bilan[] = ($ok ? 'Texte identique au fichier : ' : 'ÉCART de texte (page déjà remplie dans l’admin ?) : ').$p['titre'];
};
$verifier(Entry::find(PARCOURS), $parente);
foreach ($pages as $p) {
    $verifier($enfants(PARCOURS)->get($normaliser($p['titre'])), $p);
}

// État après passage (empreinte de chaque fichier), pour le retour arrière protégé.
$etat = [];
foreach (File::allFiles(base_path('content'), true) as $f) {
    $etat[Str::after($f->getPathname(), base_path().'/')] = hash_file('sha256', $f->getPathname());
}
ksort($etat);
File::put($sauvegarde.'/etat-apres.json', json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

echo "\n".implode("\n", $bilan)."\n";
if ($avertissements) {
    echo "\nÀ VÉRIFIER :\n- ".implode("\n- ", $avertissements)."\n";
}
echo "\nTerminé.\n";
