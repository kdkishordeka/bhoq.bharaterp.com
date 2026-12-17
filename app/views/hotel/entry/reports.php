<?php require view_path . "/global/head.php"; ?>
<?php
$today = date("Y-m-d");
$yesterday = date("Y-m-d", strtotime("-1 day"));
$monthStart = date("Y-m-01");
$monthEnd = date("Y-m-t");

$dateShortcuts = array(
    array("label" => "Today", "from" => $today, "to" => $today),
    array("label" => "Yesterday", "from" => $yesterday, "to" => $yesterday),
    array("label" => "This Month", "from" => $monthStart, "to" => $monthEnd)
);

$reportGroups = array(
    array(
        "title" => "Front Office",
        "description" => "Booking movement, arrivals, cancellations, no-show, and occupancy.",
        "items" => array(
            array("title" => "Booking Report", "url" => "/hmbooking", "icon" => "ti-calendar-stats", "desc" => "All bookings with status, room, payment, and timeline actions."),
            array("title" => "Occupancy Report", "url" => "/hmbooking/occupancy_report", "icon" => "ti-bed", "desc" => "Room occupancy, room nights, ADR, and RevPAR."),
            array("title" => "Cancel / No-show Report", "url" => "/hmbooking/cancellation_report", "icon" => "ti-user-x", "desc" => "Cancelled and no-show bookings with reason and lost value."),
            array("title" => "Source Report", "url" => "/hmbooking/source_report", "icon" => "ti-route", "desc" => "Booking source performance, revenue, balance, and cancellation percent.")
        )
    ),
    array(
        "title" => "Revenue and Collection",
        "description" => "Money reports for daily collection, invoices, dues, and room revenue.",
        "items" => array(
            array("title" => "Revenue Analytics", "url" => "/hmbooking/revenue_analytics", "icon" => "ti-chart-line", "desc" => "Monthly revenue, occupancy, ADR, and trend cards."),
            array("title" => "Collection Report", "url" => "/hmbooking/collection_report", "icon" => "ti-cash", "desc" => "Payment mode wise collection and refunds."),
            array("title" => "Pending Payment Report", "url" => "/hmbooking/pending_payment_report", "icon" => "ti-alert-circle", "desc" => "Due bookings and unpaid balances."),
            array("title" => "Invoice Register", "url" => "/hmbooking/invoice_register", "icon" => "ti-file-invoice", "desc" => "Invoices, final bills, refunds, and balance.")
        )
    ),
    array(
        "title" => "Room and Guest",
        "description" => "Guest value, room revenue, housekeeping, and service billing.",
        "items" => array(
            array("title" => "Room Revenue Report", "url" => "/hmbooking/room_revenue_report", "icon" => "ti-door", "desc" => "Room wise revenue, nights, ADR, and due amount."),
            array("title" => "Guest Ledger Report", "url" => "/hmbooking/guest_ledger_report", "icon" => "ti-users", "desc" => "Guest wise payable, paid, refund, and outstanding balance."),
            array("title" => "Guest History", "url" => "/hmbooking/guest_history", "icon" => "ti-history", "desc" => "Guest stay history with print/export statement."),
            array("title" => "Housekeeping Report", "url" => "/hmbooking/housekeeping_report", "icon" => "ti-brush", "desc" => "Room cleaning status and housekeeping movement.")
        )
    ),
    array(
        "title" => "Control and Operations",
        "description" => "Daily control pages for billing, audit, and operations.",
        "items" => array(
            array("title" => "Night Audit", "url" => "/hmbooking/night_audit", "icon" => "ti-moon-stars", "desc" => "Daily close checks, checkout pending, dues, and collections."),
            array("title" => "Service Billing", "url" => "/hmbooking/service_billing", "icon" => "ti-receipt", "desc" => "Post service charges to occupied rooms."),
            array("title" => "Monthly Dashboard", "url" => "/hmbooking/monthly_dashboard", "icon" => "ti-calendar-month", "desc" => "Monthly booking and room overview."),
            array("title" => "Dashboard", "url" => "/hmbooking/dashboard", "icon" => "ti-layout-dashboard", "desc" => "Live room cards, arrivals, checkout, no-show, and action queue.")
        )
    )
);
?>

<style>
    .reports-hero {
        background: #111827;
        color: #fff;
        padding: 28px;
    }
    .report-group-title {
        font-weight: 800;
        margin-bottom: 4px;
    }
    .report-card {
        border: 1px solid #e5e7eb;
        background: #fff;
        height: 100%;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }
    .report-card:hover {
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.08);
        transform: translateY(-2px);
    }
    .report-icon {
        width: 42px;
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eef2ff;
        color: #4338ca;
        font-size: 22px;
    }
    .shortcut-link {
        font-weight: 700;
    }
</style>


<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="reports-hero mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-white">Hotel Reports Hub</h3>
                    <p class="mb-0 text-white-50">One place for booking, revenue, guest, room, housekeeping, and audit reports.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/hmbooking/dashboard" class="btn btn-light btn-sm shortcut-link">
                        <i class="ti ti-layout-dashboard me-1"></i>Dashboard
                    </a>
                    <a href="/hmbooking/night_audit" class="btn btn-warning btn-sm shortcut-link">
                        <i class="ti ti-moon-stars me-1"></i>Night Audit
                    </a>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <h5 class="fw-bold mb-1">Date Shortcuts</h5>
                        <p class="text-muted small mb-0">Open the main booking report with a common date range.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($dateShortcuts as $shortcut) { ?>
                            <a class="btn btn-outline-primary btn-sm shortcut-link" href="/hmbooking?from_date=<?= $shortcut["from"] ?>&to_date=<?= $shortcut["to"] ?>">
                                <?= $shortcut["label"] ?>
                            </a>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <?php foreach ($reportGroups as $group) { ?>
            <div class="mb-4">
                <div class="">
                    <h5 class="report-group-title"><?= $group["title"] ?></h5>
                    <p class="text-muted mb-0"><?= $group["description"] ?></p>
                </div>
                <div class="row g-3">
                    <?php foreach ($group["items"] as $item) { ?>
                        <div class="col-xl-3 col-lg-4 col-md-6">
                            <a href="<?= $item["url"] ?>" class="text-decoration-none text-dark">
                                <div class="report-card p-3">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="report-icon">
                                            <i class="ti <?= $item["icon"] ?>"></i>
                                        </div>
                                        <div class="flex-fill">
                                            <h6 class="fw-bold mb-1"><?= $item["title"] ?></h6>
                                            <p class="text-muted small mb-0"><?= $item["desc"] ?></p>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
