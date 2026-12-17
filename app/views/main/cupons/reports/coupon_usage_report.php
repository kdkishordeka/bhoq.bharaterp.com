<?php require view_path . "/global/head.php"; ?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Coupon Usage Report</h4>
                    <h6>Review coupon redemptions against finalized sales</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_coupon_usage"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="row sales-cards">
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="TOTAL_USAGE">0</h3>
                    <p>Total Uses</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="TOTAL_DISCOUNT">0.00</h3>
                    <p>Total Coupon Discount</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" class="form-control" id="COUPON_FILTER" placeholder="Coupon code">
                    <input type="text" class="form-control" id="INVOICE_FILTER" placeholder="Invoice no">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="coupon_usage_table">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Coupon</th>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Usage Date</th>
                                <th>Invoice Total</th>
                                <th>Discount</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let couponUsageRows = [];
    const reportHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    $(document).ready(() => {
        loadCouponUsageReport();
        $("#refresh_coupon_usage").on("click", loadCouponUsageReport);
        $("#COUPON_FILTER, #INVOICE_FILTER").on("keyup change", updateCouponUsageTable);
    });

    const loadCouponUsageReport = () => {
        $.ajax({
            url: "/api/cupons/coupon_usage_report",
            type: "GET",
            headers: reportHeaders,
            success: (resp) => {
                let json = JSON.parse(resp);
                couponUsageRows = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                $("#TOTAL_USAGE").text(json.SUMMARY ? json.SUMMARY.TOTAL_USAGE : 0);
                $("#TOTAL_DISCOUNT").text(formatMoney(json.SUMMARY ? json.SUMMARY.TOTAL_DISCOUNT : 0));
                updateCouponUsageTable();
            },
            error: () => {
                couponUsageRows = [];
                updateCouponUsageTable();
            }
        });
    };

    const updateCouponUsageTable = () => {
        let couponFilter = $("#COUPON_FILTER").val().toLowerCase().trim();
        let invoiceFilter = $("#INVOICE_FILTER").val().toLowerCase().trim();
        let table = $("#coupon_usage_table").DataTable();
        table.clear();

        couponUsageRows.filter((row) => {
            let coupon = (row.COUPON_CODE || "").toLowerCase();
            let invoice = (row.VCH_NO || "").toLowerCase();
            return (couponFilter === "" || coupon.includes(couponFilter)) && (invoiceFilter === "" || invoice.includes(invoiceFilter));
        }).forEach((row, index) => {
            table.row.add([
                index + 1,
                `<div class="fw-semibold">${escapeHtml(row.COUPON_CODE || "-")}</div><small class="text-muted">${escapeHtml(row.COUPON_NAME || "")}</small>`,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(row.LEDGER_NAME || "-"),
                formatDate(row.USAGE_DATE || row.INVOICE_DATE),
                formatMoney(row.GRAND_TOTAL),
                formatMoney(row.DISCOUNT_APPLIED)
            ]).draw().node();
        });
        table.draw();
    };

    const formatMoney = (value) => Number(parseFloat(value || 0)).toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const formatDate = (value) => {
        let raw = parseInt(value || 0);
        if (raw <= 0) return "-";
        if (raw < 100000000000) raw = raw * 1000;
        return new Date(raw).toLocaleDateString("en-IN", {day: "2-digit", month: "short", year: "numeric"});
    };
    const escapeHtml = (value) => $("<div>").text(value).html();
</script>
