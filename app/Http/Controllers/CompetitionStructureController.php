<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\Venue;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CompetitionStructureController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);

        $competition->load([
            'event', 'sport',
            'stages' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'stages.groups' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'stages.groups.teamPlacements.teamCompetition.team',
            'groups' => fn ($q) => $q->with(['stage', 'teamPlacements.teamCompetition.team'])->orderBy('sort_order')->orderBy('id'),
            'competitionVenues.venue',
            'teamCompetitions.team',
            'groupTeams' => fn ($q) => $q->with(['group', 'teamCompetition.team'])->orderBy('competition_group_id')->orderBy('seed_number'),
        ]);

        return view('admin.competitions.structure', [
            'title' => 'Struktur '.$competition->name,
            'competition' => $competition,
            'canUpdate' => $this->allowsUpdate($request, $competition),
        ]);
    }

    public function storeStage(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'stage_type' => ['required', Rule::in(['league', 'group', 'knockout', 'placement', 'final'])],
            'sort_order' => ['required', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $stage = CompetitionStage::create($data + ['competition_id' => $competition->id]);
            $this->audit($request, $competition, 'competition.stage.create', $stage->id);
        });

        return back()->with('status', 'Tahap kompetisi berhasil ditambahkan.');
    }

    public function updateStage(Request $request, Competition $competition, CompetitionStage $stage): RedirectResponse
    {
        abort_unless($stage->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'stage_type' => ['required', Rule::in(['league', 'group', 'knockout', 'placement', 'final'])],
            'sort_order' => ['required', 'integer', 'between:1,65535'],
            'status' => ['required', Rule::in(['pending', 'active', 'completed'])],
        ]);

        DB::transaction(function () use ($request, $competition, $stage, $data): void {
            $locked = CompetitionStage::whereKey($stage->id)->lockForUpdate()->firstOrFail();

            if ($data['stage_type'] !== $locked->stage_type && MatchGame::where('stage_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['stage_type' => 'Jenis tahap tidak dapat diubah karena sudah memiliki jadwal pertandingan.']);
            }

            $locked->update($data);
            $this->audit($request, $competition, 'competition.stage.update', $locked->id);
        });

        return back()->with('status', 'Tahap kompetisi berhasil diperbarui.');
    }

    public function destroyStage(Request $request, Competition $competition, CompetitionStage $stage): RedirectResponse
    {
        abort_unless($stage->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $stage): void {
            $locked = CompetitionStage::whereKey($stage->id)->lockForUpdate()->firstOrFail();

            if ($locked->groups()->exists() || MatchGame::where('stage_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['stage' => 'Tahap tidak dapat dihapus karena masih memiliki grup atau pertandingan.']);
            }

            $stageId = $locked->id;
            $locked->delete();
            $this->audit($request, $competition, 'competition.stage.delete', $stageId);
        });

        return back()->with('status', 'Tahap kompetisi berhasil dihapus.');
    }

    public function storeGroup(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('competition_groups', 'name')->where('stage_id', $request->input('stage_id')),
            ],
            'sort_order' => ['required', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $group = CompetitionGroup::create($data + ['competition_id' => $competition->id]);
            $this->audit($request, $competition, 'competition.group.create', $group->id);
        });

        return back()->with('status', 'Grup berhasil ditambahkan.');
    }

    public function updateGroup(Request $request, Competition $competition, CompetitionGroup $group): RedirectResponse
    {
        abort_unless($group->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('competition_groups', 'name')
                    ->where('stage_id', $group->stage_id)
                    ->ignore($group->id),
            ],
            'sort_order' => ['required', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $group, $data): void {
            $locked = CompetitionGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $locked->update($data);
            $this->audit($request, $competition, 'competition.group.update', $locked->id);
        });

        return back()->with('status', 'Grup berhasil diperbarui.');
    }

    public function destroyGroup(Request $request, Competition $competition, CompetitionGroup $group): RedirectResponse
    {
        abort_unless($group->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $group): void {
            $locked = CompetitionGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($locked->teamPlacements()->exists() || MatchGame::where('group_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['group' => 'Grup tidak dapat dihapus karena masih memiliki tim atau pertandingan.']);
            }

            $groupId = $locked->id;
            $locked->delete();
            $this->audit($request, $competition, 'competition.group.delete', $groupId);
        });

        return back()->with('status', 'Grup berhasil dihapus.');
    }

    public function storeVenue(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'timezone' => ['nullable', 'timezone:all', 'max:64'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $isPrimary = (bool) ($data['is_primary'] ?? false);
            if ($isPrimary) {
                CompetitionVenue::where('competition_id', $competition->id)->update(['is_primary' => false]);
            }

            $venue = Venue::create([
                'event_id' => $competition->event_id,
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'timezone' => $data['timezone'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'active',
            ]);
            $assignment = CompetitionVenue::create([
                'competition_id' => $competition->id,
                'venue_id' => $venue->id,
                'is_primary' => $isPrimary,
            ]);
            $this->audit($request, $competition, 'competition.venue.create', $assignment->id);
        });

        return back()->with('status', 'Venue berhasil ditambahkan.');
    }

    public function updateVenue(Request $request, Competition $competition, CompetitionVenue $competitionVenue): RedirectResponse
    {
        abort_unless($competitionVenue->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'timezone' => ['nullable', 'timezone:all', 'max:64'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $competition, $competitionVenue, $data): void {
            $lockedAssignment = CompetitionVenue::with('venue')
                ->whereKey($competitionVenue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isPrimary = (bool) ($data['is_primary'] ?? false);
            if ($isPrimary) {
                CompetitionVenue::where('competition_id', $competition->id)
                    ->whereKeyNot($lockedAssignment->id)
                    ->update(['is_primary' => false]);
            }

            $lockedAssignment->venue->update([
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'timezone' => $data['timezone'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $lockedAssignment->update(['is_primary' => $isPrimary]);

            $this->audit($request, $competition, 'competition.venue.update', $lockedAssignment->id);
        });

        return back()->with('status', 'Venue berhasil diperbarui.');
    }

    public function destroyVenue(Request $request, Competition $competition, CompetitionVenue $competitionVenue): RedirectResponse
    {
        abort_unless($competitionVenue->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $competitionVenue): void {
            $lockedAssignment = CompetitionVenue::whereKey($competitionVenue->id)->lockForUpdate()->firstOrFail();

            if (MatchGame::where('competition_venue_id', $lockedAssignment->id)->exists()) {
                throw ValidationException::withMessages(['venue' => 'Venue tidak dapat dihapus karena sudah digunakan pada jadwal pertandingan.']);
            }

            $venueId = $lockedAssignment->venue_id;
            $assignmentId = $lockedAssignment->id;
            $lockedAssignment->delete();

            if (! CompetitionVenue::where('venue_id', $venueId)->exists()) {
                Venue::whereKey($venueId)->delete();
            }

            $this->audit($request, $competition, 'competition.venue.delete', $assignmentId);
        });

        return back()->with('status', 'Venue berhasil dihapus.');
    }

    public function placeTeam(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'competition_group_id' => ['required', 'integer', Rule::exists('competition_groups', 'id')->where('competition_id', $competition->id)],
            'team_competition_id' => ['required', 'integer', Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id)],
            'seed_number' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $exists = GroupTeam::where('competition_group_id', $data['competition_group_id'])
                ->where('team_competition_id', $data['team_competition_id'])
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['team_competition_id' => 'Tim ini sudah ditempatkan pada grup tersebut.']);
            }

            $placement = GroupTeam::create($data + ['competition_id' => $competition->id]);
            $this->audit($request, $competition, 'competition.team.place', $placement->id);
        });

        return back()->with('status', 'Tim berhasil ditempatkan ke grup.');
    }

    public function updatePlacement(Request $request, Competition $competition, GroupTeam $placement): RedirectResponse
    {
        abort_unless($placement->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        $data = $request->validate([
            'competition_group_id' => ['required', 'integer', Rule::exists('competition_groups', 'id')->where('competition_id', $competition->id)],
            'seed_number' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $placement, $data): void {
            $locked = GroupTeam::whereKey($placement->id)->lockForUpdate()->firstOrFail();

            if ((int) $data['competition_group_id'] !== $locked->competition_group_id) {
                $duplicate = GroupTeam::where('competition_group_id', $data['competition_group_id'])
                    ->where('team_competition_id', $locked->team_competition_id)
                    ->whereKeyNot($locked->id)
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages(['competition_group_id' => 'Tim sudah berada pada grup tujuan.']);
                }
            }

            $locked->update($data);
            $this->audit($request, $competition, 'competition.team.placement_update', $locked->id);
        });

        return back()->with('status', 'Penempatan tim berhasil diperbarui.');
    }

    public function destroyPlacement(Request $request, Competition $competition, GroupTeam $placement): RedirectResponse
    {
        abort_unless($placement->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $placement): void {
            $locked = GroupTeam::whereKey($placement->id)->lockForUpdate()->firstOrFail();

            $hasMatches = MatchGame::where('competition_id', $competition->id)
                ->where('group_id', $locked->competition_group_id)
                ->where(function ($query) use ($locked): void {
                    $query->where('home_team_competition_id', $locked->team_competition_id)
                        ->orWhere('away_team_competition_id', $locked->team_competition_id);
                })
                ->exists();

            if ($hasMatches) {
                throw ValidationException::withMessages(['placement' => 'Penempatan tidak dapat dihapus karena tim sudah memiliki pertandingan di grup ini.']);
            }

            $placementId = $locked->id;
            $locked->delete();
            $this->audit($request, $competition, 'competition.team.placement_delete', $placementId);
        });

        return back()->with('status', 'Penempatan tim berhasil dihapus.');
    }

    private function allowsUpdate(Request $request, Competition $competition): bool
    {
        return CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id)
            || CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'update');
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
        abort_unless($this->allowsUpdate($request, $competition), 403);
    }

    private function audit(Request $request, Competition $competition, string $action, int $subjectId): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $competition->event_id,
            'action' => $action,
            'subject_type' => 'competition',
            'subject_id' => $subjectId,
            'before_data' => null,
            'after_data' => json_encode(['competition_id' => $competition->id], JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }
}
