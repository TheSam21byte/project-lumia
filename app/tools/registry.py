"""Registro de herramientas: agregar una nueva = escribir una función + decorador."""
from dataclasses import dataclass, field
from typing import Any, Awaitable, Callable

from app.connectors.base import StoreConnector


@dataclass
class ToolContext:
    connector: StoreConnector
    role: str = "cliente"  # En v1 solo se habilita rol "cliente" (solo lectura)
    verified_customer_id: int | None = None
    verified_customer_email: str | None = None
    state: dict[str, Any] = field(default_factory=dict)  # estado efímero del turno (ej. productos encontrados)


Handler = Callable[[ToolContext, dict], Awaitable[Any]]


@dataclass
class Tool:
    name: str
    description: str
    input_schema: dict
    handler: Handler
    roles: tuple[str, ...]


_REGISTRY: dict[str, Tool] = {}


def tool(name: str, description: str, input_schema: dict, roles=("cliente",)):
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


def registered_tool_names(role: str = "cliente") -> list[str]:
    return [t.name for t in _REGISTRY.values() if role in t.roles]


async def run_tool(name: str, args: dict | None, ctx: ToolContext) -> Any:
    t = _REGISTRY.get(name)
    if not t or ctx.role not in t.roles:  # doble control: nunca confiar solo en el LLM
        return {"error": "Herramienta no disponible."}
    try:
        return await t.handler(ctx, args or {})
    except Exception as e:  # el LLM recibe solo el tipo de error, sin detalles internos ni secretos
        return {"error": f"No se pudo consultar la tienda en este momento ({type(e).__name__})."}
