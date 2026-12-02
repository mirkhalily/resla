# 📚 مستندات سامانه معرفی‌نامه دانشگاه

> **هدف این پوشه:** آشنایی کامل توسعه‌دهنده‌ی انسانی یا عامل هوش مصنوعی با ساختار، فرآیندها و نقاط توسعه‌ی سامانه.

## 🎯 از کجا شروع کنم؟

| اگر می‌خواهید... | این فایل را بخوانید |
|---|---|
| تصویر کلی از سامانه بگیرید | [`01-architecture.md`](01-architecture.md) |
| با دیتابیس آشنا شوید | [`02-database.md`](02-database.md) |
| سیستم ورود و مجوزها را بفهمید | [`03-auth.md`](03-auth.md) |
| Modelها را ببینید | [`04-models.md`](04-models.md) |
| منطق کسب‌وکار را ببینید | [`05-services.md`](05-services.md) |
| Endpointها را پیدا کنید | [`07-routes.md`](07-routes.md) |
| فرآیندها را متوجه شوید | [`09-workflows.md`](09-workflows.md) |
| ویژگی جدید اضافه کنید | [`12-extending.md`](12-extending.md) |
| **راهنمای کاربری (کار با نرم‌افزار)** | [`15-user-guide.md`](15-user-guide.md) |

## 🧭 مسیر پیشنهادی مطالعه (برای AI Agent)

1. `01-architecture.md` — درک کلی
2. `02-database.md` — اسکیمای کامل
3. `03-auth.md` — نقش‌ها و مجوزها
4. `09-workflows.md` — فرآیندهای اصلی
5. `04-models.md` + `05-services.md` — لایه‌ی داده
6. `06-controllers.md` + `07-routes.md` — لایه‌ی کنترل
7. `08-views.md` — لایه‌ی نمایش
8. `12-extending.md` + `13-common-patterns.md` — قواعد توسعه
9. `11-security.md` — اقدامات امنیتی
10. `14-known-issues.md` — محدودیت‌های فعلی

## ⚡ دستورهای سریع

### نصب تازه

```bash
psql -U <user> -d <db> -f database/schema.sql
psql -U <user> -d <db> -f database/seed.sql
```

### ارتقای دیتابیس موجود

migrationها را به ترتیب فهرست [`02-database.md`](02-database.md) اجرا کنید (همگی idempotent):

```bash
psql -U <user> -d <db> -f database/migration_xxx.sql
```

### در محیط Docker (اختیاری — توسعه)

```bash
docker compose up -d
docker compose logs -f php
docker compose exec -T db psql -U prk -d prk < database/migration_xxx.sql
docker compose exec db psql -U prk -d prk
```

### لاگ‌ها

```bash
tail -50 storage/logs/app.log
```
