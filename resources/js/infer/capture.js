// Camera capture widget: MediaPipe HandLandmarker -> 126-dim features -> OrtStaticClient.
// Used by the student module player (auto-record via Livewire event) and the teacher debug panel.

const HAND_CONNECTIONS = [
    [0, 1], [1, 2], [2, 3], [3, 4],
    [0, 5], [5, 6], [6, 7], [7, 8],
    [5, 9], [9, 10], [10, 11], [11, 12],
    [9, 13], [13, 14], [14, 15], [15, 16],
    [13, 17], [17, 18], [18, 19], [19, 20],
    [0, 17],
];

const INFER_INTERVAL_MS = 180;
const STABLE_FRAMES = 2;

function sessionGet(key, fallback = '') {
    try {
        return sessionStorage.getItem(key) ?? fallback;
    } catch {
        return fallback;
    }
}

function sessionSet(key, value) {
    try {
        sessionStorage.setItem(key, value);
    } catch {
        // Storage blocked: switcher still works for this page load.
    }
}

function percent(value) {
    return `${Math.round(Number(value || 0) * 1000) / 10}%`;
}

export function initCaptureWidget(root) {
    if (!root || root.dataset.captureInit === '1' || !root.querySelector('[data-capture-video]')) return;
    root.dataset.captureInit = '1';

    const video = root.querySelector('[data-capture-video]');
    const canvas = root.querySelector('[data-capture-overlay]');
    const statusEl = root.querySelector('[data-capture-status]');
    const errorEl = root.querySelector('[data-capture-error]');
    const startBtn = root.querySelector('[data-capture-start]');
    const stopBtn = root.querySelector('[data-capture-stop]');
    const modelSelect = root.querySelector('[data-capture-model]');
    const modeSelect = root.querySelector('[data-capture-mode]');
    const topkEl = root.querySelector('[data-capture-topk]');
    const fpsEl = root.querySelector('[data-debug-fps]');
    const latencyEl = root.querySelector('[data-debug-latency]');
    const modelEl = root.querySelector('[data-debug-model]');
    const sourceEl = root.querySelector('[data-debug-source]');

    const pinned = root.dataset.pinned || '';
    const registryUrl = root.dataset.registryUrl || null;
    const serverUrl = root.dataset.serverUrl || null;
    const livewire = root.dataset.livewire === '1';
    const threshold = Number(root.dataset.threshold || 0.8);
    const csrf = globalThis.document?.querySelector?.('meta[name="csrf-token"]')?.content || '';

    let running = false;
    let landmarker = null;
    let client = null;
    let stream = null;
    let raf = 0;
    let lastInfer = 0;
    let inferBusy = false;
    let frameTimes = [];
    let lastResult = null;

    let streakToken = null;
    let streakLabel = null;
    let streakCount = 0;
    let dispatchedToken = null;

    const setStatus = (message) => {
        if (statusEl) statusEl.textContent = message;
    };
    const setError = (message) => {
        if (errorEl) errorEl.textContent = message || '';
    };

    // Restore per-session model/mode choice (ignored when a model is pinned by assignment).
    const storedModel = sessionGet('bim:model');
    const storedMode = sessionGet('bim:mode');
    if (modelSelect && !pinned && storedModel && [...modelSelect.options].some((o) => o.value === storedModel)) {
        modelSelect.value = storedModel;
    }
    if (modeSelect && storedMode && [...modeSelect.options].some((o) => o.value === storedMode)) {
        modeSelect.value = storedMode;
    }

    function reportModel(key) {
        if (modelEl) modelEl.textContent = key || '—';
        if (livewire && key && window.Livewire) {
            window.Livewire.dispatch('capture-model', { key });
        }
    }

    async function buildClient() {
        const [ortModule, clientModule] = await Promise.all([
            import('onnxruntime-web'),
            import('./ort-client.js'),
        ]);
        const ort = ortModule.default ?? ortModule;
        if (ort.env?.wasm) {
            ort.env.wasm.wasmPaths = '/ort/';
        }

        const mode = modeSelect?.value === 'server' ? 'server' : 'client';
        const key = modelSelect?.value || '';
        const instance = new clientModule.OrtStaticClient({
            ort,
            apiBase: '',
            pinnedModelKey: key || null,
            registryUrl: registryUrl || undefined,
            serverUrl: serverUrl || undefined,
            extraHeaders: csrf ? { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' } : {},
        });

        if (mode === 'server') {
            instance.useServer(true);
            const resolved = await instance.resolveModelKey();
            client = instance;
            reportModel(resolved);
            return;
        }

        try {
            const info = await instance.load();
            client = instance;
            reportModel(info.key);
        } catch (error) {
            // Weak device / WASM failure: keep the flow working through the server endpoint.
            instance.useServer(true);
            const resolved = await instance.resolveModelKey();
            client = instance;
            reportModel(resolved);
            setStatus(`Client model failed (${error.message}); using server inference.`);
        }
    }

    function renderOutputs(result) {
        if (topkEl) {
            topkEl.replaceChildren(
                ...(result.top3 || []).map((item) => {
                    const li = document.createElement('li');
                    li.textContent = `${item.label} — ${percent(item.p)}`;
                    return li;
                }),
            );
        }
        if (latencyEl) {
            const ms = result.latency_ms;
            latencyEl.textContent = typeof ms === 'number' ? `${Math.round(ms * 10) / 10} ms` : '—';
        }
        if (sourceEl) sourceEl.textContent = result.source || '—';
        if (modelEl) modelEl.textContent = result.model_key || '—';
    }

    function drawOverlay(landmarks) {
        if (!canvas) return;
        const width = video.videoWidth || 640;
        const height = video.videoHeight || 480;
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, width, height);
        if (!landmarks?.length) return;

        ctx.lineWidth = 2;
        ctx.strokeStyle = '#e8a33d';
        ctx.fillStyle = '#f4f1ea';
        for (const hand of landmarks) {
            for (const [a, b] of HAND_CONNECTIONS) {
                if (!hand[a] || !hand[b]) continue;
                ctx.beginPath();
                ctx.moveTo(hand[a].x * width, hand[a].y * height);
                ctx.lineTo(hand[b].x * width, hand[b].y * height);
                ctx.stroke();
            }
            for (const point of hand) {
                ctx.beginPath();
                ctx.arc(point.x * width, point.y * height, 3, 0, Math.PI * 2);
                ctx.fill();
            }
        }
    }

    function maybeDispatch(result) {
        if (!livewire || !window.Livewire) return;
        const prompt = document.querySelector('[data-capture-prompt]');
        if (!prompt || prompt.dataset.active !== '1') return;
        const token = prompt.dataset.token || '';
        const signId = Number(prompt.dataset.signId || 0);
        const top = result?.top;
        if (!token || !signId || !top || dispatchedToken === token) return;

        if (streakToken !== token) {
            streakToken = token;
            streakLabel = null;
            streakCount = 0;
        }

        const label = String(top.label);
        const confidence = Number(top.p || 0);
        if (label === streakLabel) {
            streakCount += 1;
        } else {
            streakLabel = label;
            streakCount = 1;
        }
        if (streakCount < STABLE_FRAMES || confidence < threshold) return;

        dispatchedToken = token;
        window.Livewire.dispatch('capture-result', {
            signId,
            predicted: label,
            confidence,
            token,
        });
    }

    function loop(now) {
        if (!running) return;
        raf = requestAnimationFrame(loop);
        if (now - lastInfer < INFER_INTERVAL_MS || inferBusy) return;
        if (!landmarker || !client || video.readyState < 2) return;
        lastInfer = now;

        let detection;
        try {
            detection = landmarker.detectForVideo(video, now);
        } catch {
            return;
        }
        const landmarks = detection?.landmarks || [];
        drawOverlay(landmarks);

        frameTimes.push(now);
        frameTimes = frameTimes.filter((t) => now - t <= 1000);
        if (fpsEl) fpsEl.textContent = String(frameTimes.length);

        if (!landmarks.length) {
            lastResult = null;
            renderOutputs({ top3: [], source: '—', model_key: modelEl?.textContent });
            return;
        }

        inferBusy = true;
        client
            .predict(landmarks)
            .then((result) => {
                lastResult = result;
                renderOutputs(result);
                maybeDispatch(result);
            })
            .catch((error) => setError(error?.message ?? String(error)))
            .finally(() => {
                inferBusy = false;
            });
    }

    async function start() {
        if (running) return;
        setError('');
        if (startBtn) startBtn.disabled = true;
        setStatus('Loading camera and models…');

        try {
            const { FilesetResolver, HandLandmarker } = await import('@mediapipe/tasks-vision');
            if (!landmarker) {
                const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm');
                const options = (delegate) => ({
                    baseOptions: { modelAssetPath: '/models/hand_landmarker.task', delegate },
                    runningMode: 'VIDEO',
                    numHands: 2,
                });
                try {
                    landmarker = await HandLandmarker.createFromOptions(fileset, options('GPU'));
                } catch {
                    landmarker = await HandLandmarker.createFromOptions(fileset, options('CPU'));
                }
            }
            if (!client) {
                await buildClient();
            }
            if (!stream) {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' },
                    audio: false,
                });
                video.srcObject = stream;
                await video.play();
            }

            running = true;
            streakToken = null;
            streakCount = 0;
            frameTimes = [];
            if (stopBtn) stopBtn.disabled = false;
            setStatus(client?.mode === 'server' ? 'Camera running (server inference).' : 'Camera running (in-browser inference).');
            raf = requestAnimationFrame(loop);
        } catch (error) {
            running = false;
            if (startBtn) startBtn.disabled = false;
            setStatus('');
            setError(`Could not start camera: ${error?.message ?? error}`);
        }
    }

    function stop() {
        running = false;
        cancelAnimationFrame(raf);
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        video.srcObject = null;
        if (startBtn) startBtn.disabled = false;
        if (stopBtn) stopBtn.disabled = true;
        setStatus('Camera stopped.');
        if (canvas) {
            canvas.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    async function reloadModel() {
        if (modelSelect && !pinned) sessionSet('bim:model', modelSelect.value);
        if (modeSelect) sessionSet('bim:mode', modeSelect.value);
        client = null;
        dispatchedToken = null;
        setError('');
        setStatus('Loading model…');
        try {
            await buildClient();
            setStatus(running ? 'Model switched.' : 'Model ready.');
        } catch (error) {
            setStatus('');
            setError(`Model load failed: ${error?.message ?? error}`);
        }
    }

    startBtn?.addEventListener('click', start);
    stopBtn?.addEventListener('click', stop);
    modelSelect?.addEventListener('change', () => {
        if (modelSelect.disabled) return;
        reloadModel();
    });
    modeSelect?.addEventListener('change', reloadModel);

    root.__capture = { start, stop, reloadModel, get lastResult() { return lastResult; } };
}

export function initCaptureWidgets(scope = document) {
    if (scope.matches?.('[data-capture]')) initCaptureWidget(scope);
    scope.querySelectorAll?.('[data-capture]').forEach(initCaptureWidget);
}

export { HAND_CONNECTIONS };
