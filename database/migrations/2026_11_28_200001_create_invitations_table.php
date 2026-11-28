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
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('letter_number')->nullable();
            $table->string('status')->default('draft'); // draft, sent, opened, confirmed, declined, expired
            $table->boolean('is_seeded')->default(true);
            $table->string('suggested_pot')->nullable(); // pot_1, pot_2, pot_3
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('responded_at')->nullable();
            $table->string('token', 64)->unique();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['tournament_id', 'school_id']);
            $table->index(['tournament_id', 'status']);
            $table->index('token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
