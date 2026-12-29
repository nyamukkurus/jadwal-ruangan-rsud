@php
    $roomName = \App\Models\Room::query()->value('name') ?? 'Ruangan Utama';
    $activeSection = request()->routeIs('schedule.*') ? 'schedule' : (request()->routeIs('employees.*') ? 'employees' : 'settings');
    $pageTitle = $activeSection === 'schedule'
        ? 'Jadwal Dinas'
        : ($activeSection === 'employees' ? 'Manajemen Pegawai' : 'Pengaturan & Akun');
    $documentTitle = $activeSection === 'schedule'
        ? 'Jadwal Dinas Ruangan — '.$roomName
        : ($activeSection === 'employees'
            ? 'Manajemen Pegawai | Jadwal Dinas Ruangan'
            : ($activeSection === 'settings'
                ? 'Pengaturan & Akun | Jadwal Dinas Ruangan'
                : 'Sistem Penjadwalan Dinas Ruangan — RSUD Kramat Jati'));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#087f77">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-role" content="{{ auth()->user()->role }}">
    <title>{{ $documentTitle }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<div class="min-h-screen bg-[var(--color-bg)]">
    <aside id="desktopSidebar" class="app-sidebar no-print fixed inset-y-0 left-0 z-50 hidden w-[264px] flex-col border-r border-slate-200/90 bg-white transition-[width,transform] duration-300 lg:flex">
        <a href="{{ route('schedule.index') }}" class="flex h-[76px] shrink-0 items-center gap-3 px-5">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-slate-100 bg-white shadow-sm">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Kramat Jati" class="h-10 w-10 object-contain">
            </div>
            <div class="sidebar-brand-text min-w-0 leading-tight">
                <div class="truncate text-sm font-extrabold text-[var(--color-text-main)]">RSUD Kramat Jati</div>
                <div class="mt-1 truncate text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--color-brand-primary)]">{{ $roomName }}</div>
            </div>
        </a>

        <div class="mx-4 mb-2 h-px bg-slate-100"></div>

        <nav class="flex-1 px-3 py-4">
            <div class="sidebar-section-label mb-2 px-3 text-[10px] font-extrabold uppercase tracking-[0.16em] text-slate-400">Menu Utama</div>
            <div class="space-y-1.5">
                <a href="{{ route('schedule.index') }}" class="sidebar-link {{ $activeSection === 'schedule' ? 'is-active' : '' }}">
                    <span class="sidebar-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M8 14h3M8 18h3M14 14h3"/></svg>
                    </span>
                    <span>Jadwal Dinas</span>
                </a>
                <a href="{{ route('employees.index') }}" class="sidebar-link {{ $activeSection === 'employees' ? 'is-active' : '' }}">
                    <span class="sidebar-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                    </span>
                    <span>Pegawai</span>
                </a>
                <a href="{{ route('settings.index') }}" class="sidebar-link {{ $activeSection === 'settings' ? 'is-active' : '' }}">
                    <span class="sidebar-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06-1.86 1.86-.06-.06A1.7 1.7 0 0016 18.4a1.7 1.7 0 00-1 .6 1.7 1.7 0 00-.4 1.1V20h-2.64v-.09A1.7 1.7 0 0011 18.8a1.7 1.7 0 00-1.88.34l-.06.06-1.86-1.86.06-.06A1.7 1.7 0 007.6 15a1.7 1.7 0 00-.6-1 1.7 1.7 0 00-1.1-.4H5.8v-2.64h.09A1.7 1.7 0 007 10a1.7 1.7 0 00-.34-1.88l-.06-.06L8.46 6.2l.06.06A1.7 1.7 0 0010.4 6.6a1.7 1.7 0 001-.6 1.7 1.7 0 00.4-1.1V4.8h2.64v.09A1.7 1.7 0 0016 6a1.7 1.7 0 001.88-.34l.06-.06 1.86 1.86-.06.06A1.7 1.7 0 0019.4 9c.22.43.6.78 1.06 1 .3.13.64.2.98.2h.09v2.64h-.09A1.7 1.7 0 0020 13a1.7 1.7 0 00-.6 2z"/></svg>
                    </span>
                    <span>Pengaturan</span>
                </a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('settings.index') }}#akun" class="sidebar-link">
                        <span class="sidebar-icon">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M5.5 21a6.5 6.5 0 0113 0"/></svg>
                        </span>
                        <span>Akun</span>
                    </a>
                @endif
            </div>
        </nav>

        <div class="sidebar-logout-container mt-auto border-t border-slate-100 p-3">
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="sidebar-link sidebar-logout-button logout-button w-full cursor-pointer text-rose-600" style="touch-action: manipulation;" title="Logout" aria-label="Logout">
                    <span class="sidebar-icon">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/></svg>
                    </span>
                    <span class="sidebar-logout-label">Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <div id="mobileNavBackdrop" class="no-print fixed inset-0 z-[60] hidden bg-slate-950/35 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
    <aside id="mobileSidebar" class="no-print fixed inset-y-0 left-0 z-[70] flex w-[292px] max-w-[86vw] -translate-x-full flex-col bg-white shadow-2xl transition-transform duration-300 lg:hidden" aria-hidden="true">
        <div class="flex h-[76px] shrink-0 items-center justify-between px-4">
            <a href="{{ route('schedule.index') }}" class="flex min-w-0 items-center gap-3">
                <div class="flex h-12 w-[112px] shrink-0 items-center justify-center rounded-xl border border-slate-100 bg-white px-2 shadow-sm">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Kramat Jati" class="h-10 w-auto max-w-[96px] object-contain">
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="text-sm font-extrabold text-[var(--color-text-main)]">RSUD Kramat Jati</div>
                    <div class="mt-1 truncate text-[10px] font-bold uppercase tracking-wide text-[var(--color-brand-primary)]">{{ $roomName }}</div>
                </div>
            </a>
            <button id="closeMobileMenu" type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500" aria-label="Tutup menu">×</button>
        </div>
        <div class="mx-4 h-px bg-slate-100"></div>
        <nav class="mobile-sidebar-nav flex-1 px-3 py-5">
            <div class="mb-2 px-3 text-[10px] font-extrabold uppercase tracking-[0.16em] text-slate-400">Menu Utama</div>
            <div class="space-y-1.5">
                <a href="{{ route('schedule.index') }}" class="mobile-sidebar-link {{ $activeSection === 'schedule' ? 'is-active' : '' }}"><span class="sidebar-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M8 14h3M8 18h3M14 14h3"/></svg></span><span>Jadwal Dinas</span></a>
                <a href="{{ route('employees.index') }}" class="mobile-sidebar-link {{ $activeSection === 'employees' ? 'is-active' : '' }}"><span class="sidebar-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></span><span>Pegawai</span></a>
                <a href="{{ route('settings.index') }}" class="mobile-sidebar-link {{ $activeSection === 'settings' ? 'is-active' : '' }}"><span class="sidebar-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06-1.86 1.86-.06-.06A1.7 1.7 0 0016 18.4a1.7 1.7 0 00-1 .6 1.7 1.7 0 00-.4 1.1V20h-2.64v-.09A1.7 1.7 0 0011 18.8a1.7 1.7 0 00-1.88.34l-.06.06-1.86-1.86.06-.06A1.7 1.7 0 007.6 15a1.7 1.7 0 00-.6-1 1.7 1.7 0 00-1.1-.4H5.8v-2.64h.09A1.7 1.7 0 007 10a1.7 1.7 0 00-.34-1.88l-.06-.06L8.46 6.2l.06.06A1.7 1.7 0 0010.4 6.6a1.7 1.7 0 001-.6 1.7 1.7 0 00.4-1.1V4.8h2.64v.09A1.7 1.7 0 0016 6a1.7 1.7 0 001.88-.34l.06-.06 1.86 1.86-.06.06A1.7 1.7 0 0019.4 9c.22.43.6.78 1.06 1 .3.13.64.2.98.2h.09v2.64h-.09A1.7 1.7 0 0020 13a1.7 1.7 0 00-.6 2z"/></svg></span><span>Pengaturan</span></a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('settings.index') }}#akun" class="mobile-sidebar-link">
                        <span class="sidebar-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M5.5 21a6.5 6.5 0 0113 0"/></svg></span>
                        <span>Akun</span>
                    </a>
                @endif
            </div>
        </nav>
        <div class="sidebar-logout-container mt-auto border-t border-slate-100 p-3">
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="mobile-sidebar-link sidebar-logout-button logout-button w-full cursor-pointer text-rose-600" style="touch-action: manipulation;" title="Logout" aria-label="Logout">
                    <span class="sidebar-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/></svg>
                    </span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <header class="app-header no-print sticky top-0 z-40 h-[76px] border-b border-slate-200/90 bg-white/95 backdrop-blur lg:ml-[264px]">
        <div class="flex h-full items-center gap-3 px-4 lg:px-6">
            <button id="sidebarToggle" type="button" class="h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-[var(--color-brand-primary)] hover:bg-[var(--color-brand-soft)] hover:text-[var(--color-brand-primary)] flex" aria-label="Buka atau tutup sidebar" title="Buka atau tutup sidebar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div class="min-w-0">
                <div class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-[var(--color-brand-primary)]">Portal Ruangan</div>
                <div class="mt-0.5 truncate text-base font-extrabold text-[var(--color-text-main)]">{{ $pageTitle }}</div>
            </div>
            <x-live-clock class="live-clock-header print:hidden" />
            <div class="relative ml-auto">
                <button id="profileMenuToggle" type="button" class="profile-menu-toggle flex h-11 items-center gap-2 rounded-xl border border-transparent px-1.5 pr-2 text-left transition hover:border-slate-200 hover:bg-slate-50" aria-haspopup="true" aria-expanded="false" aria-controls="profileMenuDropdown">
                    <span class="hidden text-right sm:block">
                        <span class="block text-xs font-extrabold text-[var(--color-text-main)]">{{ auth()->user()->name }}</span>
                        <span class="mt-0.5 block text-[10px] font-bold uppercase tracking-wide text-[var(--color-text-muted)]">{{ auth()->user()->role }}</span>
                    </span>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-primary)] text-sm font-extrabold text-white shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <svg class="hidden text-slate-400 sm:block" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                </button>

                <div id="profileMenuDropdown" class="hidden absolute right-0 top-full mt-2 z-[9999] w-[280px] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_40px_rgba(15,23,42,0.16)]" role="menu">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3.5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-primary)] text-sm font-extrabold text-white">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-extrabold text-[var(--color-text-main)]">{{ auth()->user()->name }}</div>
                            <div class="mt-0.5 truncate text-xs text-[var(--color-text-muted)]">{{ auth()->user()->email }}</div>
                            <div class="mt-1 inline-flex rounded-full bg-[var(--color-brand-soft)] px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wide text-[var(--color-brand-primary-dark)]">{{ auth()->user()->role }}</div>
                        </div>
                    </div>
                    @if(auth()->user()->role === 'admin')
                        <a href="{{ route('settings.index') }}#akun" class="flex items-center gap-3 px-4 py-3 text-sm font-bold text-[var(--color-text-main)] transition hover:bg-slate-50" role="menuitem">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M5.5 21a6.5 6.5 0 0113 0"/></svg>
                            Lihat / Kelola Akun
                        </a>
                    @endif
                    <div class="border-t border-slate-100 p-2">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="logout-button flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-extrabold text-rose-700 transition hover:bg-rose-50" role="menuitem" aria-label="Keluar dari aplikasi">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/></svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="app-main px-4 py-5 pb-24 transition-[margin,width] duration-300 lg:ml-[264px] lg:w-[calc(100%-264px)] lg:px-6 lg:py-6 lg:pb-6">
        @yield('content')
    </main>
