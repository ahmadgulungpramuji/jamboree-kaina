<?php

declare(strict_types=1);

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Tournament;
use App\Services\PricingService;

test('pricing service calculates multi team discount on second team onward', function () {
    $tournament = Tournament::factory()->create();

    $catSmp = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMP,
        'gender' => Gender::PUTRA,
        'fee' => 1000000,
    ]);

    $catSma = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'fee' => 1500000,
    ]);

    // Active discount rule: 15% discount for 2 or more teams, applies to 2nd team onward
    DiscountRule::factory()->create([
        'tournament_id' => $tournament->id,
        'min_teams' => 2,
        'applies_to' => DiscountAppliesTo::SECOND_TEAM_ONWARD,
        'type' => DiscountType::PERCENT,
        'value' => 15,
        'status' => DiscountStatus::ACTIVE,
    ]);

    $pricingService = new PricingService;

    // Case 1: 1 team only (No discount)
    $res1 = $pricingService->calculate($tournament->id, [$catSmp->id => 1]);
    expect($res1['subtotal'])->toBe(1000000)
        ->and($res1['discount_total'])->toBe(0)
        ->and($res1['final_total'])->toBe(1000000);

    // Case 2: 2 teams (1 SMP + 1 SMA)
    // Subtotal: 1.000.000 + 1.500.000 = 2.500.000
    // 2nd team fee is 1.500.000, 15% of 1.500.000 = 225.000
    // Total: 2.275.000
    $res2 = $pricingService->calculate($tournament->id, [$catSmp->id => 1, $catSma->id => 1]);
    expect($res2['subtotal'])->toBe(2500000)
        ->and($res2['total_teams'])->toBe(2)
        ->and($res2['discount_total'])->toBe(225000)
        ->and($res2['final_total'])->toBe(2275000);
});
