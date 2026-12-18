const API_BASE = '/api';

function getCookie(name) {
    const value = `; ${document.cookie}`;
    const parts = value.split(`; ${name}=`);
    if (parts.length === 2) return parts.pop().split(';').shift();
    return '';
}

let csrfReady = false;
const ensureCsrf = async () => {
    if (csrfReady) return;
    await fetch('/sanctum/csrf-cookie', { credentials: 'include' });
    csrfReady = true;
};

const api = async (path, options = {}) => {
    await ensureCsrf();
    const response = await fetch(API_BASE + path, {
        credentials: 'include',
        ...options,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
            ...(options.headers || {}),
        },
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw { status: response.status, data };
    }
    return data;
};

document.addEventListener('DOMContentLoaded', () => {
    const path = window.location.pathname;
    if (path.startsWith('/notes')) initNotes();
    if (path.startsWith('/profile')) initProfile();
    if (path.startsWith('/admin')) initAdmin();
});

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));
}

/* Notes Read */
async function loadReadings() {
    const data = await api('/readings');
    const items = data.data?.data || [];
    ['to_read', 'reading', 'completed'].forEach((status) => {
        const container = document.getElementById('col-' + status);
        if (container) container.innerHTML = '';
    });

    items.forEach((item) => {
        const container = document.getElementById('col-' + item.status);
        if (!container) return;
        const card = document.createElement('div');
        card.className = 'bg-white rounded-xl border border-slate-200 p-4 shadow-sm';
        card.innerHTML = `
            <h4 class="font-semibold text-slate-800">${escapeHtml(item.title)}</h4>
            <p class="text-sm text-slate-500 mt-1">${escapeHtml(item.author || 'Tanpa penulis')}</p>
            <div class="flex gap-2 mt-3">
                <select data-id="${item.id}" class="status-select border border-slate-300 rounded-lg px-2 py-1 text-sm">
                    <option value="to_read" ${item.status === 'to_read' ? 'selected' : ''}>Belum Dibaca</option>
                    <option value="reading" ${item.status === 'reading' ? 'selected' : ''}>Sedang Dipelajari</option>
                    <option value="completed" ${item.status === 'completed' ? 'selected' : ''}>Selesai</option>
                </select>
                <button data-id="${item.id}" class="delete-reading text-sm text-red-600 hover:underline">Hapus</button>
            </div>
        `;
        container.appendChild(card);
    });

    document.querySelectorAll('.status-select').forEach((select) => {
        select.addEventListener('change', async (event) => {
            const id = event.target.dataset.id;
            await api('/readings/' + id, {
                method: 'PATCH',
                body: JSON.stringify({ status: event.target.value }),
            });
            await loadReadings();
        });
    });

    document.querySelectorAll('.delete-reading').forEach((button) => {
        button.addEventListener('click', async (event) => {
            const id = event.target.dataset.id;
            await api('/readings/' + id, { method: 'DELETE' });
            await loadReadings();
        });
    });
}

function initNotes() {
    const form = document.getElementById('readingForm');
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(form);
        await api('/readings', {
            method: 'POST',
            body: JSON.stringify({
                title: formData.get('title'),
                author: formData.get('author'),
                status: formData.get('status'),
            }),
        });
        form.reset();
        await loadReadings();
    });

    loadReadings().catch((error) => {
        console.error(error);
    });
}

/* User Profile */
async function loadProfiles() {
    const data = await api('/profiles');
    const items = data.data || [];
    const container = document.getElementById('profileList');
    if (!container) return;
    container.innerHTML = '';

    items.forEach((item) => {
        const card = document.createElement('div');
        card.className = 'bg-white rounded-2xl border border-slate-200 p-5 shadow-sm';
        card.innerHTML = `
            <h4 class="font-semibold text-slate-800">${escapeHtml(item.bio || 'Tanpa bio')}</h4>
            <p class="text-sm text-slate-500 mt-1">${escapeHtml(item.phone || '-')} · ${escapeHtml(item.address || '-')}</p>
            <div class="flex gap-3 mt-4">
                <button data-id="${item.id}" class="edit-profile text-sm text-blue-600 hover:underline">Edit</button>
                <button data-id="${item.id}" class="delete-profile text-sm text-red-600 hover:underline">Hapus</button>
            </div>
        `;
        container.appendChild(card);
    });

    document.querySelectorAll('.delete-profile').forEach((button) => {
        button.addEventListener('click', async (event) => {
            const id = event.target.dataset.id;
            await api('/profiles/' + id, { method: 'DELETE' });
            await loadProfiles();
        });
    });

    document.querySelectorAll('.edit-profile').forEach((button) => {
        button.addEventListener('click', async (event) => {
            const id = event.target.dataset.id;
            const bio = prompt('Bio baru:');
            if (bio === null) return;
            await api('/profiles/' + id, {
                method: 'PATCH',
                body: JSON.stringify({ bio }),
            });
            await loadProfiles();
        });
    });
}