</div>
<nav class="no-print fixed inset-x-0 bottom-0 z-30 grid h-[56px] grid-cols-4 border-t border-slate-200 bg-white/95 backdrop-blur md:hidden" style="padding-bottom:env(safe-area-inset-bottom)">
    <a href="{{ route('schedule.index') }}" class="mobile-bottom-item {{ request()->routeIs('schedule.*')?'is-active':'' }}" aria-label="Jadwal">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>
        <span>Jadwal</span>
    </a>
    <button id="bottomRekapButton" type="button" class="mobile-bottom-item" aria-label="Rekap">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>
        <span>Rekap</span>
    </button>
    @if(auth()->user()->role === 'admin')
        <a href="{{ route('employees.index') }}" class="mobile-bottom-item {{ request()->routeIs('employees.*')?'is-active':'' }}" aria-label="Pegawai">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.87"/></svg>
            <span>Pegawai</span>
        </a>
    @else
        <a href="{{ route('schedule.export',['month'=>now()->month,'year'=>now()->year]) }}" class="mobile-bottom-item" aria-label="Export">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16h16V8zM14 2v6h6M8 15h8M12 12v6"/></svg>
            <span>Export</span>
        </a>
    @endif
    <button id="bottomMenuButton" type="button" class="mobile-bottom-item" aria-label="Menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        <span>Menu</span>
    </button>
</nav>
<div id="toast" class="toast" role="status" aria-live="polite">
    <div id="toastIcon" class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-brand-soft)] text-[var(--color-brand-primary)]">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
    </div>
    <div><div id="toastTitle" class="text-sm font-extrabold">Berhasil</div><div id="toastMessage" class="mt-0.5 text-xs text-[var(--color-text-muted)]"></div></div>
</div>
<script>
(() => {
    const initializeProfileMenu = () => {
        const toggle = document.getElementById('profileMenuToggle');
        const dropdown = document.getElementById('profileMenuDropdown');
        if (!toggle || !dropdown || toggle.dataset.profileMenuReady === 'true') return;
        toggle.dataset.profileMenuReady = 'true';

        const closeMenu = () => {
            dropdown.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', event => {
            event.stopPropagation();
            const opening = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden', !opening);
            toggle.setAttribute('aria-expanded', String(opening));
        });
        dropdown.addEventListener('click', event => event.stopPropagation());
        document.addEventListener('click', closeMenu);
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') closeMenu();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeProfileMenu, { once:true });
    } else {
        initializeProfileMenu();
    }
})();
</script>
</body>
</html>
