"""Herramientas de pedidos — DESHABILITADAS en v1 por seguridad.

En la primera versión pública de Project Lumia:
- Las consultas de estado de pedidos están deshabilitadas hasta implementar una
  verificación completa de identidad y autorización (conocer número de pedido y
  correo NO se considera suficiente).
- La creación o modificación de pedidos y cualquier gestión de pagos están
  deshabilitadas en el asistente: toda compra se realiza mediante el carrito y
  checkout oficiales de WooCommerce (compatible con Mercado Pago y Yape).

No se registra ninguna herramienta en este módulo para v1.
"""
