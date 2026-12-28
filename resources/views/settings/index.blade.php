@extends('layouts.app')
@section('content')
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <div class="text-xs font-extrabold uppercase tracking-[0.14em] text-[var(--color-brand-primary)]">Konfigurasi</div>
        <h1 class="mt-1 text-2xl font-extrabold text-[var(--color-text-main)]">Pengaturan Ruangan &amp; Akun</h1>
        <p class="mt-1 text-sm text-[var(--color-text-muted)]">Atur identitas ruangan, kuota, jam kerja, dan kebijakan otomatisasi.</p>
    </div>
</div>

@if(session('ok'))
    <script>window.__toast = @json(['title'=>'Berhasil','message'=>session('ok')]);</script>
@endif

<form method="post" action="{{ route('settings.room') }}" id="roomSettingsForm">
    @csrf @method('PUT')
    <div class="grid gap-5 xl:grid-cols-[1.45fr_0.55fr]">
        <div class="space-y-5">
            <section class="card p-5 sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[var(--color-brand-soft)] text-[var(--color-brand-primary)]">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h6M9 13h6M9 17h6"/></svg>
                    </div>
                    <div><h2 class="font-extrabold">Identitas Ruangan &amp; Kuota</h2><p class="text-xs text-[var(--color-text-muted)]">Informasi utama dan jumlah personel setiap shift.</p></div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="sm:col-span-2 lg:col-span-4 text-sm font-bold">Nama Ruangan
                        <input name="name" value="{{ $room->name }}" required class="form-control mt-1.5" placeholder="Contoh: Ruangan Utama">
                        <small class="mt-1 block font-normal text-[var(--color-text-muted)]">Ditampilkan pada header dan laporan Excel.</small>
                    </label>
                    @foreach(['quota_p'=>'Kuota Pagi (P)','quota_s'=>'Kuota Siang (S)','quota_m'=>'Kuota Malam (M)','max_x_per_day'=>'Maksimal Lepas (X)'] as $key=>$label)
                        <label class="text-sm font-bold">{{ $label }}
                            <input name="{{ $key }}" type="number" inputmode="numeric" min="0" value="{{ $room->$key }}" required class="form-control tabular mt-1.5">
                            <small class="mt-1 block font-normal text-[var(--color-text-muted)]">{{ str_starts_with($key,'quota') ? 'Jumlah pegawai ideal per hari.' : 'Batas X pada satu tanggal.' }}</small>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-5 sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </div>
                    <div><h2 class="font-extrabold">Aturan Pola Kerja &amp; Jam</h2><p class="text-xs text-[var(--color-text-muted)]">Digunakan pada pembentukan jadwal otomatis dan rekap jam.</p></div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        'max_consecutive_days'=>'Maks. Hari Kerja Beruntun',
                        'hours_p'=>'Jam Kerja Pagi (P)',
                        'hours_s'=>'Jam Kerja Siang (S)',
                        'hours_m'=>'Jam Kerja Malam (M)',
                        'hours_c'=>'Jam Kerja Cuti (C)',
                        'target_hours_min'=>'Target Jam Minimum',
                        'target_hours_max'=>'Target Jam Maksimum'
                    ] as $key=>$label)
                        <label class="text-sm font-bold">{{ $label }}
                            <input name="{{ $key }}" type="number" inputmode="numeric" min="0" value="{{ $room->$key }}" required class="form-control tabular mt-1.5">
                            <small class="mt-1 block font-normal text-[var(--color-text-muted)]">
                                @if(str_starts_with($key,'target')) Rentang total jam bulanan pegawai. @elseif(str_starts_with($key,'hours')) Bobot jam untuk ekspor dan rekap. @else Batas rangkaian P/S/M sebelum X. @endif
                            </small>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-5 sm:p-6">
                <div class="mb-5 flex items-start gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-50 text-orange-700">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l9 5-9 5-9-5 9-5zM3 12l9 5 9-5M3 17l9 5 9-5"/></svg>
                    </div>
                    <div><h2 class="font-extrabold">Kebijakan Otomasi</h2><p class="text-xs text-[var(--color-text-muted)]">Aktifkan aturan wajib saat menjadwalkan.</p></div>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <label class="flex items-center justify-between gap-4 rounded-xl border border-[var(--color-border)] p-4">
                        <span><b class="block text-sm">Wajib PJ pada setiap shift</b><small class="mt-1 block text-xs leading-5 text-[var(--color-text-muted)]">P, S, dan M wajib memiliki minimal satu pegawai berstatus PJ.</small></span>
                        <input type="checkbox" name="require_pj_per_shift" value="1" class="toggle shrink-0" @checked($room->require_pj_per_shift)>
                    </label>
                    <label class="flex items-center justify-between gap-4 rounded-xl border border-[var(--color-border)] p-4">
                        <span><b class="block text-sm">Wajib pola M → X → L</b><small class="mt-1 block text-xs leading-5 text-[var(--color-text-muted)]">Jaga pola istirahat setelah satu atau dua malam berturut-turut.</small></span>
                        <input type="checkbox" name="enforce_m_x_l" value="1" class="toggle shrink-0" @checked($room->enforce_m_x_l)>
                    </label>
                </div>
            </section>
        </div>

        <aside class="space-y-5">
            <section id="akun" class="card p-5 scroll-mt-28">
                <h2 class="font-extrabold">Ringkasan Kebijakan</h2>
                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3 border-b border-slate-100 pb-3"><span class="text-[var(--color-text-muted)]">Kuota dinas/hari</span><b class="tabular">{{ $room->quota_p + $room->quota_s + $room->quota_m }} orang</b></div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 pb-3"><span class="text-[var(--color-text-muted)]">Target jam</span><b class="tabular">{{ $room->target_hours_min }}–{{ $room->target_hours_max }}</b></div>
                    <div class="flex justify-between gap-3"><span class="text-[var(--color-text-muted)]">Maks. X/hari</span><b class="tabular">{{ $room->max_x_per_day }} orang</b></div>
                </div>
            </section>

            <section class="card p-5">
                <h2 class="font-extrabold">Manajemen Akun</h2>
                <p class="mt-1 text-xs text-[var(--color-text-muted)]">Daftar akun yang memiliki akses ruangan.</p>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach($users as $user)
                        <div class="flex items-center justify-between py-3">
                            <div class="min-w-0"><div class="truncate text-sm font-bold">{{ $user->name }}</div><div class="truncate text-xs text-[var(--color-text-muted)]">{{ $user->email }}</div></div>
                            <span class="ml-2 rounded-full {{ $user->role === 'admin' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-600' }} px-2 py-1 text-[10px] font-extrabold uppercase">{{ $user->role }}</span>
                        </div>
                    @endforeach
                </div>
                @if(auth()->user()->role === 'admin')
                    <button type="button" id="openAccountModal" class="btn btn-outline mt-4 w-full">Tambah Akun</button>
                @endif
            </section>
        </aside>
    </div>

    @if(auth()->user()->role === 'admin')
        <div class="no-print sticky bottom-3 z-30 mt-5 flex justify-end rounded-xl border border-[var(--color-border)] bg-white/95 p-3 shadow-lg backdrop-blur">
            <button type="submit" class="btn btn-primary min-w-44" id="saveRoomSettings">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 3h12l2 2v16H5zM8 3v6h8V3M8 21v-7h8v7"/></svg>
                Simpan Pengaturan
            </button>
        </div>
    @endif
</form>

@if(auth()->user()->role === 'admin')
<div id="accountModal" class="no-print fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/45 p-4">
    <div class="card w-full max-w-md p-5 sm:p-6">
        <div class="mb-5 flex items-start justify-between"><div><div class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Akun Baru</div><h2 class="mt-1 text-xl font-extrabold">Tambah Pengguna</h2></div><button type="button" class="close-account-modal flex h-9 w-9 items-center justify-center rounded-lg border text-slate-500">×</button></div>
        <form method="post" action="{{ route('settings.user') }}" class="space-y-3">
            @csrf
            <input name="name" required placeholder="Nama pengguna" class="form-control">
            <input name="email" type="email" required placeholder="Email" class="form-control">
            <input name="password" type="password" required minlength="6" placeholder="Password" class="form-control">
            <select name="role" class="form-control"><option value="viewer">Viewer</option><option value="admin">Admin</option></select>
            <div class="flex gap-2 pt-2"><button type="button" class="close-account-modal btn btn-outline flex-1">Batal</button><button type="submit" class="btn btn-primary flex-1">Tambah Akun</button></div>
        </form>
    </div>
</div>
@endif
@endsection
