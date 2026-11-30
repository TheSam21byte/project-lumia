"""Conector REST de WooCommerce con soporte HTTPS (Basic Auth) y HTTP local (OAuth 1.0a)."""
from html import unescape
import re
from typing import Any

import httpx

from app.connectors.base import StoreConnector

_HTML_TAG_RE = re.compile(r"<[^>]+>")


def _clean_html(text: str | None) -> str:
    if not text:
        return ""
    cleaned = _HTML_TAG_RE.sub(" ", text)
    return " ".join(unescape(cleaned).split())


class WooConnector(StoreConnector):
    def __init__(self, url: str, key: str, secret: str, timeout: float = 15.0):
        from authlib.integrations.httpx_client import AsyncOAuth1Client

        self.base = url.rstrip("/") + "/wp-json/wc/v3"

        if url.startswith("https://"):
            self.client = httpx.AsyncClient(
                auth=(key, secret),
                timeout=timeout,
            )
        else:
            # Conserva la corrección OAuth 1.0a por query string para entornos HTTP locales
            self.client = AsyncOAuth1Client(
                client_id=key,
                client_secret=secret,
                signature_type="QUERY",
                timeout=timeout,
            )

        self._params: dict[str, str] = {}

    async def _get(self, path: str, **params) -> Any:
        r = await self.client.get(f"{self.base}{path}", params={**self._params, **params})
        if r.status_code == 404:
            return None
        r.raise_for_status()
        return r.json()

    @staticmethod
    def _slim_product(p: dict) -> dict[str, Any]:
        """Devuelve solo los datos comerciales necesarios (menos tokens, menos datos expuestos)."""
        regular_price = p.get("regular_price") or p.get("price") or ""
        sale_price = p.get("sale_price") or None
        on_sale = bool(p.get("on_sale") and sale_price)
        images = p.get("images") or []
        first_image = images[0].get("src") if images and isinstance(images[0], dict) else None

        return {
            "id": p["id"],
            "nombre": p["name"],
            "precio_pen": p.get("price") or regular_price,
            "precio_regular_pen": regular_price,
            "precio_oferta_pen": sale_price if on_sale else None,
            "en_oferta": on_sale,
            "en_stock": p.get("stock_status") == "instock",
            "stock_estado": p.get("stock_status", "unknown"),
            "stock": p.get("stock_quantity"),
            "descripcion": _clean_html(p.get("short_description"))[:300],
            "url": p.get("permalink"),
            "imagen": first_image,
        }

    @staticmethod
    def _slim_order(o: dict) -> dict[str, Any]:
        return {
            "id": o["id"],
            "estado": o["status"],
            "total_pen": o["total"],
            "fecha": o["date_created"],
            "customer_id": o.get("customer_id"),
            "email": (o.get("billing") or {}).get("email", ""),  # solo validación interna; no exponer al LLM
            "items": [{"nombre": i["name"], "cantidad": i["quantity"]} for i in o.get("line_items", [])],
            "envio": [s.get("method_title", "") for s in o.get("shipping_lines", [])],
        }

    async def search_products(self, query: str, limit: int = 5) -> list[dict[str, Any]]:
        safe_limit = max(1, min(limit, 10))
        data = await self._get("/products", search=query, per_page=safe_limit, status="publish")
        return [self._slim_product(p) for p in data or []]

    async def get_product(self, product_id: int) -> dict[str, Any] | None:
        p = await self._get(f"/products/{product_id}")
        if not p or p.get("status") not in (None, "publish"):
            return None
        return self._slim_product(p)

    async def get_order(self, order_id: int) -> dict[str, Any] | None:
        o = await self._get(f"/orders/{order_id}")
        if not o:
            return None
        return self._slim_order(o)

    async def get_customer_orders(self, customer_id: int, limit: int = 5) -> list[dict[str, Any]]:
        safe_limit = max(1, min(limit, 10))
        data = await self._get("/orders", customer=customer_id, per_page=safe_limit)
        return [self._slim_order(o) for o in data or []]

    async def health_check(self) -> bool:
        try:
            data = await self._get("/products", per_page=1, status="publish")
            return isinstance(data, list)
        except Exception:
            return False

    async def aclose(self) -> None:
        await self.client.aclose()
