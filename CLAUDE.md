# CLAUDE.md — Site Action Covid Long

Site associatif pour **Action Covid Long – Les Oubliés du Covid (ACL)**. Le cahier des charges complet est dans `SPEC.md` : le lire avant toute tâche.

## Stack (non négociable)

- Laravel + **Statamic Solo** (gratuit, flat-file, 1 admin)
- Templates **Blade**, Tailwind CSS, **Alpine.js** uniquement
- **Pas** de Vue, Inertia, SSR Node, ni de fonctionnalité Statamic Pro
- Aucune ressource externe côté visiteur (polices auto-hébergées, pas de CDN, pas de traqueurs)

## Règles

- **Textes de la cliente** (annexes de `SPEC.md`) : intégrés **mot pour mot**. Ne jamais reformuler ; proposer des intertitres seulement, en le signalant.
- **Intitulés du menu complets**, jamais raccourcis.
- **Pas de bouton Adhérer / Don.**
- Tout texte visible doit être **modifiable dans l'admin** (blueprints, globals, navigation). Pas de texte en dur dans les templates, sauf micro-libellés d'interface.
- Admin entièrement **en français**, avec `instructions` sur chaque champ utile.
- **Accessibilité WCAG AA** : vérifier les contrastes des couleurs (utiliser les variantes foncées pour le texte), focus visible, navigation clavier, alt obligatoires.
- Mobile first, base 18 px, lisibilité prioritaire (public souffrant de fatigue / brouillard cérébral).
- Ne jamais écraser `content/` ni les assets de production lors d'un déploiement.

## Assets fournis

Logo : **le logo d'origine de l'association** (lettres ACL + bombe « Les Oubliés »), retenu par Nora le 11/12/2026 à la place du sceau au ruban. Fichiers et règles d'usage : **`LOGO.md`**.

- `resources/brand/logo-acl-fond-sombre.svg` — logo sur pastille blanche : en-tête (à côté du nom en texte, en blanc depuis le 11/12/2026) et pied de page, tous deux sur fond noir
- `resources/brand/logo-acl.svg` — logo complet avec slogan : page « L'association » (sur pastille blanche) et 404, via `<x-logo-complet>` qui passe à `logo-acl-sans-slogan.svg` sur les écrans étroits (slogan illisible sous ~300 px)
- `resources/brand/logo-acl-icone.svg` — lettres ACL + bombe seules (petits formats) ; `logo-acl.png` — PNG 1024 px, logo des données structurées
- `resources/brand/og-image.png` — image de partage par défaut ; `resources/brand/favicon/` — favicons fournis
- `resources/brand/logo-escargot.png` — illustration escargot « Le COVID loooong » (accueil, 404)
- `resources/brand/mosaique-actions.png` — mosaïque photos N&B des mobilisations

`npm run images` copie favicons, image de partage et logo PNG dans `public/`, et génère les WebP de repli (`public/images/`).

## Production

En ligne sur **https://actioncovidlong.fr** depuis le 09/12/2026 (domaine au nom de l'association), **non indexé** (`SITE_INDEXABLE=false`) jusqu'à l'annonce publique, après la recette. Mails envoyés par `noreply@actioncovidlong.fr`. L'adresse provisoire covidlong.devmeb.com est coupée. Le contenu édité en production vit dans des volumes Docker : ne plus pousser de modifications de `content/` une fois le site en ligne. Commandes dans le container toujours avec `-u www-data`. Un seul compte admin (Statamic Solo) ; « Mot de passe oublié » coupé (`SITE_REINITIALISATION_MOT_DE_PASSE=false` : lien masqué, adresses en 404) tant que la réinitialisation n'a pas été testée avec Nora ; mot de passe perdu : `php artisan admin:mot-de-passe` dans le container (`docs/technique.md` §4). Détails : `docs/technique.md`.

## Design

