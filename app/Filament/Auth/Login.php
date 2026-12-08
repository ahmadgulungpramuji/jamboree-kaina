<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Support\RedirectPathGuard;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $this->redirect(
                RedirectPathGuard::pullAdminIntendedUrl(request(), RedirectPathGuard::adminDashboardUrl())
            );

            return;
        }

        $this->form->fill();
    }

    public function getSubheading(): string|Htmlable|null
    {
        $welcomeUrl = e(route('filament.admin.welcome'));

        return new HtmlString(
            '<span class="text-sm text-gray-500 dark:text-gray-400">Masuk dengan akun Super Admin atau Panitia. '
            .'<a href="'.$welcomeUrl.'" class="font-semibold text-primary-600 hover:underline dark:text-primary-400">&larr; Kembali ke Beranda Panitia</a></span>'
        );
    }
}
