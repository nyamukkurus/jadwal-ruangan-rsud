import { initializeLiveClocks } from './live-clock.js';

const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
const userRole = document.querySelector('meta[name="user-role"]')?.content;
const shiftClasses = {
    P:'shift-p', S:'shift-s', M:'shift-m', X:'shift-x', L:'shift-l', C:'shift-c', 'S/M':'shift-sm'
};
let isSaving = false;

function resetSaveButton() {
    const button = document.getElementById('saveCell');
    const spinner = document.getElementById('saveCellSpinner');
    const label = document.getElementById('saveCellLabel');
    isSaving = false;
    if (button) button.disabled = false;
    spinner?.classList.add('hidden');
    if (label) label.textContent = 'Simpan Sel';
}

function setSaveButtonSaving() {
    const button = document.getElementById('saveCell');
    const spinner = document.getElementById('saveCellSpinner');
    const label = document.getElementById('saveCellLabel');
    isSaving = true;
    if (button) button.disabled = true;
    spinner?.classList.remove('hidden');
    if (label) label.textContent = 'Menyimpan...';
}

function formatSelectedDate(dateText) {
    const date = new Date(`${dateText}T12:00:00`);
    return new Intl.DateTimeFormat('id-ID', {
        weekday:'long', day:'numeric', month:'long', year:'numeric'
    }).format(date);
}

function showToast(title, message, type = 'success') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    document.getElementById('toastTitle').textContent = title;
    document.getElementById('toastMessage').textContent = message;
    const icon = document.getElementById('toastIcon');
    icon.className = `mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full ${type === 'error' ? 'bg-rose-50 text-rose-700' : 'bg-[var(--color-brand-soft)] text-[var(--color-brand-primary)]'}`;
    icon.innerHTML = type === 'error'
        ? '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 6l12 12M18 6L6 18"/></svg>'
        : '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>';
    toast.classList.add('is-visible');
    window.clearTimeout(window.__toastTimer);
    window.__toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 3500);
}

