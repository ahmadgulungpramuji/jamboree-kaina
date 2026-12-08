<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Http\Responses\AdminLoginResponse;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function adminPanelPath(): string
{
    return '/'.trim((string) config('app.admin.path', 'admin-jambore'), '/');
}

test('halaman publik dapat diakses dan menampilkan nama turnamen tanpa tautan panel admin', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee('Basketball Jamboree');
    $response->assertDontSee('/admin');
    $response->assertDontSee(adminPanelPath());
    $response->assertDontSee('Panel Admin');
    $response->assertDontSee('Masuk Panitia');
});

test('halaman login pendaftar tidak menampilkan tautan panel admin', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertDontSee('/admin');
    $response->assertDontSee(adminPanelPath());
    $response->assertDontSee('Panitia');
});

test('path lama admin mengembalikan 404 setelah dipisahkan', function () {
    $this->get('/admin')->assertNotFound();
    $this->get('/admin/login')->assertNotFound();
});

test('akses langsung halaman portal oleh tamu ditolak dengan 403 access denied tanpa membocorkan admin', function () {
    $response = $this->get('/portal');

    $response->assertForbidden();
    $response->assertSee('Akses Ditolak');
    $response->assertSee('/login');
    $response->assertDontSee('/admin');
    $response->assertDontSee(adminPanelPath());
});

test('pengguna pendaftar yang masuk dapat membuka portal', function () {
    $user = User::factory()->create();
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->actingAs($user)->get('/portal');

    $response->assertStatus(200);
    $response->assertSee('Portal Pendaftar');
});

test('super admin dan panitia yang login di guard admin tetap melihat halaman login pendaftar dan ditolak di portal', function (UserRole $role) {
    $admin = User::factory()->create(['school_id' => null]);
    $admin->assignRole($role->value);

    $this->actingAs($admin, 'admin')
        ->get('/')
        ->assertSuccessful()
        ->assertSee('Masuk Portal Sekolah')
        ->assertSee('/login');

    $this->actingAs($admin, 'admin')
        ->get('/login')
        ->assertSuccessful()
        ->assertSee('Masuk ke Portal Pendaftar');

    $response = $this->actingAs($admin, 'admin')->get('/portal');

    $response->assertForbidden();
    expect($admin->fresh()?->school_id)->toBeNull();
})->with([
    'super_admin' => [UserRole::SUPER_ADMIN],
    'committee' => [UserRole::COMMITTEE],
]);

test('super admin dan panitia ditolak saat login melalui halaman login pendaftar', function (UserRole $role) {
    $admin = User::factory()->create([
        'email' => $role->value.'@jamboreekaina.id',
        'password' => Hash::make('rahasia123'),
    ]);
    $admin->assignRole($role->value);

    $response = $this->post('/login', [
        'email' => $admin->email,
        'password' => 'rahasia123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
})->with([
    'super_admin' => [UserRole::SUPER_ADMIN],
    'committee' => [UserRole::COMMITTEE],
]);

test('halaman welcome panel admin dapat diakses tamu dan menampilkan tombol masuk tanpa tautan portal pendaftar', function () {
    $adminPath = adminPanelPath();
    $response = $this->get($adminPath);

    $response->assertSuccessful();
    $response->assertSee('Pusat Komando Panitia');
    $response->assertSee('Masuk ke Panel Admin');
    $response->assertSee($adminPath.'/login');
    $response->assertDontSee('/portal');
    $response->assertDontSee('/register');
});

test('akses langsung dashboard maupun halaman admin oleh tamu ditolak dengan 403 access denied', function () {
    $adminPath = adminPanelPath();

    foreach ([$adminPath.'/dashboard', $adminPath.'/schools'] as $protectedUrl) {
        $response = $this->get($protectedUrl);

        $response->assertForbidden();
        $response->assertSee('Akses Ditolak');
        $response->assertSee($adminPath.'/login');
        $response->assertDontSee('/portal');
    }
});

test('super admin yang masuk tetap melihat halaman welcome saat membuka root panel admin', function () {
    $adminPath = adminPanelPath();
    $admin = User::factory()->create(['name' => 'Koordinator Utama']);
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($admin, 'admin')->get($adminPath);

    $response->assertSuccessful();
    $response->assertSee('Anda Sudah Masuk');
    $response->assertSee('Koordinator Utama');
    $response->assertSee('Lanjut ke Dashboard');
    $response->assertSee($adminPath.'/dashboard');
    $response->assertSee($adminPath.'/logout');
});

test('super admin yang masuk dapat membuka dashboard panel admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($admin, 'admin')->get(adminPanelPath().'/dashboard');

    $response->assertSuccessful();
});

test('pendaftar tidak dapat mengakses dashboard panel admin dan melihat welcome admin dalam mode tamu', function () {
    $adminPath = adminPanelPath();
    $user = User::factory()->create();
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user, 'web')
        ->get($adminPath)
        ->assertSuccessful()
        ->assertSee('Masuk ke Panel Admin')
        ->assertDontSee('Anda Sudah Masuk');

    $this->actingAs($user, 'web')
        ->get($adminPath.'/login')
        ->assertSuccessful();

    $this->actingAs($user, 'web')
        ->get($adminPath.'/dashboard')
        ->assertForbidden()
        ->assertSee('Akses Ditolak');
});

test('admin login response mengabaikan url intended ke portal pendaftar dan root welcome admin', function () {
    $expectedDashboard = url(adminPanelPath().'/dashboard');

    foreach ([url('/portal'), url(adminPanelPath())] as $ignoredTarget) {
        $request = Request::create(adminPanelPath().'/login', 'POST');
        $session = app('session')->driver();
        $session->start();
        $session->put('url.intended', $ignoredTarget);
        $request->setLaravelSession($session);

        $response = app(AdminLoginResponse::class)->toResponse($request);

        expect($response->getTargetUrl())->toBe($expectedDashboard);
    }
});

test('admin login response tetap menghormati url intended di dalam panel admin', function () {
    $target = url(adminPanelPath().'/schools');
    $request = Request::create(adminPanelPath().'/login', 'POST');
    $session = app('session')->driver();
    $session->start();
    $session->put('url.intended', $target);
    $request->setLaravelSession($session);

    $response = app(AdminLoginResponse::class)->toResponse($request);

    expect($response->getTargetUrl())->toBe($target);
});

test('logout admin mengakhiri sesi dan mengarahkan kembali ke halaman welcome admin', function () {
    $adminPath = adminPanelPath();
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($admin, 'admin')->post($adminPath.'/logout');

    $response->assertRedirect(url($adminPath));
    $this->assertGuest('admin');
});

test('login pendaftar mengabaikan url intended ke panel admin', function () {
    $user = User::factory()->create([
        'email' => 'pendaftar@sekolah.sch.id',
        'password' => Hash::make('rahasia123'),
    ]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->withSession(['url.intended' => url(adminPanelPath())])
        ->post('/login', [
            'email' => 'pendaftar@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

    $response->assertRedirect('/portal');
    $this->assertAuthenticatedAs($user);
});
