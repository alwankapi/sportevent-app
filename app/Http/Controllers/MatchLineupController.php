<?php

namespace App\Http\Controllers;

use App\Models\CompetitionRoster;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchUserAssignment;
use App\Models\User;
use App\Support\CompetitionAccess;
use App\Support\DspPdfExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MatchLineupController extends Controller
{
    public function index(Request $request, MatchGame $match): View
    {
        $this->authorizeMatch($request, $match, 'view');

        $match->load([
            'competition.event', 'competition.sport', 'stage', 'group',
            'homeTeam.team', 'homeTeam.rosters.player',
            'awayTeam.team', 'awayTeam.rosters.player',
            'venue.venue',
        ]);

        $lineups = MatchLineup::where('match_id', $match->id)
            ->with(['teamCompetition.team', 'players.roster.player'])
            ->orderBy('team_competition_id')
            ->get();

        return view('admin.matches.lineup', [
            'title' => 'DSP Pertandingan',
            'match' => $match,
            'lineups' => $lineups,
            'canExportPdf' => $this->allowsMatch($request->user(), $match, 'export_pdf'),
        ]);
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
            abort_unless(! $match->is_result_confirmed, 422);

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

                $lineupPlayers[] = [
                    'match_lineup_id' => $lineup->id,
                    'team_competition_id' => $teamId,
                    'competition_roster_id' => $roster->id,
                    'full_name_snapshot' => trim($roster->player->full_name),
                    'jersey_number_snapshot' => trim($roster->jersey_number),
                    'position_snapshot' => trim($roster->position),
                    'lineup_role' => trim((string) ($row['lineup_role'] ?? 'player')) ?: 'player',
                    'is_starter' => (bool) ($row['is_starter'] ?? false),
                    'sequence_number' => $row['sequence_number'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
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

        return back()->with('status', 'DSP berhasil disimpan sebagai snapshot.');
    }

    public function export(Request $request, MatchGame $match, DspPdfExporter $exporter): View|Response
    {
        $this->authorizeMatch($request, $match, 'export_pdf');

        $match->load([
            'competition.event', 'competition.sport', 'stage', 'group',
            'homeTeam.team', 'awayTeam.team', 'venue.venue',
        ]);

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
            ]);
        }

        $pdfBinary = $exporter->render($match, $lineups, $printedAt);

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
