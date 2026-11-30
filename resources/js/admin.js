// Helper bersama untuk semua halaman admin (dashboard, dokter, dst).
// Tidak pakai bundler-import antar halaman — cukup taruh semuanya di
// window.AdminApp supaya bisa dipakai dari <script> biasa di tiap Blade view.

const STAFF_TOKEN_KEY = 'antrisehat_staff_token';

function getStaffToken() {
    return localStorage.getItem(STAFF_TOKEN_KEY) || '';
}

function setStaffToken(value) {
    const trimmed = (value || '').trim();
    if (trimmed) {
        localStorage.setItem(STAFF_TOKEN_KEY, trimmed);
    } else {
        localStorage.removeItem(STAFF_TOKEN_KEY);
    }
}

function hasStaffToken() {
    return getStaffToken().length > 0;
}

/**
 * Pembungkus fetch() ke /api/*.
 * - Otomatis menyertakan header X-Staff-Token kalau tersedia.
 * - Melempar Error dengan .status, .code, .errors berisi detail dari backend
 *   (bentuk error Laravel: { message, code?, errors? }).
 */
async function apiRequest(path, { method = 'GET', body, params } = {}) {
    const url = new URL(path, window.location.origin);
    if (params) {
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                url.searchParams.set(key, value);
            }
        });
    }

    const headers = { Accept: 'application/json' };
    const token = getStaffToken();
    if (token) headers['X-Staff-Token'] = token;
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    const response = await fetch(url, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    const text = await response.text();
    let payload = null;
    if (text) {
        try {
            payload = JSON.parse(text);
        } catch {
            payload = null;
        }
    }

    if (!response.ok) {
        const message = payload?.message
            || (response.status === 401
                ? 'Token staf tidak valid atau belum diatur.'
                : `Permintaan gagal (${response.status}).`);
        const error = new Error(message);
        error.status = response.status;
        error.code = payload?.code;
        error.errors = payload?.errors;
        throw error;
    }

    return payload;
}

const api = {
    get: (path, params) => apiRequest(path, { method: 'GET', params }),
    post: (path, body) => apiRequest(path, { method: 'POST', body }),
    patch: (path, body) => apiRequest(path, { method: 'PATCH', body }),
    put: (path, body) => apiRequest(path, { method: 'PUT', body }),
    del: (path) => apiRequest(path, { method: 'DELETE' }),
};

const DAY_NAMES = {
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
    7: 'Minggu',
};

function formatTime(value) {
    if (!value) return '-';
    return value.slice(0, 5);
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

function toast(message, variant = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) {
        window.alert(message);
        return;
    }

    const variants = {
        info: 'border-slate-200 bg-white text-slate-700',
        success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        error: 'border-rose-200 bg-rose-50 text-rose-800',
    };

    const el = document.createElement('div');
    el.className = `pointer-events-auto w-full max-w-sm rounded-lg border px-4 py-3 text-sm shadow-lg transition-opacity duration-200 ${variants[variant] || variants.info}`;
    el.textContent = message;
    container.appendChild(el);

    setTimeout(() => {
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 200);
    }, 3200);
}

/** Tampilkan pesan error dari apiRequest() sebagai toast, cukup pesan utamanya. */
function toastError(error, fallback = 'Terjadi kesalahan.') {
    toast(error?.message || fallback, 'error');
}

/**
 * Pasang widget "Token Staf" (chip status + modal) yang dipakai di topbar
 * layout admin. Dipanggil sekali di admin.blade.php.
 */
function initStaffTokenWidget() {
    const statusChip = document.getElementById('staff-token-status');
    const modal = document.getElementById('staff-token-modal');
    const openBtn = document.getElementById('open-staff-token-modal');
    const closeBtn = document.getElementById('close-staff-token-modal');
    const cancelBtn = document.getElementById('cancel-staff-token-modal');
    const form = document.getElementById('staff-token-form');
    const input = document.getElementById('staff-token-input');

    function refreshStatus() {
        if (!statusChip) return;
        if (hasStaffToken()) {
            statusChip.textContent = 'Token staf terpasang';
            statusChip.className = 'badge-green';
        } else {
            statusChip.textContent = 'Token staf belum diatur';
            statusChip.className = 'badge-amber';
        }
    }

    function openModal() {
        if (input) input.value = getStaffToken();
        modal?.classList.remove('hidden');
        input?.focus();
    }

    function closeModal() {
        modal?.classList.add('hidden');
    }

    openBtn?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        setStaffToken(input.value);
        refreshStatus();
        closeModal();
        toast('Token staf disimpan di browser ini.', 'success');
        window.dispatchEvent(new CustomEvent('staff-token-changed'));
    });

    refreshStatus();
}

window.AdminApp = {
    api,
    getStaffToken,
    setStaffToken,
    hasStaffToken,
    DAY_NAMES,
    formatTime,
    escapeHtml,
    toast,
    toastError,
    initStaffTokenWidget,
};
