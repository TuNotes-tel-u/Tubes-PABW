<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Note;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotePageController extends Controller
{
    /**
     * Halaman Upload Notes.
     */
    public function create(): View
    {
        return view('notes.upload', [
            'categories' => $this->categoriesFor(Auth::id()),
        ]);
    }

    /**
     * Halaman Update Notes.
     */
    public function edit(Note $note): View
    {
        abort_unless($note->user_id === Auth::id(), 403);

        return view('notes.edit', [
            'note' => $note,
            'categories' => $this->categoriesFor(Auth::id()),
        ]);
    }

    /**
     * Gabungan kategori default + kategori buatan user + kategori pada notes.
     *
     * @return array<int, string>
     */
    private function categoriesFor(int $userId): array
    {
        return collect(Note::DEFAULT_CATEGORIES)
            ->merge(Category::where('user_id', $userId)->pluck('name'))
            ->merge(
                Note::where('user_id', $userId)
                    ->whereNotNull('category')
                    ->distinct()
                    ->pluck('category')
            )
            ->unique()
            ->values()
            ->all();
    }
}
