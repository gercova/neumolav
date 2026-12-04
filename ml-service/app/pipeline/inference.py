"""
ONNX model loading (versioned registry + mandatory SHA-256) and CPU inference.

- The active model is declared in models/registry.json together with its
  sha256, label order, input size/channels, normalization and thresholds.
- A model whose hash does not match, or whose output size does not match its
  label list, is never loaded.
- The bundle is immutable; switching versions = edit registry + restart.
- Probabilities and pixels are never logged.
"""

from __future__ import annotations

import hashlib
import json
import logging
import time
from dataclasses import dataclass
from pathlib import Path

import numpy as np
import onnxruntime as ort
from PIL import Image

logger = logging.getLogger(__name__)

#: Multi-label findings supported by the service. These are radiological
#: findings with a probability, never diagnoses.
FINDING_LABELS: tuple[str, ...] = (
    "consolidacion",
    "nodulo_masa",
    "cavitacion",
    "derrame_pleural",
    "neumotorax",
    "cardiomegalia",
    "normal",
)


class ModelRegistryError(ValueError):
    """The registry or the model file is invalid; the model must not be served."""


@dataclass(frozen=True)
class ModelBundle:
    session: ort.InferenceSession
    key: str
    version: str
    input_name: str
    output_name: str
    input_size: tuple[int, int]
    channels: int
    mean: float
    std: float
    labels: tuple[str, ...]
    thresholds: dict[str, float]
    outputs_logits: bool
    sha256: str


@dataclass(frozen=True)
class InferenceResult:
    probabilities: list[float]
    inference_ms: int


_bundle: ModelBundle | None = None


def get_bundle() -> ModelBundle | None:
    return _bundle


def reset_bundle() -> None:
    global _bundle  # noqa: PLW0603
    _bundle = None


def load_model(registry_path: str = "models/registry.json", threads: int = 2) -> ModelBundle:
    """Load and cache the active model. Raises FileNotFoundError or ModelRegistryError."""
    global _bundle  # noqa: PLW0603

    reg_path = Path(registry_path)
    if not reg_path.exists():
        raise FileNotFoundError(f"Model registry not found: {reg_path}")

    registry: dict = json.loads(reg_path.read_text(encoding="utf-8"))
    active_key = str(registry.get("active", ""))
    entry: dict | None = registry.get("models", {}).get(active_key)
    if not active_key or entry is None:
        raise ModelRegistryError(f"Active model '{active_key}' not found in registry.")

    model_path = reg_path.parent / Path(str(entry.get("path", ""))).name
    if not model_path.is_file():
        raise FileNotFoundError(f"ONNX model file not found: {model_path.name}")

    expected_sha = str(entry.get("sha256") or "").lower()
    if len(expected_sha) != 64:
        raise ModelRegistryError(f"Model '{active_key}' has no valid sha256 in the registry.")

    actual_sha = _sha256_of(model_path)
    if actual_sha != expected_sha:
        raise ModelRegistryError(
            f"SHA-256 mismatch for model '{active_key}': expected {expected_sha}, got {actual_sha}."
        )

    labels = tuple(entry.get("labels") or FINDING_LABELS)
    if sorted(labels) != sorted(FINDING_LABELS):
        raise ModelRegistryError(f"Model '{active_key}' labels must be exactly {list(FINDING_LABELS)}.")

    channels = int(entry.get("channels", 1))
    if channels not in (1, 3):
        raise ModelRegistryError("channels must be 1 or 3.")

    opts = ort.SessionOptions()
    opts.inter_op_num_threads = threads
    opts.intra_op_num_threads = threads
    opts.graph_optimization_level = ort.GraphOptimizationLevel.ORT_ENABLE_ALL
    opts.log_severity_level = 3

    session = ort.InferenceSession(str(model_path), sess_options=opts, providers=["CPUExecutionProvider"])

    output_shape = session.get_outputs()[0].shape
    if output_shape and isinstance(output_shape[-1], int) and output_shape[-1] != len(labels):
        raise ModelRegistryError(
            f"Model output has {output_shape[-1]} values but the registry declares {len(labels)} labels."
        )

    raw_size = entry.get("input_size", [512, 512])
    thresholds = {label: float(entry.get("thresholds", {}).get(label, 0.5)) for label in labels}

    _bundle = ModelBundle(
        session=session,
        key=active_key,
        version=str(entry.get("version", active_key)),
        input_name=session.get_inputs()[0].name,
        output_name=session.get_outputs()[0].name,
        input_size=(int(raw_size[0]), int(raw_size[1])),
        channels=channels,
        mean=float(entry.get("mean", 0.5)),
        std=float(entry.get("std", 0.5)),
        labels=labels,
        thresholds=thresholds,
        outputs_logits=str(entry.get("output_activation", "logits")) == "logits",
        sha256=actual_sha,
    )

    logger.info("Model loaded and verified: key=%s version=%s", active_key, _bundle.version)
    return _bundle


def preprocess(arr: np.ndarray, bundle: ModelBundle) -> np.ndarray:
    """(H, W) float [0, 1] → model tensor (1, C, h, w), resized and z-normalized."""
    h, w = bundle.input_size
    pil_img = Image.fromarray(np.clip(arr * 255.0, 0, 255).astype(np.uint8), mode="L")
    resized = np.asarray(pil_img.resize((w, h), Image.Resampling.BILINEAR), dtype=np.float32) / 255.0
    normalized = (resized - bundle.mean) / (bundle.std + 1e-8)
    tensor = np.repeat(normalized[np.newaxis, np.newaxis, :, :], bundle.channels, axis=1)
    return tensor.astype(np.float32)


def run_tensor(tensor: np.ndarray, bundle: ModelBundle) -> list[float]:
    """Run an already preprocessed tensor and return one probability per label."""
    output: np.ndarray = bundle.session.run([bundle.output_name], {bundle.input_name: tensor})[0]
    values = output.reshape(-1).astype(np.float64)
    probabilities = _sigmoid(values) if bundle.outputs_logits else np.clip(values, 0.0, 1.0)
    return probabilities.tolist()


def run_inference(arr: np.ndarray, bundle: ModelBundle) -> InferenceResult:
    tensor = preprocess(arr, bundle)
    t0 = time.monotonic()
    probabilities = run_tensor(tensor, bundle)
    return InferenceResult(probabilities=probabilities, inference_ms=max(1, int((time.monotonic() - t0) * 1000)))


def _sigmoid(x: np.ndarray) -> np.ndarray:
    return 1.0 / (1.0 + np.exp(-x))


def _sha256_of(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(65536), b""):
            digest.update(chunk)
    return digest.hexdigest()
