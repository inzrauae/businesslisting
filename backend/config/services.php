<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /* How the site sends login codes and alerts: mail (for now) or sms (once an SMS account is ready). */
    'notify' => [
        'channel' => env('NOTIFY_CHANNEL', 'mail'),
    ],

    /* SMS settings, used only when NOTIFY_CHANNEL=sms. SMS_DRIVER=log (testing) or notifylk (live). */
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'notifylk' => [
            'user_id' => env('NOTIFYLK_USER_ID'),
            'api_key' => env('NOTIFYLK_API_KEY'),
            'sender_id' => env('NOTIFYLK_SENDER_ID', 'NotifyDEMO'),
        ],
    ],

    /* Told about every new ad and contact message (comma separated). Phones are used only in SMS mode. */
    'admin_alert_emails' => env('ADMIN_ALERT_EMAILS', ''),
    'admin_alert_phones' => env('ADMIN_ALERT_PHONES', ''),

    /* First admin account, created by the AdminSeeder / installer. */
    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@trilink.lk'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /* One-time web installer for hosts without SSH: /install?token=... (leave empty to disable). */
    'install_token' => env('INSTALL_TOKEN', ''),

];
