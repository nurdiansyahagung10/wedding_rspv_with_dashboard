<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Guests\Pages\EditGuest;
use App\Filament\Resources\Guests\Pages\ListGuests;
use App\Filament\Widgets\GuestCategoryBreakdownChart;
use App\Filament\Widgets\GuestLocationChart;
use App\Filament\Widgets\GuestRsvpTrendChart;
use App\Filament\Widgets\GuestStatsOverview;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class WeddingPanelPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('wedding-panel')
            ->path('wedding-panel')
            ->login()
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render("@vite('resources/js/qr-scanner.js')"),
                scopes: [Dashboard::class, ListGuests::class, EditGuest::class],
            )
            ->viteTheme('resources/css/filament/wedding-panel/theme.css')
            ->font('Inter')
            ->monoFont('Geist Mono')
            ->brandName('Christy & Gideon')
            ->brandLogo(fn () => view('filament.panel.brand'))
            ->defaultThemeMode(ThemeMode::Light)
            // Warna aksen untuk fokus, link, dan state aktif; tombol utama dinetralkan di tema.
            ->colors([
                'primary' => Color::hex('#0a76eb'),
                'gray' => Color::Zinc,
                'success' => Color::hex('#15803d'),
                'warning' => Color::hex('#a16207'),
                'danger' => Color::hex('#dc2626'),
                'info' => Color::hex('#0a76eb'),
            ])
            ->topbar(false)
            ->sidebarWidth('15rem')
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(
                PanelsRenderHook::CONTENT_BEFORE,
                fn (): View => view('filament.panel.topbar'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                GuestStatsOverview::class,
                GuestLocationChart::class,
                GuestCategoryBreakdownChart::class,
                GuestRsvpTrendChart::class,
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
                Authenticate::class,
            ]);
    }
}
