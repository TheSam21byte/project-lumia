from app.tools.registry import ToolContext, tool


@tool(
    "buscar_productos",
    "Busca productos de la tienda por nombre o palabra clave. Devuelve precio en soles y disponibilidad.",
    {
        "type": "object",
        "properties": {"consulta": {"type": "string", "description": "Ej: 'zapatillas negras'"}},
        "required": ["consulta"],
    },
)
async def buscar_productos(ctx: ToolContext, args: dict):
    results = await ctx.connector.search_products(args["consulta"])
    return results or {"mensaje": "No se encontraron productos."}


@tool(
    "ver_stock",
    "Consulta el stock actual de un producto por su ID (obtenido con buscar_productos).",
    {
        "type": "object",
        "properties": {"product_id": {"type": "integer"}},
        "required": ["product_id"],
    },
)
async def ver_stock(ctx: ToolContext, args: dict):
    p = await ctx.connector.get_product(args["product_id"])
    if not p:
        return {"mensaje": "Producto no encontrado."}
    return {"nombre": p["nombre"], "en_stock": p["en_stock"], "stock": p["stock"]}
