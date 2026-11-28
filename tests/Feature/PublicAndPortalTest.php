<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('halaman publik dapat diakses dan menampilkan nama turnamen', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('Basketball Jamboree');
});

test('halaman portal mengarahkan pengguna tanpa autentikasi ke halaman masuk', function () {
    $response = $this->get('/portal');

    $response->assertRedirect('/login');
});

test('pengguna pendaftar yang masuk dapat membuka portal', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->actingAs($user)->get('/portal');

    $response->assertStatus(200);
    $response->assertSee('Portal Pendaftar');
});

test('panel admin mengarahkan pengguna tamu ke login admin', function () {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

test('super admin yang masuk dapat membuka panel admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertSuccessful();
});

test('pendaftar tidak dapat mengakses panel admin', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->actingAs($user)->get('/admin');

    $response->assertForbidden();
});
