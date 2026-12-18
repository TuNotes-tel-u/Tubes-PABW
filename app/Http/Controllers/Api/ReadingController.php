<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    // Helper validasi input Notes Read: dipakai ulang saat tambah (store) maupun ubah (update) catatan bacaan
    // Jika $isUpdate = true, pakai 'sometimes|' agar user boleh mengupdate sebagian kolom saja (misal ganti statusnya saja)
    private function rules(bool $isUpdate = false): array
    {
        $prefix = $isUpdate ? 'sometimes|' : '';

        return [
            'title' => $prefix . 'required|string|max:255',       // Judul catatan/materi yang mau dibaca
            'author' => $prefix . 'nullable|string|max:255',      // Nama penulis/dosen/sumber materi (opsional)
            'status' => $prefix . 'nullable|in:to_read,reading,completed', // Status papan Kanban: Belum Dibaca, Sedang Dipelajari, atau Selesai
            'progress' => $prefix . 'nullable|integer|min:0|max:100',      // Persentase progres baca (0 - 100%)
            'started_at' => $prefix . 'nullable|date',            // Tanggal mulai membaca (opsional)
            'finished_at' => $prefix . 'nullable|date',           // Tanggal target selesai belajar
        ];
    }

    // [GET /api/readings] -> READ ALL: Mengambil daftar catatan bacaan milik user (bisa difilter per status, 10 data per halaman)
    public function index(Request $request)
    {
        $query = $request->user()->readings()->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json([
            'data' => $query->paginate(10),
        ]);
    }

    // [GET /api/readings/board] -> READ BOARD: Mengelompokkan semua catatan bacaan ke 3 kolom papan Kanban
    // Yaitu: 'to_read' (Belum Dibaca), 'reading' (Sedang Dipelajari), dan 'completed' (Selesai)
    public function board(Request $request)
    {
        $items = $request->user()->readings()->latest()->get();

        return response()->json([
            'data' => [
                'to_read' => $items->where('status', 'to_read')->values(),
                'reading' => $items->where('status', 'reading')->values(),
                'completed' => $items->where('status', 'completed')->values(),
            ],
        ]);
    }

    // [GET /api/readings/{id}] -> READ DETAIL: Mengambil 1 detail catatan bacaan milik user (otomatis 404 jika bukan milik user)
    public function show(Request $request, $id)
    {
        $reading = $request->user()->readings()->findOrFail($id);

        return response()->json(['data' => $reading]);
    }

    // [POST /api/readings] -> CREATE: Menambah catatan bacaan baru ke papan Notes Read milik user yang login
    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['status'] = $data['status'] ?? 'to_read'; // Jika status tidak dipilih, otomatis masuk kolom 'Belum Dibaca'

        $reading = $request->user()->readings()->create($data);

        return response()->json(['message' => 'Reading item created.', 'data' => $reading], 201);
    }

    // [PATCH /api/readings/{id}] -> UPDATE: Memperbarui judul, target tanggal, atau memindahkan status kolom bacaan
    public function update(Request $request, $id)
    {
        $reading = $request->user()->readings()->findOrFail($id);
        $reading->update($request->validate($this->rules(true)));

        return response()->json(['message' => 'Reading item updated.', 'data' => $reading]);
    }

    // [DELETE /api/readings/{id}] -> DELETE: Menghapus catatan bacaan dari papan Notes Read
    public function destroy(Request $request, $id)
    {
        $request->user()->readings()->findOrFail($id)->delete();

        return response()->json(['message' => 'Reading item deleted.']);
    }
}
