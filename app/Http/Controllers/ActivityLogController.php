<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;

class ActivityLogController extends Controller
{
    public function index(): View
    {
        $activityLogs = ActivityLog::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $data = [
            'activityLogs' => $activityLogs,
        ];

        return view('activity-logs', $data);
    }
}
