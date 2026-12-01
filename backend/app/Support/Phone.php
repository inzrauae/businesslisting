<?php

namespace App\Support;

/** Sri Lankan mobile numbers, stored as 07XXXXXXXX. */
class Phone
{
    public static function normalize(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if (str_starts_with($d, '94') && strlen($d) === 11) {
            $d = '0' . substr($d, 2);
        } elseif (strlen($d) === 9 && str_starts_with($d, '7')) {
            $d = '0' . $d;
        }

        return preg_match('/^07\d{8}$/', $d) ? $d : null;
    }

    /** 94XXXXXXXXX: the format SMS gateways and wa.me links use. */
    public static function international(string $phone): string
    {
        return '94' . substr(self::normalize($phone) ?? $phone, 1);
    }

    public static function display(?string $phone): string
    {
        $p = self::normalize($phone) ?? (string) $phone;

        return strlen($p) === 10 ? substr($p, 0, 3) . ' ' . substr($p, 3, 3) . ' ' . substr($p, 6) : $p;
    }
}
