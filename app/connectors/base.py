"""Contrato común de conectores: mañana PrestaShop/OpenCart implementan lo mismo."""
from abc import ABC, abstractmethod
from typing import Any


class StoreConnector(ABC):
    @abstractmethod
    async def search_products(self, query: str, limit: int = 5) -> list[dict[str, Any]]: ...

    @abstractmethod
    async def get_product(self, product_id: int) -> dict[str, Any] | None: ...

    @abstractmethod
    async def get_order(self, order_id: int) -> dict[str, Any] | None: ...

    @abstractmethod
    async def create_pending_order(
        self, items: list[dict[str, int]], customer_email: str, customer_name: str
    ) -> dict[str, Any]: ...
