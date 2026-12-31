<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterTenantRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TenantRegistrationController extends Controller
{
    public function create(AuthController $authController): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($authController->dashboardUrlFor(Auth::user()));
        }

        return view('auth.register-tenant');
    }

    public function store(RegisterTenantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $code = strtoupper(trim($data['kode']));
        $baseSlug = Str::slug($code);
        $slug = $baseSlug;
        $counter = 1;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        $admin = DB::transaction(function () use ($data, $code, $slug): User {
            $tenant = Tenant::create([
                'kode' => $code,
                'nama' => trim($data['nama_tenant']),
                'slug' => $slug,
                'fakultas_institusi' => isset($data['fakultas_institusi']) && trim($data['fakultas_institusi']) !== ''
                    ? trim($data['fakultas_institusi'])
                    : null,
                'is_active' => true,
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'nama' => trim($data['admin_nama']),
                'nim_nip' => trim($data['admin_nim_nip']),
                'email' => strtolower(trim($data['admin_email'])),
                'no_wa' => isset($data['admin_no_wa']) && trim($data['admin_no_wa']) !== ''
                    ? trim($data['admin_no_wa'])
                    : null,
                'password_hash' => Hash::make($data['password']),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Institusi berhasil didaftarkan! Ruang kerja TemuDosen Anda siap digunakan.');
    }
}
