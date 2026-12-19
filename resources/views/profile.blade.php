@extends('layouts.user')

@section('title', 'Profil Saya')
@section('subtitle', 'Kelola informasi bio, kontak, dan alamat akun TuNotes kamu.')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Hero Card Akun -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-2xl font-bold shadow-sm shrink-0">
                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ Auth::user()->name ?? 'Pengguna TuNotes' }}</h2>
                <p class="text-sm text-slate-500">{{ Auth::user()->email ?? 'mahasiswa@tunotes.id' }}</p>
                <span class="inline-flex items-center gap-1.5 mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-600 border border-blue-100">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                    Akun Aktif
                </span>
            </div>
        </div>
        <button type="button" id="toggleProfileForm" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition shrink-0">
            <i class="ai-plus"></i>
            <span>Tambah Data Profil</span>
        </button>
    </div>

    <!-- Form Tambah / Edit Profile -->
    <div id="profileFormBox" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <h3 id="profileFormTitle" class="text-sm font-bold text-slate-900">Form Tambah Profil</h3>
            <button type="button" id="cancelEditProfile" class="hidden text-xs font-semibold text-slate-400 hover:text-slate-600">
                Batal Edit
            </button>
        </div>

        <form id="profileForm" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="hidden" id="profileId">

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Bio</label>
                <input id="profileBio" placeholder="Contoh: Mahasiswa D3 Sistem Informasi" required
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nomor HP</label>
                <input id="profilePhone" placeholder="08xxxxxxxxxx"
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Alamat</label>
                <input id="profileAddress" placeholder="Kota / Domisili"
                    class="w-full border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-blue-500">
            </div>

            <div class="md:col-span-3 flex justify-end">
                <button type="submit" id="saveProfileBtn"
                    class="px-6 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition">
                    Simpan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Daftar Profil Tersimpan -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-700">Data Profil Tersimpan</h3>
            <span id="profileCount" class="text-xs text-slate-400 font-medium">0 data</span>
        </div>
        <div id="profileList" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
    </div>
</div>
@endsection
