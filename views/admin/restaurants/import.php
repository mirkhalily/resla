<div class="row g-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-upload me-1"></i> ایمپورت رستوران‌ها
            </div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <strong>📋 ستون‌های مورد انتظار:</strong>
                    <div class="mt-2" style="font-family:monospace; font-size:11px; background:#fff; padding:8px; border-radius:4px; direction:ltr; text-align:left;">
                        name | address | phone | is_active
                    </div>
                    <div class="mt-2">
                        <strong>هدرهای فارسی:</strong>
                        <span class="badge bg-light text-dark border me-1">نام</span>
                        <span class="badge bg-light text-dark border me-1">آدرس</span>
                        <span class="badge bg-light text-dark border me-1">تلفن</span>
                        <span class="badge bg-light text-dark border me-1">فعال</span>
                    </div>
                    <div class="mt-2 text-muted">
                        اگر رستورانی با همان نام وجود داشته باشد، اطلاعاتش به‌روزرسانی می‌شود.
                    </div>
                </div>

                <form method="POST" action="/admin/restaurants/import/preview" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">فایل (CSV یا XLSX — حداکثر ۱۵MB)</label>
                        <input type="file" name="file" class="form-control"
                               accept=".csv,.txt,.xlsx,.xls" required>
                    </div>
                    <button class="btn btn-primary">
                        <i class="bi bi-eye me-1"></i> آپلود و پیش‌نمایش
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>