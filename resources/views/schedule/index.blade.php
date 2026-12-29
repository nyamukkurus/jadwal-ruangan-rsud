@extends('layouts.app')
@section('content')
@php
    $monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $prev = $month === 1 ? ['month'=>12,'year'=>$year-1] : ['month'=>$month-1,'year'=>$year];
    $next = $month === 12 ? ['month'=>1,'year'=>$year+1] : ['month'=>$month+1,'year'=>$year];
    $activeCount = $employees->where('is_active', true)->count();
    $initialMobileDate = now()->year == $year && now()->month == $month
        ? now()->format('Y-m-d')
        : sprintf('%04d-%02d-01', $year, $month);
    $shiftColors = [
        'P'=>'shift-p','S'=>'shift-s','M'=>'shift-m','X'=>'shift-x','L'=>'shift-l','C'=>'shift-c','S/M'=>'shift-sm'
    ];
@endphp

<div class="print-header hidden items-center justify-between border-b-2 border-slate-800 pb-3">
    <div class="flex items-center gap-3">
        <img src="{{ asset('images/logo.png') }}" alt="Logo RSUD Kramat Jati" class="h-14 w-14 object-contain">
        <div><div class="text-xs font-bold uppercase">RSUD / Instansi Pelayanan Kesehatan Daerah</div><div class="mt-1 text-lg font-extrabold">{{ $room->name }}</div></div>
    </div>
    <div class="text-right"><div class="text-sm font-extrabold">JADWAL DINAS RUANGAN</div><div class="mt-1 text-xs">Periode {{ $monthNames[$month] }} {{ $year }}</div><div class="mt-1 text-xs">Dicetak: {{ now()->format('d/m/Y') }}</div></div>
</div>

<div id="mobileScheduleModes" class="mb-3 grid grid-cols-3 rounded-xl border border-[var(--color-border)] bg-slate-100 p-1 no-print lg:hidden" aria-label="Mode tampilan jadwal mobile">
    <button type="button" class="mobile-mode-tab is-active" data-mobile-mode="daily">Harian</button>
    <button type="button" class="mobile-mode-tab" data-mobile-mode="person">Per Orang</button>
    <button type="button" class="mobile-mode-tab" data-mobile-mode="table">Tabel</button>
</div>

<section id="mobileDailyPanel" class="mb-4 no-print lg:hidden">
    <div class="card p-3">
        <div class="flex items-center gap-2">
            <button type="button" id="mobilePrevDate" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Tanggal sebelumnya">‹</button>
            <button type="button" id="mobileDatePickerButton" class="min-w-0 flex-1 rounded-lg border border-[var(--color-border)] bg-white px-3 py-2 text-center">
                <div id="mobileDateLabel" class="truncate text-sm font-extrabold text-[var(--color-text-main)]"></div>
            </button>
            <input id="mobileDatePicker" type="date" value="{{ now()->year == $year && now()->month == $month ? now()->format('Y-m-d') : sprintf('%04d-%02d-01',$year,$month) }}" class="fixed -left-[9999px] h-px w-px opacity-0" aria-label="Pilih tanggal">
            <button type="button" id="mobileNextDate" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Tanggal berikutnya">›</button>
        </div>
        <div class="mt-2 flex gap-2">
            <button type="button" id="mobileTodayButton" class="btn btn-outline h-10 flex-1 text-xs">Hari Ini</button>
            <button type="button" id="copyWhatsappButton" class="btn btn-primary h-10 flex-[1.4] text-xs">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 01-9 8.4 9.8 9.8 0 01-4-.9L3 20l1.1-4.8A8.4 8.4 0 013 11.5a8.5 8.5 0 018.9-8.4 8.8 8.8 0 019.1 8.4z"/><path d="M8.5 8.5c.4 2.5 2.5 4.6 5 5"/></svg>
                Salin Jadwal WA
            </button>
        </div>
        @php
            $initialCounts = ['P'=>0,'S'=>0,'M'=>0,'X'=>0];
            foreach($employees as $employee) {
                $initialCode = $entries->get($employee->id.'-'.$initialMobileDate)?->shift_code ?? null;
                if(isset($initialCounts[$initialCode])) $initialCounts[$initialCode]++;
            }
        @endphp
        <div id="mobileDailyQuota" class="mt-3 grid grid-cols-4 gap-2">
            <div class="rounded-lg border border-slate-200 px-2 py-2 text-center {{ $initialCounts['P']===$room->quota_p?'text-emerald-700':'text-rose-700' }}"><b>P: {{ $initialCounts['P'] }}/{{ $room->quota_p }}</b></div>
            <div class="rounded-lg border border-slate-200 px-2 py-2 text-center {{ $initialCounts['S']===$room->quota_s?'text-emerald-700':'text-rose-700' }}"><b>S: {{ $initialCounts['S'] }}/{{ $room->quota_s }}</b></div>
            <div class="rounded-lg border border-slate-200 px-2 py-2 text-center {{ $initialCounts['M']===$room->quota_m?'text-emerald-700':'text-rose-700' }}"><b>M: {{ $initialCounts['M'] }}/{{ $room->quota_m }}</b></div>
            <div class="rounded-lg border border-slate-200 px-2 py-2 text-center {{ $initialCounts['X'] <= $room->max_x_per_day?'text-slate-700':'text-rose-700' }}"><b>X: {{ $initialCounts['X'] }}/{{ $room->max_x_per_day }}</b></div>
        </div>
        <div id="mobileDailyConflict" class="mt-2 hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"></div>
    </div>
    <div id="mobileDailyGroups" class="mt-3 space-y-3">
        @foreach(['P'=>'Pagi (P)','S'=>'Siang (S)','M'=>'Malam (M)'] as $code=>$mobileDailyTitle)
            @php
                $initialPeople = $employees->filter(function($employee) use ($entries,$initialMobileDate,$code) {
                    $key = $employee->id.'-'.$initialMobileDate;
                    return ($entries->get($key)?->shift_code ?? null) === $code;
                })->sortByDesc('is_pj');
            @endphp
            <div class="mobile-daily-group-card">
                <div class="mb-2 flex items-center justify-between"><b class="text-sm">{{ $mobileDailyTitle }}</b><span class="text-xs text-[var(--color-text-muted)]">{{ $initialPeople->count() }} orang</span></div>
                <div class="grid gap-2">
                    @forelse($initialPeople as $employee)
                        @php
                            $initialEntry = $entries->get($employee->id.'-'.$initialMobileDate);
                        @endphp
                        <button type="button" class="mobile-daily-person flex min-h-[44px] w-full items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-left" data-employee="{{ $employee->id }}" data-date="{{ $initialMobileDate }}">
                            <span class="shift-chip h-8 w-8 {{ $shiftColors[$code] }}">{{ $code }}</span>
                            <span class="min-w-0 flex-1 truncate {{ $employee->is_pj?'pj-name':'font-extrabold text-[var(--color-text-main)]' }}">{{ $employee->name }}</span>
                            @if($employee->is_pj)<span class="pj-badge">PJ</span>@endif
                            @if($initialEntry?->is_locked)<span class="h-2 w-2 rounded-full bg-slate-700" title="Terkunci"></span>@endif
                        </button>
                    @empty
                        <div class="rounded-lg bg-slate-50 px-3 py-3 text-xs text-[var(--color-text-muted)]">Belum ada pegawai</div>
                    @endforelse
                </div>
            </div>
        @endforeach
        @php
            $initialOthers = $employees->filter(function($employee) use ($entries,$initialMobileDate) {
                $key = $employee->id.'-'.$initialMobileDate;
                return in_array($entries->get($key)?->shift_code ?? null, ['X','L','C','S/M'], true);
            })->sortByDesc('is_pj');
        @endphp
        <div class="mobile-daily-group-card">
            <div class="mb-2 flex items-center justify-between"><b class="text-sm">Lepas / Libur / Cuti</b><span class="text-xs text-[var(--color-text-muted)]">{{ $initialOthers->count() }} orang</span></div>
            <div class="grid gap-2">
                @forelse($initialOthers as $employee)
                    @php
                        $initialCode = $entries->get($employee->id.'-'.$initialMobileDate)?->shift_code ?? '';
                        $initialEntry = $entries->get($employee->id.'-'.$initialMobileDate);
                    @endphp
                    <button type="button" class="mobile-daily-person flex min-h-[44px] w-full items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-left" data-employee="{{ $employee->id }}" data-date="{{ $initialMobileDate }}">
                        <span class="shift-chip h-8 w-8 {{ $shiftColors[$initialCode] ?? 'shift-empty' }}">{{ $initialCode }}</span>
                        <span class="min-w-0 flex-1 truncate {{ $employee->is_pj?'pj-name':'font-extrabold text-[var(--color-text-main)]' }}">{{ $employee->name }}</span>
                        @if($employee->is_pj)<span class="pj-badge">PJ</span>@endif
                        @if($initialEntry?->is_locked)<span class="h-2 w-2 rounded-full bg-slate-700" title="Terkunci"></span>@endif
                    </button>
                @empty
                    <div class="rounded-lg bg-slate-50 px-3 py-3 text-xs text-[var(--color-text-muted)]">Tidak ada pegawai</div>
                @endforelse
            </div>
        </div>
    </div>
