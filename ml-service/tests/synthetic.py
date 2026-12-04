"""
Synthetic image and ONNX model factories for the test suite.

No real patient data is used anywhere in this module.
"""

from __future__ import annotations

import hashlib
import io
from pathlib import Path

import numpy as np
from PIL import Image

try:
    import onnx
    import onnx.helper as helper

    _ONNX_AVAILABLE = True
except ImportError:
    _ONNX_AVAILABLE = False


# ---------------------------------------------------------------------------
# Image factories
# ---------------------------------------------------------------------------

def _gradient_array(h: int, w: int, min_val: float = 0.1, max_val: float = 0.9) -> np.ndarray:
    """Return a float32 (H, W) gradient that passes quality checks."""
    col_grad = np.linspace(min_val, max_val, w, dtype=np.float32)
    return np.tile(col_grad, (h, 1))


LABELS = ["consolidacion", "nodulo_masa", "cavitacion", "derrame_pleural", "neumotorax", "cardiomegalia", "normal"]

TEST_SECRET = "test-secret-0123456789abcdef"


def registry_dict(model_file: str, sha: str | None, labels: list[str] | None = None) -> dict:
    """Registry JSON for a single active mock model."""
    labels = labels or LABELS
    return {
        "active": "mock_v0_1",
        "models": {
            "mock_v0_1": {
                "version": "0.1.0-mock",
                "path": model_file,
                "sha256": sha,
                "labels": labels,
                "input_size": [512, 512],
                "channels": 1,
                "mean": 0.5,
                "std": 0.5,
                "output_activation": "logits",
                "thresholds": {label: 0.5 for label in labels},
            }
        },
    }


def make_png_bytes(h: int = 512, w: int = 512) -> bytes:
    """Return bytes of a synthetic chest-like PNG image."""
    arr = _gradient_array(h, w)
    pil = Image.fromarray((arr * 255).astype(np.uint8), mode="L")
    buf = io.BytesIO()
    pil.save(buf, format="PNG")
    return buf.getvalue()


def make_jpg_bytes(h: int = 512, w: int = 512, quality: int = 85) -> bytes:
    """Return bytes of a synthetic chest-like JPEG image."""
    arr = _gradient_array(h, w)
    pil = Image.fromarray((arr * 255).astype(np.uint8), mode="L")
    buf = io.BytesIO()
    pil.save(buf, format="JPEG", quality=quality)
    return buf.getvalue()


def make_blank_png_bytes(h: int = 512, w: int = 512, fill: int = 0) -> bytes:
    """Return bytes of a blank (all-black or all-white) PNG image."""
    pil = Image.fromarray(np.full((h, w), fill, dtype=np.uint8), mode="L")
    buf = io.BytesIO()
    pil.save(buf, format="PNG")
    return buf.getvalue()


def make_tiny_png_bytes(h: int = 32, w: int = 32) -> bytes:
    """Return bytes of a very small PNG (fails resolution quality check)."""
    return make_png_bytes(h, w)


def make_dicom_bytes(
    h: int = 512,
    w: int = 512,
    modality: str = "CR",
    body_part: str | None = "CHEST",
    photometric: str = "MONOCHROME2",
) -> bytes:
    """Return bytes of a synthetic uncompressed DICOM with a horizontal gradient.

    Patient tags are filled with obviously fake values so tests can assert they
    never leak into responses or logs.
    """
    from pydicom.dataset import FileDataset, FileMetaDataset
    from pydicom.uid import ExplicitVRLittleEndian, generate_uid

    file_meta = FileMetaDataset()
    file_meta.MediaStorageSOPClassUID = "1.2.840.10008.5.1.4.1.1.1"
    file_meta.MediaStorageSOPInstanceUID = generate_uid()
    file_meta.TransferSyntaxUID = ExplicitVRLittleEndian
    file_meta.ImplementationClassUID = generate_uid()

    ds = FileDataset("", {}, file_meta=file_meta, preamble=b"\x00" * 128)
    ds.SOPClassUID = file_meta.MediaStorageSOPClassUID
    ds.SOPInstanceUID = file_meta.MediaStorageSOPInstanceUID
    ds.PatientName = "FAKE^PATIENT"
    ds.PatientID = "PHI-12345678"
    ds.Modality = modality
    if body_part:
        ds.BodyPartExamined = body_part
    ds.Rows = h
    ds.Columns = w
    ds.BitsAllocated = 16
    ds.BitsStored = 12
    ds.HighBit = 11
    ds.PixelRepresentation = 0
    ds.SamplesPerPixel = 1
    ds.PhotometricInterpretation = photometric

    row = np.linspace(100, 3000, w, dtype=np.uint16)
    ds.PixelData = np.tile(row, (h, 1)).tobytes()

    buf = io.BytesIO()
    ds.save_as(buf, enforce_file_format=True)
    return buf.getvalue()


