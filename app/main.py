"""API FastAPI interna de Project Lumia (consumida por WordPress mediante secreto compartido)."""
from collections import OrderedDict, deque
from contextlib import asynccontextmanager
import hmac
import logging
import time
from typing import Any

from fastapi import Depends, FastAPI, Header, HTTPException, Request, status
from fastapi.middleware.cors import CORSMiddleware
from google.genai import types
from pydantic import BaseModel, Field, field_validator

from app.agent import run_agent
from app.config import settings
from app.connectors.woocommerce import WooConnector
from app.tools.registry import ToolContext

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s %(levelname)s [%(name)s] %(message)s",
)
logger = logging.getLogger("lumia.api")


class SessionStore:
    """Almacén en memoria acotado por TTL y cantidad máxima de sesiones."""

    def __init__(self, max_sessions: int, ttl_seconds: int):
        self.max_sessions = max_sessions
        self.ttl_seconds = ttl_seconds
        self._data: OrderedDict[str, tuple[float, list[types.Content]]] = OrderedDict()

    def _evict_expired(self, now: float) -> None:
        expired = [k for k, (ts, _) in self._data.items() if now - ts > self.ttl_seconds]
        for k in expired:
            self._data.pop(k, None)

    def get_history(self, session_id: str) -> list[types.Content]:
        now = time.monotonic()
        self._evict_expired(now)
        if session_id in self._data:
            _, history = self._data.pop(session_id)
            self._data[session_id] = (now, history)
            return history
        if len(self._data) >= self.max_sessions:
            self._data.popitem(last=False)
        history: list[types.Content] = []
        self._data[session_id] = (now, history)
        return history

    def clear(self) -> None:
        self._data.clear()


class SlidingWindowRateLimiter:
    """Limitador de tasa simple por ventana deslizante en memoria."""

    def __init__(self, max_requests: int, window_seconds: int):
        self.max_requests = max_requests
        self.window_seconds = window_seconds
        self._buckets: dict[str, deque[float]] = {}

    def allow(self, key: str) -> bool:
        now = time.monotonic()
        cutoff = now - self.window_seconds
        bucket = self._buckets.setdefault(key, deque())
        while bucket and bucket[0] < cutoff:
            bucket.popleft()
        if len(bucket) >= self.max_requests:
            return False
        bucket.append(now)
        return True

    def clear(self) -> None:
        self._buckets.clear()


connector = WooConnector(
    settings.woo_url,
    settings.woo_consumer_key,
    settings.woo_consumer_secret,
    timeout=settings.woo_timeout_seconds,
)
session_store = SessionStore(settings.max_session_count, settings.session_ttl_seconds)
rate_limiter = SlidingWindowRateLimiter(settings.rate_limit_requests, settings.rate_limit_window_seconds)


@asynccontextmanager
async def lifespan(_app: FastAPI):
    logger.info(
        "Project Lumia API iniciada (modelo=%s, woo_url=%s, gemini_configurado=%s)",
        settings.gemini_model,
        settings.woo_url,
        bool(settings.gemini_api_key),
    )
    yield
    await connector.aclose()


app = FastAPI(
    title="Project Lumia API",
    version="1.0.0",
    docs_url=None if not settings.cors_origins_list and settings.lumia_internal_secret else "/docs",
    redoc_url=None,
    lifespan=lifespan,
)

# CORS restringido: vacío por defecto porque WordPress actúa como proxy interno
if settings.cors_origins_list:
    app.add_middleware(
        CORSMiddleware,
        allow_origins=settings.cors_origins_list,
        allow_methods=["POST", "GET"],
        allow_headers=["Content-Type", "X-Lumia-Secret"],
    )


def verify_internal_secret(x_lumia_secret: str | None = Header(default=None)) -> None:
    """Autentica las llamadas internas WordPress -> FastAPI mediante secreto compartido."""
    expected = settings.lumia_internal_secret
    if not expected:
        logger.error("LUMIA_INTERNAL_SECRET no está configurada en el servidor.")
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Servicio no configurado correctamente.",
        )
    if not x_lumia_secret or not hmac.compare_digest(x_lumia_secret, expected):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="No autorizado.",
        )


class ChatIn(BaseModel):
    session_id: str = Field(..., min_length=1, max_length=128, pattern=r"^[a-zA-Z0-9_-]+$")
    message: str = Field(..., min_length=1, max_length=1000)

    @field_validator("message")
    @classmethod
    def validate_message(cls, v: str) -> str:
        cleaned = v.strip()
        if not cleaned:
            raise ValueError("El mensaje no puede estar vacío.")
        if len(cleaned) > settings.max_message_chars:
            raise ValueError(f"El mensaje excede el máximo de {settings.max_message_chars} caracteres.")
        return cleaned


class ProductCard(BaseModel):
    id: int
    nombre: str
    precio_pen: str | None = None
    precio_regular_pen: str | None = None
    precio_oferta_pen: str | None = None
    en_oferta: bool = False
    en_stock: bool = False
    stock: int | None = None
    url: str | None = None
    imagen: str | None = None


class ChatOut(BaseModel):
    reply: str
    products: list[ProductCard] = Field(default_factory=list)


@app.post("/chat", response_model=ChatOut, dependencies=[Depends(verify_internal_secret)])
async def chat(body: ChatIn, request: Request):
    client_ip = request.client.host if request.client else "unknown"
    rate_key = f"{body.session_id}:{client_ip}"
    if not rate_limiter.allow(rate_key):
        raise HTTPException(
            status_code=status.HTTP_429_TOO_MANY_REQUESTS,
            detail="Has enviado demasiados mensajes. Espera un momento antes de continuar.",
            headers={"Retry-After": str(settings.rate_limit_window_seconds)},
        )

    history = session_store.get_history(body.session_id)
    history.append(types.Content(role="user", parts=[types.Part.from_text(text=body.message)]))

    # Rol fijo "cliente" (solo lectura de catálogo): se elimina la confianza en X-Lumia-Role
    ctx = ToolContext(
        connector=connector,
        role="cliente",
    )
    reply, products = await run_agent(history, ctx)
    return ChatOut(reply=reply, products=[ProductCard(**p) for p in products])


@app.get("/health")
async def health() -> dict[str, Any]:
    """Liveness check: confirma que FastAPI responde sin exponer credenciales."""
    return {"status": "ok", "service": "lumia-api"}


@app.get("/health/ready")
async def health_ready() -> dict[str, Any]:
    """Readiness check: verifica conectividad con WooCommerce y configuración básica."""
    woo_ok = await connector.health_check()
    gemini_configured = bool(settings.gemini_api_key)
    secret_configured = bool(settings.lumia_internal_secret)
    overall = "ok" if (woo_ok and gemini_configured and secret_configured) else "degraded"
    return {
        "status": overall,
        "woocommerce": "ok" if woo_ok else "error",
        "gemini_configured": gemini_configured,
        "internal_secret_configured": secret_configured,
    }
