<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\User;
use App\Validator;
use Illuminate\Validation\Rule;   // ← استفاده نمی‌شود؛ حذف شد

class UserController
{
    public function index(): void
    {
        $search = trim((string) get('q', ''));
        $role   = (string) get('role', '');
        $page   = max(1, (int) get('page', 1));

        $result = User::allWithPaginate($search, $role, $page);

        view_layout('app', 'admin.users.index', [
            'result' => $result,
            'search' => $search,
            'role'   => $role,
            'title'  => 'مدیریت کاربران',
        ]);
    }

    public function create(): void
    {
        view_layout('app', 'admin.users.form', [
            'user'        => null,
            'allPerms'    => Auth::PERMISSIONS,
            'roleDefaults'=> Auth::ROLE_DEFAULTS,
            'title'       => 'افزودن کاربر',
        ]);
    }

    public function store(): void
    {
        Csrf::check();

        $data = $this->validateInput(null);
        if (isset($data['_errors'])) {
            foreach ($data['_errors'] as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect('/admin/users/create');
        }

        if (User::findByUsername($data['username'])) {
            Flash::error('این نام کاربری قبلاً استفاده شده است.');
            $_SESSION['_old'] = $_POST;
            redirect('/admin/users/create');
        }
        if (!empty($data['email']) && User::findByEmail($data['email'])) {
            Flash::error('این ایمیل قبلاً استفاده شده است.');
            $_SESSION['_old'] = $_POST;
            redirect('/admin/users/create');
        }

        $id = User::create($data);
        AuditLog::record('user.created', 'User', $id, null,
            ['username' => $data['username'], 'role' => $data['role']]);

        Flash::success('کاربر ساخته شد.');
        redirect('/admin/users');
    }

    public function edit(string $id): void
    {
        $user = User::find((int) $id);
        if (!$user) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        view_layout('app', 'admin.users.form', [
            'user'        => $user,
            'allPerms'    => Auth::PERMISSIONS,
            'roleDefaults'=> Auth::ROLE_DEFAULTS,
            'title'       => 'ویرایش کاربر',
        ]);
    }

    public function update(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $user = User::find($id);
        if (!$user) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $data = $this->validateInput($id);
        if (isset($data['_errors'])) {
            foreach ($data['_errors'] as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect("/admin/users/{$id}/edit");
        }

        $existing = User::findByUsername($data['username']);
        if ($existing && (int) $existing['id'] !== $id) {
            Flash::error('این نام کاربری قبلاً استفاده شده است.');
            $_SESSION['_old'] = $_POST;
            redirect("/admin/users/{$id}/edit");
        }
        if (!empty($data['email'])) {
            $existingEmail = User::findByEmail($data['email']);
            if ($existingEmail && (int) $existingEmail['id'] !== $id) {
                Flash::error('این ایمیل قبلاً استفاده شده است.');
                $_SESSION['_old'] = $_POST;
                redirect("/admin/users/{$id}/edit");
            }
        }

        // حذف رمز اگر خالی است
        if (empty($data['password'])) {
            unset($data['password']);
        }

        User::update($id, $data);
        AuditLog::record('user.updated', 'User', $id, $user, $data);

        Flash::success('کاربر ویرایش شد.');
        redirect('/admin/users');
    }

    public function destroy(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        if ($id === (int) ($_SESSION['user_id'] ?? 0)) {
            Flash::error('نمی‌توانید خودتان را حذف کنید.');
            redirect('/admin/users');
        }

        $user = User::find($id);
        if (!$user) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        User::update($id, ['is_active' => false]);
        User::delete($id);

        AuditLog::record('user.deleted', 'User', $id, $user, null);
        Flash::success('کاربر غیرفعال شد.');
        redirect('/admin/users');
    }

    public function unlock(string $id): void
    {
        Csrf::check();
        User::unlock((int) $id);
        AuditLog::record('user.unlocked', 'User', (int) $id);
        Flash::success('قفل حساب برداشته شد.');
        redirect('/admin/users');
    }

    // ═══════════════════════════════════════════════════════
    // اعتبارسنجی
    // ═══════════════════════════════════════════════════════

    private function validateInput(?int $ignoreId): array
    {
        $v = Validator::make($_POST);
        $v->required('name', 'نام')
          ->required('username', 'نام کاربری')
          ->max('username', 100, 'نام کاربری')
          ->required('role', 'نقش')
          ->in('role', ['admin','hr','finance','user'], 'نقش');

        $isCreate = $ignoreId === null;
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirmation'] ?? '';

        if ($isCreate) {
            $v->required('password', 'رمز عبور')
              ->min('password', 6, 'رمز عبور');
        } else {
            // در ویرایش، اگر رمز داده شده، اعتبارسنجی شود
            if (!empty($password)) {
                $v->min('password', 6, 'رمز عبور');
            }
        }

        if (!empty($_POST['email'])) {
            $v->email('email', 'ایمیل');
        }

        if ($v->fails()) {
            return ['_errors' => array_values($v->errors())];
        }

        // ⚡ چک تکرار رمز
        if ($isCreate || !empty($password)) {
            if ($password !== $passwordConfirm) {
                return ['_errors' => ['رمز عبور و تکرار آن یکسان نیستند.']];
            }
        }

        $data = $v->validated();

        // ═══════ مجوزهای اضافی ═══════
        $extraPerms = [];
        if (!empty($_POST['permissions']) && is_array($_POST['permissions'])) {
            $allKeys = array_keys(Auth::PERMISSIONS);
            foreach ($_POST['permissions'] as $p) {
                if (in_array($p, $allKeys, true)) $extraPerms[] = $p;
            }
        }
        // ⚡ مجوزهای ضمنی (مثلاً employees.edit ⇒ employees.view)
        $extraPerms = Auth::expandImplied($extraPerms);
        $extraPerms = array_values(array_unique($extraPerms));

        $result = [
            'name'        => trim($data['name']),
            'full_name'   => trim((string) ($data['full_name'] ?? '')) ?: null,
            'username'    => trim($data['username']),
            'email'       => trim((string) ($data['email'] ?? '')) ?: null,
            'role'        => $data['role'],
            'is_active'   => !empty($_POST['is_active']),
            'permissions' => json_encode($extraPerms, JSON_UNESCAPED_UNICODE),
        ];

        if (!empty($password)) {
            $result['password'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        return $result;
    }
}