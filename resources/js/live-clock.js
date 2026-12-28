const TIMEZONE = 'Asia/Jakarta';
const clockIntervalMs = 1000;
const clockIntervals = new WeakMap();

function formatClockParts(serverOffsetMs) {
    const current = new Date(Date.now() + serverOffsetMs);

    const dateFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: TIMEZONE,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

    const timeFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: TIMEZONE,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });

    const date = dateFormatter.format(current);
    const time = timeFormatter.format(current).replace(/\./g, ':');

    return { date, time: `${time} WIB` };
}

function updateLiveClock(container) {
    const serverOffsetMs = Number(container.dataset.serverOffsetMs || 0);
    const formatted = formatClockParts(serverOffsetMs);

    const dateElement = container.querySelector('[data-live-date]');
    const timeElement = container.querySelector('[data-live-time]');
    const mobileTimeElement = container.querySelector('[data-live-time-mobile]');

    if (dateElement) dateElement.textContent = formatted.date;
    if (timeElement) timeElement.textContent = formatted.time;
    if (mobileTimeElement) mobileTimeElement.textContent = formatted.time;
}

function initializeLiveClock(container) {
    const serverTimestamp = Number(container.dataset.serverTs || 0);
    container.dataset.serverOffsetMs = String(serverTimestamp > 0 ? serverTimestamp - Date.now() : 0);
    updateLiveClock(container);

    const existingInterval = clockIntervals.get(container);
    if (existingInterval) clearInterval(existingInterval);

    const interval = window.setInterval(() => updateLiveClock(container), clockIntervalMs);
    clockIntervals.set(container, interval);
}

export function initializeLiveClocks() {
    document.querySelectorAll('[data-live-clock]').forEach(initializeLiveClock);

    window.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            document.querySelectorAll('[data-live-clock]').forEach(updateLiveClock);
        }
    });

    window.addEventListener('focus', () => {
        document.querySelectorAll('[data-live-clock]').forEach(updateLiveClock);
    });
}
