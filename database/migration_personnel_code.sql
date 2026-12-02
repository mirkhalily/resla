-- ═══════════════════════════════════════════════════════
-- افزودن کد پرسنلی به کارکنان
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_personnel_code.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS personnel_code VARCHAR(30);

CREATE INDEX IF NOT EXISTS idx_employees_personnel_code
    ON employees(personnel_code)
    WHERE personnel_code IS NOT NULL AND deleted_at IS NULL;

COMMIT;
