<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\Admin\ReportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(Event $event): View
    {
        Gate::forUser(Auth::guard('organizer')->user())->authorize('manage', $event);

        return view('admin.reports.index', array_merge(
            ['event' => $event],
            $this->reportService->getRoomCapacityChartData($event)
        ));
    }
}
