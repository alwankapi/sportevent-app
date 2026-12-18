<?php

namespace App\Http\Requests;

use App\Models\MatchGame;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMatchSubstitutionsRequest extends FormRequest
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
            'team_competition_id' => ['required', 'integer'],
            'period_number' => ['nullable', 'integer', 'between:1,6'],
            'clock_minute' => ['nullable', 'integer', 'between:0,999'],
            'stoppage_minute' => ['nullable', 'integer', 'between:0,99'],
            'is_halftime' => ['nullable', 'boolean'],
            'pairs' => ['required', 'array', 'min:1', 'max:15'],
            'pairs.*.client_uuid' => ['nullable', 'uuid', 'distinct'],
            'pairs.*.out_roster_id' => ['required', 'integer'],
            'pairs.*.in_roster_id' => ['required', 'integer'],
            'pairs.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
