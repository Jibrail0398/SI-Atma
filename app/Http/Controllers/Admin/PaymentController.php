<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payments\CreatePaymentAction;
use App\Actions\Payments\DeletePaymentAction;
use App\Actions\Payments\UpdatePaymentAction;
use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Exceptions\DomainActionException;
use App\Http\Controllers\Controller;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $managedBranch = $user->managedBranch();
        $search = trim((string) $request->query('search', ''));
        $branch = $managedBranch !== null
            ? $managedBranch->value
            : (string) $request->query('branch', '');
        $status = (string) $request->query('status', '');

        $payments = Payment::query()
            ->with(['student', 'packet'])
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($subQuery) use ($search): void {
                    $subQuery->where('id', 'like', "%{$search}%")
                        ->orWhereHas('student', static fn ($sq) => $sq->withTrashed()->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('packet', static fn ($pq) => $pq->withTrashed()->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($branch, Branch::values(), true), static fn ($query) => $query->where('branch', $branch))
            ->when(in_array($status, PaymentStatus::values(), true), static fn ($query) => $query->where('status', $status))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $packets = Packet::query()
            ->orderBy('car_type')
            ->orderBy('price')
            ->get();

        $eligibleStudents = Student::query()
            ->with('packet')
            ->whereIn('status', [StudentStatus::Complete, StudentStatus::Expired])
            ->whereDoesntHave('schedules', static fn ($query) => $query->whereIn('status', ScheduleStatus::activeStatuses()))
            ->when($managedBranch !== null, static fn ($query) => $query->where('branch', $managedBranch->value))
            ->orderBy('name')
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'packets' => $packets,
            'eligibleStudents' => $eligibleStudents,
            'branches' => $user->accessibleBranches(),
            'canAccessAllBranches' => $user->canAccessAllBranches(),
            'paymentMethods' => PaymentMethod::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function store(Request $request, CreatePaymentAction $createPayment): RedirectResponse
    {
        $validated = $request->validate([
            'student_mode' => ['required', Rule::in(['new', 'existing'])],
            'student_id' => ['required_if:student_mode,existing', 'nullable', 'integer', 'exists:students,id'],
            'student_name' => ['required_if:student_mode,new', 'nullable', 'string', 'max:150'],
            'student_phone' => ['required_if:student_mode,new', 'nullable', 'string', 'max:25'],
            'student_address' => ['required_if:student_mode,new', 'nullable', 'string'],
            'branch' => ['required', Rule::in(Branch::values())],
            'packet_id' => ['required', 'integer', 'exists:packets,id'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'payment_evidence' => [
                Rule::requiredIf(static fn (): bool => $request->input('payment_method') === PaymentMethod::Transfer->value),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'payment_evidence.required' => 'Bukti pembayaran wajib diunggah untuk metode Transfer.',
        ]);

        $user = $request->user();

        if (! $user->canManageBranch(Branch::from($validated['branch']))) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat pembayaran bagi cabang lain.');
        }

        if ($validated['student_mode'] === 'existing' && filled($validated['student_id'] ?? null)) {
            $existingStudent = Student::query()->find((int) $validated['student_id']);

            if ($existingStudent !== null && ! $user->canManageBranch($existingStudent->branch)) {
                abort(403, 'Anda tidak memiliki izin untuk mencatat pembayaran bagi siswa cabang lain.');
            }
        }

        $evidencePath = $request->hasFile('payment_evidence')
            ? $request->file('payment_evidence')->store('payments', 'public')
            : null;

        try {
            $createPayment->execute([
                ...$validated,
                'payment_evidence' => $evidencePath,
                'status' => PaymentStatus::Approved->value,
            ]);
        } catch (DomainActionException $exception) {
            if ($evidencePath !== null) {
                Storage::disk('public')->delete($evidencePath);
            }

            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.payments.index')
            ->with('toast_success', 'Transaksi pembayaran berhasil dicatat.');
    }

    public function update(Request $request, Payment $payment, UpdatePaymentAction $updatePayment): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canManageBranch($payment->branch)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah pembayaran cabang lain.');
        }

        $validated = $request->validate([
            'branch' => ['required', Rule::in(Branch::values())],
            'packet_id' => ['required', 'integer', 'exists:packets,id'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'payment_evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(PaymentStatus::values())],
        ]);

        if (! $user->canManageBranch(Branch::from($validated['branch']))) {
            abort(403, 'Anda tidak memiliki izin untuk memindahkan pembayaran ke cabang lain.');
        }

        $payload = $validated;
        $newEvidencePath = null;

        if ($request->hasFile('payment_evidence')) {
            $newEvidencePath = $request->file('payment_evidence')->store('payments', 'public');
            $payload['payment_evidence'] = $newEvidencePath;
        } else {
            unset($payload['payment_evidence']);
        }

        $oldEvidence = $payment->payment_evidence;

        try {
            $updatePayment->execute($payment, $payload);
        } catch (DomainActionException $exception) {
            if ($newEvidencePath !== null) {
                Storage::disk('public')->delete($newEvidencePath);
            }

            return back()
                ->withInput()
                ->with('toast_error', $exception->getMessage());
        }

        if ($newEvidencePath !== null && $oldEvidence !== null) {
            Storage::disk('public')->delete($oldEvidence);
        }

        return redirect()
            ->route('admin.payments.index')
            ->with('toast_success', 'Data pembayaran berhasil diperbarui.');
    }

    public function destroy(Request $request, Payment $payment, DeletePaymentAction $deletePayment): RedirectResponse
    {
        if (! $request->user()->canManageBranch($payment->branch)) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus pembayaran cabang lain.');
        }

        try {
            $deletePayment->execute($payment);
        } catch (DomainActionException $exception) {
            return back()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.payments.index')
            ->with('toast_success', 'Data pembayaran berhasil dihapus.');
    }
}
