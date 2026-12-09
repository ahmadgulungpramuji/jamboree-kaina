<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Filament\Auth\Login as AdminLogin;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\CategoryQuotaWidget;
use App\Filament\Widgets\PendingQueueWidget;
use App\Filament\Widgets\TournamentOverviewBanner;
use App\Filament\Widgets\TournamentStatsOverview;
use App\Http\Controllers\Admin\WelcomeController;
use App\Http\Middleware\AuthenticateAdmin;
use App\Support\BrandingTheme;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(trim((string) config('app.admin.path', 'admin-jambore'), '/'))
            ->authGuard('admin')
            ->login(AdminLogin::class)
            ->homeUrl(fn (): string => Dashboard::getUrl())
            ->routes(function (): void {
                Route::get('/', WelcomeController::class)->name('welcome');
            })
            ->brandName('Kaina Jamboree 2027')
            ->brandLogo(fn () => view('components.ui.admin-brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => BrandingTheme::faviconUrl())
            ->renderHook(
                PanelsRenderHook::FOOTER,
                fn () => view('filament.partials.footer-logos'),
            )
            ->font('Plus Jakarta Sans')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->spa(hasPrefetching: true)
            ->unsavedChangesAlerts()
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->maxContentWidth('7xl')
            ->navigationGroups([
                'Operasional',
                'Pertandingan',
                'Master Data',
                'Pengaturan',
            ])
            ->colors([
                'primary' => Color::hex(BrandingTheme::accentHex()),
                'gray' => Color::Zinc,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                TournamentOverviewBanner::class,
                TournamentStatsOverview::class,
                CategoryQuotaWidget::class,
                PendingQueueWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                AuthenticateAdmin::class,
            ], isPersistent: true);
    }
}
