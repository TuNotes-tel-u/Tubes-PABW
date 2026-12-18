@extends('layouts.app')

@section('title', 'Badge & Reward Pengguna')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase mb-1">Pusat Kendali TuNotes</p>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Badge & Reward Pengguna</h1>
            <p class="text-sm text-slate-500 mt-1">Berikan penghargaan yang bermakna untuk kontribusi dan kebiasaan belajar.</p>
        </div>
        <button id="openBadgeForm" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-blue-600 text-white text-sm font-semibold shadow-sm hover:bg-blue-700 transition">
            <span>+ Buat badge</span>
        </button>
    </div>

    <!-- 4 Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-100 text-amber-500 flex items-center justify-center shrink-0">
                <i class="fa-regular fa-gem text-lg"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Badge tersedia</p>
                <p id="metricBadges" class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">0</p>
                <p class="text-[11px] font-semibold text-emerald-600 mt-0.5">Aktif untuk komunitas</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-award text-lg"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Penerima badge</p>
                <p class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">1.284</p>
                <p class="text-[11px] font-semibold text-emerald-600 mt-0.5">Pengguna unik</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-purple-50 border border-purple-100 text-purple-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-star text-lg"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Badge diberikan</p>
                <p class="text-2xl font-extrabold text-slate-900 leading-tight mt-0.5">3.620</p>
                <p class="text-[11px] font-semibold text-emerald-600 mt-0.5">Sepanjang waktu</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex items-center gap-4">
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fa-regular fa-clock text-lg"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-slate-500">Paling populer</p>
                <p id="metricPopular" class="text-base font-extrabold text-slate-900 leading-tight mt-0.5">Pembelajar Konsisten</p>
                <p class="text-[11px] font-semibold text-emerald-600 mt-0.5">418 penerima</p>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 px-5 py-3 shadow-xs flex items-center gap-2">
        <button data-filter="semua" class="badge-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 transition">Semua</button>
        <button data-filter="aktif" class="badge-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold text-slate-500 hover:bg-slate-50 transition">Aktif</button>
        <button data-filter="arsip" class="badge-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold text-slate-500 hover:bg-slate-50 transition">Arsip</button>
        <span id="badgeCountText" class="ml-3 text-xs text-slate-400 font-medium">0 hasil</span>
    </div>

    <!-- Inline Form Create / Edit Badge -->
    <div id="badgeFormBox" class="hidden bg-white rounded-2xl border border-blue-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h3 id="badgeFormTitle" class="text-sm font-bold text-slate-900">Buat Badge Baru</h3>
            <button type="button" id="closeBadgeForm" class="text-xs text-slate-400 hover:text-slate-600">Tutup</button>
        </div>
        <form id="badgeForm" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="hidden" name="id" id="badgeId">
            <input name="name" id="badgeName" placeholder="Nama Badge (cth: Kontributor Aktif)" required class="border border-slate-200 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-500">
            <input name="description" id="badgeDescription" placeholder="Syarat perolehan" required class="border border-slate-200 rounded-xl px-3.5 py-2 text-sm lg:col-span-2 focus:outline-none focus:border-blue-500">
            <select name="icon" id="badgeIcon" class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                <option value="fa-solid fa-star">Ikon: Bintang</option>
                <option value="fa-solid fa-crown">Ikon: Mahkota</option>
                <option value="fa-regular fa-clock">Ikon: Jam</option>
                <option value="fa-solid fa-award">Ikon: Medali</option>
            </select>
            <input name="points" id="badgePoints" type="number" min="0" placeholder="Poin" class="border border-slate-200 rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:border-blue-500">
            <div class="flex gap-2">
                <select name="status" id="badgeStatus" class="border border-slate-200 rounded-xl px-3 py-2 text-sm flex-1 focus:outline-none focus:border-blue-500">
                    <option value="aktif">Aktif</option>
                    <option value="arsip">Arsip</option>
                </select>
                <button type="submit" class="bg-blue-600 text-white rounded-xl px-4 py-2 text-sm font-semibold hover:bg-blue-700 transition">Simpan</button>
            </div>
        </form>
    </div>

    <!-- Badge Cards Grid -->
    <div id="badgeList" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>

    <!-- Callout Info -->
    <div class="bg-[#F0F5FF] rounded-2xl border border-blue-100 px-5 py-3.5 text-xs text-slate-600 flex items-center gap-3">
        <i class="fa-solid fa-circle-info text-blue-500 text-sm"></i>
        <span>Periksa syarat perolehan secara berkala agar badge tetap adil dan sesuai perkembangan komunitas.</span>
    </div>
</div>
@endsection
