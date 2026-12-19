"""Local model-comparison server for JariSign Phase 1 static models.

Usage: python ml/compare/serve.py [--port 8765]
Serves the compare page, ONNX artifacts, MediaPipe assets and vendor JS.
Requires `npm install` inside ml/compare for onnxruntime-web + tasks-vision.
"""
from __future__ import annotations

import argparse
import json
import mimetypes
import random
from collections import defaultdict
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse

import numpy as np

HERE = Path(__file__).resolve().parent
ML_DIR = HERE.parent
ARTIFACTS = ML_DIR / "artifacts"  # registry entry.file = "v1/<model>/model_<quant>.onnx"
REGISTRY = ML_DIR / "artifacts" / "registry.json"
HAND_MODEL = ML_DIR / "assets" / "hand_landmarker.task"
DATASET = ML_DIR / "data" / "dataset.npz"

_DS = np.load(DATASET, allow_pickle=False) if DATASET.exists() else None
_TEST_PATHS = _DS["paths"][_DS["split"] == 2].tolist() if _DS is not None else []
_TEST_Y = _DS["y"][_DS["split"] == 2].tolist() if _DS is not None else []
_CLASSES = json.loads(REGISTRY.read_text(encoding="utf-8"))["classes"] if REGISTRY.exists() else []
_BY_CLASS: dict[str, list[int]] = defaultdict(list)
for _i, _y in enumerate(_TEST_Y):
    if _y < len(_CLASSES):
        _BY_CLASS[_CLASSES[_y]].append(_i)

ROUTES = {
    "/": HERE / "index.html",
    "/app.js": HERE / "app.js",
    "/styles.css": HERE / "styles.css",
    "/registry.json": REGISTRY,
    "/hand_landmarker.task": HAND_MODEL,
}


class Handler(BaseHTTPRequestHandler):
    def log_message(self, fmt, *args):  # quieter console
        pass

    def _send(self, path: Path, content_type: str | None = None, cache: bool = False):
        if not path.exists() or not path.is_file():
            self.send_error(404, "Not found")
            return
        data = path.read_bytes()
        ctype = content_type or mimetypes.guess_type(str(path))[0] or "application/octet-stream"
        if path.suffix == ".mjs" or path.suffix == ".js":
            ctype = "text/javascript; charset=utf-8"
        elif path.suffix == ".wasm":
            ctype = "application/wasm"
        elif path.suffix == ".onnx":
            ctype = "application/octet-stream"
        self.send_response(200)
        self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(data)))
        if cache:
            self.send_header("Cache-Control", "public, max-age=3600")
        self.end_headers()
        self.wfile.write(data)

    def _send_json(self, obj):
        data = json.dumps(obj).encode("utf-8")
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def do_GET(self):  # noqa: N802
        u = urlparse(self.path)
        p = u.path
        if p in ROUTES:
            return self._send(ROUTES[p], cache=p.endswith(".task"))
        if p.startswith("/models/"):
            rel = p[len("/models/") :]
            if ".." in rel:
                return self.send_error(400)
            return self._send(ARTIFACTS / rel, cache=False)  # no-store: dev page must not use stale artifacts
        if p.startswith("/vendor/ort/"):
            rel = p[len("/vendor/ort/") :]
            if ".." in rel:
                return self.send_error(400)
            return self._send(HERE / "node_modules" / "onnxruntime-web" / "dist" / rel, cache=True)
        if p.startswith("/vendor/vision/"):
            rel = p[len("/vendor/vision/") :]
            if ".." in rel:
                return self.send_error(400)
            return self._send(HERE / "node_modules" / "@mediapipe" / "tasks-vision" / rel, cache=True)
        if p == "/api/sample":
            cls = parse_qs(u.query).get("cls", [""])[0]
            ids = _BY_CLASS.get(cls)
            if not ids:
                return self.send_error(404, f"no test frames for class {cls!r}")
            return self._send_json({"cls": cls, "url": f"/sample?id={random.choice(ids)}"})
        if p == "/sample":
            try:
                i = int(parse_qs(u.query).get("id", ["-1"])[0])
                path = Path(_TEST_PATHS[i])
            except Exception:
                return self.send_error(404)
            return self._send(path)
        if p == "/api/classes":
            return self._send_json({"classes": _CLASSES, "counts": {k: len(v) for k, v in _BY_CLASS.items()}})
        self.send_error(404, "Not found")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--port", type=int, default=8765)
    ap.add_argument("--host", default="127.0.0.1")
    args = ap.parse_args()
    if not REGISTRY.exists():
        raise SystemExit("registry.json missing; run `python ml/eval.py --split test --publish` first")
    if not (HERE / "node_modules" / "onnxruntime-web").exists():
        raise SystemExit("vendor JS missing; run `npm install` inside ml/compare first")
    server = ThreadingHTTPServer((args.host, args.port), Handler)
    print(f"JariSign model compare: http://{args.host}:{args.port}/  (Ctrl+C to stop)")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass


if __name__ == "__main__":
    main()
