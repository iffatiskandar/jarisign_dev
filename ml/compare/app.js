import * as ort from "/vendor/ort/ort.wasm.min.mjs";
import { FilesetResolver, HandLandmarker } from "/vendor/vision/vision_bundle.mjs";

ort.env.wasm.wasmPaths = "/vendor/ort/";
ort.env.wasm.numThreads = 1;

const HAND_CONNECTIONS = [
  [0, 1], [1, 2], [2, 3], [3, 4], [0, 5], [5, 6], [6, 7], [7, 8],
  [0, 9], [9, 10], [10, 11], [11, 12], [0, 13], [13, 14], [14, 15], [15, 16],
  [0, 17], [17, 18], [18, 19], [19, 20],
];
const MCP_JOINTS = [5, 9, 13, 17];

const $ = (id) => document.getElementById(id);
const state = {
  registry: null,
  classes: [],
  sessions: new Map(), // key model:quant -> { session, entry, ready, error }
  handLandmarker: null,
  features: null,
  landmarks: null,
  source: null, // current ImageBitmap / canvas to redraw
  truth: null,
  webcamStream: null,
};

function setStatus(text, cls = "") {
  const el = $("runtime-status");
  el.textContent = text;
  el.className = "pill" + (cls ? " " + cls : "");
}

function log10(x) { return Math.log(x) / Math.LN10; }
function logErr(msg) { console.error(msg); }

function normalizeHands(handLandmarks) {
  const hands = [];
  for (const hl of handLandmarks || []) {
    if (!hl || hl.length !== 21) continue;
    const w = hl[0];
    const c = hl.map((p) => [p.x - w.x, p.y - w.y, p.z - w.z]);
    let palm = 0;
    for (const j of MCP_JOINTS) palm += Math.hypot(c[j][0], c[j][1], c[j][2]);
    palm /= MCP_JOINTS.length;
    const s = Math.max(palm, 1e-6);
    hands.push(c.map((p) => [p[0] / s, p[1] / s, p[2] / s]));
  }
  const meanX = (h) => h.reduce((a, p) => a + p[0], 0) / h.length;
  hands.sort((a, b) => meanX(a) - meanX(b));
  const out = new Float32Array(126);
  hands.slice(0, 2).forEach((h, hi) => {
    h.forEach((p, j) => {
      const base = (hi * 21 + j) * 3;
      out[base] = p[0];
      out[base + 1] = p[1];
      out[base + 2] = p[2];
    });
  });
  return out;
}

function softmaxWithTemperature(logits, temperature) {
  const t = Math.max(Number(temperature) || 1, 1e-6);
  const z = Array.from(logits, (v) => v / t);
  const max = Math.max(...z);
  const e = z.map((v) => Math.exp(v - max));
  const sum = e.reduce((a, b) => a + b, 0);
  return e.map((v) => v / sum);
}

function renderRegistry() {
  const { registry } = state;
  const tbody = $("metrics-table").querySelector("tbody");
  const rows = registry.entries.map((e) => {
    const m = e.metrics.test;
    const sizeKb = (e.size_bytes / 1024).toFixed(1);
    return `<tr data-id="${e.id}">
      <td>${e.model_name}</td>
      <td class="mono">${e.quant}</td>
      <td class="num">${sizeKb} KB</td>
      <td class="num">${m.accuracy.toFixed(4)}</td>
      <td class="num">${m.macro_f1.toFixed(4)}</td>
      <td class="num">${m.ece.toFixed(4)}</td>
      <td class="num">${m.p95_ms.toFixed(2)} ms</td>
      <td>${e.recommended_default ? '<span class="pill ok">recommended</span>' : "—"}</td>
    </tr>`;
  });
  tbody.innerHTML = rows.join("");

  const toggles = $("model-toggles");
  toggles.innerHTML = registry.entries.map((e) => `
    <label class="toggle">
      <input type="checkbox" data-id="${e.id}" checked>
      <span>${e.model_name} · <span class="mono">${e.quant}</span></span>
      ${e.recommended_default ? '<span class="badge">default</span>' : ""}
    </label>`).join("");
}

async function initLandmarker() {
  const vision = await FilesetResolver.forVisionTasks("/vendor/vision/wasm");
  state.handLandmarker = await HandLandmarker.createFromOptions(vision, {
    baseOptions: { modelAssetPath: "/hand_landmarker.task", delegate: "CPU" },
    runningMode: "IMAGE",
    numHands: 2,
    minHandDetectionConfidence: 0.3,
  });
}

async function initModels() {
  const entries = state.registry.entries;
  const results = await Promise.allSettled(entries.map(async (entry) => {
    const url = "/models/" + entry.file + "?v=" + String(entry.sha256 || "").slice(0, 12);
    const session = await ort.InferenceSession.create(url, { executionProviders: ["wasm"] });
    // warm up (also validates int8 kernels)
    const zero = new ort.Tensor("float32", new Float32Array(126), [1, 126]);
    for (let i = 0; i < 3; i++) await session.run({ landmarks: zero });
    return { key: `${entry.model}:${entry.quant}`, entry, session };
  }));
  results.forEach((r, i) => {
    const entry = entries[i];
    const key = `${entry.model}:${entry.quant}`;
    if (r.status === "fulfilled") {
      state.sessions.set(key, r.value);
    } else {
      state.sessions.set(key, { entry, key, error: r.reason?.message || String(r.reason) });
      logErr(`load ${key} failed: ${r.reason}`);
    }
  });
}

