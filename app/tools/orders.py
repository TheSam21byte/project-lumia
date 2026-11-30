from app.tools.registry import ToolContext, tool

MAX_ITEMS = 10
MAX_QTY = 5


@tool(
    "estado_pedido",
    "Consulta el estado de un pedido. Requiere número de pedido Y el correo con el que compró.",
    {
        "type": "object",
        "properties": {"order_id": {"type": "integer"}, "email": {"type": "string"}},
        "required": ["order_id", "email"],
    },
)
async def estado_pedido(ctx: ToolContext, args: dict):
    o = await ctx.connector.get_order(args["order_id"])
    # Mismo mensaje si no existe o el correo no coincide: no revelamos qué pedidos existen.
    if not o or o["email"].lower() != args["email"].strip().lower():
        return {"mensaje": "No encontré un pedido con esos datos."}
    o.pop("email")
    return o


@tool(
    "crear_pedido",
    "Crea un pedido en estado PENDIENTE DE PAGO y devuelve el enlace de pago. "
    "Usar solo después de que el cliente confirme productos, cantidades, nombre y correo.",
    {
        "type": "object",
        "properties": {
            "items": {
                "type": "array",
                "items": {
                    "type": "object",
                    "properties": {"product_id": {"type": "integer"}, "quantity": {"type": "integer"}},
                    "required": ["product_id", "quantity"],
                },
            },
            "nombre": {"type": "string"},
            "email": {"type": "string"},
            "cliente_confirmo": {"type": "boolean", "description": "true solo si el cliente dijo explícitamente que confirma"},
        },
        "required": ["items", "nombre", "email", "cliente_confirmo"],
    },
)
async def crear_pedido(ctx: ToolContext, args: dict):
    # Reglas de negocio en código, no en el prompt.
    if not args["cliente_confirmo"]:
        return {"mensaje": "Falta la confirmación explícita del cliente."}
    items = args["items"]
    if not items or len(items) > MAX_ITEMS or any(not (1 <= i["quantity"] <= MAX_QTY) for i in items):
        return {"mensaje": f"Cantidades inválidas (máx. {MAX_QTY} por producto, {MAX_ITEMS} productos)."}
    for i in items:  # verificar stock real antes de crear
        p = await ctx.connector.get_product(i["product_id"])
        if not p or not p["en_stock"] or (p["stock"] is not None and p["stock"] < i["quantity"]):
            return {"mensaje": f"Sin stock suficiente para el producto {i['product_id']}."}
    return await ctx.connector.create_pending_order(items, args["email"], args["nombre"])
