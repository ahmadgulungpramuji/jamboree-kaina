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
        Schema::create('discount_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('min_teams')->default(2);
            $table->string('applies_to')->default('second_team_onward'); // second_team_onward, all
            $table->string('type')->default('percent'); // percent, fixed
            $table->unsignedBigInteger('value')->default(15); // e.g. 15 for 15% or 200000 for Rp 200.000
            $table->integer('priority')->default(0);
            $table->boolean('stackable')->default(false);
            $table->string('status')->default('draft'); // draft, active
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['tournament_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discount_rules');
    }
};
