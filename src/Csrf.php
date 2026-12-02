<?php
namespace App;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        if (empty($_SESSION['_csrf']) || empty($token)) return false;
        return hash_equals($_SESSION['_csrf'], $token);
    }

    public static function check(): void
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::verify($token)) {
            http_response_code(419);
            exit('توکن امنیتی نامعتبر است. صفحه را دوباره بارگذاری کنید.');
        }
    }
}