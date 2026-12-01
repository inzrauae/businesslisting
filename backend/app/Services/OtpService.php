<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** One-time login codes. $target is an email address (mail channel) or a mobile number (sms channel). */
class OtpService
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 30;
    public const MAX_PER_HOUR = 5;

    public function __construct(private Notifier $notifier) {}

    public function send(string $target, ?string $ip = null): void
    {
        $field = Notifier::channel() === 'sms' ? 'phone' : 'email';
        $last = OtpCode::where('target', $target)->latest('id')->first();
        if ($last && $last->created_at->diffInSeconds(now()) < self::RESEND_SECONDS) {
            throw ValidationException::withMessages([$field => 'Please wait a few seconds before asking for a new code.']);
        }
        if (OtpCode::where('target', $target)->where('created_at', '>', now()->subHour())->count() >= self::MAX_PER_HOUR) {
            throw ValidationException::withMessages([$field => 'Too many codes requested. Please try again in an hour.']);
        }

        $code = (string) random_int(100000, 999999);
        OtpCode::where('target', $target)->whereNull('used_at')->update(['used_at' => now()]); // older codes stop working
        OtpCode::create([
            'target' => $target,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'ip' => $ip,
        ]);

        if (! $this->notifier->code($target, $code, self::TTL_MINUTES)) {
            throw ValidationException::withMessages([$field => 'We could not send the code right now. Please try again in a minute.']);
        }
    }

    public function verify(string $target, string $code): bool
    {
        $otp = OtpCode::where('target', $target)->whereNull('used_at')
            ->where('expires_at', '>', now())->latest('id')->first();
        if (! $otp) {
            return false;
        }
        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->update(['used_at' => now()]);

            return false;
        }
        $otp->increment('attempts');
        if (! Hash::check($code, $otp->code_hash)) {
            return false;
        }
        $otp->update(['used_at' => now()]);

        return true;
    }
}
