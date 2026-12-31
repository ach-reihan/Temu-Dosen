<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->dashboardUrlFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $identifier = trim((string) $request->validated('identifier'));
        $password = (string) $request->validated('password');

        $user = User::with('tenant')
            ->where('email', $identifier)
            ->orWhere('nim_nip', $identifier)
            ->first();

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            return back()
                ->withErrors(['identifier' => 'Email/NIM/NIP atau kata sandi tidak sesuai.'])
                ->onlyInput('identifier');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['identifier' => 'Akun Anda tidak aktif. Hubungi administrator.'])
                ->onlyInput('identifier');
        }

        if (! $user->tenant || ! $user->tenant->is_active) {
            return back()
                ->withErrors(['identifier' => 'Program studi / institusi Anda sedang nonaktif. Hubungi administrator.'])
                ->onlyInput('identifier');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended($this->dashboardUrlFor($user))
            ->with('success', 'Berhasil masuk. Selamat datang, '.$user->nama.'!');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->dashboardUrlFor(Auth::user()));
        }

        $tenants = Tenant::active()->orderBy('nama')->get();

        return view('auth.register', compact('tenants'));
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'tenant_id' => (int) $data['tenant_id'],
            'nama' => trim($data['nama']),
            'nim_nip' => trim($data['nim_nip']),
            'email' => strtolower(trim($data['email'])),
            'no_wa' => isset($data['no_wa']) && trim($data['no_wa']) !== '' ? trim($data['no_wa']) : null,
            'password_hash' => Hash::make($data['password']),
            'role' => User::ROLE_STUDENT,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Pendaftaran berhasil. Selamat datang di TemuDosen!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar.');
    }

    public function dashboardUrlFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_LECTURER => route('lecturer.dashboard'),
            default => route('student.dashboard'),
        };
    }
}
