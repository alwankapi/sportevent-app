<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionStage;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\BracketEngine;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use App\Support\RoundRobinScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MatchScheduleController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const MATCH_STATUS_LABELS = [
        'scheduled' => 'Terjadwal',
        'live' => 'LIVE',
        'break' => 'Istirahat',
        'finished' => 'Selesai',
        'postponed' => 'Ditunda',
        'cancelled' => 'Dibatalkan',
        'suspended' => 'Dihentikan sementara',
    ];

    public function index(Request $request, Competition $competition, BracketEngine $bracketEngine): View
    {
        $this->authorizeView($request, $competition);
        $competition->load([
            'event', 'sport', 'activeRuleSet',
            'stages.groups', 'groups.stage', 'competitionVenues.venue', 'teamCompetitions.team',
            'ruleSets' => fn ($query) => $query->orderByDesc('version'),
        ]);

        $competition->setRelation(
            'teamCompetitions',
            $competition->teamCompetitions->sortBy(fn (TeamCompetition $team): array => [$team->seed_number === null, $team->seed_number, $team->team?->name])->values(),
        );

        $eventTimezone = $competition->event?->timezone ?: 'Asia/Jakarta';
        $filters = $this->resolveScheduleFilters($request, $competition);
        $canUpdate = CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id)
            || CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'update');

        $matches = MatchGame::where('competition_id', $competition->id)
            ->with(['stage', 'group', 'homeTeam.team', 'awayTeam.team', 'venue.venue', 'assignments.user', 'sourceHomeMatch:id,match_number', 'sourceAwayMatch:id,match_number'])
            ->withCount(['assignments as active_operators_count' => fn ($query) => $query->where('status', 'active')])
            ->when($filters['stage'] !== null, fn ($query) => $query->where('stage_id', $filters['stage']))
            ->when($filters['status'] !== null, fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['needs_attention'], fn ($query) => $this->scopeNeedsAttention($query))
            ->orderByRaw('starts_at IS NULL')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $activeMatches = MatchGame::where('competition_id', $competition->id)
            ->where('status', '!=', 'cancelled')
            ->withCount(['assignments as active_operators_count' => fn ($query) => $query->where('status', 'active')])
            ->get();

        $knockoutStages = $competition->stages->where('stage_type', 'knockout')->values();
        $brackets = $this->buildBrackets($competition, $knockoutStages);
        $stagesWithBracket = $brackets->pluck('stage.id')->all();
        $standingsQualification = $bracketEngine->buildStandingsQualificationCatalog($competition);
        $hasSourceStages = $standingsQualification['stages'] !== [];
        $unbuiltKnockoutStages = $knockoutStages->whereNotIn('id', $stagesWithBracket)->values();
        $readyStandingsStage = $unbuiltKnockoutStages->isNotEmpty()
            ? collect($standingsQualification['stages'])->firstWhere('is_complete', true)
            : null;

        return view('admin.competitions.matches', [
            'title' => 'Jadwal '.$competition->name,
            'competition' => $competition,
            'eventTimezone' => $eventTimezone,
            'timezoneSuffix' => $eventTimezone === 'Asia/Jakarta' ? 'WIB' : $eventTimezone,
            'matches' => $matches,
            'matchDays' => $this->groupMatchesByDay($matches->getCollection(), $eventTimezone),
            'filters' => $filters,
            'activeView' => $request->query('tampilan') === 'bracket' ? 'bracket' : 'jadwal',
            'summary' => $this->buildScheduleSummary($activeMatches),
            'readiness' => $this->buildReadinessChecklist($competition, $activeMatches, $request->user(), $canUpdate),
            'brackets' => $brackets,
            'knockoutStages' => $knockoutStages,
            'stagesWithBracket' => $stagesWithBracket,
            'standingsQualification' => $standingsQualification,
            'readyStandingsStage' => $readyStandingsStage,
            'nextKnockoutStage' => $unbuiltKnockoutStages->first(),
            'leagueTeamCount' => $competition->teamCompetitions->whereIn('status', ['approved', 'active'])->count(),
            'groupTeamCounts' => GroupTeam::where('competition_id', $competition->id)
                ->selectRaw('competition_group_id, COUNT(*) as total')
                ->groupBy('competition_group_id')
                ->pluck('total', 'competition_group_id')
                ->map(fn ($total): int => (int) $total)
                ->all(),
            'operators' => $canUpdate ? User::where('status', 'active')->orderBy('name')->get(['id', 'name']) : collect(),
            'creatorMode' => $this->resolveCreatorMode($request),
            'knockoutSourceMode' => $this->resolveKnockoutSourceMode($request, $hasSourceStages),
            'canUpdate' => $canUpdate,
        ]);
    }

    /**
     * @return array{stage: ?int, status: ?string, needs_attention: bool}
     */
    private function resolveScheduleFilters(Request $request, Competition $competition): array
    {
        $stageId = $request->integer('tahap') ?: null;
        $status = $request->query('status');

        return [
            'stage' => $stageId !== null && $competition->stages->contains('id', $stageId) ? $stageId : null,
            'status' => is_string($status) && array_key_exists($status, self::MATCH_STATUS_LABELS) ? $status : null,
            'needs_attention' => $request->boolean('perlu_dilengkapi'),
        ];
    }

    private function resolveCreatorMode(Request $request): string
    {
        $mode = $request->old('_form', $request->query('buat'));

        if ($mode === 'knockout_standings') {
            return 'knockout';
        }

        return in_array($mode, ['manual', 'round_robin', 'knockout'], true) ? $mode : 'manual';
    }

    private function resolveKnockoutSourceMode(Request $request, bool $hasSourceStages): string
    {
        if (! $hasSourceStages) {
            return 'manual';
        }

        $oldForm = $request->old('_form');
        if ($oldForm === 'knockout_standings') {
            return 'standings';
        }
        if ($oldForm === 'knockout') {
            return 'manual';
        }

        $querySource = $request->query('sumber');
        if ($querySource === 'manual') {
            return 'manual';
        }
        if ($querySource === 'klasemen') {
            return 'standings';
        }

        return 'standings';
    }

    /**
     * @param  Builder<MatchGame>  $query
     */
    private function scopeNeedsAttention($query): void
    {
        $query->where('status', '!=', 'cancelled')
            ->where(function ($inner): void {
                $inner->whereNull('starts_at')
                    ->orWhereNull('competition_venue_id')
                    ->orWhereDoesntHave('assignments', fn ($assignment) => $assignment->where('status', 'active'));
            });
    }

    /**
     * @param  Collection<int, MatchGame>  $matches
     * @return array<int, array{label: string, is_today: bool, matches: Collection<int, MatchGame>}>
     */
    private function groupMatchesByDay($matches, string $timezone): array
    {
        $today = now($timezone)->format('Y-m-d');

        return $matches
            ->groupBy(fn (MatchGame $match): string => $match->starts_at?->timezone($timezone)->format('Y-m-d') ?? 'tanpa-waktu')
            ->map(fn ($dayMatches, string $day): array => [
                'label' => $day === 'tanpa-waktu'
                    ? 'Waktu belum ditetapkan'
                    : $dayMatches->first()->starts_at->timezone($timezone)->locale('id')->translatedFormat('l, j F Y'),
                'is_today' => $day === $today,
                'matches' => $dayMatches->values(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, MatchGame>  $activeMatches
     * @return array{total: int, upcoming: int, finished: int, needs_attention: int}
     */
    private function buildScheduleSummary($activeMatches): array
    {
        return [
            'total' => $activeMatches->count(),
            'upcoming' => $activeMatches->filter(fn (MatchGame $match): bool => $match->status === 'scheduled' && $match->starts_at?->isFuture())->count(),
            'finished' => $activeMatches->filter(fn (MatchGame $match): bool => $match->status === 'finished' || $match->is_result_confirmed)->count(),
            'needs_attention' => $activeMatches->filter(fn (MatchGame $match): bool => $this->matchNeedsAttention($match))->count(),
        ];
    }

    private function matchNeedsAttention(MatchGame $match): bool
    {
        return $match->status !== 'cancelled'
            && ($match->starts_at === null || $match->competition_venue_id === null || (int) $match->active_operators_count === 0);
    }

    /**
     * @param  Collection<int, CompetitionStage>  $knockoutStages
     * @return Collection<int, array{stage: CompetitionStage, rounds: Collection<int, array{name: string, matches: Collection<int, MatchGame>}>, source_labels: array<int, string>, champion: ?string}>
     */
    private function buildBrackets(Competition $competition, $knockoutStages)
    {
        if ($knockoutStages->isEmpty()) {
            return collect();
        }

        $bracketMatches = MatchGame::where('competition_id', $competition->id)
            ->whereIn('stage_id', $knockoutStages->pluck('id'))
            ->whereNotNull('bracket_round')
            ->with(['homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->orderBy('bracket_round')
            ->orderBy('bracket_position')
            ->get();

        $sourceLabels = $bracketMatches->mapWithKeys(fn (MatchGame $match): array => [$match->id => $match->match_number ?: 'Pertandingan #'.$match->id])->all();

        return $knockoutStages
            ->map(function ($stage) use ($bracketMatches, $sourceLabels): ?array {
                $stageMatches = $bracketMatches->where('stage_id', $stage->id);

                if ($stageMatches->isEmpty()) {
                    return null;
                }

                $rounds = $stageMatches->groupBy('bracket_round')
                    ->map(fn ($roundMatches, $round): array => [
                        'name' => $roundMatches->first()->round_name ?: 'Ronde '.$round,
                        'matches' => $roundMatches->values(),
                    ])
                    ->values();

                $final = $rounds->last()['matches']->first();
                $champion = $final?->is_result_confirmed && $final->winner_team_competition_id !== null
                    ? ($final->winner_team_competition_id === $final->home_team_competition_id ? $final->homeTeam?->team?->name : $final->awayTeam?->team?->name)
                    : null;

                return ['stage' => $stage, 'rounds' => $rounds, 'source_labels' => $sourceLabels, 'champion' => $champion];
            })
            ->filter()
            ->values();
    }

    public function store(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)],
            'group_id' => ['nullable', 'integer', Rule::exists('competition_groups', 'id')->where('competition_id', $competition->id)],
            'rule_set_id' => ['required', 'integer', Rule::exists('competition_rule_sets', 'id')->where('competition_id', $competition->id)],
            'home_team_competition_id' => ['required', 'integer', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
            'away_team_competition_id' => ['required', 'different:home_team_competition_id', 'integer', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
            'competition_venue_id' => ['nullable', 'integer', Rule::exists('competition_venues', 'id')->where('competition_id', $competition->id)],
            'round_name' => ['nullable', 'string', 'max:80'],
            'match_number' => ['nullable', 'string', 'max:40'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $this->assertNoScheduleConflict((int) $competition->id, $data);
            $match = MatchGame::create($data + ['competition_id' => $competition->id, 'created_by' => $request->user()->id, 'status' => 'scheduled']);
            $this->audit($request, $competition, 'match.schedule.create', $match->id);
        });

        return back()->with('status', 'Pertandingan berhasil dijadwalkan.');
    }

    public function update(Request $request, Competition $competition, MatchGame $match): RedirectResponse
    {
        abort_unless($match->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $homeRules = [
            $match->source_home_match_id !== null ? 'nullable' : 'required',
            'integer',
            Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id),
        ];
        $awayRules = [
            $match->source_away_match_id !== null ? 'nullable' : 'required',
            'integer',
            Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id),
        ];
        if ($request->filled('home_team_competition_id') && $request->filled('away_team_competition_id')) {
            $awayRules[] = 'different:home_team_competition_id';
        }

        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)],
            'group_id' => ['nullable', 'integer', Rule::exists('competition_groups', 'id')->where('competition_id', $competition->id)],
            'rule_set_id' => ['required', 'integer', Rule::exists('competition_rule_sets', 'id')->where('competition_id', $competition->id)],
            'home_team_competition_id' => $homeRules,
            'away_team_competition_id' => $awayRules,
            'competition_venue_id' => ['nullable', 'integer', Rule::exists('competition_venues', 'id')->where('competition_id', $competition->id)],
            'round_name' => ['nullable', 'string', 'max:80'],
            'match_number' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', Rule::in(['scheduled', 'postponed', 'cancelled'])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        DB::transaction(function () use ($request, $competition, $match, $data): void {
            $match = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $match->is_result_confirmed, 422);
            $nextStatus = $data['status'] ?? $match->status;
            if (! in_array($nextStatus, ['cancelled', 'postponed'], true)) {
                $this->assertNoScheduleConflict((int) $competition->id, $data, $match->id);
            }
            $before = $match->getAttributes();
            $match->fill($data + ['status' => $nextStatus])->save();
            $this->audit($request, $competition, 'match.schedule.update', $match->id, $before);
        });

        return back()->with('status', 'Jadwal pertandingan berhasil diperbarui.');
    }

    public function assignOperator(Request $request, Competition $competition, MatchGame $match): RedirectResponse
    {
        abort_unless($match->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
        ]);

        DB::transaction(function () use ($request, $competition, $match, $data): void {
            $match = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $role = Role::where('code', 'match_operator')->where('scope', 'match')->firstOrFail();
            $user = User::whereKey($data['user_id'])->where('status', 'active')->firstOrFail();

            MatchUserAssignment::updateOrCreate(
                ['match_id' => $match->id, 'user_id' => $user->id, 'role_id' => $role->id],
                ['assigned_by' => $request->user()->id, 'status' => 'active'],
            );

            $this->audit($request, $competition, 'match.operator.assign', $match->id);
        });

        return back()->with('status', 'Operator berhasil ditugaskan ke pertandingan.');
    }

    public function revokeOperator(Request $request, Competition $competition, MatchGame $match, MatchUserAssignment $assignment): RedirectResponse
    {
        abort_unless($match->competition_id === $competition->id, 404);
        abort_unless($assignment->match_id === $match->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $match, $assignment): void {
            $assignment = MatchUserAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $assignment->update(['status' => 'revoked']);
            $this->audit($request, $competition, 'match.operator.revoke', $match->id);
        });

        return back()->with('status', 'Penugasan operator dicabut.');
    }

    public function generateBracket(Request $request, Competition $competition, BracketEngine $engine): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)->where('stage_type', 'knockout')],
            'team_ids' => ['required', 'array', 'min:2'],
            'team_ids.*' => ['required', 'integer', 'distinct', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
        ]);

        $stage = $competition->stages()->whereKey($data['stage_id'])->firstOrFail();
        $engine->generate($competition, $stage, $data['team_ids']);

        return redirect()
            ->route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket'])
            ->with('status', 'Bracket single elimination berhasil dibuat.');
    }

    public function generateBracketFromStandings(Request $request, Competition $competition, BracketEngine $engine): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $competition->loadMissing('event');

        $data = $request->validate([
            'stage_id' => [
                'required',
                'integer',
                Rule::exists('competition_stages', 'id')
                    ->where('competition_id', $competition->id)
                    ->where('stage_type', 'knockout'),
            ],
            'source_stage_id' => [
                'required',
                'integer',
                'different:stage_id',
                Rule::exists('competition_stages', 'id')
                    ->where('competition_id', $competition->id)
                    ->whereNot('stage_type', 'knockout'),
            ],
            'qualifiers_per_group' => ['required', 'integer', Rule::in([1, 2, 3, 4, 8, 16])],
            'allow_wildcards' => ['nullable', 'boolean'],
            'pairing_mode' => ['required', 'string', Rule::in(['cross_group', 'overall_seed'])],
            'starts_at' => ['nullable', 'date'],
            'match_duration_minutes' => ['nullable', 'required_with:starts_at', 'integer', 'between:10,240'],
            'interval_minutes' => ['nullable', 'required_with:starts_at', 'integer', 'between:15,10080'],
            'competition_venue_id' => [
                'nullable',
                'integer',
                Rule::exists('competition_venues', 'id')->where('competition_id', $competition->id),
            ],
        ]);

        $targetStage = $competition->stages()->whereKey((int) $data['stage_id'])->firstOrFail();
        $sourceStage = $competition->stages()->whereKey((int) $data['source_stage_id'])->firstOrFail();

        $scheduleOptions = null;
        if (! empty($data['starts_at'])) {
            $timezone = $competition->event?->timezone ?: 'Asia/Jakarta';
            $scheduleOptions = [
                'starts_at' => CarbonImmutable::parse((string) $data['starts_at'], $timezone),
                'duration_minutes' => (int) $data['match_duration_minutes'],
                'interval_minutes' => (int) $data['interval_minutes'],
                'competition_venue_id' => ! empty($data['competition_venue_id']) ? (int) $data['competition_venue_id'] : null,
                'conflict_checker' => function (array $payload) use ($competition): void {
                    $this->assertNoScheduleConflict((int) $competition->id, $payload);
                },
            ];
        }

        $result = $engine->generateFromStandings(
            $competition,
            $sourceStage,
            $targetStage,
            (int) $data['qualifiers_per_group'],
            (bool) ($data['allow_wildcards'] ?? false),
            (string) $data['pairing_mode'],
            $scheduleOptions,
            $request->user()->id,
        );

        $this->audit($request, $competition, 'match.schedule.bracket_from_standings_generated', $targetStage->id);

        $wildcardNote = $result['wildcard_count'] > 0
            ? ' (termasuk '.$result['wildcard_count'].' peringkat terbaik lintas grup)'
            : '';

        return redirect()
            ->route('internal.competitions.matches.index', [$competition, 'tampilan' => 'bracket'])
            ->with('status', 'Bracket '.$targetStage->name.' berhasil dibuat otomatis dari klasemen '.$sourceStage->name.' dengan '.$result['qualified_count'].' tim lolos'.$wildcardNote.'.');
    }

    public function generateRoundRobin(Request $request, Competition $competition, RoundRobinScheduler $scheduler): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $competition->loadMissing('event');

        $data = $request->validate([
            'stage_id' => [
                'required',
                'integer',
                Rule::exists('competition_stages', 'id')
                    ->where('competition_id', $competition->id)
                    ->whereNot('stage_type', 'knockout'),
            ],
            'group_id' => [
                'nullable',
                'integer',
                Rule::exists('competition_groups', 'id')
                    ->where('competition_id', $competition->id)
                    ->when($request->filled('stage_id'), fn ($rule) => $rule->where('stage_id', $request->input('stage_id'))),
            ],
            'rule_set_id' => ['required', 'integer', Rule::exists('competition_rule_sets', 'id')->where('competition_id', $competition->id)],
            'competition_venue_id' => ['nullable', 'integer', Rule::exists('competition_venues', 'id')->where('competition_id', $competition->id)],
            'starts_at' => ['required', 'date'],
            'match_duration_minutes' => ['required', 'integer', 'between:10,240'],
            'interval_minutes' => ['required', 'integer', 'between:15,10080'],
            'double_round_robin' => ['nullable', 'boolean'],
        ]);

        $groupId = ! empty($data['group_id']) ? (int) $data['group_id'] : null;

        $teamIds = $groupId !== null
            ? GroupTeam::where('competition_id', $competition->id)
                ->where('competition_group_id', $groupId)
                ->orderByRaw('seed_number IS NULL')
                ->orderBy('seed_number')
                ->pluck('team_competition_id')
                ->all()
            : TeamCompetition::where('competition_id', $competition->id)
                ->whereIn('status', ['approved', 'active'])
                ->orderByRaw('seed_number IS NULL')
                ->orderBy('seed_number')
                ->pluck('id')
                ->all();

        $pairings = $scheduler->generatePairings($teamIds, (bool) ($data['double_round_robin'] ?? false));
        $timezone = $competition->event?->timezone ?: 'Asia/Jakarta';
        $firstStart = CarbonImmutable::parse($data['starts_at'], $timezone);
        $duration = (int) $data['match_duration_minutes'];
        $interval = (int) $data['interval_minutes'];

        $createdCount = DB::transaction(function () use ($request, $competition, $data, $groupId, $pairings, $firstStart, $duration, $interval): int {
            $alreadyExists = MatchGame::where('competition_id', $competition->id)
                ->where('stage_id', (int) $data['stage_id'])
                ->when($groupId !== null, fn ($q) => $q->where('group_id', $groupId), fn ($q) => $q->whereNull('group_id'))
                ->lockForUpdate()
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages(['stage_id' => 'Tahap/grup ini sudah memiliki pertandingan terjadwal.']);
            }

            foreach ($pairings as $index => $pairing) {
                $startsAt = $firstStart->addMinutes($index * $interval);
                $endsAt = $startsAt->addMinutes($duration);

                $payload = [
                    'stage_id' => (int) $data['stage_id'],
                    'group_id' => $groupId,
                    'rule_set_id' => (int) $data['rule_set_id'],
                    'home_team_competition_id' => $pairing['home_team_competition_id'],
                    'away_team_competition_id' => $pairing['away_team_competition_id'],
                    'competition_venue_id' => $data['competition_venue_id'] ?? null,
                    'round_name' => $pairing['round_name'],
                    'match_number' => 'RR-'.($index + 1),
                    'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                    'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                    'status' => 'scheduled',
                    'competition_id' => $competition->id,
                    'created_by' => $request->user()->id,
                ];

                $this->assertNoScheduleConflict((int) $competition->id, $payload);
                MatchGame::create($payload);
            }

            $this->audit($request, $competition, 'match.schedule.round_robin_generated', (int) $data['stage_id']);

            return count($pairings);
        });

        return back()->with('status', $createdCount.' jadwal round robin berhasil dibuat.');
    }

    private function assertNoScheduleConflict(int $competitionId, array $data, ?int $exceptMatchId = null): void
    {
        $start = new \DateTimeImmutable($data['starts_at']);
        $end = isset($data['ends_at']) && $data['ends_at'] !== ''
            ? new \DateTimeImmutable($data['ends_at'])
            : $start->modify('+2 hours');

        $teamIds = array_values(array_filter([
            $data['home_team_competition_id'] ?? null,
            $data['away_team_competition_id'] ?? null,
        ], fn ($id): bool => $id !== null && $id !== ''));

        if ($teamIds !== []) {
            $overlap = MatchGame::where('competition_id', $competitionId)
                ->whereNotIn('status', ['cancelled', 'postponed'])
                ->when($exceptMatchId !== null, fn ($query) => $query->whereKeyNot($exceptMatchId))
                ->where(function ($query) use ($teamIds): void {
                    $query->whereIn('home_team_competition_id', $teamIds)
                        ->orWhereIn('away_team_competition_id', $teamIds);
                })
                ->where(function ($query) use ($start, $end): void {
                    $query->where(function ($q) use ($start, $end): void {
                        $q->whereNotNull('starts_at')
                            ->where('starts_at', '<', $end)
                            ->where(function ($q2) use ($start): void {
                                $q2->whereNull('ends_at')->orWhere('ends_at', '>', $start);
                            });
                    });
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'Salah satu tim bentrok dengan jadwal pertandingan lain pada rentang waktu ini.']);
            }
        }

        if (! empty($data['competition_venue_id'])) {
            $venueOverlap = MatchGame::where('competition_id', $competitionId)
                ->where('competition_venue_id', $data['competition_venue_id'])
                ->whereNotIn('status', ['cancelled', 'postponed'])
                ->when($exceptMatchId !== null, fn ($query) => $query->whereKeyNot($exceptMatchId))
                ->whereNotNull('starts_at')
                ->where('starts_at', '<', $end)
                ->where(function ($query) use ($start): void {
                    $query->whereNull('ends_at')->orWhere('ends_at', '>', $start);
                })
                ->exists();

            if ($venueOverlap) {
                throw ValidationException::withMessages(['competition_venue_id' => 'Venue bentrok dengan pertandingan lain pada rentang waktu ini.']);
            }
        }
    }

    private function authorizeView(Request $request, Competition $competition): void
    {
        abort_unless(
            CoreAccess::allows($request->user(), 'events', 'view', $competition->event_id)
                || CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'view'),
            403,
        );
    }

    private function authorizeUpdate(Request $request, Competition $competition): void
    {
        abort_unless(
            CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id)
                || CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'update'),
            403,
        );
    }

    private function audit(Request $request, Competition $competition, string $action, int $subjectId, ?array $before = null): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $competition->event_id,
            'action' => $action,
            'subject_type' => 'match',
            'subject_id' => $subjectId,
            'before_data' => $before === null ? null : json_encode(['status' => $before['status'] ?? null], JSON_THROW_ON_ERROR),
            'after_data' => json_encode(['competition_id' => $competition->id], JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param  Collection<int, MatchGame>  $activeMatches
     * @return array<int, array{label: string, ready: bool, detail: string, action_label: ?string, action_url: ?string}>
     */
    private function buildReadinessChecklist(Competition $competition, $activeMatches, User $user, bool $canUpdate): array
    {
        $scheduledCount = $activeMatches->count();
        $completeMatchesCount = $activeMatches->reject(fn (MatchGame $match): bool => $this->matchNeedsAttention($match))->count();
        $canEditEvent = CoreAccess::allows($user, 'events', 'update', $competition->event_id);

        $activeRuleExists = $competition->active_rule_set_id !== null
            || $competition->ruleSets->contains('status', 'active');

        return [
            [
                'label' => 'Event dipublikasikan',
                'ready' => $competition->event?->status === 'published',
                'detail' => $competition->event?->status === 'published' ? 'Event terbit' : 'Status event masih '.$competition->event?->status,
                'action_label' => $canEditEvent ? 'Buka pengaturan event' : null,
                'action_url' => $canEditEvent ? route('internal.masters.edit', ['events', $competition->event_id]).'#status' : null,
            ],
            [
                'label' => 'Aturan aktif tersedia',
                'ready' => $activeRuleExists,
                'detail' => $activeRuleExists ? 'Rule set aktif siap' : 'Belum ada rule set aktif',
                'action_label' => $canUpdate ? 'Atur aturan' : null,
                'action_url' => $canUpdate ? route('internal.competitions.rules.index', $competition).'#ruleset-form-heading' : null,
            ],
            [
                'label' => 'Minimal 2 tim peserta',
                'ready' => $competition->teamCompetitions->count() >= 2,
                'detail' => $competition->teamCompetitions->count().' tim terdaftar',
                'action_label' => $canUpdate ? 'Kelola peserta' : null,
                'action_url' => $canUpdate ? route('internal.competitions.roster.index', $competition).'#enroll-team-heading' : null,
            ],
            [
                'label' => 'Tahap & venue tersedia',
                'ready' => $competition->stages->isNotEmpty() && $competition->competitionVenues->isNotEmpty(),
                'detail' => $competition->stages->count().' tahap · '.$competition->competitionVenues->count().' venue',
                'action_label' => $canUpdate ? ($competition->stages->isEmpty() ? 'Tambah tahap' : 'Tambah venue') : null,
                'action_url' => $canUpdate ? route('internal.competitions.structure', $competition).($competition->stages->isEmpty() ? '#stages-heading' : '#venues-heading') : null,
            ],
            [
                'label' => 'Kelengkapan jadwal, venue & operator',
                'ready' => $scheduledCount > 0 && $completeMatchesCount === $scheduledCount,
                'detail' => $scheduledCount === 0
                    ? 'Belum ada pertandingan terjadwal'
                    : $completeMatchesCount.' dari '.$scheduledCount.' pertandingan lengkap',
                'action_label' => $scheduledCount === 0 ? ($canUpdate ? 'Buat jadwal' : null) : 'Lihat yang belum lengkap',
                'action_url' => $scheduledCount === 0
                    ? ($canUpdate ? route('internal.competitions.matches.index', $competition).'#buat-jadwal' : null)
                    : route('internal.competitions.matches.index', [$competition, 'perlu_dilengkapi' => 1]).'#daftar-pertandingan',
            ],
        ];
    }
}