def make_colour_photo_bytes(h: int = 512, w: int = 512) -> bytes:
    """Return a colourful JPEG (a 'photo') with otherwise chest-like statistics."""
    grad = _gradient_array(h, w)
    rgb = np.stack([grad, 1.0 - grad, np.full_like(grad, 0.5)], axis=-1)
    buf = io.BytesIO()
    Image.fromarray((rgb * 255).astype(np.uint8), mode="RGB").save(buf, format="JPEG", quality=90)
    return buf.getvalue()


def make_png16_bytes(h: int = 512, w: int = 512) -> bytes:
    """Return a 16-bit grayscale PNG spanning 1000..40000."""
    row = np.linspace(1000, 40000, w, dtype=np.uint16)
    buf = io.BytesIO()
    Image.fromarray(np.tile(row, (h, 1)), mode="I;16").save(buf, format="PNG")
    return buf.getvalue()


def make_pdf_bytes() -> bytes:
    """Return bytes that look like a PDF (magic bytes %PDF) — should be rejected."""
    return b"%PDF-1.4 fake pdf content that is definitely not an image"


# ---------------------------------------------------------------------------
# ONNX model factory
# ---------------------------------------------------------------------------

def make_mock_onnx_bytes(n_outputs: int = 7) -> bytes:
    """
    Return serialized bytes of a minimal ONNX model:
      image [1, 1, 512, 512] → GlobalAveragePool → Flatten → Gemm → logits [1, 7]

    All weights are zero (every sigmoid output = 0.5).
    """
    if not _ONNX_AVAILABLE:
        raise RuntimeError(
            "onnx package is required to generate mock ONNX models. "
            "Install with: pip install onnx"
        )

    gap = helper.make_node("GlobalAveragePool", ["image"], ["gap_out"])
    flatten = helper.make_node("Flatten", ["gap_out"], ["flat_out"], axis=1)

    W_init = helper.make_tensor("W", onnx.TensorProto.FLOAT, [n_outputs, 1], [0.0] * n_outputs)
    b_init = helper.make_tensor("b", onnx.TensorProto.FLOAT, [n_outputs], [0.0] * n_outputs)
    gemm = helper.make_node("Gemm", ["flat_out", "W", "b"], ["logits"], transB=1)

    input_vi = helper.make_tensor_value_info(
        "image", onnx.TensorProto.FLOAT, [1, 1, 512, 512]
    )
    output_vi = helper.make_tensor_value_info(
        "logits", onnx.TensorProto.FLOAT, [1, n_outputs]
    )

    graph = helper.make_graph(
        [gap, flatten, gemm],
        "mock_chest_xray",
        [input_vi],
        [output_vi],
        initializer=[W_init, b_init],
    )
    model = helper.make_model(
        graph,
        opset_imports=[helper.make_opsetid("", 17)],
    )
    model.ir_version = 8
    onnx.checker.check_model(model)
    return model.SerializeToString()


def write_mock_onnx(path: Path, n_outputs: int = 7) -> str:
    """Write mock ONNX bytes to *path* and return its SHA-256 hex digest."""
    data = make_mock_onnx_bytes(n_outputs)
    path.write_bytes(data)
    return hashlib.sha256(data).hexdigest()

