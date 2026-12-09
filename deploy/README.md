# Mise en service du site Action Covid Long sur le VPS

Guide **à suivre une seule fois** (adapté du squelette `laravel-socle`). Ensuite, chaque push sur `main` est déployé automatiquement (CI puis CD).

Adresse : **actioncovidlong.fr** (DNS `A` de `actioncovidlong.fr` et de `www` → `87.106.98.119`, sans AAAA). Le site a d'abord été mis en ligne sur l'adresse provisoire `covidlong.devmeb.com` (08/12/2026), coupée lors de la bascule du 09/12/2026.

Toutes les commandes se lancent **sur le VPS**, avec le compte `mehdi`. **Une commande à la fois**, en vérifiant le résultat attendu avant de passer à la suivante.

## 0. Vérifications préalables

```bash
getent hosts actioncovidlong.fr                       # attendu : 87.106.98.119  actioncovidlong.fr
docker exec mailserver setup email list | grep noreply@actioncovidlong.fr   # attendu : une ligne noreply@actioncovidlong.fr
docker network inspect sites_network --format '{{.Name}}'           # attendu : sites_network
```

## 1. Accès du serveur au dépôt GitHub privé

```bash
ssh -T git@github.com
```

- `Hi DevMeb! You've successfully authenticated…` : la clé du serveur est une clé du compte GitHub, passer à l'étape 2.
- `Hi DevMeb/<autre-depot>!` ou un refus : créer une *deploy key* pour ce dépôt.

```bash
ssh-keygen -t ed25519 -f ~/.ssh/acl_deploy_key -N "" -C "vps-actioncovidlong"
cat ~/.ssh/acl_deploy_key.pub   # GitHub : DevMeb/actioncovidlong → Settings → Deploy keys (lecture seule)
cat >> ~/.ssh/config <<'CONF'
Host github-acl
  HostName github.com
  User git
  IdentityFile ~/.ssh/acl_deploy_key
  IdentitiesOnly yes
CONF
ssh -T git@github-acl          # attendu : Hi DevMeb/actioncovidlong!
```

Dans ce cas, remplacer `git@github.com:` par `git@github-acl:` à l'étape 2.

## 2. Clone et `.env` de production

```bash
git clone git@github.com:DevMeb/actioncovidlong.git /var/www/actioncovidlong
cd /var/www/actioncovidlong
cp .env.production.example .env
chmod 600 .env
echo "gestion-$(openssl rand -hex 4)"   # → CP_ROUTE (adresse de l'administration, à noter pour Nora)
nano .env
```

Dans `.env`, à remplir :

- `MAIL_PASSWORD` : celui du compte `noreply@devmeb.com`, déjà présent dans `/var/www/devmeb-site/.env` (`grep ^MAIL_ /var/www/devmeb-site/.env`) ;
- `CP_ROUTE` : la valeur générée ci-dessus.

Le reste est déjà réglé (`APP_URL`, `SITE_INDEXABLE=false` jusqu'à l'annonce publique). `APP_KEY` reste vide : `deploy.sh` la génère au premier lancement.

## 3. Certificat HTTPS et proxy

```bash
# 3a. Certificat : --dry-run d'abord, pour ne pas consommer le quota Let's Encrypt en cas d'erreur
docker compose -f /var/www/proxy/docker-compose.yaml run --rm certbot certonly --dry-run \
  --webroot -w /var/www/certbot -d actioncovidlong.fr -d www.actioncovidlong.fr
docker compose -f /var/www/proxy/docker-compose.yaml run --rm certbot certonly \
  --webroot -w /var/www/certbot -d actioncovidlong.fr -d www.actioncovidlong.fr

# 3b. Configuration HTTPS du proxy
cp /var/www/actioncovidlong/deploy/proxy/actioncovidlong.fr.conf /var/www/proxy/conf.d/actioncovidlong.fr.conf
docker exec nginx_proxy nginx -t
```

`nginx -t` doit afficher `syntax is ok` **et** `test is successful`. Seulement dans ce cas :

```bash
docker exec nginx_proxy nginx -s reload
```

**Si `nginx -t` échoue : ne pas recharger, et retirer le fichier immédiatement.** Sinon le proxy partagé refusera de redémarrer (cron des certificats à 3 h, reboot) et **tous les sites tomberont** :

```bash
rm /var/www/proxy/conf.d/actioncovidlong.fr.conf && docker exec nginx_proxy nginx -t
```

