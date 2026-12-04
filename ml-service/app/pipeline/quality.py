"""
Quality gate: assess whether an image is suitable for AI-assisted chest X-ray
analysis before dispatching to the ONNX model.

The gate uses four image-statistics heuristics.  A dedicated chest-X-ray
classifier model could replace or augment these checks in a future iteration.

No PHI is logged — only scalar statistics derived from pixel values.
"""

from __future__ import annotations

from dataclasses import dataclass

import numpy as np

from app.schemas import QualityResult


@dataclass(frozen=True)
class _SubScores:
    resolution: float
    aspect_ratio: float
    contrast: float
    intensity: float


# ---------------------------------------------------------------------------
# Sub-score helpers
# ---------------------------------------------------------------------------

def _resolution_score(h: int, w: int) -> float:
    """Score ∈ [0, 1] — penalizes images below 1024 px on the short side."""
    return min(1.0, min(h, w) / 1024.0)


def _aspect_ratio_score(h: int, w: int) -> float:
    """
    Score ∈ [0, 1] — chest PA/AP views have W/H roughly in [0.60, 1.40].
    Lateral views are taller, so we widen the window to [0.40, 1.80] with
    a soft penalty outside the central window.
    """
    r = w / h
    if 0.60 <= r <= 1.40:
        return 1.0
    if 0.40 <= r < 0.60:
        return (r - 0.40) / 0.20
    if 1.40 < r <= 1.80:
        return 1.0 - (r - 1.40) / 0.40
    return 0.0


def _contrast_score(arr: np.ndarray) -> float:
    """
    Score ∈ [0, 1] — global standard deviation relative to a 'good contrast'
    reference of 0.25 (empirically observed in PA chest X-rays normalised
    to [0, 1]).  Below 0.05 the image is effectively blank.
    """
    std = float(arr.std())
    return min(1.0, std / 0.25)


def _intensity_score(arr: np.ndarray) -> float:
    """
    Score ∈ [0, 1] — penalises images whose mean is too close to 0 (all dark)
    or 1 (all bright), which typically indicates a corrupt or clipped image.
    Ideal range is [0.20, 0.80].
    """
    mean = float(arr.mean())
    if 0.20 <= mean <= 0.80:
        return 1.0
    if mean < 0.10 or mean > 0.90:
        return 0.0
    if mean < 0.20:
        return (mean - 0.10) / 0.10
    # mean > 0.80
    return (0.90 - mean) / 0.10


# ---------------------------------------------------------------------------
# Public API
# ---------------------------------------------------------------------------

#: Weights must sum to 1.0
_WEIGHTS = {
    "resolution": 0.20,
    "aspect_ratio": 0.30,
    "contrast": 0.30,
    "intensity": 0.20,
}


#: DICOM modalities used for projection radiography.
_XRAY_MODALITIES = frozenset({"CR", "DX"})

#: BodyPartExamined values accepted as thorax (DICOM defined terms + common local variants).
_CHEST_BODY_PARTS = frozenset({"CHEST", "THORAX", "TORAX", "TÓRAX", "LUNG", "PULMON"})


def assess_quality(
    arr: np.ndarray,
    min_resolution: int = 256,
    source_is_grayscale: bool = True,
    dicom_tags: dict[str, str] | None = None,
) -> QualityResult:
    """
    Return a :class:`QualityResult` for a grayscale float32 array in [0, 1].

    ``is_chest_xray`` is a conservative heuristic, not a classifier: it rejects
    colour photographs, tiny or blank images, implausible aspect ratios and DICOM
    files whose Modality / BodyPartExamined contradict a chest radiograph.
    """
    h, w = arr.shape
    dicom_tags = dicom_tags or {}

    sub = _SubScores(
        resolution=_resolution_score(h, w),
        aspect_ratio=_aspect_ratio_score(h, w),
        contrast=_contrast_score(arr),
        intensity=_intensity_score(arr),
    )

    score: float = (
        _WEIGHTS["resolution"] * sub.resolution
        + _WEIGHTS["aspect_ratio"] * sub.aspect_ratio
        + _WEIGHTS["contrast"] * sub.contrast
        + _WEIGHTS["intensity"] * sub.intensity
    )

    rejection_reasons: list[str] = []
    if min(h, w) < min_resolution:
        rejection_reasons.append("resolucion_insuficiente")
    if sub.aspect_ratio < 0.50:
        rejection_reasons.append("proporcion_no_compatible")
    if sub.contrast < 0.10:
        rejection_reasons.append("contraste_insuficiente")
    if not 0.08 <= float(arr.mean()) <= 0.92:
        rejection_reasons.append("imagen_en_blanco_o_saturada")
    if not source_is_grayscale:
        rejection_reasons.append("imagen_a_color")
    if dicom_tags.get("Modality") and dicom_tags["Modality"] not in _XRAY_MODALITIES:
        rejection_reasons.append("modalidad_dicom_no_radiografia")
    if dicom_tags.get("BodyPartExamined") and dicom_tags["BodyPartExamined"] not in _CHEST_BODY_PARTS:
        rejection_reasons.append("region_dicom_no_torax")

    return QualityResult(
        is_chest_xray=not rejection_reasons,
        score=round(score, 4),
        details={
            "resolution_score": round(sub.resolution, 4),
            "aspect_ratio_score": round(sub.aspect_ratio, 4),
            "contrast_score": round(sub.contrast, 4),
            "intensity_score": round(sub.intensity, 4),
            "dimensions_hw": [h, w],
            "rejection_reasons": rejection_reasons,
        },
    )
