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
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('nisn');
            $table->string('birth_place');
            $table->date('birth_date');
            $table->string('grade');
            $table->unsignedSmallInteger('jersey_number');
            $table->string('position')->nullable(); // PG, SG, SF, PF, C
            $table->boolean('is_loan_player')->default(false);
            $table->string('verification_status')->default('pending'); // pending, approved, rejected
            $table->text('verification_note')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['team_id', 'jersey_number']);
            $table->index('nisn');
            $table->index(['team_id', 'verification_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