</section>

<section id="mobilePersonPanel" class="mb-4 no-print lg:hidden" hidden>
    <div class="card p-3">
        <div class="flex items-center gap-2">
            <button type="button" id="mobilePrevEmployee" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Pegawai sebelumnya">‹</button>
            <select id="mobileEmployeePicker" class="form-control h-11 min-w-0 flex-1 text-base" aria-label="Pilih pegawai">
                @foreach($employees->where('is_active',true) as $employee)
                    <option value="{{ $employee->id }}" data-pj="{{ $employee->is_pj?'1':'0' }}">{{ $employee->name }}{{ $employee->is_pj?' (PJ)':'' }}</option>
                @endforeach
            </select>
            <button type="button" id="mobileNextEmployee" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Pegawai berikutnya">›</button>
        </div>
        <div id="mobilePersonSummary" class="mt-3"></div>
        <div id="mobilePersonCalendar" class="mt-3 grid grid-cols-7 gap-1.5"></div>
    </div>
</section>

<div id="scheduleHero" class="mb-5 flex w-full flex-col gap-3 no-print lg:flex-row lg:items-end lg:justify-between">
    <div>
        <div class="text-xs font-extrabold uppercase tracking-[0.14em] text-[var(--color-brand-primary)]">Jadwal Operasional</div>
        <h1 class="mt-1 text-2xl font-extrabold text-[var(--color-text-main)]">Jadwal Dinas — {{ $monthNames[$month] }} {{ $year }}</h1>
        <p class="mt-1 text-sm text-[var(--color-text-muted)]">{{ $room->name }} · Periode {{ $days }} hari</p>
    </div>
    <div class="flex items-center gap-2">
        <a class="btn btn-outline h-10 w-10 p-0" href="{{ route('schedule.index',['month'=>$prev['month'],'year'=>$prev['year']]) }}" aria-label="Bulan sebelumnya">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <form method="get" class="flex items-center gap-2">
            <select name="month" class="form-control h-10 w-32 tabular" aria-label="Pilih bulan">
                @foreach($monthNames as $number=>$name)<option value="{{ $number }}" @selected($number === $month)>{{ $name }}</option>@endforeach
            </select>
            <input name="year" type="number" min="2020" max="2100" value="{{ $year }}" class="form-control h-10 w-24 tabular" aria-label="Pilih tahun">
            <button type="submit" class="btn btn-primary h-10">Tampilkan</button>
        </form>
        <a class="btn btn-outline h-10 w-10 p-0" href="{{ route('schedule.index',['month'=>$next['month'],'year'=>$next['year']]) }}" aria-label="Bulan berikutnya">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
        </a>
    </div>
</div>

<div id="scheduleKpis" class="mb-5 grid w-full grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 no-print">
    <div class="card flex h-full min-w-0 items-center gap-3 p-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--color-brand-soft)] text-[var(--color-brand-primary)]">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
        </div>
        <div class="min-w-0"><div class="text-xs font-bold text-[var(--color-text-muted)]">Pegawai Aktif</div><div class="mt-1 text-xl font-extrabold tabular">{{ $activeCount }} <span class="text-xs font-semibold">orang</span></div></div>
    </div>
    <div class="card flex h-full min-w-0 items-center gap-3 p-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <div class="min-w-0"><div class="text-xs font-bold text-[var(--color-text-muted)]">Target Jam Kerja</div><div class="mt-1 text-xl font-extrabold tabular">{{ $room->target_hours_min }}–{{ $room->target_hours_max }} <span class="text-xs font-semibold">jam</span></div></div>
    </div>
    <div class="card flex h-full min-w-0 items-center gap-3 p-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V5l7-3 7 3v16M9 9h6M9 13h6M9 17h6"/></svg>
        </div>
        <div class="min-w-0"><div class="text-xs font-bold text-[var(--color-text-muted)]">Kuota Dinas / Hari</div><div class="mt-1 text-base font-extrabold tabular">{{ $room->quota_p+$room->quota_s+$room->quota_m }} orang <span class="text-xs font-semibold text-[var(--color-text-muted)]">{{ $room->quota_p }}P · {{ $room->quota_s }}S · {{ $room->quota_m }}M</span></div></div>
    </div>
    <button id="openAuditKpi" type="button" class="card flex h-full min-w-0 items-center gap-3 p-4 text-left no-print">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ count($conflicts) ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
            @if(count($conflicts))
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg>
            @else
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
            @endif
        </div>
        <div class="min-w-0"><div class="text-xs font-bold text-[var(--color-text-muted)]">Status Konflik / Audit</div><div class="mt-1 text-base font-extrabold {{ count($conflicts) ? 'text-rose-700' : 'text-emerald-700' }}">{{ count($conflicts) ? count($conflicts).' Perlu Cek' : 'Bebas Konflik' }}</div></div>
    </button>
</div>

<div class="card mb-4 p-3 no-print toolbar-print-hide">
    <div class="flex flex-col gap-3 2xl:flex-row 2xl:items-center 2xl:justify-between">
        <div class="flex w-full flex-wrap items-center gap-2 2xl:w-auto">
            <div id="matrixModeSwitcher" class="mr-1 hidden rounded-lg border border-[var(--color-border)] bg-slate-50 p-1 lg:inline-flex" aria-label="Mode tampilan tabel">
                <button type="button" id="fitModeButton" class="matrix-mode-button is-active" data-mode="fit">Pas 1 Bulan</button>
                <button type="button" id="wideModeButton" class="matrix-mode-button" data-mode="wide">Mode Lega</button>
            </div>
            <button type="button" id="recapToggle" class="btn btn-outline h-9 px-3 is-active" aria-pressed="true">Tampilkan Rekap</button>
            <button type="button" id="focusTableButton" class="btn btn-outline h-9 px-3">Mode Fokus</button>
            <span class="mr-1 text-xs font-bold text-[var(--color-text-muted)]">Sorotan:</span>
            @foreach(['all'=>'Semua','pj'=>'Hanya PJ','locked'=>'Sel Terkunci','problem'=>'Bermasalah'] as $filter=>$label)
                <button type="button" class="schedule-filter btn btn-outline h-9 px-3 {{ $filter === 'all' ? 'is-active' : '' }}" data-filter="{{ $filter }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex w-full flex-wrap items-center justify-start gap-2 2xl:w-auto 2xl:justify-end">
            @if(auth()->user()->role === 'admin')
                <button id="openBulkModal" type="button" class="btn btn-outline" style="touch-action: manipulation;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah Jadwal
                </button>
                <button id="openClearModal" type="button" class="btn btn-outline border-rose-200 text-rose-700 hover:bg-rose-50" style="touch-action: manipulation;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 10v6M14 10v6"/></svg>
                    Kosongkan
                </button>
                <button id="openGenerateModal" type="button" class="btn btn-primary">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 12a8 8 0 10-2.34 5.66M20 12V6m0 6h-6"/></svg>
                    Generate Otomatis
                </button>
            @endif
            <button id="openAuditPanel" type="button" class="btn btn-outline">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg>
                Audit Konflik
            </button>
            <a class="btn btn-outline" href="{{ route('schedule.export',['month'=>$month,'year'=>$year]) }}">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8"/></svg>
                Export Excel
            </a>
            <button type="button" onclick="window.print()" class="btn btn-outline">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Cetak
            </button>
        </div>
    </div>
