<?php
namespace App\Http\Controllers;

use App\Models\Announcement;

class HomeController extends Controller
{
    public function index()
    {
        $announcements = Announcement::visibleForHomepage()
            ->orderByRaw("FIELD(urgency_level, 'high', 'medium', 'low')")
            ->latest()
            ->get();

        return view('home', compact('announcements'));
    }
}
