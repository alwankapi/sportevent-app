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
        Schema::create('match_lineups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('team_competition_id')->constrained('team_competitions')->restrictOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'team_competition_id'], 'lineup_match_team_unique');
            $table->unique(['id', 'team_competition_id'], 'lineup_id_team_unique');
            $table->index(['match_id', 'status'], 'lineup_match_status_index');
        });

        Schema::create('match_lineup_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_lineup_id')->constrained('match_lineups')->cascadeOnDelete();
            $table->foreignId('team_competition_id')->constrained('team_competitions')->restrictOnDelete();
            $table->foreignId('competition_roster_id')->constrained('competition_rosters')->restrictOnDelete();
            $table->string('full_name_snapshot', 160);
            $table->string('jersey_number_snapshot', 10);
            $table->string('position_snapshot', 60);
            $table->string('lineup_role', 30)->default('player');
            $table->boolean('is_starter')->default(true);
            $table->unsignedSmallInteger('sequence_number')->nullable();
            $table->timestamps();

            $table->foreign(['match_lineup_id', 'team_competition_id'], 'lineup_player_team_fk')
                ->references(['id', 'team_competition_id'])
                ->on('match_lineups')
                ->restrictOnDelete();
            $table->unique(['match_lineup_id', 'competition_roster_id'], 'lineup_roster_unique');
            $table->index(['match_lineup_id', 'is_starter'], 'lineup_starter_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_lineup_players');
        Schema::dropIfExists('match_lineups');
    }
};
