<?php

namespace App\Providers;

use App\DiscountManager;
use App\Notifications\Channels\FilamentChannel;
use App\Notifications\Channels\SMSChannel;
use App\Policies\ActivityPolicy;
use App\SweetAlert;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
        if ($this->app->environment('production')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
        $this->app->singleton('discount-control', function() {
            return new DiscountManager();
        });

        $this->app->bind('sweetalert', function() {
            return new SweetAlert();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Activity::class, ActivityPolicy::class);

        FilamentShield::prohibitDestructiveCommands($this->app->environment('production'));

        $this->app->extend(ChannelManager::class, function ($manager) {
            $manager->extend(SMSChannel::class, function ($app) {
                return $app->make(SMSChannel::class);
            });
            $manager->extend(FilamentChannel::class, function ($app) {
                return $app->make(FilamentChannel::class);
            });
            return $manager;
        });

        Event::listen(Login::class, function (Login $event) {
            if ($event->user->isAdmin()) {
                activity()
                    ->useLog('auth')
                    ->causedBy($event->user)
                    ->performedOn($event->user)
                    ->event('login')
                    ->log(__('User logged in'));
            }
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user->isAdmin()) {
                activity()
                    ->useLog('auth')
                    ->causedBy($event->user)
                    ->performedOn($event->user)
                    ->event('logout')
                    ->log(__('User logged out'));
            }
        });
    }
}
