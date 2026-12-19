<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panduan &amp; Kebijakan Platform — TuNotes Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-policies.css') }}">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-name">TuNotes</span>
            <span class="brand-badge">ADMIN</span>
        </div>

        <nav class="side-nav" aria-label="Navigasi Admin">
            <p class="nav-group">RUANG KERJA</p>
            <a href="{{ route('dashboard') }}" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5 12 3l9 7.5V21h-6v-7H9v7H3z"/></svg>
                <span>Ringkasan</span>
            </a>

            <p class="nav-group">KOMUNITAS</p>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6"/></svg>
                <span>Pengguna</span>
                <span class="nav-count">6</span>
            </a>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 21V4h14v17l-3-2-2 2-2-2-2 2-2-2z"/></svg>
                <span>Moderasi konten</span>
                <span class="nav-count danger">4</span>
            </a>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                <span>Komentar</span>
            </a>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>
                <span>Rating &amp; kualitas</span>
            </a>

            <p class="nav-group">PENGELOLAAN</p>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 15v-3M12 15V9M16 15v-5"/></svg>
                <span>Analitik</span>
            </a>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 1 0-12 0c0 6-2 7-2 7h16s-2-1-2-7M10 20a2 2 0 0 0 4 0"/></svg>
                <span>Notifikasi</span>
            </a>
            <a href="{{ route('admin.policies.page') }}" class="nav-item active" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/></svg>
                <span>Panduan &amp; kebijakan</span>
            </a>
            <a href="#" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 2.5 5.5L20 9l-4 4 .9 6-4.9-3-4.9 3L8 13 4 9l5.5-.5z"/></svg>
                <span>Badge &amp; reward</span>
            </a>
        </nav>

        <div class="preview-box">
            <span class="preview-title"><i class="dot"></i>Terhubung ke API</span>
            <span class="preview-desc">Data dokumen tersimpan di server TuNotes.</span>
        </div>

        <form class="sidebar-logout-form" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H3"/></svg>
                <span>Logout</span>
            </button>
        </form>
    </aside>

    <div class="admin-main">
        <header class="topbar">
            <div class="breadcrumb">
                <span class="crumb-muted">TuNotes</span>
                <span class="crumb-sep">/</span>
                <span class="crumb-current">Panduan &amp; Kebijakan Platform</span>
            </div>

            <div class="topbar-right">
                <label class="top-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>
                    <input type="search" id="topSearch" placeholder="Cari panduan atau kebijakan..." aria-label="Cari dokumen">
                </label>
                <button class="icon-btn" type="button" aria-label="Notifikasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 1 0-12 0c0 6-2 7-2 7h16s-2-1-2-7M10 20a2 2 0 0 0 4 0"/></svg>
                    <i class="notif-dot"></i>
                </button>
                <div class="top-user">
                    <span class="avatar avatar-sm">AR</span>
                    <span>Admin</span>
                </div>
                <form class="topbar-logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="topbar-logout" aria-label="Logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H3"/></svg>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="content">
            <section class="page-head">
                <div>
                    <p class="eyebrow">PUSAT KENDALI TUNOTES</p>
                    <h1>Panduan &amp; Kebijakan Platform</h1>
                    <p class="subtitle">Perbarui aturan TuNotes kapan saja dan pantau jangkauan dokumen kepada pengguna.</p>
                </div>
                <button class="btn-primary" type="button" id="btnNew">
                    <span class="plus">+</span> Dokumen baru
                </button>
            </section>

            <section class="stats-grid" aria-label="Ringkasan dokumen">
                <article class="stat-card">
                    <span class="stat-icon blue">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/></svg>
                    </span>
                    <div class="stat-body">
                        <p class="stat-label">Dokumen aktif</p>
                        <p class="stat-value" id="statActive">0</p>
                        <p class="stat-note green">Panduan yang tersedia</p>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon amber">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <div class="stat-body">
                        <p class="stat-label">Draf</p>
                        <p class="stat-value" id="statDraft">0</p>
                        <p class="stat-note green">Belum dipublikasikan</p>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon green">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1" fill="currentColor"/></svg>
                    </span>
                    <div class="stat-body">
                        <p class="stat-label">Total pembaca</p>
                        <p class="stat-value" id="statReads">0</p>
                        <p class="stat-note green">↑ 8,7% bulan ini</p>
                    </div>
                </article>
                <article class="stat-card">
                    <span class="stat-icon purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4 10-10"/></svg>
                    </span>
                    <div class="stat-body">
                        <p class="stat-label">Tingkat dibaca</p>
                        <p class="stat-value" id="statRate">0%</p>
                        <p class="stat-note green">Dari seluruh pengguna</p>
                    </div>
                </article>
            </section>

            <section class="filter-panel">
                <div class="tabs" role="tablist" aria-label="Filter status dokumen">
                    <button class="tab active" type="button" role="tab" aria-selected="true" data-filter="all">Semua</button>
                    <button class="tab" type="button" role="tab" aria-selected="false" data-filter="active">Aktif</button>
                    <button class="tab" type="button" role="tab" aria-selected="false" data-filter="draft">Draf</button>
                    <span class="result-count"><span id="resultCount">0</span> hasil</span>
                </div>
            </section>

            <section class="policy-grid" id="policyGrid" aria-live="polite">
                <p class="state-message">Memuat dokumen...</p>
            </section>

            <div class="info-banner">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                <span>Perubahan dokumen disimpan melalui API TuNotes sehingga aturan terbaru langsung tersedia untuk pengguna.</span>
            </div>

            <footer class="admin-footer">
                <span>TuNotes Admin</span>
                <span>Versi demo · 2026</span>
                <span>Kelola komunitas dengan bijak.</span>
            </footer>
        </main>
    </div>
