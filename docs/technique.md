# Documentation technique — site Action Covid Long

Pour reprendre le site : installation locale, architecture, déploiement, sauvegardes et restauration.
Le cahier des charges est dans `SPEC.md`, l'aide pour l'administratrice dans `docs/guide-administration.md`.

## 1. Architecture

- **Laravel 13 + Statamic 6 en édition Solo** (gratuite, un seul compte administrateur). Templates **Blade**, **Tailwind CSS 4**, **Alpine.js**.
- **Aucune base de données** : Statamic enregistre le contenu dans des fichiers.

| Dossier | Contenu | Où il vit en production |
|---|---|---|
| `content/` | pages, articles, ressources, rubriques, menus, globals | volume `actioncovidlong_acl_content` |
| `users/` | compte de l'administratrice | volume `actioncovidlong_acl_users` |
| `public/assets/` | photos et PDF déposés dans l'admin | volume `actioncovidlong_acl_assets` |
| `storage/` (dont `storage/forms/`) | messages du formulaire, caches | volume `actioncovidlong_acl_storage` |
| `resources/blueprints/`, `resources/fieldsets/`, `resources/forms/` | structure des formulaires de l'admin | **code** (image Docker) |

Le **code** voyage par Git et l'image Docker. Le **contenu** édité en production vit dans des volumes qu'un déploiement ne touche jamais (SPEC §11). Au premier démarrage, Docker remplit chaque volume vide avec le contenu initial de l'image (pages, textes, articles de démonstration).

> ⚠️ Une fois le site en ligne, **ne plus modifier `content/` en local pour le pousser en production** : ces modifications n'atteindraient pas le volume. Pour travailler avec le vrai contenu, récupérer la dernière sauvegarde (§5). Un changement de structure qui touche `content/` (réglages d'une collection, d'un menu) s'applique en production depuis l'admin, ou par une commande lancée dans le container.

Organisation du code :

