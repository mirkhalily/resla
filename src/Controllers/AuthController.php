<?php
namespace App\Controllers;

use App\Auth;
use App\Captcha;
use App\Csrf;
use App\Flash;
use App\RateLimiter;
use App\AuditLog;

class AuthController
{
    /** تعداد تلاش‌های مجاز قبل از نمایش CAPTCHA */
    private const CAPTCHA_AFTER_ATTEMPTS = 3;

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }

        view('auth.login', [
            'showCaptcha'     => $this->needsCaptcha(),
            'failedAttempts'  => (int) ($_SESSION['_login_attempts'] ?? 0),
        ]);
    }

    public function login(): void
    {
        Csrf::check();

        $ip = client_ip();

        // ═══════════════════════════════════════════════
        // ۱) Rate limit IP (پشتیبان امنیتی)
        // ═══════════════════════════════════════════════
        if (RateLimiter::tooMany("login-ip:{$ip}", 20, 3600)) {
            Flash::error('تعداد تلاش‌ها از این IP بیش از حد مجاز است. کمی بعد تلاش کنید.');
            redirect('/login');
        }

        // ═══════════════════════════════════════════════
        // ۲) بررسی CAPTCHA (فقط اگر لازم است)
        // ═══════════════════════════════════════════════
        if ($this->needsCaptcha()) {
            $captchaInput = (string) post('captcha', '');
            if (!Captcha::verify($captchaInput)) {
                $this->incrementFailedAttempts();
                RateLimiter::hit("login-ip:{$ip}", 3600);
                Flash::error('کد امنیتی صحیح نیست.');
                redirect('/login');
            }
        }

        // ═══════════════════════════════════════════════
        // ۳) ورودی‌ها
        // ═══════════════════════════════════════════════
        $username = trim((string) post('username', ''));
        $password = (string) post('password', '');

        if ($username === '' || $password === '') {
            $this->incrementFailedAttempts();
            Flash::error('نام کاربری و رمز عبور الزامی است.');
            redirect('/login');
        }

        // ═══════════════════════════════════════════════
        // ۴) تلاش برای ورود
        // ═══════════════════════════════════════════════
        $result = Auth::attempt($username, $password, $ip);

        if (!$result['ok']) {
            $this->incrementFailedAttempts();
            RateLimiter::hit("login-ip:{$ip}", 3600);
            Flash::error($result['error']);
            redirect('/login');
        }

        // ═══════════════════════════════════════════════
        // ۵) موفق — پاکسازی
        // ═══════════════════════════════════════════════
        unset($_SESSION['_login_attempts']);
        RateLimiter::clear("login-ip:{$ip}");

        if (!empty($result['need_2fa'])) {
            redirect('/2fa/challenge');
        }

        redirect('/dashboard');
    }

    public function logout(): void
    {
        Csrf::check();
        AuditLog::record('auth.logout', 'User', (int) ($_SESSION['user_id'] ?? 0));
        Auth::logout();
        redirect('/login');
    }

    public function captcha(): void
    {
        Captcha::render();
    }

    // ═══════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════

    private function needsCaptcha(): bool
    {
        return ((int) ($_SESSION['_login_attempts'] ?? 0)) >= self::CAPTCHA_AFTER_ATTEMPTS;
    }

    private function incrementFailedAttempts(): void
    {
        $_SESSION['_login_attempts'] = ((int) ($_SESSION['_login_attempts'] ?? 0)) + 1;
    }
}