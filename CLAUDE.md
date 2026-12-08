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

- `resources/brand/logo-acl-icone.svg` — icône « ACL + bombe » : en-tête du site et source des favicons
- `resources/brand/logo-acl.svg` — logo complet avec slogan : pied de page et image de partage par défaut
- `resources/brand/logo-acl-sans-slogan.svg` — logo complet sans slogan (réserve)
- `resources/brand/logo-acl.png` — ancien logo PNG à effets 3D (remplacé par les SVG)
- `resources/brand/logo-escargot.png` — illustration escargot « Le COVID loooong » (accueil, 404)
- `resources/brand/mosaique-actions.png` — mosaïque photos N&B des mobilisations

`npm run images` régénère depuis ces fichiers les favicons, l'image de partage par défaut et les WebP de repli (`public/images/`).

## Production

Adresse provisoire **covidlong.devmeb.com** (non indexée : `SITE_INDEXABLE=false`) en attendant l'achat de actioncovidlong.fr. Le contenu édité en production vit dans des volumes Docker : ne plus pousser de modifications de `content/` une fois le site en ligne. Commandes dans le container toujours avec `-u www-data`. Détails : `docs/technique.md`.

## Design

Maquette retenue **provisoirement : proposition A « Sobre et équilibré »** du canevas « Maquettes – Site Action Covid Long » (https://claude.ai/artifact/F6JXNY8gLwSiGuDFJDtBCo), en attendant la réponse de Nora. Les propositions B et C sont sur le même canevas : en cas de changement, adapter les jetons de `resources/css/app.css` (`@theme`, composants) et les partials de `resources/views/partials/site/`.

## Avancement

Suivre le phasage du §12 de `SPEC.md` et cocher ici au fur et à mesure :

- [x] 1. Installation
- [x] 2. Design system (maquette A provisoire : couleurs aux contrastes mesurés, typographie, composants, en-tête et pied de page, menu responsive)
- [x] 3. Modèle de contenu
- [x] 4. Templates : accueil, pages de rubrique (liste filtrable par type, 12 par page), article, actualités et ressources, contact, pages légales, plan du site, 404 et 429
  - [x] Formulaire de contact complet (§4.8) : pot de miel, limite de débit, case RGPD, notification e-mail, confirmation accessible
- [ ] 5. Contenu initial
  - [x] Logos SVG (en-tête, pied de page) et favicons (`npm run favicons`)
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
- [ ] 8. Recette cliente (avant la mise en ligne : supprimer les articles « [Démonstration] »)