window.addEventListener('DOMContentLoaded', () => {
    initializeLiveClocks();
    if (window.__toast) showToast(window.__toast.title, window.__toast.message);

    const scheduleMatrix = document.getElementById('scheduleMatrix');
    const fitModeButton = document.getElementById('fitModeButton');
    const wideModeButton = document.getElementById('wideModeButton');
    const recapToggle = document.getElementById('recapToggle');
    const focusTableButton = document.getElementById('focusTableButton');
    const scrollHint = document.getElementById('matrixScrollHint');

    const getDefaultMatrixMode = () => window.matchMedia('(min-width: 1280px)').matches ? 'fit' : 'wide';
    const desktopMatrixMedia = window.matchMedia('(min-width: 1024px)');
    let matrixMode = desktopMatrixMedia.matches
        ? (localStorage.getItem('schedule-matrix-mode') || getDefaultMatrixMode())
        : 'wide';
    let showRecap = localStorage.getItem('schedule-show-recap');
    showRecap = showRecap === null ? true : showRecap === 'true';

    const applyMatrixMode = mode => {
        if (!scheduleMatrix) return;
        if (!desktopMatrixMedia.matches) {
            matrixMode = 'wide';
            scheduleMatrix.classList.remove('matrix-fit');
            scheduleMatrix.classList.add('matrix-wide');
            fitModeButton?.classList.remove('is-active');
            wideModeButton?.classList.add('is-active');
            if (scrollHint) scrollHint.classList.remove('hidden');
            return;
        }
        matrixMode = mode;
        scheduleMatrix.classList.toggle('matrix-fit', mode === 'fit');
        scheduleMatrix.classList.toggle('matrix-wide', mode === 'wide');
        fitModeButton?.classList.toggle('is-active', mode === 'fit');
        wideModeButton?.classList.toggle('is-active', mode === 'wide');
        if (scrollHint) scrollHint.classList.toggle('hidden', mode === 'fit');
        localStorage.setItem('schedule-matrix-mode', mode);
    };

    const applyRecapVisibility = visible => {
        showRecap = visible;
        scheduleMatrix?.classList.toggle('recap-hidden', !visible);
        recapToggle?.classList.toggle('is-active', visible);
        recapToggle?.setAttribute('aria-pressed', String(visible));
        if (recapToggle) recapToggle.textContent = visible ? 'Tampilkan Rekap' : 'Sembunyikan Rekap';
        localStorage.setItem('schedule-show-recap', String(visible));
    };

    applyMatrixMode(matrixMode);
    applyRecapVisibility(showRecap);

    const mobileMedia = window.matchMedia('(max-width: 1023px)');
    const mobileDailyPanel = document.getElementById('mobileDailyPanel');
    const mobilePersonPanel = document.getElementById('mobilePersonPanel');
    const mobileScheduleModes = document.getElementById('mobileScheduleModes');
    const scheduleHero = document.getElementById('scheduleHero');
    const scheduleKpis = document.getElementById('scheduleKpis');
    const scheduleToolbar = document.querySelector('.toolbar-print-hide');
    const mobileDatePicker = document.getElementById('mobileDatePicker');
    const mobileDateLabel = document.getElementById('mobileDateLabel');

    const params = new URLSearchParams(location.search);
    const openYear = Number(params.get('year') || new Date().getFullYear());
    const openMonth = Number(params.get('month') || (new Date().getMonth() + 1));
    let selectedMobileDate = mobileDatePicker?.value || `${openYear}-${String(openMonth).padStart(2,'0')}-01`;

    function getMobileDayData(dateText) {
        const result = {P:[],S:[],M:[],others:[]};
        document.querySelectorAll('.employee-schedule-row').forEach(row => {
            const name = row.querySelector('.sticky-name')?.getAttribute('title') || row.querySelector('.sticky-name')?.innerText.trim() || '';
            const pj = row.dataset.pj === '1';
            const button = row.querySelector(`.schedule-cell[data-date="${dateText}"]`);
            if (!button) return;
            const code = button.dataset.code || '';
            const item = {name, pj, code, locked:button.dataset.lock === '1', employeeId:button.dataset.employee, date:dateText};
            if (code === 'P') result.P.push(item);
            else if (code === 'S') result.S.push(item);
            else if (code === 'M') result.M.push(item);
            else if (code) result.others.push(item);
        });
        return result;
    }

    function renderDailyGroup(title, code, items) {
        const colorClass = code && shiftClasses[code] ? shiftClasses[code] : 'shift-empty';
        const cards = items.length ? items.map(item => `
            <button type="button" class="mobile-daily-person flex min-h-[44px] w-full items-center gap-2 rounded-lg border border-slate-100 px-3 py-2 text-left" data-employee="${item.employeeId}" data-date="${item.date}">
                <span class="shift-chip h-8 w-8 ${colorClass}">${item.code}</span>
                <span class="min-w-0 flex-1 truncate ${item.pj?'pj-name':'font-extrabold text-[var(--color-text-main)]'}">${item.name}</span>
                ${item.pj?' <span class="pj-badge">PJ</span>':''}
                ${item.locked?' <span class="h-2 w-2 rounded-full bg-slate-700" title="Terkunci"></span>':''}
            </button>
        `).join('') : '<div class="rounded-lg bg-slate-50 px-3 py-3 text-xs text-[var(--color-text-muted)]">Belum ada pegawai</div>';
        return `<div class="mobile-daily-group-card"><div class="mb-2 flex items-center justify-between"><b class="text-sm">${title}</b><span class="text-xs text-[var(--color-text-muted)]">${items.length} orang</span></div><div class="grid gap-2">${cards}</div></div>`;
    }

    function renderMobileDaily() {
        if (!mobileDatePicker) return;
        selectedMobileDate = mobileDatePicker.value || selectedMobileDate;
        mobileDatePicker.value = selectedMobileDate;
        if (mobileDateLabel) mobileDateLabel.textContent = formatSelectedDate(selectedMobileDate);
        const data = getMobileDayData(selectedMobileDate);
        const groups = document.getElementById('mobileDailyGroups');
        if (groups) {
            groups.innerHTML =
                renderDailyGroup('Pagi (P)','P',data.P) +
                renderDailyGroup('Siang (S)','S',data.S) +
                renderDailyGroup('Malam (M)','M',data.M) +
                renderDailyGroup('Lepas / Libur / Cuti','X',data.others);
        }

        const quota = document.getElementById('mobileDailyQuota');
        if (quota) {
            const qp = Number(scheduleMatrix?.dataset.quotaP || 4);
            const qs = Number(scheduleMatrix?.dataset.quotaS || 4);
            const qm = Number(scheduleMatrix?.dataset.quotaM || 3);
            const qx = Number(scheduleMatrix?.dataset.maxX || 5);
            const xCount = data.others.filter(item => item.code === 'X').length;
            quota.innerHTML = `
                <div class="rounded-lg border border-slate-200 px-2 py-2 text-center ${data.P.length===qp?'text-emerald-700':'text-rose-700'}"><b>P: ${data.P.length}/${qp}</b></div>
                <div class="rounded-lg border border-slate-200 px-2 py-2 text-center ${data.S.length===qs?'text-emerald-700':'text-rose-700'}"><b>S: ${data.S.length}/${qs}</b></div>
                <div class="rounded-lg border border-slate-200 px-2 py-2 text-center ${data.M.length===qm?'text-emerald-700':'text-rose-700'}"><b>M: ${data.M.length}/${qm}</b></div>
                <div class="rounded-lg border border-slate-200 px-2 py-2 text-center ${xCount<=qx?'text-slate-700':'text-rose-700'}"><b>X: ${xCount}/${qx}</b></div>
            `;
        }

        const conflictBox = document.getElementById('mobileDailyConflict');
        const conflictItem = document.querySelector(`[data-conflict-date="${selectedMobileDate}"]`);
        if (conflictBox) {
            if (conflictItem) {
                conflictBox.textContent = conflictItem.querySelector('.text-sm')?.textContent || 'Ada konflik pada tanggal ini.';
                conflictBox.classList.remove('hidden');
            } else {
                conflictBox.classList.add('hidden');
            }
        }

        groups?.querySelectorAll('.mobile-daily-person').forEach(card => {
            card.addEventListener('click', () => openMobileSheet(card.dataset.employee, card.dataset.date));
        });
    }

    function renderMobilePerson() {
        const picker = document.getElementById('mobileEmployeePicker');
        const employeeId = picker?.value;
        if (!picker || !employeeId) return;
        const option = picker.options[picker.selectedIndex];
        const employeeName = option.textContent.replace(/ \((PJ)\)$/,'');
        const pj = option.dataset.pj === '1';
        const counts = {P:0,S:0,M:0,X:0,L:0,C:0,'S/M':0,HK:0,Jam:0};
        const buttons = [];
        document.querySelectorAll(`.schedule-cell[data-employee="${employeeId}"]`).forEach(button => {
            const code = button.dataset.code || '';
            if (Object.prototype.hasOwnProperty.call(counts, code)) counts[code]++;
            if (['P','S','M'].includes(code)) counts.HK++;
            const row = button.closest('.employee-schedule-row');
            const hours = code === 'P' ? row?.closest('table') : 0;
            if (code === 'P') counts.Jam += Number(scheduleMatrix?.dataset.hoursP || 7);
            if (code === 'S') counts.Jam += Number(scheduleMatrix?.dataset.hoursS || 7);
            if (code === 'M') counts.Jam += Number(scheduleMatrix?.dataset.hoursM || 11);
            if (code === 'C') counts.Jam += Number(scheduleMatrix?.dataset.hoursC || 0);
            buttons.push(button);
        });
        const summary = document.getElementById('mobilePersonSummary');
        if (summary) {
            const targetMin = Number(scheduleMatrix?.dataset.targetMin || 168);
            const targetMax = Number(scheduleMatrix?.dataset.targetMax || 170);
            const jamClass = counts.Jam >= targetMin && counts.Jam <= targetMax ? 'text-emerald-700 bg-emerald-50' : (counts.Jam > targetMax ? 'text-amber-700 bg-amber-50' : 'text-rose-700 bg-rose-50');
            summary.innerHTML = `
                <div class="rounded-xl border border-slate-200 p-3">
                    <div class="flex items-center justify-between gap-2">
                        <b class="${pj?'pj-name':'text-[var(--color-text-main)]'}">${employeeName}</b>
                        <span class="rounded-full px-2.5 py-1 text-xs font-extrabold ${jamClass}">${counts.Jam} jam</span>
                    </div>
                    <div class="mt-3 grid grid-cols-4 gap-2 text-center text-xs">
                        <div class="rounded-lg bg-slate-50 p-2"><b>${counts.HK}</b><small class="block text-[9px]">HK</small></div>
                        <div class="rounded-lg bg-slate-50 p-2"><b>P${counts.P}</b><small class="block text-[9px]">S${counts.S}</small></div>
                        <div class="rounded-lg bg-slate-50 p-2"><b>M${counts.M}</b><small class="block text-[9px]">X${counts.X}</small></div>
                        <div class="rounded-lg bg-slate-50 p-2"><b>L${counts.L}</b><small class="block text-[9px]">C${counts.C}</small></div>
                    </div>
                </div>
            `;
        }

        const calendar = document.getElementById('mobilePersonCalendar');
        if (calendar) {
            const days = Number(new Date(openYear,openMonth,0).getDate());
            const firstDow = (new Date(openYear,openMonth-1,1).getDay()+6)%7;
            const weekdays=['Sn','Sl','Rb','Km','Jm','Sb','Mg'];
            let html=weekdays.map(day=>`<div class="py-1 text-center text-[9px] font-bold text-[var(--color-text-muted)]">${day}</div>`).join('');
            for(let i=0;i<firstDow;i++) html+='<div class="mobile-person-day is-empty"></div>';
            for(let day=1;day<=days;day++){
                const date=`${openYear}-${String(openMonth).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
                const button=buttons.find(item=>item.dataset.date===date);
                const code=button?.dataset.code || '';
                html+=`<button type="button" class="mobile-person-day ${code?shiftClasses[code]:'shift-empty'}" data-employee="${employeeId}" data-date="${date}">
                    <span class="block text-[9px]">${day}</span><b class="block text-xs">${code||''}</b>${button?.dataset.lock==='1'?'<span class="mx-auto mt-0.5 block h-1 w-1 rounded-full bg-slate-700"></span>':''}
                </button>`;
            }
            calendar.innerHTML=html;
            calendar.querySelectorAll('.mobile-person-day[data-date]').forEach(day => day.addEventListener('click',()=>openMobileSheet(day.dataset.employee,day.dataset.date)));
        }
    }

    window.renderMobileDaily = renderMobileDaily;
    window.renderMobilePerson = renderMobilePerson;

    function switchMobileScheduleMode(mode) {
        if (!mobileMedia.matches) return;
        localStorage.setItem('mobile-schedule-mode', mode);
        document.querySelectorAll('.mobile-mode-tab').forEach(tab => tab.classList.toggle('is-active', tab.dataset.mobileMode === mode));
        if (mobileDailyPanel) mobileDailyPanel.hidden = mode !== 'daily';
        if (mobilePersonPanel) mobilePersonPanel.hidden = mode !== 'person';
        if (scheduleMatrix) scheduleMatrix.classList.toggle('hidden', mode !== 'table');
        if (mode === 'daily') renderMobileDaily();
        if (mode === 'person') renderMobilePerson();
    }

    const savedMobileMode = localStorage.getItem('mobile-schedule-mode') || 'daily';
    document.querySelectorAll('.mobile-mode-tab').forEach(tab => {
        tab.addEventListener('click', () => switchMobileScheduleMode(tab.dataset.mobileMode));
    });
    if (mobileMedia.matches) switchMobileScheduleMode(savedMobileMode);
    else {
        if (mobileDailyPanel) {
            mobileDailyPanel.hidden = true;
            mobileDailyPanel.classList.remove('hidden');
        }
        if (mobilePersonPanel) {
            mobilePersonPanel.hidden = true;
            mobilePersonPanel.classList.remove('hidden');
        }
        if (scheduleMatrix) scheduleMatrix.classList.remove('hidden');
    }

    document.getElementById('mobilePrevDate')?.addEventListener('click', () => {
        if (!mobileDatePicker) return;
        const date = new Date(`${selectedMobileDate}T12:00:00`);
        date.setDate(date.getDate()-1);
        mobileDatePicker.value = `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
        renderMobileDaily();
    });
    document.getElementById('mobileNextDate')?.addEventListener('click', () => {
        if (!mobileDatePicker) return;
        const date = new Date(`${selectedMobileDate}T12:00:00`);
        date.setDate(date.getDate()+1);
        mobileDatePicker.value = `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
        renderMobileDaily();
    });
    document.getElementById('mobileDatePickerButton')?.addEventListener('click', () => {
        if (typeof mobileDatePicker?.showPicker === 'function') mobileDatePicker.showPicker();
        else mobileDatePicker?.click();
    });
    mobileDatePicker?.addEventListener('change', renderMobileDaily);
    document.getElementById('mobileTodayButton')?.addEventListener('click', () => {
        if (!mobileDatePicker) return;
        const now = new Date();
        mobileDatePicker.value = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;
        renderMobileDaily();
    });
    document.getElementById('mobileEmployeePicker')?.addEventListener('change', renderMobilePerson);
    document.getElementById('mobilePrevEmployee')?.addEventListener('click', () => {
        const picker=document.getElementById('mobileEmployeePicker');
        if(picker && picker.selectedIndex>0){picker.selectedIndex--; renderMobilePerson();}
    });
    document.getElementById('mobileNextEmployee')?.addEventListener('click', () => {
        const picker=document.getElementById('mobileEmployeePicker');
        if(picker && picker.selectedIndex<picker.options.length-1){picker.selectedIndex++; renderMobilePerson();}
    });

    async function copyMobileSchedule() {
        const data=getMobileDayData(selectedMobileDate);
        const title=`Jadwal Dinas — ${formatSelectedDate(selectedMobileDate)}\n`;
        const formatGroup=(label,items)=>`${label}: ${items.length?items.map(item=>`${item.name}${item.pj?' (PJ)':''}`).join(', '):'-'}`;
        const text=title+'\n'+[
            formatGroup('Pagi',data.P),
            formatGroup('Siang',data.S),
            formatGroup('Malam',data.M),
            formatGroup('X/L/C/S-M',data.others),
        ].join('\n');
        try {
            if(navigator.clipboard?.writeText) await navigator.clipboard.writeText(text);
            else {
                const textarea=document.createElement('textarea');
                textarea.value=text; textarea.style.position='fixed'; textarea.style.opacity='0';
                document.body.appendChild(textarea); textarea.select();
                document.execCommand('copy'); textarea.remove();
            }
            showToast('Jadwal disalin','Jadwal tanggal aktif siap dikirim ke WhatsApp.');
        } catch {
            showToast('Gagal menyalin','Silakan pilih dan salin manual.', 'error');
        }
    }
    document.getElementById('copyWhatsappButton')?.addEventListener('click', copyMobileSchedule);

    mobileMedia.addEventListener?.('change', () => {
        if (mobileMedia.matches) switchMobileScheduleMode(localStorage.getItem('mobile-schedule-mode') || 'daily');
        else {
            if (mobileDailyPanel) {
                mobileDailyPanel.hidden = true;
                mobileDailyPanel.classList.remove('hidden');
            }
            if (mobilePersonPanel) {
                mobilePersonPanel.hidden = true;
                mobilePersonPanel.classList.remove('hidden');
            }
            if (scheduleMatrix) scheduleMatrix.classList.remove('hidden');
        }
    });

    desktopMatrixMedia.addEventListener?.('change', () => applyMatrixMode(
        desktopMatrixMedia.matches
            ? (localStorage.getItem('schedule-matrix-mode') || getDefaultMatrixMode())
            : 'wide'
    ));

    const tableScroll = document.querySelector('.schedule-table-scroll');
    document.getElementById('jumpDateStart')?.addEventListener('click', () => {
        tableScroll?.scrollTo({left:0, behavior:'smooth'});
    });
    document.getElementById('jumpRecap')?.addEventListener('click', () => {
        tableScroll?.scrollTo({left:tableScroll.scrollWidth, behavior:'smooth'});
    });
    document.getElementById('jumpToday')?.addEventListener('click', () => {
        const now = new Date();
        const todayDate = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}`;
        const params = new URLSearchParams(location.search);
        const openYear = Number(params.get('year') || now.getFullYear());
        const openMonth = Number(params.get('month') || (now.getMonth()+1));
        if (openYear !== now.getFullYear() || openMonth !== (now.getMonth()+1)) {
            tableScroll?.scrollTo({left:0, behavior:'smooth'});
            return;
        }
        const target = document.querySelector(`[data-date="${todayDate}"]`);
        target?.scrollIntoView({behavior:'smooth', block:'nearest', inline:'center'});
    });

    fitModeButton?.addEventListener('click', () => applyMatrixMode('fit'));
    wideModeButton?.addEventListener('click', () => applyMatrixMode('wide'));
    recapToggle?.addEventListener('click', () => applyRecapVisibility(!showRecap));
    focusTableButton?.addEventListener('click', () => {
        const active = document.body.classList.toggle('schedule-focus');
        focusTableButton.textContent = active ? 'Keluar Mode Fokus' : 'Mode Fokus';
        focusTableButton.classList.toggle('is-active', active);
    });

    document.querySelectorAll('.logout-button').forEach(button => {
        const form = button.closest('form');
        if (!form) return;

        form.addEventListener('submit', () => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    });

    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const mobileBackdrop = document.getElementById('mobileNavBackdrop');
    const closeMobileMenu = document.getElementById('closeMobileMenu');
    const openMobileMenu = () => {
        mobileSidebar?.classList.remove('-translate-x-full');
        mobileSidebar?.setAttribute('aria-hidden', 'false');
        mobileBackdrop?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };
    const closeMobileNavigation = () => {
        mobileSidebar?.classList.add('-translate-x-full');
        mobileSidebar?.setAttribute('aria-hidden', 'true');
        mobileBackdrop?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };
    sidebarToggle?.addEventListener('click', () => {
        if (window.matchMedia('(min-width: 1024px)').matches) {
            const collapsed = !document.body.classList.contains('sidebar-collapsed');
            applyDesktopSidebarState(collapsed);
            localStorage.setItem('desktop-sidebar-collapsed', String(collapsed));
        } else {
            openMobileMenu();
        }
    });
    closeMobileMenu?.addEventListener('click', closeMobileNavigation);
    mobileBackdrop?.addEventListener('click', closeMobileNavigation);
    document.getElementById('bottomMenuButton')?.addEventListener('click', openMobileMenu);
    const mobileRekapModal = document.getElementById('mobileRekapModal');
    const closeMobileRekap = () => mobileRekapModal?.classList.add('hidden');
    document.getElementById('bottomRekapButton')?.addEventListener('click', () => {
        const list = document.getElementById('mobileRekapList');
        if (list) {
            list.innerHTML = [...document.querySelectorAll('.employee-schedule-row')].map(row => {
                const name = row.querySelector('.sticky-name')?.getAttribute('title') || row.querySelector('.sticky-name')?.innerText.trim() || '';
                const pj = row.dataset.pj === '1';
                const cells=[...row.querySelectorAll('.schedule-cell')];
                const counts={P:0,S:0,M:0,X:0,L:0,C:0,HK:0};
                let jam=0;
                cells.forEach(cell=>{
                    const code=cell.dataset.code||'';
                    if(Object.prototype.hasOwnProperty.call(counts,code)) counts[code]++;
                    if(['P','S','M'].includes(code)) counts.HK++;
                    if(code==='P') jam+=Number(scheduleMatrix?.dataset.hoursP||7);
                    if(code==='S') jam+=Number(scheduleMatrix?.dataset.hoursS||7);
                    if(code==='M') jam+=Number(scheduleMatrix?.dataset.hoursM||11);
                    if(code==='C') jam+=Number(scheduleMatrix?.dataset.hoursC||0);
                });
                const min=Number(scheduleMatrix?.dataset.targetMin||168), max=Number(scheduleMatrix?.dataset.targetMax||170);
                const jamClass=jam>=min&&jam<=max?'bg-emerald-50 text-emerald-700':jam>max?'bg-amber-50 text-amber-700':'bg-rose-50 text-rose-700';
                return `<article class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 p-3">
                    <div class="min-w-0 flex-1"><div class="${pj?'pj-name':'font-extrabold'} truncate">${name}</div><div class="mt-1 flex flex-wrap gap-1 text-[10px]"><span>P${counts.P}</span><span>S${counts.S}</span><span>M${counts.M}</span><span>X${counts.X}</span><span>L${counts.L}</span><span>C${counts.C}</span></div></div>
                    <div class="text-right"><b class="${jamClass} rounded-full px-2 py-1 text-xs">${jam} jam</b><div class="mt-1 text-[10px] text-[var(--color-text-muted)]">HK ${counts.HK}</div></div>
                </article>`;
            }).join('');
        }
        mobileRekapModal?.classList.remove('hidden');
    });
    document.getElementById('closeMobileRekap')?.addEventListener('click', closeMobileRekap);
    window.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobileSidebar && !mobileSidebar.classList.contains('-translate-x-full')) closeMobileNavigation();
    });

    const applyDesktopSidebarState = collapsed => {
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle?.setAttribute('aria-label', collapsed ? 'Buka sidebar' : 'Tutup sidebar');
        sidebarToggle?.setAttribute('title', collapsed ? 'Buka sidebar' : 'Tutup sidebar');
    };
    const desktopMedia = window.matchMedia('(min-width: 1024px)');
    const syncDesktopSidebarState = () => {
        if (!desktopMedia.matches) {
            document.body.classList.remove('sidebar-collapsed');
            return;
        }
        applyDesktopSidebarState(localStorage.getItem('desktop-sidebar-collapsed') === 'true');
    };
    syncDesktopSidebarState();
    desktopMedia.addEventListener?.('change', syncDesktopSidebarState);

    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('togglePassword');
    passwordToggle?.addEventListener('click', () => {
        if (!passwordInput) return;
        passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
        passwordToggle.setAttribute('aria-label', passwordInput.type === 'password' ? 'Tampilkan password' : 'Sembunyikan password');
    });

    const loginForm = passwordInput?.closest('form');
    loginForm?.addEventListener('submit', () => {
        const button = document.getElementById('loginButton');
        if (!button) return;
        button.disabled = true;
        button.innerHTML = '<span class="spinner"></span><span>Memproses...</span>';
    });

    const roomForm = document.getElementById('roomSettingsForm');
    roomForm?.addEventListener('submit', () => {
        const button = document.getElementById('saveRoomSettings');
        if (!button) return;
        button.disabled = true;
        button.innerHTML = '<span class="spinner"></span><span>Menyimpan...</span>';
    });
    recalculateScheduleRecap();
});

