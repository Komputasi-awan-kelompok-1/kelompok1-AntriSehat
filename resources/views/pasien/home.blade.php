<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Pasien - AntriSehat</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased"
      data-user="{{ auth()->id() }}" data-today="{{ \App\Support\ClinicClock::today() }}">
    <header class="flex items-center justify-between bg-teal-900 px-4 py-3 text-white md:px-8">
        <span class="text-lg font-bold tracking-tight">AntriSehat</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-white/30 px-4 py-2 text-sm font-medium hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white">Keluar</button>
        </form>
    </header>

    <main class="mx-auto max-w-5xl space-y-8 p-4 md:p-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Halo, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">Ambil nomor antrean untuk hari ini atau buat janji temu.</p>
        </div>

        <section id="my-tickets" class="grid gap-4 sm:grid-cols-2" aria-live="polite"></section>

        <section>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold text-slate-900">Antrean berjalan</h2>
                <span id="display-updated" class="text-xs text-slate-400"></span>
            </div>
            <div id="display" class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <p class="text-sm text-slate-400">Memuat…</p>
            </div>
        </section>

        <div class="grid gap-5 md:grid-cols-2">
            <form id="queue-form" class="card self-start p-5">
                <h2 class="font-semibold text-slate-900">Ambil nomor antrean</h2>
                <p class="mb-3 text-xs text-slate-500">Berlaku untuk hari ini.</p>

                <label class="field-label" for="queue-name">Nama pasien</label>
                <input id="queue-name" class="field-input" value="{{ auth()->user()->name }}" required minlength="2" maxlength="150">

                <label class="field-label mt-3" for="queue-poly">Poli</label>
                <select id="queue-poly" class="field-input" required></select>

                <p id="queue-message" class="mt-3 text-sm" role="status"></p>
                <button id="queue-submit" type="submit" class="btn-primary mt-3 w-full" disabled>Ambil Nomor</button>
            </form>

            <form id="appt-form" class="card self-start p-5">
                <h2 class="font-semibold text-slate-900">Buat janji temu</h2>
                <p class="mb-3 text-xs text-slate-500">Sesuai hari praktik dokter.</p>

                <label class="field-label" for="appt-name">Nama pasien</label>
                <input id="appt-name" class="field-input" value="{{ auth()->user()->name }}" required minlength="2" maxlength="150">

                <label class="field-label mt-3" for="appt-doctor">Dokter</label>
                <select id="appt-doctor" class="field-input" required></select>

                <label class="field-label mt-3" for="appt-date">Tanggal</label>
                <input id="appt-date" type="date" class="field-input" required>

                <label class="field-label mt-3" for="appt-schedule">Sesi praktik</label>
                <select id="appt-schedule" class="field-input" required></select>
                <p id="appt-info" class="mt-2 text-xs text-slate-500"></p>

                <p id="appt-message" class="mt-3 text-sm" role="status"></p>
                <button id="appt-submit" type="submit" class="btn-primary mt-3 w-full" disabled>Buat Janji Temu</button>
            </form>
        </div>
    </main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    const DAYS = { 1: 'Senin', 2: 'Selasa', 3: 'Rabu', 4: 'Kamis', 5: 'Jumat', 6: 'Sabtu', 7: 'Minggu' };
    const { user, today } = document.body.dataset;
    const STORE = `antrisehat_tiket_${user}`;

    const escapeHtml = (value) => {
        const el = document.createElement('div');
        el.textContent = value ?? '';
        return el.innerHTML.replace(/"/g, '&quot;');
    };
    const time = (value) => (value ? value.slice(0, 5) : '-');

    // Semua endpoint di halaman ini publik, jadi tidak memakai token staf.
    async function api(path, body) {
        const response = await fetch(path, {
            method: body ? 'POST' : 'GET',
            headers: { Accept: 'application/json', ...(body && { 'Content-Type': 'application/json' }) },
            body: body ? JSON.stringify(body) : undefined,
        });
        const payload = await response.json().catch(() => null);
        if (!response.ok) {
            const detail = Object.values(payload?.errors ?? {})[0]?.[0];
            throw new Error(detail || payload?.message || `Permintaan gagal (${response.status}).`);
        }
        return payload;
    }

    function message(id, text, ok = true) {
        $(id).textContent = text;
        $(id).className = `mt-3 text-sm ${ok ? 'text-emerald-700' : 'text-rose-600'}`;
    }

    // ---------- Tiket saya (disimpan di browser ini) ----------
    function readTickets() {
        try { return JSON.parse(localStorage.getItem(STORE)) || []; } catch { return []; }
    }
    function saveTickets() {
        try { localStorage.setItem(STORE, JSON.stringify(tickets)); } catch { /* abaikan */ }
    }
    let tickets = readTickets();
    let display = null;
    let displayRequest = 0;

    function ticketStatus(ticket) {
        const row = display?.polies.find((p) => p.poly === ticket.poly);
        if (!row) return ['Memuat status…', 'badge-slate'];
        if (row.now_serving?.id === ticket.id) return ['Giliran Anda, silakan masuk', 'badge-green'];
        // next_waiting = nomor menunggu terkecil. Kalau sudah melewati nomor kita, tiket tidak lagi menunggu.
        if (!row.next_waiting || row.next_waiting.queue_number > ticket.number) {
            return ['Tidak lagi menunggu. Tanyakan petugas bila belum dilayani', 'badge-slate'];
        }
        return [row.next_waiting.id === ticket.id ? 'Anda berikutnya' : 'Menunggu', 'badge-amber'];
    }

    function renderTickets() {
        $('my-tickets').innerHTML = tickets.map((t) => {
            const [label, badge] = ticketStatus(t);
            return `<div class="card p-5 text-center">
                <p class="text-sm text-slate-500">Nomor antrean Anda — ${escapeHtml(t.poly)}</p>
                <p class="mt-1 text-5xl font-bold tabular-nums text-teal-900">${t.number}</p>
                <p class="mt-1 text-sm text-slate-600">${escapeHtml(t.name)}</p>
                <p class="mt-3"><span class="${badge}">${label}</span></p>
            </div>`;
        }).join('');
    }

    // ---------- Antrean berjalan ----------
    async function loadDisplay() {
        const current = ++displayRequest;
        try {
            const res = await api('/api/display');
            if (current !== displayRequest) return;
            display = res.data;
            // Hari berganti: nomor kemarin sudah tidak berlaku.
            tickets = tickets.filter((t) => t.date === display.date);
            saveTickets();
            // Hanya nomor yang ditampilkan, nama pasien lain tidak.
            $('display').innerHTML = display.polies.length ? display.polies.map((p) => `
                <div class="card p-4 text-center">
                    <p class="text-sm text-slate-500">${escapeHtml(p.poly)}</p>
                    <p class="mt-1 text-4xl font-semibold tabular-nums text-slate-900">${p.now_serving?.queue_number ?? '–'}</p>
                    <p class="mt-1 text-xs text-slate-400">${p.waiting_count} menunggu</p>
                </div>`).join('') : '<p class="text-sm text-slate-400">Belum ada poli aktif.</p>';
            $('display-updated').textContent = 'Terakhir dimuat ' + new Date().toLocaleTimeString('id-ID');
            renderTickets();
        } catch (error) {
            if (current === displayRequest) $('display-updated').textContent = 'Gagal memuat antrean, mencoba lagi…';
        }
    }

    $('queue-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const name = $('queue-name').value.trim();
        const poly = $('queue-poly').value;
        const duplicate = tickets.some((t) => t.poly === poly && t.name.toLowerCase() === name.toLowerCase());
        if (duplicate && !confirm(`${name} sudah punya nomor di poli ${poly}. Ambil lagi?`)) return;

        $('queue-submit').disabled = true;
        try {
            const res = await api('/api/queues', { poly, patient_name: name });
            const t = res.data;
            tickets.push({ id: t.id, number: t.queue_number, poly: t.poly, name: t.patient_name, date: String(t.date).slice(0, 10) });
            saveTickets();
            display = null;
            renderTickets();
            message('queue-message', `Nomor ${t.queue_number} berhasil diambil. ${res.waiting_ahead} orang menunggu di depan Anda.`);
            loadDisplay();
        } catch (error) {
            message('queue-message', error.message, false);
        }
        $('queue-submit').disabled = false;
    });

    // ---------- Janji temu ----------
    let doctors = [];
    let quotaRequest = 0;

    function setInfo(text, canSubmit = false) {
        quotaRequest += 1;
        $('appt-info').textContent = text;
        $('appt-submit').disabled = !canSubmit;
    }

    function fillSessions() {
        const doctor = doctors.find((d) => d.id === Number($('appt-doctor').value));
        const date = $('appt-date').value;
        const all = doctor?.schedules ?? [];
        const weekday = date ? (new Date(`${date}T00:00:00`).getDay() || 7) : null;
        const sessions = all.filter((s) => s.day_of_week === weekday)
            .sort((a, b) => a.start_time.localeCompare(b.start_time));

        $('appt-schedule').innerHTML = sessions.length
            ? sessions.map((s) => `<option value="${s.id}">${time(s.start_time)}–${time(s.end_time)}</option>`).join('')
            : '<option value="">Tidak ada sesi</option>';

        if (!doctor || !date) return setInfo('Pilih dokter dan tanggal.');
        if (!sessions.length) {
            const days = [...new Set(all.map((s) => s.day_of_week))].sort().map((d) => DAYS[d]).join(', ');
            return setInfo(days ? `Dokter ini praktik hari: ${days}.` : 'Dokter ini belum punya jadwal.');
        }
        return checkQuota();
    }

    async function checkQuota() {
        const schedule = $('appt-schedule').value;
        const date = $('appt-date').value;
        setInfo('Mengecek kuota…');
        const current = quotaRequest;
        try {
            const { data } = await api(`/api/schedules/${schedule}/availability?date=${date}`);
            if (current !== quotaRequest) return;
            setInfo(data.remaining > 0 ? `Sisa kuota ${data.remaining} dari ${data.max_quota}.` : 'Kuota sesi ini penuh.', data.remaining > 0);
        } catch (error) {
            if (current === quotaRequest) setInfo(error.message);
        }
    }

    ['appt-doctor', 'appt-date'].forEach((id) => $(id).addEventListener('change', () => { message('appt-message', ''); fillSessions(); }));
    $('appt-schedule').addEventListener('change', () => { message('appt-message', ''); checkQuota(); });

    $('appt-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        $('appt-submit').disabled = true;
        try {
            const { data } = await api('/api/appointments', {
                patient_name: $('appt-name').value.trim(),
                doctor_id: Number($('appt-doctor').value),
                schedule_id: Number($('appt-schedule').value),
                appointment_date: $('appt-date').value,
            });
            message('appt-message', `Janji temu dibuat: ${data.doctor.name}, ${data.appointment_date}, ${time(data.schedule.start_time)}–${time(data.schedule.end_time)}. Catat atau screenshot informasi ini.`);
        } catch (error) {
            message('appt-message', error.message, false);
        }
        checkQuota();
    });

    async function loadDoctors() {
        try {
            const res = await api('/api/doctors?active=1');
            doctors = res.data ?? [];
            const polys = [...new Set(doctors.map((d) => d.poly))].sort();
            $('queue-poly').innerHTML = polys.map((p) => `<option value="${escapeHtml(p)}">${escapeHtml(p)}</option>`).join('');
            $('queue-submit').disabled = !polys.length;
            $('appt-doctor').innerHTML = '<option value="">Pilih dokter</option>'
                + doctors.map((d) => `<option value="${d.id}">${escapeHtml(d.name)} — ${escapeHtml(d.poly)}</option>`).join('');
            fillSessions();
        } catch (error) {
            message('queue-message', 'Gagal memuat daftar poli. Muat ulang halaman.', false);
        }
    }

    $('appt-date').min = today;
    $('appt-date').value = today;
    renderTickets();
    loadDoctors();
    loadDisplay();
    setInterval(loadDisplay, 5000);
});
</script>
</body>
</html>