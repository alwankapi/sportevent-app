<?php

namespace App\Models;

use Database\Factories\MatchSummaryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'version', 'status', 'snapshot', 'finalized_by', 'finalized_at'])]
class MatchSummary extends Model
{
    /** @use HasFactory<MatchSummaryFactory> */
    use HasFactory;

    protected $attributes = ['version' => 1, 'status' => 'draft'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'snapshot' => 'array', 'finalized_at' => 'datetime'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
