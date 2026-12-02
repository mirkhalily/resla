-- ═══════════════════════════════════════════════════════
-- افزودن جدول دوره‌ها + ستون period_id در معرفی‌نامه‌ها
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_periods.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

CREATE TABLE IF NOT EXISTS periods (
    id                BIGSERIAL PRIMARY KEY,
    title             VARCHAR(255) NOT NULL,
    start_date        DATE NOT NULL,
    end_date          DATE NOT NULL,
    amount_per_person BIGINT NOT NULL DEFAULT 0,
    is_enabled        BOOLEAN NOT NULL DEFAULT TRUE,
    created_by        BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by        BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_period_dates CHECK (end_date >= start_date)
);

CREATE INDEX IF NOT EXISTS idx_periods_active ON periods(is_enabled, start_date, end_date);

ALTER TABLE referral_letters
    ADD COLUMN IF NOT EXISTS period_id BIGINT REFERENCES periods(id);

CREATE INDEX IF NOT EXISTS idx_letters_period
    ON referral_letters(period_id)
    WHERE period_id IS NOT NULL;

COMMIT;