function initProfile() {
    const form = document.getElementById('profileForm');
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(form);
        await api('/profiles', {
            method: 'POST',
            body: JSON.stringify({
                bio: formData.get('bio'),
                phone: formData.get('phone'),
                address: formData.get('address'),
            }),
        });
        form.reset();
        await loadProfiles();
    });

    loadProfiles().catch((error) => {
        console.error(error);
    });
}

/* Admin Management */
async function loadBadges() {
    try {
        const data = await api('/badges');
        const items = data.data?.data || [];
        const container = document.getElementById('badgeList');
        if (!container) return;
        container.innerHTML = '';
        const metric = document.getElementById('metricBadges');
        if (metric) metric.textContent = items.length;

        items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'bg-white rounded-xl border border-slate-200 p-4 shadow-sm';
            card.innerHTML = `
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center">💎</div>
                    <span class="text-xs px-2 py-1 rounded-full bg-green-100 text-green-700">● Aktif</span>
                </div>
                <h4 class="font-semibold text-slate-800">${escapeHtml(item.name)}</h4>
                <p class="text-sm text-slate-500 mt-1">${escapeHtml(item.description || 'Tanpa deskripsi')}</p>
                <div class="flex items-center justify-between mt-4 text-sm">
                    <div class="flex gap-3">
                        <span class="text-slate-500">Penerima</span>
                        <button class="text-blue-600 hover:underline">Edit syarat</button>
                        <button data-id="${item.id}" class="delete-badge text-red-600 hover:underline">Hapus</button>
                    </div>
                    <span class="text-slate-400">${escapeHtml(item.points)} points</span>
                </div>
            `;
            container.appendChild(card);
        });

        document.querySelectorAll('.delete-badge').forEach((button) => {
            button.addEventListener('click', async (event) => {
                const id = event.target.dataset.id;
                await api('/badges/' + id, { method: 'DELETE' });
                await loadBadges();
            });
        });
    } catch (error) {
        if (error.status === 403) {
            document.getElementById('badgeList').innerHTML = '<p class="text-sm text-red-600">Akses admin diperlukan.</p>';
        }
    }
}

async function loadRewards() {
    try {
        const data = await api('/rewards');
        const items = data.data?.data || [];
        const container = document.getElementById('rewardList');
        if (!container) return;
        container.innerHTML = '';

        items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'bg-white rounded-xl border border-slate-200 p-4 shadow-sm';
            card.innerHTML = `
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center">🎁</div>
                    <span class="text-xs px-2 py-1 rounded-full bg-green-100 text-green-700">● Aktif</span>
                </div>
                <h4 class="font-semibold text-slate-800">${escapeHtml(item.name)}</h4>
                <p class="text-sm text-slate-500 mt-1">${escapeHtml(item.description || 'Tanpa deskripsi')}</p>
                <div class="flex items-center justify-between mt-4 text-sm">
                    <div class="flex gap-3">
                        <span class="text-slate-500">Penerima</span>
                        <button class="text-blue-600 hover:underline">Edit syarat</button>
                        <button data-id="${item.id}" class="delete-reward text-red-600 hover:underline">Hapus</button>
                    </div>
                    <span class="text-slate-400">Cost: ${escapeHtml(item.cost)} · Stock: ${escapeHtml(item.stock)}</span>
                </div>
            `;
            container.appendChild(card);
        });

        document.querySelectorAll('.delete-reward').forEach((button) => {
            button.addEventListener('click', async (event) => {
                const id = event.target.dataset.id;
                await api('/rewards/' + id, { method: 'DELETE' });
                await loadRewards();
            });
        });
    } catch (error) {
        if (error.status === 403) {
            document.getElementById('rewardList').innerHTML = '<p class="text-sm text-red-600">Akses admin diperlukan.</p>';
        }
    }
}

function initAdmin() {
    const badgeForm = document.getElementById('badgeForm');
    badgeForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(badgeForm);
        await api('/badges', {
            method: 'POST',
            body: JSON.stringify({
                name: formData.get('name'),
                points: Number(formData.get('points') || 0),
            }),
        });
        badgeForm.reset();
        document.getElementById('badgeFormBox')?.classList.add('hidden');
        await loadBadges();
    });

    const rewardForm = document.getElementById('rewardForm');
    rewardForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(rewardForm);
        await api('/rewards', {
            method: 'POST',
            body: JSON.stringify({
                name: formData.get('name'),
                cost: Number(formData.get('cost') || 0),
                stock: Number(formData.get('stock') || 0),
            }),
        });
        rewardForm.reset();
        document.getElementById('rewardFormBox')?.classList.add('hidden');
        await loadRewards();
    });

    loadBadges();
    loadRewards();
}
