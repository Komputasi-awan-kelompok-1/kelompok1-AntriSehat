<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — AntriSehat Admin</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="admin-shell">
    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        <aside class="hidden w-60 shrink-0 flex-col border-r border-slate-200 bg-white px-4 py-6 lg:flex">
            <div class="mb-8 flex items-center gap-2.5 px-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-clinic-700 text-sm font-semibold text-white">AS</span>
                <div class="leading-tight">
                    <p class="text-sm font-semibold text-slate-900">AntriSehat</p>
                    <p class="text-xs text-slate-400">Panel Admin</p>
                </div>
            </div>

            <nav class="flex flex-1 flex-col gap-1">
                <a href="{{ route('admin.dashboard') }}" class="admin-sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 10.5 10 4l7 6.5M5 9v6.5a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('admin.doctors') }}" class="admin-sidebar-link {{ request()->routeIs('admin.doctors') ? 'is-active' : '' }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="10" cy="6.5" r="3"/><path d="M3.5 17c0-3 3-5 6.5-5s6.5 2 6.5 5" stroke-linecap="round"/></svg>
                    Dokter &amp; Jadwal
                </a>
                <a href="{{ route('admin.queues') }}" class="admin-sidebar-link {{ request()->routeIs('admin.queues') ? 'is-active' : '' }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="10" cy="10" r="7"/><path d="M10 6v4l2.5 2" stroke-linecap="round"/></svg>
                    Antrean
                </a>
                <a href="{{ route('admin.appointments') }}" class="admin-sidebar-link {{ request()->routeIs('admin.appointments') ? 'is-active' : '' }}">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3.5" y="4" width="13" height="13" rx="2"/><path d="M3.5 8h13M7 2.5v3M13 2.5v3" stroke-linecap="round"/></svg>
                    Janji Temu
                </a>
            </nav>

            <a href="{{ url('/') }}" class="admin-sidebar-link mt-4">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12.5 4 7 10l5.5 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kembali ke situs
            </a>
        </aside>

        {{-- Main --}}
        <div class="flex min-h-screen flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-4 sm:px-8">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">@yield('title', 'Dashboard')</h1>
                    <p class="text-sm text-slate-400">@yield('subtitle', 'Klinik AntriSehat')</p>
                </div>
                <div class="flex items-center gap-3">
                    <span id="staff-token-status" class="badge-amber">Token staf belum diatur</span>
                    <button id="open-staff-token-modal" type="button" class="btn-outline btn-sm">
                        Atur Token Staf
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-outline btn-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-8">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Modal: atur token staf --}}
    <div id="staff-token-modal" class="modal-overlay hidden">
        <div class="modal-panel">
            <form id="staff-token-form">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Token Staf (STAFF_API_TOKEN)</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Dipakai sebagai header <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">X-Staff-Token</code>
                        untuk endpoint staf. Nilainya sama dengan <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">STAFF_API_TOKEN</code>
                        di <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">.env</code> server ini. Token hanya disimpan
                        di browser kamu (localStorage), tidak dikirim ke mana pun selain server AntriSehat sendiri.
                    </p>
                </div>
                <div class="px-5 py-4">
                    <label class="field-label" for="staff-token-input">Token</label>
                    <input id="staff-token-input" name="token" type="text" autocomplete="off"
                           class="field-input font-mono" placeholder="contoh: k05-staff-token-123">
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                    <button id="cancel-staff-token-modal" type="button" class="btn-outline">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
            <button id="close-staff-token-modal" type="button" class="icon-btn absolute right-4 top-4" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 5 10 10M15 5 5 15" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>

    {{-- Toast container --}}
    <div id="toast-container" class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-full max-w-sm flex-col gap-2"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.AdminApp.initStaffTokenWidget();
        });
    </script>

    @yield('scripts')
</body>
</html>