<?php
namespace App;

class Auth
{
    private static ?array $user = null;

    public const PERMISSIONS = [
        // ─── کارکنان ───
        'employees.view'      => 'مشاهده کارکنان',
        'employees.edit'      => 'افزودن/ویرایش کارکنان',
        'employees.import'    => 'ایمپورت اکسل کارکنان',

        // ─── رستوران‌ها ⚡ جدید ───
        'restaurants.view'    => 'مشاهده رستوران‌ها',
        'restaurants.manage'  => 'افزودن/ویرایش رستوران‌ها',
        'restaurants.import'  => 'ایمپورت اکسل رستوران‌ها',

        // ─── نامه‌ها ───
        'letters.view'        => 'مشاهده نامه‌ها',
        'letters.issue'       => 'صدور نامه',
        'letters.edit'        => 'ویرایش نامه‌ها',
        'letters.delete'      => 'حذف نامه‌ها',
        'letters.print'       => 'چاپ نامه',

        // ─── استفاده‌ها ───
        'consumptions.view'   => 'مشاهده استفاده‌ها',
        'consumptions.edit'   => 'ثبت/ویرایش استفاده',
        'consumptions.delete' => 'حذف استفاده',

        // ─── مالی ───
        'finance.view'        => 'مشاهده مالی',
        'finance.create'      => 'ساخت دسته مالی',
        'finance.edit'        => 'ویرایش دسته مالی',
        'finance.delete'      => 'حذف/ابطال دسته مالی',
        'finance.send'        => 'ارسال به مالی',

        // ─── سیستم ───
        'reports.view'        => 'مشاهده گزارش‌ها',
        'settings.edit'       => 'ویرایش تنظیمات',
        'periods.manage'      => 'مدیریت دوره‌ها',
        'users.view'          => 'مشاهده کاربران',
        'users.manage'        => 'افزودن/ویرایش کاربران',
        'audit.view'          => 'مشاهده رویدادنگاری',
        'tools.manage'        => 'ابزارهای سیستم (بکاپ، پاک‌سازی)',
    ];

    /**
     * مجوزهای ضمنی: هر مجوز عملیاتی، مجوز «مشاهده»ی همان بخش را نیز به همراه دارد.
     * مثال: employees.edit بدون employees.view بی‌معنی است (کاربر به لیست دسترسی ندارد).
     */
    public const PERMISSION_IMPLIES = [
        'employees.view'    => ['employees.edit', 'employees.import'],
        'restaurants.view'  => ['restaurants.manage', 'restaurants.import'],
        'letters.view'      => ['letters.issue', 'letters.edit', 'letters.delete', 'letters.print'],
        'consumptions.view' => ['consumptions.edit', 'consumptions.delete'],
        'finance.view'      => ['finance.create', 'finance.edit', 'finance.delete', 'finance.send'],
        'users.view'        => ['users.manage'],
    ];

    public const ROLE_DEFAULTS = [
        'admin' => ['*'],
        'hr' => [
            'employees.view', 'employees.edit', 'employees.import',
            'restaurants.view',
            'letters.view', 'letters.issue', 'letters.print',
            'consumptions.view', 'consumptions.edit',
            'reports.view',
        ],
        'finance' => [
            'finance.view', 'finance.create', 'finance.send',
            'consumptions.view',
            'restaurants.view',
            'reports.view',
        ],
        'user' => [],
    ];

    // ═══════════════════════════════════════════════════════
    // احراز هویت
    // ═══════════════════════════════════════════════════════

    public static function attempt(string $username, string $password, string $ip): array
    {
        $username = trim($username);

        if (RateLimiter::tooMany("login-ip:{$ip}", (int) cfg('max_login_attempts_ip', 20), 3600)) {
            return ['ok' => false, 'error' => 'تعداد تلاش‌ها از این IP بیش از حد مجاز است.'];
        }

        $user = Database::selectOne(
            "SELECT * FROM users WHERE username = :u AND deleted_at IS NULL",
            ['u' => $username]
        );

        $genericError = 'نام کاربری یا رمز عبور اشتباه است.';

        if (!$user) {
            RateLimiter::hit("login-ip:{$ip}", 3600);
            RateLimiter::hit("login-user:{$username}", 900);
            self::recordAttempt($username, $ip, false);
            return ['ok' => false, 'error' => $genericError];
        }
        if (!$user['is_active']) {
            self::recordAttempt($username, $ip, false);
            return ['ok' => false, 'error' => 'حساب کاربری غیرفعال است.'];
        }
        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            self::recordAttempt($username, $ip, false);
            return ['ok' => false, 'error' => 'حساب موقتاً قفل است.'];
        }
        if (!password_verify($password, $user['password'])) {
            RateLimiter::hit("login-ip:{$ip}", 3600);
            RateLimiter::hit("login-user:{$username}", 900);
            self::recordAttempt($username, $ip, false);
            self::bumpFailed($user);
            return ['ok' => false, 'error' => $genericError];
        }

