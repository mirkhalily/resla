<?php
namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\AuditLog;
use App\Database;
use App\Models\User;
use App\Totp;

class TwoFactorController
{
    /** نمایش صفحه‌ی فعال‌سازی 2FA */
    public function setup(): void
    {
        $user = Auth::user();

        // اگر قبلاً فعال است
        if ($user['two_factor_enabled']) {
            view_layout('app', 'profile.2fa-manage', ['title' => 'مدیریت 2FA']);
            return;
        }

        // ساخت secret جدید (در session نگه داریم تا تأیید شود)
        if (empty($_SESSION['_2fa_setup_secret'])) {
            $_SESSION['_2fa_setup_secret'] = Totp::generateSecret();
        }
        $secret = $_SESSION['_2fa_setup_secret'];

        $otpauthUrl = Totp::getOtpauthUrl($secret, $user['username'], cfg('app_name'));
        $qrUrl = 'https://chart.googleapis.com/chart?chs=200x200&chld=M|0&cht=qr&chl='
               . urlencode($otpauthUrl);

        view_layout('app', 'profile.2fa-setup', [
            'secret'    => $secret,
            'qrUrl'     => $qrUrl,
            'otpauthUrl'=> $otpauthUrl,
            'title'     => 'فعال‌سازی 2FA',
        ]);
    }

    /** تأیید کد و فعال‌سازی */
    public function enable(): void
    {
        Csrf::check();
        $user = Auth::user();
        $secret = $_SESSION['_2fa_setup_secret'] ?? '';
        $code = trim((string) post('code', ''));

        if (!$secret) {
            Flash::error('نشست منقضی شده. صفحه را دوباره بارگذاری کنید.');
            redirect('/profile/2fa/setup');
        }

        if (!Totp::verify($secret, $code)) {
            Flash::error('کد نامعتبر است. دوباره تلاش کنید.');
            AuditLog::record('2fa.enable_failed', 'User', (int) $user['id'], null, null, 'fail');
            redirect('/profile/2fa/setup');
        }

        // ساخت recovery codes
        $recoveryCodes = Totp::generateRecoveryCodes(8);
        $recoveryJson  = json_encode(
            array_map(fn($c) => password_hash($c, PASSWORD_BCRYPT), $recoveryCodes),
            JSON_UNESCAPED_UNICODE
        );

        Database::execute(
            "UPDATE users SET two_factor_secret = :s, two_factor_enabled = TRUE,
                              two_factor_recovery_codes = :r
             WHERE id = :id",
            ['s' => $secret, 'r' => $recoveryJson, 'id' => $user['id']]
        );

        unset($_SESSION['_2fa_setup_secret']);

        AuditLog::record('2fa.enabled', 'User', (int) $user['id'], null, null, 'success', 'فعال‌سازی 2FA');

        // نمایش recovery codes یک‌بار
        $_SESSION['_2fa_recovery_codes'] = $recoveryCodes;
        redirect('/profile/2fa/recovery-codes');
    }

    /** نمایش کدهای بازیابی */
    public function showRecoveryCodes(): void
    {
        $codes = $_SESSION['_2fa_recovery_codes'] ?? [];
        unset($_SESSION['_2fa_recovery_codes']);

        if (empty($codes)) {
            redirect('/profile/2fa/manage');
        }

        view_layout('app', 'profile.2fa-recovery', [
            'codes' => $codes,
            'title' => 'کدهای بازیابی',
        ]);
    }

    /** غیرفعال‌سازی 2FA */
    public function disable(): void
    {
        Csrf::check();
        $user = Auth::user();

        $password = (string) post('password', '');
        if (!password_verify($password, $user['password'])) {
            Flash::error('رمز عبور صحیح نیست.');
            redirect('/profile/2fa/manage');
        }

        Database::execute(
            "UPDATE users SET two_factor_secret = NULL, two_factor_enabled = FALSE,
                              two_factor_recovery_codes = NULL
             WHERE id = :id",
            ['id' => $user['id']]
        );

        AuditLog::record('2fa.disabled', 'User', (int) $user['id'], null, null, 'success', 'غیرفعال‌سازی 2FA');
        Flash::success('2FA غیرفعال شد.');
        redirect('/dashboard');
    }

    /** مرحله‌ی چالش در ورود (بعد از password) */
    public function challenge(): void
    {
        if (empty($_SESSION['_2fa_pending_user_id'])) {
            redirect('/login');
        }
        view('auth.2fa-challenge', ['title' => 'تأیید دو مرحله‌ای']);
    }

    /** تأیید کد در ورود */
    public function verifyLogin(): void
    {
        Csrf::check();
        $userId = $_SESSION['_2fa_pending_user_id'] ?? null;
        if (!$userId) redirect('/login');

        $user = User::find((int) $userId);
        if (!$user || !$user['two_factor_enabled']) {
            redirect('/login');
        }

        $code = trim((string) post('code', ''));

        // بررسی کد TOTP
        if (Totp::verify($user['two_factor_secret'], $code)) {
            $this->completeLogin($user);
            return;
        }

        // بررسی recovery code
        $recoveryJson = $user['two_factor_recovery_codes'] ?? '';
        $hashes = $recoveryJson ? (json_decode($recoveryJson, true) ?: []) : [];
        foreach ($hashes as $idx => $hash) {
            if (password_verify($code, $hash)) {
                // حذف کد استفاده‌شده
                unset($hashes[$idx]);
                Database::execute(
                    "UPDATE users SET two_factor_recovery_codes = :r WHERE id = :id",
                    ['r' => json_encode(array_values($hashes)), 'id' => $user['id']]
                );
                AuditLog::record('2fa.recovery_used', 'User', (int) $user['id'], null, null, 'success', 'استفاده از کد بازیابی');
                $this->completeLogin($user);
                return;
            }
        }

        AuditLog::record('2fa.verify_failed', 'User', (int) $user['id'], null, null, 'fail');
        Flash::error('کد نامعتبر است.');
        redirect('/2fa/challenge');
    }

    private function completeLogin(array $user): void
    {
        unset($_SESSION['_2fa_pending_user_id']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['_last_regen'] = time();

        AuditLog::record('auth.login_2fa', 'User', (int) $user['id'], null, null, 'success', 'ورود با 2FA');

        redirect('/dashboard');
    }
}