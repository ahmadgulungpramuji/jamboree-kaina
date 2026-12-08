<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Filament\Pages\BillSimulation;
use App\Filament\Pages\SystemSettings;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\DiscountRuleResource;
use App\Filament\Resources\DocumentTemplateResource;
use App\Filament\Resources\PaymentAccountResource;
use App\Filament\Resources\SchoolResource;
use App\Filament\Resources\TournamentResource;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('super admin can access all admin foundation resources and simulation', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    $this->get(TournamentResource::getUrl('index'))->assertSuccessful();
    $this->get(CategoryResource::getUrl('index'))->assertSuccessful();
    $this->get(SchoolResource::getUrl('index'))->assertSuccessful();
    $this->get(DiscountRuleResource::getUrl('index'))->assertSuccessful();
    $this->get(PaymentAccountResource::getUrl('index'))->assertSuccessful();
    $this->get(DocumentTemplateResource::getUrl('index'))->assertSuccessful();
    $this->get(BillSimulation::getUrl())->assertSuccessful();
    $this->get(SystemSettings::getUrl())->assertSuccessful();
});