function openConfirm(title, message, callback) {
    const modal = document.getElementById('confirmModal');
    if (!modal) return callback();
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    const ok = document.getElementById('confirmOk');
    const cancel = document.getElementById('confirmCancel');
    const close = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        ok.onclick = null;
        cancel.onclick = null;
    };
    cancel.onclick = close;
    ok.onclick = () => {
        close();
        callback();
    };
}

document.querySelectorAll('.confirm-status-form').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        openConfirm('Nonaktifkan Pegawai', 'Pegawai ini akan dipindahkan ke daftar Non-Aktif dan tidak dipakai pada jadwal aktif.', () => form.submit());
    });
});

// Employee management
const employeeModal = document.getElementById('employeeModal');
const employeeForm = document.getElementById('employeeForm');
document.getElementById('openAddEmployee')?.addEventListener('click', () => {
    if (!employeeModal || !employeeForm) return;
    employeeForm.action = '/pegawai';
    document.getElementById('employeeMethod').value = 'POST';
    document.getElementById('employeeModalLabel').textContent = 'Tambah Pegawai';
    document.getElementById('employeeModalTitle').textContent = 'Pegawai Baru';
    document.getElementById('employeeName').value = '';
    document.getElementById('employeeOrder').value = '';
    document.getElementById('employeePj').checked = false;
    employeeModal.classList.remove('hidden');
    employeeModal.classList.add('flex');
});

