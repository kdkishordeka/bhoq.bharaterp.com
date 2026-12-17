<?php require view_path . "/global/head.php"; ?>
<style>
/* ─── Tax type breakdown cards ───────────────────────────── */
.bpt-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
    gap: 14px;
    margin-bottom: 10px;
}
.bpt-card {
    background: #fff;
    border-radius: 12px;
    padding: 16px 18px;
    border: 1.5px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 1px 4px rgba(0,0,0,.04);
    cursor: pointer;
    transition: all .18s;
}
.bpt-card:hover      { box-shadow: 0 4px 16px rgba(0,0,0,.10); transform: translateY(-1px); }
.bpt-card.card-active{ border-color: #6366f1; border-width: 2px; background: #f5f3ff; }
.bpt-card-icon  { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.bpt-card-label { font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; }
.bpt-card-value { font-size:22px; font-weight:800; color:#1e293b; line-height:1.2; }
.bpt-card-sub   { font-size:11px; color:#64748b; margin-top:1px; }

/* dynamic tax-type breakdown cards */
#tax-breakdown-cards { display:flex; flex-wrap:wrap; gap:12px; margin-bottom: 10px; }
.tax-type-card {
    background:#fff; border:1.5px solid #e2e8f0; border-radius:12px;
    padding:14px 18px; min-width:160px; cursor:pointer;
    transition:all .18s;
}
.tax-type-card:hover       { box-shadow:0 4px 14px rgba(0,0,0,.09); transform:translateY(-1px); }
.tax-type-card.card-active { border-color:#6366f1; background:#f5f3ff; }
.tax-type-card .ttc-label  { font-size:11px; font-weight:700; color:#6366f1; text-transform:uppercase; }
.tax-type-card .ttc-count  { font-size:20px; font-weight:800; color:#1e293b; }
.tax-type-card .ttc-value  { font-size:11px; color:#64748b; }

/* ─── Tax type pill ──────────────────────────────────────── */
.tax-pill {
    display: inline-flex; align-items:center; padding:3px 10px;
    border-radius:12px; font-size:11px; font-weight:700; white-space:nowrap;
}
.tax-gst    { background:#ede9fe; color:#6d28d9; }
.tax-vat    { background:#dbeafe; color:#1d4ed8; }
.tax-notax  { background:#f1f5f9; color:#475569; }
.tax-other  { background:#fef3c7; color:#92400e; }

/* ─── Expiry mini-pill ───────────────────────────────────── */
.exp-pill {
    display:inline-flex; padding:2px 8px; border-radius:10px;
    font-size:10px; font-weight:700; white-space:nowrap;
}
.exp-expired  { background:#fee2e2; color:#dc2626; }
.exp-critical { background:#ffedd5; color:#c2410c; }
.exp-near     { background:#fef9c3; color:#854d0e; }
.exp-good     { background:#dcfce7; color:#15803d; }
.exp-nodate   { background:#f1f5f9; color:#94a3b8; }

/* ─── Margin bar ─────────────────────────────────────────── */
.margin-bar-wrap { width:70px; height:6px; background:#e2e8f0; border-radius:3px; display:inline-block; vertical-align:middle; }
.margin-bar-fill { height:100%; border-radius:3px; background:#22c55e; }

/* ─── Shelf bar ──────────────────────────────────────────── */
.shelf-wrap { width:70px; height:6px; background:#e2e8f0; border-radius:3px; display:inline-block; vertical-align:middle; }
.shelf-fill { height:100%; border-radius:3px; }

/* ─── Active filter chip ─────────────────────────────────── */
.filter-chip {
    display:none; align-items:center; gap:6px;
    background:#eff6ff; border:1px solid #bfdbfe; border-radius:20px;
    padding:4px 12px; font-size:12px; font-weight:600; color:#1d4ed8;
}
.filter-chip.visible { display:inline-flex; }
</style>

<div class="page-wrapper">
<div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
    <div class="add-item d-flex align-items-center gap-3 flex-wrap">
        <div class="page-title">
            <h4 class="fw-bold">Batch Purchase Type Report</h4>
            <h6>Batch-tracked inventory grouped by purchase / tax classification</h6>
        </div>
    </div>
    <ul class="table-top-head">
        <li class="me-2">
            <a onclick="exportCSV()" data-bs-toggle="tooltip" title="Export CSV" style="cursor:pointer;">
                <img src="/assets/img/icons/excel.svg" alt="CSV">
            </a>
        </li>
        <li class="me-2">
            <a onclick="window.print()" data-bs-toggle="tooltip" title="Print">
                <i class="ti ti-printer"></i>
            </a>
        </li>
        <li class="me-2">
            <a onclick="loadData()" data-bs-toggle="tooltip" title="Refresh">
                <i class="ti ti-refresh"></i>
            </a>
        </li>
        <li class="me-2">
            <a data-bs-toggle="tooltip" title="Collapse" id="collapse-header">
                <i class="ti ti-chevron-up"></i>
            </a>
        </li>
    </ul>
</div>

<!-- ─── Summary Cards (static) ─────────────────────────── -->
<div class="bpt-cards" id="summary-cards" style="display:none;">
    <div class="bpt-card" id="card-all" onclick="filterByTax('')">
        <div class="bpt-card-icon" style="background:#eff6ff;">📦</div>
        <div>
            <div class="bpt-card-label">Total Batches</div>
            <div class="bpt-card-value" id="sc-total">—</div>
            <div class="bpt-card-sub">batch-tracked items</div>
        </div>
    </div>
    <div class="bpt-card" style="cursor:default;">
        <div class="bpt-card-icon" style="background:#f0fdf4;">💰</div>
        <div>
            <div class="bpt-card-label">Total Stock Value</div>
            <div class="bpt-card-value" id="sc-value" style="color:#15803d;font-size:16px;">—</div>
            <div class="bpt-card-sub">stock × cost price</div>
        </div>
    </div>
</div>

<!-- ─── Tax-type breakdown cards (dynamic) ─────────────── -->
<div id="tax-breakdown-cards" style="display:none;"></div>

<!-- ─── Filters & Table ─────────────────────────────────── -->
<div class="card" style="border-radius:0;margin-top:0;">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
            <!-- Search box -->
            <div class="search-set">
                <div class="search-input">
                    <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                </div>
            </div>

            <?php if (settings::getSetting(settings::CATEGORY)) { ?>
            <select class="form-select" id="filter-category" style="width:165px;" onchange="loadData()">
                <option value="">All Categories</option>
            </select>
            <?php } ?>

            <?php if (settings::getSetting(settings::BRAND)) { ?>
            <select class="form-select" id="filter-brand" style="width:155px;" onchange="loadData()">
                <option value="">All Brands</option>
            </select>
            <?php } ?>

            <!-- Expiry status filter (JS-side) -->
            <select class="form-select" id="filter-exp" style="width:175px;" onchange="applyLocalFilters()">
                <option value="">All Expiry Status</option>
                <option value="EXPIRED">💀 Expired</option>
                <option value="CRITICAL">🔥 Critical &lt;30d</option>
                <option value="NEAR">⚠️ Near &lt;90d</option>
                <option value="GOOD">✅ Good &gt;90d</option>
                <option value="NO_DATE">No Date Set</option>
            </select>

            <!-- With stock toggle -->
            <div class="form-check form-switch ms-1">
                <input class="form-check-input" type="checkbox" id="with-stock" checked onchange="loadData()">
                <label class="form-check-label" for="with-stock" style="font-size:12px;font-weight:600;">With Stock Only</label>
            </div>

            <!-- Active filter chip -->
            <span class="filter-chip" id="active-chip">
                <span id="chip-label"></span>
                <a onclick="filterByTax('')" style="cursor:pointer;color:#1d4ed8;font-weight:800;">✕</a>
            </span>

            <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                <i class="ti ti-x me-1"></i>Reset
            </button>
        </div>
    </div>

    <!-- Loading -->
    <div id="bpt-loading" style="display:none;padding:50px;text-align:center;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2 text-muted">Loading batch data…</div>
    </div>

    <div class="card-body p-0" id="bpt-table-wrap" style="display:none;">
        <div class="table-responsive">
            <table class="table datatable" id="bpt-table">
                <thead class="thead-light">
                    <tr>
                        <th style="width:28px">#</th>
                        <th style="width:80px">Item Code</th>
                        <th>Item Name</th>
                        <th style="width:90px">Batch No</th>
                        <th>Category</th>
                        <th style="width:40px">UOM</th>
                        <th style="width:120px">Purchase Type</th>
                        <th style="width:80px">MFG Date</th>
                        <th style="width:80px">EXP Date</th>
                        <th style="width:105px">Expiry</th>
                        <th style="width:95px">Shelf Life</th>
                        <th class="text-end" style="width:65px">Stock</th>
                        <th class="text-end" style="width:80px">MRP</th>
                        <th class="text-end" style="width:80px">Cost</th>
                        <th style="width:90px">Margin</th>
                        <th class="text-end" style="width:95px">Stock Value</th>
                    </tr>
                </thead>
                <tbody id="bpt-tbody"></tbody>
            </table>
        </div>
    </div>
</div>

</div>
<?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
/* ═══════════════════════════════════════════════════════
   State
═══════════════════════════════════════════════════════ */
var masterData   = [];
var activeTax    = '';
var bptTable;

/* ═══════════════════════════════════════════════════════
   Auth
═══════════════════════════════════════════════════════ */
function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };
}

/* ═══════════════════════════════════════════════════════
   Helpers
═══════════════════════════════════════════════════════ */
function fmtDate(ts) {
    if (!ts || parseInt(ts) <= 0) return '—';
    var d = new Date(parseInt(ts) * 1000);
    return d.toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}
function fmtMoney(v) {
    return '&#8377;' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 });
}

function taxPill(label) {
    var cls = 'tax-other';
    if (label === 'GST')    cls = 'tax-gst';
    if (label === 'VAT')    cls = 'tax-vat';
    if (label === 'No Tax') cls = 'tax-notax';
    return '<span class="tax-pill ' + cls + '">' + label + '</span>';
}

function expPill(row) {
    var d = parseInt(row.DAYS_LEFT);
    switch(row.EXP_STATUS) {
        case 'EXPIRED':  return '<span class="exp-pill exp-expired">💀 ' + Math.abs(d) + 'd ago</span>';
        case 'CRITICAL': return '<span class="exp-pill exp-critical">🔥 ' + d + 'd</span>';
        case 'NEAR':     return '<span class="exp-pill exp-near">⚠️ ' + d + 'd</span>';
        case 'GOOD':     return '<span class="exp-pill exp-good">✅ ' + d + 'd</span>';
        default:         return '<span class="exp-pill exp-nodate">No Date</span>';
    }
}

function shelfBar(pct) {
    if (pct === null || pct === undefined) return '—';
    var p   = parseInt(pct);
    var clr = p >= 90 ? '#ef4444' : p >= 70 ? '#f97316' : p >= 50 ? '#eab308' : '#22c55e';
    return '<div class="d-flex align-items-center gap-1">' +
           '<div class="shelf-wrap"><div class="shelf-fill" style="width:' + p + '%;background:' + clr + ';"></div></div>' +
           '<small style="font-size:10px;color:#64748b;">' + p + '%</small></div>';
}

function marginDisplay(row) {
    var pct = row.MARGIN_PCT;
    if (pct === null || pct === undefined) return '—';
    pct = parseFloat(pct);
    return '<div class="d-flex align-items-center gap-1">' +
           '<div class="margin-bar-wrap"><div class="margin-bar-fill" style="width:' + Math.min(100,pct) + '%;"></div></div>' +
           '<small style="font-size:10px;color:#15803d;">' + pct + '%</small></div>';
}

/* ═══════════════════════════════════════════════════════
   DataTable init
═══════════════════════════════════════════════════════ */
$(document).ready(function() {
    // The global script.js already auto-initialises any .datatable element.
    // We just retrieve the existing instance — no double-init.
    bptTable = $('#bpt-table').DataTable();

    loadFilters();
    loadData();
});

/* ═══════════════════════════════════════════════════════
   Load data
═══════════════════════════════════════════════════════ */
function loadData() {
    var catSel   = document.getElementById('filter-category');
    var brandSel = document.getElementById('filter-brand');

    var postData = {
        WITH_STOCK: document.getElementById('with-stock').checked ? '1' : '0'
    };
    if (catSel   && catSel.value)   postData.CATEGORY_NAME = catSel.value;
    if (brandSel && brandSel.value)  postData.BRAND_NAME    = brandSel.value;
    if (activeTax)                   postData.TAX_TYPE      = activeTax;

    document.getElementById('bpt-loading').style.display    = '';
    document.getElementById('bpt-table-wrap').style.display = 'none';
    document.getElementById('summary-cards').style.display  = 'none';
    document.getElementById('tax-breakdown-cards').style.display = 'none';

    $.ajax({
        url    : '/api/inventory_reports/batch_purchase_type',
        type   : 'POST',
        data   : postData,
        headers: authHeaders(),
        success: function(resp) {
            document.getElementById('bpt-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            masterData = json.RS || [];

            updateSummary(json.SUMMARY || {});
            applyLocalFilters();

            document.getElementById('bpt-table-wrap').style.display = '';
            document.getElementById('summary-cards').style.display  = 'grid';
            document.getElementById('tax-breakdown-cards').style.display = 'flex';
        },
        error: function() {
            document.getElementById('bpt-loading').style.display = 'none';
            toastr.error('Failed to load batch data.');
        }
    });
}

/* ═══════════════════════════════════════════════════════
   Summary
═══════════════════════════════════════════════════════ */
function updateSummary(s) {
    document.getElementById('sc-total').textContent = s.TOTAL_ITEMS || 0;
    document.getElementById('sc-value').innerHTML   = fmtMoney(s.TOTAL_VALUE || 0);

    // Build dynamic tax-type breakdown cards
    var wrap = document.getElementById('tax-breakdown-cards');
    wrap.innerHTML = '';
    var byTax = s.BY_TAX_TYPE || {};
    var taxIcons = { 'GST':'🧾', 'VAT':'🏷️', 'No Tax':'🚫', 'Standard':'📋' };
    Object.keys(byTax).forEach(function(label) {
        var info = byTax[label];
        var icon = taxIcons[label] || '📦';
        var card = document.createElement('div');
        card.className = 'tax-type-card' + (activeTax === label ? ' card-active' : '');
        card.setAttribute('data-tax', label);
        card.onclick = function() { filterByTax(label); };
        card.innerHTML =
            '<div class="ttc-label">' + icon + ' ' + label + '</div>' +
            '<div class="ttc-count">' + info.count + ' batches</div>' +
            '<div class="ttc-value">Value: ' + fmtMoney(info.value) + '</div>';
        wrap.appendChild(card);
    });
}

/* ═══════════════════════════════════════════════════════
   Build table rows
═══════════════════════════════════════════════════════ */
function buildTable(rows) {
    bptTable.clear();

    rows.forEach(function(row, i) {
        bptTable.row.add([
            i + 1,
            row.ITEM_CODE      || '—',
            '<strong>' + (row.ITEM_NAME || '—') + '</strong>' +
                (row.HSN_CODE ? '<br><small class="text-muted">HSN: ' + row.HSN_CODE + '</small>' : ''),
            row.BATCH_NO       ? '<code style="font-size:11px;">' + row.BATCH_NO + '</code>' : '—',
            row.CATEGORY_NAME  || '—',
            '<span style="font-size:11px;color:#64748b;">' + (row.UOM || '—') + '</span>',
            taxPill(row.PURCHASE_LABEL || 'Standard'),
            fmtDate(row.MFG_DATE),
            fmtDate(row.EXP_DATE)  || '—',
            expPill(row),
            shelfBar(row.SHELF_LIFE_PCT),
            '<span class="text-end d-block fw-bold">' + parseFloat(row.CLOSING_STOCK || 0) + '</span>',
            '<span class="text-end d-block">'         + fmtMoney(row.MRP)       + '</span>',
            '<span class="text-end d-block">'         + fmtMoney(row.COST_PRICE) + '</span>',
            marginDisplay(row),
            '<span class="text-end d-block fw-bold">' + fmtMoney(row.STOCK_VALUE) + '</span>'
        ]);
    });

    bptTable.draw();
}

/* ═══════════════════════════════════════════════════════
   Local (JS-side) filtering: expiry status
═══════════════════════════════════════════════════════ */
function applyLocalFilters() {
    var expFilter = document.getElementById('filter-exp').value;
    var filtered  = masterData;
    if (expFilter) {
        filtered = masterData.filter(function(r) { return r.EXP_STATUS === expFilter; });
    }
    buildTable(filtered);
}

/* ═══════════════════════════════════════════════════════
   Tax-type card filter (triggers server reload)
═══════════════════════════════════════════════════════ */
function filterByTax(label) {
    activeTax = label;

    // Update all tax-type card highlights
    var cards = document.querySelectorAll('.tax-type-card');
    for (var i = 0; i < cards.length; i++) {
        cards[i].classList.remove('card-active');
        if (cards[i].getAttribute('data-tax') === label) {
            cards[i].classList.add('card-active');
        }
    }

    // Update "All Batches" card
    var allCard = document.getElementById('card-all');
    if (allCard) {
        if (label === '') allCard.classList.add('card-active');
        else              allCard.classList.remove('card-active');
    }

    // Update chip
    var chip = document.getElementById('active-chip');
    if (label) {
        document.getElementById('chip-label').textContent = 'Type: ' + label;
        chip.classList.add('visible');
    } else {
        chip.classList.remove('visible');
    }

    loadData();
}

/* ═══════════════════════════════════════════════════════
   Filters
═══════════════════════════════════════════════════════ */
function loadFilters() {
    $.ajax({
        url    : '/api/inventory_reports/batch_stock_filters',
        type   : 'POST',
        headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e){ return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel   = document.getElementById('filter-category');
            var brandSel = document.getElementById('filter-brand');
            if (catSel)   (json.CATEGORIES||[]).forEach(function(c){ var o=document.createElement('option'); o.value=c; o.textContent=c; catSel.appendChild(o); });
            if (brandSel) (json.BRANDS    ||[]).forEach(function(b){ var o=document.createElement('option'); o.value=b; o.textContent=b; brandSel.appendChild(o); });
        }
    });
}

function resetFilters() {
    activeTax = '';
    var catSel   = document.getElementById('filter-category');
    var brandSel = document.getElementById('filter-brand');
    var expSel   = document.getElementById('filter-exp');
    if (catSel)   catSel.value   = '';
    if (brandSel) brandSel.value = '';
    if (expSel)   expSel.value   = '';
    document.getElementById('active-chip').classList.remove('visible');
    document.getElementById('with-stock').checked = true;
    loadData();
}

/* ═══════════════════════════════════════════════════════
   CSV Export
═══════════════════════════════════════════════════════ */
function exportCSV() {
    if (!masterData.length) { toastr.warning('No data to export'); return; }
    var rows = [['#','Item Code','Item Name','Batch No','Category','UOM','Purchase Type','MFG Date','EXP Date','Expiry Status','Days Left','Shelf Life %','Stock','MRP','Cost Price','Margin %','Stock Value']];
    masterData.forEach(function(row, i) {
        rows.push([
            i + 1,
            row.ITEM_CODE       || '',
            row.ITEM_NAME       || '',
            row.BATCH_NO        || '',
            row.CATEGORY_NAME   || '',
            row.UOM             || '',
            row.PURCHASE_LABEL  || '',
            fmtDate(row.MFG_DATE),
            fmtDate(row.EXP_DATE),
            row.EXP_STATUS      || '',
            row.DAYS_LEFT       !== null ? row.DAYS_LEFT : '',
            row.SHELF_LIFE_PCT  !== null ? row.SHELF_LIFE_PCT + '%' : '',
            parseFloat(row.CLOSING_STOCK || 0),
            parseFloat(row.MRP           || 0).toFixed(2),
            parseFloat(row.COST_PRICE    || 0).toFixed(2),
            row.MARGIN_PCT      !== null ? row.MARGIN_PCT + '%' : '',
            parseFloat(row.STOCK_VALUE   || 0).toFixed(2)
        ]);
    });
    var csv = rows.map(function(r) {
        return r.map(function(c){ return '"' + String(c).replace(/"/g,'""') + '"'; }).join(',');
    }).join('\r\n');
    var blob = new Blob([csv], { type:'text/csv' });
    var a    = document.createElement('a');
    a.href   = URL.createObjectURL(blob);
    a.download = 'batch_purchase_type_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}
</script>
