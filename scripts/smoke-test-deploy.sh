#!/bin/bash
# Smoke test LOCAL de deploy.sh, de bout en bout (jamais utilisé en production).
# Adapté du squelette DevMeb/laravel-socle. Lance deploy.sh sur une stack Docker locale puis
# vérifie : pages en ligne, indexation bloquée (adresse provisoire), contenu édité conservé
# après un redéploiement (volumes), formulaire de contact réellement envoyé par SMTP,
# app injoignable depuis sites_network, refus d'un .env invalide. Nettoie tout (down -v).
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT" || exit 1

COMPOSE="docker compose -p actioncovidlong -f docker-compose.prod.yml"
CURL_IMAGE="curlimages/curl:8.17.0"
MAILPIT_IMAGE="axllent/mailpit:v1.34.1"
MAILPIT="acl-smoke-mailpit"
export CURL="docker run --rm --network sites_network $CURL_IMAGE"
FAILS=0
CREATED_NETWORK=0
ENV_BACKUP=""
SITE="http://acl_web"

pass() { echo "  OK   $1"; }
fail() { echo "  FAIL $1"; FAILS=$((FAILS + 1)); }
check() { if [ "$2" = "$3" ]; then pass "$1 ($2)"; else fail "$1 : attendu '$3', obtenu '$2'"; fi; }

# shellcheck disable=SC2329 # appelée par trap EXIT
cleanup() {
    echo "== Nettoyage"
    $COMPOSE down -v --remove-orphans >/dev/null 2>&1
    docker rm -f "$MAILPIT" acl-smoke-ip-test >/dev/null 2>&1
    [ "$CREATED_NETWORK" = 1 ] && docker network rm sites_network >/dev/null 2>&1
    rm -f .env
    if [ -n "$ENV_BACKUP" ]; then mv "$ENV_BACKUP" .env; fi
}
trap cleanup EXIT

# Réseau externe attendu par le compose (existe sur le VPS)
if ! docker network inspect sites_network >/dev/null 2>&1; then
    docker network create sites_network >/dev/null
    CREATED_NETWORK=1
fi

# Serveur SMTP de test (accepte tout identifiant), joignable par le nom $MAILPIT
docker run -d --rm --name "$MAILPIT" --network sites_network \
    -e MP_SMTP_AUTH_ACCEPT_ANY=1 -e MP_SMTP_AUTH_ALLOW_INSECURE=1 "$MAILPIT_IMAGE" >/dev/null

# .env de test (le .env de développement local est mis de côté puis restauré)
if [ -f .env ]; then
    ENV_BACKUP="$(mktemp "$ROOT/.env.smoke-backup.XXXXXX")"
    mv .env "$ENV_BACKUP"
fi
sed -e "s|^APP_URL=.*|APP_URL=https://acl_web|" \
    -e "s|^MAIL_HOST=.*|MAIL_HOST=$MAILPIT|" \
    -e "s|^MAIL_PORT=.*|MAIL_PORT=1025|" \
    -e "s|^MAIL_PASSWORD=.*|MAIL_PASSWORD=smoke-test|" \
    -e "s|^CP_ROUTE=.*|CP_ROUTE=gestion-smoke|" \
    .env.production.example > .env
chmod 600 .env

# Le site (et l'app) doivent rejoindre le serveur SMTP : app n'est pas sur sites_network,
# on l'y ajoute seulement pour ce test.
connect_app_to_mailpit() { docker network connect sites_network acl_app >/dev/null 2>&1 || true; }

run_deploy() {
    SKIP_GIT_PULL=1 APP_DIR="$ROOT" HEALTH_URL="$SITE/" HEALTH_RESOLVE="" ./deploy.sh > "$1" 2>&1
}
http() { $CURL -s -o /dev/null -w '%{http_code}' -H "X-Forwarded-Proto: https" "$1"; }
mails() { docker run --rm --network sites_network "$CURL_IMAGE" -s "http://$MAILPIT:8025/api/v1/messages" | grep -o '"total":[0-9]*' | cut -d: -f2; }

