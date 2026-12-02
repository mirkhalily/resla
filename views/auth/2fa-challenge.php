<div class="login-card">
    <div class="text-center mb-4">
        <i class="bi bi-shield-lock" style="font-size:48px; color:#1e293b;"></i>
        <h4 class="mt-2">تأیید دو مرحله‌ای</h4>
        <p class="text-muted small">کد ۶ رقمی از اپلیکیشن Authenticator خود را وارد کنید</p>
    </div>
    <?php render_flashes(); ?>
    <form method="POST" action="/2fa/challenge">
        <?= csrf_field() ?>
        <input type="text" name="code" class="form-control text-center mb-3"
               inputmode="numeric" maxlength="20" required autofocus
               style="font-size:22px; letter-spacing:6px;">
        <button class="btn btn-dark w-100">تأیید</button>
    </form>
    <p class="text-center mt-3 mb-0">
        <small class="text-muted">
            می‌توانید از کد بازیابی (فرمت XXXX-XXXX-XXXX) هم استفاده کنید
        </small>
    </p>
</div>