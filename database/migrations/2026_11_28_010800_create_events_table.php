<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('slug', 191)->unique();
            $table->text('description')->nullable();
            $table->string('organizer_name', 180)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->date('starts_on');
            $table->date('ends_on');
            // ponytail: date ordering validated at request boundary; MySQL CHECK upgrade requires MySQL integration gate.
            $table->string('logo_path', 500)->nullable();
            $table->string('poster_path', 500)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_on']);
            $table->index('ends_on');
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
