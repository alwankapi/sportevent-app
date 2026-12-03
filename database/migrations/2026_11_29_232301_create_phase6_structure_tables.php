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
        Schema::create('competition_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('stage_type', 30)->index();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index(['competition_id', 'sort_order'], 'stage_comp_order_index');
            $table->unique(['id', 'competition_id'], 'stage_id_comp_unique');
        });

        Schema::create('competition_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('competition_stages')->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->foreign(['stage_id', 'competition_id'], 'group_stage_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('competition_stages')
                ->restrictOnDelete();
            $table->unique(['stage_id', 'name'], 'group_stage_name_unique');
            $table->index(['competition_id', 'stage_id'], 'group_comp_stage_index');
            $table->unique(['id', 'competition_id'], 'group_id_comp_unique');
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('address', 500)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('timezone', 64)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->index(['event_id', 'status'], 'venue_event_status_index');
            $table->unique(['id', 'event_id'], 'venue_id_event_unique');
        });

        Schema::create('competition_venues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('venue_id')->constrained()->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['competition_id', 'venue_id'], 'comp_venue_unique');
            $table->index('venue_id', 'comp_venue_venue_index');
            $table->unique(['id', 'competition_id'], 'comp_venue_id_comp_unique');
        });

        Schema::create('group_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->restrictOnDelete();
            $table->foreignId('competition_group_id')->constrained('competition_groups')->restrictOnDelete();
            $table->foreignId('team_competition_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('seed_number')->nullable();
            $table->timestamps();

            $table->foreign(['competition_group_id', 'competition_id'], 'group_team_group_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('competition_groups')
                ->restrictOnDelete();
            $table->foreign(['team_competition_id', 'competition_id'], 'group_team_team_comp_fk')
                ->references(['id', 'competition_id'])
                ->on('team_competitions')
                ->restrictOnDelete();
            $table->unique(['competition_group_id', 'team_competition_id'], 'group_team_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_teams');
        Schema::dropIfExists('competition_venues');
        Schema::dropIfExists('venues');
        Schema::dropIfExists('competition_groups');
        Schema::dropIfExists('competition_stages');
    }
};
