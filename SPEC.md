# Cahier des charges — Site Action Covid Long (ACL)

> Site associatif de l'association **Action Covid Long – Les Oubliés du Covid (ACL)**.
> Domaine prévu : **actioncovidlong.fr**
> Document de référence pour le développement (Claude Code).

---

## 1. Contexte et objectifs

ACL est une association loi 1901 engagée pour la reconnaissance du COVID long (adultes et enfants), à la croisée de l'action sociale et de la santé publique.

Le site est **un espace d'information, de sensibilisation, d'analyse, de réflexion et de plaidoyer**. Ce n'est pas un site de vente ni d'adhésion (les adhésions sont gérées ailleurs : **aucun bouton Adhérer / Don**).

Objectifs :

- Publier librement articles, analyses, réflexions, plaidoyers et prises de position, rattachés aux rubriques.
- Permettre à l'administratrice (Nora) de **tout gérer seule** : textes de présentation de chaque rubrique, articles, photos, PDF, liens.
- Site **moderne, sobre, professionnel, accessible, bien référencé et évolutif**.

**Public cible** : personnes malades (dont fatigue chronique et brouillard cérébral), familles et parents d'enfants malades, soignants, travailleurs sociaux, institutions, journalistes.
→ L'accessibilité et la lisibilité sont **prioritaires**.

Slogan : **« S'unir pour agir, Ensemble pour la reconnaissance »**
Trois axes : **Sensibiliser – Informer – Prévenir**
Engagements : **Santé publique – Inclusion sociale – Reconnaissance – Action collective – Droits fondamentaux**

---

## 2. Stack technique

