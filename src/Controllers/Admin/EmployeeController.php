<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\Employee;
use App\Models\Period;
use App\Models\ReferralLetter;
use App\NationalId;
use App\Validator;

class EmployeeController
{
    public function index(): void
    {
        if (!Auth::can('employees.view')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $filters = [
            'q'                => trim((string) get('q', '')),
            'gender'           => trim((string) get('gender', '')),
            'first_name'       => trim((string) get('first_name', '')),
            'last_name'        => trim((string) get('last_name', '')),
            'national_id'      => trim((string) get('national_id', '')),
            'personnel_code'   => trim((string) get('personnel_code', '')),
            'phone'            => trim((string) get('phone', '')),
            'workplace'        => trim((string) get('workplace', '')),
            'cooperation_type' => trim((string) get('cooperation_type', '')),
            'family_count_from'=> (string) get('family_count_from', ''),
            'family_count_to'  => (string) get('family_count_to', ''),
            'is_active'        => (string) get('is_active', ''),
        ];

        $sort = (string) get('sort', 'created_at');
        $dir  = strtolower((string) get('dir', 'desc'));
        $dir  = $dir === 'asc' ? 'asc' : 'desc';
        $page = max(1, (int) get('page', 1));

        $result = Employee::allWithPaginate($filters, $page, $sort, $dir);

        $activePeriod = Period::active();
        $letterMap = [];

        if ($activePeriod && !empty($result['data'])) {
            $ids = array_column($result['data'], 'id');
            $letterMap = Period::lettersIssuedMap($ids, $activePeriod);
        }

        view_layout('app', 'admin.employees.index', [
            'result'       => $result,
            'filters'      => $filters,
            'sort'         => $sort,
            'dir'          => $dir,
            'activePeriod' => $activePeriod,
            'letterMap'    => $letterMap,
            'title'        => 'کارکنان',
        ]);
    }

    public function create(): void
    {
        if (!Auth::can('employees.edit')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        view_layout('app', 'admin.employees.form', [
            'employee' => null,
            'title'    => 'افزودن کارمند',
        ]);
    }

    public function store(): void
    {
        if (!Auth::can('employees.edit')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $data = $this->validateInput();
        if (isset($data['_errors'])) {
            foreach ($data['_errors'] as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect('/admin/employees/create');
        }

        if (Employee::findByNationalId($data['national_id'])) {
            Flash::error('کارمندی با این کد ملی قبلاً ثبت شده است.');
            $_SESSION['_old'] = $_POST;
            redirect('/admin/employees/create');
        }

        $data['created_by'] = Auth::user()['id'];
        $data['updated_by'] = Auth::user()['id'];

        $id = Employee::create($data);
        AuditLog::record('employee.created', 'Employee', $id, null, $data);

        Flash::success('کارمند ثبت شد.');
        redirect('/admin/employees');
    }

    public function edit(string $id): void
    {
        if (!Auth::can('employees.edit')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $employee = Employee::find((int) $id);
        if (!$employee) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        view_layout('app', 'admin.employees.form', [
            'employee' => $employee,
            'title'    => 'ویرایش کارمند',
        ]);
    }

    public function update(string $id): void
    {
        if (!Auth::can('employees.edit')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $id = (int) $id;
        $employee = Employee::find($id);
        if (!$employee) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $data = $this->validateInput($id);
        if (isset($data['_errors'])) {
            foreach ($data['_errors'] as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect("/admin/employees/{$id}/edit");
        }

        $existing = Employee::findByNationalId($data['national_id']);
        if ($existing && (int) $existing['id'] !== $id) {
            Flash::error('کارمندی با این کد ملی قبلاً ثبت شده است.');
            $_SESSION['_old'] = $_POST;
            redirect("/admin/employees/{$id}/edit");
        }

        $data['updated_by'] = Auth::user()['id'];
        Employee::update($id, $data);
        AuditLog::record('employee.updated', 'Employee', $id, $employee, $data);

        Flash::success('کارمند ویرایش شد.');
        redirect('/admin/employees');
    }

    public function destroy(string $id): void
    {
        if (!Auth::can('employees.edit')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $id = (int) $id;
        $employee = Employee::find($id);
        if (!$employee) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        Employee::update($id, ['is_active' => false, 'updated_by' => Auth::user()['id']]);
        Employee::delete($id);
        AuditLog::record('employee.deactivated', 'Employee', $id, $employee, null);

        Flash::success('کارمند غیرفعال شد.');
        redirect('/admin/employees');
    }

    public function letters(string $id): void
    {
        if (!Auth::can('employees.view')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $id = (int) $id;
        $employee = Employee::find($id);
        if (!$employee) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $page = max(1, (int) get('page', 1));
        $sort = (string) get('sort', 'issue_date');
        $dir  = strtolower((string) get('dir', 'desc'));
        $dir  = $dir === 'asc' ? 'asc' : 'desc';

        $result = ReferralLetter::listByEmployee($id, $page, $sort, $dir);

        view_layout('app', 'admin.employees.letters', [
            'employee' => $employee,
            'result'   => $result,
            'sort'     => $sort,
            'dir'      => $dir,
            'title'    => 'سابقه‌ی ' . Employee::fullName($employee),
        ]);
    }

    private function validateInput(?int $ignoreId = null): array
    {
        $v = Validator::make($_POST);
        $v->required('gender', 'جنسیت')
          ->in('gender', ['male', 'female'], 'جنسیت')
          ->required('first_name', 'نام')
          ->max('first_name', 100, 'نام')
          ->required('last_name', 'نام خانوادگی')
          ->max('last_name', 100, 'نام خانوادگی')
          ->required('national_id', 'کد ملی')
          ->nationalId('national_id', 'کد ملی')
          ->required('family_count', 'تعداد خانواده')
          ->integer('family_count', 'تعداد خانواده')
          ->between('family_count', 1, 30, 'تعداد خانواده');

        if ($v->fails()) {
            return ['_errors' => array_values($v->errors())];
        }

        $data = $v->validated();

        return [
            'gender'           => $data['gender'],
            'first_name'       => fa_normalize(trim($data['first_name'])),
            'last_name'        => fa_normalize(trim($data['last_name'])),
            'personnel_code'   => trim((string) ($data['personnel_code'] ?? '')) ?: null,
            'national_id'      => NationalId::normalize($data['national_id']),
            'family_count'     => max(1, (int) $data['family_count']),
            'phone'            => trim((string) ($data['phone'] ?? '')) ?: null,
            'workplace'        => fa_normalize(trim((string) ($data['workplace'] ?? ''))) ?: null,
            'cooperation_type' => fa_normalize(trim((string) ($data['cooperation_type'] ?? ''))) ?: null,
            'is_active'        => !empty($_POST['is_active']),
        ];
    }
}