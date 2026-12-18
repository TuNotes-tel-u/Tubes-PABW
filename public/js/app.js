/* ==========================================================================
   1. KONFIGURASI & HELPER UMUM (Dipakai oleh semua halaman)
   ========================================================================== */
const API_BASE = '/api';
const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => document.querySelectorAll(selector);

// Ambil nilai cookie (khususnya XSRF-TOKEN untuk keamanan Sanctum)
function getCookie(name) {
    const match = `; ${document.cookie}`.split(`; ${name}=`);
    return match.length === 2 ? decodeURIComponent(match.pop().split(';').shift()) : '';
}

// Pastikan CSRF cookie Laravel Sanctum sudah aktif sebelum request API
let csrfReady = false;
async function ensureCsrf() {
    if (csrfReady) return;
    await fetch('/sanctum/csrf-cookie', { credentials: 'include' });
    csrfReady = true;
}

// Fungsi utama untuk memanggil REST API Laravel (GET, POST, PATCH, DELETE)
async function api(path, options = {}) {
    await ensureCsrf();
    const res = await fetch(API_BASE + path, {
        credentials: 'include',
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
            ...(options.headers || {}),
        },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw { status: res.status, data };
    return data;
}

// Mencegah serangan XSS saat menampilkan teks input user ke HTML
function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(text ?? '').replace(/[&<>"']/g, (char) => map[char]);
}

// Jalankan fungsi sesuai halaman yang sedang dibuka user
document.addEventListener('DOMContentLoaded', () => {
    const path = window.location.pathname;
    if (path.startsWith('/notes')) initNotes();
    if (path.startsWith('/profile')) initProfile();
    if (path.startsWith('/admin')) initAdmin();
});


/* ==========================================================================
   2. HALAMAN NOTES READ (/notes)
   ========================================================================== */
const READING_META = {
    to_read:   { label: 'Belum Dibaca',      color: 'blue',   progress: 0 },
    reading:   { label: 'Sedang Dipelajari', color: 'orange', progress: 50 },
    completed: { label: 'Selesai',           color: 'green',  progress: 100 },
};

let allReadings = [];

function formatShortDate(iso) {
    if (!iso) return '';
    const d = new Date(String(iso).slice(0, 10) + 'T00:00:00');
    return isNaN(d) ? '' : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

function getWeekBounds() {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const mondayOffset = (today.getDay() + 6) % 7;

    const thisWeekStart = new Date(today);
    thisWeekStart.setDate(today.getDate() - mondayOffset);
    const thisWeekEnd = new Date(thisWeekStart);
    thisWeekEnd.setDate(thisWeekStart.getDate() + 6);
    thisWeekEnd.setHours(23, 59, 59, 999);

    const nextWeekStart = new Date(thisWeekStart);
    nextWeekStart.setDate(thisWeekStart.getDate() + 7);
    const nextWeekEnd = new Date(nextWeekStart);
    nextWeekEnd.setDate(nextWeekStart.getDate() + 6);
    nextWeekEnd.setHours(23, 59, 59, 999);

    return { today, thisWeekStart, thisWeekEnd, nextWeekStart, nextWeekEnd };
}

function matchesReadingFilter(item, keyword, filter) {
    if (keyword && !String(item.title || '').toLowerCase().includes(keyword)) return false;
    if (filter === 'all') return true;
    if (!item.finished_at) return false;

    const target = new Date(String(item.finished_at).slice(0, 10) + 'T00:00:00');
    const { today, thisWeekStart, thisWeekEnd, nextWeekStart, nextWeekEnd } = getWeekBounds();

    if (filter === 'this_week') return target >= thisWeekStart && target <= thisWeekEnd;
    if (filter === 'next_week') return target >= nextWeekStart && target <= nextWeekEnd;
    if (filter === 'overdue')   return target < today && item.status !== 'completed';
    return true;
}

function renderReadingBoard() {
    const grid = $('#boardGrid');
    if (!grid) return;

    const keyword = ($('#searchInput')?.value || '').trim().toLowerCase();
    const filter = $('#targetFilter')?.value || 'all';
    const { thisWeekStart, thisWeekEnd } = getWeekBounds();

    const completedCount = allReadings.filter((i) => i.status === 'completed').length;
    const weeklyCount = allReadings.filter((i) => {
        if (!i.finished_at) return false;
        const t = new Date(String(i.finished_at).slice(0, 10) + 'T00:00:00');
        return t >= thisWeekStart && t <= thisWeekEnd;
    }).length;
    const recommended = allReadings.find((i) => i.status !== 'completed');

    if ($('#statTotal'))     $('#statTotal').textContent = allReadings.length;
    if ($('#statCompleted')) $('#statCompleted').textContent = completedCount;
    if ($('#statWeekly'))    $('#statWeekly').textContent = weeklyCount;

    const banner = $('#aiBanner');
    if (banner) {
        banner.hidden = !recommended;
        if (recommended) {
            $('#aiTitle').textContent = recommended.title;
            banner.dataset.readingId = recommended.id;
        }
    }

    Object.entries(READING_META).forEach(([status, meta]) => {
        const col = grid.querySelector(`[data-column="${status}"]`);
        if (!col) return;

        const items = allReadings.filter((i) => (i.status || 'to_read') === status && matchesReadingFilter(i, keyword, filter));

        col.querySelector('.column-content').innerHTML = items.map((item) => {
            const targetText = item.finished_at ? `Target: ${formatShortDate(item.finished_at)}` : 'Tanpa target';
            const subText = item.author ? `${item.author} · ${targetText}` : targetText;
            const doneHtml = status === 'completed'
                ? `<div class="card-status-done"><i class="ai-check-circle"></i><span>Selesai dibaca</span><span class="date">${escapeHtml(formatShortDate(item.updated_at))}</span></div>`
                : '';

            return `
                <article class="note-card" data-reading-id="${escapeHtml(item.id)}">
                    <div class="card-top">
                        <h4>${escapeHtml(item.title)}</h4>
                        <span class="author">${escapeHtml(subText)}</span>
                    </div>
                    <div class="card-tags">
                        <span class="tag ${meta.color}">${meta.label}</span>
                        <span class="rating">${meta.progress}%</span>
                    </div>
                    <div class="card-progress">
                        <div class="progress-info"><span>Progress belajar</span><span>${meta.progress}%</span></div>
                        <div class="progress-bar-bg"><div class="progress-bar-fill ${meta.color}" style="width:${meta.progress}%;"></div></div>
                    </div>
                    ${doneHtml}
                    <div class="card-actions">
                        <button type="button" class="btn-detail" data-edit-reading="${escapeHtml(item.id)}">Perbarui</button>
                        <button type="button" class="btn-delete" data-delete-reading="${escapeHtml(item.id)}">Hapus</button>
                    </div>
                </article>`;
        }).join('');

        col.querySelector('[data-count]').textContent = items.length;
        col.querySelector('[data-empty]').hidden = items.length > 0;
    });
}

async function loadReadings() {
    const res = await api('/readings');
    allReadings = res.data?.data || [];
    renderReadingBoard();
}

function openReadingModal(item = null) {
    const modal = $('#readingModal');
    if (!modal) return;

    $('#readingModalTitle').textContent = item ? 'Perbarui Notes Read' : 'Tambah Notes Read';
    $('#saveReadingBtn').textContent = item ? 'Simpan Perubahan' : 'Tambah';
    $('#readingId').value = item?.id || '';
    $('#readingTitle').value = item?.title || '';
    $('#readingAuthor').value = item?.author || '';
    $('#readingStatus').value = item?.status || 'to_read';
    $('#readingTarget').value = item?.finished_at ? String(item.finished_at).slice(0, 10) : '';
    modal.hidden = false;
}

function initNotes() {
    const modal = $('#readingModal');
    const form = $('#readingModalForm');

    $$('[data-add-reading]').forEach((btn) => btn.addEventListener('click', () => openReadingModal()));
    $('#closeReadingModal')?.addEventListener('click', () => (modal.hidden = true));
    $('#searchInput')?.addEventListener('input', renderReadingBoard);
    $('#targetFilter')?.addEventListener('change', renderReadingBoard);

    $('#aiLink')?.addEventListener('click', () => {
        const found = allReadings.find((i) => String(i.id) === String($('#aiBanner')?.dataset.readingId));
        if (found) openReadingModal(found);
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = $('#readingId').value;
        const payload = {
            title: $('#readingTitle').value.trim(),
            author: $('#readingAuthor').value.trim() || null,
            status: $('#readingStatus').value,
            finished_at: $('#readingTarget').value || null,
        };

        await api(id ? `/readings/${id}` : '/readings', {
            method: id ? 'PATCH' : 'POST',
            body: JSON.stringify(payload),
        });

        modal.hidden = true;
        form.reset();
        await loadReadings();
    });

    $('#boardGrid')?.addEventListener('click', async (e) => {
        const editId = e.target.closest('[data-edit-reading]')?.dataset.editReading;
        if (editId) {
            const found = allReadings.find((i) => String(i.id) === String(editId));
            if (found) openReadingModal(found);
            return;
        }

        const delId = e.target.closest('[data-delete-reading]')?.dataset.deleteReading;
        if (delId && confirm('Hapus catatan ini dari papan Notes Read?')) {
            await api(`/readings/${delId}`, { method: 'DELETE' });
            await loadReadings();
        }
    });

    loadReadings().catch(() => {
        const box = $('#boardError');
        if (box) { box.textContent = 'Gagal memuat Notes Read.'; box.style.display = ''; }
    });
}


/* ==========================================================================
   3. HALAMAN PROFIL PENGGUNA (/profile)
   ========================================================================== */
let allProfiles = [];

async function loadProfiles() {
    const res = await api('/profiles');
    allProfiles = res.data || [];

    if ($('#profileCount')) $('#profileCount').textContent = `${allProfiles.length} data`;
    const list = $('#profileList');
    if (!list) return;

    list.innerHTML = allProfiles.length === 0
        ? '<div class="col-span-full bg-white rounded-2xl border p-6 text-center text-sm text-slate-400">Belum ada data profil.</div>'
        : allProfiles.map((p) => `
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <h4 class="font-bold text-slate-900">${escapeHtml(p.bio || 'Tanpa bio')}</h4>
                    <p class="text-xs text-slate-500 mt-2">📞 ${escapeHtml(p.phone || '-')}</p>
                    <p class="text-xs text-slate-500 mt-1">📍 ${escapeHtml(p.address || '-')}</p>
                </div>
                <div class="flex gap-3 pt-3 border-t border-slate-100 text-xs font-semibold">
                    <button type="button" data-edit-profile="${p.id}" class="text-blue-600 hover:underline">Edit</button>
                    <button type="button" data-delete-profile="${p.id}" class="text-rose-600 hover:underline">Hapus</button>
                </div>
            </div>`).join('');
}

function resetProfileForm() {
    $('#profileForm')?.reset();
    if ($('#profileId')) $('#profileId').value = '';
    $('#profileFormTitle').textContent = 'Form Tambah Profil';
    $('#saveProfileBtn').textContent = 'Simpan Profil';
    $('#cancelEditProfile')?.classList.add('hidden');
}

function initProfile() {
    $('#cancelEditProfile')?.addEventListener('click', resetProfileForm);
    $('#toggleProfileForm')?.addEventListener('click', resetProfileForm);

    $('#profileForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = $('#profileId').value;
        const payload = {
            bio: $('#profileBio').value,
            phone: $('#profilePhone').value,
            address: $('#profileAddress').value,
        };

        try {
            await api(id ? `/profiles/${id}` : '/profiles', {
                method: id ? 'PATCH' : 'POST',
                body: JSON.stringify(payload),
            });
            resetProfileForm();
            await loadProfiles();
        } catch (err) {
            alert('Gagal menyimpan profil: ' + (err?.data?.message || err?.status || 'Cek Console F12'));
        }
    });

    $('#profileList')?.addEventListener('click', async (e) => {
        const editId = e.target.dataset.editProfile;
        if (editId) {
            const item = allProfiles.find((p) => String(p.id) === String(editId));
            if (!item) return;
            $('#profileId').value = item.id;
            $('#profileBio').value = item.bio || '';
            $('#profilePhone').value = item.phone || '';
            $('#profileAddress').value = item.address || '';
            $('#profileFormTitle').textContent = 'Edit Data Profil';
            $('#saveProfileBtn').textContent = 'Simpan Perubahan';
            $('#cancelEditProfile')?.classList.remove('hidden');
            $('#profileBio')?.focus();
            return;
        }

        const delId = e.target.dataset.deleteProfile;
        if (delId && confirm('Hapus data profil ini?')) {
            try {
                await api(`/profiles/${delId}`, { method: 'DELETE' });
                await loadProfiles();
            } catch (err) {
                alert('Gagal menghapus profil: ' + (err?.data?.message || err?.status || 'Error'));
            }
        }
    });

    loadProfiles().catch(console.error);
}


/* ==========================================================================
   4. HALAMAN ADMIN BADGE & REWARD (/admin)
   ========================================================================== */
let allBadges = [];
let badgeFilter = 'semua';

function renderBadges() {
    const list = $('#badgeList');
    if (!list) return;

    const filtered = allBadges.filter((b) => badgeFilter === 'semua' || (b.status || 'aktif').toLowerCase() === badgeFilter);
    if ($('#badgeCountText')) $('#badgeCountText').textContent = `${filtered.length} hasil`;
    if ($('#metricBadges'))   $('#metricBadges').textContent = allBadges.filter((b) => (b.status || 'aktif') === 'aktif').length;

    list.innerHTML = filtered.length === 0
        ? '<div class="col-span-full text-center py-8 text-sm text-slate-400 bg-white rounded-2xl border border-slate-200">Belum ada badge pada kategori ini.</div>'
        : filtered.map((b) => {
            const isAktif = (b.status || 'aktif').toLowerCase() === 'aktif';
            const pill = isAktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-slate-100 text-slate-500 border-slate-200';
            const iconClass = escapeHtml(b.icon && b.icon !== 'fa-solid fa-sparkles' ? b.icon : 'fa-solid fa-star');
            return `
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between mb-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 text-amber-500 flex items-center justify-center"><i class="${iconClass}"></i></div>
                            <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full border ${pill}">● ${isAktif ? 'Aktif' : 'Arsip'}</span>
                        </div>
                        <h4 class="text-base font-bold text-slate-900">${escapeHtml(b.name)}</h4>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">${escapeHtml(b.description || 'Belum ada syarat perolehan.')}</p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400 font-medium">Penerima</span>
                            <span class="font-bold text-slate-800">${Number(b.recipients_count || 0)} pengguna</span>
                        </div>
                        <div class="flex items-center gap-4 text-xs font-semibold">
                            <button data-edit-badge="${b.id}" class="text-blue-600 hover:underline">Edit syarat</button>
                            <button data-delete-badge="${b.id}" class="text-rose-600 hover:underline">Hapus</button>
                        </div>
                    </div>
                </div>`;
        }).join('');
}

async function loadBadges() {
    try {
        const res = await api('/badges');
        allBadges = res.data?.data || [];
        renderBadges();
    } catch (err) {
        if (err.status === 403 && $('#badgeList')) {
            $('#badgeList').innerHTML = '<p class="text-sm text-red-600 col-span-full">Akses admin diperlukan.</p>';
        }
    }
}

function initAdmin() {
    $('#openBadgeForm')?.addEventListener('click', () => {
        $('#badgeForm').reset();
        $('#badgeId').value = '';
        $('#badgeFormTitle').textContent = 'Buat Badge Baru';
        $('#badgeFormBox')?.classList.toggle('hidden');
    });

    $('#closeBadgeForm')?.addEventListener('click', () => $('#badgeFormBox')?.classList.add('hidden'));

    $$('.badge-filter-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            badgeFilter = btn.dataset.filter;
            $$('.badge-filter-btn').forEach((b) => {
                b.className = 'badge-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold text-slate-500 hover:bg-slate-50 transition';
            });
            btn.className = 'badge-filter-btn px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 transition';
            renderBadges();
        });
    });

    // CREATE & UPDATE Badge
    $('#badgeForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const id = fd.get('id');
        const payload = {
            name: fd.get('name'),
            description: fd.get('description'),
            icon: fd.get('icon') || 'fa-solid fa-star',
            points: Number(fd.get('points') || 0),
            status: fd.get('status') || 'aktif',
        };

        await api(id ? `/badges/${id}` : '/badges', {
            method: id ? 'PATCH' : 'POST',
            body: JSON.stringify(payload),
        });

        e.target.reset();
        $('#badgeId').value = '';
        $('#badgeFormBox')?.classList.add('hidden');
        await loadBadges();
    });

    // Buka Form Edit & Aksi DELETE Badge
    $('#badgeList')?.addEventListener('click', async (e) => {
        const editId = e.target.dataset.editBadge;
        if (editId) {
            const badge = allBadges.find((b) => String(b.id) === String(editId));
            if (!badge) return;
            $('#badgeFormTitle').textContent = 'Edit Syarat Badge';
            $('#badgeId').value = badge.id;
            $('#badgeName').value = badge.name || '';
            $('#badgeDescription').value = badge.description || '';
            $('#badgeIcon').value = badge.icon && badge.icon !== 'fa-solid fa-sparkles' ? badge.icon : 'fa-solid fa-star';
            $('#badgePoints').value = badge.points ?? 0;
            $('#badgeStatus').value = (badge.status || 'aktif').toLowerCase();
            $('#badgeFormBox')?.classList.remove('hidden');
            return;
        }

        const delId = e.target.dataset.deleteBadge;
        if (delId && confirm('Hapus badge ini?')) {
            await api(`/badges/${delId}`, { method: 'DELETE' });
            await loadBadges();
        }
    });

    loadBadges();
}