| Élément | Choix |
|---|---|
| Framework | Laravel (dernière version stable) |
| CMS | **Statamic Core / Solo (gratuit, 1 compte admin)** installé dans Laravel |
| Templates | **Blade** (pas d'Antlers, pas de SPA) |
| CSS | Tailwind CSS |
| JS | **Alpine.js uniquement** pour les petites interactions (menu mobile, sous-menus, accordéons) |
| Stockage contenu | Fichiers Statamic (flat-file), pas de base de données requise |
| Images | Glide (redimensionnement, WebP, `srcset`) |
| Hébergement | VPS existant (Nginx, PHP 8.3+), HTTPS Let's Encrypt |

Contraintes :

- **Pas de Vue, pas d'Inertia, pas de SSR Node.** Rendu HTML serveur uniquement.
- **Aucune ressource externe** côté visiteur : polices auto-hébergées, pas de Google Fonts CDN, pas de traqueurs → **pas de bandeau cookies nécessaire**.
- Pas de fonctionnalité Statamic Pro requise.

---

## 3. Arborescence (validée avec la cliente)

Menu principal, dans cet ordre, avec les **intitulés complets** :

1. Accueil *(accès aussi via le logo)*
2. L'association
3. Comprendre le COVID long
   - Le COVID long (adultes)
   - COVID long pédiatrique *(sous-rubrique dédiée)*
4. Parcours de soins et accompagnement
5. Droits et enjeux sociaux
6. Prévention et santé publique
7. Nos actions et plaidoyers
8. Actualités et ressources
9. Contact *(mis en avant sous forme de bouton à droite du menu)*

Pages hors menu (pied de page) : Mentions légales, Politique de confidentialité, Plan du site, Accessibilité (déclaration simple).

Comportement du menu :

- Desktop : intitulés complets ; si la largeur ne suffit pas, le menu passe en burger plus tôt (breakpoint large) plutôt que de tronquer les intitulés. **Ne pas raccourcir les intitulés.**
- Mobile : menu burger accessible (Alpine.js), sous-menu « Comprendre le COVID long » dépliable.
- Le menu est géré par une **Navigation Statamic** (`main`) modifiable depuis l'admin.

---

## 4. Modèle de contenu (Statamic)

### 4.1 Collection `pages` (structurée, arborescente)

Une entrée par page du menu. Chaque page de rubrique = **texte de présentation modifiable** + **liste automatique des articles de la rubrique**.

Blueprint `page` :

| Champ | Type | Notes |
|---|---|---|
| `title` | Text | |
| `intro` | Textarea | chapô court affiché en haut |
| `content` | Bard | texte de présentation riche |
| `hero_image` | Assets (images, max 1) | optionnelle |
| `rubrique` | Terms (`rubriques`, max 1) | si renseignée → la page affiche les articles de cette rubrique sous le texte |
| `show_articles` | Toggle | afficher / masquer la liste d'articles |
| `seo_title`, `seo_description`, `og_image` | Text / Textarea / Assets | section SEO |

Blueprint `home` (page d'accueil, champs dédiés, voir §6).

### 4.2 Collection `articles` (datée)

Routes : `/articles/{slug}` (et listes par rubrique sur les pages de rubrique).

| Champ | Type | Notes |
|---|---|---|
| `title` | Text | |
| `date` | Date | publication, planifiable |
| `type` | Select | Article, Analyse, Réflexion, Plaidoyer, Prise de position, Communiqué, Actualité |
| `rubriques` | Terms (`rubriques`, multiple) | **un article peut appartenir à plusieurs rubriques** |
| `excerpt` | Textarea | résumé affiché en tête d'article et dans les listes (aide à la lecture) |
| `featured_image` | Assets (images, max 1) | + texte alternatif obligatoire |
| `content` | Bard | voir sets ci-dessous |
| `documents` | Assets (documents, multiple) | PDF joints affichés en fin d'article |
| `author` | Text | facultatif (signature) |
| SEO | idem pages | |

Statut brouillon / publié et planification de publication natifs Statamic.

### 4.3 Taxonomie `rubriques`

Termes initiaux :

- `comprendre-le-covid-long` — Comprendre le COVID long
- `covid-long-pediatrique` — COVID long pédiatrique
- `parcours-de-soins` — Parcours de soins et accompagnement
- `droits-et-enjeux-sociaux` — Droits et enjeux sociaux
- `prevention-sante-publique` — Prévention et santé publique
- `actions-et-plaidoyers` — Nos actions et plaidoyers
- `actualites` — Actualités

### 4.4 Collection `ressources`

Pour la rubrique « Actualités et ressources » : documents, liens utiles, études, guides.

| Champ | Type |
|---|---|
| `title` | Text |
| `kind` | Select : Document PDF, Lien externe, Vidéo, Étude / publication scientifique, Guide pratique |
| `file` | Assets (documents) |
| `url` | Link |
| `description` | Textarea |
| `rubriques` | Terms (multiple) |
| `date` | Date |

### 4.5 Globals

- `association` : nom, slogan, axes (3), engagements (5), adresse du siège, n° RNA / SIREN, responsable de la publication, e-mail de contact, liens réseaux sociaux (Facebook, Instagram, X, LinkedIn, YouTube… champs facultatifs).
- `avertissement_medical` : texte affiché en pied de page et en bas de chaque article. Valeur par défaut : *« Les informations publiées sur ce site ont une vocation d'information et de sensibilisation. Elles ne remplacent en aucun cas l'avis d'un professionnel de santé. »*

### 4.6 Éditeur Bard — sets autorisés

Paragraphes, intertitres H2/H3, gras/italique, listes, liens, citations, et les sets :

- **Image** (image + légende + crédit + alt obligatoire)
- **Document PDF** (bouton de téléchargement avec nom et poids du fichier)
- **Bouton lien** (texte + URL)
- **Encadré** (mise en avant d'un message clé, couleur au choix parmi les 3 couleurs)
- **Vidéo** (YouTube/Vimeo en mode *youtube-nocookie* + chargement au clic, pas d'iframe chargée par défaut)

Pas de HTML libre, pas de styles inline : l'admin doit rester simple et le rendu cohérent.

### 4.7 Conteneurs d'assets

- `images` : jpg, png, webp — conversion Glide en WebP, tailles responsives.
- `documents` : pdf (taille max 20 Mo).

### 4.8 Formulaire `contact`

Champs : nom, e-mail, objet (select : Demande d'information, Témoignage, Presse / médias, Partenariat, Autre), message, case de consentement RGPD.
Anti-spam : honeypot + limitation de débit. Notification e-mail à l'adresse définie dans les globals. Message de confirmation accessible.

---

## 5. Identité visuelle et design

Direction : **fond blanc, sobre, authentique, associatif et militant.** Pas de surcharge de photos.

### 5.1 Couleurs (charte de l'association, 09/12/2026)

Codes couleurs fournis par Nora. Le logo (ACL + bombe, `LOGO.md`) garde ses propres teintes, proches.

| Rôle | Couleur de la charte | Usage |
|---|---|---|
| Fuchsia – ACTION | `#D82F67` | aplats, boutons principaux (texte blanc : 4,64:1), décor |
| Bleu – COVID | `#408FF3` | décor, gros texte sur fond sombre |
| Vert turquoise – LONG | `#449793` | décor, gros texte sur fond sombre |
| Noir | `#1C1C1E` / nuit `#141414` | texte courant ; en-tête, pied de page et bandeaux sombres |
| Gris clair | `#F5F5F5` | fonds de sections alternées |

⚠️ **Contraste WCAG AA obligatoire** : le bleu (3,26:1) et le vert (3,45:1) échouent en texte sur blanc. Le texte, les liens et les étiquettes utilisent des **variantes foncées** de la même teinte : fuchsia `#BB2355`, bleu `#0D5FC8`, vert `#306B68` (≥ 6:1 sur blanc, et blanc dessus). Sur fond sombre : fuchsia clair `#E781A3` (7,08:1) pour le texte, bleu et vert de la charte en gros caractères (5,65 et 5,35:1). Détail des mesures dans `resources/css/app.css`.

Astuce de cohérence : rappeler le logo en attribuant une couleur par axe (Sensibiliser = fuchsia, Informer = bleu, Prévenir = vert).

### 5.2 Typographie

- Titres : sans-serif géométrique affirmée, proche du logo (ex. **Montserrat** 700/800).
- Texte courant : **Atkinson Hyperlegible** (conçue pour la lisibilité) ou Inter.
- Polices auto-hébergées (woff2).
- Taille de base **18 px**, interlignage 1.6–1.7, largeur de colonne de texte ≤ 70 caractères.

### 5.3 Photos

- Les photos de mobilisation sont en **noir et blanc** : en faire une signature visuelle (photos N&B + accents de couleur).
- Peu de photos, bien choisies.

### 5.4 Logos fournis

- **Logo ACL : le logo d'origine de l'association** (lettres ACL, bombe « Les Oubliés », nom et slogan), retenu par Nora le 11/12/2026 à la place du sceau au ruban, redessiné en vectoriel. Fichiers, usages et règles : voir **`LOGO.md`**. En résumé : version sur pastille blanche dans l'en-tête et le pied de page noirs, logo complet sur la page « L'association » et la 404 (sans slogan sous ~300 px), favicons et image de partage fournis.
- **Logo escargot** (« Le COVID loooong ») — illustration à intégrer sur la page d'accueil (voir §6) et sur la page 404. Droits d'utilisation confirmés.

---

## 6. Page d'accueil — structure

Ordre des sections :

1. **En-tête** : logo ACL à gauche (lien accueil), menu, bouton « Contact ».
2. **Hero** :
   - H1 : « Action Covid Long – Les Oubliés du Covid »
   - Slogan en grand : « S'unir pour agir, Ensemble pour la reconnaissance »
   - Les 3 axes : Sensibiliser – Informer – Prévenir (chacun dans sa couleur)
   - 2 boutons : « Découvrir l'association » / « Comprendre le COVID long »
3. **Présentation** : texte d'accueil de la cliente (Annexe A), conclu par la phrase forte « Agir pour et avec les personnes malades. »
4. **Nos engagements** : 5 pastilles / cartes — Santé publique, Inclusion sociale, Reconnaissance, Action collective, Droits fondamentaux.
5. **Bloc « Comprendre le COVID long »** avec l'**illustration de l'escargot**, une courte accroche (champ modifiable) et deux liens : « Le COVID long » et « COVID long pédiatrique ».
6. **Dernières publications** : 3 à 6 derniers articles (image, type, rubrique, date, extrait).
7. **Nos mobilisations** : mosaïque photo N&B (image fournie en attendant les photos séparées → ensuite grille responsive de photos individuelles) + lien « Nos actions et plaidoyers ».
8. **Pied de page** : logo, slogan, menu, contact, réseaux sociaux, mentions légales, confidentialité, accessibilité, plan du site, avertissement médical.

Tous les textes de l'accueil sont **modifiables depuis l'admin** (blueprint `home` : champs hero, présentation, engagements (grid), bloc escargot, nombre d'articles affichés).

---

## 7. Pages de contenu

- **L'association** : textes « Qui sommes-nous ? » et « Notre ambition » (Annexe B et C), en deux sections avec ancres. Prévoir un sommaire en haut de page (texte long).
- **Pages de rubrique** : titre, chapô, texte de présentation, puis liste paginée des articles de la rubrique (12 par page), filtrable par type (Analyse, Plaidoyer…).
- **Comprendre le COVID long** : page parente avec texte + liens vers les deux sous-pages ; « COVID long pédiatrique » a sa propre page et sa propre rubrique.
- **Actualités et ressources** : une seule liste, filtrable : Toutes / Actualités / Recherche et avancées scientifiques / Ressources et documents utiles (demande de l'association, 11/12/2026). Un article n'y figure que si une catégorie lui est donnée (champ « Page « Actualités et ressources » ») ; les plaidoyers restent dans « Nos actions et plaidoyers ». Les ressources (PDF, liens) forment le dernier filtre.
- **Article** : fil d'Ariane, type + rubriques (liens), date, temps de lecture estimé, résumé mis en avant en tête, contenu, documents joints, avertissement médical, boutons de partage simples (liens, sans scripts tiers), articles liés (même rubrique).
- **Contact** : formulaire + e-mail + réseaux.
- **Pages légales** : mentions légales (infos tirées des globals), confidentialité (formulaire de contact uniquement, pas de cookies), déclaration d'accessibilité.
- **Page 404** personnalisée (l'escargot peut y figurer).

Les **textes de la cliente sont intégrés tels quels**, sans reformulation. Seuls des intertitres ou une mise en forme peuvent être proposés, à soumettre pour validation.

---

## 8. Accessibilité (objectif WCAG 2.1 AA / RGAA)

- Contrastes conformes (voir §5.1).
- Navigation complète au clavier, focus visible et contrasté, lien d'évitement « Aller au contenu ».
- Structure de titres hiérarchique (un seul H1 par page), landmarks HTML (`header`, `nav`, `main`, `footer`).
- Textes alternatifs obligatoires sur les images (champ requis dans l'admin).
- Liens explicites, pas de « cliquez ici ».
- PDF : afficher nom, format et poids.
- `prefers-reduced-motion` respecté, pas d'animations superflues ni de carrousels automatiques.
- Zoom 200 % sans perte de contenu, cibles tactiles ≥ 44 px.
- Pensé pour la **fatigue cognitive** : phrases d'accroche courtes, résumés en tête d'article, sections aérées, sommaires sur les pages longues.

---

## 9. SEO et partage

- Champs SEO par page/article (title, description, image de partage) avec valeurs par défaut automatiques.
- Balises Open Graph et Twitter Card (partages réseaux sociaux soignés : image, titre, résumé).
- `sitemap.xml`, `robots.txt`, URL canoniques, URLs lisibles en français.
- Flux **RSS** des articles (`/feed`).
- JSON-LD : `NGO` / `Organization` (accueil), `Article` (articles), `BreadcrumbList`.
- Performance : images WebP responsives et lazy-load, CSS/JS minimaux, objectif Lighthouse ≥ 90 sur toutes les catégories.
- `lang="fr"`.

---

## 10. Administration (pour Nora)

- Un seul compte administrateur (Statamic Solo).
- Elle doit pouvoir, sans aide :
  - modifier les textes de l'accueil et de présentation de chaque rubrique ;
  - créer, planifier, publier, modifier des articles et les rattacher à une ou plusieurs rubriques ;
  - ajouter photos, PDF, liens, vidéos ;
  - gérer les ressources ;
  - modifier le menu, les coordonnées, les réseaux sociaux, l'avertissement médical.
- Libellés et instructions des champs **en français**, avec aides contextuelles (`instructions`) dans les blueprints.
- Livrer une **fiche d'aide** courte (`docs/guide-administration.md`) : publier un article, ajouter un PDF, modifier un texte de rubrique.

---

## 11. Déploiement et maintenance

- Dépôt Git pour le code. **Le contenu édité en production (`content/`, `public/assets/` ou conteneurs d'assets, `users/`) ne doit jamais être écrasé par un déploiement** : à exclure du déploiement ou à gérer séparément.
- Sauvegardes automatiques **quotidiennes** du contenu et des assets, stockées **hors du VPS**, avec rétention (ex. 30 jours).
- HTTPS, en-têtes de sécurité (HSTS, X-Content-Type-Options, Referrer-Policy, CSP raisonnable).
- Panneau d'admin sur une URL non évidente si possible, mot de passe fort.
- Mises à jour Laravel/Statamic régulières.
- Rédiger `docs/technique.md` : installation, déploiement, restauration d'une sauvegarde (pour une éventuelle reprise par un autre développeur).

---

## 12. Phasage

1. **Installation** : Laravel + Statamic + Tailwind + Alpine, polices, config de base.
2. **Design system** : couleurs (variantes contrastées), typo, composants (boutons, cartes d'articles, encadrés, pastilles d'engagements), layout en-tête / pied de page, menu responsive.
3. **Modèle de contenu** : collections, blueprints en français, taxonomie, globals, navigation, formulaire.
4. **Templates** : accueil, pages de rubrique, article, ressources, association, contact, légales, 404.
5. **Contenu initial** : intégration des textes des annexes, logos, mosaïque ; quelques articles de démonstration (marqués comme tels, à supprimer avant la mise en ligne).
6. **SEO, accessibilité, performance** : audit et corrections.
7. **Déploiement** sur le VPS + sauvegardes + docs.
8. **Recette avec la cliente** puis mise en ligne sur actioncovidlong.fr.

### Éléments en attente côté cliente

- Logo ACL en version source / SVG et codes couleurs exacts
- Photos de la mosaïque séparées en haute définition
- Mentions légales : responsable de la publication, adresse du siège, n° RNA / SIREN
- Liens réseaux sociaux, e-mail de contact
- Textes de présentation des autres rubriques et premiers articles
- Achat du nom de domaine actioncovidlong.fr

### Évolutions possibles (V2)

Page Témoignages, lettre d'information, recherche plein texte, mode « confort de lecture » (taille de texte, espacement).

---

## Annexe A — Texte de la page d'accueil

S'unir pour agir, Ensemble pour la reconnaissance.

Action Covid Long – Les Oubliés du Covid (ACL) est une association engagée à la croisée de l'action sociale et de la santé publique.

Née du vécu et des souffrances des personnes malades, notre association se mobilise pour la reconnaissance effective du COVID long et la défense des droits des adultes et des enfants vivant avec cette maladie.

Nous alertons, dénonçons, interpellons et nous mobilisons pour faire évoluer les situations.

Dans l'espace public, sur les réseaux sociaux et auprès des institutions, nous agissons pour que la réalité du COVID long ne puisse plus être ignorée.

Agir pour et avec les personnes malades.

Sensibiliser – Informer – Prévenir

---

## Annexe B — Qui sommes-nous ?

Action Covid Long – Les Oubliés du Covid (ACL) est une association loi 1901 ancrée à la croisée de l'action sociale et de la santé publique.

Notre association est engagée pour la reconnaissance du COVID long, maladie survenant à la suite d'une infection par le SARS-CoV-2, et la défense des droits des personnes vivant avec cette maladie, adultes comme enfants.

Notre association est née de la réalité vécue par les personnes malades, des souffrances liées à la maladie et des difficultés auxquelles elles sont confrontées.

Nous menons des actions de sensibilisation, d'information, de prévention et de plaidoyer institutionnel. Nous interpellons les institutions et les pouvoirs publics et portons la voix des personnes malades afin que leurs réalités et leurs besoins soient entendus et pris en compte.

Nous luttons contre l'errance médicale, la banalisation et l'invisibilisation du COVID long. Nous contribuons à la diffusion d'une information fiable issue de la recherche scientifique et défendons la nécessité de poursuivre et de renforcer la recherche pour une meilleure compréhension de la maladie et le développement de solutions thérapeutiques.

Nous alertons sur les conséquences sociales et sociétales du COVID long. Nous dénonçons les inégalités et les atteintes aux droits auxquelles sont confrontées les personnes malades et défendons l'accès aux soins, aux droits, à la protection sociale ainsi que l'inclusion sociale et professionnelle.

Nous portons une attention particulière au COVID long pédiatrique, aux besoins spécifiques des enfants et des adolescents, au respect de leurs droits ainsi qu'aux difficultés rencontrées par leurs familles.

Notre engagement en santé publique s'inscrit également dans une démarche de prévention des infections et des réinfections par le SARS-CoV-2.

Nous favorisons l'écoute, le soutien et l'entraide, et proposons, selon nos possibilités, un accompagnement aux personnes malades et à leurs proches, dans le respect de leur singularité, de leurs besoins et de leurs choix.

Nous sommes aussi une association de terrain qui se mobilise collectivement lorsqu'il est nécessaire d'agir. Dans l'espace public comme sur les réseaux sociaux, nous investissons différents espaces de sensibilisation, d'expression et de mobilisation pour rendre visible la réalité du COVID long et faire entendre la voix des personnes concernées.

Nous privilégions la coopération et la complémentarité avec les acteurs associatifs, sanitaires, scientifiques, sociaux et institutionnels, dans une dynamique de réflexion et d'action collective.

Notre engagement s'enracine dans le vécu, l'action collective et le respect des droits fondamentaux.

Nous avançons de manière concrète, non pas pour occuper l'espace, mais pour agir collectivement.

---

## Annexe C — Notre ambition

Nous souhaitons contribuer à une prise de conscience collective des impacts médicaux, sociaux, sanitaires et sociétaux du COVID long, adulte et pédiatrique.

Nous revendiquons une reconnaissance effective de la maladie. Celle-ci ne peut se limiter à une reconnaissance de principe : elle doit se traduire concrètement dans la vie quotidienne des personnes concernées, par le respect de leurs droits, un accès équitable aux soins et à la protection sociale, ainsi que des réponses adaptées à leurs besoins.

Au-delà de ses conséquences médicales, le COVID long fragilise les parcours de vie et peut entraîner des situations d'isolement, d'exclusion, de précarisation, de rupture scolaire et professionnelle, ainsi que de profondes répercussions sur la vie familiale.

Nous refusons que les personnes vivant avec un COVID long soient invisibilisées, marginalisées ou privées de leurs droits en raison de leur maladie.

Nous voulons contribuer à prévenir les ruptures de parcours de vie et à faire évoluer le regard porté sur la maladie et les personnes qui en sont atteintes, en luttant contre leur stigmatisation.

Nous défendons une société inclusive dans laquelle chaque personne puisse trouver et conserver sa place, dans le respect de sa dignité, de ses droits, de sa singularité, de ses capacités et de ses limitations.

Nous souhaitons que les réponses apportées aux personnes malades tiennent compte de la diversité des situations individuelles, familiales et sociales, et s'inscrivent dans une continuité de parcours respectueuse de leurs besoins.

Nous appelons à une meilleure prise en compte de ces réalités dans les politiques publiques de santé, de protection sociale, d'éducation et d'inclusion, ainsi que des enjeux de santé publique liés aux conséquences à long terme des infections par le SARS-CoV-2.

Nous considérons les personnes malades comme des actrices à part entière des évolutions qui les concernent. Leur vécu, leur expérience et leur parole doivent être reconnus et pris en compte.

Notre ambition est également de favoriser leur pouvoir d'agir et leur participation aux réflexions, aux décisions et aux actions collectives qui les concernent, dans le respect de leurs possibilités et de leurs choix.

Agir pour et avec les personnes vivant avec un COVID long.

Sensibiliser – Informer – Prévenir

S'unir pour agir, Ensemble pour la reconnaissance.
