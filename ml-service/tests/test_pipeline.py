"""Unit tests for the pipeline modules (loader, quality, inference)."""

from __future__ import annotations

import numpy as np
import pytest

import tests.synthetic as syn
from app.pipeline.loader import (
    ImageFormat,
    UnsupportedFileTypeError,
    detect_format,
    load_as_grayscale_float,
)
from app.pipeline.quality import assess_quality


# ---------------------------------------------------------------------------
# loader.detect_format
# ---------------------------------------------------------------------------

class TestDetectFormat:
    def test_png_magic(self) -> None:
        assert detect_format(syn.make_png_bytes()) == ImageFormat.PNG

    def test_jpeg_magic(self) -> None:
        assert detect_format(syn.make_jpg_bytes()) == ImageFormat.JPEG

    def test_dicom_magic(self) -> None:
        data = syn.make_dicom_bytes()
        assert detect_format(data) == ImageFormat.DICOM

    def test_pdf_raises(self) -> None:
        with pytest.raises(UnsupportedFileTypeError):
            detect_format(syn.make_pdf_bytes())

    def test_random_bytes_raises(self) -> None:
        with pytest.raises(UnsupportedFileTypeError):
            detect_format(b"\x00\x01\x02\x03" * 100)


# ---------------------------------------------------------------------------
# loader.load_as_grayscale_float
# ---------------------------------------------------------------------------

class TestLoadAsGrayscaleFloat:
    def test_png_shape(self) -> None:
        arr = load_as_grayscale_float(syn.make_png_bytes(256, 512))
        assert arr.shape == (256, 512)

    def test_png_dtype(self) -> None:
        arr = load_as_grayscale_float(syn.make_png_bytes())
        assert arr.dtype == np.float32

    def test_png_range(self) -> None:
        arr = load_as_grayscale_float(syn.make_png_bytes())
        assert arr.min() >= 0.0
        assert arr.max() <= 1.0

    def test_jpeg_shape(self) -> None:
        arr = load_as_grayscale_float(syn.make_jpg_bytes(300, 400))
        assert arr.shape == (300, 400)

    def test_dicom_shape(self) -> None:
        arr = load_as_grayscale_float(syn.make_dicom_bytes(128, 128))
        assert arr.shape == (128, 128)

    def test_dicom_range(self) -> None:
        arr = load_as_grayscale_float(syn.make_dicom_bytes())
        assert arr.min() >= 0.0
        assert arr.max() <= 1.0

    def test_pdf_raises(self) -> None:
        with pytest.raises(UnsupportedFileTypeError):
            load_as_grayscale_float(syn.make_pdf_bytes())


# ---------------------------------------------------------------------------
# quality.assess_quality
# ---------------------------------------------------------------------------

class TestQualityGate:
    def _gradient(self, h: int, w: int) -> np.ndarray:
        col = np.linspace(0.1, 0.9, w, dtype=np.float32)
        return np.tile(col, (h, 1))

    def test_good_image_passes(self) -> None:
        arr = self._gradient(512, 512)
        q = assess_quality(arr)
        assert q.is_chest_xray is True
        assert q.score > 0.5

    def test_all_black_fails_chest_xray(self) -> None:
        arr = np.zeros((512, 512), dtype=np.float32)
        q = assess_quality(arr)
        assert q.is_chest_xray is False

    def test_all_white_fails_chest_xray(self) -> None:
        arr = np.ones((512, 512), dtype=np.float32)
        q = assess_quality(arr)
        assert q.is_chest_xray is False

    def test_tiny_image_fails_resolution(self) -> None:
        arr = self._gradient(32, 32)
        q = assess_quality(arr, min_resolution=256)
        assert q.is_chest_xray is False

    def test_extreme_aspect_ratio_penalised(self) -> None:
        # Very wide panoramic image (W >> H)
        arr = self._gradient(100, 2000)
        q_wide = assess_quality(arr)
        arr_sq = self._gradient(512, 512)
        q_sq = assess_quality(arr_sq)
        assert q_wide.score < q_sq.score

    def test_score_range(self) -> None:
        arr = self._gradient(512, 512)
        q = assess_quality(arr)
        assert 0.0 <= q.score <= 1.0

    def test_details_keys_present(self) -> None:
        arr = self._gradient(512, 512)
        q = assess_quality(arr)
        for key in ("resolution_score", "aspect_ratio_score", "contrast_score",
                    "intensity_score", "dimensions_hw"):
            assert key in q.details



# ---------------------------------------------------------------------------
# loader.load_image — DICOM / PNG specifics and safety limits
# ---------------------------------------------------------------------------

from app.pipeline.loader import ImageDecodeError, ImageTooLargeError, load_image  # noqa: E402


class TestLoadImage:
    def test_monochrome1_is_inverted(self) -> None:
        normal = load_image(syn.make_dicom_bytes(photometric="MONOCHROME2")).pixels
        inverted = load_image(syn.make_dicom_bytes(photometric="MONOCHROME1")).pixels
        assert normal[0, 0] < normal[0, -1]
        assert inverted[0, 0] > inverted[0, -1]

    def test_only_technical_dicom_tags_are_returned(self) -> None:
        tags = load_image(syn.make_dicom_bytes()).dicom_tags
        assert tags == {"Modality": "CR", "BodyPartExamined": "CHEST"}

    def test_compressed_dicom_is_unsupported(self) -> None:
        import io

        import pydicom

        ds = pydicom.dcmread(io.BytesIO(syn.make_dicom_bytes()))
        from pydicom.encaps import encapsulate

        ds.file_meta.TransferSyntaxUID = "1.2.840.10008.1.2.4.90"
        ds.PixelData = encapsulate([b"\x00" * 16])
        ds["PixelData"].is_undefined_length = True
        buf = io.BytesIO()
        ds.save_as(buf, enforce_file_format=True)
        with pytest.raises(UnsupportedFileTypeError, match="comprimido"):
            load_image(buf.getvalue())

    def test_png16_uses_full_dynamic_range(self) -> None:
        arr = load_image(syn.make_png16_bytes()).pixels
        assert arr.min() == pytest.approx(0.0)
        assert arr.max() == pytest.approx(1.0)

    def test_colour_photo_is_flagged(self) -> None:
        assert load_image(syn.make_colour_photo_bytes()).is_grayscale_source is False
        assert load_image(syn.make_jpg_bytes()).is_grayscale_source is True

    def test_pixel_limit_blocks_decompression_bombs(self) -> None:
        with pytest.raises(ImageTooLargeError):
            load_image(syn.make_png_bytes(h=600, w=600), max_pixels=100_000)

    def test_truncated_png_is_a_decode_error(self) -> None:
        with pytest.raises(ImageDecodeError):
            load_image(syn.make_png_bytes()[:200])
