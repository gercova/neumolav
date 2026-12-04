"""
Image loading: real file-type detection (magic bytes), DICOM / PNG / JPEG
decoding and normalization to a float32 (H, W) array in [0, 1].

PHI-safety:
- Bytes live only in memory for the duration of the request.
- From DICOM only pixel data and three technical tags are read
  (Modality, BodyPartExamined, ViewPosition). Names, IDs, dates and every
  other tag are never accessed, returned or logged.
- EXIF is used only for orientation and then discarded.
"""

from __future__ import annotations

import io
from dataclasses import dataclass, field
from enum import Enum

import numpy as np
from PIL import Image, ImageOps

import pydicom
from pydicom.errors import InvalidDicomError
from pydicom.pixels import apply_modality_lut, apply_voi_lut


class ImageFormat(str, Enum):
    JPEG = "image/jpeg"
    PNG = "image/png"
    DICOM = "application/dicom"


_SIGNATURES: list[tuple[bytes, ImageFormat]] = [
    (b"\xff\xd8\xff", ImageFormat.JPEG),
    (b"\x89PNG\r\n\x1a\n", ImageFormat.PNG),
]
_DICOM_PREAMBLE_SIZE = 128
_DICOM_MAGIC = b"DICM"

#: Uncompressed transfer syntaxes decodable with pydicom alone (no extra codecs).
_UNCOMPRESSED_TRANSFER_SYNTAXES = frozenset({
    "1.2.840.10008.1.2",      # Implicit VR Little Endian
    "1.2.840.10008.1.2.1",    # Explicit VR Little Endian
    "1.2.840.10008.1.2.2",    # Explicit VR Big Endian (retired)
    "1.2.840.10008.1.2.1.99", # Deflated Explicit VR Little Endian
})

#: Mean absolute channel difference above which an RGB image is considered a colour photo.
_COLOUR_TOLERANCE = 0.04


class UnsupportedFileTypeError(ValueError):
    """The real file type or encoding is not supported (→ HTTP 415)."""


class ImageTooLargeError(ValueError):
    """Pixel count above the configured limit — possible decompression bomb (→ HTTP 413)."""


class ImageDecodeError(ValueError):
    """The file has a valid signature but cannot be decoded (→ HTTP 422)."""


@dataclass(frozen=True)
class LoadedImage:
    pixels: np.ndarray
    source_format: ImageFormat
    is_grayscale_source: bool
    dicom_tags: dict[str, str] = field(default_factory=dict)


def detect_format(data: bytes) -> ImageFormat:
    """Detect the format from magic bytes, ignoring filename and Content-Type."""
    if len(data) > _DICOM_PREAMBLE_SIZE + 4 and data[_DICOM_PREAMBLE_SIZE:_DICOM_PREAMBLE_SIZE + 4] == _DICOM_MAGIC:
        return ImageFormat.DICOM

    for magic, fmt in _SIGNATURES:
        if data.startswith(magic):
            return fmt

    raise UnsupportedFileTypeError("Formato de archivo no soportado. Se aceptan: JPEG, PNG, DICOM.")


def load_image(data: bytes, max_pixels: int = 50_000_000) -> LoadedImage:
    """Decode *data* into a :class:`LoadedImage`. Raises the errors defined above."""
    fmt = detect_format(data)

    if fmt == ImageFormat.DICOM:
        return _load_dicom(data, max_pixels)

    return _load_pil(data, fmt, max_pixels)


def load_as_grayscale_float(data: bytes, max_pixels: int = 50_000_000) -> np.ndarray:
    """Convenience wrapper returning only the normalized pixel array."""
    return load_image(data, max_pixels).pixels


