<?php
$hotel_permissions = [
    "dashboard" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_DASHBOARD)
    ],
    "direct" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_DIRECT_BOOKINGS)
    ],
    "checkinCheckout" => [
        "update" => UserSettings::canUpdate(UserSettings::HOTEL_CHECKIN_CHECKOUT)
    ],
    "folio" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_FOLIO)
    ],
    "payments" => [
        "create" => UserSettings::canCreate(UserSettings::HOTEL_FOLIO_PAYMENTS)
    ],
    "housekeeping" => [
        "read" => UserSettings::canRead(UserSettings::HOTEL_HOUSEKEEPING)
    ]
];
?>
<?php require view_path . "/global/pos_header.php"; ?>

<style>
    .fd-tabs {
        display: flex;
        gap: 0.5rem;
        border-bottom: 2px solid #e9ecef;
        margin-bottom: 1.5rem;
    }
    .fd-tab {
        padding: 0.75rem 1.5rem;
        border: none;
        background: transparent;
        color: #6c757d;
        font-weight: 500;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .fd-tab:hover { color: #0d6efd; background: rgba(13,110,253,0.05); }
    .fd-tab.active { 
        color: #0d6efd; 
        border-bottom-color: #0d6efd;
        background: rgba(13,110,253,0.05);
    }
    .fd-tab .badge {
        background: rgba(13,110,253,0.1);
        color: #0d6efd;
        padding: 0.25rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
    }
    
    .guest-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 1rem;
    }
    
    .guest-card {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        border: 1px solid #e9ecef;
        transition: all 0.2s;
    }
    .guest-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .guest-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.75rem;
    }
    
    .guest-info {
        display: flex;
        gap: 0.75rem;
        align-items: center;
    }
    
    .guest-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1rem;
    }
    
    .guest-name { font-weight: 600; color: #212529; }
    .guest-phone { font-size: 0.8rem; color: #6c757d; }
    
    .guest-status {
        padding: 0.25rem 0.625rem;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
    }
    .status-reserved { background: #e3f2fd; color: #1565c0; }
    .status-booked { background: #fff8e1; color: #8a6400; }
    .status-checkedin { background: #e8f5e9; color: #2e7d32; }
    .status-occupied { background: #e8f5e9; color: #2e7d32; }
    .status-checkedout { background: #fff3e0; color: #e65100; }
    .status-dirty { background: #fff3e0; color: #e65100; }
    .status-cancelled { background: #ffebee; color: #c62828; }
    .status-overdue { background: #ffebee; color: #c62828; animation: pulse 2s infinite; }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.6; }
    }
    
    .guest-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        padding: 0.625rem;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .detail-item { display: flex; flex-direction: column; }
    .detail-label { font-size: 0.7rem; color: #6c757d; text-transform: uppercase; }
    .detail-value { font-weight: 600; color: #212529; font-size: 0.875rem; }
    
    .guest-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .guest-amounts {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        padding: 0.625rem;
        background: #fff;
        border: 1px solid #edf0f2;
        border-radius: 8px;
    }
    .amount-label { font-size: 0.68rem; color: #6c757d; text-transform: uppercase; }
    .amount-value { font-weight: 700; color: #212529; font-size: 0.85rem; }
    .amount-due { color: #c62828; }
    .btn-action {
        flex: 1;
        min-width: 90px;
        padding: 0.5rem 0.75rem;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
    }
    .btn-action:hover { transform: translateY(-1px); }
    
    .btn-checkin { background: #e8f5e9; color: #2e7d32; }
    .btn-checkin:hover { background: #2e7d32; color: white; }
    
    .btn-checkout { background: #fff3e0; color: #e65100; }
    .btn-checkout:hover { background: #e65100; color: white; }
    
    .btn-payment { background: #e3f2fd; color: #1565c0; }
    .btn-payment:hover { background: #1565c0; color: white; }
    
    .btn-view { background: #f5f5f5; color: #616161; }
    .btn-view:hover { background: #616161; color: white; }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        border-left: 4px solid #0d6efd;
    }
    .stat-card.success { border-left-color: #198754; }
    .stat-card.warning { border-left-color: #ffc107; }
    .stat-card.danger { border-left-color: #dc3545; }
    
    .stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        background: rgba(13,110,253,0.1);
        color: #0d6efd;
    }
    .stat-card.success .stat-icon { background: rgba(25,135,84,0.1); color: #198754; }
    .stat-card.warning .stat-icon { background: rgba(255,193,7,0.1); color: #856404; }
    .stat-card.danger .stat-icon { background: rgba(220,53,69,0.1); color: #dc3545; }
    
    .stat-value { font-size: 1.5rem; font-weight: 700; color: #212529; line-height: 1; }
    .stat-label { font-size: 0.8rem; color: #6c757d; margin-top: 2px; }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #6c757d;
    }
    .empty-state i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.5; }
    
    .loading { text-align: center; padding: 3rem; }
    .loading-spinner {
        width: 40px; height: 40px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid #0d6efd;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 0 auto 1rem;
    }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>

<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-4">
        
        <!-- Header -->
        <div class="page-header mb-4">
            <div>
                <h3 class="fw-bold text-slate-800"><i class="ti ti-hotel me-2"></i>Front Desk</h3>
                <p class="text-muted mb-0">Simple reception interface for arrivals, check-ins, and check-outs</p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($hotel_permissions["dashboard"]["read"]): ?>
                <button class="btn btn-outline-primary" onclick="window.location.href='/hmbooking/dashboard'">
                    <i class="ti ti-layout-dashboard me-1"></i> Full Dashboard
                </button>
                <?php endif; ?>
                <?php if ($hotel_permissions["direct"]["create"]): ?>
                <button class="btn btn-primary" onclick="openWalkInModal()">
                    <i class="ti ti-plus me-1"></i> Walk-In
                </button>
                <?php endif; ?>
                <button class="btn btn-light" onclick="loadData()">
                    <i class="ti ti-refresh"></i>
                </button>
            </div>
        </div>
        
        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon"><i class="ti ti-door-enter"></i></div>
                    <div>
                        <div class="stat-value" id="stat-arrivals">0</div>
                        <div class="stat-label">Today's Arrivals</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="ti ti-bed"></i></div>
                    <div>
                        <div class="stat-value" id="stat-inhouse">0</div>
                        <div class="stat-label">In-House</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="ti ti-door-exit"></i></div>
                    <div>
                        <div class="stat-value" id="stat-departures">0</div>
                        <div class="stat-label">Today's Departures</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card danger">
                    <div class="stat-icon"><i class="ti ti-alert-circle"></i></div>
                    <div>
                        <div class="stat-value" id="stat-overdue">0</div>
                        <div class="stat-label">Overdue</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Search -->
        <div class="row mb-3">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="ti ti-search"></i></span>
                    <input type="text" class="form-control" id="search-guest" placeholder="Search by name or room number...">
                </div>
            </div>
        </div>
        
        <!-- Tabs -->
        <div class="fd-tabs">
            <button class="fd-tab active" data-tab="arrivals" onclick="switchTab('arrivals')">
                <i class="ti ti-door-enter"></i> Arrivals
                <span class="badge" id="tab-arrivals">0</span>
            </button>
            <button class="fd-tab" data-tab="inhouse" onclick="switchTab('inhouse')">
                <i class="ti ti-bed"></i> In-House
                <span class="badge" id="tab-inhouse">0</span>
            </button>
            <button class="fd-tab" data-tab="departures" onclick="switchTab('departures')">
                <i class="ti ti-door-exit"></i> Departures
                <span class="badge" id="tab-departures">0</span>
            </button>
            <button class="fd-tab" data-tab="due" onclick="switchTab('due')">
                <i class="ti ti-cash"></i> Due Payment
                <span class="badge" id="tab-due">0</span>
            </button>
            <button class="fd-tab" data-tab="dirty" onclick="switchTab('dirty')">
                <i class="ti ti-brush"></i> Dirty Rooms
                <span class="badge" id="tab-dirty">0</span>
            </button>
        </div>
        
        <!-- Content -->
        <div id="content-area">
            <div class="loading">
                <div class="loading-spinner"></div>
                <p>Loading...</p>
            </div>
        </div>
        
    </div>
</div>

<!-- Check-In Modal -->
<div class="modal fade" id="checkinModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-login me-2 text-success"></i>Check-In Guest</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="checkin-guest-info" class="mb-3 p-3 bg-light rounded"></div>
                <div class="alert alert-info">
                    <i class="ti ti-info-circle me-2"></i>Confirm check-in for this guest?
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <?php if ($hotel_permissions["checkinCheckout"]["update"]): ?>
                <button type="button" class="btn btn-success" onclick="confirmCheckIn()">
                    <i class="ti ti-check me-1"></i> Confirm
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Check-Out Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-logout me-2 text-warning"></i>Check-Out Guest</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="checkout-guest-info" class="mb-3 p-3 bg-light rounded"></div>
                <div id="checkout-balance-alert" class="alert alert-warning d-none">
                    <i class="ti ti-alert-triangle me-2"></i>
                    <strong>Balance Due:</strong> ₹<span id="checkout-balance">0</span>
                </div>
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" id="force-checkout">
                    <label class="form-check-label" for="force-checkout">Force checkout (ignore balance)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <?php if ($hotel_permissions["checkinCheckout"]["update"]): ?>
                <button type="button" class="btn btn-warning" onclick="confirmCheckOut()">
                    <i class="ti ti-check me-1"></i> Confirm
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-cash me-2 text-primary"></i>Quick Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="payment-guest-info" class="mb-3 p-3 bg-light rounded"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Balance Due</label>
                        <input type="text" class="form-control" id="payment-balance" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="payment-amount" step="0.01" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Mode</label>
                        <select class="form-select" id="payment-mode">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="Card">Card</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference</label>
                        <input type="text" class="form-control" id="payment-reference" placeholder="UPI ID / Card ref">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <?php if ($hotel_permissions["payments"]["create"]): ?>
                <button type="button" class="btn btn-primary" onclick="submitPayment()">
                    <i class="ti ti-check me-1"></i> Pay
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Walk-In Modal -->
<div class="modal fade" id="walkinModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-walk me-2 text-primary"></i>Walk-In Guest</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Mobile <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="walkin-mobile" placeholder="10 digit mobile">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="walkin-name" placeholder="Guest name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Check-In <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="walkin-checkin">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Check-Out <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="walkin-checkout">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Room <span class="text-danger">*</span></label>
                        <select class="form-select" id="walkin-room">
                            <option value="">Select Available Room</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Guests</label>
                        <input type="number" class="form-control" id="walkin-pax" value="1" min="1">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <?php if ($hotel_permissions["direct"]["create"]): ?>
                <button type="button" class="btn btn-primary" onclick="submitWalkIn()">
                    <i class="ti ti-check me-1"></i> Check-In Now
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script type="text/plain" data-disabled="legacy-front-desk">
let currentTab = 'arrivals';
let allBookings = [];
let currentActionBooking = null;

$(document).ready(function() {
    const today = new Date().toISOString().split('T')[0];
    $('#walkin-checkin').val(today);
    $('#walkin-checkout').val(today);
    
    loadData();
    loadAvailableRooms();
    
    $('#search-guest').on('input', function() {
        const search = $(this).val().toLowerCase();
        filterGuests(search);
    });
});

function switchTab(tab) {
    currentTab = tab;
    $('.fd-tab').removeClass('active');
    $(`[data-tab="${tab}"]`).addClass('active');
    renderGuests();
}

function loadData() {
    $('#content-area').html('<div class="loading"><div class="loading-spinner"></div><p>Loading...</p></div>');
    
    $.ajax({
        url: '/api/room_bookings/lists',
        type: 'GET',
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(response) {
            try {
                let data = response;
                // Parse if string
                if (typeof response === 'string') {
                    data = JSON.parse(response);
                }
                
                // Handle DataTables format (data.data) or direct array
                allBookings = data.data || data.RS || [];
                
                // Normalize empty/null statuses
                allBookings.forEach(b => {
                    if (!b.STATUS || b.STATUS === '') {
                        b.STATUS = 'CheckedIn';
                    }
                });
                
                updateStats();
                renderGuests();
            } catch (e) {
                toastr.error('Error parsing data');
                console.error(e);
            }
        },
        error: function() {
            toastr.error('Network error');
        }
    });
}

function updateStats() {
    const today = new Date().toISOString().split('T')[0];
    const now = new Date(); now.setHours(0,0,0,0);
    
    const arrivals = allBookings.filter(b => b.CHECK_IN_DATE === today && b.STATUS === 'Reserved').length;
    const inHouse = allBookings.filter(b => b.STATUS === 'CheckedIn').length;
    const departures = allBookings.filter(b => b.CHECK_OUT_DATE === today && b.STATUS === 'CheckedIn').length;
    const overdue = allBookings.filter(b => {
        if (b.STATUS !== 'CheckedIn') return false;
        return new Date(b.CHECK_OUT_DATE) < now;
    }).length;
    
    $('#stat-arrivals, #tab-arrivals').text(arrivals);
    $('#stat-inhouse, #tab-inhouse').text(inHouse);
    $('#stat-departures, #tab-departures').text(departures);
    $('#stat-overdue').text(overdue);
}

function renderGuests() {
    const today = new Date().toISOString().split('T')[0];
    const now = new Date(); now.setHours(0,0,0,0);
    
    let filtered = [];
    switch(currentTab) {
        case 'arrivals':
            filtered = allBookings.filter(b => b.CHECK_IN_DATE === today && b.STATUS === 'Reserved');
            break;
        case 'inhouse':
            filtered = allBookings.filter(b => b.STATUS === 'CheckedIn');
            break;
        case 'departures':
            filtered = allBookings.filter(b => b.CHECK_OUT_DATE === today && b.STATUS === 'CheckedIn');
            break;
    }
    
    if (filtered.length === 0) {
        $('#content-area').html(`
            <div class="empty-state">
                <i class="ti ti-inbox"></i>
                <h5>No ${currentTab} for today</h5>
            </div>
        `);
        return;
    }
    
    let html = '<div class="guest-grid">';
    filtered.forEach(b => {
        const checkout = new Date(b.CHECK_OUT_DATE);
        const isOverdue = b.STATUS === 'CheckedIn' && checkout < now;
        html += createGuestCard(b, isOverdue);
    });
    html += '</div>';
    $('#content-area').html(html);
}

function createGuestCard(b, isOverdue) {
    const initials = b.CUSTOMER_NAME ? b.CUSTOMER_NAME.split(' ').map(n => n[0]).join('').substring(0,2).toUpperCase() : 'G';
    const statusClass = isOverdue ? 'status-overdue' : `status-${b.STATUS.toLowerCase()}`;
    const statusText = isOverdue ? 'OVERDUE' : b.STATUS;
    
    let actions = '';
    if (b.STATUS === 'Reserved') {
        actions = `<button class="btn-action btn-checkin" onclick="openCheckIn(${b.ID})"><i class="ti ti-login"></i> Check-In</button>`;
    } else if (b.STATUS === 'CheckedIn') {
        actions = `
            <button class="btn-action btn-payment" onclick="openPayment(${b.ID})"><i class="ti ti-cash"></i> Pay</button>
            <button class="btn-action btn-checkout" onclick="openCheckOut(${b.ID})"><i class="ti ti-logout"></i> Out</button>
        `;
    }
    actions += `<button class="btn-action btn-view" onclick="viewDetails(${b.ID})"><i class="ti ti-eye"></i> View</button>`;
    
    return `
        <div class="guest-card">
            <div class="guest-header">
                <div class="guest-info">
                    <div class="guest-avatar">${initials}</div>
                    <div>
                        <div class="guest-name">${b.CUSTOMER_NAME || 'Guest'}</div>
                        <div class="guest-phone"><i class="ti ti-phone me-1"></i>${b.MOBILE_NUMBER || 'N/A'}</div>
                    </div>
                </div>
                <span class="guest-status ${statusClass}">${statusText}</span>
            </div>
            <div class="guest-details">
                <div class="detail-item">
                    <span class="detail-label">Room</span>
                    <span class="detail-value">${b.ROOM_NUMBER || 'N/A'}</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Nights</span>
                    <span class="detail-value">${b.STAY_NIGHTS || 1}</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Check-In</span>
                    <span class="detail-value">${formatDate(b.CHECK_IN_DATE)}</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Check-Out</span>
                    <span class="detail-value">${formatDate(b.CHECK_OUT_DATE)}</span>
                </div>
            </div>
            <div class="guest-actions">${actions}</div>
        </div>
    `;
}

function formatDate(d) {
    if (!d) return '-';
    const date = new Date(d);
    return date.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
}

function filterGuests(search) {
    if (!search) {
        renderGuests();
        return;
    }
    const filtered = allBookings.filter(b => 
        (b.CUSTOMER_NAME && b.CUSTOMER_NAME.toLowerCase().includes(search)) ||
        (b.ROOM_NUMBER && b.ROOM_NUMBER.toString().includes(search))
    );
    // Render filtered...
}

// Actions
function openCheckIn(id) {
    currentActionBooking = allBookings.find(b => b.ID == id);
    if (!currentActionBooking) return;
    
    $('#checkin-guest-info').html(`
        <strong>${currentActionBooking.CUSTOMER_NAME}</strong><br>
        Room: ${currentActionBooking.ROOM_NUMBER} | Check-In: ${formatDate(currentActionBooking.CHECK_IN_DATE)}
    `);
    $('#checkinModal').modal('show');
}

function confirmCheckIn() {
    if (!currentActionBooking) return;
    
    $.ajax({
        url: '/api/room_bookings/save',
        type: 'POST',
        data: {
            ID: currentActionBooking.ID,
            ROOM_ID: currentActionBooking.ROOM_ID,
            CHECK_IN_DATE: currentActionBooking.CHECK_IN_DATE,
            CHECK_OUT_DATE: currentActionBooking.CHECK_OUT_DATE,
            STATUS: 'CheckedIn'
        },
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Check-in successful');
                $('#checkinModal').modal('hide');
                loadData();
            } else {
                toastr.error(data.MESSAGE || 'Check-in failed');
            }
        }
    });
}

function openCheckOut(id) {
    currentActionBooking = allBookings.find(b => b.ID == id);
    if (!currentActionBooking) return;
    
    $('#checkout-guest-info').html(`
        <strong>${currentActionBooking.CUSTOMER_NAME}</strong><br>
        Room: ${currentActionBooking.ROOM_NUMBER}
    `);
    
    // Load balance - use room booking ID (ID), not parent BOOKING_ID
    $.ajax({
        url: `/api/folio/get/${currentActionBooking.ID}`,
        type: 'GET',
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                const balance = parseFloat(data.BALANCE) || 0;
                if (balance > 0) {
                    $('#checkout-balance').text(balance.toFixed(2));
                    $('#checkout-balance-alert').removeClass('d-none');
                } else {
                    $('#checkout-balance-alert').addClass('d-none');
                }
            }
        }
    });
    
    $('#checkoutModal').modal('show');
}

function confirmCheckOut() {
    if (!currentActionBooking) return;
    
    $.ajax({
        url: '/api/room_bookings/save',
        type: 'POST',
        data: {
            ID: currentActionBooking.ID,
            ROOM_ID: currentActionBooking.ROOM_ID,
            CHECK_IN_DATE: currentActionBooking.CHECK_IN_DATE,
            CHECK_OUT_DATE: currentActionBooking.CHECK_OUT_DATE,
            STATUS: 'CheckedOut',
            FORCE_CHECKOUT: $('#force-checkout').is(':checked') ? '1' : '0'
        },
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Check-out successful');
                $('#checkoutModal').modal('hide');
                loadData();
            } else {
                toastr.error(data.MESSAGE || 'Check-out failed');
            }
        }
    });
}

function openPayment(id) {
    currentActionBooking = allBookings.find(b => b.ID == id);
    if (!currentActionBooking) return;
    
    $('#payment-guest-info').html(`
        <strong>${currentActionBooking.CUSTOMER_NAME}</strong><br>
        Room: ${currentActionBooking.ROOM_NUMBER}
    `);
    
    // Load balance - use room booking ID (ID), not parent BOOKING_ID
    $.ajax({
        url: `/api/folio/get/${currentActionBooking.ID}`,
        type: 'GET',
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            console.log('Folio API response:', r);
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            console.log('Parsed data:', data);
            if (data.SUCCESS > 0) {
                const balance = parseFloat(data.BALANCE) || 0;
                console.log('Balance:', balance);
                $('#payment-balance').val('₹' + balance.toFixed(2));
                $('#payment-amount').val(balance > 0 ? balance : '');
            } else {
                console.log('API returned SUCCESS:', data.SUCCESS);
                toastr.warning(data.MESSAGE || 'Could not load balance');
            }
        },
        error: function(xhr, status, error) {
            console.error('Folio API error:', error);
            toastr.error('Failed to load balance');
        }
    });
    
    $('#paymentModal').modal('show');
}

function submitPayment() {
    if (!currentActionBooking) return;
    
    const amount = parseFloat($('#payment-amount').val());
    if (!amount || amount <= 0) {
        toastr.warning('Enter valid amount');
        return;
    }
    
    $.ajax({
        url: '/api/folio/add_payment',
        type: 'POST',
        data: {
            BOOKING_ID: currentActionBooking.BOOKING_ID,
            ROOM_ID: currentActionBooking.ROOM_ID,
            AMOUNT: amount,
            PAYMENT_MODE: $('#payment-mode').val(),
            REFERENCE: $('#payment-reference').val()
        },
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Payment recorded');
                $('#paymentModal').modal('hide');
            } else {
                toastr.error(data.MESSAGE || 'Payment failed');
            }
        }
    });
}

function openWalkInModal() {
    $('#walkinModal').modal('show');
}

function loadAvailableRooms() {
    $.ajax({
        url: "/api/rooms/lists",
        type: "GET",
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                const rooms = data.RS || [];
                const available = rooms.filter(r => r.STATUS === 'Available');
                let html = '<option value="">Select Available Room</option>';
                available.forEach(r => {
                    html += `<option value="${r.ID}" data-number="${r.ROOM_NUMBER}">Room ${r.ROOM_NUMBER} - ${r.ROOM_TYPE || 'Standard'}</option>`;
                });
                $('#walkin-room').html(html);
            }
        }
    });
}

function submitWalkIn() {
    const mobile = $('#walkin-mobile').val();
    const name = $('#walkin-name').val();
    const checkin = $('#walkin-checkin').val();
    const checkout = $('#walkin-checkout').val();
    const roomId = $('#walkin-room').val();
    const pax = $('#walkin-pax').val();
    
    if (!mobile || !name || !checkin || !checkout || !roomId) {
        toastr.warning('Fill all required fields');
        return;
    }
    
    const roomNumber = $('#walkin-room option:selected').data('number');
    
    // Use room_book_direct API - handles customer + booking in one call
    const data = {
        FULL_NAME: name,
        MOBILE_NUMBER: mobile,
        ROOM_ID: roomId,
        ROOM_NUMBER: roomNumber,
        CHECK_IN_DATE: checkin,
        CHECK_OUT_DATE: checkout,
        PAX: pax,
        STATUS: 'CheckedIn'
    };
    
    $.ajax({
        url: '/api/bookings/room_book_direct',
        type: 'POST',
        data: data,
        headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
        },
        success: function(r) {
            const data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Walk-in guest checked in successfully');
                $('#walkinModal').modal('hide');
                // Clear form
                $('#walkin-mobile, #walkin-name, #walkin-room').val('');
                loadData();
            } else {
                toastr.error(data.MESSAGE || 'Check-in failed');
            }
        }
    });
}

function viewDetails(id) {
    // Redirect to full dashboard with booking opened
    window.location.href = `/hotel/booking_dashboard?booking_id=${id}`;
}
</script>

<script>
var currentTab = 'arrivals';
var allBookings = [];
var currentActionBooking = null;
var frontDeskDirtyRooms = [];
var HOTEL_PERMISSIONS = <?= json_encode($hotel_permissions) ?>;
function hotelCan(area, action) {
    return !!(HOTEL_PERMISSIONS[area] && HOTEL_PERMISSIONS[area][action]);
}
function hotelPermissionDenied() {
    toastr.warning('You do not have permission for this hotel action.');
}

$(document).ready(function() {
    var today = new Date().toISOString().split('T')[0];
    var tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    $('#walkin-checkin').val(today);
    $('#walkin-checkout').val(tomorrow.toISOString().split('T')[0]);

    loadData();
    loadAvailableRooms();

    $('#search-guest').on('input', function() {
        renderGuests();
    });
});

function switchTab(tab) {
    currentTab = tab;
    $('.fd-tab').removeClass('active');
    $('[data-tab="' + tab + '"]').addClass('active');
    renderGuests();
}

function bookingIdOf(b) {
    return parseInt((b && (b.BOOKING_ID || b.CURRENT_BOOKING_ID || b.ID)) || 0, 10);
}

function isArrivalStatus(status) {
    return ['Reserved', 'Booked'].indexOf(status) !== -1;
}

function isInHouseStatus(status) {
    return ['CheckedIn', 'Occupied'].indexOf(status) !== -1;
}

function amountOf(b, keys) {
    for (var i = 0; i < keys.length; i++) {
        if (b[keys[i]] !== undefined && b[keys[i]] !== null && b[keys[i]] !== '') {
            return parseFloat(b[keys[i]]) || 0;
        }
    }
    return 0;
}

function billingOf(b) {
    var total = amountOf(b, ['BOOKING_TOTAL_AMOUNT', 'TOTAL_AMOUNT', 'ROOM_BOOKING_AMOUNT']);
    var paid = amountOf(b, ['BOOKING_PAID_AMOUNT', 'PAID_AMOUNT', 'ADVANCE_PAID']);
    var storedBalance = amountOf(b, ['BOOKING_BALANCE_AMOUNT', 'BALANCE_AMOUNT']);
    var balance = storedBalance > 0 ? storedBalance : Math.max(total - paid, 0);
    return { total: total, paid: paid, balance: balance };
}

function formatMoney(value) {
    return 'Rs. ' + (parseFloat(value) || 0).toFixed(2);
}

function formatDate(d) {
    if (!d) return '-';
    var date = new Date(d);
    return date.toLocaleDateString('en-IN', { day: '2-digit', month: 'short' });
}

function loadData() {
    $('#content-area').html('<div class="loading"><div class="loading-spinner"></div><p>Loading...</p></div>');

    $.ajax({
        url: '/api/room_bookings/lists',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ draw: 1, start: 0, length: 1000 }),
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(response) {
            try {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
                allBookings = data.data || data.RS || [];
                allBookings.forEach(function(b) {
                    if (!b.STATUS || b.STATUS === '') {
                        b.STATUS = 'CheckedIn';
                    }
                });
                updateStats();
                renderGuests();
            } catch (e) {
                toastr.error('Error parsing data');
                console.error(e);
            }
        },
        error: function() {
            toastr.error('Network error');
        }
    });
}

function updateStats() {
    var today = new Date().toISOString().split('T')[0];
    var now = new Date(); now.setHours(0,0,0,0);

    var arrivals = allBookings.filter(function(b) { return b.CHECK_IN_DATE === today && isArrivalStatus(b.STATUS); }).length;
    var inHouse = allBookings.filter(function(b) { return isInHouseStatus(b.STATUS); }).length;
    var departures = allBookings.filter(function(b) { return b.CHECK_OUT_DATE === today && isInHouseStatus(b.STATUS); }).length;
    var due = allBookings.filter(function(b) { return isInHouseStatus(b.STATUS) && billingOf(b).balance > 0; }).length;
    var overdue = allBookings.filter(function(b) {
        if (!isInHouseStatus(b.STATUS)) return false;
        return new Date(b.CHECK_OUT_DATE) < now;
    }).length;

    $('#stat-arrivals, #tab-arrivals').text(arrivals);
    $('#stat-inhouse, #tab-inhouse').text(inHouse);
    $('#stat-departures, #tab-departures').text(departures);
    $('#tab-due').text(due);
    $('#tab-dirty').text(frontDeskDirtyRooms.length);
    $('#stat-overdue').text(overdue);
}

function renderGuests() {
    var today = new Date().toISOString().split('T')[0];
    var now = new Date(); now.setHours(0,0,0,0);
    var search = ($('#search-guest').val() || '').toLowerCase();
    var filtered = [];

    switch(currentTab) {
        case 'arrivals':
            filtered = allBookings.filter(function(b) { return b.CHECK_IN_DATE === today && isArrivalStatus(b.STATUS); });
            break;
        case 'inhouse':
            filtered = allBookings.filter(function(b) { return isInHouseStatus(b.STATUS); });
            break;
        case 'departures':
            filtered = allBookings.filter(function(b) { return b.CHECK_OUT_DATE === today && isInHouseStatus(b.STATUS); });
            break;
        case 'due':
            filtered = allBookings.filter(function(b) { return isInHouseStatus(b.STATUS) && billingOf(b).balance > 0; });
            break;
        case 'dirty':
            renderDirtyRooms(search);
            return;
    }

    if (search) {
        filtered = filtered.filter(function(b) {
            return (b.CUSTOMER_NAME && b.CUSTOMER_NAME.toLowerCase().indexOf(search) !== -1) ||
                   (b.MOBILE_NUMBER && b.MOBILE_NUMBER.toString().toLowerCase().indexOf(search) !== -1) ||
                   (b.ROOM_NUMBER && b.ROOM_NUMBER.toString().toLowerCase().indexOf(search) !== -1) ||
                   (b.BOOKING_CODE && b.BOOKING_CODE.toString().toLowerCase().indexOf(search) !== -1);
        });
    }

    if (filtered.length === 0) {
        $('#content-area').html('<div class="empty-state"><i class="ti ti-inbox"></i><h5>No ' + currentTab + ' for today</h5></div>');
        return;
    }

    var html = '<div class="guest-grid">';
    filtered.forEach(function(b) {
        var checkout = new Date(b.CHECK_OUT_DATE);
        var isOverdue = isInHouseStatus(b.STATUS) && checkout < now;
        html += createGuestCard(b, isOverdue);
    });
    html += '</div>';
    $('#content-area').html(html);
}

function createGuestCard(b, isOverdue) {
    var initials = b.CUSTOMER_NAME ? b.CUSTOMER_NAME.split(' ').map(function(n) { return n[0]; }).join('').substring(0,2).toUpperCase() : 'G';
    var statusClass = isOverdue ? 'status-overdue' : 'status-' + (b.STATUS || '').toLowerCase();
    var statusText = isOverdue ? 'OVERDUE' : b.STATUS;
    var billing = billingOf(b);
    var actions = '';

    if (isArrivalStatus(b.STATUS)) {
        if (hotelCan('checkinCheckout', 'update')) {
            actions = '<button class="btn-action btn-checkin" onclick="openCheckIn(' + b.ID + ')"><i class="ti ti-login"></i> Check-In</button>';
        }
    } else if (isInHouseStatus(b.STATUS)) {
        if (hotelCan('payments', 'create')) {
            actions += '<button class="btn-action btn-payment" onclick="openPayment(' + b.ID + ')"><i class="ti ti-cash"></i> Pay</button>';
        }
        if (hotelCan('checkinCheckout', 'update')) {
            actions += '<button class="btn-action btn-checkout" onclick="openCheckOut(' + b.ID + ')"><i class="ti ti-logout"></i> Out</button>';
        }
    }
    if (hotelCan('dashboard', 'read')) {
        actions += '<button class="btn-action btn-view" onclick="viewDetails(' + b.ID + ')"><i class="ti ti-eye"></i> View</button>';
    }

    return '<div class="guest-card">' +
        '<div class="guest-header">' +
            '<div class="guest-info">' +
                '<div class="guest-avatar">' + initials + '</div>' +
                '<div><div class="guest-name">' + (b.CUSTOMER_NAME || 'Guest') + '</div>' +
                '<div class="guest-phone"><i class="ti ti-phone me-1"></i>' + (b.MOBILE_NUMBER || 'N/A') + '</div></div>' +
            '</div>' +
            '<span class="guest-status ' + statusClass + '">' + statusText + '</span>' +
        '</div>' +
        '<div class="guest-details">' +
            '<div class="detail-item"><span class="detail-label">Room</span><span class="detail-value">' + (b.ROOM_NUMBER || 'N/A') + '</span></div>' +
            '<div class="detail-item"><span class="detail-label">Nights</span><span class="detail-value">' + (b.STAY_NIGHTS || 1) + '</span></div>' +
            '<div class="detail-item"><span class="detail-label">Check-In</span><span class="detail-value">' + formatDate(b.CHECK_IN_DATE) + '</span></div>' +
            '<div class="detail-item"><span class="detail-label">Check-Out</span><span class="detail-value">' + formatDate(b.CHECK_OUT_DATE) + '</span></div>' +
        '</div>' +
        '<div class="guest-amounts">' +
            '<div><div class="amount-label">Total</div><div class="amount-value">' + formatMoney(billing.total) + '</div></div>' +
            '<div><div class="amount-label">Paid</div><div class="amount-value">' + formatMoney(billing.paid) + '</div></div>' +
            '<div><div class="amount-label">Balance</div><div class="amount-value ' + (billing.balance > 0 ? 'amount-due' : '') + '">' + formatMoney(billing.balance) + '</div></div>' +
        '</div>' +
        '<div class="guest-actions">' + actions + '</div>' +
    '</div>';
}

function filterGuests() {
    renderGuests();
}

function renderDirtyRooms(search) {
    var rooms = frontDeskDirtyRooms;
    if (search) {
        rooms = rooms.filter(function(r) {
            return (r.ROOM_NUMBER && r.ROOM_NUMBER.toString().toLowerCase().indexOf(search) !== -1) ||
                   (r.ROOM_TYPE && r.ROOM_TYPE.toString().toLowerCase().indexOf(search) !== -1);
        });
    }

    if (rooms.length === 0) {
        $('#content-area').html('<div class="empty-state"><i class="ti ti-brush"></i><h5>No dirty rooms</h5></div>');
        return;
    }

    var html = '<div class="guest-grid">';
    rooms.forEach(function(r) {
        html += '<div class="guest-card">' +
            '<div class="guest-header"><div class="guest-info">' +
            '<div class="guest-avatar">' + (r.ROOM_NUMBER || 'R') + '</div>' +
            '<div><div class="guest-name">Room ' + (r.ROOM_NUMBER || '-') + '</div>' +
            '<div class="guest-phone">' + (r.ROOM_TYPE || 'Room') + '</div></div>' +
            '</div><span class="guest-status status-dirty">Dirty</span></div>' +
            '<div class="guest-actions">' + (hotelCan('housekeeping', 'read') ? '<button class="btn-action btn-view" onclick="window.location.href=\'/hmbooking/housekeeping\'"><i class="ti ti-brush"></i> Housekeeping</button>' : '') + '</div>' +
        '</div>';
    });
    html += '</div>';
    $('#content-area').html(html);
}

function openCheckIn(id) {
    if (!hotelCan('checkinCheckout', 'update')) return hotelPermissionDenied();
    currentActionBooking = allBookings.find(function(b) { return b.ID == id; });
    if (!currentActionBooking) return;

    $('#checkin-guest-info').html(
        '<strong>' + (currentActionBooking.CUSTOMER_NAME || 'Guest') + '</strong><br>' +
        'Room: ' + (currentActionBooking.ROOM_NUMBER || '-') + ' | Check-In: ' + formatDate(currentActionBooking.CHECK_IN_DATE)
    );
    $('#checkinModal').modal('show');
}

function confirmCheckIn() {
    if (!hotelCan('checkinCheckout', 'update')) return hotelPermissionDenied();
    if (!currentActionBooking) return;

    $.ajax({
        url: '/api/room_bookings/save',
        type: 'POST',
        data: {
            ID: currentActionBooking.ID,
            BOOKING_ID: bookingIdOf(currentActionBooking),
            ROOM_ID: currentActionBooking.ROOM_ID,
            CHECK_IN_DATE: currentActionBooking.CHECK_IN_DATE,
            CHECK_OUT_DATE: currentActionBooking.CHECK_OUT_DATE,
            STATUS: 'CheckedIn'
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Check-in successful');
                $('#checkinModal').modal('hide');
                loadData();
                loadAvailableRooms();
            } else {
                toastr.error(data.SUB_MESSAGE || data.MESSAGE || 'Check-in failed');
            }
        }
    });
}

function openCheckOut(id) {
    if (!hotelCan('checkinCheckout', 'update')) return hotelPermissionDenied();
    currentActionBooking = allBookings.find(function(b) { return b.ID == id; });
    if (!currentActionBooking) return;

    $('#checkout-guest-info').html('<strong>' + currentActionBooking.CUSTOMER_NAME + '</strong><br>Room: ' + currentActionBooking.ROOM_NUMBER);
    $('#force-checkout').prop('checked', false);

    $.ajax({
        url: '/api/folio/get/' + bookingIdOf(currentActionBooking),
        type: 'GET',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                var balance = parseFloat(data.BALANCE) || 0;
                if (balance > 0) {
                    $('#checkout-balance').text(balance.toFixed(2));
                    $('#checkout-balance-alert').removeClass('d-none');
                } else {
                    $('#checkout-balance-alert').addClass('d-none');
                }
            }
        }
    });

    $('#checkoutModal').modal('show');
}

function confirmCheckOut() {
    if (!hotelCan('checkinCheckout', 'update')) return hotelPermissionDenied();
    if (!currentActionBooking) return;

    $.ajax({
        url: '/api/room_bookings/save',
        type: 'POST',
        data: {
            ID: currentActionBooking.ID,
            BOOKING_ID: bookingIdOf(currentActionBooking),
            ROOM_ID: currentActionBooking.ROOM_ID,
            CHECK_IN_DATE: currentActionBooking.CHECK_IN_DATE,
            CHECK_OUT_DATE: currentActionBooking.CHECK_OUT_DATE,
            STATUS: 'CheckedOut',
            FORCE_CHECKOUT: $('#force-checkout').is(':checked') ? '1' : '0'
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Check-out successful');
                $('#checkoutModal').modal('hide');
                loadData();
                loadAvailableRooms();
            } else {
                toastr.error(data.SUB_MESSAGE || data.MESSAGE || 'Check-out failed');
            }
        }
    });
}

function openPayment(id) {
    if (!hotelCan('payments', 'create')) return hotelPermissionDenied();
    if (!hotelCan('folio', 'read')) return hotelPermissionDenied();
    currentActionBooking = allBookings.find(function(b) { return b.ID == id; });
    if (!currentActionBooking) return;

    $('#payment-guest-info').html('<strong>' + currentActionBooking.CUSTOMER_NAME + '</strong><br>Room: ' + currentActionBooking.ROOM_NUMBER);

    $.ajax({
        url: '/api/folio/get/' + bookingIdOf(currentActionBooking),
        type: 'GET',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                var balance = parseFloat(data.BALANCE) || 0;
                $('#payment-balance').val(formatMoney(balance));
                $('#payment-amount').val(balance > 0 ? balance : '');
            } else {
                toastr.warning(data.MESSAGE || 'Could not load balance');
            }
        },
        error: function() {
            toastr.error('Failed to load balance');
        }
    });

    $('#paymentModal').modal('show');
}

function submitPayment() {
    if (!hotelCan('payments', 'create')) return hotelPermissionDenied();
    if (!currentActionBooking) return;

    var amount = parseFloat($('#payment-amount').val());
    if (!amount || amount <= 0) {
        toastr.warning('Enter valid amount');
        return;
    }

    $.ajax({
        url: '/api/folio/add_payment',
        type: 'POST',
        data: {
            BOOKING_ID: bookingIdOf(currentActionBooking),
            ROOM_ID: currentActionBooking.ROOM_ID,
            AMOUNT: amount,
            PAYMENT_MODE: $('#payment-mode').val(),
            REFERENCE: $('#payment-reference').val()
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Payment recorded');
                $('#paymentModal').modal('hide');
                loadData();
            } else {
                toastr.error(data.MESSAGE || 'Payment failed');
            }
        }
    });
}

function openWalkInModal() {
    if (!hotelCan('direct', 'create')) return hotelPermissionDenied();
    loadAvailableRooms();
    $('#walkinModal').modal('show');
}

function loadAvailableRooms() {
    $.ajax({
        url: '/api/rooms/lists',
        type: 'GET',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                var rooms = data.RS || [];
                frontDeskDirtyRooms = rooms.filter(function(r) { return r.STATUS === 'Dirty'; });
                var available = rooms.filter(function(r) { return r.STATUS === 'Available'; });
                var html = '<option value="">Select Available Room</option>';
                available.forEach(function(r) {
                    html += '<option value="' + r.ID + '" data-number="' + r.ROOM_NUMBER + '">Room ' + r.ROOM_NUMBER + ' - ' + (r.ROOM_TYPE || 'Standard') + '</option>';
                });
                $('#walkin-room').html(html);
                updateStats();
                if (currentTab === 'dirty') {
                    renderGuests();
                }
            }
        }
    });
}

function submitWalkIn() {
    if (!hotelCan('direct', 'create')) return hotelPermissionDenied();
    var mobile = $('#walkin-mobile').val();
    var name = $('#walkin-name').val();
    var checkin = $('#walkin-checkin').val();
    var checkout = $('#walkin-checkout').val();
    var roomId = $('#walkin-room').val();
    var pax = $('#walkin-pax').val();

    if (!mobile || !name || !checkin || !checkout || !roomId) {
        toastr.warning('Fill all required fields');
        return;
    }

    $.ajax({
        url: '/api/bookings/room_book_direct',
        type: 'POST',
        data: {
            FULL_NAME: name,
            MOBILE_NUMBER: mobile,
            ROOM_ID: roomId,
            ROOM_NUMBER: $('#walkin-room option:selected').data('number'),
            CHECK_IN_DATE: checkin,
            CHECK_OUT_DATE: checkout,
            PAX: pax,
            STATUS: 'CheckedIn'
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(r) {
            var data = typeof r === 'string' ? JSON.parse(r) : r;
            if (data.SUCCESS > 0) {
                toastr.success('Walk-in guest checked in successfully');
                $('#walkinModal').modal('hide');
                $('#walkin-mobile, #walkin-name, #walkin-room').val('');
                loadData();
                loadAvailableRooms();
            } else {
                toastr.error(data.MESSAGE || data.SUB_MESSAGE || 'Check-in failed');
            }
        }
    });
}

function viewDetails(id) {
    if (!hotelCan('dashboard', 'read')) return hotelPermissionDenied();
    var booking = allBookings.find(function(b) { return b.ID == id; });
    var bookingId = booking ? bookingIdOf(booking) : id;
    window.location.href = '/hmbooking/dashboard?booking_id=' + bookingId;
}
</script>
