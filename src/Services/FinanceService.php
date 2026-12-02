<?php
namespace App\Services;

use App\Database;
use App\Models\Consumption;
use App\AuditLog;
use App\JalaliDate;
use App\SerialNumber;

class FinanceService
{
    /**
     * ساخت دسته‌ی مالی — با فیلتر اختیاری رستوران
     */
    public function createBatch(
        string $fromJalali,
        string $toJalali,
        int $exporterId,
        ?string $note = null,
        ?int $restaurantId = null
    ): array {
        $from = JalaliDate::parse($fromJalali);
        $to   = JalaliDate::parse($toJalali);

        if (!$from || !$to) return ['ok' => false, 'error' => 'تاریخ نامعتبر است.'];
        if ($from > $to) return ['ok' => false, 'error' => 'تاریخ شروع نباید بعد از پایان باشد.'];

        return Database::transaction(function () use ($from, $to, $exporterId, $note, $restaurantId) {

            $sql = "SELECT cr.*,
                           e.first_name, e.last_name, e.national_id, e.personnel_code,
                           r.name AS restaurant_name
                    FROM consumption_records cr
                    LEFT JOIN employees e   ON e.id = cr.employee_id
                    LEFT JOIN restaurants r ON r.id = cr.restaurant_id
                    WHERE cr.deleted_at IS NULL
                      AND cr.status = 'confirmed'
                      AND cr.visit_date BETWEEN :from AND :to
                      AND NOT EXISTS (
                          SELECT 1 FROM finance_batch_items fbi
                          WHERE fbi.consumption_record_id = cr.id
                      )";
            $params = ['from' => $from, 'to' => $to];

            if ($restaurantId) {
                $sql .= " AND cr.restaurant_id = :rid";
                $params['rid'] = $restaurantId;
            }

            $sql .= " ORDER BY cr.visit_date FOR UPDATE OF cr SKIP LOCKED";

            $records = Database::select($sql, $params);

            if (empty($records)) {
                return [
                    'ok'    => false,
                    'error' => 'هیچ رکورد تأییدشده‌ی جدیدی در این بازه برای ارسال به مالی وجود ندارد.',
                ];
            }

            $totalAmount = array_sum(array_map(fn($r) => (int) $r['amount_used'], $records));
            $count = count($records);
            $batchNumber = SerialNumber::nextFinanceBatch();

            $batchId = Database::insertReturningId(
                "INSERT INTO finance_batches
                    (batch_number, period_from, period_to,
                     total_amount, item_count, exported_by, exported_at, status, note)
                 VALUES
                    (:bn, :from, :to, :ta, :cnt, :by, NOW(), 'draft', :note)
                 RETURNING id",
                [
                    'bn'   => $batchNumber,
                    'from' => $from,
                    'to'   => $to,
                    'ta'   => $totalAmount,
                    'cnt'  => $count,
                    'by'   => $exporterId,
                    'note' => $note,
                ]
            );

            foreach ($records as $r) {
                Database::execute(
                    "INSERT INTO finance_batch_items
                        (finance_batch_id, consumption_record_id, amount_snapshot,
                         employee_name_snapshot, national_id_snapshot,
                         personnel_code_snapshot, restaurant_name_snapshot)
                     VALUES
                        (:bid, :cid, :amt, :emp, :nid, :pcode, :rest)",
                    [
                        'bid'   => $batchId,
                        'cid'   => $r['id'],
                        'amt'   => (int) $r['amount_used'],
                        'emp'   => trim($r['first_name'] . ' ' . $r['last_name']),
                        'nid'   => $r['national_id'],
                        'pcode' => $r['personnel_code'] ?? null,
                        'rest'  => $r['restaurant_name'],
                    ]
                );
            }

            AuditLog::record(
                'finance.batch_created', 'FinanceBatch', $batchId, null,
                [
                    'batch_number'  => $batchNumber,
                    'count'         => $count,
                    'total'         => $totalAmount,
                    'restaurant_id' => $restaurantId,
                ],
                'success',
                "ساخت دسته‌ی {$batchNumber} با {$count} رکورد و مبلغ {$totalAmount}"
            );

            return [
                'ok'           => true,
                'batch_id'     => $batchId,
                'batch_number' => $batchNumber,
                'count'        => $count,
                'total'        => $totalAmount,
                'message'      => "دسته‌ی {$batchNumber} با {$count} رکورد ساخته شد.",
            ];
        });
    }

