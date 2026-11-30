"""Suite completa de pruebas para Project Lumia (WooCommerce, Gemini, seguridad, Docker y Caddy)."""
import asyncio
from pathlib import Path
from types import SimpleNamespace
from unittest.mock import AsyncMock

from fastapi.testclient import TestClient
from google.genai import types
import pytest
import yaml

from app import main as main_module
from app.agent import build_gemini_tools, run_agent
from app.config import settings
from app.connectors.base import StoreConnector
from app.connectors.woocommerce import WooConnector
from app.tools.registry import ToolContext, registered_tool_names, run_tool

ROOT = Path(__file__).resolve().parent.parent


class FakeConnector(StoreConnector):
    def __init__(self):
        self.products = [
            {
                "id": 101,
                "nombre": "ASUS Vivobook 15 X1504VA",
                "precio_pen": "2499.00",
                "precio_regular_pen": "2699.00",
                "precio_oferta_pen": "2499.00",
                "en_oferta": True,
                "en_stock": True,
                "stock_estado": "instock",
                "stock": 7,
                "descripcion": "Laptop 15.6 pulgadas",
                "url": "http://localhost:8080/producto/asus-vivobook-15/",
                "imagen": None,
            },
            {
                "id": 102,
                "nombre": "Samsung Galaxy S25 FE 256 GB",
                "precio_pen": "2699.00",
                "precio_regular_pen": "2699.00",
                "precio_oferta_pen": None,
                "en_oferta": False,
                "en_stock": True,
                "stock_estado": "instock",
                "stock": 12,
                "descripcion": "Smartphone Samsung",
                "url": "http://localhost:8080/producto/samsung-s25-fe/",
                "imagen": None,
            },
        ]

    async def search_products(self, query: str, limit: int = 5):
        q = query.lower()
        return [p for p in self.products if q in p["nombre"].lower()][:limit]

    async def get_product(self, product_id: int):
        return next((p for p in self.products if p["id"] == product_id), None)

    async def get_order(self, order_id: int):
        return None

    async def get_customer_orders(self, customer_id: int, limit: int = 5):
        return []

    async def health_check(self) -> bool:
        return True


def test_only_readonly_catalog_tools_enabled_in_v1():
    names = set(registered_tool_names("cliente"))
    assert names == {"buscar_productos", "ver_detalle_producto", "ver_stock"}
    assert "crear_pedido" not in names
    assert "estado_pedido" not in names
    assert "mis_pedidos" not in names
    # No existen herramientas privilegiadas para roles administrativos
    assert registered_tool_names("dueno") == []


def test_gemini_tools_schema_conversion():
    tools = build_gemini_tools("cliente")
    assert len(tools) == 1
    decls = tools[0].function_declarations
    assert {d.name for d in decls} == {"buscar_productos", "ver_detalle_producto", "ver_stock"}


@pytest.mark.asyncio
async def test_catalog_prices_and_stock_tools():
    ctx = ToolContext(connector=FakeConnector(), role="cliente")
    res = await run_tool("buscar_productos", {"consulta": "ASUS"}, ctx)
    assert res["productos"][0]["precio_regular_pen"] == "2699.00"
    assert res["productos"][0]["precio_oferta_pen"] == "2499.00"
    assert len(ctx.state["products"]) == 1

    stock = await run_tool("ver_stock", {"product_id": 101}, ctx)
    assert stock["en_stock"] is True
    assert stock["stock"] == 7


@pytest.mark.asyncio
async def test_gemini_function_calling_loop_with_mock():
    fc = SimpleNamespace(name="buscar_productos", args={"consulta": "ASUS"})
    first_response = SimpleNamespace(
        candidates=[
            SimpleNamespace(
                content=types.Content(
                    role="model",
                    parts=[types.Part.from_function_call(name="buscar_productos", args={"consulta": "ASUS"})],
                )
            )
        ],
        function_calls=[fc],
        text="",
    )
    second_response = SimpleNamespace(
        candidates=[
            SimpleNamespace(
                content=types.Content(
                    role="model",
                    parts=[types.Part.from_text(text="La ASUS Vivobook 15 está en oferta a S/ 2499.00 (antes S/ 2699.00) con 7 unidades.")],
                )
            )
        ],
        function_calls=[],
        text="La ASUS Vivobook 15 está en oferta a S/ 2499.00 (antes S/ 2699.00) con 7 unidades.",
    )

    mock_generate = AsyncMock(side_effect=[first_response, second_response])
    fake_client = SimpleNamespace(aio=SimpleNamespace(models=SimpleNamespace(generate_content=mock_generate)))

    history = [types.Content(role="user", parts=[types.Part.from_text(text="¿Tienen laptops ASUS?")])]
    ctx = ToolContext(connector=FakeConnector(), role="cliente")

    reply, products = await run_agent(history, ctx, client=fake_client)
    assert "ASUS Vivobook 15" in reply
    assert "2499.00" in reply
    assert mock_generate.await_count == 2
    assert len(products) == 1
    assert products[0]["id"] == 101


