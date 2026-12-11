<?php

namespace App\Livewire\Admin;

use App\Models\CompetitionRoster;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchSet;
use App\Support\AdminEventContext;
use App\Support\SportEngine;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class MatchScoreConsole extends Component
{
    public MatchGame $match;

    public string $matchStatus = 'scheduled';

    public int $homeScore = 0;

    public int $awayScore = 0;

    public string $homePenaltyScore = '';

    public string $awayPenaltyScore = '';

    /** @var array<int, array{home_points: int|string, away_points: int|string, status: string}> */
    public array $sets = [];

    public string $eventTeamId = '';

    public string $eventType = 'goal';

    public string $clockMinute = '';

    public string $periodNumber = '';

    public string $rosterId = '';

    public string $eventNote = '';

    public int $correctionHomeScore = 0;

    public int $correctionAwayScore = 0;

    public string $correctionHomePenaltyScore = '';

    public string $correctionAwayPenaltyScore = '';

    /** @var array<int, array{set_number: int, home_points: int|string|null, away_points: int|string|null}> */
    public array $correctionSets = [];

    public string $correctionReason = '';

    public ?string $statusMessage = null;

    public function mount(MatchGame $match): void
    {
        $this->authorizeAction('matches.score.update', $match);
        $this->match = $match;
        $this->syncFromDatabase();
    }

    public function syncFromDatabase(): void
    {
        $this->match = MatchGame::with([
            'competition.event', 'competition.sport', 'stage', 'homeTeam.team', 'awayTeam.team',
            'venue.venue', 'sets', 'events.teamCompetition.team', 'events.competitionRoster.player',
            'events.relatedRoster.player', 'resultRevisions.correctedBy', 'ruleSet',
        ])->findOrFail($this->match->id);

        $this->matchStatus = $this->match->status;
        $this->homeScore = (int) ($this->match->home_score ?? 0);
        $this->awayScore = (int) ($this->match->away_score ?? 0);
        $this->homePenaltyScore = $this->match->home_penalty_score !== null ? (string) $this->match->home_penalty_score : '';
        $this->awayPenaltyScore = $this->match->away_penalty_score !== null ? (string) $this->match->away_penalty_score : '';
        $this->correctionHomeScore = $this->homeScore;
        $this->correctionAwayScore = $this->awayScore;
        $this->correctionHomePenaltyScore = $this->homePenaltyScore;
        $this->correctionAwayPenaltyScore = $this->awayPenaltyScore;

        if ($this->eventTeamId === '' && $this->match->home_team_competition_id) {
            $this->eventTeamId = (string) $this->match->home_team_competition_id;
        }

        if ($this->isVolleyball() && $this->eventType === 'goal') {
            $this->eventType = 'point';
        }

        $setsData = [];
        for ($setNumber = 1; $setNumber <= 5; $setNumber++) {
            $existing = $this->match->sets->firstWhere('set_number', $setNumber);
            $setsData[$setNumber] = [
                'home_points' => $existing?->home_points ?? 0,
                'away_points' => $existing?->away_points ?? 0,
                'status' => $existing?->status ?? 'pending',
            ];
        }
        $this->sets = $setsData;

        $bestOf = (int) ($this->match->ruleSet?->sport_config['best_of'] ?? 5);
        $correctionData = [];
        for ($index = 0; $index < $bestOf; $index++) {
            $existing = $this->match->sets->firstWhere('set_number', $index + 1);
            $correctionData[$index] = [
                'set_number' => $index + 1,
                'home_points' => $existing?->home_points,
                'away_points' => $existing?->away_points,
            ];
        }
        $this->correctionSets = $correctionData;
    }

    public function updatedEventTeamId(): void
    {
        $this->rosterId = '';
    }

    public function updateMatchStatus(string $newStatus): void
    {
        $this->authorizeAction('matches.score.update');
        $this->statusMessage = null;
        $this->resetErrorBag();

        validator(['status' => $newStatus], [
            'status' => ['required', 'in:scheduled,live,break,postponed,cancelled'],
        ])->validate();

        DB::transaction(function () use ($newStatus): void {
            $locked = MatchGame::whereKey($this->match->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_result_confirmed) {
                throw ValidationException::withMessages(['status' => 'Hasil sudah dikunci; status pertandingan tidak dapat diubah.']);
            }
            $locked->update(['status' => $newStatus]);
        });

        $this->syncFromDatabase();
        $this->statusMessage = 'Status pertandingan berhasil diperbarui.';
    }

    public function adjustScore(string $side, int $delta): void
    {
        $this->authorizeAction('matches.score.update');
        $this->statusMessage = null;
        $this->resetErrorBag();

        if (! in_array($side, ['home', 'away'], true)) {
            return;
        }

        if ($this->isVolleyball()) {
            throw ValidationException::withMessages(['score' => 'Gunakan panel set untuk skor volleyball.']);
        }

        DB::transaction(function () use ($side, $delta): void {
            $locked = MatchGame::whereKey($this->match->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_result_confirmed) {
                throw ValidationException::withMessages(['score' => 'Hasil sudah dikunci; gunakan koreksi hasil final.']);
            }

            $home = (int) ($locked->home_score ?? 0);
            $away = (int) ($locked->away_score ?? 0);

            if ($side === 'home') {
                $home = max(0, $home + $delta);
            } else {
                $away = max(0, $away + $delta);
            }

            $locked->update([
                'home_score' => $home,
                'away_score' => $away,
            ]);
        });

        $this->syncFromDatabase();
        $this->statusMessage = 'Skor langsung diperbarui.';
    }

    public function saveSet(int $setNumber): void
    {
        $this->authorizeAction('matches.score.update');
        $this->statusMessage = null;
        $this->resetErrorBag();

        if ($setNumber < 1 || $setNumber > 5) {
            return;
        }

        $row = $this->sets[$setNumber] ?? ['home_points' => 0, 'away_points' => 0, 'status' => 'pending'];
        $validated = validator([
            'set_number' => $setNumber,
            'home_points' => $row['home_points'],
            'away_points' => $row['away_points'],
            'status' => $row['status'],
        ], [
            'set_number' => ['required', 'integer', 'between:1,5'],
            'home_points' => ['required', 'integer', 'min:0', 'max:65535'],
            'away_points' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['required', 'in:pending,live,finished'],
        ])->validate();

        DB::transaction(function () use ($validated): void {
            $locked = MatchGame::with('competition.sport')->whereKey($this->match->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_result_confirmed) {
                throw ValidationException::withMessages(['sport' => 'Hasil sudah dikunci; skor set tidak dapat diubah.']);
            }

            if ($locked->competition->sport->code !== 'volleyball') {
                throw ValidationException::withMessages(['sport' => 'Skor set hanya digunakan untuk volleyball.']);
            }

            $homePoints = (int) $validated['home_points'];
            $awayPoints = (int) $validated['away_points'];

            MatchSet::updateOrCreate(
                ['match_id' => $locked->id, 'set_number' => (int) $validated['set_number']],
                [
                    'home_points' => $homePoints,
                    'away_points' => $awayPoints,
                    'status' => $validated['status'],
                    'winner_team_competition_id' => $validated['status'] === 'finished'
                        ? ($homePoints === $awayPoints ? null : ($homePoints > $awayPoints ? $locked->home_team_competition_id : $locked->away_team_competition_id))
                        : null,
                    'ended_at' => $validated['status'] === 'finished' ? now() : null,
                ],
            );
        });

        $this->syncFromDatabase();
        $this->statusMessage = 'Skor Set '.$setNumber.' berhasil disimpan.';
    }

    public function recordEvent(): void
    {
        $this->authorizeAction('matches.score.update');
        $this->statusMessage = null;
        $this->resetErrorBag();

        $validated = $this->validate([
            'eventTeamId' => ['required', 'integer'],
            'eventType' => ['required', 'string', 'max:40', 'in:goal,yellow_card,red_card,substitution,point,timeout,other'],
            'clockMinute' => ['nullable', 'integer', 'min:0', 'max:999'],
            'periodNumber' => ['nullable', 'integer', 'min:1', 'max:99'],
            'rosterId' => ['nullable', 'integer'],
            'eventNote' => ['nullable', 'string', 'max:500'],
        ], [], [
            'eventTeamId' => 'tim',
            'eventType' => 'jenis event',
            'clockMinute' => 'menit',
            'periodNumber' => 'period/set',
            'rosterId' => 'pemain',
            'eventNote' => 'catatan',
        ]);

        $userId = (int) Auth::id();

        DB::transaction(function () use ($validated, $userId): void {
            $locked = MatchGame::with('competition')->whereKey($this->match->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_result_confirmed) {
                throw ValidationException::withMessages(['eventType' => 'Hasil sudah dikunci; event baru tidak dapat ditambahkan.']);
            }

            $teamId = (int) $validated['eventTeamId'];
            if (! in_array($teamId, [$locked->home_team_competition_id, $locked->away_team_competition_id], true)) {
                throw ValidationException::withMessages(['eventTeamId' => 'Tim tidak valid untuk pertandingan ini.']);
            }

            $rosterId = $validated['rosterId'] !== '' && $validated['rosterId'] !== null
                ? (int) $validated['rosterId']
                : null;

            if ($rosterId !== null) {
                $exists = CompetitionRoster::whereKey($rosterId)
                    ->where('competition_id', $locked->competition_id)
                    ->where('team_competition_id', $teamId)
                    ->whereIn('status', ['approved', 'active'])
                    ->exists();
                if (! $exists) {
                    throw ValidationException::withMessages(['rosterId' => 'Pemain tidak terdaftar pada daftar pemain tim ini.']);
                }
            }

            MatchEvent::create([
                'match_id' => $locked->id,
                'competition_id' => $locked->competition_id,
                'competition_roster_id' => $rosterId,
                'related_roster_id' => null,
                'team_competition_id' => $teamId,
                'event_type' => $validated['eventType'],
                'period_number' => $validated['periodNumber'] !== '' && $validated['periodNumber'] !== null ? (int) $validated['periodNumber'] : null,
                'clock_minute' => $validated['clockMinute'] !== '' && $validated['clockMinute'] !== null ? (int) $validated['clockMinute'] : null,
                'occurred_at' => now(),
                'event_data' => ['note' => trim((string) ($validated['eventNote'] ?? ''))],
                'created_by' => $userId,
            ]);
        });

        $this->clockMinute = '';
        $this->periodNumber = '';
        $this->rosterId = '';
        $this->eventNote = '';

        $this->syncFromDatabase();
        $this->statusMessage = 'Event pertandingan berhasil dicatat.';
    }

    public function finalizeMatch(SportEngine $engine): void
    {
        $this->authorizeAction('matches.result.confirm');
        $this->statusMessage = null;
        $this->resetErrorBag();

        $validated = $this->validate([
            'homeScore' => ['required', 'integer', 'min:0'],
            'awayScore' => ['required', 'integer', 'min:0'],
            'homePenaltyScore' => ['nullable', 'integer', 'min:0'],
            'awayPenaltyScore' => ['nullable', 'integer', 'min:0'],
        ], [], [
            'homeScore' => 'skor tim kandang',
            'awayScore' => 'skor tim tandang',
            'homePenaltyScore' => 'skor PK tim kandang',
            'awayPenaltyScore' => 'skor PK tim tandang',
        ]);

        $homePk = $validated['homePenaltyScore'] !== '' && $validated['homePenaltyScore'] !== null
            ? (int) $validated['homePenaltyScore']
            : null;
        $awayPk = $validated['awayPenaltyScore'] !== '' && $validated['awayPenaltyScore'] !== null
            ? (int) $validated['awayPenaltyScore']
            : null;

        if ((int) $validated['homeScore'] !== (int) $validated['awayScore']) {
            $homePk = null;
            $awayPk = null;
        }

        $engine->finalize(
            $this->match,
            (int) $validated['homeScore'],
            (int) $validated['awayScore'],
            (int) Auth::id(),
            null,
            $homePk,
            $awayPk,
        );

        $this->syncFromDatabase();
        $this->statusMessage = 'Hasil pertandingan telah dikunci.';
    }

    public function finalizeVolleyballMatch(SportEngine $engine): void
    {
        $this->authorizeAction('matches.result.confirm');
        $this->statusMessage = null;
        $this->resetErrorBag();

        $engine->finalizeVolleyball($this->match, (int) Auth::id());

        $this->syncFromDatabase();
        $this->statusMessage = 'Hasil volleyball telah dikunci dari skor set.';
    }

    public function submitCorrection(SportEngine $engine): void
    {
        $this->authorizeAction('matches.result.correct');
        $this->statusMessage = null;
        $this->resetErrorBag();

        if ($this->isVolleyball()) {
            $validated = $this->validate([
                'correctionReason' => ['required', 'string', 'min:5', 'max:2000'],
                'correctionSets' => ['required', 'array', 'list', 'min:2', 'max:5'],
                'correctionSets.*.set_number' => ['required', 'integer', 'between:1,5', 'distinct'],
                'correctionSets.*.home_points' => ['nullable', 'integer', 'between:0,65535'],
                'correctionSets.*.away_points' => ['nullable', 'integer', 'between:0,65535'],
            ], [], [
                'correctionReason' => 'alasan koreksi',
            ]);

            $sets = [];
            foreach ($validated['correctionSets'] as $set) {
                if (($set['home_points'] ?? null) === null && ($set['away_points'] ?? null) === null) {
                    continue;
                }
                if ($set['home_points'] === '' && $set['away_points'] === '') {
                    continue;
                }
                $sets[] = [
                    'set_number' => (int) $set['set_number'],
                    'home_points' => $set['home_points'] === '' ? null : (int) $set['home_points'],
                    'away_points' => $set['away_points'] === '' ? null : (int) $set['away_points'],
                ];
            }

            $engine->correctVolleyball($this->match, $sets, (int) Auth::id(), $validated['correctionReason']);
            $this->correctionReason = '';
            $this->syncFromDatabase();
            $this->statusMessage = 'Skor set dikoreksi dan dicatat pada revisi.';

            return;
        }

        $validated = $this->validate([
            'correctionHomeScore' => ['required', 'integer', 'min:0'],
            'correctionAwayScore' => ['required', 'integer', 'min:0'],
            'correctionHomePenaltyScore' => ['nullable', 'integer', 'min:0'],
            'correctionAwayPenaltyScore' => ['nullable', 'integer', 'min:0'],
            'correctionReason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [], [
            'correctionHomeScore' => 'skor home koreksi',
            'correctionAwayScore' => 'skor away koreksi',
            'correctionHomePenaltyScore' => 'skor PK home koreksi',
            'correctionAwayPenaltyScore' => 'skor PK away koreksi',
            'correctionReason' => 'alasan koreksi',
        ]);

        $homePk = $validated['correctionHomePenaltyScore'] !== '' && $validated['correctionHomePenaltyScore'] !== null
            ? (int) $validated['correctionHomePenaltyScore']
            : null;
        $awayPk = $validated['correctionAwayPenaltyScore'] !== '' && $validated['correctionAwayPenaltyScore'] !== null
            ? (int) $validated['correctionAwayPenaltyScore']
            : null;

        if ((int) $validated['correctionHomeScore'] !== (int) $validated['correctionAwayScore']) {
            $homePk = null;
            $awayPk = null;
        }

        $engine->correct(
            $this->match,
            (int) $validated['correctionHomeScore'],
            (int) $validated['correctionAwayScore'],
            (int) Auth::id(),
            $validated['correctionReason'],
            $homePk,
            $awayPk,
        );

        $this->correctionReason = '';
        $this->syncFromDatabase();
        $this->statusMessage = 'Hasil berhasil dikoreksi dan dicatat pada revisi.';
    }

    public function isVolleyball(): bool
    {
        return $this->match->competition->sport->code === 'volleyball';
    }

    public function render(): View
    {
        $user = Auth::user();
        $rosters = collect();
        if ($this->eventTeamId !== '') {
            /** @var Collection<int, CompetitionRoster> $rosters */
            $rosters = CompetitionRoster::query()
                ->with('player')
                ->where('competition_id', $this->match->competition_id)
                ->where('team_competition_id', (int) $this->eventTeamId)
                ->whereIn('status', ['approved', 'active'])
                ->orderBy('jersey_number')
                ->get();
        }

        return view('livewire.admin.match-score-console', [
            'isVolleyball' => $this->isVolleyball(),
            'requiresWinner' => $this->match->requiresWinner(),
            'rosters' => $rosters,
            'canConfirm' => $user ? AdminEventContext::allowsMatch($user, $this->match, 'matches.result.confirm') : false,
            'canCorrect' => $user ? AdminEventContext::allowsMatch($user, $this->match, 'matches.result.correct') : false,
        ]);
    }

    private function authorizeAction(string $permission, ?MatchGame $match = null): void
    {
        $user = Auth::user();
        abort_unless($user && AdminEventContext::allowsMatch($user, $match ?? $this->match, $permission), 403);
    }
}
