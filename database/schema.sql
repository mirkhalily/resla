-- ═══════════════════════════════════════════════════════
-- سامانه معرفی‌نامه — Schema کامل PostgreSQL (نسخهٔ 1.0.x)
-- اجرا: psql -U username -d database -f schema.sql
--
-- ⚠️ برای دیتابیس‌های قدیمی‌تر از این نسخه، به‌جای اجرای دوبارهٔ
--    این فایل، migrationهای database/migration_*.sql را به ترتیب
--    فهرست‌شده در Docs/02-database.md اجرا کنید (همگی idempotent هستند).
-- ═══════════════════════════════════════════════════════

BEGIN;

-- ---------- ۱) کاربران ----------
CREATE TABLE IF NOT EXISTS users (
    id              BIGSERIAL PRIMARY KEY,
    name            VARCHAR(255) NOT NULL,
    full_name       VARCHAR(255),
    username        VARCHAR(100) UNIQUE NOT NULL,
    email           VARCHAR(255) UNIQUE,
    national_id     VARCHAR(10) UNIQUE,
    password        VARCHAR(255) NOT NULL,
    role            VARCHAR(20) NOT NULL DEFAULT 'user'
                    CHECK (role IN ('admin','hr','finance','user')),
    permissions     JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    two_factor_secret         TEXT,
    two_factor_enabled        BOOLEAN NOT NULL DEFAULT FALSE,
    two_factor_recovery_codes TEXT,
    last_login_at   TIMESTAMPTZ,
    last_login_ip   INET,
    failed_attempts SMALLINT NOT NULL DEFAULT 0,
    locked_until    TIMESTAMPTZ,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at      TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_users_active ON users(is_active) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_users_role ON users(role);

-- ---------- ۲) تنظیمات (تک‌ردیفی) ----------
CREATE TABLE IF NOT EXISTS settings (
    id                          SMALLINT PRIMARY KEY DEFAULT 1 CHECK (id = 1),
    period_days                 INTEGER NOT NULL DEFAULT 180,
    default_amount_per_person   BIGINT  NOT NULL DEFAULT 0,
    university_name             VARCHAR(255) NOT NULL DEFAULT 'دانشگاه',
    letterhead_text             TEXT,
    letter_serial_prefix        VARCHAR(20) NOT NULL DEFAULT '',
    last_serial_year            SMALLINT NOT NULL DEFAULT 0,
    last_serial_number          INTEGER NOT NULL DEFAULT 0,

    -- قالب چاپ نامه
    letter_logo_path            VARCHAR(255),
    letter_org_line1            VARCHAR(255) NOT NULL DEFAULT '',
    letter_org_line2            VARCHAR(255) NOT NULL DEFAULT '',
    letter_bismillah            VARCHAR(255) NOT NULL DEFAULT 'بسمه تعالی',
    letter_greeting             VARCHAR(255) NOT NULL DEFAULT 'مدیریت محترم رستوران',
    letter_salaam               VARCHAR(255) NOT NULL DEFAULT 'سلام علیکم',
    letter_body_template        TEXT NOT NULL DEFAULT '',
    letter_notes                TEXT NOT NULL DEFAULT '',
    letter_signature_name       VARCHAR(255) NOT NULL DEFAULT '',
    letter_signature_title      VARCHAR(255) NOT NULL DEFAULT '',
    letter_signature_org        VARCHAR(255) NOT NULL DEFAULT '',
    letter_footer_address       VARCHAR(255) NOT NULL DEFAULT '',
    letter_footer_phone         VARCHAR(30)  NOT NULL DEFAULT '',
    letter_footer_website       VARCHAR(255) NOT NULL DEFAULT '',
    letter_footer_email         VARCHAR(255) NOT NULL DEFAULT '',

    -- مدت اعتبار نامه
    letter_validity_enabled     BOOLEAN NOT NULL DEFAULT TRUE,
    letter_validity_days        INTEGER NOT NULL DEFAULT 15
                                CHECK (letter_validity_days BETWEEN 0 AND 365),

    -- فاصله‌گذاری چاپ نامه (پیکسل)
    letter_gap_header           INTEGER NOT NULL DEFAULT 30
                                CHECK (letter_gap_header BETWEEN 0 AND 300),
    letter_gap_table            INTEGER NOT NULL DEFAULT 0
                                CHECK (letter_gap_table BETWEEN 0 AND 300),
    letter_gap_signature        INTEGER NOT NULL DEFAULT 20
                                CHECK (letter_gap_signature BETWEEN 0 AND 300),
    letter_gap_bottom           INTEGER NOT NULL DEFAULT 84
                                CHECK (letter_gap_bottom BETWEEN 0 AND 300),

    -- تم رابط کاربری: teal | navy | violet
    ui_theme                    VARCHAR(20) NOT NULL DEFAULT 'teal'
                                CHECK (ui_theme IN ('teal', 'navy', 'violet')),

    updated_by                  BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_at                  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
INSERT INTO settings (id) VALUES (1) ON CONFLICT DO NOTHING;

-- ---------- ۳) رستوران‌ها ----------
CREATE TABLE IF NOT EXISTS restaurants (
    id          BIGSERIAL PRIMARY KEY,
    name        VARCHAR(255) NOT NULL,
    address     TEXT,
    phone       VARCHAR(30),
    is_active   BOOLEAN NOT NULL DEFAULT TRUE,
    created_by  BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by  BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at  TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_restaurants_active ON restaurants(is_active) WHERE deleted_at IS NULL;

-- ---------- ۴) پرسنل ----------
CREATE TABLE IF NOT EXISTS employees (
    id              BIGSERIAL PRIMARY KEY,
    gender          VARCHAR(10) CHECK (gender IS NULL OR gender IN ('male','female')),
    first_name      VARCHAR(100) NOT NULL,
    last_name       VARCHAR(100) NOT NULL,
    national_id     VARCHAR(10) UNIQUE NOT NULL,
    personnel_code  VARCHAR(30),
    family_count    SMALLINT NOT NULL DEFAULT 1 CHECK (family_count >= 1),
    phone           VARCHAR(30),
    workplace       VARCHAR(255),
    cooperation_type VARCHAR(100),
    department      VARCHAR(255),
    position        VARCHAR(255),
    hire_date       DATE,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at      TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_employees_nid ON employees(national_id);
CREATE INDEX IF NOT EXISTS idx_employees_name ON employees(last_name, first_name);
CREATE INDEX IF NOT EXISTS idx_employees_active ON employees(is_active) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_employees_gender ON employees(gender)
    WHERE gender IS NOT NULL AND deleted_at IS NULL;

-- ---------- ۵) دوره‌ها ----------
-- قانون: هیچ دو دوره‌ی فعال (is_enabled) نباید تداخل داشته باشند (در سطح Application).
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

