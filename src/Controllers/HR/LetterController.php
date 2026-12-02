<?php
namespace App\Controllers\HR;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\AuditLog;
use App\Database;
use App\Models\Employee;
use App\Models\Period;
use App\Models\ReferralLetter;
use App\Models\Restaurant;
use App\Models\Setting;
use App\Services\LetterService;
use App\Validator;

class LetterController
{
    public function index(): void
    {
        $search = trim((string) get('q', ''));
        $status = (string) get('status', '');
        $from   = (string) get('from', '');
        $to     = (string) get('to', '');
        $page   = max(1, (int) get('page', 1));

        $fromDate = \App\JalaliDate::parse($from);
        $toDate   = \App\JalaliDate::parse($to);

        $sort = (string) get('sort', 'issue_date');
        $dir  = strtolower((string) get('dir', 'desc'));
        $dir  = $dir === 'asc' ? 'asc' : 'desc';

        $result = ReferralLetter::listWithFilters(
            $search, $status, $fromDate, $toDate, $page, $sort, $dir
        );

        $activePeriod = Period::active();

        view_layout('app', 'hr.letters.index', [
            'result'       => $result,
            'filters'      => compact('search', 'status', 'from', 'to'),
            'sort'         => $sort,
            'dir'          => $dir,
            'activePeriod' => $activePeriod,
            'title'        => 'معرفی‌نامه‌ها',
        ]);
    }

    public function create(): void
    {
        $activePeriod = Period::active();
        if (!$activePeriod) {
            Flash::warning('هیچ دوره‌ی فعالی وجود ندارد. برای صدور نامه، ابتدا از تنظیمات → دوره‌ها یک دوره تعریف کنید.');
            redirect('/hr/letters');
        }

        $restaurants = Restaurant::active();
        $employeeId  = (int) get('employee_id', 0);

        $employee = null;
        $error    = null;

        if ($employeeId > 0) {
            $employee = Employee::find($employeeId);
            if ($employee) {
                $service = new LetterService();
                $check   = $service->checkPeriod($employeeId);
                if (!$check['allowed']) {
                    $error = 'این کارمند در دوره‌ی جاری («'
                        . e($check['period']['title'] ?? '')
                        . '»)، نامه شماره‌ی '
                        . $check['last']['letter_number']
                        . ' را در تاریخ '
                        . \App\JalaliDate::format($check['last']['issue_date'])
                        . ' دریافت کرده است.';
                }
            } else {
                $error = 'کارمند یافت نشد.';
            }
        }

        view_layout('app', 'hr.letters.create', [
            'restaurants'  => $restaurants,
            'employee'     => $employee,
            'error'        => $error,
            'activePeriod' => $activePeriod,
            'title'        => 'صدور معرفی‌نامه',
        ]);
    }

    public function store(): void
    {
        Csrf::check();

        $activePeriod = Period::active();
        if (!$activePeriod) {
            Flash::error('هیچ دوره‌ی فعالی وجود ندارد. صدور نامه ممکن نیست.');
            redirect('/hr/letters');
        }

        $v = Validator::make($_POST);
        $v->required('employee_id', 'کارمند')->integer('employee_id', 'کارمند')
          ->required('restaurant_id', 'رستوران')->integer('restaurant_id', 'رستوران');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect('/hr/letters/create?employee_id=' . (int) post('employee_id', 0));
        }

        $service = new LetterService();
        $result  = $service->issue(
            (int) $_POST['employee_id'],
            (int) $_POST['restaurant_id'],
            Auth::user()['id'],
            trim((string) ($_POST['note'] ?? '')) ?: null
        );

        if (!$result['ok']) {
            Flash::error($result['error']);
            $_SESSION['_old'] = $_POST;
            redirect('/hr/letters/create?employee_id=' . (int) $_POST['employee_id']);
        }