LOG_DIR="$(mktemp -d)"

echo "== 1. Premier déploiement"
run_deploy "$LOG_DIR/deploy1.log"; rc=$?
check "deploy.sh (1) code de sortie" "$rc" 0
[ "$rc" = 0 ] || tail -30 "$LOG_DIR/deploy1.log"
for page in / /l-association /comprendre-le-covid-long/covid-long-pediatrique /actualites-et-ressources /contact /mentions-legales /plan-du-site /sitemap.xml /feed /gestion-smoke/auth/login; do
    check "GET $page" "$(http "$SITE$page")" 200
done
check "page inexistante" "$(http "$SITE/page-inexistante")" 404
check "/index.php redirigé" "$(http "$SITE/index.php")" 301
check "panneau absent de /cp" "$(http "$SITE/cp/auth/login")" 404

home=$($CURL -s -H "X-Forwarded-Proto: https" "$SITE/")
home_head=$(sed -n '/<head>/,/<\/head>/p' <<<"$home")
check "une seule balise title" "$(grep -o '<title' <<<"$home_head" | wc -l)" 1
check "une seule meta description" "$(grep -o 'name="description"' <<<"$home_head" | wc -l)" 1
check "un seul h1" "$(grep -o '<h1' <<<"$home" | wc -l)" 1
check "en-tête X-Robots-Tag (adresse provisoire)" "$($CURL -s -o /dev/null -D - -H "X-Forwarded-Proto: https" "$SITE/" | grep -ci '^x-robots-tag: noindex')" 1
check "robots.txt refuse tout" "$($CURL -s -H "X-Forwarded-Proto: https" "$SITE/robots.txt" | grep -c '^Disallow: /$')" 1
check "assets Vite servis par nginx" "$(http "$SITE$(grep -o '/build/assets/app-[^"]*\.css' <<<"$home" | head -1)")" 200
check "image de marque WebP" "$(http "$SITE/images/escargot-480.webp")" 200

# Images Glide de l'admin (/img/…/photo.jpg) : transmises à PHP, pas captées par la règle nginx des .jpg
glide=$($CURL -s -H "X-Forwarded-Proto: https" "$SITE/img/asset/aW1hZ2VzL3Rlc3QuanBn/test.jpg?p=webp-480&s=0")
if grep -q '<center>nginx</center>' <<<"$glide"; then fail "URL Glide captée par nginx (404 statique)"; else pass "URL Glide transmise à PHP"; fi

echo "== 1b. Planificateur (purge des messages)"
check "acl_scheduler en marche" "$(docker inspect -f '{{.State.Running}}' acl_scheduler 2>/dev/null)" true
check "acl_scheduler tourne en www-data" "$(docker exec acl_scheduler id -un 2>/dev/null)" www-data
check "purge planifiée" "$(docker exec acl_scheduler php artisan schedule:list 2>/dev/null | grep -c 'formulaires:purger')" 1
check "purge exécutable" "$(docker exec acl_scheduler php artisan formulaires:purger >/dev/null 2>&1; echo $?)" 0
check "acl_scheduler voit le contenu de production" "$(docker exec acl_scheduler sh -c 'ls content/collections/pages/accueil.md >/dev/null 2>&1 && echo oui')" oui

echo "== 2. Hôte non autorisé refusé (trustHosts)"
check "Host forgé" "$($CURL -s -o /dev/null -w '%{http_code}' -H 'Host: intrus.example' "$SITE/")" 400

echo "== 3. Contenu édité en production (volumes)"
docker exec -u www-data acl_app sh -c 'cat > content/collections/articles/2026-12-01.marqueur-smoke.md <<EOT
---
id: smoke-marqueur
blueprint: article
title: "Marqueur du smoke test"
type: actualite
rubriques:
  - actualites
