# Logo ACL — fichiers et règles d'usage

Logo retenu : **le sceau au ruban** (version « sceau corrigé »), validé pour le site web.
Les anciens logos (`logo-acl.png`, `logo-acl*.svg` redessinés, escargot excepté) ne sont plus utilisés comme logo principal.

## Fichiers (`resources/brand/`)

| Fichier | Usage sur le site |
|---|---|
| `logo-acl-horizontal.svg` | Sceau + nom sur fond clair (documents). **Plus utilisé dans l'en-tête** depuis le 10/12/2026 : voir ci-dessous |
| `logo-acl-sceau.svg` | Sceau seul : pied de page, page « L'association », 404 |
| `logo-acl-sceau-fond-sombre.svg` | Sceau sur fond sombre (bandeaux noirs, pied de page sombre) |
| `logo-acl-ruban.svg` | Ruban seul : petits formats, séparateurs, favicon SVG |
| `logo-acl-sceau.png` | Sceau en PNG 1024 px (documents, admin Statamic, e-mails) |
| `og-image.png` | Image de partage par défaut (Open Graph / réseaux sociaux), 1200×630 |
| `favicon/` | `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png` |

L'illustration de l'escargot (`logo-escargot.png`) reste utilisée telle quelle dans le bloc « Comprendre le COVID long » de l'accueil et sur la 404.

## En-tête du site (10/12/2026)

L'en-tête sombre affiche le **sceau fond sombre** (64 px sur grand écran, 48 px sur téléphone : jamais sous 48 px) à côté du **nom composé en texte**, en trois couleurs comme les noms de la charte : « ACTION » fuchsia, « COVID » bleu, « LONG » vert, puis « Les Oubliés du Covid ». Le nom vient des Globales. Sur téléphone, « ACTION » passe au fuchsia clair `#E781A3` (le fuchsia de la charte n'atteint que 3,97 sur le fond nuit, valable seulement en grand). **Présentation à faire valider par l'association.**

## Règles

- Ne pas déformer, recolorer, ni ajouter d'ombre ou d'effet.
- Le texte en couronne devient illisible sous **48 px** : en dessous, utiliser `logo-acl-ruban.svg`.
- Garder une marge libre autour du logo d'au moins 1/10 de son diamètre.
- `alt` : « Action Covid Long – Les Oubliés du Covid ».

## Couleurs du logo

Le site utilise les couleurs de la **charte de l'association** (`SPEC.md` §5.1 : `#D82F67`, `#408FF3`, `#449793`) ; le logo garde les siennes, ci-dessous (choix de l'association, 09/12/2026 : pas de recoloration).

| Nom | Hex | Usage |
|---|---|---|
| fuchsia | `#E0306F` | décor, accents (texte : utiliser la variante foncée `#B8185A`) |
| bleu | `#3A9BEA` | décor (texte : variante foncée `#1F6FB8`) |
| vert | `#2BA3A0` | décor (texte : variante foncée `#17807D`) |
| noir | `#1C1C1E` | texte, contours du sceau |

Les variantes foncées indiquées ici datent de la maquette A ; celles du site sont dans `SPEC.md` §5.1.

## Favicons — balises à placer dans le layout

```html
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
```

`site.webmanifest` : nom « Action Covid Long », `icon-192.png` et `icon-512.png`, `theme_color` `#E0306F`, `background_color` `#FFFFFF`.
