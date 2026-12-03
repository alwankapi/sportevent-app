<?php

namespace App\Models;

use Database\Factories\CompetitionGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['competition_id', 'stage_id', 'name', 'sort_order'])]
class CompetitionGroup extends Model
{
    /** @use HasFactory<CompetitionGroupFactory> */
    use HasFactory;

    protected $attributes = ['sort_order' => 1];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CompetitionStage::class, 'stage_id');
    }

    public function teamPlacements(): HasMany
    {
        return $this->hasMany(GroupTeam::class, 'competition_group_id');
    }
}
