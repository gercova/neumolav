"""
Pytest fixtures: temp model directory with a mock ONNX + registry, and a
TestClient with the shared secret configured. No real patient data is used.
"""

from __future__ import annotations

import json
import os
from collections.abc import Iterator
from pathlib import Path

import pytest
from fastapi.testclient import TestClient

import tests.synthetic as syn

os.environ.setdefault("RADIOLOGY_SERVICE_SECRET", syn.TEST_SECRET)


def _configure_env(registry_path: Path, **extra: str) -> None:
    os.environ["RADIOLOGY_SERVICE_SECRET"] = syn.TEST_SECRET
    os.environ["RADIOLOGY_MODEL_REGISTRY_PATH"] = str(registry_path)
    os.environ["RADIOLOGY_ALLOWED_CLIENT_HOSTS"] = '["127.0.0.1", "::1", "testclient"]'
    os.environ["RADIOLOGY_HEATMAP_ENABLED"] = "false"
    os.environ["RADIOLOGY_LOG_LEVEL"] = "INFO"
    for key, value in extra.items():
        os.environ[f"RADIOLOGY_{key.upper()}"] = value


@pytest.fixture(scope="session")
def mock_model_dir(tmp_path_factory: pytest.TempPathFactory) -> Path:
    directory = tmp_path_factory.mktemp("models")
    sha = syn.write_mock_onnx(directory / "mock_chest_v0_1.onnx")
    (directory / "registry.json").write_text(json.dumps(syn.registry_dict("mock_chest_v0_1.onnx", sha)), encoding="utf-8")
    return directory


def _build_client(mock_model_dir: Path, **extra: str) -> Iterator[TestClient]:
    _configure_env(mock_model_dir / "registry.json", **extra)

    from app.config import get_settings
    import app.pipeline.inference as infer_mod

    get_settings.cache_clear()
    infer_mod.reset_bundle()

    from app.main import app as fastapi_app

    with TestClient(fastapi_app, raise_server_exceptions=True) as test_client:
        yield test_client

    for key in list(os.environ):
        if key.startswith("RADIOLOGY_") and key != "RADIOLOGY_SERVICE_SECRET":
            del os.environ[key]
    get_settings.cache_clear()
    infer_mod.reset_bundle()


@pytest.fixture
def client(mock_model_dir: Path) -> Iterator[TestClient]:
    yield from _build_client(mock_model_dir)


@pytest.fixture
def heatmap_client(mock_model_dir: Path) -> Iterator[TestClient]:
    yield from _build_client(mock_model_dir, heatmap_enabled="true", heatmap_grid="4")


@pytest.fixture
def secret_headers() -> dict[str, str]:
    return {"X-Service-Secret": syn.TEST_SECRET}
