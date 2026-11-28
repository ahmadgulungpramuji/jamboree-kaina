<?php

declare(strict_types=1);

use App\Enums\UserRole;

test('user role enum memiliki nilai dan label yang benar', function () {
    expect(UserRole::SUPER_ADMIN->value)->toBe('super_admin')
        ->and(UserRole::SUPER_ADMIN->label())->toBe('Super Admin')
        ->and(UserRole::COMMITTEE->value)->toBe('committee')
        ->and(UserRole::COMMITTEE->label())->toBe('Panitia')
        ->and(UserRole::REGISTRANT->value)->toBe('registrant')
        ->and(UserRole::REGISTRANT->label())->toBe('Pendaftar Sekolah');
});
