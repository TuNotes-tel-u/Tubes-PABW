<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Badge & Reward Pengguna') - TuNotes Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-[#F4F7FB] text-slate-900 font-sans antialiased">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-slate-200 hidden md:flex flex-col shrink-0">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center gap-2.5">
                <span class="text-xl font-extrabold tracking-tight text-slate-900">TuNotes</span>
                <span class="px-2 py-0.5 text-[10px] font-bold tracking-wider text-blue-600 bg-blue-50 border border-blue-100 rounded-md uppercase">ADMIN</span>
            </div>

            <nav class="flex-1 px-3.5 py-5 space-y-6 overflow-y-auto">
                <div>
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase mb-2">Ruang Kerja</p>
                    <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                        <i class="fa-solid fa-house w-4 text-center text-slate-400"></i>
                        <span>Ringkasan</span>
                    </a>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase mb-2">Komunitas</p>
                    <div class="space-y-0.5">
                        <a href="#" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-user-group w-4 text-center text-slate-400"></i>
                                <span>Pengguna</span>
                            </span>
                            <span class="px-2 py-0.5 text-xs font-semibold text-blue-600 bg-blue-50 rounded-full">6</span>
                        </a>
                        <a href="#" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <span class="flex items-center gap-3">
                                <i class="fa-solid fa-flag w-4 text-center text-slate-400"></i>
                                <span>Moderasi konten</span>
                            </span>
                            <span class="px-2 py-0.5 text-xs font-semibold text-rose-600 bg-rose-50 rounded-full">4</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <i class="fa-regular fa-comment-dots w-4 text-center text-slate-400"></i>
                            <span>Komentar</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <i class="fa-regular fa-star w-4 text-center text-slate-400"></i>
                            <span>Rating & kualitas</span>
                        </a>
                    </div>
                </div>

                <div>
                    <p class="px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase mb-2">Pengelolaan</p>
                    <div class="space-y-0.5">
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <i class="fa-solid fa-chart-simple w-4 text-center text-slate-400"></i>
                            <span>Analitik</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <i class="fa-regular fa-bell w-4 text-center text-slate-400"></i>
                            <span>Notifikasi</span>
                        </a>
                        <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 transition">
                            <i class="fa-regular fa-file-lines w-4 text-center text-slate-400"></i>
                            <span>Panduan & kebijakan</span>
                        </a>
                        <a href="{{ url('/admin/badges') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold bg-blue-50 text-blue-600 transition">
                            <i class="fa-regular fa-gem w-4 text-center text-blue-600"></i>
                            <span>Badge & reward</span>
                        </a>
                    </div>
                </div>
            </nav>

            <div class="px-3.5 py-4 space-y-3 border-t border-slate-100">
                <div class="bg-[#F0F5FF] border border-blue-100/80 rounded-2xl p-3.5">
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Mode pratinjau
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">Data terhubung ke Laravel API</p>
                </div>
                <div class="flex items-center justify-between px-1.5 pt-1">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">AR</div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Admin TuNotes</p>
                            <p class="text-[11px] text-slate-500">Administrator</p>
                        </div>
                    </div>
                    <button class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-ellipsis"></i></button>
                </div>
            </div>
        </aside>

        <!-- Main Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200/80 px-6 lg:px-8 py-3.5 flex items-center justify-between gap-4">
                <div class="text-sm text-slate-400 flex items-center gap-2">
                    <span>TuNotes</span>
                    <span>/</span>
                    <span class="text-slate-900 font-semibold">@yield('title', 'Badge & Reward Pengguna')</span>
                </div>
                <div class="flex items-center gap-3.5">
                    <div class="hidden md:flex items-center gap-2 bg-slate-100/90 border border-slate-200/70 rounded-full px-4 py-1.5">
                        <i class="fa-solid fa-magnifying-glass text-xs text-slate-400"></i>
                        <input class="bg-transparent outline-none text-xs w-52 placeholder:text-slate-400" placeholder="Cari pengguna, catatan, laporan...">
                        <span class="text-[10px] font-medium text-slate-400 bg-white border border-slate-200 px-1.5 py-0.5 rounded">⌘K</span>
                    </div>
                    <button class="w-9 h-9 rounded-full border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50 relative">
                        <i class="fa-regular fa-bell text-sm"></i>
                        <span class="w-2 h-2 rounded-full bg-rose-500 absolute top-1.5 right-2"></span>
                    </button>
                    <div class="flex items-center gap-2.5 pl-1">
                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">AR</div>
                        <span class="text-sm font-semibold text-slate-800 hidden sm:inline">Admin</span>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-6 lg:p-8">
                @yield('content')
            </main>

            <footer class="px-6 lg:px-8 py-4 border-t border-slate-200/70 bg-white/50 text-xs text-slate-400 flex flex-wrap justify-between gap-2">
                <span>TuNotes Admin</span>
                <span>Versi demo · 2026</span>
                <span>Kelola komunitas dengan bijak.</span>
            </footer>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
