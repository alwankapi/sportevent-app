<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionStage;
use App\Models\CompetitionVenue;
use App\Models\GroupTeam;
use App\Models\Venue;
use App\Support\CoreAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionStructureController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);

        $competition->load([
            'event', 'sport',
            'stages.groups.teamPlacements.teamCompetition.team',
            'competitionVenues.venue',
            'teamCompetitions.team',
        ]);

        return view('admin.competitions.structure', [
            'title' => 'Struktur '.$competition->name,
            'competition' => $competition,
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

    public function storeGroup(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $data = $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('competition_stages', 'id')->where('competition_id', $competition->id)],
            'name' => ['required', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'between:1,65535'],
        ]);

        DB::transaction(function () use ($request, $competition, $data): void {
            $group = CompetitionGroup::create($data + ['competition_id' => $competition->id]);
            $this->audit($request, $competition, 'competition.group.create', $group->id);
        });

        return back()->with('status', 'Grup berhasil ditambahkan.');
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
                'is_primary' => (bool) ($data['is_primary'] ?? false),
            ]);
            $this->audit($request, $competition, 'competition.venue.create', $assignment->id);
        });

        return back()->with('status', 'Venue berhasil ditambahkan.');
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
            $placement = GroupTeam::create($data + ['competition_id' => $competition->id]);
            $this->audit($request, $competition, 'competition.team.place', $placement->id);
        });

        return back()->with('status', 'Tim berhasil ditempatkan ke grup.');
    }

    private function authorizeView(Request $request, Competition $competition): void
    {
        abort_unless(CoreAccess::allows($request->user(), 'events', 'view', $competition->event_id), 403);
    }

    private function authorizeUpdate(Request $request, Competition $competition): void
    {
        abort_unless(CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id), 403);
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
