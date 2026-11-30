#!/bin/sh
set -e
cd /var/www/html

echo ">> Esperando a WordPress..."
until [ -f wp-config.php ]; do sleep 3; done
until wp db check >/dev/null 2>&1; do sleep 3; done

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="http://localhost:8080" --title="Tienda Lumia Demo" \
    --admin_user=admin --admin_password=admin123 --admin_email=admin@example.com --skip-email
  wp language core install es_PE --activate || true
  wp rewrite structure '/%postname%/' --hard
  wp plugin install woocommerce --activate

  wp option update woocommerce_currency PEN
  wp option update woocommerce_default_country PE
  wp option update woocommerce_store_address "Av. Principal 123"
  wp option update woocommerce_store_city "Lima"

  echo ">> Creando productos de ejemplo..."
  wp wc product create --user=admin --name="Zapatillas Runner Negro" --regular_price=189.90 --manage_stock=true --stock_quantity=12 --short_description="Zapatillas deportivas livianas" >/dev/null
  wp wc product create --user=admin --name="Zapatillas Urban Blanco" --regular_price=159.00 --manage_stock=true --stock_quantity=0 --short_description="Zapatillas urbanas casuales" >/dev/null
  wp wc product create --user=admin --name="Polo Algodón Pima" --regular_price=59.90 --manage_stock=true --stock_quantity=40 --short_description="Polo 100% algodón pima peruano" >/dev/null
  wp wc product create --user=admin --name="Mochila Impermeable 20L" --regular_price=119.00 --manage_stock=true --stock_quantity=5 --short_description="Mochila resistente al agua" >/dev/null
  wp wc product create --user=admin --name="Gorra Trucker" --regular_price=35.00 --manage_stock=true --stock_quantity=25 --short_description="Gorra ajustable" >/dev/null

  echo ">> Generando claves de API de WooCommerce..."
  wp eval-file /create_keys.php
fi

echo ">> Listo. Tienda: http://localhost:8080  |  Admin: http://localhost:8080/wp-admin (admin / admin123)"
