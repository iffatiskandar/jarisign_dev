import assert from 'node:assert/strict';
import test from 'node:test';
import { HAND_CONNECTIONS, brailleLoadingFrame, captureDecision, initCaptureWidget, initCaptureWidgets } from '../../resources/js/infer/capture.js';

function makeElement(extra = {}) {
    return {
        addEventListener() {},
        setAttribute() {},
        classList: { toggle() {} },
        disabled: false,
        hidden: false,
        value: '',
        options: [],
        textContent: '',
        ...extra,
    };
}

function makeRoot() {
    const elements = {
        '[data-capture-video]': makeElement(),
        '[data-capture-overlay]': makeElement(),
        '[data-capture-error]': makeElement(),
        '[data-capture-toggle]': makeElement(),
        '[data-capture-label]': makeElement(),
        '[data-capture-loading]': makeElement(),
        '[data-capture-model]': makeElement(),
        '[data-capture-topk]': makeElement(),
        '[data-debug-fps]': makeElement(),
        '[data-debug-latency]': makeElement(),
        '[data-debug-model]': makeElement(),
        '[data-debug-source]': makeElement(),
    };
    return {
        dataset: { pinned: '', threshold: '0.8' },
        querySelector: (selector) => elements[selector] ?? null,
        elements,
    };
}

test('hand landmark connections cover all 21 joints of the MediaPipe hand graph', () => {
    assert.equal(HAND_CONNECTIONS.length, 21);
    const seen = new Set();
    for (const [a, b] of HAND_CONNECTIONS) {
        assert.ok(a >= 0 && a <= 20 && b >= 0 && b <= 20);
        assert.notEqual(a, b);
        seen.add(a);
        seen.add(b);
    }
    assert.equal(seen.size, 21);
});

test('capture widget init is idempotent and tolerates scopes without widgets', () => {
    assert.doesNotThrow(() => initCaptureWidgets({ querySelectorAll: () => [] }));

    const root = makeRoot();
    initCaptureWidget(root);
    const first = root.__capture;
    assert.equal(root.dataset.captureInit, '1');
    assert.equal(typeof first.start, 'function');
    assert.equal(typeof first.stop, 'function');
    assert.equal(typeof first.reloadModel, 'function');
    assert.equal(first.lastResult, null);

    initCaptureWidget(root);
    assert.equal(root.__capture, first, 'second init is a no-op');

    assert.doesNotThrow(() => initCaptureWidget({ dataset: {}, querySelector: () => null }));
});

test('braille loading frame sweeps a wave band across the base row', () => {
    const first = brailleLoadingFrame(0);
    const later = brailleLoadingFrame(3);
    assert.equal([...first].length, 10);
    assert.match(first, /^[\u2800-\u28FF]+$/u);
    assert.notEqual(first, later);
    assert.equal(first, brailleLoadingFrame(0));
});

test('captureDecision waits for stable confidence, flags misreads as miss, accepts the expected sign', () => {
    assert.equal(captureDecision({ label: 'A', confidence: 0.95, expected: 'A', streakCount: 2 }), 'wait');
    assert.equal(captureDecision({ label: 'A', confidence: 0.6, expected: 'A', streakCount: 3 }), 'wait');
    assert.equal(captureDecision({ label: 'H', confidence: 0.95, expected: 'A', streakCount: 3 }), 'miss');
    assert.equal(captureDecision({ label: 'A', confidence: 0.95, expected: 'A', streakCount: 3 }), 'accept');
    assert.equal(captureDecision({ label: 'A', confidence: 0.95, expected: '', streakCount: 3 }), 'accept');
});
