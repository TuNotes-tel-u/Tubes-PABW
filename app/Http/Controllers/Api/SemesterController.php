<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Semester untuk halaman Study List (daftar + tambah)
// Semester bersifat privat: hanya untuk user yang login dan pembuatnya.
class SemesterController extends Controller
{
    // Semua query semester dibatasi ke pemiliknya (route sudah dilindungi auth:sanctum)
    private function semestersQuery()
    {
        return Semester::where('user_id', auth()->id());
    }

    // GET /api/semesters
    public function index(): JsonResponse
    {
        $semesters = $this->semestersQuery()
            // Jumlah mata kuliah hanya milik user ini
            ->withCount(['courses' => fn ($query) => $query->where('user_id', auth()->id())])
            ->orderByDesc('id')
            ->get();

        return response()->json($semesters);
    }

    // POST /api/semesters -> 201
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:50',
                // Nama semester unik per user, bukan global
                Rule::unique('semesters', 'nama')->where('user_id', auth()->id()),
            ],
        ], [
            'nama.unique' => 'Nama semester sudah ada.',
        ]);

        $semester = Semester::create($validated + ['user_id' => auth()->id()]);

        return response()->json($semester, 201);
    }
}
