<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\District;
use App\Models\Listing;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\Notifier;
use App\Support\SiteData;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // older MySQL / MariaDB on shared hosting limit index length with utf8mb4
        Schema::defaultStringLength(191);
        Paginator::defaultView('admin.partials.pagination');

        // abuse protection for public forms
        RateLimiter::for('otp', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perHour(20)->by($r->ip())]);
        RateLimiter::for('forms', fn (Request $r) => [Limit::perMinute(6)->by($r->ip()), Limit::perDay(60)->by($r->ip())]);
        RateLimiter::for('post-ad', fn (Request $r) => [Limit::perMinute(3)->by($r->ip()), Limit::perDay(15)->by($r->ip())]);
        // agents post many ads for customers: limit per agent account instead of per IP
        RateLimiter::for('agent-post', fn (Request $r) => [Limit::perMinute(6)->by('agent' . auth('agent')->id()), Limit::perDay(150)->by('agent' . auth('agent')->id())]);
        RateLimiter::for('agent-login', fn (Request $r) => Limit::perMinute(5)->by($r->ip() . '|' . $r->input('login')));
        RateLimiter::for('admin-login', fn (Request $r) => Limit::perMinute(5)->by($r->ip() . '|' . $r->input('email')));

        // the cached catalogue (counts, plans, categories) must refresh when these change
        foreach ([Listing::class, Plan::class, Category::class, District::class, Setting::class] as $model) {
            $model::saved(fn () => SiteData::forget());
            $model::deleted(fn () => SiteData::forget());
        }

        // price drop alerts: tell buyers who saved a live ad when its price goes down
        Listing::updated(function (Listing $l) {
            if (! $l->wasChanged('price') || $l->price >= (int) $l->getOriginal('price') || ! $l->isLive()) {
                return;
            }
            dispatch(function () use ($l) {
                $notifier = app(Notifier::class);
                $l->savedBy()->wherePivot('price_when_saved', '>', $l->price)->get()->each(function ($u) use ($l, $notifier) {
                    $notifier->toUser($u, "Price drop: {$l->title}", 'A saved ad is now cheaper', [
                        "{$l->title} ({$l->town}, {$l->district?->name})",
                        'New price: Rs. ' . number_format($l->price) . ' (was Rs. ' . number_format($u->pivot->price_when_saved) . ')',
                    ], 'View the ad', route('ad', $l->ref),
                        "Price drop! {$l->title} is now Rs. " . number_format($l->price) . ' on Trilink: ' . route('ad', $l->ref));
                    $l->savedBy()->updateExistingPivot($u->id, ['price_when_saved' => $l->price]);
                });
            })->afterResponse();
        });
    }
}
