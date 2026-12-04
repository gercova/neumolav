"""
Occlusion-sensitivity heatmap (model-agnostic explainability aid).

The *model input tensor* is split into a grid × grid set of patches; each patch
is replaced by the mean value and the drop in probability of the target finding
is recorded. Cost = grid² extra forward passes (default 8 × 8 = 64), independent
of the original image resolution.

The heatmap shows where the model "looks"; it is not a lesion segmentation.
"""

from __future__ import annotations

import base64
import io

import numpy as np
from PIL import Image

from app.pipeline.inference import InferenceResult, ModelBundle, preprocess, run_tensor

#: Longest side of the returned PNG (keeps the payload small).
MAX_OUTPUT_SIDE = 1024


def generate_heatmap_b64(
    arr: np.ndarray,
    bundle: ModelBundle,
    baseline: InferenceResult,
    grid: int = 8,
    target_label_index: int | None = None,
) -> str:
    """Return a transparent RGBA PNG (base64) aligned with the original image."""
    if target_label_index is None:
        candidates = [i for i, label in enumerate(bundle.labels) if label != "normal"]
        target_label_index = max(candidates, key=lambda i: baseline.probabilities[i])

    baseline_prob = baseline.probabilities[target_label_index]
    tensor = preprocess(arr, bundle)
    _, _, th, tw = tensor.shape
    fill = float(tensor.mean())
    sensitivity = np.zeros((grid, grid), dtype=np.float32)

    for row in range(grid):
        for col in range(grid):
            r0, r1 = row * th // grid, (row + 1) * th // grid
            c0, c1 = col * tw // grid, (col + 1) * tw // grid
            occluded = tensor.copy()
            occluded[:, :, r0:r1, c0:c1] = fill
            sensitivity[row, col] = max(0.0, baseline_prob - run_tensor(occluded, bundle)[target_label_index])

    if sensitivity.max() > 0:
        sensitivity /= sensitivity.max()

    h, w = arr.shape
    scale = min(1.0, MAX_OUTPUT_SIDE / max(h, w))
    out_w, out_h = max(1, int(w * scale)), max(1, int(h * scale))
    upsampled = Image.fromarray((sensitivity * 255).astype(np.uint8), mode="L").resize(
        (out_w, out_h), Image.Resampling.BILINEAR
    )

    buffer = io.BytesIO()
    Image.fromarray(_hot_rgba(np.asarray(upsampled, dtype=np.float32) / 255.0), mode="RGBA").save(buffer, format="PNG")
    return base64.b64encode(buffer.getvalue()).decode("ascii")


def _hot_rgba(arr: np.ndarray) -> np.ndarray:
    rgba = np.zeros((*arr.shape, 4), dtype=np.uint8)
    rgba[..., 0] = (arr * 255).astype(np.uint8)
    rgba[..., 1] = (np.clip(arr * 2 - 1, 0, 1) * 255).astype(np.uint8)
    rgba[..., 3] = (arr * 180).astype(np.uint8)
    return rgba
