<?php

namespace App\Providers;

use App\Models\PregnancyRecord;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.default');
        Paginator::defaultSimpleView('pagination.simple-default');

        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? strtolower(trim($email)) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(5)->by('account:'.hash('sha256', $email).'|'.$ip),
                Limit::perMinute(30)->by('ip:'.$ip),
            ];
        });

        View::composer('layouts.app', function ($view) {
            $count = 0;
            try {
                if (Schema::hasTable('pregnancy_records')) {
                    $user = Auth::user();
                    $q = PregnancyRecord::whereHas('cow')->dueForReminder();
                    if ($user && $user->isOperator() && !$user->isAdmin()) {
                        $q->where('operator_id', $user->id);
                    } elseif ($user && $user->isAdminKabupaten()) {
                        $q->whereHas('cow', fn($cq) => $cq->where('regency_id', $user->regency_id));
                    }
                    $count = $q->count();
                }
            } catch (\Throwable $e) {
                $count = 0;
            }
            $view->with('navConfirmationCount', $count);
        });
    }
}
