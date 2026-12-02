# ⚙️ Serviceها — منطق کسب‌وکار

**قواعد کلی:**
- هر Service از `Database::transaction()` برای عملیات چندمرحله‌ای
- از `FOR UPDATE` برای جلوگیری از race
- از `AuditLog::record()` برای ثبت رویداد
- هرگز با `$_POST`/`$_GET` کار نمی‌کند

## `LetterService` — `src/Services/LetterService.php`

### `checkPeriod($employeeId): array`

```php
[
    'allowed' => bool,
    'last'    => [...] | null,
    'period'  => [...] | null,
]
```

منطق:
1. `Period::active()`
2. اگر دوره وجود داشت: چک نامه در بازه
3. اگر نبود: از `period_days` (legacy)

### `issue($employeeId, $restaurantId, $issuerId, $note): array`

قلب سیستم:

```
1. SELECT employee FOR UPDATE       ← قفل
2. checkPeriod()                    ← بررسی بازه
3. نرخ از دوره‌ی فعال یا settings
4. SerialNumber::nextLetter()       ← شماره اتمیک
5. INSERT referral_letters          ← snapshot
6. AuditLog::record()
```

خروجی:
```php
['ok' => true, 'id' => 123, 'letter_number' => '1404/0043']
['ok' => false, 'error' => '...', 'last' => [...]]
```

### `markPrinted($letterId, $userId): void`

وضعیت → printed (idempotent).

### `cancel($letterId, $userId, $reason): array`

ابطال (ممنوع اگر مصرف دارد).

### نکات حیاتی

- قفل employee → جلوگیری از صدور همزمان
- قفل settings (SerialNumber) → شماره تکراری
- Snapshot نرخ → تغییر نرخ روی نامه‌های قدیمی اثر ندارد

## `ConsumptionService` — `src/Services/ConsumptionService.php`

### `register($letterId, $amount, $visitDateJalali, $userId, $note): array`

```
1. SELECT letter FOR UPDATE
2. چک canceled نباشد
3. چک مبلغ >= 0
4. JalaliDate::parse(visit_date)
5. چک visit_date >= issue_date
6. چک قبلاً مصرف ثبت نشده
7. INSERT با status='confirmed'  ← تأیید خودکار
8. AuditLog::record()
```

### `reject($id, $userId, $reason): array`

رد مصرف (فقط اگر در دسته نباشد).

## `FinanceService` — `src/Services/FinanceService.php`

### `createBatch($from, $to, $exporterId, $note, $restaurantId): array`

```
1. اعتبارسنجی تاریخ‌ها
2. کوئری مصرف‌های confirmed + NOT IN batch_items + فیلتر رستوران
3. FOR UPDATE OF cr SKIP LOCKED   ← قفل با skip
4. اگر خالی → خطا
5. ساخت batch + items با snapshot
6. AuditLog::record()
```

**SKIP LOCKED:** اگر دو کاربر همزمان، هر کدام رکوردهای متفاوت.

### `markSent($batchId, $filePath): array`

ارسال قطعی.

### `cancel($batchId, $reason): array`

ابطال (فقط draft).

### `preview($from, $to, $restaurantId): array`

پیش‌نمایش.

## `ImportService` — `src/Services/ImportService.php`

جریان سه‌مرحله‌ای:

```
آپلود → saveAndAnalyze() → نمایش نگاشت
      → previewWithMapping() → پیش‌نمایش
      → executePreview() → اجرا
```

### `saveAndAnalyze($tmpPath, $originalName, $userId)`

- ذخیره در `storage/tmp/import_files/`
- استخراج هدرها + تشخیص خودکار
- نمونه ۳ ردیف

### `previewWithMapping($fileToken, $mapping, $userId)`

- پارس با نگاشت
- تحلیل: new/update/unchanged/error
- ذخیره JSON در `storage/tmp/import_XXX.json`

### `executePreview($token, $userId)`

- خواندن JSON
- `Employee::upsertByNationalId()`
- ثبت ImportLog + AuditLog

### `TARGET_FIELDS`

```php
'personnel_code'   => 'کد پرسنلی',
'first_name'       => 'نام',
'last_name'        => 'نام خانوادگی',
'national_id'      => 'کد ملی',
'family_count'     => 'مجموع خانوار',
'phone'            => 'تلفن همراه',
'workplace'        => 'محل خدمت',
'cooperation_type' => 'نوع همکاری',
```

### `HEADER_MAP`

نگاشت جامع فارسی + عربی + انگلیسی.

## `RestaurantImportService` — `src/Services/RestaurantImportService.php`

مشابه ImportService ولی:
- تشخیص با `name`
- فیلدها: name, address, phone, is_active