document.querySelectorAll('.edit-employee').forEach(button => {
    button.addEventListener('click', () => {
        if (!employeeModal || !employeeForm) return;
        employeeForm.action = `/pegawai/${button.dataset.id}`;
        document.getElementById('employeeMethod').value = 'PUT';
        document.getElementById('employeeModalLabel').textContent = 'Edit Pegawai';
        document.getElementById('employeeModalTitle').textContent = button.dataset.name;
        document.getElementById('employeeName').value = button.dataset.name;
        document.getElementById('employeeOrder').value = button.dataset.order;
        document.getElementById('employeePj').checked = button.dataset.pj === '1';
        document.getElementById('employeeActive').value = button.dataset.active;
        employeeModal.classList.remove('hidden');
        employeeModal.classList.add('flex');
    });
});

document.querySelectorAll('.close-employee-modal').forEach(button => button.addEventListener('click', () => {
    employeeModal?.classList.add('hidden');
    employeeModal?.classList.remove('flex');
}));

document.querySelectorAll('.employee-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.employee-tab').forEach(item => item.classList.remove('is-active', 'bg-white', 'shadow-sm', 'text-[var(--color-brand-primary-dark)]'));
        tab.classList.add('is-active', 'bg-white', 'shadow-sm', 'text-[var(--color-brand-primary-dark)]');
        const active = tab.dataset.tab === 'active';
        document.getElementById('activePanel')?.classList.toggle('hidden', !active);
        document.getElementById('inactivePanel')?.classList.toggle('hidden', active);
        document.getElementById('mobileActiveEmployees')?.classList.toggle('hidden', !active);
        document.getElementById('mobileInactiveEmployees')?.classList.toggle('hidden', active);
    });
});

