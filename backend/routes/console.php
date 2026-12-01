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

Artisan::command('ads:expire', function () {
    $n = Listing::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now())
        ->update(['status' => 'expired']);
    if ($n) {
        SiteData::forget();
    }
    $this->info("{$n} ads expired.");
})->purpose('Mark ads whose package period has ended as expired');

Artisan::command('ads:remind-expiring', function (Notifier $notifier) {
    // one reminder, about 2 days before the ad ends
    $ads = Listing::live()->with('user')->whereBetween('expires_at', [now()->addDays(2), now()->addDays(2)->addHour()])->get();
    foreach ($ads as $l) {
        $notifier->toUser($l->user, "Your ad {$l->ref} ends on {$l->expires_at->format('d M')}", 'Your ad ends soon', [
            "{$l->title} ({$l->ref}) ends on {$l->expires_at->format('d M Y')}.",
            'Still selling? Contact us to renew it or upgrade to a bigger package for more buyers.',
        ], 'Contact us', route('contact'),
            "Your Trilink ad {$l->ref} ends on {$l->expires_at->format('d M')}. Still selling? Call us to renew or upgrade.");
    }
    $this->info($ads->count() . ' reminders sent.');
})->purpose('Remind sellers before their ad expires');

Artisan::command('otp:prune', function () {
    $n = OtpCode::where('created_at', '<', now()->subDay())->delete();
    $this->info("{$n} old codes removed.");
})->purpose('Delete old login codes');

Schedule::command('ads:expire')->everyFifteenMinutes();
Schedule::command('ads:remind-expiring')->hourly();
Schedule::command('otp:prune')->daily();
// queued jobs (e.g. price drop alerts) are processed by the same cron, without a long-running worker
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
