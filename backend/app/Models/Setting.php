<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Simple key/value site settings editable in the admin panel. */
class Setting extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'site_phone' => '0777922772',
        'site_whatsapp' => '94777922772',
        'support_hours' => 'Mon – Sat, 8.30 am – 6.00 pm',
        'facebook_url' => '',
        'bank_details' => "Bank: \nAccount name: Trilink Holdings\nAccount number: \nBranch: ",
        'auto_approve_free' => '0',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings');
    }
}
