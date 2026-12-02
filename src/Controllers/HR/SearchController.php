<?php
namespace App\Controllers\HR;

use App\RateLimiter;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\ReferralLetter;
use App\NationalId;
use App\JalaliDate;

class SearchController
{
    public function index(): void
    {
        view_layout('app', 'hr.search', ['title' => 'جستجوی کارمند']);
    }

    public function query(): void
    {
        if (!is_ajax()) {
            http_response_code(400);
            json_response(['error' => 'درخواست باید AJAX باشد.'], 400);
        }

        $ip = client_ip();
        if (RateLimiter::tooMany("search:{$ip}", 30, 60)) {
            json_response(['error' => 'تعداد جستجو بیش از حد مجاز است.'], 429);
        }
        RateLimiter::hit("search:{$ip}", 60);

        $term   = fa_normalize(trim((string) get('q', '')));
        $filter = (string) get('filter', 'all'); // all | issuable | issued

        if (mb_strlen($term) < 2) {
            json_response(['items' => []]);
        }

        $employees = Employee::search($term, 30);
        $settings  = Setting::get();
        $periodDays = (int) $settings['period_days'];

        $items = [];

        foreach ($employees as $e) {
            $last = ReferralLetter::lastForEmployee((int) $e['id'], $periodDays);
            $canIssue = $last === null;

            if ($filter === 'issuable' && !$canIssue) continue;
            if ($filter === 'issued'   &&  $canIssue) continue;

            $items[] = [
                'id'             => (int) $e['id'],
                'name'           => trim($e['first_name'] . ' ' . $e['last_name']),
                'national_id'    => NationalId::mask($e['national_id']),
                'personnel_code' => $e['personnel_code'] ?? '—',
                'family_count'   => (int) $e['family_count'],
                'can_issue'      => $canIssue,
                'last_issue'     => $last ? JalaliDate::format($last['issue_date']) : null,
                'last_number'    => $last ? $last['letter_number'] : null,
            ];

            if (count($items) >= 15) break;
        }

        json_response(['items' => $items]);
    }
}