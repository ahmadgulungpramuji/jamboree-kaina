<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
use App\Enums\Gender;
use App\Enums\RegistrationMode;
use App\Enums\TournamentStatus;
use App\Enums\WaitlistPromotion;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\PaymentAccount;
use App\Models\Tournament;
use Illuminate\Database\Seeder;

class TournamentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tournament = Tournament::query()->updateOrCreate(
            ['slug' => 'basketball-jamboree-kaina-indonesia-2027'],
            [
                'name' => 'Basketball Jamboree Kaina Indonesia 2027',
                'edition_year' => 2027,
                'venue' => 'GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat',
                'starts_on' => '2027-01-24',
                'ends_on' => '2027-01-30',
                'registration_mode' => RegistrationMode::HYBRID,
                'registration_opens_at' => '2026-11-01 00:00:00',
                'registration_closes_at' => '2026-12-14 23:59:59',
                'loi_deadline' => '2026-12-14 23:59:59',
                'roster_deadline' => '2027-01-10 23:59:59',
                'technical_meeting_at' => '2027-01-22 14:00:00',
                'status' => TournamentStatus::PUBLISHED,
            ]
        );

        $levels = [
            EducationLevel::SD,
            EducationLevel::SMP,
            EducationLevel::SMA,
        ];

        $genders = [
            Gender::PUTRA,
            Gender::PUTRI,
        ];

        foreach ($levels as $level) {
            foreach ($genders as $gender) {
                Category::query()->updateOrCreate(
                    [
                        'tournament_id' => $tournament->id,
                        'level' => $level,
                        'gender' => $gender,
                    ],
                    [
                        'fee' => 500000, // Default Rp 500.000, configurable by admin in Filament
                        'quota' => 16,
                        'waitlist_enabled' => true,
                        'waitlist_promotion' => WaitlistPromotion::MANUAL,
                        'min_players' => 8,
                        'max_players' => 12,
                        'max_officials' => 3,
                        'max_teams_per_school' => 1,
                        'allow_loan_players' => false,
                        'eligibility_strictness' => EligibilityStrictness::BLOCK,
                    ]
                );
            }
        }

        DiscountRule::query()->updateOrCreate(
            [
                'tournament_id' => $tournament->id,
                'name' => 'Diskon Multi-Tim Kontingen (≥ 2 Tim)',
            ],
            [
                'min_teams' => 2,
                'applies_to' => DiscountAppliesTo::SECOND_TEAM_ONWARD,
                'type' => DiscountType::PERCENT,
                'value' => 15,
                'priority' => 1,
                'stackable' => false,
                'status' => DiscountStatus::ACTIVE,
                'valid_from' => '2026-11-01 00:00:00',
                'valid_until' => '2026-12-14 23:59:59',
            ]
        );

        PaymentAccount::query()->updateOrCreate(
            [
                'tournament_id' => $tournament->id,
                'account_number' => '1234567890',
            ],
            [
                'bank_name' => 'BCA',
                'account_holder' => 'Basket Bersaudara Kaina Indonesia',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }
}
