<?php require view_path . "/global/head.php"; ?>
<style>
    /* ─── Tab pills ─────────────────────────────────────────────────── */
    .expiry-tabs { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:0; }
    .expiry-tab  {
        padding:5px 16px; border-radius:20px; font-size:12px; font-weight:600;
        border:1.5px solid #e2e8f0; cursor:pointer; background:#fff; color:#475569;
        transition:all .18s;
    }
    .expiry-tab:hover               { border-color:#6366f1; color:#6366f1; }
    .expiry-tab.active-expired      { background:#fee2e2; border-color:#dc2626; color:#dc2626; }
    .expiry-tab.active-near30       { background:#fff1f2; border-color:#f43f5e; color:#f43f5e; }
    .expiry-tab.active-near60       { background:#fef9c3; border-color:#d97706; color:#d97706; }
    .expiry-tab.active-near90       { background:#fef3c7; border-color:#f59e0b; color:#b45309; }
    .expiry-tab.active-all          { background:#eff6ff; border-color:#3b82f6; color:#2563eb; }

    /* ─── Status badges ─────────────────────────────────────────────── */
    .badge-expired  { background:#fee2e2; color:#dc2626; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:700; display:inline-block; }
    .badge-near30   { background:#fff1f2; color:#e11d48; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:700; display:inline-block; }
    .badge-near60   { background:#fef9c3; color:#b45309; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:700; display:inline-block; }
    .badge-near90   { background:#fef3c7; color:#92400e; font-size:11px; padding:3px 10px; border-radius:20px; font-weight:700; display:inline-block; }

    /* ─── Row colours ───────────────────────────────────────────────── */
    tr.row-expired td  { background:#fffafa !important; }
    tr.row-near30  td  { background:#fff8f8 !important; }
    tr.row-near60  td  { background:#fffef0 !important; }
    tr.row-near90  td  { background:#fffdf0 !important; }

    /* ─── Days pill ─────────────────────────────────────────────────── */
    .days-pill          { border-radius:12px; font-size:11px; font-weight:700; padding:2px 9px; display:inline-block; white-space:nowrap; }
    .days-pill.expired  { background:#dc2626; color:#fff; }
    .days-pill.near30   { background:#f43f5e; color:#fff; }
    .days-pill.near60   { background:#d97706; color:#fff; }
    .days-pill.near90   { background:#f59e0b; color:#fff; }

    /* ─── Shelf-life bar ────────────────────────────────────────────── */
    .shelf-wrap  { width:80px; display:inline-block; }
    .shelf-bg    { background:#e5e7eb; border-radius:4px; height:5px; width:100%; }
    .shelf-fill  { height:5px; border-radius:4px; }
    .shelf-ok    { background:#22c55e; }
    .shelf-warn  { background:#f59e0b; }
    .shelf-crit  { background:#ef4444; }

    /* ─── Print ─────────────────────────────────────────────────────── */
    @media print {
        .page-header, .card-header, .table-top-head, .btn,
        .expiry-tabs, select, .row.sales-cards { display:none !important; }
        tr.row-expired td { background:#ffe4e4 !important; -webkit-print-color-adjust:exact; }
        tr.row-near30  td { background:#fff0f3 !important; -webkit-print-color-adjust:exact; }
        tr.row-near60  td { background:#fefce8 !important; -webkit-print-color-adjust:exact; }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0;border-radius:0;">

        <!-- ─── Page Header ─────────────────────────────────────────── -->
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Expiry Management Report</h4>
                    <h6>Track expired &amp; near-expiry stock to prevent losses</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a id="btn-export-csv" data-bs-toggle="tooltip" title="Export CSV" style="cursor:pointer">
                        <img src="/assets/img/icons/excel.svg" alt="CSV">
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" title="Print" style="cursor:pointer" onclick="window.print()">
                        <i class="ti ti-printer fs-16"></i>
                    </a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" title="Refresh" style="cursor:pointer" onclick="loadData()">
                        <i class="ti ti-refresh"></i>
                    </a>
                </li>
            </ul>
        </div>

        <!-- ─── Summary Cards ───────────────────────────────────────── -->
        <div class="row sales-cards" style="padding:0 <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0' ?> 0">
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-total">0</h3>
                    <p>Total Items Found</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-expired">0</h3>
                    <p>Expired Items</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-near">0</h3>
                    <p>Near Expiry Items</p>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-value">₹0</h3>
                    <p>At-Risk Stock Value</p>
                </div>
            </div>
        </div>

        <!-- ─── Filter + Table Card ─────────────────────────────────── -->
        <div class="card" style="border-radius:0;margin-top:0;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="d-flex flex-wrap align-items-center row-gap-2">
                    
                    <div class="search-input me-2">
                        <span class="btn-searchset"></span>
                    </div>

                    <!-- Expiry-view tabs -->
                    <div class="expiry-tabs me-3">
                        <span class="expiry-tab active-expired" id="tab-EXPIRED"   onclick="setTab('EXPIRED')">🔴 Expired</span>
                        <span class="expiry-tab" id="tab-NEAR_30" onclick="setTab('NEAR_30')">🟠 ≤ 30 Days</span>
                        <span class="expiry-tab" id="tab-NEAR_60" onclick="setTab('NEAR_60')">🟡 ≤ 60 Days</span>
                        <span class="expiry-tab" id="tab-NEAR_90" onclick="setTab('NEAR_90')">🟤 ≤ 90 Days</span>
                        <span class="expiry-tab" id="tab-ALL"     onclick="setTab('ALL')">📋 All</span>
                    </div>

                    <!-- Category -->
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-category" style="width:155px" onchange="loadData()">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <?php } ?>

                    <!-- Brand -->
                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-brand" style="width:145px" onchange="loadData()">
                            <option value="">All Brands</option>
                        </select>
                    </div>
                    <?php } ?>

                    <!-- Stock filter -->
                    <div class="me-2">
                        <select class="form-select" id="filter-stock" style="width:170px" onchange="loadData()">
                            <option value="with_stock">With Stock Only</option>
                            <option value="all">Including Zero Stock</option>
                        </select>
                    </div>

                    <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                        <i class="ti ti-refresh me-1"></i> Reset
                    </button>
                </div>

                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout"></i></a>
                        <form id="table_cloumns"></form>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="expiry-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px">#</th>
                                <th>Item Name</th>
                                <th style="width:80px">Batch No</th>
                                <th>Category</th>
                                <th style="width:50px">UOM</th>
                                <th style="width:100px">Mfg Date</th>
                                <th style="width:100px">Exp Date</th>
                                <th style="width:130px">Shelf Life</th>
                                <th style="width:110px">Days</th>
                                <th class="text-end" style="width:80px">Stock</th>
                                <th class="text-end" style="width:110px">Value (₹)</th>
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
var masterList   = [];
var currentTab   = 'EXPIRED';
var tabClasses   = { EXPIRED:'active-expired', NEAR_30:'active-near30', NEAR_60:'active-near60', NEAR_90:'active-near90', ALL:'active-all' };

/* ─── On ready ────────────────────────────────────────────────────── */
$(document).ready(function() {
    loadFilters();
    loadData();

    document.getElementById('btn-export-csv').addEventListener('click', exportCSV);
});

/* ─── Tab switching ───────────────────────────────────────────────── */
function setTab(tab) {
    currentTab = tab;
    ['EXPIRED','NEAR_30','NEAR_60','NEAR_90','ALL'].forEach(function(t) {
        var el = document.getElementById('tab-' + t);
        if (el) { el.className = 'expiry-tab' + (t === tab ? ' ' + tabClasses[t] : ''); }
    });
    loadData();
}

/* ─── Filters ─────────────────────────────────────────────────────── */
function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters',
        type: 'POST',
        headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel = document.getElementById('filter-category');
            var brandSel = document.getElementById('filter-brand');
            if (catSel)   (json.CATEGORIES || []).forEach(function(c) { var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o); });
            if (brandSel) (json.BRANDS    || []).forEach(function(b) { var o = document.createElement('option'); o.value = b; o.textContent = b; brandSel.appendChild(o); });
        }
    });
}

function resetFilters() {
    var c = document.getElementById('filter-category');
    var b = document.getElementById('filter-brand');
    var s = document.getElementById('filter-stock');
    if (c) c.value = '';
    if (b) b.value = '';
    if (s) s.value = 'with_stock';
    setTab('EXPIRED');
}

/* ─── Load data ───────────────────────────────────────────────────── */
function loadData() {
    var catEl   = document.getElementById('filter-category');
    var brandEl = document.getElementById('filter-brand');
    var stockEl = document.getElementById('filter-stock');

    ['sc-total','sc-expired','sc-near','sc-value'].forEach(function(id) {
        var el = document.getElementById(id); if (el) el.textContent = '…';
    });

    $.ajax({
        url: '/api/inventory_reports/expiry_item',
        type: 'POST',
        data: {
            EXPIRY_VIEW:   currentTab,
            CATEGORY_NAME: catEl   ? catEl.value   : '',
            BRAND_NAME:    brandEl ? brandEl.value  : '',
            STOCK_FILTER:  stockEl ? stockEl.value  : 'with_stock'
        },
        headers: { 'Authorization': 'Bearer <?= Session::getAppKey() ?>', 'mid': '<?= Session::getCompanyId() ?>', 'uid': <?= Session::getAppUserId() ?>, 'channel': 'WEB', 'request-on': Date.now() },
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e) { return; }
            masterList = parseInt(json.SUCCESS) > 0 ? (json.RS || []) : [];
            updateSummary(json.SUMMARY || {});
            buildTable();
        },
        error: function() { masterList = []; buildTable(); }
    });
}

/* ─── Summary cards ───────────────────────────────────────────────── */
function updateSummary(s) {
    document.getElementById('sc-total').textContent   = (s.TOTAL_ITEMS || 0).toLocaleString();
    document.getElementById('sc-expired').textContent = (s.EXPIRED_COUNT || 0).toLocaleString();
    document.getElementById('sc-near').textContent    = (s.NEAR_EXPIRY_COUNT || 0).toLocaleString();
    var totalVal = (parseFloat(s.EXPIRED_VALUE || 0) + parseFloat(s.NEAR_EXPIRY_VALUE || 0));
    document.getElementById('sc-value').textContent  = '₹' + totalVal.toLocaleString('en-IN', {maximumFractionDigits:0});
}

/* ─── Build DataTable ─────────────────────────────────────────────── */
function buildTable() {
    var table = $('#expiry-table').DataTable();
    table.clear();

    for (var i = 0; i < masterList.length; i++) {
        var d        = masterList[i];
        var daysDiff = parseInt(d.DAYS_DIFF || 0);
        var status   = d.EXPIRY_STATUS || 'EXPIRED';
        var stock    = parseFloat(d.CLOSING_STOCK || 0);
        var value    = parseFloat(d.STOCK_VALUE || 0);
        var pct      = d.SHELF_LIFE_PCT !== null && d.SHELF_LIFE_PCT !== undefined ? parseInt(d.SHELF_LIFE_PCT) : null;

        /* ── Expiry date ── */
        var expDateStr = '';
        if (d.EXP_DATE && parseInt(d.EXP_DATE) > 0) {
            var expDt = new Date(parseInt(d.EXP_DATE) * 1000);
            expDateStr = expDt.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
        }

        /* ── Mfg date ── */
        var mfgDateStr = '';
        if (d.MFG_DATE && parseInt(d.MFG_DATE) > 0) {
            var mfgDt = new Date(parseInt(d.MFG_DATE) * 1000);
            mfgDateStr = mfgDt.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
        } else {
            mfgDateStr = '<span class="text-muted" style="font-size:10px;">—</span>';
        }

        /* ── Shelf life bar ── */
        var shelfHtml = '';
        if (pct !== null) {
            var barClass = pct >= 100 ? 'shelf-crit' : (pct >= 75 ? 'shelf-warn' : 'shelf-ok');
            shelfHtml = '<div class="shelf-wrap">' +
                '<div style="font-size:10px;color:#64748b;margin-bottom:2px;">' + pct + '% used</div>' +
                '<div class="shelf-bg"><div class="shelf-fill ' + barClass + '" style="width:' + Math.min(pct,100) + '%;"></div></div>' +
                '</div>';
        } else {
            shelfHtml = '<span class="text-muted" style="font-size:10px;">No MFG date</span>';
        }

        /* ── Days pill ── */
        var daysPill = '';
        if (status === 'EXPIRED') {
            daysPill = '<span class="days-pill expired">Expired ' + daysDiff + 'd ago</span>';
        } else {
            var daysLeft = Math.abs(daysDiff);
            var pillClass = daysLeft <= 30 ? 'near30' : (daysLeft <= 60 ? 'near60' : 'near90');
            daysPill = '<span class="days-pill ' + pillClass + '">' + daysLeft + 'd left</span>';
        }

        /* ── Status badge ── */
        var badge = '';
        if      (status === 'EXPIRED') badge = '<span class="badge-expired"><i class="ti ti-skull me-1"></i>Expired</span>';
        else if (status === 'NEAR_30') badge = '<span class="badge-near30"><i class="ti ti-alert-triangle me-1"></i>≤ 30 Days</span>';
        else if (status === 'NEAR_60') badge = '<span class="badge-near60"><i class="ti ti-clock me-1"></i>≤ 60 Days</span>';
        else                           badge = '<span class="badge-near90"><i class="ti ti-clock me-1"></i>≤ 90 Days</span>';

        /* ── Row CSS class ── */
        var rowClass = { EXPIRED:'row-expired', NEAR_30:'row-near30', NEAR_60:'row-near60', NEAR_90:'row-near90' }[status] || '';

        /* ── Stock cell ── */
        var stockHtml = '<span style="font-weight:600;' + (stock <= 0 ? 'color:#94a3b8;' : status === 'EXPIRED' ? 'color:#dc2626;' : '') + '">' + stock + '</span>';

        /* ── Value cell ── */
        var valueHtml = value > 0
            ? '<span style="font-weight:600;color:#1e40af;">₹' + value.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) + '</span>'
            : '<span class="text-muted">—</span>';

        var row = table.row.add([
            i + 1,
            '<strong>' + (d.ITEM_NAME || '') + '</strong>' + (d.ITEM_CODE ? '<br><small class="text-muted">' + d.ITEM_CODE + '</small>' : ''),
            d.BATCH_NO ? '<code style="font-size:11px;">' + d.BATCH_NO + '</code>' : '<span class="text-muted">—</span>',
            d.CATEGORY_NAME || '—',
            '<span style="font-size:11px;color:#64748b;">' + (d.UOM || '—') + '</span>',
            mfgDateStr,
            '<span style="font-weight:600;">' + expDateStr + '</span>',
            shelfHtml,
            daysPill,
            stockHtml,
            valueHtml,
            badge
        ]);
        $(row.node()).addClass(rowClass);
    }
    table.draw();
}

/* ─── CSV Export ──────────────────────────────────────────────────── */
function exportCSV() {
    if (!masterList.length) { alert('No data to export.'); return; }
    var headers = ['#','Item Name','Item Code','Batch No','Category','UOM','Mfg Date','Exp Date','Shelf Life %','Days (±)','Stock','Stock Value (₹)','Status'];
    var rows = [headers.join(',')];
    for (var i = 0; i < masterList.length; i++) {
        var d = masterList[i];
        var expDateStr = d.EXP_DATE && parseInt(d.EXP_DATE) > 0 ? new Date(parseInt(d.EXP_DATE)*1000).toLocaleDateString('en-IN') : '';
        var mfgDateStr = d.MFG_DATE && parseInt(d.MFG_DATE) > 0 ? new Date(parseInt(d.MFG_DATE)*1000).toLocaleDateString('en-IN') : '';
        rows.push([
            i + 1,
            '"' + (d.ITEM_NAME||'').replace(/"/g,'""') + '"',
            d.ITEM_CODE || '',
            d.BATCH_NO  || '',
            '"' + (d.CATEGORY_NAME||'').replace(/"/g,'""') + '"',
            d.UOM || '',
            mfgDateStr,
            expDateStr,
            d.SHELF_LIFE_PCT !== null && d.SHELF_LIFE_PCT !== undefined ? d.SHELF_LIFE_PCT : '',
            d.DAYS_DIFF || 0,
            parseFloat(d.CLOSING_STOCK || 0),
            parseFloat(d.STOCK_VALUE   || 0),
            d.EXPIRY_STATUS || ''
        ].join(','));
    }
    var blob = new Blob([rows.join('\n')], { type: 'text/csv' });
    var url  = URL.createObjectURL(blob);
    var a    = document.createElement('a');
    a.href   = url;
    a.download = 'expiry_report_' + currentTab + '_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
    URL.revokeObjectURL(url);
}
</script>
