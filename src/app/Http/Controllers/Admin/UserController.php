<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = (string) $request->query('role', '');
        $search = trim((string) $request->query('q', ''));

        $users = User::with('lecturerProfile')
            ->where('tenant_id', $request->user()->tenant_id)
            ->when(in_array($role, [User::ROLE_ADMIN, User::ROLE_LECTURER, User::ROLE_STUDENT], true), fn ($q) => $q->where('role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($sub) => $sub
                    ->where('nama', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('nim_nip', 'like', $like));
            })
            ->orderBy('role')
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['target' => new User(['is_active' => true, 'role' => User::ROLE_STUDENT])]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'tenant_id' => $request->user()->tenant_id,
            'nama' => trim($data['nama']),
            'nim_nip' => trim($data['nim_nip']),
            'email' => strtolower(trim($data['email'])),
            'no_wa' => isset($data['no_wa']) && trim($data['no_wa']) !== '' ? trim($data['no_wa']) : null,
            'role' => $data['role'],
            'password_hash' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($user->isLecturer()) {
            $user->lecturerProfile()->create([
                'nidn' => isset($data['nidn']) && trim($data['nidn']) !== '' ? trim($data['nidn']) : null,
                'bidang_keahlian' => isset($data['bidang_keahlian']) && trim($data['bidang_keahlian']) !== '' ? trim($data['bidang_keahlian']) : null,
                'ruang_kerja' => isset($data['ruang_kerja']) && trim($data['ruang_kerja']) !== '' ? trim($data['ruang_kerja']) : null,
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureSameTenant($request->user(), $user);
        $user->load('lecturerProfile');

        return view('admin.users.form', ['target' => $user]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureSameTenant($request->user(), $user);
        $data = $request->validated();

        $payload = [
            'nama' => trim($data['nama']),
            'nim_nip' => trim($data['nim_nip']),
            'email' => strtolower(trim($data['email'])),
            'no_wa' => isset($data['no_wa']) && trim($data['no_wa']) !== '' ? trim($data['no_wa']) : null,
            'role' => $data['role'],
            'is_active' => $user->id === $request->user()->id ? true : $request->boolean('is_active', false),
        ];

        if (! empty($data['password'])) {
            $payload['password_hash'] = Hash::make($data['password']);
        }

        $user->update($payload);

        if ($user->isLecturer()) {
            $user->lecturerProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nidn' => isset($data['nidn']) && trim($data['nidn']) !== '' ? trim($data['nidn']) : null,
                    'bidang_keahlian' => isset($data['bidang_keahlian']) && trim($data['bidang_keahlian']) !== '' ? trim($data['bidang_keahlian']) : null,
                    'ruang_kerja' => isset($data['ruang_kerja']) && trim($data['ruang_kerja']) !== '' ? trim($data['ruang_kerja']) : null,
                ],
            );
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureSameTenant($request->user(), $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->nama} berhasil {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureSameTenant($request->user(), $user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $hasHistory = $user->schedules()->exists()
            || $user->appointments()->exists()
            || $user->changedAppointmentLogs()->exists();

        if ($hasHistory) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat data. Nonaktifkan akun sebagai gantinya.');
        }

        try {
            if ($user->lecturerProfile()->exists()) {
                $user->lecturerProfile()->delete();
            }
            $user->delete();
        } catch (QueryException) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena masih terhubung dengan data lain. Nonaktifkan akun sebagai gantinya.');
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    private function ensureSameTenant(User $actor, User $target): void
    {
        abort_unless(
            $actor->belongsToSameTenant($target),
            403,
            'Anda tidak memiliki akses ke pengguna dari program studi lain.',
        );
    }
}
