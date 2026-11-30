"""Herramientas de consulta de catálogo, precios promocionales y stock en WooCommerce."""
from app.tools.registry import ToolContext, tool


def _record_products(ctx: ToolContext, products: list[dict]) -> None:
    """Guarda los productos consultados en el turno para mostrarlos como tarjetas en el chat."""
    seen: dict[int, dict] = {p["id"]: p for p in ctx.state.get("products", []) if isinstance(p, dict) and "id" in p}
    for p in products:
        if isinstance(p, dict) and "id" in p:
            seen[p["id"]] = {
                "id": p["id"],
                "nombre": p["nombre"],
                "precio_pen": p.get("precio_pen"),
                "precio_regular_pen": p.get("precio_regular_pen"),
                "precio_oferta_pen": p.get("precio_oferta_pen"),
                "en_oferta": bool(p.get("en_oferta")),
                "en_stock": bool(p.get("en_stock")),
                "stock": p.get("stock"),
                "url": p.get("url"),
                "imagen": p.get("imagen"),
            }
    ctx.state["products"] = list(seen.values())[:6]


@tool(
    "buscar_productos",
    (
        "Busca productos publicados en la tienda por nombre, marca o palabra clave. "
        "Devuelve precio regular, precio promocional (si está en oferta), disponibilidad, stock y enlace."
    ),
    {
        "type": "object",
        "properties": {
            "consulta": {
                "type": "string",
                "description": "Palabra clave, marca o modelo. Ej: 'Samsung', 'ASUS Vivobook', 'iPhone 16', 'SSD'",
            },
            "limite": {
                "type": "integer",
                "description": "Cantidad máxima de resultados a devolver (entre 1 y 8).",
            },
        },
        "required": ["consulta"],
    },
)
async def buscar_productos(ctx: ToolContext, args: dict):
    consulta = str(args.get("consulta", "")).strip()
    if not consulta:
        return {"mensaje": "Indica un nombre, marca o palabra clave para buscar productos."}
    limite = int(args.get("limite", 5))
    results = await ctx.connector.search_products(consulta, limit=max(1, min(limite, 8)))
    if not results:
        return {"mensaje": f"No se encontraron productos para '{consulta}'."}
    _record_products(ctx, results)
    return {"productos": results}


@tool(
    "ver_detalle_producto",
    "Obtiene información detallada de un producto específico por su ID: precio regular, oferta, stock, descripción y enlace.",
    {
        "type": "object",
        "properties": {
            "product_id": {"type": "integer", "description": "ID numérico del producto en WooCommerce."},
        },
        "required": ["product_id"],
    },
)
async def ver_detalle_producto(ctx: ToolContext, args: dict):
    try:
        product_id = int(args["product_id"])
    except (KeyError, TypeError, ValueError):
        return {"mensaje": "El ID de producto no es válido."}
    p = await ctx.connector.get_product(product_id)
    if not p:
        return {"mensaje": "Producto no encontrado."}
    _record_products(ctx, [p])
    return p


@tool(
    "ver_stock",
    "Consulta la disponibilidad y cantidad exacta en stock de un producto por su ID (obtenido con buscar_productos).",
    {
        "type": "object",
        "properties": {
            "product_id": {"type": "integer", "description": "ID numérico del producto en WooCommerce."},
        },
        "required": ["product_id"],
    },
)
async def ver_stock(ctx: ToolContext, args: dict):
    try:
        product_id = int(args["product_id"])
    except (KeyError, TypeError, ValueError):
        return {"mensaje": "El ID de producto no es válido."}
    p = await ctx.connector.get_product(product_id)
    if not p:
        return {"mensaje": "Producto no encontrado."}
    _record_products(ctx, [p])
    return {
        "id": p["id"],
        "nombre": p["nombre"],
        "en_stock": p["en_stock"],
        "stock_estado": p["stock_estado"],
        "stock": p["stock"],
        "precio_pen": p["precio_pen"],
        "precio_regular_pen": p["precio_regular_pen"],
        "precio_oferta_pen": p["precio_oferta_pen"],
        "en_oferta": p["en_oferta"],
        "url": p["url"],
    }
