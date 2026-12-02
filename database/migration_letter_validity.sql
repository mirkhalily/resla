-- ═══════════════════════════════════════════════════════
-- افزودن تنظیم مدت اعتبار نامه
-- docker compose exec -T db psql -U prk -d prk < database/migration_letter_validity.sql
-- ═══════════════════════════════════════════════════════

ALTER TABLE settings
    ADD COLUMN IF NOT EXISTS letter_validity_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    ADD COLUMN IF NOT EXISTS letter_validity_days    INTEGER NOT NULL DEFAULT 15;

-- بررسی صحت
ALTER TABLE settings
    DROP CONSTRAINT IF EXISTS chk_validity_days;
ALTER TABLE settings
    ADD CONSTRAINT chk_validity_days CHECK (letter_validity_days BETWEEN 0 AND 365);