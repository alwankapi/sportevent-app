<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompetitionRuleSetController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);

        $competition->load(['event', 'sport', 'activeRuleSet', 'stages', 'groups']);
        $ruleSets = $competition->ruleSets()
            ->withCount('matches')
            ->orderByDesc('version')
            ->get();

        $isVolleyball = $this->isVolleyball($competition);
        $activeRuleSet = $competition->activeRuleSet
            ?? $ruleSets->firstWhere('status', 'active')
            ?? $ruleSets->first();

        return view('admin.competitions.rules', [
            'title' => 'Regulasi Pertandingan · '.$competition->name,
            'hasStandings' => $competition->hasStandingsPhase(),
            'hasKnockout' => $competition->hasKnockoutPhase(),
            'competition' => $competition,
            'isVolleyball' => $isVolleyball,
            'activeRuleSet' => $activeRuleSet,
            'ruleSets' => $ruleSets,
            'canManage' => $this->canManage($request, $competition),
        ]);
    }

    public function store(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeUpdate($request, $competition);
        $competition->loadMissing(['sport', 'stages', 'groups']);

        $payload = $this->isVolleyball($competition)
            ? $this->validateVolleyballRuleSet($request, $competition)
            : $this->validateGoalBasedRuleSet($request, $competition);

        DB::transaction(function () use ($request, $competition, $payload): void {
            $lockedCompetition = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();

            $nextVersion = ((int) CompetitionRuleSet::where('competition_id', $lockedCompetition->id)
                ->lockForUpdate()
                ->max('version')) + 1;

            CompetitionRuleSet::where('competition_id', $lockedCompetition->id)
                ->where('status', 'active')
                ->update(['status' => 'superseded']);

            $ruleSet = CompetitionRuleSet::create($payload + [
                'competition_id' => $lockedCompetition->id,
                'version' => $nextVersion,
                'status' => 'active',
                'created_by' => $request->user()->id,
            ]);

            $lockedCompetition->forceFill(['active_rule_set_id' => $ruleSet->id])->save();

            $this->audit($request, $lockedCompetition, 'competition.ruleset.created', $ruleSet->id, [
                'version' => $ruleSet->version,
                'status' => $ruleSet->status,
            ]);
        });

        return to_route('internal.competitions.rules.index', $competition)
            ->with('status', 'Versi aturan baru berhasil disimpan dan diaktifkan.');
    }

    public function activate(Request $request, Competition $competition, CompetitionRuleSet $ruleSet): RedirectResponse
    {
        abort_unless($ruleSet->competition_id === $competition->id, 404);
        $this->authorizeUpdate($request, $competition);

        DB::transaction(function () use ($request, $competition, $ruleSet): void {
            $lockedCompetition = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();
            $lockedRuleSet = CompetitionRuleSet::whereKey($ruleSet->id)
                ->where('competition_id', $lockedCompetition->id)
                ->lockForUpdate()
                ->firstOrFail();

            CompetitionRuleSet::where('competition_id', $lockedCompetition->id)
                ->where('status', 'active')
                ->whereKeyNot($lockedRuleSet->id)
                ->update(['status' => 'superseded']);

            $lockedRuleSet->update(['status' => 'active']);
            $lockedCompetition->forceFill(['active_rule_set_id' => $lockedRuleSet->id])->save();

            $this->audit($request, $lockedCompetition, 'competition.ruleset.activated', $lockedRuleSet->id, [
                'version' => $lockedRuleSet->version,
            ]);
        });

        return to_route('internal.competitions.rules.index', $competition)
            ->with('status', 'Aturan versi '.$ruleSet->version.' telah diaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGoalBasedRuleSet(Request $request, Competition $competition): array
    {
        $hasKnockout = $competition->hasKnockoutPhase();
        $extraTime = $hasKnockout && $request->boolean('extra_time_enabled');
        $rules = [
            'periods' => ['required', 'integer', $extraTime ? 'between:1,4' : 'between:1,6'],
            'period_minutes' => ['required', 'integer', 'between:5,90'],
            'allow_reentry' => ['nullable', 'boolean'],
        ];
        if ($hasKnockout) {
            $rules['extra_time_enabled'] = ['sometimes', 'boolean'];
            if ($extraTime) {
                $rules['extra_time_minutes'] = ['required', 'integer', 'between:1,30'];
            }
        }
        if ($competition->hasStandingsPhase()) {
            $rules += [
                'points_for_win' => ['required', 'integer', 'between:0,20'],
                'points_for_draw' => ['required', 'integer', 'between:0,20'],
                'points_for_loss' => ['required', 'integer', 'between:0,20'],
                'tiebreaker_preset' => ['required', Rule::in(['points_gd_gf', 'points_gf_gd', 'points_won_gd_gf'])],
            ];
        }

        $data = $request->validate($rules, [
            'periods.between' => 'Jumlah babak normal harus antara 1 dan :max.',
            'extra_time_enabled.boolean' => 'Pilih cara menentukan pemenang.',
            'extra_time_minutes.required' => 'Isi durasi setiap babak tambahan.',
            'extra_time_minutes.integer' => 'Durasi babak tambahan harus berupa bilangan bulat.',
            'extra_time_minutes.between' => 'Durasi babak tambahan harus antara 1 dan 30 menit.',
        ]);
        $config = [
            'periods' => (int) $data['periods'],
            'period_minutes' => (int) $data['period_minutes'],
            'allow_reentry' => (bool) ($data['allow_reentry'] ?? ($competition->sport->code === 'futsal')),
            'extra_time_enabled' => $extraTime,
            'penalty_shootout_enabled' => $hasKnockout,
        ];
        if ($extraTime) {
            $config['extra_time_minutes'] = (int) $data['extra_time_minutes'];
        }
        if (! isset($data['tiebreaker_preset'])) {
            return ['sport_config' => $config];
        }

        return [
            'sport_config' => $config,
            'points_for_win' => (int) $data['points_for_win'],
            'points_for_draw' => (int) $data['points_for_draw'],
            'points_for_loss' => (int) $data['points_for_loss'],
            'tiebreaker_order' => match ($data['tiebreaker_preset']) {
                'points_gf_gd' => ['points', 'goals_for', 'goal_difference'],
                'points_won_gd_gf' => ['points', 'won', 'goal_difference', 'goals_for'],
                default => ['points', 'goal_difference', 'goals_for'],
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVolleyballRuleSet(Request $request, Competition $competition): array
    {
        $rules = [
            'best_of' => ['required', 'integer', Rule::in([3, 5])],
            'points_per_set' => ['required', 'integer', 'between:1,99'],
            'deciding_set_points' => ['required', 'integer', 'between:1,99'],
            'minimum_point_difference' => ['required', 'integer', 'between:1,10'],
        ];
        if ($competition->hasStandingsPhase()) {
            $rules += [
                'points_for_win_straight' => ['required', 'integer', 'between:0,20'],
                'points_for_loss_straight' => ['required', 'integer', 'between:0,20'],
                'points_for_win_decider' => ['required', 'integer', 'between:0,20'],
                'points_for_loss_decider' => ['required', 'integer', 'between:0,20'],
                'tiebreaker_preset' => ['required', Rule::in(['points_won_set_point', 'points_set_point_won', 'won_points_set_point'])],
            ];
        }
        $data = $request->validate($rules);
        if (! isset($data['tiebreaker_preset'])) {
            return ['sport_config' => array_map('intval', $data), 'points_for_draw' => 0];
        }

        $tiebreakers = match ($data['tiebreaker_preset']) {
            'points_set_point_won' => ['points', 'set_ratio', 'point_ratio', 'won'],
            'won_points_set_point' => ['won', 'points', 'set_ratio', 'point_ratio'],
            default => ['points', 'won', 'set_ratio', 'point_ratio'],
        };

        return [
            'points_for_win' => (int) $data['points_for_win_straight'],
            'points_for_draw' => 0,
            'points_for_loss' => (int) $data['points_for_loss_straight'],
            'tiebreaker_order' => $tiebreakers,
            'sport_config' => array_map('intval', array_diff_key($data, ['tiebreaker_preset' => true])),
        ];
    }

    private function isVolleyball(Competition $competition): bool
    {
        $competition->loadMissing('sport');

        return $competition->sport?->code === 'volleyball'
            || $competition->sport?->scoring_model === 'set_based';
    }

    private function canManage(Request $request, Competition $competition): bool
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
        abort_unless($this->canManage($request, $competition), 403);
    }

    /**
     * @param  array<string, mixed>  $after
     */
    private function audit(Request $request, Competition $competition, string $action, int $ruleSetId, array $after): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $competition->event_id,
            'action' => $action,
            'subject_type' => 'competition_rule_set',
            'subject_id' => $ruleSetId,
            'before_data' => null,
            'after_data' => json_encode(['competition_id' => $competition->id] + $after, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }
}