excerpt: "Article créé dans le volume de production."
---
EOT
printf "%%PDF-1.4 smoke" > public/assets/documents/smoke.pdf
mkdir -p users && printf "name: Smoke\nsuper: true\npassword: x\n" > users/smoke@example.com.yaml'
docker exec -u www-data acl_app php please stache:refresh >/dev/null 2>&1
check "article ajouté en production" "$(http "$SITE/articles/marqueur-smoke")" 200
check "PDF de la médiathèque servi par nginx" "$(http "$SITE/assets/documents/smoke.pdf")" 200

echo "== 4. app recréé seul avec une autre IP : le site doit répondre"
APP_NET=$(docker inspect -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}} {{end}}' acl_app | tr ' ' '\n' | grep -v sites_network | head -1)
ip_avant=$(docker inspect -f "{{(index .NetworkSettings.Networks \"$APP_NET\").IPAddress}}" acl_app)
docker rm -f acl_app >/dev/null
docker run -d --rm --name acl-smoke-ip-test --network "$APP_NET" "$CURL_IMAGE" sleep 120 >/dev/null
$COMPOSE up -d --no-start --no-deps app >/dev/null 2>&1
tar -C "$ROOT" --owner=82 --group=82 --mode=600 -cf - .env | docker cp -a - acl_app:/var/www/html/
$COMPOSE start app >/dev/null 2>&1
ip_apres=$(docker inspect -f "{{(index .NetworkSettings.Networks \"$APP_NET\").IPAddress}}" acl_app)
if [ "$ip_avant" != "$ip_apres" ]; then pass "IP de app changée ($ip_avant → $ip_apres)"; else fail "IP de app inchangée, test non concluant"; fi
code=""; for _ in $(seq 1 10); do code=$(http "$SITE/"); [ "$code" = 200 ] && break; sleep 2; done
check "GET / après recréation de app seul" "$code" 200
docker rm -f acl-smoke-ip-test >/dev/null 2>&1

echo "== 5. Second déploiement : le contenu de production est conservé"
run_deploy "$LOG_DIR/deploy2.log"; rc=$?
check "deploy.sh (2) code de sortie" "$rc" 0
[ "$rc" = 0 ] || tail -30 "$LOG_DIR/deploy2.log"
check "article de production toujours là" "$(http "$SITE/articles/marqueur-smoke")" 200
check "PDF toujours là" "$(http "$SITE/assets/documents/smoke.pdf")" 200
check "compte admin toujours là" "$(docker exec acl_app sh -c 'ls users/smoke@example.com.yaml >/dev/null 2>&1 && echo oui')" oui

