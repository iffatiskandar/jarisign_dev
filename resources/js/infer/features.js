/**
 * Feature contract shared with ml/common.py and the Rust sidecar:
 * up to 2 hands x 21 landmarks x (x, y, z) = 126 floats.
 * Per hand: wrist at origin, scaled by mean wrist->MCP distance; leftmost hand first;
 * missing hand slot is zeros.
 */
export const FEATURE_DIM = 126;
export const MCP_JOINTS = [5, 9, 13, 17];

export function normalizeHands(handLandmarks) {
    const hands = [];
    for (const hl of handLandmarks || []) {
        if (!hl || hl.length !== 21) continue;
        const pts = hl.map((p) => (Array.isArray(p) ? [p[0], p[1], p[2] ?? 0] : [p.x, p.y, p.z ?? 0]));
        const [wx, wy, wz] = pts[0];
        for (const p of pts) {
            p[0] -= wx;
            p[1] -= wy;
            p[2] -= wz;
        }
        let palm = 0;
        for (const j of MCP_JOINTS) palm += Math.hypot(pts[j][0], pts[j][1], pts[j][2]);
        palm /= MCP_JOINTS.length;
        const scale = Math.max(palm, 1e-6);
        for (const p of pts) {
            p[0] /= scale;
            p[1] /= scale;
            p[2] /= scale;
        }
        hands.push(pts);
    }
    const meanX = (h) => h.reduce((sum, p) => sum + p[0], 0) / h.length;
    hands.sort((a, b) => meanX(a) - meanX(b));

    const out = new Float32Array(FEATURE_DIM);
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

export function softmaxWithTemperature(logits, temperature = 1) {
    const t = Math.max(Number(temperature) || 1, 1e-6);
    const z = Array.from(logits, (v) => v / t);
    const max = Math.max(...z);
    const exps = z.map((v) => Math.exp(v - max));
    const sum = exps.reduce((a, b) => a + b, 0) || 1;
    return exps.map((v) => v / sum);
}
