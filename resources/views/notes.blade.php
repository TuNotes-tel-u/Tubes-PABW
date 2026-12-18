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
    <script src="https://unpkg.com/akar-icons-fonts"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        [hidden] {
            display: none !important;
        }
        /* Modal sederhana agar tidak bergantung study-modal.js */
        .tn-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 16px;
        }
        .tn-modal {
            background: #fff;
            border-radius: 14px;
            width: 100%;
            max-width: 440px;
            padding: 24px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18);
        }
        .tn-modal h3 {
            font-size: 18px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 16px;
        }
        .tn-field {
            margin-bottom: 14px;
        }
        .tn-field label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }
        .tn-field input,
        .tn-field select {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            outline: none;
        }
        .tn-field input:focus,
        .tn-field select:focus {
            border-color: #3b82f6;
        }
        .tn-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        .tn-btn-cancel {
            background: #f1f5f9;
            color: #475569;
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .tn-btn-save {
            background: #3b82f6;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .tn-btn-save:hover { background: #2563eb; }
    </style>
</head>

<body>
    <div class="app-container">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar__header">
                <a href="{{ url('/') }}" class="top-header__logo">
                    <span>TuNotes</span>
                </a>
            </div>

            <nav class="main-nav">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="{{ url('/') }}" class="nav-link">
                            <i class="ai-home-alt1"></i>
                            <span>Home</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="ai-file"></i>
                            <span>My Notes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="ai-heart"></i>
                            <span>Favorit</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="ai-cloud-upload"></i>
                            <span>Upload Notes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="fi fi-rr-robot"></i>
                            <span>Notes AI</span>
                        </a>
                    </li>
                    <li class="nav-item active">
                        <a href="{{ url('/notes') }}" class="nav-link active">
                            <i class="ai-folder"></i>
                            <span>Notes Read</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="ai-schedule"></i>
                            <span>Study List</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ url('/profile') }}" class="nav-link">
                            <i class="ai-person"></i>
                            <span>Profil</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar__footer">
                <a href="{{ url('/') }}" class="btn--logout"><i class="ai-sign-out"></i>Logout</a>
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
                    <a href="{{ url('/profile') }}" class="user-profile">
                        <div class="avatar" style="background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:13px;">
                            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <span>{{ Auth::user()->name ?? 'Pengguna' }}</span>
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

            <!-- BOARD GRID -->
            <div class="board-grid" id="boardGrid">
                <div class="board-column" data-column="to_read">
                    <div class="column-header">
                        <h3>Belum Dibaca</h3>
                        <span class="count-badge" data-count>0</span>
                    </div>
                    <div class="column-content"></div>
                    <p class="empty-state" data-empty hidden>Belum ada catatan yang menunggu dibaca.</p>
                </div>

                <div class="board-column" data-column="reading">
                    <div class="column-header">
                        <h3>Sedang Dipelajari</h3>
                        <span class="count-badge warning" data-count>0</span>
                    </div>
                    <div class="column-content"></div>
                    <p class="empty-state" data-empty hidden>Belum ada catatan yang sedang dipelajari.</p>
                </div>

                <div class="board-column" data-column="completed">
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

    <!-- Modal Tambah / Perbarui Notes Read -->
    <div id="readingModal" class="tn-modal-backdrop" hidden>
        <div class="tn-modal">
            <h3 id="readingModalTitle">Tambah Notes Read</h3>
            <form id="readingModalForm">
                <input type="hidden" id="readingId">
                <div class="tn-field">
                    <label for="readingTitle">Judul Catatan</label>
                    <input type="text" id="readingTitle" placeholder="Contoh: Modul 10 Laravel API" required>
                </div>
                <div class="tn-field">
                    <label for="readingAuthor">Penulis / Mata Kuliah</label>
                    <input type="text" id="readingAuthor" placeholder="Opsional">
                </div>
                <div class="tn-field">
                    <label for="readingStatus">Status Belajar</label>
                    <select id="readingStatus">
                        <option value="to_read">Belum Dibaca (0%)</option>
                        <option value="reading">Sedang Dipelajari (50%)</option>
                        <option value="completed">Selesai (100%)</option>
                    </select>
                </div>
                <div class="tn-field">
                    <label for="readingTarget">Target Tanggal</label>
                    <input type="date" id="readingTarget">
                </div>
                <div class="tn-modal-actions">
                    <button type="button" id="closeReadingModal" class="tn-btn-cancel">Batal</button>
                    <button type="submit" id="saveReadingBtn" class="tn-btn-save">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>
