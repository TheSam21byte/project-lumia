# Project Lumia — Tienda WooCommerce + Asistente IA con Gemini

**Project Lumia** integra una tienda tecnológica en **WordPress + WooCommerce** con un asistente conversacional de IA en **Python + FastAPI** impulsado por el SDK oficial **`google-genai` (Gemini)**, conectado mediante el plugin independiente **`lumia-chat`** y listo para desplegarse en una VPS Linux con **Docker Compose + Caddy + DuckDNS**.

## Arquitectura

```text
Navegador (Visitante)
   │  POST /wp-json/lumia/v1/chat  (Content-Type JSON + Origin/Referer + Rate Limit IP/Sesión + Honeypot + Nonce)
   ▼
WordPress + WooCommerce + Plugin lumia-chat
   │  POST http://lumia-api:8000/chat  (Header X-Lumia-Secret, red privada Docker)
   ▼
Backend FastAPI (lumia-api)
   ├── Google Gemini API (google-genai + Function Calling)
   └── WooCommerce REST API v3 (OAuth 1.0a en HTTP local / Basic Auth en HTTPS)
```

### Decisiones de seguridad y alcance (v1)
- **Solo lectura de catálogo en el asistente**: Lumia busca productos, precios regulares y promocionales, disponibilidad, stock y enlaces oficiales.
- **Sin creación ni consulta de pedidos por chat en v1**: tanto la creación/modificación de pedidos como la consulta de estados de pedido están deshabilitadas en v1 hasta implementar verificación completa de identidad; los clientes compran y revisan pedidos en WooCommerce (**Carrito**, **Checkout** y **Mi cuenta → Pedidos**).
- **Sin `X-Lumia-Role`**: se eliminó la confianza en encabezados de rol enviados por el cliente.
- **Sin secretos en el navegador**: `GEMINI_API_KEY`, `WOO_CONSUMER_SECRET` y `LUMIA_INTERNAL_SECRET` permanecen solo en el servidor.

---

## Instalación y ejecución local (Windows + Docker Desktop)

### 1. Mantener o levantar la tienda local (sin borrar datos)
```powershell
docker compose up -d
```
> **Importante:** Nunca ejecutes `docker compose down -v`, pues eliminaría los volúmenes `db_data` y `wp_data` con tu catálogo, impuestos, zonas de envío y configuraciones actuales.

Tienda local: `http://localhost:8080`

### 2. Preparar Python y variables de entorno
```powershell
python -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
Copy-Item .env.example .env
```

Edita `.env` (excluido en `.gitignore`) con tus valores reales:
- `GEMINI_API_KEY`: tu clave de Google AI Studio.
- `GEMINI_MODEL`: `gemini-2.5-flash` (configurable).
- `WOO_URL`: `http://localhost:8080`
- `WOO_CONSUMER_KEY` y `WOO_CONSUMER_SECRET`: tus claves REST de WooCommerce.
- `LUMIA_INTERNAL_SECRET`: cadena aleatoria larga (`python -c "import secrets; print(secrets.token_hex(32))"`).

### 3. Instalar y configurar el plugin `lumia-chat` en WooCommerce
Copia el plugin al contenedor WordPress local sin reiniciar ni perder datos:
```powershell
docker cp .\wordpress\plugins\lumia-chat project_lumia-wordpress-1:/var/www/html/wp-content/plugins/
docker exec project_lumia-wordpress-1 chown -R www-data:www-data /var/www/html/wp-content/plugins/lumia-chat
```

Para conectar el WordPress local (en Docker) con FastAPI corriendo en tu laptop Windows, agrega en `wp-config.php` (o variables de entorno del servicio `wordpress`):
```php
define( 'LUMIA_API_INTERNAL_URL', 'http://host.docker.internal:8000' );
define( 'LUMIA_INTERNAL_SECRET', 'EL_MISMO_SECRETO_DE_TU_ENV' );
```

Luego en `http://localhost:8080/wp-admin`:
1. **Plugins → Plugins instalados** → Activa **Lumia Chat (Asistente IA WooCommerce)**.
2. **Ajustes → Lumia Chat**:
   - Comprueba que `LUMIA_INTERNAL_SECRET` figure como **Configurado**.
   - Activa/desactiva el chat con la casilla **Activar Lumia Chat**.
   - Mantén marcada **Ocultar en Checkout** para no interferir con Mercado Pago / Yape.
   - Personaliza el mensaje inicial de bienvenida y el límite de mensajes por minuto.
3. Opcionalmente, inserta el shortcode `[lumia_chat]` en cualquier página de WordPress.

### 4. Iniciar FastAPI en local
```powershell
.\.venv\Scripts\uvicorn.exe app.main:app --host 0.0.0.0 --port 8000 --reload
```

Endpoints de salud:
- `http://localhost:8000/health` (liveness mínimo, sin secretos)
- `http://localhost:8000/health/ready` (conectividad WooCommerce + configuración)

### 5. Ejecutar pruebas
```powershell
# Verificación directa del conector WooCommerce local
.\.venv\Scripts\python.exe tests_smoke.py

# Suite completa de pruebas (Gemini mockeado + seguridad + WooCommerce real + Docker/Caddy)
.\.venv\Scripts\pytest.exe -v
```

---

## Despliegue en VPS (Docker Compose + Caddy + DuckDNS) y Migración
Consulta la guía completa paso a paso en [README.deploy.md](README.deploy.md).