Tant que l'étape 4 n'est pas faite, `https://actioncovidlong.fr` renvoie une erreur 502 : c'est normal et sans effet sur les autres sites. Le renouvellement du certificat est assuré par la cron existante (`/usr/local/bin/renew-certbot.sh`, 3 h).

## 4. Premier déploiement

```bash
bash /var/www/actioncovidlong/deploy.sh
```

La dernière ligne doit être `Déploiement terminé avec succès.` Le script s'arrête avec un message explicite si le `.env` est invalide (rien n'est alors mis en ligne) ou si le site ne répond pas 200.

Au premier démarrage, Docker remplit les volumes de contenu avec le contenu initial du dépôt.

## 5. Compte administrateur de Nora

```bash
docker exec -it -u www-data acl_app php please make:user
```

Répondre : e-mail de Nora, nom, mot de passe (`openssl rand -base64 18` pour en générer un), **super utilisateur : oui**. Lui transmettre l'adresse `https://actioncovidlong.fr/<CP_ROUTE>` et ses identifiants par deux canaux différents.

`-u www-data` est indispensable : en root, les fichiers créés ne seraient plus modifiables par le site (erreurs 500).

## 6. Sauvegarde nocturne

```bash
sudo install -o root -g root -m 755 /var/www/actioncovidlong/deploy/backup-actioncovidlong.sh /usr/local/bin/backup-actioncovidlong.sh
echo '55 2 * * * root /usr/local/bin/backup-actioncovidlong.sh' | sudo tee /etc/cron.d/backup-actioncovidlong
sudo /usr/local/bin/backup-actioncovidlong.sh && tail -1 /var/backups/actioncovidlong/backup.log
```

Résultat attendu : `… OK actioncovidlong-AAAAMMJJ-HHMM.tar.gz … entrées`. Sur le PC, `copie-sauvegardes-vps` récupère ensuite l'archive dans `~/backups-vps/actioncovidlong/`.

## 7. Activation du déploiement automatique

Le CD utilise une **clé SSH dédiée, restreinte à `deploy.sh`** : elle ne permet ni shell, ni tunnel.

```bash
ssh-keygen -t ed25519 -f ~/.ssh/acl_cd -N "" -C "github-cd-actioncovidlong"
echo "command=\"bash /var/www/actioncovidlong/deploy.sh\",no-port-forwarding,no-agent-forwarding,no-X11-forwarding,no-pty $(cat ~/.ssh/acl_cd.pub)" >> ~/.ssh/authorized_keys
cat ~/.ssh/acl_cd   # à copier dans le secret VPS_SSH_KEY, puis : rm ~/.ssh/acl_cd ~/.ssh/acl_cd.pub
```

Sur GitHub, dépôt `DevMeb/actioncovidlong` → **Settings → Secrets and variables → Actions** :

- **Secrets** : `VPS_HOST` = `87.106.98.119`, `VPS_USERNAME` = `mehdi`, `VPS_SSH_KEY` = la clé privée ci-dessus (de `-----BEGIN` à `-----END` inclus) ;
- **Variables** : `DEPLOY_ENABLED` = `true`.

Pour révoquer le CD : supprimer la ligne `github-cd-actioncovidlong` de `~/.ssh/authorized_keys`.

## 8. Vérifications finales

- `https://actioncovidlong.fr` s'affiche ; `http://` et `www` redirigent vers `https://actioncovidlong.fr`.
- `curl -sI https://actioncovidlong.fr | grep -i x-robots-tag` → `noindex, nofollow` tant que `SITE_INDEXABLE=false` (avant l'annonce publique).
- Un vrai message envoyé depuis `/contact` arrive bien. Il arrive à l'e-mail de contact des globals ; sans e-mail valide, à l'expéditeur `noreply@actioncovidlong.fr`.
- Un commit sur `main` déclenche `CI` puis `Deploy`, tous deux verts.
- Le lendemain, `/var/backups/actioncovidlong/backup.log` contient une ligne `OK` de 2 h 55.

## En cas de problème

- Journaux : `docker logs acl_app`, `docker logs acl_web` (ou Dozzle).
- Le déploiement n'affecte que les containers `acl_*`. Le proxy n'est jamais rechargé par `deploy.sh`.
- Retour à la version précédente du code : `cd /var/www/actioncovidlong && git log --oneline -5`, puis `git checkout <commit> && SKIP_GIT_PULL=1 bash deploy.sh` (le contenu, dans les volumes, n'est pas touché).
