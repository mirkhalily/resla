-- ═══════════════════════════════════════════════════════════════
-- تنظیمات ظاهر (تم) و فاصله‌گذاری چاپ نامه
-- اجرا روی دیتابیس‌های موجود — idempotent
-- تاریخ: ۱۴۰۵/۰۹ (v1.3.0)
-- ═══════════════════════════════════════════════════════════════

-- تم رابط کاربری: teal | navy | violet
ALTER TABLE settings ADD COLUMN IF NOT EXISTS ui_theme
    VARCHAR(20) NOT NULL DEFAULT 'teal'
    CHECK (ui_theme IN ('teal', 'navy', 'violet'));

-- فاصله‌گذاری قالب چاپ نامه (پیکسل)
ALTER TABLE settings ADD COLUMN IF NOT EXISTS letter_gap_header
    INTEGER NOT NULL DEFAULT 30
    CHECK (letter_gap_header BETWEEN 0 AND 300);

ALTER TABLE settings ADD COLUMN IF NOT EXISTS letter_gap_table
    INTEGER NOT NULL DEFAULT 0
    CHECK (letter_gap_table BETWEEN 0 AND 300);

ALTER TABLE settings ADD COLUMN IF NOT EXISTS letter_gap_signature
    INTEGER NOT NULL DEFAULT 20
    CHECK (letter_gap_signature BETWEEN 0 AND 300);

ALTER TABLE settings ADD COLUMN IF NOT EXISTS letter_gap_bottom
    INTEGER NOT NULL DEFAULT 84
    CHECK (letter_gap_bottom BETWEEN 0 AND 300);
