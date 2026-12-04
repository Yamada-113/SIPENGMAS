<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class AdminAnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.admin_announcements');
    }
}
