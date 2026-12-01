#!/usr/bin/env bash
# Project Lumia — restauración controlada en un stack nuevo (Docker + Nginx).
# No detiene otros proyectos, no borra volúmenes y NO ejecuta Caddy.
set -euo pipefail
umask 077

COMPOSE_FILE="docker-compose.prod.yml"
COMPOSE_OVERRIDE="docker-compose.nginx.yml"
BACKUP_DIR=""
OLD_URL="http://localhost:8080"
NEW_URL=""
APPLY=false

while (($#)); do
  case "$1" in
    --compose-file) COMPOSE_FILE="$2"; shift 2 ;;
    --compose-override) COMPOSE_OVERRIDE="$2"; shift 2 ;;
    --backup-dir) BACKUP_DIR="$2"; shift 2 ;;
    --old-url) OLD_URL="$2"; shift 2 ;;
    --new-url) NEW_URL="$2"; shift 2 ;;
    --apply) APPLY=true; shift ;;
    *) echo "Parámetro no reconocido: $1" >&2; exit 2 ;;
  esac
done

[[ -f .env ]] || { echo "Falta .env" >&2; exit 1; }
[[ -f "$COMPOSE_FILE" ]] || { echo "Falta $COMPOSE_FILE" >&2; exit 1; }
[[ -f "$COMPOSE_OVERRIDE" ]] || { echo "Falta $COMPOSE_OVERRIDE: se necesita para utilizar Nginx sin iniciar Caddy" >&2; exit 1; }
[[ -n "$BACKUP_DIR" && -n "$NEW_URL" ]] || { echo "Indica --backup-dir y --new-url" >&2; exit 2; }
[[ "$NEW_URL" == "https://lumiastore.duckdns.org" ]] || { echo "URL nueva inesperada: revisa --new-url" >&2; exit 1; }

COMPOSE_ARGS=(-f "$COMPOSE_FILE" -f "$COMPOSE_OVERRIDE")
dc() { docker compose "${COMPOSE_ARGS[@]}" "$@"; }
wpcli() { dc --profile ops run --rm --no-deps wpcli "$@"; }

# Una defensa adicional para no afectar nunca el Compose de BioSpot.
project="$(dc config --format json | python3 -c 'import json,sys; print(json.load(sys.stdin).get("name", ""))')"
[[ "$project" == "lumiastore" ]] || {
  echo "ABORTADO: el proyecto Docker esperado es lumiastore; el actual es: $project" >&2
  exit 1
}

SQL_FILE="$BACKUP_DIR/wordpress_db.sql"
TAR_FILE="$BACKUP_DIR/wp-content.tar.gz"
MANIFEST_FILE="$BACKUP_DIR/manifest.txt"
for f in "$SQL_FILE" "$TAR_FILE" "$MANIFEST_FILE"; do
  [[ -s "$f" ]] || { echo "Respaldo ausente o vacío: $f" >&2; exit 1; }
done

# Verificar checksums del manifiesto, sin exponer contenido del SQL.
check_hash() {
  local filename="$1" fullpath="$2" expected actual
  expected="$(awk -v name="$filename" '$1 == name && $2 == "SHA256:" {print $3}' "$MANIFEST_FILE" | head -n1)"
  [[ "$expected" =~ ^[0-9a-fA-F]{64}$ ]] || { echo "SHA256 inválido para $filename" >&2; exit 1; }
  actual="$(sha256sum "$fullpath" | awk '{print $1}')"
  [[ "${expected,,}" == "${actual,,}" ]] || { echo "SHA256 NO coincide para $filename" >&2; exit 1; }
  echo "SHA256 OK: $filename"
}
check_hash "wordpress_db.sql" "$SQL_FILE"
check_hash "wp-content.tar.gz" "$TAR_FILE"

tar -tzf "$TAR_FILE" >/dev/null
# Windows PowerShell 5.1 produce BOM con Set-Content -Encoding UTF8; no importar ese volcado.
if [[ "$(head -c 3 "$SQL_FILE" | od -An -tx1 | tr -d '[:space:]')" == "efbbbf" ]]; then
  echo "ABORTADO: el respaldo SQL incluye BOM UTF-8. Regenera el respaldo usando el script backup_local.ps1 corregido." >&2
  exit 1
fi

echo "Verificación de respaldo correcta. Proyecto Compose: $project"
if [[ "$APPLY" != true ]]; then
  echo "MODO VERIFICACIÓN: ningún dato ha sido restaurado. Para aplicar, añade --apply después de verificar que el destino está vacío."
  exit 0
fi

# El servicio WordPress y la BD deben existir y estar en ejecución en este proyecto.
dc exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" -e "SELECT 1"' >/dev/null

# Nunca importar sobre una tienda con tablas (ni sobre BioSpot).
table_count="$(dc exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -N "$MARIADB_DATABASE" -e "SHOW TABLES" | wc -l' | tr -d '[:space:]')"
[[ "$table_count" == "0" ]] || {
  echo "ABORTADO: la BD destino contiene $table_count tablas. Este script solo restaura sobre una base NUEVA y VACÍA." >&2
  exit 1
}

safety_dir="backups/pre_restore_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$safety_dir"
echo "[1/6] Creando respaldo preventivo..."
dc exec -T db sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > "$safety_dir/vps_db_before.sql"
dc exec -T wordpress tar -czf - -C /var/www/html wp-content > "$safety_dir/vps_wp_content_before.tar.gz"

echo "[2/6] Importando SQL en la base de datos de Lumia..."
dc exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "$SQL_FILE"

echo "[3/6] Restaurando wp-content sin sobrescribir el plugin montado en solo lectura..."
dc cp "$TAR_FILE" wordpress:/tmp/lumia-wp-content.tar.gz
dc exec -T wordpress sh -c '
  set -eu
  tar --exclude="wp-content/plugins/lumia-chat" \
      --exclude="wp-content/plugins/lumia-chat/*" \
      -xzf /tmp/lumia-wp-content.tar.gz -C /var/www/html
  rm -f /tmp/lumia-wp-content.tar.gz
  find /var/www/html/wp-content \
      -path /var/www/html/wp-content/plugins/lumia-chat -prune \
      -o -exec chown www-data:www-data {} +
'

echo "[4/6] Previsualización del reemplazo de URL..."
wpcli search-replace "$OLD_URL" "$NEW_URL" --all-tables --precise --dry-run --skip-columns=guid

echo "[5/6] Cambiando URL de localhost a HTTPS..."
wpcli search-replace "$OLD_URL" "$NEW_URL" --all-tables --precise --skip-columns=guid
wpcli option update home "$NEW_URL"
wpcli option update siteurl "$NEW_URL"
wpcli rewrite flush --hard
wpcli cache flush || true

echo "[6/6] Verificando tienda restaurada..."
wpcli core version
wpcli option get siteurl
wpcli post list --post_type=product --post_status=publish --format=count
wpcli option get woocommerce_cart_page_id
wpcli option get woocommerce_checkout_page_id
wpcli plugin list --status=active --fields=name,version

echo "Restauración de Lumia finalizada. Comprueba manualmente frontend, catálogo, imágenes, checkout y métodos de pago antes de habilitar tráfico público."
