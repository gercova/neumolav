"""Tests for GET /health and the loopback guard."""

from __future__ import annotations

from fastapi.testclient import TestClient


def test_health_reports_loaded_model_without_auth(client: TestClient) -> None:
    resp = client.get("/health")
    assert resp.status_code == 200
    assert resp.json() == {"status": "ok", "model_version": "0.1.0-mock", "model_loaded": True}


def test_docs_and_openapi_are_disabled(client: TestClient) -> None:
    for path in ("/docs", "/redoc", "/openapi.json"):
        assert client.get(path).status_code == 404


def test_non_loopback_client_is_rejected(client: TestClient) -> None:
    import anyio
    import httpx

    from app.main import app as fastapi_app

    async def call_from_remote_ip() -> int:
        transport = httpx.ASGITransport(app=fastapi_app, client=("10.0.0.5", 50000))
        async with httpx.AsyncClient(transport=transport, base_url="http://service") as remote:
            return (await remote.get("/health")).status_code

    assert anyio.run(call_from_remote_ip) == 403
