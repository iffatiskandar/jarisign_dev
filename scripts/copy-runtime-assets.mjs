// Copies client runtime assets (ORT wasm, MediaPipe wasm, hand landmarker model) into public/.
// Runs before `npm run dev` / `npm run build` so the browser loads them same-origin.
import { copyFile, mkdir, readdir } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');

async function copy(from, to) {
    await mkdir(dirname(to), { recursive: true });
    await copyFile(from, to);
}

const ortDist = join(root, 'node_modules/onnxruntime-web/dist');
for (const name of await readdir(ortDist)) {
    if (/^ort-wasm-simd-threaded.*\.(wasm|mjs)$/.test(name)) {
        await copy(join(ortDist, name), join(root, 'public/ort', name));
    }
}

const mediapipeWasm = join(root, 'node_modules/@mediapipe/tasks-vision/wasm');
for (const name of [
    'vision_wasm_internal.js',
    'vision_wasm_internal.wasm',
    'vision_wasm_module_internal.js',
    'vision_wasm_module_internal.wasm',
]) {
    await copy(join(mediapipeWasm, name), join(root, 'public/mediapipe/wasm', name));
}

await copy(join(root, 'ml/assets/hand_landmarker.task'), join(root, 'public/models/hand_landmarker.task'));

console.log('Runtime assets copied to public/ (ort, mediapipe, hand_landmarker.task).');
