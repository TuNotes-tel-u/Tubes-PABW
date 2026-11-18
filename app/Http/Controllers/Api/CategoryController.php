<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * GET /api/categories
     * Kategori milik user yang sedang login, lengkap dengan jumlah catatan.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $this->syncFromNotes($userId);

        $counts = Note::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('category')
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = Category::query()
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Category $category) use ($counts) {
                $data = $category->toArray();
                $data['notes_count'] = (int) ($counts[$category->name] ?? 0);

                return $data;
            });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar kategori berhasil diambil',
            'data' => $categories,
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * POST /api/categories
     * Mendukung multipart/form-data karena menyertakan gambar.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('categories', 'name')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'created_at' => ['nullable', 'date'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 50 karakter.',
            'name.unique' => 'Kategori dengan nama tersebut sudah ada.',
            'image.image' => 'File kategori harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $category = Category::create([
            'user_id' => $userId,
            'name' => trim($validated['name']),
            'image' => $this->storeImage($request),
        ]);

        if (! empty($validated['created_at'])) {
            $category->created_at = Carbon::parse($validated['created_at']);
            $category->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori berhasil ditambahkan',
            'data' => $category->fresh(),
        ], 201, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * PUT/PATCH /api/categories/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $userId = $request->user()->id;
        $category = $this->findOwned($userId, $id);

        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('categories', 'name')
                    ->where(fn ($q) => $q->where('user_id', $userId))
                    ->ignore($category->id),
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'created_at' => ['nullable', 'date'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Kategori dengan nama tersebut sudah ada.',
            'image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $oldName = $category->name;
        $newName = trim($validated['name']);

        $payload = ['name' => $newName];

        $image = $this->storeImage($request);

        if ($image) {
            $this->deleteImage($category->image);
            $payload['image'] = $image;
        }

        $category->update($payload);

        // Catatan tetap terhubung karena kategori disimpan sebagai nama.
        if ($oldName !== $newName) {
            Note::query()
                ->where('user_id', $userId)
                ->where('category', $oldName)
                ->update(['category' => $newName]);
        }

        if (! empty($validated['created_at'])) {
            $category->created_at = Carbon::parse($validated['created_at']);
            $category->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori berhasil diperbarui',
            'data' => $category->fresh(),
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    /**
     * DELETE /api/categories/{id}
     *
     * Catatan pada kategori ini dipindahkan ke "Lainnya" agar tidak hilang.
     */
    public function destroy(Request $request, int $id): Response
    {
        $userId = $request->user()->id;
        $category = $this->findOwned($userId, $id);

        $fallback = Category::firstOrCreate([
            'user_id' => $userId,
            'name' => 'Lainnya',
        ]);

        if ($fallback->id !== $category->id) {
            Note::query()
                ->where('user_id', $userId)
                ->where('category', $category->name)
                ->update(['category' => 'Lainnya']);
        }

        $this->deleteImage($category->image);
        $category->delete();

        return response()->noContent();
    }

    /**
     * Pastikan setiap kategori yang dipakai catatan punya baris kategori,
     * termasuk catatan lama sebelum fitur kategori tersedia.
     */
    private function syncFromNotes(int $userId): void
    {
        Note::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->each(function (string $name) use ($userId) {
                Category::firstOrCreate([
                    'user_id' => $userId,
                    'name' => $name,
                ]);
            });
    }

    private function findOwned(int $userId, int $id): Category
    {
        return Category::query()
            ->where('user_id', $userId)
            ->findOrFail($id);
    }

    /**
     * Simpan gambar ke public/uploads/categories dan kembalikan path relatif.
     */
    private function storeImage(Request $request): ?string
    {
        $file = $request->file('image');

        if (! $file) {
            return null;
        }

        $directory = public_path('uploads/categories');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $name = Str::uuid() . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($directory, $name);

        return 'uploads/categories/' . $name;
    }

    private function deleteImage(?string $path): void
    {
        if (! $path) {
            return;
        }

        $fullPath = public_path($path);

        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
