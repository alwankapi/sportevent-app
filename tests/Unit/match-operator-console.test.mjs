import test from 'node:test';
import assert from 'node:assert/strict';
import crypto from 'node:crypto';
import { createMatchOperatorConsole, generateUuid } from '../../resources/js/match-operator-console.js';

const UUID_V4_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

test('generateUuid uses native randomUUID when available (HTTPS / localhost)', () => {
    const fixed = '11111111-2222-4333-8444-555555555555';
    const uuid = generateUuid({
        randomUUID: () => fixed,
    });
    assert.equal(uuid, fixed);
});

test('generateUuid falls back to crypto.getRandomValues on non-HTTPS LAN origins (http://192.168.x.x)', () => {
    const lanCrypto = {
        getRandomValues: (arr) => crypto.getRandomValues(arr),
    };

    const seen = new Set();
    for (let i = 0; i < 100; i += 1) {
        const uuid = generateUuid(lanCrypto);
        assert.match(uuid, UUID_V4_REGEX);
        assert.equal(seen.has(uuid), false);
        seen.add(uuid);
    }
});

test('generateUuid falls back to Math.random when Web Crypto is completely unavailable', () => {
    const seen = new Set();
    for (let i = 0; i < 50; i += 1) {
        const uuid = generateUuid(null);
        assert.match(uuid, UUID_V4_REGEX);
        assert.equal(seen.has(uuid), false);
        seen.add(uuid);
    }
});

test('operator prepares both lineups, records events, then reviews only after regulation ends', () => {
    const state = {
        match: { status: 'scheduled', periods_configured: 2, extra_time_enabled: true },
        lineups: { home: { has_dsp: true }, away: { has_dsp: false } },
        periods: [],
    };
    const vm = createMatchOperatorConsole({ initialState: state });
    assert.equal(vm.step, 1);
    assert.equal(vm.canStartPeriod, false);
    assert.equal(vm.canRecord, false);
    state.lineups.away.has_dsp = true;
    assert.equal(vm.canStartPeriod, true);

    state.match.status = 'live';
    state.match.is_dsp_locked = true;
    state.periods.push({ period_number: 1, started_at: '2026-01-01T10:00:00Z' });
    assert.equal(vm.step, 2);
    assert.equal(vm.canRecord, true);
    assert.equal(vm.readyForReview, false);

    state.match.status = 'break';
    state.periods[0].ended_at = '2026-01-01T10:45:00Z';
    vm.switchTab('substitution');
    assert.equal(vm.isHalftimeInput, true);
    assert.equal(vm.readyForReview, false);
    assert.deepEqual(vm.buildTimePayload(), { period_number: 2, clock_minute: null, stoppage_minute: null, is_halftime: true });

    state.periods.push({ period_number: 2, started_at: '2026-01-01T11:00:00Z', ended_at: '2026-01-01T11:45:00Z' });
    state.match.home_score = 1;
    assert.equal(vm.step, 3);
    assert.equal(vm.canStartPeriod, false);
    assert.equal(vm.readyForReview, true);
    state.match.away_score = 1;
    assert.equal(vm.step, 2);
    assert.equal(vm.canStartPeriod, true);
    assert.equal(vm.readyForReview, false);
    state.periods.push({ period_number: 3, started_at: '2026-01-01T12:00:00Z', ended_at: '2026-01-01T12:15:00Z' });
    state.match.home_score = 2;
    assert.equal(vm.nextPeriodNumber, 4);
    assert.equal(vm.readyForReview, false);
    state.periods.push({ period_number: 4, started_at: '2026-01-01T12:20:00Z', ended_at: '2026-01-01T12:35:00Z' });
    assert.equal(vm.readyForReview, true);
    state.match.is_result_confirmed = true;
    assert.equal(vm.readyForReview, false);
    assert.equal(vm.canRecord, false);
    assert.equal(vm.canStartPeriod, false);
});

test('futsal clock uses five-minute extra periods after normal time', () => {
    const vm = createMatchOperatorConsole({ initialState: {
        match: { periods_configured: 2, period_minutes: 20, extra_time_minutes: 5 },
        periods: [{ period_number: 4, started_at: new Date(Date.now() - 300000).toISOString() }],
    } });
    const clock = vm.computeCurrentServerClock();
    assert.equal(clock.clock_minute, 50);
    assert.equal(clock.stoppage_minute, 1);
});

