<?php
namespace App\Controllers\HR;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\Consumption;
use App\Models\ReferralLetter;
use App\Models\Restaurant;
use App\Services\ConsumptionService;
use App\Validator;
use App\JalaliDate;
use App\NationalId;

class ConsumptionController
{
    public function index(): void
    {
        $status = (string) get('status', '');
        $restaurantId = get('restaurant_id');
        $page = max(1, (int) get('page', 1));

        $result = Consumption::listWithFilters(
            $status,
            $restaurantId ? (int) $restaurantId : null,
            null, null, $page
        );

        $restaurants = Restaurant::active();

        view_layout('app', 'hr.consumptions.index', [
            'result'      => $result,
            'restaurants' => $restaurants,
            'filters'     => ['status' => $status, 'restaurant_id' => $restaurantId],
            'title'       => 'استفاده شده‌ها',
        ]);
    }

    public function create(): void
    {
        $letter = null;
        $letterId = (int) get('letter_id', 0);

        if ($letterId > 0) {
            $letter = ReferralLetter::withDetails($letterId);
            if (!$letter) {
                Flash::error('نامه یافت نشد.');
                redirect('/hr/consumptions/create');
            }
            if ($letter['status'] === 'canceled') {
                Flash::error('نامه‌ی ابطال‌شده قابل استفاده نیست.');
                redirect('/hr/consumptions/create');
            }
            // آیا قبلاً استفاده شده؟
            $existing = Consumption::forLetter($letterId);
            if ($existing) {
                Flash::warning('برای این نامه قبلاً استفاده ثبت شده است.');
                redirect('/hr/consumptions/create');
            }
        }

        view_layout('app', 'hr.consumptions.create', [
            'letter' => $letter,
            'title'  => 'ثبت استفاده',
        ]);
    }

    /**
     * جستجوی AJAX نامه‌های بدون مصرف
     */
    public function searchUnused(): void
    {
        if (!is_ajax()) {
            json_response(['error' => 'درخواست باید AJAX باشد.'], 400);
        }

        $term = fa_normalize(trim((string) get('q', '')));
        if (mb_strlen($term) < 2) {
            json_response(['items' => []]);
        }

        $letters = ReferralLetter::searchUnused($term, 15);

        $items = array_map(fn($l) => [
            'id'             => (int) $l['id'],
            'letter_number'  => $l['letter_number'],
            'employee_name'  => $l['employee_name_snapshot'],
            'national_id'    => NationalId::mask($l['national_id_snapshot'] ?? ''),
            'personnel_code' => $l['personnel_code_snapshot'] ?? '—',
            'restaurant_name'=> $l['restaurant_name'] ?? '—',
            'total_amount'   => (int) $l['total_amount_snapshot'],
            'issue_date'     => JalaliDate::format($l['issue_date']),
        ], $letters);

        json_response(['items' => $items]);
    }

    public function store(): void
    {
        Csrf::check();

        $v = Validator::make($_POST);
        $v->required('referral_letter_id', 'نامه')
          ->integer('referral_letter_id', 'نامه')
          ->required('amount_used', 'مبلغ')
          ->integer('amount_used', 'مبلغ')
          ->required('visit_date', 'تاریخ مراجعه')
          ->dateJalali('visit_date', 'تاریخ مراجعه');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            redirect('/hr/consumptions/create?letter_id=' . (int) ($_POST['referral_letter_id'] ?? 0));
        }

        $service = new ConsumptionService();
        $result = $service->register(
            (int) $_POST['referral_letter_id'],
            (int) $_POST['amount_used'],
            $_POST['visit_date'],
            Auth::user()['id'],
            trim((string) ($_POST['note'] ?? '')) ?: null
        );

        if (!$result['ok']) {
            Flash::error($result['error']);
            redirect('/hr/consumptions/create?letter_id=' . (int) ($_POST['referral_letter_id'] ?? 0));
        }

        Flash::success('استفاده ثبت شد.');
        redirect('/hr/consumptions');
    }

    public function confirm(string $id): void
    {
        Csrf::check();

        $service = new ConsumptionService();
        $result = $service->confirm((int) $id, Auth::user()['id']);

        if (!$result['ok']) {
            Flash::error($result['error']);
        } else {
            Flash::success('رکورد تأیید شد.');
        }
        redirect('/hr/consumptions');
    }

    public function reject(string $id): void
    {
        Csrf::check();

        $reason = fa_normalize(trim((string) post('reason', '')));
        if ($reason === '') {
            Flash::error('دلیل رد الزامی است.');
            redirect('/hr/consumptions');
        }

        $service = new ConsumptionService();
        $result = $service->reject((int) $id, Auth::user()['id'], $reason);

        if (!$result['ok']) {
            Flash::error($result['error']);
        } else {
            Flash::success('رکورد رد شد.');
        }
        redirect('/hr/consumptions');
    }

    /**
     * حذف رکورد مصرف (فقط خارج از دسته‌های مالی) — مجوز consumptions.delete
     */
    public function destroy(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $cr = Consumption::find($id);

        if (!$cr) {
            Flash::error('رکورد مصرف یافت نشد.');
            redirect('/hr/consumptions');
        }

        if (Consumption::isInBatch($id)) {
            Flash::error('این رکورد در دستهٔ مالی ثبت شده است؛ ابتدا آن را از دسته حذف کنید.');
            redirect('/hr/consumptions');
        }

        Consumption::delete($id);

        AuditLog::record(
            'consumption.deleted', 'Consumption', $id,
            $cr, null,
            'success', 'حذف رکورد مصرف'
        );

        Flash::success('رکورد مصرف حذف شد.');
        redirect('/hr/consumptions');
    }
}