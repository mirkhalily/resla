<div class="card" style="max-width:700px;">
    <div class="card-header"><i class="bi bi-shield-lock me-1"></i> فعال‌سازی تأیید دو مرحله‌ای</div>
    <div class="card-body">
        <ol class="mb-4">
            <li>اپلیکیشن <strong>Google Authenticator</strong> یا <strong>Authy</strong> را نصب کنید.</li>
            <li>کد QR زیر را اسکن کنید (یا کد دستی را وارد کنید).</li>
            <li>کد ۶ رقمی نمایش‌داده‌شده را وارد کنید.</li>
        </ol>

        <div class="text-center mb-4">
            <img src="<?= e($qrUrl) ?>" alt="QR Code" style="border:1px solid #ddd; border-radius:8px;">
        </div>

        <div class="alert alert-info text-center">
            <div class="small mb-1">کد دستی (اگر نمی‌توانید اسکن کنید):</div>
            <code style="font-size:16px; letter-spacing:2px;"><?= e(chunk_split($secret, 4, ' ')) ?></code>
        </div>

        <form method="POST" action="/profile/2fa/enable">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">کد ۶ رقمی از اپلیکیشن</label>
                <input type="text" name="code" class="form-control text-center"
                       inputmode="numeric" maxlength="6" required autofocus
                       style="font-size:24px; letter-spacing:8px;">
            </div>
            <button class="btn btn-primary">فعال‌سازی</button>
        </form>
    </div>
</div>