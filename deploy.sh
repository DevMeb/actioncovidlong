#!/bin/bash
# Déploiement du site Action Covid Long sur le VPS (adapté du squelette DevMeb/laravel-socle).
# Lancé par le CD (GitHub Actions → SSH) ou à la main : bash /var/www/actioncovidlong/deploy.sh
#
# Le contenu édité en production (content/, users/, public/assets/, storage/) vit dans des
# volumes Docker : un déploiement ne remplace que le code et ne touche jamais au contenu.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/actioncovidlong}"
COMPOSE="docker compose -p actioncovidlong -f docker-compose.prod.yml"
APP_CONTAINER="acl_app"
SCHEDULER_CONTAINER="acl_scheduler"
DOMAINE="${DOMAINE:-covidlong.devmeb.com}"
HEALTH_URL="${HEALTH_URL:-https://$DOMAINE/}"
# Vide = pas de --resolve (smoke test local) ; par défaut, on passe par le proxy local
HEALTH_RESOLVE="${HEALTH_RESOLVE-$DOMAINE:443:127.0.0.1}"
SKIP_GIT_PULL="${SKIP_GIT_PULL:-0}"
CURL="${CURL:-curl}"
WWW_DATA_UID=82   # www-data dans php:8.4.27-fpm-alpine

# Un seul déploiement à la fois (CD et lancement manuel)
exec 9>/tmp/acl-deploy.lock
if ! flock -n 9; then
    echo "Erreur : un déploiement est déjà en cours." >&2
    exit 1
fi

cd "$APP_DIR"

artisan() { $COMPOSE exec -T app php artisan "$@"; }

# Dépose le .env dans le container (démarré ou non), propriétaire www-data, mode 600.
inject_env() {
    tar -C "$APP_DIR" --owner="$WWW_DATA_UID" --group="$WWW_DATA_UID" --mode=600 -cf - .env \
        | docker cp -a - "$1":/var/www/html/
}

# 1. Code + images
if [ "$SKIP_GIT_PULL" != "1" ]; then
    git pull origin main
fi
$COMPOSE build

# 2. Contrôle du .env AVANT la mise en ligne, dans un container jetable de la nouvelle image
# (il lit seulement la configuration) : un échec laisse l'ancienne version en service.
if ! $COMPOSE run --rm --no-deps -T -v "$APP_DIR/.env:/var/www/html/.env:ro" app php artisan site:verifier; then
    echo "Erreur : configuration de production invalide (.env). Rien n'a été mis en ligne." >&2
    exit 1
fi

# 3. Containers créés sans démarrer, .env injecté, puis démarrage.
# `app` d'abord et seul : au premier montage des volumes (vides), Docker y recopie le contenu
# initial de l'image ; web monte ensuite le volume des fichiers déjà rempli.
$COMPOSE up -d --no-start app
$COMPOSE up -d --no-start
inject_env "$APP_CONTAINER"
inject_env "$SCHEDULER_CONTAINER"
$COMPOSE up -d

# 4. Un cache de config précédent peut contenir des valeurs obsolètes
artisan config:clear

# 5. Clé Laravel (première fois seulement)
if ! grep -q "^APP_KEY=base64:" .env; then
    APP_KEY=$(artisan key:generate --show)
    sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    inject_env "$APP_CONTAINER"
    inject_env "$SCHEDULER_CONTAINER"
    artisan config:clear
fi

# 6. Caches : application, index du contenu Statamic (stache), Laravel
artisan cache:clear
$COMPOSE exec -T app php please stache:clear
$COMPOSE exec -T app php please stache:warm
artisan config:cache
artisan route:cache
artisan view:cache

# 7. Permissions (les commandes ci-dessus tournent en root ; PHP-FPM écrit en www-data)
$COMPOSE exec -T app chown -R www-data:www-data storage bootstrap/cache content users public/assets

# 8. Planificateur : relancé avec le nouveau code, les caches et le .env à jour
$COMPOSE restart scheduler

# 9. Contrôle de santé via le proxy
resolve_args=()
if [ -n "$HEALTH_RESOLVE" ]; then
    resolve_args=(--resolve "$HEALTH_RESOLVE")
fi
code=""
for _ in $(seq 1 10); do
    # shellcheck disable=SC2086 # CURL peut être une commande composée (smoke test)
    code=$($CURL -s -o /dev/null -w '%{http_code}' "${resolve_args[@]}" "$HEALTH_URL" || true)
    if [ "$code" = "200" ]; then
        break
    fi
    sleep 3
done
if [ "$code" != "200" ]; then
    echo "Erreur : $HEALTH_URL répond '$code' au lieu de 200." >&2
    docker logs --tail 30 "$APP_CONTAINER" >&2 || true
    exit 1
fi

# 10. Planificateur en marche et stable (sinon la purge des messages ne tourne plus)
sleep 5
if [ "$(docker inspect -f '{{.State.Running}} {{.RestartCount}}' "$SCHEDULER_CONTAINER" 2>/dev/null)" != "true 0" ]; then
    echo "Erreur : le planificateur ($SCHEDULER_CONTAINER) n'est pas en marche ou redémarre en boucle." >&2
    docker logs --tail 30 "$SCHEDULER_CONTAINER" >&2 || true
    exit 1
fi

echo "Déploiement terminé avec succès."
