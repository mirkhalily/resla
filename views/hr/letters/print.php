<?php
$letter = $letter;
$pdfUrl      = '/hr/letters/' . (int) $letter['id'] . '/pdf';
$downloadUrl = $pdfUrl . '?download=1';
?>

<div class="card" style="height: calc(100vh - 130px); display: flex; flex-direction: column;">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>
            <i class="bi bi-file-earmark-text me-1"></i>
            معرفی‌نامه <code><?= fa_digits($letter['letter_number']) ?></code>
        </span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="printPdf()">
                <i class="bi bi-printer me-1"></i> چاپ
            </button>
            <a href="<?= e($downloadUrl) ?>" class="btn btn-outline-success btn-sm">
                <i class="bi bi-download me-1"></i> دانلود
            </a>
            <a href="/hr/letters/<?= (int) $letter['id'] ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-right me-1"></i> بازگشت
            </a>
        </div>
    </div>
    <div class="card-body p-0" style="flex: 1; overflow: hidden;">
        <iframe id="pdf-frame"
                src="<?= e($pdfUrl) ?>#toolbar=1&navpanes=0"
                style="width: 100%; height: 100%; border: none; display: block;"
                title="پیش‌نمایش نامه"></iframe>
    </div>
</div>

<script>
function printPdf() {
    var iframe = document.getElementById('pdf-frame');
    try {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    } catch (e) {
        // اگر cross-origin شد، از پنجره جدید باز کن
        var w = window.open('<?= e($pdfUrl) ?>', '_blank');
        if (w) {
            w.onload = function () { setTimeout(function () { w.print(); }, 400); };
        }
    }
}
</script>