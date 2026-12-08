<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function mockSocialiteUser(
    string $id = '123456789',
    string $name = 'Budi Santoso',
    string $email = 'budi@gmail.com',
    ?string $avatar = 'https://lh3.googleusercontent.com/photo.jpg',
): SocialiteUser {
    $user = new SocialiteUser;
    $user->id = $id;
    $user->name = $name;
    $user->email = $email;
    $user->avatar = $avatar;
    $user->map([
        'id' => $id,
        'name' => $name,
        'email' => $email,
        'avatar' => $avatar,
    ]);

    return $user;
}

function mockSocialiteDriver(SocialiteUser $googleUser): void
{
    $provider = Mockery::mock(GoogleProvider::class);
    $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2'));
    $provider->shouldReceive('user')->andReturn($googleUser);

    $factory = Mockery::mock(SocialiteFactory::class);
    $factory->shouldReceive('driver')->with('google')->andReturn($provider);

    app()->instance(SocialiteFactory::class, $factory);
}

test('redirect mengarahkan ke Google consent screen', function () {
    $googleUser = mockSocialiteUser();
    mockSocialiteDriver($googleUser);

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('accounts.google.com');
});

test('callback membuat user baru jika belum terdaftar', function () {
    $googleUser = mockSocialiteUser();
    mockSocialiteDriver($googleUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('portal.dashboard'));

    $user = User::where('email', 'budi@gmail.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Budi Santoso')
        ->and($user->google_id)->toBe('123456789')
        ->and($user->avatar_url)->toBe('https://lh3.googleusercontent.com/photo.jpg')
        ->and($user->password)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasRole(UserRole::REGISTRANT->value))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('callback link ke akun lama jika email sudah terdaftar', function () {
    $existing = User::factory()->create([
        'email' => 'budi@gmail.com',
        'google_id' => null,
    ]);
    $existing->assignRole(UserRole::REGISTRANT->value);

    $googleUser = mockSocialiteUser();
    mockSocialiteDriver($googleUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('portal.dashboard'));

    $existing->refresh();
    expect($existing->google_id)->toBe('123456789')
        ->and($existing->avatar_url)->toBe('https://lh3.googleusercontent.com/photo.jpg');

    $this->assertAuthenticatedAs($existing);
    expect(User::where('email', 'budi@gmail.com')->count())->toBe(1);
});

test('callback login langsung jika user sudah punya google_id', function () {
    $existing = User::factory()->create([
        'email' => 'budi@gmail.com',
        'google_id' => '123456789',
        'avatar_url' => 'https://lh3.googleusercontent.com/photo.jpg',
    ]);
    $existing->assignRole(UserRole::REGISTRANT->value);

    $googleUser = mockSocialiteUser();
    mockSocialiteDriver($googleUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('portal.dashboard'));
    $this->assertAuthenticatedAs($existing);
    expect(User::where('email', 'budi@gmail.com')->count())->toBe(1);
});

test('user google-only tidak bisa login manual dengan email+password', function () {
    User::factory()->create([
        'email' => 'budi@gmail.com',
        'password' => null,
        'google_id' => '123456789',
    ]);

    $response = $this->post('/login', [
        'email' => 'budi@gmail.com',
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user dengan password tetap bisa login manual', function () {
    $user = User::factory()->create([
        'email' => 'manual@gmail.com',
        'password' => Hash::make('rahasia123'),
        'google_id' => null,
    ]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->post('/login', [
        'email' => 'manual@gmail.com',
        'password' => 'rahasia123',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('route google auth dilindungi middleware guest', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('auth.google.redirect'));

    $response->assertRedirect();
});

test('halaman login menampilkan tombol Google', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Masuk dengan Google');
    $response->assertSee(route('auth.google.redirect'));
});

test('halaman register menampilkan tombol Google', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertSee('Daftar dengan Google');
    $response->assertSee(route('auth.google.redirect'));
});

test('callback google menolak akun super admin dan panitia tanpa menautkan google_id', function (UserRole $role) {
    $admin = User::factory()->create([
        'email' => $role->value.'@jamboreekaina.id',
        'google_id' => null,
    ]);
    $admin->assignRole($role->value);

    $googleUser = mockSocialiteUser(
        id: '999888777',
        name: 'Admin Panitia',
        email: $admin->email,
    );
    mockSocialiteDriver($googleUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('google');
    $this->assertGuest();

    expect($admin->fresh()?->google_id)->toBeNull();
})->with([
    'super_admin' => [UserRole::SUPER_ADMIN],
    'committee' => [UserRole::COMMITTEE],
]);