</div>

<div id="scheduleMatrix" class="card schedule-scroll matrix-fit w-full overflow-visible lg:overflow-hidden" data-room-id="{{ $room->id }}" data-quota-p="{{ $room->quota_p }}" data-quota-s="{{ $room->quota_s }}" data-quota-m="{{ $room->quota_m }}" data-max-x="{{ $room->max_x_per_day }}" data-hours-p="{{ $room->hours_p }}" data-hours-s="{{ $room->hours_s }}" data-hours-m="{{ $room->hours_m }}" data-hours-c="{{ $room->hours_c }}" data-target-min="{{ $room->target_hours_min }}" data-target-max="{{ $room->target_hours_max }}">
    <div class="mb-2 flex items-center justify-between gap-2 px-1 no-print lg:hidden">
        <span class="min-w-0 flex-1 text-[11px] font-semibold text-[var(--color-text-muted)]">Geser tabel ke samping untuk lihat tgl 1–31 &amp; rekap →</span>
        <div class="flex shrink-0 items-center gap-1">
            <button type="button" id="jumpDateStart" class="btn btn-outline h-8 px-2.5 text-[11px]">Tgl 1</button>
            <button type="button" id="jumpToday" class="btn btn-outline h-8 px-2.5 text-[11px]">Hari Ini</button>
            <button type="button" id="jumpRecap" class="btn btn-outline h-8 px-2.5 text-[11px]">Rekap</button>
        </div>
    </div>
    <div id="matrixScrollHint" class="hidden no-print border-b border-[var(--color-border)] px-4 py-2 text-[11px] text-[var(--color-text-muted)] lg:block">
        Geser tabel secara horizontal untuk melihat seluruh tanggal dan rekap.
    </div>
    <div class="schedule-table-scroll overflow-x-auto overflow-y-visible overscroll-x-contain max-h-[68vh] lg:overflow-auto" style="-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y;">
        <table id="scheduleTable" class="schedule-table w-full text-xs">
            <thead>
                <tr>
                    <th class="sticky-name px-2 text-left">Nama Pegawai</th>
                    @for($d=1;$d<=$days;$d++)
                        @php
                            $dow=\Carbon\Carbon::create($year,$month,$d);
                            $dayShort=['Sn','Sn','Sl','Rb','Km','Jm','Sb'];
                            $dayIndex=$dow->dayOfWeek;
                            $dayLabel=$dayIndex===0?'Mg':$dayShort[$dayIndex];
                        @endphp
                        <th class="date-column px-0 text-center {{ $dayIndex===0||$dayIndex===6?'weekend':'' }}">
                            <span class="block text-[11px] font-bold leading-none tabular">{{ $d }}</span>
                            <span class="mt-0.5 block text-[9px] font-semibold leading-none">{{ $dayLabel }}</span>
                        </th>
                    @endfor
                    @foreach(['P','S','M','X','L','C','Kerja','Jam'] as $label)
                        <th class="recap-column px-0 text-center {{ $loop->index===6?'recap-start':'' }}" data-recap-column>{{ $label==='Kerja'?'HK':$label }}</th>
                    @endforeach
                </tr>
                <tr class="recap-group-header" data-recap-row>
                    <th class="sticky-name px-2 text-left"></th>
                    <th colspan="{{ $days }}" class="text-center"></th>
                    <th colspan="8" class="recap-start border-l-2 border-slate-300 bg-slate-100 px-1 text-center font-extrabold tracking-[0.08em] text-[var(--color-text-main)]" data-recap-column>REKAP BULANAN</th>
                </tr>
            </thead>
            <tbody>
            @foreach($employees as $employee)
                @php
                    $counts=['P'=>0,'S'=>0,'M'=>0,'X'=>0,'L'=>0,'C'=>0,'S/M'=>0,'Kerja'=>0,'Jam'=>0];
                @endphp
                <tr class="employee-schedule-row {{ $employee->is_pj?'is-pj-row':'' }}" data-pj="{{ $employee->is_pj?'1':'0' }}">
                    <th class="sticky-name px-2 py-1 text-left" title="{{ $employee->name }}">
                        <div class="flex min-w-0 items-center gap-1.5">
                            <div class="employee-avatar flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $employee->is_pj?'bg-orange-100 text-orange-700':'bg-[var(--color-brand-soft)] text-[var(--color-brand-primary-dark)]' }} text-[9px] font-extrabold">
                                {{ collect(explode(' ', $employee->name))->take(2)->map(fn($word)=>strtoupper(substr($word,0,1)))->implode('') }}
                            </div>
                            <div class="min-w-0 truncate"><div class="truncate {{ $employee->is_pj?'pj-name':'font-bold text-[var(--color-text-main)]' }}">{{ $employee->name }}</div>@if($employee->is_pj)<span class="pj-badge ml-1">PJ</span>@endif</div>
                        </div>
                    </th>
                    @for($d=1;$d<=$days;$d++)
                        @php
                            $key=$employee->id.'-'.$year.'-'.str_pad($month,2,'0',STR_PAD_LEFT).'-'.str_pad($d,2,'0',STR_PAD_LEFT);
                            $entry=$entries->get($key);
                            $code=$entry->shift_code??null;
                            if($code&&isset($counts[$code])) $counts[$code]++;
                            if(in_array($code,['P','S','M'])) $counts['Kerja']++;
                            if($code==='P') $counts['Jam'] += $room->hours_p;
                            if($code==='S') $counts['Jam'] += $room->hours_s;
                            if($code==='M') $counts['Jam'] += $room->hours_m;
                            if($code==='C') $counts['Jam'] += $room->hours_c;
                        @endphp
                        <td class="date-cell px-0 py-0 text-center">
                            <button
                                type="button"
                                class="schedule-cell shift-chip relative {{ $code?($shiftColors[$code]??'shift-empty'):'shift-empty' }}"
                                data-employee="{{ $employee->id }}"
                                data-date="{{ $year.'-'.str_pad($month,2,'0',STR_PAD_LEFT).'-'.str_pad($d,2,'0',STR_PAD_LEFT) }}"
                                data-code="{{ $code }}"
                                data-lock="{{ $entry?->is_locked?'1':'0' }}"
                                data-note="{{ $entry?->note }}"
                                data-pj="{{ $employee->is_pj?'1':'0' }}"
                                data-problem="0"
                                title="{{ $employee->name }} • {{ $d }} {{ $monthNames[$month] }} {{ $year }} • {{ $code?($code==='S/M'?'Siang/Malam':$code):'Kosong' }}{{ $entry?->is_locked?' (Terkunci)':'' }}"
                            >
                                {{ $code??'' }}@if($entry?->is_locked)<span class="locked-dot absolute right-0.5 top-0.5 h-1.5 w-1.5 rounded-full bg-slate-700 ring-1 ring-white" title="Terkunci"></span>@endif
                            </button>
                        </td>
                    @endfor
                    @foreach(['P','S','M','X','L','C','Kerja','Jam'] as $label)
                        @php
                            $jamStatus = $counts['Jam'] >= $room->target_hours_min && $counts['Jam'] <= $room->target_hours_max
                                ? 'jam-ok bg-emerald-50 text-emerald-700'
                                : ($counts['Jam'] > $room->target_hours_max
                                    ? 'jam-over bg-rose-50 text-rose-700'
                                    : 'jam-under bg-amber-50 text-amber-700');
                            $tooltip = $loop->index === 7
                                ? (($counts['P'].'P ('.($counts['P']*$room->hours_p).'j)').' + '.($counts['S'].'S ('.($counts['S']*$room->hours_s).'j)').' + '.($counts['M'].'M ('.($counts['M']*$room->hours_m).'j)').' + '.($counts['C'].'C ('.($counts['C']*$room->hours_c).'j)').' = '.$counts['Jam'].' jam (Target '.$room->target_hours_min.'–'.$room->target_hours_max.' jam'.($counts['S/M']?' · Ada '.$counts['S/M'].' sel S/M yang belum ditentukan':'').')')
                                : null;
                        @endphp
                        <td class="recap-column {{ $loop->index===7?'jam-column':'' }} px-0 py-1 text-center tabular {{ $loop->index===7 ? $jamStatus.' font-extrabold' : 'font-bold' }} {{ $loop->index===6?'recap-start':'' }}" data-recap-column data-recap-key="{{ $label === 'Kerja' ? 'HK' : $label }}" @if($tooltip) title="{{ $tooltip }}" @endif>{{ $counts[$label] }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-slate-50 font-bold">
                    <th class="sticky-name px-2 py-2 text-left">Rekap Harian</th>
                    @for($d=1;$d<=$days;$d++)
                        @php
                            $pc=$sc=$mc=$xc=0; $pj=['P'=>0,'S'=>0,'M'=>0];
                            foreach($employees as $employee){
                                $key=$employee->id.'-'.$year.'-'.str_pad($month,2,'0',STR_PAD_LEFT).'-'.str_pad($d,2,'0',STR_PAD_LEFT);
                                $code=$entries->get($key)?->shift_code;
                                $pc += $code==='P'; $sc += $code==='S'; $mc += $code==='M'; $xc += $code==='X';
                                if(in_array($code,['P','S','M']) && $employee->is_pj) $pj[$code]++;
                            }
                            $pjOk=$pj['P']>0&&$pj['S']>0&&$pj['M']>0;
                        @endphp
                        <td class="px-1 py-2 text-center tabular">
                            <div class="space-y-0.5">
                                <div class="{{ $pc==$room->quota_p?'text-emerald-700':'text-rose-700' }}">P {{ $pc }}</div>
                                <div class="{{ $sc==$room->quota_s?'text-emerald-700':'text-rose-700' }}">S {{ $sc }}</div>
                                <div class="{{ $mc==$room->quota_m?'text-emerald-700':'text-rose-700' }}">M {{ $mc }}</div>
                                <div class="{{ $xc>$room->max_x_per_day?'text-rose-700':'text-slate-600' }}">X {{ $xc }}</div>
                                <div title="PJ: P {{ $pj['P']>0?'✓':'✕' }} · S {{ $pj['S']>0?'✓':'✕' }} · M {{ $pj['M']>0?'✓':'✕' }}" class="{{ $pjOk?'text-emerald-700':'text-rose-700' }}">{{ $pjOk?'●':'○' }}</div>
                            </div>
                        </td>
                    @endfor
                    @php
                        $footerP=$footerS=$footerM=$footerX=$footerL=$footerC=$footerHK=$footerJam=$footerTarget=0;
                        foreach($employees as $employee){
                            $ec=['P'=>0,'S'=>0,'M'=>0,'X'=>0,'L'=>0,'C'=>0,'HK'=>0,'Jam'=>0];
                            for($d=1;$d<=$days;$d++){
                                $key=$employee->id.'-'.$year.'-'.str_pad($month,2,'0',STR_PAD_LEFT).'-'.str_pad($d,2,'0',STR_PAD_LEFT);
                                $code=$entries->get($key)?->shift_code;
                                if(in_array($code,['P','S','M','X','L','C'],true)) $ec[$code]++;
                            }
                            $ec['HK']=$ec['P']+$ec['S']+$ec['M'];
                            $ec['Jam']=$ec['P']*$room->hours_p+$ec['S']*$room->hours_s+$ec['M']*$room->hours_m+$ec['C']*$room->hours_c;
                            $footerP+=$ec['P']; $footerS+=$ec['S']; $footerM+=$ec['M']; $footerX+=$ec['X']; $footerL+=$ec['L']; $footerC+=$ec['C']; $footerHK+=$ec['HK']; $footerJam+=$ec['Jam'];
                            if($ec['Jam'] >= $room->target_hours_min && $ec['Jam'] <= $room->target_hours_max) $footerTarget++;
                        }
                        $footerAverage=$employees->count()?round($footerJam/$employees->count(),1):0;
                        $footerValues=['P'=>$footerP,'S'=>$footerS,'M'=>$footerM,'X'=>$footerX,'L'=>$footerL,'C'=>$footerC,'HK'=>$footerHK,'Jam'=>$footerJam];
                    @endphp
                    @foreach($footerValues as $footerKey=>$footerValue)
                        <td class="recap-column {{ $footerKey==='Jam'?'jam-column':'' }} px-0 py-1 text-center font-extrabold tabular {{ $footerKey==='Jam'?'bg-slate-100 text-[var(--color-text-main)]':'' }} {{ $footerKey==='HK'?'recap-start':'' }}" data-recap-column data-footer-key="{{ $footerKey }}" title="{{ $footerKey==='Jam' ? 'Total jam ruangan '.$footerJam.' jam · Rata-rata '.$footerAverage.' jam/pegawai · '.$footerTarget.' pegawai sesuai target '.$room->target_hours_min.'–'.$room->target_hours_max.' jam' : 'Akumulasi '.$footerKey.' seluruh pegawai aktif' }}">{{ $footerValue }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="card mt-4 p-4 legend-print">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <span class="mr-1 text-xs font-extrabold text-[var(--color-text-muted)]">Legenda Shift</span>
            @foreach(['P'=>'Pagi','S'=>'Siang','M'=>'Malam','X'=>'Lepas','L'=>'Libur','C'=>'Cuti','S/M'=>'Siang/Malam'] as $code=>$label)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-50 px-2 py-1 text-xs"><span class="shift-chip h-6 w-6 {{ $shiftColors[$code] }}">{{ $code }}</span><span class="text-[var(--color-text-muted)]">{{ $label }}</span></span>
            @endforeach
        </div>
        <div class="text-xs text-[var(--color-text-muted)]"><b>Aturan:</b> maksimal {{ $room->max_consecutive_days ?? 6 }} hari kerja beruntun · maksimal {{ $room->max_x_per_day ?? 5 }} X/hari · target {{ $room->target_hours_min ?? 168 }}–{{ $room->target_hours_max ?? 170 }} jam</div>
    </div>
</div>

<div class="print-signature hidden pt-8 text-right">
    <div class="ml-auto w-56 text-center">
        <div>{{ now()->locale('id')->translatedFormat('d F Y') }}</div>
        <div class="mt-2 font-bold">Kepala Ruangan</div>
        <div class="h-10"></div>
        <div class="w-full border-t border-slate-700 pt-1 text-xs">( Nama &amp; Tanda Tangan )</div>
    </div>
</div>

<div id="cellBackdrop" class="no-print fixed inset-0 z-[64] hidden bg-slate-900/45 md:hidden"></div>
<div id="cellModal" class="no-print fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/45 p-4 md:bg-slate-900/45">
    <div class="card cell-sheet w-full max-w-md max-h-[calc(100dvh-2rem)] overflow-y-auto p-5 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:p-6">
        <div class="mobile-drag-handle mx-auto mb-3 hidden h-1 w-10 rounded-full bg-slate-300 md:hidden"></div>
        <div class="mb-4 flex items-start justify-between">
            <div><div class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Edit Jadwal</div><h2 id="cellModalTitle" class="mt-1 text-xl font-extrabold">Pilih Shift</h2></div>
            <button id="closeCell" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--color-border)] text-slate-500" aria-label="Tutup">×</button>
        </div>
        <div class="mb-3 flex items-center gap-2 md:hidden">
            <button type="button" id="previousSheetDate" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Tanggal sebelumnya">‹</button>
            <div id="sheetDateLabel" class="min-w-0 flex-1 text-center text-sm font-extrabold"></div>
            <button type="button" id="nextSheetDate" class="btn btn-outline h-11 w-11 shrink-0 p-0" aria-label="Tanggal berikutnya">›</button>
        </div>
        <div class="grid grid-cols-4 gap-2">
            @foreach(['P','S','M','X','L','C','S/M'] as $code)
                <button type="button" class="shift-option flex min-h-14 flex-col items-center justify-center gap-1 rounded-lg border border-slate-200 {{ $shiftColors[$code] }}" data-shift="{{ $code }}"><b>{{ $code }}</b><span class="text-[9px]">{{ ['P'=>'Pagi','S'=>'Siang','M'=>'Malam','X'=>'Lepas','L'=>'Libur','C'=>'Cuti','S/M'=>'Siang/Malam'][$code] }}</span></button>
            @endforeach
            <button type="button" class="shift-option flex min-h-14 flex-col items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-600" data-shift=""><b>—</b><span class="mt-1 text-[9px]">Kosong</span></button>
        </div>
        <input id="shiftSelect" type="hidden" value="">
        <label class="mt-4 flex items-center justify-between rounded-lg border border-[var(--color-border)] p-3"><span><b class="block text-sm">Kunci Jadwal</b><small class="text-xs text-[var(--color-text-muted)]">Tidak akan berubah saat generate ulang.</small></span><input id="lockSelect" type="checkbox" class="toggle"></label>
        <label class="mt-3 block text-sm font-bold">Catatan<textarea id="noteSelect" class="form-control mt-1.5 min-h-20" placeholder="Opsional"></textarea></label>
        <div class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-[10px] text-[var(--color-text-muted)]"><b>Shortcut:</b> P / S / M / X / L / C / Delete</div>
        <div class="mt-4 flex gap-2"><button id="cancelCell" type="button" class="btn btn-outline flex-1">Batal</button><button id="saveCell" type="button" class="btn btn-primary flex-1"><span id="saveCellSpinner" class="spinner hidden"></span><span id="saveCellLabel">Simpan Sel</span></button></div>
    </div>
