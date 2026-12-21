import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const view = readFileSync(new URL('../resources/views/components/ui/action-menu.blade.php', import.meta.url), 'utf8');
const alpine = new URL('../node_modules/alpinejs/dist/cdn.min.js', import.meta.url);
const menu = view.slice(view.indexOf('<div')).replaceAll('{{ $id }}', 'actions')
    .replace('{{ $slot }}', '<details><summary>Hapus permanen</summary><form></form></details>');
const profile = mkdtempSync(join(tmpdir(), 'action-menu-'));
try {
    const page = join(profile, 'menu.html');
    writeFileSync(page, `<!doctype html><style>
        button { position: fixed; top: 60vh; right: 10px; width: 44px; height: 44px }
        [popover] { position: fixed; margin: 0; inset: auto; width: 250px; max-height: calc(100vh - 16px); box-sizing: border-box }
        summary { height: 100px } form { height: 300px }
    </style>${menu}<script src="${alpine}"></script><script>
        const trigger = document.querySelector('button');
        const panel = document.querySelector('[popover]');
        const details = document.querySelector('details');
        const below = () => panel.getBoundingClientRect().top >= trigger.getBoundingClientRect().bottom;
        window.onload = () => trigger.click();
        panel.addEventListener('toggle', () => {
            if (below()) details.querySelector('summary').click();
        });
        details.addEventListener('toggle', () => {
            const rect = panel.getBoundingClientRect();
            if (details.open) {
                if (rect.top >= 8 && rect.bottom <= innerHeight - 8) details.querySelector('summary').click();
            } else if (below() && trigger.getAttribute('aria-expanded') === 'true') {
                document.body.dataset.result = 'passed';
            }
        });
    </script>`);

    for (const size of ['1280,900', '768,850', '375,650']) {
        const html = execFileSync('google-chrome', ['--headless', '--disable-gpu', `--user-data-dir=${profile}`,
            `--window-size=${size}`, '--virtual-time-budget=1000', '--dump-dom', `file://${page}`], { encoding: 'utf8' });
        assert.ok(html.includes('data-result="passed"'), `Menu terpotong atau tidak kembali saat dilipat (${size})`);
    }
} finally {
    rmSync(profile, { recursive: true, force: true, maxRetries: 5 });
}
