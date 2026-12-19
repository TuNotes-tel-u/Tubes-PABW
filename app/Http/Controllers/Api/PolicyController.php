<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Policy;
use App\Models\PolicyRead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PolicyController extends Controller
{
    /**
     * GET /api/Panduan & Kebijakan
     * GET /api/panduan-kebijakan
     *
     * Query string:
     * - ?category= memfilter kategori (exact match)
     * - ?search= mencari judul dokumen (LIKE)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Policy::query();

        if ($request->filled('category')) {
            $query->where('category', trim((string) $request->query('category')));
        }

        if ($request->filled('status')) {
            $query->where('status', trim((string) $request->query('status')));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where('title', 'LIKE', '%' . $search . '%');
        }

        $policies = $query
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar panduan dan kebijakan berhasil diambil',
            'data' => $policies,
            'meta' => [
                'total' => $policies->count(),
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * POST /api/Panduan & Kebijakan
     * POST /api/panduan-kebijakan
     *
     * Body JSON dokumen baru. Validasi gagal -> 422 dengan errors per field.
     * Berhasil -> 201 {"data": {...}} + header Location ke route show.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());

        $payload = $validated;
        $payload['title'] = trim($payload['title']);
        $payload['category'] = trim($payload['category']);
        $payload['version'] = $payload['version'] ?? 'v1.0';
        $payload['status'] = $payload['status'] ?? 'draft';
        $payload['reads_count'] = $payload['reads_count'] ?? 0;
        $payload['show_on_first_use'] = $payload['show_on_first_use'] ?? false;

        // Slug kosong dibiarkan agar model Policy membuat slug unik otomatis dari title.
        if (array_key_exists('slug', $payload) && blank($payload['slug'])) {
            unset($payload['slug']);
        }

        if ($payload['status'] === 'active' && empty($payload['published_at'])) {
            $payload['published_at'] = now();
        }

        if ($request->user() && ! array_key_exists('created_by', $payload)) {
            $payload['created_by'] = $request->user()->id;
        }

        // Mass assignment aman: hanya kolom di $fillable yang dipakai Policy::create().
        $policy = Policy::create($payload);

        return response()->json([
            'data' => $policy->fresh(),
        ], 201, [], JSON_UNESCAPED_SLASHES)
            ->header('Location', route('Panduan & Kebijakan.show', ['policy' => $policy->id]));
    }

    /**
     * GET /api/Panduan & Kebijakan/{id}
     * GET /api/panduan-kebijakan/{id}
     *
     * Route model binding: Policy tidak ditemukan otomatis menjadi 404 JSON.
     */
    public function show(Policy $policy): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Detail panduan dan kebijakan berhasil diambil',
            'data' => $policy,
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * PUT/PATCH /api/Panduan & Kebijakan/{id}
     * PUT/PATCH /api/panduan-kebijakan/{id}
     *
     * Semua field opsional (sometimes) agar PATCH parsial tidak mengosongkan
     * field lain. Berhasil -> 200 {"data": {...}} berisi data terbaru.
     */
    public function update(Request $request, Policy $policy): JsonResponse
    {
        $validated = $request->validate($this->rules($policy), $this->messages());

        if (array_key_exists('title', $validated)) {
            $validated['title'] = trim($validated['title']);
        }

        if (array_key_exists('category', $validated)) {
            $validated['category'] = trim($validated['category']);
        }

        $nextStatus = $validated['status'] ?? $policy->status;

        if ($nextStatus === 'active'
            && empty($policy->published_at)
            && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        $policy->update($validated);

        return response()->json([
            'data' => $policy->fresh(),
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * DELETE /api/Panduan & Kebijakan/{id}
     * DELETE /api/panduan-kebijakan/{id}
     *
     * Berhasil -> 204 tanpa body; ID tidak ada -> 404 JSON via route model binding.
     */
    public function destroy(Policy $policy): Response
    {
        $policy->delete();

        return response()->noContent();
    }

    /**
     * POST /api/Panduan & Kebijakan/{policy}/read
     * POST /api/panduan-kebijakan/{policy}/read
     *
     * Dipanggil halaman pengguna saat membuka dokumen aktif. Menambah
     * reads_count agar statistik "pengguna membaca" di halaman admin naik.
     */
    public function markRead(Request $request, Policy $policy): JsonResponse
    {
        if ($policy->status !== 'active') {
            return response()->json([
                'status' => 'error',
                'message' => 'Panduan & Kebijakan tidak ditemukan.',
            ], 404, [], JSON_UNESCAPED_SLASHES);
        }

        $policy->increment('reads_count');

        // Tandai sudah dibaca oleh user yang sedang login (sekali per dokumen).
        $user = $request->user();
        if ($user) {
            PolicyRead::query()->firstOrCreate(
                ['policy_id' => $policy->id, 'user_id' => $user->id],
                ['read_at' => now()],
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Jumlah pembaca diperbarui',
            'data' => $policy->fresh(),
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /api/panduan-pengguna
     *
     * Daftar Panduan & Kebijakan aktif untuk user login beserta status baca.
     * meta.show_intro true hanya untuk user baru yang belum pernah melihat
     * pop-up dan masih punya dokumen first-use yang belum dibaca.
     */
    public function userPolicies(Request $request): JsonResponse
    {
        $user = $request->user();

        $readIds = PolicyRead::query()
            ->where('user_id', $user->id)
            ->pluck('policy_id')
            ->all();

        $policies = Policy::query()
            ->active()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Policy $policy) use ($readIds) {
                $data = $policy->toArray();
                $data['is_read'] = in_array($policy->id, $readIds, true);

                return $data;
            });

        $hasUnreadFirstUse = $policies->contains(function (array $policy) {
            return ! empty($policy['show_on_first_use']) && empty($policy['is_read']);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar panduan untuk pengguna berhasil diambil',
            'data' => $policies,
            'meta' => [
                'show_intro' => $user->guide_intro_seen_at === null && $hasUnreadFirstUse,
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * POST /api/panduan-intro-dilihat
     *
     * Menandai user sudah pernah melihat pop-up Panduan & Kebijakan pertama.
     */
    public function markIntroSeen(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user && $user->guide_intro_seen_at === null) {
            $user->forceFill(['guide_intro_seen_at' => now()])->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Status pop-up panduan disimpan',
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * GET /api/panduan-belum-dibaca
     *
     * Jumlah Panduan & Kebijakan aktif yang belum dibaca oleh user login.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $readPolicyIds = PolicyRead::query()
            ->where('user_id', $request->user()->id)
            ->pluck('policy_id');

        $count = Policy::query()
            ->active()
            ->whereNotIn('id', $readPolicyIds)
            ->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'count' => $count,
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    private function rules(?Policy $policy = null): array
    {
        $creating = $policy === null;

        return [
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:200'],
            'slug' => [
                'sometimes',
                $creating ? 'nullable' : 'required',
                'string',
                'max:220',
                Rule::unique('policies', 'slug')->ignore($policy?->id),
            ],
            'category' => [$creating ? 'required' : 'sometimes', 'string', 'max:60'],
            'version' => ['sometimes', 'required', 'string', 'max:20'],
            'description' => ['sometimes', 'nullable', 'string'],
            'content' => [$creating ? 'required' : 'sometimes', 'string'],
            'status' => ['sometimes', 'required', Rule::in(Policy::STATUSES)],
            'reads_count' => ['sometimes', 'integer', 'min:0'],
            'show_on_first_use' => ['sometimes', 'boolean'],
            'created_by' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'published_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'title.string' => 'Judul dokumen harus berupa teks.',
            'title.max' => 'Judul dokumen maksimal 200 karakter.',
            'slug.string' => 'Slug harus berupa teks.',
            'slug.max' => 'Slug maksimal 220 karakter.',
            'slug.unique' => 'Slug sudah digunakan dokumen lain.',
            'category.required' => 'Kategori wajib diisi.',
            'category.string' => 'Kategori harus berupa teks.',
            'category.max' => 'Kategori maksimal 60 karakter.',
            'version.required' => 'Versi wajib diisi.',
            'version.string' => 'Versi harus berupa teks.',
            'version.max' => 'Versi maksimal 20 karakter.',
            'description.string' => 'Deskripsi harus berupa teks.',
            'content.required' => 'Isi dokumen wajib diisi.',
            'content.string' => 'Isi dokumen harus berupa teks.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status harus salah satu dari: draft, active, archived.',
            'reads_count.integer' => 'Jumlah pembaca harus berupa bilangan bulat.',
            'reads_count.min' => 'Jumlah pembaca tidak boleh negatif.',
            'show_on_first_use.boolean' => 'Show on first use harus bernilai true atau false.',
            'created_by.integer' => 'created_by harus berupa bilangan bulat.',
            'created_by.min' => 'created_by minimal 1.',
            'published_at.date' => 'Tanggal publikasi tidak valid.',
        ];
    }
}
