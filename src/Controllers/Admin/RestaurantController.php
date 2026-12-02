<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\ReferralLetter;
use App\Models\Restaurant;
use App\Services\RestaurantImportService;
use App\Validator;

class RestaurantController
{
    public function index(): void
    {
        if (!Auth::can('restaurants.view')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $search = trim((string) get('q', ''));
        $active = get('active');
        $activeBool = $active === '' || $active === null ? null : (bool) $active;
        $page = max(1, (int) get('page', 1));

        $sort = (string) get('sort', 'name');
        $dir  = strtolower((string) get('dir', 'asc'));
        $dir  = $dir === 'desc' ? 'desc' : 'asc';

        $result = Restaurant::allWithPaginate($search, $activeBool, $page, $sort, $dir);

        view_layout('app', 'admin.restaurants.index', [
            'result' => $result,
            'search' => $search,
            'active' => $active,
            'sort'   => $sort,
            'dir'    => $dir,
            'title'  => 'مدیریت رستوران‌ها',
        ]);
    }

    public function create(): void
    {
        if (!Auth::can('restaurants.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        view_layout('app', 'admin.restaurants.form', [
            'restaurant' => null,
            'title'      => 'افزودن رستوران',
        ]);
    }

    public function store(): void
    {
        if (!Auth::can('restaurants.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $v = Validator::make($_POST);
        $v->required('name', 'نام رستوران')->max('name', 255, 'نام رستوران');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect('/admin/restaurants/create');
        }

        $data = $v->validated();
        $data['name']       = fa_normalize(trim($data['name']));
        $data['address']    = fa_normalize(trim((string) ($data['address'] ?? ''))) ?: null;
        $data['phone']      = trim((string) ($data['phone'] ?? '')) ?: null;
        $data['is_active']  = !empty($_POST['is_active']);
        $data['created_by'] = Auth::user()['id'];
        $data['updated_by'] = Auth::user()['id'];

        $id = Restaurant::create($data);
        AuditLog::record('restaurant.created', 'Restaurant', $id, null, $data);

        Flash::success('رستوران ثبت شد.');
        redirect('/admin/restaurants');
    }

    public function edit(string $id): void
    {
        if (!Auth::can('restaurants.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $restaurant = Restaurant::find((int) $id);
        if (!$restaurant) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        view_layout('app', 'admin.restaurants.form', [
            'restaurant' => $restaurant,
            'title'      => 'ویرایش رستوران',
        ]);
    }

    public function update(string $id): void
    {
        if (!Auth::can('restaurants.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $id = (int) $id;
        $restaurant = Restaurant::find($id);
        if (!$restaurant) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $v = Validator::make($_POST);
        $v->required('name', 'نام رستوران')->max('name', 255, 'نام رستوران');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $_SESSION['_old'] = $_POST;
            redirect("/admin/restaurants/{$id}/edit");
        }

        $data = $v->validated();
        $data['name']       = fa_normalize(trim($data['name']));
        $data['address']    = fa_normalize(trim((string) ($data['address'] ?? ''))) ?: null;
        $data['phone']      = trim((string) ($data['phone'] ?? '')) ?: null;
        $data['is_active']  = !empty($_POST['is_active']);
        $data['updated_by'] = Auth::user()['id'];

        Restaurant::update($id, $data);
        AuditLog::record('restaurant.updated', 'Restaurant', $id, $restaurant, $data);

        Flash::success('رستوران ویرایش شد.');
        redirect('/admin/restaurants');
    }

    public function destroy(string $id): void
    {
        if (!Auth::can('restaurants.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $id = (int) $id;
        $restaurant = Restaurant::find($id);
        if (!$restaurant) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        Restaurant::delete($id);
        AuditLog::record('restaurant.deleted', 'Restaurant', $id, $restaurant, null);

        Flash::success('رستوران حذف شد.');
        redirect('/admin/restaurants');
    }

    /**
     * افراد معرفی‌شده به این رستوران
     */
    public function referrals(string $id): void
    {
        if (!Auth::can('restaurants.view')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $id = (int) $id;
        $restaurant = Restaurant::find($id);
        if (!$restaurant) {
            http_response_code(404);
            view('errors.404');
            return;
        }

        $page = max(1, (int) get('page', 1));
        $result = ReferralLetter::listByRestaurant($id, $page);

        view_layout('app', 'admin.restaurants.referrals', [
            'restaurant' => $restaurant,
            'result'     => $result,
            'title'      => 'معرفی‌شده‌ها به ' . $restaurant['name'],
        ]);
    }

    // ═══════════════════════════════════════════════════════
    // ایمپورت
    // ═══════════════════════════════════════════════════════

    public function importForm(): void
    {
        if (!Auth::can('restaurants.import')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        view_layout('app', 'admin.restaurants.import', [
            'title' => 'ایمپورت رستوران‌ها',
        ]);
    }

    public function importPreview(): void
    {
        if (!Auth::can('restaurants.import')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Flash::error('فایل آپلود نشد.');
            redirect('/admin/restaurants/import');
        }

        $file = $_FILES['file'];
        if ($file['size'] > 15 * 1024 * 1024) {
            Flash::error('حجم فایل نباید بیشتر از ۱۵ مگابایت باشد.');
            redirect('/admin/restaurants/import');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            Flash::error('فرمت فایل پشتیبانی نمی‌شود.');
            redirect('/admin/restaurants/import');
        }

        $uploadDir = cfg('uploads_path') . '/imports';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        $tmpPath = $uploadDir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $tmpPath)) {
            Flash::error('خطا در ذخیره‌ی فایل.');
            redirect('/admin/restaurants/import');
        }

        try {
            $service = new RestaurantImportService();
            $result = $service->preview($tmpPath, $file['name'], Auth::user()['id']);
            @unlink($tmpPath);

            if (!$result['ok']) {
                Flash::error($result['error']);
                redirect('/admin/restaurants/import');
            }

            view_layout('app', 'admin.restaurants.import-preview', [
                'token'        => $result['token'],
                'summary'      => $result['summary'],
                'rows'         => $result['rows'],
                'originalName' => $file['name'],
                'title'        => 'پیش‌نمایش ایمپورت رستوران‌ها',
            ]);
        } catch (\Throwable $e) {
            @unlink($tmpPath);
            error_log('[RestaurantImport] ' . $e->getMessage());
            Flash::error('خطا: ' . $e->getMessage());
            redirect('/admin/restaurants/import');
        }
    }

    public function importConfirm(): void
    {
        if (!Auth::can('restaurants.import')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        $token = trim((string) post('token', ''));

        try {
            $service = new RestaurantImportService();
            $result = $service->executePreview($token, Auth::user()['id']);

            if (!$result['ok']) {
                Flash::error($result['error']);
                redirect('/admin/restaurants/import');
            }

            Flash::success(
                "ایمپورت انجام شد: {$result['success']} موفق، {$result['failed']} خطا."
            );
            redirect('/admin/restaurants');
        } catch (\Throwable $e) {
            error_log('[RestaurantImport confirm] ' . $e->getMessage());
            Flash::error('خطا: ' . $e->getMessage());
            redirect('/admin/restaurants/import');
        }
    }
}