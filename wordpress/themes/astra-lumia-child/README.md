# Astra Lumia Child — Rediseño Completo por Código para Tienda Lumia

Tema hijo de **Astra** diseñado para **Tienda Lumia** con estética minimalista de e-commerce tecnológico premium, aplicado **por código** (sin editar página por página manualmente) y manteniendo intactos WordPress Core, Astra padre, la lógica de WooCommerce, Checkout Blocks, Mercado Pago/Yape y el backend de Lumia Chat.

---

## 1. Estructura de archivos del tema hijo

```text
wordpress/themes/astra-lumia-child/
├── style.css                       # Cabecera oficial del tema hijo (Template: astra)
├── theme.json                      # Paleta, tipografía y tokens base de bloques (v3)
├── functions.php                   # Assets modulares, top bar, filtro de menú, WhatsApp y patrones
├── front-page.php                  # Portada moderna full-width renderizada automáticamente por código
├── page-ofertas.php                # Plantilla "Lumia — Ofertas" lista para reutilizar Sample Page
├── assets/
│   ├── css/
│   │   ├── tokens.css              # Tokens CSS globales
│   │   ├── layout.css              # Top bar oscura, header blanco limpio, footer y botón WhatsApp
│   │   ├── home.css                # Hero full-width, categorías, destacados, marcas y beneficios
│   │   ├── woocommerce.css         # Estilos Shop, Product, Cart, Checkout (Blocks) y My account
│   │   └── chatbot.css             # Rediseño visual del widget Lumia Chat y chips rápidos
│   ├── js/
│   │   └── lumia-ui.js             # Chips de sugerencias rápidas y placeholder para Lumia Chat
│   └── img/
│       └── hero-tech.svg           # Visual tecnológico ligero (funciona 100% offline en local)
├── patterns/                       # Patrones de bloques reutilizables opcionales
└── README.md
```

---

## 2. Qué incluye el rediseño

1. **Top bar y Header moderno:**
   - Barra promocional superior oscura (`wp_body_open`).
   - Header blanco/claro translúcido con borde sutil.
   - Filtro automático del menú principal (`wp_nav_menu_objects` + fallback) para mostrar estrictamente **`Shop`, `Cart`, `My account`** en ese orden y ocultar **`Checkout`**.
2. **Portada por código (`front-page.php`):**
   - Hero full-width con visual tecnológico, título principal fuerte, subtítulo y botón CTA **`Explorar`**.
   - Categorías destacadas (toma categorías reales de WooCommerce con respaldo curado).
   - Productos destacados reales del catálogo WooCommerce (`[products limit="8" columns="4"]`).
   - Barra de marcas clicables (**ASUS, Samsung, Apple, Lenovo, Kingston, Logitech**).
   - Sección de beneficios (Garantía oficial, Envíos a todo el Perú, Mercado Pago y Yape, Asistente IA Lumia).
3. **Sample Page → Ofertas (`page-ofertas.php`):**
   - Edita **Sample Page** en WordPress Admin, cámbiale el título/slug a **Ofertas** (`/ofertas/`) y selecciona la plantilla **Lumia — Ofertas** en Atributos de página para mostrar productos reales en descuento (`[sale_products]`).
4. **WooCommerce (solo estilos):**
   - Refinamiento de Shop, Product, Cart Blocks, Checkout Blocks y My account sin tocar lógica, impuestos (18%), envíos ni pasarelas Mercado Pago / Yape / Plin.
5. **Chatbot IA "Lumia":**
   - Launcher, ventana, header, burbujas, input, botón enviar y **chips de sugerencias rápidas** (`Laptops ASUS`, `Samsung en stock`, `Precio del iPhone 16`, `SSD 1 TB`) rediseñados desde el tema hijo conservando intacta la lógica del plugin `lumia-chat`.
6. **Botón flotante de WhatsApp:**
   - Abre `https://wa.me/<NUMERO>` con mensaje inicial y está posicionado sobre el launcher de Lumia Chat sin solaparse en escritorio ni móvil (y oculto en Checkout).
   - Configura tu número real en `wp-config.php` (solo dígitos, con código de país):
     ```php
     define( 'LUMIA_WHATSAPP_NUMBER', '51987654321' );
     ```

---

## 3. Cómo probarlo localmente (Windows + Docker Desktop)

1. Inicia tu entorno local (sin usar `down -v`):
   ```powershell
   docker compose up -d
   ```
2. Copia el tema hijo al contenedor WordPress local:
   ```powershell
   docker cp .\wordpress\themes\astra-lumia-child project_lumia-wordpress-1:/var/www/html/wp-content/themes/
   docker exec project_lumia-wordpress-1 chown -R www-data:www-data /var/www/html/wp-content/themes/astra-lumia-child
   ```
3. Valida sintaxis PHP dentro del contenedor:
   ```powershell
   docker exec project_lumia-wordpress-1 sh -c 'for f in /var/www/html/wp-content/themes/astra-lumia-child/*.php /var/www/html/wp-content/themes/astra-lumia-child/patterns/*.php; do php -l "$f" || exit 1; done'
   ```
4. Entra a `http://localhost:8080/wp-admin`:
   - **Apariencia → Temas → Activar `Astra Lumia Child`**.
   - **Ajustes → Lectura:** asegúrate de tener seleccionada tu página de inicio (o portada por defecto); `front-page.php` se aplicará automáticamente al visitar `http://localhost:8080/`.
5. **Checklist de verificación en escritorio (`1280px`), tablet (`768px`) y móvil (`375px`):**
   - Top bar oscura visible + header blanco con exactamente `Shop`, `Cart`, `My account` (sin `Checkout`).
   - Portada con Hero full-width, botón `Explorar`, Categorías, Productos destacados reales, Marcas y Beneficios.
   - `Shop`, `Product`, `Cart`, `Checkout` (con IGV 18% y Mercado Pago/Yape intactos) y `My account`.
   - Widget flotante de **Lumia Chat** con chips rápidos funcionales + botón flotante de **WhatsApp** sin solaparse.

---

## 4. Reversión inmediata al tema padre Astra

- Desde WordPress Admin: **Apariencia → Temas → Activar `Astra`**.
- No se pierde ningún producto, pedido, pago ni configuración.
