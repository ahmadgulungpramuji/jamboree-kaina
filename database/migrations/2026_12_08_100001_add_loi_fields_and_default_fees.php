<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->text('address')->nullable()->after('name');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('principal_name')->nullable()->after('manager_email');
            $table->string('principal_nip')->nullable()->after('principal_name');
            $table->unsignedSmallInteger('estimated_players_sd')->nullable()->after('principal_nip');
            $table->unsignedSmallInteger('estimated_players_smp')->nullable()->after('estimated_players_sd');
            $table->unsignedSmallInteger('estimated_players_sma')->nullable()->after('estimated_players_smp');
            $table->unsignedSmallInteger('total_delegation')->nullable()->after('estimated_players_sma');
        });

        // Default registration fee Rp 500.000 for categories still set to 0 (admin remains able to edit anytime)
        DB::table('categories')->where('fee', 0)->update(['fee' => 500000]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('address');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn([
                'principal_name',
                'principal_nip',
                'estimated_players_sd',
                'estimated_players_smp',
                'estimated_players_sma',
                'total_delegation',
            ]);
        });
    }
};