</div>

<div id="generateModal" class="no-print fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/45 p-4">
    <div class="card w-full max-w-lg p-5 sm:p-6">
        <div class="mb-5 flex items-start justify-between"><div><div class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Generator Jadwal</div><h2 class="mt-1 text-xl font-extrabold">Generate Otomatis</h2></div><button id="closeGenerateModal" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border text-slate-500">×</button></div>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="cursor-pointer rounded-xl border-2 border-[var(--color-brand-primary)] bg-[var(--color-brand-soft)] p-4"><input type="radio" name="generateMode" value="fill" checked class="mr-2"><b>Isi Slot Kosong</b><small class="mt-2 block leading-5 text-[var(--color-text-muted)]">Hanya mengisi sel kosong dan menyelesaikan S/M.</small></label>
            <label class="cursor-pointer rounded-xl border border-[var(--color-border)] p-4"><input type="radio" name="generateMode" value="regenerate" class="mr-2"><b>Generate Ulang</b><small class="mt-2 block leading-5 text-[var(--color-text-muted)]">Susun ulang sel terbuka, jadwal terkunci tetap aman.</small></label>
        </div>
        <label class="mt-4 flex items-center justify-between rounded-lg border border-[var(--color-border)] p-3"><span><b class="block text-sm">Lanjutkan Pola Bulan Lalu</b><small class="text-xs text-[var(--color-text-muted)]">Pertimbangkan 6 hari terakhir bulan sebelumnya.</small></span><input id="continuePattern" type="checkbox" class="toggle"></label>
        <div class="mt-5 flex gap-2"><button id="cancelGenerate" type="button" class="btn btn-outline flex-1">Batal</button><button id="runGenerate" type="button" class="btn btn-primary flex-1">Mulai Generate</button></div>
    </div>
