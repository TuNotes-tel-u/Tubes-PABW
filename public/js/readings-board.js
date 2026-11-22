(function () {
    const grid = document.getElementById('boardGrid');

    if (!grid) {
        return;
    }

    const COLUMNS = {
        unread: { label: 'Belum Dibaca', tag: 'blue', bar: 'blue', empty: 'Belum ada catatan yang menunggu dibaca.' },
        learning: { label: 'Sedang Dipelajari', tag: 'orange', bar: 'orange', empty: 'Belum ada catatan yang sedang dipelajari.' },
        done: { label: 'Selesai', tag: 'green', bar: 'green', empty: 'Belum ada catatan yang selesai.' },
    };

    const searchInput = document.getElementById('searchInput');
    const targetFilter = document.getElementById('targetFilter');
    const errorBox = document.getElementById('boardError');
    const banner = document.getElementById('aiBanner');
    let board = null;
    let notesCache = null;

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatShortDate(isoDate) {
        if (!isoDate) {
            return '';
        }

        const date = new Date(isoDate + 'T00:00:00');

        if (isNaN(date.getTime())) {
            return '';
        }

        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    function formatDate(isoDate) {
        return isoDate ? 'Target: ' + formatShortDate(isoDate) : 'Tanpa target';
    }

    function todayIso() {
        const now = new Date();
        const offset = now.getTimezoneOffset();
        return new Date(now.getTime() - offset * 60000).toISOString().slice(0, 10);
    }

    function cardHtml(item) {
        const meta = COLUMNS[item.group] || COLUMNS.unread;
        const progress = Math.max(0, Math.min(100, Number(item.progress) || 0));
        const title = escapeHtml(item.note_title);

        const doneBlock = item.group === 'done'
            ? '<div class="card-status-done">'
                + '<i class="ai-check-circle"></i>'
                + '<span>Selesai dibaca</span>'
                + '<span class="date">' + escapeHtml(formatShortDate(item.updated_at)) + '</span>'
              + '</div>'
            : '';

        return '<article class="note-card"'
            + ' data-reading-id="' + escapeHtml(item.id) + '"'
            + ' data-title="' + title.toLowerCase() + '"'
            + ' data-target="' + escapeHtml(item.target_date || '') + '"'
            + ' data-progress="' + progress + '">'
            + '<div class="card-top">'
                + '<h4>' + title + '</h4>'
                + '<span class="author">' + escapeHtml(formatDate(item.target_date)) + '</span>'
            + '</div>'
            + '<div class="card-tags">'
                + '<span class="tag ' + meta.tag + '">' + meta.label + '</span>'
                + '<span class="rating">' + progress + '%</span>'
            + '</div>'
            + '<div class="card-progress">'
                + '<div class="progress-info">'
                    + '<span>Progress belajar</span>'
                    + '<span>' + progress + '%</span>'
                + '</div>'
                + '<div class="progress-bar-bg">'
                    + '<div class="progress-bar-fill ' + meta.bar + '" style="width: ' + progress + '%;"></div>'
                + '</div>'
            + '</div>'
            + doneBlock
            + '<div class="card-actions">'
                + '<button type="button" class="btn-detail" data-edit-reading="' + escapeHtml(item.id) + '">Perbarui</button>'
                + '<button type="button" class="btn-delete" data-delete-reading="' + escapeHtml(item.id) + '">Hapus</button>'
            + '</div>'
            + '</article>';
    }

    function render() {
        Object.keys(COLUMNS).forEach(function (key) {
            const column = grid.querySelector('[data-column="' + key + '"]');
            const items = (board.groups && board.groups[key]) || [];

            column.querySelector('.column-content').innerHTML = items.map(cardHtml).join('');
            column.querySelector('[data-count]').textContent = items.length;

            const empty = column.querySelector('[data-empty]');
            empty.textContent = COLUMNS[key].empty;
        });

        document.getElementById('statTotal').textContent = board.stats.total;
        document.getElementById('statCompleted').textContent = board.stats.completed;
        document.getElementById('statWeekly').textContent = board.stats.weekly_target;

        if (board.recommendation) {
            document.getElementById('aiTitle').textContent = board.recommendation.note_title;
            banner.hidden = false;
        } else {
            banner.hidden = true;
        }

        applyFilter();
    }

    function startOfWeek(date) {
        const d = new Date(date);
        const day = (d.getDay() + 6) % 7; // Senin = 0

        d.setDate(d.getDate() - day);
        d.setHours(0, 0, 0, 0);

        return d;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const thisWeekStart = startOfWeek(today);
    const thisWeekEnd = new Date(thisWeekStart);
    thisWeekEnd.setDate(thisWeekEnd.getDate() + 6);
    thisWeekEnd.setHours(23, 59, 59, 999);

    const nextWeekStart = new Date(thisWeekStart);
    nextWeekStart.setDate(nextWeekStart.getDate() + 7);
    const nextWeekEnd = new Date(nextWeekStart);
    nextWeekEnd.setDate(nextWeekEnd.getDate() + 6);
    nextWeekEnd.setHours(23, 59, 59, 999);

    function matchesTarget(card, filter) {
        if (filter === 'all') {
            return true;
        }

        const raw = card.dataset.target;

        if (!raw) {
            return false;
        }

        const target = new Date(raw + 'T00:00:00');

        if (filter === 'this_week') {
            return target >= thisWeekStart && target <= thisWeekEnd;
        }

        if (filter === 'next_week') {
            return target >= nextWeekStart && target <= nextWeekEnd;
        }

        if (filter === 'overdue') {
            return target < today && Number(card.dataset.progress) < 100;
        }

        return true;
    }

    function applyFilter() {
        if (!board) {
            return;
        }

        const keyword = (searchInput.value || '').trim().toLowerCase();
        const filter = targetFilter.value;

        grid.querySelectorAll('.board-column').forEach(function (column) {
            let visible = 0;

            column.querySelectorAll('.note-card').forEach(function (card) {
                const show = card.dataset.title.includes(keyword) && matchesTarget(card, filter);

                card.style.display = show ? '' : 'none';

                if (show) {
                    visible += 1;
                }
            });

            column.querySelector('[data-count]').textContent = visible;
            column.querySelector('[data-empty]').hidden = visible !== 0;
        });
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = '';
    }

    async function loadBoard() {
        try {
            const response = await window.TuNotesAPI.get('/readings/board');
            board = response.data;
            errorBox.style.display = 'none';
            render();
        } catch (error) {
            showError(error.message);
        }
    }

    function allReadings() {
        if (!board || !board.groups) {
            return [];
        }

        return Object.keys(COLUMNS).reduce(function (items, key) {
            return items.concat(board.groups[key] || []);
        }, []);
    }

    function findReading(id) {
        return allReadings().find(function (item) {
            return String(item.id) === String(id);
        }) || null;
    }

    function normalizeStatus(raw) {
        const status = String(raw || '').toLowerCase().trim();

        if (['completed', 'selesai', 'done'].indexOf(status) !== -1) {
            return 'Completed';
        }

        if (['in progress', 'sedang dipelajari', 'learning', 'reading'].indexOf(status) !== -1) {
            return 'In Progress';
        }

        return 'Not Started';
    }

    async function loadNotes() {
        if (notesCache) {
            return notesCache;
        }

        try {
            const response = await window.TuNotesAPI.get('/notes?mine=1');
            notesCache = (response && response.data) || [];
        } catch (error) {
            notesCache = [];
        }

        return notesCache;
    }

    async function titleField(currentTitle) {
        const notes = await loadNotes();
        const current = currentTitle || '';

        if (!notes.length) {
            return {
                name: 'note_title',
                label: 'Judul Catatan',
                type: 'text',
                required: true,
                value: current,
                placeholder: 'Masukkan judul catatan (belum ada catatan terunggah)',
            };
        }

        const options = [{ value: '', label: 'Pilih catatan yang sudah diunggah' }];
        const used = {};

        notes.forEach(function (note) {
            const value = note.title || note.file_name;
            const label = note.course_name ? value + ' — ' + note.course_name : value;

            if (!value || used[value]) {
                return;
            }

            used[value] = true;
            options.push({ value: value, label: label });
        });

        if (current && !used[current]) {
            options.push({ value: current, label: current });
        }

        return {
            name: 'note_title',
            label: 'Judul Catatan',
            type: 'select',
            required: true,
            value: current,
            options: options,
        };
    }

    async function openReadingModal(reading) {
        if (typeof window.showFormModal !== 'function') {
            return;
        }

        const fields = [
            await titleField(reading ? reading.note_title : ''),
            {
                name: 'status',
                label: 'Status Belajar',
                type: 'select',
                value: normalizeStatus(reading ? reading.status : ''),
                options: [
                    { value: 'Not Started', label: 'Belum Dibaca' },
                    { value: 'In Progress', label: 'Sedang Dipelajari' },
                    { value: 'Completed', label: 'Selesai' },
                ],
            },
            {
                // Preview read-only yang ikut berubah saat status diganti.
                name: 'progress_preview',
                label: 'Progress (%)',
                type: 'static',
                source: 'status',
                map: {
                    'Not Started': '0%',
                    'In Progress': '50%',
                    'Completed': '100%',
                },
                text: '0%',
                hint: 'Terisi otomatis dari Status Belajar.',
            },
            {
                name: 'target_date',
                label: 'Target Tanggal',
                type: 'date',
                required: true,
                value: reading && reading.target_date ? reading.target_date : todayIso(),
            },
        ];

        const data = await window.showFormModal({
            title: reading ? 'Perbarui Notes Read' : 'Tambah Notes Read',
            fields: fields,
            submitLabel: reading ? 'Simpan Perubahan' : 'Tambah',
        });

        if (!data) {
            return;
        }

        const noteTitle = String(data.note_title || '').trim();

        if (!noteTitle) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal',
                message: 'Pilih atau isi judul catatan terlebih dahulu.',
            });
            return;
        }

        if (!data.target_date) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal',
                message: 'Target tanggal wajib diisi.',
            });
            return;
        }

        // Progress tidak dikirim: server menghitungnya otomatis dari status belajar.
        const payload = {
            note_title: noteTitle,
            status: String(data.status || 'Not Started'),
            target_date: String(data.target_date),
        };

        try {
            if (reading) {
                await window.TuNotesAPI.updateReading(reading.id, payload);
            } else {
                await window.TuNotesAPI.storeReading(payload);
            }

            await loadBoard();

            if (window.showToast) {
                window.showToast(
                    reading
                        ? 'Notes Read "' + noteTitle + '" berhasil diperbarui.'
                        : 'Notes Read "' + noteTitle + '" berhasil ditambahkan.',
                    { type: 'success' }
                );
            }
        } catch (error) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal',
                message: errorMessage(error),
            });
        }
    }

    function errorMessage(error) {
        const data = error && error.data;

        if (data && data.errors) {
            return Object.keys(data.errors).map(function (field) {
                return data.errors[field].join(' ');
            }).join(' ');
        }

        return (error && error.message) || 'Terjadi kesalahan pada server.';
    }

    document.querySelectorAll('[data-add-reading]').forEach(function (button) {
        button.addEventListener('click', function () {
            openReadingModal(null);
        });
    });

    document.getElementById('aiLink').addEventListener('click', function () {
        if (board && board.recommendation) {
            openReadingModal(board.recommendation);
        }
    });

    grid.addEventListener('click', async function (event) {
        const editButton = event.target.closest('[data-edit-reading]');

        if (editButton) {
            const reading = findReading(editButton.dataset.editReading);

            if (reading) {
                await openReadingModal(reading);
            }

            return;
        }

        const deleteButton = event.target.closest('[data-delete-reading]');

        if (!deleteButton) {
            return;
        }

        const reading = findReading(deleteButton.dataset.deleteReading);

        if (!reading || typeof window.showConfirmModal !== 'function') {
            return;
        }

        const confirmed = await window.showConfirmModal({
            title: 'Hapus Notes Read?',
            message: '"' + reading.note_title + '" akan dihapus dari papan Notes Read. Catatan aslinya di My Notes tetap ada.',
            confirmLabel: 'Hapus',
            danger: true,
        });

        if (!confirmed) {
            return;
        }

        try {
            await window.TuNotesAPI.destroyReading(reading.id);
            await loadBoard();

            if (window.showToast) {
                window.showToast('Notes Read "' + reading.note_title + '" berhasil dihapus.', { type: 'danger' });
            }
        } catch (error) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal',
                message: errorMessage(error),
            });
        }
    });

    searchInput.addEventListener('input', applyFilter);
    targetFilter.addEventListener('change', applyFilter);

    loadBoard();
})();
