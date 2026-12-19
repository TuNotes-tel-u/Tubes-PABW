<?php

namespace App\Http\Controllers;

use App\Models\Policy;
use Illuminate\View\View;

class PolicyPageController extends Controller
{
    /**
     * Halaman pengguna: menampilkan Panduan & Kebijakan yang berstatus aktif.
     * Dokumen draft/archived buatan admin tidak ditampilkan di sini.
     */
    public function index(): View
    {
        $policies = Policy::query()
            ->active()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('policies.index', [
            'policies' => $policies,
        ]);
    }
}
