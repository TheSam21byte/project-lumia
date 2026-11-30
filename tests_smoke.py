"""Prueba rápida del conector sin LLM:  python tests_smoke.py"""
import asyncio
from app.config import settings
from app.connectors.woocommerce import WooConnector


async def main():
    c = WooConnector(settings.woo_url, settings.woo_consumer_key, settings.woo_consumer_secret)
    print(await c.search_products("zapatillas"))


asyncio.run(main())