        RateLimiter::clear("login-ip:{$ip}");
        RateLimiter::clear("login-user:{$username}");

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['_last_regen'] = time();

        Database::execute(
            "UPDATE users SET failed_attempts = 0, locked_until = NULL,
             last_login_at = NOW(), last_login_ip = :ip WHERE id = :id",
            ['ip' => $ip, 'id' => $user['id']]
        );

        self::recordAttempt($username, $ip, true);
        AuditLog::record('auth.login', 'User', (int)$user['id'], null, null, 'success', 'ورود موفق');

        self::$user = null;

        return ['ok' => true, 'user' => $user];
    }

    public static function user(): ?array
    {
        if (self::$user !== null) return self::$user;

        $id = $_SESSION['user_id'] ?? null;
        if (!$id) return null;

        $user = Database::selectOne(
            "SELECT * FROM users WHERE id = :id AND is_active = TRUE AND deleted_at IS NULL",
            ['id' => $id]
        );
        if (!$user) { self::logout(); return null; }
        return self::$user = $user;
    }

    public static function check(): bool { return self::user() !== null; }

    public static function hasRole(string $role): bool
    {
        $u = self::user();
        return $u && $u['role'] === $role;
    }

    public static function hasAnyRole(array $roles): bool
    {
        $u = self::user();
        return $u && in_array($u['role'], $roles, true);
    }

    /**
     * گسترش مجوزهای ضمنی — اگر مجوز عملیاتی داشته باشید،
     * مجوز مشاهدهی همان بخش به‌طور خودکار اضافه می‌شود.
     */
    public static function expandImplied(array $permissions): array
    {
        foreach (self::PERMISSION_IMPLIES as $base => $actions) {
            if (!in_array($base, $permissions, true) && array_intersect($actions, $permissions)) {
                $permissions[] = $base;
            }
        }
        return $permissions;
    }

    /**
     * بررسی مجوز
     */
    public static function can(string $permission): bool
    {
        $u = self::user();
        if (!$u) return false;

        $role = $u['role'] ?? 'user';
        $defaults = self::ROLE_DEFAULTS[$role] ?? [];

        // admin → همه
        if (in_array('*', $defaults, true)) return true;

        // مجوزهای اضافی کاربر
        $raw = $u['permissions'] ?? '[]';
        $extra = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        // پیش‌فرض نقش + مجوزهای اضافی + مجوزهای ضمنی
        $held = self::expandImplied(array_merge($defaults, $extra));

        return in_array($permission, $held, true);
    }

    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if (self::can($p)) return true;
        }
        return false;
    }

    /**
     * مجوزهای مؤثر کاربر (پیش‌فرض + اضافی)
     */
    public static function effectivePermissions(): array
    {
        $u = self::user();
        if (!$u) return [];

        $role = $u['role'] ?? 'user';
        $defaults = self::ROLE_DEFAULTS[$role] ?? [];

        // admin → همه مجوزها
        if (in_array('*', $defaults, true)) {
            return array_keys(self::PERMISSIONS);
        }

        $raw = $u['permissions'] ?? '[]';
        $extra = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return array_values(self::expandImplied(array_unique(array_merge($defaults, $extra))));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
    }

    private static function bumpFailed(array $user): void
    {
        $newCount = (int) $user['failed_attempts'] + 1;
        if ($newCount >= (int) cfg('max_login_attempts', 5)) {
            Database::execute(
                "UPDATE users SET failed_attempts = 0,
                    locked_until = NOW() + INTERVAL '30 minutes' WHERE id = :id",
                ['id' => $user['id']]
            );
            AuditLog::record('auth.account_locked', 'User', (int)$user['id'], null, null, 'fail', 'قفل حساب');
        } else {
            Database::execute(
                "UPDATE users SET failed_attempts = :c WHERE id = :id",
                ['c' => $newCount, 'id' => $user['id']]
            );
        }
    }

    private static function recordAttempt(string $username, string $ip, bool $success): void
    {
        Database::execute(
            "INSERT INTO login_attempts (username, ip, user_agent, success, attempted_at)
             VALUES (:u, :ip, :ua, :s, NOW())",
            [
                'u'  => $username,
                'ip' => $ip,
                'ua' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                's'  => $success ? 'true' : 'false',
            ]
        );
    }
}