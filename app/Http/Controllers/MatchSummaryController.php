<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatchSubstitutionsRequest;
use App\Http\Requests\StoreMatchSummaryEventRequest;
use App\Http\Requests\UpdateMatchSummaryMetadataRequest;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchOfficial;
use App\Models\MatchPeriod;
use App\Models\MatchSummary;
use App\Models\MatchTeamDetail;
use App\Models\MatchTeamStaff;
use App\Models\User;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use App\Support\MatchEventService;
use App\Support\MatchPeriodService;
use App\Support\MatchSummaryService;
use App\Support\MatchSummarySnapshotBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MatchSummaryController extends Controller
{
    public function show(
        Request $request,
        MatchGame $match,
        MatchPeriodService $periodService,
        MatchEventService $eventService,
        MatchSummarySnapshotBuilder $snapshotBuilder,
    ): View {
        $user = $request->user();
        abort_unless($this->canViewState($user, $match), 403);

        $state = $this->buildStatePayload($user, $match, $periodService, $eventService);
        $match->load([
            'competition.event',
            'competition.sport',
            'stage',
            'group',
            'homeTeam.team',
            'awayTeam.team',
            'venue.venue',
            'teamDetails',
            'teamStaff',
            'officials',
            'events.teamCompetition.team',
            'events.competitionRoster.player',
            'events.relatedRoster.player',
            'events.voidedBy',
            'summaries.finalizedBy',
        ]);

        $eventId = $match->competition->event_id;
        $canFinalize = (bool) $state['capabilities']['can_finalize'];
        $canManageMetadata = (bool) $state['capabilities']['can_manage_metadata'];
        $canOperate = (bool) $state['capabilities']['can_operate'];
        $canExportPdf = (bool) $state['capabilities']['can_export_pdf'];
        $canVoidEvents = $canOperate || ($match->is_result_confirmed && $canFinalize);
        $snapshot = $snapshotBuilder->build($match);
        $staffRows = [];
        foreach ([$match->home_team_competition_id, $match->away_team_competition_id] as $side => $teamId) {
            if ($teamId === null) {
                continue;
            }
            foreach ($snapshot['teams'][$side]['staff'] as $staff) {
                $staffRows[] = ['team_competition_id' => $teamId] + $staff;
            }
        }

        return view('admin.matches.summary', [
            'title' => 'Match Summary · '.($match->match_number ? 'NP '.$match->match_number : 'Laga #'.$match->id),
            'match' => $match,
            'state' => $state,
            'snapshot' => $snapshot,
            'staffRows' => count($staffRows) > 20 ? $state['team_staff'] : $staffRows,
            'officialRows' => MatchSummarySnapshotBuilder::officialRows($snapshot['officials']),
            'goalTotals' => $eventService->goalTotals($match),
            'latestDraft' => $match->summaries->firstWhere('status', 'draft'),
            'latestFinal' => $match->summaries->firstWhere('status', 'final'),
            'canManageMetadata' => $canManageMetadata,
            'canFinalize' => $canFinalize,
            'canOperate' => $canOperate,
            'canExportPdf' => $canExportPdf,
            'canVoidEvents' => $canVoidEvents,
            'canViewDsp' => AdminEventContext::allowsMatchPermission($user, $match, 'match_lineups.view'),
            'canCorrectResult' => AdminEventContext::allowsMatch($user, $match, 'matches.result.correct'),
            'canViewCompetition' => $user->hasPermission('competitions.view') || CoreAccess::allows($user, 'events', 'view', $eventId),
            'hasOperatorAccess' => AdminEventContext::hasOperatorAccess($user),
        ]);
    }

    public function operator(
        Request $request,
        MatchGame $match,
        MatchPeriodService $periodService,
        MatchEventService $eventService,
    ): View {
        $user = $request->user();
        abort_unless(
            AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update'),
            403,
        );

        $state = $this->buildStatePayload($user, $match, $periodService, $eventService);
        $isVolleyball = $match->competition->sport->code === 'volleyball'
            || $match->competition->sport->scoring_model === 'set_based';

        return view('admin.matches.operator-console', [
            'title' => 'Input Langsung Match Summary',
            'match' => $match,
            'isVolleyball' => $isVolleyball,
            'canViewDsp' => AdminEventContext::allowsMatchPermission($user, $match, 'match_lineups.view'),
            'initialState' => $state,
            'endpoints' => [
                'state' => route('internal.scores.summary.state', $match),
                'startPeriod' => route('internal.scores.summary.periods.start', $match),
                'endPeriod' => route('internal.scores.summary.periods.end', $match),
                'storeEvent' => route('internal.scores.summary.events.store', $match),
                'storeSubstitutions' => route('internal.scores.summary.substitutions.store', $match),
                'voidEventBase' => url('/admin/scores/'.$match->id.'/summary/events'),
                'draft' => route('internal.scores.summary.draft', $match),
                'finalizeMatch' => route('internal.scores.finalize', $match),
                'exportPdf' => route('internal.scores.summary.export', $match),
                'dsp' => route('internal.competitions.matches.lineup', $match),
                'scoreConsole' => route('internal.scores.show', $match),
                'operatorHome' => route('internal.operator.home'),
            ],
        ]);
    }

    public function state(
        Request $request,
        MatchGame $match,
        MatchPeriodService $periodService,
        MatchEventService $eventService,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($this->canViewState($user, $match), 403);

        return $this->privateJson($this->buildStatePayload($user, $match, $periodService, $eventService));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStatePayload(
        User $user,
        MatchGame $match,
        MatchPeriodService $periodService,
        MatchEventService $eventService,
    ): array {
        $match->load([
            'competition.event',
            'competition.sport',
            'ruleSet',
            'homeTeam.team',
            'awayTeam.team',
            'venue.venue',
            'periods',
            'teamDetails',
            'teamStaff',
            'officials',
            'lineups.players',
            'events',
            'summaries.finalizedBy',
        ]);

        $config = $match->ruleSet?->sport_config ?? [];
        $allowReentry = (bool) ($config['allow_reentry'] ?? ($match->competition->sport->code === 'futsal'));
        $clock = $periodService->currentClock($match);
        $extraTimeMinutes = $match->extraTimeMinutes();

        $latestSummary = $match->summaries->first();
        $latestFinal = $match->summaries->firstWhere('status', 'final');

        $eventId = $match->competition->event_id;
        $canFinalize = CompetitionAccess::allowsEventPermission($user, $eventId, 'match_summaries.finalize');
        $canManageMetadata = $latestFinal !== null
            ? $canFinalize
            : (CompetitionAccess::allowsEventPermission($user, $eventId, 'events.update') || $canFinalize);

        return [
            'match' => [
                'id' => $match->id,
                'match_number' => $match->match_number,
                'status' => $match->status,
                'is_result_confirmed' => $match->is_result_confirmed,
                'is_dsp_locked' => $match->isDspLocked(),
                'requires_winner' => $match->requiresWinner(),
                'home_score' => $match->home_score,
                'away_score' => $match->away_score,
                'home_penalty_score' => $match->home_penalty_score,
                'away_penalty_score' => $match->away_penalty_score,
                'starts_at' => $match->starts_at?->toIso8601String(),
                'weather' => $match->weather,
                'temperature_c' => $match->temperature_c !== null ? (string) $match->temperature_c : null,
                'attendance' => $match->attendance,
                'venue_name' => $match->venue?->venue?->name,
                'sport_code' => $match->competition->sport->code,
                'sport_name' => $match->competition->sport->name,
                'allow_reentry' => $allowReentry,
                'extra_time_enabled' => $extraTimeMinutes !== null,
                'extra_time_minutes' => $extraTimeMinutes,
                'penalty_shootout_enabled' => $match->requiresWinner() && in_array($match->competition->sport->code, ['football', 'futsal'], true),
                'periods_configured' => (int) ($config['periods'] ?? 2),
                'period_minutes' => (int) ($config['period_minutes'] ?? 45),
                'home_team_competition_id' => $match->home_team_competition_id,
                'away_team_competition_id' => $match->away_team_competition_id,
                'home_team_name' => $match->homeTeam?->team?->name,
                'away_team_name' => $match->awayTeam?->team?->name,
            ],
            'clock' => [
                'period_number' => $clock['period_number'],
                'clock_minute' => $clock['clock_minute'],
                'stoppage_minute' => $clock['stoppage_minute'],
                'server_time' => now()->toIso8601String(),
            ],
            'periods' => $match->periods->map(fn (MatchPeriod $period): array => $this->serializePeriod($period))->values()->all(),
            'team_details' => $match->teamDetails->map(fn (MatchTeamDetail $detail): array => [
                'team_competition_id' => $detail->team_competition_id,
                'shirt_color' => $detail->shirt_color,
                'shorts_color' => $detail->shorts_color,
                'socks_color' => $detail->socks_color,
            ])->values()->all(),
            'team_staff' => $match->teamStaff->map(fn (MatchTeamStaff $staff): array => [
                'id' => $staff->id,
                'team_competition_id' => $staff->team_competition_id,
                'role' => $staff->role,
                'name' => $staff->name,
            ])->values()->all(),
            'officials' => $match->officials->map(fn (MatchOfficial $official): array => [
                'id' => $official->id,
                'role' => $official->role,
                'name' => $official->name,
                'organization' => $official->organization,
            ])->values()->all(),
            'lineups' => [
                'home' => $this->serializeTeamLineup($match, $match->home_team_competition_id, $eventService),
                'away' => $this->serializeTeamLineup($match, $match->away_team_competition_id, $eventService),
            ],
            'events' => $match->events
                ->sortBy([
                    ['period_number', 'asc'],
                    ['clock_minute', 'asc'],
                    ['stoppage_minute', 'asc'],
                    ['occurred_at', 'asc'],
                    ['id', 'asc'],
                ])
                ->map(fn (MatchEvent $event): array => $this->serializeEvent($event))
                ->values()
                ->all(),
            'summary' => [
                'latest' => $latestSummary !== null ? $this->serializeSummaryMeta($latestSummary) : null,
                'latest_final' => $latestFinal !== null ? $this->serializeSummaryMeta($latestFinal) : null,
                'versions' => $match->summaries
                    ->map(fn (MatchSummary $summary): array => $this->serializeSummaryMeta($summary))
                    ->values()
                    ->all(),
            ],
            'capabilities' => [
                'can_operate' => AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update'),
                'can_manage_metadata' => $canManageMetadata,
                'can_finalize' => $canFinalize,
                'can_export_pdf' => AdminEventContext::allowsMatchPermission($user, $match, 'match_summaries.export_pdf'),
                'can_confirm_result' => AdminEventContext::allowsMatchPermission($user, $match, 'matches.result.confirm'),
            ],
        ];
    }

    public function updateMetadata(
        UpdateMatchSummaryMetadataRequest $request,
        MatchGame $match,
    ): JsonResponse|RedirectResponse {
        $data = $request->validated();

        $updated = DB::transaction(function () use ($request, $match, $data): MatchGame {
            $locked = MatchGame::with(['competition', 'teamDetails', 'teamStaff', 'officials'])
                ->whereKey($match->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = [
                'match_number' => $locked->match_number,
                'weather' => $locked->weather,
                'temperature_c' => $locked->temperature_c !== null ? (string) $locked->temperature_c : null,
                'attendance' => $locked->attendance,
                'team_details_count' => $locked->teamDetails->count(),
                'team_staff_count' => $locked->teamStaff->count(),
                'officials_count' => $locked->officials->count(),
            ];

            $matchUpdates = [];
            foreach (['match_number', 'weather', 'temperature_c', 'attendance'] as $field) {
                if (array_key_exists($field, $data)) {
                    $value = $data[$field];
                    $matchUpdates[$field] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
                }
            }

            if ($matchUpdates !== []) {
                $locked->update($matchUpdates);
            }

            if (array_key_exists('team_details', $data)) {
                foreach ($data['team_details'] as $detail) {
                    MatchTeamDetail::updateOrCreate(
                        [
                            'match_id' => $locked->id,
                            'team_competition_id' => (int) $detail['team_competition_id'],
                        ],
                        [
                            'shirt_color' => $this->cleanNullableString($detail['shirt_color'] ?? null),
                            'shorts_color' => $this->cleanNullableString($detail['shorts_color'] ?? null),
                            'socks_color' => $this->cleanNullableString($detail['socks_color'] ?? null),
                        ],
                    );
                }
            }

            if (array_key_exists('team_staff', $data)) {
                MatchTeamStaff::where('match_id', $locked->id)->delete();
                foreach ($data['team_staff'] as $staff) {
                    $staffName = trim((string) ($staff['name'] ?? ''));
                    $staffRole = trim((string) ($staff['role'] ?? ''));
                    if ($staffName === '' || $staffRole === '') {
                        continue;
                    }

                    MatchTeamStaff::create([
                        'match_id' => $locked->id,
                        'team_competition_id' => (int) $staff['team_competition_id'],
                        'role' => $staffRole,
                        'name' => $staffName,
                    ]);
                }
            }

            if (array_key_exists('officials', $data)) {
                MatchOfficial::where('match_id', $locked->id)->delete();
                foreach ($data['officials'] as $official) {
                    $officialName = trim((string) ($official['name'] ?? ''));
                    $officialRole = trim((string) ($official['role'] ?? ''));
                    if ($officialName === '' || $officialRole === '') {
                        continue;
                    }

                    MatchOfficial::create([
                        'match_id' => $locked->id,
                        'role' => $officialRole,
                        'name' => $officialName,
                        'organization' => $this->cleanNullableString($official['organization'] ?? null),
                    ]);
                }
            }

            $fresh = $locked->fresh(['teamDetails', 'teamStaff', 'officials']);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $locked->competition->event_id,
                'action' => 'match.summary.metadata.updated',
                'subject_type' => 'match',
                'subject_id' => $locked->id,
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode([
                    'match_number' => $fresh->match_number,
                    'weather' => $fresh->weather,
                    'temperature_c' => $fresh->temperature_c !== null ? (string) $fresh->temperature_c : null,
                    'attendance' => $fresh->attendance,
                    'team_details_count' => $fresh->teamDetails->count(),
                    'team_staff_count' => $fresh->teamStaff->count(),
                    'officials_count' => $fresh->officials->count(),
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);

            return $fresh;
        });

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => 'Metadata pertandingan berhasil disimpan.',
                'match' => [
                    'id' => $updated->id,
                    'match_number' => $updated->match_number,
                    'weather' => $updated->weather,
                    'temperature_c' => $updated->temperature_c !== null ? (string) $updated->temperature_c : null,
                    'attendance' => $updated->attendance,
                ],
                'team_details' => $updated->teamDetails->map(fn (MatchTeamDetail $detail): array => [
                    'team_competition_id' => $detail->team_competition_id,
                    'shirt_color' => $detail->shirt_color,
                    'shorts_color' => $detail->shorts_color,
                    'socks_color' => $detail->socks_color,
                ])->values()->all(),
                'team_staff' => $updated->teamStaff->map(fn (MatchTeamStaff $staff): array => [
                    'id' => $staff->id,
                    'team_competition_id' => $staff->team_competition_id,
                    'role' => $staff->role,
                    'name' => $staff->name,
                ])->values()->all(),
                'officials' => $updated->officials->map(fn (MatchOfficial $official): array => [
                    'id' => $official->id,
                    'role' => $official->role,
                    'name' => $official->name,
                    'organization' => $official->organization,
                ])->values()->all(),
            ]);
        }

        return back()->with('status', 'Metadata pertandingan berhasil disimpan.');
    }

    public function startPeriod(
        Request $request,
        MatchGame $match,
        MatchPeriodService $periodService,
    ): JsonResponse|RedirectResponse {
        abort_unless(
            AdminEventContext::allowsMatchPermission($request->user(), $match, 'matches.score.update'),
            403,
        );

        $data = $request->validate([
            'period_number' => ['required', 'integer', 'between:1,6'],
        ]);

        $period = $periodService->startPeriod($match, (int) $data['period_number'], $request->user()->id);
        $freshMatch = $match->fresh(['periods', 'ruleSet']);

        if ($request->expectsJson()) {
            $clock = $periodService->currentClock($freshMatch);

            return $this->privateJson([
                'message' => 'Babak '.$period->period_number.' dimulai.',
                'period' => $this->serializePeriod($period),
                'clock' => $clock + ['server_time' => now()->toIso8601String()],
                'match' => [
                    'status' => $freshMatch->status,
                    'is_dsp_locked' => $freshMatch->isDspLocked(),
                    'home_score' => $freshMatch->home_score,
                    'away_score' => $freshMatch->away_score,
                ],
            ], 201);
        }

        return back()->with('status', 'Babak '.$period->period_number.' dimulai.');
    }

    public function endPeriod(
        Request $request,
        MatchGame $match,
        MatchPeriodService $periodService,
    ): JsonResponse|RedirectResponse {
        abort_unless(
            AdminEventContext::allowsMatchPermission($request->user(), $match, 'matches.score.update'),
            403,
        );

        $data = $request->validate([
            'period_number' => ['required', 'integer', 'between:1,6'],
        ]);

        $period = $periodService->endPeriod($match, (int) $data['period_number'], $request->user()->id);
        $freshMatch = $match->fresh(['periods', 'ruleSet']);

        if ($request->expectsJson()) {
            $clock = $periodService->currentClock($freshMatch);

            return $this->privateJson([
                'message' => 'Babak '.$period->period_number.' diakhiri.',
                'period' => $this->serializePeriod($period),
                'clock' => $clock + ['server_time' => now()->toIso8601String()],
                'match' => [
                    'status' => $freshMatch->status,
                    'is_dsp_locked' => $freshMatch->isDspLocked(),
                    'home_score' => $freshMatch->home_score,
                    'away_score' => $freshMatch->away_score,
                ],
            ]);
        }

        return back()->with('status', 'Babak '.$period->period_number.' diakhiri.');
    }

    public function storeEvent(
        StoreMatchSummaryEventRequest $request,
        MatchGame $match,
        MatchEventService $eventService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        $allowConfirmed = CompetitionAccess::allowsEventPermission(
            $request->user(),
            $match->competition->event_id,
            'match_summaries.finalize',
        );

        $event = $eventService->record($match, $request->validated(), $request->user()->id, $allowConfirmed);
        $created = $event->wasRecentlyCreated;
        $freshMatch = $match->fresh();

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => $created ? 'Kejadian pertandingan tersimpan.' : 'Kejadian sudah pernah tersimpan sebelumnya.',
                'idempotent_replay' => ! $created,
                'event' => $this->serializeEvent($event),
                'match' => [
                    'status' => $freshMatch->status,
                    'home_score' => $freshMatch->home_score,
                    'away_score' => $freshMatch->away_score,
                ],
                'team_pitch_state' => $this->safePitchState($freshMatch, (int) $event->team_competition_id, $eventService),
            ], $created ? 201 : 200);
        }

        return back()->with('status', $created ? 'Kejadian pertandingan tersimpan.' : 'Kejadian sudah pernah tersimpan.');
    }

    public function storeSubstitutions(
        StoreMatchSubstitutionsRequest $request,
        MatchGame $match,
        MatchEventService $eventService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        $data = $request->validated();
        $allowConfirmed = CompetitionAccess::allowsEventPermission(
            $request->user(),
            $match->competition->event_id,
            'match_summaries.finalize',
        );

        $result = DB::transaction(function () use ($request, $match, $data, $eventService, $allowConfirmed): array {
            $events = [];
            $anyCreated = false;

            foreach ($data['pairs'] as $pair) {
                $payload = [
                    'client_uuid' => $pair['client_uuid'] ?? null,
                    'team_competition_id' => $data['team_competition_id'],
                    'event_type' => 'substitution',
                    'competition_roster_id' => $pair['out_roster_id'],
                    'related_roster_id' => $pair['in_roster_id'],
                    'period_number' => $data['period_number'] ?? null,
                    'clock_minute' => $data['clock_minute'] ?? null,
                    'stoppage_minute' => $data['stoppage_minute'] ?? null,
                    'is_halftime' => $data['is_halftime'] ?? false,
                    'note' => $pair['note'] ?? null,
                ];

                $recorded = $eventService->record($match, $payload, $request->user()->id, $allowConfirmed);
                if ($recorded->wasRecentlyCreated) {
                    $anyCreated = true;
                }
                $events[] = $recorded;
            }

            return ['events' => $events, 'any_created' => $anyCreated];
        });

        $freshMatch = $match->fresh();

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => count($result['events']).' pasangan pergantian tersimpan.',
                'idempotent_replay' => ! $result['any_created'],
                'events' => array_map(fn (MatchEvent $event): array => $this->serializeEvent($event), $result['events']),
                'team_pitch_state' => $this->safePitchState($freshMatch, (int) $data['team_competition_id'], $eventService),
            ], $result['any_created'] ? 201 : 200);
        }

        return back()->with('status', count($result['events']).' pasangan pergantian tersimpan.');
    }

    public function voidEvent(
        Request $request,
        MatchGame $match,
        MatchEvent $event,
        MatchEventService $eventService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        $user = $request->user();
        $canFinalize = CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, 'match_summaries.finalize');
        $canOperate = AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update');

        abort_unless($canOperate || ($match->is_result_confirmed && $canFinalize), 403);
        abort_unless($event->match_id === $match->id, 404);

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $voided = $eventService->void($event, $data['void_reason'], $user->id, $canFinalize);
        $freshMatch = $match->fresh();

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => 'Kejadian pertandingan dibatalkan dan dicatat pada riwayat.',
                'event' => $this->serializeEvent($voided),
                'match' => [
                    'status' => $freshMatch->status,
                    'home_score' => $freshMatch->home_score,
                    'away_score' => $freshMatch->away_score,
                ],
                'team_pitch_state' => $this->safePitchState($freshMatch, (int) $voided->team_competition_id, $eventService),
            ]);
        }

        return back()->with('status', 'Kejadian pertandingan dibatalkan.');
    }

    public function refreshDraft(
        Request $request,
        MatchGame $match,
        MatchSummaryService $summaryService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        $user = $request->user();

        abort_unless(
            AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update')
                || CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, 'match_summaries.finalize'),
            403,
        );

        $summary = $summaryService->refreshDraft($match);

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => 'Draft Match Summary diperbarui.',
                'summary' => $this->serializeSummaryMeta($summary) + ['snapshot' => $summary->snapshot],
            ]);
        }

        return back()->with('status', 'Draft Match Summary diperbarui.');
    }

    public function finalize(
        Request $request,
        MatchGame $match,
        MatchSummaryService $summaryService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        abort_unless(
            CompetitionAccess::allowsEventPermission($request->user(), $match->competition->event_id, 'match_summaries.finalize'),
            403,
        );

        $summary = $summaryService->finalize($match, $request->user()->id);

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => 'Match Summary berhasil difinalkan (versi '.$summary->version.').',
                'summary' => $this->serializeSummaryMeta($summary->load('finalizedBy')),
            ], 201);
        }

        return back()->with('status', 'Match Summary berhasil difinalkan (versi '.$summary->version.').');
    }

    public function revise(
        Request $request,
        MatchGame $match,
        MatchSummaryService $summaryService,
    ): JsonResponse|RedirectResponse {
        $match->loadMissing('competition');
        abort_unless(
            CompetitionAccess::allowsEventPermission($request->user(), $match->competition->event_id, 'match_summaries.finalize'),
            403,
        );

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $revised = $summaryService->revise($match, $data['reason'], $request->user()->id);

        if ($request->expectsJson()) {
            return $this->privateJson([
                'message' => 'Revisi Match Summary tersimpan sebagai versi '.$revised->version.'.',
                'summary' => $this->serializeSummaryMeta($revised->load('finalizedBy')),
            ], 201);
        }

        return back()->with('status', 'Revisi Match Summary tersimpan sebagai versi '.$revised->version.'.');
    }

    private function canViewState(User $user, MatchGame $match): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        $match->loadMissing('competition');

        return AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update')
            || AdminEventContext::allowsMatchPermission($user, $match, 'match_summaries.export_pdf')
            || AdminEventContext::allowsMatchPermission($user, $match, 'match_summaries.finalize')
            || CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, 'events.update');
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTeamLineup(MatchGame $match, ?int $teamCompetitionId, MatchEventService $eventService): array
    {
        if ($teamCompetitionId === null) {
            return ['team_competition_id' => null, 'has_dsp' => false, 'players' => []];
        }

        /** @var ?MatchLineup $lineup */
        $lineup = $match->lineups->firstWhere('team_competition_id', $teamCompetitionId);
        if ($lineup === null || $lineup->players->isEmpty()) {
            return ['team_competition_id' => $teamCompetitionId, 'has_dsp' => false, 'players' => []];
        }

        $pitch = $eventService->computeTeamPitchState($match, $teamCompetitionId);

        $players = $lineup->players
            ->sortBy([
                ['is_starter', 'desc'],
                ['sequence_number', 'asc'],
                ['id', 'asc'],
            ])
            ->map(static function (MatchLineupPlayer $player) use ($pitch): array {
                $rosterId = (int) $player->competition_roster_id;

                return [
                    'competition_roster_id' => $rosterId,
                    'jersey_number' => $player->jersey_number_snapshot,
                    'full_name' => $player->full_name_snapshot,
                    'position' => $player->position_snapshot,
                    'is_starter' => (bool) $player->is_starter,
                    'is_captain' => (bool) ($player->is_captain || $player->lineup_role === 'captain'),
                    'on_pitch' => (bool) ($pitch['on_pitch'][$rosterId] ?? false),
                    'subbed_out' => (bool) ($pitch['subbed_out'][$rosterId] ?? false),
                    'sent_off' => (bool) ($pitch['sent_off'][$rosterId] ?? false),
                    'yellow_count' => (int) ($pitch['yellow_count'][$rosterId] ?? 0),
                ];
            })
            ->values()
            ->all();

        return [
            'team_competition_id' => $teamCompetitionId,
            'has_dsp' => true,
            'players' => $players,
        ];
    }

    /**
     * @return ?array<string, mixed>
     */
    private function safePitchState(MatchGame $match, int $teamCompetitionId, MatchEventService $eventService): ?array
    {
        $hasLineup = MatchLineup::where('match_id', $match->id)
            ->where('team_competition_id', $teamCompetitionId)
            ->whereHas('players')
            ->exists();

        if (! $hasLineup) {
            return null;
        }

        return $eventService->computeTeamPitchState($match, $teamCompetitionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePeriod(MatchPeriod $period): array
    {
        return [
            'id' => $period->id,
            'period_number' => $period->period_number,
            'started_at' => $period->started_at?->toIso8601String(),
            'ended_at' => $period->ended_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeEvent(MatchEvent $event): array
    {
        return [
            'id' => $event->id,
            'client_uuid' => $event->client_uuid,
            'team_competition_id' => $event->team_competition_id,
            'event_type' => $event->event_type,
            'competition_roster_id' => $event->competition_roster_id,
            'related_roster_id' => $event->related_roster_id,
            'period_number' => $event->period_number,
            'clock_minute' => $event->clock_minute,
            'stoppage_minute' => $event->stoppage_minute,
            'event_data' => $event->event_data,
            'occurred_at' => $event->occurred_at?->toIso8601String(),
            'voided_at' => $event->voided_at?->toIso8601String(),
            'void_reason' => $event->void_reason,
            'voided_by' => $event->voided_by,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSummaryMeta(MatchSummary $summary): array
    {
        return [
            'id' => $summary->id,
            'version' => $summary->version,
            'status' => $summary->status,
            'finalized_at' => $summary->finalized_at?->toIso8601String(),
            'finalized_by' => $summary->finalized_by,
            'finalized_by_name' => $summary->relationLoaded('finalizedBy') ? $summary->finalizedBy?->name : null,
            'revision_reason' => is_array($summary->snapshot) ? ($summary->snapshot['revision_reason'] ?? null) : null,
        ];
    }

    private function cleanNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function privateJson(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