function selectedEntries() {
  return Array.from(document.querySelectorAll("#model-toggles input:checked"))
    .map((cb) => state.registry.entries.find((e) => e.id === cb.dataset.id))
    .filter(Boolean);
}

function drawFrame(source, bitmapW, bitmapH, landmarks) {
  const canvas = $("preview");
  const ctx = canvas.getContext("2d");
  const W = canvas.width, H = canvas.height;
  ctx.clearRect(0, 0, W, H);
  ctx.fillStyle = "#03040a";
  ctx.fillRect(0, 0, W, H);
  const scale = Math.min(W / bitmapW, H / bitmapH);
  const dw = bitmapW * scale, dh = bitmapH * scale;
  const ox = (W - dw) / 2, oy = (H - dh) / 2;
  ctx.drawImage(source, ox, oy, dw, dh);

  if (landmarks && landmarks.length) {
    ctx.lineWidth = 2;
    ctx.strokeStyle = "rgba(232,163,61,.95)";
    ctx.fillStyle = "#F4F1EA";
    for (const hl of landmarks) {
      for (const [a, b] of HAND_CONNECTIONS) {
        ctx.beginPath();
        ctx.moveTo(ox + hl[a].x * dw, oy + hl[a].y * dh);
        ctx.lineTo(ox + hl[b].x * dw, oy + hl[b].y * dh);
        ctx.stroke();
      }
      hl.forEach((p, i) => {
        ctx.beginPath();
        ctx.arc(ox + p.x * dw, oy + p.y * dh, i === 0 ? 5 : 3, 0, Math.PI * 2);
        ctx.fillStyle = i === 0 ? "#E8A33D" : "#F4F1EA";
        ctx.fill();
      });
    }
  }
}

async function runSelected() {
  const entries = selectedEntries();
  const resultsEl = $("results");
  if (!state.features || !entries.length) {
    resultsEl.innerHTML = `<p class="empty">${state.features ? "Select at least one model." : "No input yet."}</p>`;
    return;
  }
  if (!state.handLandmarker) return;
  resultsEl.innerHTML = '<p class="empty">running…</p>';
  const outputs = [];
  for (const entry of entries) {
    const key = `${entry.model}:${entry.quant}`;
    const rec = state.sessions.get(key);
    if (!rec || rec.error) {
      outputs.push({ entry, error: rec?.error || "session not loaded" });
      continue;
    }
    try {
      const input = new ort.Tensor("float32", state.features, [1, 126]);
      // warm single run then median of 5 timed runs
      await rec.session.run({ landmarks: input });
      const times = [];
      let out = null;
      for (let i = 0; i < 5; i++) {
        const t0 = performance.now();
        out = await rec.session.run({ landmarks: input });
        times.push(performance.now() - t0);
      }
      times.sort((a, b) => a - b);
      const probs = softmaxWithTemperature(out.logits.data, entry.temperature);
      const ranked = probs
        .map((p, i) => ({ label: state.classes[i], p }))
        .sort((a, b) => b.p - a.p);
      outputs.push({ entry, ranked, latency: times[2], top: ranked[0] });
    } catch (err) {
      console.error("inference failed", key, err);
      outputs.push({ entry, error: err?.message || String(err) });
    }
  }
  renderResults(outputs);
}

function renderResults(outputs) {
  const el = $("results");
  const valid = outputs.filter((o) => !o.error);
  const topConf = valid.length ? Math.max(...valid.map((o) => o.top.p)) : -1;
  const html = outputs.map((o) => {
    const e = o.entry;
    const head = `<div class="card-head"><span class="card-title">${e.model_name} · <span class="mono">${e.quant}</span></span><span class="tag">${(e.size_bytes / 1024).toFixed(1)} KB</span></div>`;
    if (o.error) {
      return `<article class="card">${head}<p class="hint">Load/infer error: ${escapeHtml(o.error)}</p></article>`;
    }
    const best = valid.length > 1 && o.top.p === topConf ? " best" : "";
    const top3 = o.ranked.slice(0, 3).map((r) => `<li><span class="mono">${r.label}</span><span class="mono">${(r.p * 100).toFixed(1)}%</span></li>`).join("");
    const agree = state.truth ? (o.top.label === state.truth ? "matches test truth" : `differs from truth (${state.truth})`) : "";
    return `<article class="card${best}">
      ${head}
      <div class="gloss">${escapeHtml(o.top.label)}</div>
      <div class="conf">confidence ${(o.top.p * 100).toFixed(1)}%</div>
      <div class="bar" aria-hidden="true"><span style="width:${Math.min(100, o.top.p * 100).toFixed(1)}%"></span></div>
      <ul class="topk">${top3}</ul>
      <div class="meta">
        <span>browser latency (median of 5): ${o.latency.toFixed(2)} ms</span>
        <span>temperature: ${Number(e.temperature).toFixed(3)}</span>
        <span>test macro-F1: ${e.metrics.test.macro_f1.toFixed(4)} · ECE: ${e.metrics.test.ece.toFixed(4)}${agree ? " · " + agree : ""}</span>
      </div>
    </article>`;
  });
  el.innerHTML = html.join("");
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}

