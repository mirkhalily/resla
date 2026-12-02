<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\Period;
use App\Database;
use App\JalaliDate;
use App\Validator;

class PeriodController
{
    /**
     * ریدایرکت به تب دوره‌ها در تنظیمات
     */
    public function index(): void
    {
        redirect('/admin/settings#tab-periods');
    }

    public function create(): void
    {
        view_layout('app', 'admin.periods.form', [
            'period' => null,
            'title'  => 'افزودن دوره',
        ]);
    }

    public function store(): void
    {
        Csrf::check();

        // ═══════ اعتبارسنجی ═══════
        $v = Validator::make($_POST);
        $v->required('title', 'عنوان دوره')->max('title', 255, 'عنوان')
          ->required('start_date', 'تاریخ شروع')->dateJalali('start_date', 'تاریخ شروع')
          ->required('end_date', 'تاریخ پایان')->dateJalali('end_date', 'تاریخ پایان')
          ->required('amount_per_person', 'مبلغ هر نفر')
          ->integer('amount_per_person', 'مبلغ هر نفر');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect('/admin/periods/create');
        }

        $start = JalaliDate::parse($_POST['start_date']);
        $end   = JalaliDate::parse($_POST['end_date']);

        if ($start > $end) {
            Flash::error('تاریخ پایان نمی‌تواند قبل از شروع باشد.');
            $_SESSION['_old'] = $_POST;
            redirect('/admin/periods/create');
        }

        // ═══════ چک تداخل (فقط برای دوره‌های فعال) ═══════
        $isEnabled = ($_POST['is_enabled'] ?? '0') === '1';

        if ($isEnabled) {
            $overlap = $this->findOverlap($start, $end);
            if ($overlap) {
                $overlapRange = JalaliDate::format($overlap['start_date'])
                    . ' تا '
                    . JalaliDate::format($overlap['end_date']);

                Flash::error(
                    'بازه‌ی زمانی وارد شده با دوره‌ی فعال «' . $overlap['title'] . '» '
                    . '(' . $overlapRange . ') تداخل دارد. '
                    . 'ابتدا دوره‌ی قبلی را غیرفعال یا ویرایش کنید.'
                );
                $_SESSION['_old'] = $_POST;
                redirect('/admin/periods/create');
            }
        }

        // ═══════ ثبت ═══════
        $id = Period::create([
            'title'             => fa_normalize(trim($_POST['title'])),
            'start_date'        => $start,
            'end_date'          => $end,
            'amount_per_person' => (int) $_POST['amount_per_person'],
            'is_enabled'        => $isEnabled,
            'created_by'        => Auth::user()['id'],
            'updated_by'        => Auth::user()['id'],
        ]);

        AuditLog::record('period.created', 'Period', $id, null,
            [
                'title'      => $_POST['title'],
                'start_date' => $start,
                'end_date'   => $end,
                'is_enabled' => $isEnabled,
            ],
            'success', 'ایجاد دوره');

