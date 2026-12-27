import assert from 'node:assert/strict';
import test from 'node:test';
import {
    FEATURE_DIM,
    OrtStaticClient,
    detectStaticCapabilities,
    normalizeHands,
    softmaxWithTemperature,
} from '../../resources/js/infer/ort-client.js';

function makeFakeOrt({ logits = [0, 3, 1], failCreate = false, failOnRun = null } = {}) {
    const calls = { create: [], runs: 0 };
    class Tensor {
        constructor(type, data, dims) {
            this.type = type;
            this.data = data;
            this.dims = dims;
        }
    }
    const ort = {
        env: { wasm: {} },
        Tensor,
        InferenceSession: {
            create: async (url, opts) => {
                calls.create.push({ url, opts });
                if (failCreate) throw new Error('wasm unavailable');
                return {
                    run: async () => {
                        calls.runs += 1;
                        if (failOnRun !== null && calls.runs >= failOnRun) throw new Error('infer boom');
                        return { logits: new Tensor('float32', Float32Array.from(logits), [1, logits.length]) };
                    },
                };
            },
        },
    };
    return { ort, calls };
}

function hand(wristX, pointX) {
    return Array.from({ length: 21 }, () => ({ x: pointX, y: 0, z: 0 })).map((p, i) =>
        i === 0 ? { x: wristX, y: 0, z: 0 } : p,
    );
}

