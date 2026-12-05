import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { mkdtemp, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const profile = await mkdtemp(join(tmpdir(), 'select-dropdown-'));
const chrome = spawn('google-chrome', ['--headless', '--no-sandbox', '--disable-gpu', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { stdio: 'ignore' });
let socket;
try {
    let port;
    for (let i = 0; i < 100; i++) {
        try { port = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]; break; }
        catch { await new Promise(resolve => setTimeout(resolve, 100)); }
    }
    assert.ok(port, 'Chrome started');
    const tabs = await (await fetch(`http://127.0.0.1:${port}/json`)).json();
    socket = new WebSocket(tabs.find(tab => tab.type === 'page').webSocketDebuggerUrl);
    await new Promise(resolve => { socket.onopen = resolve; });
    let id = 0;
    const pending = new Map();
    socket.onmessage = event => {
        const message = JSON.parse(event.data);
        if (message.id) { pending.get(message.id)(message); pending.delete(message.id); }
    };
    const send = (method, params = {}) => new Promise(resolve => {
        pending.set(++id, resolve);
        socket.send(JSON.stringify({ id, method, params }));
    });
    const evaluate = async expression => {
        const message = await send('Runtime.evaluate', { expression, returnByValue: true });
        assert.ok(!message.result.exceptionDetails, JSON.stringify(message.result.exceptionDetails));
        return message.result.result.value;
    };
    await send('Emulation.setDeviceMetricsOverride', { width: 375, height: 812, deviceScaleFactor: 1, mobile: true });
    const source = await readFile(new URL('../resources/js/select-dropdown.js', import.meta.url), 'utf8');
    await evaluate(`document.head.innerHTML = '<meta name="viewport" content="width=device-width, initial-scale=1">'; document.body.innerHTML = '<form><label for="sport">Olahraga</label><select id="sport" name="sport" required><option value="">Pilih</option><option disabled>Nonaktif</option><option value="futsal">Futsal</option><option value="bola">Sepak bola</option></select></form>'; ${source.replace('export ', '')}; initSelectDropdowns(); window.changes = 0; document.querySelector('select').addEventListener('change', () => window.changes++);`);
    const open = () => evaluate(`document.querySelector('select').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true, cancelable: true })); document.querySelector('select').getAttribute('aria-expanded')`);
    assert.equal(await open(), 'true');
    assert.equal(await evaluate(`document.querySelector('[role="listbox"]').matches(':popover-open')`), true);
    await evaluate(`document.querySelector('[data-index="2"]').click()`);
    assert.equal(await evaluate(`new FormData(document.querySelector('form')).get('sport')`), 'futsal');
    assert.equal(await evaluate('window.changes'), 1);
    await open();
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'End' });
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter' });
    assert.equal(await evaluate(`document.querySelector('select').value`), 'bola');
    await open();
    await send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape' });
    assert.equal(await evaluate(`document.querySelector('[role="listbox"]').hidden`), true);
    await evaluate(`document.dispatchEvent(new Event('livewire:navigating')); document.dispatchEvent(new Event('livewire:navigated')); document.querySelector('select').innerHTML = '<option value="new">Baru</option>';`);
    assert.equal(await open(), 'true');
    assert.equal(await evaluate(`document.querySelector('[role="option"]').textContent`), 'Baru');
    await evaluate(`document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));`);
    assert.equal(await evaluate(`document.querySelector('[role="listbox"]').hidden`), true);
    await evaluate(`document.querySelector('select').disabled = true;`);
    assert.equal(await open(), null);
    await evaluate(`document.querySelector('select').disabled = false;`);
    const rect = await evaluate(`(() => { const r = document.querySelector('select').getBoundingClientRect(); return { x: r.x + r.width / 2, y: r.y + r.height / 2 }; })()`);
    await send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [rect] });
    await send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
    assert.equal(await evaluate(`document.querySelector('select').getAttribute('aria-expanded')`), 'true');
    await evaluate(`document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));`);
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });
    assert.equal(await open(), 'true');
    await evaluate(`document.body.dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }));`);
    await send('Page.navigate', { url: 'about:blank' });
    await new Promise(resolve => setTimeout(resolve, 100));
    await evaluate(`document.body.innerHTML = '<select><option>Fallback</option></select>'; HTMLElement.prototype.showPopover = undefined; ${source.replace('export ', '')}; initSelectDropdowns();`);
    await open();
    assert.equal(await evaluate(`document.querySelector('[role="listbox"]').hidden`), false);
    console.log('Dropdown browser checks passed: touch mobile, desktop, form value, change event, keyboard, Escape, outside click, disabled, navigation, dynamic options, fallback.');
} finally {
    socket?.close();
    chrome.kill();
    await new Promise(resolve => chrome.once('exit', resolve));
    await rm(profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 100 });
}
