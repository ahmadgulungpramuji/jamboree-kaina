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
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('level_flags')->nullable(); // ['sd', 'smp', 'sma']
            $table->string('city');
            $table->string('regency')->nullable();
            $table->string('province')->default('Jawa Barat');
            $table->string('region_group'); // Jawa Barat, Wilayah III Cirebon, Purwakarta, DI Yogyakarta, Malang Raya, etc.
            $table->text('achievement_notes')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['name', 'city']);
            $table->index('region_group');
            $table->index('city');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
