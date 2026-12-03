<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160)->index();
            $table->string('slug', 191)->unique();
            $table->string('short_name', 40)->nullable();
            $table->string('organization_name', 180)->nullable();
            $table->string('city', 120)->nullable();
            $table->year('founded_year')->nullable();
            $table->string('logo_path', 500)->nullable();
            $table->string('manager_name', 150)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->index(['city', 'status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
