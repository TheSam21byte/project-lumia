from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(env_file=".env", extra="ignore")

    anthropic_api_key: str = ""
    lumia_model: str = "claude-haiku-5-5"
    woo_url: str = "http://localhost:8080"
    woo_consumer_key: str = ""
    woo_consumer_secret: str = ""
    store_name: str = "Tienda Lumia Demo"
    max_tool_rounds: int = 5


settings = Settings()
