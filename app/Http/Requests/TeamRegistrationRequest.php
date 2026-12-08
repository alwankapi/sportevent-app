<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TeamRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $players = $this->input('players', []);
        if (is_array($players)) {
            foreach ($players as &$player) {
                if (is_array($player) && isset($player['jersey_number'])) {
                    $player['jersey_number'] = strtoupper(trim((string) $player['jersey_number']));
                }
            }
            unset($player);
            $this->merge(['players' => $players]);
        }
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid', 'max:36'],
            'team_name' => ['required', 'string', 'max:160'],
            'team_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'organization_name' => ['nullable', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'regex:/^[+]?[0-9 ()-]{8,30}$/', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'privacy_notice_version' => ['required', 'string', 'max:40'],
            'privacy_accepted' => ['required', 'accepted'],
            'players' => ['required', 'array', 'min:1', 'max:50'],
            'players.*.nik' => ['required', 'string', 'regex:/^[0-9]{16}$/', 'distinct'],
            'players.*.photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'players.*.ktp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'players.*.full_name' => ['required', 'string', 'max:160'],
            'players.*.jersey_number' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/', 'distinct'],
            'players.*.position' => ['required', 'string', 'max:60'],
            'players.*.is_starter' => ['sometimes', 'boolean'],
        ];
    }
}
