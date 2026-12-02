-- ═══════════════════════════════════════════════════════
-- افزودن جنسیت به کارکنان + snapshot به نامه
-- اجرا:
--   docker compose exec -T db psql -U prk -d prk < database/migration_add_gender.sql
-- ═══════════════════════════════════════════════════════

BEGIN;

-- ───── ۱) کارکنان ─────
ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS gender VARCHAR(10)
    CHECK (gender IS NULL OR gender IN ('male', 'female'));

CREATE INDEX IF NOT EXISTS idx_employees_gender
    ON employees(gender)
    WHERE gender IS NOT NULL AND deleted_at IS NULL;

-- ───── ۲) نامه‌ها (snapshot) ─────
ALTER TABLE referral_letters
    ADD COLUMN IF NOT EXISTS gender_snapshot VARCHAR(10)
    CHECK (gender_snapshot IS NULL OR gender_snapshot IN ('male', 'female'));

-- ───── ۳) به‌روزرسانی قالب پیش‌فرض نامه ─────
-- جایگزینی «خانم/آقای {employee_name}» با «{employee_full_name}»
UPDATE settings SET
    letter_body_template = REPLACE(
        letter_body_template,
        'خانم/آقای {employee_name}',
        '{employee_full_name}'
    )
WHERE letter_body_template LIKE '%خانم/آقای {employee_name}%';

-- ───── ۴) پر کردن gender_snapshot برای نامه‌های قدیمی ─────
UPDATE referral_letters rl
SET gender_snapshot = e.gender
FROM employees e
WHERE e.id = rl.employee_id
  AND rl.gender_snapshot IS NULL
  AND e.gender IS NOT NULL;

COMMIT;

-- ═══════════════════════════════════════════════════════
-- گزارش نتیجه
-- ═══════════════════════════════════════════════════════
SELECT
    'employees with gender'   AS metric, COUNT(*)::text AS value FROM employees WHERE gender IS NOT NULL AND deleted_at IS NULL
UNION ALL
SELECT 'letters with snapshot', COUNT(*)::text FROM referral_letters WHERE gender_snapshot IS NOT NULL AND deleted_at IS NULL;