# 🔄 فرآیندهای کسب‌وکار

## فهرست
1. [مدیریت کارکنان](#۱-مدیریت-کارکنان)
2. [ایمپورت اکسل](#۲-ایمپورت-اکسل)
3. [صدور نامه](#۳-صدور-نامه)
4. [چاپ نامه](#۴-چاپ-نامه)
5. [ثبت مصرف](#۵-ثبت-مصرف)
6. [دسته‌ی مالی](#۶-دستهی-مالی)
7. [ارسال به مالی](#۷-ارسال-به-مالی)
8. [مدیریت دوره‌ها](#۸-مدیریت-دورهها)

## ۱) مدیریت کارکنان

```
کارکنان → افزودن/ویرایش/ایمپورت
  ├─ مدیر: دسترسی کامل
  └─ کارگزینی: مشاهده + سابقه

فیلدهای الزامی:
- نام، نام خانوادگی
- کد ملی (چک‌سام)
- تعداد خانواده (≥ ۱)

فیلدهای اختیاری:
- کد پرسنلی
- تلفن
- محل خدمت
- نوع همکاری
```

## ۲) ایمپورت اکسل

```
/admin/import → آپلود (CSV/XLSX)

مرحله ۱: نگاشت
  تشخیص خودکار هدرها
  کاربر می‌تواند تغییر دهد

مرحله ۲: پیش‌نمایش
  جدید (سبز)
  به‌روزرسانی (زرد با تغییرات)
  بدون تغییر (خاکستری)
  خطا (قرمز)

مرحله ۳: تأیید
  Employee::upsertByNationalId()
  ثبت ImportLog + AuditLog
```

هیچ تغییری در مرحله ۲ اعمال نمی‌شود.

## ۳) صدور نامه

```
[کارکنان] → دکمه «صدور»

/hr/letters/create?employee_id=X

LetterService::checkPeriod()
  ├─ نامه گرفته → خطا
  └─ مجاز → فرم

انتخاب رستوران + یادداشت

POST /hr/letters

LetterService::issue():
  1) قفل employee FOR UPDATE
  2) چک دوره
  3) Snapshot نرخ
  4) SerialNumber::nextLetter()
  5) INSERT referral_letters

Redirect → /hr/letters/{id}/print
```

Snapshot:
- `employee_name_snapshot`
- `national_id_snapshot`
- `personnel_code_snapshot`
- `family_count_snapshot`
- `amount_per_person_snapshot`
- `total_amount_snapshot`

## ۴) چاپ نامه

```
/hr/letters/{id}/print

LetterService::markPrinted()
  status: issued → printed

view('letters.referral')
  A5 layout
  محاسبه‌ی expire_date
  جایگزینی {variables}

دکمه → window.print()
```

## ۵) ثبت مصرف

```
دو راه:
  از /hr/consumptions → جستجو
  از /hr/letters → دکمه

ConsumptionService::register()
  چک canceled نباشد
  چک مبلغ ≥ ۰
  چک تاریخ معتبر
  UNIQUE referral_letter_id
  INSERT با status='confirmed'
```

مصرف بلافاصله confirmed است.

## ۶) دسته‌ی مالی

```
/finance/batches/preview

فیلترها:
  بازه‌ی تاریخ
  رستوران (اختیاری)

FinanceService::preview()
  status='confirmed'
  NOT IN finance_batch_items
  visit_date BETWEEN

نمایش لیست

POST /finance/batches

FinanceService::createBatch()
  1) SELECT FOR UPDATE SKIP LOCKED
  2) INSERT finance_batches
  3) INSERT finance_batch_items
```

## ۷) ارسال به مالی

```
/finance/batches/{id} (draft)

دکمه «ارسال به مالی»

FinanceService::markSent()
  status: draft → sent
  sent_to_finance_at = NOW()

از این پس:
- در هیچ دسته‌ی دیگر ظاهر نمی‌شوند
- قابل حذف توسط admin
```

## ۸) مدیریت دوره‌ها

```
تنظیمات → تب «دوره‌ها»

لیست:
  🟢 فعال (start <= today <= end)
  🔵 در انتظار شروع
  ⚫ منقضی
  🔴 غیرفعال

افزودن:
  چک تداخل با دوره‌های فعال
  تداخل → خطا
```

قانون: دو دوره‌ی فعال نمی‌توانند تداخل داشته باشند.

```sql
SELECT * FROM periods
WHERE is_enabled = TRUE
  AND start_date <= :end_date
  AND end_date   >= :start_date
  AND id != :exclude_id
```

## فرآیند حذف

| موجودیت | حذف عادی | حذف ادمین |
|---|---|---|
| نامه | فقط ابطال | cascade: batch_items + consumptions + soft delete |
| دسته مالی | فقط draft | حذف کامل هر وضعیتی |
| کارمند | Soft delete | — |
| کاربر | Soft delete | — |