document.getElementById('employeeSearch')?.addEventListener('input', event => {
    const query = event.target.value.toLowerCase().trim();
    document.querySelectorAll('.employee-row').forEach(row => {
        row.style.display = row.dataset.name.includes(query) ? '' : 'none';
    });
});

document.querySelectorAll('.employee-pj-toggle').forEach(toggle => {
    toggle.addEventListener('change', () => toggle.closest('form')?.submit());
});

// Account modal
const accountModal = document.getElementById('accountModal');
document.getElementById('openAccountModal')?.addEventListener('click', () => {
    accountModal?.classList.remove('hidden');
    accountModal?.classList.add('flex');
});
document.querySelectorAll('.close-account-modal').forEach(button => button.addEventListener('click', () => {
    accountModal?.classList.add('hidden');
    accountModal?.classList.remove('flex');
}));

// Schedule modal and AJAX
const cellModal = document.getElementById('cellModal');
let activeCell = null;

function setShiftOption(value) {
    const shiftSelect = document.getElementById('shiftSelect');
    if (shiftSelect) shiftSelect.value = value || '';
    document.querySelectorAll('.shift-option').forEach(option => {
        const selected = (option.dataset.shift || '') === (value || '');
        option.classList.toggle('ring-2', selected);
        option.classList.toggle('ring-[var(--color-brand-primary)]', selected);
    });
}

function openMobileSheet(employeeId, dateText) {
    const button = document.querySelector(`.schedule-cell[data-employee="${employeeId}"][data-date="${dateText}"]`);
    if (!button || !cellModal) return;
    activeCell = button;
    setShiftOption(button.dataset.code);
    document.getElementById('lockSelect').checked = button.dataset.lock === '1';
    document.getElementById('noteSelect').value = button.dataset.note || '';
    const rowName = button.closest('.employee-schedule-row')?.querySelector('.sticky-name')?.getAttribute('title') || 'Pegawai';
    document.getElementById('cellModalTitle').textContent = rowName;
    const sheetDate = document.getElementById('sheetDateLabel');
    if (sheetDate) sheetDate.textContent = formatSelectedDate(dateText);
    const readOnly = userRole !== 'admin';
    document.querySelectorAll('.shift-option').forEach(option => option.disabled = readOnly);
    document.getElementById('lockSelect').disabled = readOnly;
    document.getElementById('noteSelect').disabled = readOnly;
    const saveButton = document.getElementById('saveCell');
    resetSaveButton();
    if (saveButton) saveButton.classList.toggle('hidden', readOnly);
    cellModal.classList.remove('hidden');
    cellModal.classList.add('flex');
    document.getElementById('cellBackdrop')?.classList.remove('hidden');
}

document.addEventListener('click', event => {
    const button = event.target.closest('.schedule-cell');
    if (!button) return;
        if (!cellModal) return;
        if (window.matchMedia('(max-width:767px)').matches) {
            openMobileSheet(button.dataset.employee, button.dataset.date);
            return;
        }
        if (userRole !== 'admin') return;
        activeCell = button;
        setShiftOption(button.dataset.code);
        document.getElementById('lockSelect').checked = button.dataset.lock === '1';
        document.getElementById('noteSelect').value = button.dataset.note || '';
        document.getElementById('cellModalTitle').textContent = `Tanggal ${button.dataset.date}`;
        resetSaveButton();
        cellModal.classList.remove('hidden');
        cellModal.classList.add('flex');
});

document.addEventListener('keydown', event => {
    const button = event.target.closest('.schedule-cell');
    if (!button) return;
        if (userRole !== 'admin') return;
        const map = { p:'P', s:'S', m:'M', x:'X', l:'L', c:'C', Delete:'' };
        const key = event.key === 'Delete' ? 'Delete' : event.key.toLowerCase();
        if (map[key] !== undefined) {
            event.preventDefault();
            activeCell = button;
            document.getElementById('shiftSelect').value = map[key];
            saveCell();
        }
});

document.querySelectorAll('.shift-option').forEach(option => {
    option.addEventListener('click', () => setShiftOption(option.dataset.shift));
});

function recalculateScheduleRecap() {
    const matrix = document.getElementById('scheduleMatrix');
    if (!matrix) return;
    const hoursP = Number(matrix.dataset.hoursP || 7);
    const hoursS = Number(matrix.dataset.hoursS || 7);
    const hoursM = Number(matrix.dataset.hoursM || 11);
    const hoursC = Number(matrix.dataset.hoursC || 0);
    const targetMin = Number(matrix.dataset.targetMin || 168);
    const targetMax = Number(matrix.dataset.targetMax || 170);
    let totalJam = 0;
    let pegawaiSesuai = 0;

    document.querySelectorAll('.employee-schedule-row').forEach(row => {
        const counts = { P:0, S:0, M:0, X:0, L:0, C:0, 'S/M':0, HK:0, Jam:0 };
        row.querySelectorAll('.schedule-cell').forEach(cell => {
            const code = cell.dataset.code || '';
            if (Object.prototype.hasOwnProperty.call(counts, code)) counts[code]++;
        });
        counts.HK = counts.P + counts.S + counts.M;
        counts.Jam = counts.P * hoursP + counts.S * hoursS + counts.M * hoursM + counts.C * hoursC;
        totalJam += counts.Jam;
        if (counts.Jam >= targetMin && counts.Jam <= targetMax) pegawaiSesuai++;

        row.querySelectorAll('[data-recap-key]').forEach(cell => {
            const key = cell.dataset.recapKey;
            cell.textContent = String(counts[key] ?? 0);
            cell.classList.remove('jam-ok','jam-under','jam-over','bg-emerald-50','bg-amber-50','bg-rose-50','text-emerald-700','text-amber-700','text-rose-700');
            if (key === 'Jam') {
                let statusClass = 'jam-under bg-amber-50 text-amber-700';
                if (counts.Jam >= targetMin && counts.Jam <= targetMax) statusClass = 'jam-ok bg-emerald-50 text-emerald-700';
                else if (counts.Jam > targetMax) statusClass = 'jam-over bg-rose-50 text-rose-700';
                statusClass.split(' ').forEach(className => cell.classList.add(className));
                cell.title = `${counts.P}P (${counts.P * hoursP}j) + ${counts.S}S (${counts.S * hoursS}j) + ${counts.M}M (${counts.M * hoursM}j) + ${counts.C}C (${counts.C * hoursC}j) = ${counts.Jam} jam (Target ${targetMin}–${targetMax} jam${counts['S/M'] ? `; Ada ${counts['S/M']} sel S/M yang belum ditentukan` : ''})`;
            }
        });
    });

    const employees = document.querySelectorAll('.employee-schedule-row').length;
    const average = employees ? (totalJam / employees).toFixed(1) : '0.0';
    const totals = { P:0, S:0, M:0, X:0, L:0, C:0, HK:0, Jam:totalJam };
    document.querySelectorAll('.employee-schedule-row').forEach(row => {
        ['P','S','M','X','L','C','HK','Jam'].forEach(key => {
            const cell = row.querySelector(`[data-recap-key="${key}"]`);
            if (key === 'HK' || key === 'Jam') {
                if (key === 'HK') totals.HK += Number(cell?.textContent || 0);
                return;
            }
            totals[key] += Number(cell?.textContent || 0);
        });
    });
    document.querySelectorAll('[data-footer-key]').forEach(cell => {
        const key = cell.dataset.footerKey;
        cell.textContent = String(totals[key] ?? 0);
        if (key === 'Jam') {
            cell.title = `Total jam ruangan ${totalJam} jam · Rata-rata ${average} jam/pegawai · ${pegawaiSesuai} pegawai sesuai target ${targetMin}–${targetMax} jam`;
        }
    });
}

