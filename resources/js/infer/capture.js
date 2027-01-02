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
const STABLE_FRAMES = 3;
const BRAILLE_BASE = '⠢⠔⠑⠊⠡⠌⠒⠤⠕⠪';
const BRAILLE_WAVE = '⣿⣷⣯⣟⡿⢿⣻⣽⣾⣶';
const BRAILLE_FRAME_MS = 120;

/** One frame of the braille shimmer: a dense wave band sweeping across the base glyphs. */
export function brailleLoadingFrame(tick = 0) {
    const len = BRAILLE_BASE.length;
    const head = ((tick % len) + len) % len;
    let row = '';
    for (let i = 0; i < len; i++) {
        row += Math.abs(i - head) <= 1 ? BRAILLE_WAVE[(i + Math.abs(tick)) % BRAILLE_WAVE.length] : BRAILLE_BASE[i];
    }
    return row;
}

/** decide what a stable top-1 read means for the current prompt: wait, miss (retry), or accept. */
export function captureDecision({ label, confidence, expected = '', streakCount = 1, threshold = 0.8, stableFrames = STABLE_FRAMES }) {
    if (streakCount < stableFrames || Number(confidence || 0) < threshold) return 'wait';
    if (expected && String(label) !== String(expected)) return 'miss';
    return 'accept';
}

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
    if (!root || root.__capture || root.dataset.captureInit === '1' || !root.querySelector('[data-capture-video]')) return;
    root.dataset.captureInit = '1';

    const video = root.querySelector('[data-capture-video]');
    const canvas = root.querySelector('[data-capture-overlay]');
    const errorEl = root.querySelector('[data-capture-error]');
    const toggleBtn = root.querySelector('[data-capture-toggle]');
    const labelEl = root.querySelector('[data-capture-label]');
    const loadingEl = root.querySelector('[data-capture-loading]');
    const modelSelect = root.querySelector('[data-capture-model]');
    const topkEl = root.querySelector('[data-capture-topk]');
    const fpsEl = root.querySelector('[data-debug-fps]');
    const latencyEl = root.querySelector('[data-debug-latency]');
    const modelEl = root.querySelector('[data-debug-model]');
    const sourceEl = root.querySelector('[data-debug-source]');

    const pinned = root.dataset.pinned || '';
    const registryUrl = root.dataset.registryUrl || null;
    const livewire = root.dataset.livewire === '1';
    const threshold = Number(root.dataset.threshold || 0.8);

    let running = false;
    let busy = false;
    let brailleTimer = 0;
    let brailleTick = 0;
    let landmarker = null;
    let landmarkerPromise = null;
    let client = null;
    let clientPromise = null;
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
    let missedKey = null;

    const setError = (message) => {
        if (errorEl) errorEl.textContent = message || '';
    };
    const reducedMotion = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;

    function startBraille() {
        if (!loadingEl) return;
        loadingEl.textContent = brailleLoadingFrame(brailleTick);
        if (reducedMotion || brailleTimer || typeof window === 'undefined') return;
        brailleTimer = window.setInterval(() => {
            brailleTick += 1;
            loadingEl.textContent = brailleLoadingFrame(brailleTick);
        }, BRAILLE_FRAME_MS);
    }

    function stopBraille() {
        if (!brailleTimer) return;
        if (typeof window !== 'undefined') window.clearInterval(brailleTimer);
        brailleTimer = 0;
    }

    function renderToggle() {
        if (labelEl) {
            labelEl.hidden = busy;
            labelEl.textContent = running ? 'Stop camera' : 'Start camera';
        }
        if (loadingEl) loadingEl.hidden = !busy;
        if (toggleBtn) {
            toggleBtn.disabled = busy;
            toggleBtn.setAttribute('aria-busy', busy ? 'true' : 'false');
            toggleBtn.setAttribute('aria-pressed', running ? 'true' : 'false');
            toggleBtn.classList.toggle('btn-primary', !running);
            toggleBtn.classList.toggle('btn-ghost', running);
        }
        if (busy) startBraille();
        else stopBraille();
    }

    // Restore per-session model choice (ignored when a model is pinned by assignment).
    const storedModel = sessionGet('bim:model');
    if (modelSelect && !pinned && storedModel && [...modelSelect.options].some((o) => o.value === storedModel)) {
        modelSelect.value = storedModel;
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

        const key = modelSelect?.value || '';
        const instance = new clientModule.OrtStaticClient({
            ort,
            apiBase: '',
            pinnedModelKey: key || null,
            registryUrl: registryUrl || undefined,
        });

        try {
            const info = await instance.load();
            return { instance, info };
        } catch (error) {
            throw new Error(`In-browser model failed to load: ${error?.message ?? error}`);
        }
    }

    function ensureClient() {
        if (client) return Promise.resolve(client);
        if (!clientPromise) {
            const promise = buildClient()
                .then(({ instance, info }) => {
                    if (clientPromise === promise) {
                        client = instance;
                        reportModel(info.key);
                    }
                    return instance;
                })
                .catch((error) => {
                    if (clientPromise === promise) clientPromise = null;
                    throw error;
                });
            clientPromise = promise;
        }
        return clientPromise;
    }

    async function buildLandmarker() {
        const { FilesetResolver, HandLandmarker } = await import('@mediapipe/tasks-vision');
        const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm');
        const options = (delegate) => ({
            baseOptions: { modelAssetPath: '/models/hand_landmarker.task', delegate },
            runningMode: 'VIDEO',
            numHands: 2,
        });
        try {
            return await HandLandmarker.createFromOptions(fileset, options('GPU'));
        } catch {
            return await HandLandmarker.createFromOptions(fileset, options('CPU'));
        }
    }

    function ensureLandmarker() {
        if (landmarker) return Promise.resolve(landmarker);
        if (!landmarkerPromise) {
            const promise = buildLandmarker()
                .then((instance) => {
                    if (landmarkerPromise === promise) landmarker = instance;
                    return instance;
                })
                .catch((error) => {
                    if (landmarkerPromise === promise) landmarkerPromise = null;
                    throw error;
                });
            landmarkerPromise = promise;
        }
        return landmarkerPromise;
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
        const expected = prompt.dataset.expected || '';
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

        const decision = captureDecision({ label, confidence, expected, streakCount, threshold });
        if (decision === 'wait') return;

        if (decision === 'miss') {
            // Reinforcement loop: tell the student what the model read, keep the prompt open for a retry.
            const missKey = `${token}:${label}`;
            if (missedKey === missKey) return;
            missedKey = missKey;
            window.Livewire.dispatch('capture-miss', {
                signId,
                predicted: label,
                confidence,
                token,
            });
            return;
        }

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
        if (running || busy) return;
        setError('');
        busy = true;
        renderToggle();

        try {
            await Promise.all([ensureLandmarker(), ensureClient()]);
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
            raf = requestAnimationFrame(loop);
        } catch (error) {
            running = false;
            setError(`Could not start camera: ${error?.message ?? error}`);
        } finally {
            busy = false;
            renderToggle();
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
        renderToggle();
        if (canvas) {
            canvas.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    async function reloadModel() {
        if (busy) return;
        if (modelSelect && !pinned) sessionSet('bim:model', modelSelect.value);
        client = null;
        clientPromise = null;
        dispatchedToken = null;
        missedKey = null;
        setError('');
        busy = true;
        renderToggle();
        try {
            await ensureClient();
        } catch (error) {
            setError(`Model load failed: ${error?.message ?? error}`);
        } finally {
            busy = false;
            renderToggle();
        }
    }

    toggleBtn?.addEventListener('click', () => {
        if (busy) return;
        if (running) stop();
        else start();
    });
    modelSelect?.addEventListener('change', () => {
        if (modelSelect.disabled) return;
        reloadModel();
    });

    root.__capture = { start, stop, reloadModel, get lastResult() { return lastResult; } };

    // Warm the hand tracker and ONNX model on page open so Start camera is immediate.
    if (typeof window !== 'undefined') {
        ensureLandmarker().catch(() => {});
        ensureClient().catch(() => {});
    }
}

export function initCaptureWidgets(scope = document) {
    if (scope.matches?.('[data-capture]')) initCaptureWidget(scope);
    scope.querySelectorAll?.('[data-capture]').forEach(initCaptureWidget);
}

export { HAND_CONNECTIONS };
