<?php
namespace App;

class Captcha
{
    private const CHARS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(): string
    {
        $length = (int) cfg('captcha_length', 5);
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        }
        $_SESSION['_captcha_code'] = $code;
        $_SESSION['_captcha_time'] = time();
        return $code;
    }

    public static function verify(?string $input): bool
    {
        if (empty($_SESSION['_captcha_code']) || empty($input)) {
            return false;
        }
        $expire = (int) cfg('captcha_expire_seconds', 300);
        if (time() - ($_SESSION['_captcha_time'] ?? 0) > $expire) {
            unset($_SESSION['_captcha_code'], $_SESSION['_captcha_time']);
            return false;
        }
        $ok = hash_equals($_SESSION['_captcha_code'], strtoupper(trim($input)));
        unset($_SESSION['_captcha_code'], $_SESSION['_captcha_time']);
        return $ok;
    }

    public static function render(): void
    {
        $code = self::generate();

        $width  = 200;
        $height = 60;

        $img = imagecreatetruecolor($width, $height);
        $bg  = imagecolorallocate($img, 245, 247, 250);
        imagefill($img, 0, 0, $bg);

        // خطوط نویز
        for ($i = 0; $i < 5; $i++) {
            $c = imagecolorallocate($img, random_int(180, 220), random_int(180, 220), random_int(180, 220));
            imageline($img, random_int(0, $width), random_int(0, $height),
                          random_int(0, $width), random_int(0, $height), $c);
        }

        // نقاط نویز
        for ($i = 0; $i < 80; $i++) {
            $c = imagecolorallocate($img, random_int(150, 210), random_int(150, 210), random_int(150, 210));
            imagesetpixel($img, random_int(0, $width), random_int(0, $height), $c);
        }

        // متن
        $fontFile = cfg('fonts_path', __DIR__ . '/../assets/fonts') . '/Vazirmatn-Bold.ttf';
        $len = strlen($code);
        $step = (int) (($width - 30) / $len);

        for ($i = 0; $i < $len; $i++) {
            $color = imagecolorallocate($img, random_int(20, 80), random_int(20, 80), random_int(20, 80));
            $x = 15 + ($i * $step);
            $y = random_int(15, 30);

            if (function_exists('imagettftext') && file_exists($fontFile)) {
                imagettftext($img, 24, random_int(-15, 15), $x, $y + 20, $color, $fontFile, $code[$i]);
            } else {
                // fallback به فونت داخلی
                imagestring($img, 5, $x, $y, $code[$i], $color);
            }
        }

        header('Content-Type: image/png');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        imagepng($img);
        imagedestroy($img);
    }
}