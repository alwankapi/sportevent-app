import assert from 'node:assert/strict';
import { logoEditor } from '../resources/js/logo-editor.js';
import { detectBackground, removeBackground } from '../resources/js/logo-background.js';

const image = { width: 7, height: 7, data: new Uint8ClampedArray(7 * 7 * 4) };
assert.equal(detectBackground(image), null);
for (let y = 1; y <= 5; y++) {
    for (let x = 1; x <= 5; x++) {
        const ring = Math.max(Math.abs(x - 3), Math.abs(y - 3)) === 1;
        image.data.set(ring ? [0, 0, 0, 255] : [255, 255, 255, 255], (y * 7 + x) * 4);
    }
}
const white = detectBackground(image);
assert.equal(white, '#ffffff');
assert.equal(removeBackground(image, white, 20), 16);
assert.equal(image.data[24 * 4 + 3], 255, 'White center inside black ring stays opaque');
assert.equal(image.data[8 * 4 + 3], 0, 'Flood traverses transparent padding');
const edge = { width: 3, height: 1, data: new Uint8ClampedArray([20, 0, 0, 255, 31, 0, 0, 200, 180, 0, 0, 255]) };
assert.equal(removeBackground(edge, '#000000', 10), 1);
assert.ok(edge.data[7] > 0 && edge.data[7] < 200);
assert.equal(edge.data[11], 255);
const solid = { width: 512, height: 512, data: new Uint8ClampedArray(512 * 512 * 4).fill(255) };
assert.equal(removeBackground(solid, white, 0), 512 * 512);
assert.equal(detectBackground(solid), null);

const editor = logoEditor();
const stored = '/admin/teams/logo';
editor.$root = { dataset: { current: stored } };
editor.$refs = { output: { value: 'logo-tim.png' } };
let opened;
editor.open = image => { opened = image; };
editor.edit();
assert.equal(opened, stored);
for (const file of [{ type: 'image/svg+xml', size: 100 }, { type: 'image/png', size: 2097153 }]) {
    editor.choose({ files: [file] });
    assert.ok(editor.error);
    assert.equal(opened, stored);
    assert.equal(editor.$refs.output.value, 'logo-tim.png');
}
const file = new File(['test'], 'logo.webp', { type: 'image/webp' });
const picker = { files: [file], value: file.name };
editor.choose(picker);
assert.equal(opened, file);
assert.equal(picker.value, '');
editor.dispose();
assert.equal(editor.$refs.output.value, 'logo-tim.png');
editor.clear();
assert.equal(editor.$refs.output.value, '');
editor.edit();
assert.equal(opened, stored);
