<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    // Helper validasi input: dipakai ulang saat tambah (store) dan ubah (update) profil
    // Jika $isUpdate = true, pakai 'sometimes|' agar user boleh mengedit sebagian kolom saja
    private function rules(bool $isUpdate = false): array
    {
        $prefix = $isUpdate ? 'sometimes|' : '';

        return [
            'bio' => $prefix . 'nullable|string',
            'phone' => $prefix . 'nullable|string|max:20',
            'address' => $prefix . 'nullable|string',
            'avatar' => $prefix . 'nullable|string|max:255',
            'birth_date' => $prefix . 'nullable|date',
        ];
    }

    // [GET /api/profiles] -> Mengambil semua data profil milik user yang sedang login
    public function index(Request $request)
    {
        return response()->json([
            'data' => $request->user()->profile()->get(),
        ]);
    }

    // [GET /api/profiles/{id}] -> Mengambil 1 detail profil berdasarkan ID (otomatis 404 jika bukan milik user)
    public function show(Request $request, $id)
    {
        $profile = $request->user()->profile()->findOrFail($id);

        return response()->json(['data' => $profile]);
    }

    // [POST /api/profiles] -> Menyimpan data profil baru yang terhubung langsung ke user yang login
    public function store(Request $request)
    {
        $profile = $request->user()->profile()->create(
            $request->validate($this->rules())
        );

        // Mengembalikan status 201 (Created) beserta data profil yang baru dibuat
        return response()->json(['message' => 'Profile created.', 'data' => $profile], 201);
    }

    // [PATCH /api/profiles/{id}] -> Memperbarui data profil lama milik user yang sedang login
    public function update(Request $request, $id)
    {
        $profile = $request->user()->profile()->findOrFail($id);
        $profile->update($request->validate($this->rules(true)));

        return response()->json(['message' => 'Profile updated.', 'data' => $profile]);
    }

    // [DELETE /api/profiles/{id}] -> Menghapus data profil milik user berdasarkan ID
    public function destroy(Request $request, $id)
    {
        $request->user()->profile()->findOrFail($id)->delete();

        return response()->json(['message' => 'Profile deleted.']);
    }
}
