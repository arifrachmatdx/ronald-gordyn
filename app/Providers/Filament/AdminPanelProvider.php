<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Widgets\BusinessOverview;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\PegawaiOverview;
use App\Filament\Widgets\PegawaiReceiveQueue;
use App\Filament\Widgets\ProduksiOverview;
use App\Filament\Widgets\ProduksiWorkQueue;
use App\Filament\Widgets\SalesChart;
use App\Filament\Widgets\WelcomeBanner;
use App\Support\Filament\NavigationGroups;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('PD Ronald Gordyn')
            ->colors([
                'primary' => Color::hex('#B07D2B'),
                'gray' => Color::Stone,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->font('Poppins')
            ->sidebarCollapsibleOnDesktop()
            ->spa()
            ->resourceCreatePageRedirect('index')
            ->navigationGroups(NavigationGroups::panelGroups())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                WelcomeBanner::class,
                BusinessOverview::class,
                PegawaiOverview::class,
                ProduksiOverview::class,
                SalesChart::class,
                PegawaiReceiveQueue::class,
                ProduksiWorkQueue::class,
                LatestOrders::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.brand-theme')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.auth.login-theme')->render(),
                scopes: [Login::class],
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => view('filament.auth.login-brand')->render(),
                scopes: [Login::class],
            )
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup(NavigationGroups::AKSES)
                    ->navigationLabel('Role')
                    ->navigationSort(2)
                    ->localizePermissionLabels()
                    ->gridColumns([
                        'default' => 1,
                        'md' => 2,
                        'xl' => 3,
                    ])
                    ->sectionColumnSpan(1)
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ])
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('5s')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
