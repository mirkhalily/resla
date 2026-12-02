<?php
namespace App\Controllers\Finance;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\AuditLog;
use App\Database;
use App\Models\FinanceBatch;
use App\Models\Restaurant;
use App\Services\FinanceService;
use App\JalaliDate;

class BatchController
{
    public function index(): void
    {
        $status = (string) get('status', '');
        $page   = max(1, (int) get('page', 1));

        $result = FinanceBatch::listWithFilters($status, null, null, $page);

        view_layout('app', 'finance.batches.index', [
            'result'  => $result,
            'filters' => ['status' => $status],
            'title'   => 'دسته‌های مالی',
        ]);
    }

    public function preview(): void
    {
        $fromJalali   = (string) get('from', JalaliDate::format(strtotime('-30 days')));
        $toJalali     = (string) get('to', JalaliDate::today());
        $restaurantId = get('restaurant_id');

        $service = new FinanceService();
        $preview = $service->preview(
            $fromJalali, $toJalali,
            $restaurantId ? (int) $restaurantId : null
        );

        $restaurants = Restaurant::active();

        view_layout('app', 'finance.batches.preview', [
            'preview'            => $preview,
            'from'               => $fromJalali,
            'to'                 => $toJalali,
            'restaurants'        => $restaurants,
            'selectedRestaurant' => $restaurantId,
            'title'              => 'ساخت دسته‌ی مالی',
        ]);
    }

    public function store(): void
    {
        Csrf::check();

        $fromJalali   = (string) post('period_from', '');
        $toJalali     = (string) post('period_to', '');
        $restaurantId = post('restaurant_id');

        $service = new FinanceService();
        $result  = $service->createBatch(
            $fromJalali, $toJalali,
            Auth::user()['id'],
            trim((string) post('note', '')) ?: null,
            $restaurantId ? (int) $restaurantId : null
        );

        if (!$result['ok']) {
            Flash::warning($result['error']);
            redirect('/finance/batches/preview?from=' . urlencode($fromJalali)
                . '&to=' . urlencode($toJalali)
                . ($restaurantId ? '&restaurant_id=' . (int) $restaurantId : ''));
        }

        Flash::success($result['message']);
        redirect('/finance/batches/' . $result['batch_id']);
    }

    public function show(string $id): void
    {
        $batch = FinanceBatch::withItems((int) $id);
        if (!$batch) { http_response_code(404); view('errors.404'); return; }

        view_layout('app', 'finance.batches.show', [
            'batch' => $batch,
            'title' => 'دسته‌ی مالی ' . $batch['batch_number'],
        ]);
    }

    public function edit(string $id): void
    {
        $batch = FinanceBatch::withItems((int) $id);
        if (!$batch) { http_response_code(404); view('errors.404'); return; }

        if ($batch['status'] !== 'draft') {
            Flash::error('فقط دسته‌های پیش‌نویس قابل ویرایش هستند.');
            redirect('/finance/batches/' . (int) $id);
        }

        view_layout('app', 'finance.batches.edit', [
            'batch' => $batch,
            'title' => 'ویرایش دسته‌ی ' . $batch['batch_number'],
        ]);
    }

