<?php
namespace App\Services;

use App\Database;
use App\Models\Employee;
use App\Models\ImportLog;
use App\AuditLog;
use App\NationalId;

class ImportService
{
    public const TARGET_FIELDS = [
        'personnel_code'   => 'کد پرسنلی',
        'gender'           => 'جنسیت',
        'first_name'       => 'نام',
        'last_name'        => 'نام خانوادگی',
        'national_id'      => 'کد ملی',
        'family_count'     => 'مجموع خانوار',
        'phone'            => 'تلفن همراه',
        'workplace'        => 'محل خدمت',
        'cooperation_type' => 'نوع همکاری',
    ];

    private const HEADER_MAP = [
        // کد پرسنلی
        'personnel_code'           => 'personnel_code',
        'code'                     => 'personnel_code',
        'کد_پرسنلی'                => 'personnel_code',
        'کدپرسنلی'                 => 'personnel_code',
        'شماره_پرسنلی'             => 'personnel_code',
        'شمارهپرسنلی'              => 'personnel_code',
        'کد_کارمندی'               => 'personnel_code',
        'کدکارمندی'                => 'personnel_code',

        // جنسیت
        'gender'                   => 'gender',
        'sex'                      => 'gender',
        'جنسیت'                    => 'gender',
        'جنس'                      => 'gender',

        // نام
        'first_name'               => 'first_name',
        'name'                     => 'first_name',
        'نام'                      => 'first_name',
        'نام_کارمند'               => 'first_name',
        'نامکارمند'                => 'first_name',

        // نام خانوادگی
        'last_name'                => 'last_name',
        'family'                   => 'last_name',
        'نام_خانوادگی'             => 'last_name',
        'نامخانوادگی'              => 'last_name',
        'نام_خانوادگی_کارمند'      => 'last_name',
        'فامیلی'                   => 'last_name',

        // کد ملی
        'national_id'              => 'national_id',
        'national_code'            => 'national_id',
        'کد_ملی'                   => 'national_id',
        'کدملی'                    => 'national_id',

        // مجموع خانوار
        'family_count'             => 'family_count',
        'household'                => 'family_count',
        'مجموع_خانوار'             => 'family_count',
        'مجموعخانوار'              => 'family_count',
        'مجموع_خانواده'            => 'family_count',
        'مجموعخانواده'             => 'family_count',
        'تعداد_خانواده'            => 'family_count',
        'تعدادخانواده'             => 'family_count',
        'تعداد_افراد_خانواده'      => 'family_count',
        'خانواده'                  => 'family_count',
        'خانوار'                   => 'family_count',

        // تلفن
        'phone'                    => 'phone',
        'mobile'                   => 'phone',
        'تلفن_همراه'               => 'phone',
        'تلفنهمراه'                => 'phone',
        'همراه'                    => 'phone',
        'موبایل'                   => 'phone',
        'تلفن'                     => 'phone',

        // محل خدمت
        'workplace'                => 'workplace',
        'محل_خدمت'                 => 'workplace',
        'محلخدمت'                  => 'workplace',
        'محل_اشتغال'               => 'workplace',
        'مکان_خدمت'                => 'workplace',

        // نوع همکاری
        'cooperation_type'         => 'cooperation_type',
        'نوع_همکاری'               => 'cooperation_type',
        'نوعهمکاری'                => 'cooperation_type',
        'نوع_استخدام'              => 'cooperation_type',
        'نوع_قرارداد'              => 'cooperation_type',
    ];

    // ═══════════════════════════════════════════════════════
    // نرمال‌سازی جنسیت
    // ═══════════════════════════════════════════════════════

    private function normalizeGender(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') return null;

        $v = mb_strtolower(trim((string) $raw), 'UTF-8');

        if ($v === '') return null;

        if (in_array($v, ['male', 'm', 'مرد', 'آقا', 'اقا', 'م', 'پسر', 'boy'], true)) {
            return 'male';
        }
        if (in_array($v, ['female', 'f', 'زن', 'خانم', 'خ', 'دختر', 'girl'], true)) {
            return 'female';
        }

        return null;
    }

