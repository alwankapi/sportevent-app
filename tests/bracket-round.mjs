import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../resources/js/app.js', import.meta.url), 'utf8');
const init = source.slice(source.indexOf('const initBrackets'), source.indexOf('const bootstrapPage'));
const rect = () => ({ left: 0, right: 100 });
const scroller = {
    clientWidth: 320, getBoundingClientRect: rect,
    addEventListener(event, handler) { this[event] = handler; },
};
const canvas = { style: {}, getBoundingClientRect: rect };
const svg = { parentElement: canvas, replaceChildren() {} };
const match = (id, home, away) => ({
    dataset: { bracketMatch: id, sourceHome: home, sourceAway: away },
    offsetHeight: 100, style: {}, getBoundingClientRect: rect,
});
const final = match('7', '5', '6');
let left = 0;
const rounds = [
    [match('1'), match('2'), match('3'), match('4')],
    [match('5', '1', '2'), match('6', '3', '4')],
    [final, match('third')],
].map((matches, index) => ({
    offsetWidth: 320, list: { style: {} },
    querySelector() { return this.list; },
    querySelectorAll: () => matches,
    getBoundingClientRect: () => ({ left: index * 360 - left }),
}));
const bracket = {
    hasAttribute: name => name === 'data-fit-round',
    classList: { add() {}, remove() {} },
    querySelector: selector => selector === '[data-bracket-scroll]' ? scroller : svg,
    querySelectorAll: selector => selector === '[data-bracket-round]' ? rounds : [],
};
new Function('document', 'window', 'ResizeObserver', `const initialized = new WeakSet(), cleanupCallbacks = []; ${init} initBrackets();`)(
    { querySelectorAll: () => [bracket] }, { matchMedia: () => ({}) }, class { observe() {} },
);
assert.equal(rounds[0].list.style.height, '448px');
left = 720;
scroller.scroll();
assert.equal(final.style.top, '0px');
assert.equal(rounds[2].list.style.height, '216px');
left = 0;
scroller.scroll();
assert.equal(rounds[0].list.style.height, '448px');
assert.equal(rounds[0].list.style.overflow, '');