-- ---------- ۶) معرفی‌نامه‌ها ----------
CREATE TABLE IF NOT EXISTS referral_letters (
    id                          BIGSERIAL PRIMARY KEY,
    letter_number               VARCHAR(50) UNIQUE NOT NULL,
    employee_id                 BIGINT NOT NULL REFERENCES employees(id),
    restaurant_id               BIGINT NOT NULL REFERENCES restaurants(id),
    period_id                   BIGINT REFERENCES periods(id),
    issued_by                   BIGINT REFERENCES users(id) ON DELETE SET NULL,
    issue_date                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- Snapshots (لحظه‌ای)
    employee_name_snapshot      VARCHAR(255) NOT NULL,
    national_id_snapshot        VARCHAR(10) NOT NULL,
    personnel_code_snapshot     VARCHAR(30),
    gender_snapshot             VARCHAR(10)
                                CHECK (gender_snapshot IS NULL OR gender_snapshot IN ('male','female')),
    family_count_snapshot       SMALLINT NOT NULL,
    amount_per_person_snapshot  BIGINT NOT NULL,
    total_amount_snapshot       BIGINT NOT NULL,

    status                      VARCHAR(20) NOT NULL DEFAULT 'issued'
                                CHECK (status IN ('issued','printed','canceled')),
    printed_at                  TIMESTAMPTZ,
    canceled_at                 TIMESTAMPTZ,
    canceled_by                 BIGINT REFERENCES users(id) ON DELETE SET NULL,
    cancel_reason               TEXT,
    note                        TEXT,

    created_at                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at                  TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_letters_emp_date ON referral_letters(employee_id, issue_date);
CREATE INDEX IF NOT EXISTS idx_letters_status ON referral_letters(status);
CREATE INDEX IF NOT EXISTS idx_letters_number ON referral_letters(letter_number);
CREATE INDEX IF NOT EXISTS idx_letters_period ON referral_letters(period_id) WHERE period_id IS NOT NULL;

-- ---------- ۷) ثبت استفاده ----------
CREATE TABLE IF NOT EXISTS consumption_records (
    id                     BIGSERIAL PRIMARY KEY,
    referral_letter_id     BIGINT UNIQUE NOT NULL REFERENCES referral_letters(id),
    employee_id            BIGINT NOT NULL REFERENCES employees(id),
    restaurant_id          BIGINT NOT NULL REFERENCES restaurants(id),
    visit_date             DATE NOT NULL,
    amount_used            BIGINT NOT NULL DEFAULT 0 CHECK (amount_used >= 0),
    max_allowed_snapshot   BIGINT,
    entered_by             BIGINT REFERENCES users(id) ON DELETE SET NULL,
    status                 VARCHAR(20) NOT NULL DEFAULT 'pending'
                           CHECK (status IN ('pending','confirmed','rejected')),
    note                   TEXT,
    created_at             TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at             TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at             TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_cons_emp ON consumption_records(employee_id);
CREATE INDEX IF NOT EXISTS idx_cons_rest ON consumption_records(restaurant_id);
CREATE INDEX IF NOT EXISTS idx_cons_date ON consumption_records(visit_date);
CREATE INDEX IF NOT EXISTS idx_cons_status ON consumption_records(status);

-- ---------- ۸) دسته‌های مالی ----------
CREATE TABLE IF NOT EXISTS finance_batches (
    id                    BIGSERIAL PRIMARY KEY,
    batch_number          VARCHAR(50) UNIQUE NOT NULL,
    period_from           DATE NOT NULL,
    period_to             DATE NOT NULL,
    total_amount          BIGINT NOT NULL DEFAULT 0,
    item_count            INTEGER NOT NULL DEFAULT 0,
    exported_by           BIGINT REFERENCES users(id) ON DELETE SET NULL,
    exported_at           TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    sent_to_finance_at    TIMESTAMPTZ,
    status                VARCHAR(20) NOT NULL DEFAULT 'draft'
                          CHECK (status IN ('draft','sent','canceled')),
    file_path             VARCHAR(500),
    note                  TEXT,
    created_at            TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at            TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_batches_status ON finance_batches(status);

CREATE TABLE IF NOT EXISTS finance_batch_items (
    id                       BIGSERIAL PRIMARY KEY,
    finance_batch_id         BIGINT NOT NULL REFERENCES finance_batches(id) ON DELETE CASCADE,
    -- 🔑 UNIQUE کلید جلوگیری از ارسال مجدد به مالی
    consumption_record_id    BIGINT UNIQUE NOT NULL REFERENCES consumption_records(id),
    amount_snapshot          BIGINT NOT NULL,
    employee_name_snapshot   VARCHAR(255),
    national_id_snapshot     VARCHAR(10),
    personnel_code_snapshot  VARCHAR(30),
    restaurant_name_snapshot VARCHAR(255),
    created_at               TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_batch_items_batch ON finance_batch_items(finance_batch_id);

-- ---------- ۹) چاپ مجدد نامه ----------
CREATE TABLE IF NOT EXISTS letter_reprints (
    id                BIGSERIAL PRIMARY KEY,
    referral_letter_id BIGINT NOT NULL REFERENCES referral_letters(id) ON DELETE CASCADE,
    reprinted_by      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    reprinted_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    reason            TEXT
);
CREATE INDEX IF NOT EXISTS idx_letter_reprints_letter ON letter_reprints(referral_letter_id);

-- ---------- ۱۰) Audit Log ----------
CREATE TABLE IF NOT EXISTS audit_logs (
    id            BIGSERIAL PRIMARY KEY,
    actor_id      BIGINT REFERENCES users(id) ON DELETE SET NULL,
    actor_ip      INET,
    user_agent    TEXT,
    action        VARCHAR(80) NOT NULL,
    entity_type   VARCHAR(100),
    entity_id     BIGINT,
    before        JSONB,
    after         JSONB,
    result        VARCHAR(20) NOT NULL DEFAULT 'success'
                  CHECK (result IN ('success','fail')),
    message       TEXT,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_audit_actor ON audit_logs(actor_id, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_entity ON audit_logs(entity_type, entity_id);
CREATE INDEX IF NOT EXISTS idx_audit_action ON audit_logs(action, created_at);

-- ---------- ۱۱) Login Attempts ----------
CREATE TABLE IF NOT EXISTS login_attempts (
    id            BIGSERIAL PRIMARY KEY,
    username      VARCHAR(100) NOT NULL,
    ip            INET,
    user_agent    TEXT,
    success       BOOLEAN NOT NULL DEFAULT FALSE,
    attempted_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_login_username ON login_attempts(username, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_ip ON login_attempts(ip, attempted_at);

-- ---------- ۱۲) Import Logs ----------
CREATE TABLE IF NOT EXISTS import_logs (
    id              BIGSERIAL PRIMARY KEY,
    imported_by     BIGINT REFERENCES users(id) ON DELETE SET NULL,
    file_name       VARCHAR(255),
    total_rows      INTEGER NOT NULL DEFAULT 0,
    success_rows    INTEGER NOT NULL DEFAULT 0,
    failed_rows     INTEGER NOT NULL DEFAULT 0,
    errors          JSONB,
    imported_at     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ═══════════ جستجوی سریع (pg_trgm) ═══════════
-- اگر دسترسی CREATE EXTENSION ندارید، این بخش را نادیده بگیرید.
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE INDEX IF NOT EXISTS idx_employees_first_name_trgm ON employees USING gin (first_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_last_name_trgm ON employees USING gin (last_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_full_name_trgm ON employees USING gin ((first_name || ' ' || last_name) gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_personnel_code_trgm ON employees USING gin (personnel_code gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_employees_national_id_trgm ON employees USING gin (national_id gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_number_trgm ON referral_letters USING gin (letter_number gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_emp_name_trgm ON referral_letters USING gin (employee_name_snapshot gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_personnel_trgm ON referral_letters USING gin (personnel_code_snapshot gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_letters_national_trgm ON referral_letters USING gin (national_id_snapshot gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_restaurants_name_trgm ON restaurants USING gin (name gin_trgm_ops);

COMMIT;
