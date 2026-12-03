<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->foreignId('source_home_match_id')->nullable()->after('group_id')
                ->constrained('matches')->nullOnDelete();
            $table->foreignId('source_away_match_id')->nullable()->after('source_home_match_id')
                ->constrained('matches')->nullOnDelete();
            $table->unsignedTinyInteger('bracket_round')->nullable()->after('match_number');
            $table->unsignedSmallInteger('bracket_position')->nullable()->after('bracket_round');

            $table->index(['competition_id', 'bracket_round', 'bracket_position'], 'match_bracket_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropForeign(['source_home_match_id']);
            $table->dropForeign(['source_away_match_id']);
            $table->dropIndex('match_bracket_index');
            $table->dropColumn(['source_home_match_id', 'source_away_match_id', 'bracket_round', 'bracket_position']);
        });
    }
};
