<?php
namespace App\Services;

use App\Database;
use App\Models\Restaurant;
use App\AuditLog;

class RestaurantImportService
{
    private const HEADER_MAP = [
        // نام
        'name'          => 'name',
        'نام'           => 'name',
        'نام_رستوران'   => 'name',
        'رستوران'       => 'name',

        // آدرس
        'address'       => 'address',
        'آدرس'          => 'address',
        'نشانی'         => 'address',

        // تلفن
        'phone'         => 'phone',
        'تلفن'          => 'phone',
        'تلفن_تماس'     => 'phone',
        'شماره_تلفن'    => 'phone',
        'شماره_تماس'    => 'phone',

        // وضعیت
        'is_active'     => 'is_active',
        'فعال'          => 'is_active',
        'وضعیت'         => 'is_active',
    ];

    public function preview(string $filePath, string $originalName, int $userId): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (in_array($ext, ['csv', 'txt'], true)) {
            $parsed = $this->parseCsv($filePath);
        } elseif (in_array($ext, ['xlsx', 'xls'], true)) {
            $parsed = $this->parseXlsx($filePath);
            if ($parsed === null) {
                return ['ok' => false, 'error' => 'کتابخانه XLSX نصب نیست. فایل را به CSV تبدیل کنید.'];
            }
        } else {
            return ['ok' => false, 'error' => 'فرمت فایل پشتیبانی نمی‌شود (CSV یا XLSX).'];
        }

        $rawRows = $parsed['rows'] ?? [];
        if (empty($rawRows)) {
            return ['ok' => false, 'error' => 'فایل خالی است یا هدر معتبر ندارد.'];
        }

        $analyzed = [];
        $seenNames = [];
        $summary = ['total'=>0,'new'=>0,'update'=>0,'unchanged'=>0,'error'=>0];

        $lineNumber = 1;
        foreach ($rawRows as $row) {
            $lineNumber++;
            $summary['total']++;

            $name    = trim((string) ($row['name'] ?? ''));
            $address = trim((string) ($row['address'] ?? '')) ?: null;
            $phone   = trim((string) ($row['phone'] ?? '')) ?: null;
            $isActiveRaw = $row['is_active'] ?? '1';
            $isActive = $this->parseBool($isActiveRaw);

            $errors = [];
            if ($name === '') {
                $errors[] = 'نام رستوران خالی است.';
            }

            $nameKey = mb_strtolower($name, 'UTF-8');
            if ($nameKey !== '' && isset($seenNames[$nameKey])) {
                $errors[] = "نام تکراری در فایل (قبلاً در سطر {$seenNames[$nameKey]} بود).";
            } elseif ($nameKey !== '') {
                $seenNames[$nameKey] = $lineNumber;
            }

            if (!empty($errors)) {
                $summary['error']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'error',
                    'name' => $name, 'address' => $address, 'phone' => $phone,
                    'is_active' => $isActive, 'errors' => $errors, 'changes' => [],
                ];
                continue;
            }

            // مقایسه با DB
            $existing = $this->findByName($name);

