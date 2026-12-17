<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

// Detail Study List: catatan (note) dan tugas (homework) di dalam satu mata kuliah
// Endpoint: /api/study-list/{course}/entries
class CourseEntryController extends Controller
{
    // Mata kuliah harus milik user yang login. Punya user lain -> 404
    private function course($courseId): Course
    {
        return Course::where('user_id', auth()->id())->findOrFail($courseId);
    }

    private function entry(Course $course, $entryId): CourseEntry
    {
        return $course->entries()->findOrFail($entryId);
    }

    // GET /api/study-list/{course}/entries?type=note|homework
    public function index(Request $request, $courseId): JsonResponse
    {
        $course = $this->course($courseId);

        $request->validate([
            'type' => ['nullable', Rule::in(CourseEntry::TYPES)],
        ]);

        $entries = $course->entries()
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))
            // homework: yang belum selesai dan deadline terdekat di atas
            ->when($request->type === 'homework',
                fn ($query) => $query->orderBy('is_done')->orderBy('entry_date'),
                fn ($query) => $query->orderByDesc('entry_date'))
            ->orderByDesc('id')
            ->get();

        return response()->json($entries);
    }

    // POST /api/study-list/{course}/entries -> 201 + header Location
    public function store(Request $request, $courseId): JsonResponse
    {
        $course = $this->course($courseId);

        $validated = $request->validate($this->rules(), $this->messages());

        $entry = $course->entries()->create($validated + ['user_id' => auth()->id()]);

        return response()->json($entry, 201)
            ->header('Location', route('study-list.entries.show', [$course, $entry]));
    }

    // GET /api/study-list/{course}/entries/{entry}
    public function show($courseId, $entryId): JsonResponse
    {
        return response()->json($this->entry($this->course($courseId), $entryId));
    }

    // PUT/PATCH /api/study-list/{course}/entries/{entry} (boleh kirim sebagian field)
    public function update(Request $request, $courseId, $entryId): JsonResponse
    {
        $entry = $this->entry($this->course($courseId), $entryId);

        $validated = $request->validate($this->rules(true), $this->messages());

        $entry->update($validated);

        return response()->json($entry);
    }

    // DELETE /api/study-list/{course}/entries/{entry} -> 204 No Content
    public function destroy($courseId, $entryId): Response
    {
        $this->entry($this->course($courseId), $entryId)->delete();

        return response()->noContent();
    }

    private function rules(bool $update = false): array
    {
        $wajib = $update ? 'sometimes' : 'required';

        return [
            'type' => [$wajib, Rule::in(CourseEntry::TYPES)],
            'title' => [$wajib, 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:5000'],
            'entry_date' => [$wajib, 'date'],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'type.in' => 'Jenis harus note atau homework.',
            'title.required' => 'Judul wajib diisi.',
            'entry_date.required' => 'Tanggal wajib diisi.',
            'entry_date.date' => 'Format tanggal tidak valid.',
        ];
    }
}
