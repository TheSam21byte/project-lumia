"""Configuración centralizada de Project Lumia cargada desde variables de entorno."""
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", extra="ignore")

    # Gemini API (solo servidor; nunca exponer al navegador ni a WordPress)
    gemini_api_key: str = ""
    gemini_model: str = "gemini-2.5-flash"
    gemini_timeout_seconds: float = 25.0
    gemini_max_output_tokens: int = 800

    # WooCommerce REST API
    woo_url: str = "http://localhost:8080"
    woo_consumer_key: str = ""
    woo_consumer_secret: str = ""
    woo_timeout_seconds: float = 15.0

    # Seguridad e integración interna WordPress -> FastAPI
    lumia_internal_secret: str = ""
    lumia_cors_origins: str = ""  # Lista separada por comas; vacío = CORS deshabilitado (proxy WP)

    # Identidad de tienda y límites operativos
    store_name: str = "Project Lumia"
    max_tool_rounds: int = 5
    max_history_messages: int = 12
    max_session_count: int = 500
    session_ttl_seconds: int = 1800
    max_message_chars: int = 1000

    # Rate limiting del backend (protección adicional al límite en WordPress)
    rate_limit_requests: int = 20
    rate_limit_window_seconds: int = 60

    @property
    def cors_origins_list(self) -> list[str]:
        return [o.strip() for o in self.lumia_cors_origins.split(",") if o.strip()]


settings = Settings()
