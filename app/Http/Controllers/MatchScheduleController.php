<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\Role;
use App\Models\User;
use App\Support\BracketEngine;
use App\Support\CoreAccess;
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
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        DB::transaction(function () use ($request, $competition, $match, $data): void {
            $match = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            abort_unless(! $match->is_result_confirmed, 422);
            $this->assertNoScheduleConflict((int) $competition->id, $data, $match->id);
            $before = $match->getAttributes();
            $match->fill($data)->save();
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
        abort_unless(CoreAccess::allows($request->user(), 'events', 'view', $competition->event_id), 403);
    }

    private function authorizeUpdate(Request $request, Competition $competition): void
    {
        abort_unless(CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id), 403);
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
}