@pytest.mark.asyncio
async def test_gemini_timeout_handled_gracefully(monkeypatch):
    monkeypatch.setattr(settings, "gemini_timeout_seconds", 0.05)

    async def slow_generate(**_kwargs):
        await asyncio.sleep(0.5)

    fake_client = SimpleNamespace(aio=SimpleNamespace(models=SimpleNamespace(generate_content=slow_generate)))
    history = [types.Content(role="user", parts=[types.Part.from_text(text="Hola")])]
    ctx = ToolContext(connector=FakeConnector(), role="cliente")

    reply, _ = await run_agent(history, ctx, client=fake_client)
    assert "tardó" in reply.lower() or "intenta" in reply.lower()


def test_api_security_auth_rate_limit_and_health(monkeypatch):
    monkeypatch.setattr(settings, "lumia_internal_secret", "test_secret_123456")
    monkeypatch.setattr(settings, "gemini_api_key", "dummy_key_for_mock")
    monkeypatch.setattr(main_module, "connector", FakeConnector())
    main_module.session_store.clear()
    main_module.rate_limiter = main_module.SlidingWindowRateLimiter(max_requests=2, window_seconds=60)

    async def fake_run_agent(_history, ctx):
        assert ctx.role == "cliente"
        return "Respuesta mockeada de Lumia", []

    monkeypatch.setattr(main_module, "run_agent", fake_run_agent)

    client = TestClient(main_module.app)

    # Healthchecks
    r_health = client.get("/health")
    assert r_health.status_code == 200
    assert r_health.json() == {"status": "ok", "service": "lumia-api"}

    r_ready = client.get("/health/ready")
    assert r_ready.status_code == 200
    assert r_ready.json()["status"] == "ok"

    # Rechazo sin secreto / secreto inválido
    assert client.post("/chat", json={"session_id": "sess_1", "message": "Hola"}).status_code == 401
    assert (
        client.post(
            "/chat",
            headers={"X-Lumia-Secret": "wrong"},
            json={"session_id": "sess_1", "message": "Hola"},
        ).status_code
        == 401
    )

    # Validación de entrada (mensaje vacío)
    assert (
        client.post(
            "/chat",
            headers={"X-Lumia-Secret": "test_secret_123456"},
            json={"session_id": "sess_1", "message": "   "},
        ).status_code
        == 422
    )

    # Solicitudes válidas (ignorando X-Lumia-Role) hasta activar rate limit (429)
    headers = {"X-Lumia-Secret": "test_secret_123456", "X-Lumia-Role": "dueno"}
    assert client.post("/chat", headers=headers, json={"session_id": "sess_rl", "message": "1"}).status_code == 200
    assert client.post("/chat", headers=headers, json={"session_id": "sess_rl", "message": "2"}).status_code == 200
    assert client.post("/chat", headers=headers, json={"session_id": "sess_rl", "message": "3"}).status_code == 429


def test_prod_compose_and_caddy_security():
    compose_data = yaml.safe_load((ROOT / "docker-compose.prod.yml").read_text(encoding="utf-8"))
    services = compose_data["services"]

    # Verificar los 5 servicios obligatorios
    assert {"db", "wordpress", "lumia-api", "caddy", "wpcli"}.issubset(services.keys())

    # Solo Caddy publica puertos públicos (80 y 443); db, wordpress, lumia-api y wpcli NO
    for private_svc in ("db", "wordpress", "lumia-api", "wpcli"):
        assert "ports" not in services[private_svc], f"{private_svc} no debe publicar puertos públicos"
    caddy_ports = services["caddy"]["ports"]
    assert "80:80" in caddy_ports
    assert "443:443" in caddy_ports

    # Red de base de datos aislada (internal: true) y redes separadas
    networks = compose_data["networks"]
    assert networks["db_net"]["internal"] is True
    assert {"db_net", "app_net", "proxy_net"}.issubset(networks.keys())

    # Sin referencias a Coolify
    raw_compose = (ROOT / "docker-compose.prod.yml").read_text(encoding="utf-8").lower()
    assert "coolify" not in raw_compose

    # Caddyfile configurado con DOMAIN, ACME_EMAIL y proxy solo hacia wordpress:80
    caddyfile = (ROOT / "Caddyfile").read_text(encoding="utf-8")
    assert "{$DOMAIN}" in caddyfile
    assert "{$ACME_EMAIL}" in caddyfile
    assert "reverse_proxy wordpress:80" in caddyfile
    assert "lumia-api" not in caddyfile.replace("# Proxy inverso exclusivamente hacia WordPress (lumia-api permanece privada)", "")


@pytest.mark.asyncio
async def test_live_local_woocommerce_asus_and_samsung():
    """Prueba real contra WooCommerce local en http://localhost:8080 (OAuth 1.0a)."""
    if not settings.woo_consumer_key or not settings.woo_consumer_secret:
        pytest.skip("Claves WooCommerce no configuradas en .env")

    conn = WooConnector(settings.woo_url, settings.woo_consumer_key, settings.woo_consumer_secret)
    try:
        assert await conn.health_check() is True

        asus = await conn.search_products("ASUS", limit=3)
        samsung = await conn.search_products("Samsung", limit=3)
        assert len(asus) >= 1
        assert len(samsung) >= 1

        for p in (asus[0], samsung[0]):
            assert p["nombre"]
            assert p["precio_pen"]
            assert p["url"]
            detail = await conn.get_product(p["id"])
            assert detail is not None
            assert detail["id"] == p["id"]
    finally:
        await conn.aclose()
