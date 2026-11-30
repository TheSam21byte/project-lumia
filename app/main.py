from fastapi import FastAPI, Header
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel

from app.agent import run_agent
from app.config import settings
from app.connectors.woocommerce import WooConnector
from app.tools.registry import ToolContext

app = FastAPI(title="Project Lumia", version="0.1.0")
app.add_middleware(CORSMiddleware, allow_origins=["*"], allow_methods=["*"], allow_headers=["*"])  # restringir en prod

connector = WooConnector(settings.woo_url, settings.woo_consumer_key, settings.woo_consumer_secret)
SESSIONS: dict[str, list[dict]] = {}  # prototipo: memoria. Luego: SQLite/Postgres.


class ChatIn(BaseModel):
    session_id: str
    message: str


@app.post("/chat")
async def chat(body: ChatIn, x_lumia_role: str = Header(default="cliente")):
    # Prototipo: el rol llega por header. En producción se deriva de autenticación (JWT/API key del dueño).
    role = x_lumia_role if x_lumia_role in ("cliente", "dueno") else "cliente"
    history = SESSIONS.setdefault(body.session_id, [])
    history.append({"role": "user", "content": body.message})
    reply = await run_agent(history, ToolContext(connector=connector, role=role))
    return {"reply": reply}


@app.get("/health")
async def health():
    return {"status": "ok"}
