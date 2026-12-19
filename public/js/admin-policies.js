(function () {
    'use strict';

    var PAGE = window.POLICY_PAGE || {};
    var API_BASE = PAGE.apiBase || '/api/panduan-kebijakan';
    var CSRF = PAGE.csrf || '';

    // Basis pembaca untuk menghitung persentase "Tingkat dibaca" pada kartu.
    var READER_BASE = 8400;
    // Target total pembaca platform (dipakai pada kartu ringkasan).
    var READER_TARGET = 16800;

    var state = {
        policies: [],
        filter: 'all',
        search: '',
        editingId: null,
        detailId: null,
        deletingId: null,
    };

    var el = {
        grid: document.getElementById('policyGrid'),
        resultCount: document.getElementById('resultCount'),
        statActive: document.getElementById('statActive'),
        statDraft: document.getElementById('statDraft'),
        statReads: document.getElementById('statReads'),
        statRate: document.getElementById('statRate'),
        btnNew: document.getElementById('btnNew'),
        topSearch: document.getElementById('topSearch'),
        tabs: Array.prototype.slice.call(document.querySelectorAll('.tab[data-filter]')),
        policyModal: document.getElementById('policyModal'),
        policyForm: document.getElementById('policyForm'),
        policyModalTitle: document.getElementById('policyModalTitle'),
        btnSavePolicy: document.getElementById('btnSavePolicy'),
        formErrorSummary: document.getElementById('formErrorSummary'),
        detailModal: document.getElementById('detailModal'),
        detailMeta: document.getElementById('detailMeta'),
        detailTitle: document.getElementById('detailTitle'),
        detailStats: document.getElementById('detailStats'),
        detailDescription: document.getElementById('detailDescription'),
        detailContent: document.getElementById('detailContent'),
        btnEditFromDetail: document.getElementById('btnEditFromDetail'),
        deleteModal: document.getElementById('deleteModal'),
        deletePolicyName: document.getElementById('deletePolicyName'),
        deleteError: document.getElementById('deleteError'),
        btnConfirmDelete: document.getElementById('btnConfirmDelete'),
        toastStack: document.getElementById('toastStack'),
    };

    /* ===== Helpers ===== */

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDate(value) {
        if (!value) {
            return '-';
        }

        var date = new Date(value);

        if (isNaN(date.getTime())) {
            return '-';
        }

        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return date.getDate() + ' ' + months[date.getMonth()] + ' ' + date.getFullYear();
    }

    function numberFormat(value) {
        var number = Number(value) || 0;
        return number.toLocaleString('id-ID');
    }

    function readPercent(reads) {
        return Math.min(100, Math.round(((Number(reads) || 0) / READER_BASE) * 100));
    }

    function statusLabel(status) {
        if (status === 'active') {
            return 'Aktif';
        }

        if (status === 'draft') {
            return 'Draf';
        }

        return 'Arsip';
    }

    function showToast(message, type) {
        if (!el.toastStack) {
            return;
        }

        var toast = document.createElement('div');
        toast.className = 'toast ' + (type || '');
        toast.textContent = message;
        el.toastStack.appendChild(toast);

        setTimeout(function () {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 3200);
    }

    async function request(url, options) {
        var opts = options || {};
        var headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        };

        if (opts.body !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        if (CSRF) {
            headers['X-CSRF-TOKEN'] = CSRF;
        }

        var response = await fetch(url, {
            method: opts.method || 'GET',
            credentials: 'same-origin',
            headers: headers,
            body: opts.body !== undefined ? JSON.stringify(opts.body) : undefined,
        });

        var data = null;

        if (response.status !== 204) {
            var text = await response.text();

            try {
                data = text ? JSON.parse(text) : null;
            } catch (error) {
                data = { message: text };
            }
        }

        if (!response.ok) {
            var err = new Error((data && data.message) || 'Terjadi kesalahan pada server.');
            err.status = response.status;
            err.data = data;
            throw err;
        }

        return data;
    }

    /* ===== Data ===== */

    async function loadPolicies() {
        if (el.grid) {
            el.grid.innerHTML = '<p class="state-message">Memuat dokumen...</p>';
        }

        try {
            var result = await request(API_BASE, { method: 'GET' });
            state.policies = Array.isArray(result && result.data) ? result.data : [];
            render();
        } catch (error) {
            state.policies = [];

            if (el.grid) {
                el.grid.innerHTML = '<p class="state-message">' + escapeHtml(error.message || 'Gagal memuat dokumen.') + '</p>';
            }

            updateStats();
            updateResultCount(0);
        }
    }

    function filteredPolicies() {
        var keyword = state.search.trim().toLowerCase();

        return state.policies.filter(function (policy) {
            if (state.filter !== 'all' && policy.status !== state.filter) {
                return false;
            }

            if (!keyword) {
                return true;
            }

            var haystack = [policy.title, policy.category, policy.description]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return haystack.indexOf(keyword) !== -1;
        });
    }

    /* ===== Render ===== */

    function updateStats() {
        var active = 0;
        var draft = 0;
        var totalReads = 0;

        state.policies.forEach(function (policy) {
            if (policy.status === 'active') {
                active += 1;
            }

            if (policy.status === 'draft') {
                draft += 1;
            }

            totalReads += Number(policy.reads_count) || 0;
        });

        if (el.statActive) {
            el.statActive.textContent = String(active);
        }

        if (el.statDraft) {
            el.statDraft.textContent = String(draft);
        }

        if (el.statReads) {
            el.statReads.textContent = numberFormat(totalReads);
        }

        if (el.statRate) {
            el.statRate.textContent = Math.min(100, Math.round((totalReads / READER_TARGET) * 100)) + '%';
        }
    }

    function updateResultCount(count) {
        if (el.resultCount) {
            el.resultCount.textContent = String(count);
        }
    }

    function cardHtml(policy) {
        var status = policy.status || 'draft';
        var description = policy.description || 'Belum ada deskripsi untuk dokumen ini.';

        return (
            '<article class="policy-card" data-id="' + escapeHtml(policy.id) + '">' +
                '<div class="card-top">' +
                    '<span class="doc-icon">' +
                        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h9l4 4v14H6z"/><path d="M9 11h7M9 15h7M9 7h3"/></svg>' +
                    '</span>' +
                    '<span class="status-pill ' + escapeHtml(status) + '"><i></i>' + escapeHtml(statusLabel(status)) + '</span>' +
                '</div>' +
                '<h3>' + escapeHtml(policy.title || 'Tanpa judul') + '</h3>' +
                '<p class="policy-desc">' + escapeHtml(description) + '</p>' +
                '<div class="card-meta">' +
                    '<span>' + escapeHtml(policy.category || '-') + '</span>' +
                    '<span>Diperbarui ' + escapeHtml(formatDate(policy.updated_at)) + '</span>' +
                '</div>' +
                '<div class="card-reads">' +
                    '<span>' + escapeHtml(numberFormat(policy.reads_count)) + ' pengguna membaca</span>' +
                    '<span>' + readPercent(policy.reads_count) + '%</span>' +
                '</div>' +
                '<div class="card-actions">' +
                    '<button class="link-btn blue" type="button" data-action="detail" data-id="' + escapeHtml(policy.id) + '">Baca / Edit</button>' +
                    '<button class="link-btn red" type="button" data-action="delete" data-id="' + escapeHtml(policy.id) + '">Hapus</button>' +
                '</div>' +
            '</article>'
        );
    }

    function render() {
        if (!el.grid) {
            return;
        }

        updateStats();

        var policies = filteredPolicies();
        updateResultCount(policies.length);

        if (policies.length === 0) {
            el.grid.innerHTML = '<p class="state-message">Belum ada dokumen yang sesuai. Tekan "Dokumen baru" untuk menambahkan.</p>';
            return;
        }

        el.grid.innerHTML = policies.map(cardHtml).join('');
    }

    /* ===== Modal helpers ===== */

    function openModal(modal) {
        if (!modal) {
            return;
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        if (!modal) {
            return;
        }

        modal.hidden = true;

        if (document.querySelectorAll('.modal-backdrop:not([hidden])').length === 0) {
            document.body.style.overflow = '';
        }
    }

    function closeAllModals() {
        [el.policyModal, el.detailModal, el.deleteModal].forEach(function (modal) {
            if (modal) {
                modal.hidden = true;
            }
        });
        document.body.style.overflow = '';
    }

    function findPolicy(id) {
        return state.policies.find(function (policy) {
            return String(policy.id) === String(id);
        }) || null;
    }

    /* ===== Form ===== */

    function formField(name) {
        return el.policyForm ? el.policyForm.querySelector('[data-field="' + name + '"]') : null;
    }

    function clearFormErrors() {
        if (!el.policyForm) {
            return;
        }

        el.policyForm.querySelectorAll('.form-group.has-error').forEach(function (group) {
            group.classList.remove('has-error');
        });

        el.policyForm.querySelectorAll('[data-error]').forEach(function (node) {
            node.textContent = '';
        });

        if (el.formErrorSummary) {
            el.formErrorSummary.hidden = true;
            el.formErrorSummary.innerHTML = '';
        }
    }

    function showFormError(error) {
        clearFormErrors();

        var errors = error && error.data && error.data.errors ? error.data.errors : null;
        var messages = [];

        if (errors) {
            Object.keys(errors).forEach(function (field) {
                var text = Array.isArray(errors[field]) ? errors[field][0] : String(errors[field]);
                messages.push(text);

                var errorNode = el.policyForm.querySelector('[data-error="' + field + '"]');
                if (errorNode) {
                    errorNode.textContent = text;

                    var group = errorNode.closest('.form-group');
                    if (group) {
                        group.classList.add('has-error');
                    }
                }
            });
        } else {
            messages.push((error && error.message) || 'Gagal menyimpan dokumen.');
        }

        if (el.formErrorSummary) {
            el.formErrorSummary.innerHTML = '<ul>' + messages.map(function (message) {
                return '<li>' + escapeHtml(message) + '</li>';
            }).join('') + '</ul>';
            el.formErrorSummary.hidden = false;
        }
    }

    function resetForm() {
        if (!el.policyForm) {
            return;
        }

        el.policyForm.reset();
        clearFormErrors();

        var category = formField('category');
        var version = formField('version');
        var status = formField('status');
        var firstUse = formField('show_on_first_use');

        if (category) {
            category.value = 'Panduan';
        }

        if (version) {
            version.value = 'v1.0';
        }

        if (status) {
            status.value = 'active';
        }

        if (firstUse) {
            firstUse.checked = false;
        }
    }

    function fillForm(policy) {
        if (!el.policyForm || !policy) {
            return;
        }

        resetForm();

        var values = {
            title: policy.title || '',
            category: policy.category || 'Panduan',
            version: policy.version || 'v1.0',
            status: policy.status || 'draft',
            description: policy.description || '',
            content: policy.content || '',
        };

        Object.keys(values).forEach(function (field) {
            var input = formField(field);
            if (input) {
                input.value = values[field];
            }
        });

        var firstUse = formField('show_on_first_use');
        if (firstUse) {
            firstUse.checked = Boolean(policy.show_on_first_use);
        }

        // Pastikan kategori lama tetap tampil walau bukan salah satu opsi bawaan.
        var category = formField('category');
        if (category && values.category) {
            var exists = Array.prototype.some.call(category.options, function (option) {
                return option.value === values.category;
            });

            if (!exists) {
                var option = document.createElement('option');
                option.value = values.category;
                option.textContent = values.category;
                category.appendChild(option);
            }

            category.value = values.category;
        }
    }

    function openCreate() {
        state.editingId = null;
        resetForm();

        if (el.policyModalTitle) {
            el.policyModalTitle.textContent = 'Dokumen Baru';
        }

        if (el.btnSavePolicy) {
            el.btnSavePolicy.textContent = 'Simpan Dokumen';
        }

        openModal(el.policyModal);

        var title = formField('title');
        if (title) {
            title.focus();
        }
    }

    function openEdit(policy) {
        if (!policy) {
            return;
        }

        state.editingId = policy.id;
        fillForm(policy);

        if (el.policyModalTitle) {
            el.policyModalTitle.textContent = 'Edit Dokumen';
        }

        if (el.btnSavePolicy) {
            el.btnSavePolicy.textContent = 'Simpan Perubahan';
        }

        openModal(el.policyModal);

        var title = formField('title');
        if (title) {
            title.focus();
        }
    }

    function collectPayload() {
        var payload = {
            title: (formField('title').value || '').trim(),
            category: formField('category').value,
            status: formField('status').value,
            description: (formField('description').value || '').trim() || null,
            content: formField('content').value || '',
            show_on_first_use: Boolean(formField('show_on_first_use').checked),
        };

        var version = (formField('version').value || '').trim();

        if (version !== '') {
            payload.version = version;
        }

        if (state.editingId === null) {
            payload.version = payload.version || 'v1.0';
        }

        // Saat update parsial, string kosong pada deskripsi dikirim sebagai null
        // agar validasi nullable tetap menerima dan field lain tidak tersentuh.
        if (state.editingId !== null && payload.description === null) {
            payload.description = '';
        }

        return payload;
    }

    async function submitForm(event) {
        event.preventDefault();

        if (!el.policyForm) {
            return;
        }

        var payload = collectPayload();
        var isEdit = state.editingId !== null;
        var url = isEdit ? API_BASE + '/' + encodeURIComponent(state.editingId) : API_BASE;

        if (el.btnSavePolicy) {
            el.btnSavePolicy.disabled = true;
            el.btnSavePolicy.textContent = 'Menyimpan...';
        }

        try {
            await request(url, {
                method: isEdit ? 'PATCH' : 'POST',
                body: payload,
            });

            closeModal(el.policyModal);
            showToast(isEdit ? 'Dokumen berhasil diperbarui.' : 'Dokumen baru berhasil ditambahkan.', 'success');
            await loadPolicies();
        } catch (error) {
            showFormError(error);

            if (error.status === 404) {
                showToast(error.message || 'Dokumen tidak ditemukan.', 'error');
            }
        } finally {
            if (el.btnSavePolicy) {
                el.btnSavePolicy.disabled = false;
                el.btnSavePolicy.textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Dokumen';
            }
        }
    }

    /* ===== Detail ===== */

    function openDetail(policy) {
        if (!policy) {
            return;
        }

        state.detailId = policy.id;

        if (el.detailMeta) {
            el.detailMeta.textContent = (policy.category || 'DOKUMEN').toUpperCase() + ' · ' + (policy.version || 'v1.0');
        }

        if (el.detailTitle) {
            el.detailTitle.textContent = policy.title || 'Detail Dokumen';
        }

        if (el.detailStats) {
            el.detailStats.innerHTML = [
                '<span class="detail-pill">Status: ' + escapeHtml(statusLabel(policy.status)) + '</span>',
                '<span class="detail-pill">' + escapeHtml(numberFormat(policy.reads_count)) + ' pembaca</span>',
                '<span class="detail-pill">Diperbarui ' + escapeHtml(formatDate(policy.updated_at)) + '</span>',
                '<span class="detail-pill">' + escapeHtml(readPercent(policy.reads_count)) + '% tingkat dibaca</span>',
            ].join('');
        }

        if (el.detailDescription) {
            el.detailDescription.textContent = policy.description || 'Belum ada deskripsi.';
        }

        if (el.detailContent) {
            el.detailContent.textContent = policy.content || '';
        }

        openModal(el.detailModal);
    }

    /* ===== Delete ===== */

    function openDelete(policy) {
        if (!policy) {
            return;
        }

        state.deletingId = policy.id;

        if (el.deletePolicyName) {
            el.deletePolicyName.textContent = policy.title || 'Dokumen';
        }

        if (el.deleteError) {
            el.deleteError.textContent = '';
        }

        openModal(el.deleteModal);
    }

    async function confirmDelete() {
        if (state.deletingId === null) {
            return;
        }

        if (el.btnConfirmDelete) {
            el.btnConfirmDelete.disabled = true;
            el.btnConfirmDelete.textContent = 'Menghapus...';
        }

        try {
            await request(API_BASE + '/' + encodeURIComponent(state.deletingId), { method: 'DELETE' });

            closeModal(el.deleteModal);
            state.deletingId = null;
            showToast('Dokumen berhasil dihapus.', 'success');
            await loadPolicies();
        } catch (error) {
            if (error.status === 404) {
                closeModal(el.deleteModal);
                showToast(error.message || 'Dokumen tidak ditemukan.', 'error');
                await loadPolicies();
            } else if (el.deleteError) {
                el.deleteError.textContent = error.message || 'Gagal menghapus dokumen.';
            }
        } finally {
            if (el.btnConfirmDelete) {
                el.btnConfirmDelete.disabled = false;
                el.btnConfirmDelete.textContent = 'Hapus Permanen';
            }
        }
    }

    /* ===== Event listeners ===== */

    if (el.btnNew) {
        el.btnNew.addEventListener('click', openCreate);
    }

    if (el.policyForm) {
        el.policyForm.addEventListener('submit', submitForm);
    }

    if (el.btnConfirmDelete) {
        el.btnConfirmDelete.addEventListener('click', confirmDelete);
    }

    if (el.btnEditFromDetail) {
        el.btnEditFromDetail.addEventListener('click', function () {
            var policy = findPolicy(state.detailId);
            closeModal(el.detailModal);

            if (policy) {
                openEdit(policy);
            }
        });
    }

    if (el.grid) {
        el.grid.addEventListener('click', function (event) {
            var button = event.target.closest('[data-action]');

            if (!button) {
                return;
            }

            var policy = findPolicy(button.getAttribute('data-id'));

            if (!policy) {
                return;
            }

            var action = button.getAttribute('data-action');

            if (action === 'detail') {
                openDetail(policy);
            } else if (action === 'delete') {
                openDelete(policy);
            }
        });
    }

    if (el.topSearch) {
        el.topSearch.addEventListener('input', function () {
            state.search = el.topSearch.value || '';
            render();
        });
    }

    el.tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            state.filter = tab.getAttribute('data-filter') || 'all';

            el.tabs.forEach(function (item) {
                var selected = item === tab;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            render();
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            closeModal(button.closest('.modal-backdrop'));
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                closeModal(backdrop);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAllModals();
        }
    });

    /* ===== Start ===== */

    loadPolicies();
})();
