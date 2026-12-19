<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <meta name="description" content="TuNotes — platform catatan kuliah cerdas untuk mahasiswa Indonesia.">
    <title>Dashboard - TuNotes</title>
    <script src="https://unpkg.com/akar-icons-fonts"></script>
    <link rel='stylesheet'
        href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
</head>

<body class="page-dashboard">

    <div class="app-container">

        @include('partials.sidebar')

        <div class="main-content">

            <header class="dashboard-header">
                <form class="search-bar" id="dashboardSearchForm">
                    <i class="ai-search" aria-hidden="true"></i>
                    <input type="search" id="dashboardSearch" name="query"
                        placeholder="Cari catatan, mata kuliah, atau dosen...">
                </form>

                <div class="user-actions">
                    <button class="action-btn" type="button" aria-label="Notifikasi">
                        <i class="ai-bell" aria-hidden="true"></i>
                    </button>
                    <button class="action-btn" type="button" aria-label="Pesan" title="Pesan" data-guide-trigger>
                        <i class="ai-envelope" aria-hidden="true"></i>
                        <span class="badge" data-message-badge hidden></span>
                    </button>
                    <div class="user-menu">
                        <img src="{{ Auth::user()->avatar_url ? asset(Auth::user()->avatar_url) : asset('images/user1.png') }}"
                            alt="Avatar" class="user-avatar" data-user-avatar>
                        <span id="userMenuName" data-user-name>{{ Auth::user()->name }}</span>
                        <i class="ai-chevron-down" aria-hidden="true"></i>
                    </div>
                </div>
            </header>

            <div class="dashboard-body">
                <section class="welcome-banner">
                    <h1 id="greeting">Hallo, {{ strtoupper(Auth::user()->name) }} ! &#128075;</h1>
                    <p>Siap belajar lebih cerdas dan Produktivitas hari ini?</p>

                    <div class="stats-grid">
                        <div class="stat-card stat-card--green">
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                </svg>
                            </span>
                            <div class="stat-text">
                                <span class="stat-value" id="statTotalCourses">{{ number_format($stats['courses'] ?? 0) }}</span>
                                <span class="stat-label">Total Mata Kuliah</span>
                            </div>
                        </div>

                        <div class="stat-card stat-card--orange">
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </span>
                            <div class="stat-text">
                                <span class="stat-value" id="statTotalNotes">{{ number_format($stats['notes'] ?? 0) }}</span>
                                <span class="stat-label">Total Catatan</span>
                            </div>
                        </div>

                        <div class="stat-card stat-card--pink">
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <div class="stat-text">
                                <span class="stat-value" id="statNotesRead">{{ number_format($stats['read'] ?? 0) }}</span>
                                <span class="stat-label">Catatan dibaca</span>
                            </div>
                        </div>

                        <div class="stat-card stat-card--yellow">
                            <span class="stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z" />
                                </svg>
                            </span>
                            <div class="stat-text">
                                <span class="stat-value" id="statActiveSemesters">{{ number_format($stats['semesters'] ?? 0) }}</span>
                                <span class="stat-label">Semester Aktif</span>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="main-content-header">
                    <nav class="content-tabs">
                        <button class="tab-btn active" type="button" data-sort="newest">Terbaru</button>
                        <button class="tab-btn" type="button" data-sort="popular">Populer</button>
                        <button class="tab-btn" type="button" data-sort="rating">Rekomendasi AI</button>
                    </nav>
                </div>

                <div class="notes-grid" id="notesGrid">
                    <p class="empty-state">
                        Memuat catatan...
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.TUNOTES = {
            user: @json(['name' => Auth::user()->name, 'avatar' => Auth::user()->avatar_url ? asset(Auth::user()->avatar_url) : asset('images/user1.png')]),
        };
    </script>
    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/user-header.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
    @include('partials.user-guide')
</body>

</html>
