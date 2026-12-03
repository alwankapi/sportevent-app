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
        Schema::create('competition_rule_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('points_for_win')->default(3);
            $table->unsignedSmallInteger('points_for_draw')->default(1);
            $table->unsignedSmallInteger('points_for_loss')->default(0);
            $table->json('tiebreaker_order')->nullable();
            $table->json('sport_config')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['competition_id', 'version'], 'rule_comp_version_unique');
            $table->index(['competition_id', 'status'], 'rule_comp_status_index');
            $table->unique(['id', 'competition_id'], 'rule_id_comp_unique');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->foreignId('active_rule_set_id')->nullable()->after('registration_closes_at');
            $table->foreign('active_rule_set_id', 'competition_active_rule_fk')
                ->references('id')
                ->on('competition_rule_sets')
                ->nullOnDelete();
        });

        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('competition_stages')->restrictOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('competition_groups')->restrictOnDelete();
            $table->foreignId('rule_set_id')->constrained('competition_rule_sets')->restrictOnDelete();
            $table->foreignId('home_team_competition_id')->nullable()->constrained('team_competitions')->restrictOnDelete();
            $table->foreignId('away_team_competition_id')->nullable()->constrained('team_competitions')->restrictOnDelete();
            $table->foreignId('competition_venue_id')->nullable()->constrained('competition_venues')->restrictOnDelete();
            $table->foreignId('winner_team_competition_id')->nullable()->constrained('team_competitions')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('round_name', 80)->nullable();
            $table->string('match_number', 40)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('scheduled')->index();
            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();
            $table->boolean('is_result_confirmed')->default(false)->index();
            $table->dateTime('result_confirmed_at')->nullable();
            $table->timestamps();

            $table->foreign(['stage_id', 'competition_id'], 'match_stage_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('competition_stages')
                ->restrictOnDelete();
            $table->foreign(['group_id', 'competition_id'], 'match_group_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('competition_groups')
                ->restrictOnDelete();
            $table->foreign(['rule_set_id', 'competition_id'], 'match_rule_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('competition_rule_sets')
                ->restrictOnDelete();
            $table->foreign(['home_team_competition_id', 'competition_id'], 'match_home_team_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('team_competitions')
                ->restrictOnDelete();
            $table->foreign(['away_team_competition_id', 'competition_id'], 'match_away_team_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('team_competitions')
                ->restrictOnDelete();
            $table->index(['competition_id', 'starts_at', 'status'], 'match_comp_schedule_index');
            $table->index(['home_team_competition_id', 'starts_at'], 'match_home_schedule_index');
            $table->index(['away_team_competition_id', 'starts_at'], 'match_away_schedule_index');
            $table->index(['competition_venue_id', 'starts_at'], 'match_venue_schedule_index');
            $table->index(['stage_id', 'status'], 'match_stage_status_index');
            $table->unique(['id', 'competition_id'], 'match_id_comp_unique');
        });

        Schema::create('match_user_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['match_id', 'user_id', 'role_id'], 'match_user_role_unique');
            $table->index(['user_id', 'status'], 'match_assignment_user_index');
            $table->index(['match_id', 'status'], 'match_assignment_match_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_user_assignments');
        Schema::dropIfExists('matches');
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropForeign('competition_active_rule_fk');
            $table->dropColumn('active_rule_set_id');
        });
        Schema::dropIfExists('competition_rule_sets');
    }
};
