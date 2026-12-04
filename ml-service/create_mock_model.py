#!/usr/bin/env python3
"""
create_mock_model.py
====================
Generates a minimal but fully valid ONNX model for development and testing.

The model topology:
  image [1, 1, 512, 512] → GlobalAveragePool → Flatten → Gemm → logits [1, 7]

All Gemm weights are zero, so every sigmoid output will be exactly 0.5.
This makes it easy to verify that the service pipeline runs end-to-end
without a real trained model.

Usage:
  pip install onnx
  python create_mock_model.py

The script writes models/mock_chest_v0_1.onnx and stores its SHA-256 in
models/registry.json (the service refuses to load a model without it).
"""

from __future__ import annotations

import hashlib
import json
import sys
from pathlib import Path

try:
    import onnx
    import onnx.helper as helper
    import numpy as np
except ImportError:
    sys.exit(
        "ERROR: 'onnx' and 'numpy' are required.\n"
        "Install them with: pip install onnx numpy"
    )

N_FINDINGS = 7
INPUT_H, INPUT_W = 512, 512
OUTPUT_PATH = Path("models/mock_chest_v0_1.onnx")
REGISTRY_PATH = Path("models/registry.json")


def build_model() -> onnx.ModelProto:
    """Return a minimal ONNX model: image→logits."""

    # Nodes
    gap = helper.make_node(
        "GlobalAveragePool",
        inputs=["image"],
        outputs=["gap_out"],
    )
    flatten = helper.make_node(
        "Flatten",
        inputs=["gap_out"],
        outputs=["flat_out"],
        axis=1,
    )

    # Gemm weights: (N_FINDINGS, 1) and bias (N_FINDINGS,) — all zeros
    W_data = [0.0] * (N_FINDINGS * 1)
    b_data = [0.0] * N_FINDINGS
    W_init = helper.make_tensor("W", onnx.TensorProto.FLOAT, [N_FINDINGS, 1], W_data)
    b_init = helper.make_tensor("b", onnx.TensorProto.FLOAT, [N_FINDINGS], b_data)

    gemm = helper.make_node(
        "Gemm",
        inputs=["flat_out", "W", "b"],
        outputs=["logits"],
        transB=1,
    )

    # I/O
    input_vi = helper.make_tensor_value_info(
        "image", onnx.TensorProto.FLOAT, [1, 1, INPUT_H, INPUT_W]
    )
    output_vi = helper.make_tensor_value_info(
        "logits", onnx.TensorProto.FLOAT, [1, N_FINDINGS]
    )

    graph = helper.make_graph(
        nodes=[gap, flatten, gemm],
        name="mock_chest_xray",
        inputs=[input_vi],
        outputs=[output_vi],
        initializer=[W_init, b_init],
    )

    model = helper.make_model(
        graph,
        opset_imports=[helper.make_opsetid("", 17)],
    )
    model.ir_version = 8
    onnx.checker.check_model(model)
    return model


def sha256_of(path: Path) -> str:
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def update_registry(sha: str) -> None:
    if not REGISTRY_PATH.exists():
        print(f"Registry not found at {REGISTRY_PATH} — skipping sha256 update.")
        return
    reg = json.loads(REGISTRY_PATH.read_text(encoding="utf-8"))
    active = reg.get("active")
    if active and active in reg.get("models", {}):
        reg["models"][active]["sha256"] = sha
        REGISTRY_PATH.write_text(
            json.dumps(reg, indent=2, ensure_ascii=False) + "\n",
            encoding="utf-8",
        )
        print(f"Updated registry: models.{active}.sha256 = {sha}")


def main() -> None:
    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)

    print("Building mock ONNX model …")
    model = build_model()

    OUTPUT_PATH.write_bytes(model.SerializeToString())
    sha = sha256_of(OUTPUT_PATH)

    print(f"Written : {OUTPUT_PATH}  ({OUTPUT_PATH.stat().st_size} bytes)")
    print(f"SHA-256 : {sha}")

    update_registry(sha)
    print("Done.")


if __name__ == "__main__":
    main()

