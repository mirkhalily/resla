-- ═══════════════════════════════════════════════════════
-- افزودن ستون‌های تنظیمات قالب چاپ نامه به settings
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_letter_settings.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

ALTER TABLE settings
    ADD COLUMN IF NOT EXISTS letter_logo_path      VARCHAR(255),
    ADD COLUMN IF NOT EXISTS letter_org_line1      VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_org_line2      VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_bismillah      VARCHAR(255) NOT NULL DEFAULT 'بسمه تعالی',
    ADD COLUMN IF NOT EXISTS letter_greeting       VARCHAR(255) NOT NULL DEFAULT 'مدیریت محترم رستوران',
    ADD COLUMN IF NOT EXISTS letter_salaam         VARCHAR(255) NOT NULL DEFAULT 'سلام علیکم',
    ADD COLUMN IF NOT EXISTS letter_body_template  TEXT NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_notes          TEXT NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_signature_name VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_signature_title VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_signature_org  VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_footer_address VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_footer_phone   VARCHAR(30)  NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_footer_website VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS letter_footer_email   VARCHAR(255) NOT NULL DEFAULT '';

COMMIT;
