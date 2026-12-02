<?php
namespace App;

class NationalId
{
    private const INVALID = [
        '0000000000','1111111111','2222222222','3333333333','4444444444',
        '5555555555','6666666666','7777777777','8888888888','9999999999',
    ];

    public static function normalize(?string $id): string
    {
        if (!$id) return '';
        $id = strtr($id, [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4',
            '۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        ]);
        return preg_replace('/\D/', '', $id) ?? '';
    }

    public static function isValid(?string $id): bool
    {
        if (!$id) return false;
        $id = self::normalize($id);
        if (!preg_match('/^\d{10}$/', $id)) return false;
        if (in_array($id, self::INVALID, true)) return false;

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $id[$i]) * (10 - $i);
        }
        $r = $sum % 11;
        $check = (int) $id[9];

        return ($r < 2 && $check === $r) || ($r >= 2 && $check === 11 - $r);
    }

    public static function mask(string $id): string
    {
        if (strlen($id) < 10) return $id;
        return '***' . substr($id, 3, 3) . '***' . substr($id, -1);
    }
}