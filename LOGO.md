# Logo ACL — fichiers et règles d'usage (version 2)

À la demande de Nora, le site reprend **son logo d'origine** (lettres ACL, bombe « Les Oubliés », nom et slogan).
Il remplace le sceau au ruban. Les fichiers ci-dessous en sont une version **redessinée en vectoriel (SVG)**, fidèle à l'original, en aplats (sans les effets brillants 3D) : nette à toutes les tailles.

## Fichiers (`resources/brand/`)

| Fichier | Usage |
|---|---|
| `logo-acl-sans-slogan.svg` | Logo principal du site (en-tête sur fond clair, pages) |
| `logo-acl-fond-sombre.svg` | **En-tête et pied de page noirs (maquette B)** : le logo sur une pastille blanche arrondie, car la bombe noire disparaîtrait sur fond noir |
| `logo-acl.svg` | Logo complet avec slogan : page « L'association », 404, documents |
| `logo-acl-icone.svg` | Lettres ACL + bombe seules : petits formats |
| `logo-acl.png` | Logo complet en PNG 1024 px (documents, e-mails, admin) |
| `og-image.png` | Image de partage par défaut (Open Graph), 1200×630 |
| `favicon/` | `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png` (d'après l'icône ACL + bombe) |

Les fichiers du sceau au ruban (`logo-acl-horizontal.svg`, `logo-acl-sceau*.svg`, `logo-acl-ruban.svg`) ne sont plus utilisés.

## Règles

- Ne jamais poser le logo directement sur un fond noir ou foncé : utiliser `logo-acl-fond-sombre.svg`.
- Ne pas déformer, recolorer ni ajouter d'effet.
- Le slogan devient illisible sous ~300 px de large : utiliser alors `logo-acl-sans-slogan.svg`.
- `alt` : « Action Covid Long – Les Oubliés du Covid ».
- Le logo garde ses propres couleurs (fuchsia `#E0306F`, bleu `#3A9BEA`, vert `#2BA3A0`, noir `#1C1C1E`) ; le reste du site garde la charte de Nora.

## Favicons — balises du layout

```html
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
```