        Flash::success('دوره ثبت شد.');
        redirect('/admin/settings#tab-periods');
    }

    public function edit(string $id): void
    {
        $period = Period::find((int) $id);
        if (!$period) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        view_layout('app', 'admin.periods.form', [
            'period' => $period,
            'title'  => 'ویرایش دوره',
        ]);
    }

    public function update(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $period = Period::find($id);
        if (!$period) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        // ═══════ اعتبارسنجی ═══════
        $v = Validator::make($_POST);
        $v->required('title', 'عنوان دوره')->max('title', 255, 'عنوان')
          ->required('start_date', 'تاریخ شروع')->dateJalali('start_date', 'تاریخ شروع')
          ->required('end_date', 'تاریخ پایان')->dateJalali('end_date', 'تاریخ پایان')
          ->required('amount_per_person', 'مبلغ هر نفر')
          ->integer('amount_per_person', 'مبلغ هر نفر');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect("/admin/periods/{$id}/edit");
        }

        $start = JalaliDate::parse($_POST['start_date']);
        $end   = JalaliDate::parse($_POST['end_date']);

        if ($start > $end) {
            Flash::error('تاریخ پایان نمی‌تواند قبل از شروع باشد.');
            $_SESSION['_old'] = $_POST;
            redirect("/admin/periods/{$id}/edit");
        }

        // ═══════ چک تداخل (به‌جز خودش) ═══════
        $isEnabled = ($_POST['is_enabled'] ?? '0') === '1';

        if ($isEnabled) {
            $overlap = $this->findOverlap($start, $end, $id);
            if ($overlap) {
                $overlapRange = JalaliDate::format($overlap['start_date'])
                    . ' تا '
                    . JalaliDate::format($overlap['end_date']);

                Flash::error(
                    'بازه‌ی زمانی وارد شده با دوره‌ی فعال «' . $overlap['title'] . '» '
                    . '(' . $overlapRange . ') تداخل دارد. '
                    . 'ابتدا دوره‌ی دیگر را غیرفعال یا ویرایش کنید.'
                );
                $_SESSION['_old'] = $_POST;
                redirect("/admin/periods/{$id}/edit");
            }
        }

        // ═══════ ذخیره ═══════
        Period::update($id, [
            'title'             => fa_normalize(trim($_POST['title'])),
            'start_date'        => $start,
            'end_date'          => $end,
            'amount_per_person' => (int) $_POST['amount_per_person'],
            'is_enabled'        => $isEnabled,
            'updated_by'        => Auth::user()['id'],
        ]);

        AuditLog::record('period.updated', 'Period', $id, $period,
            [
                'title'      => $_POST['title'],
                'start_date' => $start,
                'end_date'   => $end,
                'is_enabled' => $isEnabled,
            ],
            'success', 'ویرایش دوره');

        Flash::success('دوره ویرایش شد.');
        redirect('/admin/settings#tab-periods');
    }

    public function destroy(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $period = Period::find($id);
        if (!$period) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        // بررسی استفاده در نامه‌ها
        $used = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters WHERE period_id = :id AND deleted_at IS NULL",
            ['id' => $id]
        );
        if ((int) ($used['c'] ?? 0) > 0) {
            Flash::error('این دوره در نامه‌های صادرشده استفاده شده و قابل حذف نیست. آن را غیرفعال کنید.');
            redirect('/admin/settings#tab-periods');
        }

        Period::delete($id);
        AuditLog::record('period.deleted', 'Period', $id, $period, null, 'success', 'حذف دوره');

        Flash::success('دوره حذف شد.');
        redirect('/admin/settings#tab-periods');
    }

    // ═══════════════════════════════════════════════════════
    // ⚡ چک تداخل بازه
    // ═══════════════════════════════════════════════════════

    /**
     * پیدا کردن دوره‌ی فعالی که با بازه‌ی داده‌شده تداخل دارد.
     *
     * منطق تداخل: دو بازه تداخل دارند اگر هر دو شرط زیر برقرار باشد:
     *   - start_date دوره‌ی موجود <= end_date بازه‌ی جدید
     *   - end_date دوره‌ی موجود >= start_date بازه‌ی جدید
     *
     * @param  string   $start     تاریخ شروع (Y-m-d)
     * @param  string   $end       تاریخ پایان (Y-m-d)
     * @param  int|null $excludeId شناسه‌ی دوره‌ای که باید نادیده گرفته شود (برای ویرایش)
     * @return array|null          دوره‌ی متداخل یا null
     */
    private function findOverlap(string $start, string $end, ?int $excludeId = null): ?array
    {
        $sql = "SELECT * FROM periods
                WHERE is_enabled = TRUE
                  AND start_date <= :end_date
                  AND end_date   >= :start_date";

        $params = [
            'start_date' => $start,
            'end_date'   => $end,
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $sql .= " ORDER BY start_date DESC LIMIT 1";

        return Database::selectOne($sql, $params);
    }
}