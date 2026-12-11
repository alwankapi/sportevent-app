<?php

namespace App\Models;

use Database\Factories\CompetitionStageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['competition_id', 'name', 'stage_type', 'sort_order', 'status', 'qualification_config'])]
class CompetitionStage extends Model
{
    /** @use HasFactory<CompetitionStageFactory> */
    use HasFactory;

    protected $attributes = ['sort_order' => 1, 'status' => 'pending'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qualification_config' => 'array',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(CompetitionGroup::class, 'stage_id');
    }
}
