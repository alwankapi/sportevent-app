<?php

namespace App\Http\Requests;

use App\Support\CoreAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CoreMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return CoreAccess::allows($this->user(), $this->route('resource'), $this->isMethod('POST') ? 'create' : 'update', $this->route('record') ? (int) $this->route('record') : null);
    }

    public function rules(): array
    {
        $resource = $this->route('resource');
        $model = $this->route('record') ? CoreAccess::query($this->user(), $resource, 'update')->findOrFail($this->route('record')) : null;
        $slug = ['required', 'string', 'max:191', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($resource, 'slug')->ignore($model)];
        $status = ['required', Rule::in($model ? ['active', 'inactive', 'archived'] : ['active', 'inactive'])];

        return match ($resource) {
            'sports' => [
                'code' => ['required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('sports', 'code')->ignore($model)],
                'name' => ['required', 'string', 'max:100'], 'scoring_model' => ['required', Rule::in(['goal_based', 'set_based'])],
                'description' => ['nullable', 'string', 'max:10000'], 'is_active' => ['required', 'boolean'],
            ],
            'events' => [
                'name' => ['required', 'string', 'max:180'], 'slug' => $slug,
                'description' => ['nullable', 'string', 'max:10000'], 'organizer_name' => ['nullable', 'string', 'max:180'],
                'location' => ['nullable', 'string', 'max:255'], 'timezone' => ['required', 'timezone:all', 'max:64'],
                'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
                'contact_name' => ['nullable', 'string', 'max:150'], 'contact_email' => ['nullable', 'email', 'max:191'],
                'contact_phone' => ['nullable', 'string', 'max:30'], 'website_url' => ['nullable', 'url:http,https', 'max:500'],
                'status' => ['required', Rule::in($model ? ['draft', 'published', 'ongoing', 'completed', 'archived'] : ['draft', 'published'])],
                'poster' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
                'remove_poster' => ['nullable', 'boolean'],
            ],
            'teams' => [
                'name' => ['required', 'string', 'max:180'], 'slug' => $slug, 'short_name' => ['nullable', 'string', 'max:40'],
                'organization_name' => ['nullable', 'string', 'max:180'], 'city' => ['nullable', 'string', 'max:120'],
                'founded_year' => ['nullable', 'integer', 'between:1901,'.date('Y')], 'manager_name' => ['nullable', 'string', 'max:150'],
                'contact_email' => ['nullable', 'email', 'max:191'], 'contact_phone' => ['nullable', 'string', 'max:30'], 'status' => $status,
            ],
            'players' => [
                'full_name' => ['required', 'string', 'max:160'], 'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
                'nationality' => ['nullable', 'string', 'max:100'], 'external_reference' => ['nullable', 'string', 'max:100'], 'status' => $status,
            ],
        };
    }
}
