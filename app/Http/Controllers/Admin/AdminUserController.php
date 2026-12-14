<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $admins = User::query()
            ->where('role', UserRole::Admin)
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.admins.index', [
            'admins' => $admins,
            'branches' => UserBranch::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'branch' => ['required', Rule::in(UserBranch::values())],
            'address' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'username.unique' => 'Username sudah terdaftar sebelumnya.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('avatars', 'public')
            : null;

        User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'branch' => $validated['branch'],
            'address' => $validated['address'],
            'role' => UserRole::Admin,
            'photo' => $photoPath,
        ]);

        return redirect()
            ->route('admin.admins.index')
            ->with('toast_success', 'Data admin berhasil ditambahkan.');
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
        if ($admin->role !== UserRole::Admin) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:25'],
            'branch' => ['required', Rule::in(UserBranch::values())],
            'address' => ['required', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'username.unique' => 'Username sudah terdaftar sebelumnya.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'phone' => $validated['phone'] ?? null,
            'branch' => $validated['branch'],
            'address' => $validated['address'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        if ($request->hasFile('photo')) {
            if ($admin->photo) {
                Storage::disk('public')->delete($admin->photo);
            }
            $payload['photo'] = $request->file('photo')->store('avatars', 'public');
        }

        $admin->update($payload);

        return redirect()
            ->route('admin.admins.index')
            ->with('toast_success', 'Data admin berhasil diperbarui.');
    }

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        if ($admin->role !== UserRole::Admin) {
            abort(404);
        }

        if ($admin->id === $request->user()->id) {
            return back()->with('toast_error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        $admin->delete();

        return redirect()
            ->route('admin.admins.index')
            ->with('toast_success', 'Data admin berhasil dihapus.');
    }
}
