"""
Pydantic response schemas for the Radiology AI microservice.

PHI-safety: schemas contain only computed results — no patient identifiers,
filenames, or pixel data are ever included in responses.
"""

from __future__ import annotations

from typing import Any

from pydantic import BaseModel, Field


class QualityResult(BaseModel):
    is_chest_xray: bool = Field(
        description="Heuristic estimate: does the image look like a chest X-ray?"
    )
    score: float = Field(
        ge=0.0,
        le=1.0,
        description="Quality score 0–1 (resolution, contrast, aspect ratio, intensity).",
    )
    details: dict[str, Any] = Field(
        default_factory=dict,
        description="Sub-scores used to compute the final quality score.",
    )


class Finding(BaseModel):
    label: str = Field(description="Finding label (Spanish medical term).")
    prob: float = Field(ge=0.0, le=1.0, description="Sigmoid probability 0–1.")
    threshold: float = Field(
        ge=0.0,
        le=1.0,
        description="Per-label threshold above which the finding is flagged.",
    )
    flagged: bool = Field(description="True when prob >= threshold.")


class AnalyzeResponse(BaseModel):
    request_id: str = Field(description="Unique identifier for this inference request.")
    model_version: str = Field(description="Version string of the active ONNX model.")
    quality: QualityResult
    findings: list[Finding]
    heatmap: str | None = Field(
        default=None,
        description=(
            "Base-64 encoded RGBA PNG heatmap (occlusion sensitivity) aligned with the "
            "original image; present only when heatmap generation is enabled."
        ),
    )
    inference_ms: int = Field(description="Total inference wall-time in milliseconds.")
    disclaimer: str = Field(
        default=(
            "SOLO APOYO DIAGNÓSTICO — no constituye un diagnóstico clínico. "
            "El especialista es siempre responsable de la decisión final."
        )
    )


class HealthResponse(BaseModel):
    status: str
    model_version: str | None
    model_loaded: bool

