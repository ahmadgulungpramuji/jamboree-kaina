<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\RegistrationMode;
use App\Models\Category;
use App\Models\Tournament;
use Spatie\Activitylog\Models\Activity;

test('tournament can be created and has categories', function () {
    $tournament = Tournament::factory()->create([
        'name' => 'Basketball Jamboree Test 2027',
        'registration_mode' => RegistrationMode::HYBRID,
    ]);

    expect($tournament->name)->toBe('Basketball Jamboree Test 2027')
        ->and($tournament->registration_mode)->toBe(RegistrationMode::HYBRID);

    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMP,
        'gender' => Gender::PUTRA,
        'fee' => 1250000,
    ]);

    expect($tournament->categories)->toHaveCount(1)
        ->and($category->fee)->toBe(1250000)
        ->and($category->displayName)->toBe('SMP / Sederajat Putra');
});

test('category fee update is logged in activity log', function () {
    $tournament = Tournament::factory()->create();
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'fee' => 1000000,
    ]);

    $category->update(['fee' => 1500000]);

    $latestLog = Activity::query()
        ->where('subject_type', Category::class)
        ->where('subject_id', $category->id)
        ->where('event', 'updated')
        ->latest('id')
        ->first();

    expect($latestLog)->not->toBeNull()
        ->and($latestLog?->properties['attributes']['fee'] ?? null)->toBe(1500000)
        ->and($latestLog?->properties['old']['fee'] ?? null)->toBe(1000000);
});
