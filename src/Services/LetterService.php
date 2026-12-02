<?php
namespace App\Services;

use App\Database;
use App\Models\Employee;
use App\Models\Period;
use App\Models\Setting;
use App\AuditLog;
use App\SerialNumber;

class LetterService
{
    /**
     * بررسی مجاز بودن صدور نامه در دوره‌ی فعلی
     */
    public function checkPeriod(int $employeeId): array
    {
        $activePeriod = Period::active();

        if ($activePeriod) {
            $activePeriodId = (int) $activePeriod['id'];

            $last = Database::selectOne(
                "SELECT id, letter_number, issue_date, period_id
                 FROM referral_letters
                 WHERE employee_id = :eid
                   AND deleted_at IS NULL
                   AND status IN ('issued','printed')
                   AND (
                       period_id = :active_pid
                       OR (
                           period_id IS NULL
                           AND issue_date::date BETWEEN :start AND :end
                       )
                   )
                 ORDER BY issue_date DESC
                 LIMIT 1",
                [
                    'eid'        => $employeeId,
                    'active_pid' => $activePeriodId,
                    'start'      => $activePeriod['start_date'],
                    'end'        => $activePeriod['end_date'],
                ]
            );

            if ($last) {
                return ['allowed' => false, 'last' => $last, 'period' => $activePeriod];
            }
            return ['allowed' => true, 'period' => $activePeriod];
        }

        $settings = Setting::get();
        $days = (int) $settings['period_days'];

        $last = Database::selectOne(
            "SELECT id, letter_number, issue_date, period_id
             FROM referral_letters
             WHERE employee_id = :eid
               AND deleted_at IS NULL
               AND status IN ('issued','printed')
               AND issue_date >= NOW() - INTERVAL '1 day' * :days
             ORDER BY issue_date DESC
             LIMIT 1",
            ['eid' => $employeeId, 'days' => $days]
        );

        if ($last) {
            return ['allowed' => false, 'last' => $last, 'period' => null];
        }

        return ['allowed' => true, 'period' => null];
    }

    /**
     * صدور نامه
     */
    public function issue(
        int $employeeId,
        int $restaurantId,
        int $issuerUserId,
        ?string $note = null
    ): array {
        return Database::transaction(function () use ($employeeId, $restaurantId, $issuerUserId, $note) {

            $employee = Database::selectOne(
                "SELECT * FROM employees
                 WHERE id = :id AND deleted_at IS NULL
                 FOR UPDATE",
                ['id' => $employeeId]
            );

            if (!$employee) {
                return ['ok' => false, 'error' => 'کارمند یافت نشد.'];
            }
            if (!$employee['is_active']) {
                return ['ok' => false, 'error' => 'این کارمند غیرفعال است.'];
            }

            $check = $this->checkPeriod($employeeId);
            if (!$check['allowed']) {
                return [
                    'ok'    => false,
                    'error' => 'این کارمند در دوره‌ی جاری، نامه‌ی شماره‌ی '
                             . $check['last']['letter_number']
                             . ' را در تاریخ '
                             . \App\JalaliDate::format($check['last']['issue_date'])
                             . ' دریافت کرده است.',
                    'last'  => $check['last'],
                ];
            }

            $restaurant = Database::selectOne(
                "SELECT * FROM restaurants
                 WHERE id = :id AND deleted_at IS NULL AND is_active = TRUE",
                ['id' => $restaurantId]
            );
            if (!$restaurant) {
                return ['ok' => false, 'error' => 'رستوران نامعتبر است.'];
            }

            $settings = Setting::get();
            if ($check['period']) {
                $amountPerPerson = (int) $check['period']['amount_per_person'];
                $periodId = (int) $check['period']['id'];
            } else {
                $amountPerPerson = (int) $settings['default_amount_per_person'];
                $periodId = null;
            }

            $familyCount = (int) $employee['family_count'];
            $total = $amountPerPerson * max(1, $familyCount);

            $letterNumber = SerialNumber::nextLetter();

            // ⚡ Snapshot جنسیت هم ذخیره می‌شود
            $gender = $employee['gender'] ?? null;

            $letterId = Database::insertReturningId(
                "INSERT INTO referral_letters
                    (letter_number, employee_id, restaurant_id, issued_by, issue_date,
                     employee_name_snapshot, national_id_snapshot, personnel_code_snapshot,
                     gender_snapshot,
                     family_count_snapshot, amount_per_person_snapshot, total_amount_snapshot,
                     period_id, status, note)
                 VALUES
                    (:num, :eid, :rid, :uid, NOW(),
                     :ename, :nid, :pcode,
                     :gender,
                     :fc, :rate, :total,
                     :pid, 'issued', :note)
                 RETURNING id",
                [
                    'num'    => $letterNumber,
                    'eid'    => $employeeId,
                    'rid'    => $restaurantId,
                    'uid'    => $issuerUserId,
                    'ename'  => Employee::fullName($employee),
                    'nid'    => $employee['national_id'],
                    'pcode'  => $employee['personnel_code'] ?? null,
                    'gender' => $gender,
                    'fc'     => $familyCount,
                    'rate'   => $amountPerPerson,
                    'total'  => $total,
                    'pid'    => $periodId,
                    'note'   => $note,
                ]
            );

            AuditLog::record(
                'letter.issued',
                'ReferralLetter',
                $letterId,
                null,
                [
                    'letter_number'  => $letterNumber,
                    'employee'       => Employee::fullName($employee),
                    'gender'         => $gender,
                    'personnel_code' => $employee['personnel_code'] ?? null,
                    'restaurant'     => $restaurant['name'],
                    'total'          => $total,
                    'period_id'      => $periodId,
                ],
                'success',
                "صدور نامه {$letterNumber} برای " . Employee::fullNameWithTitle($employee)
            );

            return [
                'ok'            => true,
                'id'            => $letterId,
                'letter_number' => $letterNumber,
            ];
        });
    }

