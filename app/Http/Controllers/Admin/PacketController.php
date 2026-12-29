<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CarType;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Packet;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PacketController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $packets = Packet::query()
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('car_type', 'like', "%{$search}%");
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.packets.index', [
            'packets' => $packets,
            'carTypes' => CarType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'training_quota' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', 'integer', 'min:1000'],
            'car_type' => ['required', Rule::in(CarType::values())],
            'best_seller' => ['nullable', 'boolean'],
        ]);

        Packet::query()->create([
            ...$validated,
            'best_seller' => $request->boolean('best_seller'),
        ]);

        return redirect()
            ->route('admin.packets.index')
            ->with('toast_success', 'Data paket kursus berhasil ditambahkan.');
    }

    public function update(Request $request, Packet $packet): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'training_quota' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', 'integer', 'min:1000'],
            'car_type' => ['required', Rule::in(CarType::values())],
            'best_seller' => ['nullable', 'boolean'],
        ]);

        $packet->update([
            ...$validated,
            'best_seller' => $request->boolean('best_seller'),
        ]);

        return redirect()
            ->route('admin.packets.index')
            ->with('toast_success', 'Data paket kursus berhasil diperbarui.');
    }

    public function destroy(Packet $packet): RedirectResponse
    {
        $hasActiveStudents = Student::query()
            ->where('packet_id', $packet->id)
            ->where('status', StudentStatus::Active)
            ->exists();

        if ($hasActiveStudents) {
            return back()->with('toast_error', 'Paket tidak dapat dihapus karena masih digunakan oleh siswa berstatus Aktif.');
        }

        $packet->delete();

        return redirect()
            ->route('admin.packets.index')
            ->with('toast_success', 'Data paket kursus berhasil dihapus.');
    }
}
