<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer('layouts.app', function ($view): void {
            $unreadCount = 0;
            $recentNotifications = collect();

            try {
                if (Auth::check() && Schema::hasTable('notifications')) {
                    $user = Auth::user();
                    $unreadCount = $user->unreadNotifications()->count();
                    $recentNotifications = $user->notifications()->take(8)->get();
                }
            } catch (\Throwable $e) {
                $unreadCount = 0;
                $recentNotifications = collect();
            }

            $view->with([
                'navUnreadNotificationCount' => $unreadCount,
                'navRecentNotifications' => $recentNotifications,
            ]);
        });
    }
}
