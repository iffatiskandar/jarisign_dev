import { FEATURE_DIM, normalizeHands, softmaxWithTemperature } from './features.js';

/**
 * Client-first static inference wrapper for ONNX Runtime Web.
 *
 * - `load()` binds a registry entry, loads the ONNX session and warms it up.
 * - `pinnedModelKey` locks the version; no other model is silently substituted.
 * - `predict()` uses WASM when ready, otherwise (or on any client error) switches to
 *   `POST /api/infer/static` with the same model key. `useServer(true)` forces fallback.
 */
export class OrtStaticClient {
    constructor({
        ort,
        fetchImpl = (...args) => fetch(...args),
        apiBase = '',
        authToken = null,
        pinnedModelKey = null,
        classes = null,
        topK = 3,
        wasmPaths = null,
        registryUrl = null,
        serverUrl = null,
        extraHeaders = {},
        now = () => performance.now(),
    } = {}) {
        if (!ort) throw new Error('OrtStaticClient requires an onnxruntime-web compatible module');
        this.ort = ort;
        this.fetchImpl = fetchImpl;
        this.apiBase = apiBase.replace(/\/$/, '');
        this.authToken = authToken;
        this.pinnedModelKey = pinnedModelKey;
        this.classes = classes;
        this.topK = topK;
        this.wasmPaths = wasmPaths;
        this.registryUrl = registryUrl;
        this.serverUrl = serverUrl;
        this.extraHeaders = extraHeaders;
        this.now = now;

        this.registry = null;
        this.entry = null;
        this.session = null;
        this.forceServer = false;
        this.lastClientError = null;
    }

    get mode() {
        return this.session && !this.forceServer ? 'client' : 'server';
    }

    useServer(force = true) {
        this.forceServer = Boolean(force);
    }

    headers() {
        const headers = { Accept: 'application/json', ...this.extraHeaders };
        if (this.authToken) headers.Authorization = `Bearer ${this.authToken}`;
        return headers;
    }

    async loadRegistry() {
        const response = await this.fetchImpl(this.registryUrl ?? `${this.apiBase}/api/models`, { headers: this.headers() });
        if (!response.ok) throw new Error(`Model registry request failed (${response.status})`);
        const body = await response.json();
        this.registry = Array.isArray(body.data) ? body.data : [];
        if (body.classes) this.classes = body.classes;
        return this.registry;
    }

    selectEntry(registry = this.registry) {
        if (!registry || registry.length === 0) throw new Error('Model registry is empty');
        if (this.pinnedModelKey) {
            const pinned = registry.find((e) => e.key === this.pinnedModelKey);
            if (!pinned) throw new Error(`Pinned model ${this.pinnedModelKey} is not in the registry`);
            return pinned;
        }
        return registry.find((e) => e.is_default) ?? registry[0];
    }

    async load(entry = null) {
        const registry = this.registry ?? (await this.loadRegistry());
        const chosen = entry ?? this.selectEntry(registry);
        if (this.pinnedModelKey && chosen.key !== this.pinnedModelKey) {
            throw new Error(`Refusing to load ${chosen.key}; pinned model is ${this.pinnedModelKey}`);
        }
        if (this.wasmPaths && this.ort.env?.wasm) {
            this.ort.env.wasm.wasmPaths = this.wasmPaths;
        }

        const started = this.now();
        const session = await this.ort.InferenceSession.create(chosen.url, { executionProviders: ['wasm'] });
        this.session = session;
        this.entry = chosen;
        this.forceServer = false;
        await this.warmup();
        const warmupMs = this.now() - started;

        return {
            key: chosen.key,
            sha256: chosen.sha256 ?? null,
            size_bytes: chosen.size_bytes ?? null,
            warmup_ms: warmupMs,
            mode: this.mode,
        };
    }

    async warmup() {
        if (!this.session) throw new Error('Model is not loaded');
        const zero = new this.ort.Tensor('float32', new Float32Array(FEATURE_DIM), [1, FEATURE_DIM]);
        await this.session.run({ landmarks: zero });
    }

    async inferRaw(features) {
        if (!this.session || !this.entry) throw new Error('Model is not loaded');
        if (!(features instanceof Float32Array) || features.length !== FEATURE_DIM) {
            throw new Error(`Expected Float32Array(${FEATURE_DIM})`);
        }
        const started = this.now();
        const input = new this.ort.Tensor('float32', features, [1, FEATURE_DIM]);
        const output = await this.session.run({ landmarks: input });
        const logits = output.logits?.data ?? output[Object.keys(output)[0]]?.data;
        if (!logits) throw new Error('Model output is missing logits');

        const probs = softmaxWithTemperature(logits, this.entry.temperature);
        const labels = this.classes ?? [];
        const ranked = Array.from(probs, (p, i) => ({ label: labels[i] ?? String(i), p }))
            .sort((a, b) => b.p - a.p)
            .slice(0, this.topK);

        return {
            source: 'client',
            model_key: this.entry.key,
            top: ranked[0],
            top3: ranked,
            latency_ms: this.now() - started,
        };
    }

    async predict(handLandmarks) {
        return this.predictFeatures(normalizeHands(handLandmarks));
    }

    async predictFeatures(features) {
        if (features.length !== FEATURE_DIM) throw new Error(`Expected ${FEATURE_DIM} features`);
        if (this.session && !this.forceServer) {
            try {
                return await this.inferRaw(features);
            } catch (error) {
                this.lastClientError = error?.message ?? String(error);
                this.session = null;
            }
        }
        return this.serverFallback(features, await this.resolveModelKey());
    }

    async resolveModelKey() {
        if (this.entry?.key) return this.entry.key;
        if (this.pinnedModelKey) return this.pinnedModelKey;
        if (!this.registry) await this.loadRegistry();
        return this.selectEntry().key;
    }

    async serverFallback(features, modelKey) {
        const response = await this.fetchImpl(this.serverUrl ?? `${this.apiBase}/api/infer/static`, {
            method: 'POST',
            headers: { ...this.headers(), 'Content-Type': 'application/json' },
            body: JSON.stringify({ landmarks: Array.from(features), model_key: modelKey }),
        });
        if (!response.ok) throw new Error(`Server inference failed (${response.status})`);
        const body = await response.json();
        return {
            source: 'server',
            model_key: body.model_key ?? modelKey,
            top: body.top,
            top3: body.top3,
            latency_ms: body.latency_ms ?? null,
        };
    }
}

export function detectStaticCapabilities(scope = globalThis) {
    const wasm = typeof scope.WebAssembly !== 'undefined';
    return { wasm, recommendedSource: wasm ? 'client' : 'server' };
}

export { FEATURE_DIM, normalizeHands, softmaxWithTemperature };