async function saveCell() {
    if (!activeCell || isSaving) return;
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 25000);
    setSaveButtonSaving();
    try {
        const response = await fetch('/jadwal/cell', {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            signal: controller.signal,
            body: JSON.stringify({
                employee_id: activeCell.dataset.employee,
                work_date: activeCell.dataset.date,
                shift_code: document.getElementById('shiftSelect').value || null,
                is_locked: document.getElementById('lockSelect').checked,
                note: document.getElementById('noteSelect').value
            })
        });
        const contentType = response.headers.get('content-type') || '';
        let payload = null;
        if (contentType.includes('application/json')) {
            try {
                payload = await response.json();
            } catch {
                throw new Error('Respons JSON simpan tidak valid.');
            }
        }
        if (!response.ok) {
            let message = `Tidak dapat menyimpan sel (${response.status})`;
            if (payload) {
                const validationErrors = payload?.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : '';
                message = validationErrors || payload?.message || message;
            }
            if (response.status === 419) message = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            if (response.status === 504) message = 'Server melewati batas waktu 504. Coba lagi.';
            if (response.status === 500 && !payload?.message) message = 'Server mengalami kesalahan 500.';
            throw new Error(message);
        }
        if (!payload) throw new Error('Server mengembalikan respons non-JSON. Coba muat ulang halaman.');
        const nextCode = document.getElementById('shiftSelect').value || '';
        const locked = document.getElementById('lockSelect').checked;
        const note = document.getElementById('noteSelect').value;
        activeCell.dataset.code = nextCode;
        activeCell.dataset.lock = locked ? '1' : '0';
        activeCell.dataset.note = note;
        activeCell.textContent = nextCode;
        activeCell.className = `schedule-cell shift-chip relative ${nextCode ? (shiftClasses[nextCode] || 'shift-empty') : 'shift-empty'}`;
        if (locked) {
            const lock = document.createElement('span');
            lock.className = 'locked-dot absolute right-0.5 top-0.5 h-1.5 w-1.5 rounded-full bg-slate-700 ring-1 ring-white';
            lock.title = 'Terkunci';
            activeCell.appendChild(lock);
        }
        recalculateScheduleRecap();
        if (typeof window.renderMobileDaily === 'function') window.renderMobileDaily();
        if (typeof window.renderMobilePerson === 'function') window.renderMobilePerson();
        showToast('Sel berhasil disimpan', `${activeCell.dataset.date} diperbarui.`);
        closeCellSheet();
    } catch (error) {
        const message = error?.name === 'AbortError'
            ? 'Simpan melewati batas waktu 25 detik. Coba lagi.'
            : (error instanceof Error ? error.message : 'Terjadi kesalahan yang tidak dikenal');
        console.error('Gagal menyimpan sel:', error);
        showToast('Gagal menyimpan', message, 'error');
    } finally {
        window.clearTimeout(timeout);
        resetSaveButton();
    }
}

document.getElementById('saveCell')?.addEventListener('click', saveCell);
const closeCellSheet = () => {
    resetSaveButton();
    cellModal?.classList.add('hidden');
    cellModal?.classList.remove('flex');
    document.getElementById('cellBackdrop')?.classList.add('hidden');
};
[document.getElementById('closeCell'), document.getElementById('cancelCell'), document.getElementById('cellBackdrop')].forEach(button => button?.addEventListener('click', closeCellSheet));

