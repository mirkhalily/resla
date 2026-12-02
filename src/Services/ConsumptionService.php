<?php
namespace App\Services;

use App\Database;
use App\AuditLog;
use App\JalaliDate;

class ConsumptionService
{
    public function register(
        int $letterId,
        int $amountUsed,
        string $visitDateJalali,
        int $enteredBy,
        ?string $note = null
    ): array {
        return Database::transaction(function () use ($letterId, $amountUsed, $visitDateJalali, $enteredBy, $note) {

            $letter = Database::selectOne(
                "SELECT * FROM referral_letters WHERE id = :id AND deleted_at IS NULL FOR UPDATE",
                ['id' => $letterId]
            );
            if (!$letter) return ['ok' => false, 'error' => 'نامه یافت نشد.'];
            if ($letter['status'] === 'canceled') return ['ok' => false, 'error' => 'نامه ابطال شده.'];
            if ($amountUsed < 0) return ['ok' => false, 'error' => 'مبلغ منفی مجاز نیست.'];

            $visitDate = JalaliDate::parse($visitDateJalali);
            if (!$visitDate) return ['ok' => false, 'error' => 'تاریخ نامعتبر است.'];

            $issueDate = date('Y-m-d', strtotime($letter['issue_date']));
            if ($visitDate < $issueDate) {
                return ['ok' => false, 'error' => 'تاریخ مراجعه قبل از تاریخ صدور است.'];
            }

            $existing = Database::selectOne(
                "SELECT id FROM consumption_records WHERE referral_letter_id = :id AND deleted_at IS NULL LIMIT 1",
                ['id' => $letterId]
            );
            if ($existing) return ['ok' => false, 'error' => 'قبلاً مصرف ثبت شده.'];

            // ⚡ تأیید خودکار
            $id = Database::insertReturningId(
                "INSERT INTO consumption_records
                    (referral_letter_id, employee_id, restaurant_id, visit_date,
                     amount_used, max_allowed_snapshot, entered_by, status, note)
                 VALUES
                    (:lid, :eid, :rid, :vd, :amt, :max, :by, 'confirmed', :note)
                 RETURNING id",
                [
                    'lid'   => $letterId,
                    'eid'   => $letter['employee_id'],
                    'rid'   => $letter['restaurant_id'],
                    'vd'    => $visitDate,
                    'amt'   => $amountUsed,
                    'max'   => $letter['total_amount_snapshot'],
                    'by'    => $enteredBy,
                    'note'  => $note,
                ]
            );

            AuditLog::record('consumption.registered', 'Consumption', $id, null,
                ['letter' => $letter['letter_number'], 'amount' => $amountUsed],
                'success', "ثبت مصرف {$letter['letter_number']} به مبلغ {$amountUsed}");

            return ['ok' => true, 'id' => $id];
        });
    }

    public function confirm(int $id, int $userId): array
    {
        return ['ok' => true]; // auto-confirmed — این متد idempotent است
    }

    public function reject(int $id, int $userId, string $reason): array
    {
        return Database::transaction(function () use ($id, $userId, $reason) {
            $cons = Database::selectOne(
                "SELECT * FROM consumption_records WHERE id = :id AND deleted_at IS NULL FOR UPDATE",
                ['id' => $id]
            );
            if (!$cons) return ['ok' => false, 'error' => 'رکورد یافت نشد.'];

            $inBatch = Database::selectOne(
                "SELECT 1 FROM finance_batch_items WHERE consumption_record_id = :id",
                ['id' => $id]
            );
            if ($inBatch) return ['ok' => false, 'error' => 'این رکورد در دسته مالی است و قابل رد نیست.'];

            $newNote = trim(($cons['note'] ?? '') . "\n[رد: {$reason}]");

            Database::execute(
                "UPDATE consumption_records SET status = 'rejected', note = :n, updated_at = NOW()
                 WHERE id = :id",
                ['n' => $newNote, 'id' => $id]
            );

            AuditLog::record('consumption.rejected', 'Consumption', $id,
                ['status' => $cons['status']], ['status' => 'rejected'],
                'success', "رد: {$reason}");

            return ['ok' => true];
        });
    }
}