(function () {
    const grid = document.getElementById('notesGrid');
    const searchForm = document.getElementById('dashboardSearchForm');
    const searchInput = document.getElementById('dashboardSearch');
    const tabs = Array.prototype.slice.call(document.querySelectorAll('.tab-btn[data-sort]'));
    const params = new URLSearchParams(window.location.search);

    let sort = params.get('sort') || 'newest';
    let query = params.get('query') || '';
    let requestId = 0;

    if (['newest', 'popular', 'rating'].indexOf(sort) === -1) {
        sort = 'newest';
    }

    if (searchInput) {
        searchInput.value = query;
    }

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

    function setState(message) {
        grid.innerHTML = '';
        grid.appendChild(el('p', 'empty-state', message));
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        const date = new Date(value);

        if (isNaN(date.getTime())) {
            return String(value);
        }

        return date.toLocaleDateString('en-US', {
            month: 'long',
            day: 'numeric',
            year: 'numeric',
        });
    }

    function badgeClassFor(type) {
        if (type === 'PDF') {
            return 'badge-pdf';
        }

        if (type === 'PPT' || type === 'PPTX') {
            return 'badge-ppt';
        }

        return 'badge-doc';
    }

    function renderCard(note) {
        const card = el('article', 'note-card');

        const icon = el('div', 'card-icon');
        icon.innerHTML = '<i class="ai-file" aria-hidden="true"></i>';

        const body = el('div', 'card-body');
        const link = document.createElement('a');
        link.href = '/notes/category/' + encodeURIComponent(note.category || 'TuNotes');
        link.appendChild(el('h3', null, note.course_name || note.display_title || note.file_name || '-'));
        body.appendChild(link);
        body.appendChild(el('p', 'card-lecturer', note.lecturer_name || 'Dosen tidak diketahui'));

        const footer = el('div', 'card-footer');

        const rating = el('span', 'meta-item');
        rating.innerHTML = '<i class="ai-star-fill" aria-hidden="true"></i>';
        rating.appendChild(el('strong', null, Number(note.avg_rating || 0).toFixed(1)));
        footer.appendChild(rating);

        footer.appendChild(el('span', 'meta-count', String(Number(note.rating_count || 0))));
        footer.appendChild(el('span', 'meta-date', formatDate(note.created_at)));

        const type = String(note.file_type || '-').toUpperCase();
        footer.appendChild(el('span', 'file-badge ' + badgeClassFor(type), type));

        card.appendChild(icon);
        card.appendChild(body);
        card.appendChild(footer);

        return card;
    }

    function syncTabs() {
        tabs.forEach(function (button) {
            button.classList.toggle('active', button.dataset.sort === sort);
        });
    }

    function syncUrl() {
        const url = new URL(window.location.href);

        if (query) {
            url.searchParams.set('query', query);
        } else {
            url.searchParams.delete('query');
        }

        if (sort === 'newest') {
            url.searchParams.delete('sort');
        } else {
            url.searchParams.set('sort', sort);
        }

        window.history.replaceState({}, '', url.toString());
    }

    async function loadNotes() {
        const current = ++requestId;

        setState('Memuat catatan...');

        try {
            const response = await window.TuNotesAPI.get('/notes?is_public=1&sort=' + encodeURIComponent(sort)
                + '&search=' + encodeURIComponent(query));
            const notes = (response && response.data) || [];

            if (current !== requestId) {
                return;
            }

            grid.innerHTML = '';

            if (!notes.length) {
                setState(query
                    ? 'Tidak ada catatan publik yang cocok dengan pencarian "' + query + '".'
                    : 'Belum ada catatan publik. Yuk upload catatan pertamamu!');

                return;
            }

            notes.forEach(function (note) {
                grid.appendChild(renderCard(note));
            });
        } catch (error) {
            if (current !== requestId) {
                return;
            }

            setState('Gagal memuat catatan. Silakan muat ulang halaman.');
        }
    }

    tabs.forEach(function (button) {
        button.addEventListener('click', function () {
            sort = button.dataset.sort;
            syncTabs();
            syncUrl();
            loadNotes();
        });
    });

    if (searchForm) {
        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();
            query = searchInput ? searchInput.value.trim() : '';
            syncUrl();
            loadNotes();
        });
    }

    let searchTimer = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                const next = searchInput.value.trim();

                if (next === query) {
                    return;
                }

                query = next;
                syncUrl();
                loadNotes();
            }, 300);
        });
    }

    syncTabs();
    loadNotes();
})();
