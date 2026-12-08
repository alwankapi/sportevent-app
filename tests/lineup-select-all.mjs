import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const view = readFileSync(new URL('../resources/views/admin/matches/lineup.blade.php', import.meta.url), 'utf8');
const handler = new Function(view.match(/onclick="([^"]+)"[^>]*>Pilih semua/)[1]);
const players = [
    { checked: false, selectable: true },
    { checked: false, selectable: true },
    { checked: false, selectable: true, disabled: true },
    { checked: false, selectable: false },
];
const otherTeam = [{ checked: false, selectable: true }];
const button = {
    form: {
        querySelectorAll(selector) {
            assert.equal(selector, '[data-lineup-select]:not(:disabled)');
            return players.filter(input => input.selectable && !input.disabled);
        },
    },
};
const state = () => players.map(input => input.checked);

handler.call(button);
assert.deepEqual(state(), [true, true, false, false]);
handler.call(button);
assert.deepEqual(state(), [false, false, false, false]);
players[0].checked = true;
handler.call(button);
assert.deepEqual(state(), [true, true, false, false]);
handler.call(button);
assert.deepEqual(state(), [false, false, false, false]);
assert.equal(otherTeam[0].checked, false);
console.log('Pilih semua: pilih, batal, pilihan sebagian, pemain inti, dan batas tim lulus.');
