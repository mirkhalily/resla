<?php
$_SESSION['_old'] = $_SESSION['_old'] ?? [];
$old = $_SESSION['_old'];
unset($_SESSION['_old']);

$settings    = \App\Models\Setting::get();
$logo        = $settings['letter_logo_path'] ?? null;
$logoExists  = $logo && file_exists(__DIR__ . '/../../' . $logo);
$appName     = cfg('app_name');
$showCaptcha = $showCaptcha ?? false;
$failedAttempts = $failedAttempts ?? 0;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        @font-face {
            font-family: 'Vazirmatn';
            src: url('/assets/fonts/Vazirmatn-Regular.ttf') format('truetype');
            font-weight: 400;
            font-display: swap;
        }
        @font-face {
            font-family: 'Vazirmatn';
            src: url('/assets/fonts/Vazirmatn-Bold.ttf') format('truetype');
            font-weight: 700;
            font-display: swap;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; min-height: 100%; }

        body {
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 20px 80px;
            direction: rtl;
            color: #1e293b;
        }

        .login-wrapper { width: 100%; max-width: 420px; }

        .login-card {
            background: #fff;
            border-radius: 18px;
            padding: 38px 32px 28px;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.45);
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header { text-align: center; margin-bottom: 24px; }

        .login-logo {
            max-height: 75px;
            max-width: 180px;
            margin-bottom: 14px;
            object-fit: contain;
        }

        .login-logo-icon {
            font-size: 54px;
            color: #1e293b;
            margin-bottom: 10px;
            display: block;
        }

        .login-title {
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px;
            line-height: 1.4;
        }

        .login-subtitle {
            font-size: 13px;
            color: #64748b;
            margin: 0;
        }

        .form-group { margin-bottom: 16px; }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.15s;
            background: #fff;
            color: #1e293b;
        }

        .form-input::placeholder { color: #94a3b8; }

        .form-input:focus {
            outline: none;
            border-color: #1e293b;
            box-shadow: 0 0 0 3px rgba(30, 41, 59, 0.1);
        }

        .captcha-row {
            display: flex;
            gap: 10px;
            align-items: stretch;
        }

        .captcha-row .form-input {
            flex: 1;
            text-align: center;
            letter-spacing: 5px;
            font-weight: 700;
            font-size: 17px;
            text-transform: uppercase;
            padding: 8px 14px;
        }

        .captcha-image {
            width: 135px;
            height: 46px;
            object-fit: cover;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            cursor: pointer;
            background: #f1f5f9;
        }

        .captcha-image:hover { border-color: #64748b; }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #1e293b, #334155);
            color: #fff;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
            margin-top: 6px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #0f172a, #1e293b);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .login-footer {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
        }

        .alert {
            padding: 11px 15px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.6;
        }
        .alert-danger  { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-info    { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }

        .captcha-hint {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            padding: 10px 14px;
            border-radius: 9px;
            font-size: 12px;
            margin-bottom: 14px;
            line-height: 1.6;
        }

        .text-danger { color: #dc2626; }

        /* ═══ Footer (fixed at bottom) ═══ */
        .login-page-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            padding: 12px 20px;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.7);
            background: rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(6px);
            line-height: 1.7;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            direction: rtl;
        }
        .login-page-footer .l1 {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            margin-bottom: 3px;
            font-size: 11px;
        }
        .login-page-footer .l2 {
            direction: ltr;
            font-size: 9px;
            color: rgba(255, 255, 255, 0.55);
            letter-spacing: 0.3px;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <?php if ($logoExists): ?>
                    <img src="/<?= e($logo) ?>" class="login-logo" alt="لوگو">
                <?php else: ?>
                    <i class="bi bi-building-fill login-logo-icon"></i>
                <?php endif; ?>
                <h1 class="login-title"><?= e($appName) ?></h1>
                <p class="login-subtitle">ورود به پنل مدیریت</p>
            </div>

            <?php render_flashes(); ?>

            <form method="POST" action="/login" autocomplete="off">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label">نام کاربری <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-input"
                           value="<?= e($old['username'] ?? '') ?>"
                           placeholder="نام کاربری خود را وارد کنید" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label">رمز عبور <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-input"
                           placeholder="رمز عبور خود را وارد کنید" required>
                </div>

                <?php if ($showCaptcha): ?>
                    <div class="captcha-hint">
                        <i class="bi bi-shield-exclamation"></i>
                        به دلیل <strong><?= (int) $failedAttempts ?></strong> تلاش ناموفق، لطفاً کد امنیتی را وارد کنید.
                    </div>
                    <?php require __DIR__ . '/captcha.php'; ?>
                <?php endif; ?>

                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-left"></i> ورود به سامانه
                </button>
            </form>

            <div class="login-footer">
                <i class="bi bi-shield-lock"></i>
                این سامانه با Rate limit و لاگ امنیتی محافظت می‌شود
            </div>
        </div>
    </div>

    <!-- ═══ Footer ═══ -->
    <div class="login-page-footer">
        <div class="l1">حوزه فناوری اطلاعات و ارتباطات دانشگاه آزاد اسلامی یزد</div>
        <div class="l2">Copyright © 2026-2036 Information Technology of IAUYazd All Rights Reserved. Developer: Mirkhalili</div>
    </div>
</body>
</html>