Maquette retenue par l'association (09/12/2026) : **proposition B « Militant affirmé »** du canevas « Maquettes – Site Action Covid Long » (https://claude.ai/artifact/F6JXNY8gLwSiGuDFJDtBCo), aux couleurs de sa charte (`SPEC.md` §5.1). En-tête, pied de page et bandeaux sur fond nuit, capitales pour les boutons et les titres courts ; le menu et le texte courant restent en minuscules (navigation du 10/12/2026 : intitulés complets sur deux lignes au plus, barre qui réapparaît quand on remonte, à faire valider par l'association). Le logo garde ses propres couleurs (`LOGO.md`).

## Avancement

Suivre le phasage du §12 de `SPEC.md` et cocher ici au fur et à mesure :

- [x] 1. Installation
- [x] 2. Design system (maquette B validée et charte de l'association : couleurs aux contrastes mesurés, typographie, composants, en-tête et pied de page sombres, menu responsive)
- [x] 3. Modèle de contenu
- [x] 4. Templates : accueil, pages de rubrique (liste filtrable par type, 12 par page), article, actualités et ressources, contact, pages légales, plan du site, 404 et 429
  - [x] Formulaire de contact complet (§4.8) : pot de miel, limite de débit, case RGPD, notification e-mail, confirmation accessible
- [ ] 5. Contenu initial
  - [x] Logo d'origine (ACL + bombe, 11/12/2026, à la place du sceau au ruban) dans l'en-tête et le pied de page, favicons et image de partage fournis (`npm run images`)
  - [x] Pages légales mot pour mot (`PAGES_LEGALES.md`) ; infos de l'association dans les globals, placeholders `[…]` à compléter
  - [x] Accueil (annexe A) et page « L'association » (annexes B et C) mot pour mot
  - [x] 3 articles « [Démonstration] » (`content/collections/articles/*demonstration-*`) — **à supprimer avant la mise en ligne**
  - [ ] Textes des autres rubriques, premiers articles, photos HD (en attente de la cliente)
- [x] 6. SEO / accessibilité / performance
  - [x] SEO technique (§9) : titres et descriptions avec valeurs par défaut, Open Graph / Twitter, JSON-LD (NGO, Article, BreadcrumbList), `sitemap.xml`, `robots.txt`, flux RSS `/feed` — module `app/Seo/`
  - [x] Audit local (`scripts/audit/`, résultats dans `docs/technique.md` §8) : performance 99-100, accessibilité 100, SEO 100, axe-core sans violation, zoom 200 % et clavier OK
  - [x] Audit en production (08/12/2026, covidlong.devmeb.com) : performance, accessibilité et bonnes pratiques à 100 ; SEO 69 dû au seul noindex de l'adresse provisoire
- [x] 7. Déploiement VPS + sauvegardes + docs
  - [x] `docs/guide-administration.md` (§10) : publier un article, ajouter un PDF, modifier le texte d'une rubrique
  - [x] Fichiers de déploiement (Dockerfile, compose, `deploy.sh`, proxy, CI/CD) : contenu en volumes Docker, `site:verifier` avant mise en ligne, smoke test vert (déploiement, contenu conservé, SMTP, sauvegarde et restauration)
  - [x] Sauvegarde nocturne `deploy/backup-actioncovidlong.sh` (30 jours) + copie sur le PC via `copie-sauvegardes-vps`, automatique depuis le 11/12/2026 (tâche Windows « Copie sauvegardes VPS », journal `~/backups-vps/copie.log`)
  - [x] `docs/technique.md` : installation, déploiement, restauration, bascule de domaine
  - [x] Mise en ligne sur covidlong.devmeb.com (08/12/2026) : DNS, certificat, proxy, premier déploiement
  - [x] Compte administrateur, sauvegarde nocturne (2 h 55, copie sur le PC vérifiée), CD activé : push sur main → CI → Deploy verts
  - [x] Bascule sur actioncovidlong.fr (09/12/2026) : DNS, certificat, proxy, `APP_URL`, compte d'envoi `noreply@actioncovidlong.fr` (SPF, DKIM, DMARC), ancienne adresse coupée
- [ ] 8. Recette cliente, puis ouverture au public (`docs/technique.md` §6 : supprimer les articles « [Démonstration] », dates des pages légales, `SITE_INDEXABLE=true`, Search Console)

## Demandes de l'association du 11/12/2026 (structure seulement)

Nora fait elle-même les modifications de contenu dans l'admin : **ne pas toucher aux textes ni aux intitulés**.

- [x] Sous-rubriques du COVID long : pages enfants possibles sous « Le COVID long (adultes) » et « COVID long pédiatrique » (cartes sur la page parente, brouillons invisibles). Les 4 brouillons des adultes sont créés en production par `scripts/production/pages-covid-long-adultes.php` (usage unique, relançable sans doublon). Sommaire tiré des H2 : colonne collante sur ordinateur, bloc `<details>` replié sur mobile.
- [x] Sources et références (fieldset `sources`, pages et articles) : groupes de références (titre, lien et année facultatifs) + mois/année de dernière actualisation ; `<details>` fermé en bas de page, date visible fermé.
- [x] « Actualités et ressources » : une liste, filtres Toutes / Actualités / Recherche et avancées scientifiques / Ressources et documents utiles. Un article n'y figure que si le champ `actualites_categorie` est rempli ; les plaidoyers restent dans leur rubrique.
- [x] Renommages : le menu suit le titre de la page ; un changement de slug note l'ancienne adresse (et celles des sous-pages) dans `content/redirections.yaml` → 301 vers l'adresse actuelle (`app/Content/Redirections.php`). Renommer aussi le **nom** du terme de taxonomie (pas son identifiant). Déplacer une page dans l'arborescence n'est pas couvert par les redirections.
- [x] `docs/guide-administration.md` : renommer une entrée du menu, sommaire par les H2, sources et date d'actualisation. Affiché sur le tableau de bord de l'admin (widget `resources/views/cp/guide.blade.php`, une partie par `<details>` ; `v-pre` obligatoire car le tableau de bord compile le HTML en gabarit Vue ; fichier gardé dans l'image par `.dockerignore`).

## Demandes de l'association du 21/12/2026

Nora étant fatiguée, **c'est nous qui intégrons ses textes** désormais (mot pour mot, fichier fourni par Mehdi, non commité). Script `scripts/production/covid-long-pediatrique-et-accueil.php` (sauvegarde d'abord dans `storage/sauvegardes-scripts/`, relançable, ne modifie aucune page déjà remplie) :

- [x] « COVID long pédiatrique » : 5 pages enfants ; 1 à 4 publiées avec textes, sources (groupées par organisme) et actualisation décembre 2026 ; 5 « Les répercussions sur la vie quotidienne et le développement de l'enfant » vide, en brouillon ;
- [x] « Le COVID long (adultes) » : 5e page « Les répercussions sur la vie quotidienne », vide, en brouillon ;
- [x] accueil : t-shirt et affiche « Les Oubliés du Covid » intervertis ; textes alternatifs de la personne allongée et de l'affiche remis sur leurs photos (ils étaient inversés) ; point focal de l'Hôtel-Dieu sur les pancartes. Le point focal (admin : Ressources › Images › photo › Point focal) est pris en compte par `<x-image>` (`object-position`).

Retour arrière : `scripts/production/covid-long-pediatrique-et-accueil-retour.php` (s'arrête et liste ce qui serait perdu si un fichier a changé depuis le passage du script). Les sauvegardes `storage/sauvegardes-scripts/` vivent dans le volume `acl_storage`, conservé par les déploiements (mais pas dans la sauvegarde nocturne, qui ne prend que `storage/forms`).

Page parente avec sous-pages et aucune publication : la liste « Publications : … » n'est plus affichée (plus de « Aucune publication pour le moment » sous les cartes).

Passé en production le 21/12/2026 (Mehdi), vérifié en ligne. Liens OMS tronqués de « Qu'est-ce que le COVID long ? » (adultes) : `scripts/production/liens-oms-quest-ce-que-le-covid-long.php` (remplace les 3 valeurs dans le fichier sans réenregistrer la page ; retour : `…-retour.php`).

Ordre de l'accueil avant le script : 28-18 (allongée), 22-42, 22-59, 27-00 (Hôtel-Dieu), 27-34 (t-shirt), 29-06, 26-18 (affiche).

## Rubrique « Parcours de soins » (en production depuis le 21/12/2026)

Textes de Nora (`parcours-de-soins.md`, non commité), intégrés en production le 21/12/2026 (bloc lancé par Mehdi, vérifié en ligne) par `scripts/production/parcours-de-soins.php` (retour : `…-retour.php`) : introduction et sources de la page parente (titre « Parcours de soins » et réglages de Nora conservés) ; adresse `/parcours-de-soins-et-accompagnement` → `/parcours-de-soins`, avant la création des sous-rubriques (301 notée dans `content/redirections.yaml` ; une sous-page demandée sous l'ancienne adresse est redirigée vers la même sous-page sous la nouvelle, `Redirections::cible`), 13 sous-rubriques publiées et dans le menu, « Recherche et avancées scientifiques » en brouillon sous « Comprendre le COVID long ».

- Blocs de l'éditeur (pages et articles) : `encadre_acl` (constat rose / vigilance bleu, titre facultatif qui remplace le titre par défaut, `role="note"`, hors sommaire), `liens_utiles` (liens visibles dans le texte), `etablissements` (fiches, nom en H4).
- Menu : sous-menu de plus de 6 pages sur deux colonnes (ordinateur, lues de haut en bas) et repliable sur téléphone (ouvert dans la rubrique en cours).
- Page parente avec sous-pages : sources sous les cartes.
- Lien « Cartographie nationale des DAC » remplacé par https://sante.gouv.fr/la-cartographie-des-dac (accord de Mehdi : l'ancienne adresse menait à l'accueil du ministère). Cartographie des CPTS : remplacée, avec l'accord de Nora, par l'annuaire de Santé.fr (https://www.sante.fr/categories/communaute-professionnelle-territoriale-de-sante-cpts), intitulés et phrase de la page 5 compris (`scripts/production/liens-cpts-parcours-de-soins.php`).

## « Parcours de soins » adulte et pédiatrique (en production depuis le 22/12/2026)

Script `scripts/production/parcours-de-soins-adulte-et-pediatrique.php` (retour : `…-retour.php`), lancé par Mehdi le 22/12/2026, vérifié en ligne :

- « Parcours de soins » garde son introduction (elle vaut pour les adultes et les enfants) et mène à deux parties : `/parcours-de-soins/adulte` (les 13 sous-rubriques, inchangées) et `/parcours-de-soins/pediatrique` (page d'entrée et 3 pages, textes de Nora). Déplacer une page n'étant pas couvert par `NoterAnciennesAdresses`, le script note lui-même les 26 anciennes adresses (`/parcours-de-soins/…` et `/parcours-de-soins-et-accompagnement/…`) : une seule 301.
- Menu à trois niveaux pour cette rubrique (`partials/site/sous-menu-groupes.blade.php`, navigation `max_depth: 3`) : panneau pleine largeur, partie adulte sur deux colonnes ; sur téléphone, chaque partie se replie. Plan du site sur trois niveaux.
- Encadré de l'association : champ `sous_titre` (ligne en gras sous le titre par défaut).
- « Qu'est-ce que le COVID long pédiatrique ? » : phrase de la définition remplacée à la demande de Nora (« Le bilan médical peut révéler d’autres diagnostics… »). La définition adulte de l'OMS est différente : ne pas l'aligner.
- CPTS : « annuaire » partout depuis le 21/12, rien à refaire.

## Page 5 du « COVID long pédiatrique » (en production depuis le 24/12/2026)

Script `scripts/production/repercussions-pediatrique.php` (retour : `…-retour.php`), lancé par Mehdi, vérifié en ligne :

- page renommée « Les répercussions sur la vie quotidienne et le développement de l'enfant et de l'adolescent » (adresse assortie, l'ancienne notée dans les redirections), texte de Nora mot pour mot, sommaire, encadré de l'association, sources, publication. Remplace la page 5 vide du 21/12.
- Encadré 2 de la HAS (« Formes prolongées et graves ») : **page 4** du PDF, vérifié dans le document (`#page=4`, comme indiqué par Nora).
- Étude sur la TEP cérébrale (« chez sept enfants présentant », parcours de soins pédiatrique) : déjà en ligne depuis le 22/12.

À la publication de « Recherche et avancées scientifiques » (brouillon, textes de Nora attendus) :
- [ ] ajouter le lien interne vers cette page (emplacements proposés, à valider : adulte, « Une prise en charge personnalisée et pluridisciplinaire », après « Des essais cliniques médicamenteux sont également menés… » ; pédiatrique, « La prise en charge du COVID long pédiatrique », après la liste des cinq axes de la HAS).

## Pathologies et syndromes associés (script prêt, à lancer en production)

Script `scripts/production/pathologies-associees.php` (retour : `…-retour.php`), textes de Nora du 30/12/2026 :

- page « Pathologies et syndromes associés au COVID long », placée par Nora **directement sous « Comprendre le COVID long »**, après « COVID long pédiatrique », car elle concerne les adultes et les enfants (ne pas la reprendre dans la rubrique pédiatrique). Remplace les deux textes prévus le 22/12 à la fin des pages « Symptômes et manifestations cliniques ».
- encadré de l'association avec le titre de Nora (champ `titre`) ; gras sur le nom des pathologies expliquées (mise en forme de notre part).

## Reste à faire (au 14/12/2026)

**Nora, dans l'admin** (contenu : ne pas le faire à sa place sans demande explicite) :
- [ ] corrections de « Qui sommes-nous ? » et « Notre ambition » (page « L'association ») ;
- [ ] renommer « Nos actions et plaidoyers » → « Nos actions et plaidoyer » : titre de la page **et** nom du terme dans Taxonomies › Rubriques (identifiant inchangé). « Parcours de soins » : page renommée par Nora le 12/12, nom du terme à vérifier ;
- [ ] « Qu'est-ce que le COVID long ? » (publiée le 12/12, mise en forme par script le 14/12) : corrections de copier-coller signalées le 14/12 (« L » manquant dans l'encadré bleu, paragraphe de répétitions avant la citation finale à supprimer, phrase en doublon avec l'encadré du malaise post-effort, titre de source ANRS tronqué, tiret après « Ganesh R. et al. ») ;
- [ ] remplir puis publier les 3 autres pages de « Le COVID long (adultes) » (intertitres en Titre 2, sources, date d'actualisation) ;
- [ ] donner une catégorie aux articles à montrer sur « Actualités et ressources » (la page est vide en attendant) ;
- [ ] titre du bloc « Comprendre le COVID long » de l'accueil : phrase à choisir (titre actuel gardé) ;
- [ ] photos des mobilisations en haute définition ;
- [ ] valider : logo ACL + nom en blanc dans l'en-tête, menu en minuscules, titres des cartes et gras de « L'association », textes proposés de la page Contact.

Fait par script le 14/12 (demandes du 12/12) : mosaïque de l'accueil (Hôtel-Dieu et personne allongée interverties), délai de réponse du Contact « sous 3 à 5 jours ouvrés ».

**Mehdi / technique** :
- [ ] confirmer la nouvelle adresse du compte admin dans la sauvegarde du 12/12 (`users/<adresse>.yaml`, une seule ligne) ;
- [ ] avec l'accord de Nora, tester « Mot de passe oublié » (vérifier les indésirables Yahoo), puis `SITE_REINITIALISATION_MOT_DE_PASSE=true` ;
- [ ] ouvrir l'admin de production une fois pour voir le guide sur le Tableau de bord (non vérifiable sans compte) ;
- [ ] étape 8, ouverture au public : supprimer les articles « [Démonstration] », dates entre crochets de la politique de confidentialité et de la page Accessibilité, `SITE_INDEXABLE=true`, Search Console (`docs/technique.md` §6).
