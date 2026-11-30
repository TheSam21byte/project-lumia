"""Contrato común de conectores de comercio electrónico."""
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
    async def get_customer_orders(self, customer_id: int, limit: int = 5) -> list[dict[str, Any]]: ...

    @abstractmethod
    async def health_check(self) -> bool: ...
