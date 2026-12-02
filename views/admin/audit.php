<?php
$hasFilters = !empty($filters['action']) || !empty($filters['actor_id'])
           || !empty($filters['from'])   || !empty($filters['to']);
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);

$lastPage = max(1, (int) ceil($total / 50));
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-journal-text me-1"></i> رویدادنگاری
            <span class="badge bg-secondary ms-2"><?= fa_digits($total) ?></span>
        </span>
    </div>

    <div class="card-body">

        <form method="GET" action="/admin/audit" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort ?? 'created_at') ?>">
            <input type="hidden" name="dir"  value="<?= e($dir ?? 'desc') ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i> فیلتر</small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/admin/audit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-3">
                            <input type="text" name="action"
                                   value="<?= e($filters['action']) ?>"
                                   class="form-control form-control-sm"
                                   placeholder="اکشن (مثلاً letter.issued)">
                        </div>
                        <div class="col-md-3">
                            <select name="actor_id" class="form-select form-select-sm">
                                <option value="">همه کاربران</option>
                                <?php foreach ($users as $usr): ?>
                                    <option value="<?= (int) $usr['id'] ?>"
                                        <?= (string) $filters['actor_id'] === (string) $usr['id'] ? 'selected' : '' ?>>
                                        <?= e($usr['full_name'] ?? $usr['username']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="from" value="<?= e($filters['from']) ?>"
                                   class="form-control form-control-sm" title="از تاریخ">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="to" value="<?= e($filters['to']) ?>"
                                   class="form-control form-control-sm" title="تا تاریخ">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-dark w-100">
                                <i class="bi bi-funnel me-1"></i> اعمال
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead style="background:#f8fafc;">
                    <tr>
                        <th><?= sort_header('created_at', 'زمان') ?></th>
                        <th><?= sort_header('actor_id', 'کاربر') ?></th>
                        <th><?= sort_header('action', 'اکشن') ?></th>
                        <th><?= sort_header('entity_type', 'موجودیت') ?></th>
                        <th><?= sort_header('result', 'نتیجه') ?></th>
                        <th>پیام</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">رویدادی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="text-muted small text-nowrap">
                                    <?= jdate($log['created_at'], 'Y/m/d H:i:s') ?>
                                </td>
                                <td><?= e($log['actor_name'] ?? $log['actor_username'] ?? '—') ?></td>
                                <td><code class="small"><?= e($log['action']) ?></code></td>
                                <td class="small">
                                    <?= $log['entity_type']
                                        ? e(basename(str_replace('\\','/',$log['entity_type'])) . '#' . $log['entity_id'])
                                        : '—' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $log['result'] === 'success' ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $log['result'] === 'success' ? 'موفق' : 'ناموفق' ?>
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    <?= e(mb_substr($log['message'] ?? '', 0, 60)) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($lastPage > 1): ?>
            <nav class="mt-3">
                <ul class="pagination pagination-sm justify-content-center">
                    <?php
                    $currentPage = (int) ($_GET['page'] ?? 1);
                    $start = max(1, $currentPage - 3);
                    $end   = min($lastPage, $currentPage + 3);

                    if ($start > 1):
                    ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= e(page_url(1)) ?>">اول</a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(page_url($i)) ?>"><?= fa_digits($i) ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($end < $lastPage): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= e(page_url($lastPage)) ?>">آخر</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>