"""
Neumo-LAV Radiology AI microservice.

  GET  /health   — liveness/readiness, no auth, no PHI.
  POST /analyze  — multipart image → findings probabilities (shared secret).

Guarantees:
- Loopback only: bind address validated in Settings and every request from a
  non-loopback client is rejected.
- No persistence: uploads are kept in memory (no temp files), nothing is
  written to disk, logs contain only request ids, sizes, scores and timings.
- Probabilities of radiological findings, never diagnoses.
"""

from __future__ import annotations

import asyncio
import logging
import uuid
from contextlib import asynccontextmanager
from typing import AsyncGenerator

from fastapi import Depends, FastAPI, File, HTTPException, Request, UploadFile, status
from fastapi.concurrency import run_in_threadpool
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse
from starlette.formparsers import MultiPartParser

from app.config import Settings, get_settings
from app.pipeline import heatmap as heatmap_module
from app.pipeline import inference as infer_module
from app.pipeline.inference import ModelBundle, get_bundle, load_model
from app.pipeline.loader import (
    ImageDecodeError,
    ImageTooLargeError,
    LoadedImage,
    UnsupportedFileTypeError,
    load_image,
)
from app.pipeline.quality import assess_quality
from app.schemas import AnalyzeResponse, Finding, HealthResponse
from app.security import verify_secret

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s %(levelname)s [%(name)s] %(message)s",
    datefmt="%Y-%m-%dT%H:%M:%S",
)
logger = logging.getLogger("neumo.radiology")

#: Multipart framing overhead tolerated on top of the file size limit.
_MULTIPART_OVERHEAD_BYTES = 64 * 1024

_inference_slots: asyncio.Semaphore | None = None


@asynccontextmanager
async def lifespan(_app: FastAPI) -> AsyncGenerator[None, None]:
    global _inference_slots  # noqa: PLW0603
    settings = get_settings()
    logging.getLogger().setLevel(settings.log_level.upper())

    # Keep uploads in RAM: Starlette spools parts > 1 MB to a temp file by default.
    MultiPartParser.max_file_size = settings.max_file_size_bytes + _MULTIPART_OVERHEAD_BYTES
    _inference_slots = asyncio.Semaphore(settings.max_concurrent_inferences)

    try:
        bundle = load_model(settings.model_registry_path, threads=settings.ort_threads)
        logger.info("Startup complete — model %s ready.", bundle.version)
    except Exception as exc:  # noqa: BLE001
        logger.error("Model not loaded (%s): %s. /analyze answers 503.", type(exc).__name__, exc)

    yield

    logger.info("Shutting down Radiology AI service.")


app = FastAPI(
    title="Neumo-LAV Radiology AI",
    version="1.1.0",
    docs_url=None,
    redoc_url=None,
    openapi_url=None,
    lifespan=lifespan,
)


@app.middleware("http")
async def loopback_and_size_guard(request: Request, call_next):  # type: ignore[no-untyped-def]
    settings = get_settings()
    client_host = request.client.host if request.client else ""

    if client_host not in settings.allowed_client_hosts:
        return JSONResponse(status_code=403, content={"detail": "Solo se aceptan conexiones locales."})

    if request.method == "POST":
        content_length = request.headers.get("content-length")
        if content_length is None or not content_length.isdigit():
            return JSONResponse(status_code=411, content={"detail": "Se requiere Content-Length."})
        if int(content_length) > settings.max_file_size_bytes + _MULTIPART_OVERHEAD_BYTES:
            return JSONResponse(status_code=413, content={"detail": _too_large_message(settings)})

    return await call_next(request)


@app.exception_handler(RequestValidationError)
async def validation_error_without_input(_request: Request, exc: RequestValidationError) -> JSONResponse:
    """FastAPI echoes the offending input by default; never send request data back."""
    errors = [{"loc": list(err.get("loc", [])), "msg": err.get("msg", "")} for err in exc.errors()]
    return JSONResponse(status_code=422, content={"detail": errors})


@app.get("/health", response_model=HealthResponse, tags=["ops"])
async def health() -> HealthResponse:
    bundle: ModelBundle | None = get_bundle()
    return HealthResponse(
        status="ok",
        model_version=bundle.version if bundle else None,
        model_loaded=bundle is not None,
    )


