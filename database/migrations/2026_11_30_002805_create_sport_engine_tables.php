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
        Schema::create('match_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->unsignedTinyInteger('set_number');
            $table->unsignedSmallInteger('home_points')->default(0);
            $table->unsignedSmallInteger('away_points')->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('winner_team_competition_id')->nullable()->constrained('team_competitions')->restrictOnDelete();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'set_number'], 'match_set_number_unique');
            $table->index(['match_id', 'status'], 'match_set_status_index');
        });

        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->foreignId('competition_roster_id')->nullable()->constrained('competition_rosters')->restrictOnDelete();
            $table->foreignId('related_roster_id')->nullable()->constrained('competition_rosters')->restrictOnDelete();
            $table->foreignId('team_competition_id')->nullable()->constrained('team_competitions')->restrictOnDelete();
            $table->string('event_type', 40)->index();
            $table->unsignedTinyInteger('period_number')->nullable();
            $table->unsignedSmallInteger('clock_minute')->nullable();
            $table->dateTime('occurred_at');
            $table->json('event_data')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['match_id', 'occurred_at'], 'match_event_timeline_index');
            $table->index(['competition_roster_id', 'event_type'], 'match_event_roster_index');
            $table->index(['team_competition_id', 'event_type'], 'match_event_team_index');
        });

        Schema::create('match_result_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('previous_result');
            $table->json('new_result');
            $table->text('reason');
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->index(['match_id', 'occurred_at'], 'result_revision_timeline_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_result_revisions');
        Schema::dropIfExists('match_events');
        Schema::dropIfExists('match_sets');
    }
};
