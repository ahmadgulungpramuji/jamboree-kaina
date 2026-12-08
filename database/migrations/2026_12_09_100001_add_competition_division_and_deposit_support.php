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
        Schema::table('teams', function (Blueprint $table) {
            $table->string('competition_division', 20)->default('open')->after('team_label');
            $table->index(['category_id', 'competition_division'], 'teams_category_division_idx');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->json('invited_category_ids')->nullable()->after('suggested_pot');
            $table->boolean('second_team_invited')->default(false)->after('invited_category_ids');
        });

        Schema::table('tournament_groups', function (Blueprint $table) {
            $table->string('division', 20)->default('invited')->after('category_id');
            $table->unique(['category_id', 'division', 'name'], 'tournament_groups_cat_div_name_unique');
            $table->dropUnique(['category_id', 'name']);
        });

        Schema::table('tournament_matches', function (Blueprint $table) {
            $table->string('division', 20)->default('invited')->after('category_id');
            $table->unsignedInteger('round_number')->nullable()->after('round');
            $table->unsignedInteger('match_order')->nullable()->after('round_number');
            $table->foreignId('next_match_id')->nullable()->after('match_order')->constrained('tournament_matches')->nullOnDelete();
            $table->dateTime('scheduled_at')->nullable()->change();
            $table->index(['category_id', 'division', 'round'], 'tournament_matches_cat_div_round_idx');
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->boolean('invited_registration_free')->default(true)->after('registration_mode');
            $table->unsignedBigInteger('invited_deposit_amount')->default(500000)->after('invited_registration_free');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('deposit_total')->default(0)->after('discount_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('deposit_total');
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn(['invited_registration_free', 'invited_deposit_amount']);
        });

        Schema::table('tournament_matches', function (Blueprint $table) {
            $table->dropIndex('tournament_matches_cat_div_round_idx');
            $table->dropConstrainedForeignId('next_match_id');
            $table->dropColumn(['division', 'round_number', 'match_order']);
        });

        Schema::table('tournament_groups', function (Blueprint $table) {
            $table->dropUnique('tournament_groups_cat_div_name_unique');
            $table->unique(['category_id', 'name']);
            $table->dropColumn('division');
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['invited_category_ids', 'second_team_invited']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropIndex('teams_category_division_idx');
            $table->dropColumn('competition_division');
        });
    }
};
