(function () {
    const tbody = document.getElementById('notesTableBody');
    const searchInput = document.getElementById('searchInput');
    const showingText = document.getElementById('showingText');

    if (!tbody) {
        return;
    }

    const category = (window.TUNOTES && window.TUNOTES.category) || '';
    const DEFAULT_AVATAR = '/images/user1.png';

    let notes = [];
    let keyword = '';

    const FILE_ICON = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">'
        + '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>'
        + '<polyline points="14 2 14 8 20 8"></polyline></svg>';

    function el(tag, className, text) {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text != null) {
            node.textContent = text;
        }

        return node;
    }

    function stateRow(message) {
        tbody.innerHTML = '';
        const row = document.createElement('tr');
        const cell = el('td', 'table-state', message);
        cell.colSpan = 5;
        row.appendChild(cell);
        tbody.appendChild(row);
    }

    function formatSize(bytes) {
        const size = Number(bytes) || 0;

        if (size >= 1024 * 1024) {
            return (size / (1024 * 1024)).toFixed(1) + ' MB';
        }

        return Math.max(1, Math.round(size / 1024)) + ' KB';
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        const date = new Date(value);

        if (isNaN(date.getTime())) {
            return String(value);
        }

        return date.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    function iconClass(type) {
        switch (String(type || '').toLowerCase()) {
            case 'pdf':
                return 'icon-pdf';
            case 'doc':
            case 'docx':
                return 'icon-word';
            case 'ppt':
            case 'pptx':
                return 'icon-ppt';
            default:
                return 'icon-excel';
        }
    }

    function renderRow(note) {
        const row = document.createElement('tr');
        row.dataset.noteId = note.id;
        row.dataset.search = [note.display_title, note.file_name, note.course_name, note.lecturer_name]
            .filter(Boolean).join(' ').toLowerCase();

        // Document
        const docCell = document.createElement('td');
        const docInfo = el('div', 'doc-info');
        const icon = el('div', 'file-icon ' + iconClass(note.file_type));
        icon.innerHTML = FILE_ICON;
        const docText = document.createElement('div');
        docText.appendChild(el('div', 'doc-name', note.display_title || note.file_name || '-'));
        docText.appendChild(el('div', 'doc-file', (note.file_name || '-') + ' • ' + formatSize(note.file_size)));
        docInfo.appendChild(icon);
        docInfo.appendChild(docText);
        docCell.appendChild(docInfo);

        // Course Name
        const courseCell = document.createElement('td');
        courseCell.appendChild(el('span', 'course-name', note.course_name || '-'));

        // Lecturer
        const lecturerCell = document.createElement('td');
        const lecturerInfo = el('div', 'lecturer-info');
        const avatar = document.createElement('img');
        avatar.className = 'avatar';
        avatar.src = DEFAULT_AVATAR;
        avatar.alt = '';
        lecturerInfo.appendChild(avatar);
        lecturerInfo.appendChild(el('span', 'lecturer-name', note.lecturer_name || '-'));
        lecturerCell.appendChild(lecturerInfo);

        // Date
        const dateCell = document.createElement('td');
        dateCell.appendChild(el('span', 'text-date', formatDate(note.created_at)));

        // Actions
        const actionCell = document.createElement('td');
        const actions = el('div', 'action-buttons');
        const update = el('a', 'btn-action btn-update', 'Update');
        update.href = '/notes/' + encodeURIComponent(note.id) + '/edit';
        actions.appendChild(update);

        if (note.file_path) {
            const view = el('a', 'btn-action btn-download', 'View');
            view.href = '/' + String(note.file_path).replace(/^\/+/, '');
            view.target = '_blank';
            view.rel = 'noopener';
            actions.appendChild(view);
        }

        const remove = el('button', 'btn-action btn-delete', 'Delete');
        remove.type = 'button';
        remove.dataset.deleteNote = note.id;
        actions.appendChild(remove);
        actionCell.appendChild(actions);

        row.appendChild(docCell);
        row.appendChild(courseCell);
        row.appendChild(lecturerCell);
        row.appendChild(dateCell);
        row.appendChild(actionCell);

        return row;
    }

    function applySearch() {
        const rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-note-id]'));
        let visible = 0;

        rows.forEach(function (row) {
            const matches = (row.dataset.search || '').includes(keyword);
            row.style.display = matches ? '' : 'none';

            if (matches) {
                visible += 1;
            }
        });

        if (showingText) {
            showingText.textContent = keyword
                ? 'Menampilkan ' + visible + ' dari ' + notes.length + ' catatan'
                : 'Menampilkan ' + notes.length + ' catatan';
        }
    }

    function render() {
        tbody.innerHTML = '';

        if (!notes.length) {
            stateRow('Belum ada catatan pada kategori ' + category + '.');

            if (showingText) {
                showingText.textContent = 'Menampilkan 0 catatan';
            }

            return;
        }

        notes.forEach(function (note) {
            tbody.appendChild(renderRow(note));
        });

        applySearch();
    }

    async function loadNotes() {
        stateRow('Memuat catatan...');

        try {
            const response = await window.TuNotesAPI.get('/notes?mine=1&category=' + encodeURIComponent(category));
            notes = (response && response.data) || [];
            render();
        } catch (error) {
            stateRow('Gagal memuat catatan. Silakan muat ulang halaman.');
            alert(error.message);
        }
    }

    async function deleteNote(note) {
        const title = note.display_title || note.file_name || 'catatan ini';

        const confirmed = typeof window.showConfirmModal === 'function'
            ? await window.showConfirmModal({
                title: 'Hapus Note?',
                message: 'Apakah note "' + title + '" ini benar akan Anda hapus?',
                confirmLabel: 'Hapus',
                danger: true,
            })
            : window.confirm('Apakah note "' + title + '" ini benar akan Anda hapus?');

        if (!confirmed) {
            return;
        }

        try {
            await window.TuNotesAPI.destroy(note.id);

            notes = notes.filter(function (item) {
                return String(item.id) !== String(note.id);
            });

            render();

            if (window.showToast) {
                window.showToast('Note "' + title + '" berhasil dihapus.', { type: 'danger' });
            }
        } catch (error) {
            if (window.showAlertModal) {
                await window.showAlertModal({
                    type: 'error',
                    title: 'Gagal menghapus note',
                    message: error.message,
                });
            } else {
                alert(error.message);
            }
        }
    }

    tbody.addEventListener('click', function (event) {
        const button = event.target.closest('[data-delete-note]');

        if (!button) {
            return;
        }

        const note = notes.find(function (item) {
            return String(item.id) === button.dataset.deleteNote;
        });

        if (note) {
            deleteNote(note);
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            keyword = searchInput.value.toLowerCase().trim();
            applySearch();
        });
    }

    loadNotes();

    // Notifikasi hijau setelah update catatan (dialihkan dari halaman edit).
    if (window.TuNotesFlash) {
        window.TuNotesFlash.show();
    }
})();
