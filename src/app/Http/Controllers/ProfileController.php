<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['lecturerProfile', 'tenant']);

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update([
            'nama' => trim($data['nama']),
            'email' => strtolower(trim($data['email'])),
            'no_wa' => isset($data['no_wa']) && trim($data['no_wa']) !== '' ? trim($data['no_wa']) : null,
        ]);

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
            ->route('profile.edit')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password_hash' => Hash::make($request->validated('password')),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
