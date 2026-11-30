"""Prueba rápida del conector WooCommerce sin LLM: python tests_smoke.py"""
import asyncio
from app.config import settings
from app.connectors.woocommerce import WooConnector


async def main():
    c = WooConnector(settings.woo_url, settings.woo_consumer_key, settings.woo_consumer_secret)
    try:
        healthy = await c.health_check()
        print("WooCommerce health_check:", healthy)
        for term in ("Samsung", "ASUS", "Apple"):
            productos = await c.search_products(term, limit=3)
            print(f"\nBúsqueda '{term}' ({len(productos)} resultados):")
            for p in productos:
                promo = f" (Oferta: S/ {p['precio_oferta_pen']})" if p["en_oferta"] else ""
                print(f"  - [{p['id']}] {p['nombre']} | S/ {p['precio_pen']}{promo} | Stock: {p['stock']} ({p['stock_estado']})")
    finally:
        await c.aclose()


if __name__ == "__main__":
    asyncio.run(main())
