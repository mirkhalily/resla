-- ═══════════════════════════════════════════════════════
-- افزودن جدول تاریخچهٔ چاپ مجدد نامه‌ها
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_reprints.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

CREATE TABLE IF NOT EXISTS letter_reprints (
    id                 BIGSERIAL PRIMARY KEY,
    referral_letter_id BIGINT NOT NULL REFERENCES referral_letters(id) ON DELETE CASCADE,
    reprinted_by       BIGINT REFERENCES users(id) ON DELETE SET NULL,
    reprinted_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    reason             TEXT
);

CREATE INDEX IF NOT EXISTS idx_letter_reprints_letter
    ON letter_reprints(referral_letter_id);

COMMIT;
