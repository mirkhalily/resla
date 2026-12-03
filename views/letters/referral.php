<?php
$settings = $settings ?? \App\Models\Setting::get();

$isPreview = !empty($preview) || empty($letter['id']) || (int) $letter['id'] === 0;

$backUrl = $isPreview
    ? '/admin/settings'
    : '/hr/letters/' . (int) $letter['id'];

// ═══════ جنسیت ═══════
$gender = $letter['gender_snapshot'] ?? null;
$genderTitle = match ($gender) {
    'male'   => 'آقای',
    'female' => 'خانم',
    default  => '',
};
$employeeName     = $letter['employee_name_snapshot'] ?? '';
$employeeFullName = trim($genderTitle . ' ' . $employeeName);

// ═══════ مدت اعتبار ═══════
$validity = [
    'enabled' => !empty($settings['letter_validity_enabled']),
    'days'    => max(0, (int) ($settings['letter_validity_days'] ?? 15)),
];

$expireDate   = '';
$validityNote = '';

if ($validity['enabled'] && $validity['days'] > 0) {
    $issueTs  = strtotime($letter['issue_date'] ?? date('Y-m-d'));
    $expireTs = $issueTs + ($validity['days'] * 86400);
    $expireDate   = jdate(date('Y-m-d', $expireTs));
    $validityNote = "این معرفی‌نامه از تاریخ صدور به مدت "
                  . fa_digits($validity['days'])
                  . " روز اعتبار دارد (تا تاریخ {$expireDate}).";
}

// ═══════ متغیرهای متن ═══════
$bodyVars = [
    '{employee_name}'      => $employeeName,
    '{employee_full_name}' => $employeeFullName,
    '{gender_title}'       => $genderTitle,
    '{gender}'             => $gender ?? '',
    '{personnel_code}'     => fa_digits($letter['national_id_snapshot'] ?? '—'),
    '{national_id}'        => fa_digits($letter['national_id_snapshot'] ?? ''),
    '{family_count}'       => fa_digits((int) ($letter['family_count_snapshot'] ?? 0)),
    '{amount_per_person}'  => money($letter['amount_per_person_snapshot'] ?? 0),
    '{total_amount}'       => money($letter['total_amount_snapshot'] ?? 0),
    '{restaurant_name}'    => $letter['restaurant_name'] ?? '',
    '{letter_number}'      => fa_digits($letter['letter_number'] ?? ''),
    '{letter_date}'        => jdate($letter['issue_date'] ?? ''),
    '{expire_date}'        => $expireDate,
];
$bodyText = strtr($settings['letter_body_template'] ?? '', $bodyVars);

// ═══════ نکات ═══════
$userNotes = array_filter(array_map('trim', explode("\n", $settings['letter_notes'] ?? '')));
$allNotes  = $validityNote !== ''
    ? array_merge([$validityNote], $userNotes)
    : $userNotes;

$greetingText = $settings['letter_greeting'] ?? 'مدیریت محترم رستوران';
$restaurantName = $letter['restaurant_name'] ?? '';
if ($restaurantName !== '' && !str_contains($greetingText, $restaurantName)) {
    $greetingText .= ' ' . $restaurantName;
}

// ═══════ پاورقی ═══════
$footerAddress = fa_digits($settings['letter_footer_address'] ?? '');
$footerPhone   = fa_digits($settings['letter_footer_phone'] ?? '');
$footerWebsite = $settings['letter_footer_website'] ?? '';
$footerEmail   = $settings['letter_footer_email'] ?? '';

