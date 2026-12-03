<?php
namespace App\Controllers;

use App\Auth;
use App\Models\Restaurant;
use App\Models\Setting;

class HomeController
{
    /**
     * صفحهٔ اصلی عمومی — نمایش شیک لیست رستوران‌ها بدون نیاز به ورود
     * کاربران واردشده مستقیم به داشبورد هدایت می‌شوند.
     */
    public function index(): void
    {
        if (Auth::user()) {
            redirect('/dashboard');
        }

        $settings = Setting::get();
        $logo     = $settings['letter_logo_path'] ?? null;

        view_layout('landing', 'home.index', [
            'title'       => 'خانه',
            'restaurants' => Restaurant::active(),
            'settings'    => $settings,
            'logo'        => ($logo && file_exists(__DIR__ . '/../../' . $logo)) ? $logo : null,
        ]);
    }
}
