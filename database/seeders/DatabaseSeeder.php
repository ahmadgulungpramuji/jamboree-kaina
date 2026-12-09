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
            SchoolSeeder::class,
            DocumentTemplateSeeder::class,
            MessageTemplateSeeder::class,
            ServicePackageSeeder::class,
            InvitationSeeder::class,
            SettingSeeder::class,
            BrandLogoSeeder::class,
        ]);
    }
}
