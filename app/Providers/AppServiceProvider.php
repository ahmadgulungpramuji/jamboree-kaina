<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Responses\AdminLoginResponse;
use App\Http\Responses\AdminLogoutResponse;
use App\Support\BrandingTheme;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as FilamentLoginResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FilamentLoginResponse::class, AdminLoginResponse::class);
        $this->app->bind(FilamentLogoutResponse::class, AdminLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Model::shouldBeStrict(! $this->app->isProduction());

        View::composer('*', static function (\Illuminate\View\View $view): void {
            $view->with('branding', BrandingTheme::current());
        });
    }
}
