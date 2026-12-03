<?php
namespace App\Controllers;

use App\Auth;

class HelpController
{
    /**
     * راهنمای تصویری استفاده از سامانه
     */
    public function index(): void
    {
        if (!Auth::user()) redirect('/login');

        view_layout('app', 'help.index', [
            'title' => 'راهنمای استفاده',
        ]);
    }
}
