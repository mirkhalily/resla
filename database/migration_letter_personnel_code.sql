-- ═══════════════════════════════════════════════════════
-- افزودن snapshot کد پرسنلی به نامه و آیتم دستهٔ مالی
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_letter_personnel_code.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

ALTER TABLE referral_letters
    ADD COLUMN IF NOT EXISTS personnel_code_snapshot VARCHAR(30);

ALTER TABLE finance_batch_items
    ADD COLUMN IF NOT EXISTS personnel_code_snapshot VARCHAR(30);

COMMIT;