def _load_pil(data: bytes, fmt: ImageFormat, max_pixels: int) -> LoadedImage:
    try:
        with Image.open(io.BytesIO(data)) as img:
            if img.width * img.height > max_pixels:
                raise ImageTooLargeError("La imagen supera el número máximo de píxeles permitido.")

            img = ImageOps.exif_transpose(img)
            is_grayscale = _pil_is_grayscale(img)
            arr = _pil_to_unit_float(img)
    except (ImageTooLargeError, UnsupportedFileTypeError):
        raise
    except Image.DecompressionBombError as exc:
        raise ImageTooLargeError("La imagen supera el número máximo de píxeles permitido.") from exc
    except Exception as exc:  # noqa: BLE001
        raise ImageDecodeError("No se pudo decodificar la imagen.") from exc

    return LoadedImage(pixels=arr, source_format=fmt, is_grayscale_source=is_grayscale)


def _pil_is_grayscale(img: Image.Image) -> bool:
    if img.mode in ("1", "L", "LA", "I", "I;16", "I;16B", "I;16L", "F"):
        return True

    rgb = img.convert("RGB")
    rgb.thumbnail((256, 256))
    arr = np.asarray(rgb, dtype=np.float32) / 255.0
    channel_spread = np.abs(arr[..., 0] - arr[..., 1]) + np.abs(arr[..., 1] - arr[..., 2])
    return float(channel_spread.mean()) <= _COLOUR_TOLERANCE


def _pil_to_unit_float(img: Image.Image) -> np.ndarray:
    if img.mode in ("I", "I;16", "I;16B", "I;16L", "F"):
        return _min_max(np.asarray(img, dtype=np.float32))

    return np.asarray(img.convert("L"), dtype=np.float32) / 255.0


def _load_dicom(data: bytes, max_pixels: int) -> LoadedImage:
    try:
        ds = pydicom.dcmread(io.BytesIO(data), force=True)
    except (InvalidDicomError, Exception) as exc:  # noqa: BLE001
        raise ImageDecodeError("El archivo DICOM no pudo leerse.") from exc

    transfer_syntax = str(getattr(getattr(ds, "file_meta", None), "TransferSyntaxUID", "1.2.840.10008.1.2.1"))
    if transfer_syntax not in _UNCOMPRESSED_TRANSFER_SYNTAXES:
        raise UnsupportedFileTypeError(
            "DICOM comprimido no soportado. Exporte la imagen sin compresión, o en PNG/JPEG."
        )

    if "PixelData" not in ds:
        raise ImageDecodeError("El archivo DICOM no contiene datos de imagen.")

    rows, columns = int(getattr(ds, "Rows", 0)), int(getattr(ds, "Columns", 0))
    if rows * columns > max_pixels:
        raise ImageTooLargeError("La imagen supera el número máximo de píxeles permitido.")

    try:
        arr = ds.pixel_array
        if int(getattr(ds, "NumberOfFrames", 1) or 1) > 1:
            arr = arr[0]

        samples = int(getattr(ds, "SamplesPerPixel", 1) or 1)
        if samples == 1:
            arr = apply_modality_lut(arr, ds)
            arr = apply_voi_lut(arr, ds, index=0)
            is_grayscale = True
        else:
            arr = arr.astype(np.float32)
            is_grayscale = False
            arr = arr.mean(axis=-1)

        arr = _min_max(np.asarray(arr, dtype=np.float32))

        if str(getattr(ds, "PhotometricInterpretation", "")).upper() == "MONOCHROME1":
            arr = 1.0 - arr
    except (UnsupportedFileTypeError, ImageTooLargeError):
        raise
    except Exception as exc:  # noqa: BLE001
        raise ImageDecodeError("No se pudieron decodificar los píxeles del DICOM.") from exc

    tags = {
        key: str(getattr(ds, key)).strip().upper()
        for key in ("Modality", "BodyPartExamined", "ViewPosition")
        if getattr(ds, key, None)
    }

    return LoadedImage(pixels=arr, source_format=ImageFormat.DICOM, is_grayscale_source=is_grayscale, dicom_tags=tags)


def _min_max(arr: np.ndarray) -> np.ndarray:
    lo, hi = float(arr.min()), float(arr.max())
    if hi > lo:
        return ((arr - lo) / (hi - lo)).astype(np.float32)
    return np.zeros_like(arr, dtype=np.float32)
