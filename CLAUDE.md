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

Logo validé : **le sceau au ruban**. Fichiers et règles d'usage (tailles minimales, couleurs, `alt`) : **`LOGO.md`**.

- `resources/brand/logo-acl-horizontal.svg` — sceau + nom sur fond clair ; l'en-tête affiche le sceau fond sombre et le nom en texte, en trois couleurs (`LOGO.md`)
- `resources/brand/logo-acl-sceau.svg` — sceau seul : pied de page (`logo-acl-sceau-fond-sombre.svg` sur fond sombre, `logo-acl-sceau.png` pour les données structurées)
- `resources/brand/logo-acl-ruban.svg` — ruban seul, sous 48 px (le texte en couronne devient illisible)
- `resources/brand/og-image.png` — image de partage par défaut ; `resources/brand/favicon/` — favicons fournis
- `resources/brand/logo-escargot.png` — illustration escargot « Le COVID loooong » (accueil, 404)
- `resources/brand/mosaique-actions.png` — mosaïque photos N&B des mobilisations

`npm run images` copie favicons, image de partage et sceau dans `public/`, et génère les WebP de repli (`public/images/`).

## Production

En ligne sur **https://actioncovidlong.fr** depuis le 09/12/2026 (domaine au nom de l'association), **non indexé** (`SITE_INDEXABLE=false`) jusqu'à l'annonce publique, après la recette. Mails envoyés par `noreply@actioncovidlong.fr`. L'adresse provisoire covidlong.devmeb.com est coupée. Le contenu édité en production vit dans des volumes Docker : ne plus pousser de modifications de `content/` une fois le site en ligne. Commandes dans le container toujours avec `-u www-data`. Détails : `docs/technique.md`.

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
  - [x] Logo validé (sceau au ruban) dans l'en-tête et le pied de page, favicons et image de partage fournis (`npm run images`)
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
  - [x] Sauvegarde nocturne `deploy/backup-actioncovidlong.sh` (30 jours) + copie sur le PC via `copie-sauvegardes-vps`
  - [x] `docs/technique.md` : installation, déploiement, restauration, bascule de domaine
  - [x] Mise en ligne sur covidlong.devmeb.com (08/12/2026) : DNS, certificat, proxy, premier déploiement
  - [x] Compte administrateur, sauvegarde nocturne (2 h 55, copie sur le PC vérifiée), CD activé : push sur main → CI → Deploy verts
  - [x] Bascule sur actioncovidlong.fr (09/12/2026) : DNS, certificat, proxy, `APP_URL`, compte d'envoi `noreply@actioncovidlong.fr` (SPF, DKIM, DMARC), ancienne adresse coupée
- [ ] 8. Recette cliente, puis ouverture au public (`docs/technique.md` §6 : supprimer les articles « [Démonstration] », dates des pages légales, `SITE_INDEXABLE=true`, Search Console)
