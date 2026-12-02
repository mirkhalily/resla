<div class="card" style="max-width:700px;">
    <div class="card-header">🔑 کدهای بازیابی</div>
    <div class="card-body">
        <div class="alert alert-warning">
            <strong>⚠️ این کدها فقط یک بار نمایش داده می‌شوند!</strong>
            <br>آن‌ها را در یک جای امن ذخیره کنید. اگر گوشی‌تان را گم کردید، با این کدها وارد شوید.
        </div>
        <div class="row">
            <?php foreach ($codes as $code): ?>
                <div class="col-md-6 mb-2">
                    <code style="font-size:16px; display:block; padding:8px; background:#f1f5f9; border-radius:4px; text-align:center;">
                        <?= e($code) ?>
                    </code>
                </div>
            <?php endforeach; ?>
        </div>
        <a href="/dashboard" class="btn btn-primary mt-3">ذخیره کردم</a>
    </div>
</div>