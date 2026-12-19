<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use Illuminate\Http\Request;

class AdminManagementController extends Controller
{
    // Helper keamanan: mengecek apakah user yang mengakses punya hak Admin (is_admin = true)
    // Jika bukan admin, langsung ditolak dengan status 403 Forbidden
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403, 'Forbidden.');
    }

    // Helper validasi input Badge: dipakai saat admin membuat badge baru maupun mengedit syarat badge
    private function badgeRules(bool $isUpdate = false): array
    {
        $prefix = $isUpdate ? 'sometimes|' : '';

        return [
            'name' => $prefix . 'required|string|max:255',       // Nama badge (cth: Kontributor Aktif)
            'description' => $prefix . 'nullable|string',        // Syarat perolehan badge
            'icon' => $prefix . 'nullable|string|max:255',       // Class ikon FontAwesome (bintang, mahkota, dll)
            'points' => $prefix . 'nullable|integer|min:0',      // Poin penghargaan (opsional)
            'status' => $prefix . 'nullable|in:aktif,arsip',     // Status badge: hanya boleh 'aktif' atau 'arsip'
            'recipients_count' => $prefix . 'nullable|integer|min:0', // Jumlah pengguna penerima badge
        ];
    }

    // [GET /api/badges] -> READ ALL: Mengambil semua daftar badge terbaru (10 data per halaman)
    public function badges(Request $request)
    {
        $this->authorizeAdmin($request);
        return response()->json(['data' => Badge::latest()->paginate(10)]);
    }

    // [GET /api/badges/{id}] -> READ DETAIL: Mengambil 1 data badge spesifik berdasarkan ID
    public function showBadge(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        return response()->json(['data' => Badge::findOrFail($id)]);
    }

    // [POST /api/badges] -> CREATE: Membuat badge baru beserta syarat dan ikonnya ke database
    public function storeBadge(Request $request)
    {
        $this->authorizeAdmin($request);
        $badge = Badge::create($request->validate($this->badgeRules()));

        return response()->json(['message' => 'Badge created.', 'data' => $badge], 201);
    }

    // [PATCH /api/badges/{id}] -> UPDATE: Mengubah syarat perolehan, ikon, atau status (aktif/arsip) badge
    public function updateBadge(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $badge = Badge::findOrFail($id);
        $badge->update($request->validate($this->badgeRules(true)));

        return response()->json(['message' => 'Badge updated.', 'data' => $badge]);
    }

    // [DELETE /api/badges/{id}] -> DELETE: Menghapus badge yang sudah tidak relevan atau expired
    public function destroyBadge(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        Badge::findOrFail($id)->delete();

        return response()->json(['message' => 'Badge deleted.']);
    }
}
