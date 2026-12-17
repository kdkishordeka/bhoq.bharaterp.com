<?php require view_path . "/global/head.php"; ?>
<style>
/* ── ABC Hero Cards ─────────────────────────────────── */
.abc-hero {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
.abc-card {
    border-radius: 14px; padding: 20px 22px;
    position: relative; overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,.08);
    transition: transform .18s, box-shadow .18s;
}
.abc-card:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(0,0,0,.13); }
.abc-card-A { background: linear-gradient(135deg,#6d28d9,#8b5cf6); color:#fff; }
.abc-card-B { background: linear-gradient(135deg,#0369a1,#0ea5e9); color:#fff; }
.abc-card-C { background: linear-gradient(135deg,#065f46,#10b981); color:#fff; }
.abc-letter {
    font-size: 56px; font-weight: 900; opacity:.15;
    position:absolute; right:16px; top:6px; line-height:1;
}
.abc-card-label { font-size:11px; font-weight:700; opacity:.8; text-transform:uppercase; letter-spacing:.6px; }
.abc-card-count { font-size:32px; font-weight:900; line-height:1.1; margin:4px 0 2px; }
.abc-card-sub   { font-size:12px; opacity:.85; }
.abc-pill {
    display:inline-block; border-radius:10px; padding:2px 10px;
    font-size:11px; font-weight:800; background:rgba(255,255,255,.25);
    margin-top:8px;
}
.abc-bar-wrap { display:flex; height:12px; border-radius:8px; overflow:hidden; margin:4px 24px 0; }
.abc-bar-A { background:#7c3aed; }
.abc-bar-B { background:#0284c7; }
.abc-bar-C { background:#059669; }

/* ── ABC row badges ─────────────────────────────────── */
.badge-A { background:#ede9fe; color:#6d28d9; border-radius:8px; padding:3px 12px; font-weight:800; font-size:12px; }
.badge-B { background:#e0f2fe; color:#0369a1; border-radius:8px; padding:3px 12px; font-weight:800; font-size:12px; }
.badge-C { background:#d1fae5; color:#065f46; border-radius:8px; padding:3px 12px; font-weight:800; font-size:12px; }

/* ── Cumulative progress bar ────────────────────────── */
.cum-bar-outer { width:100%; background:#e5e7eb; border-radius:6px; height:8px; min-width:80px; }
.cum-bar-inner { height:8px; border-radius:6px; transition:width .3s; }

/* ── Toggle pills ─────────────────────────────────── */
.vch-toggle { display:flex; gap:0; background:#f1f5f9; border-radius:20px; padding:3px; }
.vch-btn {
    padding:5px 18px; border-radius:18px; font-size:12px; font-weight:700;
    color:#64748b; cursor:pointer; border:none; background:transparent; transition:all .18s;
}
.vch-btn.active { background:#fff; color:#6d28d9; box-shadow:0 1px 6px rgba(0,0,0,.10); }

/* ── Filter chip ────────────────────────────────────── */
.abc-active-chip {
    display:none; align-items:center; gap:6px;
    background:#eff6ff; border:1px solid #bfdbfe; border-radius:20px;
    padding:4px 12px; font-size:12px; font-weight:600; color:#1d4ed8;
}
.abc-active-chip.visible { display:inline-flex; }

/* ── Threshold hint ─────────────────────────────────── */
.thresh-box {
    background:#faf5ff; border:1px solid #e9d5ff; border-radius:10px;
    padding:8px 14px; font-size:12px; color:#7c3aed; font-weight:600;
    display:flex; align-items:center; gap:8px;
}
</style>

<div class="page-wrapper">
  <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
    <div class="add-item d-flex align-items-center gap-3 flex-wrap">
        <div class="page-title">
            <h4 class="fw-bold">ABC Analysis Report</h4>
            <h6>Classify inventory by consumption value — A (vital) · B (essential) · C (desirable)</h6>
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

<!-- ── ABC Hero Cards ─────────────────────────────────── -->
<div class="abc-hero" id="abc-hero" style="display:none;">
    <!-- A -->
    <div class="abc-card abc-card-A">
        <div class="abc-letter">A</div>
        <div class="abc-card-label">Category A — High Value</div>
        <div class="abc-card-count" id="a-count">—</div>
        <div class="abc-card-sub">Items · <span id="a-items-pct">—</span>% of catalog</div>
        <div class="abc-pill" id="a-value">₹—</div><br>
        <div class="abc-pill" id="a-value-pct" style="margin-top:4px;">—% of value</div>
    </div>
    <!-- B -->
    <div class="abc-card abc-card-B">
        <div class="abc-letter">B</div>
        <div class="abc-card-label">Category B — Medium Value</div>
        <div class="abc-card-count" id="b-count">—</div>
        <div class="abc-card-sub">Items · <span id="b-items-pct">—</span>% of catalog</div>
        <div class="abc-pill" id="b-value">₹—</div><br>
        <div class="abc-pill" id="b-value-pct" style="margin-top:4px;">—% of value</div>
    </div>
    <!-- C -->
    <div class="abc-card abc-card-C">
        <div class="abc-letter">C</div>
        <div class="abc-card-label">Category C — Low Value</div>
        <div class="abc-card-count" id="c-count">—</div>
        <div class="abc-card-sub">Items · <span id="c-items-pct">—</span>% of catalog</div>
        <div class="abc-pill" id="c-value">₹—</div><br>
        <div class="abc-pill" id="c-value-pct" style="margin-top:4px;">—% of value</div>
    </div>
</div>

<!-- ── Distribution Bar ────────────────────────────── -->
<div id="dist-bar-wrap" style="display:none;padding:0 24px 12px;">
    <div class="d-flex justify-content-between mb-1">
        <span style="font-size:11px;font-weight:700;color:#7c3aed;">A — <span id="dist-a-pct">0</span>%</span>
        <span style="font-size:11px;font-weight:700;color:#0369a1;">B — <span id="dist-b-pct">0</span>%</span>
        <span style="font-size:11px;font-weight:700;color:#059669;">C — <span id="dist-c-pct">0</span>%</span>
    </div>
    <div class="abc-bar-wrap">
        <div class="abc-bar-A" id="bar-a" style="width:0%;"></div>
        <div class="abc-bar-B" id="bar-b" style="width:0%;"></div>
        <div class="abc-bar-C" id="bar-c" style="width:100%;"></div>
    </div>
    <div class="d-flex justify-content-between mt-1">
        <span style="font-size:10px;color:#94a3b8;">Value distribution across categories</span>
        <span style="font-size:10px;color:#94a3b8;">Total: <strong id="grand-total-val">₹0</strong></span>
    </div>
</div>

<!-- ── Filters + Table Card ─────────────────────────── -->
<div class="card" style="border-radius:0;margin-top:0;">

    <!-- Filters -->
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3">

            <!-- Search -->
            <div class="search-set">
                <div class="search-input">
                    <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                </div>
            </div>

            <!-- Purchase / Sale toggle -->
            <div class="vch-toggle">
                <button class="vch-btn active" id="btn-PURCHASE" onclick="setVch('PURCHASE')">🛒 Purchase</button>
                <button class="vch-btn"        id="btn-SALE"     onclick="setVch('SALE')">🏪 Sale</button>
            </div>

            <!-- Date range -->
            <input type="date" class="form-control form-control-sm" id="date-from" style="width:145px;" onchange="loadData()" title="From Date">
            <span class="text-muted small">to</span>
            <input type="date" class="form-control form-control-sm" id="date-to"   style="width:145px;" onchange="loadData()" title="To Date">

            <!-- Category -->
            <?php if (settings::getSetting(settings::CATEGORY)) { ?>
            <select class="form-select form-select-sm" id="filter-category" style="width:155px;" onchange="loadData()">
                <option value="">All Categories</option>
            </select>
            <?php } ?>

            <!-- Brand -->
            <?php if (settings::getSetting(settings::BRAND)) { ?>
            <select class="form-select form-select-sm" id="filter-brand" style="width:145px;" onchange="loadData()">
                <option value="">All Brands</option>
            </select>
            <?php } ?>

            <!-- Active filter chip -->
            <span class="abc-active-chip" id="active-chip">
                <span id="chip-label"></span>
                <a onclick="clearCatFilter()" style="cursor:pointer;font-weight:800;">✕</a>
            </span>

            <!-- Thresholds -->
            <div class="thresh-box">
                <span>A≤</span>
                <input type="number" id="thresh-a" value="70" min="50" max="85" style="width:50px;" class="form-control form-control-sm p-1 text-center" onchange="loadData()">
                <span>% · B≤</span>
                <input type="number" id="thresh-b" value="90" min="80" max="95" style="width:50px;" class="form-control form-control-sm p-1 text-center" onchange="loadData()">
                <span>%</span>
            </div>

            <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                <i class="ti ti-x me-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- ABC Category quick-filter tabs -->
    <div class="d-flex gap-2" style="padding:10px 20px 0;border-bottom:2px solid #e2e8f0;background:#fff;" id="cat-tabs" style="display:none!important;">
        <div class="vch-tab active" id="tab-ALL"  onclick="filterCat('')"  style="padding:7px 18px;font-size:13px;font-weight:600;color:#64748b;border-bottom:3px solid transparent;margin-bottom:-2px;cursor:pointer;transition:all .18s;" id="cat-tab-ALL">All <span class="vt-badge" id="badge-all" style="background:#e0e7ff;color:#4338ca;border-radius:10px;font-size:10px;padding:2px 7px;font-weight:700;">0</span></div>
        <div style="padding:7px 18px;font-size:13px;font-weight:700;color:#7c3aed;border-bottom:3px solid transparent;margin-bottom:-2px;cursor:pointer;" id="cat-tab-A" onclick="filterCat('A')">🟣 A <span style="background:#ede9fe;color:#6d28d9;border-radius:10px;font-size:10px;padding:2px 7px;font-weight:700;" id="badge-A">0</span></div>
        <div style="padding:7px 18px;font-size:13px;font-weight:700;color:#0369a1;border-bottom:3px solid transparent;margin-bottom:-2px;cursor:pointer;" id="cat-tab-B" onclick="filterCat('B')">🔵 B <span style="background:#e0f2fe;color:#0369a1;border-radius:10px;font-size:10px;padding:2px 7px;font-weight:700;" id="badge-B">0</span></div>
        <div style="padding:7px 18px;font-size:13px;font-weight:700;color:#065f46;border-bottom:3px solid transparent;margin-bottom:-2px;cursor:pointer;" id="cat-tab-C" onclick="filterCat('C')">🟢 C <span style="background:#d1fae5;color:#065f46;border-radius:10px;font-size:10px;padding:2px 7px;font-weight:700;" id="badge-C">0</span></div>
    </div>

    <!-- Loading -->
    <div id="abc-loading" style="display:none;padding:50px;text-align:center;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2 text-muted">Running ABC Analysis…</div>
    </div>

    <!-- Table -->
    <div class="card-body p-0" id="abc-table-wrap" style="display:none;">
        <div class="table-responsive">
            <table class="table table-hover" id="abc-table">
                <thead class="thead-light">
                    <tr>
                        <th style="width:45px;">Rank</th>
                        <th style="width:65px;">Class</th>
                        <th>Item Name</th>
                        <th style="width:80px;">Code</th>
                        <th style="width:110px;">Category</th>
                        <th style="width:100px;">Brand</th>
                        <th class="text-end" style="width:90px;">Qty Used</th>
                        <th class="text-end" style="width:115px;">Total Value</th>
                        <th class="text-end" style="width:80px;">% Share</th>
                        <th style="width:130px;">Cumulative %</th>
                        <th class="text-end" style="width:75px;">Stock</th>
                        <th class="text-center" style="width:65px;">Txns</th>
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
/* ═══════════════════════════════════════════════════
   State
═══════════════════════════════════════════════════ */
var masterData   = [];
var activeVch    = 'PURCHASE';
var activeCat    = '';   // '' | 'A' | 'B' | 'C'
var abcTable;

/* ═══════════════════════════════════════════════════
   Auth
═══════════════════════════════════════════════════ */
function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB', 'request-on': Date.now()
    };
}

/* ═══════════════════════════════════════════════════
   Helpers
═══════════════════════════════════════════════════ */
function fmtMoney(v) {
    return '&#8377;' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function fmtNum(v) {
    return parseFloat(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
}

/* ═══════════════════════════════════════════════════
   DataTable
═══════════════════════════════════════════════════ */
$(document).ready(function () {
    abcTable = $('#abc-table').DataTable({
        pageLength: 50,
        order: [[0, 'asc']],
        language: {
            search: ' ', sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search item…',
            info: '_START_ – _END_ of _TOTAL_ entries',
            paginate: { next: '<i class="fa fa-angle-right"></i>', previous: '<i class="fa fa-angle-left"></i>' }
        },
        sDom: 'fBtlpi',
        initComplete: function () {
            $('.dataTables_filter').first().appendTo('.search-input');
        }
    });

    // Default: current financial year
    var today  = new Date();
    var fyStart = today.getMonth() >= 3
        ? new Date(today.getFullYear(), 3, 1)
        : new Date(today.getFullYear() - 1, 3, 1);
    document.getElementById('date-from').value = fyStart.toISOString().slice(0, 10);
    document.getElementById('date-to').value   = today.toISOString().slice(0, 10);

    loadFilters();
    loadData();
});

/* ═══════════════════════════════════════════════════
   Filter dropdowns
═══════════════════════════════════════════════════ */
function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters', type: 'POST', headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel = document.getElementById('filter-category');
            var brSel  = document.getElementById('filter-brand');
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

/* ═══════════════════════════════════════════════════
   Load Data
═══════════════════════════════════════════════════ */
function loadData() {
    var post = { VCH_TYPE: activeVch };
    var df   = document.getElementById('date-from');
    var dt   = document.getElementById('date-to');
    var cat  = document.getElementById('filter-category');
    var br   = document.getElementById('filter-brand');
    var ta   = document.getElementById('thresh-a');
    var tb   = document.getElementById('thresh-b');

    if (df  && df.value)  post.DATE_FROM     = df.value;
    if (dt  && dt.value)  post.DATE_TO       = dt.value;
    if (cat && cat.value) post.CATEGORY_NAME = cat.value;
    if (br  && br.value)  post.BRAND_NAME    = br.value;
    if (ta)               post.THRESH_A      = ta.value;
    if (tb)               post.THRESH_B      = tb.value;

    document.getElementById('abc-loading').style.display    = '';
    document.getElementById('abc-table-wrap').style.display = 'none';
    document.getElementById('abc-hero').style.display       = 'none';
    document.getElementById('dist-bar-wrap').style.display  = 'none';

    $.ajax({
        url: '/api/inventory_reports/abc_analysis',
        type: 'POST', data: post, headers: authHeaders(),
        success: function(resp) {
            document.getElementById('abc-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            if (parseInt(json.SUCCESS) !== 1) {
                toastr.error(json.MESSAGE || 'Failed to load data.');
                document.getElementById('abc-table-wrap').style.display = '';
                return;
            }
            masterData = json.RS || [];
            buildHero(json.SUMMARY || {});
            buildDistBar(json.SUMMARY || {});
            buildBadges(json.SUMMARY || {});
            renderTable(masterData);
            document.getElementById('abc-table-wrap').style.display = '';
            document.getElementById('abc-hero').style.display       = 'grid';
            document.getElementById('dist-bar-wrap').style.display  = '';
            document.getElementById('cat-tabs').style.display       = '';
        },
        error: function() {
            document.getElementById('abc-loading').style.display    = 'none';
            document.getElementById('abc-table-wrap').style.display = '';
            toastr.error('Failed to load ABC Analysis.');
        }
    });
}

/* ═══════════════════════════════════════════════════
   Hero cards
═══════════════════════════════════════════════════ */
function buildHero(s) {
    var cats = ['A', 'B', 'C'];
    cats.forEach(function(c) {
        var lc = c.toLowerCase();
        var info = s[c] || {};
        document.getElementById(lc + '-count').textContent    = info.COUNT        || 0;
        document.getElementById(lc + '-items-pct').textContent= info.ITEMS_PCT    || 0;
        document.getElementById(lc + '-value').innerHTML      = fmtMoney(info.VALUE);
        document.getElementById(lc + '-value-pct').textContent= (info.VALUE_PCT || 0) + '% of value';
    });
    document.getElementById('grand-total-val').innerHTML = fmtMoney(s.GRAND_VALUE);
}

/* ═══════════════════════════════════════════════════
   Distribution bar
═══════════════════════════════════════════════════ */
function buildDistBar(s) {
    var av = (s.A || {}).VALUE_PCT || 0;
    var bv = (s.B || {}).VALUE_PCT || 0;
    var cv = (s.C || {}).VALUE_PCT || 0;
    document.getElementById('bar-a').style.width = av + '%';
    document.getElementById('bar-b').style.width = bv + '%';
    document.getElementById('bar-c').style.width = cv + '%';
    document.getElementById('dist-a-pct').textContent = av;
    document.getElementById('dist-b-pct').textContent = bv;
    document.getElementById('dist-c-pct').textContent = cv;
}

/* ═══════════════════════════════════════════════════
   Tab badges
═══════════════════════════════════════════════════ */
function buildBadges(s) {
    document.getElementById('badge-all').textContent = masterData.length;
    document.getElementById('badge-A').textContent   = (s.A || {}).COUNT || 0;
    document.getElementById('badge-B').textContent   = (s.B || {}).COUNT || 0;
    document.getElementById('badge-C').textContent   = (s.C || {}).COUNT || 0;
}

/* ═══════════════════════════════════════════════════
   Render DataTable
═══════════════════════════════════════════════════ */
function renderTable(rows) {
    abcTable.clear();

    var filtered = activeCat
        ? rows.filter(function(r) { return r.ABC_CATEGORY === activeCat; })
        : rows;

    filtered.forEach(function(r) {
        var cat  = r.ABC_CATEGORY || 'C';
        var badge= '<span class="badge-' + cat + '">' + cat + '</span>';

        // Cumulative bar color
        var barCol = cat === 'A' ? '#7c3aed' : cat === 'B' ? '#0284c7' : '#059669';
        var cumPct = Math.min(100, parseFloat(r.CUMULATIVE_PCT || 0));
        var cumBar =
            '<div title="' + cumPct + '%">' +
            '<div class="cum-bar-outer"><div class="cum-bar-inner" style="width:' + cumPct + '%;background:' + barCol + ';"></div></div>' +
            '<div style="font-size:10px;color:#64748b;text-align:right;margin-top:1px;">' + cumPct + '%</div>' +
            '</div>';

        abcTable.row.add([
            '<span style="font-weight:700;color:#94a3b8;">#' + (r.RANK || '') + '</span>',
            badge,
            '<div style="font-weight:600;color:#1e293b;">' + (r.ITEM_NAME || '—') + '</div>' +
            '<div style="font-size:10px;color:#94a3b8;">' + (r.HSN_CODE || '') + '</div>',
            '<code style="font-size:11px;">' + (r.ITEM_CODE || '') + '</code>',
            r.CATEGORY_NAME || '—',
            r.BRAND_NAME    || '—',
            '<span class="text-end d-block">' + fmtNum(r.TOTAL_QTY) + ' ' + (r.UNIT || '') + '</span>',
            '<span class="text-end d-block fw-bold">' + fmtMoney(r.TOTAL_VALUE) + '</span>',
            '<span class="text-end d-block" style="color:' + barCol + ';font-weight:700;">' + r.VALUE_PCT + '%</span>',
            cumBar,
            '<span class="text-end d-block">' + fmtNum(r.CLOSING_STOCK) + '</span>',
            '<span class="text-center d-block">' + (r.TXN_COUNT || 0) + '</span>'
        ]);
    });
    abcTable.draw();
}

/* ═══════════════════════════════════════════════════
   Controls
═══════════════════════════════════════════════════ */
function setVch(type) {
    activeVch = type;
    document.getElementById('btn-PURCHASE').classList.toggle('active', type === 'PURCHASE');
    document.getElementById('btn-SALE').classList.toggle('active',     type === 'SALE');
    loadData();
}

function filterCat(cat) {
    activeCat = cat;
    // Highlight chip
    if (cat) {
        document.getElementById('chip-label').textContent = 'Category: ' + cat;
        document.getElementById('active-chip').classList.add('visible');
    } else {
        document.getElementById('active-chip').classList.remove('visible');
    }
    // Tab highlight (simple style toggle)
    ['ALL','A','B','C'].forEach(function(c) {
        var el = document.getElementById('cat-tab-' + c);
        if (!el) return;
        var active = (c === (cat || 'ALL'));
        el.style.borderBottomColor = active ? '#6d28d9' : 'transparent';
        el.style.color = active ? '#6d28d9' : '';
    });
    renderTable(masterData);
}

function clearCatFilter() {
    filterCat('');
}

function resetFilters() {
    activeVch = 'PURCHASE';
    activeCat = '';
    var df = document.getElementById('date-from');
    var dt = document.getElementById('date-to');
    var cat= document.getElementById('filter-category');
    var br = document.getElementById('filter-brand');
    var ta = document.getElementById('thresh-a');
    var tb = document.getElementById('thresh-b');
    if (df)  df.value  = '';
    if (dt)  dt.value  = '';
    if (cat) cat.value = '';
    if (br)  br.value  = '';
    if (ta)  ta.value  = 70;
    if (tb)  tb.value  = 90;
    document.getElementById('btn-PURCHASE').classList.add('active');
    document.getElementById('btn-SALE').classList.remove('active');
    document.getElementById('active-chip').classList.remove('visible');
    loadData();
}

/* ═══════════════════════════════════════════════════
   CSV Export
═══════════════════════════════════════════════════ */
function exportCSV() {
    if (!masterData.length) { toastr.warning('No data to export.'); return; }
    var data = activeCat
        ? masterData.filter(function(r) { return r.ABC_CATEGORY === activeCat; })
        : masterData;

    var rows = [['Rank','Class','Item Name','Item Code','HSN','Category','Brand',
                 'Packing','Unit','Qty Used','Total Value','% Share','Cumulative %',
                 'Closing Stock','Txns']];
    data.forEach(function(r) {
        rows.push([
            r.RANK           || '',
            r.ABC_CATEGORY   || '',
            r.ITEM_NAME      || '',
            r.ITEM_CODE      || '',
            r.HSN_CODE       || '',
            r.CATEGORY_NAME  || '',
            r.BRAND_NAME     || '',
            r.PACKING        || '',
            r.UNIT           || '',
            r.TOTAL_QTY      || 0,
            parseFloat(r.TOTAL_VALUE   || 0).toFixed(2),
            r.VALUE_PCT      || 0,
            r.CUMULATIVE_PCT || 0,
            r.CLOSING_STOCK  || 0,
            r.TXN_COUNT      || 0
        ]);
    });

    var csv = rows.map(function(r) {
        return r.map(function(c) { return '"' + String(c).replace(/"/g,'""') + '"'; }).join(',');
    }).join('\r\n');

    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'abc_analysis_' + activeVch.toLowerCase() + '_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}
</script>
