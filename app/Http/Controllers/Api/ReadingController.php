<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reading;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    // Kelompok status yang dipakai papan Notes Read
    private const STATUS_GROUPS = [
        'unread' => ['unread', 'belum dibaca', 'not started', 'todo'],
        'learning' => ['in progress', 'sedang dipelajari', 'learning', 'reading'],
        'done' => ['completed', 'selesai', 'done'],
    ];

    // Semua query reading dibatasi ke pemiliknya (route sudah dilindungi auth:sanctum)
    private function readingsQuery()
    {
        return Reading::where('user_id', auth()->id());
    }

    // Menampilkan semua data reading
    public function index()
    {
        $readings = $this->readingsQuery()->latest()->paginate(10);

        return response()->json($readings, 200);
    }

    // Data papan Notes Read: pengelompokan kolom, statistik, dan rekomendasi
    public function board()
    {
        $readings = $this->readingsQuery()->latest()->get();

        $groups = [
            'unread' => $readings->filter(fn (Reading $reading) => $this->inGroup($reading, 'unread'))->values(),
            'learning' => $readings->filter(fn (Reading $reading) => $this->inGroup($reading, 'learning'))->values(),
            'done' => $readings->filter(fn (Reading $reading) => $this->inGroup($reading, 'done'))->values(),
        ];

        $weeklyTarget = $readings->filter(function (Reading $reading) {
            if (!$reading->target_date) {
                return false;
            }

            return Carbon::parse($reading->target_date)->betweenIncluded(
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek()
            );
        })->count();

        $recommendation = $groups['learning']->first() ?? $groups['unread']->first();
        $recommendationGroup = $groups['learning']->contains($recommendation) ? 'learning' : 'unread';

        return response()->json([
            'status' => 'success',
            'message' => 'Papan Notes Read berhasil diambil',
            'data' => [
                'groups' => [
                    'unread' => $groups['unread']->map(fn (Reading $reading) => $this->boardItem($reading, 'unread'))->all(),
                    'learning' => $groups['learning']->map(fn (Reading $reading) => $this->boardItem($reading, 'learning'))->all(),
                    'done' => $groups['done']->map(fn (Reading $reading) => $this->boardItem($reading, 'done'))->all(),
                ],
                'stats' => [
                    'total' => $readings->count(),
                    'completed' => $groups['done']->count(),
                    'weekly_target' => $weeklyTarget,
                ],
                'recommendation' => $recommendation
                    ? $this->boardItem($recommendation, $recommendationGroup)
                    : null,
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }

    // Menampilkan satu data reading
    public function show($id)
    {
        $reading = $this->readingsQuery()->find($id);

        if (!$reading) {
            return response()->json([
                'message' => 'Reading tidak ditemukan'
            ], 404);
        }

        return response()->json($reading, 200);
    }

    // Menambahkan data reading
    public function store(Request $request)
    {
        $validated = $request->validate([
            'note_title' => 'required|string|max:255',
            'status' => 'required|string',
            // Progress tidak wajib dikirim: nilainya dihitung otomatis dari status.
            'progress' => 'sometimes|integer|min:0|max:100',
            'target_date' => 'required|date',
        ]);

        $reading = Reading::create($validated + ['user_id' => auth()->id()]);

        return response()->json([
            'message' => 'Reading berhasil ditambahkan',
            'data' => $reading
        ], 201);
    }

    // Mengubah data reading
    public function update(Request $request, $id)
    {
        $reading = $this->readingsQuery()->find($id);

        if (!$reading) {
            return response()->json([
                'message' => 'Reading tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'note_title' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|string',
            // Progress tidak wajib dikirim: nilainya dihitung otomatis dari status.
            'progress' => 'sometimes|integer|min:0|max:100',
            'target_date' => 'sometimes|required|date',
        ]);

        $reading->update($validated);

        return response()->json([
            'message' => 'Reading berhasil diperbarui',
            'data' => $reading
        ], 200);
    }

    // Menghapus data reading
    public function destroy($id)
    {
        $reading = $this->readingsQuery()->find($id);

        if (!$reading) {
            return response()->json([
                'message' => 'Reading tidak ditemukan'
            ], 404);
        }

        $reading->delete();

        return response()->json([
            'message' => 'Reading berhasil dihapus'
        ], 200);
    }

    // Menentukan apakah sebuah reading masuk ke salah satu kolom papan
    private function inGroup(Reading $reading, string $group): bool
    {
        if ($group === 'done' && (int) $reading->progress >= 100) {
            return true;
        }

        $status = strtolower(trim((string) $reading->status));

        return in_array($status, self::STATUS_GROUPS[$group], true);
    }

    // Bentuk data satu kartu untuk papan Notes Read
    private function boardItem(Reading $reading, string $group): array
    {
        return [
            'id' => $reading->id,
            'note_title' => $reading->note_title,
            'status' => $reading->status,
            'progress' => (int) $reading->progress,
            'target_date' => $reading->target_date
                ? Carbon::parse($reading->target_date)->format('Y-m-d')
                : null,
            'updated_at' => $reading->updated_at?->format('Y-m-d'),
            'group' => $group,
        ];
    }
}
