<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Support\Phone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends SMS through the driver set in SMS_DRIVER:
 *  - log      : nothing is sent; the message goes to storage/logs and the sms_logs table (development)
 *  - notifylk : Notify.lk gateway (Sri Lanka). Set NOTIFYLK_USER_ID, NOTIFYLK_API_KEY, NOTIFYLK_SENDER_ID.
 */
class SmsService
{
    public function send(string $to, string $message): bool
    {
        $driver = config('services.sms.driver', 'log');
        $intl = Phone::international($to);

        try {
            if ($driver === 'notifylk') {
                $res = Http::timeout(10)->asForm()->post('https://app.notify.lk/api/v1/send', [
                    'user_id' => config('services.sms.notifylk.user_id'),
                    'api_key' => config('services.sms.notifylk.api_key'),
                    'sender_id' => config('services.sms.notifylk.sender_id'),
                    'to' => $intl,
                    'message' => $message,
                ]);
                $ok = $res->successful() && $res->json('status') === 'success';
                $this->record($intl, $message, $driver, $ok ? 'sent' : 'failed', $res->body());

                return $ok;
            }

            Log::info("[SMS to {$intl}] {$message}");
            $this->record($intl, $message, 'log', 'logged');

            return true;
        } catch (Throwable $e) {
            report($e);
            $this->record($intl, $message, $driver, 'failed', $e->getMessage());

            return false;
        }
    }

    private function record(string $to, string $message, string $driver, string $status, ?string $response = null): void
    {
        // never keep OTP codes readable in the database
        $safe = preg_replace('/\b\d{6}\b/', '******', $message);
        NotificationLog::create([
            'channel' => 'sms', 'to' => $to, 'message' => $safe, 'driver' => $driver, 'status' => $status,
            'response' => $response ? mb_substr($response, 0, 1000) : null,
        ]);
    }
}
