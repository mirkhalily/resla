-- ═══════════════════════════════════════════════════════════════
-- ایندکس‌های جستجوی سریع (pg_trgm) — بهبود عملکرد
-- اجرا روی دیتابیس‌های موجود — idempotent
-- تاریخ: v1.4.0
--
-- ⚠️ CREATE EXTENSION به دسترسی کافی نیاز دارد (روی اکثر هاست‌های مدیریت‌شده
--    مجاز است). اگر مجاز نبود، این migration اختیاری است؛ سامانه بدون ایندکس‌ها
--    هم درست کار می‌کند و فقط جستجو در داده‌های بزرگ کندتر می‌شود.
-- ═══════════════════════════════════════════════════════════════

CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- ---------- کارکنان ----------
-- مطابق شرایط جستجو در Employee::search / listWithFilters
CREATE INDEX IF NOT EXISTS idx_employees_first_name_trgm
    ON employees USING gin (first_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_last_name_trgm
    ON employees USING gin (last_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_full_name_trgm
    ON employees USING gin ((first_name || ' ' || last_name) gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_personnel_code_trgm
    ON employees USING gin (personnel_code gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_national_id_trgm
    ON employees USING gin (national_id gin_trgm_ops);

-- ---------- معرفی‌نامه‌ها ----------
-- مطابق شرایط جستجو در ReferralLetter::listWithFilters
CREATE INDEX IF NOT EXISTS idx_letters_number_trgm
    ON referral_letters USING gin (letter_number gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_emp_name_trgm
    ON referral_letters USING gin (employee_name_snapshot gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_personnel_trgm
    ON referral_letters USING gin (personnel_code_snapshot gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_national_trgm
    ON referral_letters USING gin (national_id_snapshot gin_trgm_ops);

-- ---------- رستوران‌ها ----------
CREATE INDEX IF NOT EXISTS idx_restaurants_name_trgm
    ON restaurants USING gin (name gin_trgm_ops);
