<?php
require view_path . "/global/head.php";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    if ($report_config[$point] == 1 || $report_config == NULL) {
        echo ' checked ' . ' value="1" ';
    } else {
        echo ' value="0" ';
    }
}
?>
<style>
    /* Urgency badges */
    .badge-critical { background:#fee2e2; color:#dc2626; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; white-space:nowrap; }
    .badge-warning  { background:#fef9c3; color:#854d0e; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; white-space:nowrap; }

    /* Row highlights */
    tr.row-critical td { background:#fff5f5 !important; }
    tr.row-warning  td { background:#fefce8 !important; }

    /* Number alignment */
    .text-shortage  { text-align:right; font-weight:700; color:#dc2626; }
    .text-stock     { text-align:right; font-weight:600; }
    .text-minlevel  { text-align:right; color:#64748b; }
    .text-value     { text-align:right; font-weight:600; color:#1e40af; }
    .text-reorder   { text-align:right; font-weight:600; color:#7c3aed; }
    .text-days      { text-align:right; font-weight:600; }
    .days-ok        { color:#16a34a; }
    .days-low       { color:#ea580c; }
    .days-zero      { color:#dc2626; font-weight:700; }

    /* Stock progress bar */
    .stock-bar-wrap { width:80px; display:inline-block; vertical-align:middle; }
    .stock-bar-bg   { background:#e5e7eb; border-radius:4px; height:6px; width:100%; }
    .stock-bar-fill { height:6px; border-radius:4px; }
    .bar-critical   { background:#dc2626; }
    .bar-warning    { background:#f59e0b; }

    /* Print styles */
    @media print {
        .page-header, .card-header, .table-top-head, .btn, select { display:none !important; }
        .row.sales-cards { display:none !important; }
        tr.row-critical td { background:#ffe4e4 !important; -webkit-print-color-adjust:exact; }
        tr.row-warning  td { background:#fefce8 !important; -webkit-print-color-adjust:exact; }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0px;border-radius:0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Min Level Stock Report</h4>
                    <h6>Items below minimum stock level — sorted by highest shortage first</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a id="btn-export-csv" data-bs-toggle="tooltip" data-bs-placement="top" title="Export CSV" style="cursor:pointer">
                        <img src="/assets/img/icons/excel.svg" alt="CSV">
                    </a>
                </li>
                <li>
                    <a id="btn-print" data-bs-toggle="tooltip" data-bs-placement="top" title="Print" style="cursor:pointer" onclick="window.print()">
                        <i class="ti ti-printer fs-16"></i>
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <!-- Summary Cards -->
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-total">0</h3>
                    <p>Items Below Min</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-critical">0</h3>
                    <p>Out of Stock (Critical)</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-shortage-val">0</h3>
                    <p>Shortage Value (₹)</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-reorder-val">0</h3>
                    <p>Reorder Value (₹)</p>
                </div>
            </div>
        </div>

        <!-- Filter Bar + Table -->
        <div class="card" style="border-radius: 0px; margin-top: 0;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set flex-wrap row-gap-2">

                    <div class="search-input me-2">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>

                    <!-- Urgency Filter -->
                    <div class="me-2">
                        <select class="form-select" id="filter-urgency" style="width:160px">
                            <option value="all">All Urgency</option>
                            <option value="critical">Critical Only</option>
                            <option value="warning">Warning Only</option>
                        </select>
                    </div>

                    <!-- Category -->
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-category" style="width:160px">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <?php } ?>

                    <!-- Brand -->
                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-brand" style="width:150px">
                            <option value="">All Brands</option>
                        </select>
                    </div>
                    <?php } ?>

                    <div class="me-2">
                        <button class="btn btn-primary btn-filter" onclick="loadData()">
                            <i class="ti ti-search me-1"></i> Search
                        </button>
                    </div>
                    <div>
                        <button class="btn btn-outline-secondary btn-reset" onclick="resetFilters()">
                            <i class="ti ti-refresh me-1"></i> Reset
                        </button>
                    </div>
                </div>

                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" class="feather-search"></i></a>
                        <form id="table_cloumns"></form>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="min-level-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px">#</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th style="width:60px">UOM</th>
                                <th class="text-end" style="width:80px">Min</th>
                                <th class="text-end" style="width:80px">Max</th>
                                <th style="width:120px">Stock Level</th>
                                <th class="text-end" style="width:80px">Shortage</th>
                                <th class="text-end" style="width:110px">Shortage ₹</th>
                                <th class="text-end" style="width:80px">Reorder Qty</th>
                                <th class="text-end" style="width:110px">Reorder ₹</th>
                                <th class="text-end" style="width:80px">Avg/Day</th>
                                <th class="text-end" style="width:80px">Days Left</th>
                                <th style="width:100px">Last Purchase</th>
                                <th style="width:110px">Urgency</th>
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
var masterList = [];

$(document).ready(function() {
    loadFilters();
    loadData();

    // CSV Export
    document.getElementById('btn-export-csv').addEventListener('click', function() {
        if (!masterList.length) { alert('No data to export.'); return; }
        var headers = ['#','Item Name','Category','UOM','Min Level','Max Level','Current Stock','Shortage','Shortage Value','Reorder Qty','Reorder Value','Avg Daily Sales','Days Remaining','Last Purchase','Urgency'];
        var rows = [headers.join(',')];
        for (var i = 0; i < masterList.length; i++) {
            var d = masterList[i];
            var lastPurchase = (d.LAST_PURCHASE_DATE && parseInt(d.LAST_PURCHASE_DATE) > 0)
                ? new Date(parseInt(d.LAST_PURCHASE_DATE) * 1000).toLocaleDateString('en-IN')
                : 'Never';
            var daysLeft = d.DAYS_REMAINING !== null && d.DAYS_REMAINING !== undefined ? d.DAYS_REMAINING : 'N/A';
            rows.push([
                i + 1,
                '"' + (d.ITEM_NAME || '').replace(/"/g, '""') + '"',
                '"' + (d.CATEGORY_NAME || '').replace(/"/g, '""') + '"',
                d.UOM || '',
                parseFloat(d.MIN_LEVEL || 0),
                parseFloat(d.MAX_LEVEL || 0),
                parseFloat(d.CLOSING_STOCK || 0),
                parseFloat(d.SHORTAGE || 0),
                parseFloat(d.SHORTAGE_VALUE || 0),
                parseFloat(d.REORDER_QTY || 0),
                parseFloat(d.REORDER_VALUE || 0),
                parseFloat(d.AVG_DAILY_SALES || 0),
                daysLeft,
                lastPurchase,
                d.URGENCY === 'CRITICAL' ? 'Critical (Out of Stock)' : 'Warning (Low Stock)'
            ].join(','));
        }
        var blob = new Blob([rows.join('\n')], { type: 'text/csv' });
        var url  = URL.createObjectURL(blob);
        var a    = document.createElement('a');
        a.href   = url;
        a.download = 'min_level_stock_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
        URL.revokeObjectURL(url);
    });
});

var loadFilters = function() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters',
        type: 'POST',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json;
            try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel   = document.getElementById('filter-category');
            var brandSel = document.getElementById('filter-brand');
            if (catSel) {
                (json.CATEGORIES || []).forEach(function(c) {
                    var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o);
                });
            }
            if (brandSel) {
                (json.BRANDS || []).forEach(function(b) {
                    var o = document.createElement('option'); o.value = b; o.textContent = b; brandSel.appendChild(o);
                });
            }
        }
    });
};

var resetFilters = function() {
    $('#filter-urgency').val('all');
    $('#filter-category').val('');
    $('#filter-brand').val('');
    loadData();
};

var loadData = function() {
    var urgency  = $('#filter-urgency').val();
    var category = $('#filter-category').val() || '';
    var brand    = $('#filter-brand').val() || '';

    ['sc-total','sc-critical','sc-shortage-val','sc-reorder-val'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.textContent = '…';
    });

    $.ajax({
        url: '/api/inventory_reports/min_level_stock',
        type: 'POST',
        data: {
            URGENCY:       urgency,
            CATEGORY_NAME: category,
            BRAND_NAME:    brand
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json;
            try { json = JSON.parse(resp); } catch(e) { return; }
            masterList = parseInt(json.SUCCESS) > 0 ? (json.RS || []) : [];
            updateSummaryCards(json.SUMMARY || {});
            updateDataTable();
        },
        error: function() {
            masterList = [];
            updateDataTable();
        }
    });
};

var updateSummaryCards = function(s) {
    document.getElementById('sc-total').textContent       = (s.TOTAL_ITEMS || 0).toLocaleString();
    document.getElementById('sc-critical').textContent    = (s.CRITICAL_COUNT || 0).toLocaleString();
    document.getElementById('sc-shortage-val').textContent= '₹' + parseFloat(s.TOTAL_SHORTAGE_VALUE || 0).toLocaleString('en-IN', {maximumFractionDigits: 0});
    document.getElementById('sc-reorder-val').textContent = '₹' + parseFloat(s.TOTAL_REORDER_VALUE  || 0).toLocaleString('en-IN', {maximumFractionDigits: 0});
};

var updateDataTable = function() {
    var table = $('#min-level-table').DataTable();
    table.clear();

    for (var i = 0; i < masterList.length; i++) {
        var d = masterList[i];

        var minLevel   = parseFloat(d.MIN_LEVEL     || 0);
        var maxLevel   = parseFloat(d.MAX_LEVEL     || 0);
        var stock      = parseFloat(d.CLOSING_STOCK || 0);
        var shortage   = parseFloat(d.SHORTAGE      || 0);
        var shortVal   = parseFloat(d.SHORTAGE_VALUE|| 0);
        var reorderQty = parseFloat(d.REORDER_QTY   || 0);
        var reorderVal = parseFloat(d.REORDER_VALUE  || 0);
        var avgDaily   = parseFloat(d.AVG_DAILY_SALES|| 0);
        var uom        = d.UOM || '';

        // Stock progress bar
        var pct = (minLevel > 0) ? Math.min(100, Math.round((stock / minLevel) * 100)) : 0;
        var barClass = (stock <= 0) ? 'bar-critical' : 'bar-warning';
        var stockBar = '<div class="stock-bar-wrap">' +
            '<div style="font-size:11px;text-align:right;font-weight:600;">' + stock + '</div>' +
            '<div class="stock-bar-bg"><div class="stock-bar-fill ' + barClass + '" style="width:' + pct + '%"></div></div>' +
            '<div style="font-size:10px;color:#94a3b8;text-align:right;">' + pct + '% of min</div>' +
            '</div>';

        // Days remaining
        var daysHtml = '';
        if (d.DAYS_REMAINING === null || d.DAYS_REMAINING === undefined || d.DAYS_REMAINING === '') {
            daysHtml = '<span class="text-muted" style="font-size:11px;">No data</span>';
        } else if (parseInt(d.DAYS_REMAINING) === 0) {
            daysHtml = '<span class="text-days days-zero">OUT</span>';
        } else if (parseInt(d.DAYS_REMAINING) <= 7) {
            daysHtml = '<span class="text-days days-low">' + d.DAYS_REMAINING + 'd</span>';
        } else {
            daysHtml = '<span class="text-days days-ok">' + d.DAYS_REMAINING + 'd</span>';
        }

        // Last purchase date
        var lastPurchase = '';
        if (d.LAST_PURCHASE_DATE && parseInt(d.LAST_PURCHASE_DATE) > 0) {
            lastPurchase = new Date(parseInt(d.LAST_PURCHASE_DATE) * 1000).toLocaleDateString('en-IN');
        } else {
            lastPurchase = '<span class="text-muted" style="font-size:11px;">Never</span>';
        }

        // Avg daily
        var avgHtml = avgDaily > 0
            ? '<span style="text-align:right;display:block;">' + avgDaily + '</span>'
            : '<span class="text-muted" style="font-size:11px;display:block;text-align:right;">—</span>';

        // Urgency badge
        var badge    = '';
        var rowClass = '';
        if (d.URGENCY === 'CRITICAL') {
            badge    = '<span class="badge-critical"><i class="ti ti-alert-triangle me-1"></i>Critical</span>';
            rowClass = 'row-critical';
        } else {
            badge    = '<span class="badge-warning"><i class="ti ti-alert-circle me-1"></i>Warning</span>';
            rowClass = 'row-warning';
        }

        var maxLevelHtml = maxLevel > 0
            ? '<span class="text-minlevel">' + maxLevel + '</span>'
            : '<span class="text-muted">—</span>';

        var row = table.row.add([
            i + 1,
            d.ITEM_NAME || '',
            d.CATEGORY_NAME || '—',
            '<span style="font-size:11px;color:#64748b;">' + uom + '</span>',
            '<span class="text-minlevel">' + minLevel + '</span>',
            maxLevelHtml,
            stockBar,
            '<span class="text-shortage">' + shortage + '</span>',
            '<span class="text-value">₹' + shortVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</span>',
            '<span class="text-reorder">' + reorderQty + '</span>',
            '<span class="text-value">₹' + reorderVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</span>',
            avgHtml,
            daysHtml,
            lastPurchase,
            badge
        ]);
        $(row.node()).addClass(rowClass);
    }
    table.draw();
};
</script>
