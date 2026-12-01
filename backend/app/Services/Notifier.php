<?php

namespace App\Services;

use App\Mail\NoticeMail;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends every message the site produces, by email or SMS.
 *
 * NOTIFY_CHANNEL=mail (default): emails from MAIL_FROM_ADDRESS (noreply@...). Users log in with their email.
 * NOTIFY_CHANNEL=sms           : SMS through SmsService. Users log in with their mobile number.
 */
class Notifier
{
    public function __construct(private SmsService $sms) {}

    public static function channel(): string
    {
        return config('services.notify.channel') === 'sms' ? 'sms' : 'mail';
    }

    /**
     * @param  string  $subject  email subject
     * @param  string  $heading  big title in the email
     * @param  string[]  $lines  paragraphs
     * @param  string  $smsText  short version used when the channel is SMS
     */
    public function toUser(?User $user, string $subject, string $heading, array $lines, ?string $actionText = null, ?string $actionUrl = null, ?string $smsText = null): bool
    {
        if (! $user) {
            return false;
        }
        if (self::channel() === 'sms') {
            return $user->phone ? $this->sms->send($user->phone, $smsText ?? $this->flatten($heading, $lines, $actionUrl)) : false;
        }

        return $user->email ? $this->email($user->email, $subject, $heading, $lines, $actionText, $actionUrl) : false;
    }

    /** Alerts for the site owners (new ads, contact messages). */
    public function toAdmins(string $subject, array $lines, ?string $actionUrl = null): void
    {
        $list = fn (string $key) => array_filter(array_map('trim', explode(',', (string) config("services.{$key}"))));

        foreach ($list('admin_alert_emails') as $email) {
            $this->email($email, $subject, $subject, $lines, 'Open admin panel', $actionUrl);
        }
        if (self::channel() === 'sms') {
            foreach ($list('admin_alert_phones') as $phone) {
                $this->sms->send($phone, $subject);
            }
        }
    }

    /** Login code, by email or SMS depending on the channel. */
    public function code(string $target, string $code, int $minutes): bool
    {
        if (self::channel() === 'sms') {
            return $this->sms->send($target, "Your Trilink Holdings code is {$code}. It expires in {$minutes} minutes. Do not share it with anyone.");
        }

        return $this->email($target, "Your Trilink login code: {$code}", 'Your login code', [
            "Enter this code on the Trilink Holdings website to continue. It expires in {$minutes} minutes.",
            'If you did not ask for this code, you can ignore this email. Never share the code with anyone, including people who say they are from Trilink.',
        ], code: $code);
    }

    public function email(string $to, string $subject, string $heading, array $lines = [], ?string $actionText = null, ?string $actionUrl = null, ?string $code = null): bool
    {
        $driver = (string) config('mail.default');
        try {
            Mail::to($to)->send(new NoticeMail($subject, $heading, $lines, $actionText, $actionUrl, $code));
            $this->log('mail', $to, $subject, implode(' ', $lines), $driver, $driver === 'log' ? 'logged' : 'sent');

            return true;
        } catch (Throwable $e) {
            report($e);
            $this->log('mail', $to, $subject, implode(' ', $lines), $driver, 'failed', $e->getMessage());

            return false;
        }
    }

    private function flatten(string $heading, array $lines, ?string $url): string
    {
        return mb_substr(trim($heading . '. ' . implode(' ', $lines) . ($url ? " {$url}" : '')), 0, 300);
    }

    private function log(string $channel, string $to, ?string $subject, string $message, string $driver, string $status, ?string $response = null): void
    {
        // never keep login codes readable in the database
        $mask = fn (?string $s) => $s === null ? null : preg_replace('/\b\d{6}\b/', '******', $s);
        NotificationLog::create([
            'channel' => $channel, 'to' => $to, 'subject' => $mask($subject), 'message' => mb_substr($mask($message), 0, 2000),
            'driver' => $driver, 'status' => $status, 'response' => $response ? mb_substr($response, 0, 1000) : null,
        ]);
    }
}
