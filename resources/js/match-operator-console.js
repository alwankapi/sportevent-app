const storageKeyForMatch = (matchId) => `bananu_match_operator_queue_v1_${matchId}`;

const formatUuidBytes = (bytes) => {
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20, 32)}`;
};

export const generateUuid = (cryptoApi = typeof globalThis !== 'undefined' ? globalThis.crypto : undefined) => {
    if (typeof cryptoApi?.randomUUID === 'function') {
        return cryptoApi.randomUUID();
    }

    if (typeof cryptoApi?.getRandomValues === 'function') {
        const bytes = new Uint8Array(16);
        cryptoApi.getRandomValues(bytes);
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        return formatUuidBytes(bytes);
    }

    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
        const rand = Math.floor(Math.random() * 16);
        const value = char === 'x' ? rand : (rand & 0x3) | 0x8;
        return value.toString(16);
    });
};

const readCsrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const parseValidationError = (payload, status) => {
    if (payload?.errors && typeof payload.errors === 'object') {
        const firstKey = Object.keys(payload.errors)[0];
        if (firstKey && Array.isArray(payload.errors[firstKey]) && payload.errors[firstKey][0]) {
            return String(payload.errors[firstKey][0]);
        }
    }

    if (typeof payload?.message === 'string' && payload.message.trim() !== '') {
        return payload.message;
    }

    if (status === 401 || status === 419) {
        return 'Sesi masuk berakhir. Muat ulang halaman dan masuk kembali.';
    }

    if (status === 403) {
        return 'Akses ditolak untuk tindakan ini.';
    }

    return `Gagal menyinkronkan ke server (HTTP ${status}).`;
};

const formatClockTime = (secondsTotal) => {
    const safeSeconds = Math.max(0, Math.floor(secondsTotal));
    const mins = Math.floor(safeSeconds / 60);
    const secs = safeSeconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
};

export function createMatchOperatorConsole(config) {
    return {
        endpoints: config.endpoints,
        matchState: config.initialState,
        isOnline: typeof navigator !== 'undefined' ? navigator.onLine : true,
        isLoadingState: false,
        isSyncing: false,
        periodBusy: false,
        finalizeBusy: false,
        loadError: '',
        actionMessage: '',
        actionError: '',

        // Active UI form mode: 'goal' | 'card' | 'substitution'
        activeTab: 'goal',
        selectedTeamId: config.initialState?.match?.home_team_competition_id ?? null,

        // Goal form state
        goalScorerId: '',
        goalAssistId: '',
        goalOwnGoal: false,

        // Card form state
        cardType: 'yellow_card',
        cardPlayerId: '',
        confirmSecondYellowPending: false,

        // Substitution form state
        subPairs: [{ out_roster_id: '', in_roster_id: '' }],

        // Editable time overrides
        manualTimeMode: false,
        periodInput: config.initialState?.clock?.period_number ?? 1,
        minuteInput: config.initialState?.clock?.clock_minute ?? 1,
        stoppageInput: config.initialState?.clock?.stoppage_minute ?? '',
        isHalftimeInput: false,
        noteInput: '',

        // Void dialog state
        voidTargetEvent: null,
        voidReason: '',
        voidBusy: false,
        voidError: '',

        // Finalize match dialog/panel state
        lateEntryOpen: false,
        finalizeOpen: false,
        penaltyHomeInput: 0,
        penaltyAwayInput: 0,

        // Offline queue & clock tracking
        queue: [],
        clockOffsetMs: 0,
        liveTimerText: '00:00',
        liveStoppageLabel: '',
        _tickerId: null,
        _syncIntervalId: null,
        _onlineHandler: null,
        _offlineHandler: null,
        _visibilityHandler: null,

        init() {
            this.loadQueue();
            if (this.atHalftime) {
                this.switchTab('substitution');
            }
            this.recalibrateClockOffset();
            this.syncTimeInputsFromServerClock();
            this.updateClockDisplay();

            this._tickerId = window.setInterval(() => {
                this.updateClockDisplay();
            }, 1000);

            this._syncIntervalId = window.setInterval(() => {
                if (this.isOnline && !document.hidden && !this.isSyncing) {
                    if (this.pendingQueueCount > 0) {
                        this.syncQueue();
                    } else {
                        this.refreshState(true);
                    }
                }
            }, 15000);

            this._onlineHandler = () => {
                this.isOnline = true;
                this.actionMessage = 'Koneksi tersambung kembali. Menyinkronkan data…';
                this.syncQueue();
            };

            this._offlineHandler = () => {
                this.isOnline = false;
                this.actionMessage = 'Koneksi terputus. Pencatatan disimpan sementara di perangkat ini.';
            };

            this._visibilityHandler = () => {
                if (!document.hidden && this.isOnline) {
                    this.refreshState(true);
                }
            };

            window.addEventListener('online', this._onlineHandler);
            window.addEventListener('offline', this._offlineHandler);
            document.addEventListener('visibilitychange', this._visibilityHandler);

            if (this.isOnline && this.pendingQueueCount > 0) {
                this.syncQueue();
            }
        },

        destroy() {
            if (this._tickerId) {
                window.clearInterval(this._tickerId);
            }
            if (this._syncIntervalId) {
                window.clearInterval(this._syncIntervalId);
            }
            if (this._onlineHandler) {
                window.removeEventListener('online', this._onlineHandler);
            }
            if (this._offlineHandler) {
                window.removeEventListener('offline', this._offlineHandler);
            }
            if (this._visibilityHandler) {
                document.removeEventListener('visibilitychange', this._visibilityHandler);
            }
        },

        get match() {
            return this.matchState.match;
        },

        get capabilities() {
            return this.matchState.capabilities;
        },

        get activePeriod() {
            const periods = this.matchState.periods ?? [];
            return periods.find((p) => p.started_at && !p.ended_at) ?? null;
        },

        get recordedPeriodNumbers() {
            return (this.matchState.periods ?? []).map((p) => Number(p.period_number));
        },

        get nextPeriodNumber() {
            const recorded = this.recordedPeriodNumbers;
            const normalPeriods = Number(this.match.periods_configured || 2);
            const playExtraTime = this.match.extra_time_enabled && (
                this.displayedHomeScore === this.displayedAwayScore || recorded.includes(normalPeriods + 1)
            );
            const maxPeriods = playExtraTime ? Math.min(6, normalPeriods + 2) : normalPeriods;

            for (let p = 1; p <= maxPeriods; p += 1) {
                if (!recorded.includes(p)) {
                    return p;
                }
            }
            return null;
        },

        get lineupsReady() {
            return this.matchState.lineups.home.has_dsp && this.matchState.lineups.away.has_dsp;
        },

        get preparing() {
            return !this.match.is_dsp_locked && !this.activePeriod && !this.recordedPeriodNumbers.length;
        },

        get step() {
            if (this.match.is_result_confirmed || this.readyForReview) {
                return 3;
            }
            return this.preparing ? 1 : 2;
        },

        get canStartPeriod() {
            return !this.activePeriod && this.nextPeriodNumber !== null && !this.match.is_result_confirmed
                && ['scheduled', 'live', 'break'].includes(this.match.status)
                && (this.lineupsReady || Boolean(this.match.is_dsp_locked));
        },

        get atHalftime() {
            return !this.activePeriod && this.match.status === 'break' && this.nextPeriodNumber === 2
                && Number(this.match.periods_configured || 2) > 1;
        },

        get readyForReview() {
            if (this.activePeriod || this.match.is_result_confirmed) {
                return false;
            }
            if (this.match.status === 'finished') {
                return true;
            }
            if (!['live', 'break'].includes(this.match.status)) {
                return false;
            }
            return this.nextPeriodNumber === null;
        },

        get canRecord() {
            return !this.match.is_result_confirmed && ['live', 'break', 'finished'].includes(this.match.status)
                && (this.matchState.lineups.home.has_dsp || this.matchState.lineups.away.has_dsp);
        },

        get pendingQueueCount() {
            return this.queue.filter((item) => item.status === 'pending' || item.status === 'syncing').length;
        },

        get failedQueueCount() {
            return this.queue.filter((item) => item.status === 'failed').length;
        },

        get pendingHomeDelta() {
            return this.queue
                .filter((item) => item.status !== 'failed')
                .reduce((sum, item) => sum + Number(item.optimistic_delta?.home ?? 0), 0);
        },

        get pendingAwayDelta() {
            return this.queue
                .filter((item) => item.status !== 'failed')
                .reduce((sum, item) => sum + Number(item.optimistic_delta?.away ?? 0), 0);
        },

        get displayedHomeScore() {
            return Number(this.match.home_score ?? 0) + this.pendingHomeDelta;
        },

        get displayedAwayScore() {
            return Number(this.match.away_score ?? 0) + this.pendingAwayDelta;
        },

        get selectedTeamSide() {
            return Number(this.selectedTeamId) === Number(this.match.away_team_competition_id) ? 'away' : 'home';
        },

        get selectedTeamName() {
            return this.selectedTeamSide === 'away'
                ? (this.match.away_team_name || 'Tim Tandang')
                : (this.match.home_team_name || 'Tim Kandang');
        },

        get currentTeamPlayers() {
            return this.effectivePlayersForTeam(this.selectedTeamId);
        },

        get onPitchPlayers() {
            return this.currentTeamPlayers.filter((p) => p.on_pitch && !p.sent_off);
        },

        get cardEligiblePlayers() {
            return this.currentTeamPlayers.filter((p) => !p.sent_off);
        },

        get subOutEligiblePlayers() {
            return this.currentTeamPlayers.filter((p) => p.on_pitch && !p.sent_off);
        },

        get subInEligiblePlayers() {
            const allowReentry = Boolean(this.match.allow_reentry);
            return this.currentTeamPlayers.filter((p) => {
                if (p.sent_off || p.on_pitch) {
                    return false;
                }
                if (!allowReentry && p.subbed_out) {
                    return false;
                }
                return true;
            });
        },

        get isSelectedCardPlayerSecondYellow() {
            if (this.cardType !== 'yellow_card' || !this.cardPlayerId) {
                return false;
            }
            const player = this.currentTeamPlayers.find(
                (p) => Number(p.competition_roster_id) === Number(this.cardPlayerId)
            );
            return Number(player?.yellow_count ?? 0) >= 1;
        },

        get needPenaltyForFinalize() {
            return (
                this.displayedHomeScore === this.displayedAwayScore &&
                Boolean(this.match.penalty_shootout_enabled)
            );
        },

        get timelineEvents() {
            const serverEvents = (this.matchState.events ?? []).map((ev) => ({
                ...ev,
                _is_queued: false,
                _queue_status: 'synced',
            }));

            const queuedEntries = [];
            for (const item of this.queue) {
                if (item.kind === 'event') {
                    queuedEntries.push({
                        id: item.queue_id,
                        _queue_id: item.queue_id,
                        _is_queued: true,
                        _queue_status: item.status,
                        _queue_error: item.error,
                        team_competition_id: item.payload.team_competition_id,
                        event_type: item.payload.event_type,
                        competition_roster_id: item.payload.competition_roster_id,
                        related_roster_id: item.payload.related_roster_id ?? null,
                        period_number: item.payload.period_number,
                        clock_minute: item.payload.clock_minute,
                        stoppage_minute: item.payload.stoppage_minute,
                        event_data: {
                            own_goal: Boolean(item.payload.own_goal),
                            is_halftime: Boolean(item.payload.is_halftime),
                            second_yellow: Boolean(item.payload.confirm_second_yellow),
                            note: item.payload.note ?? null,
                        },
                        voided_at: null,
                    });
                } else if (item.kind === 'substitution_batch') {
                    for (const pair of item.payload.pairs ?? []) {
                        queuedEntries.push({
                            id: `${item.queue_id}-${pair.client_uuid}`,
                            _queue_id: item.queue_id,
                            _is_queued: true,
                            _queue_status: item.status,
                            _queue_error: item.error,
                            team_competition_id: item.payload.team_competition_id,
                            event_type: 'substitution',
                            competition_roster_id: pair.out_roster_id,
                            related_roster_id: pair.in_roster_id,
                            period_number: item.payload.period_number,
                            clock_minute: item.payload.clock_minute,
                            stoppage_minute: item.payload.stoppage_minute,
                            event_data: {
                                is_halftime: Boolean(item.payload.is_halftime),
                                note: pair.note ?? null,
                            },
                            voided_at: null,
                        });
                    }
                }
            }

            return [...queuedEntries.reverse(), ...serverEvents.slice().reverse()];
        },

        effectivePlayersForTeam(teamId) {
            const side = Number(teamId) === Number(this.match.away_team_competition_id) ? 'away' : 'home';
            const basePlayers = (this.matchState.lineups?.[side]?.players ?? []).map((p) => ({ ...p }));
            const byId = new Map(basePlayers.map((p) => [Number(p.competition_roster_id), p]));

            for (const item of this.queue) {
                if (item.status === 'failed') {
                    continue;
                }
                if (item.kind === 'event' && Number(item.payload.team_competition_id) === Number(teamId)) {
                    const primary = byId.get(Number(item.payload.competition_roster_id));
                    const related = item.payload.related_roster_id
                        ? byId.get(Number(item.payload.related_roster_id))
                        : null;

                    if (item.payload.event_type === 'yellow_card' && primary) {
                        primary.yellow_count += 1;
                        if (primary.yellow_count >= 2 || item.payload.confirm_second_yellow) {
                            primary.sent_off = true;
                            primary.on_pitch = false;
                        }
                    } else if (item.payload.event_type === 'red_card' && primary) {
                        primary.sent_off = true;
                        primary.on_pitch = false;
                    } else if (item.payload.event_type === 'substitution' && primary && related) {
                        primary.on_pitch = false;
                        primary.subbed_out = true;
                        related.on_pitch = true;
                    }
                } else if (item.kind === 'substitution_batch' && Number(item.payload.team_competition_id) === Number(teamId)) {
                    for (const pair of item.payload.pairs ?? []) {
                        const outPlayer = byId.get(Number(pair.out_roster_id));
                        const inPlayer = byId.get(Number(pair.in_roster_id));
                        if (outPlayer && inPlayer) {
                            outPlayer.on_pitch = false;
                            outPlayer.subbed_out = true;
                            inPlayer.on_pitch = true;
                        }
                    }
                }
            }

            return basePlayers;
        },

        hasTeamDsp(teamId) {
            const side = Number(teamId) === Number(this.match.away_team_competition_id) ? 'away' : 'home';
            return Boolean(this.matchState.lineups?.[side]?.has_dsp);
        },

        loadQueue() {
            try {
                const raw = window.localStorage.getItem(storageKeyForMatch(this.match.id));
                const parsed = raw ? JSON.parse(raw) : [];
                this.queue = Array.isArray(parsed)
                    ? parsed.map((item) => ({
                          ...item,
                          status: item.status === 'syncing' ? 'pending' : item.status,
                      }))
                    : [];
            } catch (_error) {
                this.queue = [];
            }
        },

        saveQueue() {
            try {
                window.localStorage.setItem(storageKeyForMatch(this.match.id), JSON.stringify(this.queue));
            } catch (_error) {
                // Ignore localStorage quota failure
            }
        },

        recalibrateClockOffset() {
            const serverMs = Date.parse(this.matchState?.clock?.server_time ?? '');
            if (Number.isFinite(serverMs)) {
                this.clockOffsetMs = serverMs - Date.now();
            }
        },

        computeCurrentServerClock() {
            const active = this.activePeriod;
            if (!active || !active.started_at) {
                return {
                    period_number: this.recordedPeriodNumbers.at(-1) ?? 1,
                    clock_minute: null,
                    stoppage_minute: null,
                    elapsed_seconds: 0,
                    is_running: false,
                };
            }

            const startedMs = Date.parse(active.started_at);
            const nowServerMs = Date.now() + this.clockOffsetMs;
            const elapsedSeconds = Math.max(0, Math.floor((nowServerMs - startedMs) / 1000));
            const normalMinutes = Math.max(1, Number(this.match.period_minutes || 45));
            const normalPeriods = Number(this.match.periods_configured || 2);
            const periodNumber = Number(active.period_number);
            const elapsedMinutes = Math.floor(elapsedSeconds / 60) + 1;
            const periodMinutes = periodNumber > normalPeriods ? Number(this.match.extra_time_minutes || normalMinutes) : normalMinutes;
            const baseOffset = Math.min(periodNumber - 1, normalPeriods) * normalMinutes
                + Math.max(0, periodNumber - 1 - normalPeriods) * periodMinutes;
            const periodCap = baseOffset + periodMinutes;

            if (elapsedMinutes <= periodMinutes) {
                return {
                    period_number: periodNumber,
                    clock_minute: baseOffset + elapsedMinutes,
                    stoppage_minute: null,
                    elapsed_seconds: baseOffset * 60 + elapsedSeconds,
                    is_running: true,
                };
            }

            return {
                period_number: periodNumber,
                clock_minute: periodCap,
                stoppage_minute: elapsedMinutes - periodMinutes,
                elapsed_seconds: baseOffset * 60 + elapsedSeconds,
                is_running: true,
            };
        },

        updateClockDisplay() {
            const clock = this.computeCurrentServerClock();
            if (!clock.is_running) {
                this.liveTimerText = this.match.status === 'break' ? 'ISTIRAHAT' : '00:00';
                this.liveStoppageLabel = '';
            } else {
                this.liveTimerText = formatClockTime(clock.elapsed_seconds);
                this.liveStoppageLabel = clock.stoppage_minute ? `+${clock.stoppage_minute}'` : '';
            }

            if (!this.manualTimeMode) {
                this.syncTimeInputsFromServerClock(clock);
            }
        },

        syncTimeInputsFromServerClock(clockOverride = null) {
            const clock = clockOverride ?? this.computeCurrentServerClock();
            if (clock.period_number) {
                this.periodInput = clock.period_number;
            }
            this.minuteInput = clock.clock_minute ?? '';
            this.stoppageInput = clock.stoppage_minute ? String(clock.stoppage_minute) : '';
        },

        resetEventTime() {
            this.manualTimeMode = false;
            this.isHalftimeInput = this.atHalftime && this.activeTab === 'substitution';
            this.syncTimeInputsFromServerClock();
        },

        selectTeam(teamId) {
            if (Number(teamId) === Number(this.selectedTeamId)) {
                return;
            }
            this.selectedTeamId = Number(teamId);
            this.goalOwnGoal = false;
            this.goalScorerId = '';
            this.goalAssistId = '';
            this.cardPlayerId = '';
            this.confirmSecondYellowPending = false;
            this.subPairs = [{ out_roster_id: '', in_roster_id: '' }];
            this.actionError = '';
        },

        switchTab(tab) {
            this.activeTab = tab;
            this.actionError = '';
            this.confirmSecondYellowPending = false;
            this.isHalftimeInput = tab === 'substitution' && this.atHalftime;
        },

        addSubPair() {
            if (this.subPairs.length < 10) {
                this.subPairs.push({ out_roster_id: '', in_roster_id: '' });
            }
        },

        removeSubPair(index) {
            if (this.subPairs.length > 1) {
                this.subPairs.splice(index, 1);
            }
        },

        get timeError() {
            if (this.activeTab === 'substitution' && this.isHalftimeInput) {
                return '';
            }
            const valid = (value, min, max) => value !== '' && value != null && Number.isInteger(Number(value))
                && Number(value) >= min && Number(value) <= max;
            if (!valid(this.periodInput, 1, 6)) {
                return 'Isi nomor babak dari 1 sampai 6.';
            }
            if (!valid(this.minuteInput, 0, 999)) {
                return 'Isi menit kejadian dengan angka bulat dari 0 sampai 999.';
            }
            if (this.stoppageInput !== '' && !valid(this.stoppageInput, 0, 99)) {
                return 'Isi menit tambahan dari 0 sampai 99 atau kosongkan.';
            }
            return '';
        },

        buildTimePayload() {
            const isHt = this.activeTab === 'substitution' && Boolean(this.isHalftimeInput);
            const periodNumber = isHt ? 2 : Number(this.periodInput) || null;
            const clockMinute = !isHt && this.minuteInput !== '' && this.minuteInput !== null ? Number(this.minuteInput) : null;
            const stoppageMinute = !isHt && this.stoppageInput !== '' && Number(this.stoppageInput) > 0
                ? Number(this.stoppageInput)
                : null;

            return {
                period_number: periodNumber,
                clock_minute: clockMinute,
                stoppage_minute: stoppageMinute,
                is_halftime: isHt,
            };
        },

        playerNameById(teamId, rosterId) {
            if (!rosterId) {
                return '';
            }
            const side = Number(teamId) === Number(this.match.away_team_competition_id) ? 'away' : 'home';
            const found = (this.matchState.lineups?.[side]?.players ?? []).find(
                (p) => Number(p.competition_roster_id) === Number(rosterId)
            );
            return found ? `#${found.jersey_number ?? '-'} ${found.full_name}` : `#${rosterId}`;
        },

        teamNameById(teamId) {
            if (Number(teamId) === Number(this.match.home_team_competition_id)) {
                return this.match.home_team_name || 'Kandang';
            }
            if (Number(teamId) === Number(this.match.away_team_competition_id)) {
                return this.match.away_team_name || 'Tandang';
            }
            return '';
        },

        submitGoal() {
            this.actionError = '';
            this.actionMessage = '';

            if (this.timeError) {
                this.actionError = this.timeError;
                return;
            }
            if (!this.goalScorerId) {
                this.actionError = 'Pilih pemain pencetak gol terlebih dahulu.';
                return;
            }

            if (!this.goalOwnGoal && this.goalAssistId && Number(this.goalAssistId) === Number(this.goalScorerId)) {
                this.actionError = 'Pemberi assist harus berbeda dengan pencetak gol.';
                return;
            }

            const time = this.buildTimePayload();
            const isHomeTeam = Number(this.selectedTeamId) === Number(this.match.home_team_competition_id);
            const creditHome = this.goalOwnGoal ? !isHomeTeam : isHomeTeam;

            const item = {
                queue_id: generateUuid(),
                kind: 'event',
                url: this.endpoints.storeEvent,
                status: 'pending',
                error: null,
                created_at: new Date().toISOString(),
                summary: `${this.goalOwnGoal ? 'Gol Bunuh Diri' : 'Gol'} · ${this.playerNameById(this.selectedTeamId, this.goalScorerId)}`,
                optimistic_delta: {
                    home: creditHome ? 1 : 0,
                    away: creditHome ? 0 : 1,
                },
                payload: {
                    client_uuid: generateUuid(),
                    team_competition_id: Number(this.selectedTeamId),
                    event_type: 'goal',
                    competition_roster_id: Number(this.goalScorerId),
                    related_roster_id: !this.goalOwnGoal && this.goalAssistId ? Number(this.goalAssistId) : null,
                    own_goal: Boolean(this.goalOwnGoal),
                    ...time,
                    note: this.noteInput.trim() || null,
                },
            };

            this.enqueueAndFlush(item);
            this.goalScorerId = '';
            this.goalAssistId = '';
            this.goalOwnGoal = false;
            this.noteInput = '';
        },

        submitCard(confirmSecondYellow = false) {
            this.actionError = '';
            this.actionMessage = '';

            if (this.timeError) {
                this.actionError = this.timeError;
                return;
            }
            if (!this.cardPlayerId) {
                this.actionError = 'Pilih pemain terlebih dahulu.';
                return;
            }

            if (this.isSelectedCardPlayerSecondYellow && !confirmSecondYellow) {
                this.confirmSecondYellowPending = true;
                return;
            }

            this.confirmSecondYellowPending = false;
            const time = this.buildTimePayload();
            const label = this.cardType === 'red_card'
                ? 'Kartu Merah'
                : (confirmSecondYellow ? 'Kartu Kuning Kedua (Merah)' : 'Kartu Kuning');

            const item = {
                queue_id: generateUuid(),
                kind: 'event',
                url: this.endpoints.storeEvent,
                status: 'pending',
                error: null,
                created_at: new Date().toISOString(),
                summary: `${label} · ${this.playerNameById(this.selectedTeamId, this.cardPlayerId)}`,
                optimistic_delta: { home: 0, away: 0 },
                payload: {
                    client_uuid: generateUuid(),
                    team_competition_id: Number(this.selectedTeamId),
                    event_type: this.cardType,
                    competition_roster_id: Number(this.cardPlayerId),
                    confirm_second_yellow: Boolean(confirmSecondYellow),
                    ...time,
                    note: this.noteInput.trim() || null,
                },
            };

            this.enqueueAndFlush(item);
            this.cardPlayerId = '';
            this.noteInput = '';
        },

        submitSubstitutions() {
            this.actionError = '';
            this.actionMessage = '';

            if (this.timeError) {
                this.actionError = this.timeError;
                return;
            }
            const validPairs = [];
            const usedOut = new Set();
            const usedIn = new Set();

            for (const pair of this.subPairs) {
                if (!pair.out_roster_id || !pair.in_roster_id) {
                    this.actionError = 'Lengkapi pemain keluar dan pemain masuk pada setiap baris pergantian.';
                    return;
                }
                const outId = Number(pair.out_roster_id);
                const inId = Number(pair.in_roster_id);
                if (outId === inId) {
                    this.actionError = 'Pemain keluar dan pemain masuk harus berbeda.';
                    return;
                }
                if (usedOut.has(outId) || usedIn.has(inId)) {
                    this.actionError = 'Pemain yang sama tidak boleh dipilih dua kali dalam satu paket pergantian.';
                    return;
                }
                usedOut.add(outId);
                usedIn.add(inId);
                validPairs.push({
                    client_uuid: generateUuid(),
                    out_roster_id: outId,
                    in_roster_id: inId,
                    note: this.noteInput.trim() || null,
                });
            }

            if (validPairs.length === 0) {
                this.actionError = 'Tambahkan minimal satu pasangan pergantian.';
                return;
            }

            const time = this.buildTimePayload();
            const item = {
                queue_id: generateUuid(),
                kind: 'substitution_batch',
                url: this.endpoints.storeSubstitutions,
                status: 'pending',
                error: null,
                created_at: new Date().toISOString(),
                summary: `Pergantian (${validPairs.length} pasang) · ${this.selectedTeamName}`,
                optimistic_delta: { home: 0, away: 0 },
                payload: {
                    team_competition_id: Number(this.selectedTeamId),
                    ...time,
                    pairs: validPairs,
                },
            };

            this.enqueueAndFlush(item);
            this.subPairs = [{ out_roster_id: '', in_roster_id: '' }];
            this.noteInput = '';
        },

        enqueueAndFlush(item) {
            if (this.manualTimeMode || this.isHalftimeInput) {
                this.resetEventTime();
            }
            this.finalizeOpen = false;
            this.queue.push(item);
            this.saveQueue();

            if (!this.isOnline) {
                this.actionMessage = 'Sedang offline. Kejadian masuk antrean perangkat (Menunggu sinkron).';
                return;
            }

            this.syncQueue();
        },

        async syncQueue() {
            if (this.isSyncing || !this.isOnline) {
                return;
            }

            const hasPending = this.queue.some((item) => item.status === 'pending');
            if (!hasPending) {
                return;
            }

            this.isSyncing = true;
            let syncedAny = false;

            try {
                while (this.isOnline) {
                    const index = this.queue.findIndex((item) => item.status === 'pending');
                    if (index === -1) {
                        break;
                    }

                    const item = this.queue[index];
                    item.status = 'syncing';
                    item.error = null;
                    this.saveQueue();

                    try {
                        const response = await fetch(item.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': readCsrfToken(),
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify(item.payload),
                        });

                        const payload = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            if (response.status >= 400 && response.status < 500) {
                                item.status = 'failed';
                                item.error = parseValidationError(payload, response.status);
                                this.saveQueue();
                                continue;
                            }

                            item.status = 'pending';
                            item.error = parseValidationError(payload, response.status);
                            this.saveQueue();
                            break;
                        }

                        // Remove successfully synced item
                        this.queue.splice(index, 1);
                        this.saveQueue();
                        syncedAny = true;
                    } catch (_networkError) {
                        item.status = 'pending';
                        item.error = 'Koneksi terputus saat mengirim. Menunggu koneksi kembali.';
                        this.isOnline = typeof navigator !== 'undefined' ? navigator.onLine : false;
                        this.saveQueue();
                        break;
                    }
                }
            } finally {
                this.isSyncing = false;
            }

            if (syncedAny) {
                await this.refreshState(true);
                if (this.pendingQueueCount === 0 && this.failedQueueCount === 0) {
                    this.actionMessage = 'Seluruh kejadian tersimpan di server.';
                }
            }
        },

        retryQueueItem(queueId) {
            const item = this.queue.find((entry) => entry.queue_id === queueId);
            if (!item) {
                return;
            }
            item.status = 'pending';
            item.error = null;
            this.saveQueue();
            this.syncQueue();
        },

        retryAllFailed() {
            for (const item of this.queue) {
                if (item.status === 'failed') {
                    item.status = 'pending';
                    item.error = null;
                }
            }
            this.saveQueue();
            this.syncQueue();
        },

        discardQueueItem(queueId) {
            this.queue = this.queue.filter((entry) => entry.queue_id !== queueId);
            this.saveQueue();
        },

        async refreshState(silent = false) {
            if (!silent) {
                this.isLoadingState = true;
            }
            this.loadError = '';

            try {
                const response = await fetch(this.endpoints.state, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });

                const payload = await response.json().catch(() => null);
                if (!response.ok || !payload) {
                    throw new Error(parseValidationError(payload, response.status));
                }

                const previousPeriod = this.activePeriod?.period_number;
                this.matchState = payload;
                this.recalibrateClockOffset();
                if (previousPeriod !== this.activePeriod?.period_number) {
                    this.lateEntryOpen = false;
                    this.finalizeOpen = false;
                    this.switchTab(this.atHalftime ? 'substitution' : 'goal');
                    this.resetEventTime();
                }
                this.updateClockDisplay();
            } catch (error) {
                if (!silent) {
                    this.loadError = error instanceof Error ? error.message : 'Gagal memuat status terbaru.';
                }
            } finally {
                if (!silent) {
                    this.isLoadingState = false;
                }
            }
        },

        async startPeriod(periodNumber) {
            if (!this.canStartPeriod || this.periodBusy || this.finalizeBusy) {
                return;
            }
            if (!this.isOnline) {
                this.actionError = 'Memulai babak memerlukan koneksi ke server.';
                return;
            }

            this.periodBusy = true;
            this.actionError = '';
            this.actionMessage = '';

            try {
                const response = await fetch(this.endpoints.startPeriod, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': readCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ period_number: Number(periodNumber) }),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.actionError = parseValidationError(payload, response.status);
                    return;
                }

                this.manualTimeMode = false;
                await this.refreshState(true);
                this.syncTimeInputsFromServerClock();
                this.actionMessage = payload.message || `Babak ${periodNumber} dimulai. DSP terkunci.`;
            } catch (_error) {
                this.actionError = 'Koneksi gagal saat memulai babak.';
            } finally {
                this.periodBusy = false;
            }
        },

        async endActivePeriod() {
            if (!this.activePeriod) {
                return;
            }
            if (!this.isOnline) {
                this.actionError = 'Menutup babak memerlukan koneksi ke server.';
                return;
            }

            this.periodBusy = true;
            this.actionError = '';
            this.actionMessage = '';

            try {
                const response = await fetch(this.endpoints.endPeriod, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': readCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ period_number: Number(this.activePeriod.period_number) }),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.actionError = parseValidationError(payload, response.status);
                    return;
                }

                this.manualTimeMode = false;
                await this.refreshState(true);
                this.actionMessage = payload.message || 'Babak diakhiri.';
            } catch (_error) {
                this.actionError = 'Koneksi gagal saat mengakhiri babak.';
            } finally {
                this.periodBusy = false;
            }
        },

        openVoidDialog(event) {
            this.voidTargetEvent = event;
            this.voidReason = '';
            this.voidError = '';
            this.$refs.voidDialog?.showModal();
        },

        closeVoidDialog() {
            this.$refs.voidDialog?.close();
            this.voidTargetEvent = null;
            this.voidReason = '';
            this.voidError = '';
        },

        async confirmVoidEvent() {
            if (!this.voidTargetEvent) {
                return;
            }
            if (this.voidReason.trim().length < 3) {
                this.voidError = 'Alasan pembatalan wajib diisi minimal 3 karakter.';
                return;
            }

            this.voidBusy = true;
            this.voidError = '';

            try {
                const response = await fetch(
                    `${this.endpoints.voidEventBase}/${this.voidTargetEvent.id}/void`,
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': readCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ void_reason: this.voidReason.trim() }),
                    }
                );

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.voidError = parseValidationError(payload, response.status);
                    return;
                }

                this.closeVoidDialog();
                await this.refreshState(true);
                this.actionMessage = payload.message || 'Kejadian dibatalkan dan riwayat tersimpan.';
            } catch (_error) {
                this.voidError = 'Koneksi gagal saat membatalkan kejadian.';
            } finally {
                this.voidBusy = false;
            }
        },

        async finalizeMatchResult() {
            if (!this.readyForReview || this.finalizeBusy || this.periodBusy || !this.isOnline) {
                return;
            }
            if (this.pendingQueueCount > 0 || this.failedQueueCount > 0) {
                this.actionError = 'Sinkronkan atau selesaikan semua antrean kejadian sebelum mengunci hasil.';
                return;
            }

            this.finalizeBusy = true;
            this.actionError = '';
            this.actionMessage = '';

            try {
                const body = {
                    home_score: Number(this.displayedHomeScore),
                    away_score: Number(this.displayedAwayScore),
                };
                if (this.needPenaltyForFinalize) {
                    body.home_penalty_score = Number(this.penaltyHomeInput || 0);
                    body.away_penalty_score = Number(this.penaltyAwayInput || 0);
                }

                const response = await fetch(this.endpoints.finalizeMatch, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': readCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(body),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    this.actionError = parseValidationError(payload, response.status);
                    return;
                }

                this.finalizeOpen = false;
                await this.refreshState(true);
                this.actionMessage = payload.message || 'Pertandingan selesai. Draft Match Summary siap diperiksa admin.';
            } catch (_error) {
                this.actionError = 'Koneksi gagal saat menyelesaikan pertandingan.';
            } finally {
                this.finalizeBusy = false;
            }
        },

        formatEventMinute(ev) {
            if (ev.event_data?.is_halftime) {
                return 'HT';
            }
            if (ev.clock_minute === null || ev.clock_minute === undefined) {
                return '–';
            }
            if (ev.stoppage_minute && Number(ev.stoppage_minute) > 0) {
                return `${ev.clock_minute}+${ev.stoppage_minute}'`;
            }
            return `${ev.clock_minute}'`;
        },

        formatEventLabel(ev) {
            if (ev.event_type === 'goal') {
                return ev.event_data?.own_goal ? 'Gol Bunuh Diri (OG)' : 'Gol';
            }
            if (ev.event_type === 'yellow_card') {
                return ev.event_data?.second_yellow ? 'Kartu Kuning ke-2 (Merah)' : 'Kartu Kuning';
            }
            if (ev.event_type === 'red_card') {
                return 'Kartu Merah';
            }
            if (ev.event_type === 'substitution') {
                return 'Pergantian';
            }
            return ev.event_type;
        },

        formatEventDetail(ev) {
            if (ev.event_type === 'substitution') {
                const outName = this.playerNameById(ev.team_competition_id, ev.competition_roster_id);
                const inName = this.playerNameById(ev.team_competition_id, ev.related_roster_id);
                return `Keluar ${outName} → Masuk ${inName}`;
            }

            const primary = this.playerNameById(ev.team_competition_id, ev.competition_roster_id);
            if (ev.event_type === 'goal' && ev.related_roster_id) {
                const assist = this.playerNameById(ev.team_competition_id, ev.related_roster_id);
                return `${primary} (Assist: ${assist})`;
            }
            return primary;
        },
    };
}
