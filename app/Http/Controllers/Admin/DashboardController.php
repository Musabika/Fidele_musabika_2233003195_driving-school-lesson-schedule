<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminStatistics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(AdminStatistics $stats): View
    {
        return view('admin.dashboard', [
            'overview' => $stats->overview(),
            'byStatus' => $stats->lessonsByStatus(),
            'slotsPerDay' => $stats->slotsPerDay(14),
            'types' => $stats->popularLessonTypes(),
            'instructors' => $stats->instructorLeaderboard(),
            'activity' => $stats->recentActivity(),
        ]);
    }
}
