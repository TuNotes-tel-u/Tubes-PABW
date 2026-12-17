// detail-study-list.js — halaman Detail Study List (modul Naufal).
// Data dari API Laravel:
//   /api/study-list/{course}          -> info mata kuliah (Edit Course Info)
//   /api/study-list/{course}/entries  -> tab Notes (type=note) dan Homework (type=homework)
// Form dan konfirmasi memakai study-modal.js (showFormModal, showConfirmModal, showAlertModal).
(function () {
  'use strict';

  const courseId = window.DETAIL_STUDY_LIST.courseId;
  const csrf = document.querySelector('meta[name="csrf-token"]');
  const base = '/study-list/' + courseId;

  const els = {
    message: document.getElementById('pageMessage'),
    card: document.getElementById('courseCard'),
    tabs: document.getElementById('tabs'),
    section: document.getElementById('entriesSection'),
    list: document.getElementById('entriesList'),
    title: document.getElementById('entriesTitle'),
    addLabel: document.getElementById('btnAddEntryLabel'),
  };

  let course = null;
  let entries = [];
  let activeTab = 'note';

  // -- Pemanggil API: selalu JSON, error dilempar dengan pesan dari server --
  async function request(path, method, body) {
    const headers = { Accept: 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    if (csrf) headers['X-CSRF-TOKEN'] = csrf.content;

    const response = await fetch('/api' + path, {
      method: method || 'GET',
      headers: headers,
      credentials: 'same-origin',
      body: body ? JSON.stringify(body) : undefined,
    });

    if (response.status === 204) return null;

    let data = null;
    try {
      data = await response.json();
    } catch (error) {
      data = null;
    }

    if (!response.ok) {
      const err = new Error(errorMessage(data));
      err.status = response.status;
      throw err;
    }
    return data;
  }

  function errorMessage(data) {
    if (data && data.errors) {
      return Object.keys(data.errors)
        .map(function (field) { return data.errors[field].join(' '); })
        .join(' ');
    }
    return (data && data.message) || 'Terjadi kesalahan pada server.';
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // "2026-10-15" -> "October 15, 2026" (format sama seperti desain)
  function formatDate(value) {
    if (!value) return '';
    const parts = String(value).slice(0, 10).split('-');
    const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    return date.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
  }

  function today() {
    const d = new Date();
    const pad = function (n) { return String(n).padStart(2, '0'); };
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function setValue(id, value, emptyText) {
    const el = document.getElementById(id);
    el.textContent = value || emptyText;
    el.classList.toggle('info-value--empty', !value);
  }

  // ---------------- Info mata kuliah ----------------
  function renderCourse() {
    document.title = 'TuNotes | ' + course.name;
    document.getElementById('courseName').textContent = course.name;

    const sub = [course.code, course.semester ? course.semester.nama : null].filter(Boolean).join(' • ');
    document.getElementById('courseSub').textContent = sub;

    const status = document.getElementById('courseStatus');
    const done = course.status === 'completed';
    status.className = 'status-pill ' + (done ? 'status-pill--completed' : 'status-pill--active');
    status.innerHTML = done
      ? '<i class="fa-solid fa-flag-checkered"></i> Completed'
      : '<i class="fa-solid fa-circle-check"></i> Active';

    setValue('courseLecturer', course.lecturer_name, 'Belum diisi');
    setValue('courseLocation', course.location, 'Belum diisi');
    setValue('courseStart', formatDate(course.start_date), 'Belum diisi');

    const link = document.getElementById('courseLink');
    if (course.link) {
      link.href = course.link;
      link.textContent = course.link;
      document.getElementById('courseLinkRow').hidden = false;
    } else {
      document.getElementById('courseLinkRow').hidden = true;
    }
  }

  async function loadCourse() {
    course = await request(base);
    renderCourse();
  }

  async function editCourse() {
    if (!course) return;

    let semesters = [];
    try {
      semesters = await request('/semesters');
    } catch (error) {
      semesters = course.semester ? [course.semester] : [];
    }

    const data = await showFormModal({
      title: 'Edit Course Info',
      fields: [
        { name: 'name', label: 'Nama Mata Kuliah', type: 'text', required: true, value: course.name },
        { name: 'code', label: 'Kode Mata Kuliah', type: 'text', required: true, value: course.code || '' },
        { name: 'semester_id', label: 'Semester', type: 'select', required: true,
          value: String(course.semester_id || ''),
          options: semesters.map(function (s) { return { value: String(s.id), label: s.nama }; }) },
        { name: 'sks', label: 'SKS (1 sampai 6)', type: 'number', required: true, value: course.sks || 3 },
        { name: 'lecturer_name', label: 'Dosen Pengajar', type: 'text', value: course.lecturer_name || '' },
        { name: 'location', label: 'Lokasi / Ruangan', type: 'text', value: course.location || '',
          placeholder: 'contoh: Ruang A-204, Gedung 3' },
        { name: 'start_date', label: 'Tanggal Mulai', type: 'date', value: course.start_date || '' },
        { name: 'link', label: 'Link Kelas (opsional)', type: 'url', value: course.link || '',
          placeholder: 'https://...' },
        { name: 'status', label: 'Status', type: 'select', value: course.status || 'active',
          options: [{ value: 'active', label: 'Active' }, { value: 'completed', label: 'Completed' }] },
      ],
      submitLabel: 'Simpan',
    });
    if (!data) return;

    await run(async function () {
      course = await request(base, 'PATCH', {
        name: data.name,
        code: data.code,
        semester_id: parseInt(data.semester_id, 10),
        sks: data.sks,
        lecturer_name: data.lecturer_name || null,
        location: data.location || null,
        start_date: data.start_date || null,
        link: data.link || null,
        status: data.status,
      });
      // PATCH tidak mengirim relasi semester, jadi ambil ulang untuk subjudul
      await loadCourse();
    }, 'Info mata kuliah berhasil diperbarui.');
  }

  // ---------------- Notes & Homework ----------------
  function homeworkChip(entry) {
    if (entry.is_done) return '<span class="hw-chip hw-chip--done">Selesai</span>';
    if (entry.entry_date < today()) return '<span class="hw-chip hw-chip--late">Terlambat</span>';
    return '<span class="hw-chip hw-chip--todo">Belum dikerjakan</span>';
  }

  function renderEntry(entry) {
    const isHomework = entry.type === 'homework';
    const dateText = (isHomework ? 'Deadline: ' : '') + formatDate(entry.entry_date);

    return '<article class="entry-card' + (isHomework && entry.is_done ? ' entry-card--done' : '') + '"'
      + ' data-entry-id="' + entry.id + '">'
      + '<div class="entry-top">'
      +   '<span class="entry-date"><span class="info-icon"><i class="fa-solid fa-calendar"></i></span>'
      +   escapeHtml(dateText) + (isHomework ? homeworkChip(entry) : '') + '</span>'
      +   '<span class="entry-actions">'
      +     '<button type="button" data-action="edit" title="Edit" aria-label="Edit"><i class="fa-solid fa-pen"></i></button>'
      +     '<button type="button" data-action="delete" title="Hapus" aria-label="Hapus"><i class="fa-solid fa-trash"></i></button>'
      +   '</span>'
      + '</div>'
      + '<h3 class="entry-title">' + escapeHtml(entry.title) + '</h3>'
      + (entry.content ? '<p class="entry-content">' + escapeHtml(entry.content) + '</p>' : '')
      + (isHomework
        ? '<label class="hw-toggle"><input type="checkbox" data-action="toggle"' + (entry.is_done ? ' checked' : '') + '> Tandai selesai</label>'
        : '')
      + '</article>';
  }

  function renderEntries() {
    const isHomework = activeTab === 'homework';
    els.title.textContent = isHomework ? 'Course Homework' : 'Course Notes';
    els.addLabel.textContent = isHomework ? 'Add Homework' : 'Add Note';

    els.tabs.querySelectorAll('.tab').forEach(function (tab) {
      const active = tab.dataset.tab === activeTab;
      tab.classList.toggle('active', active);
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    if (!entries.length) {
      els.list.innerHTML = '<div class="empty-state">'
        + (isHomework ? 'Belum ada tugas untuk mata kuliah ini.' : 'Belum ada catatan untuk mata kuliah ini.')
        + '</div>';
      return;
    }
    els.list.innerHTML = entries.map(renderEntry).join('');
  }

  async function loadEntries() {
    entries = await request(base + '/entries?type=' + activeTab);
    renderEntries();
  }

  function entryFields(entry) {
    const e = entry || {};
    const isHomework = activeTab === 'homework';
    return [
      { name: 'title', label: isHomework ? 'Judul Tugas' : 'Judul Catatan', type: 'text', required: true,
        value: e.title || '', placeholder: isHomework ? 'contoh: Latihan soal turunan' : 'contoh: Introduction to Limits' },
      { name: 'entry_date', label: isHomework ? 'Deadline' : 'Tanggal', type: 'date', required: true,
        value: e.entry_date || today() },
      { name: 'content', label: isHomework ? 'Keterangan (opsional)' : 'Isi Catatan', type: 'textarea',
        value: e.content || '' },
    ];
  }

  async function addEntry() {
    const isHomework = activeTab === 'homework';
    const data = await showFormModal({
      title: isHomework ? 'Tambah Homework' : 'Tambah Note',
      fields: entryFields(null),
      submitLabel: 'Tambah',
    });
    if (!data) return;

    await run(function () {
      return request(base + '/entries', 'POST', {
        type: activeTab,
        title: data.title,
        entry_date: data.entry_date,
        content: data.content || null,
      });
    }, (isHomework ? 'Homework' : 'Note') + ' berhasil ditambahkan.');
  }

  async function editEntry(entry) {
    const data = await showFormModal({
      title: entry.type === 'homework' ? 'Edit Homework' : 'Edit Note',
      fields: entryFields(entry),
      submitLabel: 'Simpan',
    });
    if (!data) return;

    await run(function () {
      return request(base + '/entries/' + entry.id, 'PATCH', {
        title: data.title,
        entry_date: data.entry_date,
        content: data.content || null,
      });
    }, 'Perubahan berhasil disimpan.');
  }

  async function deleteEntry(entry) {
    const ok = await showConfirmModal({
      title: entry.type === 'homework' ? 'Hapus Homework?' : 'Hapus Note?',
      message: '"' + entry.title + '" akan dihapus permanen.',
      confirmLabel: 'Hapus',
      danger: true,
    });
    if (!ok) return;

    await run(function () {
      return request(base + '/entries/' + entry.id, 'DELETE');
    }, 'Berhasil dihapus.', 'danger');
  }

  async function toggleEntry(entry, checked) {
    await run(function () {
      return request(base + '/entries/' + entry.id, 'PATCH', { is_done: checked });
    }, checked ? 'Homework ditandai selesai.' : 'Homework ditandai belum selesai.');
  }

  async function run(action, successMessage, successType) {
    try {
      await action();
      await loadEntries();
      if (successMessage && typeof showToast === 'function') {
        showToast(successMessage, { type: successType || 'success' });
      }
    } catch (error) {
      await showAlertModal({ type: 'error', title: 'Gagal', message: error.message });
      loadEntries().catch(function () {});
    }
  }

  // ---------------- Event ----------------
  document.getElementById('btnEditCourse').addEventListener('click', editCourse);
  document.getElementById('btnAddEntry').addEventListener('click', addEntry);

  els.tabs.addEventListener('click', function (e) {
    const tab = e.target.closest('.tab');
    if (!tab || tab.dataset.tab === activeTab) return;
    activeTab = tab.dataset.tab;
    entries = [];
    els.list.innerHTML = '<p class="page-message">Memuat...</p>';
    loadEntries().catch(function (error) {
      els.list.innerHTML = '<p class="page-message page-message--error">' + escapeHtml(error.message) + '</p>';
    });
  });

  els.list.addEventListener('click', function (e) {
    const button = e.target.closest('button[data-action]');
    if (!button) return;
    const id = parseInt(button.closest('.entry-card').dataset.entryId, 10);
    const entry = entries.find(function (item) { return item.id === id; });
    if (!entry) return;
    if (button.dataset.action === 'edit') editEntry(entry);
    if (button.dataset.action === 'delete') deleteEntry(entry);
  });

  els.list.addEventListener('change', function (e) {
    if (e.target.dataset.action !== 'toggle') return;
    const id = parseInt(e.target.closest('.entry-card').dataset.entryId, 10);
    const entry = entries.find(function (item) { return item.id === id; });
    if (entry) toggleEntry(entry, e.target.checked);
  });

  // ---------------- Mulai ----------------
  (async function init() {
    try {
      await loadCourse();
      await loadEntries();
      els.message.hidden = true;
      els.card.hidden = false;
      els.tabs.hidden = false;
      els.section.hidden = false;
    } catch (error) {
      els.message.textContent = error.status === 404
        ? 'Mata kuliah tidak ditemukan.'
        : 'Gagal memuat data: ' + error.message;
      els.message.classList.add('page-message--error');
    }
  })();
})();
