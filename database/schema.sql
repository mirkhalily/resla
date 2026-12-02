-- ═══════════════════════════════════════════════════════
-- سامانه معرفی‌نامه — Schema کامل PostgreSQL
-- اجرا: psql -U username -d database -f schema.sql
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
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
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
    id            BIGSERIAL PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    national_id   VARCHAR(10) UNIQUE NOT NULL,
    family_count  SMALLINT NOT NULL DEFAULT 0 CHECK (family_count >= 0),
    department    VARCHAR(255),
    position      VARCHAR(255),
    phone         VARCHAR(30),
    hire_date     DATE,
    is_active     BOOLEAN NOT NULL DEFAULT TRUE,
    created_by    BIGINT REFERENCES users(id) ON DELETE SET NULL,
    updated_by    BIGINT REFERENCES users(id) ON DELETE SET NULL,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    deleted_at    TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_employees_nid ON employees(national_id);
CREATE INDEX IF NOT EXISTS idx_employees_name ON employees(last_name, first_name);
CREATE INDEX IF NOT EXISTS idx_employees_active ON employees(is_active) WHERE deleted_at IS NULL;

-- ---------- ۵) معرفی‌نامه‌ها ----------
CREATE TABLE IF NOT EXISTS referral_letters (
    id                          BIGSERIAL PRIMARY KEY,
    letter_number               VARCHAR(50) UNIQUE NOT NULL,
    employee_id                 BIGINT NOT NULL REFERENCES employees(id),
    restaurant_id               BIGINT NOT NULL REFERENCES restaurants(id),
    issued_by                   BIGINT REFERENCES users(id) ON DELETE SET NULL,
    issue_date                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- Snapshots (لحظه‌ای)
    employee_name_snapshot      VARCHAR(255) NOT NULL,
    national_id_snapshot        VARCHAR(10) NOT NULL,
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

-- ---------- ۶) ثبت استفاده ----------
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

-- ---------- ۷) دسته‌های مالی ----------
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
    restaurant_name_snapshot VARCHAR(255),
    created_at               TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_batch_items_batch ON finance_batch_items(finance_batch_id);

-- ---------- ۸) Audit Log ----------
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

-- ---------- ۹) Login Attempts ----------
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

-- ---------- ۱۰) Import Logs ----------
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

COMMIT;