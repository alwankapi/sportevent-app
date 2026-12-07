<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\Player;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompetitionRosterController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);

        $teamQuery = trim((string) $request->query('team_q', ''));
        $playerQuery = trim((string) $request->query('player_q', ''));

        $competition->load([
            'event',
            'sport',
            'teamCompetitions' => fn ($query) => $query
                ->with(['team', 'rosters' => fn ($rosters) => $rosters->with('player')->orderBy('jersey_number')])
                ->orderBy('id'),
        ]);

        $enrolledTeamIds = $competition->teamCompetitions->pluck('team_id')->all();
        $enrolledPlayerIds = CompetitionRoster::where('competition_id', $competition->id)
            ->pluck('player_id')
            ->all();

        $availableTeams = Team::query()
            ->where('status', 'active')
            ->when($enrolledTeamIds !== [], fn ($query) => $query->whereNotIn('id', $enrolledTeamIds))
            ->when($teamQuery !== '', fn ($query) => $query->where(function ($q) use ($teamQuery): void {
                $q->where('name', 'like', '%'.$teamQuery.'%')
                    ->orWhere('city', 'like', '%'.$teamQuery.'%');
            }))
            ->orderBy('name')
            ->limit(50)
            ->get();

        $availablePlayers = Player::query()
            ->where('status', 'active')
            ->when($enrolledPlayerIds !== [], fn ($query) => $query->whereNotIn('id', $enrolledPlayerIds))
            ->when($playerQuery !== '', fn ($query) => $query->where('full_name', 'like', '%'.$playerQuery.'%'))
            ->orderBy('full_name')
            ->limit(50)
            ->get();

        $sportCode = $competition->sport?->code ?? 'default';
        $positions = config('registration.positions.'.$sportCode, config('registration.positions.default', []));

        return view('admin.competitions.roster', [
            'title' => 'Peserta & Roster · '.$competition->name,
            'competition' => $competition,
            'availableTeams' => $availableTeams,
            'availablePlayers' => $availablePlayers,
            'positions' => $positions,
            'teamQuery' => $teamQuery,
            'playerQuery' => $playerQuery,
            'canManage' => $this->canManage($request, $competition),
        ]);
    }

    public function storeTeam(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeManage($request, $competition);

        $data = $request->validate([
            'team_id' => ['required', 'integer', Rule::exists('teams', 'id')->where('status', 'active')],
            'seed_number' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $exists = TeamCompetition::where('competition_id', $competition->id)
                ->where('team_id', $data['team_id'])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['team_id' => 'Tim ini sudah terdaftar pada kompetisi ini.']);
            }

            $teamCompetition = TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => (int) $data['team_id'],
                'status' => 'approved',
                'seed_number' => $data['seed_number'] ?? null,
                'registered_at' => now(),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $this->audit($request, $competition, 'competition.team.enrolled', 'team_competition', $teamCompetition->id, null, [
                'competition_id' => $competition->id,
                'team_id' => $teamCompetition->team_id,
                'status' => $teamCompetition->status,
            ]);
        });

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Tim berhasil didaftarkan ke kompetisi.');
    }

    public function storeRoster(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeManage($request, $competition);

        $request->merge([
            'jersey_number' => strtoupper(trim((string) $request->input('jersey_number', ''))),
        ]);

        $data = $request->validate([
            'team_competition_id' => [
                'required',
                'integer',
                Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id),
            ],
            'player_id' => ['required', 'integer', Rule::exists('players', 'id')->where('status', 'active')],
            'jersey_number' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/'],
            'position' => ['required', 'string', 'max:60'],
            'is_captain' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $teamCompetition = TeamCompetition::whereKey($data['team_competition_id'])
                ->where('competition_id', $competition->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($teamCompetition->status, ['approved', 'active'], true)) {
                throw ValidationException::withMessages(['team_competition_id' => 'Status tim tidak mengizinkan penambahan pemain.']);
            }

            $duplicatePlayer = CompetitionRoster::where('competition_id', $competition->id)
                ->where('player_id', $data['player_id'])
                ->lockForUpdate()
                ->exists();

            if ($duplicatePlayer) {
                throw ValidationException::withMessages(['player_id' => 'Pemain ini sudah terdaftar pada kompetisi ini (tidak boleh aktif di lebih dari satu tim).']);
            }

            $duplicateJersey = CompetitionRoster::where('team_competition_id', $teamCompetition->id)
                ->where('jersey_number', $data['jersey_number'])
                ->lockForUpdate()
                ->exists();

            if ($duplicateJersey) {
                throw ValidationException::withMessages(['jersey_number' => 'Nomor punggung sudah digunakan oleh pemain lain di tim ini.']);
            }

            $isCaptain = (bool) ($data['is_captain'] ?? false);
            if ($isCaptain) {
                CompetitionRoster::where('team_competition_id', $teamCompetition->id)
                    ->where('is_captain', true)
                    ->update(['is_captain' => false]);
            }

            $roster = CompetitionRoster::create([
                'competition_id' => $competition->id,
                'team_competition_id' => $teamCompetition->id,
                'player_id' => (int) $data['player_id'],
                'jersey_number' => $data['jersey_number'],
                'position' => trim($data['position']),
                'is_captain' => $isCaptain,
                'status' => 'active',
                'registered_on' => now()->toDateString(),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $this->audit($request, $competition, 'competition.roster.added', 'competition_roster', $roster->id, null, [
                'competition_id' => $competition->id,
                'team_competition_id' => $teamCompetition->id,
                'player_id' => $roster->player_id,
                'jersey_number' => $roster->jersey_number,
                'status' => $roster->status,
            ]);
        });

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Pemain berhasil ditambahkan ke roster tim.');
    }

    public function updateRoster(Request $request, Competition $competition, CompetitionRoster $roster): RedirectResponse
    {
        abort_unless($roster->competition_id === $competition->id, 404);
        $this->authorizeManage($request, $competition);

        $request->merge([
            'jersey_number' => strtoupper(trim((string) $request->input('jersey_number', ''))),
        ]);

        $data = $request->validate([
            'jersey_number' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/'],
            'position' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::in(['active', 'suspended', 'released'])],
            'is_captain' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $competition, $roster, $data): void {
            $lockedRoster = CompetitionRoster::whereKey($roster->id)
                ->where('competition_id', $competition->id)
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateJersey = CompetitionRoster::where('team_competition_id', $lockedRoster->team_competition_id)
                ->where('jersey_number', $data['jersey_number'])
                ->whereKeyNot($lockedRoster->id)
                ->lockForUpdate()
                ->exists();

            if ($duplicateJersey) {
                throw ValidationException::withMessages(['jersey_number' => 'Nomor punggung sudah digunakan oleh pemain lain di tim ini.']);
            }

            $before = [
                'jersey_number' => $lockedRoster->jersey_number,
                'position' => $lockedRoster->position,
                'status' => $lockedRoster->status,
                'is_captain' => $lockedRoster->is_captain,
            ];

            $isCaptain = $data['status'] === 'released' ? false : (bool) ($data['is_captain'] ?? false);
            if ($isCaptain) {
                CompetitionRoster::where('team_competition_id', $lockedRoster->team_competition_id)
                    ->whereKeyNot($lockedRoster->id)
                    ->where('is_captain', true)
                    ->update(['is_captain' => false]);
            }

            $lockedRoster->update([
                'jersey_number' => $data['jersey_number'],
                'position' => trim($data['position']),
                'status' => $data['status'],
                'is_captain' => $isCaptain,
            ]);

            $this->audit($request, $competition, 'competition.roster.updated', 'competition_roster', $lockedRoster->id, $before, [
                'jersey_number' => $lockedRoster->jersey_number,
                'position' => $lockedRoster->position,
                'status' => $lockedRoster->status,
                'is_captain' => $lockedRoster->is_captain,
            ]);
        });

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Data roster pemain berhasil diperbarui.');
    }

    private function canManage(Request $request, Competition $competition): bool
    {
        return CompetitionAccess::allowsEventPermission($request->user(), $competition->event_id, 'rosters.manage')
            || CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id);
    }

    private function authorizeView(Request $request, Competition $competition): void
    {
        abort_unless(
            CompetitionAccess::allowsEventPermission($request->user(), $competition->event_id, 'rosters.view')
                || CoreAccess::allows($request->user(), 'events', 'view', $competition->event_id),
            403,
        );
    }

    private function authorizeManage(Request $request, Competition $competition): void
    {
        abort_unless($this->canManage($request, $competition), 403);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function audit(
        Request $request,
        Competition $competition,
        string $action,
        string $subjectType,
        int $subjectId,
        ?array $before,
        array $after,
    ): void {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $competition->event_id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before_data' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }
}
