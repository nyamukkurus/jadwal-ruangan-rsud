@extends('layouts.app')
@section('content')
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <div class="text-xs font-extrabold uppercase tracking-[0.14em] text-[var(--color-brand-primary)]">Data SDM Ruangan</div>
        <h1 class="mt-1 text-2xl font-extrabold text-[var(--color-text-main)]">Manajemen Pegawai</h1>
        <p class="mt-1 text-sm text-[var(--color-text-muted)]">Kelola status aktif, urutan penjadwalan, dan penanggung jawab shift.</p>
    </div>
    @if(auth()->user()->role === 'admin')
        <button id="openAddEmployee" type="button" class="btn btn-primary no-print">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Pegawai
        </button>
    @endif
</div>

@if(session('ok'))
    <script>window.__toast = @json(['title'=>'Berhasil','message'=>session('ok')]);</script>
@endif

<div class="mb-3 grid gap-2 md:hidden" id="mobileActiveEmployees">
    @foreach($active as $employee)
        <article class="employee-row card flex items-center gap-3 p-3" data-name="{{ strtolower($employee->name) }}">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $employee->is_pj?'bg-orange-100 text-orange-700':'bg-[var(--color-brand-soft)] text-[var(--color-brand-primary-dark)]' }} text-sm font-extrabold">
                {{ collect(explode(' ', $employee->name))->take(2)->map(fn($word)=>strtoupper(substr($word,0,1)))->implode('') }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="truncate {{ $employee->is_pj?'pj-name':'font-extrabold text-[var(--color-text-main)]' }}">{{ $employee->name }}</div>
                <div class="mt-1 flex items-center gap-2 text-[11px] text-[var(--color-text-muted)]">
                    @if($employee->is_pj)<span class="pj-badge">PJ</span>@endif
                    <span>Urutan {{ $employee->sort_order }}</span>
                </div>
            </div>
            @if(auth()->user()->role === 'admin')
                <div class="flex shrink-0 flex-col items-end gap-2">
                    <form method="post" action="{{ route('employees.update',$employee) }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="name" value="{{ $employee->name }}">
                        <input type="hidden" name="sort_order" value="{{ $employee->sort_order }}">
                        <input type="hidden" name="is_active" value="1">
                        <input type="checkbox" name="is_pj" value="1" class="toggle employee-pj-toggle" @checked($employee->is_pj) aria-label="Toggle PJ">
                    </form>
                    <button type="button" class="edit-employee text-xs font-bold text-[var(--color-brand-primary)]" data-id="{{ $employee->id }}" data-name="{{ $employee->name }}" data-order="{{ $employee->sort_order }}" data-pj="{{ $employee->is_pj?'1':'0' }}" data-active="1">Edit</button>
                </div>
            @endif
        </article>
    @endforeach
</div>
<div class="mb-3 hidden grid gap-2 md:hidden" id="mobileInactiveEmployees">
    @foreach($inactive as $employee)
        <article class="employee-row card flex items-center gap-3 p-3" data-name="{{ strtolower($employee->name) }}">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-sm font-extrabold text-slate-500">{{ collect(explode(' ', $employee->name))->take(2)->map(fn($word)=>strtoupper(substr($word,0,1)))->implode('') }}</div>
            <div class="min-w-0 flex-1"><div class="truncate font-extrabold">{{ $employee->name }}</div><div class="mt-1 text-[11px] text-[var(--color-text-muted)]">Urutan {{ $employee->sort_order }} · Non-Aktif</div></div>
            @if(auth()->user()->role === 'admin')
                <form method="post" action="{{ route('employees.toggle',$employee) }}"><button type="submit" class="btn btn-outline h-11 px-3 text-xs text-emerald-700">@csrf @method('PATCH')Aktifkan</button></form>
            @endif
        </article>
    @endforeach
</div>

<div class="employee-desktop-card card overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-[var(--color-border)] p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="employee-tabs flex rounded-lg bg-slate-100 p-1">
            <button type="button" class="employee-tab is-active rounded-md px-4 py-2 text-sm font-bold" data-tab="active">Aktif <span class="ml-1 text-xs">({{ $active->count() }})</span></button>
            <button type="button" class="employee-tab rounded-md px-4 py-2 text-sm font-bold" data-tab="inactive">Non-Aktif <span class="ml-1 text-xs">({{ $inactive->count() }})</span></button>
        </div>
        <div class="relative w-full sm:w-72">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
            <input id="employeeSearch" type="search" class="form-control pl-10" placeholder="Cari nama pegawai">
        </div>
    </div>

    <div id="activePanel" class="employee-panel overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <tr><th class="px-5 py-3">Pegawai</th><th class="px-4 py-3">Urutan</th><th class="px-4 py-3">Status PJ</th><th class="px-4 py-3">Status Aktif</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody>
            @foreach($active as $employee)
                <tr class="employee-row border-t border-[var(--color-border)] hover:bg-slate-50/70" data-name="{{ strtolower($employee->name) }}">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $employee->is_pj ? 'bg-orange-100 text-orange-700' : 'bg-[var(--color-brand-soft)] text-[var(--color-brand-primary-dark)]' }} text-sm font-extrabold">
                                {{ collect(explode(' ', $employee->name))->take(2)->map(fn($word)=>strtoupper(substr($word,0,1)))->implode('') }}
                            </div>
                            <div>
                                <div class="{{ $employee->is_pj ? 'pj-name' : 'font-bold' }}">{{ $employee->name }}</div>
                                @if($employee->is_pj)<span class="pj-badge mt-1">PJ</span>@endif
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-semibold tabular">{{ $employee->sort_order }}</td>
                    <td class="px-4 py-3">
                        @if(auth()->user()->role === 'admin')
                            <form method="post" action="{{ route('employees.update', $employee) }}" class="inline-flex items-center gap-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $employee->name }}">
                                <input type="hidden" name="sort_order" value="{{ $employee->sort_order }}">
                                <input type="hidden" name="is_active" value="1">
                                <input type="checkbox" name="is_pj" value="1" class="toggle employee-pj-toggle" @checked($employee->is_pj)>
                                <span class="text-xs font-bold {{ $employee->is_pj ? 'text-orange-700' : 'text-slate-500' }}">{{ $employee->is_pj ? 'Aktif' : 'Reguler' }}</span>
                            </form>
                        @else
                            <span class="text-xs font-bold {{ $employee->is_pj ? 'text-orange-700' : 'text-slate-500' }}">{{ $employee->is_pj ? 'PJ Aktif' : 'Reguler' }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aktif</span></td>
                    <td class="px-4 py-3">
                        @if(auth()->user()->role === 'admin')
                            <div class="flex justify-end gap-1">
                                <button type="button" class="btn btn-outline h-9 px-3 edit-employee" data-id="{{ $employee->id }}" data-name="{{ $employee->name }}" data-order="{{ $employee->sort_order }}" data-pj="{{ $employee->is_pj ? '1' : '0' }}" data-active="1">Edit</button>
                                <form method="post" action="{{ route('employees.toggle', $employee) }}" class="confirm-status-form">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-outline h-9 px-3 text-rose-700">Nonaktifkan</button>
                                </form>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div id="inactivePanel" class="employee-panel hidden overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <tr><th class="px-5 py-3">Pegawai</th><th class="px-4 py-3">Urutan</th><th class="px-4 py-3">Status PJ</th><th class="px-4 py-3">Status Aktif</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody>
            @foreach($inactive as $employee)
                <tr class="employee-row border-t border-[var(--color-border)] hover:bg-slate-50/70" data-name="{{ strtolower($employee->name) }}">
                    <td class="px-5 py-3"><div class="flex items-center gap-3"><div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-sm font-extrabold text-slate-500">{{ collect(explode(' ', $employee->name))->take(2)->map(fn($word)=>strtoupper(substr($word,0,1)))->implode('') }}</div><div class="font-bold">{{ $employee->name }}</div></div></td>
                    <td class="px-4 py-3 font-semibold tabular">{{ $employee->sort_order }}</td>
                    <td class="px-4 py-3 text-xs font-bold text-slate-500">{{ $employee->is_pj ? 'PJ' : 'Reguler' }}</td>
                    <td class="px-4 py-3"><span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600"><span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Non-Aktif</span></td>
                    <td class="px-4 py-3">@if(auth()->user()->role === 'admin')<form method="post" action="{{ route('employees.toggle', $employee) }}" class="text-right"><button type="submit" class="btn btn-outline h-9 px-3 text-emerald-700">@csrf @method('PATCH')Aktifkan</button></form>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@if(auth()->user()->role === 'admin')
<div id="employeeModal" class="no-print fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/45 p-4">
    <div class="card w-full max-w-lg p-5 sm:p-6">
        <div class="mb-5 flex items-start justify-between">
            <div><div id="employeeModalLabel" class="text-xs font-extrabold uppercase tracking-wide text-[var(--color-brand-primary)]">Tambah Pegawai</div><h2 id="employeeModalTitle" class="mt-1 text-xl font-extrabold">Pegawai Baru</h2></div>
            <button type="button" class="close-employee-modal flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--color-border)] text-slate-500" aria-label="Tutup">×</button>
        </div>
        <form id="employeeForm" method="post" action="{{ route('employees.store') }}" class="space-y-4">
            @csrf
            <input id="employeeMethod" type="hidden" name="_method" value="POST">
            <label class="block text-sm font-bold">Nama Pegawai<input id="employeeName" name="name" required class="form-control mt-1" placeholder="Nama lengkap"></label>
            <label class="block text-sm font-bold">Urutan<input id="employeeOrder" name="sort_order" type="number" min="1" required class="form-control mt-1"></label>
            <label class="flex items-center justify-between rounded-lg border border-[var(--color-border)] p-3"><span><b class="block text-sm">Status Penanggung Jawab (PJ)</b><small class="text-xs text-[var(--color-text-muted)]">Nama akan ditampilkan berwarna oranye di jadwal.</small></span><input id="employeePj" type="checkbox" name="is_pj" value="1" class="toggle"></label>
            <input id="employeeActive" type="hidden" name="is_active" value="1">
            <div class="flex gap-2 pt-2"><button type="button" class="close-employee-modal btn btn-outline flex-1">Batal</button><button type="submit" class="btn btn-primary flex-1">Simpan Pegawai</button></div>
        </form>
    </div>
</div>
@endif
@endsection