@app.post(
    "/analyze",
    response_model=AnalyzeResponse,
    response_model_exclude_none=False,
    tags=["inference"],
    dependencies=[Depends(verify_secret)],
)
async def analyze(
    file: UploadFile = File(..., description="Radiografía de tórax: DICOM, PNG o JPEG."),
    settings: Settings = Depends(get_settings),
) -> AnalyzeResponse:
    request_id = str(uuid.uuid4())

    data = await file.read(settings.max_file_size_bytes + 1)
    await file.close()

    if len(data) > settings.max_file_size_bytes:
        raise HTTPException(status.HTTP_413_REQUEST_ENTITY_TOO_LARGE, _too_large_message(settings))
    if not data:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, "El archivo está vacío.")

    try:
        image: LoadedImage = await run_in_threadpool(load_image, data, settings.max_image_pixels)
    except UnsupportedFileTypeError as exc:
        logger.info("Rejected unsupported file. req=%s bytes=%d", request_id, len(data))
        raise HTTPException(status.HTTP_415_UNSUPPORTED_MEDIA_TYPE, str(exc)) from exc
    except ImageTooLargeError as exc:
        raise HTTPException(status.HTTP_413_REQUEST_ENTITY_TOO_LARGE, str(exc)) from exc
    except ImageDecodeError as exc:
        logger.info("Rejected undecodable file. req=%s", request_id)
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, str(exc)) from exc
    finally:
        del data

    quality = assess_quality(
        image.pixels,
        min_resolution=settings.quality_min_resolution,
        source_is_grayscale=image.is_grayscale_source,
        dicom_tags=image.dicom_tags,
    )
    logger.info("Quality gate req=%s score=%.3f chest=%s", request_id, quality.score, quality.is_chest_xray)

    if not quality.is_chest_xray:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, {
            "code": "NOT_CHEST_XRAY",
            "message": "La imagen no parece ser una radiografía de tórax.",
            "quality": quality.model_dump(),
        })

    if quality.score < settings.quality_min_score:
        raise HTTPException(status.HTTP_422_UNPROCESSABLE_ENTITY, {
            "code": "QUALITY_INSUFFICIENT",
            "message": (
                f"Calidad de imagen insuficiente (score={quality.score:.2f}, "
                f"mínimo={settings.quality_min_score:.2f})."
            ),
            "quality": quality.model_dump(),
        })

    bundle = get_bundle()
    if bundle is None:
        raise HTTPException(status.HTTP_503_SERVICE_UNAVAILABLE, "El modelo de IA no está disponible.")

    assert _inference_slots is not None
    try:
        await asyncio.wait_for(_inference_slots.acquire(), timeout=settings.queue_wait_seconds)
    except asyncio.TimeoutError as exc:
        raise HTTPException(status.HTTP_503_SERVICE_UNAVAILABLE, "Servicio ocupado, reintente más tarde.") from exc

    try:
        result = await run_in_threadpool(infer_module.run_inference, image.pixels, bundle)

        heatmap_b64: str | None = None
        if settings.heatmap_enabled:
            try:
                heatmap_b64 = await run_in_threadpool(
                    heatmap_module.generate_heatmap_b64, image.pixels, bundle, result, settings.heatmap_grid
                )
            except Exception as exc:  # noqa: BLE001
                logger.warning("Heatmap failed (non-fatal): %s req=%s", type(exc).__name__, request_id)
    except Exception as exc:  # noqa: BLE001
        logger.error("Inference error: %s req=%s", type(exc).__name__, request_id)
        raise HTTPException(status.HTTP_500_INTERNAL_SERVER_ERROR, "Error interno durante la inferencia.") from exc
    finally:
        _inference_slots.release()

    logger.info("Inference done req=%s ms=%d", request_id, result.inference_ms)

    return AnalyzeResponse(
        request_id=request_id,
        model_version=bundle.version,
        quality=quality,
        findings=[
            Finding(
                label=label,
                prob=round(prob, 4),
                threshold=bundle.thresholds[label],
                flagged=prob >= bundle.thresholds[label],
            )
            for label, prob in zip(bundle.labels, result.probabilities)
        ],
        heatmap=heatmap_b64,
        inference_ms=result.inference_ms,
    )


def _too_large_message(settings: Settings) -> str:
    return f"El archivo supera el tamaño máximo permitido ({settings.max_file_size_bytes // 1024 // 1024} MB)."
