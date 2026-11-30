#!/usr/bin/env bash
# Restauración segura de Project Lumia en VPS Linux (Docker Compose + Caddy + DuckDNS)
#
# Flujo seguro obligatorio:
#   - Nunca ejecuta `docker compose down -v`.
#   - Pensado para ejecutarse sobre un stack nuevo de `docker-compose.prod.yml`.
#   - Sin `--apply`, solo valida archivos y ejecuta verificación previa sin modificar datos.
#   - Con `--apply`, crea primero un respaldo preventivo, restaura BD + wp-content,
#     ejecuta `wp search-replace --dry-run`, aplica el reemplazo respetando datos
#     serializados y verifica catálogo + páginas de carrito/checkout.
#
# Ejemplo (verificación segura):
#   ./scripts/restore_vps.sh \
#     --backup-dir ./backups/local_YYYYMMDD_HHMMSS \
#     --old-url http://localhost:8080 \
#     --new-url https://tu-subdominio.duckdns.org
#
# Ejemplo (ejecución real):
#   ./scripts/restore_vps.sh \
#     --backup-dir ./backups/local_YYYYMMDD_HHMMSS \
#     --old-url http://localhost:8080 \
#     --new-url https://tu-subdominio.duckdns.org \
#     --apply

set -euo pipefail

COMPOSE_FILE="docker-compose.prod.yml"
BACKUP_DIR=""
OLD_URL="http://localhost:8080"
NEW_URL=""
APPLY="false"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --compose-file) COMPOSE_FILE="$2"; shift 2 ;;
    --backup-dir) BACKUP_DIR="$2"; shift 2 ;;
    --old-url) OLD_URL="$2"; shift 2 ;;
    --new-url) NEW_URL="$2"; shift 2 ;;
    --apply) APPLY="true"; shift 1 ;;
    *) echo "Opción desconocida: $1" >&2; exit 1 ;;
  esac
done

if [[ -z "$BACKUP_DIR" || -z "$NEW_URL" ]]; then
  echo "Faltan parámetros obligatorios: --backup-dir y --new-url." >&2
  exit 1
fi

if [[ ! -f ".env" ]]; then
  echo "No se encontró el archivo .env en el directorio actual." >&2
  exit 1
fi

# Cargar variables necesarias desde .env sin imprimir secretos
set -a
# shellcheck disable=SC1091
source .env
set +a

DB_NAME="${DB_NAME:-wordpress}"
DB_USER="${DB_USER:-wp_lumia}"
DB_PASSWORD="${DB_PASSWORD:?Falta DB_PASSWORD en .env}"

SQL_FILE="${BACKUP_DIR}/wordpress_db.sql"
TAR_FILE="${BACKUP_DIR}/wp-content.tar.gz"
MANIFEST_FILE="${BACKUP_DIR}/manifest.txt"

if [[ ! -f "$SQL_FILE" || ! -f "$TAR_FILE" ]]; then
  echo "No se encontraron wordpress_db.sql o wp-content.tar.gz en ${BACKUP_DIR}." >&2
  exit 1
fi

echo ">> [Verificación] Archivos de respaldo encontrados:"
ls -lh "$SQL_FILE" "$TAR_FILE"
if [[ -f "$MANIFEST_FILE" ]]; then
  echo ">> Manifiesto original:"
  cat "$MANIFEST_FILE"
  echo ">> SHA256 actuales en VPS:"
  sha256sum "$SQL_FILE" "$TAR_FILE"
fi

if [[ "$APPLY" != "true" ]]; then
  echo ""
  echo "[MODO VERIFICACIÓN] No se realizó ningún cambio en la VPS."
  echo "Verifica que los hashes coincidan y que el stack destino sea nuevo."
  echo "Cuando estés listo, ejecuta nuevamente agregando --apply."
  exit 0
fi

dc() {
  docker compose -f "$COMPOSE_FILE" "$@"
}

wpcli() {
  dc --profile ops run --rm wpcli "$@"
}

SAFETY_DIR="./backups/pre_restore_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$SAFETY_DIR"

echo ">> [1/6] Respaldo preventivo del estado actual en ${SAFETY_DIR}..."
dc exec -T db sh -c "mariadb-dump --single-transaction -u'${DB_USER}' -p'${DB_PASSWORD}' '${DB_NAME}'" > "${SAFETY_DIR}/vps_db_before.sql" || true
dc exec -T wordpress tar -czf - -C /var/www/html wp-content > "${SAFETY_DIR}/vps_wp_content_before.tar.gz" || true

echo ">> [2/6] Restaurando base de datos MariaDB..."
dc exec -T db sh -c "mariadb -u'${DB_USER}' -p'${DB_PASSWORD}' '${DB_NAME}'" < "$SQL_FILE"

echo ">> [3/6] Restaurando wp-content y validando permisos www-data..."
dc cp "$TAR_FILE" wordpress:/tmp/wp-content.tar.gz
dc exec -T wordpress sh -c "
  set -e
  tar -xzf /tmp/wp-content.tar.gz -C /var/www/html
  rm -f /tmp/wp-content.tar.gz
  chown -R www-data:www-data /var/www/html/wp-content
"

echo ">> [4/6] Simulación previa de reemplazo de URLs (--dry-run, respeta datos serializados)..."
wpcli search-replace "$OLD_URL" "$NEW_URL" --all-tables --precise --dry-run

echo ">> [5/6] Aplicando reemplazo de URLs mediante WP-CLI..."
wpcli search-replace "$OLD_URL" "$NEW_URL" --all-tables --precise
wpcli option update home "$NEW_URL"
wpcli option update siteurl "$NEW_URL"
wpcli rewrite flush --hard
wpcli cache flush || true

echo ">> [6/6] Verificación de integridad post-migración:"
echo " - siteurl: $(wpcli option get siteurl)"
echo " - home:    $(wpcli option get home)"
echo " - Productos publicados: $(wpcli post list --post_type=product --post_status=publish --format=count)"
echo " - Categorías de producto: $(wpcli term list product_cat --format=count)"
echo " - Adjuntos/imágenes: $(wpcli post list --post_type=attachment --format=count)"
echo " - Página de Carrito ID:  $(wpcli option get woocommerce_cart_page_id)"
echo " - Página de Checkout ID: $(wpcli option get woocommerce_checkout_page_id)"
echo " - Plugins activos:"
wpcli plugin list --status=active --fields=name,version

echo ""
echo "Restauración finalizada. Comprueba manualmente ${NEW_URL}, imágenes, carrito, checkout y el chat Lumia."
