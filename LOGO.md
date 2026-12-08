# Logo ACL — fichiers et règles d'usage

Logo retenu : **le sceau au ruban** (version « sceau corrigé »), validé pour le site web.
Les anciens logos (`logo-acl.png`, `logo-acl*.svg` redessinés, escargot excepté) ne sont plus utilisés comme logo principal.

## Fichiers (`resources/brand/`)

| Fichier | Usage sur le site |
|---|---|
| `logo-acl-horizontal.svg` | **En-tête du site** (sceau + nom). Hauteur conseillée : 64–80 px desktop, 52 px mobile |
| `logo-acl-sceau.svg` | Sceau seul : pied de page, page « L'association », 404 |
| `logo-acl-sceau-fond-sombre.svg` | Sceau sur fond sombre (bandeaux noirs, pied de page sombre) |
| `logo-acl-ruban.svg` | Ruban seul : petits formats, séparateurs, favicon SVG |
| `logo-acl-sceau.png` | Sceau en PNG 1024 px (documents, admin Statamic, e-mails) |
| `og-image.png` | Image de partage par défaut (Open Graph / réseaux sociaux), 1200×630 |
| `favicon/` | `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png` |

L'illustration de l'escargot (`logo-escargot.png`) reste utilisée telle quelle dans le bloc « Comprendre le COVID long » de l'accueil et sur la 404.

## Règles

- Ne pas déformer, recolorer, ni ajouter d'ombre ou d'effet.
- Le texte en couronne devient illisible sous **48 px** : en dessous, utiliser `logo-acl-ruban.svg`.
- Garder une marge libre autour du logo d'au moins 1/10 de son diamètre.
- `alt` : « Action Covid Long – Les Oubliés du Covid ».

## Couleurs du logo (à reporter dans Tailwind)

| Nom | Hex | Usage |
|---|---|---|
| fuchsia | `#E0306F` | décor, accents (texte : utiliser la variante foncée `#B8185A`) |
| bleu | `#3A9BEA` | décor (texte : variante foncée `#1F6FB8`) |
| vert | `#2BA3A0` | décor (texte : variante foncée `#17807D`) |
| noir | `#1C1C1E` | texte, contours du sceau |

Ces couleurs remplacent les estimations de `SPEC.md` §5.1 (le bleu passe de `#3A8FE0` à `#3A9BEA`). Les variantes foncées restent obligatoires pour le texte (contraste WCAG AA).

## Favicons — balises à placer dans le layout

```html
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
```

`site.webmanifest` : nom « Action Covid Long », `icon-192.png` et `icon-512.png`, `theme_color` `#E0306F`, `background_color` `#FFFFFF`.
