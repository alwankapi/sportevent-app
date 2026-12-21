import { logoEditor } from './logo-editor';
import { initSelectDropdowns } from './select-dropdown';
import { createMatchOperatorConsole } from './match-operator-console';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Livewire = Livewire;
window.Alpine = Alpine;
window.matchOperatorConsole = createMatchOperatorConsole;

const initialized = new WeakSet();
let cleanupCallbacks = [];

const runCleanups = () => {
    for (const cleanup of cleanupCallbacks) {
        cleanup();
    }
    cleanupCallbacks = [];
};

const initPasswordToggle = () => {
    const toggle = document.querySelector('[data-password-toggle]');
    if (!toggle || initialized.has(toggle)) {
        return;
    }

    initialized.add(toggle);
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
    if (!adminNav || !adminMenuBtn || !adminMenu || initialized.has(adminNav)) {
        return;
    }

    initialized.add(adminNav);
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
    if (!liveContainer || initialized.has(liveContainer)) {
        return;
    }

    initialized.add(liveContainer);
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
    if (!carousel || initialized.has(carousel)) {
        return;
    }

    initialized.add(carousel);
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

const initDspLineup = () => {
    const panels = Array.from(document.querySelectorAll('[data-dsp-panel]'));
    if (panels.length === 0) {
        return;
    }

    const supportsHas = CSS.supports('selector(:has(*))');

    for (const panel of panels) {
        if (initialized.has(panel)) {
            continue;
        }
        initialized.add(panel);

        const teamId = panel.dataset.dspPanel;
        const form = panel.querySelector('[data-dsp-form]');
        const rows = Array.from(panel.querySelectorAll('[data-dsp-row]'));
        const searchInput = panel.querySelector('[data-dsp-search]');
        const filterButtons = Array.from(panel.querySelectorAll('[data-dsp-filter]'));
        const filterEmpty = panel.querySelector('[data-dsp-filter-empty]');
        const resetFilterBtn = panel.querySelector('[data-dsp-reset-filter]');
        const autoSeqBtn = panel.querySelector('[data-dsp-autoseq]');
        const clearBtn = panel.querySelector('[data-dsp-clear]');
        const countSelectedEl = panel.querySelector('[data-dsp-count="selected"]');
        const countStarterEl = panel.querySelector('[data-dsp-count="starter"]');
        const countBenchEl = panel.querySelector('[data-dsp-count="bench"]');
        const footerHintEl = panel.querySelector('[data-dsp-footer-hint]');
        const headerBadgeEl = teamId ? document.querySelector(`[data-dsp-header-summary="${teamId}"]`) : null;
        const submitBtn = form?.querySelector('[data-dsp-submit]');
        const nextVersion = panel.dataset.nextVersion || '1';

        let activeFilter = 'all';

        const syncPanel = () => {
            const query = (searchInput?.value ?? '').trim().toLowerCase();
            let selectedCount = 0;
            let starterCount = 0;
            let benchCount = 0;
            let visibleCount = 0;

            for (const row of rows) {
                const selectInput = row.querySelector('[data-lineup-select]');
                const starterInput = row.querySelector('[data-lineup-starter]');
                const roleInput = row.querySelector('[data-lineup-role]');
                const isSelected = Boolean(selectInput?.checked);
                const isStarter = isSelected && Boolean(starterInput?.checked);
                const isBench = isSelected && !isStarter;

                if (isSelected) {
                    selectedCount += 1;
                }
                if (isStarter) {
                    starterCount += 1;
                }
                if (isBench) {
                    benchCount += 1;
                }

                if (!supportsHas) {
                    row.classList.toggle('is-selected', isSelected);
                    row.classList.toggle('is-starter', isStarter);
                    row.classList.toggle('is-bench', isBench);
                }

                const haystack = `${row.dataset.searchText ?? ''} ${roleInput?.value ?? ''}`.toLowerCase();
                const matchesQuery = query === '' || haystack.includes(query);
                const matchesFilter =
                    activeFilter === 'all' ||
                    (activeFilter === 'selected' && isSelected) ||
                    (activeFilter === 'starter' && isStarter) ||
                    (activeFilter === 'bench' && isBench);

                const isVisible = matchesQuery && matchesFilter;
                row.hidden = !isVisible;
                if (isVisible) {
                    visibleCount += 1;
                }
            }

            if (countSelectedEl) {
                countSelectedEl.textContent = String(selectedCount);
            }
            if (countStarterEl) {
                countStarterEl.textContent = String(starterCount);
            }
            if (countBenchEl) {
                countBenchEl.textContent = String(benchCount);
            }
            if (filterEmpty && rows.length > 0) {
                filterEmpty.hidden = visibleCount > 0;
            }
            if (footerHintEl) {
                if (selectedCount === 0) {
                    footerHintEl.textContent = 'Pilih minimal 1 pemain sebelum menyimpan DSP.';
                    footerHintEl.classList.add('text-danger', 'font-semibold');
                    footerHintEl.classList.remove('text-muted');
                } else {
                    footerHintEl.textContent = `${selectedCount} pemain dipilih (${starterCount} inti, ${benchCount} cadangan) · Siap disimpan ke versi ${nextVersion}.`;
                    footerHintEl.classList.remove('text-danger', 'font-semibold');
                    footerHintEl.classList.add('text-muted');
                }
            }
            if (headerBadgeEl && form) {
                headerBadgeEl.textContent = selectedCount > 0
                    ? `${selectedCount} dipilih (${starterCount} inti · ${benchCount} cadangan)`
                    : 'Belum ada pemain dipilih';
            }

            for (const btn of filterButtons) {
                const isActive = btn.dataset.dspFilter === activeFilter;
                btn.setAttribute('aria-pressed', String(isActive));
            }
        };

        const onFormChange = (event) => {
            const target = event.target;
            if (target instanceof HTMLInputElement && target.hasAttribute('data-lineup-starter') && target.checked) {
                const row = target.closest('[data-dsp-row]');
                const selectInput = row?.querySelector('[data-lineup-select]');
                if (selectInput && !selectInput.disabled && !selectInput.checked) {
                    selectInput.checked = true;
                }
            }
            syncPanel();
        };

        const onFormClick = () => {
            window.setTimeout(syncPanel, 0);
        };

        form?.addEventListener('change', onFormChange);
        form?.addEventListener('click', onFormClick);
        searchInput?.addEventListener('input', syncPanel);

        for (const btn of filterButtons) {
            btn.addEventListener('click', () => {
                activeFilter = btn.dataset.dspFilter || 'all';
                syncPanel();
            });
        }

        resetFilterBtn?.addEventListener('click', () => {
            activeFilter = 'all';
            if (searchInput) {
                searchInput.value = '';
            }
            syncPanel();
        });

        autoSeqBtn?.addEventListener('click', () => {
            const selectedRows = [];
            for (const row of rows) {
                const selectInput = row.querySelector('[data-lineup-select]');
                const seqInput = row.querySelector('[data-lineup-seq]');
                if (selectInput?.checked) {
                    selectedRows.push(row);
                } else if (seqInput && !seqInput.disabled) {
                    seqInput.value = '';
                }
            }
            selectedRows.sort((a, b) => {
                const aStarter = Number(Boolean(a.querySelector('[data-lineup-starter]')?.checked));
                const bStarter = Number(Boolean(b.querySelector('[data-lineup-starter]')?.checked));
                return bStarter - aStarter;
            });
            selectedRows.forEach((row, index) => {
                const seqInput = row.querySelector('[data-lineup-seq]');
                if (seqInput && !seqInput.disabled) {
                    seqInput.value = String(index + 1);
                }
            });
            syncPanel();
        });

        clearBtn?.addEventListener('click', () => {
            for (const row of rows) {
                const selectInput = row.querySelector('[data-lineup-select]');
                if (selectInput && !selectInput.disabled) {
                    selectInput.checked = false;
                }
            }
            syncPanel();
        });

        form?.addEventListener('submit', () => {
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                const labelEl = submitBtn.querySelector('[data-dsp-submit-label]');
                if (labelEl) {
                    labelEl.textContent = 'Menyimpan DSP…';
                }
            }
        });

        syncPanel();
    }
};

