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
    /* Severity badges */
    .badge-severe  { background:#fee2e2; color:#dc2626; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; white-space:nowrap; }
    .badge-moderate{ background:#fef9c3; color:#854d0e; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; white-space:nowrap; }
    .badge-slow    { background:#f3e8ff; color:#7c3aed; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; white-space:nowrap; }

    /* Row highlights */
    tr.row-severe   td { background:#fff5f5 !important; }
    tr.row-moderate td { background:#fefce8 !important; }
    tr.row-slow     td { background:#faf5ff !important; }

    /* Number alignment */
    .text-excess   { text-align:right; font-weight:700; color:#dc2626; }
    .text-stock    { text-align:right; font-weight:600; }
    .text-maxlevel { text-align:right; color:#64748b; }
    .text-value    { text-align:right; font-weight:600; color:#1e40af; }
    .text-days     { text-align:right; font-weight:600; }
    .days-long     { color:#dc2626; }
    .days-medium   { color:#ea580c; }
    .days-short    { color:#16a34a; }

    /* Stock progress bar */
    .stock-bar-wrap { width:90px; display:inline-block; vertical-align:middle; }
    .stock-bar-bg   { background:#e5e7eb; border-radius:4px; height:6px; width:100%; }
    .stock-bar-fill { height:6px; border-radius:4px; }
    .bar-over       { background:#dc2626; }

    @media print {
        .page-header, .card-header, .table-top-head, .btn, select { display:none !important; }
        .row.sales-cards { display:none !important; }
        tr.row-severe   td { background:#ffe4e4 !important; -webkit-print-color-adjust:exact; }
        tr.row-moderate td { background:#fefce8 !important; -webkit-print-color-adjust:exact; }
        tr.row-slow     td { background:#faf5ff !important; -webkit-print-color-adjust:exact; }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0px;border-radius:0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Max Level Stock Report (Overstock)</h4>
                    <h6>Items exceeding maximum stock level — sorted by highest excess first</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a id="btn-export-csv" data-bs-toggle="tooltip" data-bs-placement="top" title="Export CSV" style="cursor:pointer">
                        <img src="/assets/img/icons/excel.svg" alt="CSV">
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Print" style="cursor:pointer" onclick="window.print()">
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
                    <p>Overstocked Items</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-slow">0</h3>
                    <p>No Sales (Last 90 Days)</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-excess-qty">0</h3>
                    <p>Total Excess Qty</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-excess-val">0</h3>
                    <p>Excess Stock Value (₹)</p>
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
                    <table class="table datatable" id="max-level-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px">#</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th style="width:55px">UOM</th>
                                <th class="text-end" style="width:80px">Min Level</th>
                                <th class="text-end" style="width:80px">Max Level</th>
                                <th style="width:130px">Stock Level</th>
                                <th class="text-end" style="width:80px">Excess Qty</th>
                                <th class="text-end" style="width:110px">Excess Value</th>
                                <th class="text-end" style="width:80px">Avg/Day</th>
                                <th class="text-end" style="width:90px">Days to Clear</th>
                                <th style="width:100px">Last Sale</th>
                                <th style="width:110px">Status</th>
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
        var headers = ['#','Item Name','Category','UOM','Min Level','Max Level','Current Stock','Excess Qty','Excess Value','Avg Daily Sales','Days to Clear','Last Sale','Status'];
        var rows = [headers.join(',')];
        for (var i = 0; i < masterList.length; i++) {
            var d = masterList[i];
            var lastSale = (d.LAST_SALE_DATE && parseInt(d.LAST_SALE_DATE) > 0)
                ? new Date(parseInt(d.LAST_SALE_DATE) * 1000).toLocaleDateString('en-IN')
                : 'Never';
            var dtc = (d.DAYS_TO_CLEAR !== null && d.DAYS_TO_CLEAR !== undefined && d.DAYS_TO_CLEAR !== '') ? d.DAYS_TO_CLEAR : 'N/A';
            var status = getSeverityLabel(d);
            rows.push([
                i + 1,
                '"' + (d.ITEM_NAME || '').replace(/"/g, '""') + '"',
                '"' + (d.CATEGORY_NAME || '').replace(/"/g, '""') + '"',
                d.UOM || '',
                parseFloat(d.MIN_LEVEL || 0),
                parseFloat(d.MAX_LEVEL || 0),
                parseFloat(d.CLOSING_STOCK || 0),
                parseFloat(d.EXCESS_QTY || 0),
                parseFloat(d.EXCESS_VALUE || 0),
                parseFloat(d.AVG_DAILY_SALES || 0),
                dtc,
                lastSale,
                status
            ].join(','));
        }
        var blob = new Blob([rows.join('\n')], { type: 'text/csv' });
        var url  = URL.createObjectURL(blob);
        var a    = document.createElement('a');
        a.href   = url;
        a.download = 'max_level_stock_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
        URL.revokeObjectURL(url);
    });
});

var getSeverityLabel = function(d) {
    var avgDaily = parseFloat(d.AVG_DAILY_SALES || 0);
    var dtc = d.DAYS_TO_CLEAR;
    if (avgDaily === 0) return 'No Sales (Slow Moving)';
    if (dtc !== null && dtc !== undefined && parseInt(dtc) > 90) return 'Severe (>90 days)';
    return 'Moderate';
};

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
    $('#filter-category').val('');
    $('#filter-brand').val('');
    loadData();
};

var loadData = function() {
    var category = $('#filter-category').val() || '';
    var brand    = $('#filter-brand').val() || '';

    ['sc-total','sc-slow','sc-excess-qty','sc-excess-val'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.textContent = '…';
    });

    $.ajax({
        url: '/api/inventory_reports/max_level_stock',
        type: 'POST',
        data: {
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
    document.getElementById('sc-total').textContent     = (s.TOTAL_ITEMS || 0).toLocaleString();
    document.getElementById('sc-slow').textContent      = (s.SLOW_MOVING || 0).toLocaleString();
    document.getElementById('sc-excess-qty').textContent= parseFloat(s.TOTAL_EXCESS_QTY || 0).toLocaleString('en-IN', {maximumFractionDigits: 2});
    document.getElementById('sc-excess-val').textContent= '₹' + parseFloat(s.TOTAL_EXCESS_VALUE || 0).toLocaleString('en-IN', {maximumFractionDigits: 0});
};

var updateDataTable = function() {
    var table = $('#max-level-table').DataTable();
    table.clear();

    for (var i = 0; i < masterList.length; i++) {
        var d = masterList[i];

        var minLevel   = parseFloat(d.MIN_LEVEL     || 0);
        var maxLevel   = parseFloat(d.MAX_LEVEL     || 0);
        var stock      = parseFloat(d.CLOSING_STOCK || 0);
        var excessQty  = parseFloat(d.EXCESS_QTY    || 0);
        var excessVal  = parseFloat(d.EXCESS_VALUE  || 0);
        var avgDaily   = parseFloat(d.AVG_DAILY_SALES || 0);
        var uom        = d.UOM || '';

        // Stock progress bar — shows how far over max the stock is
        var pct = (maxLevel > 0) ? Math.min(200, Math.round((stock / maxLevel) * 100)) : 100;
        var stockBar = '<div class="stock-bar-wrap">' +
            '<div style="font-size:11px;text-align:right;font-weight:600;color:#dc2626;">' + stock + '</div>' +
            '<div class="stock-bar-bg"><div class="stock-bar-fill bar-over" style="width:100%"></div></div>' +
            '<div style="font-size:10px;color:#94a3b8;text-align:right;">' + pct + '% of max</div>' +
            '</div>';

        // Days to clear
        var dtcHtml = '';
        if (d.DAYS_TO_CLEAR === null || d.DAYS_TO_CLEAR === undefined || d.DAYS_TO_CLEAR === '') {
            dtcHtml = '<span class="text-muted" style="font-size:11px;">No sales</span>';
        } else if (parseInt(d.DAYS_TO_CLEAR) > 90) {
            dtcHtml = '<span class="text-days days-long">' + d.DAYS_TO_CLEAR + 'd</span>';
        } else if (parseInt(d.DAYS_TO_CLEAR) > 30) {
            dtcHtml = '<span class="text-days days-medium">' + d.DAYS_TO_CLEAR + 'd</span>';
        } else {
            dtcHtml = '<span class="text-days days-short">' + d.DAYS_TO_CLEAR + 'd</span>';
        }

        // Last sale date
        var lastSale = '';
        if (d.LAST_SALE_DATE && parseInt(d.LAST_SALE_DATE) > 0) {
            lastSale = new Date(parseInt(d.LAST_SALE_DATE) * 1000).toLocaleDateString('en-IN');
        } else {
            lastSale = '<span class="text-muted" style="font-size:11px;">Never</span>';
        }

        // Avg daily
        var avgHtml = avgDaily > 0
            ? '<span style="text-align:right;display:block;">' + avgDaily + '</span>'
            : '<span class="text-muted" style="font-size:11px;display:block;text-align:right;">—</span>';

        // Status badge + row class
        var badge    = '';
        var rowClass = '';
        if (avgDaily === 0) {
            badge    = '<span class="badge-slow"><i class="ti ti-trending-down me-1"></i>No Sales</span>';
            rowClass = 'row-slow';
        } else if (d.DAYS_TO_CLEAR !== null && parseInt(d.DAYS_TO_CLEAR) > 90) {
            badge    = '<span class="badge-severe"><i class="ti ti-alert-triangle me-1"></i>Severe</span>';
            rowClass = 'row-severe';
        } else {
            badge    = '<span class="badge-moderate"><i class="ti ti-alert-circle me-1"></i>Moderate</span>';
            rowClass = 'row-moderate';
        }

        var minHtml = minLevel > 0
            ? '<span class="text-maxlevel">' + minLevel + '</span>'
            : '<span class="text-muted">—</span>';

        var row = table.row.add([
            i + 1,
            d.ITEM_NAME || '',
            d.CATEGORY_NAME || '—',
            '<span style="font-size:11px;color:#64748b;">' + uom + '</span>',
            minHtml,
            '<span class="text-maxlevel">' + maxLevel + '</span>',
            stockBar,
            '<span class="text-excess">' + excessQty + '</span>',
            '<span class="text-value">₹' + excessVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</span>',
            avgHtml,
            dtcHtml,
            lastSale,
            badge
        ]);
        $(row.node()).addClass(rowClass);
    }
    table.draw();
};
</script>