test('late event requires a valid minute and a manual correction applies only once', () => {
    const vm = createMatchOperatorConsole({ initialState: {
        match: { status: 'break', home_team_competition_id: 1, away_team_competition_id: 2 },
        periods: [{ period_number: 1, ended_at: '2026-01-01T10:45:00Z' }],
    }, endpoints: { storeEvent: '/events' } });
    vm.isOnline = false;
    vm.updateClockDisplay();
    vm.goalScorerId = 7;
    vm.submitGoal();
    assert.equal(vm.queue.length, 0);
    assert.match(vm.actionError, /menit/);
    vm.manualTimeMode = true;
    vm.minuteInput = '45';
    vm.stoppageInput = '2';
    vm.submitGoal();
    assert.equal(vm.queue[0].payload.period_number, 1);
    assert.equal(vm.queue[0].payload.clock_minute, 45);
    assert.equal(vm.queue[0].payload.stoppage_minute, 2);
    assert.equal(vm.manualTimeMode, false);
    assert.equal(vm.minuteInput, '');
    assert.equal(vm.stoppageInput, '');
});

test('operator console queues events cleanly when crypto.randomUUID is unavailable (http://192.168.x.x)', () => {
    const originalWindow = globalThis.window;
    const originalNavigator = globalThis.navigator;
    const originalCrypto = Object.getOwnPropertyDescriptor(globalThis, 'crypto');

    const storageMap = new Map();
    globalThis.window = {
        localStorage: {
            getItem: (key) => storageMap.get(key) ?? null,
            setItem: (key, value) => storageMap.set(key, String(value)),
        },
        setInterval: () => 1,
        clearInterval: () => {},
        addEventListener: () => {},
        removeEventListener: () => {},
    };
    Object.defineProperty(globalThis, 'navigator', {
        configurable: true,
        value: { onLine: false },
    });
    Object.defineProperty(globalThis, 'crypto', {
        configurable: true,
        value: {
            getRandomValues: (arr) => crypto.getRandomValues(arr),
        },
    });

    try {
        const consoleVm = createMatchOperatorConsole({
            endpoints: {
                state: '/state',
                startPeriod: '/start',
                endPeriod: '/end',
                storeEvent: '/events',
                storeSubstitutions: '/subs',
                voidEventBase: '/void',
                draft: '/draft',
                finalizeMatch: '/finalize',
                exportPdf: '/pdf',
                dsp: '/dsp',
                scoreConsole: '/scores',
                operatorHome: '/operator',
            },
            initialState: {
                match: {
                    id: 16,
                    status: 'live',
                    home_score: 0,
                    away_score: 0,
                    home_team_competition_id: 101,
                    away_team_competition_id: 102,
                    home_team_name: 'Garuda',
                    away_team_name: 'Bintang',
                    period_minutes: 25,
                    periods_configured: 2,
                },
                clock: { period_number: 1, clock_minute: 7, stoppage_minute: null, server_time: new Date().toISOString() },
                periods: [],
                lineups: {
                    home: {
                        has_dsp: true,
                        players: [
                            { competition_roster_id: 1, jersey_number: '7', full_name: 'Pemain 07', on_pitch: true, sent_off: false, yellow_count: 0 },
                            { competition_roster_id: 2, jersey_number: '10', full_name: 'Pemain 10', on_pitch: false, subbed_out: false, sent_off: false, yellow_count: 0 },
                        ],
                    },
                    away: { has_dsp: true, players: [] },
                },
                events: [],
                summary: { latest: null, latest_final: null, versions: [] },
                capabilities: { can_operate: true },
            },
        });

        consoleVm.selectedTeamId = 101;
        consoleVm.goalScorerId = 1;
        consoleVm.submitGoal();

        assert.equal(consoleVm.queue.length, 1);
        assert.match(consoleVm.queue[0].queue_id, UUID_V4_REGEX);
        assert.match(consoleVm.queue[0].payload.client_uuid, UUID_V4_REGEX);
        assert.equal(consoleVm.queue[0].status, 'pending');

        consoleVm.switchTab('substitution');
        consoleVm.subPairs = [{ out_roster_id: '1', in_roster_id: '2' }];
        consoleVm.submitSubstitutions();

        assert.equal(consoleVm.queue.length, 2);
        assert.match(consoleVm.queue[1].payload.pairs[0].client_uuid, UUID_V4_REGEX);
    } finally {
        if (originalWindow === undefined) {
            delete globalThis.window;
        } else {
            globalThis.window = originalWindow;
        }
        if (originalNavigator === undefined) {
            delete globalThis.navigator;
        } else {
            Object.defineProperty(globalThis, 'navigator', { configurable: true, value: originalNavigator });
        }
        if (originalCrypto) {
            Object.defineProperty(globalThis, 'crypto', originalCrypto);
        }
    }
});