</div>

<!-- Modal tambah / edit dokumen -->
<div class="modal-backdrop" id="policyModal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="policyModalTitle">
        <div class="modal-head">
            <div>
                <p class="modal-eyebrow">MANAJEMEN DOKUMEN</p>
                <h2 id="policyModalTitle">Dokumen Baru</h2>
            </div>
            <button class="modal-close" type="button" data-close-modal aria-label="Tutup">✕</button>
        </div>
        <form id="policyForm" novalidate>
            <div class="modal-body">
                <div class="form-error-summary" id="formErrorSummary" hidden></div>

                <div class="form-group">
                    <label for="fieldTitle">Judul Dokumen <span class="required">*</span></label>
                    <input type="text" id="fieldTitle" name="title" data-field="title" maxlength="200" required placeholder="Misal: Panduan Komunitas">
                    <p class="field-error" data-error="title"></p>
                </div>

                <div class="form-grid three">
                    <div class="form-group">
                        <label for="fieldCategory">Kategori <span class="required">*</span></label>
                        <select id="fieldCategory" name="category" data-field="category" required>
                            <option value="Panduan">Panduan</option>
                            <option value="Kebijakan">Kebijakan</option>
                            <option value="FAQ">FAQ</option>
                            <option value="Panduan fitur">Panduan fitur</option>
                            <option value="Pengumuman">Pengumuman</option>
                        </select>
                        <p class="field-error" data-error="category"></p>
                    </div>
                    <div class="form-group">
                        <label for="fieldVersion">Versi</label>
                        <input type="text" id="fieldVersion" name="version" data-field="version" maxlength="20" placeholder="v1.0">
                        <p class="field-error" data-error="version"></p>
                    </div>
                    <div class="form-group">
                        <label for="fieldStatus">Status</label>
                        <select id="fieldStatus" name="status" data-field="status">
                            <option value="active">Aktif</option>
                            <option value="draft">Draf</option>
                            <option value="archived">Arsip</option>
                        </select>
                        <p class="field-error" data-error="status"></p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="fieldDescription">Deskripsi Singkat</label>
                    <textarea id="fieldDescription" name="description" data-field="description" rows="3" placeholder="Ringkasan yang tampil pada kartu dokumen..."></textarea>
                    <p class="field-error" data-error="description"></p>
                </div>

                <div class="form-group">
                    <label for="fieldContent">Isi Dokumen (Markdown didukung) <span class="required">*</span></label>
                    <textarea id="fieldContent" name="content" data-field="content" rows="9" required placeholder="# Judul Bagian&#10;&#10;Tulis isi panduan di sini..."></textarea>
                    <p class="field-error" data-error="content"></p>
                </div>

                <div class="form-group checkbox-group">
                    <label class="checkbox-label" for="fieldFirstUse">
                        <input type="checkbox" id="fieldFirstUse" name="show_on_first_use" data-field="show_on_first_use">
                        <span>Tampilkan saat fitur pertama kali dipakai</span>
                    </label>
                    <p class="field-error" data-error="show_on_first_use"></p>
                </div>
            </div>
            <div class="modal-foot">
                <button class="btn-secondary" type="button" data-close-modal>Batal</button>
                <button class="btn-primary" type="submit" id="btnSavePolicy">Simpan Dokumen</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal baca dokumen -->
<div class="modal-backdrop" id="detailModal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
        <div class="modal-head">
            <div>
                <p class="modal-eyebrow" id="detailMeta">PANDUAN</p>
                <h2 id="detailTitle">Detail Dokumen</h2>
            </div>
            <button class="modal-close" type="button" data-close-modal aria-label="Tutup">✕</button>
        </div>
        <div class="modal-body">
            <div class="detail-stats" id="detailStats"></div>
            <div class="detail-section">
                <h3>Deskripsi</h3>
                <p id="detailDescription"></p>
            </div>
            <div class="detail-section">
                <h3>Isi Dokumen</h3>
                <div class="detail-content" id="detailContent"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn-secondary" type="button" data-close-modal>Tutup</button>
            <button class="btn-primary" type="button" id="btnEditFromDetail">Edit Dokumen</button>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal-backdrop" id="deleteModal" hidden>
    <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="deleteTitle">
        <div class="modal-head">
            <div>
                <p class="modal-eyebrow danger">HAPUS DOKUMEN</p>
                <h2 id="deleteTitle">Hapus dokumen ini?</h2>
            </div>
            <button class="modal-close" type="button" data-close-modal aria-label="Tutup">✕</button>
        </div>
        <div class="modal-body">
            <p class="delete-copy">Dokumen <strong id="deletePolicyName">-</strong> akan dihapus permanen dari database dan tidak dapat dikembalikan.</p>
            <p class="field-error" id="deleteError"></p>
        </div>
        <div class="modal-foot">
            <button class="btn-secondary" type="button" data-close-modal>Batal</button>
            <button class="btn-danger" type="button" id="btnConfirmDelete">Hapus Permanen</button>
        </div>
    </div>
</div>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<script>
    window.POLICY_PAGE = {
        apiBase: @json(url('/api/panduan-kebijakan')),
        csrf: @json(csrf_token()),
    };
</script>
<script src="{{ asset('js/admin-policies.js') }}"></script>
</body>
</html>
