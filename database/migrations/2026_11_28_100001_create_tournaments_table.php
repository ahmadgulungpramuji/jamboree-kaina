<?php

declare(strict_types=1);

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
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('edition_year')->default(2027);
            $table->string('venue')->default('GOR Darma Ayu, Kabupaten Indramayu');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('registration_mode')->default('hybrid'); // open, invite_only, hybrid
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->dateTime('loi_deadline')->nullable();
            $table->dateTime('roster_deadline')->nullable();
            $table->dateTime('technical_meeting_at')->nullable();
            $table->string('status')->default('draft'); // draft, published, ongoing, completed, archived
            $table->softDeletes();
            $table->timestamps();

            $table->index('status');
            $table->index('registration_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tournaments');
    }
};