    public function markPrinted(int $letterId, int $userId): void
    {
        Database::transaction(function () use ($letterId, $userId) {
            $letter = Database::selectOne(
                "SELECT * FROM referral_letters WHERE id = :id AND deleted_at IS NULL FOR UPDATE",
                ['id' => $letterId]
            );
            if (!$letter) return;
            if ($letter['status'] === 'canceled') return;
            if ($letter['status'] === 'printed') return;

            Database::execute(
                "UPDATE referral_letters
                 SET status = 'printed', printed_at = NOW(), updated_at = NOW()
                 WHERE id = :id",
                ['id' => $letterId]
            );

            AuditLog::record('letter.printed', 'ReferralLetter', $letterId,
                ['status' => $letter['status']],
                ['status' => 'printed'],
                'success', 'چاپ نامه');
        });
    }

    public function cancel(int $letterId, int $userId, string $reason): array
    {
        return Database::transaction(function () use ($letterId, $userId, $reason) {
            $letter = Database::selectOne(
                "SELECT * FROM referral_letters WHERE id = :id AND deleted_at IS NULL FOR UPDATE",
                ['id' => $letterId]
            );
            if (!$letter) return ['ok' => false, 'error' => 'نامه یافت نشد.'];
            if ($letter['status'] === 'canceled') return ['ok' => false, 'error' => 'قبلاً ابطال شده.'];

            $cons = Database::selectOne(
                "SELECT id FROM consumption_records WHERE referral_letter_id = :id AND deleted_at IS NULL LIMIT 1",
                ['id' => $letterId]
            );
            if ($cons) return ['ok' => false, 'error' => 'نامه‌ی دارای مصرف قابل ابطال نیست.'];

            Database::execute(
                "UPDATE referral_letters
                 SET status = 'canceled', canceled_at = NOW(),
                     canceled_by = :uid, cancel_reason = :r, updated_at = NOW()
                 WHERE id = :id",
                ['uid' => $userId, 'r' => $reason, 'id' => $letterId]
            );

            AuditLog::record('letter.canceled', 'ReferralLetter', $letterId,
                ['status' => $letter['status']], ['status' => 'canceled'],
                'success', "ابطال: {$reason}");

            return ['ok' => true];
        });
    }
}