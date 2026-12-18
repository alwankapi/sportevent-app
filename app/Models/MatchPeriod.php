<?php

namespace App\Models;

use Database\Factories\MatchPeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'period_number', 'started_at', 'ended_at'])]
class MatchPeriod extends Model
{
    /** @use HasFactory<MatchPeriodFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['period_number' => 'integer', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }
}
