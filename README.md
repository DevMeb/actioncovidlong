# Action Covid Long – Les Oubliés du Covid

Site de l'association **Action Covid Long (ACL)**, engagée pour la reconnaissance du COVID long chez l'adulte et l'enfant : information, sensibilisation et plaidoyer. En ligne sur [actioncovidlong.fr](https://actioncovidlong.fr).

## Le besoin

- Une administratrice **gère seule tout le contenu**, sans compétence technique : rubriques, articles, photos, PDF, sources.
- Un public souvent atteint de **fatigue chronique et de brouillard cérébral** : la lisibilité et l'accessibilité passent avant tout.
- **Aucun traqueur ni ressource externe**, donc pas de bandeau cookies.

## Ce que fait le site

- Rubriques et sous-rubriques avec sommaire automatique, articles filtrables, page « Actualités et ressources ».
- Blocs de mise en forme dans l'éditeur (encadrés, liens utiles, fiches d'établissements) et sources de références datées.
- Formulaire de contact protégé (pot de miel, limite de débit, consentement RGPD).
- Redirections 301 automatiques quand une page est renommée.
- Guide d'administration affiché dans le tableau de bord de l'admin.

## Stack

Laravel 13 (PHP 8.4) · Statamic 6 (flat-file, sans base de données) · Blade · Tailwind CSS v4 · Alpine.js · Docker · GitHub Actions

## Qualité

- **Accessibilité WCAG AA** : contrastes mesurés, navigation au clavier, textes alternatifs obligatoires, zoom 200 %. Audit Lighthouse : 100 en accessibilité, performance 99-100, axe-core sans violation.
- **SEO technique** : titres et descriptions, Open Graph, données structurées JSON-LD, sitemap, flux RSS.
- **Plus de 120 tests** PHPUnit (pages, admin, formulaire, SEO, redirections) et formatage vérifié par Pint en CI.
- **CI/CD** : tests sur chaque pull request, puis déploiement automatique sur VPS après une CI verte sur `main`. Contenu en volumes Docker, sauvegarde nocturne et procédure de restauration testée.

## Documentation

- Cahier des charges : [`SPEC.md`](SPEC.md)
- Documentation technique (installation, déploiement, sauvegardes, restauration) : [`docs/technique.md`](docs/technique.md)
- Guide pour l'administratrice : [`docs/guide-administration.md`](docs/guide-administration.md)
- Consignes de développement et avancement : [`CLAUDE.md`](CLAUDE.md)

```bash
dphp composer install && npm ci && npm run build
dphp php artisan test
./scripts/smoke-test-deploy.sh   # avant toute mise en production
```
