<?php if (($result['last_page'] ?? 1) > 1): ?>
<nav class="mt-3">
    <ul class="pagination pagination-sm justify-content-center">
        <li class="page-item <?= $result['page'] <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(page_url(max(1, $result['page'] - 1))) ?>">قبلی</a>
        </li>
        <?php
        $start = max(1, $result['page'] - 2);
        $end   = min($result['last_page'], $result['page'] + 2);
        for ($i = $start; $i <= $end; $i++):
        ?>
            <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= e(page_url($i)) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
        <li class="page-item <?= $result['page'] >= $result['last_page'] ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e(page_url(min($result['last_page'], $result['page'] + 1))) ?>">بعدی</a>
        </li>
    </ul>
    <p class="text-center text-muted small mb-0">
        نمایش <?= $result['from'] ?> تا <?= $result['to'] ?> از <?= number_format($result['total']) ?> مورد
    </p>
</nav>
<?php endif; ?>