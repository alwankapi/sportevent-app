<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SlugGenerator
{
    /**
     * Resolve a unique URL-safe slug from an explicit value or fall back to the record name.
     */
    public static function unique(
        string $table,
        string $name,
        ?string $requestedSlug = null,
        ?int $ignoreId = null,
        int $maxLength = 191,
        string $fallback = 'item',
    ): string {
        $trimmed = trim((string) $requestedSlug);
        if ($trimmed !== '') {
            return $trimmed;
        }

        $base = Str::slug($name);
        if ($base === '') {
            $base = $fallback;
        }

        $base = rtrim(substr($base, 0, $maxLength), '-');
        if ($base === '') {
            $base = $fallback;
        }

        $candidate = $base;
        $counter = 2;

        while (self::exists($table, $candidate, $ignoreId)) {
            $suffix = '-'.$counter;
            $prefixLength = max(1, $maxLength - strlen($suffix));
            $prefix = rtrim(substr($base, 0, $prefixLength), '-');
            $candidate = ($prefix !== '' ? $prefix : $fallback).$suffix;
            $counter++;
        }

        return $candidate;
    }

    private static function exists(string $table, string $slug, ?int $ignoreId): bool
    {
        return DB::table($table)
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }
}
