<?php
$hotel_permissions = [
    "advance" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_ADVANCE_BOOKINGS)
    ],
    "direct" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_DIRECT_BOOKINGS),
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_DIRECT_BOOKINGS)
    ],
    "folio" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_FOLIO)
    ],
    "invoice" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_INVOICE)
    ]
];
require view_path . "/global/head.php";
?>
<style>
    :root {
        --day-width: 48px;
        --room-width: 210px;
    }

    .monthly-page {
        min-height: 100vh;
        background: #f8fafc;
    }

    .planner-header {
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
        padding: 18px 24px 14px;
    }

    .planner-title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }

    .planner-subtitle {
        color: #64748b;
        font-size: 12px;
        margin: 3px 0 0;
    }

    .planner-toolbar {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 14px;
    }

    .planner-toolbar .form-control,
    .planner-toolbar .form-select,
    .planner-toolbar .btn,
    .planner-toolbar .input-group-text {
        border-color: #dbe3ef;
        height: 34px;
    }

    .planner-summary {
        display: flex;
        gap: 18px;
        flex-wrap: wrap;
        padding-top: 12px;
        color: #475569;
        font-size: 12px;
    }

    .planner-summary span {
        display: inline-flex;
        gap: 6px;
    }

    .planner-summary label {
        color: #64748b;
        font-weight: 700;
        margin: 0;
        text-transform: uppercase;
        font-size: 10px;
    }

    .planner-summary strong {
        color: #0f172a;
        font-weight: 800;
    }

    .planner-legend {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        padding: 10px 24px 0;
        font-size: 12px;
        color: #475569;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .legend-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        border: 1px solid transparent;
    }

    .dot-booked { background: #dcfce7; border-color: #86efac; }
    .dot-inhouse { background: #dbeafe; border-color: #93c5fd; }
    .dot-reserved { background: #fef3c7; border-color: #fcd34d; }
    .dot-due { background: #ef4444; }

    .planner-wrap {
    }

    .timeline-container {
        position: relative;
        overflow: auto;
        height: calc(100vh - 235px);
        min-height: 410px;
        margin-top: 12px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }

    .timeline-header,
    .timeline-row {
        display: flex;
        min-width: max-content;
    }

    .timeline-header {
        position: sticky;
        top: 0;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .timeline-room-col,
    .room-header {
        position: sticky;
        left: 0;
        width: var(--room-width);
        min-width: var(--room-width);
        background: #fff;
        border-right: 1px solid #e2e8f0;
    }

    .timeline-room-col {
        background: #f8fafc;
        padding: 12px 14px;
        font-weight: 800;
        color: #334155;
    }

    .timeline-days,
    .room-cells {
        display: flex;
        position: relative;
    }

    .day-cell,
    .grid-cell {
        width: var(--day-width);
        min-width: var(--day-width);
        border-right: 1px solid #f1f5f9;
    }

    .day-cell {
        height: 50px;
        padding-top: 8px;
        text-align: center;
        font-size: 12px;
        color: #64748b;
    }

    .day-cell small {
        display: block;
        font-size: 10px;
        opacity: 0.75;
    }

    .day-cell.weekend,
    .grid-cell.weekend {
        background: #f8fafc;
    }

    .day-cell.today {
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 800;
    }

    .timeline-row {
        min-height: 58px;
        border-bottom: 1px solid #f1f5f9;
    }

    .timeline-row:hover .room-header,
    .timeline-row:hover .grid-cell {
        background: #fbfdff;
    }

    .room-header {
        padding: 10px 14px;
    }

    .room-no {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }

    .room-meta {
        color: #64748b;
        font-size: 11px;
        margin-top: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .grid-cell {
        min-height: 58px;
    }

    .booking-bar {
        position: absolute;
        top: 15px;
        height: 28px;
        display: flex;
        align-items: center;
        padding: 0 9px;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        font-size: 12px;
        font-weight: 800;
        color: #334155;
        background: #f8fafc;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
        cursor: pointer;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    .booking-bar:hover {
        border-color: #64748b;
    }

    .status-Booked,
    .status-Confirmed {
        background: #dcfce7;
        border-color: #86efac;
        color: #166534;
    }

    .status-CheckedIn,
    .status-Occupied {
        background: #dbeafe;
        border-color: #93c5fd;
        color: #1d4ed8;
    }

    .status-Reserved {
        background: #fef3c7;
        border-color: #fcd34d;
        color: #92400e;
    }

    .booking-bar.has-due {
        box-shadow: inset 4px 0 0 #ef4444, 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    .current-day-marker {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #ef4444;
        pointer-events: none;
    }

    .timeline-empty-state {
        padding: 80px 16px;
        text-align: center;
        color: #64748b;
    }

    .stay-sidebar .content {
        padding: 20px;
    }

    .stay-head {
        padding-bottom: 14px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 12px;
    }

    .stay-title {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }

    .stay-code {
        color: #64748b;
        font-size: 12px;
        margin-top: 3px;
    }

    .detail-section {
        padding: 14px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .detail-section h6 {
        color: #334155;
        font-weight: 800;
        margin-bottom: 12px;
    }

    .detail-label {
        display: block;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 3px;
    }

    .detail-value {
        color: #0f172a;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    @media (max-width: 991px) {
        :root {
            --day-width: 44px;
            --room-width: 170px;
        }

        .planner-header,
        .planner-wrap {
            padding-left: 14px;
            padding-right: 14px;
        }

        .timeline-container {
            height: calc(100vh - 285px);
        }

        #booked_details {
            width: 96% !important;
        }
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="planner-header">
            <h3 class="planner-title">Room Occupancy Map</h3>
            <p class="planner-subtitle">Monthly room plan with reservations and in-house stays.</p>

            <div class="planner-toolbar">
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary" onclick="changeMonth(-1)" title="Previous month"><i class="ti ti-chevron-left"></i></button>
                    <button class="btn btn-outline-secondary px-3" onclick="setToCurrentMonth()">Today</button>
                    <button class="btn btn-outline-secondary" onclick="changeMonth(1)" title="Next month"><i class="ti ti-chevron-right"></i></button>
                </div>
                <div class="input-group input-group-sm" style="width: 165px;">
                    <span class="input-group-text bg-white border-end-0"><i class="ti ti-calendar"></i></span>
                    <select id="monthSelect" class="form-select border-start-0 ps-0"></select>
                </div>
                <select id="yearSelect" class="form-select form-select-sm" style="width: 92px;"></select>
                <select id="statusFilter" class="form-select form-select-sm" style="width: 125px;">
                    <option value="">All Status</option>
                    <option value="Reserved">Reserved</option>
                    <option value="Booked">Booked</option>
                    <option value="CheckedIn">In-House</option>
                    <option value="Occupied">Occupied</option>
                </select>
                <select id="roomTypeFilter" class="form-select form-select-sm" style="width: 125px;">
                    <option value="">All Types</option>
                </select>
                <select id="floorFilter" class="form-select form-select-sm" style="width: 110px;">
                    <option value="">All Floors</option>
                </select>
                <div class="input-group input-group-sm" style="width: 190px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-search"></i></span>
                    <input type="text" id="roomSearchNav" class="form-control border-start-0 ps-0" placeholder="Search room">
                </div>
                <button class="btn btn-light btn-sm px-3" onclick="clearDashboardFilters()">
                    <i class="ti ti-filter-x me-1"></i> Clear
                </button>
                <button class="btn btn-primary btn-sm px-3 ms-auto" onclick="loadDashboard()">
                    <i class="ti ti-refresh me-1"></i> Sync
                </button>
            </div>

            <div class="planner-summary">
                <span><label>Rooms</label><strong id="stat_total_rooms">0</strong></span>
                <span><label>Occupied</label><strong id="stat_occupied_rooms">0</strong></span>
                <span><label>Occupancy</label><strong id="stat_occupancy">0%</strong></span>
                <span><label>Arrivals</label><strong id="stat_arrivals">0</strong></span>
                <span><label>Checkouts</label><strong id="stat_checkouts">0</strong></span>
                <span><label>Pending</label><strong id="stat_pending">&#8377;0.00</strong></span>
            </div>
        </div>

        <div class="planner-legend">
            <span class="legend-item"><span class="legend-dot dot-booked"></span>Confirmed</span>
            <span class="legend-item"><span class="legend-dot dot-inhouse"></span>In-House</span>
            <span class="legend-item"><span class="legend-dot dot-reserved"></span>Reserved</span>
            <span class="legend-item"><span class="legend-dot dot-due"></span>Due</span>
            <span class="ms-auto text-muted">Drag horizontally &bull; Click stay for details</span>
        </div>

        <div class="planner-wrap">
            <div id="dashboard-loader" class="text-center p-5">
                <div class="spinner-grow text-primary" role="status"></div>
                <p class="mt-2 text-muted">Building timeline...</p>
            </div>

            <div id="timeline-view" class="timeline-container d-none">
                <div class="timeline-header">
                    <div class="timeline-room-col">Room</div>
                    <div class="timeline-days" id="header-days"></div>
                </div>
                <div id="timeline-body"></div>
            </div>
        </div>
    </div>
    
        <?php require view_path . "/global/company_footer.php"; ?>

</div>

<div class="offcanvas offcanvas-end stay-sidebar" tabindex="-1" id="booked_details" style="width: 520px;">
    <div class="offcanvas-body p-0">
        <div class="content">
            <div class="d-flex align-items-center justify-content-between">
                <h4 class="mb-0">Stay Details</h4>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></button>
            </div>

            <div class="stay-head">
                <h3 class="stay-title" id="b_guest_name">Guest</h3>
                <div class="stay-code">
                    <span id="b_code_display">Booking Details</span>
                    <span class="mx-1">&bull;</span>
                    <span id="b_room_no_info">Room -</span>
                    <span class="mx-1">&bull;</span>
                    <span class="badge bg-light text-dark" id="b_main_status">Active</span>
                </div>
            </div>

            <div class="detail-section">
                <h6>Guest</h6>
                <div class="row g-3">
                    <div class="col-md-6">
                        <span class="detail-label">Contact</span>
                        <span class="detail-value" id="b_guest_phone">-</span>
                    </div>
                    <div class="col-md-6">
                        <span class="detail-label">Email</span>
                        <span class="detail-value" id="b_guest_email">-</span>
                    </div>
                </div>
            </div>

            <div class="detail-section">
                <h6>Stay</h6>
                <div class="row g-3">
                    <div class="col-4">
                        <span class="detail-label">Check-In</span>
                        <span class="detail-value" id="b_checkin_date">-</span>
                    </div>
                    <div class="col-4">
                        <span class="detail-label">Check-Out</span>
                        <span class="detail-value" id="b_checkout_date">-</span>
                    </div>
                    <div class="col-4">
                        <span class="detail-label">Duration</span>
                        <span class="detail-value" id="b_stay_duration">0 Nights</span>
                    </div>
                </div>
            </div>

            <div class="detail-section">
                <div class="d-flex align-items-center justify-content-between">
                    <h6 class="mb-0">Billing</h6>
                    <span class="badge bg-soft-secondary text-secondary" id="b_payment_status">-</span>
                </div>
                <div class="row g-3">
                    <div class="col-4">
                        <span class="detail-label">Total</span>
                        <span class="detail-value" id="b_grand_total">&#8377;0.00</span>
                    </div>
                    <div class="col-4">
                        <span class="detail-label">Paid</span>
                        <span class="detail-value text-success" id="b_advance_val">&#8377;0.00</span>
                    </div>
                    <div class="col-4">
                        <span class="detail-label">Due</span>
                        <span class="detail-value text-danger" id="b_due_val">&#8377;0.00</span>
                    </div>
                </div>
            </div>

            <div class="detail-section">
                <h6>Notes</h6>
                <p class="mb-0 text-dark" id="b_notes_display">No notes provided.</p>
            </div>

            <div class="pt-3 d-flex flex-wrap gap-2">
                <?php if ($hotel_permissions["advance"]["read"] || $hotel_permissions["direct"]["read"]): ?>
                <a href="#" id="b_full_view_link" class="btn btn-primary btn-sm"><i class="ti ti-external-link me-1"></i>Open Booking</a>
                <?php endif; ?>
                <?php if ($hotel_permissions["folio"]["read"]): ?>
                <a href="#" id="b_folio_link" class="btn btn-outline-primary btn-sm"><i class="ti ti-file-dollar me-1"></i>Folio</a>
                <?php endif; ?>
                <?php if ($hotel_permissions["invoice"]["read"]): ?>
                <a href="#" id="b_invoice_link" class="btn btn-outline-dark btn-sm"><i class="ti ti-printer me-1"></i>Invoice</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>


<script>
    const HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
    const hotelCan = (area, action) => !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
    const getCellWidth = () => parseInt(getComputedStyle(document.documentElement).getPropertyValue('--day-width')) || 48;
    let currentData = null;

    $(document).ready(() => {
        setupDateSelectors();
        loadDashboard();

        $(window).on('resize', debounce(renderCurrentTimeline, 200));
        $('#roomSearchNav, #statusFilter, #roomTypeFilter, #floorFilter').on('keyup change', debounce(renderCurrentTimeline, 250));
    });

    function debounce(func, delay) {
        let timeout;
        return function () {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, arguments), delay);
        };
    }

    function setupDateSelectors() {
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        const today = new Date();

        monthNames.forEach((month, index) => {
            $('#monthSelect').append(new Option(month, index + 1, index === today.getMonth(), index === today.getMonth()));
        });

        for (let year = today.getFullYear() - 1; year <= today.getFullYear() + 2; year++) {
            $('#yearSelect').append(new Option(year, year, year === today.getFullYear(), year === today.getFullYear()));
        }

        $('#monthSelect, #yearSelect').on('change', loadDashboard);
    }

    function changeMonth(delta) {
        let month = parseInt($('#monthSelect').val(), 10);
        let year = parseInt($('#yearSelect').val(), 10);
        month += delta;

        if (month > 12) {
            month = 1;
            year++;
        }
        if (month < 1) {
            month = 12;
            year--;
        }

        $('#monthSelect').val(month);
        $('#yearSelect').val(year);
        loadDashboard();
    }

    function setToCurrentMonth() {
        const today = new Date();
        $('#monthSelect').val(today.getMonth() + 1);
        $('#yearSelect').val(today.getFullYear());
        loadDashboard();
    }

    function clearDashboardFilters() {
        $('#roomSearchNav').val('');
        $('#statusFilter').val('');
        $('#roomTypeFilter').val('');
        $('#floorFilter').val('');
        renderCurrentTimeline();
    }

    function loadDashboard() {
        const month = $('#monthSelect').val();
        const year = $('#yearSelect').val();

        $('#dashboard-loader').removeClass('d-none');
        $('#timeline-view').addClass('d-none');

        $.ajax({
            url: `/api/room_bookings/get_monthly_bookings?month=${month}&year=${year}`,
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = (typeof resp === 'object') ? resp : safeJsonParse(resp);
                if (!json || !json.SUCCESS) {
                    currentData = null;
                    renderSummary({});
                    renderEmptyState(json && json.SUB_MESSAGE ? json.SUB_MESSAGE : "Timeline data is not available.");
                    toastr.error(json && json.MESSAGE ? json.MESSAGE : "Failed to load timeline data");
                    return;
                }

                currentData = normalizeTimelineData(json.RS);
                populateFilterOptions(currentData);
                renderSummary(currentData.stats || {});
                renderCurrentTimeline();
            },
            error: () => {
                currentData = null;
                renderSummary({});
                renderEmptyState("Unable to connect to booking timeline service.");
                toastr.error("Failed to load timeline data");
            },
            complete: () => {
                $('#dashboard-loader').addClass('d-none');
                $('#timeline-view').removeClass('d-none');
            }
        });
    }

    function safeJsonParse(resp) {
        try {
            return JSON.parse(resp);
        } catch (e) {
            return null;
        }
    }

    function normalizeTimelineData(data) {
        data = data || {};
        data.rooms = Array.isArray(data.rooms) ? data.rooms : [];
        data.bookings = Array.isArray(data.bookings) ? data.bookings : [];
        data.stats = data.stats || {};
        return data;
    }

    function populateFilterOptions(data) {
        const currentType = $('#roomTypeFilter').val();
        const currentFloor = $('#floorFilter').val();
        const roomTypes = [...new Set(data.rooms.map(room => (room.TYPE || '').trim()).filter(Boolean))].sort();
        const floors = [...new Set(data.rooms.map(room => String(room.FLOOR || '').trim()).filter(Boolean))].sort((a, b) => parseInt(a, 10) - parseInt(b, 10));

        $('#roomTypeFilter').html('<option value="">All Types</option>' + roomTypes.map(type => `<option value="${escapeHtml(type)}">${escapeHtml(type)}</option>`).join('')).val(currentType);
        $('#floorFilter').html('<option value="">All Floors</option>' + floors.map(floor => `<option value="${escapeHtml(floor)}">Floor ${escapeHtml(floor)}</option>`).join('')).val(currentFloor);
    }

    function renderSummary(stats) {
        $('#stat_total_rooms').text(parseInt(stats.TOTAL_ROOMS || 0, 10));
        $('#stat_occupied_rooms').text(parseInt(stats.OCCUPIED_ROOMS || 0, 10));
        $('#stat_occupancy').text(`${parseFloat(stats.OCCUPANCY_PERC || 0).toFixed(1)}%`);
        $('#stat_arrivals').text(parseInt(stats.ARRIVALS || 0, 10));
        $('#stat_checkouts').text(parseInt(stats.CHECKOUTS || 0, 10));
        $('#stat_pending').text(formatMoney(stats.PENDING_AMOUNT || 0));
    }

    function renderCurrentTimeline() {
        if (!currentData) {
            renderEmptyState("No timeline data loaded.");
            return;
        }

        renderTimeline($('#monthSelect').val(), $('#yearSelect').val(), currentData);
        setTimeout(scrollToToday, 100);
    }

    function renderTimeline(month, year, data) {
        data = normalizeTimelineData(data);

        const daysInMonth = new Date(year, month, 0).getDate();
        const today = new Date();
        const todayStr = formatDateLocal(today);
        const searchQuery = ($('#roomSearchNav').val() || '').toLowerCase();
        const statusFilter = $('#statusFilter').val();
        const typeFilter = $('#roomTypeFilter').val();
        const floorFilter = $('#floorFilter').val();
        const header = $('#header-days').empty();
        const body = $('#timeline-body').empty();

        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(year, month - 1, day);
            const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const weekend = date.getDay() === 0 || date.getDay() === 6;
            const isToday = dateStr === todayStr;

            header.append(`
                <div class="day-cell ${weekend ? 'weekend' : ''} ${isToday ? 'today' : ''}">
                    ${day}
                    <small>${date.toLocaleDateString('en-US', { weekday: 'short' })}</small>
                </div>
            `);
        }

        const filteredRooms = data.rooms.filter(room => {
            const roomText = `${room.ROOM_NUMBER || ''} ${room.TYPE || ''} ${room.CATEGORY || ''}`.toLowerCase();
            if (searchQuery && !roomText.includes(searchQuery)) return false;
            if (typeFilter && (room.TYPE || '') !== typeFilter) return false;
            if (floorFilter && String(room.FLOOR || '') !== floorFilter) return false;
            return true;
        });

        if (!filteredRooms.length) {
            renderEmptyState(data.rooms.length ? "No rooms match the selected filters." : "No active rooms found.");
            return;
        }

        let rowsRendered = 0;
        filteredRooms.forEach(room => {
            const roomBookings = data.bookings.filter(booking => {
                if (booking.ROOM_ID != room.ID) return false;
                if (statusFilter && booking.STATUS !== statusFilter) return false;
                return true;
            });

            if (statusFilter && !roomBookings.length) return;

            const row = $('<div class="timeline-row"></div>');
            row.append(`
                <div class="room-header">
                    <div class="room-no">${escapeHtml(room.ROOM_NUMBER || '-')}</div>
                    <div class="room-meta">${escapeHtml(room.TYPE || '-')} ${room.FLOOR ? '&bull; Floor ' + escapeHtml(room.FLOOR) : ''}</div>
                </div>
            `);

            const cells = $('<div class="room-cells"></div>');
            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(year, month - 1, day);
                const weekend = date.getDay() === 0 || date.getDay() === 6;
                cells.append(`<div class="grid-cell ${weekend ? 'weekend' : ''}"></div>`);
            }

            row.append(cells);
            body.append(row);
            rowsRendered++;

            roomBookings.forEach(booking => renderBookingBar(cells, booking, month, year, daysInMonth));
        });

        if (!rowsRendered) {
            renderEmptyState("No rooms match the selected filters.");
            return;
        }

        if (today.getMonth() + 1 == month && today.getFullYear() == year) {
            const pos = (today.getDate() - 1) * getCellWidth();
            body.append(`<div class="current-day-marker" style="left:${pos}px"></div>`);
        }
    }

    function renderBookingBar(cells, booking, month, year, daysInMonth) {
        const start = parseLocalDate(booking.CHECK_IN_DATE);
        const end = parseLocalDate(booking.CHECK_OUT_DATE);
        const monthStart = new Date(year, month - 1, 1);
        const monthEndExclusive = new Date(year, month - 1, daysInMonth + 1);
        const viewStart = start < monthStart ? monthStart : start;
        const viewEnd = end > monthEndExclusive ? monthEndExclusive : end;
        const durationDays = (viewEnd - viewStart) / 86400000;

        if (durationDays <= 0) return;

        const left = (viewStart.getDate() - 1) * getCellWidth();
        const width = Math.max(durationDays * getCellWidth(), getCellWidth() * 0.75);
        const due = (parseFloat(booking.BALANCE_AMOUNT || 0) || 0) > 0;
        const guestName = (booking.CUSTOMER_NAME || 'Guest').split(' ')[0];
        const bar = $(`
            <div class="booking-bar status-${getStatusClass(booking.STATUS)} ${due ? 'has-due' : ''}"
                 title="${escapeHtml((booking.CUSTOMER_NAME || 'Guest') + ' | ' + booking.CHECK_IN_DATE + ' to ' + booking.CHECK_OUT_DATE)}">
                ${escapeHtml(guestName)}
            </div>
        `);

        bar.css({ left: `${left}px`, width: `${width}px` });
        bar.on('click', () => showBookingDetails(booking));
        cells.append(bar);
    }

    function renderEmptyState(message) {
        $('#header-days').empty();
        $('#timeline-body').html(`
            <div class="timeline-empty-state">
                <i class="ti ti-calendar-off fs-28 d-block mb-2"></i>
                <div class="fw-semibold">${escapeHtml(message || 'No timeline data available.')}</div>
                <div class="mt-3 d-flex justify-content-center gap-2 flex-wrap">
                    <button class="btn btn-sm btn-light" onclick="clearDashboardFilters()">Clear filters</button>
                    <button class="btn btn-sm btn-outline-primary" onclick="setToCurrentMonth()">Current month</button>
                </div>
            </div>
        `);
    }

    function showBookingDetails(booking) {
        const nights = Math.max(0, Math.ceil((parseLocalDate(booking.CHECK_OUT_DATE) - parseLocalDate(booking.CHECK_IN_DATE)) / 86400000));
        const due = booking.BALANCE_AMOUNT !== undefined && booking.BALANCE_AMOUNT !== null
            ? parseFloat(booking.BALANCE_AMOUNT || 0)
            : (parseFloat(booking.TOTAL_AMOUNT || 0) - parseFloat(booking.ADVANCE_PAYMENT || 0));

        $('#b_guest_name').text(booking.CUSTOMER_NAME || 'Guest');
        $('#b_code_display').text(`Booking #${booking.BOOKING_ID}`);
        $('#b_room_no_info').text(`Room ${booking.ROOM_NUMBER || '-'}`);
        $('#b_main_status').text(booking.STATUS || '-').attr('class', `badge bg-${getStatusColor(booking.STATUS)}`);
        $('#b_guest_phone').text(booking.MOBILE_NUMBER || '-');
        $('#b_guest_email').text(booking.EMAIL || '-');
        $('#b_checkin_date').text(booking.CHECK_IN_DATE || '-');
        $('#b_checkout_date').text(booking.CHECK_OUT_DATE || '-');
        $('#b_stay_duration').text(`${nights} Night${nights !== 1 ? 's' : ''}`);
        $('#b_payment_status').text(booking.PAYMENT_STATUS || '-').attr('class', `badge ${getPaymentBadgeClass(booking.PAYMENT_STATUS, due)}`);
        $('#b_grand_total').text(formatMoney(booking.TOTAL_AMOUNT || booking.ROOM_TOTAL_AMOUNT || 0));
        $('#b_advance_val').text(formatMoney(booking.ADVANCE_PAYMENT || 0));
        $('#b_due_val').text(formatMoney(due));
        $('#b_notes_display').text(booking.NOTES || 'No notes provided.');

        const bookingUrl = `/hmbooking/room_booking?id=${encodeURIComponent(booking.BOOKING_ID)}`;
        $('#b_full_view_link').attr('href', bookingUrl).toggleClass('d-none', !canOpenBooking());
        $('#b_folio_link').attr('href', bookingUrl).toggleClass('d-none', !hotelCan('folio', 'read'));
        $('#b_invoice_link').attr('href', `/hmbooking/invoice/${encodeURIComponent(booking.BOOKING_ID)}/preview`).attr('target', '_blank').toggleClass('d-none', !hotelCan('invoice', 'read'));

        new bootstrap.Offcanvas('#booked_details').show();
    }

    function scrollToToday() {
        const todayCell = $('.day-cell.today');
        if (todayCell.length) {
            const scrollPos = todayCell.position().left - ($('.timeline-container').width() / 2);
            $('.timeline-container').stop(true).animate({ scrollLeft: scrollPos }, 350);
        }
    }

    function canOpenBooking() {
        return hotelCan('advance', 'read') || hotelCan('direct', 'read') || hotelCan('advance', 'update') || hotelCan('direct', 'update');
    }

    function getStatusClass(status) {
        return (status || 'Unknown').replace(/\s+/g, '-');
    }

    function getStatusColor(status) {
        if (['Confirmed', 'Booked'].includes(status)) return 'success';
        if (['CheckedIn', 'Occupied'].includes(status)) return 'info';
        if (status === 'Reserved') return 'warning';
        return 'secondary';
    }

    function getPaymentBadgeClass(status, balance) {
        const due = parseFloat(balance || 0) || 0;
        if (due > 0) return 'bg-soft-danger text-danger';
        if (status === 'Paid') return 'bg-soft-success text-success';
        if (status === 'Partial') return 'bg-soft-warning text-warning';
        return 'bg-soft-secondary text-secondary';
    }

    function parseLocalDate(value) {
        const parts = (value || '').split('-').map(part => parseInt(part, 10));
        if (parts.length !== 3 || parts.some(isNaN)) return new Date();
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function formatDateLocal(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }

    function formatMoney(value) {
        return `\u20B9${(parseFloat(value || 0) || 0).toFixed(2)}`;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>
</body>
</html>
