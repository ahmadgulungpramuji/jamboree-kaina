<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->string('npsn', 20)->nullable()->after('name')->index();
            $table->string('province_code', 10)->nullable()->after('province');
            $table->string('regency_code', 10)->nullable()->after('regency');
            $table->string('district_code', 16)->nullable()->after('regency_code');
            $table->string('district', 120)->nullable()->after('district_code');
            $table->string('village_code', 20)->nullable()->after('district');
            $table->string('village', 120)->nullable()->after('village_code');
            $table->string('postal_code', 10)->nullable()->after('village');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->dropIndex(['npsn']);
            $table->dropColumn([
                'npsn',
                'province_code',
                'regency_code',
                'district_code',
                'district',
                'village_code',
                'village',
                'postal_code',
            ]);
        });
    }
};
