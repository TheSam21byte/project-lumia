from typing import Any

import httpx

from app.connectors.base import StoreConnector


class WooConnector(StoreConnector):
    def __init__(self, url: str, key: str, secret: str):
        self.base = url.rstrip("/") + "/wp-json/wc/v3"
        # Sobre HTTP (solo local) WooCommerce exige claves como query params.
        # En producción: HTTPS + Basic Auth.
        if url.startswith("https://"):
            self.client = httpx.AsyncClient(auth=(key, secret), timeout=15)
            self._params: dict[str, str] = {}
        else:
            self.client = httpx.AsyncClient(timeout=15)
            self._params = {"consumer_key": key, "consumer_secret": secret}

    async def _get(self, path: str, **params) -> Any:
        r = await self.client.get(f"{self.base}{path}", params={**self._params, **params})
        if r.status_code == 404:
            return None
        r.raise_for_status()
        return r.json()

    @staticmethod
    def _slim_product(p: dict) -> dict:
        """Devuelve solo lo necesario al LLM (menos tokens, menos datos expuestos)."""
        return {
            "id": p["id"],
            "nombre": p["name"],
            "precio_pen": p.get("price"),
            "en_stock": p.get("stock_status") == "instock",
            "stock": p.get("stock_quantity"),
            "descripcion": p.get("short_description", "").replace("<p>", "").replace("</p>", "").strip(),
            "url": p.get("permalink"),
        }

    async def search_products(self, query: str, limit: int = 5) -> list[dict]:
        data = await self._get("/products", search=query, per_page=limit, status="publish")
        return [self._slim_product(p) for p in data or []]

    async def get_product(self, product_id: int) -> dict | None:
        p = await self._get(f"/products/{product_id}")
        return self._slim_product(p) if p else None

    async def get_order(self, order_id: int) -> dict | None:
        o = await self._get(f"/orders/{order_id}")
        if not o:
            return None
        return {
            "id": o["id"],
            "estado": o["status"],
            "total_pen": o["total"],
            "fecha": o["date_created"],
            "email": o["billing"]["email"],  # solo para verificar identidad; no se devuelve al LLM
            "items": [{"nombre": i["name"], "cantidad": i["quantity"]} for i in o["line_items"]],
            "envio": [s["method_title"] for s in o.get("shipping_lines", [])],
        }

    async def create_pending_order(self, items, customer_email, customer_name) -> dict:
        payload = {
            "status": "pending",
            "billing": {"first_name": customer_name, "email": customer_email},
            "line_items": [{"product_id": i["product_id"], "quantity": i["quantity"]} for i in items],
        }
        r = await self.client.post(f"{self.base}/orders", params=self._params, json=payload)
        r.raise_for_status()
        o = r.json()
        return {"id": o["id"], "total_pen": o["total"], "pago_url": o.get("payment_url")}