function jsonResponse(body, status = 200) {
    return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

const registry = {
    classes: ['A', 'B', 'C'],
    data: [
        { key: 'static-cnn-fp32-v1', url: '/signed/cnn', temperature: 1, is_default: false },
        { key: 'static-mlp-int8-v1', url: '/signed/mlp', temperature: 1, is_default: true, sha256: 'abc', size_bytes: 10 },
    ],
};

function makeFetch(requests = [], { failInfer = false } = {}) {
    return async (url, init = {}) => {
        requests.push({ url, init });
        if (url.endsWith('/api/models')) return jsonResponse(registry);
        if (url.endsWith('/api/infer/static')) {
            if (failInfer) return jsonResponse({ message: 'unavailable' }, 503);
            const body = JSON.parse(init.body);
            return jsonResponse({
                model_key: body.model_key,
                top: { label: 'B', p: 0.91 },
                top3: [{ label: 'B', p: 0.91 }, { label: 'C', p: 0.06 }],
                latency_ms: 12,
            });
        }
        throw new Error(`Unexpected request ${url}`);
    };
}

test('normalizeHands builds a 126-dim vector with wrist origin and leftmost hand first', () => {
    const rightHand = hand(0, 2); // relative x = +2
    const leftHand = hand(10, 8); // relative x = -2
    const features = normalizeHands([rightHand, leftHand]);

    assert.ok(features instanceof Float32Array);
    assert.equal(features.length, FEATURE_DIM);
    // leftmost hand occupies the first slot and is scaled by its palm length (MCP distances = 2)
    assert.equal(features[0], 0, 'wrist is the origin');
    assert.ok(Math.abs(features[3] - -1) < 1e-6);
    assert.equal(features[63], 0, 'second hand wrist is the origin');
    assert.ok(Math.abs(features[66] - 1) < 1e-6);
    assert.deepEqual(normalizeHands([]), new Float32Array(FEATURE_DIM));
});

test('softmaxWithTemperature returns a distribution and temperature flattens it', () => {
    const probs = softmaxWithTemperature([0, 3, 1], 1);
    assert.ok(Math.abs(probs.reduce((a, b) => a + b, 0) - 1) < 1e-9);
    assert.ok(probs[1] > probs[2] && probs[2] > probs[0]);
    const flat = softmaxWithTemperature([0, 3, 1], 4);
    assert.ok(flat[1] < probs[1]);
});

test('load selects the default model, warms up, and infer returns calibrated top-3', async () => {
    const { ort, calls } = makeFakeOrt({ logits: [0, 3, 1] });
    const requests = [];
    const client = new OrtStaticClient({ ort, fetchImpl: makeFetch(requests), apiBase: 'https://app.test', authToken: 'tok' });

    const loaded = await client.load();
    assert.equal(loaded.key, 'static-mlp-int8-v1');
    assert.equal(calls.create.length, 1);
    assert.equal(calls.create[0].url, '/signed/mlp');
    assert.deepEqual(calls.create[0].opts.executionProviders, ['wasm']);
    assert.equal(calls.runs, 1, 'warmup run');
    assert.equal(client.mode, 'client');
    assert.equal(requests[0].url, 'https://app.test/api/models');

    const result = await client.predict([hand(10, 8)]);
    assert.equal(result.source, 'client');
    assert.equal(result.model_key, 'static-mlp-int8-v1');
    assert.equal(result.top.label, 'B');
    assert.ok(result.top.p > 0.8);
    assert.equal(result.top3.length, 3);
    assert.equal(calls.runs, 2);
});

test('pinned model key is enforced and never substituted', async () => {
    const { ort, calls } = makeFakeOrt();
    const client = new OrtStaticClient({
        ort,
        fetchImpl: makeFetch(),
        pinnedModelKey: 'static-cnn-fp32-v1',
    });

    const loaded = await client.load();
    assert.equal(loaded.key, 'static-cnn-fp32-v1');
    assert.equal(calls.create[0].url, '/signed/cnn');

    await assert.rejects(
        () => client.load({ key: 'static-mlp-int8-v1', url: '/signed/mlp' }),
        /Refusing to load/,
    );

    const missing = new OrtStaticClient({ ort, fetchImpl: makeFetch(), pinnedModelKey: 'not-there' });
    await assert.rejects(() => missing.load(), /not in the registry/);
});

test('falls back to the server endpoint with the pinned key when client inference fails', async () => {
    const { ort } = makeFakeOrt({ failOnRun: 2 }); // warmup succeeds, first infer fails
    const requests = [];
    const client = new OrtStaticClient({
        ort,
        fetchImpl: makeFetch(requests),
        apiBase: 'https://app.test',
        authToken: 'secret-token',
        pinnedModelKey: 'static-cnn-fp32-v1',
    });
    await client.load();
    const features = normalizeHands([hand(0, 2)]);

    const result = await client.predictFeatures(features);
    assert.equal(result.source, 'server');
    assert.equal(result.model_key, 'static-cnn-fp32-v1');
    assert.match(client.lastClientError, /infer boom/);

    const inferCall = requests.find((r) => r.url === 'https://app.test/api/infer/static');
    assert.ok(inferCall, 'server fallback was called');
    assert.equal(inferCall.init.headers.Authorization, 'Bearer secret-token');
    const body = JSON.parse(inferCall.init.body);
    assert.equal(body.model_key, 'static-cnn-fp32-v1');
    assert.equal(body.landmarks.length, FEATURE_DIM);
});

test('useServer forces server mode and resolves the default key from the registry', async () => {
    const { ort, calls } = makeFakeOrt();
    const requests = [];
    const client = new OrtStaticClient({ ort, fetchImpl: makeFetch(requests) });
    client.useServer(true);

    const result = await client.predictFeatures(new Float32Array(FEATURE_DIM));
    assert.equal(result.source, 'server');
    assert.equal(result.model_key, 'static-mlp-int8-v1');
    assert.equal(calls.create.length, 0, 'no WASM session created');
    assert.equal(requests[0].url, '/api/models');
});

test('custom serverUrl and extraHeaders are used for web-session server fallback', async () => {
    const { ort } = makeFakeOrt();
    const requests = [];
    const baseFetch = makeFetch(requests);
    const fetchImpl = async (url, init = {}) => {
        if (url === '/learn/infer') {
            requests.push({ url, init });
            const body = JSON.parse(init.body);
            return jsonResponse({
                model_key: body.model_key,
                top: { label: 'B', p: 0.9 },
                top3: [{ label: 'B', p: 0.9 }],
                latency_ms: 5,
            });
        }
        return baseFetch(url, init);
    };
    const client = new OrtStaticClient({
        ort,
        fetchImpl,
        serverUrl: '/learn/infer',
        extraHeaders: { 'X-CSRF-TOKEN': 'csrf-123', 'X-Requested-With': 'XMLHttpRequest' },
    });
    client.useServer(true);

    const result = await client.predictFeatures(new Float32Array(FEATURE_DIM));
    assert.equal(result.model_key, 'static-mlp-int8-v1');
    const registryCall = requests.find((r) => r.url.endsWith('/api/models'));
    assert.equal(registryCall.init.headers['X-CSRF-TOKEN'], 'csrf-123');
    const inferCall = requests.find((r) => r.url === '/learn/infer');
    assert.ok(inferCall, 'server fallback posts to the custom serverUrl');
    assert.equal(inferCall.init.headers['X-CSRF-TOKEN'], 'csrf-123');
    assert.equal(inferCall.init.headers['X-Requested-With'], 'XMLHttpRequest');
    assert.equal(inferCall.init.headers.Authorization, undefined);
});

test('custom registryUrl is used for the browser web-session registry endpoint', async () => {
    const { ort } = makeFakeOrt();
    const requests = [];
    const client = new OrtStaticClient({
        ort,
        registryUrl: '/learn/models',
        fetchImpl: async (url, init = {}) => {
            requests.push({ url, init });
            if (url === '/learn/models') return jsonResponse(registry);
            throw new Error(`Unexpected request ${url}`);
        },
        extraHeaders: { 'X-CSRF-TOKEN': 'csrf-123' },
    });

    const loaded = await client.load();
    assert.equal(loaded.key, 'static-mlp-int8-v1');
    assert.equal(requests[0].url, '/learn/models');
    assert.equal(requests[0].init.headers['X-CSRF-TOKEN'], 'csrf-123');
});

test('capability check recommends server when WebAssembly is missing', () => {
    assert.deepEqual(detectStaticCapabilities({}), { wasm: false, recommendedSource: 'server' });
    assert.equal(detectStaticCapabilities({ WebAssembly: {} }).recommendedSource, 'client');
});
