<?php
/**
 * صفحهٔ اصلی عمومی — لیست رستوران‌ها
 * @var array $restaurants
 * @var array $settings
 * @var string|null $logo
 */
$restaurants = $restaurants ?? [];
$settings    = $settings ?? [];
$uniName     = $settings['university_name'] ?? '';
$appName     = cfg('app_name');
?>
<!-- ═══ هدر: دکمهٔ ورود بالا گوشهٔ راست ═══ -->
<header class="lp-header">
    <div class="lp-header-inner">
        <a href="/login" class="lp-login-btn">
            <i class="bi bi-box-arrow-in-right"></i>
            ورود به سامانه
        </a>
        <div class="lp-brand">
            <?php if (!empty($logo)): ?>
                <img src="/<?= e($logo) ?>" alt="لوگو" class="lp-logo">
            <?php else: ?>
                <span class="lp-brand-icon"><i class="bi bi-building-fill"></i></span>
            <?php endif; ?>
            <div class="lp-brand-text">
                <strong><?= e($uniName) ?></strong>
                <small><?= e($appName) ?></small>
            </div>
        </div>
    </div>
</header>

<!-- ═══ هیرو ═══ -->
<section class="lp-hero">
    <div class="lp-hero-inner">
        <h1>رستوران‌های طرف قرارداد</h1>
        <p>
            فهرست رستوران‌های همکار با <?= e($uniName) ?> —
            برای دریافت معرفی‌نامهٔ غذا، وارد سامانه شوید.
        </p>

        <div class="lp-search">
            <i class="bi bi-search"></i>
            <input type="text" id="lpSearch" placeholder="جستجو در نام، آدرس یا تلفن رستوران‌ها…"
                   autocomplete="off">
        </div>

        <div class="lp-stats">
            <span class="lp-stat-chip">
                <i class="bi bi-shop"></i>
                <?= fa_digits(count($restaurants)) ?> رستوران فعال
            </span>
        </div>
    </div>
</section>

<!-- ═══ کارت‌های رستوران ═══ -->
<main class="lp-main">
    <?php if (!$restaurants): ?>
        <div class="lp-empty">
            <i class="bi bi-shop"></i>
            <p>در حال حاضر رستورانی ثبت نشده است.</p>
        </div>
    <?php else: ?>
        <div class="lp-grid" id="lpGrid">
            <?php foreach ($restaurants as $r): ?>
                <?php
                $name    = (string) ($r['name'] ?? '');
                $address = trim((string) ($r['address'] ?? ''));
                $phone   = trim((string) ($r['phone'] ?? ''));
                $initial = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
                ?>
                <div class="lp-card"
                     data-search="<?= e(mb_strtolower($name . ' ' . $address . ' ' . $phone, 'UTF-8')) ?>">
                    <div class="lp-card-avatar"><?= e($initial) ?></div>
                    <div class="lp-card-body">
                        <h3><?= e($name) ?></h3>
                        <?php if ($address !== ''): ?>
                            <p class="lp-card-line">
                                <i class="bi bi-geo-alt"></i>
                                <span><?= e($address) ?></span>
                            </p>
                        <?php endif; ?>
                        <?php if ($phone !== ''): ?>
                            <p class="lp-card-line">
                                <i class="bi bi-telephone"></i>
                                <a href="tel:<?= e($phone) ?>" class="lp-phone"><?= e(fa_digits($phone)) ?></a>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="lp-card-badge" title="فعال">
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="lp-empty lp-no-result" id="lpNoResult" style="display:none;">
            <i class="bi bi-search"></i>
            <p>نتیجه‌ای یافت نشد.</p>
        </div>
    <?php endif; ?>
</main>

<!-- ═══ فوتر ═══ -->
<footer class="lp-footer">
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

<script>
    (function () {
        var input = document.getElementById('lpSearch');
        if (!input) return;
        var grid = document.getElementById('lpGrid');
        var noResult = document.getElementById('lpNoResult');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var cards = grid ? grid.querySelectorAll('.lp-card') : [];
            var visible = 0;
            cards.forEach(function (card) {
                var hay = card.getAttribute('data-search') || '';
                var show = !q || hay.indexOf(q) !== -1;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (noResult) noResult.style.display = (q && visible === 0) ? '' : 'none';
        });
    })();
</script>
