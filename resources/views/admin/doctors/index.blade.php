@extends('layouts.admin')

@section('title', 'Dokter & Jadwal')
@section('subtitle', 'Kelola data dokter dan jadwal praktik per poli')

@section('content')
    <div class="card">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input id="doctor-search" type="text" placeholder="Cari nama atau poli…" class="field-input w-full sm:w-64">
                <select id="doctor-filter-status" class="field-input w-full sm:w-40">
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
            <button id="open-doctor-create" type="button" class="btn-primary shrink-0">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4v12M4 10h12" stroke-linecap="round"/></svg>
                Tambah Dokter
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Dokter</th>
                        <th>Poli</th>
                        <th>Telepon</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="doctor-table-body">
                    <tr><td colspan="6" class="text-center text-slate-400">Memuat data dokter…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal: tambah / edit dokter --}}
    <div id="doctor-modal" class="modal-overlay hidden">
        <div class="modal-panel">
            <form id="doctor-form" novalidate>
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 id="doctor-modal-title" class="text-base font-semibold text-slate-900">Tambah Dokter</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="field-label" for="doctor-name">Nama dokter</label>
                        <input id="doctor-name" name="name" type="text" class="field-input" required placeholder="dr. Nama Lengkap">
                        <p class="field-error" data-error-for="name"></p>
                    </div>
                    <div>
                        <label class="field-label" for="doctor-specialization">Spesialisasi</label>
                        <input id="doctor-specialization" name="specialization" type="text" class="field-input" required placeholder="Dokter Umum, Gigi, dsb.">
                        <p class="field-error" data-error-for="specialization"></p>
                    </div>
                    <div>
                        <label class="field-label" for="doctor-poly">Poli</label>
                        <input id="doctor-poly" name="poly" type="text" class="field-input" required placeholder="Poli Umum">
                        <p class="field-error" data-error-for="poly"></p>
                    </div>
                    <div>
                        <label class="field-label" for="doctor-phone">Telepon (opsional)</label>
                        <input id="doctor-phone" name="phone" type="text" class="field-input" placeholder="08xxxxxxxxxx">
                        <p class="field-error" data-error-for="phone"></p>
                    </div>
                    <div class="flex items-center gap-2 pt-6">
                        <input id="doctor-is-active" name="is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-clinic-700 focus:ring-clinic-300">
                        <label for="doctor-is-active" class="text-sm text-slate-600">Aktif (tampil untuk pasien)</label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button id="cancel-doctor-modal" type="button" class="btn-outline">Batal</button>
                    <button type="submit" class="btn-primary"><span id="doctor-submit-label">Tambah Dokter</span></button>
                </div>
            </form>
            <button id="close-doctor-modal" type="button" class="icon-btn absolute right-4 top-4" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 5 10 10M15 5 5 15" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>

    {{-- Modal: kelola jadwal --}}
    <div id="schedule-modal" class="modal-overlay hidden">
        <div class="modal-panel max-w-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 id="schedule-modal-title" class="text-base font-semibold text-slate-900">Jadwal</h2>
            </div>

            <div id="schedule-list" class="max-h-64 divide-y divide-slate-100 overflow-y-auto"></div>

            <form id="schedule-form" class="border-t border-slate-100 px-5 py-4" novalidate>
                <p class="field-label mb-3">Tambah / edit sesi</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="col-span-2 sm:col-span-1">
                        <label class="field-label" for="schedule-day">Hari</label>
                        <select id="schedule-day" name="day_of_week" class="field-input" required>
                            <option value="1">Senin</option>
                            <option value="2">Selasa</option>
                            <option value="3">Rabu</option>
                            <option value="4">Kamis</option>
                            <option value="5">Jumat</option>
                            <option value="6">Sabtu</option>
                            <option value="7">Minggu</option>
                        </select>
                        <p class="field-error" data-error-for="day_of_week"></p>
                    </div>
                    <div>
                        <label class="field-label" for="schedule-start">Mulai</label>
                        <input id="schedule-start" name="start_time" type="time" class="field-input" required>
                        <p class="field-error" data-error-for="start_time"></p>
                    </div>
                    <div>
                        <label class="field-label" for="schedule-end">Selesai</label>
                        <input id="schedule-end" name="end_time" type="time" class="field-input" required>
                        <p class="field-error" data-error-for="end_time"></p>
                    </div>
                    <div>
                        <label class="field-label" for="schedule-quota">Kuota maks</label>
                        <input id="schedule-quota" name="max_quota" type="number" min="1" max="30" class="field-input" required>
                        <p class="field-error" data-error-for="max_quota"></p>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <button id="cancel-schedule-edit" type="button" class="btn-outline hidden">Batal Edit</button>
                    <button type="submit" class="btn-primary"><span id="schedule-submit-label">Tambah Jadwal</span></button>
                </div>
            </form>

            <button id="close-schedule-modal" type="button" class="icon-btn absolute right-4 top-4" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 5 10 10M15 5 5 15" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const { api, toast, toastError, escapeHtml, DAY_NAMES, formatTime } = window.AdminApp;

    let doctors = [];
    let editingDoctorId = null;
    let scheduleDoctor = null;
    let editingScheduleId = null;

    // ---------- Util ----------
    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach((el) => { el.textContent = ''; });
    }

    function applyFieldErrors(form, errors) {
        if (!errors) return;
        Object.entries(errors).forEach(([field, messages]) => {
            const el = form.querySelector(`[data-error-for="${field}"]`);
            if (el) el.textContent = messages[0];
        });
    }

    // ---------- Daftar dokter ----------
    async function loadDoctors() {
        try {
            const res = await api.get('/api/doctors');
            doctors = res?.data ?? [];
            renderDoctorTable();
        } catch (error) {
            document.getElementById('doctor-table-body').innerHTML =
                '<tr><td colspan="6" class="text-center text-rose-500">Gagal memuat — pastikan token staf benar.</td></tr>';
            toastError(error, 'Gagal memuat data dokter.');
        }
    }

    function renderDoctorTable() {
        const search = document.getElementById('doctor-search').value.trim().toLowerCase();
        const statusFilter = document.getElementById('doctor-filter-status').value;

        const filtered = doctors.filter((d) => {
            const matchesSearch = !search
                || d.name.toLowerCase().includes(search)
                || d.poly.toLowerCase().includes(search)
                || d.specialization.toLowerCase().includes(search);
            const matchesStatus = statusFilter === 'all'
                || (statusFilter === 'active' && d.is_active)
                || (statusFilter === 'inactive' && !d.is_active);
            return matchesSearch && matchesStatus;
        });

        const tbody = document.getElementById('doctor-table-body');
        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-slate-400">Tidak ada dokter yang cocok.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map((d) => `
            <tr>
                <td>
                    <p class="font-medium text-slate-800">${escapeHtml(d.name)}</p>
                    <p class="text-xs text-slate-400">${escapeHtml(d.specialization)}</p>
                </td>
                <td>${escapeHtml(d.poly)}</td>
                <td>${d.phone ? escapeHtml(d.phone) : '<span class="text-slate-300">—</span>'}</td>
                <td>
                    <button type="button" class="text-sm font-medium text-clinic-700 hover:underline" data-action="schedules" data-id="${d.id}">
                        ${d.schedules?.length ?? 0} sesi · Kelola
                    </button>
                </td>
                <td>
                    <button type="button" class="${d.is_active ? 'badge-green' : 'badge-slate'}" data-action="toggle-active" data-id="${d.id}" title="Klik untuk ubah status">
                        ${d.is_active ? 'Aktif' : 'Nonaktif'}
                    </button>
                </td>
                <td class="text-right">
                    <button type="button" class="icon-btn" data-action="edit" data-id="${d.id}" aria-label="Edit">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m13.5 3.5 3 3L7 16H4v-3l9.5-9.5Z" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" class="icon-btn hover:text-rose-600" data-action="delete" data-id="${d.id}" aria-label="Hapus">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4.5 6h11M8 6V4.5h4V6M6 6l.6 9.4a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9L14 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    document.getElementById('doctor-search').addEventListener('input', renderDoctorTable);
    document.getElementById('doctor-filter-status').addEventListener('change', renderDoctorTable);

    document.getElementById('doctor-table-body').addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const doctor = doctors.find((d) => d.id === id);
        if (!doctor) return;

        if (btn.dataset.action === 'edit') openDoctorModal(doctor);
        if (btn.dataset.action === 'delete') deleteDoctor(doctor);
        if (btn.dataset.action === 'toggle-active') toggleActive(doctor);
        if (btn.dataset.action === 'schedules') openScheduleModal(doctor);
    });

    // ---------- Modal dokter (tambah / edit) ----------
    const doctorModal = document.getElementById('doctor-modal');
    const doctorForm = document.getElementById('doctor-form');

    function openDoctorModal(doctor = null) {
        editingDoctorId = doctor?.id ?? null;
        clearFieldErrors(doctorForm);
        doctorForm.reset();

        document.getElementById('doctor-modal-title').textContent = doctor ? 'Edit Dokter' : 'Tambah Dokter';
        document.getElementById('doctor-submit-label').textContent = doctor ? 'Simpan Perubahan' : 'Tambah Dokter';

        if (doctor) {
            doctorForm.elements.name.value = doctor.name;
            doctorForm.elements.specialization.value = doctor.specialization;
            doctorForm.elements.poly.value = doctor.poly;
            doctorForm.elements.phone.value = doctor.phone ?? '';
            doctorForm.elements.is_active.checked = !!doctor.is_active;
        } else {
            doctorForm.elements.is_active.checked = true;
        }

        doctorModal.classList.remove('hidden');
    }

    function closeDoctorModal() {
        doctorModal.classList.add('hidden');
    }

    document.getElementById('open-doctor-create').addEventListener('click', () => openDoctorModal(null));
    document.getElementById('close-doctor-modal').addEventListener('click', closeDoctorModal);
    document.getElementById('cancel-doctor-modal').addEventListener('click', closeDoctorModal);
    doctorModal.addEventListener('click', (e) => { if (e.target === doctorModal) closeDoctorModal(); });

    doctorForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(doctorForm);

        const payload = {
            name: doctorForm.elements.name.value.trim(),
            specialization: doctorForm.elements.specialization.value.trim(),
            poly: doctorForm.elements.poly.value.trim(),
            phone: doctorForm.elements.phone.value.trim() || null,
            is_active: doctorForm.elements.is_active.checked,
        };

        const submitBtn = doctorForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        try {
            if (editingDoctorId) {
                await api.patch(`/api/doctors/${editingDoctorId}`, payload);
                toast('Data dokter berhasil diperbarui.', 'success');
            } else {
                await api.post('/api/doctors', payload);
                toast('Dokter baru berhasil ditambahkan.', 'success');
            }
            closeDoctorModal();
            await loadDoctors();
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(doctorForm, error.errors);
            } else {
                toastError(error, 'Gagal menyimpan data dokter.');
            }
        } finally {
            submitBtn.disabled = false;
        }
    });

    async function deleteDoctor(doctor) {
        if (!confirm(`Hapus dokter "${doctor.name}"? Tindakan ini tidak bisa dibatalkan.`)) return;
        try {
            await api.del(`/api/doctors/${doctor.id}`);
            toast('Dokter berhasil dihapus.', 'success');
            await loadDoctors();
        } catch (error) {
            if (error.code === 'DOCTOR_HAS_APPOINTMENTS') {
                toast(error.message + ' Gunakan tombol status untuk menonaktifkan.', 'error');
            } else {
                toastError(error, 'Gagal menghapus dokter.');
            }
        }
    }

    async function toggleActive(doctor) {
        try {
            await api.patch(`/api/doctors/${doctor.id}`, { is_active: !doctor.is_active });
            toast(`Dokter ${doctor.name} sekarang ${!doctor.is_active ? 'aktif' : 'nonaktif'}.`, 'success');
            await loadDoctors();
        } catch (error) {
            toastError(error, 'Gagal mengubah status dokter.');
        }
    }

    // ---------- Modal jadwal ----------
    const scheduleModal = document.getElementById('schedule-modal');
    const scheduleForm = document.getElementById('schedule-form');

    function openScheduleModal(doctor) {
        scheduleDoctor = doctor;
        editingScheduleId = null;
        document.getElementById('schedule-modal-title').textContent = `Jadwal — ${doctor.name}`;
        resetScheduleForm();
        scheduleModal.classList.remove('hidden');
        loadSchedules();
    }

    function closeScheduleModal() {
        scheduleModal.classList.add('hidden');
        scheduleDoctor = null;
    }

    function resetScheduleForm() {
        editingScheduleId = null;
        scheduleForm.reset();
        scheduleForm.elements.max_quota.value = 30;
        clearFieldErrors(scheduleForm);
        document.getElementById('schedule-submit-label').textContent = 'Tambah Jadwal';
        document.getElementById('cancel-schedule-edit').classList.add('hidden');
    }

    document.getElementById('close-schedule-modal').addEventListener('click', closeScheduleModal);
    scheduleModal.addEventListener('click', (e) => { if (e.target === scheduleModal) closeScheduleModal(); });
    document.getElementById('cancel-schedule-edit').addEventListener('click', resetScheduleForm);

    async function loadSchedules() {
        const list = document.getElementById('schedule-list');
        list.innerHTML = '<p class="px-5 py-4 text-sm text-slate-400">Memuat jadwal…</p>';
        try {
            const res = await api.get(`/api/doctors/${scheduleDoctor.id}/schedules`);
            renderScheduleList(res?.data ?? []);
        } catch (error) {
            list.innerHTML = '<p class="px-5 py-4 text-sm text-rose-500">Gagal memuat jadwal.</p>';
            toastError(error, 'Gagal memuat jadwal.');
        }
    }

    function renderScheduleList(schedules) {
        const list = document.getElementById('schedule-list');
        if (!schedules.length) {
            list.innerHTML = '<p class="px-5 py-4 text-sm text-slate-400">Belum ada jadwal untuk dokter ini.</p>';
            return;
        }
        list.innerHTML = schedules.map((s) => `
            <div class="flex items-center justify-between px-5 py-3">
                <div>
                    <p class="text-sm font-medium text-slate-800">${DAY_NAMES[s.day_of_week] ?? '-'}</p>
                    <p class="text-xs text-slate-400">${formatTime(s.start_time)}–${formatTime(s.end_time)} · maks ${s.max_quota} pasien</p>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" class="icon-btn" data-schedule-action="edit" data-id="${s.id}" aria-label="Edit jadwal">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m13.5 3.5 3 3L7 16H4v-3l9.5-9.5Z" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" class="icon-btn hover:text-rose-600" data-schedule-action="delete" data-id="${s.id}" aria-label="Hapus jadwal">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4.5 6h11M8 6V4.5h4V6M6 6l.6 9.4a1 1 0 0 0 1 .9h4.8a1 1 0 0 0 1-.9L14 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </div>
            </div>
        `).join('');

        list.querySelectorAll('[data-schedule-action="edit"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const schedule = schedules.find((s) => s.id === Number(btn.dataset.id));
                if (!schedule) return;
                editingScheduleId = schedule.id;
                scheduleForm.elements.day_of_week.value = schedule.day_of_week;
                scheduleForm.elements.start_time.value = formatTime(schedule.start_time);
                scheduleForm.elements.end_time.value = formatTime(schedule.end_time);
                scheduleForm.elements.max_quota.value = schedule.max_quota;
                document.getElementById('schedule-submit-label').textContent = 'Simpan Perubahan';
                document.getElementById('cancel-schedule-edit').classList.remove('hidden');
            });
        });

        list.querySelectorAll('[data-schedule-action="delete"]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                if (!confirm('Hapus jadwal ini?')) return;
                try {
                    await api.del(`/api/schedules/${btn.dataset.id}`);
                    toast('Jadwal berhasil dihapus.', 'success');
                    await loadSchedules();
                    await loadDoctors();
                } catch (error) {
                    toastError(error, 'Gagal menghapus jadwal.');
                }
            });
        });
    }

    scheduleForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFieldErrors(scheduleForm);

        const payload = {
            day_of_week: Number(scheduleForm.elements.day_of_week.value),
            start_time: scheduleForm.elements.start_time.value,
            end_time: scheduleForm.elements.end_time.value,
            max_quota: Number(scheduleForm.elements.max_quota.value) || 30,
        };

        // Aturan K05: maksimal 30 pasien per sesi dokter.
        const quota = Number(scheduleForm.elements.max_quota.value);
        if (!Number.isInteger(quota) || quota < 1 || quota > 30) {
            applyFieldErrors(scheduleForm, { max_quota: ['Isi 1 sampai 30 pasien.'] });
            return;
        }

        const submitBtn = scheduleForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        try {
            if (editingScheduleId) {
                await api.put(`/api/schedules/${editingScheduleId}`, payload);
                toast('Jadwal berhasil diperbarui.', 'success');
            } else {
                await api.post(`/api/doctors/${scheduleDoctor.id}/schedules`, payload);
                toast('Jadwal baru berhasil ditambahkan.', 'success');
            }
            resetScheduleForm();
            await loadSchedules();
            await loadDoctors();
        } catch (error) {
            if (error.status === 422) {
                applyFieldErrors(scheduleForm, error.errors);
            } else {
                toastError(error, 'Gagal menyimpan jadwal. Periksa kemungkinan jadwal bentrok.');
            }
        } finally {
            submitBtn.disabled = false;
        }
    });

    loadDoctors();
    window.addEventListener('staff-token-changed', loadDoctors);
});
</script>
@endsection