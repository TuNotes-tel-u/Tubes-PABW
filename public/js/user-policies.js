(function () {
    const modal = document.getElementById('policyModal');
    const title = document.getElementById('modalTitle');
    const meta = document.getElementById('modalMeta');
    const description = document.getElementById('modalDescription');
    const content = document.getElementById('modalContent');
    const closeButton = document.getElementById('modalClose');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = csrfMeta ? csrfMeta.content : '';

    if (!modal) {
        return;
    }

    function openModal(button) {
        title.textContent = button.dataset.title || '';
        meta.textContent = (button.dataset.category || '') + ' · ' + (button.dataset.version || '');
        description.textContent = button.dataset.description || '';
        content.textContent = button.dataset.content || '';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        const id = button.dataset.id;
        if (id && window.POLICY_READ_URL) {
            fetch(window.POLICY_READ_URL + '/' + encodeURIComponent(id), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            })
                .then(function () {
                    document.dispatchEvent(new CustomEvent('tunotes:policy-read'));
                })
                .catch(function () { /* statistik gagal tidak menghentikan pembacaan */ });
        }
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.btn-read').forEach(function (button) {
        button.addEventListener('click', function () {
            openModal(button);
        });
    });

    closeButton.addEventListener('click', closeModal);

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
})();
