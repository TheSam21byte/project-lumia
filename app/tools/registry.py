"""Registro de herramientas: agregar una nueva = escribir una función + decorador."""
from dataclasses import dataclass, field
from typing import Any, Awaitable, Callable

from app.connectors.base import StoreConnector


@dataclass
class ToolContext:
    connector: StoreConnector
    role: str  # "cliente" | "dueno"
    state: dict[str, Any] = field(default_factory=dict)  # estado de la sesión


Handler = Callable[[ToolContext, dict], Awaitable[Any]]


@dataclass
class Tool:
    name: str
    description: str
    input_schema: dict
    handler: Handler
    roles: tuple[str, ...]


_REGISTRY: dict[str, Tool] = {}


def tool(name: str, description: str, input_schema: dict, roles=("cliente", "dueno")):
    def deco(fn: Handler) -> Handler:
        _REGISTRY[name] = Tool(name, description, input_schema, fn, tuple(roles))
        return fn

    return deco


def schemas_for(role: str) -> list[dict]:
    """Solo se exponen al LLM las herramientas permitidas para ese rol."""
    return [
        {"name": t.name, "description": t.description, "input_schema": t.input_schema}
        for t in _REGISTRY.values()
        if role in t.roles
    ]


async def run_tool(name: str, args: dict, ctx: ToolContext) -> Any:
    t = _REGISTRY.get(name)
    if not t or ctx.role not in t.roles:  # doble control: nunca confiar solo en el LLM
        return {"error": "Herramienta no disponible."}
    try:
        return await t.handler(ctx, args)
    except Exception as e:  # el LLM recibe el error y puede explicarlo o derivar
        return {"error": f"Falló la herramienta: {type(e).__name__}"}
