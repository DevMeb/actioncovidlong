#!/bin/bash
# Sauvegarde nocturne du contenu du site Action Covid Long (Statamic, sans base de données) :
# volumes acl_content (pages, articles, globals), acl_users (compte admin),
# acl_assets (photos, PDF) et acl_storage (messages du formulaire de contact).
# À installer en /usr/local/bin/backup-actioncovidlong.sh (root:root, 755).
# Cron : /etc/cron.d/backup-actioncovidlong (2 h 55). Conservation : 30 jours (SPEC §11).
# Journal : $DEST/backup.log. Copie hors VPS : copie-sauvegardes-vps sur le PC de Mehdi.
set -uo pipefail

PROJET="${PROJET:-actioncovidlong}"
DEST="${DEST:-/var/backups/$PROJET}"
JOURS="${JOURS:-30}"
GROUPE="${GROUPE:-mehdi}"
IMAGE="${IMAGE:-alpine:3.25.0}"
LOG="$DEST/backup.log"

umask 027
mkdir -p "$DEST"
# Dossier et journal lisibles (contrôle sans sudo) ; archives réservées à root et au groupe
chmod 755 "$DEST"
log() { echo "$(date '+%F %T') $*" >> "$LOG"; chmod 644 "$LOG"; }

for volume in content users assets storage; do
    if ! docker volume inspect "${PROJET}_acl_$volume" >/dev/null 2>&1; then
        log "ÉCHEC volume ${PROJET}_acl_$volume introuvable (Docker injoignable ou site non déployé)"; exit 1
    fi
done

f="$DEST/$PROJET-$(date +%Y%m%d-%H%M).tar.gz"
# Volumes montés en lecture seule ; caches régénérables (glide, stache, framework) exclus.
docker run --rm \
    -v "${PROJET}_acl_content:/sauvegarde/content:ro" \
    -v "${PROJET}_acl_users:/sauvegarde/users:ro" \
    -v "${PROJET}_acl_assets:/sauvegarde/assets:ro" \
    -v "${PROJET}_acl_storage:/sauvegarde/storage:ro" \
    "$IMAGE" tar czf - -C /sauvegarde content users assets storage/forms \
    > "$f.tmp" 2>>"$LOG"
rc=$?
if [ "$rc" -ne 0 ]; then
    rm -f "$f.tmp"; log "ÉCHEC tar code $rc"; exit 1
fi
if ! n=$(tar tzf "$f.tmp" 2>>"$LOG" | wc -l) || [ "$n" -lt 20 ]; then
    rm -f "$f.tmp"; log "ÉCHEC archive illisible ou presque vide ($n entrées)"; exit 1
fi
mv "$f.tmp" "$f"
chgrp "$GROUPE" "$f" 2>/dev/null
log "OK $(basename "$f") $(du -h "$f" | cut -f1) $n entrées"

find "$DEST" -maxdepth 1 -name "$PROJET-*.tar.gz" -mtime +"$JOURS" -delete
exit 0

# Restauration complète (voir docs/technique.md) :
#   cd /var/www/actioncovidlong && docker compose -p actioncovidlong -f docker-compose.prod.yml stop
#   docker run --rm -v actioncovidlong_acl_content:/r/content -v actioncovidlong_acl_users:/r/users \
#     -v actioncovidlong_acl_assets:/r/assets -v actioncovidlong_acl_storage:/r/storage \
#     -v /var/backups/actioncovidlong:/b:ro alpine:3.25.0 \
#     sh -c 'rm -rf /r/content/* /r/users/* /r/assets/* /r/storage/forms && tar xzf /b/actioncovidlong-AAAAMMJJ-HHMM.tar.gz -C /r && chown -R 82:82 /r'
#   docker compose -p actioncovidlong -f docker-compose.prod.yml start && bash deploy.sh
