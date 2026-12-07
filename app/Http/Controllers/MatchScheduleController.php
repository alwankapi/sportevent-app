<?php

namespace App\Http\Controllers;

use App\Models\Competition;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MatchScheduleController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);
        $competition->load([
            'event', 'sport', 'activeRuleSet',
            'stages.groups', 'competitionVenues.venue', 'teamCompetitions.team',
            'ruleSets' => fn ($query) => $query->orderByDesc('version'),
        ]);

        $matches = MatchGame::where('competition_id', $competition->id)
            ->with(['stage', 'group', 'homeTeam.team', 'awayTeam.team', 'venue.venue', 'assignments.user'])
            ->orderByRaw('starts_at IS NULL')
            ->orderBy('starts_at')
            ->paginate(25);

        return view('admin.competitions.matches', [
            'title' => 'Jadwal '.$competition->name,
            'competition' => $competition,
            'matches' => $matches,
            'readiness' => $this->buildReadinessChecklist($competition),
            'canUpdate' => CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id)
                || CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'update'),
        ]);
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

        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)],
            'group_id' => ['nullable', 'integer', Rule::exists('competition_groups', 'id')->where('competition_id', $competition->id)],
            'rule_set_id' => ['required', 'integer', Rule::exists('competition_rule_sets', 'id')->where('competition_id', $competition->id)],
            'home_team_competition_id' => ['required', 'integer', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
            'away_team_competition_id' => ['required', 'different:home_team_competition_id', 'integer', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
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

        return back()->with('status', 'Bracket single elimination berhasil dibuat.');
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

        $overlap = MatchGame::where('competition_id', $competitionId)
            ->whereNotIn('status', ['cancelled', 'postponed'])
            ->when($exceptMatchId !== null, fn ($query) => $query->whereKeyNot($exceptMatchId))
            ->where(function ($query) use ($data): void {
                $query->where(function ($teamQuery) use ($data): void {
                    $teamQuery->where('home_team_competition_id', $data['home_team_competition_id'])
                        ->orWhere('away_team_competition_id', $data['home_team_competition_id'])
                        ->orWhere('home_team_competition_id', $data['away_team_competition_id'])
                        ->orWhere('away_team_competition_id', $data['away_team_competition_id']);
                });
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
     * @return array<int, array{label: string, ready: bool, detail: string}>
     */
    private function buildReadinessChecklist(Competition $competition): array
    {
        $activeMatches = MatchGame::where('competition_id', $competition->id)
            ->where('status', '!=', 'cancelled')
            ->withCount(['assignments as active_operators_count' => fn ($q) => $q->where('status', 'active')])
            ->get();

        $scheduledCount = $activeMatches->count();
        $completeMatchesCount = $activeMatches->filter(
            fn (MatchGame $match): bool => $match->starts_at !== null
                && $match->competition_venue_id !== null
                && $match->active_operators_count > 0,
        )->count();

        $activeRuleExists = $competition->active_rule_set_id !== null
            || $competition->ruleSets->contains('status', 'active');

        return [
            [
                'label' => 'Event dipublikasikan',
                'ready' => $competition->event?->status === 'published',
                'detail' => $competition->event?->status === 'published' ? 'Event terbit' : 'Status event masih '.$competition->event?->status,
            ],
            [
                'label' => 'Aturan aktif tersedia',
                'ready' => $activeRuleExists,
                'detail' => $activeRuleExists ? 'Rule set aktif siap' : 'Belum ada rule set aktif',
            ],
            [
                'label' => 'Minimal 2 tim peserta',
                'ready' => $competition->teamCompetitions->count() >= 2,
                'detail' => $competition->teamCompetitions->count().' tim terdaftar',
            ],
            [
                'label' => 'Tahap & venue tersedia',
                'ready' => $competition->stages->isNotEmpty() && $competition->competitionVenues->isNotEmpty(),
                'detail' => $competition->stages->count().' tahap · '.$competition->competitionVenues->count().' venue',
            ],
            [
                'label' => 'Kelengkapan jadwal, venue & operator',
                'ready' => $scheduledCount > 0 && $completeMatchesCount === $scheduledCount,
                'detail' => $scheduledCount === 0
                    ? 'Belum ada pertandingan terjadwal'
                    : $completeMatchesCount.' dari '.$scheduledCount.' pertandingan lengkap',
            ],
        ];
    }
}
