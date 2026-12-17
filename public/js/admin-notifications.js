// admin-notifications.js — Admin: Manajemen Notifikasi (modul Naufal).
// Data dari API Laravel: /api/admin/notifications (khusus admin).
// Form dan konfirmasi memakai study-modal.js (showFormModal, showConfirmModal, showAlertModal).
(function () {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf-token"]');
  const body = document.getElementById('notifBody');
  const searchInput = document.getElementById('searchInput');

  const TYPES = [
    { value: 'pemeliharaan', label: 'Pemeliharaan sistem' },
    { value: 'info', label: 'Info platform' },
    { value: 'akademik', label: 'Info akademik' },
  ];
  const TARGETS = [
    { value: 'all', label: 'Semua pengguna' },
    { value: 'active', label: 'Pengguna aktif' },
    { value: 'mahasiswa', label: 'Mahasiswa' },
    { value: 'admin', label: 'Admin' },
  ];

  let items = [];
  let status = '';
  let searchTimer = null;

  async function request(path, method, payload) {
    const headers = { Accept: 'application/json' };
    if (payload) headers['Content-Type'] = 'application/json';
    if (csrf) headers['X-CSRF-TOKEN'] = csrf.content;

    const response = await fetch('/api' + path, {
      method: method || 'GET',
      headers: headers,
      credentials: 'same-origin',
      body: payload ? JSON.stringify(payload) : undefined,
    });

    if (response.status === 204) return null;

    let data = null;
    try {
      data = await response.json();
    } catch (error) {
      data = null;
    }

    if (!response.ok) {
      let message = (data && data.message) || 'Terjadi kesalahan pada server.';
      if (data && data.errors) {
        message = Object.keys(data.errors).map(function (f) { return data.errors[f].join(' '); }).join(' ');
      }
      const err = new Error(message);
      err.status = response.status;
      throw err;
    }
    return data;
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Jadwal dari API berupa ISO UTC, ditampilkan dalam jam lokal browser
  function formatSchedule(iso) {
    const d = new Date(iso);
    const date = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
    const time = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    return date + ' · ' + time;
  }

  // Nilai untuk <input type="datetime-local"> (jam lokal)
  function toLocalInput(iso) {
    const d = iso ? new Date(iso) : new Date(Date.now() + 60 * 60 * 1000);
    const pad = function (n) { return String(n).padStart(2, '0'); };
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
      + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }

  function typeLabel(value) {
    const found = TYPES.find(function (t) { return t.value === value; });
    return found ? found.label : value;
  }

  function renderStats(stats) {
    document.getElementById('statTotal').textContent = stats.total;
    document.getElementById('statSent').textContent = stats.sent_this_month;
    document.getElementById('statSentNote').textContent =
      'Kepada ' + Number(stats.sent_this_month_recipients).toLocaleString('id-ID') + ' pengguna';
    document.getElementById('statScheduled').textContent = String(stats.scheduled).padStart(2, '0');
    document.getElementById('statUsers').textContent = Number(stats.total_users).toLocaleString('id-ID');
  }

  function renderRows() {
    document.getElementById('resultCount').textContent = items.length + ' hasil';

    if (!items.length) {
      body.innerHTML = '<tr><td colspan="5" class="table-message">Belum ada notifikasi.</td></tr>';
      return;
    }

    body.innerHTML = items.map(function (n) {
      const sent = n.status === 'terkirim';
      return '<tr data-id="' + n.id + '">'
        + '<td data-label="Pesan"><p class="msg-title">' + escapeHtml(n.title)
        +   '<span class="msg-type">' + escapeHtml(typeLabel(n.type)) + '</span></p>'
        +   '<p class="msg-body">' + escapeHtml(n.message) + '</p></td>'
        + '<td data-label="Penerima">' + escapeHtml(n.target_label) + '</td>'
        + '<td data-label="Jadwal">' + escapeHtml(formatSchedule(n.scheduled_at)) + '</td>'
        + '<td data-label="Status"><span class="status-chip status-chip--' + n.status + '">'
        +   (sent ? 'Terkirim' : 'Terjadwal') + '</span></td>'
        + '<td><div class="row-actions">'
        +   '<button type="button" class="link-btn link-btn--edit" data-action="edit"'
        +     (sent ? ' disabled title="Notifikasi yang sudah terkirim tidak dapat diubah"' : '') + '>Edit</button>'
        +   '<button type="button" class="link-btn link-btn--delete" data-action="delete">Hapus</button>'
        + '</div></td>'
        + '</tr>';
    }).join('');
  }

  async function load() {
    const params = new URLSearchParams();
    if (status) params.set('status', status);
    if (searchInput.value.trim()) params.set('q', searchInput.value.trim());

    const result = await request('/admin/notifications' + (params.toString() ? '?' + params : ''));
    items = result.data;
    renderStats(result.stats);
    renderRows();
  }

  function formFields(n) {
    const item = n || {};
    return [
      { name: 'title', label: 'Judul', type: 'text', required: true, value: item.title || '',
        placeholder: 'contoh: Pemeliharaan terjadwal' },
      { name: 'message', label: 'Isi pesan', type: 'textarea', required: true, value: item.message || '' },
      { name: 'type', label: 'Tipe', type: 'select', required: true, value: item.type || 'info', options: TYPES },
      { name: 'target', label: 'Penerima', type: 'select', required: true, value: item.target || 'all', options: TARGETS },
      { name: 'scheduled_at', label: 'Jadwal kirim', type: 'datetime-local', required: true,
        value: toLocalInput(item.scheduled_at) },
    ];
  }

  function payload(data) {
    return {
      title: data.title,
      message: data.message,
      type: data.type,
      target: data.target,
      // jam lokal dari form diubah ke UTC sebelum dikirim
      scheduled_at: data.scheduled_at ? new Date(data.scheduled_at).toISOString() : '',
    };
  }

  async function run(action, successMessage, type) {
    try {
      await action();
      await load();
      if (typeof showToast === 'function') showToast(successMessage, { type: type || 'success' });
    } catch (error) {
      await showAlertModal({ type: 'error', title: 'Gagal', message: error.message });
    }
  }

  document.getElementById('btnCreate').addEventListener('click', async function () {
    const data = await showFormModal({ title: 'Buat Notifikasi', fields: formFields(null), submitLabel: 'Simpan' });
    if (!data) return;
    await run(function () {
      return request('/admin/notifications', 'POST', payload(data));
    }, 'Notifikasi berhasil dijadwalkan.');
  });

  body.addEventListener('click', async function (e) {
    const button = e.target.closest('button[data-action]');
    if (!button || button.disabled) return;
    const id = parseInt(button.closest('tr').dataset.id, 10);
    const item = items.find(function (n) { return n.id === id; });
    if (!item) return;

    if (button.dataset.action === 'edit') {
      const data = await showFormModal({ title: 'Edit Notifikasi', fields: formFields(item), submitLabel: 'Simpan' });
      if (!data) return;
      await run(function () {
        return request('/admin/notifications/' + id, 'PATCH', payload(data));
      }, 'Notifikasi berhasil diperbarui.');
      return;
    }

    const ok = await showConfirmModal({
      title: 'Hapus notifikasi?',
      message: '"' + item.title + '" akan dihapus permanen.',
      confirmLabel: 'Hapus',
      danger: true,
    });
    if (!ok) return;
    await run(function () {
      return request('/admin/notifications/' + id, 'DELETE');
    }, 'Notifikasi berhasil dihapus.', 'danger');
  });

  document.querySelector('.filter-tabs').addEventListener('click', function (e) {
    const tab = e.target.closest('.filter-tab');
    if (!tab) return;
    status = tab.dataset.status;
    document.querySelectorAll('.filter-tab').forEach(function (t) {
      t.classList.toggle('active', t === tab);
    });
    load().catch(showLoadError);
  });

  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { load().catch(showLoadError); }, 300);
  });

  function showLoadError(error) {
    body.innerHTML = '<tr><td colspan="5" class="table-message">Gagal memuat data: '
      + escapeHtml(error.message) + '</td></tr>';
  }

  load().catch(showLoadError);
})();
