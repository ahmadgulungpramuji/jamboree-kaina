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
        Schema::table('teams', function (Blueprint $table) {
            $table->index(['registration_id', 'category_id'], 'teams_registration_category_idx');
            $table->dropUnique(['registration_id', 'category_id']);
            $table->string('team_label', 50)->nullable()->after('category_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_teams_per_school')->default(2)->change();
        });

        DB::table('categories')
            ->where('max_teams_per_school', 1)
            ->update(['max_teams_per_school' => 2]);

        Schema::table('discount_rules', function (Blueprint $table) {
            $table->boolean('allow_same_category')->default(true)->after('applies_to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('discount_rules', function (Blueprint $table) {
            $table->dropColumn('allow_same_category');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_teams_per_school')->default(1)->change();
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('team_label');
            $table->unique(['registration_id', 'category_id']);
            $table->dropIndex('teams_registration_category_idx');
        });
    }
};