const initBrackets = () => {
    for (const bracket of document.querySelectorAll('[data-bracket]')) {
        if (initialized.has(bracket)) continue;
        initialized.add(bracket);
        const scroller = bracket.querySelector('[data-bracket-scroll]');
        const rounds = [...bracket.querySelectorAll('[data-bracket-round]')];
        const buttons = [...bracket.querySelectorAll('[data-bracket-go]')];
        const svg = bracket.querySelector('[data-bracket-connectors]');
        const canvas = svg.parentElement;
        const fitRound = bracket.hasAttribute('data-fit-round');
        let firstRound = 0;
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        bracket.querySelector('[data-bracket-navigation]').hidden = false;
        const layout = () => {
            canvas.style.paddingRight = `${Math.max(0, scroller.clientWidth - (rounds.at(-1)?.offsetWidth ?? 0))}px`;
            bracket.classList.remove('is-laid-out');
            const positions = new Map();
            const gap = 16;
            let height = 0;
            for (const [index, round] of rounds.entries()) {
                if (index < firstRound) continue;
                let bottom = 0;
                for (const match of round.querySelectorAll('[data-bracket-match]')) {
                    const sources = [match.dataset.sourceHome, match.dataset.sourceAway]
                        .map(id => positions.get(id)).filter(Boolean);
                    const size = match.offsetHeight;
                    const center = sources.length
                        ? sources.reduce((sum, source) => sum + source.center, 0) / sources.length
                        : bottom + size / 2;
                    const top = Math.max(bottom, center - size / 2);
                    match.style.top = `${top}px`;
                    positions.set(match.dataset.bracketMatch, { match, center: top + size / 2 });
                    bottom = top + size + gap;
                }
                height = Math.max(height, bottom - gap);
            }
            rounds.forEach((round, index) => {
                const list = round.querySelector('[data-bracket-matches]');
                list.style.height = `${height}px`;
                list.style.overflow = index < firstRound ? 'clip' : '';
            });
            bracket.classList.add('is-laid-out');
            const origin = canvas.getBoundingClientRect();
            svg.replaceChildren();
            for (const { match } of positions.values()) {
                const target = match.getBoundingClientRect();
                for (const id of [match.dataset.sourceHome, match.dataset.sourceAway]) {
                    const sourceEntry = positions.get(id);
                    const source = sourceEntry?.match.getBoundingClientRect();
                    if (!source || source.right >= target.left) continue;
                    const x = source.right - origin.left;
                    const y = source.top + source.height / 2 - origin.top;
                    const endX = target.left - origin.left;
                    const endY = target.top + target.height / 2 - origin.top;
                    const middle = (x + endX) / 2;
                    const dy = endY - y;
                    const radius = Math.min(10, Math.abs(dy) / 2, Math.abs(middle - x) / 2, Math.abs(endX - middle) / 2);
                    let d;
                    if (radius < 1) {
                        d = `M ${x} ${y} H ${endX}`;
                    } else {
                        const sign = dy > 0 ? 1 : -1;
                        d = `M ${x} ${y} H ${middle - radius} Q ${middle} ${y} ${middle} ${y + sign * radius} V ${endY - sign * radius} Q ${middle} ${endY} ${middle + radius} ${endY} H ${endX}`;
                    }
                    const isDecided = sourceEntry.match.dataset.decided === 'true';
                    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    path.setAttribute('d', d);
                    path.setAttribute('stroke', isDecided ? 'var(--color-midnight)' : 'var(--color-line)');
                    path.setAttribute('stroke-width', isDecided ? '2' : '1.75');
                    path.setAttribute('stroke-linecap', 'round');
                    path.setAttribute('stroke-linejoin', 'round');
                    svg.append(path);
                }
            }
        };
        const sync = () => {
            const left = scroller.getBoundingClientRect().left;
            const distances = rounds.map(round => Math.abs(round.getBoundingClientRect().left - left));
            const active = distances.indexOf(Math.min(...distances));
            if (fitRound && active !== firstRound) {
                firstRound = active;
                layout();
            }
            buttons.forEach((button, index) => {
                if (index === active) button.setAttribute('aria-current', 'step');
                else button.removeAttribute('aria-current');
            });
        };
        buttons.forEach((button, index) => button.addEventListener('click', () => {
            scroller.scrollTo({
                left: rounds[index].offsetLeft,
                behavior: reducedMotion.matches ? 'instant' : 'smooth',
            });
        }));
        scroller.addEventListener('scroll', sync, { passive: true });
        const observer = new ResizeObserver(layout);
        observer.observe(scroller);
        for (const card of bracket.querySelectorAll('[data-bracket-match] article')) observer.observe(card);
        cleanupCallbacks.push(() => observer.disconnect());
        layout();
    }
};

const bootstrapPage = () => {
    document.querySelector('[data-form-errors]')?.focus();
    initPasswordToggle();
    initAdminNav();
    initLivePoll();
    initCarousel();
    initScrollReveal();
    initCountUp();
    initDspLineup();
    initBrackets();
};

document.addEventListener('livewire:navigating', runCleanups);
document.addEventListener('livewire:navigated', bootstrapPage);

initSelectDropdowns();
Alpine.data('logoEditor', logoEditor);
Livewire.start();