function loadImage(src) {
  return new Promise((resolve, reject) => {
    const img = new Image();
    img.onload = () => resolve(img);
    img.onerror = () => reject(new Error("image failed to load"));
    img.src = src;
  });
}

async function handleSample() {
  const cls = $("sample-class").value;
  $("input-status").textContent = "loading sample…";
  try {
    const res = await fetch(`/api/sample?cls=${encodeURIComponent(cls)}`);
    if (!res.ok) throw new Error(await res.text());
    const data = await res.json();
    const img = await loadImage(data.url);
    await processSourceWithTruth(img, img.naturalWidth, img.naturalHeight, data.cls);
  } catch (err) {
    $("input-status").textContent = "sample error: " + (err?.message || err);
  }
}

async function processSourceWithTruth(bitmap, width, height, truth) {
  state.source = bitmap;
  state.truth = truth;
  state.landmarks = null;
  state.features = null;
  $("sample-truth").textContent = `test truth: ${truth}`;
  const sourceCanvas = document.createElement("canvas");
  sourceCanvas.width = width;
  sourceCanvas.height = height;
  sourceCanvas.getContext("2d").drawImage(bitmap, 0, 0, width, height);
  const result = state.handLandmarker.detect(sourceCanvas);
  state.landmarks = result.landmarks && result.landmarks.length ? result.landmarks : null;
  drawFrame(bitmap, width, height, state.landmarks);
  if (!state.landmarks) {
    $("input-status").textContent = "No hand detected in this frame — result: no_hand.";
    $("btn-run").disabled = true;
    $("results").innerHTML = '<p class="empty">No hand detected. Try a clearer frame.</p>';
    return;
  }
  state.features = normalizeHands(state.landmarks);
  $("btn-run").disabled = false;
  $("input-status").textContent = `Detected ${state.landmarks.length} hand(s) · 126-dim features ready.`;
  await runSelected();
}

async function handleFile(ev) {
  const file = ev.target.files && ev.target.files[0];
  if (!file) return;
  try {
    const bitmap = await createImageBitmap(file);
    await processSourceWithTruth(bitmap, bitmap.width, bitmap.height, null);
  } catch (err) {
    $("input-status").textContent = "image error: " + (err?.message || err);
  }
}

async function toggleWebcam() {
  try {
    if (state.webcamStream) {
      state.webcamStream.getTracks().forEach((t) => t.stop());
      state.webcamStream = null;
      $("btn-webcam").textContent = "Start webcam";
      $("btn-capture").disabled = true;
      return;
    }
    if (!navigator.mediaDevices?.getUserMedia) throw new Error("getUserMedia unavailable (use localhost/127.0.0.1)");
    state.webcamStream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
    const video = $("webcam");
    video.srcObject = state.webcamStream;
    await video.play();
    $("btn-webcam").textContent = "Stop webcam";
    $("btn-capture").disabled = false;
    $("input-status").textContent = "Webcam live (not recorded). Click “Run on webcam frame”.";
  } catch (err) {
    $("input-status").textContent = "webcam error: " + (err?.message || err);
  }
}

async function captureWebcam() {
  const video = $("webcam");
  if (!state.webcamStream || !video.videoWidth) return;
  const c = document.createElement("canvas");
  c.width = video.videoWidth;
  c.height = video.videoHeight;
  c.getContext("2d").drawImage(video, 0, 0, c.width, c.height);
  const bitmap = await createImageBitmap(c);
  await processSourceWithTruth(bitmap, c.width, c.height, null);
}

async function main() {
  try {
    const [regRes, clsRes] = await Promise.all([fetch("/registry.json"), fetch("/api/classes")]);
    state.registry = await regRes.json();
    state.classes = state.registry.classes;
    const clsData = await clsRes.json();
    renderRegistry();
    const select = $("sample-class");
    select.innerHTML = state.classes.map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join("");
    setStatus("loading landmarker + models…");

    $("btn-sample").addEventListener("click", handleSample);
    $("file-input").addEventListener("change", handleFile);
    $("btn-webcam").addEventListener("click", toggleWebcam);
    $("btn-capture").addEventListener("click", captureWebcam);
    $("btn-run").addEventListener("click", runSelected);

    await Promise.all([initLandmarker(), initModels()]);
    const ok = Array.from(state.sessions.values()).filter((s) => !s.error).length;
    const failed = state.sessions.size - ok;
    setStatus(`ready · ${ok}/${state.sessions.size} models loaded${failed ? `, ${failed} failed` : ""}`, failed ? "err" : "ok");
  } catch (err) {
    console.error(err);
    setStatus("init failed: " + (err?.message || err), "err");
  }
}

main();