function moveSheetDate(offset) {
    if (!activeCell) return;
    const date = new Date(`${activeCell.dataset.date}T12:00:00`);
    date.setDate(date.getDate()+offset);
    const nextDate = `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    openMobileSheet(activeCell.dataset.employee, nextDate);
}
document.getElementById('previousSheetDate')?.addEventListener('click', () => moveSheetDate(-1));
document.getElementById('nextSheetDate')?.addEventListener('click', () => moveSheetDate(1));

// Generate modal
const generateModal = document.getElementById('generateModal');
document.getElementById('openGenerateModal')?.addEventListener('click', () => {
    generateModal?.classList.remove('hidden');
    generateModal?.classList.add('flex');
});
[document.getElementById('closeGenerateModal'), document.getElementById('cancelGenerate')].forEach(button => button?.addEventListener('click', () => {
    generateModal?.classList.add('hidden');
    generateModal?.classList.remove('flex');
}));

document.getElementById('runGenerate')?.addEventListener('click', async () => {
    const mode = document.querySelector('input[name="generateMode"]:checked')?.value || 'fill';
    const startGenerate = async () => {
        const button = document.getElementById('runGenerate');
        button.disabled = true;
        button.innerHTML = '<span class="spinner"></span><span>Generating...</span>';
        const params = new URLSearchParams(location.search);
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 45000);
        try {
            const response = await fetch('/jadwal/generate', {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                signal:controller.signal,
                body:JSON.stringify({
                    year:Number(params.get('year') || 2027),
                    month:Number(params.get('month') || 1),
                    mode,
                    continue:document.getElementById('continuePattern')?.checked || false
                })
            });

            if (!window.__bulkInlineReady) {
            const bulkModal = document.getElementById('bulkModal');
            const clearModal = document.getElementById('clearModal');
            const bulkParams = new URLSearchParams(location.search);
            const bulkYear = Number(bulkParams.get('year') || new Date().getFullYear());
            const bulkMonth = Number(bulkParams.get('month') || (new Date().getMonth() + 1));
            const bulkRoomId = Number(document.getElementById('scheduleMatrix')?.dataset.roomId || 0);
            const bulkShiftOptions = ['P','S','M','X','L','C','S/M'];

            function resetBulkSubmit() {
                const button = document.getElementById('submitBulk');
                const spinner = document.getElementById('bulkSubmitSpinner');
                const label = document.getElementById('bulkSubmitLabel');
                if (button) button.disabled = false;
                spinner?.classList.add('hidden');
                if (label) label.textContent = 'Tambah / Isi Jadwal';
            }

            function resetClearSubmit() {
                const button = document.getElementById('submitClear');
                const spinner = document.getElementById('clearSubmitSpinner');
                const label = document.getElementById('clearSubmitLabel');
                if (button) button.disabled = document.getElementById('clearConfirm')?.value !== 'HAPUS';
                spinner?.classList.add('hidden');
                if (label) label.textContent = 'Kosongkan Sekarang';
            }

            function setBulkSubmitting() {
                const button = document.getElementById('submitBulk');
                const spinner = document.getElementById('bulkSubmitSpinner');
                const label = document.getElementById('bulkSubmitLabel');
                if (button) button.disabled = true;
                spinner?.classList.remove('hidden');
                if (label) label.textContent = 'Menyimpan...';
            }

            function setClearSubmitting() {
                const button = document.getElementById('submitClear');
                const spinner = document.getElementById('clearSubmitSpinner');
                const label = document.getElementById('clearSubmitLabel');
                if (button) button.disabled = true;
                spinner?.classList.remove('hidden');
                if (label) label.textContent = 'Mengosongkan...';
            }

            function closeBulkModal() {
                resetBulkSubmit();
                bulkModal?.classList.add('hidden');
                bulkModal?.classList.remove('flex');
            }

            function closeClearModal() {
                resetClearSubmit();
                clearModal?.classList.add('hidden');
                clearModal?.classList.remove('flex');
            }

            function switchBulkTab(tab) {
                document.querySelectorAll('.bulk-tab').forEach(button => button.classList.toggle('is-active', button.dataset.bulkTab === tab));
                document.getElementById('bulkPersonPanel')?.classList.toggle('hidden', tab !== 'person');
                document.getElementById('bulkWeekPanel')?.classList.toggle('hidden', tab !== 'week');
            }

            function setBulkPersonMode(mode) {
                document.getElementById('bulkPersonUniform')?.classList.toggle('hidden', mode !== 'uniform');
                document.getElementById('bulkPersonPattern')?.classList.toggle('hidden', mode !== 'pattern');
                document.getElementById('bulkPersonDates')?.classList.toggle('hidden', mode !== 'per_date');
            }

            function setBulkWeekMode(mode) {
                document.getElementById('bulkWeekUniform')?.classList.toggle('hidden', mode !== 'uniform');
                document.getElementById('bulkWeekDays')?.classList.toggle('hidden', mode !== 'per_day');
            }

            function padDate(number) {
                return String(number).padStart(2,'0');
            }

            function monthDate(day) {
                return `${bulkYear}-${padDate(bulkMonth)}-${padDate(day)}`;
            }

            function setWeekRange(week) {
                const last = new Date(bulkYear, bulkMonth, 0).getDate();
                const start = week === 5 ? 29 : ((week - 1) * 7) + 1;
                const end = week === 5 ? last : Math.min(week * 7, last);
                document.getElementById('bulkWeekStart').value = monthDate(start);
                document.getElementById('bulkWeekEnd').value = monthDate(end);
            }

            function addDateRow(date = '', selectedCode = '') {
                const row = document.createElement('div');
                row.className = 'bulk-date-row grid grid-cols-[1fr_1fr_auto] gap-2';
                const dateInput = document.createElement('input');
                dateInput.type = 'date';
                dateInput.className = 'form-control';
                dateInput.value = date;
                const shiftSelect = document.createElement('select');
                shiftSelect.className = 'form-control bulk-date-shift';
                shiftSelect.innerHTML = '<option value="">Kosongkan/Hapus</option>' + bulkShiftOptions.map(code => `<option value="${code}" ${code === selectedCode ? 'selected' : ''}>${code}</option>`).join('');
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-outline h-10 px-3';
                remove.textContent = '×';
                remove.addEventListener('click', () => row.remove());
                row.append(dateInput, shiftSelect, remove);
                document.getElementById('bulkPersonDateRows')?.appendChild(row);
            }

            function parseJsonResponse(response) {
                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    if (response.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                    if (response.status === 504) throw new Error('Server melewati batas waktu 504. Coba lagi.');
                    if (response.status === 500) throw new Error('Server mengalami kesalahan 500.');
                    throw new Error(`Server mengembalikan respons non-JSON (${response.status}).`);
                }
                return response.json();
            }

            async function fetchBulk(url, payload, controller) {
                const response = await fetch(url, {
                    method:'POST',
                    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
                    signal:controller.signal,
                    body:JSON.stringify(payload)
                });
                const json = await parseJsonResponse(response);
                if (!response.ok) {
                    const validationErrors = json?.errors ? Object.values(json.errors).flat().join(' ') : '';
                    throw new Error(validationErrors || json?.message || `Permintaan gagal (${response.status}).`);
                }
                return json;
            }

            document.getElementById('openBulkModal')?.addEventListener('click', () => {
                resetBulkSubmit();
                bulkModal?.classList.remove('hidden');
                bulkModal?.classList.add('flex');
                switchBulkTab('person');
                setBulkPersonMode('uniform');
                setBulkWeekMode('uniform');
                document.getElementById('bulkPersonStart').value = monthDate(1);
                document.getElementById('bulkPersonEnd').value = monthDate(new Date(bulkYear, bulkMonth, 0).getDate());
                const dateRows = document.getElementById('bulkPersonDateRows');
                if (dateRows) dateRows.innerHTML = '';
                addDateRow(monthDate(1));
                setWeekRange(1);
            });
            document.getElementById('closeBulkModal')?.addEventListener('click', closeBulkModal);
            document.getElementById('cancelBulkModal')?.addEventListener('click', closeBulkModal);
            document.getElementById('openClearModal')?.addEventListener('click', () => {
                resetClearSubmit();
                clearModal?.classList.remove('hidden');
                clearModal?.classList.add('flex');
                document.getElementById('clearConfirm').value = '';
                document.getElementById('clearSkipLocked').checked = true;
            });
            document.getElementById('closeClearModal')?.addEventListener('click', closeClearModal);
            document.getElementById('cancelClearModal')?.addEventListener('click', closeClearModal);
            document.querySelectorAll('.bulk-tab').forEach(button => button.addEventListener('click', () => switchBulkTab(button.dataset.bulkTab)));
            document.getElementById('bulkPersonMode')?.addEventListener('change', event => setBulkPersonMode(event.target.value));
            document.getElementById('bulkWeekMode')?.addEventListener('change', event => setBulkWeekMode(event.target.value));
            document.getElementById('bulkPersonMonth')?.addEventListener('click', () => {
                document.getElementById('bulkPersonStart').value = monthDate(1);
                document.getElementById('bulkPersonEnd').value = monthDate(new Date(bulkYear, bulkMonth, 0).getDate());
            });
            document.getElementById('bulkPersonWeek')?.addEventListener('click', () => {
                const now = new Date();
                const day = now.getFullYear() === bulkYear && now.getMonth() + 1 === bulkMonth ? now.getDate() : 1;
                const week = Math.ceil(day / 7);
                const start = ((week - 1) * 7) + 1;
                const end = Math.min(week * 7, new Date(bulkYear, bulkMonth, 0).getDate());
                document.getElementById('bulkPersonStart').value = monthDate(start);
                document.getElementById('bulkPersonEnd').value = monthDate(end);
            });
            document.getElementById('bulkPersonAddDate')?.addEventListener('click', () => addDateRow());
            document.getElementById('bulkWeekNumber')?.addEventListener('change', event => {
                if (event.target.value) setWeekRange(Number(event.target.value));
            });
            document.getElementById('bulkWeekStart')?.addEventListener('change', () => document.getElementById('bulkWeekNumber').value = '');
            document.getElementById('bulkWeekEnd')?.addEventListener('change', () => document.getElementById('bulkWeekNumber').value = '');
            document.getElementById('bulkWeekSearch')?.addEventListener('input', event => {
                const query = event.target.value.toLowerCase().trim();
                document.querySelectorAll('.bulk-week-person').forEach(label => label.classList.toggle('hidden', !label.dataset.name.includes(query)));
            });
            document.getElementById('bulkWeekAll')?.addEventListener('change', event => {
                document.querySelectorAll('.bulk-week-id').forEach(input => input.checked = event.target.checked);
            });
            document.getElementById('clearConfirm')?.addEventListener('input', event => {
                document.getElementById('submitClear').disabled = event.target.value !== 'HAPUS';
            });

            document.getElementById('submitClear')?.addEventListener('click', async () => {
                if (document.getElementById('clearConfirm')?.value !== 'HAPUS') return;
                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 30000);
                setClearSubmitting();
                try {
                    const json = await fetchBulk('/jadwal/clear', {
                        room_id:bulkRoomId,
                        year:bulkYear,
                        month:bulkMonth,
                        skip_locked:document.getElementById('clearSkipLocked').checked
                    }, controller);
                    showToast('Jadwal dikosongkan', json.message);
                    window.setTimeout(() => window.location.reload(), 500);
                } catch(error) {
                    const message = error?.name === 'AbortError' ? 'Kosongkan melewati batas waktu 30 detik.' : (error instanceof Error ? error.message : 'Terjadi kesalahan.');
                    showToast('Gagal mengosongkan', message, 'error');
                } finally {
                    window.clearTimeout(timeout);
                    resetClearSubmit();
                }
            });

            document.getElementById('submitBulk')?.addEventListener('click', async () => {
                const tab = document.querySelector('.bulk-tab.is-active')?.dataset.bulkTab || 'person';
                const controller = new AbortController();
                const timeout = window.setTimeout(() => controller.abort(), 30000);
                setBulkSubmitting();
                try {
                    let payload = {
                        room_id:bulkRoomId,
                        mode:tab,
                        year:bulkYear,
                        month:bulkMonth,
                        skip_locked:document.getElementById('bulkSkipLocked').checked,
                        overwrite_existing:document.getElementById('bulkOverwrite').checked
                    };
                    if (tab === 'person') {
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
                    const json = await fetchBulk('/jadwal/bulk', payload, controller);
                    showToast('Jadwal ditambahkan', json.message);
                    window.setTimeout(() => window.location.reload(), 500);
                } catch(error) {
                    const message = error?.name === 'AbortError' ? 'Tambah/isi melewati batas waktu 30 detik.' : (error instanceof Error ? error.message : 'Terjadi kesalahan.');
                    showToast('Gagal menambahkan jadwal', message, 'error');
                } finally {
                    window.clearTimeout(timeout);
                    resetBulkSubmit();
                }
            });
            }
            const contentType = response.headers.get('content-type') || '';
            let payload = null;
            if (contentType.includes('application/json')) {
                payload = await response.json();
            }
            if (!response.ok) {
                const validationErrors = payload?.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : '';
                const message = validationErrors || payload?.message;
                if (response.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
                if (response.status === 504) throw new Error('Server melewati batas waktu 504. Coba lagi atau kurangi periode generate.');
                if (response.status === 500) throw new Error(message || 'Server mengalami kesalahan 500.');
                throw new Error(message || `Generator tidak dapat dijalankan (${response.status}).`);
            }
            if (!payload) throw new Error('Server mengembalikan respons non-JSON. Coba muat ulang halaman.');
            showToast('Generate selesai', 'Jadwal diperbarui. Audit konflik sedang dihitung.');
            window.setTimeout(() => window.location.reload(), 500);
        } catch (error) {
            const message = error?.name === 'AbortError'
                ? 'Generate melewati batas waktu 45 detik. Coba lagi.'
                : (error instanceof Error ? error.message : 'Terjadi kesalahan yang tidak dikenal');
            showToast('Generate gagal', message, 'error');
        } finally {
            window.clearTimeout(timeout);
            button.disabled = false;
            button.textContent = 'Mulai Generate';
        }
    };
    if (mode === 'regenerate') {
        openConfirm('Generate Ulang Jadwal', 'Sel yang tidak terkunci akan disusun ulang. Sel terkunci dan permintaan manual tidak akan diubah.', startGenerate);
    } else {
        startGenerate();
    }
});

// Audit drawer
const auditDrawer = document.getElementById('auditDrawer');
const auditBackdrop = document.getElementById('auditBackdrop');
function openAudit() {
    auditDrawer?.classList.remove('hidden');
    auditBackdrop?.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    window.setTimeout(() => document.getElementById('closeAuditPanel')?.focus(), 0);
}
function closeAudit() {
    auditDrawer?.classList.add('hidden');
    auditBackdrop?.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}
document.getElementById('openAuditPanel')?.addEventListener('click', openAudit);
document.addEventListener('click', event => {
    if (event.target.closest('#openAuditKpi')) openAudit();
});
document.getElementById('closeAuditPanel')?.addEventListener('click', closeAudit);
auditBackdrop?.addEventListener('click', closeAudit);
window.addEventListener('keydown', event => {
    if (event.key === 'Escape' && auditDrawer && !auditDrawer.classList.contains('hidden')) {
        closeAudit();
    }
});

document.querySelectorAll('.audit-highlight').forEach(button => {
    button.addEventListener('click', () => {
        closeAudit();
        const date = button.dataset.date;
        if (mobileMedia.matches) {
            switchMobileScheduleMode('daily');
            if (mobileDatePicker) {
                mobileDatePicker.value = date;
                renderMobileDaily();
            }
        }
        const day = date?.slice(-2);
        const target = document.querySelector(`[data-date="${date}"]`) || document.querySelector(`[data-date$="-${day}"]`);
        if (target) {
            target.scrollIntoView({behavior:'smooth', block:'center', inline:'center'});
            target.classList.add('pulse-conflict');
            window.setTimeout(() => target.classList.remove('pulse-conflict'), 3800);
        }
    });
});

// Client-side schedule filters
document.querySelectorAll('.schedule-filter').forEach(filterButton => {
    filterButton.addEventListener('click', () => {
        document.querySelectorAll('.schedule-filter').forEach(button => button.classList.remove('is-active'));
        filterButton.classList.add('is-active');
        const filter = filterButton.dataset.filter;
        document.querySelectorAll('.employee-schedule-row').forEach(row => {
            row.style.opacity = '';
            if (filter === 'pj') row.style.display = row.dataset.pj === '1' ? '' : 'none';
            else row.style.display = '';
        });
        document.querySelectorAll('.schedule-cell').forEach(cell => {
            cell.style.opacity = '';
            if (filter === 'locked') cell.style.opacity = cell.dataset.lock === '1' ? '1' : '0.25';
            if (filter === 'problem') cell.style.opacity = cell.dataset.problem === '1' ? '1' : '0.45';
        });
    });
});
