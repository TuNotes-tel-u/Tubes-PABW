(function () {
    var config = window.TUNOTES_GUIDE;

    if (!config) {
        return;
    }

    var modal = document.getElementById('guideModal');
    var body = document.getElementById('guideModalBody');
    var closeButton = document.getElementById('guideClose');
    var titleElement = document.getElementById('guideModalTitle');
    var eyebrowElement = document.getElementById('guideModalEyebrow');

    if (!modal || !body) {
        return;
    }

    var currentList = [];
    var currentMode = 'first-use';
    var featureLabel = config.featureLabel || 'TuNotes';

    function renderBadges(count) {
        var total = Number(count) || 0;
        var badges = document.querySelectorAll('[data-message-badge]');

        badges.forEach(function (badge) {
            badge.textContent = total > 0 ? (total > 99 ? '99+' : String(total)) : '';
            badge.hidden = total <= 0;
        });
    }

    function refreshUnreadCount() {
        if (!config.unreadUrl) {
            return Promise.resolve();
        }

        return fetch(config.unreadUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (json) {
                if (json && json.data && typeof json.data.count !== 'undefined') {
                    renderBadges(json.data.count);
                }
            })
            .catch(function () {
                /* Badge tetap memakai nilai terakhir jika request gagal. */
            });
    }

    function fetchUserPolicies() {
        var url = config.forUserUrl || config.policiesUrl;
        var options = {
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        };

        if (!config.forUserUrl) {
            url += '?status=active';
        }

        return fetch(url, options)
            .then(function (response) {
                return response.ok ? response.json() : { data: [], meta: {} };
            })
            .then(function (json) {
                return {
                    policies: Array.isArray(json.data) ? json.data : [],
                    showIntro: Boolean(json.meta && json.meta.show_intro),
                };
            })
            .catch(function () {
                return { policies: [], showIntro: false };
            });
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDate(value) {
        if (!value) {
            return '';
        }

        var date = new Date(value);

        if (isNaN(date.getTime())) {
            return '';
        }

        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    function markIntroSeen() {
        if (!config.introSeenUrl) {
            return;
        }

        fetch(config.introSeenUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrf || '',
            },
        }).catch(function () {
            /* Status pop-up gagal disimpan; server tetap membatasi percobaan berikutnya. */
        });
    }

    function markRead(policyId) {
        if (!policyId || !config.readUrl) {
            return;
        }

        fetch(config.readUrl + '/' + encodeURIComponent(policyId), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrf || '',
            },
        })
            .then(function () {
                currentList.forEach(function (item) {
                    if (String(item.id) === String(policyId)) {
                        item.is_read = true;
                    }
                });
                document.dispatchEvent(new CustomEvent('tunotes:policy-read'));
                refreshUnreadCount();
            })
            .catch(function () {
                /* Statistik gagal tidak menghentikan pembacaan panduan. */
            });
    }

    function renderList(list, mode) {
        if (!list.length) {
            body.innerHTML =
                '<p class="guide-empty">Belum ada panduan atau kebijakan aktif saat ini.</p>' +
                '<div class="guide-done"><button type="button" class="guide-btn" data-guide-close>Tutup</button></div>';
            return;
        }

        var subtitle = mode === 'messages'
            ? 'Log pesan panduan dan kebijakan yang dibuat Admin TuNotes. Pilih dokumen untuk membaca isi lengkapnya.'
            : 'Panduan singkat fitur ' + escapeHtml(featureLabel) + '. Pilih dokumen untuk membaca isi lengkapnya.';

        var html = '<p class="guide-subtitle">' + subtitle + '</p><div class="guide-list">';

        list.forEach(function (policy) {
            var updated = formatDate(policy.updated_at);
            var readers = Number(policy.reads_count || 0).toLocaleString('id-ID');
            var isRead = Boolean(policy.is_read);
            var statusClass = isRead ? 'guide-card__status is-read' : 'guide-card__status';
            var statusLabel = isRead ? 'Sudah dibaca' : 'Belum dibaca';

            html +=
                '<article class="guide-card">' +
                '<div class="guide-card__top">' +
                '<span class="guide-card__category">' + escapeHtml(policy.category || 'Panduan') + '</span>' +
                '<span class="guide-card__version">' + escapeHtml(policy.version || '') + '</span>' +
                '</div>' +
                '<h3>' + escapeHtml(policy.title || '') + '</h3>' +
                '<p class="guide-card__desc">' + escapeHtml(policy.description || 'Tidak ada deskripsi.') + '</p>' +
                '<div class="guide-card__meta">' +
                '<span class="' + statusClass + '">' + statusLabel + '</span>' +
                '<span>' + (updated ? 'Diperbarui ' + escapeHtml(updated) : '') + '</span>' +
                '<span>' + escapeHtml(readers) + ' pembaca</span>' +
                '</div>' +
                '<button type="button" class="guide-btn" data-guide-read="' + escapeHtml(policy.id) + '">Baca Selengkapnya</button>' +
                '</article>';
        });

        html += '</div><div class="guide-done"><button type="button" class="guide-btn guide-btn--ghost" data-guide-close>Tutup</button></div>';
        body.innerHTML = html;
    }

    function renderDetail(policy) {
        var updated = formatDate(policy.updated_at);
        var readers = Number(policy.reads_count || 0).toLocaleString('id-ID');

        body.innerHTML =
            '<div class="guide-detail">' +
            '<button type="button" class="guide-btn guide-btn--ghost guide-detail__back" data-guide-back>&larr; Kembali ke daftar</button>' +
            '<p class="guide-detail__meta">' +
            escapeHtml(policy.category || 'Panduan') + ' · ' + escapeHtml(policy.version || '') +
            (updated ? ' · Diperbarui ' + escapeHtml(updated) : '') +
            '</p>' +
            '<h3>' + escapeHtml(policy.title || '') + '</h3>' +
            '<p class="guide-detail__desc">' + escapeHtml(policy.description || '') + '</p>' +
            '<pre class="guide-detail__content">' + escapeHtml(policy.content || '') + '</pre>' +
            '<div class="guide-card__meta" style="margin-top:14px;margin-bottom:0;"><span></span><span>' + escapeHtml(readers) + ' pembaca</span></div>' +
            '<div class="guide-done"><button type="button" class="guide-btn" data-guide-close>Tutup</button></div>' +
            '</div>';

        body.scrollTop = 0;
    }

    function openModal(list, mode) {
        currentList = list;
        currentMode = mode || 'first-use';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        if (eyebrowElement) {
            eyebrowElement.textContent = mode === 'messages'
                ? 'Pesan Panduan & Kebijakan'
                : 'Panduan & Kebijakan';
        }

        if (titleElement) {
            titleElement.textContent = mode === 'messages'
                ? 'Log Pesan Panduan & Kebijakan'
                : 'Panduan & Kebijakan TuNotes';
        }

        renderList(list, mode);
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-guide-trigger]');

        if (trigger) {
            event.preventDefault();
            fetchUserPolicies().then(function (result) {
                openModal(result.policies, 'messages');
                refreshUnreadCount();
            });
            return;
        }

        if (modal.hidden) {
            return;
        }

        var readButton = event.target.closest('[data-guide-read]');
        if (readButton) {
            var id = readButton.getAttribute('data-guide-read');
            var policy = currentList.find(function (item) {
                return String(item.id) === String(id);
            });

            if (policy) {
                renderDetail(policy);
                markRead(policy.id);
            }
            return;
        }

        if (event.target.closest('[data-guide-back]')) {
            renderList(currentList, currentMode);
            return;
        }

        if (event.target.closest('[data-guide-close]')) {
            closeModal();
        }
    });

    if (closeButton) {
        closeButton.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    // Segarkan badge saat dokumen dibaca dari halaman Panduan & Kebijakan.
    document.addEventListener('tunotes:policy-read', refreshUnreadCount);

    // Muat jumlah awal, lalu perbarui berkala agar perubahan dari admin
    // langsung terlihat tanpa reload halaman.
    refreshUnreadCount();
    window.setInterval(refreshUnreadCount, 15000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            refreshUnreadCount();
        }
    });

    // Pop-up hanya untuk user baru pada akses pertama. Setelah pernah tampil,
    // server menandai guide_intro_seen_at sehingga tidak muncul lagi di fitur lain.
    fetchUserPolicies().then(function (result) {
        if (!result.showIntro) {
            return;
        }

        var firstUsePolicies = result.policies.filter(function (policy) {
            return Boolean(policy.show_on_first_use) && !policy.is_read;
        });

        if (!firstUsePolicies.length) {
            return;
        }

        openModal(firstUsePolicies, 'first-use');
        markIntroSeen();
    });
})();
