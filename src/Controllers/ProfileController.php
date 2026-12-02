<?php
namespace App\Controllers;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\User;
use App\Validator;

class ProfileController
{
    /**
     * نمایش پروفایل کاربر
     */
    public function index(): void
    {
        $u = Auth::user();
        if (!$u) { redirect('/login'); }

        view_layout('app', 'profile.index', [
            'user' => $u,
            'title' => 'پروفایل من',
        ]);
    }

    /**
     * ذخیره تغییرات اطلاعات شخصی
     */
    public function updateProfile(): void
    {
        Csrf::check();
        $u = Auth::user();
        if (!$u) { redirect('/login'); }

        $v = Validator::make($_POST);
        $v->required('name', 'نام')->max('name', 255, 'نام');

        if (!empty($_POST['email'])) {
            $v->email('email', 'ایمیل');
        }

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            redirect('/profile');
        }

        $data = $v->validated();

        // بررسی یکتایی ایمیل
        if (!empty($data['email'])) {
            $existing = User::findByEmail($data['email']);
            if ($existing && (int) $existing['id'] !== (int) $u['id']) {
                Flash::error('این ایمیل قبلاً توسط کاربر دیگری استفاده شده است.');
                redirect('/profile');
            }
        }

        $updateData = [
            'name'      => trim($data['name']),
            'full_name' => trim((string) ($data['full_name'] ?? '')) ?: null,
            'email'     => trim((string) ($data['email'] ?? '')) ?: null,
        ];

        User::update((int) $u['id'], $updateData);

        AuditLog::record('user.profile_updated', 'User', (int) $u['id'],
            ['name' => $u['name'], 'full_name' => $u['full_name'], 'email' => $u['email']],
            $updateData, 'success', 'ویرایش پروفایل توسط خود کاربر');

        Flash::success('پروفایل با موفقیت به‌روز شد.');
        redirect('/profile');
    }

    /**
     * نمایش فرم تغییر رمز
     */
    public function showPassword(): void
    {
        view_layout('app', 'profile.password', [
            'title' => 'تغییر رمز عبور',
        ]);
    }

    /**
     * تغییر رمز
     */
    public function updatePassword(): void
    {
        Csrf::check();
        $u = Auth::user();
        if (!$u) { redirect('/login'); }

        $current = (string) post('current_password', '');
        $new     = (string) post('new_password', '');
        $confirm = (string) post('new_password_confirmation', '');

        if (!password_verify($current, $u['password'])) {
            Flash::error('رمز عبور فعلی صحیح نیست.');
            redirect('/profile/password');
        }

        if (mb_strlen($new) < 6) {
            Flash::error('رمز جدید باید حداقل ۶ کاراکتر باشد.');
            redirect('/profile/password');
        }
        if ($new !== $confirm) {
            Flash::error('رمز جدید و تکرار آن یکسان نیستند.');
            redirect('/profile/password');
        }
        if ($new === $current) {
            Flash::error('رمز جدید نباید با رمز قبلی یکسان باشد.');
            redirect('/profile/password');
        }

        User::updatePassword((int) $u['id'], $new);

        AuditLog::record('user.password_changed', 'User', (int) $u['id'],
            null, null, 'success', 'تغییر رمز توسط خود کاربر');

        Flash::success('رمز عبور تغییر کرد. لطفاً دوباره وارد شوید.');

        Auth::logout();
        redirect('/login');
    }
}