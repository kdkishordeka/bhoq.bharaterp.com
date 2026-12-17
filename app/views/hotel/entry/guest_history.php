<?php require view_path . "/global/head.php"; ?>

<style>
    .guest-card {
        border: none;
        border-radius: 12px;
        transition: all 0.3s ease;
        cursor: pointer;
        background: #fff;
    }
    .guest-card:hover {
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        border-left: 4px solid var(--bs-primary);
    }
    .guest-card.active {
        border-left: 4px solid var(--bs-primary);
        background: #f0f7ff;
    }
    .history-timeline {
        position: relative;
        padding-left: 30px;
    }
    .history-timeline::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }
    .timeline-item {
        position: relative;
        margin-bottom: 30px;
    }
    .timeline-dot {
        position: absolute;
        left: -36px;
        top: 0;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: #fff;
        border: 3px solid var(--bs-primary);
    }
    .behavior-tag {
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 20px;
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        margin-right: 5px;
        margin-bottom: 5px;
        display: inline-block;
    }
    .stat-pill {
        background: #fff;
        padding: 15px;
        border-radius: 12px;
        text-align: center;
        border: 1px solid #f1f5f9;
    }
    .text-platinum { color: #94a3b8; }
    .text-silver { color: #64748b; }
    .bg-platinum { background: #cbd5e1; }
    .bg-silver { background: #e2e8f0; }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="row align-items-center">
                <div class="col">
                    <h3 class="fw-bold text-slate-800 mb-1">Advanced Guest History</h3>
                    <p class="text-muted mb-0">Lifetime stay records, behavioral insights, and billing history.</p>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-warning" onclick="openDuplicateGuestModal()">
                        <i class="ti ti-users-group me-1"></i> Duplicate Guests
                        <span class="badge bg-warning text-dark ms-1" id="duplicateGuestCount">0</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Side: Guest List -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 border-0">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="ti ti-search"></i></span>
                            <input type="text" class="form-control bg-light border-0" id="guestSearch" placeholder="Search by name or mobile...">
                        </div>
                    </div>
                    <div class="card-body p-0" style="max-height: 70vh; overflow-y: auto;" id="guestListContainer">
                        <!-- Populated by JS -->
                        <div class="text-center p-5 text-muted">Loading profiles...</div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Guest Intelligence & History -->
            <div class="col-lg-8">
                <div id="selectionHint" class="card border-0 shadow-sm rounded-4 h-100 d-flex align-items-center justify-content-center text-center p-5">
                    <div>
                        <div class="p-4 bg-soft-primary rounded-circle d-inline-block ">
                            <i class="ti ti-user-search fs-40 text-primary"></i>
                        </div>
                        <h4 class="fw-bold">Select a Guest</h4>
                        <p class="text-muted">Select a profile from the left to view their 360 degree stay history.</p>
                    </div>
                </div>

                <div id="guestIntelligenceView" style="display:none;">
                    <!-- Guest Profile Header -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                        <div class="bg-primary p-4 text-white">
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-xl bg-white text-primary rounded-circle me-3 fw-bold fs-24" id="viewAvatar">JD</div>
                                <div>
                                    <h3 class="fw-bold mb-0" id="viewGuestName">John Doe</h3>
                                    <p class="mb-0 opacity-75"><i class="ti ti-phone me-1"></i> <span id="viewMobile">---</span> | <i class="ti ti-mail me-1"></i> <span id="viewEmail">---</span></p>
                                </div>
                                <div class="ms-auto">
                                    <span class="badge bg-white text-primary rounded-pill px-3 py-2 fw-bold" id="viewVipBadge" style="display:none;">VIP MEMBER</span>
                                    <span class="badge bg-danger text-white rounded-pill px-3 py-2 fw-bold" id="viewBlacklistBadge" style="display:none;">BLACKLISTED</span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body border-top p-4 bg-light">
                            <div class="row g-3">
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Total Stays</small>
                                        <h3 class="fw-bold mb-0" id="viewTotalStays">0</h3>
                                    </div>
                                </div>
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Payable</small>
                                        <h3 class="fw-bold mb-0 text-success" id="viewTotalSpent">Rs 0</h3>
                                    </div>
                                </div>
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Paid</small>
                                        <h3 class="fw-bold mb-0 text-primary" id="viewTotalPaid">Rs 0</h3>
                                    </div>
                                </div>
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Due</small>
                                        <h3 class="fw-bold mb-0 text-danger" id="viewTotalDue">Rs 0</h3>
                                    </div>
                                </div>
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Refund</small>
                                        <h3 class="fw-bold mb-0 text-warning" id="viewTotalRefund">Rs 0</h3>
                                    </div>
                                </div>
                                <div class="col-6 col-lg-3">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Nights</small>
                                        <h3 class="fw-bold mb-0" id="viewTotalNights">0</h3>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <div class="stat-pill shadow-sm">
                                        <small class="text-muted text-uppercase fw-bold ls-1 d-block mb-1">Loyalty Rank</small>
                                        <h3 class="fw-bold mb-0 text-primary" id="viewLoyaltyRank">Base</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stay History Timeline -->
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                            <div>
                                <h5 class="fw-bold mb-1">Stay Timeline</h5>
                                <small class="text-muted" id="historyFilterCount">Select a guest to view stays</small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="date" class="form-control form-control-sm" id="historyFilterFrom" style="width: 145px;">
                                <input type="date" class="form-control form-control-sm" id="historyFilterTo" style="width: 145px;">
                                <select class="form-select form-select-sm" id="historyFilterStatus" style="width: 150px;">
                                    <option value="">All Status</option>
                                    <option value="Reserved">Reserved</option>
                                    <option value="Booked">Booked</option>
                                    <option value="CheckedIn">Checked In</option>
                                    <option value="Occupied">Occupied</option>
                                    <option value="CheckedOut">Checked Out</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="historyFilterDueOnly">
                                    <label class="form-check-label small text-muted" for="historyFilterDueOnly">Due only</label>
                                </div>
                                <button type="button" class="btn btn-sm btn-light border" id="btnClearHistoryFilters">Clear</button>
                                <button type="button" class="btn btn-sm btn-outline-dark" id="btnPrintGuestHistory">
                                    <i class="ti ti-printer me-1"></i>Print
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" id="btnExportGuestHistory">
                                    <i class="ti ti-file-spreadsheet me-1"></i>Export
                                </button>
                            </div>
                        </div>
                        <div class="history-timeline" id="stayHistoryTimeline">
                            <!-- Populated by JS -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="duplicateGuestModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-light">
                <div>
                    <h5 class="modal-title fw-bold">Duplicate Guest Merge</h5>
                    <small class="text-muted">Guests with the same mobile number can be merged into one master profile.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Mobile</th>
                                <th>Guests</th>
                                <th class="text-end">Duplicate Count</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="duplicateGuestBody">
                            <tr><td colspan="4" class="text-center text-muted py-4">Loading duplicates...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    let allGuests = [];
    let duplicateGuestGroups = [];
    let currentGuestStays = [];
    let currentGuestProfile = null;
    let currentGuestSummary = {
        stays: 0,
        payable: 0,
        paid: 0,
        due: 0,
        refund: 0,
        nights: 0,
        loyalty: 'Base'
    };

    $(document).ready(function() {
        loadGuests();
        loadDuplicateGuestGroups();
        
        $('#guestSearch').on('input', function() {
            const query = $(this).val().toLowerCase();
            renderGuestList(allGuests.filter(g => 
                (g.FULL_NAME && g.FULL_NAME.toLowerCase().includes(query)) || 
                (g.MOBILE_NUMBER && g.MOBILE_NUMBER.includes(query))
            ));
        });

        $('#historyFilterFrom, #historyFilterTo, #historyFilterStatus, #historyFilterDueOnly').on('change', function() {
            renderCurrentGuestHistory();
        });

        $('#btnClearHistoryFilters').on('click', function() {
            $('#historyFilterFrom').val('');
            $('#historyFilterTo').val('');
            $('#historyFilterStatus').val('');
            $('#historyFilterDueOnly').prop('checked', false);
            renderCurrentGuestHistory();
        });

        $('#btnPrintGuestHistory').on('click', function() {
            printGuestHistoryStatement();
        });

        $('#btnExportGuestHistory').on('click', function() {
            exportGuestHistoryCsv();
        });
    });

    function escapeGuestHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function loadGuests() {
        $.ajax({
            url: "/api/customer/load_customers",
            type: "POST",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS && json.RS) {
                    allGuests = json.RS;
                    renderGuestList(allGuests);
                }
            }
        });
    }

    function renderGuestList(list) {
        let html = '';
        list.forEach(g => {
            html += `
                <div class="guest-card p-3 border-bottom" onclick="viewGuestHistory(${g.ID}, this)">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md bg-soft-primary text-primary rounded-circle me-3">${g.FULL_NAME ? g.FULL_NAME.charAt(0) : 'G'}</div>
                        <div class="flex-fill">
                            <h6 class="fw-bold mb-0">${g.FULL_NAME || 'Guest'} ${g.VIP == 1 ? '<i class="ti ti-star-filled text-warning"></i>' : ''}</h6>
                            <small class="text-muted">${g.MOBILE_NUMBER || 'No Mobile'}</small>
                        </div>
                        <i class="ti ti-chevron-right text-muted"></i>
                    </div>
                </div>
            `;
        });
        $('#guestListContainer').html(html || '<div class="text-center p-5">No guests found.</div>');
    }

    function loadDuplicateGuestGroups() {
        $.ajax({
            url: "/api/customer/duplicate_groups",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                duplicateGuestGroups = json.SUCCESS ? (json.RS || []) : [];
                $('#duplicateGuestCount').text(duplicateGuestGroups.length);
                renderDuplicateGuestGroups();
            },
            error: function() {
                duplicateGuestGroups = [];
                $('#duplicateGuestCount').text(0);
                $('#duplicateGuestBody').html('<tr><td colspan="4" class="text-center text-danger py-4">Could not load duplicate guests.</td></tr>');
            }
        });
    }

    function renderDuplicateGuestGroups() {
        let html = '';
        if (!duplicateGuestGroups.length) {
            html = '<tr><td colspan="4" class="text-center text-success py-4">No duplicate mobile numbers found.</td></tr>';
        } else {
            duplicateGuestGroups.forEach(function(group) {
                const ids = String(group.CUSTOMER_IDS || '').split(',');
                const masterId = ids.length ? ids[0] : '';
                html += `
                    <tr>
                        <td><strong>${escapeGuestHtml(group.MOBILE_NUMBER || '')}</strong><small class="d-block text-muted">Master ID: ${escapeGuestHtml(masterId)}</small></td>
                        <td>${escapeGuestHtml(group.CUSTOMER_NAMES || '')}<small class="d-block text-muted">IDs: ${escapeGuestHtml(group.CUSTOMER_IDS || '')}</small></td>
                        <td class="text-end">${group.DUPLICATE_COUNT || 0}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning" onclick="mergeDuplicateGuests('${escapeGuestHtml(group.MOBILE_NUMBER || '')}', '${escapeGuestHtml(masterId)}')">
                                Merge
                            </button>
                        </td>
                    </tr>
                `;
            });
        }
        $('#duplicateGuestBody').html(html);
    }

    function openDuplicateGuestModal() {
        renderDuplicateGuestGroups();
        $('#duplicateGuestModal').modal('show');
        loadDuplicateGuestGroups();
    }

    function mergeDuplicateGuests(mobile, masterId) {
        if (!mobile) return;
        if (!confirm('Merge duplicate guest profiles for mobile ' + mobile + ' into customer ID ' + masterId + '?')) {
            return;
        }
        $.ajax({
            url: "/api/customer/merge_duplicates",
            type: "POST",
            data: {
                MOBILE_NUMBER: mobile,
                MASTER_ID: masterId
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (json.SUCCESS) {
                    toastr.success(json.SUB_MESSAGE || 'Duplicate guests merged.');
                    loadGuests();
                    loadDuplicateGuestGroups();
                    $('#guestIntelligenceView').hide();
                    $('#selectionHint').removeClass('d-none').show();
                } else {
                    toastr.error(json.SUB_MESSAGE || 'Could not merge duplicate guests.');
                }
            },
            error: function() {
                toastr.error('Merge request failed.');
            }
        });
    }

    function calculateLoyaltyTier(spent) {
        if (spent >= 150000) return { name: 'Platinum', class: 'text-platinum', bg: 'bg-platinum' };
        if (spent >= 50000) return { name: 'Gold', class: 'text-warning', bg: 'bg-warning' };
        if (spent >= 10000) return { name: 'Silver', class: 'text-silver', bg: 'bg-silver' };
        return { name: 'Base', class: 'text-muted', bg: 'bg-light' };
    }

    function guestHistoryDate(value) {
        return String(value || '').substring(0, 10);
    }

    function guestHistoryMoney(value) {
        return 'Rs ' + (parseFloat(value || 0)).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function guestHistoryNumber(value) {
        return (parseFloat(value || 0)).toFixed(2);
    }

    function guestHistoryPlain(value) {
        return String(value === null || value === undefined ? '' : value).replace(/\s+/g, ' ').trim();
    }

    function guestHistoryCsvCell(value) {
        const text = guestHistoryPlain(value).replace(/"/g, '""');
        return '"' + text + '"';
    }

    function guestHistoryFileName() {
        const guestName = currentGuestProfile && currentGuestProfile.FULL_NAME ? currentGuestProfile.FULL_NAME : 'guest';
        return guestName.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'guest';
    }

    function getFilteredGuestStays() {
        const fromDate = $('#historyFilterFrom').val();
        const toDate = $('#historyFilterTo').val();
        const status = $('#historyFilterStatus').val();
        const dueOnly = $('#historyFilterDueOnly').is(':checked');

        return currentGuestStays.filter(function(s) {
            const checkInDate = guestHistoryDate(s.CHECK_IN_DATE);
            const rowStatus = s.STATUS || s.BOOKING_STATUS || '';
            const balanceAmount = parseFloat(s.BOOKING_BALANCE_AMOUNT || s.BALANCE_AMOUNT || 0);

            if (fromDate && checkInDate && checkInDate < fromDate) return false;
            if (toDate && checkInDate && checkInDate > toDate) return false;
            if (status && rowStatus !== status) return false;
            if (dueOnly && balanceAmount <= 0) return false;

            return true;
        });
    }

    function calculateGuestHistorySummary(stays) {
        const uniqueBookingIds = {};
        const countedBookings = {};
        let totalSpent = 0;
        let totalPaid = 0;
        let totalDue = 0;
        let totalRefund = 0;
        let totalNights = 0;

        stays.forEach(function(s) {
            if (s.BOOKING_ID) {
                uniqueBookingIds[s.BOOKING_ID] = true;
            }
        });

        stays.forEach(function(s) {
            const bookingId = s.BOOKING_ID || '';
            const bookingTotal = parseFloat(s.BOOKING_TOTAL_PAYABLE || 0);
            const bookingPaid = parseFloat(s.BOOKING_TOTAL_PAID || s.BOOKING_PAID_AMOUNT || 0);
            const bookingRefund = parseFloat(s.BOOKING_REFUND_AMOUNT || 0);
            const roomStayTotal = parseFloat(s.ROOM_STAY_TOTAL || s.TOTAL_AMOUNT || 0);
            const balanceAmount = parseFloat(s.BOOKING_BALANCE_AMOUNT || s.BALANCE_AMOUNT || 0);
            const stayNights = parseInt(s.STAY_NIGHTS || 0, 10) || 0;

            if (bookingId && !countedBookings[bookingId]) {
                countedBookings[bookingId] = true;
                totalSpent += bookingTotal;
                totalPaid += bookingPaid;
                totalDue += balanceAmount;
                totalRefund += bookingRefund;
            } else if (!bookingId) {
                totalSpent += roomStayTotal;
            }

            totalNights += stayNights;
        });

        const tier = calculateLoyaltyTier(totalSpent);
        return {
            stays: Object.keys(uniqueBookingIds).length,
            payable: totalSpent,
            paid: totalPaid,
            due: totalDue,
            refund: totalRefund,
            nights: totalNights,
            loyalty: tier.name,
            loyaltyClass: tier.class
        };
    }

    function renderCurrentGuestHistory() {
        const stays = getFilteredGuestStays();
        currentGuestSummary = calculateGuestHistorySummary(stays);
        let timelineHtml = '';

        $('#viewTotalStays').text(currentGuestSummary.stays);
        $('#historyFilterCount').text(stays.length + ' of ' + currentGuestStays.length + ' stay rows');

        stays.forEach(function(s) {
            const bookingId = s.BOOKING_ID || '';
            const bookingPaid = parseFloat(s.BOOKING_TOTAL_PAID || s.BOOKING_PAID_AMOUNT || 0);
            const bookingRefund = parseFloat(s.BOOKING_REFUND_AMOUNT || 0);
            const roomStayTotal = parseFloat(s.ROOM_STAY_TOTAL || s.TOTAL_AMOUNT || 0);
            const balanceAmount = parseFloat(s.BOOKING_BALANCE_AMOUNT || s.BALANCE_AMOUNT || 0);
            const stayNights = parseInt(s.STAY_NIGHTS || 0, 10) || 0;
            const billType = s.STATUS == 'CheckedOut' ? 'final' : 'preview';
            const actionHtml = bookingId ? `
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a class="btn btn-sm btn-outline-primary" href="/hmbooking/room_booking?id=${encodeURIComponent(bookingId)}&action=folio">
                        <i class="ti ti-receipt me-1"></i> Folio
                    </a>
                    <a class="btn btn-sm btn-outline-dark" target="_blank" href="/hmbooking/invoice/${encodeURIComponent(bookingId)}/${billType}">
                        <i class="ti ti-printer me-1"></i> Bill
                    </a>
                    <a class="btn btn-sm btn-outline-success" href="/hmbooking/room_booking?id=${encodeURIComponent(bookingId)}&action=collect">
                        <i class="ti ti-wallet me-1"></i> Collect
                    </a>
                </div>
            ` : '';

            const statusClass = s.STATUS == 'CheckedOut' ? 'bg-soft-success text-success' : 'bg-soft-primary text-primary';
            const dueClass = balanceAmount > 0 ? 'text-danger' : 'text-success';

            timelineHtml += `
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="card border shadow-none rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold mb-0">Stay in Room ${escapeGuestHtml(s.ROOM_NUMBER || 'N/A')}</h6>
                                <small class="text-muted">${escapeGuestHtml(s.CHECK_IN_DATE || '')} to ${escapeGuestHtml(s.CHECK_OUT_DATE || '')}</small>
                            </div>
                            <span class="badge ${statusClass} rounded-pill border-0">${escapeGuestHtml(s.STATUS || s.BOOKING_STATUS || 'N/A')}</span>
                        </div>
                        <div class="d-flex flex-wrap gap-4 small">
                            <div class="text-muted">Booking: <strong>#${escapeGuestHtml(s.BOOKING_CODE || 'N/A')}</strong></div>
                            <div class="text-muted">Nights: <strong class="text-dark">${stayNights}</strong></div>
                            <div class="text-muted">Stay Bill: <strong class="text-dark">${guestHistoryMoney(roomStayTotal)}</strong></div>
                            <div class="text-muted">Paid: <strong class="text-primary">${guestHistoryMoney(bookingPaid)}</strong></div>
                            <div class="text-muted">Due: <strong class="${dueClass}">${guestHistoryMoney(balanceAmount)}</strong></div>
                            <div class="text-muted">Refund: <strong class="text-warning">${guestHistoryMoney(bookingRefund)}</strong></div>
                        </div>
                        ${actionHtml}
                    </div>
                </div>
            `;
        });

        $('#viewLoyaltyRank').text(currentGuestSummary.loyalty).attr('class', 'fw-bold mb-0 ' + currentGuestSummary.loyaltyClass);
        $('#viewTotalSpent').text(guestHistoryMoney(currentGuestSummary.payable));
        $('#viewTotalPaid').text(guestHistoryMoney(currentGuestSummary.paid));
        $('#viewTotalDue').text(guestHistoryMoney(currentGuestSummary.due));
        $('#viewTotalRefund').text(guestHistoryMoney(currentGuestSummary.refund));
        $('#viewTotalNights').text(currentGuestSummary.nights.toLocaleString());
        $('#stayHistoryTimeline').html(timelineHtml || '<div class="text-center text-muted py-4">No stays match the selected filters.</div>');
    }

    function guestHistoryFilterLabel() {
        const labels = [];
        if ($('#historyFilterFrom').val()) labels.push('From ' + $('#historyFilterFrom').val());
        if ($('#historyFilterTo').val()) labels.push('To ' + $('#historyFilterTo').val());
        if ($('#historyFilterStatus').val()) labels.push('Status ' + $('#historyFilterStatus').val());
        if ($('#historyFilterDueOnly').is(':checked')) labels.push('Due only');
        return labels.length ? labels.join(', ') : 'All stays';
    }

    function exportGuestHistoryCsv() {
        if (!currentGuestProfile) {
            toastr.warning('Select a guest first.');
            return;
        }

        const stays = getFilteredGuestStays();
        const summary = calculateGuestHistorySummary(stays);
        const rows = [
            ['Guest History Statement'],
            ['Guest', currentGuestProfile.FULL_NAME || ''],
            ['Mobile', currentGuestProfile.MOBILE_NUMBER || ''],
            ['Email', currentGuestProfile.EMAIL || ''],
            ['Filters', guestHistoryFilterLabel()],
            [],
            ['Total Stays', summary.stays],
            ['Payable', guestHistoryNumber(summary.payable)],
            ['Paid', guestHistoryNumber(summary.paid)],
            ['Due', guestHistoryNumber(summary.due)],
            ['Refund', guestHistoryNumber(summary.refund)],
            ['Nights', summary.nights],
            ['Loyalty Rank', summary.loyalty],
            [],
            ['Booking Code', 'Room', 'Check In', 'Check Out', 'Status', 'Nights', 'Stay Bill', 'Paid', 'Due', 'Refund']
        ];

        stays.forEach(function(s) {
            rows.push([
                s.BOOKING_CODE || '',
                s.ROOM_NUMBER || '',
                s.CHECK_IN_DATE || '',
                s.CHECK_OUT_DATE || '',
                s.STATUS || s.BOOKING_STATUS || '',
                parseInt(s.STAY_NIGHTS || 0, 10) || 0,
                guestHistoryNumber(s.ROOM_STAY_TOTAL || s.TOTAL_AMOUNT || 0),
                guestHistoryNumber(s.BOOKING_TOTAL_PAID || s.BOOKING_PAID_AMOUNT || 0),
                guestHistoryNumber(s.BOOKING_BALANCE_AMOUNT || s.BALANCE_AMOUNT || 0),
                guestHistoryNumber(s.BOOKING_REFUND_AMOUNT || 0)
            ]);
        });

        const csv = rows.map(function(row) {
            return row.map(guestHistoryCsvCell).join(',');
        }).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'guest_history_' + guestHistoryFileName() + '.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function printGuestHistoryStatement() {
        if (!currentGuestProfile) {
            toastr.warning('Select a guest first.');
            return;
        }

        const stays = getFilteredGuestStays();
        const summary = calculateGuestHistorySummary(stays);
        const rowsHtml = stays.map(function(s) {
            return `
                <tr>
                    <td>${escapeGuestHtml(s.BOOKING_CODE || '')}</td>
                    <td>${escapeGuestHtml(s.ROOM_NUMBER || '')}</td>
                    <td>${escapeGuestHtml(s.CHECK_IN_DATE || '')}</td>
                    <td>${escapeGuestHtml(s.CHECK_OUT_DATE || '')}</td>
                    <td>${escapeGuestHtml(s.STATUS || s.BOOKING_STATUS || '')}</td>
                    <td class="text-end">${parseInt(s.STAY_NIGHTS || 0, 10) || 0}</td>
                    <td class="text-end">${guestHistoryMoney(s.ROOM_STAY_TOTAL || s.TOTAL_AMOUNT || 0)}</td>
                    <td class="text-end">${guestHistoryMoney(s.BOOKING_TOTAL_PAID || s.BOOKING_PAID_AMOUNT || 0)}</td>
                    <td class="text-end">${guestHistoryMoney(s.BOOKING_BALANCE_AMOUNT || s.BALANCE_AMOUNT || 0)}</td>
                    <td class="text-end">${guestHistoryMoney(s.BOOKING_REFUND_AMOUNT || 0)}</td>
                </tr>
            `;
        }).join('');

        const win = window.open('', '_blank');
        if (!win) {
            toastr.error('Popup blocked. Please allow popups to print.');
            return;
        }

        win.document.write(`
            <!doctype html>
            <html>
            <head>
                <title>Guest History Statement</title>
                <style>
                    body { font-family: Arial, sans-serif; color: #111; margin: 24px; }
                    h2, h4 { margin: 0; }
                    .muted { color: #666; font-size: 12px; }
                    .header { display: flex; justify-content: space-between; gap: 20px; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 18px; }
                    .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 16px 0; }
                    .box { border: 1px solid #ddd; padding: 10px; border-radius: 6px; }
                    .box small { display: block; color: #666; text-transform: uppercase; font-size: 10px; margin-bottom: 4px; }
                    .box strong { font-size: 16px; }
                    table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 12px; }
                    th, td { border: 1px solid #ddd; padding: 7px; text-align: left; }
                    th { background: #f3f4f6; }
                    .text-end { text-align: right; }
                    @media print { body { margin: 12mm; } }
                </style>
            </head>
            <body>
                <div class="header">
                    <div>
                        <h2>Guest History Statement</h2>
                        <div class="muted">Filters: ${escapeGuestHtml(guestHistoryFilterLabel())}</div>
                    </div>
                    <div class="text-end">
                        <h4>${escapeGuestHtml(currentGuestProfile.FULL_NAME || 'Guest')}</h4>
                        <div class="muted">${escapeGuestHtml(currentGuestProfile.MOBILE_NUMBER || '')}</div>
                        <div class="muted">${escapeGuestHtml(currentGuestProfile.EMAIL || '')}</div>
                        <div class="muted">Printed: ${escapeGuestHtml(new Date().toLocaleString())}</div>
                    </div>
                </div>
                <div class="summary">
                    <div class="box"><small>Total Stays</small><strong>${summary.stays}</strong></div>
                    <div class="box"><small>Payable</small><strong>${guestHistoryMoney(summary.payable)}</strong></div>
                    <div class="box"><small>Paid</small><strong>${guestHistoryMoney(summary.paid)}</strong></div>
                    <div class="box"><small>Due</small><strong>${guestHistoryMoney(summary.due)}</strong></div>
                    <div class="box"><small>Refund</small><strong>${guestHistoryMoney(summary.refund)}</strong></div>
                    <div class="box"><small>Nights</small><strong>${summary.nights}</strong></div>
                    <div class="box"><small>Loyalty Rank</small><strong>${escapeGuestHtml(summary.loyalty)}</strong></div>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Booking</th>
                            <th>Room</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Status</th>
                            <th class="text-end">Nights</th>
                            <th class="text-end">Stay Bill</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Due</th>
                            <th class="text-end">Refund</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml || '<tr><td colspan="10" style="text-align:center;">No stays match selected filters.</td></tr>'}</tbody>
                </table>
                <script>window.onload = function(){ window.print(); }<\/script>
            </body>
            </html>
        `);
        win.document.close();
    }

    function viewGuestHistory(id, el) {
        $('.guest-card').removeClass('active');
        $(el).addClass('active');

        const guest = allGuests.find(g => g.ID == id);
        if (!guest) {
            currentGuestProfile = null;
            $('#selectionHint').removeClass('d-none').show();
            $('#guestIntelligenceView').hide();
            return;
        }
        currentGuestProfile = guest;
        
        // Update Profile Header
        $('#viewGuestName').text(guest.FULL_NAME);
        $('#viewAvatar').text(guest.FULL_NAME ? guest.FULL_NAME.charAt(0) : 'G');
        $('#viewMobile').text(guest.MOBILE_NUMBER);
        $('#viewEmail').text(guest.EMAIL || 'N/A');
        
        if(parseInt(guest.VIP)) $('#viewVipBadge').show(); else $('#viewVipBadge').hide();
        if(parseInt(guest.BLACKLISTED)) $('#viewBlacklistBadge').show(); else $('#viewBlacklistBadge').hide();

        $('#selectionHint').addClass('d-none').hide();
        $('#guestIntelligenceView').fadeIn();
        currentGuestStays = [];
        $('#historyFilterCount').text('Loading stay history...');
        $('#stayHistoryTimeline').html('<div class="text-center text-muted py-4">Loading stay history...</div>');

        // Fetch Stay History
        $.ajax({
            url: `/api/room_bookings/get_history_by_customer/${id}`,
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function(resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS && json.RS) {
                    currentGuestStays = json.RS;
                    renderCurrentGuestHistory();
                }
            }
        });
    }
</script>
