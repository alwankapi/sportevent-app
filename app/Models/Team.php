<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'short_name', 'organization_name', 'city', 'founded_year',
    'logo_path', 'manager_name', 'contact_email', 'contact_phone', 'status',
])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'founded_year' => 'integer',
        ];
    }

    public function teamCompetitions(): HasMany
    {
        return $this->hasMany(TeamCompetition::class);
    }
}
