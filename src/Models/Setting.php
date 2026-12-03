<?php
namespace App\Models;

use App\Database;

class Setting extends BaseModel
{
    protected static string $table = 'settings';
    protected static bool   $timestamps = false;

    /**
     * خواندن تنظیمات (singleton)
     */
    private static ?array $memo = null;

    public static function get(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        $row = Database::selectOne("SELECT * FROM settings WHERE id = 1");

        if (!$row) {
            Database::execute("INSERT INTO settings (id) VALUES (1) ON CONFLICT DO NOTHING");
            $row = Database::selectOne("SELECT * FROM settings WHERE id = 1");
        }

        return self::$memo = ($row ?? [
            'id' => 1,
            'period_days' => 180,
            'default_amount_per_person' => 0,
            'university_name' => 'دانشگاه',
            'letterhead_text' => null,
            'letter_serial_prefix' => '',
            'last_serial_year' => 0,
            'last_serial_number' => 0,
            'letter_logo_path' => null,
            'letter_org_line1' => '',
            'letter_org_line2' => '',
            'letter_bismillah' => 'بسمه تعالی',
            'letter_greeting' => 'مدیریت محترم رستوران',
            'letter_salaam' => 'سلام علیکم',
            'letter_body_template' => '',
            'letter_notes' => '',
            'letter_signature_name' => '',
            'letter_signature_title' => '',
            'letter_signature_org' => '',
            'letter_footer_address' => '',
            'letter_footer_phone' => '',
            'letter_footer_website' => '',
            'letter_footer_email' => '',
            // ⚡ تنظیمات مدت اعتبار
            'letter_validity_enabled' => true,
            'letter_validity_days'    => 15,
            // ⚡ فاصله‌گذاری چاپ نامه (پیکسل)
            'letter_gap_header'       => 30,
            'letter_gap_table'        => 0,
            'letter_gap_signature'    => 20,
            'letter_gap_bottom'       => 84,
            // ⚡ تم رابط کاربری
            'ui_theme'                => 'teal',
        ]);
    }

    public static function updateSettings(array $data, ?int $byUserId = null): void
    {
        $allowed = [
            'period_days', 'default_amount_per_person',
            'university_name', 'letterhead_text', 'letter_serial_prefix',
            'letter_logo_path',
            'letter_org_line1', 'letter_org_line2',
            'letter_bismillah', 'letter_greeting', 'letter_salaam',
            'letter_body_template', 'letter_notes',
            'letter_signature_name', 'letter_signature_title', 'letter_signature_org',
            'letter_footer_address', 'letter_footer_phone',
            'letter_footer_website', 'letter_footer_email',
            // ⚡ تنظیمات مدت اعتبار
            'letter_validity_enabled', 'letter_validity_days',
            // ⚡ فاصله‌گذاری چاپ نامه + تم
            'letter_gap_header', 'letter_gap_table',
            'letter_gap_signature', 'letter_gap_bottom',
            'ui_theme',
        ];

        $filtered = array_intersect_key($data, array_flip($allowed));
        if (empty($filtered)) return;

        $filtered['updated_by'] = $byUserId;
        $filtered['updated_at'] = date('Y-m-d H:i:s');

        $sets = implode(', ', array_map(fn($c) => "{$c} = :{$c}", array_keys($filtered)));
        Database::execute("UPDATE settings SET {$sets} WHERE id = 1", $filtered);

        self::$memo = null; // باطل‌سازی کش درخواستی
    }

    /**
     * ⚡ خواندن تنظیم مدت اعتبار — مقاوم به انواع مختلف بازگشتی
     * @return array{enabled: bool, days: int}
     */
    public static function validity(): array
    {
        $row = self::get();
        $raw = $row['letter_validity_enabled'] ?? true;

        if (is_bool($raw)) {
            $enabled = $raw;
        } elseif (is_int($raw)) {
            $enabled = $raw !== 0;
        } else {
            $enabled = in_array(strtolower((string) $raw), ['1', 't', 'true', 'on', 'yes'], true);
        }

        $days = max(0, min(365, (int) ($row['letter_validity_days'] ?? 15)));

        return [
            'enabled' => $enabled && $days > 0,
            'days'    => $days,
        ];
    }
}