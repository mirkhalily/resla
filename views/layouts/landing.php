<?php
// ═══ لایوت صفحهٔ اصلی عمومی (بدون ورود) ═══
$__logo = $logo ?? null;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'خانه') ?> - <?= e(cfg('app_name')) ?></title>

    <?php $__v = e(APP_VERSION); ?>
    <link href="/assets/css/bootstrap.rtl.min.css?v=<?= $__v ?>" rel="stylesheet">
    <link href="/assets/css/bootstrap-icons.css?v=<?= $__v ?>" rel="stylesheet">
    <link href="/assets/css/app.css?v=<?= $__v ?>" rel="stylesheet">
</head>
<body class="landing-body">

    <?= $content ?>

    <script src="/assets/js/bootstrap.bundle.min.js?v=<?= $__v ?>"></script>
</body>
</html>
