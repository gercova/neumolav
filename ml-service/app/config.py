"""
Pydantic-Settings configuration for the Radiology AI microservice.

All fields come from environment variables prefixed RADIOLOGY_ (or a local .env).
The service refuses to start with an insecure configuration: a missing or short
shared secret, or a non-loopback bind address.
"""

from __future__ import annotations

import ipaddress
from functools import lru_cache

from pydantic import Field, field_validator
from pydantic_settings import BaseSettings, SettingsConfigDict

MIN_SECRET_LENGTH = 24


class Settings(BaseSettings):
    """Runtime configuration — see .env.example for documentation."""

    service_secret: str = Field(default="", repr=False)
    host: str = "127.0.0.1"
    port: int = 8500
    allowed_client_hosts: list[str] = ["127.0.0.1", "::1"]
    model_registry_path: str = "models/registry.json"
    max_file_size_bytes: int = 20 * 1024 * 1024
    max_image_pixels: int = 50_000_000
    quality_min_score: float = 0.55
    quality_min_resolution: int = 256
    heatmap_enabled: bool = False
    heatmap_grid: int = 8
    max_concurrent_inferences: int = 1
    queue_wait_seconds: float = 30.0
    ort_threads: int = 2
    log_level: str = "INFO"

    model_config = SettingsConfigDict(
        env_prefix="RADIOLOGY_",
        env_file=".env",
        env_file_encoding="utf-8",
        case_sensitive=False,
        protected_namespaces=("settings_",),
    )

    @field_validator("service_secret")
    @classmethod
    def _secret_is_strong(cls, value: str) -> str:
        if len(value) < MIN_SECRET_LENGTH:
            raise ValueError(
                f"RADIOLOGY_SERVICE_SECRET es obligatorio y debe tener al menos {MIN_SECRET_LENGTH} caracteres."
            )
        return value

    @field_validator("host")
    @classmethod
    def _host_is_loopback(cls, value: str) -> str:
        if value == "localhost":
            return value
        try:
            if ipaddress.ip_address(value).is_loopback:
                return value
        except ValueError:
            pass
        raise ValueError("RADIOLOGY_HOST debe ser una dirección loopback (127.0.0.1 o ::1).")

    @field_validator("heatmap_grid", "max_concurrent_inferences", "ort_threads")
    @classmethod
    def _positive(cls, value: int) -> int:
        if value < 1:
            raise ValueError("El valor debe ser mayor o igual a 1.")
        return value


@lru_cache(maxsize=1)
def get_settings() -> Settings:
    """Return cached Settings; raises ValidationError on insecure configuration."""
    return Settings()
