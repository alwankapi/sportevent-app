import { initSelectDropdowns } from './select-dropdown';
import '@fontsource/anton';
import '@fontsource-variable/inter';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Livewire = Livewire;
window.Alpine = Alpine;

let cleanupCallbacks = [];

const runCleanups = () => {
    for (const cleanup of cleanupCallbacks) {
        cleanup();
    }
    cleanupCallbacks = [];
};

const initPasswordToggle = () => {
    const toggle = document.querySelector('[data-password-toggle]');
    if (!toggle || toggle.dataset.initialized === 'true') {
        return;
    }

    toggle.dataset.initialized = 'true';
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const password = document.getElementById('password');
        if (!password) {
            return;
        }
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
    });
};

const initAdminNav = () => {
    const adminNav = document.querySelector('[data-admin-nav]');
    const adminMenuBtn = adminNav?.querySelector('[data-admin-menu-btn]');
    const adminMenu = adminNav?.querySelector('[data-admin-menu]');
    if (!adminNav || !adminMenuBtn || !adminMenu || adminNav.dataset.initialized === 'true') {
        return;
    }

    adminNav.dataset.initialized = 'true';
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
        const onKeydown = (event) => {
            if (event.key === 'Escape' && adminMenu.classList.contains('is-fallback-open')) {
                adminMenu.classList.remove('is-fallback-open');
                adminMenuBtn.setAttribute('aria-expanded', 'false');
                adminMenuBtn.focus();
            }
        };
        const onDocumentClick = (event) => {
            if (!wideMedia.matches && adminMenu.classList.contains('is-fallback-open') && !adminNav.contains(event.target)) {
                adminMenu.classList.remove('is-fallback-open');
                adminMenuBtn.setAttribute('aria-expanded', 'false');
            }
        };
        document.addEventListener('keydown', onKeydown);
        document.addEventListener('click', onDocumentClick);
        cleanupCallbacks.push(() => {
            document.removeEventListener('keydown', onKeydown);
            document.removeEventListener('click', onDocumentClick);
        });
    }

    wideMedia.addEventListener('change', syncAdminNav);
    cleanupCallbacks.push(() => wideMedia.removeEventListener('change', syncAdminNav));
    syncAdminNav();
};

const initLivePoll = () => {
    const liveContainer = document.querySelector('[data-live-poll]');
    if (!liveContainer || liveContainer.dataset.initialized === 'true') {
        return;
    }

    liveContainer.dataset.initialized = 'true';
    const pollUrl = liveContainer.dataset.livePoll;
    const status = liveContainer.querySelector('[data-live-status]');
    const matchesContainer = liveContainer.querySelector('[data-live-matches]');
    let pollingTimer = null;
    let active = true;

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
            article.className = 'card-interactive motion-card-enter rounded-card border border-line bg-white p-6';

            const badge = document.createElement('span');
            badge.className = 'inline-flex items-center gap-1.5 rounded-full bg-live px-3 py-1 text-xs font-bold uppercase tracking-wider text-white';
            const dotWrap = document.createElement('span');
            dotWrap.className = 'relative flex size-2';
            dotWrap.setAttribute('aria-hidden', 'true');
            const dotPing = document.createElement('span');
            dotPing.className = 'absolute inline-flex size-full animate-ping rounded-full bg-white opacity-75';
            const dotCore = document.createElement('span');
            dotCore.className = 'relative inline-flex size-2 rounded-full bg-white';
            dotWrap.append(dotPing, dotCore);
            badge.append(dotWrap, document.createTextNode('LIVE'));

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
        if (!active || document.hidden) {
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
            if (!active) {
                return;
            }
            renderMatches(payload.matches);
            status.textContent = `Diperbarui ${new Date().toLocaleTimeString('id-ID')}`;
            failedAttempts = 0;
        } catch (_error) {
            if (!active) {
                return;
            }
            failedAttempts = Math.min(failedAttempts + 1, 5);
            status.textContent = 'Pembaruan tersendat. Mencoba kembali…';
        }

        window.clearTimeout(pollingTimer);
        if (active) {
            const delay = failedAttempts === 0 ? 15000 : Math.min(15000 * (failedAttempts + 1), 60000);
            pollingTimer = window.setTimeout(poll, delay);
        }
    };

    const onVisibility = () => {
        if (!document.hidden && active) {
            poll();
        }
    };

    document.addEventListener('visibilitychange', onVisibility);
    cleanupCallbacks.push(() => {
        active = false;
        window.clearTimeout(pollingTimer);
        document.removeEventListener('visibilitychange', onVisibility);
    });

    poll();
};

