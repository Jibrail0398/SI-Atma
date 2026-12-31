<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CarType;
use App\Enums\ScheduleStatus;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $cars = Car::query()
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where('brand', 'like', "%{$search}%")
                    ->orWhere('license_plate', 'like', "%{$search}%")
                    ->orWhere('car_type', 'like', "%{$search}%");
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.cars.index', [
            'cars' => $cars,
            'carTypes' => CarType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'license_plate' => strtoupper(trim((string) $request->input('license_plate', ''))),
        ]);

        $validated = $request->validate([
            'brand' => ['required', 'string', 'max:100'],
            'license_plate' => ['required', 'string', 'max:20', Rule::unique('cars', 'license_plate')],
            'car_type' => ['required', Rule::in(CarType::values())],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'license_plate.unique' => 'Nomor plat kendaraan sudah terdaftar sebelumnya.',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('cars', 'public')
            : null;

        Car::query()->create([
            'brand' => $validated['brand'],
            'license_plate' => $validated['license_plate'],
            'car_type' => $validated['car_type'],
            'photo' => $photoPath,
        ]);

        return redirect()
            ->route('admin.cars.index')
            ->with('toast_success', 'Data mobil berhasil ditambahkan.');
    }

    public function update(Request $request, Car $car): RedirectResponse
    {
        $request->merge([
            'license_plate' => strtoupper(trim((string) $request->input('license_plate', ''))),
        ]);

        $validated = $request->validate([
            'brand' => ['required', 'string', 'max:100'],
            'license_plate' => ['required', 'string', 'max:20', Rule::unique('cars', 'license_plate')->ignore($car->id)],
            'car_type' => ['required', Rule::in(CarType::values())],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'license_plate.unique' => 'Nomor plat kendaraan sudah terdaftar sebelumnya.',
        ]);

        $payload = [
            'brand' => $validated['brand'],
            'license_plate' => $validated['license_plate'],
            'car_type' => $validated['car_type'],
        ];

        if ($request->hasFile('photo')) {
            if ($car->photo) {
                Storage::disk('public')->delete($car->photo);
            }
            $payload['photo'] = $request->file('photo')->store('cars', 'public');
        }

        $car->update($payload);

        return redirect()
            ->route('admin.cars.index')
            ->with('toast_success', 'Data mobil berhasil diperbarui.');
    }

    public function destroy(Car $car): RedirectResponse
    {
        $hasActiveSchedules = Schedule::query()
            ->where('car_id', $car->id)
            ->whereIn('status', ScheduleStatus::activeStatuses())
            ->exists();

        if ($hasActiveSchedules) {
            return back()->with('toast_error', 'Mobil tidak dapat dihapus karena masih digunakan pada jadwal aktif (Belum Mulai / Sedang Berlangsung).');
        }

        $car->delete();

        return redirect()
            ->route('admin.cars.index')
            ->with('toast_success', 'Data mobil berhasil dihapus.');
    }
}
