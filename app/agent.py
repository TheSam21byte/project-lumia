"""Bucle del agente: LLM ↔ herramientas."""
from anthropic import AsyncAnthropic

from app.config import settings
from app.tools import catalog, orders  # noqa: F401  (registra las herramientas)
from app.tools.registry import ToolContext, run_tool, schemas_for

client = AsyncAnthropic(api_key=settings.anthropic_api_key)

SYSTEM = """Eres Lumia, asistente virtual de {store}, una tienda peruana. Hablas en español, tono cercano y breve.
Reglas:
- Precios en soles (S/). Nunca inventes productos, precios, stock ni estados de pedido: usa SIEMPRE las herramientas.
- Si una herramienta no devuelve el dato, dilo y ofrece derivar con una persona.
- Para estado de pedido pide número de pedido y correo.
- Antes de crear un pedido, resume el detalle y pide confirmación explícita.
- Si no es sobre la tienda, redirige amablemente."""


async def run_agent(history: list[dict], ctx: ToolContext) -> str:
    tools = schemas_for(ctx.role)
    for _ in range(settings.max_tool_rounds):
        resp = await client.messages.create(
            model=settings.lumia_model,
            max_tokens=1000,
            system=SYSTEM.format(store=settings.store_name),
            tools=tools,
            messages=history,
        )
        history.append({"role": "assistant", "content": resp.content})
        if resp.stop_reason != "tool_use":
            return "".join(b.text for b in resp.content if b.type == "text")

        results = []
        for b in resp.content:
            if b.type == "tool_use":
                out = await run_tool(b.name, b.input, ctx)
                results.append({"type": "tool_result", "tool_use_id": b.id, "content": str(out)})
        history.append({"role": "user", "content": results})
    return "Disculpa, no pude completar la consulta. ¿Te comunico con una persona?"
