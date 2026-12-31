<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTenantRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function edit(Request $request): View
    {
        $tenant = $request->user()->tenant()->withCount('users')->firstOrFail();

        return view('admin.tenant.edit', compact('tenant'));
    }

    public function update(UpdateTenantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tenant = $request->user()->tenant;

        $tenant->update([
            'nama' => trim($data['nama']),
            'fakultas_institusi' => isset($data['fakultas_institusi']) && trim($data['fakultas_institusi']) !== ''
                ? trim($data['fakultas_institusi'])
                : null,
        ]);

        return redirect()
            ->route('admin.tenant.edit')
            ->with('success', 'Profil institusi / program studi berhasil diperbarui.');
    }
}
