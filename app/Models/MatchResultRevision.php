<?php

namespace App\Models;

use Database\Factories\MatchResultRevisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'corrected_by', 'previous_result', 'new_result', 'reason', 'occurred_at'])]
class MatchResultRevision extends Model
{
    /** @use HasFactory<MatchResultRevisionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['previous_result' => 'array', 'new_result' => 'array', 'occurred_at' => 'datetime'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function correctedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
