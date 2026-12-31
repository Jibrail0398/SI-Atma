<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Dashboard\ExportDashboardXlsxAction;
use App\Actions\Dashboard\GetDashboardMetricsAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function index(Request $request, GetDashboardMetricsAction $getMetrics): View
    {
        $user = $request->user();
        $managedBranch = $user->managedBranch();
        $branch = $managedBranch !== null
            ? $managedBranch->value
            : ($request->query('branch') ? (string) $request->query('branch') : null);

        $metrics = $getMetrics->execute(
            period: (string) $request->query('period', 'monthly'),
            branch: $branch,
            date: $request->query('date') ? (string) $request->query('date') : null,
            month: $request->query('month') ? (string) $request->query('month') : null,
            year: $request->filled('year') ? $request->integer('year') : null,
        );

        return view('admin.dashboard.index', [
            'metrics' => $metrics,
            'branches' => $user->accessibleBranches(),
            'canAccessAllBranches' => $user->canAccessAllBranches(),
        ]);
    }

    public function export(
        Request $request,
        GetDashboardMetricsAction $getMetrics,
        ExportDashboardXlsxAction $exportXlsx,
    ): BinaryFileResponse {
        $managedBranch = $request->user()->managedBranch();
        $branch = $managedBranch !== null
            ? $managedBranch->value
            : ($request->query('branch') ? (string) $request->query('branch') : null);

        $metrics = $getMetrics->execute(
            period: (string) $request->query('period', 'monthly'),
            branch: $branch,
            date: $request->query('date') ? (string) $request->query('date') : null,
            month: $request->query('month') ? (string) $request->query('month') : null,
            year: $request->filled('year') ? $request->integer('year') : null,
        );

        return $exportXlsx->execute($metrics);
    }
}