const initCarousel = () => {
    const carousel = document.querySelector('#bananu-carousel');
    if (!carousel || carousel.dataset.initialized === 'true') {
        return;
    }

    carousel.dataset.initialized = 'true';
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

    cleanupCallbacks.push(stopTimer);
    showSlide(0);
    startTimer();
};

const initScrollReveal = () => {
    const targets = Array.from(document.querySelectorAll('[data-reveal], [data-stagger]'));
    if (targets.length === 0) {
        return;
    }

    const prefersMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
    if (!prefersMotion) {
        for (const el of targets) {
            if (el.hasAttribute('data-reveal')) {
                el.dataset.reveal = 'visible';
            }
            if (el.hasAttribute('data-stagger')) {
                el.dataset.stagger = 'visible';
            }
        }
        return;
    }

    const supportsSiblingIndex = CSS.supports('animation-delay: calc(sibling-index() * 0.1s)');
    if (!supportsSiblingIndex) {
        for (const el of targets) {
            if (el.hasAttribute('data-stagger')) {
                Array.from(el.children).forEach((child, idx) => {
                    child.style.setProperty('--stagger-i', String(Math.min(idx, 8)));
                });
            }
        }
    }

    const markVisible = (el) => {
        if (el.hasAttribute('data-reveal')) {
            el.dataset.reveal = 'visible';
        }
        if (el.hasAttribute('data-stagger')) {
            el.dataset.stagger = 'visible';
        }
    };

    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    markVisible(entry.target);
                    observer.unobserve(entry.target);
                }
            }
        },
        { threshold: 0.06, rootMargin: '0px 0px -24px 0px' }
    );

    const viewportCutoff = window.innerHeight * 0.94;
    for (const el of targets) {
        const rect = el.getBoundingClientRect();
        if (rect.top <= viewportCutoff) {
            markVisible(el);
        } else {
            if (el.hasAttribute('data-reveal')) {
                el.dataset.reveal = 'pending';
            }
            if (el.hasAttribute('data-stagger')) {
                el.dataset.stagger = 'pending';
            }
            observer.observe(el);
        }
    }

    cleanupCallbacks.push(() => observer.disconnect());
};

const initCountUp = () => {
    const counters = Array.from(document.querySelectorAll('[data-countup]'));
    if (counters.length === 0) {
        return;
    }

    if (!window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        return;
    }

    const rafIds = new Set();
    const animateCounter = (el) => {
        if (el.dataset.counted === 'true') {
            return;
        }
        el.dataset.counted = 'true';
        const target = Number.parseInt(el.dataset.countup ?? '', 10);
        if (!Number.isFinite(target) || target <= 0) {
            return;
        }

        const duration = Math.min(700, Math.max(350, target * 18));
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.round(target * eased));
            if (progress < 1) {
                const id = requestAnimationFrame(step);
                rafIds.add(id);
            } else {
                el.textContent = String(target);
            }
        };
        const id = requestAnimationFrame(step);
        rafIds.add(id);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            }
        },
        { threshold: 0.2 }
    );

    for (const el of counters) {
        observer.observe(el);
    }

    cleanupCallbacks.push(() => {
        observer.disconnect();
        for (const id of rafIds) {
            cancelAnimationFrame(id);
        }
        rafIds.clear();
    });
};

const bootstrapPage = () => {
    document.querySelector('[data-form-errors]')?.focus();
    initPasswordToggle();
    initAdminNav();
    initLivePoll();
    initCarousel();
    initScrollReveal();
    initCountUp();
};

document.addEventListener('livewire:navigating', runCleanups);
document.addEventListener('livewire:navigated', bootstrapPage);

initSelectDropdowns();
Livewire.start();
bootstrapPage();
