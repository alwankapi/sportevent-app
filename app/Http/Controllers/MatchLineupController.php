<?php

namespace App\Http\Controllers;

use App\Models\CompetitionRoster;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchUserAssignment;
use App\Models\TeamCompetition;
use App\Models\User;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use App\Support\DspPdfExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MatchLineupController extends Controller
{
    public function index(Request $request, MatchGame $match): View
    {
        $this->authorizeMatch($request, $match, 'view');

        $match->load([
            'competition.event', 'competition.sport', 'stage', 'group', 'ruleSet',
            'homeTeam.team', 'homeTeam.rosters' => fn ($query) => $query->whereIn('status', ['approved', 'active'])->orderBy('jersey_number')->with('player'),
            'awayTeam.team', 'awayTeam.rosters' => fn ($query) => $query->whereIn('status', ['approved', 'active'])->orderBy('jersey_number')->with('player'),
            'venue.venue',
        ]);

        $lineups = MatchLineup::where('match_id', $match->id)
            ->with(['teamCompetition.team', 'players.roster.player', 'updatedBy'])
            ->orderBy('team_competition_id')
            ->get();

        $user = $request->user();
        $eventId = $match->competition->event_id;
        $sportCode = $match->competition->sport?->code ?? 'default';
        $positions = config('registration.positions.'.$sportCode, config('registration.positions.default', []));

        $eventPublished = $match->competition->event?->status === 'published';

        return view('admin.matches.lineup', [
            'title' => 'DSP Pertandingan',
            'match' => $match,
            'lineups' => $lineups,
            'positions' => $positions,
            'canManage' => ! $match->isDspLocked() && $this->allowsMatch($user, $match, 'manage'),
            'canExportPdf' => $this->allowsMatch($user, $match, 'export_pdf'),
            'hasOperatorAccess' => AdminEventContext::hasOperatorAccess($user),
            'canViewCompetition' => $user->hasPermission('competitions.view') || CoreAccess::allows($user, 'events', 'view', $eventId),
            'canScoreConsole' => AdminEventContext::allowsMatch($user, $match, 'matches.score.update'),
            'teamVisuals' => [
                'home' => $this->buildTeamVisual($match->homeTeam, 'Tim Kandang', $eventPublished),
                'away' => $this->buildTeamVisual($match->awayTeam, 'Tim Tandang', $eventPublished),
            ],
        ]);
    }

    /**
     * @return array{name: string, initials: string, logo: ?string}
     */
    private function buildTeamVisual(?TeamCompetition $teamCompetition, string $fallbackName, bool $eventPublished): array
    {
        $team = $teamCompetition?->team;
        $name = $team?->name ?? $fallbackName;
        $initials = $team?->short_name
            ? mb_strtoupper(mb_substr($team->short_name, 0, 3))
            : mb_strtoupper(mb_substr($name, 0, 2));

        $logo = null;
        $logoPath = $team?->logo_path;
        if ($teamCompetition && $logoPath && ! str_contains($logoPath, '..') && ! str_starts_with($logoPath, '/')) {
            if ($eventPublished && in_array($teamCompetition->status, ['approved', 'active'], true) && Storage::disk('local')->exists($logoPath)) {
                $logo = route('public.teams.logo', $teamCompetition);
            } elseif (Storage::disk('public')->exists($logoPath)) {
                $logo = Storage::disk('public')->url($logoPath);
            }
        }

        return [
            'name' => $name,
            'initials' => $initials,
            'logo' => $logo,
        ];
    }

    public function store(Request $request, MatchGame $match): RedirectResponse
    {
        $this->authorizeMatch($request, $match, 'manage');

        $data = $request->validate([
            'team_competition_id' => ['required', 'integer'],
            'players' => ['required', 'array', 'min:1', 'max:50'],
            'players.*.selected' => ['nullable', 'boolean'],
            'players.*.competition_roster_id' => ['required', 'integer', 'distinct'],
            'players.*.is_starter' => ['nullable', 'boolean'],
            'players.*.is_captain' => ['nullable', 'boolean'],
            'players.*.lineup_role' => ['nullable', 'string', 'max:30'],
            'players.*.sequence_number' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $data['players'] = array_values(array_filter(
            $data['players'],
            fn (array $row): bool => isset($row['selected']) && (bool) $row['selected'],
        ));

        if ($data['players'] === []) {
            throw ValidationException::withMessages(['players' => 'Pilih minimal satu pemain untuk lineup.']);
        }

        DB::transaction(function () use ($request, $match, $data): void {
            $match = MatchGame::whereKey($match->id)->lockForUpdate()->firstOrFail();
            if ($match->is_result_confirmed) {
                throw ValidationException::withMessages(['players' => 'DSP terkunci karena hasil pertandingan sudah dikonfirmasi.']);
            }
            if ($match->isDspLocked()) {
                throw ValidationException::withMessages(['players' => 'DSP terkunci karena pertandingan sudah kickoff atau selesai.']);
            }

            $teamId = (int) $data['team_competition_id'];
            abort_unless(in_array($teamId, [$match->home_team_competition_id, $match->away_team_competition_id], true), 422);

            $lineup = MatchLineup::where('match_id', $match->id)
                ->where('team_competition_id', $teamId)
                ->lockForUpdate()
                ->first();

            if (! $lineup) {
                $lineup = MatchLineup::create([
                    'match_id' => $match->id,
                    'team_competition_id' => $teamId,
                    'status' => 'draft',
                    'version' => 1,
                    'updated_by' => $request->user()->id,
                ]);
            } else {
                $lineup->update([
                    'version' => $lineup->version + 1,
                    'status' => 'draft',
                    'updated_by' => $request->user()->id,
                ]);
            }

            $seen = [];
            $lineupPlayers = [];
            foreach ($data['players'] as $row) {
                $rosterId = (int) $row['competition_roster_id'];
                if (isset($seen[$rosterId])) {
                    throw ValidationException::withMessages(['players' => 'Pemain tidak boleh dipilih lebih dari satu kali.']);
                }
                $seen[$rosterId] = true;

                $roster = CompetitionRoster::with('player')
                    ->whereKey($rosterId)
                    ->where('competition_id', $match->competition_id)
                    ->where('team_competition_id', $teamId)
                    ->whereIn('status', ['approved', 'active'])
                    ->lockForUpdate()
                    ->first();

                if (! $roster || ! $roster->player) {
                    throw ValidationException::withMessages(['players' => 'Pemain tidak eligible untuk tim dan pertandingan ini.']);
                }

                $isCaptain = (bool) ($row['is_captain'] ?? (($row['lineup_role'] ?? '') === 'captain'));
                $lineupPlayers[] = [
                    'match_lineup_id' => $lineup->id,
                    'team_competition_id' => $teamId,
                    'competition_roster_id' => $roster->id,
                    'full_name_snapshot' => trim($roster->player->full_name),
                    'jersey_number_snapshot' => trim($roster->jersey_number),
                    'position_snapshot' => trim($roster->position),
                    'lineup_role' => trim((string) ($row['lineup_role'] ?? ($isCaptain ? 'captain' : 'player'))) ?: 'player',
                    'is_starter' => (bool) ($row['is_starter'] ?? false),
                    'is_captain' => $isCaptain,
                    'sequence_number' => $row['sequence_number'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (count(array_filter($lineupPlayers, fn (array $p): bool => $p['is_captain'])) > 1) {
                throw ValidationException::withMessages(['players' => 'Hanya satu kapten yang dapat ditetapkan per tim.']);
            }

            $lineup->players()->delete();
            MatchLineupPlayer::insert($lineupPlayers);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $match->competition->event_id,
                'action' => 'match.lineup.saved',
                'subject_type' => 'match_lineup',
                'subject_id' => $lineup->id,
                'before_data' => null,
                'after_data' => json_encode(['match_id' => $match->id, 'team_competition_id' => $teamId, 'version' => $lineup->version], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return back()->with('dsp_team_id', (int) $data['team_competition_id'])
            ->with('status', 'DSP berhasil disimpan sebagai snapshot.');
    }

    public function export(Request $request, MatchGame $match, DspPdfExporter $exporter): View|Response
    {
        $this->authorizeMatch($request, $match, 'export_pdf');

        $data = $request->validate([
            'team_competition_id' => ['required', 'integer', Rule::in(array_filter([$match->home_team_competition_id, $match->away_team_competition_id]))],
            'format' => ['nullable', Rule::in(['pdf', 'print'])],
        ]);

        $match->load([
            'competition.event', 'competition.sport', 'stage', 'group',
            'homeTeam.team', 'awayTeam.team', 'venue.venue',
        ]);
        $selectedTeam = (int) $data['team_competition_id'] === $match->home_team_competition_id ? $match->homeTeam : $match->awayTeam;

        $lineups = MatchLineup::where('match_id', $match->id)
            ->with(['teamCompetition.team', 'players'])
            ->orderBy('team_competition_id')
            ->get();

        $printedAt = now();

        if ($request->query('format') === 'print') {
            return view('admin.matches.lineup-print', [
                'title' => 'DSP '.($match->match_number ?: 'Pertandingan #'.$match->id),
                'match' => $match,
                'lineups' => $lineups,
                'printed_at' => $printedAt,
                'selectedTeam' => $selectedTeam,
            ]);
        }

        $pdfBinary = $exporter->render($match, $lineups, $printedAt, $selectedTeam);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="dsp-match-'.$match->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeMatch(Request $request, MatchGame $match, string $ability): void
    {
        abort_unless($this->allowsMatch($request->user(), $match, $ability), 403);
    }

    private function allowsMatch(User $user, MatchGame $match, string $ability): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        $match->loadMissing('competition.event');

        if (CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, 'match_lineups.'.$ability)) {
            return true;
        }

        return MatchUserAssignment::where('match_id', $match->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('scope', 'match')->whereHas('permissions', fn ($p) => $p->where('code', 'match_lineups.'.$ability)))
            ->exists();
    }
}
