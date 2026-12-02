-- ═══════════════════════════════════════════════════════
-- افزودن فیلدهای تکمیلی کارکنان: محل خدمت و نوع همکاری
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_employee_extra.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS workplace        VARCHAR(255),
    ADD COLUMN IF NOT EXISTS cooperation_type VARCHAR(100);

COMMIT;
