import '@fontsource/anton';
import '@fontsource-variable/inter';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
window.Livewire = Livewire;
window.Alpine = Alpine;
Livewire.start();

document.querySelector('[data-form-errors]')?.focus();
const toggle = document.querySelector('[data-password-toggle]');
if (toggle) {
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const password = document.getElementById('password');
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
    });
}

const adminNav = document.querySelector('[data-admin-nav]');
const adminMenuBtn = adminNav?.querySelector('[data-admin-menu-btn]');
const adminMenu = adminNav?.querySelector('[data-admin-menu]');
if (adminNav && adminMenuBtn && adminMenu) {
    const supportsPopover = Object.hasOwn(HTMLElement.prototype, 'popover');
    const wideMedia = window.matchMedia('(min-width: 64rem)');

    const syncAdminNav = () => {
        const wide = wideMedia.matches;
        adminNav.classList.toggle('is-wide', wide);
        if (wide) {
            adminMenu.removeAttribute('popover');
            adminMenu.classList.remove('is-fallback-open');
            adminMenuBtn.setAttribute('aria-expanded', 'false');
        } else {
            if (!adminMenu.hasAttribute('popover')) {
                adminMenu.setAttribute('popover', 'auto');
            }
            const open = supportsPopover
                ? adminMenu.matches(':popover-open')
                : adminMenu.classList.contains('is-fallback-open');
            adminMenuBtn.setAttribute('aria-expanded', String(open));
        }
    };

    if (supportsPopover) {
        adminMenu.addEventListener('toggle', (event) => {
            if (!wideMedia.matches) {
                adminMenuBtn.setAttribute('aria-expanded', String(event.newState === 'open'));
            }
        });
    } else {
        adminMenuBtn.addEventListener('click', () => {
            const open = adminMenu.classList.toggle('is-fallback-open');
            adminMenuBtn.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && adminMenu.classList.contains('is-fallback-open')) {
                adminMenu.classList.remove('is-fallback-open');
                adminMenuBtn.setAttribute('aria-expanded', 'false');
                adminMenuBtn.focus();
            }
        });
        document.addEventListener('click', (event) => {
            if (!wideMedia.matches && adminMenu.classList.contains('is-fallback-open') && !adminNav.contains(event.target)) {
                adminMenu.classList.remove('is-fallback-open');
                adminMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    wideMedia.addEventListener('change', syncAdminNav);
    syncAdminNav();
}

const liveContainer = document.querySelector('[data-live-poll]');
if (liveContainer) {
    const pollUrl = liveContainer.dataset.livePoll;
    const status = liveContainer.querySelector('[data-live-status]');
    const matchesContainer = liveContainer.querySelector('[data-live-matches]');
    let pollingTimer = null;

    const renderMatches = (matches) => {
        matchesContainer.replaceChildren();

        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'rounded-card border border-line bg-white p-6 text-muted';
            empty.textContent = 'Tidak ada pertandingan live saat ini.';
            matchesContainer.append(empty);
            return;
        }

        for (const match of matches) {
            const article = document.createElement('article');
            article.className = 'rounded-card border border-line bg-white p-6';

            const badge = document.createElement('span');
            badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-midnight px-3 py-1 text-xs font-bold uppercase tracking-wider text-lime';
            const dot = document.createElement('span');
            dot.className = 'size-2 rounded-full bg-lime';
            badge.append(dot, document.createTextNode('LIVE'));

            const score = document.createElement('p');
            score.className = 'mt-4 text-lg font-semibold text-midnight';
            score.append(document.createTextNode(`${match.home_team ?? 'TBD'} `));

            const scoreValue = document.createElement('span');
            scoreValue.className = 'display num mx-2 text-2xl text-midnight';
            scoreValue.textContent = `${match.home_score} — ${match.away_score}`;
            score.append(scoreValue, document.createTextNode(` ${match.away_team ?? 'TBD'}`));

            const meta = document.createElement('p');
            meta.className = 'mt-2 text-sm text-muted';
            meta.textContent = `${match.sport}${match.venue ? ' · ' + match.venue : ''}`;

            const link = document.createElement('a');
            link.className = 'mt-4 inline-flex min-h-11 items-center font-semibold underline';
            link.href = match.detail_url;
            link.textContent = 'Lihat detail';

            article.append(badge, score, meta, link);
            matchesContainer.append(article);
        }
    };

    let failedAttempts = 0;
    const poll = async () => {
        if (document.hidden) {
            return;
        }

        try {
            const response = await fetch(pollUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(`Polling returned ${response.status}`);
            }

            const payload = await response.json();
            renderMatches(payload.matches);
            status.textContent = `Diperbarui ${new Date().toLocaleTimeString('id-ID')}`;
            failedAttempts = 0;
        } catch (_error) {
            failedAttempts = Math.min(failedAttempts + 1, 5);
            status.textContent = 'Pembaruan tersendat. Mencoba kembali…';
        }

        window.clearTimeout(pollingTimer);
        const delay = failedAttempts === 0 ? 15000 : Math.min(15000 * (failedAttempts + 1), 60000);
        pollingTimer = window.setTimeout(poll, delay);
    };

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            poll();
        }
    });

    poll();
}

const carousel = document.querySelector('#bananu-carousel');
if (carousel) {
    const items = Array.from(carousel.querySelectorAll('[data-carousel-item]'));
    const indicators = Array.from(carousel.querySelectorAll('[data-carousel-slide-to]'));
    const previous = carousel.querySelector('[data-carousel-prev]');
    const next = carousel.querySelector('[data-carousel-next]');
    let activeIndex = 0;
    let timer = null;

    const showSlide = (index) => {
        activeIndex = (index + items.length) % items.length;

        items.forEach((item, itemIndex) => {
            item.classList.toggle('hidden', itemIndex !== activeIndex);
            item.setAttribute('aria-hidden', String(itemIndex !== activeIndex));
        });

        indicators.forEach((indicator, indicatorIndex) => {
            const active = indicatorIndex === activeIndex;
            indicator.setAttribute('aria-current', String(active));
            indicator.classList.toggle('bg-lime', active);
            indicator.classList.toggle('bg-white/45', !active);
        });
    };

    const stopTimer = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const startTimer = () => {
        stopTimer();
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            timer = window.setInterval(() => showSlide(activeIndex + 1), 7000);
        }
    };

    previous?.addEventListener('click', () => {
        showSlide(activeIndex - 1);
        startTimer();
    });
    next?.addEventListener('click', () => {
        showSlide(activeIndex + 1);
        startTimer();
    });

    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            showSlide(index);
            startTimer();
        });
    });

    carousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            showSlide(activeIndex - 1);
            startTimer();
        } else if (event.key === 'ArrowRight') {
            showSlide(activeIndex + 1);
            startTimer();
        }
    });

    carousel.addEventListener('mouseenter', stopTimer);
    carousel.addEventListener('mouseleave', startTimer);
    carousel.addEventListener('focusin', stopTimer);
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            startTimer();
        }
    });

    showSlide(0);
    startTimer();
}