    // ═══════════════════════════════════════════════════════
    // مرحله ۱: ذخیره + تحلیل
    // ═══════════════════════════════════════════════════════

    public function saveAndAnalyze(string $tmpPath, string $originalName, int $userId): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return ['ok' => false, 'error' => 'فرمت فایل پشتیبانی نمی‌شود (CSV یا XLSX).'];
        }

        $dir = cfg('storage_path') . '/tmp/import_files';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        $token    = bin2hex(random_bytes(16));
        $destPath = $dir . '/' . $token . '.' . $ext;

        if (!@rename($tmpPath, $destPath)) {
            if (!@copy($tmpPath, $destPath)) {
                return ['ok' => false, 'error' => 'خطا در ذخیره‌ی فایل.'];
            }
            @unlink($tmpPath);
        }
        @chmod($destPath, 0600);

        $headers = $this->extractHeaders($destPath, $ext);
        if (!$headers) {
            @unlink($destPath);
            return ['ok' => false, 'error' => 'خطا در خواندن هدر فایل.'];
        }

        $headers = array_map(fn($h) => trim((string) $h), $headers);

        $autoMap = [];
        foreach ($headers as $i => $h) {
            $norm = $this->normalizeHeader($h);
            $autoMap[$i] = self::HEADER_MAP[$norm] ?? '_ignore';
        }

        $sampleRows = $this->extractSampleRows($destPath, $ext, 3);

        foreach (glob($dir . '/*') ?: [] as $old) {
            if (filemtime($old) < time() - 3600) @unlink($old);
        }

        return [
            'ok'            => true,
            'token'         => $token,
            'ext'           => $ext,
            'headers'       => $headers,
            'auto_map'      => $autoMap,
            'sample_rows'   => $sampleRows,
            'original_name' => $originalName,
        ];
    }

    public function previewWithMapping(string $fileToken, array $mapping, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $fileToken)) {
            return ['ok' => false, 'error' => 'توکن نامعتبر است.'];
        }

        $dir = cfg('storage_path') . '/tmp/import_files';
        $files = glob($dir . '/' . $fileToken . '.*');
        if (empty($files)) {
            return ['ok' => false, 'error' => 'فایل آپلودشده منقضی شده.'];
        }
        $filePath = $files[0];
        $ext = pathinfo($filePath, PATHINFO_EXTENSION);

        $mappedTargets = array_filter($mapping, fn($t) => $t !== '_ignore' && $t !== '');
        if (!in_array('first_name', $mappedTargets, true)) {
            return ['ok' => false, 'error' => 'ستون «نام» باید نگاشت شود.'];
        }
        if (!in_array('last_name', $mappedTargets, true)) {
            return ['ok' => false, 'error' => 'ستون «نام خانوادگی» باید نگاشت شود.'];
        }
        if (!in_array('national_id', $mappedTargets, true)) {
            return ['ok' => false, 'error' => 'ستون «کد ملی» باید نگاشت شود.'];
        }

        $rawRows = $this->parseWithMapping($filePath, $ext, $mapping);
        if (empty($rawRows)) {
            return ['ok' => false, 'error' => 'فایل خالی است.'];
        }

        return $this->analyzeRows($rawRows, $userId, basename($filePath));
    }

    public function executePreview(string $token, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return ['ok' => false, 'error' => 'توکن نامعتبر است.'];
        }
        $tmpFile = cfg('storage_path') . '/tmp/import_' . $token . '.json';
        if (!is_file($tmpFile)) {
            return ['ok' => false, 'error' => 'پیش‌نمایش منقضی شده.'];
        }
        $payload = json_decode((string) file_get_contents($tmpFile), true);
        if (!$payload || (int) $payload['user_id'] !== $userId) {
            @unlink($tmpFile);
            return ['ok' => false, 'error' => 'پیش‌نمایش نامعتبر است.'];
        }
        if (time() - (int) $payload['created_at'] > 1800) {
            @unlink($tmpFile);
            return ['ok' => false, 'error' => 'پیش‌نمایش منقضی شده.'];
        }

        $success = 0; $failed = 0; $errors = [];

        return Database::transaction(function () use ($payload, $userId, $tmpFile, &$success, &$failed, &$errors) {
            foreach ($payload['rows'] as $row) {
                if ($row['status'] === 'error') {
                    $failed++;
                    $errors[] = "سطر {$row['line']}: " . implode(' ', $row['errors']);
                    continue;
                }
                if ($row['status'] === 'unchanged') continue;

                try {
                    Employee::upsertByNationalId([
                        'gender'           => $row['gender'] ?? null,
                        'first_name'       => $row['first_name'],
                        'last_name'        => $row['last_name'],
                        'personnel_code'   => $row['personnel_code'] ?? null,
                        'national_id'      => $row['national_id'],
                        'family_count'     => max(1, (int) ($row['family_count'] ?? 1)),
                        'phone'            => $row['phone'] ?? null,
                        'workplace'        => $row['workplace'] ?? null,
                        'cooperation_type' => $row['cooperation_type'] ?? null,
                    ], $userId);
                    $success++;
                } catch (\Throwable $e) {
                    $failed++;
                    $errors[] = "سطر {$row['line']}: " . $e->getMessage();
                }
            }

            $logId = ImportLog::record([
                'imported_by'  => $userId,
                'file_name'    => $payload['original_name'],
                'total_rows'   => $payload['summary']['total'],
                'success_rows' => $success,
                'failed_rows'  => $failed,
                'errors'       => $errors,
            ]);

            AuditLog::record('employee.import', 'ImportLog', $logId, null,
                ['file' => $payload['original_name'], 'success' => $success, 'failed' => $failed],
                'success', "ایمپورت {$payload['original_name']}: {$success} موفق، {$failed} خطا");

            @unlink($tmpFile);

            $dir = cfg('storage_path') . '/tmp/import_files';
            foreach (glob($dir . '/*') ?: [] as $f) {
                if (filemtime($f) < time() - 3600) @unlink($f);
            }

            return ['ok' => true, 'total' => (int) $payload['summary']['total'],
                'success' => $success, 'failed' => $failed, 'errors' => $errors, 'log_id' => $logId];
        });
    }

    private function analyzeRows(array $rawRows, int $userId, string $fileName): array
    {
        $analyzed = [];
        $seenNationalIds = [];
        $summary = ['total' => 0, 'new' => 0, 'update' => 0, 'unchanged' => 0, 'error' => 0];

        $lineNumber = 1;
        foreach ($rawRows as $row) {
            $lineNumber++;
            $summary['total']++;

            $gender = $this->normalizeGender($row['gender'] ?? null);
            $first  = fa_normalize(digits_to_latin(trim((string) ($row['first_name'] ?? ''))));
            $last   = fa_normalize(digits_to_latin(trim((string) ($row['last_name']  ?? ''))));
            $nid    = NationalId::normalize(digits_to_latin((string) ($row['national_id'] ?? '')));
            $pcode  = trim(digits_to_latin((string) ($row['personnel_code'] ?? ''))) ?: null;
            $familyCount = max(1, (int) digits_to_latin((string) ($row['family_count'] ?? 1)));
            $phone  = trim(digits_to_latin((string) ($row['phone'] ?? ''))) ?: null;
            $workplace       = fa_normalize(trim((string) ($row['workplace'] ?? ''))) ?: null;
            $cooperationType = fa_normalize(trim((string) ($row['cooperation_type'] ?? ''))) ?: null;

            $errors = [];
            if ($first === '' || $last === '') {
                $errors[] = 'نام یا نام خانوادگی خالی است.';
            }
            if (!NationalId::isValid($nid)) {
                $errors[] = "کد ملی «{$nid}» نامعتبر است.";
            }
            if ($nid !== '' && isset($seenNationalIds[$nid])) {
                $errors[] = "کد ملی تکراری در فایل.";
            } elseif ($nid !== '') {
                $seenNationalIds[$nid] = $lineNumber;
            }

            if (!empty($errors)) {
                $summary['error']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'error',
                    'gender' => $gender,
                    'first_name' => $first, 'last_name' => $last,
                    'national_id' => $nid, 'personnel_code' => $pcode,
                    'family_count' => $familyCount, 'phone' => $phone,
                    'workplace' => $workplace, 'cooperation_type' => $cooperationType,
                    'errors' => $errors, 'changes' => [],
                ];
                continue;
            }

            $existing = Employee::findByNationalId($nid);

            if (!$existing) {
                $summary['new']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'new',
                    'gender' => $gender,
                    'first_name' => $first, 'last_name' => $last,
                    'national_id' => $nid, 'personnel_code' => $pcode,
                    'family_count' => $familyCount, 'phone' => $phone,
                    'workplace' => $workplace, 'cooperation_type' => $cooperationType,
                    'errors' => [], 'changes' => [],
                ];
                continue;
            }

            $changes = [];
            $compare = [
                'gender'           => $gender,
                'first_name'       => $first,
                'last_name'        => $last,
                'personnel_code'   => $pcode,
                'family_count'     => $familyCount,
                'phone'            => $phone,
                'workplace'        => $workplace,
                'cooperation_type' => $cooperationType,
            ];
            $labels = [
                'gender'           => 'جنسیت',
                'first_name'       => 'نام',
                'last_name'        => 'نام خانوادگی',
                'personnel_code'   => 'کد پرسنلی',
                'family_count'     => 'مجموع خانوار',
                'phone'            => 'تلفن همراه',
                'workplace'        => 'محل خدمت',
                'cooperation_type' => 'نوع همکاری',
            ];
            foreach ($compare as $field => $newVal) {
                $oldVal = $existing[$field] ?? null;
                if ($field === 'family_count') {
                    $newVal = (int) $newVal;
                    $oldVal = (int) $oldVal;
                }
                if ($field === 'gender' && $newVal === null) {
                    continue; // اگر جنسیت در فایل نبود، تغییر محسوب نشود
                }
                $a = $newVal === null ? null : (string) $newVal;
                $b = $oldVal === null ? null : (string) $oldVal;
                if ($a !== $b) {
                    $displayOld = ($field === 'gender') ? Employee::genderLabel($oldVal) : $oldVal;
                    $displayNew = ($field === 'gender') ? Employee::genderLabel($newVal) : $newVal;
                    $changes[$labels[$field]] = ['old' => $displayOld, 'new' => $displayNew];
                }
            }

            if (empty($changes)) {
                $summary['unchanged']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'unchanged',
                    'gender' => $gender,
                    'first_name' => $first, 'last_name' => $last,
                    'national_id' => $nid, 'personnel_code' => $pcode,
                    'family_count' => $familyCount, 'phone' => $phone,
                    'workplace' => $workplace, 'cooperation_type' => $cooperationType,
                    'errors' => [], 'changes' => [],
                ];
            } else {
                $summary['update']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'update',
                    'id' => (int) $existing['id'],
                    'gender' => $gender,
                    'first_name' => $first, 'last_name' => $last,
                    'national_id' => $nid, 'personnel_code' => $pcode,
                    'family_count' => $familyCount, 'phone' => $phone,
                    'workplace' => $workplace, 'cooperation_type' => $cooperationType,
                    'errors' => [], 'changes' => $changes,
                ];
            }
        }

        $tmpDir = cfg('storage_path') . '/tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0775, true);

        $token = bin2hex(random_bytes(16));
        $tmpFile = $tmpDir . '/import_' . $token . '.json';

        file_put_contents($tmpFile, json_encode([
            'created_at'    => time(),
            'user_id'       => $userId,
            'original_name' => $fileName,
            'summary'       => $summary,
            'rows'          => $analyzed,
        ], JSON_UNESCAPED_UNICODE));
        @chmod($tmpFile, 0600);

        return ['ok' => true, 'token' => $token, 'summary' => $summary, 'rows' => $analyzed];
    }

    private function normalizeHeader(string $h): string
    {
        $h = str_replace("\xEF\xBB\xBF", '', $h);
        $h = str_replace("\u{FEFF}", '', $h);
        if (!mb_check_encoding($h, 'UTF-8')) {
            $conv = @mb_convert_encoding($h, 'UTF-8', 'Windows-1256');
            if ($conv !== false) $h = $conv;
        }
        $h = strtr($h, ['ي'=>'ی','ك'=>'ک','ة'=>'ه','ۀ'=>'ه','أ'=>'ا','إ'=>'ا','ؤ'=>'و','ئ'=>'ی']);
        $h = preg_replace('/[^\p{L}\p{N}]+/u', '_', $h);
        $h = preg_replace('/_+/u', '_', $h);
        return trim(mb_strtolower(trim($h), 'UTF-8'), '_');
    }

    private function extractHeaders(string $path, string $ext): ?array
    {
        if (in_array($ext, ['csv', 'txt'], true)) return $this->extractCsvHeaders($path);
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) return null;
            try {
                $s = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                $rows = $s->getActiveSheet()->toArray();
                return $rows[0] ?? null;
            } catch (\Throwable $e) { return null; }
        }
        return null;
    }

    private function extractCsvHeaders(string $path): ?array
    {
        $h = fopen($path, 'r');
        if (!$h) return null;

        $bom = fread($h, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($h);

        $firstLine = fgets($h);
        rewind($h);
        if ($bom === "\xEF\xBB\xBF") fread($h, 3);

        $delim = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) $delim = ';';
        if (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) $delim = "\t";

        $row = fgetcsv($h, 0, $delim);
        fclose($h);
        return $row ?: null;
    }

    private function extractSampleRows(string $path, string $ext, int $n = 3): array
    {
        if (in_array($ext, ['csv', 'txt'], true)) {
            $h = fopen($path, 'r');
            if (!$h) return [];

            $bom = fread($h, 3);
            if ($bom !== "\xEF\xBB\xBF") rewind($h);
            $firstLine = fgets($h);
            rewind($h);
            if ($bom === "\xEF\xBB\xBF") fread($h, 3);

            $delim = ',';
            if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) $delim = ';';
            if (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) $delim = "\t";

            fgetcsv($h, 0, $delim);
            $out = [];
            for ($i = 0; $i < $n && ($row = fgetcsv($h, 0, $delim)) !== false; $i++) {
                $out[] = $row;
            }
            fclose($h);
            return $out;
        }
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) return [];
            try {
                $s = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                $rows = $s->getActiveSheet()->toArray();
                array_shift($rows);
                return array_slice($rows, 0, $n);
            } catch (\Throwable $e) { return []; }
        }
        return [];
    }

    private function parseWithMapping(string $path, string $ext, array $mapping): array
    {
        if (in_array($ext, ['csv', 'txt'], true)) return $this->parseCsvWithMapping($path, $mapping);
        if (in_array($ext, ['xlsx', 'xls'], true)) return $this->parseXlsxWithMapping($path, $mapping);
        return [];
    }

    private function parseCsvWithMapping(string $path, array $mapping): array
    {
        $h = fopen($path, 'r');
        if (!$h) return [];

        $bom = fread($h, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($h);
        $firstLine = fgets($h);
        rewind($h);
        if ($bom === "\xEF\xBB\xBF") fread($h, 3);

        $delim = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) $delim = ';';
        if (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) $delim = "\t";

        fgetcsv($h, 0, $delim);

        $rows = [];
        while (($data = fgetcsv($h, 0, $delim)) !== false) {
            if (count(array_filter($data, fn($v) => $v !== null && trim((string)$v) !== '')) === 0) continue;
            $row = [];
            foreach ($mapping as $colIdx => $target) {
                if ($target === '_ignore' || $target === '') continue;
                $row[$target] = $data[$colIdx] ?? null;
            }
            $rows[] = $row;
        }
        fclose($h);
        return $rows;
    }

    private function parseXlsxWithMapping(string $path, array $mapping): array
    {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) return [];
        try {
            $s = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $rows = $s->getActiveSheet()->toArray();
            array_shift($rows);

            $out = [];
            foreach ($rows as $row) {
                if (empty(array_filter($row, fn($v) => $v !== null && trim((string)$v) !== ''))) continue;
                $item = [];
                foreach ($mapping as $colIdx => $target) {
                    if ($target === '_ignore' || $target === '') continue;
                    $item[$target] = $row[$colIdx] ?? null;
                }
                $out[] = $item;
            }
            return $out;
        } catch (\Throwable $e) { return []; }
    }
}