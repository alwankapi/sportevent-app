<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('competition_rosters', function (Blueprint $table): void {
            $table->text('nik')->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->string('ktp_path', 500)->nullable();
        });

        if (Schema::hasTable('submission_players')) {
            DB::table('submission_players')
                ->whereNotNull('approved_competition_roster_id')
                ->where(function ($query): void {
                    $query->whereNotNull('nik')
                        ->orWhereNotNull('photo_path')
                        ->orWhereNotNull('ktp_path');
                })
                ->select(['approved_competition_roster_id', 'nik', 'photo_path', 'ktp_path'])
                ->orderBy('id')
                ->each(function (object $row): void {
                    DB::table('competition_rosters')
                        ->where('id', $row->approved_competition_roster_id)
                        ->update([
                            'nik' => $row->nik,
                            'photo_path' => $row->photo_path,
                            'ktp_path' => $row->ktp_path,
                        ]);
                });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('competition_rosters', function (Blueprint $table): void {
            $table->dropColumn(['nik', 'photo_path', 'ktp_path']);
        });
    }
};
