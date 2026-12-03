# 🗄️ اسکیمای دیتابیس

## فهرست
1. [نمای کلی](#نمای-کلی)
2. [جداول اصلی](#جداول-اصلی)
3. [روابط](#روابط)
4. [Constraintهای حیاتی](#constraintهای-حیاتی)
5. [مایگریشن‌ها](#مایگریشنها)

## نمای کلی

```
users → audit_logs

employees ────┐
              ├──► referral_letters ──► consumption_records ──► finance_batch_items ──► finance_batches
periods  ─────┘

restaurants ──► referral_letters
restaurants ──► consumption_records

settings (singleton)
```

## جداول اصلی

### ۱) `users` — کاربران

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | شناسه |
| `name` | VARCHAR(255) | نام |
| `full_name` | VARCHAR(255) | نام کامل |
| `username` | VARCHAR(100) UNIQUE | نام کاربری |
| `email` | VARCHAR(255) UNIQUE | ایمیل |
| `national_id` | VARCHAR(10) UNIQUE | کد ملی |
| `password` | VARCHAR(255) | Hash (bcrypt cost=12) |
| `role` | VARCHAR(20) | `admin` \| `hr` \| `finance` \| `user` |
| `permissions` | JSONB | مجوزهای اضافی |
| `is_active` | BOOLEAN | فعال |
| `two_factor_secret` | TEXT | TOTP secret |
| `two_factor_enabled` | BOOLEAN | 2FA فعال |
| `two_factor_recovery_codes` | TEXT | کدهای بازیابی |
| `failed_attempts` | SMALLINT | تلاش‌های ناموفق |
| `locked_until` | TIMESTAMPTZ | قفل تا |
| `last_login_at` | TIMESTAMPTZ | آخرین ورود |
| `last_login_ip` | INET | IP آخرین ورود |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMPTZ | timestamps |

### ۲) `employees` — کارکنان

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `first_name`, `last_name` | VARCHAR(100) | نام و نام خانوادگی |
| `national_id` | VARCHAR(10) UNIQUE | کد ملی |
| `personnel_code` | VARCHAR(30) | کد پرسنلی |
| `family_count` | SMALLINT | حداقل ۱ |
| `phone` | VARCHAR(30) | تلفن |
| `workplace` | VARCHAR(255) | محل خدمت |
| `cooperation_type` | VARCHAR(100) | نوع همکاری |
| `department`, `position` | VARCHAR(255) | legacy |
| `hire_date` | DATE | تاریخ استخدام |
| `is_active` | BOOLEAN | فعال |
| `created_by`, `updated_by` | BIGINT FK | کاربر |
| `created_at`, `updated_at`, `deleted_at` | TIMESTAMPTZ | |

### ۳) `restaurants` — رستوران‌ها

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `name` | VARCHAR(255) | نام رستوران |
| `address` | TEXT | آدرس |
| `phone` | VARCHAR(30) | تلفن |
| `is_active` | BOOLEAN | فعال |
| timestamps + soft delete | | |

### ۴) `periods` — دوره‌ها

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `title` | VARCHAR(255) | عنوان |
| `start_date` | DATE | تاریخ شروع |
| `end_date` | DATE | تاریخ پایان |
| `amount_per_person` | BIGINT | نرخ هر نفر |
| `is_enabled` | BOOLEAN | فعال |
| `created_by`, `updated_by` | BIGINT FK | |

**قانون تداخل:** هیچ دو دوره‌ی فعالی نباید تداخل داشته باشند.

**وضعیت محاسبه‌شده:**
- `active` — امروز بین start و end
- `upcoming` — start در آینده
- `expired` — end گذشته
- `disabled` — is_enabled = false

### ۵) `referral_letters` — معرفی‌نامه‌ها

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `letter_number` | VARCHAR(50) UNIQUE | شماره نامه |
| `employee_id` | BIGINT FK | |
| `restaurant_id` | BIGINT FK | |
| `issued_by` | BIGINT FK → users | |
| `issue_date` | TIMESTAMPTZ | |
| `employee_name_snapshot` | VARCHAR(255) | Snapshot |
| `national_id_snapshot` | VARCHAR(10) | |
| `personnel_code_snapshot` | VARCHAR(30) | |
| `family_count_snapshot` | SMALLINT | |
| `amount_per_person_snapshot` | BIGINT | |
| `total_amount_snapshot` | BIGINT | |
| `period_id` | BIGINT FK → periods | |
| `status` | VARCHAR(20) | `issued` \| `printed` \| `canceled` |
| `printed_at`, `canceled_at` | TIMESTAMPTZ | |
| `canceled_by`, `cancel_reason` | | |
| `note` | TEXT | |
| timestamps + soft delete | | |

### ۶) `consumption_records` — مصرف

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `referral_letter_id` | BIGINT UNIQUE FK | جلوگیری از تکرار |
| `employee_id`, `restaurant_id` | BIGINT FK | |
| `visit_date` | DATE | |
| `amount_used` | BIGINT | |
| `max_allowed_snapshot` | BIGINT | |
| `entered_by` | BIGINT FK → users | |
| `status` | VARCHAR(20) | `pending` \| `confirmed` \| `rejected` |
| `note` | TEXT | |
| timestamps + soft delete | | |

مصرف بلافاصله `confirmed` می‌شود.

### ۷) `finance_batches` — دسته‌های مالی

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `batch_number` | VARCHAR(50) UNIQUE | FIN-1404-0007 |
| `period_from`, `period_to` | DATE | |
| `total_amount` | BIGINT | |
| `item_count` | INTEGER | |
| `exported_by` | BIGINT FK | |
| `exported_at` | TIMESTAMPTZ | |
| `sent_to_finance_at` | TIMESTAMPTZ | |
| `status` | VARCHAR(20) | `draft` \| `sent` \| `canceled` |
| `note` | TEXT | |

### ۸) `finance_batch_items` — آیتم‌های دسته

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `finance_batch_id` | BIGINT FK | |
| `consumption_record_id` | BIGINT UNIQUE FK | جلوگیری از ارسال مجدد |
| `amount_snapshot` | BIGINT | |
| `employee_name_snapshot` | VARCHAR(255) | |
| `national_id_snapshot` | VARCHAR(10) | |
| `personnel_code_snapshot` | VARCHAR(30) | |
| `restaurant_name_snapshot` | VARCHAR(255) | |

UNIQUE روی `consumption_record_id` حیاتی است.

### ۹) `audit_logs` — رویدادنگاری

| ستون | نوع | توضیح |
|---|---|---|
| `id` | BIGSERIAL PK | |
| `actor_id` | BIGINT FK | |
| `actor_ip` | INET | |
| `user_agent` | TEXT | |
| `action` | VARCHAR(80) | letter.issued |
| `entity_type` | VARCHAR(100) | نام کلاس |
| `entity_id` | BIGINT | |
| `before`, `after` | JSONB | |
| `result` | VARCHAR(20) | `success` \| `fail` |
| `message` | TEXT | |

### ۱۰) `login_attempts` — تلاش‌های ورود

| ستون | نوع |
|---|---|
| `id` | BIGSERIAL PK |
| `username` | VARCHAR(100) |
| `ip` | INET |
| `user_agent` | TEXT |
| `success` | BOOLEAN |
| `attempted_at` | TIMESTAMPTZ |

### ۱۱) `import_logs` — لاگ ایمپورت

| ستون | نوع |
|---|---|
| `id` | BIGSERIAL PK |
| `imported_by` | BIGINT FK |
| `file_name` | VARCHAR(255) |
| `total_rows`, `success_rows`, `failed_rows` | INTEGER |
| `errors` | JSONB |
| `imported_at` | TIMESTAMPTZ |

### ۱۲) `settings` — تنظیمات (id=1)

| ستون | نوع | توضیح |
|---|---|---|
| `id` | SMALLINT PK | CHECK (id=1) |
| `period_days` | INTEGER | legacy |
| `default_amount_per_person` | BIGINT | legacy |
| `university_name` | VARCHAR(255) | |
| `letterhead_text` | TEXT | |
| `letter_serial_prefix` | VARCHAR(20) | |
| `last_serial_year`, `last_serial_number` | | |
| `letter_logo_path` | VARCHAR(255) | |
| `letter_org_line1`, `letter_org_line2` | VARCHAR(255) | |
| `letter_bismillah`, `letter_greeting`, `letter_salaam` | | |
| `letter_body_template` | TEXT | با {variables} |
| `letter_notes` | TEXT | |
| `letter_signature_name/title/org` | VARCHAR(255) | |
| `letter_footer_address/phone/website/email` | | |
| `letter_validity_enabled` | BOOLEAN | |
| `letter_validity_days` | INTEGER | |
| `updated_by`, `updated_at` | | |

### ۱۳) `letter_reprints` — چاپ مجدد

| ستون | نوع |
|---|---|
| `id` | BIGSERIAL PK |
| `referral_letter_id` | BIGINT FK |
| `reprinted_by` | BIGINT FK |
| `reprinted_at` | TIMESTAMPTZ |
| `reason` | TEXT |

## روابط

| از | به | نوع |
|---|---|---|
| `referral_letters` | `employees` | N:1 |
| `referral_letters` | `restaurants` | N:1 |
| `referral_letters` | `periods` | N:1 |
| `consumption_records` | `referral_letters` | 1:1 UNIQUE |
| `finance_batch_items` | `consumption_records` | 1:1 UNIQUE |
| `finance_batch_items` | `finance_batches` | N:1 |

## Constraintهای حیاتی

```sql
UNIQUE (referral_letter_id) ON consumption_records
UNIQUE (consumption_record_id) ON finance_batch_items
UNIQUE (letter_number) ON referral_letters
CHECK (family_count >= 1)
CHECK (end_date >= start_date) ON periods
CHECK (id = 1) ON settings
```

## مایگریشن‌ها

### نصب تازه

`database/schema.sql` اسکیمای کامل و به‌روز (نسخهٔ 1.0.x) را می‌سازد؛ نیازی به migrationها نیست:

```bash
psql -U <user> -d <db> -f database/schema.sql
psql -U <user> -d <db> -f database/seed.sql
```

### ارتقای دیتابیس قدیمی

همه‌ی migrationها **idempotent** هستند (با `IF NOT EXISTS`) و می‌توان آن‌ها را چند بار اجرا کرد. ترتیب اجرا:

```bash
psql -U <user> -d <db> -f database/migration_user_permissions.sql      # users.permissions
psql -U <user> -d <db> -f database/migration_2fa.sql                    # users.two_factor_*
psql -U <user> -d <db> -f database/migration_letter_settings.sql       # settings.letter_*
psql -U <user> -d <db> -f database/migration_letter_validity.sql       # settings.letter_validity_*
psql -U <user> -d <db> -f database/migration_personnel_code.sql        # employees.personnel_code
psql -U <user> -d <db> -f database/migration_letter_personnel_code.sql # snapshot کد پرسنلی در نامه/دستهٔ مالی
psql -U <user> -d <db> -f database/migration_employee_extra.sql        # employees.workplace/cooperation_type
psql -U <user> -d <db> -f database/migration_add_gender.sql            # employees.gender + gender_snapshot
psql -U <user> -d <db> -f database/migration_periods.sql               # جدول periods + referral_letters.period_id
psql -U <user> -d <db> -f database/migration_reprints.sql              # جدول letter_reprints
psql -U <user> -d <db> -f database/migration_user_permissions.sql     # ستون user_permissions در users
psql -U <user> -d <db> -f database/migration_ui_settings.sql          # ui_theme + letter_gap_*
psql -U <user> -d <db> -f database/migration_search_indexes.sql       # ایندکس‌های pg_trgm (اختیاری)
```

در محیط Docker:

```bash
docker compose exec -T db psql -U prk -d prk < database/migration_xxx.sql
```