import { FEATURE_DIM, normalizeHands, softmaxWithTemperature } from './features.js';

/**
 * Client-only static inference wrapper for ONNX Runtime Web.
 *
 * - `load()` binds a registry entry, loads the ONNX session and warms it up.
 * - `pinnedModelKey` locks the version; no other model is silently substituted.
 * - `predict()` runs the ONNX session locally in the browser; failures surface
 *   to the caller with no server fallback.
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
        this.now = now;

        this.registry = null;
        this.entry = null;
        this.session = null;
        this.lastClientError = null;
    }

    headers() {
        const headers = { Accept: 'application/json' };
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
        this.lastClientError = null;
        await this.warmup();
        const warmupMs = this.now() - started;

        return {
            key: chosen.key,
            sha256: chosen.sha256 ?? null,
            size_bytes: chosen.size_bytes ?? null,
            warmup_ms: warmupMs,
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
        if (!(features instanceof Float32Array) || features.length !== FEATURE_DIM) {
            throw new Error(`Expected Float32Array(${FEATURE_DIM})`);
        }
        try {
            const result = await this.inferRaw(features);
            this.lastClientError = null;
            return result;
        } catch (error) {
            this.lastClientError = `In-browser inference failed: ${error?.message ?? String(error)}`;
            throw new Error(this.lastClientError);
        }
    }
}

export { FEATURE_DIM, normalizeHands, softmaxWithTemperature };
