<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

// Admin: Manajemen Notifikasi
// Endpoint: /api/admin/notifications (auth:sanctum + admin)
class NotificationController extends Controller
{
    // GET /api/admin/notifications?status=terjadwal|terkirim&q=pemeliharaan
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['terjadwal', 'terkirim'])],
        ]);

        $notifications = SystemNotification::query()
            ->when($request->status === 'terjadwal', fn ($q) => $q->scheduled())
            ->when($request->status === 'terkirim', fn ($q) => $q->sent())
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = addcslashes($request->q, '%_\\');
                $q->where(fn ($w) => $w->where('title', 'LIKE', "%{$kata}%")
                    ->orWhere('message', 'LIKE', "%{$kata}%"));
            })
            ->orderByDesc('scheduled_at')
            ->get();

        // Angka untuk kartu ringkasan di atas tabel
        $sentThisMonth = SystemNotification::sent()
            ->where('scheduled_at', '>=', now()->startOfMonth())
            ->get();

        return response()->json([
            'data' => $notifications,
            'stats' => [
                'total' => SystemNotification::count(),
                'sent_this_month' => $sentThisMonth->count(),
                'sent_this_month_recipients' => $sentThisMonth->sum('recipients_count'),
                'scheduled' => SystemNotification::scheduled()->count(),
                'total_users' => SystemNotification::recipientsQuery('all')->count(),
            ],
        ]);
    }

    // POST /api/admin/notifications -> 201 + header Location
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules(), $this->messages());

        $notification = SystemNotification::create($validated + ['created_by' => auth()->id()]);

        return response()->json($notification, 201)
            ->header('Location', route('admin.notifications.show', $notification));
    }

    // GET /api/admin/notifications/{notification}
    public function show($id): JsonResponse
    {
        return response()->json(SystemNotification::findOrFail($id));
    }

    // PUT/PATCH /api/admin/notifications/{notification}
    public function update(Request $request, $id): JsonResponse
    {
        $notification = SystemNotification::findOrFail($id);

        // Sesuai SRS: notifikasi yang sudah terkirim tidak dapat diubah
        if ($notification->status === 'terkirim') {
            return response()->json([
                'message' => 'Notifikasi yang sudah terkirim tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate($this->rules(true), $this->messages());

        $notification->update($validated);

        return response()->json($notification);
    }

    // DELETE /api/admin/notifications/{notification} -> 204 No Content
    public function destroy($id): Response
    {
        SystemNotification::findOrFail($id)->delete();

        return response()->noContent();
    }

    private function rules(bool $update = false): array
    {
        $wajib = $update ? 'sometimes' : 'required';

        return [
            'title' => [$wajib, 'string', 'max:150'],
            'message' => [$wajib, 'string', 'max:1000'],
            'type' => [$wajib, Rule::in(SystemNotification::TYPES)],
            'target' => [$wajib, Rule::in(array_keys(SystemNotification::TARGETS))],
            // Jadwal kirim tidak boleh di masa lalu
            'scheduled_at' => [$wajib, 'date', 'after_or_equal:now'],
        ];
    }

    private function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'message.required' => 'Isi pesan wajib diisi.',
            'type.in' => 'Tipe notifikasi tidak dikenal.',
            'target.in' => 'Penerima tidak dikenal.',
            'scheduled_at.required' => 'Jadwal kirim wajib diisi.',
            'scheduled_at.after_or_equal' => 'Jadwal kirim tidak boleh di masa lalu.',
        ];
    }
}
