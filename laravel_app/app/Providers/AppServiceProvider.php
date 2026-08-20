<?php

namespace App\Providers;

use App\Models\CommunityCategory;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('community-threads', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('community-replies', function (Request $request): Limit {
            return Limit::perHour(30)->by($request->user()?->id ?: $request->ip());
        });

        View::composer('community.*', function ($view): void {
            /** @var User|null $user */
            $user = Auth::user();
            $isAdmin = (bool) request()->session()->get('admin_authenticated', false);

            $view->with([
                'communityCategories' => CommunityCategory::query()
                    ->where('is_active', true)
                    ->withCount('threads')
                    ->orderBy('display_order')
                    ->get(),
                'communityIsAdmin' => $isAdmin,
                'communityActorName' => $isAdmin
                    ? 'CreativeQuad Mentor'
                    : ($user?->username ?: $user?->first_name ?: $user?->name ?: 'Student'),
            ]);
        });
    }
}
