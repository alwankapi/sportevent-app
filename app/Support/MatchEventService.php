<?php

namespace App\Support;

use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MatchEventService
{
    public function __construct(private MatchPeriodService $periodService) {}

    /**
     * Record a validated, DSP-bound, idempotent match event (goal, yellow_card, red_card, substitution).
     *
     * @param  array<string, mixed>  $payload
     */
    public function record(MatchGame $match, array $payload, int $actorId, bool $allowConfirmed = false): MatchEvent
    {
        $data = Validator::make($payload, [
            'client_uuid' => ['nullable', 'uuid'],
            'team_competition_id' => ['required', 'integer'],
            'event_type' => ['required', 'string', 'in:goal,yellow_card,red_card,substitution'],
            'competition_roster_id' => ['required', 'integer'],
            'related_roster_id' => ['nullable', 'integer'],
            'period_number' => ['nullable', 'integer', 'between:1,6'],
            'clock_minute' => ['nullable', 'integer', 'between:0,999'],
            'stoppage_minute' => ['nullable', 'integer', 'between:0,99'],
            'own_goal' => ['nullable', 'boolean'],
            'is_halftime' => ['nullable', 'boolean'],
            'confirm_second_yellow' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($match, $data, $actorId, $allowConfirmed): MatchEvent {
            $locked = MatchGame::with(['competition.sport', 'ruleSet'])->whereKey($match->id)->lockForUpdate()->firstOrFail();

            $clientUuid = isset($data['client_uuid']) && $data['client_uuid'] !== '' ? (string) $data['client_uuid'] : null;
            if ($clientUuid !== null) {
                $existing = MatchEvent::where('client_uuid', $clientUuid)->first();
                if ($existing !== null) {
                    if ($existing->match_id !== $locked->id) {
                        throw ValidationException::withMessages(['client_uuid' => 'UUID kejadian sudah dipakai pada pertandingan lain.']);
                    }

                    return $existing;
                }
            }

            if ($locked->is_result_confirmed && ! $allowConfirmed) {
                throw ValidationException::withMessages(['event_type' => 'Hasil pertandingan sudah dikunci; kejadian baru tidak dapat dicatat.']);
            }

            $teamId = (int) $data['team_competition_id'];
            if (! in_array($teamId, [$locked->home_team_competition_id, $locked->away_team_competition_id], true)) {
                throw ValidationException::withMessages(['team_competition_id' => 'Tim bukan peserta pertandingan ini.']);
            }

            $rosterId = (int) $data['competition_roster_id'];
            $relatedRosterId = isset($data['related_roster_id']) && $data['related_roster_id'] !== ''
                ? (int) $data['related_roster_id']
                : null;

            $state = $this->computeTeamPitchState($locked, $teamId);

            if (! isset($state['in_dsp'][$rosterId])) {
                throw ValidationException::withMessages(['competition_roster_id' => 'Pemain tidak terdaftar pada DSP tim ini.']);
            }

            if ($relatedRosterId !== null && ! isset($state['in_dsp'][$relatedRosterId])) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pemain terkait tidak terdaftar pada DSP tim ini.']);
            }

            $eventType = (string) $data['event_type'];
            $eventData = [];
            $note = trim((string) ($data['note'] ?? ''));
            if ($note !== '') {
                $eventData['note'] = $note;
            }

            $this->validateEventAgainstPitchState($locked, $eventType, $rosterId, $relatedRosterId, $data, $state, $eventData);

            $clock = $this->periodService->currentClock($locked);
            $isHalftime = (bool) ($data['is_halftime'] ?? false);
            if ($isHalftime) {
                $eventData['is_halftime'] = true;
            }

            $periodNumber = array_key_exists('period_number', $data) && $data['period_number'] !== null
                ? (int) $data['period_number']
                : $clock['period_number'];
            $clockMinute = array_key_exists('clock_minute', $data) && $data['clock_minute'] !== null
                ? (int) $data['clock_minute']
                : ($isHalftime ? null : $clock['clock_minute']);
            $stoppageMinute = array_key_exists('stoppage_minute', $data) && $data['stoppage_minute'] !== null
                ? ((int) $data['stoppage_minute'] > 0 ? (int) $data['stoppage_minute'] : null)
                : ($isHalftime ? null : $clock['stoppage_minute']);

            $event = MatchEvent::create([
                'client_uuid' => $clientUuid,
                'match_id' => $locked->id,
                'competition_id' => $locked->competition_id,
                'competition_roster_id' => $rosterId,
                'related_roster_id' => $relatedRosterId,
                'team_competition_id' => $teamId,
                'event_type' => $eventType,
                'period_number' => $periodNumber,
                'clock_minute' => $clockMinute,
                'stoppage_minute' => $stoppageMinute,
                'occurred_at' => now(),
                'event_data' => $eventData === [] ? null : $eventData,
                'created_by' => $actorId,
            ]);

            if ($eventType === 'goal' && ! $locked->is_result_confirmed) {
                $this->recalculateScore($locked);
            }

            if ($locked->is_result_confirmed) {
                DB::table('activity_logs')->insert([
                    'actor_user_id' => $actorId,
                    'event_id' => $locked->competition->event_id,
                    'action' => 'match.event.recorded_post_confirmation',
                    'subject_type' => 'match_event',
                    'subject_id' => $event->id,
                    'before_data' => null,
                    'after_data' => json_encode([
                        'match_id' => $locked->id,
                        'event_type' => $eventType,
                        'competition_roster_id' => $rosterId,
                        'related_roster_id' => $relatedRosterId,
                    ], JSON_THROW_ON_ERROR),
                    'ip_address' => null,
                    'user_agent' => null,
                    'occurred_at' => now(),
                ]);
            }

            return $event;
        });
    }

    /**
     * Void a recorded event with a mandatory reason without deleting history.
     */
    public function void(MatchEvent $event, string $reason, int $actorId, bool $allowConfirmed = false): MatchEvent
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 3 || mb_strlen($cleanReason) > 1000) {
            throw ValidationException::withMessages(['void_reason' => 'Alasan pembatalan wajib diisi minimal 3 karakter.']);
        }

        return DB::transaction(function () use ($event, $cleanReason, $actorId, $allowConfirmed): MatchEvent {
            $lockedEvent = MatchEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $lockedMatch = MatchGame::with('competition')->whereKey($lockedEvent->match_id)->lockForUpdate()->firstOrFail();

            if ($lockedEvent->voided_at !== null) {
                throw ValidationException::withMessages(['event' => 'Kejadian sudah dibatalkan sebelumnya.']);
            }

            if ($lockedMatch->is_result_confirmed && ! $allowConfirmed) {
                throw ValidationException::withMessages(['event' => 'Hasil pertandingan sudah dikunci; gunakan alur revisi berizin.']);
            }

            $lockedEvent->forceFill([
                'voided_at' => now(),
                'void_reason' => $cleanReason,
                'voided_by' => $actorId,
            ])->save();

            if ($lockedEvent->event_type === 'goal' && ! $lockedMatch->is_result_confirmed) {
                $this->recalculateScore($lockedMatch);
            }

            DB::table('activity_logs')->insert([
                'actor_user_id' => $actorId,
                'event_id' => $lockedMatch->competition->event_id,
                'action' => 'match.event.voided',
                'subject_type' => 'match_event',
                'subject_id' => $lockedEvent->id,
                'before_data' => null,
                'after_data' => json_encode([
                    'match_id' => $lockedMatch->id,
                    'event_type' => $lockedEvent->event_type,
                    'void_reason' => $cleanReason,
                ], JSON_THROW_ON_ERROR),
                'ip_address' => null,
                'user_agent' => null,
                'occurred_at' => now(),
            ]);

            return $lockedEvent->fresh();
        });
    }

    /**
     * Recalculate match home/away scores strictly from non-voided goal events.
     *
     * @return array{home: int, away: int}
     */
    public function recalculateScore(MatchGame $match): array
    {
        $totals = $this->goalTotals($match);

        $match->forceFill([
            'home_score' => $totals['home'],
            'away_score' => $totals['away'],
        ])->save();

        return $totals;
    }

    /**
     * Compute active goal counts per side from non-voided goal events.
     *
     * @return array{home: int, away: int, count: int}
     */
    public function goalTotals(MatchGame $match): array
    {
        $goals = MatchEvent::where('match_id', $match->id)
            ->where('event_type', 'goal')
            ->whereNull('voided_at')
            ->get();

        $home = 0;
        $away = 0;
        foreach ($goals as $goal) {
            $isOwnGoal = (bool) ($goal->event_data['own_goal'] ?? false);
            $creditHome = $goal->team_competition_id === $match->home_team_competition_id ? ! $isOwnGoal : $isOwnGoal;
            if ($creditHome) {
                $home++;
            } else {
                $away++;
            }
        }

        return ['home' => $home, 'away' => $away, 'count' => $goals->count()];
    }

    /**
     * Replay DSP starters and non-voided events to determine current on-pitch, sent-off, and card states.
     *
     * @return array{
     *     in_dsp: array<int, bool>,
     *     on_pitch: array<int, bool>,
     *     subbed_out: array<int, bool>,
     *     sent_off: array<int, bool>,
     *     yellow_count: array<int, int>
     * }
     */
    public function computeTeamPitchState(MatchGame $match, int $teamCompetitionId): array
    {
        $lineup = MatchLineup::with('players')
            ->where('match_id', $match->id)
            ->where('team_competition_id', $teamCompetitionId)
            ->first();

        if ($lineup === null || $lineup->players->isEmpty()) {
            throw ValidationException::withMessages(['lineup' => 'DSP tim belum disimpan untuk pertandingan ini.']);
        }

        $inDsp = [];
        $onPitch = [];
        $subbedOut = [];
        $sentOff = [];
        $yellowCount = [];

        /** @var MatchLineupPlayer $player */
        foreach ($lineup->players as $player) {
            $rosterId = (int) $player->competition_roster_id;
            $inDsp[$rosterId] = true;
            $onPitch[$rosterId] = (bool) $player->is_starter;
            $subbedOut[$rosterId] = false;
            $sentOff[$rosterId] = false;
            $yellowCount[$rosterId] = 0;
        }

        $events = MatchEvent::where('match_id', $match->id)
            ->where('team_competition_id', $teamCompetitionId)
            ->whereNull('voided_at')
            ->whereIn('event_type', ['substitution', 'yellow_card', 'red_card'])
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        foreach ($events as $event) {
            $primary = $event->competition_roster_id;
            $related = $event->related_roster_id;

            if ($event->event_type === 'substitution' && $primary !== null && $related !== null) {
                $onPitch[$primary] = false;
                $subbedOut[$primary] = true;
                $onPitch[$related] = true;
            } elseif ($event->event_type === 'red_card' && $primary !== null) {
                $sentOff[$primary] = true;
                $onPitch[$primary] = false;
            } elseif ($event->event_type === 'yellow_card' && $primary !== null) {
                $yellowCount[$primary] = ($yellowCount[$primary] ?? 0) + 1;
                if ($yellowCount[$primary] >= 2 || (bool) ($event->event_data['second_yellow'] ?? false)) {
                    $sentOff[$primary] = true;
                    $onPitch[$primary] = false;
                }
            }
        }

        return [
            'in_dsp' => $inDsp,
            'on_pitch' => $onPitch,
            'subbed_out' => $subbedOut,
            'sent_off' => $sentOff,
            'yellow_count' => $yellowCount,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{
     *     in_dsp: array<int, bool>,
     *     on_pitch: array<int, bool>,
     *     subbed_out: array<int, bool>,
     *     sent_off: array<int, bool>,
     *     yellow_count: array<int, int>
     * }  $state
     * @param  array<string, mixed>  $eventData
     */
    private function validateEventAgainstPitchState(
        MatchGame $match,
        string $eventType,
        int $rosterId,
        ?int $relatedRosterId,
        array $data,
        array $state,
        array &$eventData,
    ): void {
        if ($eventType === 'goal') {
            if ($state['sent_off'][$rosterId] || ! $state['on_pitch'][$rosterId]) {
                throw ValidationException::withMessages(['competition_roster_id' => 'Pencetak gol harus pemain yang sedang berada di lapangan.']);
            }

            $isOwnGoal = (bool) ($data['own_goal'] ?? false);
            if ($isOwnGoal) {
                $eventData['own_goal'] = true;
                if ($relatedRosterId !== null) {
                    throw ValidationException::withMessages(['related_roster_id' => 'Gol bunuh diri tidak dapat memiliki assist.']);
                }
            } elseif ($relatedRosterId !== null) {
                if ($relatedRosterId === $rosterId) {
                    throw ValidationException::withMessages(['related_roster_id' => 'Pemberi assist harus berbeda dengan pencetak gol.']);
                }
                if ($state['sent_off'][$relatedRosterId] || ! $state['on_pitch'][$relatedRosterId]) {
                    throw ValidationException::withMessages(['related_roster_id' => 'Pemberi assist harus sedang berada di lapangan.']);
                }
            }

            return;
        }

        if ($eventType === 'yellow_card') {
            if ($state['sent_off'][$rosterId]) {
                throw ValidationException::withMessages(['competition_roster_id' => 'Pemain sudah menerima kartu merah dan keluar dari pertandingan.']);
            }

            if ($state['yellow_count'][$rosterId] >= 1) {
                if (! (bool) ($data['confirm_second_yellow'] ?? false)) {
                    throw ValidationException::withMessages([
                        'confirm_second_yellow' => 'Pemain sudah memiliki 1 kartu kuning. Konfirmasi kartu kuning kedua (kartu merah) diperlukan.',
                    ]);
                }
                $eventData['second_yellow'] = true;
            }

            return;
        }

        if ($eventType === 'red_card') {
            if ($state['sent_off'][$rosterId]) {
                throw ValidationException::withMessages(['competition_roster_id' => 'Pemain sudah menerima kartu merah sebelumnya.']);
            }

            return;
        }

        if ($eventType === 'substitution') {
            if ($relatedRosterId === null) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pergantian wajib menyertakan pemain keluar dan pemain masuk.']);
            }
            if ($rosterId === $relatedRosterId) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pemain keluar dan pemain masuk harus berbeda.']);
            }
            if ($state['sent_off'][$rosterId] || ! $state['on_pitch'][$rosterId]) {
                throw ValidationException::withMessages(['competition_roster_id' => 'Pemain keluar harus sedang berada di lapangan.']);
            }
            if ($state['sent_off'][$relatedRosterId]) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pemain yang sudah kartu merah tidak dapat masuk kembali.']);
            }
            if ($state['on_pitch'][$relatedRosterId]) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pemain masuk sudah berada di lapangan.']);
            }

            $allowReentry = (bool) ($match->ruleSet?->sport_config['allow_reentry'] ?? ($match->competition->sport->code === 'futsal'));
            if (! $allowReentry && $state['subbed_out'][$relatedRosterId]) {
                throw ValidationException::withMessages(['related_roster_id' => 'Pemain yang sudah diganti tidak dapat masuk kembali sesuai regulasi kompetisi.']);
            }
        }
    }
}
