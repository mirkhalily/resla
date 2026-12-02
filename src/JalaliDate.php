<?php
namespace App;

class JalaliDate
{
    /** میلادی → شمسی */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100))
              + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * ((int)($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $jy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int)($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int)(($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }

    /** شمسی → میلادی */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + (((int)($jy / 33)) * 8) + ((int)((($jy % 33) + 3) / 4)) + $jd
              + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * ((int)($days / 146097));
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * ((int)(--$days / 36524));
            $days %= 36524;
            if ($days >= 365) $days++;
        }
        $gy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $gy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $sal_a = [0,31,($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0) ? 29 : 28,
                  31,30,31,30,31,31,30,31,30,31];
        for ($gm = 0; $gm < 13 && $gd > $sal_a[$gm]; $gm++) {
            $gd -= $sal_a[$gm];
        }
        return [$gy, $gm, $gd];
    }

    /** نمایش تاریخ شمسی از datetime */
    public static function format($datetime, string $format = 'Y/m/d'): string
    {
        if (!$datetime) return '';
        $ts = is_numeric($datetime) ? (int)$datetime : strtotime((string)$datetime);
        if ($ts === false) return '';

        [$jy, $jm, $jd] = self::toJalali(
            (int) date('Y', $ts),
            (int) date('n', $ts),
            (int) date('j', $ts)
        );

        return strtr($format, [
            'Y' => sprintf('%04d', $jy),
            'm' => sprintf('%02d', $jm),
            'd' => sprintf('%02d', $jd),
            'H' => date('H', $ts),
            'i' => date('i', $ts),
            's' => date('s', $ts),
        ]);
    }

    /** تبدیل ۱۴۰۳/۰۵/۱۲ به Y-m-d میلادی */
    public static function parse(?string $jalali): ?string
    {
        if (!$jalali) return null;

        // تبدیل ارقام فارسی/عربی → لاتین
        $jalali = digits_to_latin(trim($jalali));

        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $jalali, $m)) {
            return null;
        }

        $jy = (int) $m[1];
        $jm = (int) $m[2];
        $jd = (int) $m[3];

        // اعتبارسنجی محدوده
        if ($jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
            return null;
        }

        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    /** امروز به شمسی */
    public static function today(string $format = 'Y/m/d'): string
    {
        return self::format(time(), $format);
    }
}