    public function markSent(int $batchId, ?string $filePath = null): array
    {
        return Database::transaction(function () use ($batchId, $filePath) {
            $batch = Database::selectOne(
                "SELECT * FROM finance_batches WHERE id = :id FOR UPDATE",
                ['id' => $batchId]
            );
            if (!$batch) return ['ok' => false, 'error' => 'دسته یافت نشد.'];
            if ($batch['status'] === 'sent') return ['ok' => false, 'error' => 'این دسته قبلاً ارسال شده است.'];
            if ($batch['status'] === 'canceled') return ['ok' => false, 'error' => 'دسته‌ی ابطال‌شده قابل ارسال نیست.'];
            if ((int) $batch['item_count'] === 0) return ['ok' => false, 'error' => 'دسته‌ی خالی قابل ارسال نیست.'];

            Database::execute(
                "UPDATE finance_batches
                 SET status = 'sent', sent_to_finance_at = NOW(),
                     file_path = COALESCE(:fp, file_path), updated_at = NOW()
                 WHERE id = :id",
                ['fp' => $filePath, 'id' => $batchId]
            );

            AuditLog::record(
                'finance.batch_sent', 'FinanceBatch', $batchId,
                ['status' => $batch['status']],
                ['status' => 'sent', 'file_path' => $filePath],
                'success', "ارسال دسته‌ی {$batch['batch_number']} به مالی"
            );

            return ['ok' => true];
        });
    }

    public function cancel(int $batchId, string $reason): array
    {
        return Database::transaction(function () use ($batchId, $reason) {
            $batch = Database::selectOne(
                "SELECT * FROM finance_batches WHERE id = :id FOR UPDATE",
                ['id' => $batchId]
            );
            if (!$batch) return ['ok' => false, 'error' => 'دسته یافت نشد.'];
            if ($batch['status'] !== 'draft') return ['ok' => false, 'error' => 'فقط دسته‌های پیش‌نویس قابل ابطال هستند.'];

            Database::execute(
                "DELETE FROM finance_batch_items WHERE finance_batch_id = :id",
                ['id' => $batchId]
            );

            Database::execute(
                "UPDATE finance_batches
                 SET status = 'canceled',
                     note = COALESCE(note, '') || E'\\n[ابطال: ' || :reason || ']',
                     updated_at = NOW()
                 WHERE id = :id",
                ['reason' => $reason, 'id' => $batchId]
            );

            AuditLog::record(
                'finance.batch_canceled', 'FinanceBatch', $batchId,
                ['status' => 'draft'],
                ['status' => 'canceled', 'reason' => $reason],
                'success', "ابطال دسته‌ی {$batch['batch_number']}: {$reason}"
            );

            return ['ok' => true];
        });
    }

    public function preview(string $fromJalali, string $toJalali, ?int $restaurantId = null): array
    {
        $from = JalaliDate::parse($fromJalali);
        $to   = JalaliDate::parse($toJalali);

        if (!$from || !$to) {
            return ['records' => [], 'total' => 0, 'error' => 'تاریخ نامعتبر است.'];
        }

        $records = Consumption::pendingForFinance($from, $to, $restaurantId);
        $total   = array_sum(array_map(fn($r) => (int) $r['amount_used'], $records));

        return [
            'records' => $records,
            'total'   => $total,
            'count'   => count($records),
            'from'    => $from,
            'to'      => $to,
        ];
    }
}