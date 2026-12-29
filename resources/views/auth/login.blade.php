<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#087f77">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login | Jadwal Dinas Ruangan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--color-bg)]">
<div class="print:hidden absolute right-4 top-4 z-20 sm:right-6 sm:top-6 lg:right-8 lg:top-8">
    <x-live-clock class="live-clock-login" />
</div>
<main class="relative grid min-h-screen overflow-hidden lg:grid-cols-[1.08fr_0.92fr]">
    <section class="relative hidden overflow-hidden bg-[linear-gradient(145deg,#064e49_0%,#087f77_58%,#15968c_100%)] px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -left-28 -top-28 h-80 w-80 rounded-full border-[44px] border-white/[0.055]"></div>
        <div class="absolute -bottom-40 right-[-80px] h-[420px] w-[420px] rounded-full border-[70px] border-white/[0.04]"></div>
        <svg class="absolute inset-0 h-full w-full opacity-[0.07]" viewBox="0 0 800 800" fill="none">
            <path d="M-20 180C170 80 300 280 500 180C620 120 720 140 840 30" stroke="white" stroke-width="2"/>
            <path d="M-20 230C170 130 300 330 500 230C620 170 720 190 840 80" stroke="white" stroke-width="2"/>
            <path d="M-20 680C170 580 300 780 500 680C620 620 720 640 840 530" stroke="white" stroke-width="2"/>
        </svg>

        <div class="relative flex items-center gap-4">
            <div class="flex h-[68px] w-[68px] items-center justify-center rounded-2xl bg-white shadow-xl ring-1 ring-white/40">
                <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Kramat Jati" class="h-14 w-14 object-contain">
            </div>
            <div>
                <div class="text-xs font-bold uppercase tracking-[0.18em] text-white/70">Rumah Sakit Umum Daerah</div>
                <div class="mt-1 text-xl font-extrabold">RSUD Kramat Jati</div>
            </div>
        </div>

        <div class="relative max-w-xl">
            <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-bold ring-1 ring-white/20">
                <span class="h-2 w-2 rounded-full bg-emerald-300 shadow-[0_0_12px_rgba(110,231,183,.9)]"></span>
                Sistem Informasi Penjadwalan Dinas
            </div>
            <h1 class="font-[Plus_Jakarta_Sans] text-4xl font-extrabold leading-tight xl:text-[44px]">Layanan penjadwalan yang tertata untuk ruangan.</h1>
            <p class="mt-4 max-w-lg text-sm leading-7 text-white/75">Dukung pelayanan RSUD Kramat Jati melalui jadwal yang transparan, terkendali, dan mudah diaudit.</p>
            <div class="mt-8 grid gap-3">
                <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.07] px-4 py-3 backdrop-blur">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/12">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v16h16M7 15l3-3 3 2 5-6"/></svg>
                    </span>
                    <span class="text-sm font-bold">Auto-generate M → X → L</span>
                </div>
                <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.07] px-4 py-3 backdrop-blur">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/12">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                    </span>
                    <span class="text-sm font-bold">Kontrol kuota dan penanggung jawab shift</span>
                </div>
                <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.07] px-4 py-3 backdrop-blur">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/12">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8M8 9h2"/></svg>
                    </span>
                    <span class="text-sm font-bold">Export Excel berumus siap laporan</span>
                </div>
            </div>
        </div>

        <div class="relative flex items-center gap-3 text-xs text-white/55">
            <span>Pemerintah Provinsi Daerah Khusus Jakarta</span>
            <span class="h-3 w-px bg-white/20"></span>
            <span>Sistem Internal Ruangan</span>
        </div>
    </section>

    <section class="flex items-center justify-center px-5 py-8 sm:px-10">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center lg:text-left">
                <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-white shadow-md ring-1 ring-slate-200 lg:hidden">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Kramat Jati" class="h-14 w-14 object-contain">
                </div>
                <div class="text-xs font-extrabold uppercase tracking-[0.16em] text-[var(--color-brand-primary)]">RSUD Kramat Jati</div>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-[var(--color-text-main)]">Masuk ke aplikasi</h2>
                <p class="mt-2 text-sm text-[var(--color-text-muted)]">Akses sistem penjadwalan dinas ruangan menggunakan akun Anda.</p>
            </div>

            <form method="post" action="{{ route('login') }}" class="card border-white/80 p-6 shadow-[0_20px_60px_rgba(15,76,70,0.12)] sm:p-7" novalidate>
                @csrf
                @if($errors->any())
                    <div class="mb-5 flex gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <svg class="mt-0.5 shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg>
                        <div><b class="block">Login gagal</b>{{ $errors->first() }}</div>
                    </div>
                @endif

                <label class="mb-2 block text-sm font-bold text-[var(--color-text-main)]" for="email">Email</label>
                <div class="relative mb-4">
                    <svg class="login-field-icon absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" class="form-control login-email-field" placeholder="nama@ruangan.local" required>
                </div>

                <label class="mb-2 block text-sm font-bold text-[var(--color-text-main)]" for="password">Password</label>
                <div class="relative mb-5">
                    <svg class="login-field-icon absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
                    <input id="password" name="password" type="password" autocomplete="current-password" class="form-control login-password-field" placeholder="Masukkan password" required>
                    <button id="togglePassword" type="button" class="login-password-toggle absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-[var(--color-brand-primary)]" aria-label="Tampilkan password">
                        <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>

                <label class="mb-5 flex items-center gap-2 text-sm text-[var(--color-text-muted)]">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-[var(--color-brand-primary)]">
                    Ingat saya pada perangkat ini
                </label>

                <button id="loginButton" type="submit" class="btn btn-primary w-full">
                    <span class="login-label">Masuk ke Aplikasi</span>
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-[var(--color-text-muted)]">Hubungi Admin Ruangan jika lupa kata sandi atau membutuhkan akses baru.</p>
        </div>
    </section>
</main>
</body>
</html>
