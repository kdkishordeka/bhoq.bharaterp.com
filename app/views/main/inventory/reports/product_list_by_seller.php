<?php require view_path . "/global/head.php"; ?>
<style>
/* ─── Summary Cards ─────────────────────────────────────── */
.pbs-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 14px;
    margin-bottom: 10px;
}
.pbs-card {
    background:#fff; border-radius:12px; padding:14px 16px;
    border:1.5px solid #e2e8f0;
    display:flex; align-items:center; gap:12px;
    box-shadow:0 1px 4px rgba(0,0,0,.04);
    cursor:default; transition:all .18s;
}
.pbs-card:hover       { box-shadow:0 4px 14px rgba(0,0,0,.09); transform:translateY(-1px); }
.pbs-card-icon  { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
.pbs-card-label { font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; letter-spacing:.4px; }
.pbs-card-value { font-size:20px; font-weight:800; color:#1e293b; line-height:1.2; }
.pbs-card-sub   { font-size:10px; color:#64748b; }

/* ─── Tabs ─────────────────────────────────────────────── */
.pbs-tabs { display:flex; gap:0; border-bottom:2px solid #e2e8f0; padding:0 0; background:#fff; }
.pbs-tab  {
    padding:9px 20px; font-size:13px; font-weight:600; color:#64748b;
    border-bottom:3px solid transparent; margin-bottom:-2px; cursor:pointer; transition:all .18s;
    display:flex; align-items:center; gap:7px;
}
.pbs-tab:hover          { color:#6366f1; }
.pbs-tab.pbs-tab-active { color:#6366f1; border-bottom-color:#6366f1; }
.pbs-tab-badge {
    background:#e0e7ff; color:#4338ca; border-radius:10px;
    font-size:10px; font-weight:700; padding:2px 7px; min-width:22px; text-align:center;
}
.pbs-tab.pbs-tab-active .pbs-tab-badge { background:#6366f1; color:#fff; }
.pbs-tab-badge.badge-amber              { background:#fde68a; color:#92400e; }
.pbs-tab.pbs-tab-active .badge-amber   { background:#f59e0b; color:#fff; }

/* ─── Tab panels ──────────────────────────────────────── */
.pbs-panel { display:none; }
.pbs-panel.active { display:block; }

/* ─── Seller pill ─────────────────────────────────────── */
.seller-pill {
    display:inline-flex; padding:2px 9px; border-radius:10px;
    font-size:11px; font-weight:700; background:#ede9fe; color:#6d28d9; white-space:nowrap;
}

/* ─── Filter chip ─────────────────────────────────────── */
.filter-chip {
    display:none; align-items:center; gap:6px;
    background:#eff6ff; border:1px solid #bfdbfe; border-radius:20px;
    padding:4px 12px; font-size:12px; font-weight:600; color:#1d4ed8;
}
.filter-chip.visible { display:inline-flex; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0px;border-radius:0px;">

        <!-- ── Page Header ───────────────────────────────── -->
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex align-items-center gap-3 flex-wrap">
                <div class="page-title">
                    <h4 class="fw-bold">Product List by Seller</h4>
                    <h6>View items purchased from vendors &amp; products with no purchase history</h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a onclick="exportCSV()" class="btn btn-outline-success btn-sm" style="cursor:pointer;">
                        <i class="ti ti-table-export me-1"></i> Export CSV
                    </a>
                </div>
            </div>
        </div>

        <!-- ── Summary Cards ─────────────────────────────── -->
        <div class="pbs-cards" id="summary-cards" style="display:none;">
            <div class="pbs-card">
                <div class="pbs-card-icon" style="background:#eff6ff;">📦</div>
                <div>
                    <div class="pbs-card-label">Purchased Items</div>
                    <div class="pbs-card-value" id="sc-total">—</div>
                    <div class="pbs-card-sub">item-seller pairs</div>
                </div>
            </div>
            <div class="pbs-card">
                <div class="pbs-card-icon" style="background:#dcfce7;">🏪</div>
                <div>
                    <div class="pbs-card-label">Unique Sellers</div>
                    <div class="pbs-card-value" id="sc-sellers">—</div>
                    <div class="pbs-card-sub">active vendors</div>
                </div>
            </div>
            <div class="pbs-card">
                <div class="pbs-card-icon" style="background:#fef9c3;">💰</div>
                <div>
                    <div class="pbs-card-label">Total Purchase Value</div>
                    <div class="pbs-card-value" id="sc-value">—</div>
                    <div class="pbs-card-sub">all time</div>
                </div>
            </div>
            <div class="pbs-card">
                <div class="pbs-card-icon" style="background:#fef3c7;">🆕</div>
                <div>
                    <div class="pbs-card-label">No Purchase History</div>
                    <div class="pbs-card-value" id="sc-new">—</div>
                    <div class="pbs-card-sub">never purchased</div>
                </div>
            </div>
        </div>

        <!-- ── Loading ───────────────────────────────────── -->
        <div id="pbs-loading" class="text-center py-5" style="display:none;">
            <div class="spinner-border text-primary" role="status"></div>
            <div class="mt-2 text-muted small">Loading…</div>
        </div>

        <!-- ── Main Card ─────────────────────────────────── -->
        <div class="card" style="border-radius:0;margin-bottom:0;" id="pbs-main" style="display:none;">

            <!-- Card header: tabs + filters (matching product_list_with_mnf_com style) -->
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <!-- DataTable search injection point -->
                    <div class="search-set">
                        <div class="search-input">
                            <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                        </div>
                    </div>

                    <select class="form-select" id="filter-category" style="width:160px;" onchange="loadData()">
                        <option value="">All Categories</option>
                    </select>

                    <select class="form-select" id="filter-brand" style="width:145px;" onchange="loadData()">
                        <option value="">All Brands</option>
                    </select>

                    <select class="form-select" id="filter-seller" style="width:185px;" onchange="onSellerChange()">
                        <option value="">All Sellers</option>
                    </select>

                    <span class="filter-chip" id="active-chip">
                        <span id="chip-label"></span>
                        <a onclick="clearSeller()" style="cursor:pointer;font-weight:800;">✕</a>
                    </span>

                    <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                        <i class="ti ti-x me-1"></i> Reset
                    </button>
                </div>
            </div>

            <!-- Tab bar -->
            <div class="pbs-tabs">
                <div class="pbs-tab pbs-tab-active" id="tab-btn-1" onclick="switchTab(1)">
                    🏪 Purchased Items
                    <span class="pbs-tab-badge" id="tab-badge-1">0</span>
                </div>
                <div class="pbs-tab" id="tab-btn-2" onclick="switchTab(2)">
                    🆕 No Purchase History
                    <span class="pbs-tab-badge badge-amber" id="tab-badge-2">0</span>
                </div>
            </div>

            <!-- ── Tab 1: Purchased Items ── -->
            <div class="pbs-panel active card-body p-0" id="panel-1">
                <div class="table-responsive">
                    <table class="table" id="tbl-purchased">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28px">#</th>
                                <th style="width:85px">Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Seller / Vendor</th>
                                <th class="text-center" style="width:65px">Invoices</th>
                                <th class="text-end"    style="width:90px">Qty Purchased</th>
                                <th class="text-end"    style="width:95px">Purchase Value</th>
                                <th class="text-end"    style="width:95px">Total Amount</th>
                                <th style="width:95px">Last Purchase</th>
                                <th class="text-end"    style="width:80px">Stock</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- ── Tab 2: No Purchase History ── -->
            <div class="pbs-panel card-body p-0" id="panel-2">
                <div class="table-responsive">
                    <table class="table" id="tbl-new">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28px">#</th>
                                <th style="width:85px">Item Code</th>
                                <th>Item Name</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th style="width:65px">Unit</th>
                                <th class="text-end" style="width:80px">Stock</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

        </div><!-- /.card#pbs-main -->

    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
/* ─── State ──────────────────────────────────── */
var purchasedData = [];
var newData       = [];
var activeSeller  = '';
var dtPurchased, dtNew;
var activeTab = 1;

/* ─── Auth headers ───────────────────────────── */
function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB', 'request-on': Date.now()
    };
}

/* ─── Helpers ────────────────────────────────── */
function fmtMoney(v) {
    return '&#8377;' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 });
}
function fmtNum(v, d) {
    return parseFloat(v || 0).toLocaleString('en-IN', { maximumFractionDigits: d !== undefined ? d : 3 });
}
function fmtDate(ts) {
    if (!ts || parseInt(ts) <= 0) return '—';
    return new Date(parseInt(ts)*1000).toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}

/* ─── Init ───────────────────────────────────── */
$(document).ready(function () {
    dtPurchased = $('#tbl-purchased').DataTable({
        pageLength : 25,
        order      : [],
        language   : {
            search: ' ', sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search item / seller…',
            info: '_START_ – _END_ of _TOTAL_ items',
            paginate: { next: '<i class="fa fa-angle-right"></i>', previous: '<i class="fa fa-angle-left"></i>' }
        },
        sDom: 'fBtlpi',
        initComplete: function() {
            $('.dataTables_filter').first().appendTo('.search-input');
        }
    });

    dtNew = $('#tbl-new').DataTable({
        pageLength : 25,
        order      : [],
        language   : {
            search: ' ', sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search item…',
            info: '_START_ – _END_ of _TOTAL_ items',
            paginate: { next: '<i class="fa fa-angle-right"></i>', previous: '<i class="fa fa-angle-left"></i>' }
        },
        sDom: 'fBtlpi'
    });

    loadFilters();
    loadData();
});

/* ─── Tab switch ─────────────────────────────── */
function switchTab(n) {
    activeTab = n;
    [1,2].forEach(function(i) {
        document.getElementById('tab-btn-' + i).classList.toggle('pbs-tab-active', i === n);
        document.getElementById('panel-'   + i).classList.toggle('active',         i === n);
    });
    if (n === 1) dtPurchased.columns.adjust().draw(false);
    if (n === 2) dtNew.columns.adjust().draw(false);
}

/* ─── Load filter dropdowns ──────────────────── */
function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters', type: 'POST', headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel = document.getElementById('filter-category');
            var brSel  = document.getElementById('filter-brand');
            (json.CATEGORIES || []).forEach(function(c) {
                var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o);
            });
            (json.BRANDS || []).forEach(function(b) {
                var o = document.createElement('option'); o.value = b; o.textContent = b; brSel.appendChild(o);
            });
        }
    });
}

/* ─── Load data ──────────────────────────────── */
function loadData() {
    var post = {};
    var cat   = document.getElementById('filter-category').value;
    var brand = document.getElementById('filter-brand').value;
    if (cat)          post.CATEGORY_NAME = cat;
    if (brand)        post.BRAND_NAME    = brand;
    if (activeSeller) post.SELLER_NAME   = activeSeller;

    document.getElementById('pbs-loading').style.display   = '';
    document.getElementById('pbs-main').style.display      = 'none';
    document.getElementById('summary-cards').style.display = 'none';

    $.ajax({
        url: '/api/inventory_reports/product_list_by_seller',
        type: 'POST', data: post, headers: authHeaders(),
        success: function(resp) {
            document.getElementById('pbs-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            if (parseInt(json.SUCCESS) !== 1) {
                toastr.error(json.MESSAGE || 'Failed to load data.');
                document.getElementById('pbs-main').style.display = '';
                return;
            }
            var rs        = json.RS || [];
            purchasedData = rs.filter(function(r) { return r.ITEM_STATUS === 'PURCHASED'; });
            newData       = rs.filter(function(r) { return r.ITEM_STATUS === 'NEW'; });

            updateSummary(json.SUMMARY || {});
            buildPurchasedTable();
            buildNewTable();

            document.getElementById('pbs-main').style.display      = '';
            document.getElementById('summary-cards').style.display  = 'grid';
        },
        error: function() {
            document.getElementById('pbs-loading').style.display = 'none';
            document.getElementById('pbs-main').style.display    = '';
            toastr.error('Failed to load seller data.');
        }
    });
}

/* ─── Summary ────────────────────────────────── */
function updateSummary(s) {
    document.getElementById('sc-total').textContent   = (s.TOTAL_ITEMS   || 0).toLocaleString();
    document.getElementById('sc-sellers').textContent = (s.TOTAL_SELLERS || 0).toLocaleString();
    document.getElementById('sc-value').innerHTML     = fmtMoney(s.TOTAL_PUR_VALUE || 0);
    document.getElementById('sc-new').textContent     = (s.TOTAL_NEW_ITEMS || 0).toLocaleString();

    document.getElementById('tab-badge-1').textContent = purchasedData.length;
    document.getElementById('tab-badge-2').textContent = newData.length;

    // Rebuild seller dropdown
    var sel  = document.getElementById('filter-seller');
    var prev = activeSeller;
    sel.innerHTML = '<option value="">All Sellers</option>';
    var byS = s.BY_SELLER || {};
    Object.keys(byS).sort().forEach(function(name) {
        var o = document.createElement('option');
        o.value = name;
        o.textContent = name + ' (' + byS[name].ITEM_COUNT + ' items)';
        sel.appendChild(o);
    });
    sel.value = prev || '';
}

/* ─── Tab 1: Purchased DataTable ─────────────── */
function buildPurchasedTable() {
    dtPurchased.clear();
    purchasedData.forEach(function(r, i) {
        var purVal = parseFloat(r.TOTAL_PURCHASE_VALUE || 0);
        var total  = parseFloat(r.TOTAL_AMOUNT || 0);
        var qty    = parseFloat(r.TOTAL_QTY_PURCHASED || 0);
        var stock  = parseFloat(r.CURRENT_STOCK || 0);
        var invCnt = parseInt(r.INVOICE_COUNT || 0);

        dtPurchased.row.add([
            i + 1,
            '<code style="font-size:11px;">' + (r.ITEM_CODE || '—') + '</code>',
            '<strong>' + (r.ITEM_NAME || '—') + '</strong>' +
                (r.BRAND_NAME ? '<br><small class="text-muted">' + r.BRAND_NAME + '</small>' : ''),
            r.CATEGORY_NAME || '—',
            '<span class="seller-pill">🏪 ' + (r.SELLER_NAME || '—') + '</span>',
            '<span class="text-center d-block fw-semibold">' + invCnt + '</span>',
            '<span class="text-end d-block fw-bold">' + fmtNum(qty) + ' <small style="color:#94a3b8;">' + (r.UNIT || '') + '</small></span>',
            '<span class="text-end d-block">' + fmtMoney(purVal) + '</span>',
            '<span class="text-end d-block fw-bold">' + fmtMoney(total) + '</span>',
            '<span style="font-size:11px;">' + fmtDate(r.LAST_PURCHASE_DATE) + '</span>',
            '<span class="text-end d-block' + (stock <= 0 ? ' text-danger fw-bold' : '') + '">' + fmtNum(stock, 2) + '</span>'
        ]);
    });
    dtPurchased.draw();
}

/* ─── Tab 2: New items DataTable ─────────────── */
function buildNewTable() {
    dtNew.clear();
    newData.forEach(function(r, i) {
        var stock = parseFloat(r.CURRENT_STOCK || 0);
        dtNew.row.add([
            i + 1,
            '<code style="font-size:11px;">' + (r.ITEM_CODE || '—') + '</code>',
            '<strong>' + (r.ITEM_NAME || '—') + '</strong>',
            r.CATEGORY_NAME || '—',
            r.BRAND_NAME    || '—',
            '<span style="font-size:11px;color:#64748b;">' + (r.UNIT || '—') + '</span>',
            '<span class="text-end d-block' + (stock <= 0 ? ' text-danger fw-bold' : '') + '">' + fmtNum(stock, 2) + '</span>'
        ]);
    });
    dtNew.draw();
}

/* ─── Seller filter ──────────────────────────── */
function onSellerChange() {
    activeSeller = document.getElementById('filter-seller').value;
    if (activeSeller) {
        document.getElementById('chip-label').textContent = 'Seller: ' + activeSeller;
        document.getElementById('active-chip').classList.add('visible');
    } else {
        document.getElementById('active-chip').classList.remove('visible');
    }
    loadData();
}

function clearSeller() {
    activeSeller = '';
    document.getElementById('filter-seller').value = '';
    document.getElementById('active-chip').classList.remove('visible');
    loadData();
}

/* ─── Reset all ──────────────────────────────── */
function resetFilters() {
    activeSeller = '';
    ['filter-category','filter-brand','filter-seller'].forEach(function(id) {
        document.getElementById(id).value = '';
    });
    document.getElementById('active-chip').classList.remove('visible');
    loadData();
}

/* ─── CSV Export (active tab) ────────────────── */
function exportCSV() {
    var data, headers, filename;
    if (activeTab === 1) {
        if (!purchasedData.length) { toastr.warning('No data to export.'); return; }
        headers  = ['#','Item Code','Item Name','Category','Brand','Seller','Invoices','Qty Purchased','Purchase Value','Total Amount','Last Purchase','Stock'];
        filename = 'purchased_by_seller_' + new Date().toISOString().slice(0,10) + '.csv';
        data     = purchasedData.map(function(r, i) { return [
            i+1, r.ITEM_CODE||'', r.ITEM_NAME||'', r.CATEGORY_NAME||'', r.BRAND_NAME||'',
            r.SELLER_NAME||'', parseInt(r.INVOICE_COUNT||0),
            parseFloat(r.TOTAL_QTY_PURCHASED||0).toFixed(3),
            parseFloat(r.TOTAL_PURCHASE_VALUE||0).toFixed(2),
            parseFloat(r.TOTAL_AMOUNT||0).toFixed(2),
            fmtDate(r.LAST_PURCHASE_DATE),
            parseFloat(r.CURRENT_STOCK||0).toFixed(3)
        ]; });
    } else {
        if (!newData.length) { toastr.warning('No data to export.'); return; }
        headers  = ['#','Item Code','Item Name','Category','Brand','Unit','Stock'];
        filename = 'no_purchase_items_' + new Date().toISOString().slice(0,10) + '.csv';
        data     = newData.map(function(r, i) { return [
            i+1, r.ITEM_CODE||'', r.ITEM_NAME||'', r.CATEGORY_NAME||'', r.BRAND_NAME||'',
            r.UNIT||'', parseFloat(r.CURRENT_STOCK||0).toFixed(3)
        ]; });
    }
    var rows = [headers].concat(data);
    var csv  = rows.map(function(r) {
        return r.map(function(c) { return '"' + String(c).replace(/"/g,'""') + '"'; }).join(',');
    }).join('\r\n');
    var blob = new Blob([csv], { type:'text/csv' });
    var a    = document.createElement('a');
    a.href   = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
}
</script>
