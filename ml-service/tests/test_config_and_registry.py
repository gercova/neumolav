"""Startup safety: settings validation and model registry integrity."""

from __future__ import annotations

import json
from pathlib import Path

import pytest
from pydantic import ValidationError

import tests.synthetic as syn
from app.config import Settings
from app.pipeline import inference


@pytest.mark.parametrize("host", ["0.0.0.0", "192.168.1.10", "example.com", "::"])
def test_non_loopback_host_is_refused(host: str) -> None:
    with pytest.raises(ValidationError):
        Settings(service_secret=syn.TEST_SECRET, host=host)


@pytest.mark.parametrize("host", ["127.0.0.1", "::1", "localhost"])
def test_loopback_host_is_accepted(host: str) -> None:
    assert Settings(service_secret=syn.TEST_SECRET, host=host).host == host


@pytest.mark.parametrize("secret", ["", "short-secret"])
def test_missing_or_short_secret_is_refused(secret: str) -> None:
    with pytest.raises(ValidationError):
        Settings(service_secret=secret)


def _write_registry(directory: Path, sha: str | None, labels: list[str] | None = None, n_outputs: int = 7) -> Path:
    real_sha = syn.write_mock_onnx(directory / "model.onnx", n_outputs=n_outputs)
    registry = directory / "registry.json"
    registry.write_text(json.dumps(syn.registry_dict("model.onnx", real_sha if sha == "real" else sha, labels)))
    return registry


def test_valid_registry_loads_and_verifies_hash(tmp_path: Path) -> None:
    bundle = inference.load_model(str(_write_registry(tmp_path, "real")))
    assert bundle.version == "0.1.0-mock"
    assert bundle.labels == tuple(syn.LABELS)
    inference.reset_bundle()


def test_missing_sha256_is_refused(tmp_path: Path) -> None:
    with pytest.raises(inference.ModelRegistryError, match="sha256"):
        inference.load_model(str(_write_registry(tmp_path, None)))


def test_tampered_model_is_refused(tmp_path: Path) -> None:
    with pytest.raises(inference.ModelRegistryError, match="mismatch"):
        inference.load_model(str(_write_registry(tmp_path, "0" * 64)))


def test_unknown_labels_are_refused(tmp_path: Path) -> None:
    labels = syn.LABELS[:-1] + ["tuberculosis"]
    with pytest.raises(inference.ModelRegistryError, match="labels"):
        inference.load_model(str(_write_registry(tmp_path, "real", labels)))


def test_output_size_must_match_labels(tmp_path: Path) -> None:
    with pytest.raises(inference.ModelRegistryError, match="output"):
        inference.load_model(str(_write_registry(tmp_path, "real", n_outputs=5)))


def test_model_path_cannot_escape_models_dir(tmp_path: Path) -> None:
    registry = _write_registry(tmp_path, "real")
    data = json.loads(registry.read_text())
    data["models"]["mock_v0_1"]["path"] = "../../etc/passwd"
    registry.write_text(json.dumps(data))
    with pytest.raises(FileNotFoundError):
        inference.load_model(str(registry))
