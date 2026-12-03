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
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('sport_id')->constrained()->restrictOnDelete();
            $table->string('name', 180);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('format', 40)->default('group_stage')->index();
            $table->string('status', 30)->default('draft')->index();
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'slug'], 'competition_event_slug_unique');
            $table->index(['event_id', 'status'], 'competition_event_status_index');
            $table->index(['sport_id', 'status'], 'competition_sport_status_index');
        });

        Schema::create('team_competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('registration_code', 60)->nullable();
            $table->string('status', 20)->default('approved')->index();
            $table->unsignedSmallInteger('seed_number')->nullable();
            $table->dateTime('registered_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['competition_id', 'team_id'], 'team_comp_team_unique');
            $table->unique(['competition_id', 'registration_code'], 'team_comp_code_unique');
            $table->index(['competition_id', 'status'], 'team_comp_status_index');
            $table->index(['team_id', 'status'], 'team_comp_team_status_index');
            $table->unique(['id', 'competition_id'], 'team_comp_id_comp_unique');
        });

        Schema::create('competition_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('player_id')->constrained()->restrictOnDelete();
            $table->string('jersey_number', 10);
            $table->string('position', 60);
            $table->boolean('is_captain')->default(false);
            $table->string('status', 20)->default('pending')->index();
            $table->date('registered_on')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();

            $table->foreign(['team_competition_id', 'competition_id'], 'roster_team_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('team_competitions')
                ->restrictOnDelete();
            $table->unique(['competition_id', 'player_id'], 'roster_comp_player_unique');
            $table->unique(['team_competition_id', 'jersey_number'], 'roster_team_jersey_unique');
            $table->index(['player_id', 'status'], 'roster_player_status_index');
            $table->unique(['id', 'team_competition_id', 'competition_id'], 'roster_scope_unique');
        });

        Schema::create('team_registration_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->char('idempotency_key', 36)->unique('submission_idempotency_unique');
            $table->char('request_hash', 64);
            $table->string('team_name', 160);
            $table->string('organization_name', 180)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('contact_name', 150);
            $table->string('contact_phone', 30);
            $table->string('contact_email', 191)->nullable();
            $table->string('privacy_notice_version', 40);
            $table->dateTime('privacy_accepted_at');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_team_competition_id')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_reason')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();

            $table->foreign(['approved_team_competition_id', 'competition_id'], 'submission_team_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('team_competitions')
                ->restrictOnDelete();
            $table->unique('approved_team_competition_id', 'submission_approved_team_unique');
            $table->index(['competition_id', 'status', 'submitted_at'], 'submission_status_time_index');
        });

        Schema::create('submission_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_registration_submission_id')->constrained()->cascadeOnDelete();
            $table->string('full_name', 160);
            $table->string('jersey_number', 10);
            $table->string('position', 60);
            $table->foreignId('approved_competition_roster_id')->nullable()->constrained('competition_rosters')->nullOnDelete();
            $table->timestamps();

            $table->unique(['team_registration_submission_id', 'jersey_number'], 'submission_player_jersey_unique');
            $table->unique(['team_registration_submission_id', 'approved_competition_roster_id'], 'submission_player_roster_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_players');
        Schema::dropIfExists('team_registration_submissions');
        Schema::dropIfExists('competition_rosters');
        Schema::dropIfExists('team_competitions');
        Schema::dropIfExists('competitions');
    }
};
