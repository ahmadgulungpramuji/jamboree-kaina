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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('level'); // sd, smp, sma
            $table->string('gender'); // putra, putri
            $table->unsignedBigInteger('fee')->default(0); // in IDR
            $table->unsignedInteger('quota')->default(16);
            $table->boolean('waitlist_enabled')->default(true);
            $table->string('waitlist_promotion')->default('manual'); // auto, manual
            $table->unsignedSmallInteger('min_players')->default(8);
            $table->unsignedSmallInteger('max_players')->default(12);
            $table->unsignedSmallInteger('max_officials')->default(3);
            $table->date('min_birth_date')->nullable();
            $table->date('max_birth_date')->nullable();
            $table->unsignedSmallInteger('max_teams_per_school')->default(1);
            $table->boolean('allow_loan_players')->default(false);
            $table->string('eligibility_strictness')->default('block'); // block, warn
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['tournament_id', 'level', 'gender']);
            $table->index(['tournament_id', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
