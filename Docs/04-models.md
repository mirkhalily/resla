# 📦 Modelها

## الگوی پایه

```php
class Employee extends BaseModel
{
    protected static string $table = 'employees';
    protected static bool   $softDeletes = true;
    protected static array  $allowedOrder = ['id','first_name','last_name','created_at'];
}
```

## `BaseModel` — `src/Models/BaseModel.php`

| متد | کاری که می‌کند |
|---|---|
| `find($id)` | یافتن با PK |
| `findBy($col, $value)` | یافتن با ستون (whitelist) |
| `create($data)` | درج + برگرداندن ID |
| `update($id, $data)` | به‌روزرسانی |
| `delete($id)` | soft/hard delete |
| `paginate($where, $params, $order, $page)` | صفحه‌بندی |

**نکات:**
- `filterColumns()` — حذف `_token` + تبدیل `bool` به `'true'/'false'`
- `sanitizeOrder()` — whitelist ستون‌های ORDER BY
- `safeColumn()` — whitelist ستون‌های findBy

## `User` — `src/Models/User.php`

| متد | توضیح |
|---|---|
| `findByUsername($username)` | جستجو با username |
| `findByEmail($email)` | جستجو با email |
| `updateLastLogin($id, $ip)` | ثبت آخرین ورود |
| `incrementFailed($id)` | افزایش تلاش ناموفق |
| `lock($id, $minutes)` | قفل حساب |
| `unlock($id)` | رفع قفل |
| `isLocked($user)` | آیا قفل است؟ |
| `allWithPaginate($search, $role, $page)` | لیست با فیلتر |
| `updatePassword($id, $plain)` | هش + ذخیره |

## `Employee` — `src/Models/Employee.php`

| متد | توضیح |
|---|---|
| `search($term, $limit)` | جستجوی پویا |
| `findByNationalId($nid)` | |
| `findByPersonnelCode($code)` | |
| `activeCount()` | |
| `allWithPaginate($search, $active, $page)` | |
| `fullName($e)` | |
| `upsertByNationalId($data, $userId)` | درج/به‌روزرسانی |

**نکات مهم:**
- `search()`: شرط `national_id LIKE` فقط اگر term عددی باشد
- `upsertByNationalId()`: family_count حداقل ۱
- `$allowedOrder` شامل `workplace`, `cooperation_type`

## `Restaurant` — `src/Models/Restaurant.php`

| متد | توضیح |
|---|---|
| `active()` | رستوران‌های فعال |
| `allWithPaginate($search, $active, $page)` | |

## `Period` — `src/Models/Period.php`

| متد | توضیح |
|---|---|
| `active()` | دوره‌ی فعلی |
| `allWithStatus($page)` | لیست + وضعیت |
| `computedStatus($period)` | active/upcoming/expired/disabled |
| `statusLabel($status)` | برچسب فارسی |
| `statusColor($status)` | رنگ Bootstrap |
| `lettersIssuedMap($empIds, $period)` | آیا در دوره نامه گرفته؟ |

## `Setting` — `src/Models/Setting.php`

| متد | توضیح |
|---|---|
| `get()` | خواندن (singleton) |
| `updateSettings($data, $userId)` | به‌روزرسانی |
| `validity()` | `['enabled' => bool, 'days' => int]` |

## `ReferralLetter` — `src/Models/ReferralLetter.php`

| متد | توضیح |
|---|---|
| `lastForEmployee($empId, $days)` | آخرین نامه در N روز |
| `withDetails($id)` | نامه + employee + restaurant + issuer |
| `monthlyCount()` | تعداد ماه جاری |
| `listWithFilters($search, $status, $from, $to, $page)` | |
| `listByEmployee($empId, $page)` | سابقه‌ی کارمند |
| `listByRestaurant($restId, $page)` | معرفی‌شده‌ها |
| `getReprints($letterId)` | تاریخچه‌ی چاپ |
| `searchUnused($term, $limit)` | بدون مصرف |
| `isUsable($id)` | آیا قابل استفاده است؟ |

## `Consumption` — `src/Models/Consumption.php`

| متد | توضیح |
|---|---|
| `forLetter($letterId)` | مصرف نامه |
| `isInBatch($id)` | آیا در دسته است؟ |
| `pendingForFinance($from, $to, $restaurantId)` | بدون دسته |
| `listWithFilters($status, $restId, $from, $to, $page)` | |
| `confirmedCount()` | تعداد تأییدشده |

## `FinanceBatch` — `src/Models/FinanceBatch.php`

| متد | توضیح |
|---|---|
| `withItems($id)` | دسته + آیتم‌ها |
| `countInYear($year)` | شماره‌گذاری |
| `draftCount()` | تعداد draft |
| `listWithFilters($status, $from, $to, $page)` | |
| `addItem($batchId, $item)` | درج آیتم |

## `ImportLog` — `src/Models/ImportLog.php`

| متد | توضیح |
|---|---|
| `latest($limit)` | آخرین لاگ‌ها |
| `record($data)` | درج لاگ |