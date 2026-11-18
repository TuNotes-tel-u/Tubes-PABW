(function () {
    const grid = document.getElementById('notesGrid');
    const addButton = document.getElementById('btnAddCategory');
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');

    if (!grid) {
        return;
    }

    // Gambar cadangan untuk kategori lama yang belum punya gambar.
    const FALLBACK_IMAGES = [
        '/images/c1.png',
        '/images/c2.png',
        '/images/c3.png',
        '/images/c4.png',
        '/images/c5.png',
        '/images/c6.png',
    ];

    let categories = [];

    function todayIso() {
        const now = new Date();
        const offset = now.getTimezoneOffset() * 60000;

        return new Date(now.getTime() - offset).toISOString().slice(0, 10);
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        const date = new Date(value);

        if (isNaN(date.getTime())) {
            return value;
        }

        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    function imageFor(category) {
        if (category.image_url) {
            return category.image_url;
        }

        const index = Math.abs(Number(category.id) || 0) % FALLBACK_IMAGES.length;

        return FALLBACK_IMAGES[index];
    }

    function categoryUrl(category) {
        return '/notes/category/' + encodeURIComponent(category.name);
    }

    function iconButton(className, iconClass, title, attribute, id) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'category-card__action ' + className;
        button.title = title;
        button.setAttribute('aria-label', title);
        button.setAttribute(attribute, id);

        const icon = document.createElement('i');
        icon.className = iconClass;
        button.appendChild(icon);

        return button;
    }

    function renderCard(category) {
        const article = document.createElement('article');
        article.className = 'note-card category-card';
        article.dataset.search = category.name.toLowerCase();
        article.dataset.categoryName = category.name;

        const link = document.createElement('a');
        link.className = 'note-card__link';
        link.href = categoryUrl(category);

        const image = document.createElement('img');
        image.className = 'note-card__image';
        image.src = imageFor(category);
        image.alt = 'Gambar kategori ' + category.name;
        link.appendChild(image);

        const body = document.createElement('a');
        body.className = 'note-card__body';
        body.href = categoryUrl(category);

        const title = document.createElement('span');
        title.className = 'note-card__title';
        title.textContent = category.name;

        const count = document.createElement('span');
        count.className = 'note-card__author';
        count.textContent = (category.notes_count || 0) + ' catatan';

        const date = document.createElement('span');
        date.className = 'note-card__date';
        date.textContent = 'Dibuat ' + formatDate(category.created_at);

        body.appendChild(title);
        body.appendChild(count);
        body.appendChild(date);

        const actions = document.createElement('div');
        actions.className = 'category-card__actions';
        actions.appendChild(iconButton('category-card__action--edit', 'fa-solid fa-pen', 'Perbarui category', 'data-edit-category', category.id));
        actions.appendChild(iconButton('category-card__action--delete', 'fa-solid fa-trash', 'Hapus category', 'data-delete-category', category.id));

        article.appendChild(link);
        article.appendChild(body);
        article.appendChild(actions);

        return article;
    }

    function applyFilters() {
        const keyword = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const selected = categoryFilter ? categoryFilter.value : 'all';

        grid.querySelectorAll('.category-card').forEach(function (card) {
            const matchesSearch = (card.dataset.search || '').includes(keyword);
            const matchesCategory = selected === 'all' || card.dataset.categoryName === selected;

            card.style.display = matchesSearch && matchesCategory ? '' : 'none';
        });
    }

    function render() {
        grid.innerHTML = '';

        if (!categories.length) {
            const empty = document.createElement('p');
            empty.className = 'notes-empty';
            empty.textContent = 'Belum ada kategori. Klik "Add Category" untuk membuat kategori pertama.';
            grid.appendChild(empty);

            return;
        }

        categories.forEach(function (category) {
            grid.appendChild(renderCard(category));
        });

        applyFilters();
    }

    function fillFilter() {
        if (!categoryFilter) {
            return;
        }

        const selected = categoryFilter.value;
        categoryFilter.innerHTML = '';

        const all = document.createElement('option');
        all.value = 'all';
        all.textContent = 'All Categories';
        categoryFilter.appendChild(all);

        categories.forEach(function (category) {
            const option = document.createElement('option');
            option.value = category.name;
            option.textContent = category.name;
            categoryFilter.appendChild(option);
        });

        categoryFilter.value = categories.some(function (category) {
            return category.name === selected;
        }) ? selected : 'all';
    }

    function errorMessage(error) {
        const messages = [];

        if (error.data && error.data.errors) {
            Object.keys(error.data.errors).forEach(function (field) {
                messages.push(error.data.errors[field].join(' '));
            });
        } else if (error.message) {
            messages.push(error.message);
        }

        return messages.join('\n') || 'Terjadi kesalahan pada server.';
    }

    async function loadCategories() {
        try {
            const response = await window.TuNotesAPI.getCategories();

            categories = (response && response.data) || [];
            fillFilter();
            render();
        } catch (error) {
            grid.innerHTML = '';
            const message = document.createElement('p');
            message.className = 'notes-empty';
            message.textContent = 'Gagal memuat kategori. Silakan muat ulang halaman.';
            grid.appendChild(message);

            if (window.showAlertModal) {
                window.showAlertModal({
                    type: 'error',
                    title: 'Gagal memuat kategori',
                    message: errorMessage(error),
                });
            }
        }
    }

    function buildPayload(data) {
        const formData = new FormData();

        formData.append('name', data.name);
        formData.append('created_at', data.created_at || '');

        if (data.image) {
            formData.append('image', data.image);
        }

        return formData;
    }

    async function openCategoryModal(category) {
        if (!window.showFormModal) {
            return;
        }

        const data = await window.showFormModal({
            title: category ? 'Perbarui Category' : 'Tambah Category',
            message: 'Kategori ini akan muncul sebagai kartu di My Notes dan menjadi pilihan category saat menambah catatan.',
            fields: [
                {
                    name: 'name',
                    label: 'Nama kategori',
                    type: 'text',
                    required: true,
                    value: category ? category.name : '',
                    placeholder: 'Contoh: Algoritma',
                },
                {
                    name: 'image',
                    label: 'Gambar kategori',
                    type: 'file',
                    accept: 'image/png,image/jpeg,image/webp',
                    hint: category && category.image_url
                        ? 'Pilih file baru untuk mengganti gambar saat ini.'
                        : 'PNG/JPG/WEBP maksimal 2MB. Kosongkan untuk memakai gambar bawaan.',
                },
                {
                    name: 'created_at',
                    label: 'Tanggal dibuat',
                    type: 'date',
                    value: category && category.created_at ? String(category.created_at).slice(0, 10) : todayIso(),
                },
            ],
            submitLabel: category ? 'Simpan' : 'Tambah',
        });

        if (!data) {
            return;
        }

        if (!data.name || !data.name.trim()) {
            await window.showAlertModal({
                type: 'error',
                title: 'Nama kategori wajib diisi',
                message: 'Isi nama kategori terlebih dahulu.',
            });

            return;
        }

        try {
            const payload = buildPayload(data);

            if (category) {
                await window.TuNotesAPI.updateCategory(category.id, payload);
            } else {
                await window.TuNotesAPI.storeCategory(payload);
            }

            await loadCategories();

            if (window.showToast) {
                window.showToast(
                    category
                        ? 'Kategori "' + category.name + '" berhasil diperbarui.'
                        : 'Kategori baru berhasil ditambahkan.',
                    { type: 'success' }
                );
            }
        } catch (error) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal menyimpan kategori',
                message: errorMessage(error),
            });
        }
    }

    async function deleteCategory(category) {
        const confirmed = await window.showConfirmModal({
            title: 'Hapus Category?',
            message: 'Kategori "' + category.name + '" akan dihapus. Catatan di dalamnya dipindahkan ke kategori "Lainnya" agar tidak hilang.',
            danger: true,
            confirmLabel: 'Hapus',
        });

        if (!confirmed) {
            return;
        }

        try {
            await window.TuNotesAPI.destroyCategory(category.id);
            await loadCategories();

            if (window.showToast) {
                window.showToast('Kategori "' + category.name + '" berhasil dihapus.', { type: 'danger' });
            }
        } catch (error) {
            await window.showAlertModal({
                type: 'error',
                title: 'Gagal menghapus kategori',
                message: errorMessage(error),
            });
        }
    }

    grid.addEventListener('click', function (event) {
        const editButton = event.target.closest('[data-edit-category]');
        const deleteButton = event.target.closest('[data-delete-category]');

        if (editButton) {
            event.preventDefault();
            const category = categories.find(function (item) {
                return String(item.id) === editButton.dataset.editCategory;
            });

            if (category) {
                openCategoryModal(category);
            }

            return;
        }

        if (deleteButton) {
            event.preventDefault();
            const category = categories.find(function (item) {
                return String(item.id) === deleteButton.dataset.deleteCategory;
            });

            if (category) {
                deleteCategory(category);
            }
        }
    });

    if (addButton) {
        addButton.addEventListener('click', function () {
            openCategoryModal(null);
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    if (categoryFilter) {
        categoryFilter.addEventListener('change', applyFilters);
    }

    loadCategories();

    // Notifikasi hijau setelah create/update catatan yang dialihkan dari halaman form.
    if (window.TuNotesFlash) {
        window.TuNotesFlash.show();
    }
})();
