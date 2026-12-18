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
            $table->string('weather', 60)->nullable()->after('match_number');
            $table->decimal('temperature_c', 5, 2)->nullable()->after('weather');
            $table->unsignedInteger('attendance')->nullable()->after('temperature_c');
        });

        Schema::create('match_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->unsignedTinyInteger('period_number');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'period_number'], 'match_period_unique');
            $table->index(['match_id', 'started_at'], 'match_period_timeline_index');
        });

        Schema::create('match_team_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('team_competition_id')->constrained('team_competitions')->restrictOnDelete();
            $table->string('shirt_color', 60)->nullable();
            $table->string('shorts_color', 60)->nullable();
            $table->string('socks_color', 60)->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'team_competition_id'], 'match_team_detail_unique');
        });

        Schema::create('match_team_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->foreignId('team_competition_id')->constrained('team_competitions')->restrictOnDelete();
            $table->string('role', 80);
            $table->string('name', 160);
            $table->timestamps();

            $table->index(['match_id', 'team_competition_id'], 'match_team_staff_match_team_index');
        });

        Schema::create('match_officials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->string('role', 80);
            $table->string('name', 160);
            $table->string('organization', 160)->nullable();
            $table->timestamps();

            $table->index('match_id', 'match_officials_match_index');
        });

        Schema::table('match_lineup_players', function (Blueprint $table) {
            $table->boolean('is_captain')->default(false)->after('is_starter');
        });

        Schema::table('match_events', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->unique()->after('id');
            $table->unsignedTinyInteger('stoppage_minute')->nullable()->after('clock_minute');
            $table->dateTime('voided_at')->nullable()->after('event_data');
            $table->text('void_reason')->nullable()->after('voided_at');
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete()->after('void_reason');

            $table->index(['match_id', 'voided_at'], 'match_event_voided_index');
        });

        Schema::create('match_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('matches')->restrictOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft')->index();
            $table->json('snapshot');
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->timestamps();

            $table->unique(['match_id', 'version'], 'match_summary_match_version_unique');
            $table->index(['match_id', 'status', 'finalized_at'], 'match_summary_match_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_summaries');

        Schema::table('match_events', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropIndex('match_event_voided_index');
            $table->dropUnique(['client_uuid']);
            $table->dropColumn(['client_uuid', 'stoppage_minute', 'voided_at', 'void_reason', 'voided_by']);
        });

        Schema::table('match_lineup_players', function (Blueprint $table) {
            $table->dropColumn('is_captain');
        });

        Schema::dropIfExists('match_officials');
        Schema::dropIfExists('match_team_staff');
        Schema::dropIfExists('match_team_details');
        Schema::dropIfExists('match_periods');

        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['weather', 'temperature_c', 'attendance']);
        });
    }
};
