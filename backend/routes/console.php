<?php

use App\Models\Listing;
use App\Models\OtpCode;
use App\Services\Notifier;
use App\Support\SiteData;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Scheduled tasks. On cPanel add ONE cron job (every minute):
|   /usr/local/bin/php /home/USERNAME/trilink/artisan schedule:run >> /dev/null 2>&1
*/

Artisan::command('ads:expire', function (Notifier $notifier) {
    $ads = Listing::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now())
        ->with('user')->get();
    foreach ($ads as $l) {
        $l->update(['status' => 'expired']);
        $notifier->toUser($l->user, "Your ad {$l->ref} has ended", 'Your ad has ended', [
            "{$l->title} ({$l->ref}) ended on {$l->expires_at->format('d M Y')} and is no longer shown to buyers.",
            'Still selling? Contact us to renew it, or post it again with a bigger package for more buyers.',
        ], 'View my ads', route('my-ads'),
            "Your Trilink ad {$l->ref} has ended. Still selling? Contact us to renew it.");
    }
    $this->info($ads->count() . ' ads expired.');
})->purpose('Mark ads whose package period has ended as expired and tell the sellers');

Artisan::command('ads:remind-expiring', function (Notifier $notifier) {
    // one reminder per end date: 3 days before (1 day for short packages like Free)
    $ads = Listing::live()->with(['user', 'plan'])->whereNull('expiry_reminded_at')
        ->whereNotNull('expires_at')->where('expires_at', '<=', now()->addDays(3))->get()
        ->filter(fn (Listing $l) => $l->expires_at->lte(now()->addDays($l->reminderLeadDays())));
    foreach ($ads as $l) {
        $left = max(1, (int) round(now()->diffInHours($l->expires_at) / 24));
        $when = $left === 1 ? 'tomorrow' : "in {$left} days";
        $notifier->toUser($l->user, "Your ad {$l->ref} ends {$when}", 'Your ad ends soon', [
            "{$l->title} ({$l->ref}) ends {$when}, on {$l->expires_at->format('d M Y, g:i A')}.",
            'It has had ' . number_format((int) $l->views) . ' views so far.',
            'Still selling? Contact us to renew it or upgrade to a bigger package for more buyers.',
        ], 'View my ads', route('my-ads'),
            "Your Trilink ad {$l->ref} ends {$when}. Still selling? Contact us to renew or upgrade.");
        $l->forceFill(['expiry_reminded_at' => now()])->saveQuietly();
    }
    $this->info($ads->count() . ' reminders sent.');
})->purpose('Email sellers once, shortly before their ad ends');

Artisan::command('otp:prune', function () {
    $n = OtpCode::where('created_at', '<', now()->subDay())->delete();
    $this->info("{$n} old codes removed.");
})->purpose('Delete old login codes');

Schedule::command('ads:expire')->everyFifteenMinutes();
Schedule::command('ads:remind-expiring')->hourly();
Schedule::command('otp:prune')->daily();
// queued jobs (e.g. price drop alerts) are processed by the same cron, without a long-running worker
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