        Flash::success("معرفی‌نامه‌ی {$result['letter_number']} صادر شد.");
        redirect("/hr/letters/{$result['id']}");
    }

    public function show(string $id): void
    {
        $letter = ReferralLetter::withDetails((int) $id);
        if (!$letter) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $reprints = ReferralLetter::getReprints((int) $id);

        view_layout('app', 'hr.letters.show', [
            'letter'   => $letter,
            'reprints' => $reprints,
            'title'    => 'معرفی‌نامه ' . $letter['letter_number'],
        ]);
    }

    /**
     * صفحه‌ی چاپ — نمایش مستقیم با window.print()
     */
    public function print(string $id): void
    {
        $id = (int) $id;
        $letter = ReferralLetter::withDetails($id);
        if (!$letter) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $service = new LetterService();
        $service->markPrinted($id, Auth::user()['id']);

        view('letters.referral', [
            'letter'   => $letter,
            'settings' => Setting::get(),
            'preview'  => false,
        ]);
    }

    public function cancel(string $id): void
    {
        Csrf::check();
        $id = (int) $id;
        $reason = fa_normalize(trim((string) post('reason', '')));

        if ($reason === '') {
            Flash::error('دلیل الزامی است.');
            redirect("/hr/letters/{$id}");
        }

        $service = new LetterService();
        $result = $service->cancel($id, Auth::user()['id'], $reason);

        if (!$result['ok']) Flash::error($result['error']);
        else Flash::success('نامه ابطال شد.');

        redirect("/hr/letters/{$id}");
    }

    public function adminEdit(string $id): void
    {
        $id = (int) $id;
        $letter = ReferralLetter::withDetails($id);
        if (!$letter) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $restaurants = Restaurant::active();

        view_layout('app', 'admin.letters.edit', [
            'letter'      => $letter,
            'restaurants' => $restaurants,
            'title'       => 'ویرایش نامه ' . $letter['letter_number'],
        ]);
    }

    public function adminUpdate(string $id): void
    {
        Csrf::check();
        $id = (int) $id;

        $letter = ReferralLetter::withDetails($id);
        if (!$letter) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $note = fa_normalize(trim((string) post('note', '')));
        $restaurantId = (int) post('restaurant_id', 0);

        $before = [
            'restaurant_id' => (int) $letter['restaurant_id'],
            'note'          => $letter['note'] ?? null,
        ];

        $updateData = [
            'note'       => $note ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($restaurantId > 0 && $restaurantId !== (int) $letter['restaurant_id']) {
            if (!empty($letter['has_consumption'])) {
                Flash::warning('امکان تغییر رستوران وجود ندارد چون استفاده‌ای ثبت شده است.');
            } else {
                $restaurant = Restaurant::find($restaurantId);
                if ($restaurant) $updateData['restaurant_id'] = $restaurantId;
            }
        }

        ReferralLetter::update($id, $updateData);

        AuditLog::record('letter.admin_updated', 'ReferralLetter', $id,
            $before, $updateData, 'success', 'ویرایش نامه توسط ادمین');

        Flash::success('نامه ویرایش شد.');
        redirect("/hr/letters/{$id}");
    }

    public function adminDelete(string $id): void
    {
        Csrf::check();
        $id = (int) $id;

        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $letter = ReferralLetter::withDetails($id);
        if (!$letter) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        Database::transaction(function () use ($id, $letter) {
            Database::execute(
                "DELETE FROM finance_batch_items
                 WHERE consumption_record_id IN (
                     SELECT id FROM consumption_records WHERE referral_letter_id = :id
                 )",
                ['id' => $id]
            );

            Database::execute(
                "DELETE FROM consumption_records WHERE referral_letter_id = :id",
                ['id' => $id]
            );

            ReferralLetter::delete($id);

            AuditLog::record('letter.admin_force_deleted', 'ReferralLetter', $id, $letter, null,
                'success',
                'حذف کامل نامه‌ی ' . $letter['letter_number'] . ' توسط ادمین');
        });

        Flash::success('نامه و تمام وابستگی‌های آن حذف شد.');
        redirect('/hr/letters');
    }
}