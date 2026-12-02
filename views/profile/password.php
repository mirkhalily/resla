<div class="card" style="max-width:600px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-key me-1"></i> تغییر رمز عبور</span>
        <a href="/profile" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> بازگشت
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="/profile/password" autocomplete="off">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">رمز فعلی <span class="text-danger">*</span></label>
                <input type="password" name="current_password" class="form-control" required
                       autocomplete="current-password">
            </div>

            <div class="mb-3">
                <label class="form-label">رمز جدید <span class="text-danger">*</span></label>
                <input type="password" name="new_password" id="new-password"
                       class="form-control" required minlength="6"
                       autocomplete="new-password">
                <div class="form-text">حداقل ۶ کاراکتر</div>
            </div>

            <div class="mb-3">
                <label class="form-label">تکرار رمز جدید <span class="text-danger">*</span></label>
                <input type="password" name="new_password_confirmation" id="confirm-password"
                       class="form-control" required minlength="6"
                       autocomplete="new-password">
                <div class="form-text" id="match-msg"></div>
            </div>

            <div class="alert alert-warning small">
                <i class="bi bi-info-circle me-1"></i>
                بعد از تغییر رمز، از حساب خارج می‌شوید و باید دوباره وارد شوید.
            </div>

            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i> تغییر رمز
                </button>
                <a href="/profile" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var np = document.getElementById('new-password');
    var cp = document.getElementById('confirm-password');
    var msg = document.getElementById('match-msg');
    if (!np || !cp || !msg) return;

    function check() {
        if (!cp.value) { msg.textContent = ''; msg.className = 'form-text'; return; }
        if (np.value === cp.value) {
            msg.textContent = '✓ رمزها یکسان است';
            msg.className = 'form-text text-success';
        } else {
            msg.textContent = '✗ رمزها یکسان نیستند';
            msg.className = 'form-text text-danger';
        }
    }
    np.addEventListener('input', check);
    cp.addEventListener('input', check);
})();
</script>