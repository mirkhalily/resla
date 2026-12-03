<?php
/**
 * Partial: CAPTCHA Widget
 *
 * استفاده:
 *   <?php require __DIR__ . '/captcha.php'; ?>
 */

$captchaId    = $captchaId    ?? 'captcha-' . bin2hex(random_bytes(4));
$captchaLabel = $captchaLabel ?? 'کد امنیتی';
$captchaImg   = '/captcha';
?>

<div class="mb-3 captcha-widget" id="<?= e($captchaId) ?>">
    <label class="form-label">
        <?= e($captchaLabel) ?> <span class="text-danger">*</span>
    </label>

    <div class="captcha-row">
        <input type="text"
               name="captcha"
               class="form-input captcha-input"
               required
               autocomplete="off"
               autocorrect="off"
               autocapitalize="off"
               spellcheck="false"
               maxlength="<?= (int) cfg('captcha_length', 4) + 1 ?>"
               placeholder="کد را وارد کنید">

        <img src="<?= e($captchaImg) ?>?t=<?= time() ?>"
             class="captcha-image captcha-refresh"
             title="برای تغییر کد کلیک کنید"
             alt="CAPTCHA"
             draggable="false"
             oncontextmenu="return false;">
    </div>

    <div class="form-text small mt-1">
        <i class="bi bi-info-circle"></i>
        اگر کد خوانا نیست، روی تصویر کلیک کنید تا کد جدید تولید شود.
    </div>
</div>

<script>
(function () {
    var widgetId = <?= json_encode($captchaId) ?>;
    var widget = document.getElementById(widgetId);
    if (!widget || widget.dataset.captchaInit === '1') return;
    widget.dataset.captchaInit = '1';

    var img = widget.querySelector('.captcha-refresh');
    var input = widget.querySelector('.captcha-input');
    if (!img || !input) return;

    img.addEventListener('click', function () {
        img.src = '/captcha?t=' + Date.now();
        input.value = '';
        input.focus();
    });

    input.addEventListener('input', function () {
        var pos = input.selectionStart;
        input.value = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        input.setSelectionRange(pos, pos);
    });
})();
</script>