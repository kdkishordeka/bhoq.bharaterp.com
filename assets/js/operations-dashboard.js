(() => {
    const dashboard = document.querySelector('[data-operations-dashboard]');
    const configElement = document.getElementById('operations-dashboard-config');
    if (!dashboard || !configElement) {
        return;
    }

    const { date, headers } = JSON.parse(configElement.textContent);
    const refreshButton = dashboard.querySelector('[data-operations-refresh]');
    const refreshLabel = refreshButton.querySelector('[data-refresh-label]');
    const countFormatter = new Intl.NumberFormat('en-IN');
    const timeFormatter = new Intl.DateTimeFormat('en-IN', { hour: 'numeric', minute: '2-digit' });
    const occupiedStatuses = ['CheckedIn', 'Occupied'];
    const reservedStatuses = ['Booked', 'Reserved'];
    const activeStayStatuses = [...occupiedStatuses, ...reservedStatuses];

    async function getSnapshot(url, method = 'GET') {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(url, {
                method,
                headers: { ...headers, 'request-on': String(Date.now()) },
                cache: 'no-store',
                signal: controller.signal,
            });
            if (!response.ok) {
                throw new Error('Request failed');
            }
            const result = await response.json();
            if (Number(result.SUCCESS) !== 1) {
                throw new Error('Summary unavailable');
            }
            return result;
        } finally {
            clearTimeout(timeout);
        }
    }

    async function rmsMetrics() {
        const { SUMMARY } = await getSnapshot('/api/rms_order/day_closing_report?summary_only=1');
        return {
            'open-tables': SUMMARY.OPEN_TABLE_COUNT,
            'open-kots': SUMMARY.OPEN_KOT_COUNT,
        };
    }

    function roomStatus(room) {
        const masterStatus = (room.STATUS || '').trim() || 'Available';
        const bookingStatus = (room.CURRENT_BOOKING_STATUS || '').trim();
        const hasBooking = Number(room.CURRENT_BOOKING_ID) > 0 || Number(room.CURRENT_BOOKING_ROOM_ID) > 0;
        if (!hasBooking || !activeStayStatuses.includes(bookingStatus)) {
            return masterStatus;
        }

        const checkIn = (room.CURRENT_CHECK_IN_DATE || room.BOOKING_CHECK_IN_DATE || room.CHECK_IN_DATE || '').slice(0, 10);
        const checkOut = (room.CURRENT_CHECK_OUT_DATE || room.BOOKING_CHECK_OUT_DATE || room.CHECK_OUT_DATE || '').slice(0, 10);
        if (checkIn && checkOut && (date < checkIn || date >= checkOut)) {
            return activeStayStatuses.includes(masterStatus) ? 'Available' : masterStatus;
        }
        return bookingStatus;
    }

    async function hotelMetrics() {
        const { RS: rooms } = await getSnapshot('/api/rooms/lists', 'POST');
        if (!Array.isArray(rooms)) {
            throw new Error('Invalid room summary');
        }
        const counts = { available: 0, occupied: 0, reserved: 0, housekeeping: 0 };
        for (const room of rooms) {
            const status = roomStatus(room);
            if (status === 'Available') counts.available++;
            if (occupiedStatuses.includes(status)) counts.occupied++;
            if (reservedStatuses.includes(status)) counts.reserved++;
            if (status === 'Dirty' || status === 'CheckedOut') counts.housekeeping++;
        }
        return counts;
    }

    const loaders = { rms: rmsMetrics, hotel: hotelMetrics };
    const panels = [...dashboard.querySelectorAll('[data-operations-panel]')]
        .filter((panel) => panel.querySelector('[data-metric]'));

    async function loadPanel(panel) {
        const status = panel.querySelector('.operations-status');
        status.textContent = 'Loading summary…';
        panel.dataset.state = 'loading';
        panel.setAttribute('aria-busy', 'true');
        try {
            const metrics = await loaders[panel.dataset.operationsPanel]();
            const values = [...panel.querySelectorAll('[data-metric]')].map((element) => {
                const rawValue = metrics[element.dataset.metric];
                const value = Number(rawValue);
                if (rawValue == null || rawValue === '' || !Number.isSafeInteger(value) || value < 0) {
                    throw new Error('Invalid summary');
                }
                return [element, value];
            });
            for (const [element, value] of values) {
                element.textContent = countFormatter.format(value);
            }
            const roomMix = panel.querySelector('[data-room-mix]');
            if (roomMix) {
                for (const segment of roomMix.querySelectorAll('[data-room-state]')) {
                    segment.style.setProperty('--operations-room-count', Number(metrics[segment.dataset.roomState]));
                }
                roomMix.hidden = values.every(([, value]) => value === 0);
            }
            panel.dataset.loaded = 'true';
            panel.dataset.state = 'ready';
            status.textContent = `Updated at ${timeFormatter.format(new Date())}`;
        } catch {
            panel.dataset.state = 'error';
            status.textContent = panel.dataset.loaded
                ? 'Could not refresh. Showing the last loaded figures.'
                : 'Summary unavailable. Select Refresh to retry.';
        } finally {
            panel.removeAttribute('aria-busy');
        }
    }

    async function refresh() {
        refreshButton.disabled = true;
        if (refreshLabel) refreshLabel.textContent = 'Refreshing…';
        try {
            await Promise.all(panels.map(loadPanel));
        } finally {
            refreshButton.disabled = false;
            if (refreshLabel) refreshLabel.textContent = 'Refresh';
        }
    }

    refreshButton.hidden = false;
    refreshButton.addEventListener('click', refresh);
    refresh();
})();
