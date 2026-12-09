<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Filament\Resources\BrandLogoResource;
use App\Models\BrandLogo;
use App\Models\User;
use App\Support\BrandingTheme;
use Database\Seeders\BrandLogoSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('public');
});

test('brand logo seeder registers kaina as primary and perbasi as supporting, idempotently', function () {
    $this->seed(BrandLogoSeeder::class);
    $this->seed(BrandLogoSeeder::class);

    expect(BrandLogo::query()->count())->toBe(2)
        ->and(BrandLogo::query()->where('slug', 'kaina')->value('is_primary'))->toBeTrue()
        ->and(BrandLogo::query()->where('slug', 'perbasi')->value('is_primary'))->toBeFalse()
        ->and(Storage::disk('public')->exists('branding/logo-kaina.jpg'))->toBeTrue()
        ->and(Storage::disk('public')->exists('branding/logo-perbasi.jpg'))->toBeTrue()
        ->and(BrandingTheme::primaryLogo()?->slug)->toBe('kaina')
        ->and(BrandingTheme::logos()->pluck('slug')->all())->toBe(['kaina', 'perbasi']);
});

test('only one active primary logo is kept and deactivation promotes the next logo', function () {
    $first = BrandLogo::factory()->create([
        'slug' => 'first',
        'is_primary' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $second = BrandLogo::factory()->create([
        'slug' => 'second',
        'is_primary' => true,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    expect($first->refresh()->is_primary)->toBeFalse()
        ->and($second->refresh()->is_primary)->toBeTrue();

    $first->update(['is_primary' => true]);
    expect($second->refresh()->is_primary)->toBeFalse();

    $first->update(['is_active' => false]);

    expect($second->refresh()->is_primary)->toBeTrue()
        ->and(BrandingTheme::primaryLogo()?->slug)->toBe('second');
});

test('branding theme falls back gracefully when no logos are registered', function () {
    expect(BrandingTheme::logos())->toBeEmpty()
        ->and(BrandingTheme::primaryLogo())->toBeNull()
        ->and(BrandingTheme::primaryLogoUrl())->toBeNull()
        ->and(BrandingTheme::logoPaths())->toBeEmpty()
        ->and(trim(Blade::render('<x-ui.brand-logos />')))->toBe('');
});

test('home page displays the seeded kaina and perbasi logos', function () {
    $this->seed(BrandLogoSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('logo-kaina.jpg')
        ->assertSee('logo-perbasi.jpg')
        ->assertSee(BrandingTheme::faviconUrl(), false);
});

test('brand logos carry explicit inline heights independent of compiled css', function () {
    $this->seed(BrandLogoSeeder::class);

    $small = Blade::render('<x-ui.brand-logos size="sm" />');

    expect($small)
        ->toContain('style="height: 28px; width: auto;"')
        ->toContain('style="height: 24px; width: auto;"');

    $extraSmall = Blade::render('<x-ui.brand-logos size="xs" :max="1" />');

    expect($extraSmall)
        ->toContain('style="height: 20px; width: auto;"')
        ->not->toContain('logo-perbasi.jpg');
});

test('pdf brand header renders absolute local logo paths', function () {
    $this->seed(BrandLogoSeeder::class);

    $html = view('pdf.partials.brand-header')->render();

    expect($html)
        ->toContain('logo-kaina.jpg')
        ->toContain('logo-perbasi.jpg');
});

test('only super admin can manage brand logos in the admin panel', function () {
    $this->seed(RoleSeeder::class);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);
    $this->actingAs($superAdmin, 'admin');

    expect(BrandLogoResource::canViewAny())->toBeTrue();
    $this->get(BrandLogoResource::getUrl('index'))->assertSuccessful();

    $committee = User::factory()->create();
    $committee->assignRole(UserRole::COMMITTEE->value);
    $this->actingAs($committee, 'admin');

    expect(BrandLogoResource::canViewAny())->toBeFalse();
    $this->get(BrandLogoResource::getUrl('index'))->assertForbidden();
});
