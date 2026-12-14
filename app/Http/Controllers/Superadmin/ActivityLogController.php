<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $action = (string) $request->query('action', '');
        $subjectType = (string) $request->query('subject_type', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $subjectOptions = [
            User::class => 'Pengguna',
            Student::class => 'Siswa',
            Schedule::class => 'Jadwal',
            Payment::class => 'Pembayaran',
            Packet::class => 'Paket',
            Car::class => 'Mobil',
        ];

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($subQuery) use ($search): void {
                    $subQuery->where('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('subject_id', 'like', "%{$search}%")
                        ->orWhereHas('user', static fn ($uq) => $uq->withTrashed()->where('username', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($action, ActivityAction::values(), true), static fn ($query) => $query->where('action', $action))
            ->when(array_key_exists($subjectType, $subjectOptions), static fn ($query) => $query->where('subject_type', $subjectType))
            ->when($dateFrom !== '', static fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', static fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('superadmin.activity-logs.index', [
            'logs' => $logs,
            'actions' => ActivityAction::cases(),
            'subjectOptions' => $subjectOptions,
        ]);
    }
}
