@extends('layouts.admin')

@section('title', 'Janji Temu')
@section('subtitle', 'Buat dan kelola janji temu sesuai jadwal dokter')

@section('content')
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <form id="appt-form" class="card col-span-1 self-start p-5">
            <h2 class="mb-3 font-semibold text-slate-900">Buat janji temu</h2>

            <label class="field-label" for="appt-name">Nama pasien</label>
            <input id="appt-name" type="text" class="field-input" required minlength="2" maxlength="150">

            <label class="field-label mt-3" for="appt-doctor">Dokter</label>
            <select id="appt-doctor" class="field-input" required></select>

            <label class="field-label mt-3" for="appt-date">Tanggal</label>
            <input id="appt-date" type="date" class="field-input" required>

            <label class="field-label mt-3" for="appt-schedule">Sesi praktik</label>
            <select id="appt-schedule" class="field-input" required></select>
            <p id="appt-info" class="mt-2 text-xs text-slate-500"></p>

            <button id="appt-submit" type="submit" class="btn-primary mt-4 w-full" disabled>Buat Janji Temu</button>
        </form>

        <div class="card col-span-1 self-start xl:col-span-2">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row">
                <input id="filter-date" type="date" class="field-input" aria-label="Filter tanggal (kosongkan untuk semua)">
                <select id="filter-doctor" class="field-input" aria-label="Filter dokter"></select>
                <select id="filter-status" class="field-input" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <option value="booked">Terjadwal</option>
                    <option value="completed">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
                <button id="filter-all" type="button" class="btn-outline shrink-0">Semua tanggal</button>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Pasien</th><th>Dokter</th><th>Jadwal</th><th>Status</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody id="appt-body">
                        <tr><td colspan="5" class="text-center text-slate-400">Memuat…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between border-t border-slate-100 px-5 py-3">
                <span id="page-info" class="text-xs text-slate-400"></span>
                <div class="flex gap-2">
                    <button id="page-prev" type="button" class="btn-outline btn-sm" disabled>Sebelumnya</button>
                    <button id="page-next" type="button" class="btn-outline btn-sm" disabled>Berikutnya</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const { api, toast, toastError, escapeHtml, DAY_NAMES, formatTime } = window.AdminApp;
    const $ = (id) => document.getElementById(id);
    const STATUS = {
        booked: ['Terjadwal', 'badge-amber'],
        completed: ['Selesai', 'badge-green'],
        cancelled: ['Dibatalkan', 'badge-rose'],
    };

    const pad = (n) => String(n).padStart(2, '0');
    const now = new Date();
    const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    // 1 = Senin … 7 = Minggu, sama dengan backend.
    const isoDay = (value) => new Date(value + 'T00:00:00').getDay() || 7;

    let doctors = [];
    let page = 1;
    let listRequest = 0;
    let quotaRequest = 0;

    // ---------- Form ----------
    async function loadDoctors() {
        try {
            const res = await api.get('/api/doctors');
            doctors = res?.data ?? [];
            const option = (d) => `<option value="${d.id}">${escapeHtml(d.name)} — ${escapeHtml(d.poly)}</option>`;
            const chosen = $('appt-doctor').value;
            const filtered = $('filter-doctor').value;
            $('appt-doctor').innerHTML = '<option value="">Pilih dokter</option>' + doctors.filter((d) => d.is_active).map(option).join('');
            $('filter-doctor').innerHTML = '<option value="">Semua dokter</option>' + doctors.map(option).join('');
            $('appt-doctor').value = chosen;
            $('filter-doctor').value = filtered;
            fillSessions();
        } catch (error) {
            toastError(error, 'Gagal memuat daftar dokter.');
        }
    }

    function fillSessions() {
        const doctor = doctors.find((d) => d.id === Number($('appt-doctor').value));
        const date = $('appt-date').value;
        const all = doctor?.schedules ?? [];
        const sessions = date ? all.filter((s) => s.day_of_week === isoDay(date)) : [];

        $('appt-schedule').innerHTML = sessions.length
            ? sessions.map((s) => `<option value="${s.id}">${formatTime(s.start_time)}–${formatTime(s.end_time)}</option>`).join('')
            : '<option value="">Tidak ada sesi</option>';

        if (!doctor || !date) {
            setInfo('Pilih dokter dan tanggal.');
        } else if (!sessions.length) {
            const days = [...new Set(all.map((s) => s.day_of_week))].sort().map((d) => DAY_NAMES[d]).join(', ');
            setInfo(days ? `Dokter ini hanya praktik hari: ${days}.` : 'Dokter ini belum punya jadwal.');
        } else {
            checkQuota();
        }
    }

    function setInfo(text, canSubmit = false) {
        quotaRequest += 1;
        $('appt-info').textContent = text;
        $('appt-submit').disabled = !canSubmit;
    }

    async function checkQuota() {
        const schedule = $('appt-schedule').value;
        const date = $('appt-date').value;
        setInfo('Mengecek kuota…');
        const current = quotaRequest;
        try {
            const res = await api.get(`/api/schedules/${schedule}/availability`, { date });
            if (current !== quotaRequest) return;
            const { remaining, max_quota: max } = res.data;
            setInfo(remaining > 0 ? `Sisa kuota ${remaining} dari ${max} pasien.` : `Kuota penuh (${max} pasien).`, remaining > 0);
        } catch (error) {
            if (current === quotaRequest) setInfo(error.message);
        }
    }

    $('appt-doctor').addEventListener('change', fillSessions);
    $('appt-date').addEventListener('change', fillSessions);
    $('appt-schedule').addEventListener('change', checkQuota);

    $('appt-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const payload = {
            patient_name: $('appt-name').value.trim(),
            doctor_id: Number($('appt-doctor').value),
            schedule_id: Number($('appt-schedule').value),
            appointment_date: $('appt-date').value,
        };
        $('appt-submit').disabled = true;
        try {
            await api.post('/api/appointments', payload);
            toast('Janji temu berhasil dibuat.', 'success');
            $('appt-name').value = '';
            $('filter-date').value = payload.appointment_date;
            $('filter-doctor').value = '';
            $('filter-status').value = '';
            page = 1;
            loadList();
        } catch (error) {
            toast(Object.values(error.errors ?? {})[0]?.[0] || error.message, 'error');
        }
        checkQuota();
    });

    // ---------- Daftar ----------
    async function loadList() {
        const current = ++listRequest;
        try {
            const res = await api.get('/api/appointments', {
                date: $('filter-date').value,
                doctor_id: $('filter-doctor').value,
                status: $('filter-status').value,
                page,
            });
            if (current !== listRequest) return;
            const rows = res?.data ?? [];
            if (!rows.length && page > 1) {
                page -= 1;
                return loadList();
            }
            $('appt-body').innerHTML = rows.length ? rows.map((a) => {
                const [label, badge] = STATUS[a.status] ?? [a.status, 'badge-slate'];
                return `<tr>
                    <td class="font-medium text-slate-800">${escapeHtml(a.patient_name)}</td>
                    <td>${escapeHtml(a.doctor?.name)}<p class="text-xs text-slate-400">${escapeHtml(a.doctor?.poly)}</p></td>
                    <td>${escapeHtml(a.appointment_date)}<p class="text-xs text-slate-400">${formatTime(a.schedule?.start_time)}–${formatTime(a.schedule?.end_time)}</p></td>
                    <td><span class="${badge}">${escapeHtml(label)}</span></td>
                    <td class="text-right">${a.status === 'booked' ? `<button type="button" class="btn-outline btn-sm" data-id="${a.id}">Batalkan</button>` : ''}</td>
                </tr>`;
            }).join('') : '<tr><td colspan="5" class="text-center text-slate-400">Tidak ada janji temu.</td></tr>';
            $('page-info').textContent = `${res?.total ?? 0} data · halaman ${res?.current_page ?? 1} dari ${res?.last_page ?? 1}`;
            $('page-prev').disabled = page <= 1;
            $('page-next').disabled = page >= (res?.last_page ?? 1);
        } catch (error) {
            if (current !== listRequest) return;
            $('appt-body').innerHTML = '<tr><td colspan="5" class="text-center text-rose-500">Gagal memuat — cek token staf.</td></tr>';
            $('page-info').textContent = '';
            $('page-prev').disabled = $('page-next').disabled = true;
            toastError(error, 'Gagal memuat janji temu.');
        }
    }

    const resetList = () => { page = 1; loadList(); };
    ['filter-date', 'filter-doctor', 'filter-status'].forEach((id) => $(id).addEventListener('change', resetList));
    $('filter-all').addEventListener('click', () => { $('filter-date').value = ''; resetList(); });
    $('page-prev').addEventListener('click', () => { page -= 1; loadList(); });
    $('page-next').addEventListener('click', () => { page += 1; loadList(); });

    $('appt-body').addEventListener('click', async (event) => {
        const btn = event.target.closest('button[data-id]');
        if (!btn || !confirm('Batalkan janji temu ini?')) return;
        btn.disabled = true;
        try {
            await api.patch(`/api/appointments/${btn.dataset.id}/cancel`);
            toast('Janji temu dibatalkan.', 'success');
        } catch (error) {
            toastError(error, 'Gagal membatalkan janji temu.');
        }
        await loadList();
        fillSessions();
    });

    $('appt-date').min = today;
    $('appt-date').value = today;
    $('filter-date').value = today;
    loadDoctors();
    loadList();
    window.addEventListener('staff-token-changed', loadList);
});
</script>
@endsection