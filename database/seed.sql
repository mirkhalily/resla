-- ═══════════════════════════════════════════════════════
-- داده‌ی اولیه
-- ⚠️ قبل از اجرا رمز را تغییر دهید: password_hash
-- ═══════════════════════════════════════════════════════

BEGIN;

-- کاربر ادمین اولیه (رمز پیش‌فرض: ChangeMe!1234)
-- hash با: php -r "echo password_hash('ChangeMe!1234', PASSWORD_BCRYPT, ['cost'=>12]);"
INSERT INTO users (name, full_name, username, email, password, role, is_active)
VALUES (
    'مدیر سیستم',
    'مدیر سیستم',
    'admin',
    'admin@univ.ac.ir',
    '$2y$12$REPLACE_THIS_WITH_YOUR_OWN_BCRYPT_HASH_FROM_PHP_CLI',
    'admin',
    TRUE
) ON CONFLICT (username) DO NOTHING;

-- تنظیمات اولیه (اگر schema اجرا شده، این ردیف هست)
UPDATE settings SET
    university_name = 'دانشگاه',
    period_days = 180,
    default_amount_per_person = 0
WHERE id = 1;

COMMIT;