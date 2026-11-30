"""Bucle del agente conversacional: Gemini (google-genai) ↔ herramientas WooCommerce."""
import asyncio
import logging
from typing import Any

from google import genai
from google.genai import errors as genai_errors
from google.genai import types

from app.config import settings
from app.tools import catalog, orders  # noqa: F401  (registra las herramientas)
from app.tools.registry import ToolContext, run_tool, schemas_for

logger = logging.getLogger("lumia.agent")

SYSTEM = """Eres Lumia, asistente virtual de {store}, una tienda peruana de tecnología en WooCommerce.
Hablas en español, con tono cercano, claro y breve.

Reglas estrictas:
1. Precios siempre en soles (S/). Muestra precio regular y precio promocional cuando el producto esté en oferta.
2. NUNCA inventes productos, especificaciones, precios, descuentos, stock, enlaces ni estados de pedido. Usa SIEMPRE las herramientas disponibles para consultar datos reales de WooCommerce.
3. Si una herramienta no devuelve resultados o falla, indícalo con honestidad y sugiere revisar el catálogo o contactar con soporte de la tienda.
4. Para comprar, orienta al cliente a abrir el enlace del producto y completar la compra mediante el carrito y checkout oficiales de la tienda. NUNCA crees ni modifiques pedidos, ni apruebes, rechaces o confirmes pagos.
5. Las consultas de estado de pedidos por chat están deshabilitadas por seguridad en esta versión. Si el cliente pregunta por un pedido o envío realizado, indícale amablemente que ingrese a 'Mi cuenta → Pedidos' en la tienda o contacte al soporte oficial.
6. Si el mensaje no está relacionado con la tienda o sus productos, redirige la conversación amablemente hacia el catálogo de {store}."""

_client: genai.Client | None = None


def get_gemini_client() -> genai.Client:
    """Inicializa el cliente oficial de google-genai de forma perezosa."""
    global _client
    if not settings.gemini_api_key:
        raise RuntimeError("GEMINI_API_KEY no está configurada.")
    if _client is None:
        _client = genai.Client(api_key=settings.gemini_api_key)
    return _client


def build_gemini_tools(role: str) -> list[types.Tool]:
    """Convierte las definiciones del registro interno al formato Tool de google-genai."""
    declarations = [
        types.FunctionDeclaration(
            name=schema["name"],
            description=schema["description"],
            parameters_json_schema=schema["input_schema"],
        )
        for schema in schemas_for(role)
    ]
    return [types.Tool(function_declarations=declarations)] if declarations else []


def _trim_history(history: list[types.Content], max_messages: int) -> list[types.Content]:
    """Recorta el historial al tamaño máximo evitando dejar turnos de herramienta huérfanos."""
    if len(history) <= max_messages:
        return history
    trimmed = history[-max_messages:]
    # Asegurar que el historial comience siempre en un mensaje de texto del usuario
    while trimmed and (
        trimmed[0].role != "user"
        or any(getattr(p, "function_response", None) is not None for p in (trimmed[0].parts or []))
    ):
        trimmed = trimmed[1:]
    return trimmed


def _normalize_tool_output(out: Any) -> dict[str, Any]:
    """Gemini exige que FunctionResponse.response sea un diccionario JSON serializable."""
    if isinstance(out, dict):
        return out
    return {"result": out}


async def run_agent(
    history: list[types.Content],
    ctx: ToolContext,
    client: genai.Client | None = None,
) -> tuple[str, list[dict[str, Any]]]:
    """Ejecuta el bucle de conversación con function calling controlado.

    Devuelve (texto_respuesta, productos_consultados_en_el_turno).
    """
    try:
        genai_client = client or get_gemini_client()
    except RuntimeError:
        logger.warning("Solicitud recibida sin GEMINI_API_KEY configurada.")
        return (
            "El asistente Lumia aún no está configurado con su clave de IA. "
            "Por favor, inténtalo más tarde o explora directamente nuestro catálogo.",
            [],
        )

    gemini_tools = build_gemini_tools(ctx.role)
    config = types.GenerateContentConfig(
        system_instruction=SYSTEM.format(store=settings.store_name),
        tools=gemini_tools,
        temperature=0.2,
        max_output_tokens=settings.gemini_max_output_tokens,
    )

    # Mantener ventana de contexto controlada antes de invocar al modelo
    history[:] = _trim_history(history, settings.max_history_messages)

    for _ in range(settings.max_tool_rounds):
        try:
            response = await asyncio.wait_for(
                genai_client.aio.models.generate_content(
                    model=settings.gemini_model,
                    contents=history,
                    config=config,
                ),
                timeout=settings.gemini_timeout_seconds,
            )
        except asyncio.TimeoutError:
            logger.error("Timeout al consultar Gemini (modelo=%s).", settings.gemini_model)
            return (
                "La consulta tardó más de lo esperado. Por favor, intenta nuevamente en unos segundos.",
                ctx.state.get("products", []),
            )
        except genai_errors.APIError as exc:
            code = getattr(exc, "code", None)
            logger.error("Error de Gemini API (status=%s).", code)
            if code == 429:
                return (
                    "En este momento hay muchas consultas simultáneas. Intenta nuevamente en un minuto.",
                    ctx.state.get("products", []),
                )
            return (
                "Hubo un inconveniente temporal con el asistente. Por favor, intenta nuevamente más tarde.",
                ctx.state.get("products", []),
            )
        except Exception as exc:
            logger.error("Error inesperado al invocar Gemini: %s", type(exc).__name__)
            return (
                "No pude procesar tu consulta en este momento. Por favor, intenta nuevamente.",
                ctx.state.get("products", []),
            )

        candidates = getattr(response, "candidates", None) or []
        if candidates and getattr(candidates[0], "content", None):
            history.append(candidates[0].content)

        function_calls = getattr(response, "function_calls", None) or []
        if not function_calls:
            text = (getattr(response, "text", None) or "").strip()
            if not text:
                text = "No pude generar una respuesta en este momento. ¿Puedes reformular tu consulta?"
            history[:] = _trim_history(history, settings.max_history_messages)
            return text, ctx.state.get("products", [])

        response_parts: list[types.Part] = []
        for fc in function_calls:
            fn_name = fc.name
            fn_args = dict(fc.args) if fc.args else {}
            out = await run_tool(fn_name, fn_args, ctx)
            response_parts.append(
                types.Part.from_function_response(
                    name=fn_name,
                    response=_normalize_tool_output(out),
                )
            )

        history.append(types.Content(role="user", parts=response_parts))

    history[:] = _trim_history(history, settings.max_history_messages)
    return (
        "Disculpa, no pude completar la consulta en los pasos permitidos. "
        "Puedes revisar el producto directamente en la tienda o escribirnos para ayudarte.",
        ctx.state.get("products", []),
    )
