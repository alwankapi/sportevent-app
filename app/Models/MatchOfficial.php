<?php

namespace App\Models;

use Database\Factories\MatchOfficialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'role', 'name', 'organization'])]
class MatchOfficial extends Model
{
    /** @use HasFactory<MatchOfficialFactory> */
    use HasFactory;

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }
}
