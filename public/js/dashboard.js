(function () {
    const greeting = document.getElementById('greeting');
    const grid = document.getElementById('notesGrid');
    const searchForm = document.getElementById('dashboardSearchForm');
    const searchInput = document.getElementById('dashboardSearch');
    const tabs = Array.prototype.slice.call(document.querySelectorAll('.tab-btn[data-sort]'));
    const progressNumber = document.getElementById('progressNumber');
    const progressFill = document.getElementById('progressFill');
    const progressMessage = document.getElementById('progressMessage');

    const userName = window.TUNOTES && window.TUNOTES.user ? window.TUNOTES.user.name : '';
    const params = new URLSearchParams(window.location.search);

    let sort = params.get('sort') || 'newest';
    let query = params.get('query') || '';
    let requestId = 0;

    if (['newest', 'popular', 'rating'].indexOf(sort) === -1) {
        sort = 'newest';
    }

    if (greeting) {
        const hour = new Date().getHours();
        let timeGreeting = 'Selamat malam';

        if (hour < 11) {
            timeGreeting = 'Selamat pagi';
        } else if (hour < 15) {
            timeGreeting = 'Selamat siang';
        } else if (hour < 19) {
            timeGreeting = 'Selamat sore';
        }

        greeting.textContent = timeGreeting + ', ' + userName + ' !';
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
        grid.appendChild(el('p', 'empty-state', message)).style.gridColumn = '1 / -1';
        grid.lastChild.style.color = '#6b7280';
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

    function updateProgress(count) {
        const percentage = Math.min(100, Math.round((count / 20) * 100));

        if (progressNumber) {
            progressNumber.textContent = count + '/20';
        }

        if (progressFill) {
            progressFill.style.width = percentage + '%';
        }

        if (progressMessage) {
            progressMessage.textContent = count === 0
                ? 'Belum ada catatan yang dibaca. Mulai jelajahi catatan!'
                : 'Kamu sudah menyelesaikan ' + percentage + '% target belajar.';
        }
    }

    function renderCard(note) {
        const card = el('article', 'note-card');

        const header = el('div', 'card-header');
        const icon = el('div', 'card-icon');
        icon.innerHTML = '<i class="ai-file"></i>';
        const like = el('button', 'like-btn');
        like.type = 'button';
        like.setAttribute('aria-label', 'Favorit');
        like.innerHTML = '<i class="ai-heart"></i>';
        like.addEventListener('click', function () {
            like.classList.toggle('active');
        });
        header.appendChild(icon);
        header.appendChild(like);

        const body = el('div', 'card-body');
        const link = document.createElement('a');
        link.href = '/notes/category/' + encodeURIComponent(note.category || 'TuNotes');
        link.appendChild(el('h3', null, note.display_title || note.file_name || '-'));
        body.appendChild(link);
        body.appendChild(el('p', null, note.course_name || '-'));
        body.appendChild(el('p', null, note.lecturer_name || 'Dosen tidak diketahui'));

        const footer = el('div', 'card-footer');
        const type = String(note.file_type || '-').toUpperCase();
        footer.appendChild(el('span', 'badge-' + type.toLowerCase().replace(/[^a-z0-9_-]/g, ''), type));
        const rating = el('span', 'meta-item');
        rating.innerHTML = '<i class="ai-star-fill"></i>';
        rating.appendChild(document.createTextNode(Number(note.avg_rating || 0).toFixed(1)));
        footer.appendChild(rating);
        footer.appendChild(el('span', 'meta-date', formatDate(note.created_at)));

        card.appendChild(header);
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
                updateProgress(0);

                return;
            }

            notes.forEach(function (note) {
                grid.appendChild(renderCard(note));
            });

            updateProgress(notes.length);
        } catch (error) {
            if (current !== requestId) {
                return;
            }

            setState('Gagal memuat catatan. Silakan muat ulang halaman.');
            updateProgress(0);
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
