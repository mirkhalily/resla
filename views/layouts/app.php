<?php
// ═══ تم فعال رابط کاربری ═══
$__theme = \App\Models\Setting::get()['ui_theme'] ?? 'teal';
if (!in_array($__theme, ['teal', 'navy', 'violet'], true)) { $__theme = 'teal'; }
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'سامانه معرفی نامه') ?> - <?= e(cfg('app_name')) ?></title>

    <?php $__v = e(APP_VERSION); ?>
    <link href="/assets/css/bootstrap.rtl.min.css?v=<?= $__v ?>" rel="stylesheet">
    <link href="/assets/css/bootstrap-icons.css?v=<?= $__v ?>" rel="stylesheet">
    <link href="/assets/css/persian-datepicker.css?v=<?= $__v ?>" rel="stylesheet">
    <link href="/assets/css/app.css?v=<?= $__v ?>" rel="stylesheet">
    <script>
        // بازیابی وضعیت منوی کناری قبل از رندر (جلوگیری از پرش)
        try {
            if (localStorage.getItem('resla-sidebar') === '1' && window.innerWidth > 768) {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) { }
    </script>
    <style>
        /* ═══ ساختار برای چسبیدن footer به پایین ═══ */
        html, body {
            height: 100%;
        }
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
        }
        .main-wrapper {
            display: flex;
            flex-direction: column;
            flex: 1;
            margin-right: var(--sidebar-width);
            min-height: 100vh;
        }
        .main-content-inner {
            flex: 1;
            padding: 20px;
        }
        @media (max-width: 768px) {
            .main-wrapper { margin-right: 0; }
        }

        /* ═══ Footer ═══ */
        .app-footer {
            margin-top: 30px;
            padding: 16px 20px;
            text-align: center;
            font-size: 11px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            background: #fff;
            line-height: 1.8;
        }
        .app-footer .footer-line1 {
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
            font-size: 12px;
        }
        .app-footer .footer-line2 {
            font-size: 10px;
            direction: ltr;
            display: inline-block;
            color: #94a3b8;
            letter-spacing: 0.3px;
        }
        .app-footer .footer-version { margin-top: 6px; }
        .app-footer .version-chip {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 999px;
            background: var(--accent-softer, #f2f8f8);
            color: var(--accent, #0e6e74);
            border: 1px solid var(--accent-soft, #e7f2f3);
            font-size: 10px;
            font-weight: 600;
        }
        @media print {
            .app-footer { display: none !important; }
        }
    </style>
</head>
<body class="theme-<?= e($__theme) ?>">

<?php require __DIR__ . '/partials/sidebar.php'; ?>

<div class="main-wrapper">
    <div class="main-content-inner">
        <?php require __DIR__ . '/partials/navbar.php'; ?>
        <?php require __DIR__ . '/partials/flash.php'; ?>

        <?= $content ?>
    </div>

    <footer class="app-footer">
        <div class="footer-line1">
            حوزه فناوری اطلاعات و ارتباطات دانشگاه آزاد اسلامی یزد
        </div>
        <div class="footer-line2">
            Copyright © 2026-2036 Information Technology of IAUYazd All Rights Reserved. Developer: Mirkhalili
        </div>
        <div class="footer-version">
            <span class="version-chip">
                <i class="bi bi-box-seam me-1"></i>
                نسخهٔ <?= e(fa_digits(APP_VERSION)) ?>
            </span>
        </div>
    </footer>
</div>

<script src="/assets/js/jquery.min.js?v=<?= $__v ?>"></script>
<script src="/assets/js/bootstrap.bundle.min.js?v=<?= $__v ?>"></script>
<script src="/assets/js/chart.umd.min.js?v=<?= $__v ?>"></script>
<script src="/assets/js/persian-datepicker.js?v=<?= $__v ?>"></script>
<script src="/assets/js/app.js?v=<?= $__v ?>"></script>
<script>
    if (window.initPersianDatepickers) window.initPersianDatepickers();
</script>
</body>
</html>