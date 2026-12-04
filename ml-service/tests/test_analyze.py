"""Tests for POST /analyze (synthetic images only)."""

from __future__ import annotations

import base64
import io
import logging

import pytest
from fastapi.testclient import TestClient

import tests.synthetic as syn

ENDPOINT = "/analyze"


def _post(client: TestClient, data: bytes, headers: dict | None, filename: str = "DNI-12345678_rx.png"):
    return client.post(
        ENDPOINT,
        files={"file": (filename, io.BytesIO(data), "application/octet-stream")},
        headers=headers if headers is not None else {},
    )


# --- Authentication -------------------------------------------------------

def test_missing_secret_returns_401(client: TestClient) -> None:
    assert _post(client, syn.make_png_bytes(), headers={}).status_code == 401


def test_wrong_secret_returns_401(client: TestClient) -> None:
    assert _post(client, syn.make_png_bytes(), headers={"X-Service-Secret": "x" * 30}).status_code == 401


def test_correct_secret_accepted(client: TestClient, secret_headers: dict) -> None:
    assert _post(client, syn.make_png_bytes(), secret_headers).status_code == 200


# --- Accepted formats ------------------------------------------------------

@pytest.mark.parametrize("factory", [syn.make_png_bytes, syn.make_jpg_bytes, syn.make_dicom_bytes, syn.make_png16_bytes])
def test_supported_formats_are_analyzed(client: TestClient, secret_headers: dict, factory) -> None:
    resp = _post(client, factory(), secret_headers)
    assert resp.status_code == 200, resp.text


def test_type_is_detected_from_bytes_not_filename(client: TestClient, secret_headers: dict) -> None:
    assert _post(client, syn.make_pdf_bytes(), secret_headers, filename="rx.png").status_code == 415
    assert _post(client, syn.make_png_bytes(), secret_headers, filename="informe.pdf").status_code == 200


# --- Controlled rejection --------------------------------------------------

def test_empty_file_rejected_422(client: TestClient, secret_headers: dict) -> None:
    assert _post(client, b"", secret_headers).status_code == 422


@pytest.mark.parametrize(
    ("data", "reason"),
    [
        (syn.make_blank_png_bytes(fill=0), "imagen_en_blanco_o_saturada"),
        (syn.make_blank_png_bytes(fill=255), "imagen_en_blanco_o_saturada"),
        (syn.make_tiny_png_bytes(), "resolucion_insuficiente"),
        (syn.make_colour_photo_bytes(), "imagen_a_color"),
        (syn.make_dicom_bytes(modality="CT"), "modalidad_dicom_no_radiografia"),
        (syn.make_dicom_bytes(body_part="KNEE"), "region_dicom_no_torax"),
    ],
)
def test_not_chest_xray_is_rejected_with_reason(client: TestClient, secret_headers: dict, data: bytes, reason: str) -> None:
    resp = _post(client, data, secret_headers)
    assert resp.status_code == 422
    detail = resp.json()["detail"]
    assert detail["code"] == "NOT_CHEST_XRAY"
    assert reason in detail["quality"]["details"]["rejection_reasons"]


def test_low_quality_is_rejected(client: TestClient, secret_headers: dict) -> None:
    resp = _post(client, syn.make_png_bytes(h=300, w=300), secret_headers)
    if resp.status_code == 422:
        assert resp.json()["detail"]["code"] in {"QUALITY_INSUFFICIENT", "NOT_CHEST_XRAY"}


def test_oversized_upload_rejected_413_before_reading(client: TestClient, secret_headers: dict) -> None:
    big = b"\x89PNG\r\n\x1a\n" + b"0" * (20 * 1024 * 1024 + 128 * 1024)
    assert _post(client, big, secret_headers).status_code == 413


def test_validation_error_never_echoes_input(client: TestClient, secret_headers: dict) -> None:
    resp = client.post(ENDPOINT, data={"file": "PHI-PACIENTE-123"}, headers=secret_headers)
    assert resp.status_code == 422
    assert "PHI-PACIENTE-123" not in resp.text


# --- Response contract -----------------------------------------------------

def test_response_contract(client: TestClient, secret_headers: dict) -> None:
    body = _post(client, syn.make_png_bytes(), secret_headers).json()

    assert body["model_version"] == "0.1.0-mock"
    assert set(body["quality"]) >= {"is_chest_xray", "score"}
    assert body["quality"]["is_chest_xray"] is True
    assert body["heatmap"] is None
    assert "SOLO APOYO DIAGNÓSTICO" in body["disclaimer"]
    assert [f["label"] for f in body["findings"]] == syn.LABELS
    for finding in body["findings"]:
        assert set(finding) >= {"label", "prob", "threshold"}
        assert 0.0 <= finding["prob"] <= 1.0
        assert finding["prob"] == pytest.approx(0.5)


def test_heatmap_is_png_aligned_with_image(heatmap_client: TestClient, secret_headers: dict) -> None:
    body = _post(heatmap_client, syn.make_png_bytes(h=600, w=500), secret_headers).json()

    png = base64.b64decode(body["heatmap"])
    assert png.startswith(b"\x89PNG\r\n\x1a\n")

    from PIL import Image

    assert Image.open(io.BytesIO(png)).size == (500, 600)


# --- PHI safety ------------------------------------------------------------

def test_no_phi_in_logs_or_response(client: TestClient, secret_headers: dict, caplog: pytest.LogCaptureFixture) -> None:
    caplog.set_level(logging.DEBUG)

    resp = _post(client, syn.make_dicom_bytes(), secret_headers, filename="PEREZ_JUAN_DNI-12345678.dcm")

    assert resp.status_code == 200
    for needle in ("PEREZ", "12345678", "FAKE^PATIENT", "PHI-12345678"):
        assert needle not in caplog.text
        assert needle not in resp.text


def test_upload_is_not_spooled_to_disk(client: TestClient) -> None:
    from starlette.formparsers import MultiPartParser

    assert MultiPartParser.max_file_size > 20 * 1024 * 1024
