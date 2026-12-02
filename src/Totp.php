<?php
namespace App;

/**
 * TOTP (RFC 6238) — بدون نیاز به هیچ کتابخانه
 * سازگار با Google Authenticator, Authy, Microsoft Authenticator, ...
 */
class Totp
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const DIGITS = 6;
    private const PERIOD = 30;

    /**
     * تولید secret تصادفی (Base32، ۳۲ کاراکتر = ۱۶۰ بیت)
     */
    public static function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * تولید کد ۶ رقمی برای یک زمان مشخص
     */
    public static function getCode(string $secret, ?int $time = null): string
    {
        $time = $time ?? time();
        $counter = (int) floor($time / self::PERIOD);

        $binary = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binary, self::base32Decode($secret), true);

        $offset = ord($hash[strlen($hash) - 1]) & 0xf;
        $code = (
                ((ord($hash[$offset])     & 0x7f) << 24) |
                ((ord($hash[$offset + 1]) & 0xff) << 16) |
                ((ord($hash[$offset + 2]) & 0xff) << 8)  |
                 (ord($hash[$offset + 3]) & 0xff)
            ) % (10 ** self::DIGITS);

        return str_pad((string) $code, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * تأیید کد — با پنجره‌ی ±۱ (۳۰ ثانیه قبل و بعد)
     */
    public static function verify(string $secret, string $code, int $window = 1): bool
    {
        $code = trim($code);
        if (!preg_match('/^\d{6}$/', $code)) return false;

        $now = time();
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::getCode($secret, $now + ($i * self::PERIOD)), $code)) {
                return true;
            }
        }
        return false;
    }

    /**
     * ساخت URL otpauth:// برای QR
     */
    public static function getOtpauthUrl(string $secret, string $accountName, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($accountName)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /**
     * Base32 decode (RFC 4648)
     */
    private static function base32Decode(string $input): string
    {
        $input = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0; $i < strlen($input); $i++) {
            $val = strpos(self::BASE32, $input[$i]);
            if ($val === false) continue;
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xff);
            }
        }
        return $output;
    }

    /**
     * ساخت کدهای بازیابی (Recovery Codes)
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = sprintf(
                '%s-%s-%s',
                strtoupper(bin2hex(random_bytes(2))),
                strtoupper(bin2hex(random_bytes(2))),
                strtoupper(bin2hex(random_bytes(2)))
            );
        }
        return $codes;
    }
}