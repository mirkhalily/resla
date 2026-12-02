-- ═══════════════════════════════════════════════════════
-- افزودن ستون permissions (مجوزهای اضافی کاربر) — JSONB
-- اجرا:
--   psql -U <user> -d <db> -f database/migration_user_permissions.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS permissions JSONB NOT NULL DEFAULT '[]'::jsonb;

COMMIT;
