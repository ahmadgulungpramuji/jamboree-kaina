<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
            TournamentSeeder::class,
            InvitedSchoolsSeeder::class,
            DocumentTemplateSeeder::class,
            MessageTemplateSeeder::class,
            ServicePackageSeeder::class,
            SettingSeeder::class,
            BrandLogoSeeder::class,
        ]);
    }
}
