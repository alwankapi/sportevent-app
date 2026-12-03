<?php

namespace App\Models;

use Database\Factories\CompetitionRuleSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'competition_id', 'version', 'status', 'points_for_win', 'points_for_draw',
    'points_for_loss', 'tiebreaker_order', 'sport_config', 'created_by',
])]
class CompetitionRuleSet extends Model
{
    /** @use HasFactory<CompetitionRuleSetFactory> */
    use HasFactory;

    protected $attributes = [
        'version' => 1,
        'status' => 'draft',
        'points_for_win' => 3,
        'points_for_draw' => 1,
        'points_for_loss' => 0,
    ];

    protected function casts(): array
    {
        return [
            'tiebreaker_order' => 'array',
            'sport_config' => 'array',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(MatchGame::class, 'rule_set_id');
    }
}
