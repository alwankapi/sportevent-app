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
        Schema::table('submission_players', function (Blueprint $table): void {
            $table->text('nik')->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->string('ktp_path', 500)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_players', function (Blueprint $table): void {
            $table->dropColumn(['nik', 'photo_path', 'ktp_path']);
        });
    }
};
