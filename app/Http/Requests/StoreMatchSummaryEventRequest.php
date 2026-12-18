<?php

namespace App\Http\Requests;

use App\Models\MatchGame;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMatchSummaryEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $match = $this->route('match');

        if ($user === null || ! $match instanceof MatchGame) {
            return false;
        }

        $match->loadMissing('competition');

        if (AdminEventContext::allowsMatchPermission($user, $match, 'matches.score.update')) {
            return true;
        }

        return $match->is_result_confirmed
            && CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, 'match_summaries.finalize');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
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
        ];
    }
}
