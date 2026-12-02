<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'سامانه معرفی نامه') ?> - <?= e(cfg('app_name')) ?></title>

    <link href="/assets/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="/assets/css/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/persian-datepicker.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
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
        @media print {
            .app-footer { display: none !important; }
        }
    </style>
</head>
<body>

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
    </footer>
</div>

<script src="/assets/js/jquery.min.js"></script>
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/chart.umd.min.js"></script>
<script src="/assets/js/persian-datepicker.js"></script>
<script src="/assets/js/app.js"></script>
<script>
    if (window.initPersianDatepickers) window.initPersianDatepickers();
</script>
</body>
</html>