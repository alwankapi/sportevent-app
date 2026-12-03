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
        Schema::table('team_registration_submissions', function (Blueprint $table): void {
            $table->string('reference_code', 16)->nullable()->unique('submission_reference_code_unique')->after('idempotency_key');
            $table->string('ip_hash', 64)->nullable()->after('privacy_accepted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('team_registration_submissions', function (Blueprint $table): void {
            $table->dropUnique('submission_reference_code_unique');
            $table->dropColumn(['reference_code', 'ip_hash']);
        });
    }
};
