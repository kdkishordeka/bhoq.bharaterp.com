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
    .badge-hold   { background:#fef9c3; color:#854d0e; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; }
    .badge-banned { background:#fee2e2; color:#dc2626; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:600; display:inline-block; }
    .stock-value  { text-align:right; font-weight:600; color:#1e40af; }
    .stock-qty    { text-align:right; }
    tr.row-banned td { background:#fff5f5 !important; }
    tr.row-hold   td { background:#fefce8 !important; }
</style>

<div class="page-wrapper">
 <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Hold / Banned Stock Report</h4>
                    <h6 class="text-danger">Items marked as Hold or Banned</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a id="btn-export-csv" data-bs-toggle="tooltip" data-bs-placement="top" title="Export CSV" style="cursor:pointer">
                        <img src="/assets/img/icons/excel.svg" alt="CSV">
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
                    <p>Total Items</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-hold">0</h3>
                    <p>On Hold</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-banned">0</h3>
                    <p>Banned / Inactive</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-value">0</h3>
                    <p>Stock Value (₹)</p>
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

                    <!-- Status Filter -->
                    <div class="me-2">
                        <select class="form-select" id="filter-status" style="width:160px">
                            <option value="all">All Status</option>
                            <option value="hold">On Hold Only</option>
                            <option value="banned">Banned Only</option>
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
                    <table class="table datatable" id="hold-ban-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px">#</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th class="text-end" style="width:80px">Stock</th>
                                <th class="text-end" style="width:120px">Value (₹)</th>
                                <th style="width:120px">Status</th>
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
        var headers = ['#','Item Name','Category','Brand','Stock','Value','Status'];
        var rows = [headers.join(',')];
        for (var i = 0; i < masterList.length; i++) {
            var d = masterList[i];
            var stock = parseFloat(d.CLOSING_STOCK || 0);
            var price = parseFloat(d.COST_WITHOUT_TAX_SU || d.PURCHASE_PRICE || 0);
            var value = (stock * price).toFixed(2);
            var status = d.HOLD_STATUS === 'BANNED' ? 'Banned/Inactive' : 'On Hold';
            rows.push([
                i + 1,
                '"' + (d.ITEM_NAME || '').replace(/"/g, '""') + '"',
                '"' + (d.CATEGORY_NAME || '').replace(/"/g, '""') + '"',
                '"' + (d.BRAND_NAME || '').replace(/"/g, '""') + '"',
                stock,
                value,
                status
            ].join(','));
        }
        var blob = new Blob([rows.join('\n')], { type: 'text/csv' });
        var url  = URL.createObjectURL(blob);
        var a    = document.createElement('a');
        a.href   = url;
        a.download = 'hold_ban_stock_' + new Date().toISOString().slice(0,10) + '.csv';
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
    $('#filter-status').val('all');
    $('#filter-category').val('');
    $('#filter-brand').val('');
    loadData();
};

var loadData = function() {
    var statusFilter = $('#filter-status').val();
    var category     = $('#filter-category').val() || '';
    var brand        = $('#filter-brand').val() || '';

    ['sc-total','sc-hold','sc-banned','sc-value'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.textContent = '…';
    });

    $.ajax({
        url: '/api/inventory_reports/hold_ban_stock',
        type: 'POST',
        data: {
            STATUS_FILTER: statusFilter,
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
    document.getElementById('sc-total').textContent  = (s.TOTAL_ITEMS  || 0).toLocaleString();
    document.getElementById('sc-hold').textContent   = (s.HOLD_COUNT   || 0).toLocaleString();
    document.getElementById('sc-banned').textContent = (s.BANNED_COUNT || 0).toLocaleString();
    document.getElementById('sc-value').textContent  = '₹' + parseFloat(s.TOTAL_VALUE || 0).toLocaleString('en-IN', {minimumFractionDigits: 0, maximumFractionDigits: 0});
};

var updateDataTable = function() {
    var table = $('#hold-ban-table').DataTable();
    table.clear();

    for (var i = 0; i < masterList.length; i++) {
        var d = masterList[i];

        var stock = parseFloat(d.CLOSING_STOCK || 0);
        var price = parseFloat(d.COST_WITHOUT_TAX_SU || d.PURCHASE_PRICE || 0);
        var value = (stock * price).toFixed(2);

        var badge    = '';
        var rowClass = '';
        if (d.HOLD_STATUS === 'BANNED') {
            badge    = '<span class="badge-banned">Banned / Inactive</span>';
            rowClass = 'row-banned';
        } else {
            badge    = '<span class="badge-hold">On Hold</span>';
            rowClass = 'row-hold';
        }

        var row = table.row.add([
            i + 1,
            d.ITEM_NAME || '',
            d.CATEGORY_NAME || '—',
            d.BRAND_NAME    || '—',
            '<span class="stock-qty">' + stock + '</span>',
            '<span class="stock-value">₹' + parseFloat(value).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</span>',
            badge
        ]);
        $(row.node()).addClass(rowClass);
    }
    table.draw();
};
</script>