$restaurantAddress = fa_digits($letter['restaurant_address'] ?? '');
$restaurantPhone   = fa_digits($letter['restaurant_phone'] ?? '');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= $isPreview ? 'پیش‌نمایش' : 'معرفی‌نامه' ?> <?= fa_digits($letter['letter_number']) ?></title>
    <style>
        @font-face { font-family:'Vazirmatn'; src:url('/assets/fonts/Vazirmatn-Regular.ttf') format('truetype'); }
        @font-face { font-family:'Vazirmatn'; src:url('/assets/fonts/Vazirmatn-Bold.ttf') format('truetype'); font-weight:bold; }

        /* ═══════════════════════════════════════════════════════════ */
        /* تعریف صفحه — صریح‌ترین و استانداردترین حالت                 */
        /* ═══════════════════════════════════════════════════════════ */
        @page {
            size: A5 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Vazirmatn', sans-serif;
            font-size: 10.5px;
            color: #111;
            line-height: 1.7;
            background: #e9eef5;
        }

        /* ═══ صفحه ═══ */
        .page {
            width: 148mm;
            height: 210mm;
            padding: 6mm 8mm;
            margin: 20px auto;
            background: #fff;
            box-shadow: 0 4px 20px rgba(0,0,0,.15);
            display: flex;
            flex-direction: column;
            position: relative;
            /* ⚡ هیچ چرخشی */
            transform: none;
            rotate: none;
        }

        /* ═══ سربرگ ═══ */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1.5px solid #222;
            padding-bottom: 4px;
            margin-bottom: 2px;
            gap: 10px;
            flex-shrink: 0;
        }
        .header .logo { width: 75px; text-align: right; flex-shrink: 0; }
        .header .logo img { max-width: 75px; max-height: 75px; display: block; }
        .header .org { text-align: center; flex: 1; padding: 0 8px; }
        .header .org h2 { margin: 0; font-size: 15px; font-weight: 700; }
        .header .org .sub { font-size: 11px; margin-top: 1px; }
        .header .meta {
            font-size: 10px;
            line-height: 1.8;
            white-space: nowrap;
            text-align: right;
            direction: rtl;
            flex-shrink: 0;
        }
        .header .meta strong { display: inline-block; min-width: 36px; text-align: right; }
        .header .meta .val { display: inline-block; direction: ltr; text-align: right; }

        .bismillah { text-align: center; font-weight: bold; margin: 10px 0 12px; font-size: 11px; flex-shrink: 0; }
        .recipient { font-weight: bold; margin: 5px 0; font-size: 13px; line-height: 1.6; flex-shrink: 0; }
        .salaam    { font-weight: bold; margin: 4px 0 6px; font-size: 11px; flex-shrink: 0; }

        .body-text {
            text-align: justify;
            margin: 5px 0;
            font-size: 13px;
            text-indent: 0.5cm;
            line-height: 1.85;
            flex-shrink: 0;
        }

        .notes-box {
            background: #f1f5f9;
            padding: 6px 10px;
            border-radius: 4px;
            margin-top: 12px;
            border-right: 3px solid #94a3b8;
            flex-shrink: 0;
        }
        .notes-box .notes-title { font-weight: bold; font-size: 10.5px; margin-bottom: 4px; color: #334155; }
        .notes-box ul { padding-right: 14px; margin: 0; list-style: none; }
        .notes-box li { font-size: 9.5px; margin-bottom: 2px; color: #334155; }
        .notes-box li.validity-note { font-weight: 600; color: #1e40af; }

        .signature { margin-top: 18px; padding-left: 30px; text-align: left; font-weight: bold; line-height: 1.5; font-size: 10.5px; flex-shrink: 0; }

        /* فاصله تا امضا ≈ چهار خط (۲۰ + ۳۲ + ۳۲) */
        .bottom-table { margin-top: 84px; width: 100%; border-collapse: collapse; flex-shrink: 0; }
        .bottom-table td { padding: 8px 4px; font-size: 10.5px; vertical-align: bottom; }
        .bottom-table .label { font-weight: bold; white-space: nowrap; }
        .bottom-table .line { border-bottom: 1px dotted #555; min-width: 100px; }
        .bottom-table .line-amount { min-width: 200px; }

        .footer {
            margin-top: auto;
            padding-top: 6mm;
            text-align: center;
            font-size: 9px;
            color: #444;
            line-height: 1.7;
            flex-shrink: 0;
        }
        .footer .restaurant-info {
            font-size: 10px;
            font-weight: 600;
            color: #1e293b;
            padding: 4px 8px 5px;
            margin-bottom: 3px;
            text-align: center;
            line-height: 1.6;
        }
        .footer .restaurant-info strong { color: #0f172a; margin-left: 4px; }
        .footer .restaurant-info .sep { color: #94a3b8; margin: 0 6px; }
        .footer .footer-line { border-top: 1px solid #999; padding-top: 3px; }
        .footer .row2 { display: flex; justify-content: space-around; }

        /* ═══════════════════════════════════════════════════════════ */
        /* نوار ابزار و هشدار — فقط در نمایش، در چاپ حذف              */
        /* ═══════════════════════════════════════════════════════════ */
        .toolbar {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 100;
            display: flex;
            gap: 8px;
        }
        .toolbar a, .toolbar button {
            padding: 9px 16px;
            background: #1e293b;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
        }
        .toolbar a { background: #64748b; }

        .print-notice {
            position: fixed;
            top: 60px;
            left: 10px;
            right: 10px;
            max-width: 520px;
            background: #fef3c7;
            color: #92400e;
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 12.5px;
            border: 2px solid #f59e0b;
            z-index: 99;
            direction: rtl;
            line-height: 1.8;
            box-shadow: 0 6px 20px rgba(0,0,0,.15);
        }
        .print-notice .close-btn {
            position: absolute;
            top: 6px;
            left: 10px;
            cursor: pointer;
            color: #dc2626;
            font-weight: bold;
            font-size: 18px;
            line-height: 1;
        }
        .print-notice code {
            background: #78350f;
            color: #fef3c7;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 11.5px;
        }
        .print-notice ol {
            padding-right: 22px;
            margin: 8px 0;
        }
        .print-notice li {
            margin-bottom: 4px;
        }

        /* ═══════════════════════════════════════════════════════════ */
        /* ⚡ چاپ — کلید حل مشکل                                     */
        /* ═══════════════════════════════════════════════════════════ */
        @media print {
            /* ابعاد صریح — بدون هیچ چرخش */
            html, body {
                width: 148mm !important;
                height: 210mm !important;
                min-width: 148mm !important;
                min-height: 210mm !important;
                max-width: 148mm !important;
                max-height: 210mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: hidden !important;
                /* ⚡ اجبار به حالت عمودی */
                transform: none !important;
                rotate: none !important;
            }

            /* مخفی کردن UI */
            .toolbar, .print-notice {
                display: none !important;
            }

            /* صفحه — ابعاد و موقعیت ثابت */
            .page {
                width: 148mm !important;
                height: 210mm !important;
                min-width: 148mm !important;
                min-height: 210mm !important;
                max-width: 148mm !important;
                max-height: 210mm !important;
                padding: 6mm 8mm !important;
                margin: 0 !important;
                background: #fff !important;
                box-shadow: none !important;
                border: none !important;
                overflow: hidden !important;
                /* ⚡ بدون چرخش */
                transform: none !important;
                rotate: none !important;
                /* ⚡ فقط یک صفحه */
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
                page-break-before: avoid !important;
                break-inside: avoid !important;
                /* ⚡ چیدمان */
                display: flex !important;
                flex-direction: column !important;
            }

            /* حفظ رنگ کادر نکات */
            .notes-box {
                background: #f1f5f9 !important;
                border-right-color: #94a3b8 !important;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>

    <?php
    // ═══ فاصله‌گذاری قابل تنظیم (تنظیمات ← تب فاصله‌گذاری چاپ) ═══
    $gapHeader    = max(0, min(300, (int) ($settings['letter_gap_header'] ?? 30)));
    $gapTable     = max(0, min(300, (int) ($settings['letter_gap_table'] ?? 0)));
    $gapSignature = max(0, min(300, (int) ($settings['letter_gap_signature'] ?? 20)));
    $gapBottom    = max(0, min(300, (int) ($settings['letter_gap_bottom'] ?? 84)));
    ?>
    <style>
        .letter-header  { margin-bottom: <?= $gapHeader ?>px; }
        .notes-section  { margin-top: <?= $gapTable ?>px; }
        .signature-block{ margin-top: <?= $gapSignature ?>px; }
        .bottom-table   { margin-top: <?= $gapBottom ?>px; }
    </style>
</head>
<body>

<?php if (!$isPreview): ?>
    <div class="toolbar">
        <button type="button" onclick="doPrint()">🖨️ چاپ</button>
        <a href="<?= e($backUrl) ?>">بازگشت</a>
    </div>

    <div class="print-notice" id="print-notice">
        <span class="close-btn" onclick="document.getElementById('print-notice').style.display='none'">×</span>
        <strong>⚠️ در پنجره‌ی چاپ حتماً این تنظیمات را اعمال کنید:</strong>
        <ol>
            <li><strong>Layout / Orientation:</strong> <code>Portrait (عمودی)</code> ← مهم‌ترین</li>
            <li><strong>Paper size:</strong> <code>A5</code> (اگر نبود: <code>A4</code>)</li>
            <li><strong>Margins:</strong> <code>None</code></li>
            <li><strong>Scale:</strong> <code>Default</code> یا <code>100%</code></li>
        </ol>
        <div style="margin-top:8px;font-size:11.5px;color:#78350f;">
            💡 اگر چاپگر A5 ندارد، <code>A4</code> انتخاب کنید؛ نامه در گوشه بالا-راست چاپ می‌شود.
        </div>
    </div>
<?php endif; ?>

<div class="page">

    <!-- ═══════ سربرگ ═══════ -->
    <div class="header">
        <div class="logo">
            <?php
            $logoPath = $settings['letter_logo_path'] ?? '';
            if ($logoPath && is_file(__DIR__ . '/../../' . $logoPath)):
            ?>
                <img src="/<?= e($logoPath) ?>" alt="لوگو">
            <?php endif; ?>
        </div>
        <div class="org">
            <h2><?= e($settings['letter_org_line1'] ?? '') ?></h2>
            <div class="sub"><?= e($settings['letter_org_line2'] ?? '') ?></div>
        </div>
        <div class="meta">
            <div><strong>شماره:</strong> <span class="val"><?= fa_digits($letter['letter_number']) ?></span></div>
            <div><strong>تاریخ:</strong> <span class="val"><?= jdate($letter['issue_date']) ?></span></div>
            <div><strong>پیوست:</strong> <span class="val">—</span></div>
        </div>
    </div>

    <div class="bismillah"><?= e($settings['letter_bismillah'] ?? 'بسمه تعالی') ?></div>

    <div class="recipient"><?= e($greetingText) ?></div>

    <div class="salaam"><?= e($settings['letter_salaam'] ?? 'سلام علیکم') ?></div>

    <div class="body-text"><?= nl2br(e($bodyText)) ?></div>

    <?php if (!empty($allNotes)): ?>
        <div class="notes-box">
            <div class="notes-title">نکات قابل توجه :</div>
            <ul>
                <?php foreach ($allNotes as $i => $note): ?>
                    <?php $isValidity = ($i === 0 && $validityNote !== '' && $note === $validityNote); ?>
                    <li class="<?= $isValidity ? 'validity-note' : '' ?>">
                        <?= fa_digits($i + 1) ?>- <?= e($note) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="signature">
        <div>با احترام — <?= e($settings['letter_signature_name'] ?? '') ?></div>
        <div><?= e($settings['letter_signature_title'] ?? '') ?></div>
        <div><?= e($settings['letter_signature_org'] ?? '') ?></div>
    </div>

    <table class="bottom-table">
        <tr>
            <td class="label">نام و نام خانوادگی:</td>
            <td class="line"><?= e($employeeFullName) ?></td>
            <td class="label">مبلغ فاکتور :</td>
            <td class="line line-amount">&nbsp;</td>
        </tr>
        <tr>
            <td class="label">تاریخ مراجعه به رستوران:</td>
            <td class="line">&nbsp;</td>
            <td class="label">امضا :</td>
            <td class="line">&nbsp;</td>
        </tr>
    </table>

    <div class="footer">
        <?php if (!empty($restaurantAddress) || !empty($restaurantPhone)): ?>
            <div class="restaurant-info">
                <?php if (!empty($restaurantAddress)): ?>
                    <strong>نشانی رستوران:</strong> <?= e($restaurantAddress) ?>
                <?php endif; ?>
                <?php if (!empty($restaurantAddress) && !empty($restaurantPhone)): ?>
                    <span class="sep">|</span>
                <?php endif; ?>
                <?php if (!empty($restaurantPhone)): ?>
                    <strong>تلفن:</strong> <?= e($restaurantPhone) ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="footer-line">
            <div class="row1">
                <?= e($footerAddress) ?>
                <?php if (!empty($footerPhone)): ?> — <?= e($footerPhone) ?><?php endif; ?>
            </div>
            <div class="row2">
                <span dir="ltr"><?= e($footerWebsite) ?></span>
                <span dir="ltr"><?= e($footerEmail) ?></span>
            </div>
        </div>
    </div>

</div>

<script>
function doPrint() {
    var notice = document.getElementById('print-notice');
    if (notice && notice.style.display !== 'none') {
        var msg = '⚠️ قبل از چاپ این تنظیمات را در پنجره‌ی چاپ اعمال کنید:\n\n';
        msg += '1. Layout → Portrait (عمودی) ← مهم‌ترین\n';
        msg += '2. Paper size → A5 (اگر نبود: A4)\n';
        msg += '3. Margins → None\n';
        msg += '4. Scale → Default یا 100%\n\n';
        msg += 'اگر قبلاً اعمال کرده‌اید، OK را بزنید.';
        if (!confirm(msg)) return;
    }
    window.print();
}
</script>

</body>
</html>