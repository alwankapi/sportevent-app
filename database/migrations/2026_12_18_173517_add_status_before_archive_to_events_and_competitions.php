<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['events', 'competitions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('status_before_archive', 30)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['events', 'competitions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('status_before_archive');
            });
        }
    }
};
