"""
Request-level security.

- Shared secret in the X-Service-Secret header, compared in constant time.
  There is no "open mode": Settings refuses to load without a strong secret.
- Always 401 on a bad secret, never revealing whether one is configured.
"""

from __future__ import annotations

import hmac

from fastapi import Depends, HTTPException, Security, status
from fastapi.security.api_key import APIKeyHeader

from app.config import Settings, get_settings

SECRET_HEADER = "X-Service-Secret"

_header_scheme = APIKeyHeader(name=SECRET_HEADER, auto_error=False)


async def verify_secret(
    key: str | None = Security(_header_scheme),
    settings: Settings = Depends(get_settings),
) -> None:
    """FastAPI dependency — raises 401 when the secret is wrong or missing."""
    if key is None or not hmac.compare_digest(key.encode(), settings.service_secret.encode()):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Invalid or missing X-Service-Secret header.",
        )