echo "== 6. Formulaire de contact envoyé par SMTP"
connect_app_to_mailpit
avant=$(mails)
# Cookies « Secure » renvoyés à la main : curl ne les renverrait pas en http.
code=$(docker run --rm --network sites_network --entrypoint sh "$CURL_IMAGE" -c '
    page=$(curl -s -D /tmp/h -H "X-Forwarded-Proto: https" http://acl_web/contact)
    cookies=$(grep -i "^set-cookie:" /tmp/h | sed -E "s/^[Ss]et-[Cc]ookie: ([^;]*).*/\1/" | tr "\n" ";" )
    jeton=$(echo "$page" | grep -o "name=\"_token\" value=\"[^\"]*\"" | head -1 | sed "s/.*value=\"//;s/\"//")
    curl -s -o /dev/null -w "%{http_code}" -X POST http://acl_web/!/forms/contact \
      -H "X-Forwarded-Proto: https" -H "Cookie: $cookies" -H "Referer: https://acl_web/contact" \
      --data-urlencode "_token=$jeton" --data-urlencode "nom=Jean Test" \
      --data-urlencode "email=jean.test@example.com" --data-urlencode "objet=information" \
      --data-urlencode "message=Smoke test du déploiement" --data-urlencode "consentement[]=accepte" \
      --data-urlencode "_redirect=/contact#confirmation"')
check "POST /!/forms/contact" "$code" 302
recu=0
for _ in $(seq 1 10); do [ "$(mails)" -gt "${avant:-0}" ] && { recu=1; break; }; sleep 1; done
check "e-mail reçu par le serveur SMTP" "$recu" 1

echo "== 7. Isolation réseau (app retiré de sites_network après le test SMTP)"
docker network disconnect sites_network acl_app >/dev/null 2>&1
$CURL -s -o /dev/null --max-time 5 "http://acl_app:9000/" >/dev/null 2>&1; rc=$?
if [ "$rc" != 0 ]; then pass "acl_app injoignable depuis sites_network (curl rc=$rc)"; else fail "acl_app joignable depuis sites_network"; fi

echo "== 8. .env invalide : le déploiement doit échouer sans couper le site"
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=true|" .env
run_deploy "$LOG_DIR/deploy-invalide.log"; rc=$?
if [ "$rc" != 0 ] && grep -q "APP_DEBUG" "$LOG_DIR/deploy-invalide.log"; then pass "deploy.sh refuse APP_DEBUG=true (rc=$rc)"; else fail "APP_DEBUG=true non détecté (rc=$rc)"; tail -5 "$LOG_DIR/deploy-invalide.log"; fi
check "site toujours en ligne après le refus" "$(http "$SITE/")" 200
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" .env

echo "== 9. Sauvegarde nocturne puis restauration"
SAUVEGARDES="$LOG_DIR/sauvegardes"
DEST="$SAUVEGARDES" GROUPE="$(id -gn)" bash deploy/backup-actioncovidlong.sh; rc=$?
check "script de sauvegarde (code de sortie)" "$rc" 0
archive=$(ls "$SAUVEGARDES"/actioncovidlong-*.tar.gz 2>/dev/null | head -1)
if [ -n "$archive" ]; then pass "archive créée ($(basename "$archive"))"; else fail "aucune archive créée"; cat "$SAUVEGARDES/backup.log" 2>/dev/null; fi
contenu_archive=$(tar tzf "$archive" 2>/dev/null)
for chemin in content/collections/articles/2026-12-01.marqueur-smoke.md assets/documents/smoke.pdf users/smoke@example.com.yaml content/globals/default/association.yaml; do
    if grep -qx "$chemin" <<<"$contenu_archive"; then pass "archive contient $chemin"; else fail "archive sans $chemin"; fi
done
if grep -q "^storage/framework\|^storage/statamic" <<<"$contenu_archive"; then fail "caches inclus dans l'archive"; else pass "caches exclus de l'archive"; fi

# Perte de données simulée, puis restauration avec la commande documentée
docker exec -u www-data acl_app rm content/collections/articles/2026-12-01.marqueur-smoke.md
docker exec -u www-data acl_app php please stache:refresh >/dev/null 2>&1
check "article supprimé avant restauration" "$(http "$SITE/articles/marqueur-smoke")" 404
$COMPOSE stop >/dev/null 2>&1
docker run --rm -v actioncovidlong_acl_content:/r/content -v actioncovidlong_acl_users:/r/users \
    -v actioncovidlong_acl_assets:/r/assets -v actioncovidlong_acl_storage:/r/storage \
    -v "$SAUVEGARDES":/b:ro alpine:3.25.0 \
    sh -c "rm -rf /r/content/* /r/users/* /r/assets/* /r/storage/forms && tar xzf /b/$(basename "$archive") -C /r && chown -R 82:82 /r" ; rc=$?
check "restauration (code de sortie)" "$rc" 0
$COMPOSE start >/dev/null 2>&1
run_deploy "$LOG_DIR/deploy-restauration.log"; rc=$?
check "deploy.sh après restauration" "$rc" 0
check "article revenu après restauration" "$(http "$SITE/articles/marqueur-smoke")" 200
check "PDF revenu après restauration" "$(http "$SITE/assets/documents/smoke.pdf")" 200

rm -rf "$LOG_DIR"
echo "== Résultat : $FAILS échec(s)"
exit "$FAILS"