- `app/Content/` : règles et helpers de contenu (rubriques, listes, fil d'Ariane, images responsives, sommaire, vidéos) ;
- `app/Seo/` : métadonnées, JSON-LD, sitemap, flux RSS, robots.txt, blocage d'indexation ;
- `app/Site/` : menus, données communes des pages, commande `site:verifier`.

## 2. Installation locale

Prérequis : Docker, Node 22, et l'outil `dphp` (PHP 8.4.27 dans Docker, voir `~/.claude/CLAUDE.md`).

```bash
git clone <dépôt> actioncovidlong && cd actioncovidlong
dphp composer install
cp .env.example .env && dphp php artisan key:generate
npm ci && npm run build
dphp php please make:user          # compte administrateur local (super utilisateur)
```

Serveur de développement, accessible sur http://localhost:8000 (administration : `/cp`) :

```bash
docker run -d --name acl-dev -u "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app \
  -p 8000:8000 mbk-php-dev php artisan serve --host=0.0.0.0 --port=8000
```

Tests et formatage : `npm run build && dphp php artisan test`, `dphp ./vendor/bin/pint`.
Après un changement d'un logo de `resources/brand/` : `npm run images` (favicons, image de partage, WebP de repli).

## 3. Production

### Fichiers

| Fichier | Rôle |
|---|---|
| `docker/php/Dockerfile` | images `production` (PHP-FPM 8.4.27, gd, intl) et `nginx` |
| `docker/nginx/default.prod.conf` | nginx du site : statiques, médiathèque, relais vers PHP-FPM |
| `docker-compose.prod.yml` | services `app` et `web`, volumes de contenu ; seul `web` est sur `sites_network` |
| `deploy.sh` | déploiement (contrôle du `.env` avant la mise en ligne, caches, contrôle de santé) |
| `.env.production.example` | modèle du `.env` de production |
| `deploy/proxy/covidlong.devmeb.com.conf` | fichier du reverse proxy partagé |
| `deploy/backup-actioncovidlong.sh` | sauvegarde nocturne des volumes |
| `scripts/smoke-test-deploy.sh` | test local de bout en bout du déploiement |
| `.github/workflows/ci.yml`, `deploy.yml` | CI (Pint, tests) puis déploiement automatique |

Pas de base de données ni de worker : les e-mails du formulaire partent pendant la requête (`QUEUE_CONNECTION=sync`).

Un container **`acl_scheduler`** (même image qu'`app`, en `www-data`, `php artisan schedule:work`) exécute les tâches planifiées de `routes/console.php` : chaque nuit à 3 h 30, `formulaires:purger` supprime les messages du formulaire de plus de 12 mois (durée annoncée dans la politique de confidentialité, réglée dans `config/site.php`). Il monte les mêmes volumes qu'`app`, contenu compris : une commande qui reconstruit l'index Statamic ne doit jamais lire le contenu initial de l'image. `deploy.sh` lui injecte le `.env`, le relance, puis vérifie qu'il tourne.

### Avant toute mise en production

`./scripts/smoke-test-deploy.sh` doit finir sur « 0 échec(s) ». Il déploie deux fois sur une stack locale et vérifie :

- les pages et l'indexation bloquée ;
- que le contenu édité en production est conservé ;
- un vrai envoi du formulaire par SMTP ;
- l'isolation réseau et le refus d'un `.env` invalide ;
- les images retaillées par Glide (`/img/…`), transmises à PHP et non captées par nginx ;
- le planificateur (en marche, en `www-data`, purge planifiée et exécutable) ;
- la sauvegarde puis la restauration.

### Premier déploiement (adresse provisoire covidlong.devmeb.com)

Procédure détaillée, commande par commande : [`deploy/README.md`](../deploy/README.md). Résumé :

Les commandes sont lancées par Mehdi sur le VPS, une par une. L'ordre :

1. **DNS** : enregistrement `A` `covidlong.devmeb.com` → `87.106.98.119`.
2. **Code** : `git clone` du dépôt dans `/var/www/actioncovidlong`.
3. **`.env`** : copier `.env.production.example` en `.env` (`chmod 600`), puis remplir `MAIL_PASSWORD` et choisir un `CP_ROUTE` non évident.
4. **Déploiement** : `bash /var/www/actioncovidlong/deploy.sh`. Le contrôle HTTP final échoue tant que le proxy n'est pas configuré : c'est normal à ce stade.
5. **Certificat** :
   ```bash
   docker compose -f /var/www/proxy/docker-compose.yaml run --rm certbot certonly --webroot -w /var/www/certbot -d covidlong.devmeb.com
   ```
6. **Proxy** : copier `deploy/proxy/covidlong.devmeb.com.conf` dans `/var/www/proxy/conf.d/covidlong.devmeb.conf`, puis `docker exec nginx_proxy nginx -t`, et **seulement si c'est OK** `docker exec nginx_proxy nginx -s reload`. Si `nginx -t` échoue, retirer le fichier immédiatement.
7. **Compte administrateur** (en www-data, voir §4) :
   ```bash
   docker exec -it -u www-data acl_app php please make:user
   ```
8. **Sauvegarde** : installer le script et sa tâche planifiée (§5).
9. **Déploiement automatique (CD)** :
   - clé SSH dédiée, restreinte dans `authorized_keys` par `command="bash /var/www/actioncovidlong/deploy.sh",no-port-forwarding,no-agent-forwarding,no-X11-forwarding,no-pty` ;
   - secrets GitHub `VPS_HOST`, `VPS_USERNAME`, `VPS_SSH_KEY` ;
   - variable `DEPLOY_ENABLED=true`.

### Déploiements suivants

Un push sur `main` lance la CI, puis le déploiement si la CI est verte. À la main : `bash /var/www/actioncovidlong/deploy.sh`.

## 4. Commandes dans le container

PHP-FPM tourne en `www-data` : **toute commande qui écrit (please, artisan) se lance avec `-u www-data`**. Sinon les fichiers créés appartiennent à root et le site renvoie des erreurs 500.

```bash
docker exec -it -u www-data acl_app php please make:user        # créer un compte
docker exec -u www-data acl_app php please stache:refresh       # réindexer le contenu modifié à la main
docker logs --tail 50 acl_app                                   # journaux (aussi dans Dozzle)
docker exec acl_scheduler php artisan schedule:list           # tâches planifiées et prochaine exécution
docker exec acl_scheduler php artisan formulaires:purger        # purge des messages de plus de 12 mois, à la demande
```

Si une commande a été lancée en root par erreur :

```bash
docker exec acl_app chown -R www-data:www-data storage bootstrap/cache content users public/assets
```

## 5. Sauvegardes et restauration

- **Sauvegarde nocturne sur le VPS** : `deploy/backup-actioncovidlong.sh`.
  - Installation : `/usr/local/bin/backup-actioncovidlong.sh`, `root:root`, `755`.
  - Tâche planifiée `/etc/cron.d/backup-actioncovidlong` : `55 2 * * * root /usr/local/bin/backup-actioncovidlong.sh`.
  - Contenu : archive des quatre volumes, sans les caches, dans `/var/backups/actioncovidlong/`, conservée **30 jours**.
  - Journal lisible sans sudo : `/var/backups/actioncovidlong/backup.log`.
- **Copie hors VPS** : `copie-sauvegardes-vps` sur le PC de Mehdi. Elle copie l'archive dans `~/backups-vps/actioncovidlong/` (gardée 60 jours) et doit être lancée régulièrement.

**Restauration complète** (remplace tout le contenu de production par celui de l'archive) :

```bash
cd /var/www/actioncovidlong
docker compose -p actioncovidlong -f docker-compose.prod.yml stop
docker run --rm -v actioncovidlong_acl_content:/r/content -v actioncovidlong_acl_users:/r/users \
  -v actioncovidlong_acl_assets:/r/assets -v actioncovidlong_acl_storage:/r/storage \
  -v /var/backups/actioncovidlong:/b:ro alpine:3.25.0 \
  sh -c 'rm -rf /r/content/* /r/users/* /r/assets/* /r/storage/forms && tar xzf /b/actioncovidlong-AAAAMMJJ-HHMM.tar.gz -C /r && chown -R 82:82 /r'
docker compose -p actioncovidlong -f docker-compose.prod.yml start
bash deploy.sh
```

Cette procédure est testée par le smoke test (section 9).

**Travailler en local avec le contenu de production** : extraire l'archive, puis recopier `content/` et `assets/` dans le projet local, sans commiter.

## 6. Bascule vers actioncovidlong.fr

1. **DNS** : `actioncovidlong.fr` et `www.actioncovidlong.fr` → `87.106.98.119`.
2. **Certificat** : `-d actioncovidlong.fr -d www.actioncovidlong.fr`.
3. **Fichier proxy** : en créer un pour `actioncovidlong.fr` sur le modèle de `deploy/proxy/covidlong.devmeb.com.conf`, avec `www` redirigé vers le domaine principal en 301 (gabarit du squelette `laravel-socle`).
4. **Ancienne adresse** : transformer le fichier `covidlong.devmeb.conf` en redirection 301 vers `https://actioncovidlong.fr$request_uri`.
5. **`.env`** :
   - `APP_URL=https://actioncovidlong.fr` ;
   - `SITE_INDEXABLE=true` ;
   - compte mail `noreply@actioncovidlong.fr` (SPF, DKIM et DMARC du domaine, test mail-tester ≥ 9/10).

   Puis lancer `bash deploy.sh`.
6. **Avant l'annonce publique** :
   - supprimer les articles « [Démonstration] » ;
   - déclarer le sitemap dans Google Search Console ;
   - vérifier sans JavaScript que chaque page a un seul `<title>`, une seule description, une seule balise canonical et un seul `<h1>` : `curl -s https://actioncovidlong.fr/<page>`.

## 7. Maintenance

- **Mises à jour** : `dphp composer update` (Laravel, Statamic), puis tests, smoke test et déploiement. Lire les notes de version de Statamic avant une version majeure.
- **Image PHP** : tag exact obligatoire, avec une garde dans le Dockerfile qui fait échouer le build sous PHP 8.4.27 (failles PHP2Shell).
- **Messages du formulaire** : ils sont conservés dans l'admin (Formulaires › Contact). Les supprimer après la durée annoncée dans la politique de confidentialité.

## 8. Audit SEO, accessibilité et performance

Outil : `scripts/audit/` (Chromium + Lighthouse 13 + axe-core 4). Il mesure, pour chaque page :

- Lighthouse en mobile et en desktop ;
- axe-core sur les règles WCAG 2.1 A et AA ;
- le reflow à 320 px et à 640 px (zoom à 200 %) ;
- le focus visible au clavier ;
- le lien d'évitement et le menu burger au clavier.

```bash
docker build -t acl-audit scripts/audit
# Pile de production locale démarrée (voir smoke test) :
docker run --rm --network sites_network -v "$PWD/scripts/audit/audit.mjs:/audit/audit.mjs:ro" \
  -v /tmp/rapports:/audit/rapports acl-audit node /audit/audit.mjs
# En production : ajouter -e BASE=https://covidlong.devmeb.com (sans --network)
```

Résultat dans `rapports/resultats.json`. Audit du 08/12/2026, sur la pile de production locale avec `SITE_INDEXABLE=true` :

| Mesure | Résultat |
|---|---|
| Performance | 99 à 100 (LCP mobile ≤ 2,1 s, CLS ≤ 0,04) |
| Accessibilité | 100 sur toutes les pages ; axe-core : aucune violation |
| SEO | 100 (69 sur l'adresse provisoire, à cause du `noindex` volontaire) |
| Bonnes pratiques | 78 en local (sans HTTPS ni HTTP/2) ; **100 en production** derrière le proxy (audit du 08/12/2026 sur covidlong.devmeb.com) |
| Zoom 200 % et 320 px | aucun débordement horizontal |
| Clavier | focus visible sur tous les éléments, lien d'évitement et menu burger fonctionnels |

Corrigé à l'issue de l'audit :

- lien souligné dans la mention sur les données du formulaire (WCAG 1.4.1) ;
- `fetchpriority="high"` sur les images principales (LCP).