    public function update(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $batch = FinanceBatch::find($id);
        if (!$batch) { http_response_code(404); view('errors.404'); return; }

        if ($batch['status'] !== 'draft') {
            Flash::error('فقط پیش‌نویس قابل ویرایش است.');
            redirect('/finance/batches/' . $id);
        }

        $note        = trim((string) post('note', ''));
        $removeItems = $_POST['remove_items'] ?? [];

        Database::transaction(function () use ($id, $note, $removeItems, $batch) {
            if (!empty($removeItems) && is_array($removeItems)) {
                foreach ($removeItems as $itemId) {
                    if (!is_numeric($itemId)) continue;
                    Database::execute(
                        "DELETE FROM finance_batch_items WHERE id = :iid AND finance_batch_id = :bid",
                        ['iid' => (int) $itemId, 'bid' => $id]
                    );
                }
            }

            $stats = Database::selectOne(
                "SELECT COUNT(*) AS c, COALESCE(SUM(amount_snapshot), 0) AS t
                 FROM finance_batch_items WHERE finance_batch_id = :id",
                ['id' => $id]
            );

            Database::execute(
                "UPDATE finance_batches SET note = :n, item_count = :c, total_amount = :t, updated_at = NOW()
                 WHERE id = :id",
                ['n' => $note ?: null, 'c' => (int) $stats['c'], 't' => (int) $stats['t'], 'id' => $id]
            );

            AuditLog::record('finance.batch_updated', 'FinanceBatch', $id,
                ['note' => $batch['note']],
                ['note' => $note, 'removed_items' => count($removeItems)],
                'success', 'ویرایش دسته');
        });

        Flash::success('دسته ویرایش شد.');
        redirect('/finance/batches/' . $id);
    }

    public function send(string $id): void
    {
        Csrf::check();
        $service = new FinanceService();
        $result  = $service->markSent((int) $id);

        if (!$result['ok']) Flash::error($result['error']);
        else Flash::success('دسته به مالی ارسال شد.');

        redirect('/finance/batches/' . (int) $id);
    }

    public function cancel(string $id): void
    {
        Csrf::check();
        $reason  = trim((string) post('reason', 'ابطال دستی'));
        $service = new FinanceService();
        $result  = $service->cancel((int) $id, $reason);

        if (!$result['ok']) Flash::error($result['error']);
        else Flash::success('دسته ابطال شد.');

        redirect('/finance/batches/' . (int) $id);
    }

    /**
     * ⚡ حذف دسته — ادمین می‌تواند هر وضعیتی را حذف کند
     */
    public function destroy(string $id): void
    {
        Csrf::check();

        $id = (int) $id;
        $batch = FinanceBatch::find($id);
        if (!$batch) { http_response_code(404); view('errors.404'); return; }

        $isAdmin = Auth::hasRole('admin');

        if ($batch['status'] !== 'draft' && !$isAdmin) {
            Flash::error('فقط دسته‌های پیش‌نویس قابل حذف هستند.');
            redirect('/finance/batches/' . $id);
        }

        Database::transaction(function () use ($id, $batch, $isAdmin) {
            Database::execute("DELETE FROM finance_batch_items WHERE finance_batch_id = :id", ['id' => $id]);
            Database::execute("DELETE FROM finance_batches WHERE id = :id", ['id' => $id]);

            AuditLog::record('finance.batch_deleted', 'FinanceBatch', $id, $batch, null,
                'success',
                'حذف دسته‌ی ' . $batch['batch_number'] . ' (وضعیت: ' . $batch['status'] . ') توسط ' . ($isAdmin ? 'ادمین' : 'کاربر'));
        });

        Flash::success('دسته حذف شد.');
        redirect('/finance/batches');
    }

    public function export(string $id): void
    {
        $batch = FinanceBatch::withItems((int) $id);
        if (!$batch) { http_response_code(404); view('errors.404'); return; }

        $filename = 'batch-' . $batch['batch_number'] . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($out, ['ردیف', 'کد پرسنلی', 'نام کارمند', 'کد ملی', 'رستوران', 'مبلغ (ریال)', 'تاریخ']);

        foreach ($batch['items'] as $i => $item) {
            fputcsv($out, [
                $i + 1,
                $item['personnel_code_snapshot'] ?? '—',
                $item['employee_name_snapshot'],
                $item['national_id_snapshot'],
                $item['restaurant_name_snapshot'],
                (int) $item['amount_snapshot'],
                \App\JalaliDate::format($item['created_at']),
            ]);
        }

        fputcsv($out, ['', '', '', '', 'جمع کل', (int) $batch['total_amount'], '']);
        fclose($out);
        exit;
    }
}