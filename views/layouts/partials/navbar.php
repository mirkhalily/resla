<?php
$u = \App\Auth::user();
$roleLabels = ['admin'=>'مدیر سیستم','hr'=>'کارگزینی','finance'=>'مالی','user'=>'کاربر'];
?>
<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary sidebar-toggle" type="button" title="باز/بسته کردن منو">
            <i class="bi bi-list"></i>
        </button>
        <h6 class="m-0 text-secondary"><?= e($title ?? 'داشبورد') ?></h6>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="text-muted small d-none d-md-inline"><?= e(\App\JalaliDate::today('l Y/m/d')) ?></span>
        <div class="dropdown">
            <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle me-1"></i>
                <?= e($u['full_name'] ?? $u['username']) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <span class="dropdown-item-text small text-muted">
                        نقش: <?= e($roleLabels[$u['role']] ?? $u['role']) ?>
                    </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="/profile">
                        <i class="bi bi-person me-1"></i> پروفایل من
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="/profile/password">
                        <i class="bi bi-key me-1"></i> تغییر رمز
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="/logout" class="d-inline">
                        <?= csrf_field() ?>
                        <button class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-1"></i> خروج
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>