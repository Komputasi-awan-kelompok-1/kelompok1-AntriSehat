@extends('layouts.admin')

@section('title', 'Antrean')
@section('subtitle', 'Panggil dan pantau antrean hari ini')

@section('content')
    {{-- Antrean berjalan: satu kartu per poli, klik untuk memilih --}}
    <div id="poly-cards" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <p class="text-sm text-slate-400">Memuat poli…</p>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="col-span-1 flex flex-col gap-5">
            <div class="card bg-clinic-700 p-6 text-center text-white">
                <p class="text-sm text-clinic-100">Sedang dipanggil — <span id="current-poly">–</span></p>
                <p id="current-number" class="mt-2 text-7xl font-semibold tabular-nums">–</p>
                <p id="current-name" class="mt-2 text-sm text-clinic-100">Belum ada panggilan.</p>
                <button id="call-next" type="button" class="btn-outline mt-6 w-full" disabled>Panggil Berikutnya</button>
            </div>

            <form id="take-form" class="card p-5">
                <h2 class="mb-3 font-semibold text-slate-900">Ambil nomor antrean</h2>
                <label class="field-label" for="take-poly">Poli</label>
                <select id="take-poly" name="poly" class="field-input" required></select>
                <p class="field-error" data-error-for="poly"></p>
                <label class="field-label mt-3" for="take-name">Nama pasien</label>
                <input id="take-name" name="patient_name" type="text" class="field-input" required>
                <p class="field-error" data-error-for="patient_name"></p>
                <button type="submit" class="btn-primary mt-4 w-full">Ambil Nomor</button>
            </form>
        </div>

        <div class="card col-span-1 self-start lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Daftar antrean — <span id="list-poly">–</span></h2>
                <span id="queue-updated" class="text-xs text-slate-400"></span>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>No.</th><th>Pasien</th><th>Status</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody id="ticket-body">
                        <tr><td colspan="4" class="text-center text-slate-400">Memuat…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const { api, toast, toastError, escapeHtml } = window.AdminApp;
    const $ = (id) => document.getElementById(id);
    const STATUS = {
        waiting: ['Menunggu', 'badge-amber'],
        called: ['Dipanggil', 'badge-green'],
        finished: ['Selesai', 'badge-slate'],
        cancelled: ['Dibatalkan', 'badge-rose'],
    };

    let polys = [];
    let tickets = [];
    let selected = null;
    let busy = false;

    const ofPoly = (poly, status) => tickets
        .filter((t) => t.poly === poly && (!status || t.status === status))
        .sort((a, b) => a.queue_number - b.queue_number);

    async function loadPolys() {
        try {
            const res = await api.get('/api/doctors', { active: 1 });
            polys = [...new Set((res?.data ?? []).map((d) => d.poly))].sort();
            selected ??= polys[0] ?? null;
            $('take-poly').innerHTML = polys.map((p) => `<option value="${escapeHtml(p)}">${escapeHtml(p)}</option>`).join('');
            if (selected) $('take-poly').value = selected;
        } catch (error) {
            toastError(error, 'Gagal memuat daftar poli.');
        }
    }

    // Tanpa parameter date: backend yang menentukan "hari ini".
    async function loadTickets({ silent = false } = {}) {
        try {
            const res = await api.get('/api/queues');
            tickets = res?.data ?? [];
            $('queue-updated').textContent = 'Terakhir dimuat ' + new Date().toLocaleTimeString('id-ID');
            render();
        } catch (error) {
            $('ticket-body').innerHTML = '<tr><td colspan="4" class="text-center text-rose-500">Gagal memuat — cek token staf.</td></tr>';
            $('call-next').disabled = true;
            if (!silent) toastError(error, 'Gagal memuat antrean.');
        }
    }

    function render() {
        const allPolys = [...new Set([...polys, ...tickets.map((t) => t.poly)])].sort();
        selected ??= allPolys[0] ?? null;

        $('poly-cards').innerHTML = allPolys.length ? allPolys.map((p) => {
            const current = ofPoly(p, 'called').at(-1);
            return `<button type="button" data-poly="${escapeHtml(p)}"
                class="card cursor-pointer p-4 text-left ${p === selected ? 'ring-2 ring-clinic-500' : ''}">
                <p class="text-sm text-slate-500">${escapeHtml(p)}</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums text-slate-900">${current ? current.queue_number : '–'}</p>
                <p class="mt-1 text-xs text-slate-400">${ofPoly(p, 'waiting').length} menunggu</p>
            </button>`;
        }).join('') : '<p class="text-sm text-slate-400">Belum ada poli. Tambahkan dokter aktif dulu.</p>';

        const current = ofPoly(selected, 'called').at(-1);
        $('current-poly').textContent = selected ?? '–';
        $('list-poly').textContent = selected ?? '–';
        $('current-number').textContent = current ? current.queue_number : '–';
        $('current-name').textContent = current ? (current.patient_name ?? '') : 'Belum ada panggilan.';
        $('call-next').disabled = busy || !ofPoly(selected, 'waiting').length;

        const rows = ofPoly(selected);
        $('ticket-body').innerHTML = rows.length ? rows.map((t) => {
            const [label, badge] = STATUS[t.status] ?? [t.status, 'badge-slate'];
            const finish = t.status === 'called'
                ? `<button type="button" class="btn-primary btn-sm" data-action="finish" data-id="${t.id}">Selesai</button>` : '';
            const cancel = ['waiting', 'called'].includes(t.status)
                ? `<button type="button" class="btn-outline btn-sm" data-action="cancel" data-id="${t.id}">Batalkan</button>` : '';
            return `<tr>
                <td class="font-semibold tabular-nums">${t.queue_number}</td>
                <td>${escapeHtml(t.patient_name)}</td>
                <td><span class="${badge}">${escapeHtml(label)}</span></td>
                <td class="space-x-2 text-right">${finish} ${cancel}</td>
            </tr>`;
        }).join('') : '<tr><td colspan="4" class="text-center text-slate-400">Belum ada antrean di poli ini.</td></tr>';
    }

    // Jalankan satu aksi, cegah klik ganda, lalu muat ulang.
    async function act(request, success) {
        if (busy) return false;
        busy = true;
        $('call-next').disabled = true;
        let ok = false;
        try {
            await request();
            ok = true;
            toast(success, 'success');
        } catch (error) {
            const detail = Object.values(error.errors ?? {})[0]?.[0];
            toast(detail || error.message, 'error');
        }
        busy = false;
        await loadTickets({ silent: true });
        return ok;
    }

    $('poly-cards').addEventListener('click', (event) => {
        const card = event.target.closest('button[data-poly]');
        if (!card) return;
        selected = card.dataset.poly;
        $('take-poly').value = selected;
        render();
    });

    $('call-next').addEventListener('click', () => {
        act(() => api.post('/api/queues/call-next', { poly: selected }), `Antrean berikutnya di poli ${selected} dipanggil.`);
    });

    $('ticket-body').addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-action]');
        if (!btn) return;
        const { action, id } = btn.dataset;
        if (action === 'cancel' && !confirm('Batalkan nomor antrean ini?')) return;
        act(() => api.patch(`/api/queues/${id}/${action}`),
            action === 'finish' ? 'Antrean diselesaikan.' : 'Antrean dibatalkan.');
    });

    $('take-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.target;
        const poly = form.elements.poly.value;
        const name = form.elements.patient_name.value.trim();
        if (!poly || !name) return;
        selected = poly;
        const ok = await act(() => api.post('/api/queues', { poly, patient_name: name }), 'Nomor antrean berhasil diambil.');
        if (ok) form.elements.patient_name.value = '';
    });

    async function init() {
        await loadPolys();
        await loadTickets();
    }

    init();
    window.addEventListener('staff-token-changed', init);
    setInterval(() => { if (!busy) loadTickets({ silent: true }); }, 5000);
});
</script>
@endsection