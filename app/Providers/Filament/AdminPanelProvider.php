<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\OrdersStats;
use App\Filament\Resources\Products\Pages\ProductListStats;
use App\Filament\Resources\Users\Pages\UserListStats;
use App\Filament\Widgets\DashboardLatestReviews;
use App\Filament\Widgets\DashboardTodaySalesStats;
use App\Filament\Widgets\LatestProcessingOrders;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use App\Http\Controllers\ApiMediaController;
use App\Models\Order;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Morilog\Jalali\Jalalian;

class AdminPanelProvider extends PanelProvider
{
    public function register(): void
    {
        parent::register();
        Route::get('/api/media-library', [ApiMediaController::class, 'index']);
    }
    
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Amber,

                'secondary' => Color::Purple,
                'orange' => Color::Orange,
                'pink' => Color::Pink,
            ])
            ->navigationItems([
                NavigationItem::make('آمار سفارش‌ها')
                    ->label('آمار سفارش‌ها')
                    ->group('تجزیه و تحلیل')
                    ->url(fn (): string => OrdersStats::getUrl()),
                NavigationItem::make('آمار خریداران')
                    ->label('آمار خریداران')
                    ->group('تجزیه و تحلیل')
                    ->url(fn (): string => UserListStats::getUrl()),
                NavigationItem::make('آمار محصولات')
                    ->label('آمار محصولات')
                    ->group('تجزیه و تحلیل')
                    ->url(fn (): string => ProductListStats::getUrl()),
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('تجزیه و تحلیل')
                    ->icon('heroicon-o-chart-bar'),
                NavigationGroup::make()
                    ->label('فروشگاه'),
                NavigationGroup::make()
                    ->label('امور مالی')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('کاربران')
                    ->collapsible()
                    ->collapsed(),
                NavigationGroup::make()
                    ->label('سیستم')
                    ->collapsible()
                    ->collapsed()
            ])
            ->assets([
                Js::make('photo-picker-script', Vite::asset('resources/js/photo-picker.js'))->module(),
                Css::make('admin-css', Vite::asset('resources/css/admin.css')),
            ])
            ->font(
                family: 'YekanBakh',
                url: Vite::asset('resources/css/fonts.css'),
                provider: LocalFontProvider::class,
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                DashboardTodaySalesStats::class,
                LatestProcessingOrders::class,
                DashboardLatestReviews::class,
                // FilamentInfoWidget::class,
            ])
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
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('سیستم')
                    ->navigationLabel('مدیریت دسترسی')
                    ->navigationSort(1)
                    ->modelLabel('سطح دسترسی')
                    ->pluralModelLabel('سطوح دسترسی')
                    ->gridColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 3
                    ])
                    ->sectionColumnSpan(1)
                    ->checkboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ])
                    ->resourceCheckboxListColumns([
                        'default' => 1,
                        'sm' => 2,
                    ]),
                \Rmsramos\Activitylog\ActivitylogPlugin::make() 
                    ->resource(ActivityResource::class)
                    ->label('لاگ')
                    ->pluralLabel('لاگ‌ها')
                    // ->navigationCountBadge(true)
                    ->navigationGroup('سیستم')
                    ->navigationSort(3)
                    ->dateParser(fn($date) => Jalalian::fromDateTime($date))
                    ->datetimeFormat('%Y/%m/%d ساعت H:i:s')
                    ->customizeDatetimeColumn(function ($column) {
                        return $column->jalaliDateTime('%Y/%m/%d س H:i:s');
                    })
                    ->customizeDatePicker(function ($field) {
                        return $field->jalali();
                    })
                    ->translateSubject(fn($label) => match ($label) {
                        'order' => 'سفارش',
                        default => $label,
                    })
                    ->translateLogKey(fn($label) => match ($label) {
                        'id' => 'شناسه',
                        'type' => 'نوع',
                        'status' => 'وضعیت',
                        $label => $label,
                    })
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s');
    }
}
