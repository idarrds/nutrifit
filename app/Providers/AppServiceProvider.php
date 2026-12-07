<?php

namespace App\Providers;

use App\Support\Gizi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Data sidebar: "Target harian" & "Konsistensi N hari"
        View::composer('layouts.app', function ($view) {
            if (! Auth::check()) {
                return;
            }
            $uid = Auth::id();
            $view->with('sideGoal', Gizi::goalFor($uid, today()->toDateString()));
            $view->with('sideStreak', (int) DB::table('user_streaks')->where('user_id', $uid)->value('streak_saat_ini'));
        });
    }
}