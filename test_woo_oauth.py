
import asyncio
from authlib.integrations.httpx_client import AsyncOAuth1Client
from app.config import settings


async def main():
    url = settings.woo_url.rstrip("/") + "/wp-json/wc/v3/products"

    async with AsyncOAuth1Client(
        client_id=settings.woo_consumer_key,
        client_secret=settings.woo_consumer_secret,
        signature_type="QUERY",
        timeout=15,
    ) as client:
        response = await client.get(url, params={"per_page": 5})

        print("Código HTTP:", response.status_code)

        if response.status_code == 200:
            productos = response.json()
            print("Conexión exitosa con WooCommerce")
            print("Productos encontrados:", len(productos))

            for producto in productos:
                print(
                    producto["name"],
                    "- S/",
                    producto["price"]
                )
        else:
            error = response.json()
            print("Error:", error.get("code"))
            print("Mensaje:", error.get("message"))


asyncio.run(main())
