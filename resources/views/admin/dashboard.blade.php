@extends('layouts.admin')

@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan operasional klinik hari ini')

@section('content')
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Hero: antrean menunggu hari ini --}}
        <div class="card col-span-1 flex flex-col justify-between bg-clinic-700 p-6 text-white lg:col-span-1">
            <div>
                <p class="text-sm font-medium text-clinic-100">Menunggu dipanggil hari ini</p>
                <p id="stat-waiting-total" class="mt-2 text-5xl font-semibold tabular-nums">–</p>
            </div>
            <p id="stat-waiting-detail" class="mt-6 text-sm text-clinic-100">Memuat data antrean…</p>
        </div>

        {{-- Stat cards sekunder --}}
        <div class="col-span-1 grid grid-cols-2 gap-4 lg:col-span-2">
            <div class="card p-5">
                <p class="text-sm text-slate-400">Dokter aktif</p>
                <p id="stat-doctors-active" class="mt-1 text-2xl font-semibold text-slate-900">–</p>
                <p id="stat-doctors-total" class="mt-1 text-xs text-slate-400">dari – dokter terdaftar</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-400">Jadwal praktik terdaftar</p>
                <p id="stat-schedules-total" class="mt-1 text-2xl font-semibold text-slate-900">–</p>
                <p class="mt-1 text-xs text-slate-400">sesi per minggu, semua dokter</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-400">Janji temu hari ini</p>
                <p id="stat-appointments-today" class="mt-1 text-2xl font-semibold text-slate-900">–</p>
                <p class="mt-1 text-xs text-slate-400">semua status</p>
            </div>
            <div class="card p-5">
                <p class="text-sm text-slate-400">Poli dengan antrean</p>
                <p id="stat-poly-count" class="mt-1 text-2xl font-semibold text-slate-900">–</p>
                <p class="mt-1 text-xs text-slate-400">aktif melayani hari ini</p>
            </div>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Antrean per poli --}}
        <div class="card col-span-1 lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Antrean per poli — hari ini</h2>
                <span id="queue-table-updated" class="text-xs text-slate-400"></span>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Poli</th>
                            <th>Menunggu</th>
                            <th>Dipanggil</th>
                            <th>Selesai</th>
                            <th>Dibatalkan</th>
                        </tr>
                    </thead>
                    <tbody id="queue-table-body">
                        <tr><td colspan="5" class="text-center text-slate-400">Memuat…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Dokter teraktif --}}
        <div class="card col-span-1">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Dokter</h2>
                <a href="{{ route('admin.doctors') }}" class="text-sm font-medium text-clinic-700 hover:underline">Kelola →</a>
            </div>
            <ul id="doctor-quick-list" class="divide-y divide-slate-100">
                <li class="px-5 py-4 text-sm text-slate-400">Memuat…</li>
            </ul>
        </div>
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const { api, toastError, escapeHtml } = window.AdminApp;

    function todayStr() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    async function loadQueueStats({ silent = false } = {}) {
        try {
            const res = await api.get('/api/queues');
            const tickets = res?.data ?? [];

            const byPoly = {};
            let waitingTotal = 0;
            tickets.forEach((t) => {
                byPoly[t.poly] ??= { waiting: 0, called: 0, finished: 0, cancelled: 0 };
                byPoly[t.poly][t.status] = (byPoly[t.poly][t.status] ?? 0) + 1;
                if (t.status === 'waiting') waitingTotal += 1;
            });

            document.getElementById('stat-waiting-total').textContent = waitingTotal;
            const polys = Object.keys(byPoly);
            document.getElementById('stat-poly-count').textContent = polys.length;
            document.getElementById('stat-waiting-detail').textContent = polys.length
                ? `Tersebar di ${polys.length} poli aktif hari ini.`
                : 'Belum ada pasien mengambil nomor hari ini.';

            const tbody = document.getElementById('queue-table-body');
            if (!polys.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-slate-400">Belum ada antrean hari ini.</td></tr>';
            } else {
                tbody.innerHTML = polys.sort().map((poly) => {
                    const row = byPoly[poly];
                    return `<tr>
                        <td class="font-medium text-slate-800">${escapeHtml(poly)}</td>
                        <td>${row.waiting ?? 0}</td>
                        <td>${row.called ?? 0}</td>
                        <td>${row.finished ?? 0}</td>
                        <td>${row.cancelled ?? 0}</td>
                    </tr>`;
                }).join('');
            }
            const now = new Date();
            const tanggal = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            document.getElementById('queue-table-updated').textContent =
                `Antrean ${tanggal} · reset 00.00 · terakhir dimuat ${now.toLocaleTimeString('id-ID')}`;
        } catch (error) {
            document.getElementById('stat-waiting-total').textContent = '–';
            document.getElementById('stat-waiting-detail').textContent = 'Gagal memuat data antrean.';
            document.getElementById('queue-table-body').innerHTML =
                '<tr><td colspan="5" class="text-center text-rose-500">Gagal memuat — cek token staf.</td></tr>';
            if (!silent) toastError(error, 'Gagal memuat data antrean.');
        }
    }

    async function loadDoctorStats() {
        try {
            const res = await api.get('/api/doctors');
            const doctors = res?.data ?? [];
            const active = doctors.filter((d) => d.is_active).length;
            const schedulesTotal = doctors.reduce((sum, d) => sum + (d.schedules?.length ?? 0), 0);

            document.getElementById('stat-doctors-active').textContent = active;
            document.getElementById('stat-doctors-total').textContent = `dari ${doctors.length} dokter terdaftar`;
            document.getElementById('stat-schedules-total').textContent = schedulesTotal;

            const list = document.getElementById('doctor-quick-list');
            if (!doctors.length) {
                list.innerHTML = '<li class="px-5 py-4 text-sm text-slate-400">Belum ada dokter terdaftar.</li>';
            } else {
                list.innerHTML = doctors.slice(0, 5).map((d) => `
                    <li class="flex items-center justify-between px-5 py-3">
                        <div>
                            <p class="text-sm font-medium text-slate-800">${escapeHtml(d.name)}</p>
                            <p class="text-xs text-slate-400">${escapeHtml(d.specialization)} · ${escapeHtml(d.poly)}</p>
                        </div>
                        <span class="${d.is_active ? 'badge-green' : 'badge-slate'}">${d.is_active ? 'Aktif' : 'Nonaktif'}</span>
                    </li>
                `).join('');
            }
        } catch (error) {
            document.getElementById('stat-doctors-active').textContent = '–';
            document.getElementById('doctor-quick-list').innerHTML =
                '<li class="px-5 py-4 text-sm text-rose-500">Gagal memuat — cek token staf.</li>';
            toastError(error, 'Gagal memuat data dokter.');
        }
    }

    async function loadAppointmentStats() {
        try {
            const res = await api.get('/api/appointments', { date: todayStr() });
            const total = res?.total ?? res?.data?.length ?? 0;
            document.getElementById('stat-appointments-today').textContent = total;
        } catch (error) {
            document.getElementById('stat-appointments-today').textContent = '–';
            // Tidak toast di sini supaya tidak numpuk dengan toast lain kalau token belum diatur.
        }
    }

    function refreshAll() {
        loadQueueStats();
        loadDoctorStats();
        loadAppointmentStats();
    }

    refreshAll();
    window.addEventListener('staff-token-changed', refreshAll);

    // Antrean berjalan: muat ulang tiap 15 detik. Tanggal dihitung ulang setiap kali,
    // jadi lewat tengah malam tabel otomatis pindah ke antrean hari baru.
    setInterval(() => {
        loadQueueStats({ silent: true });
        loadAppointmentStats();
    }, 15000);
});
</script>
@endsection