<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <meta name="description" content="TuNotes — platform catatan kuliah cerdas untuk mahasiswa Indonesia.">
    <title>@yield('title', 'TuNotes') - TuNotes</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/akar-icons-fonts"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-900">
    <div class="min-h-screen flex">
        <aside class="w-64 bg-white border-r border-slate-200 hidden md:flex flex-col">
            <div class="px-6 py-5 border-b border-slate-200">
                <a href="{{ url('/') }}" class="text-xl font-bold text-slate-900">TuNotes</a>
            </div>
            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <a href="{{ url('/') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-home-alt1"></i> Home
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-file"></i> My Notes
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-heart"></i> Favorit
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-cloud-upload"></i> Upload Notes
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="fi fi-rr-robot"></i> Notes AI
                </a>
                <a href="{{ url('/notes') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm {{ request()->is('notes') ? 'bg-blue-50 text-blue-700 font-medium' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="ai-folder"></i> Notes Read
                </a>
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-schedule"></i> Study List
                </a>
                <a href="{{ url('/profile') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm {{ request()->is('profile') ? 'bg-blue-50 text-blue-700 font-medium' : 'text-slate-600 hover:bg-slate-50' }}">
                    <i class="ai-person"></i> Profil
                </a>
            </nav>
            <div class="px-4 py-4 border-t border-slate-200">
                <a href="#" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-50">
                    <i class="ai-sign-out"></i> Logout
                </a>
            </div>
        </aside>

        <main class="flex-1">
            <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-slate-900">@yield('title', 'TuNotes')</h1>
                    <p class="text-sm text-slate-500">@yield('subtitle', '')</p>
                </div>
                <div class="flex items-center gap-4">
                    <button class="text-slate-500">🔔</button>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-sm font-semibold">
                            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <span class="text-sm font-medium">{{ Auth::user()->name ?? 'User' }}</span>
                    </div>
                </div>
            </header>
            <section class="p-6">
                @yield('content')
            </section>
        </main>
    </div>

    <script>
        window.TUNOTES = {
            user: @json(['name' => Auth::user()->name ?? 'User', 'avatar' => (Auth::user()->avatar_url ?? null) ? asset(Auth::user()->avatar_url) : asset('images/user1.png')]),
        };
    </script>
    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
