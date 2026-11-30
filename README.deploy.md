# Project Lumia — Despliegue en VPS con Docker Compose + Caddy + DuckDNS

Esta guía detalla cómo desplegar **Project Lumia** en una VPS Linux usando **Docker Engine + Docker Compose + Caddy + DuckDNS** (sin Coolify ni orquestadores externos), migrando tu tienda local de WooCommerce de forma segura y manteniendo compatibilidad total con **Mercado Pago y Yape**.

---

## 1. Arquitectura de producción (`docker-compose.prod.yml` + `Caddyfile`)

| Servicio | Imagen | Redes | Puertos públicos | Función |
| :--- | :--- | :--- | :--- | :--- |
| `caddy` | `caddy:2.9-alpine` | `proxy_net` | `80`, `443` | Proxy inverso HTTPS automático (Let's Encrypt) hacia `wordpress:80` |
| `wordpress` | `wordpress:6.7-php8.2-apache` | `proxy_net`, `app_net`, `db_net` | Ninguno | Tienda WordPress + WooCommerce + plugin `lumia-chat` |
| `lumia-api` | `Dockerfile` (`python:3.12-slim`) | `app_net` | Ninguno | Backend FastAPI + Gemini (solo accesible desde `wordpress` en `lumia-api:8000`) |
| `db` | `mariadb:11.4` | `db_net` (`internal: true`) | Ninguno | Base de datos MariaDB aislada sin salida a Internet |
| `wpcli` | `wordpress:cli-2.11-php8.2` | `db_net` | Ninguno | Servicio auxiliar bajo demanda (`--profile ops`) para administración/migración |

### Ruta recomendada entre FastAPI y WooCommerce en producción
- **Recomendada (por defecto):** `WOO_URL=https://${DOMAIN}` — usa **HTTPS + Basic Auth** a través de Caddy, evitando redirecciones canónicas cuando `WP_HOME` es `https://${DOMAIN}`.
- **Alternativa interna:** `WOO_URL=http://wordpress` — usa **OAuth 1.0a** exclusivamente dentro de la red privada `app_net` (requiere que WordPress no redirija peticiones internas HTTP de la API REST).

---

## 2. Verificaciones previas en la VPS (antes de desplegar)

Conéctate por SSH a tu VPS Linux y verifica:

1. **Puertos 80 y 443 libres** (que no estén ocupados por Nginx, Apache u otro contenedor):
   ```bash
   sudo ss -tulpn | grep -E ':(80|443)\s' || echo "Puertos 80 y 443 disponibles"
   ```
2. **Firewall (UFW)** permitiendo SSH, HTTP y HTTPS:
   ```bash
   sudo ufw allow OpenSSH
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   sudo ufw allow 443/udp
   sudo ufw status
   ```
3. **Subdominio DuckDNS** apuntando a la IP pública de tu VPS:
   ```bash
   dig +short tu-subdominio.duckdns.org
   ```
   Debe devolver exactamente la IPv4 pública de tu VPS antes de levantar Caddy para que Let's Encrypt emita el certificado TLS sin errores.

---

## 3. Despliegue inicial en la VPS

```bash
git clone https://github.com/TheSam21byte/project-lumia.git
cd project-lumia
cp .env.example .env
nano .env
```

Completa en `.env` (con permisos `chmod 600 .env`):
- `DOMAIN=tu-subdominio.duckdns.org`
- `ACME_EMAIL=tu-correo@example.com`
- `DB_PASSWORD` y `DB_ROOT_PASSWORD` (contraseñas fuertes)
- `GEMINI_API_KEY` y `GEMINI_MODEL=gemini-2.5-flash`
- `WOO_URL=https://tu-subdominio.duckdns.org`
- `WOO_CONSUMER_KEY` y `WOO_CONSUMER_SECRET`
- `LUMIA_API_INTERNAL_URL=http://lumia-api:8000`
- `LUMIA_INTERNAL_SECRET` (generar con `openssl rand -hex 32`)
- `STORE_NAME=Project Lumia`

Valida y levanta el stack:
```bash
docker compose -f docker-compose.prod.yml config --quiet
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml ps
```

Verifica los certificados HTTPS y la salud interna (sin exponer puertos de FastAPI ni MariaDB):
```bash
docker compose -f docker-compose.prod.yml logs --tail=50 caddy
docker compose -f docker-compose.prod.yml exec lumia-api python -c "import urllib.request; print(urllib.request.urlopen('http://127.0.0.1:8000/health/ready').read().decode())"
```

---

## 4. Migración segura desde tu tienda local Windows a la VPS

> **Regla de oro:** Nunca ejecutes `docker compose down -v`. Realiza la restauración solo sobre un stack nuevo y después de verificar los respaldos.

### Paso 1: Respaldar en Windows (local)
```powershell
.\scripts\backup_local.ps1
```
Se generará `backups\local_YYYYMMDD_HHmmss\` con `wordpress_db.sql`, `wp-content.tar.gz` y `manifest.txt` (hashes SHA256).

### Paso 2: Transferir por SCP desde Windows a la VPS
```powershell
scp -r .\backups\local_YYYYMMDD_HHMMSS usuario@IP_DE_TU_VPS:~/project-lumia/backups/
```

### Paso 3: Verificación previa en la VPS (sin modificar datos)
```bash
cd ~/project-lumia
chmod +x scripts/restore_vps.sh
./scripts/restore_vps.sh \
  --backup-dir ./backups/local_YYYYMMDD_HHMMSS \
  --old-url http://localhost:8080 \
  --new-url https://tu-subdominio.duckdns.org
```
Comprueba que los SHA256 coincidan con `manifest.txt`.

### Paso 4: Restaurar en el stack nuevo (`--apply`)
```bash
./scripts/restore_vps.sh \
  --backup-dir ./backups/local_YYYYMMDD_HHMMSS \
  --old-url http://localhost:8080 \
  --new-url https://tu-subdominio.duckdns.org \
  --apply
```
El script realiza automáticamente:
1. Respaldo preventivo en `backups/pre_restore_*`.
2. Restauración de MariaDB y `wp-content` con permisos `www-data:www-data`.
3. `wp search-replace --dry-run` y luego reemplazo real respetando datos serializados de WooCommerce.
4. Verificación de `siteurl`, `home`, productos publicados, categorías, imágenes, carrito, checkout y plugins activos.

### Paso 5: Seguridad post-migración obligatoria
- Cambia la contraseña del administrador WordPress (nunca dejes `admin123` en producción).
- Genera nuevas claves REST de **Solo lectura** en **WooCommerce → Ajustes → Avanzado → API REST** y actualízalas en `.env`, luego reinicia solo `lumia-api`:
  ```bash
  docker compose -f docker-compose.prod.yml up -d --force-recreate lumia-api
  ```
- Verifica en **Ajustes → Lumia Chat** que `LUMIA_INTERNAL_SECRET` figure como **Configurado**.

---

## 5. Compatibilidad con Mercado Pago y Yape

La pasarela se gestiona exclusivamente desde el plugin oficial **`woocommerce-mercadopago`** en WordPress:
1. **Checkout HTTPS**: `WP_HOME`, `WP_SITEURL` y `FORCE_SSL_ADMIN` fuerzan HTTPS sin contenido mixto.
2. **Notificaciones IPN/Webhooks públicas**: accesibles mediante `https://${DOMAIN}` sin puertos extra.
3. **WP-Cron y REST API**: operativos para actualizar estados de pedidos automáticamente.
4. **Widget Lumia en Checkout**: mantén activa la opción **Ocultar en Checkout** en **Ajustes → Lumia Chat** para no interferir con los formularios/iframes de tarjetas o Yape.
5. **Pruebas y seguridad**:
   - Usa únicamente credenciales **Sandbox / de prueba** mientras el curso esté en evaluación.
   - Deshabilita cualquier pasarela simulada o de aprobación ficticia en **WooCommerce → Ajustes → Pagos** antes de hacer pública la tienda.
   - Lumia nunca solicita, procesa ni almacena datos de tarjetas ni tokens de pago.

---

## 6. Actualización y recuperación ante fallos

### Actualizar código de Lumia (sin tocar datos de WooCommerce)
```bash
cd ~/project-lumia
git pull origin main
docker compose -f docker-compose.prod.yml up -d --build lumia-api
```
Si actualizas el plugin `lumia-chat`, al estar montado como volumen de solo lectura (`./wordpress/plugins/lumia-chat`), los cambios se reflejan inmediatamente tras `git pull`.

### Recuperación rápida desde respaldo preventivo
```bash
# Restaurar BD desde backups/pre_restore_YYYYMMDD_HHMMSS/vps_db_before.sql
source .env
docker compose -f docker-compose.prod.yml exec -T db sh -c "mariadb -u'${DB_USER}' -p'${DB_PASSWORD}' '${DB_NAME}'" < backups/pre_restore_YYYYMMDD_HHMMSS/vps_db_before.sql
```
