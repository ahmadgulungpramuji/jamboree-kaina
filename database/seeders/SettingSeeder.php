<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'branding.accent_color',
                'value' => '#ea580c', // Orange basket
                'group' => 'branding',
            ],
            [
                'key' => 'privacy.retention_days',
                'value' => 30,
                'group' => 'privacy',
            ],
            [
                'key' => 'contact.committee_phone',
                'value' => '081234567890',
                'group' => 'contact',
            ],
            [
                'key' => 'contact.committee_email',
                'value' => 'panitia@jamboreekaina.id',
                'group' => 'contact',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
