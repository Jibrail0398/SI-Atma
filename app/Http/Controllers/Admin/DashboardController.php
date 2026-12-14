<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Dashboard\ExportDashboardXlsxAction;
use App\Actions\Dashboard\GetDashboardMetricsAction;
use App\Enums\Branch;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function index(Request $request, GetDashboardMetricsAction $getMetrics): View
    {
        $metrics = $getMetrics->execute(
            period: (string) $request->query('period', 'monthly'),
            branch: $request->query('branch') ? (string) $request->query('branch') : null,
            date: $request->query('date') ? (string) $request->query('date') : null,
            month: $request->query('month') ? (string) $request->query('month') : null,
            year: $request->filled('year') ? $request->integer('year') : null,
        );

        return view('admin.dashboard.index', [
            'metrics' => $metrics,
            'branches' => Branch::cases(),
        ]);
    }

    public function export(
        Request $request,
        GetDashboardMetricsAction $getMetrics,
        ExportDashboardXlsxAction $exportXlsx,
    ): BinaryFileResponse {
        $metrics = $getMetrics->execute(
            period: (string) $request->query('period', 'monthly'),
            branch: $request->query('branch') ? (string) $request->query('branch') : null,
            date: $request->query('date') ? (string) $request->query('date') : null,
            month: $request->query('month') ? (string) $request->query('month') : null,
            year: $request->filled('year') ? $request->integer('year') : null,
        );

        return $exportXlsx->execute($metrics);
    }
}
