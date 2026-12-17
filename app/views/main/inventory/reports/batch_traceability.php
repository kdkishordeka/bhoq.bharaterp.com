<?php require view_path . "/global/head.php"; ?>
<style>
/* ── Timeline ─────────────────────────────────────── */
.bt-timeline { position:relative; padding:0 0 0 36px; }
.bt-timeline::before { content:''; position:absolute; left:14px; top:0; bottom:0; width:2px; background:linear-gradient(180deg,#7c3aed,#0ea5e9); }
.bt-event { position:relative; margin-bottom:16px; }
.bt-event::before {
    content:''; position:absolute; left:-29px; top:10px;
    width:12px; height:12px; border-radius:50%; border:2px solid #fff;
    box-shadow:0 0 0 2px #7c3aed;
    background:#fff;
}
.bt-event.purchase::before  { background:#10b981; box-shadow:0 0 0 2px #10b981; }
.bt-event.sale::before      { background:#6d28d9; box-shadow:0 0 0 2px #6d28d9; }
.bt-event.purret::before    { background:#f59e0b; box-shadow:0 0 0 2px #f59e0b; }
.bt-event.salret::before    { background:#ef4444; box-shadow:0 0 0 2px #ef4444; }
.bt-event-card {
    background:#fff; border-radius:10px; padding:12px 16px;
    box-shadow:0 2px 10px rgba(0,0,0,.07); border-left:4px solid #e5e7eb;
    transition:box-shadow .15s;
}
.bt-event-card:hover { box-shadow:0 4px 20px rgba(0,0,0,.12); }
.bt-event.purchase  .bt-event-card { border-color:#10b981; }
.bt-event.sale      .bt-event-card { border-color:#6d28d9; }
.bt-event.purret    .bt-event-card { border-color:#f59e0b; }
.bt-event.salret    .bt-event-card { border-color:#ef4444; }
.bt-vch-type { font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; }
.bt-vch-type.purchase { color:#10b981; }
.bt-vch-type.sale     { color:#6d28d9; }
.bt-vch-type.purret   { color:#f59e0b; }
.bt-vch-type.salret   { color:#ef4444; }

/* ── Summary stat cards ──────────────────────────── */
.bt-stat-bar { display:grid; grid-template-columns:repeat(6,1fr); gap:10px; margin-bottom: 10px; margin-top: 10px;}
.bt-stat { background:#fff; border-radius:10px; padding:12px 14px; box-shadow:0 2px 10px rgba(0,0,0,.07); border-left:4px solid #e5e7eb; }
.bt-stat.c1{border-color:#10b981;} .bt-stat.c2{border-color:#6d28d9;} .bt-stat.c3{border-color:#f59e0b;}
.bt-stat.c4{border-color:#ef4444;} .bt-stat.c5{border-color:#0ea5e9;} .bt-stat.c6{border-color:#64748b;}
.bt-stat-label { font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; }
.bt-stat-value { font-size:17px; font-weight:900; color:#1e293b; margin-top:2px; }
.bt-stat-sub   { font-size:10px; color:#94a3b8; }

/* ── Expiry badges ──────────────────────────────── */
.exp-badge { display:inline-block; padding:2px 10px; border-radius:20px; font-size:11px; font-weight:700; }
.exp-GOOD     { background:#dcfce7; color:#16a34a; }
.exp-NEAR     { background:#fef9c3; color:#a16207; }
.exp-CRITICAL { background:#ffedd5; color:#c2410c; }
.exp-EXPIRED  { background:#fee2e2; color:#b91c1c; }
.exp-NO_DATE  { background:#f1f5f9; color:#64748b; }

/* ── Batch info card ────────────────────────────── */
.bt-info-card { background:linear-gradient(135deg,#6d28d9,#0ea5e9); color:#fff; border-radius:14px; padding:20px 24px;}

/* ── Flow bar ───────────────────────────────────── */
.bt-flow { display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:12px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
.bt-flow-step { display:flex; flex-direction:column; align-items:center; }
.bt-flow-num  { font-size:20px; font-weight:900; }
.bt-flow-lbl  { font-size:10px; color:#64748b; text-transform:uppercase; }
.bt-flow-arr  { font-size:20px; color:#cbd5e1; }
</style>

<div class="page-wrapper">
  <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
    <div class="add-item d-flex align-items-center gap-3 flex-wrap">
        <div class="page-title">
            <h4 class="fw-bold">🔍 Batch Traceability</h4>
            <h6>Track a batch from purchase → storage → sale across all transactions</h6>
        </div>
    </div>
    <ul class="table-top-head">
        <li class="me-2"><a onclick="exportCSV()" data-bs-toggle="tooltip" title="Export CSV" style="cursor:pointer;"><img src="/assets/img/icons/excel.svg" alt="CSV"></a></li>
        <li class="me-2"><a onclick="window.print()" data-bs-toggle="tooltip" title="Print"><i class="ti ti-printer"></i></a></li>
    </ul>
</div>

<!-- ── Search Bar ──────────────────────────────────── -->
<div class="card" style="border-radius:12px;">
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-auto flex-grow-1">
                <label class="form-label fw-bold mb-1" style="font-size:12px;">BATCH NUMBER (Type full or partial batch number. Partial match supported — e.g. typing "ABC" will find ABC001, ABC002 …)</label>
                <div class="input-group">
                    <span class="input-group-text" style="background:#f8fafc;"><i class="ti ti-barcode"></i></span>
                    <input type="text" id="bt-batch-input" class="form-control form-control-lg fw-bold"
                           placeholder="e.g.  ABC123 or 2024/001 …"
                           onkeydown="if(event.key==='Enter') search()">
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-lg px-4" onclick="search()" id="bt-search-btn">
                    <i class="ti ti-search me-1"></i> Trace Batch
                </button>
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-secondary" onclick="reset()">
                    <i class="ti ti-x"></i> Clear
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── Loading ─────────────────────────────────────── -->
<div id="bt-loading" style="display:none;padding:80px;text-align:center;">
    <div class="spinner-border text-primary" role="status" style="width:48px;height:48px;"></div>
    <div class="mt-3 text-muted fw-bold">Tracing batch across all transactions…</div>
</div>

<!-- ── Empty State ─────────────────────────────────── -->
<div id="bt-empty" style="display:none;padding:80px;text-align:center;">
    <div style="font-size:60px;">📦</div>
    <h5 class="mt-3 text-muted">No transactions found for this batch</h5>
    <p class="text-muted small">Check the batch number and try again.</p>
</div>

<!-- ── Results ─────────────────────────────────────── -->
<div id="bt-results" style="display:none;">

    <!-- Batch Info Card -->
    <div class="bt-info-card">
        <div class="row align-items-center">
            <div class="col">
                <div style="font-size:11px;opacity:.8;font-weight:700;letter-spacing:.5px;">BATCH NUMBER</div>
                <div id="bi-batch" style="font-size:26px;font-weight:900;letter-spacing:1px;">—</div>
                <div class="d-flex flex-wrap gap-3 mt-2" style="font-size:13px;opacity:.9;">
                    <span>📦 Item: <strong id="bi-item">—</strong></span>
                    <span>🏭 MFD: <strong id="bi-mfg">—</strong></span>
                    <span>📅 EXP: <strong id="bi-exp">—</strong></span>
                    <span>💰 MRP: <strong id="bi-mrp">—</strong></span>
                </div>
            </div>
            <div class="col-auto text-end">
                <div id="bi-exp-badge" class="exp-badge exp-NO_DATE mb-2">NO EXPIRY</div>
                <div style="font-size:12px;opacity:.8;" id="bi-days">—</div>
                <div style="font-size:11px;opacity:.7;margin-top:4px;">
                    <span id="bi-parties">—</span> parties &bull;
                    <span id="bi-txns">—</span> transactions
                </div>
            </div>
        </div>
    </div>

    <!-- Qty flow bar -->
    <div class="bt-flow">
        <div class="bt-flow-step">
            <div class="bt-flow-num text-success" id="fl-purchased">—</div>
            <div class="bt-flow-lbl">Purchased</div>
        </div>
        <div class="bt-flow-arr">→</div>
        <div class="bt-flow-step">
            <div class="bt-flow-num text-warning" id="fl-purret">—</div>
            <div class="bt-flow-lbl">Pur. Return</div>
        </div>
        <div class="bt-flow-arr">→</div>
        <div class="bt-flow-step">
            <div class="bt-flow-num text-primary" id="fl-stock">—</div>
            <div class="bt-flow-lbl">In Stock</div>
        </div>
        <div class="bt-flow-arr">→</div>
        <div class="bt-flow-step">
            <div class="bt-flow-num text-purple" id="fl-sold" style="color:#7c3aed;">—</div>
            <div class="bt-flow-lbl">Sold</div>
        </div>
        <div class="bt-flow-arr">→</div>
        <div class="bt-flow-step">
            <div class="bt-flow-num text-danger" id="fl-salret">—</div>
            <div class="bt-flow-lbl">Sale Return</div>
        </div>
        <div class="ms-auto d-flex gap-4">
            <div class="text-center">
                <div class="fw-bold text-success" id="fl-purval" style="font-size:15px;">—</div>
                <div style="font-size:10px;color:#94a3b8;">Purchase Value</div>
            </div>
            <div class="text-center">
                <div class="fw-bold" id="fl-salval" style="font-size:15px;color:#7c3aed;">—</div>
                <div style="font-size:10px;color:#94a3b8;">Sale Value</div>
            </div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="bt-stat-bar">
        <div class="bt-stat c1">
            <div class="bt-stat-label">Purchased Qty</div>
            <div class="bt-stat-value" id="s-pur">—</div>
            <div class="bt-stat-sub">Units received</div>
        </div>
        <div class="bt-stat c2">
            <div class="bt-stat-label">Sold Qty</div>
            <div class="bt-stat-value" id="s-sol">—</div>
            <div class="bt-stat-sub">Units sold</div>
        </div>
        <div class="bt-stat c3">
            <div class="bt-stat-label">Pur. Return</div>
            <div class="bt-stat-value" id="s-prt">—</div>
            <div class="bt-stat-sub">Returned to supplier</div>
        </div>
        <div class="bt-stat c4">
            <div class="bt-stat-label">Sale Return</div>
            <div class="bt-stat-value" id="s-srt">—</div>
            <div class="bt-stat-sub">Returned by customer</div>
        </div>
        <div class="bt-stat c5">
            <div class="bt-stat-label">Closing Stock</div>
            <div class="bt-stat-value" id="s-stk">—</div>
            <div class="bt-stat-sub">Currently in stock</div>
        </div>
        <div class="bt-stat c6">
            <div class="bt-stat-label">Transactions</div>
            <div class="bt-stat-value" id="s-txn">—</div>
            <div class="bt-stat-sub">Total lines</div>
        </div>
    </div>

    <!-- Toggle View -->
    <div class="d-flex gap-2 pt-1">
        <button class="btn btn-sm btn-primary"   id="view-timeline" onclick="switchView('timeline')">📋 Timeline</button>
        <button class="btn btn-sm btn-outline-secondary" id="view-table" onclick="switchView('table')">📊 Table</button>
    </div>

    <!-- Timeline View -->
    <div id="div-timeline" class="pb-3">
        <div class="bt-timeline" id="bt-timeline-body"></div>
    </div>

    <!-- Table View -->
    <div id="div-table" class="px-0 pb-0" style="display:none;">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="bt-table">
                <thead class="thead-light">
                    <tr>
                        <th>Voucher No</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Item</th>
                        <th>Batch</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Free</th>
                        <th class="text-end">Value</th>
                        <th>Party</th>
                        <th>Order No</th>
                    </tr>
                </thead>
                <tbody id="bt-tbody"></tbody>
            </table>
        </div>
    </div>

</div><!-- /bt-results -->

</div><!-- /content -->
<?php require view_path . "/global/company_footer.php"; ?>
</div><!-- /page-wrapper -->
<?php require view_path . "/global/footer.php"; ?>

<script>
var traceData  = [];
var traceSum   = {};
var activeView = 'timeline';

function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB', 'request-on': Date.now()
    };
}
function fmtMoney(v) {
    return '&#8377;' + parseFloat(v || 0).toLocaleString('en-IN', { minimumFractionDigits:2, maximumFractionDigits:2 });
}
function fmtNum(v) {
    return parseFloat(v || 0).toLocaleString('en-IN', { maximumFractionDigits:2 });
}
function fmtDate(ts) {
    if (!ts || ts == 0) return '—';
    return new Date(parseFloat(ts) * 1000).toLocaleDateString('en-IN', { day:'2-digit', month:'short', year:'numeric' });
}
function vchClass(vt) {
    vt = (vt || '').toUpperCase();
    if (vt === 'PURCHASE') return 'purchase';
    if (vt === 'SALE')     return 'sale';
    if (vt.indexOf('PURCHASE') >= 0 && vt.indexOf('RETURN') >= 0) return 'purret';
    if (vt.indexOf('SALE') >= 0     && vt.indexOf('RETURN') >= 0) return 'salret';
    return '';
}

/* ── Search ─────────────────────────────────────── */
function search() {
    var bn = document.getElementById('bt-batch-input').value.trim();
    if (!bn) { toastr.warning('Please enter a batch number.'); return; }

    document.getElementById('bt-loading').style.display  = '';
    document.getElementById('bt-results').style.display  = 'none';
    document.getElementById('bt-empty').style.display    = 'none';

    $.ajax({
        url: '/api/inventory_reports/batch_traceability',
        type: 'POST',
        data: { BATCH_NO: bn },
        headers: authHeaders(),
        success: function(resp) {
            document.getElementById('bt-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }

            if (parseInt(json.SUCCESS) !== 1) {
                toastr.error(json.MESSAGE || 'Failed to trace batch.');
                return;
            }
            if (!json.RS || json.RS.length === 0) {
                document.getElementById('bt-empty').style.display = '';
                return;
            }

            traceData = json.RS;
            traceSum  = json.SUMMARY || {};
            buildInfoCard(traceSum);
            buildStats(traceSum);
            buildTimeline(traceData);
            buildTableView(traceData);
            document.getElementById('bt-results').style.display = '';
        },
        error: function() {
            document.getElementById('bt-loading').style.display = 'none';
            toastr.error('Failed to trace batch.');
        }
    });
}

function reset() {
    document.getElementById('bt-batch-input').value = '';
    document.getElementById('bt-results').style.display = 'none';
    document.getElementById('bt-empty').style.display   = 'none';
    traceData = []; traceSum = {};
}

/* ── Info Card ──────────────────────────────────── */
function buildInfoCard(s) {
    document.getElementById('bi-batch').textContent = s.BATCH_NO || '—';

    // Item name(s)
    var items = s.ITEM_LIST || {};
    var itemNames = Object.values(items);
    document.getElementById('bi-item').textContent = itemNames.length > 0 ? itemNames[0] + (itemNames.length > 1 ? ' +' + (itemNames.length-1) + ' more' : '') : '—';

    document.getElementById('bi-mfg').textContent  = fmtDate(s.MFG_DATE);
    document.getElementById('bi-exp').textContent  = fmtDate(s.EXP_DATE);
    document.getElementById('bi-mrp').textContent  = s.MRP > 0 ? '₹' + parseFloat(s.MRP).toFixed(2) : '—';
    document.getElementById('bi-parties').textContent = s.UNIQUE_PARTIES || 0;
    document.getElementById('bi-txns').textContent    = s.TOTAL_LINES    || 0;

    var es = s.EXP_STATUS || 'NO_DATE';
    var badge = document.getElementById('bi-exp-badge');
    badge.className = 'exp-badge exp-' + es;
    badge.textContent = es === 'EXPIRED' ? '⚠ EXPIRED' : es === 'CRITICAL' ? '🔴 CRITICAL (<30d)' : es === 'NEAR' ? '🟡 NEAR EXPIRY' : es === 'GOOD' ? '✅ GOOD' : 'NO EXPIRY';

    var dl = s.DAYS_LEFT;
    document.getElementById('bi-days').textContent = dl !== null ? (dl < 0 ? 'Expired ' + Math.abs(dl) + ' days ago' : dl + ' days remaining') : '';
}

/* ── Flow Bar ───────────────────────────────────── */
function buildStats(s) {
    document.getElementById('fl-purchased').textContent = fmtNum(s.PURCHASED_QTY);
    document.getElementById('fl-purret').textContent    = fmtNum(s.PUR_RETURN_QTY);
    document.getElementById('fl-stock').textContent     = fmtNum(s.CLOSING_STOCK);
    document.getElementById('fl-sold').textContent      = fmtNum(s.SOLD_QTY);
    document.getElementById('fl-salret').textContent    = fmtNum(s.SAL_RETURN_QTY);
    document.getElementById('fl-purval').innerHTML      = fmtMoney(s.PURCHASE_VALUE);
    document.getElementById('fl-salval').innerHTML      = fmtMoney(s.SALE_VALUE);

    document.getElementById('s-pur').textContent = fmtNum(s.PURCHASED_QTY);
    document.getElementById('s-sol').textContent = fmtNum(s.SOLD_QTY);
    document.getElementById('s-prt').textContent = fmtNum(s.PUR_RETURN_QTY);
    document.getElementById('s-srt').textContent = fmtNum(s.SAL_RETURN_QTY);
    document.getElementById('s-stk').textContent = fmtNum(s.CLOSING_STOCK);
    document.getElementById('s-txn').textContent = s.TOTAL_LINES || 0;
}

/* ── Timeline ───────────────────────────────────── */
function buildTimeline(rows) {
    var body = document.getElementById('bt-timeline-body');
    body.innerHTML = '';

    rows.forEach(function(r) {
        var vc  = vchClass(r.VCH_TYPE);
        var qty = parseFloat(r.QNTY || 0) + parseFloat(r.FREE_QNTY || 0);

        var card = document.createElement('div');
        card.className = 'bt-event ' + vc;
        card.innerHTML =
            '<div class="bt-event-card">' +
            '  <div class="d-flex justify-content-between align-items-start">' +
            '    <div>' +
            '      <div class="bt-vch-type ' + vc + '">' + (r.VCH_TYPE || '—') + '</div>' +
            '      <div style="font-weight:700;font-size:14px;color:#1e293b;">' + (r.VOUCHER_NO || '—') + '</div>' +
            '      <div style="font-size:12px;color:#64748b;">' + (r.ITEM_NAME || '—') + ' &bull; Batch: <strong>' + (r.BATCH_NO || '—') + '</strong></div>' +
            '      <div style="font-size:11px;color:#94a3b8;margin-top:2px;">📍 ' + (r.LEDGER_NAME || '—') + (r.ORDER_NO ? ' &bull; Order: ' + r.ORDER_NO : '') + '</div>' +
            '    </div>' +
            '    <div class="text-end">' +
            '      <div style="font-size:13px;color:#64748b;">' + fmtDate(r.LONGDATE) + '</div>' +
            '      <div style="font-size:18px;font-weight:900;color:#1e293b;margin-top:2px;">' + fmtNum(qty) + ' <span style="font-size:11px;font-weight:400;">units</span></div>' +
            '      <div style="font-size:13px;font-weight:700;color:#6d28d9;">' + fmtMoney(r.TOTAL_AMOUNT) + '</div>' +
            '    </div>' +
            '  </div>' +
            '</div>';
        body.appendChild(card);
    });
}

/* ── Table View ─────────────────────────────────── */
function buildTableView(rows) {
    var tbody = document.getElementById('bt-tbody');
    tbody.innerHTML = '';
    rows.forEach(function(r) {
        var vc  = vchClass(r.VCH_TYPE);
        var qty = parseFloat(r.QNTY || 0);
        var fqty= parseFloat(r.FREE_QNTY || 0);
        var tr  = document.createElement('tr');
        tr.innerHTML =
            '<td><strong style="color:#6d28d9;">' + (r.VOUCHER_NO || '—') + '</strong></td>' +
            '<td><span class="bt-vch-type ' + vc + '">' + (r.VCH_TYPE || '—') + '</span></td>' +
            '<td style="font-size:12px;color:#64748b;">' + fmtDate(r.LONGDATE) + '</td>' +
            '<td style="font-size:12px;">' + (r.ITEM_NAME || '—') + '</td>' +
            '<td><code>' + (r.BATCH_NO || '—') + '</code></td>' +
            '<td class="text-end">' + fmtNum(qty) + '</td>' +
            '<td class="text-end">' + fmtNum(fqty) + '</td>' +
            '<td class="text-end fw-bold">' + fmtMoney(r.TOTAL_AMOUNT) + '</td>' +
            '<td style="font-size:12px;color:#64748b;">' + (r.LEDGER_NAME || '—') + '</td>' +
            '<td style="font-size:11px;color:#94a3b8;">' + (r.ORDER_NO || '—') + '</td>';
        tbody.appendChild(tr);
    });
}

/* ── View Switcher ──────────────────────────────── */
function switchView(v) {
    activeView = v;
    document.getElementById('div-timeline').style.display = (v === 'timeline') ? '' : 'none';
    document.getElementById('div-table').style.display    = (v === 'table')    ? '' : 'none';
    document.getElementById('view-timeline').className = 'btn btn-sm ' + (v === 'timeline' ? 'btn-primary' : 'btn-outline-secondary');
    document.getElementById('view-table').className    = 'btn btn-sm ' + (v === 'table'    ? 'btn-primary' : 'btn-outline-secondary');
}

/* ── CSV Export ─────────────────────────────────── */
function exportCSV() {
    if (!traceData.length) { toastr.warning('No data to export.'); return; }
    var rows = [['Voucher No','Type','Date','Item','Code','Batch No','Qty','Free Qty','MRP','Taxable Value','Tax','Total Amount','Party','Order No']];
    traceData.forEach(function(r) {
        rows.push([
            r.VOUCHER_NO||'', r.VCH_TYPE||'',
            r.LONGDATE ? new Date(parseFloat(r.LONGDATE)*1000).toLocaleDateString('en-IN') : '',
            r.ITEM_NAME||'', r.ITEM_CODE||'', r.BATCH_NO||'',
            parseFloat(r.QNTY||0).toFixed(2), parseFloat(r.FREE_QNTY||0).toFixed(2),
            parseFloat(r.MRP||0).toFixed(2), parseFloat(r.TAXABLE_VALUE||0).toFixed(2),
            parseFloat(r.TAX_AMOUNT||0).toFixed(2), parseFloat(r.TOTAL_AMOUNT||0).toFixed(2),
            r.LEDGER_NAME||'', r.ORDER_NO||''
        ]);
    });
    var csv = rows.map(function(r){ return r.map(function(c){return '"'+String(c).replace(/"/g,'""')+'"';}).join(','); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
    a.download = 'batch_trace_' + (traceSum.BATCH_NO||'export') + '.csv';
    a.click();
}
</script>
