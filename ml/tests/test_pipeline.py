"""Assert-based self-checks for the Phase 1 landmark pipeline and published artifacts.

Run: python -m unittest discover -s ml/tests -v
"""
from __future__ import annotations

import hashlib
import json
import sys
import unittest
from pathlib import Path
from types import SimpleNamespace

import numpy as np

ML_DIR = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ML_DIR))

from common import CLASSES, FEATURE_DIM, NUM_CLASSES, mirror_features, normalize_hands  # noqa: E402
from metrics import expected_calibration_error, fit_temperature, softmax  # noqa: E402

ROOT = ML_DIR.parent
ARTIFACTS = ML_DIR / "artifacts" / "v1"
REPORTS = ML_DIR / "reports"
STORAGE = ROOT / "storage" / "app" / "models"


def make_hand(offset_x=0.0, wrist=(0.5, 0.5, 0.0), scale=0.2):
    pts = []
    for i in range(21):
        if i == 0:
            x, y, z = wrist
        elif i in (5, 9, 13, 17):  # MCP joints -> define palm length = scale
            k = (5, 9, 13, 17).index(i)
            x = wrist[0] + scale * np.cos(k * np.pi / 2)
            y = wrist[1] + scale * np.sin(k * np.pi / 2)
            z = wrist[2]
        else:
            x = wrist[0] + offset_x + 0.01 * i
            y = wrist[1] + 0.02 * i
            z = wrist[2] + 0.005 * i
        pts.append(SimpleNamespace(x=float(x), y=float(y), z=float(z)))
    return pts


class FeatureTests(unittest.TestCase):
    def test_single_hand_shape_and_normalisation(self):
        vec = normalize_hands([make_hand(wrist=(0.3, 0.7, 0.1), scale=0.2)])
        self.assertEqual(vec.shape, (FEATURE_DIM,))
        hand = vec.reshape(2, 21, 3)
        np.testing.assert_allclose(hand[0, 0], [0, 0, 0], atol=1e-6)  # wrist at origin
        palm = np.linalg.norm(hand[0, [5, 9, 13, 17]], axis=1).mean()
        self.assertAlmostEqual(float(palm), 1.0, places=4)  # scaled to unit palm length
        np.testing.assert_allclose(hand[1], 0.0)  # missing slot zeroed

    def test_two_hands_sorted_left_to_right(self):
        right = make_hand(offset_x=0.4, wrist=(0.7, 0.5, 0.0))
        left = make_hand(offset_x=-0.3, wrist=(0.3, 0.5, 0.0))
        vec_a = normalize_hands([right, left])
        vec_b = normalize_hands([left, right])
        np.testing.assert_allclose(vec_a, vec_b)
        hands = vec_a.reshape(2, 21, 3)
        self.assertLess(hands[0, :, 0].mean(), hands[1, :, 0].mean())

    def test_mirror_is_involution_and_swaps_hands(self):
        vec = normalize_hands([make_hand(offset_x=0.25, wrist=(0.6, 0.5, 0.0))])
        mirrored = mirror_features(vec)
        np.testing.assert_allclose(mirror_features(mirrored), vec, atol=1e-6)
        a = vec.reshape(2, 21, 3)
        b = mirrored.reshape(2, 21, 3)
        np.testing.assert_allclose(b[1, :, 0], -a[0, :, 0], atol=1e-6)  # hand moved + x flipped
        np.testing.assert_allclose(b[1, :, 1:], a[0, :, 1:], atol=1e-6)
        np.testing.assert_allclose(b[0], 0.0)


class MetricsTests(unittest.TestCase):
    def test_ece_and_temperature(self):
        # perfect calibration: predicted confidence 0.7 matches 70% empirical accuracy
        probs = np.tile(np.array([0.7, 0.3]), (100, 1))
        y = np.array([0] * 70 + [1] * 30)
        self.assertAlmostEqual(expected_calibration_error(probs, y), 0.0, places=9)
        self.assertAlmostEqual(expected_calibration_error(probs, 1 - y), 0.4, places=9)
        rng = np.random.default_rng(0)
        logits = rng.normal(0, 1, size=(200, 5))
        t = fit_temperature(logits, logits.argmax(axis=1))
        self.assertTrue(0.02 <= t <= 20.0)
        self.assertTrue(np.isfinite(t))


class DatasetSplitTests(unittest.TestCase):
    def test_groups_never_span_splits_and_classes_stratified(self):
        z = np.load(ML_DIR / "data" / "dataset.npz", allow_pickle=False)
        X, y, split, groups = z["X"], z["y"], z["split"], z["groups"]
        self.assertEqual(X.shape[1], FEATURE_DIM)
        self.assertTrue(np.isfinite(X).all())
        self.assertEqual(len(y), len(split))
        for g in np.unique(groups):
            self.assertEqual(len(np.unique(split[groups == g])), 1, f"group {g} leaks across splits")
        for s in (0, 1, 2):
            present = set(np.unique(y[split == s]).tolist())
            self.assertEqual(present, set(range(NUM_CLASSES)), f"split {s} missing classes")
        self.assertEqual(set(CLASSES), {str(i) for i in range(11)} | {chr(c) for c in range(65, 91)})


class ArtifactTests(unittest.TestCase):
    def test_registry_matches_published_files_and_gate(self):
        registry_path = STORAGE / "registry.json"
        if not registry_path.exists():
            self.skipTest("run `python ml/eval.py --split test --publish` first")
        registry = json.loads(registry_path.read_text(encoding="utf-8"))
        self.assertEqual(registry["classes"], CLASSES)
        entries = registry["entries"]
        self.assertEqual(len(entries), 4)
        self.assertEqual(sum(1 for e in entries if e["recommended_default"]), 1)
        for e in entries:
            src = ARTIFACTS / e["model"] / Path(e["file"]).name
            published = STORAGE / e["file"]
            self.assertTrue(src.exists(), src)
            self.assertTrue(published.exists(), published)
            digest = hashlib.sha256(published.read_bytes()).hexdigest()
            self.assertEqual(digest, e["sha256"])
            self.assertGreaterEqual(e["metrics"]["test"]["macro_f1"], 0.90, e["id"])  # plan §4.6 gate
            self.assertLessEqual(e["metrics"]["test"]["ece"], 0.05, e["id"])

    def test_onnx_outputs_and_int8_parity(self):
        import onnxruntime as ort

        z = np.load(ML_DIR / "data" / "dataset.npz", allow_pickle=False)
        Xte = z["X"][z["split"] == 2].astype(np.float32)
        for model in ("mlp", "cnn"):
            f32_path = ARTIFACTS / model / "model_fp32.onnx"
            i8_path = ARTIFACTS / model / "model_int8.onnx"
            if not (f32_path.exists() and i8_path.exists()):
                self.skipTest("train + quantize models first")
            s32 = ort.InferenceSession(str(f32_path), providers=["CPUExecutionProvider"])
            s8 = ort.InferenceSession(str(i8_path), providers=["CPUExecutionProvider"])
            p32 = s32.run(None, {"landmarks": Xte})[0]
            p8 = s8.run(None, {"landmarks": Xte})[0]
            self.assertEqual(p32.shape, (len(Xte), NUM_CLASSES))
            self.assertEqual(p8.shape, (len(Xte), NUM_CLASSES))
            self.assertTrue(np.isfinite(p32).all() and np.isfinite(p8).all())
            agreement = float((p32.argmax(axis=1) == p8.argmax(axis=1)).mean())
            self.assertGreaterEqual(agreement, 0.97, f"{model} int8/fp32 agreement {agreement:.4f}")


if __name__ == "__main__":
    unittest.main()
