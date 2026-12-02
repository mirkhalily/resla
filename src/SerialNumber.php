<?php
namespace App;

class SerialNumber
{
    /**
     * تولید شماره نامه به فرمت: {prefix}-{سال شمسی}/{شماره چهاررقمی}
     * مثال: 1404/0043
     * ⚠️ باید داخل تراکنش صدا زده شود (SELECT FOR UPDATE در Database)
     */
    public static function nextLetter(): string
    {
        $year = (int) JalaliDate::format(time(), 'Y');

        $row = Database::selectOne("SELECT last_serial_year, last_serial_number, letter_serial_prefix
                                    FROM settings WHERE id = 1 FOR UPDATE");

        $lastYear = (int) ($row['last_serial_year'] ?? 0);
        $lastNum  = (int) ($row['last_serial_number'] ?? 0);
        $prefix   = trim((string) ($row['letter_serial_prefix'] ?? ''));

        if ($lastYear !== $year) {
            $lastYear = $year;
            $lastNum = 0;
        }
        $lastNum++;

        Database::execute(
            "UPDATE settings SET last_serial_year = :y, last_serial_number = :n WHERE id = 1",
            ['y' => $lastYear, 'n' => $lastNum]
        );

        return sprintf('%s%s/%04d', $prefix !== '' ? $prefix . '-' : '', $year, $lastNum);
    }

    /**
     * شماره دسته‌ی مالی: FIN-{سال}-{چهاررقمی}
     */
    public static function nextFinanceBatch(): string
    {
        $year = (int) JalaliDate::format(time(), 'Y');

        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches
             WHERE EXTRACT(YEAR FROM exported_at) = :y",
            ['y' => date('Y')]
        );
        $seq = ((int) ($row['c'] ?? 0)) + 1;

        return sprintf('FIN-%d-%04d', $year, $seq);
    }
}