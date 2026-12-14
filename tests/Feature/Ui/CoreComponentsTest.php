<?php

use App\Enums\UserBranch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('app shell renders role-specific sidebar menus and user branch badge in topbar', function () {
    $admin = User::factory()->admin()->forBranch(UserBranch::Wirasaba)->create([
        'name' => 'Siti Aminah',
        'username' => 'admin_wirasaba',
    ]);

    $this->actingAs($admin);
    $adminHtml = view('layouts.app')->render();

    expect($adminHtml)
        ->toContain('Atma Stir')
        ->toContain('Dashboard')
        ->toContain('Kalender Jadwal')
        ->toContain('Pembayaran')
        ->toContain('Siswa')
        ->toContain('Paket Kursus')
        ->toContain('Armada Mobil')
        ->toContain('Instruktur')
        ->toContain('Admin')
        ->toContain('Wirasaba')
        ->not->toContain('Log Aktivitas');

    $instructor = User::factory()->instructor()->forBranch(UserBranch::GaluhMas)->create([
        'name' => 'Budi Santoso',
    ]);

    $this->actingAs($instructor);
    $instructorHtml = view('layouts.app')->render();

    expect($instructorHtml)
        ->toContain('Kalender Jadwal Saya')
        ->toContain('Galuh Mas')
        ->not->toContain('Manajemen Akun')
        ->not->toContain('Log Aktivitas');

    $superadmin = User::factory()->superadmin()->forBranch(UserBranch::All)->create([
        'name' => 'Super Admin',
    ]);

    $this->actingAs($superadmin);
    $superadminHtml = view('layouts.app')->render();

    expect($superadminHtml)
        ->toContain('Log Aktivitas')
        ->toContain('Semua Cabang')
        ->not->toContain('Armada Mobil');
});

test('login page renders username and password fields with energetic yellow CTA and dark text contrast', function () {
    $html = view('auth.login', [
        'errors' => new ViewErrorBag,
    ])->render();

    expect($html)
        ->toContain('Masuk ke Akun Anda')
        ->toContain('name="username"')
        ->toContain('name="password"')
        ->not->toContain('name="email"')
        ->toContain('bg-brand-400')
        ->toContain('text-slate-900')
        ->toContain('Masuk ke Sistem');
});

test('modal component supports create/edit form rendering and auto-reopens on validation error', function () {
    request()->setLaravelSession(session()->driver());
    session()->flashInput(['_modal_id' => 'create-packet-modal']);

    $html = Blade::render(<<<'BLADE'
        <x-modal id="create-packet-modal" title="Tambah Paket Kursus" subtitle="Lengkapi data paket baru">
            <form method="POST" action="/admin/packets">
                <input type="hidden" name="_modal_id" value="create-packet-modal">
            </form>
            <x-slot:footer>
                <button type="submit">Simpan</button>
            </x-slot:footer>
        </x-modal>
    BLADE);

    expect($html)
        ->toContain('id="create-packet-modal"')
        ->toContain('Tambah Paket Kursus')
        ->toContain('Lengkapi data paket baru')
        ->toContain('open: true')
        ->toContain('Simpan');
});

test('confirm delete modal renders soft-delete confirmation alert with DELETE method spoofing', function () {
    $html = Blade::render('<x-confirm-delete-modal action="/admin/cars/1" item-name="Toyota Avanza (T 1001 AS)" />');

    expect($html)
        ->toContain('role="alertdialog"')
        ->toContain('Konfirmasi Hapus Data')
        ->toContain('arsip sementara')
        ->toContain('name="_method" value="DELETE"')
        ->toContain('Ya, Hapus')
        ->toContain('Batal');
});

test('toast component surfaces session success, session error, and validation error flashes', function () {
    session()->flash('toast_success', 'Data paket berhasil ditambahkan.');
    session()->flash('toast_error', 'Jadwal bentrok dengan instruktur lain.');

    $html = Blade::render('<x-toast />');

    expect($html)
        ->toContain('Data paket berhasil ditambahkan.')
        ->toContain('Jadwal bentrok dengan instruktur lain.')
        ->toContain('x-on:toast.window');

    session()->forget(['toast_success', 'toast_error']);
    $errorBag = new ViewErrorBag;
    $errorBag->put('default', new MessageBag(['username' => ['Username wajib diisi.']]));
    view()->share('errors', $errorBag);

    $validationHtml = Blade::render('<x-toast />');

    expect($validationHtml)
        ->toContain('Validasi Gagal')
        ->toContain('Username wajib diisi.');
});

test('table controls component renders search bar and direct page jump pagination preserving query params', function () {
    $this->get('/admin/students?search=Andi&branch=Wirasaba&page=2');

    $paginator = new LengthAwarePaginator(
        items: collect(range(11, 20)),
        total: 45,
        perPage: 10,
        currentPage: 2,
        options: ['path' => '/admin/students']
    );

    $html = Blade::render(
        '<x-table-controls :paginator="$paginator" search-placeholder="Cari siswa..." />',
        ['paginator' => $paginator]
    );

    expect($html)
        ->toContain('Cari siswa...')
        ->toContain('value="Andi"')
        ->toContain('name="branch" value="Wirasaba"')
        ->toContain('Lompat ke halaman:')
        ->toContain('type="number"')
        ->toContain('max="5"')
        ->toContain('dari 5')
        ->toContain('Menampilkan');
});
