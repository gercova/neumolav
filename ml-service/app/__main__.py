"""
Entrypoint: ``python -m app``.

Validates the configuration (loopback host, strong secret) before starting uvicorn,
so the bind address can never come from anywhere but validated settings.
"""

from __future__ import annotations

import uvicorn

from app.config import get_settings


def main() -> None:
    settings = get_settings()
    uvicorn.run(
        "app.main:app",
        host=settings.host,
        port=settings.port,
        workers=1,
        log_level=settings.log_level.lower(),
        access_log=True,
        server_header=False,
        proxy_headers=False,
    )


if __name__ == "__main__":
    main()
