<?php require view_path . "/global/head.php"; ?>
<style>
/* ── Summary Cards ──────────────────────────────────────── */
.gst-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    margin-bottom: 10px;
}
.gst-card {
    background:#fff; border-radius:12px; padding:14px 18px;
    border:1.5px solid #e2e8f0; display:flex; align-items:center;
    gap:14px; box-shadow:0 1px 4px rgba(0,0,0,.04); transition:all .18s;
}
.gst-card:hover { box-shadow:0 4px 16px rgba(0,0,0,.10); transform:translateY(-1px); }
.gst-card-icon  { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.gst-card-label { font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; }
.gst-card-value { font-size:18px; font-weight:800; color:#1e293b; line-height:1.2; }
.gst-card-sub   { font-size:10px; color:#64748b; }

/* ── GST Slab cards (dynamic) ───────────────────────────── */
#slab-cards { display:flex; flex-wrap:wrap; gap:12px; margin-bottom: 10px; }
.slab-card {
    background:#fff; border:1.5px solid #e2e8f0; border-radius:12px;
    padding:12px 16px; min-width:150px; cursor:pointer; transition:all .18s;
}
.slab-card:hover       { box-shadow:0 4px 12px rgba(0,0,0,.08); transform:translateY(-1px); }
.slab-card.card-active { border-color:#6366f1; background:#f5f3ff; }
.slab-pct   { font-size:22px; font-weight:900; color:#6366f1; }
.slab-label { font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; }
.slab-tax   { font-size:12px; color:#475569; font-weight:600; margin-top:4px; }
.slab-taxable { font-size:11px; color:#64748b; }

/* ── Vch type tabs ──────────────────────────────────────── */
.vch-tabs { display:flex; gap:0; border-bottom:2px solid #e2e8f0; padding:0 24px; background:#fff; }
.vch-tab  {
    padding:9px 22px; font-size:13px; font-weight:600; color:#64748b;
    border-bottom:3px solid transparent; margin-bottom:-2px;
    cursor:pointer; transition:all .18s; display:flex; align-items:center; gap:7px;
}
.vch-tab:hover        { color:#6366f1; }
.vch-tab.active       { color:#6366f1; border-bottom-color:#6366f1; }
.vch-tab .vt-badge {
    background:#e0e7ff; color:#4338ca; border-radius:10px;
    font-size:10px; font-weight:700; padding:2px 7px; min-width:22px; text-align:center;
}
.vch-tab.active .vt-badge { background:#6366f1; color:#fff; }

/* ── HSN pill ───────────────────────────────────────────── */
.hsn-pill {
    display:inline-flex; padding:2px 9px; border-radius:8px;
    font-size:11px; font-weight:700; background:#f1f5f9; color:#334155;
    font-family: monospace;
}

/* ── GST % badge ────────────────────────────────────────── */
.gst-badge {
    display:inline-flex; padding:2px 9px; border-radius:10px;
    font-size:11px; font-weight:800; white-space:nowrap;
}
.gst-0   { background:#f1f5f9; color:#64748b; }
.gst-5   { background:#dbeafe; color:#1d4ed8; }
.gst-12  { background:#ede9fe; color:#6d28d9; }
.gst-18  { background:#fef9c3; color:#854d0e; }
.gst-28  { background:#fee2e2; color:#dc2626; }
.gst-def { background:#f0fdf4; color:#15803d; }

/* ── Filter chip ────────────────────────────────────────── */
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
            <h4 class="fw-bold">GST / Tax Summary Report</h4>
            <h6>Purchase &amp; Sale tax breakup by HSN code and GST slab — for filing &amp; compliance</h6>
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
    </ul>
</div>

<!-- ── Summary Cards ──────────────────────────────────────── -->
<div class="gst-cards" id="summary-cards" style="display:none;">
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#eff6ff;">🧾</div>
        <div>
            <div class="gst-card-label">Total Taxable Value</div>
            <div class="gst-card-value" id="sc-taxable">—</div>
            <div class="gst-card-sub">excl. tax</div>
        </div>
    </div>
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#ede9fe;">📊</div>
        <div>
            <div class="gst-card-label">Total Tax Collected</div>
            <div class="gst-card-value" id="sc-tax" style="color:#6d28d9;">—</div>
            <div class="gst-card-sub">CGST + SGST + IGST + Cess</div>
        </div>
    </div>
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#fef9c3;">💰</div>
        <div>
            <div class="gst-card-label">Grand Total</div>
            <div class="gst-card-value" id="sc-total" style="color:#854d0e;">—</div>
            <div class="gst-card-sub">incl. all taxes</div>
        </div>
    </div>
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#dcfce7;">🏷️</div>
        <div>
            <div class="gst-card-label">Unique HSN Codes</div>
            <div class="gst-card-value" id="sc-hsn">—</div>
            <div class="gst-card-sub">distinct HSN/SAC</div>
        </div>
    </div>
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#fff1f2;">🛒</div>
        <div>
            <div class="gst-card-label">Purchase Input Tax</div>
            <div class="gst-card-value" id="sc-pur-tax" style="color:#dc2626;">—</div>
            <div class="gst-card-sub">ITC available</div>
        </div>
    </div>
    <div class="gst-card">
        <div class="gst-card-icon" style="background:#f0fdf4;">🏪</div>
        <div>
            <div class="gst-card-label">Sale Output Tax</div>
            <div class="gst-card-value" id="sc-sale-tax" style="color:#15803d;">—</div>
            <div class="gst-card-sub">tax liability</div>
        </div>
    </div>
</div>

<!-- ── GST Slab breakdown cards (dynamic) ─────────────────── -->
<div id="slab-cards" style="display:none;"></div>

<!-- ── Filters + Table Card ──────────────────────────────── -->
<div class="card" style="border-radius:0;margin-top:0;">

    <!-- Card header: filters -->
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <div class="search-set">
                <div class="search-input">
                    <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                </div>
            </div>

            <!-- Date range -->
            <input type="date" class="form-control form-control-sm" id="date-from" style="width:145px;" onchange="loadData()" title="From Date">
            <span class="text-muted small">to</span>
            <input type="date" class="form-control form-control-sm" id="date-to"   style="width:145px;" onchange="loadData()" title="To Date">

            <!-- Category -->
            <?php if (settings::getSetting(settings::CATEGORY)) { ?>
            <select class="form-select" id="filter-category" style="width:155px;" onchange="loadData()">
                <option value="">All Categories</option>
            </select>
            <?php } ?>

            <!-- Brand -->
            <?php if (settings::getSetting(settings::BRAND)) { ?>
            <select class="form-select" id="filter-brand" style="width:145px;" onchange="loadData()">
                <option value="">All Brands</option>
            </select>
            <?php } ?>

            <!-- HSN search -->
            <input type="text" class="form-control form-control-sm" id="filter-hsn"
                   style="width:130px;" placeholder="HSN Code…" onkeyup="debounceLoad()">

            <!-- Active slab chip -->
            <span class="filter-chip" id="active-chip">
                <span id="chip-label"></span>
                <a onclick="clearSlab()" style="cursor:pointer;font-weight:800;">✕</a>
            </span>

            <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                <i class="ti ti-x me-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- ── Voucher-type tabs ─────────────────────────────── -->
    <div class="vch-tabs" id="vch-tabs" style="display:none;">
        <div class="vch-tab active" id="tab-btn-all" onclick="switchVch('')">
            📋 All <span class="vt-badge" id="badge-all">0</span>
        </div>
        <div class="vch-tab" id="tab-btn-PURCHASE" onclick="switchVch('PURCHASE')">
            🛒 Purchase <span class="vt-badge" id="badge-PURCHASE">0</span>
        </div>
        <div class="vch-tab" id="tab-btn-SALE" onclick="switchVch('SALE')">
            🏪 Sale <span class="vt-badge" id="badge-SALE">0</span>
        </div>
    </div>

    <!-- Loading -->
    <div id="gst-loading" style="display:none;padding:50px;text-align:center;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2 text-muted">Loading GST data…</div>
    </div>

    <!-- Table -->
    <div class="card-body p-0" id="gst-table-wrap" style="display:none;">
        <div class="table-responsive">
            <table class="table" id="gst-table">
                <thead class="thead-light">
                    <tr>
                        <th style="width:28px">#</th>
                        <th style="width:90px">HSN / SAC</th>
                        <th style="width:80px">Type</th>
                        <th style="width:80px">GST %</th>
                        <th class="text-center" style="width:65px">Invoices</th>
                        <th class="text-end" style="width:110px">Taxable Value</th>
                        <th class="text-end" style="width:95px">CGST</th>
                        <th class="text-end" style="width:95px">SGST</th>
                        <th class="text-end" style="width:95px">IGST</th>
                        <th class="text-end" style="width:75px">Cess</th>
                        <th class="text-end" style="width:100px">Total Tax</th>
                        <th class="text-end" style="width:110px">Grand Total</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <!-- Totals row -->
                <tfoot>
                    <tr id="total-row" style="font-weight:800;background:#f8fafc;display:none;">
                        <td colspan="5" class="text-end">TOTAL</td>
                        <td class="text-end" id="ft-taxable"></td>
                        <td class="text-end" id="ft-cgst"></td>
                        <td class="text-end" id="ft-sgst"></td>
                        <td class="text-end" id="ft-igst"></td>
                        <td class="text-end" id="ft-cess"></td>
                        <td class="text-end" id="ft-tax"></td>
                        <td class="text-end" id="ft-total"></td>
                    </tr>
                </tfoot>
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
var masterData   = [];   // all rows from API
var activeSlab   = '';   // e.g. '5%'
var activeVch    = '';   // 'PURCHASE' | 'SALE' | ''
var gstTable;
var debounceTimer;

/* ═══════════════════════════════════════════════════════
   Auth
═══════════════════════════════════════════════════════ */
function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB', 'request-on': Date.now()
    };
}

/* ═══════════════════════════════════════════════════════
   Helpers
═══════════════════════════════════════════════════════ */
function fmtMoney(v) {
    return '&#8377;' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 });
}
function gstBadge(pct) {
    var p = parseFloat(pct || 0);
    var cls = p === 0 ? 'gst-0' : p === 5 ? 'gst-5' : p === 12 ? 'gst-12' : p === 18 ? 'gst-18' : p === 28 ? 'gst-28' : 'gst-def';
    return '<span class="gst-badge ' + cls + '">' + p + '%</span>';
}
function vchBadge(t) {
    if (t === 'PURCHASE') return '<span class="badge" style="background:#fef3c7;color:#92400e;">🛒 Purchase</span>';
    if (t === 'SALE')     return '<span class="badge" style="background:#dcfce7;color:#15803d;">🏪 Sale</span>';
    return '<span class="badge bg-secondary">' + t + '</span>';
}

/* ═══════════════════════════════════════════════════════
   DataTable init
═══════════════════════════════════════════════════════ */
$(document).ready(function () {
    gstTable = $('#gst-table').DataTable({
        pageLength : 50,
        order      : [],
        language   : {
            search: ' ', sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search HSN / type…',
            info: '_START_ – _END_ of _TOTAL_ entries',
            paginate: { next: '<i class="fa fa-angle-right"></i>', previous: '<i class="fa fa-angle-left"></i>' }
        },
        sDom: 'fBtlpi',
        initComplete: function () {
            $('.dataTables_filter').first().appendTo('.search-input');
        }
    });

    // Default date range: current financial year
    var today  = new Date();
    var fyStart = today.getMonth() >= 3
        ? new Date(today.getFullYear(), 3, 1)          // April this year
        : new Date(today.getFullYear() - 1, 3, 1);      // April last year
    document.getElementById('date-from').value = fyStart.toISOString().slice(0, 10);
    document.getElementById('date-to').value   = today.toISOString().slice(0, 10);

    loadFilters();
    loadData();
});

/* ═══════════════════════════════════════════════════════
   Load filter dropdowns
═══════════════════════════════════════════════════════ */
function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters', type: 'POST', headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel  = document.getElementById('filter-category');
            var brSel   = document.getElementById('filter-brand');
            (json.CATEGORIES || []).forEach(function(c) {
                if (!catSel) return;
                var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o);
            });
            (json.BRANDS || []).forEach(function(b) {
                if (!brSel) return;
                var o = document.createElement('option'); o.value = b; o.textContent = b; brSel.appendChild(o);
            });
        }
    });
}

/* ═══════════════════════════════════════════════════════
   Load data
═══════════════════════════════════════════════════════ */
function loadData() {
    var post = { VCH_TYPE: activeVch };
    var df   = document.getElementById('date-from');
    var dt   = document.getElementById('date-to');
    var cat  = document.getElementById('filter-category');
    var br   = document.getElementById('filter-brand');
    var hsn  = document.getElementById('filter-hsn');

    if (df  && df.value)  post.DATE_FROM     = df.value;
    if (dt  && dt.value)  post.DATE_TO       = dt.value;
    if (cat && cat.value) post.CATEGORY_NAME = cat.value;
    if (br  && br.value)  post.BRAND_NAME    = br.value;
    if (hsn && hsn.value) post.HSN_CODE      = hsn.value.trim();

    document.getElementById('gst-loading').style.display    = '';
    document.getElementById('gst-table-wrap').style.display = 'none';
    document.getElementById('summary-cards').style.display  = 'none';
    document.getElementById('slab-cards').style.display     = 'none';
    document.getElementById('vch-tabs').style.display       = 'none';
    document.getElementById('total-row').style.display      = 'none';

    $.ajax({
        url: '/api/inventory_reports/gst_tax_summary',
        type: 'POST', data: post, headers: authHeaders(),
        success: function(resp) {
            document.getElementById('gst-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            if (parseInt(json.SUCCESS) !== 1) {
                toastr.error(json.MESSAGE || 'Failed to load data.');
                document.getElementById('gst-table-wrap').style.display = '';
                return;
            }
            masterData = json.RS || [];
            buildSummary(json.SUMMARY || {});
            buildSlabCards(json.SUMMARY || {});
            buildVchBadges(json.SUMMARY || {});
            renderTable(masterData);

            document.getElementById('gst-table-wrap').style.display = '';
            document.getElementById('summary-cards').style.display  = 'grid';
            document.getElementById('slab-cards').style.display     = 'flex';
            document.getElementById('vch-tabs').style.display       = '';
            document.getElementById('total-row').style.display      = '';
        },
        error: function() {
            document.getElementById('gst-loading').style.display    = 'none';
            document.getElementById('gst-table-wrap').style.display = '';
            toastr.error('Failed to load GST data.');
        }
    });
}

/* ═══════════════════════════════════════════════════════
   Summary cards
═══════════════════════════════════════════════════════ */
function buildSummary(s) {
    document.getElementById('sc-taxable').innerHTML  = fmtMoney(s.GRAND_TAXABLE);
    document.getElementById('sc-tax').innerHTML      = fmtMoney(s.GRAND_TAX);
    document.getElementById('sc-total').innerHTML    = fmtMoney(s.GRAND_TOTAL);
    document.getElementById('sc-hsn').textContent    = s.TOTAL_HSN || 0;
    var byV = s.BY_VCH_TYPE || {};
    document.getElementById('sc-pur-tax').innerHTML  = fmtMoney((byV.PURCHASE || {}).TAX  || 0);
    document.getElementById('sc-sale-tax').innerHTML = fmtMoney((byV.SALE     || {}).TAX  || 0);

    // Footer totals row
    document.getElementById('ft-taxable').innerHTML = fmtMoney(s.GRAND_TAXABLE);
    document.getElementById('ft-cgst').innerHTML    = fmtMoney(s.GRAND_CGST);
    document.getElementById('ft-sgst').innerHTML    = fmtMoney(s.GRAND_SGST);
    document.getElementById('ft-igst').innerHTML    = fmtMoney(s.GRAND_IGST);
    document.getElementById('ft-cess').innerHTML    = fmtMoney(s.GRAND_CESS);
    document.getElementById('ft-tax').innerHTML     = fmtMoney(s.GRAND_TAX);
    document.getElementById('ft-total').innerHTML   = fmtMoney(s.GRAND_TOTAL);
}

/* ═══════════════════════════════════════════════════════
   Slab breakdown cards
═══════════════════════════════════════════════════════ */
function buildSlabCards(s) {
    var wrap = document.getElementById('slab-cards');
    wrap.innerHTML = '';
    var byS = s.BY_SLAB || {};
    var slabs = Object.keys(byS).sort(function(a, b) { return parseFloat(a) - parseFloat(b); });

    // "All Slabs" card
    var allCard = document.createElement('div');
    allCard.className = 'slab-card' + (activeSlab === '' ? ' card-active' : '');
    allCard.setAttribute('data-slab', '');
    allCard.onclick = function() { clearSlab(); };
    allCard.innerHTML =
        '<div class="slab-pct" style="color:#475569;">All</div>' +
        '<div class="slab-label">GST Slabs</div>' +
        '<div class="slab-tax">Tax: ' + fmtMoney(s.GRAND_TAX) + '</div>' +
        '<div class="slab-taxable">Taxable: ' + fmtMoney(s.GRAND_TAXABLE) + '</div>';
    wrap.appendChild(allCard);

    slabs.forEach(function(slab) {
        var info = byS[slab];
        var card = document.createElement('div');
        card.className = 'slab-card' + (activeSlab === slab ? ' card-active' : '');
        card.setAttribute('data-slab', slab);
        card.onclick = function() { filterBySlab(slab); };
        card.innerHTML =
            '<div class="slab-pct">' + slab + '</div>' +
            '<div class="slab-label">GST Slab · ' + info.LINES + ' lines</div>' +
            '<div class="slab-tax">Tax: ' + fmtMoney(info.TAX) + '</div>' +
            '<div class="slab-taxable">Taxable: ' + fmtMoney(info.TAXABLE) + '</div>';
        wrap.appendChild(card);
    });
}

/* ═══════════════════════════════════════════════════════
   Voucher-type tab badges
═══════════════════════════════════════════════════════ */
function buildVchBadges(s) {
    var byV = s.BY_VCH_TYPE || {};
    var purRows  = masterData.filter(function(r) { return r.VCH_TYPE === 'PURCHASE'; }).length;
    var saleRows = masterData.filter(function(r) { return r.VCH_TYPE === 'SALE'; }).length;
    document.getElementById('badge-all').textContent      = masterData.length;
    document.getElementById('badge-PURCHASE').textContent = purRows;
    document.getElementById('badge-SALE').textContent     = saleRows;
}

/* ═══════════════════════════════════════════════════════
   Render DataTable
═══════════════════════════════════════════════════════ */
function renderTable(rows) {
    gstTable.clear();
    // Apply local slab filter
    var filtered = rows.filter(function(r) {
        if (activeSlab) {
            var rSlab = parseFloat(r.GST_PERCENTAGE || 0) + '%';
            if (rSlab !== activeSlab) return false;
        }
        return true;
    });

    filtered.forEach(function(r, i) {
        gstTable.row.add([
            i + 1,
            '<span class="hsn-pill">' + (r.HSN_CODE || '—') + '</span>',
            vchBadge(r.VCH_TYPE),
            gstBadge(r.GST_PERCENTAGE),
            '<span class="text-center d-block">' + parseInt(r.INVOICE_COUNT || 0) + '</span>',
            '<span class="text-end d-block">' + fmtMoney(r.TAXABLE_VALUE) + '</span>',
            '<span class="text-end d-block">' + fmtMoney(r.CGST_AMT) + '</span>',
            '<span class="text-end d-block">' + fmtMoney(r.SGST_AMT) + '</span>',
            '<span class="text-end d-block">' + fmtMoney(r.IGST_AMT) + '</span>',
            '<span class="text-end d-block"' + (parseFloat(r.CESS_AMT) > 0 ? ' style="color:#dc2626;"' : '') + '>' + fmtMoney(r.CESS_AMT) + '</span>',
            '<span class="text-end d-block fw-bold">' + fmtMoney(r.TOTAL_TAX) + '</span>',
            '<span class="text-end d-block fw-bold">' + fmtMoney(r.TOTAL_AMOUNT) + '</span>'
        ]);
    });
    gstTable.draw();
}

/* ═══════════════════════════════════════════════════════
   Slab filter
═══════════════════════════════════════════════════════ */
function filterBySlab(slab) {
    activeSlab = slab;
    // Update card active state
    document.querySelectorAll('.slab-card').forEach(function(c) {
        c.classList.toggle('card-active', c.getAttribute('data-slab') === slab);
    });
    document.getElementById('chip-label').textContent = 'GST: ' + slab;
    document.getElementById('active-chip').classList.add('visible');
    renderTable(masterData);
}

function clearSlab() {
    activeSlab = '';
    document.querySelectorAll('.slab-card').forEach(function(c) {
        c.classList.toggle('card-active', c.getAttribute('data-slab') === '');
    });
    document.getElementById('active-chip').classList.remove('visible');
    renderTable(masterData);
}

/* ═══════════════════════════════════════════════════════
   Voucher-type tab switch
═══════════════════════════════════════════════════════ */
function switchVch(type) {
    activeVch = type;
    ['', 'PURCHASE', 'SALE'].forEach(function(t) {
        var id = 'tab-btn-' + (t === '' ? 'all' : t);
        var el = document.getElementById(id);
        if (el) el.classList.toggle('active', t === type);
    });
    loadData();
}

/* ═══════════════════════════════════════════════════════
   Debounce for HSN input
═══════════════════════════════════════════════════════ */
function debounceLoad() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(loadData, 500);
}

/* ═══════════════════════════════════════════════════════
   Reset all
═══════════════════════════════════════════════════════ */
function resetFilters() {
    activeSlab = '';
    activeVch  = '';
    var df  = document.getElementById('date-from');
    var dt  = document.getElementById('date-to');
    var cat = document.getElementById('filter-category');
    var br  = document.getElementById('filter-brand');
    var hsn = document.getElementById('filter-hsn');
    if (df)  df.value  = '';
    if (dt)  dt.value  = '';
    if (cat) cat.value = '';
    if (br)  br.value  = '';
    if (hsn) hsn.value = '';
    document.getElementById('active-chip').classList.remove('visible');
    ['', 'PURCHASE', 'SALE'].forEach(function(t) {
        var id = 'tab-btn-' + (t === '' ? 'all' : t);
        var el = document.getElementById(id);
        if (el) el.classList.toggle('active', t === '');
    });
    loadData();
}

/* ═══════════════════════════════════════════════════════
   CSV Export
═══════════════════════════════════════════════════════ */
function exportCSV() {
    var data = masterData;
    if (!data.length) { toastr.warning('No data to export.'); return; }
    var rows = [['#','HSN/SAC','Voucher Type','GST %','Invoices','Taxable Value',
                 'CGST','SGST','IGST','Cess','Total Tax','Grand Total']];
    data.forEach(function(r, i) {
        rows.push([
            i + 1,
            r.HSN_CODE         || '',
            r.VCH_TYPE         || '',
            r.GST_PERCENTAGE   || 0,
            r.INVOICE_COUNT    || 0,
            parseFloat(r.TAXABLE_VALUE  || 0).toFixed(2),
            parseFloat(r.CGST_AMT       || 0).toFixed(2),
            parseFloat(r.SGST_AMT       || 0).toFixed(2),
            parseFloat(r.IGST_AMT       || 0).toFixed(2),
            parseFloat(r.CESS_AMT       || 0).toFixed(2),
            parseFloat(r.TOTAL_TAX      || 0).toFixed(2),
            parseFloat(r.TOTAL_AMOUNT   || 0).toFixed(2)
        ]);
    });
    var csv = rows.map(function(r) {
        return r.map(function(c) { return '"' + String(c).replace(/"/g, '""') + '"'; }).join(',');
    }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type:'text/csv' }));
    a.download = 'gst_tax_summary_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}
</script>
