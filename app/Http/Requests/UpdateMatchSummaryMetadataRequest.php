<?php

namespace App\Http\Requests;

use App\Models\MatchGame;
use App\Support\CompetitionAccess;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMatchSummaryMetadataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $match = $this->route('match');

        if ($user === null || ! $match instanceof MatchGame) {
            return false;
        }

        $match->loadMissing('competition');
        $eventId = $match->competition->event_id;

        if ($match->summaries()->where('status', 'final')->exists()) {
            return CompetitionAccess::allowsEventPermission($user, $eventId, 'match_summaries.finalize');
        }

        return CompetitionAccess::allowsEventPermission($user, $eventId, 'events.update')
            || CompetitionAccess::allowsEventPermission($user, $eventId, 'match_summaries.finalize');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var MatchGame $match */
        $match = $this->route('match');
        $allowedTeamIds = array_values(array_filter([
            $match->home_team_competition_id,
            $match->away_team_competition_id,
        ], static fn (?int $id): bool => $id !== null));

        return [
            'match_number' => ['nullable', 'string', 'max:40'],
            'weather' => ['nullable', 'string', 'max:60'],
            'temperature_c' => ['nullable', 'numeric', 'between:-50,80'],
            'attendance' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'team_details' => ['sometimes', 'array', 'max:2'],
            'team_details.*.team_competition_id' => ['required', 'integer', 'distinct', Rule::in($allowedTeamIds)],
            'team_details.*.shirt_color' => ['nullable', 'string', 'max:60'],
            'team_details.*.shorts_color' => ['nullable', 'string', 'max:60'],
            'team_details.*.socks_color' => ['nullable', 'string', 'max:60'],
            'team_staff' => ['sometimes', 'array', 'max:20'],
            'team_staff.*.team_competition_id' => ['required', 'integer', Rule::in($allowedTeamIds)],
            'team_staff.*.role' => ['nullable', 'string', 'max:80'],
            'team_staff.*.name' => ['nullable', 'string', 'max:160'],
            'officials' => ['sometimes', 'array', 'max:20'],
            'officials.*.role' => ['nullable', 'string', 'max:80'],
            'officials.*.name' => ['nullable', 'string', 'max:160'],
            'officials.*.organization' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('team_staff', []) as $index => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $role = trim((string) ($row['role'] ?? ''));
                    $name = trim((string) ($row['name'] ?? ''));

                    if ($name !== '' && $role === '') {
                        $validator->errors()->add("team_staff.{$index}.role", 'Jabatan staf tim wajib diisi jika nama staf diisi.');
                    }
                }

                foreach ((array) $this->input('officials', []) as $index => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $role = trim((string) ($row['role'] ?? ''));
                    $name = trim((string) ($row['name'] ?? ''));
                    $organization = trim((string) ($row['organization'] ?? ''));

                    if (($name !== '' || $organization !== '') && $role === '') {
                        $validator->errors()->add("officials.{$index}.role", 'Tugas/jabatan perangkat pertandingan wajib diisi.');
                    }

                    if ($organization !== '' && $name === '') {
                        $validator->errors()->add("officials.{$index}.name", 'Nama perangkat pertandingan wajib diisi jika asal organisasi diisi.');
                    }
                }
            },
        ];
    }
}