</div>

        @if(auth()->user()->role === 'admin')
        <div id="bulkModal" class="no-print fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/45 p-4">
            <div class="card w-full max-w-3xl max-h-[90dvh] overflow-y-auto p-5 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:p-6">
                <div class="mb-5 flex items-start justify-between">
                    <div><div class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Tambah Jadwal</div><h2 class="mt-1 text-xl font-extrabold">Isi Jadwal Massal</h2></div>
                    <button id="closeBulkModal" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border text-slate-500" aria-label="Tutup">×</button>
                </div>
                <div class="mb-4 grid grid-cols-2 rounded-xl border border-[var(--color-border)] bg-slate-100 p-1">
                    <button type="button" class="bulk-tab is-active rounded-lg px-3 py-2 text-sm font-bold" data-bulk-tab="person">Per Orang</button>
                    <button type="button" class="bulk-tab rounded-lg px-3 py-2 text-sm font-bold" data-bulk-tab="week">Per Minggu</button>
                </div>
                <div id="bulkPersonPanel">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-sm font-bold">Pegawai<select id="bulkPersonEmployee" class="form-control mt-1.5">@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="block text-sm font-bold">Mulai<input id="bulkPersonStart" type="date" class="form-control mt-1.5"></label>
                            <label class="block text-sm font-bold">Selesai<input id="bulkPersonEnd" type="date" class="form-control mt-1.5"></label>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="bulkPersonMonth" class="btn btn-outline h-9 px-3 text-xs">1 Bulan Penuh</button>
                        <button type="button" id="bulkPersonWeek" class="btn btn-outline h-9 px-3 text-xs">Minggu Ini</button>
                    </div>
                    <label class="mt-4 block text-sm font-bold">Mode Pengisian<select id="bulkPersonMode" class="form-control mt-1.5"><option value="uniform">Shift Seragam</option><option value="pattern">Pola Berulang</option><option value="per_date">Pilih per Tanggal</option></select></label>
                    <div id="bulkPersonUniform" class="mt-3">
                        <label class="block text-sm font-bold">Kode Shift<select id="bulkPersonShift" class="form-control mt-1.5"><option value="">Kosongkan/Hapus</option>@foreach(['P','S','M','X','L','C','S/M'] as $code)<option value="{{ $code }}">{{ $code }} - {{ ['P'=>'Pagi','S'=>'Siang','M'=>'Malam','X'=>'Lepas','L'=>'Libur','C'=>'Cuti','S/M'=>'Siang/Malam'][$code] }}</option>@endforeach</select></label>
                    </div>
                    <div id="bulkPersonPattern" class="mt-3 hidden">
                        <label class="block text-sm font-bold">Pola<input id="bulkPersonPattern" class="form-control mt-1.5" placeholder="P,S,M,X,L"></label>
                    </div>
                    <div id="bulkPersonDates" class="mt-3 hidden">
                        <div id="bulkPersonDateRows" class="space-y-2"></div>
                        <button type="button" id="bulkPersonAddDate" class="btn btn-outline mt-2 h-9 px-3 text-xs">Tambah Tanggal</button>
                    </div>
                </div>
                <div id="bulkWeekPanel" class="hidden">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-sm font-bold">Minggu<select id="bulkWeekNumber" class="form-control mt-1.5"><option value="">Tanggal Manual</option>@for($w=1;$w<=5;$w++)<option value="{{ $w }}">Minggu {{ $w }}</option>@endfor</select></label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="block text-sm font-bold">Mulai<input id="bulkWeekStart" type="date" class="form-control mt-1.5"></label>
                            <label class="block text-sm font-bold">Selesai<input id="bulkWeekEnd" type="date" class="form-control mt-1.5"></label>
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="flex items-center gap-2 text-sm font-bold"><input id="bulkWeekAll" type="checkbox" checked> Semua Pegawai Aktif</label>
                        <input id="bulkWeekSearch" type="search" class="form-control mt-2" placeholder="Cari pegawai">
                        <div id="bulkWeekEmployees" class="mt-2 grid max-h-36 gap-2 overflow-y-auto rounded-lg border border-[var(--color-border)] p-3 sm:grid-cols-2">
                            @foreach($employees as $employee)<label class="bulk-week-person flex items-center gap-2 text-sm" data-name="{{ strtolower($employee->name) }}"><input type="checkbox" class="bulk-week-id" value="{{ $employee->id }}"> <span>{{ $employee->name }}</span></label>@endforeach
                        </div>
                    </div>
                    <label class="mt-4 block text-sm font-bold">Mode Pengisian<select id="bulkWeekMode" class="form-control mt-1.5"><option value="uniform">Shift Seragam</option><option value="per_day">Shift per Hari (Sen–Min)</option></select></label>
                    <div id="bulkWeekUniform" class="mt-3"><label class="block text-sm font-bold">Kode Shift<select id="bulkWeekShift" class="form-control mt-1.5"><option value="">Kosongkan/Hapus</option>@foreach(['P','S','M','X','L','C','S/M'] as $code)<option value="{{ $code }}">{{ $code }} - {{ ['P'=>'Pagi','S'=>'Siang','M'=>'Malam','X'=>'Lepas','L'=>'Libur','C'=>'Cuti','S/M'=>'Siang/Malam'][$code] }}</option>@endforeach</select></label></div>
                    <div id="bulkWeekDays" class="mt-3 hidden grid gap-2 sm:grid-cols-2">
                        @foreach(['1'=>'Senin','2'=>'Selasa','3'=>'Rabu','4'=>'Kamis','5'=>'Jumat','6'=>'Sabtu','0'=>'Minggu'] as $day=>$label)
                            <label class="block text-xs font-bold">{{ $label }}<select class="bulk-week-day form-control mt-1" data-day="{{ $day }}"><option value="">Kosongkan/Hapus</option>@foreach(['P','S','M','X','L','C','S/M'] as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach</select></label>
                        @endforeach
                    </div>
                </div>
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    <label class="flex items-center gap-2 text-sm font-bold"><input id="bulkSkipLocked" type="checkbox" checked> Lewati sel terkunci</label>
                    <label class="flex items-center gap-2 text-sm font-bold"><input id="bulkOverwrite" type="checkbox" checked> Timpa sel yang sudah terisi</label>
                </div>
                <div class="mt-5 flex gap-2">
                    <button id="cancelBulkModal" type="button" class="btn btn-outline flex-1">Batal</button>
                    <button id="submitBulk" type="button" class="btn btn-primary flex-1"><span id="bulkSubmitSpinner" class="spinner hidden"></span><span id="bulkSubmitLabel">Tambah / Isi Jadwal</span></button>
                </div>
            </div>
        </div>

        <div id="clearModal" class="no-print fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/45 p-4">
            <div class="card w-full max-w-md max-h-[90dvh] overflow-y-auto p-5 pb-[calc(1rem+env(safe-area-inset-bottom))] sm:p-6">
                <div class="mb-4 flex items-start justify-between"><div><div class="text-xs font-extrabold uppercase tracking-wide text-rose-700">Kosongkan Jadwal</div><h2 class="mt-1 text-xl font-extrabold">Hapus Jadwal Bulan Aktif</h2></div><button id="closeClearModal" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border text-slate-500" aria-label="Tutup">×</button></div>
                <div class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800"><b>{{ $room->name }}</b><br>{{ $monthNames[$month] }} {{ $year }}</div>
                <label class="mt-4 flex items-center gap-2 text-sm font-bold"><input id="clearSkipLocked" type="checkbox" checked> Lewati sel terkunci</label>
                <label class="mt-4 block text-sm font-bold">Ketik <b>HAPUS</b><input id="clearConfirm" type="text" class="form-control mt-1.5" autocomplete="off"></label>
                <div class="mt-5 flex gap-2"><button id="cancelClearModal" type="button" class="btn btn-outline flex-1">Batal</button><button id="submitClear" type="button" class="btn btn-primary flex-1 bg-rose-700 disabled:opacity-50" disabled><span id="clearSubmitSpinner" class="spinner hidden"></span><span id="clearSubmitLabel">Kosongkan Sekarang</span></button></div>
            </div>
        </div>
        @endif

<div id="mobileRekapModal" class="no-print fixed inset-x-0 bottom-0 z-[70] hidden max-h-[78vh] rounded-t-2xl bg-white shadow-2xl md:hidden" role="dialog" aria-modal="true">
    <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-slate-300"></div>
    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
        <div><div class="text-xs font-bold uppercase text-[var(--color-brand-primary)]">Ringkasan</div><h2 class="text-lg font-extrabold">Rekap & Konflik</h2></div>
        <button type="button" id="closeMobileRekap" class="flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200" aria-label="Tutup">×</button>
    </div>
    <div id="mobileRekapList" class="max-h-[calc(78vh-80px)] overflow-y-auto p-3 pb-[calc(1rem+env(safe-area-inset-bottom))]"></div>
</div>

<div id="auditBackdrop" class="no-print fixed inset-0 z-[79] hidden bg-slate-900/35" aria-hidden="true"></div>
<div id="auditDrawer" class="no-print fixed inset-y-0 right-0 z-[80] hidden w-full max-w-md bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="auditDrawerTitle">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-[var(--color-border)] px-5 py-4"><div><div class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Panel Audit</div><h2 id="auditDrawerTitle" class="mt-1 text-lg font-extrabold">Konflik Jadwal</h2></div><button id="closeAuditPanel" type="button" class="flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--color-border)] text-slate-500 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700" aria-label="Tutup panel audit" title="Tutup panel audit">×</button></div>
        <div id="conflictList" class="flex-1 overflow-y-auto p-4">
            @forelse($conflicts as $conflict)
                <div class="mb-3 rounded-xl border border-rose-100 bg-rose-50/60 p-3" data-conflict-date="{{ $conflict['date'] }}">
                    <div class="flex items-start gap-3"><div class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-rose-500"></div><div class="min-w-0"><div class="text-xs font-extrabold text-rose-800">{{ $conflict['date'] }}</div><div class="mt-1 text-sm font-bold">{{ $conflict['type'] }}</div><div class="mt-1 text-xs text-[var(--color-text-muted)]">{{ $conflict['detail'] }}</div><button type="button" class="audit-highlight mt-2 text-xs font-bold text-[var(--color-brand-primary)]" data-date="{{ $conflict['date'] }}">Sorot Sel</button></div></div>
                </div>
            @empty
                <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-5 text-center"><div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</div><div class="mt-3 text-sm font-extrabold text-emerald-800">Tidak ada konflik</div><div class="mt-1 text-xs text-emerald-700">Jadwal periode ini memenuhi aturan audit saat ini.</div></div>
            @endforelse
        </div>
    </div>
</div>

<div id="confirmModal" class="no-print fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/45 p-4">
    <div class="card w-full max-w-sm p-5">
        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-amber-700">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6L2.7 17a2 2 0 001.7 3h15.2a2 2 0 001.7-3L13.7 3.6a2 2 0 00-3.4 0z"/></svg>
        </div>
        <h2 id="confirmTitle" class="mt-4 text-lg font-extrabold">Konfirmasi</h2>
        <p id="confirmMessage" class="mt-2 text-sm leading-6 text-[var(--color-text-muted)]">Apakah Anda yakin?</p>
        <div class="mt-5 flex gap-2"><button id="confirmCancel" type="button" class="btn btn-outline flex-1">Batal</button><button id="confirmOk" type="button" class="btn btn-primary flex-1">Ya, Lanjutkan</button></div>
    </div>
</div>
<script>
(() => {
    const ready = () => {
        window.__bulkInlineReady = true;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const params = new URLSearchParams(location.search);
        const year = Number(params.get('year') || new Date().getFullYear());
        const month = Number(params.get('month') || (new Date().getMonth() + 1));
        const roomId = Number(document.getElementById('scheduleMatrix')?.dataset.roomId || 0);
        const shifts = ['P','S','M','X','L','C','S/M'];
        const bulkModal = document.getElementById('bulkModal');
        const clearModal = document.getElementById('clearModal');

        const toast = (title, message, type = 'success') => {
            const box = document.getElementById('toast');
            if (!box) return;
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastMessage').textContent = message;
            const icon = document.getElementById('toastIcon');
            icon.className = `mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${type === 'error' ? 'bg-rose-50 text-rose-700' : 'bg-[var(--color-brand-soft)] text-[var(--color-brand-primary)]'}`;
            icon.innerHTML = type === 'error'
                ? '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 6l12 12M18 6L6 18"/></svg>'
                : '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>';
            box.classList.add('is-visible');
            window.clearTimeout(window.__bulkToastTimer);
            window.__bulkToastTimer = window.setTimeout(() => box.classList.remove('is-visible'), 3500);
        };

        const pad = number => String(number).padStart(2,'0');
        const monthDate = day => `${year}-${pad(month)}-${pad(day)}`;
        const lastDay = new Date(year, month, 0).getDate();
        const resetBulk = () => {
            const button = document.getElementById('submitBulk');
            const spinner = document.getElementById('bulkSubmitSpinner');
            const label = document.getElementById('bulkSubmitLabel');
            if (button) button.disabled = false;
            spinner?.classList.add('hidden');
            if (label) label.textContent = 'Tambah / Isi Jadwal';
        };
        const resetClear = () => {
            const button = document.getElementById('submitClear');
            const spinner = document.getElementById('clearSubmitSpinner');
            const label = document.getElementById('clearSubmitLabel');
            if (button) button.disabled = document.getElementById('clearConfirm')?.value !== 'HAPUS';
            spinner?.classList.add('hidden');
            if (label) label.textContent = 'Kosongkan Sekarang';
        };
        const setBulkSaving = saving => {
            const button = document.getElementById('submitBulk');
            const spinner = document.getElementById('bulkSubmitSpinner');
            const label = document.getElementById('bulkSubmitLabel');
            if (button) button.disabled = saving;
            spinner?.classList.toggle('hidden', !saving);
            if (label) label.textContent = saving ? 'Menyimpan...' : 'Tambah / Isi Jadwal';
        };
        const setClearSaving = saving => {
            const button = document.getElementById('submitClear');
            const spinner = document.getElementById('clearSubmitSpinner');
            const label = document.getElementById('clearSubmitLabel');
            if (button) button.disabled = saving;
            spinner?.classList.toggle('hidden', !saving);
            if (label) label.textContent = saving ? 'Mengosongkan...' : 'Kosongkan Sekarang';
        };
        const closeBulk = () => {
            resetBulk();
            bulkModal?.classList.add('hidden');
            bulkModal?.classList.remove('flex');
        };
        const closeClear = () => {
            resetClear();
            clearModal?.classList.add('hidden');
            clearModal?.classList.remove('flex');
        };
        const switchTab = tab => {
            document.querySelectorAll('.bulk-tab').forEach(button => button.classList.toggle('is-active', button.dataset.bulkTab === tab));
            document.getElementById('bulkPersonPanel')?.classList.toggle('hidden', tab !== 'person');
            document.getElementById('bulkWeekPanel')?.classList.toggle('hidden', tab !== 'week');
        };
        const setPersonMode = mode => {
            document.getElementById('bulkPersonUniform')?.classList.toggle('hidden', mode !== 'uniform');
            document.getElementById('bulkPersonPattern')?.classList.toggle('hidden', mode !== 'pattern');
            document.getElementById('bulkPersonDates')?.classList.toggle('hidden', mode !== 'per_date');
        };
        const setWeekMode = mode => {
            document.getElementById('bulkWeekUniform')?.classList.toggle('hidden', mode !== 'uniform');
            document.getElementById('bulkWeekDays')?.classList.toggle('hidden', mode !== 'per_day');
        };
        const setWeekRange = week => {
            const start = week === 5 ? 29 : ((week - 1) * 7) + 1;
            const end = week === 5 ? lastDay : Math.min(week * 7, lastDay);
            document.getElementById('bulkWeekStart').value = monthDate(start);
            document.getElementById('bulkWeekEnd').value = monthDate(end);
        };
        const addDateRow = (date = '', selectedCode = '') => {
            const row = document.createElement('div');
            row.className = 'bulk-date-row grid grid-cols-[1fr_1fr_auto] gap-2';
            const dateInput = document.createElement('input');
            dateInput.type = 'date';
            dateInput.className = 'form-control';
            dateInput.value = date;
            const shiftSelect = document.createElement('select');
            shiftSelect.className = 'form-control bulk-date-shift';
            shiftSelect.innerHTML = '<option value="">Kosongkan/Hapus</option>' + shifts.map(code => `<option value="${code}" ${code === selectedCode ? 'selected' : ''}>${code}</option>`).join('');
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-outline h-10 px-3';
            remove.textContent = '×';
            remove.addEventListener('click', () => row.remove());
            row.append(dateInput, shiftSelect, remove);
            document.getElementById('bulkPersonDateRows')?.appendChild(row);
        };
        const openBulk = () => {
            resetBulk();
            bulkModal?.classList.remove('hidden');
            bulkModal?.classList.add('flex');
            switchTab('person');
            setPersonMode('uniform');
            setWeekMode('uniform');
            document.getElementById('bulkPersonStart').value = monthDate(1);
            document.getElementById('bulkPersonEnd').value = monthDate(lastDay);
            const rows = document.getElementById('bulkPersonDateRows');
            if (rows) rows.innerHTML = '';
            addDateRow(monthDate(1));
            setWeekRange(1);
        };
        const openClear = () => {
            resetClear();
            clearModal?.classList.remove('hidden');
            clearModal?.classList.add('flex');
            document.getElementById('clearConfirm').value = '';
            document.getElementById('clearSkipLocked').checked = true;
            document.getElementById('submitClear').disabled = true;
        };
        const parseResponse = async response => {
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                if (response.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                if (response.status === 504) throw new Error('Server melewati batas waktu 504. Coba lagi.');
                if (response.status === 500) throw new Error('Server mengalami kesalahan 500.');
                throw new Error(`Server mengembalikan respons non-JSON (${response.status}).`);
            }
            const json = await response.json();
            if (!response.ok) {
                const errors = json?.errors ? Object.values(json.errors).flat().join(' ') : '';
                throw new Error(errors || json?.message || `Permintaan gagal (${response.status}).`);
            }
            return json;
        };
        const fetchBulk = async (url, payload, controller) => {
            const response = await fetch(url, {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                signal:controller.signal,
                body:JSON.stringify(payload)
            });
            return parseResponse(response);
        };
        const refreshSchedulePage = async () => {
            try {
                const response = await fetch(window.location.href, {
                    cache:'no-store',
                    headers:{Accept:'text/html'}
                });
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('text/html')) throw new Error('Respons halaman bukan HTML.');
                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const currentKpis = document.getElementById('scheduleKpis');
                const currentMatrix = document.getElementById('scheduleMatrix');
                const newKpis = parsed.getElementById('scheduleKpis');
                const newMatrix = parsed.getElementById('scheduleMatrix');
                if (!currentKpis || !currentMatrix || !newKpis || !newMatrix) throw new Error('Partial jadwal tidak ditemukan.');
                const oldScroll = currentMatrix.querySelector('.schedule-table-scroll');
                const scrollLeft = oldScroll?.scrollLeft || 0;
                const scrollTop = oldScroll?.scrollTop || 0;
                newMatrix.classList.toggle('matrix-fit', currentMatrix.classList.contains('matrix-fit'));
                newMatrix.classList.toggle('matrix-wide', currentMatrix.classList.contains('matrix-wide'));
                newMatrix.classList.toggle('recap-hidden', currentMatrix.classList.contains('recap-hidden'));
                newMatrix.classList.toggle('hidden', currentMatrix.classList.contains('hidden'));
                currentKpis.replaceWith(newKpis);
                currentMatrix.replaceWith(newMatrix);
                const newScroll = newMatrix.querySelector('.schedule-table-scroll');
                if (newScroll) {
                    newScroll.scrollLeft = scrollLeft;
                    newScroll.scrollTop = scrollTop;
                }
            } catch {
                window.location.reload();
            }
        };

        document.addEventListener('click', event => {
            const target = event.target;
            if (target.closest('#openBulkModal')) { openBulk(); return; }
            if (target.closest('#openClearModal')) { openClear(); return; }
            if (target.closest('#closeBulkModal,#cancelBulkModal')) { closeBulk(); return; }
            if (target.closest('#closeClearModal,#cancelClearModal')) { closeClear(); return; }
            if (target === bulkModal) { closeBulk(); return; }
            if (target === clearModal) { closeClear(); return; }
            const tab = target.closest('.bulk-tab');
            if (tab) { switchTab(tab.dataset.bulkTab); return; }
            if (target.closest('#bulkPersonAddDate')) { addDateRow(); return; }
            if (target.closest('#bulkPersonMonth')) {
                document.getElementById('bulkPersonStart').value = monthDate(1);
                document.getElementById('bulkPersonEnd').value = monthDate(lastDay);
                return;
            }
            if (target.closest('#bulkPersonWeek')) {
                const now = new Date();
                const day = now.getFullYear() === year && now.getMonth() + 1 === month ? now.getDate() : 1;
                const week = Math.ceil(day / 7);
                document.getElementById('bulkPersonStart').value = monthDate(((week - 1) * 7) + 1);
                document.getElementById('bulkPersonEnd').value = monthDate(Math.min(week * 7, lastDay));
                return;
            }
            const removeDate = target.closest('.bulk-date-row button');
            if (removeDate) { removeDate.closest('.bulk-date-row')?.remove(); return; }
            if (target.closest('#submitClear')) {
                if (document.getElementById('clearConfirm')?.value !== 'HAPUS') return;
                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 30000);
                setClearSaving(true);
                fetchBulk('/jadwal/clear', {
                    room_id:roomId,
                    year,
                    month,
                    skip_locked:document.getElementById('clearSkipLocked').checked
                }, controller).then(json => {
                    toast('Jadwal dikosongkan', json.message);
                    closeClear();
                    refreshSchedulePage();
                }).catch(error => {
                    const message = error?.name === 'AbortError' ? 'Kosongkan melewati batas waktu 30 detik.' : (error instanceof Error ? error.message : 'Terjadi kesalahan.');
                    toast('Gagal mengosongkan', message, 'error');
                }).finally(() => {
                    window.clearTimeout(timeout);
                    resetClear();
                });
                return;
            }
            if (target.closest('#submitBulk')) {
                const tabName = document.querySelector('.bulk-tab.is-active')?.dataset.bulkTab || 'person';
                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 30000);
                setBulkSaving(true);
                const payload = {
                    room_id:roomId,
                    mode:tabName,
                    year,
                    month,
                    skip_locked:document.getElementById('bulkSkipLocked').checked,
                    overwrite_existing:document.getElementById('bulkOverwrite').checked
                };
                if (tabName === 'person') {
                    payload.employee_id = Number(document.getElementById('bulkPersonEmployee').value);
                    payload.start_date = document.getElementById('bulkPersonStart').value;
                    payload.end_date = document.getElementById('bulkPersonEnd').value;
                    payload.fill_mode = document.getElementById('bulkPersonMode').value;
                    if (payload.fill_mode === 'uniform') payload.shift_code = document.getElementById('bulkPersonShift').value || null;
                    if (payload.fill_mode === 'pattern') payload.pattern = document.getElementById('bulkPersonPattern').value.split(',').map(value => value.trim().toUpperCase()).filter(Boolean);
                    if (payload.fill_mode === 'per_date') {
                        payload.entries = {};
                        document.querySelectorAll('.bulk-date-row').forEach(row => {
                            const date = row.querySelector('input[type="date"]')?.value;
                            const code = row.querySelector('.bulk-date-shift')?.value || null;
                            if (date) payload.entries[date] = code;
                        });
                    }
                } else {
                    payload.start_date = document.getElementById('bulkWeekStart').value;
                    payload.end_date = document.getElementById('bulkWeekEnd').value;
                    payload.fill_mode = document.getElementById('bulkWeekMode').value;
                    const all = document.getElementById('bulkWeekAll').checked;
                    payload.employee_ids = all
                        ? [...document.querySelectorAll('.bulk-week-id')].map(input => Number(input.value))
                        : [...document.querySelectorAll('.bulk-week-id:checked')].map(input => Number(input.value));
                    if (payload.fill_mode === 'uniform') payload.shift_code = document.getElementById('bulkWeekShift').value || null;
                    if (payload.fill_mode === 'per_day') {
                        payload.day_shifts = {};
                        document.querySelectorAll('.bulk-week-day').forEach(select => payload.day_shifts[select.dataset.day] = select.value || null);
                    }
                }
                fetchBulk('/jadwal/bulk', payload, controller).then(json => {
                    toast('Jadwal ditambahkan', json.message);
                    closeBulk();
                    refreshSchedulePage();
                }).catch(error => {
                    const message = error?.name === 'AbortError' ? 'Tambah/isi melewati batas waktu 30 detik.' : (error instanceof Error ? error.message : 'Terjadi kesalahan.');
                    toast('Gagal menambahkan jadwal', message, 'error');
                }).finally(() => {
                    window.clearTimeout(timeout);
                    resetBulk();
                });
            }
        });

        document.addEventListener('change', event => {
            const target = event.target;
            if (target.id === 'bulkPersonMode') setPersonMode(target.value);
            if (target.id === 'bulkWeekMode') setWeekMode(target.value);
            if (target.id === 'bulkWeekNumber' && target.value) setWeekRange(Number(target.value));
            if (target.id === 'bulkWeekStart' || target.id === 'bulkWeekEnd') document.getElementById('bulkWeekNumber').value = '';
            if (target.id === 'bulkWeekAll') document.querySelectorAll('.bulk-week-id').forEach(input => input.checked = target.checked);
        });
        document.addEventListener('input', event => {
            const target = event.target;
            if (target.id === 'clearConfirm') document.getElementById('submitClear').disabled = target.value !== 'HAPUS';
            if (target.id === 'bulkWeekSearch') {
                const query = target.value.toLowerCase().trim();
                document.querySelectorAll('.bulk-week-person').forEach(label => label.classList.toggle('hidden', !label.dataset.name.includes(query)));
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeBulk();
                closeClear();
            }
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once:true });
    else ready();
})();
</script>
@endsection