            if (!$existing) {
                $summary['new']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'new',
                    'name' => $name, 'address' => $address, 'phone' => $phone,
                    'is_active' => $isActive, 'errors' => [], 'changes' => [],
                ];
                continue;
            }

            // محاسبه‌ی تفاوت
            $changes = [];
            if ($address !== ($existing['address'] ?? null)) {
                $changes['آدرس'] = ['old' => $existing['address'] ?? null, 'new' => $address];
            }
            if ($phone !== ($existing['phone'] ?? null)) {
                $changes['تلفن'] = ['old' => $existing['phone'] ?? null, 'new' => $phone];
            }
            if ((bool) $existing['is_active'] !== $isActive) {
                $changes['وضعیت'] = ['old' => $existing['is_active'] ? 'فعال' : 'غیرفعال', 'new' => $isActive ? 'فعال' : 'غیرفعال'];
            }

            if (empty($changes)) {
                $summary['unchanged']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'unchanged',
                    'name' => $name, 'address' => $address, 'phone' => $phone,
                    'is_active' => $isActive, 'errors' => [], 'changes' => [],
                ];
            } else {
                $summary['update']++;
                $analyzed[] = [
                    'line' => $lineNumber, 'status' => 'update',
                    'id' => (int) $existing['id'],
                    'name' => $name, 'address' => $address, 'phone' => $phone,
                    'is_active' => $isActive, 'errors' => [], 'changes' => $changes,
                ];
            }
        }

        // ذخیره‌ی موقت
        $tmpDir = cfg('storage_path') . '/tmp';
        if (!is_dir($tmpDir)) @mkdir($tmpDir, 0775, true);

        $token = bin2hex(random_bytes(16));
        $tmpFile = $tmpDir . '/restaurant_import_' . $token . '.json';

        file_put_contents($tmpFile, json_encode([
            'created_at' => time(),
            'user_id' => $userId,
            'original_name' => $originalName,
            'summary' => $summary,
            'rows' => $analyzed,
        ], JSON_UNESCAPED_UNICODE));
        @chmod($tmpFile, 0600);

        return [
            'ok' => true, 'token' => $token,
            'summary' => $summary, 'rows' => $analyzed,
        ];
    }

    public function executePreview(string $token, int $userId): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return ['ok' => false, 'error' => 'توکن نامعتبر است.'];
        }
        $tmpFile = cfg('storage_path') . '/tmp/restaurant_import_' . $token . '.json';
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
            return ['ok' => false, 'error' => 'پیش‌نمایش منقضی شده (بیش از ۳۰ دقیقه).'];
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
                    $existing = $this->findByName($row['name']);

                    if ($existing) {
                        Restaurant::update((int) $existing['id'], [
                            'name'      => $row['name'],
                            'address'   => $row['address'],
                            'phone'     => $row['phone'],
                            'is_active' => $row['is_active'],
                            'updated_by'=> $userId,
                        ]);
                    } else {
                        Restaurant::create([
                            'name'      => $row['name'],
                            'address'   => $row['address'],
                            'phone'     => $row['phone'],
                            'is_active' => $row['is_active'],
                            'created_by'=> $userId,
                            'updated_by'=> $userId,
                        ]);
                    }
                    $success++;
                } catch (\Throwable $e) {
                    $failed++;
                    $errors[] = "سطر {$row['line']}: " . $e->getMessage();
                }
            }

            AuditLog::record(
                'restaurant.import', 'Restaurant', null, null,
                ['file' => $payload['original_name'], 'success' => $success, 'failed' => $failed],
                'success',
                "ایمپورت رستوران‌ها: {$success} موفق، {$failed} خطا"
            );

            @unlink($tmpFile);

            return [
                'ok' => true,
                'total' => (int) $payload['summary']['total'],
                'success' => $success, 'failed' => $failed, 'errors' => $errors,
            ];
        });
    }

    // ═══════════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════════

    private function findByName(string $name): ?array
    {
        return Database::selectOne(
            "SELECT * FROM restaurants
             WHERE LOWER(TRIM(name)) = LOWER(TRIM(:n))
               AND deleted_at IS NULL
             LIMIT 1",
            ['n' => $name]
        );
    }

    private function parseBool($v): bool
    {
        if (is_bool($v)) return $v;
        if (is_numeric($v)) return (int) $v === 1;
        $s = mb_strtolower(trim((string) $v), 'UTF-8');
        return in_array($s, ['1','true','yes','on','فعال','بله','آری'], true);
    }

    private function normalizeHeader(string $h): string
    {
        $h = str_replace(
            [' ', '-', 'ـ', "\u{200C}", "\u{00A0}", "\u{200B}", "\u{FEFF}"],
            '_',
            (string) $h
        );
        $h = mb_strtolower(trim($h), 'UTF-8');
        $h = preg_replace('/_+/u', '_', $h);
        return trim($h, '_');
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) return ['rows'=>[]];

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($handle);

        $firstLine = fgets($handle);
        rewind($handle);
        if ($bom === "\xEF\xBB\xBF") fread($handle, 3);

        $delimiter = ',';
        $commas = substr_count((string) $firstLine, ',');
        $semis  = substr_count((string) $firstLine, ';');
        if ($semis > $commas) $delimiter = ';';

        $rawHeader = fgetcsv($handle, 0, $delimiter);
        if (!$rawHeader) { fclose($handle); return ['rows'=>[]]; }

        $mappedHeader = [];
        foreach ($rawHeader as $i => $h) {
            $n = $this->normalizeHeader((string) $h);
            $mappedHeader[$i] = self::HEADER_MAP[$n] ?? $n;
        }

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($data, fn($v) => $v !== null && trim((string)$v) !== '')) === 0) continue;
            $row = [];
            foreach ($mappedHeader as $i => $key) {
                $row[$key] = $data[$i] ?? null;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return ['rows' => $rows];
    }

    private function parseXlsx(string $path): ?array
    {
        if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) return null;

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();
            $allRows = $sheet->toArray();
            if (empty($allRows)) return ['rows'=>[]];

            $rawHeader = array_shift($allRows);
            $mappedHeader = [];
            foreach ($rawHeader as $i => $h) {
                $n = $this->normalizeHeader((string) $h);
                $mappedHeader[$i] = self::HEADER_MAP[$n] ?? $n;
            }

            $result = [];
            foreach ($allRows as $row) {
                if (empty(array_filter($row, fn($v) => $v !== null && trim((string)$v) !== ''))) continue;
                $item = [];
                foreach ($mappedHeader as $i => $key) {
                    $item[$key] = $row[$i] ?? null;
                }
                $result[] = $item;
            }
            return ['rows' => $result];
        } catch (\Throwable $e) {
            error_log('[Restaurant Import XLSX] ' . $e->getMessage());
            return null;
        }
    }
}