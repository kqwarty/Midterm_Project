from functools import lru_cache
import secrets

from pydantic import Field, SecretStr
from pydantic_settings import BaseSettings, SettingsConfigDict
from sqlalchemy import URL


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_name: str = "PaTealawa FastAPI"
    db_host: str = Field(default="127.0.0.1", validation_alias="PATEALAWA_DB_HOST")
    db_port: int = Field(default=3306, validation_alias="PATEALAWA_DB_PORT")
    db_name: str = Field(default="patealawa", validation_alias="PATEALAWA_DB_NAME")
    db_user: str = Field(default="root", validation_alias="PATEALAWA_DB_USER")
    db_password: SecretStr = Field(default=SecretStr(""), validation_alias="PATEALAWA_DB_PASSWORD")
    session_secret: SecretStr = Field(
        default_factory=lambda: SecretStr(secrets.token_urlsafe(32)),
        validation_alias="PATEALAWA_SESSION_SECRET",
    )
    session_https_only: bool = Field(default=False, validation_alias="PATEALAWA_SESSION_HTTPS_ONLY")
    cors_origins: str = Field(
        default="http://localhost,http://127.0.0.1",
        validation_alias="PATEALAWA_CORS_ORIGINS",
    )

    @property
    def database_url(self) -> URL:
        return URL.create(
            drivername="mysql+pymysql",
            username=self.db_user,
            password=self.db_password.get_secret_value(),
            host=self.db_host,
            port=self.db_port,
            database=self.db_name,
            query={"charset": "utf8mb4"},
        )


@lru_cache
def get_settings() -> Settings:
    return Settings()