<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <title>TuNotes Admin | Manajemen Notifikasi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/AdminNotifications.css') }}">
</head>
<body>
@php
    $admin = auth()->user();
    $initials = collect(explode(' ', trim($admin->name)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
@endphp
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="{{ route('admin.notifications.page') }}" class="admin-brand">
            TuNotes <span class="admin-badge">ADMIN</span>
        </a>

        <nav class="admin-nav" aria-label="Menu admin">
            <p class="admin-nav__group">Ruang kerja</p>
            <a href="#" class="admin-nav__link"><i class="fa-solid fa-house"></i> Ringkasan</a>

            <p class="admin-nav__group">Komunitas</p>
            <a href="#" class="admin-nav__link"><i class="fa-solid fa-user"></i> Pengguna</a>
            <a href="#" class="admin-nav__link"><i class="fa-solid fa-flag"></i> Moderasi konten</a>
            <a href="#" class="admin-nav__link"><i class="fa-solid fa-list"></i> Komentar</a>
            <a href="#" class="admin-nav__link"><i class="fa-regular fa-star"></i> Rating &amp; kualitas</a>

            <p class="admin-nav__group">Pengelolaan</p>
            <a href="#" class="admin-nav__link"><i class="fa-solid fa-chart-column"></i> Analitik</a>
            <a href="{{ route('admin.notifications.page') }}" class="admin-nav__link active" aria-current="page">
                <i class="fa-regular fa-bell"></i> Notifikasi
            </a>
            <a href="#" class="admin-nav__link"><i class="fa-regular fa-file-lines"></i> Panduan &amp; kebijakan</a>
            <a href="#" class="admin-nav__link"><i class="fa-regular fa-gem"></i> Badge &amp; reward</a>
        </nav>

        <div class="admin-user">
            <span class="avatar">{{ $initials ?: 'AD' }}</span>
            <div class="admin-user__text">
                <strong>{{ $admin->name }}</strong>
                <span>Administrator</span>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="icon-btn" title="Logout" aria-label="Logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <p class="breadcrumb">TuNotes <span>/</span> <strong>Manajemen Notifikasi</strong></p>
            <div class="admin-topbar__right">
                <label class="search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="searchInput" placeholder="Cari notifikasi..." aria-label="Cari notifikasi">
                </label>
                <span class="avatar avatar--sm">{{ $initials ?: 'AD' }}</span>
                <strong class="admin-topbar__name">Admin</strong>
            </div>
        </header>

        <main class="admin-content">
            <div class="page-head">
                <div>
                    <p class="eyebrow">Pusat kendali TuNotes</p>
                    <h1>Manajemen Notifikasi</h1>
                    <p class="page-sub">Jadwalkan pengumuman pemeliharaan, pembaruan platform, dan informasi akademik.</p>
                </div>
                <button type="button" class="btn btn--primary" id="btnCreate">+ Buat notifikasi</button>
            </div>

            <section class="stats" aria-label="Ringkasan notifikasi">
                <div class="stat-card">
                    <span class="stat-icon stat-icon--blue"><i class="fa-regular fa-bell"></i></span>
                    <div>
                        <p class="stat-label">Total pengumuman</p>
                        <p class="stat-value" id="statTotal">0</p>
                        <p class="stat-note">Sepanjang waktu</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon stat-icon--green"><i class="fa-solid fa-check"></i></span>
                    <div>
                        <p class="stat-label">Terkirim bulan ini</p>
                        <p class="stat-value" id="statSent">0</p>
                        <p class="stat-note" id="statSentNote">Kepada 0 pengguna</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon stat-icon--orange"><i class="fa-regular fa-clock"></i></span>
                    <div>
                        <p class="stat-label">Terjadwal</p>
                        <p class="stat-value" id="statScheduled">0</p>
                        <p class="stat-note stat-note--orange">Siap dikirim otomatis</p>
                    </div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon stat-icon--purple"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <p class="stat-label">Total pengguna</p>
                        <p class="stat-value" id="statUsers">0</p>
                        <p class="stat-note stat-note--muted">Semua akun terdaftar</p>
                    </div>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head">
                    <h2>Pesan notifikasi</h2>
                    <p>Kelola isi, sasaran, dan jadwal pengiriman</p>
                </div>

                <div class="panel__toolbar">
                    <div class="filter-tabs" role="tablist">
                        <button type="button" class="filter-tab active" data-status="">Semua</button>
                        <button type="button" class="filter-tab" data-status="terjadwal">Terjadwal</button>
                        <button type="button" class="filter-tab" data-status="terkirim">Terkirim</button>
                    </div>
                    <span class="result-count" id="resultCount">0 hasil</span>
                </div>

                <div class="table-wrap">
                    <table class="notif-table">
                        <thead>
                            <tr>
                                <th>Pesan</th>
                                <th>Penerima</th>
                                <th>Jadwal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="notifBody">
                            <tr><td colspan="5" class="table-message">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <footer class="admin-footer">
            <span>TuNotes Admin</span>
            <span>Versi 2026</span>
            <span>Kelola komunitas dengan bijak.</span>
        </footer>
    </div>
</div>

<script src="{{ asset('js/study-modal.js') }}"></script>
<script src="{{ asset('js/admin-notifications.js') }}"></script>
</body>
</html>
