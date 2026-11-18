<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <meta name="description" content="TuNotes — platform catatan kuliah cerdas untuk mahasiswa Indonesia.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TuNotes - Reading Board</title>
    <link rel="stylesheet" href="{{ asset('css/NotesRead.css') }}">
    <!-- Akar Icons -->
    <script src="https://unpkg.com/akar-icons-fonts"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <div class="app-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar__header">
                <a href="{{ route('dashboard') }}" class="top-header__logo">
                    <img src="{{ asset('images/Logo-Tunotes.png') }}" alt="TuNotes Icon">
                </a>
            </div>

            <nav class="main-nav">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link">
                            <i class="ai-home-alt1"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notes.page') }}" class="nav-link">
                            <i class="ai-file"></i>
                            <span>My Notes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notes.page') }}" class="nav-link">
                            <i class="ai-heart"></i>
                            <span>Favorit</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notes.upload') }}" class="nav-link">
                            <i class="ai-cloud-upload"></i>
                            <span>Upload Notes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notes.page') }}" class="nav-link">
                            <i class="fi fi-rr-robot"></i>
                            <span>Notes AI</span>
                        </a>
                    </li>
                    <li class="nav-item active">
                        <a href="{{ route('readings.index') }}" class="nav-link active">
                            <i class="ai-folder"></i>
                            <span>Notes Read</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('study-list.page') }}" class="nav-link">
                            <i class="ai-schedule"></i>
                            <span>Study List</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link">
                            <i class="ai-person"></i>
                            <span>Profil</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar__footer">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn--logout"><i class="ai-sign-out"></i>Logout</button>
                </form>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <!-- HEADER -->
            <header class="content-header">
                <div class="header__left">
                    <h1 class="page-title">Board Kuliah</h1>
                    <p class="page-subtitle">Catatan kuliah lebih visual dan mudah diatur.</p>
                </div>

                <div class="header__right">
                    <button class="btn--icon" type="button" title="Notifikasi">
                        <i class="ai-bell"></i>
                    </button>
                    <button class="btn--icon" type="button" title="Pesan">
                        <i class="ai-envelope"></i>
                    </button>
                    <a href="{{ route('dashboard') }}" class="user-profile">
                        <img src="{{ asset('images/user1.png') }}" alt="" class="avatar">
                        <span>{{ auth()->user()->name ?? 'Pengguna' }}</span>
                        <i class="ai-chevron-down"></i>
                    </a>
                </div>
            </header>

            <div class="alert-success" id="boardError" style="display:none;"></div>

            <!-- CONTROLS & STATS -->
            <div class="controls-section">
                <div class="search-filter">
                    <div class="search-box">
                        <i class="ai-search"></i>
                        <input type="text" id="searchInput" placeholder="Cari catatan...">
                    </div>
                    <select class="dropdown" id="targetFilter" aria-label="Filter target belajar">
                        <option value="all">Semua Target</option>
                        <option value="this_week">Target Minggu Ini</option>
                        <option value="next_week">Target Minggu Depan</option>
                        <option value="overdue">Terlambat</option>
                    </select>
                </div>

                <div class="stats-group">
                    <div class="stat-item">
                        <span class="stat-value blue" id="statTotal">0</span>
                        <span class="stat-label">Total Catatan</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value green" id="statCompleted">0</span>
                        <span class="stat-label">Selesai</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value orange" id="statWeekly">0</span>
                        <span class="stat-label">
                            Target Mingguan
                            <button type="button" class="stat-link" data-add-reading title="Tambahkan catatan dengan target minggu ini">Atur</button>
                        </span>
                    </div>
                </div>

                <button type="button" class="btn-add" id="btnAddReading" data-add-reading>+ Add reading notes</button>
            </div>

            <!-- BOARD GRID (dirender public/js/readings-board.js dari /api/readings/board) -->
            <div class="board-grid" id="boardGrid">
                <div class="board-column" data-column="unread">
                    <div class="column-header">
                        <h3>Belum Dibaca</h3>
                        <span class="count-badge" data-count>0</span>
                    </div>
                    <div class="column-content"></div>
                    <p class="empty-state" data-empty hidden>Belum ada catatan yang menunggu dibaca.</p>
                </div>

                <div class="board-column" data-column="learning">
                    <div class="column-header">
                        <h3>Sedang Dipelajari</h3>
                        <span class="count-badge warning" data-count>0</span>
                    </div>
                    <div class="column-content"></div>
                    <p class="empty-state" data-empty hidden>Belum ada catatan yang sedang dipelajari.</p>
                </div>

                <div class="board-column" data-column="done">
                    <div class="column-header">
                        <h3>Selesai</h3>
                        <span class="count-badge success" data-count>0</span>
                    </div>
                    <div class="column-content"></div>
                    <p class="empty-state" data-empty hidden>Belum ada catatan yang selesai.</p>
                </div>
            </div>

            <!-- AI RECOMMENDATION BANNER -->
            <div class="ai-banner" id="aiBanner" hidden>
                <div class="ai-icon">
                    <i class="ai-robot"></i>
                </div>
                <div class="ai-text">
                    <h3>Rekomendasi AI</h3>
                    <p>Catatan "<span id="aiTitle"></span>" cocok untuk target minggu ini</p>
                </div>
                <button type="button" id="aiLink" class="btn-ai-analyze">Lanjutkan Belajar</button>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/study-modal.js') }}"></script>
    <script src="{{ asset('js/readings-board.js') }}"></script>
</body>

</html>
