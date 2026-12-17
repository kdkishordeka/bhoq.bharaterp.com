<?php require view_path . "/global/head.php"; ?>
<style>
/* ── Summary stat bar ───────────────────────────────── */
.dps-stat-bar {
    display:grid; grid-template-columns:repeat(5,1fr); gap:12px;
    margin-bottom: 10px;
}
.dps-stat {
    background:#fff; border-radius:12px; padding:14px 16px;
    box-shadow:0 2px 12px rgba(0,0,0,.07); border-left:4px solid #e5e7eb;
    transition:transform .15s, box-shadow .15s;
}
.dps-stat:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,.11); }
.dps-stat.c1 { border-color:#6d28d9; }
.dps-stat.c2 { border-color:#0ea5e9; }
.dps-stat.c3 { border-color:#f59e0b; }
.dps-stat.c4 { border-color:#ef4444; }
.dps-stat.c5 { border-color:#10b981; }
.dps-stat-label { font-size:10px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; }
.dps-stat-value { font-size:18px; font-weight:900; color:#1e293b; margin-top:2px; line-height:1.1; }
.dps-stat-sub   { font-size:11px; color:#94a3b8; margin-top:2px; }

/* ── Party row — rank badge ─────────────────────────── */
.rank-badge {
    width:28px; height:28px; border-radius:50%; display:inline-flex;
    align-items:center; justify-content:center; font-weight:800;
    font-size:11px; margin-right:4px;
}
.rank-1 { background:#fef3c7; color:#d97706; }
.rank-2 { background:#e0e7ff; color:#4338ca; }
.rank-3 { background:#dcfce7; color:#16a34a; }
.rank-n { background:#f1f5f9; color:#64748b; }

/* ── Share bar ─────────────────────────────────────── */
.share-bar-outer { width:100%; background:#f1f5f9; border-radius:6px; height:6px; min-width:70px; }
.share-bar-inner { height:6px; border-radius:6px; background:linear-gradient(90deg,#7c3aed,#0ea5e9); }

/* ── Drilldown modal ─────────────────────────────────── */
.dps-modal-inner { max-height:70vh; overflow-y:auto; }
.inv-row-date   { font-size:11px; color:#64748b; }

/* ── VCH toggle ─────────────────────────────────── */
.vch-toggle { display:flex; background:#f1f5f9; border-radius:20px; padding:3px; gap:0; }
.vch-btn { padding:5px 18px; border-radius:18px; font-size:12px; font-weight:700; color:#64748b; cursor:pointer; border:none; background:transparent; transition:all .18s; }
.vch-btn.active { background:#fff; color:#6d28d9; box-shadow:0 1px 6px rgba(0,0,0,.10); }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0px;border-radius:0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
    <div class="add-item d-flex align-items-center gap-3 flex-wrap">
        <div class="page-title">
            <h4 class="fw-bold" id="page-title-label">Distributor-wise Purchase Summary</h4>
            <h6>Party-wise aggregated purchase totals — click a row to see invoices</h6>
        </div>
    </div>
    <ul class="table-top-head">
        <li class="me-2"><a onclick="exportCSV()" data-bs-toggle="tooltip" title="Export CSV" style="cursor:pointer;"><img src="/assets/img/icons/excel.svg" alt="CSV"></a></li>
        <li class="me-2"><a onclick="window.print()" data-bs-toggle="tooltip" title="Print"><i class="ti ti-printer"></i></a></li>
        <li class="me-2"><a onclick="loadData()" data-bs-toggle="tooltip" title="Refresh"><i class="ti ti-refresh"></i></a></li>
    </ul>
</div>

<!-- ── Stat Bar (5 cards) ──────────────────────────── -->
<div class="dps-stat-bar" id="stat-bar" style="display:none;">
    <div class="dps-stat c1">
        <div class="dps-stat-label">Grand Total</div>
        <div class="dps-stat-value" id="s-grand-total">₹—</div>
        <div class="dps-stat-sub" id="s-vch-type">purchase value</div>
    </div>
    <div class="dps-stat c2">
        <div class="dps-stat-label">Total Parties</div>
        <div class="dps-stat-value" id="s-parties">—</div>
        <div class="dps-stat-sub">Distributors</div>
    </div>
    <div class="dps-stat c3">
        <div class="dps-stat-label">Total Bills</div>
        <div class="dps-stat-value" id="s-invoices">—</div>
        <div class="dps-stat-sub">Invoices</div>
    </div>
    <div class="dps-stat c4">
        <div class="dps-stat-label">Total Discount</div>
        <div class="dps-stat-value" id="s-disc">₹—</div>
        <div class="dps-stat-sub">Trade + Cash</div>
    </div>
    <div class="dps-stat c5">
        <div class="dps-stat-label">Avg Per Party</div>
        <div class="dps-stat-value" id="s-avg">₹—</div>
        <div class="dps-stat-sub">Net payable</div>
    </div>
</div>

<!-- ── Filters + Table Card ─────────────────────────── -->
<div class="card" style="border-radius:0;margin-top:0;">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2">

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

            <input type="date" class="form-control form-control-sm" id="date-from" style="width:145px;" onchange="loadData()">
            <span class="text-muted small">to</span>
            <input type="date" class="form-control form-control-sm" id="date-to"   style="width:145px;" onchange="loadData()">

            <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                <i class="ti ti-x me-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- Loading -->
    <div id="dps-loading" style="display:none;padding:60px;text-align:center;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-2 text-muted">Loading data…</div>
    </div>

    <!-- Main Table -->
    <div class="card-body p-0" id="dps-table-wrap" style="display:none;">
        <div class="table-responsive">
            <table class="table table-hover" id="dps-table">
                <thead class="thead-light">
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Distributor / Party</th>
                        <th class="text-center" style="width:70px;">Bills</th>
                        <th class="text-end" style="width:80px;">Qty</th>
                        <th class="text-end" style="width:130px;">Gross Value</th>
                        <th class="text-end" style="width:110px;">Discount</th>
                        <th class="text-end" style="width:130px;">Net Payable</th>
                        <th style="width:120px;">Value Share</th>
                        <th class="text-center" style="width:100px;">Last Bill</th>
                        <th class="text-center" style="width:60px;">View</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot>
                    <tr style="background:#f8fafc;font-weight:800;font-size:13px;">
                        <td colspan="2">TOTAL</td>
                        <td class="text-center" id="ft-bills">—</td>
                        <td class="text-end"    id="ft-qty">—</td>
                        <td class="text-end"    id="ft-gross">—</td>
                        <td class="text-end"    id="ft-disc">—</td>
                        <td class="text-end"    id="ft-net">—</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div><!-- /card -->

</div><!-- /content -->
<?php require view_path . "/global/company_footer.php"; ?>
</div><!-- /page-wrapper -->

<!-- ══════════════════════════════════════════════════
     Drilldown Modal — Invoice list for a party
══════════════════════════════════════════════════ -->
<div class="modal fade" id="drilldownModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#6d28d9,#0ea5e9);color:#fff;">
                <div>
                    <h5 class="modal-title mb-0" id="modal-party-name">Invoices</h5>
                    <small id="modal-subtitle" style="opacity:.85;"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div id="inv-loading" style="padding:50px;text-align:center;">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
                <div class="dps-modal-inner" id="inv-table-wrap" style="display:none;">
                    <table class="table table-hover mb-0" id="inv-table">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>Voucher No</th>
                                <th>Date</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Gross</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">Net Payable</th>
                                <th>Order No</th>
                            </tr>
                        </thead>
                        <tbody id="inv-tbody"></tbody>
                        <tfoot>
                            <tr style="background:#f8fafc;font-weight:800;">
                                <td colspan="2">TOTAL</td>
                                <td class="text-end" id="inv-ft-qty">—</td>
                                <td class="text-end" id="inv-ft-gross">—</td>
                                <td class="text-end" id="inv-ft-disc">—</td>
                                <td class="text-end" id="inv-ft-net">—</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-success btn-sm" onclick="exportInvCSV()">
                    <i class="ti ti-download me-1"></i> Export CSV
                </button>
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
/* State */
var masterData     = [];
var currentInvData = [];
var activeVch      = 'PURCHASE';
var dpsTable;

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

/* ── Init ─────────────────────────────────────── */
$(document).ready(function () {
    dpsTable = $('#dps-table').DataTable({
        pageLength: 50,
        order: [[6, 'desc']],
        columnDefs: [{ orderable: false, targets: [0, 7, 8, 9] }],
        language: {
            search: ' ', sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search party…',
            info: '_START_ – _END_ of _TOTAL_',
            paginate: { next: '<i class="fa fa-angle-right"></i>', previous: '<i class="fa fa-angle-left"></i>' }
        },
        sDom: 'fBtlpi',
        initComplete: function () {
            $('.dataTables_filter').first().appendTo('.search-input');
        }
    });

    var today   = new Date();
    var fyStart = today.getMonth() >= 3
        ? new Date(today.getFullYear(), 3, 1)
        : new Date(today.getFullYear() - 1, 3, 1);
    document.getElementById('date-from').value = fyStart.toISOString().slice(0, 10);
    document.getElementById('date-to').value   = today.toISOString().slice(0, 10);

    loadData();
});

/* ── Load main summary ─────────────────────────── */
function loadData() {
    var df   = document.getElementById('date-from').value;
    var dt   = document.getElementById('date-to').value;
    var post = { VCH_TYPE: activeVch };
    if (df) post.DATE_FROM = df;
    if (dt) post.DATE_TO   = dt;

    document.getElementById('dps-loading').style.display    = '';
    document.getElementById('dps-table-wrap').style.display = 'none';
    document.getElementById('stat-bar').style.display       = 'none';

    $.ajax({
        url: '/api/inventory_reports/distributor_purchase_summary',
        type: 'POST', data: post, headers: authHeaders(),
        success: function(resp) {
            document.getElementById('dps-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            if (parseInt(json.SUCCESS) !== 1) {
                toastr.error(json.MESSAGE || 'Failed to load data.');
                document.getElementById('dps-table-wrap').style.display = '';
                return;
            }
            masterData = json.RS || [];
            buildStats(json.SUMMARY || {});
            renderTable(masterData, json.SUMMARY || {});
            document.getElementById('dps-table-wrap').style.display = '';
            document.getElementById('stat-bar').style.display       = 'grid';
            document.getElementById('page-title-label').textContent =
                (activeVch === 'PURCHASE' ? 'Distributor-wise Purchase Summary' : 'Customer-wise Sale Summary');
        },
        error: function() {
            document.getElementById('dps-loading').style.display    = 'none';
            document.getElementById('dps-table-wrap').style.display = '';
            toastr.error('Failed to load data.');
        }
    });
}

/* ── Stat cards ─────────────────────────────────── */
function buildStats(s) {
    var total   = parseFloat(s.GRAND_TOTAL  || 0);
    var parties = parseInt(s.TOTAL_PARTIES  || 1);
    document.getElementById('s-grand-total').innerHTML = fmtMoney(total);
    document.getElementById('s-parties').textContent   = parties;
    document.getElementById('s-invoices').textContent  = s.TOTAL_INVOICES || 0;
    document.getElementById('s-disc').innerHTML        = fmtMoney(s.GRAND_DISC || 0);
    document.getElementById('s-avg').innerHTML         = fmtMoney(parties > 0 ? (total / parties) : 0);
    document.getElementById('s-vch-type').textContent  = (s.VCH_TYPE || 'PURCHASE').toLowerCase() + ' value';
}

/* ── Render DataTable ───────────────────────────── */
function renderTable(rows, summary) {
    dpsTable.clear();

    var grandTotal = parseFloat(summary.GRAND_TOTAL || 0);
    var tBills = 0, tQty = 0, tGross = 0, tDisc = 0, tNet = 0;

    rows.forEach(function(r, idx) {
        var rank  = idx + 1;
        var net   = parseFloat(r.GRAND_TOTAL  || 0);
        var gross = parseFloat(r.ITEM_TOTAL   || 0);   // SUM_ITEM_TOTAL aliased to ITEM_TOTAL
        var disc  = parseFloat(r.TOTAL_DISC   || 0);   // TOTAL_DISC_AMOUNT aliased
        var qty   = parseFloat(r.TOTAL_QTY    || 0);   // TOTAL_QNTY aliased
        var bills = parseInt(r.INVOICE_COUNT  || 0);
        var share = grandTotal > 0 ? (net / grandTotal * 100).toFixed(1) : '0.0';

        tBills += bills; tQty += qty;
        tGross += gross; tDisc += disc; tNet += net;

        var rankCls = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-n';
        var rankBdg = '<span class="rank-badge ' + rankCls + '">#' + rank + '</span>';

        var shareBar =
            '<div style="font-size:11px;color:#64748b;text-align:right;margin-bottom:1px;">' + share + '%</div>' +
            '<div class="share-bar-outer"><div class="share-bar-inner" style="width:' + Math.min(100, parseFloat(share)) + '%;"></div></div>';

        var drillBtn =
            '<button class="btn btn-outline-primary btn-xs" style="font-size:11px;padding:2px 10px;" ' +
            'onclick="openDrilldown(' + r.LEDGER_ID + ',\'' + (r.LEDGER_NAME || '').replace(/'/g, "\\'") + '\')">' +
            '<i class="ti ti-eye"></i></button>';

        dpsTable.row.add([
            rankBdg,
            '<div style="font-weight:700;color:#1e293b;">' + (r.LEDGER_NAME || '—') + '</div>' +
            '<div style="font-size:10px;color:#94a3b8;">ID: ' + (r.LEDGER_ID || '') + '</div>',
            '<span class="text-center d-block">' + bills + '</span>',
            '<span class="text-end d-block">' + fmtNum(qty) + '</span>',
            '<span class="text-end d-block">' + fmtMoney(gross) + '</span>',
            '<span class="text-end d-block text-danger">' + fmtMoney(disc) + '</span>',
            '<span class="text-end d-block fw-bold text-success">' + fmtMoney(net) + '</span>',
            shareBar,
            '<span class="inv-row-date text-center d-block">' + fmtDate(r.LAST_PURCHASE_DATE) + '</span>',
            drillBtn
        ]);
    });

    dpsTable.draw();

    document.getElementById('ft-bills').textContent = tBills.toLocaleString('en-IN');
    document.getElementById('ft-qty').textContent   = fmtNum(tQty);
    document.getElementById('ft-gross').innerHTML   = fmtMoney(tGross);
    document.getElementById('ft-disc').innerHTML    = fmtMoney(tDisc);
    document.getElementById('ft-net').innerHTML     = '<strong>' + fmtMoney(tNet) + '</strong>';
}

/* ── Drilldown modal ────────────────────────────── */
function openDrilldown(ledgerId, ledgerName) {
    document.getElementById('modal-party-name').textContent = ledgerName;
    document.getElementById('modal-subtitle').textContent   = 'All ' + activeVch + ' invoices in selected date range';
    document.getElementById('inv-loading').style.display    = '';
    document.getElementById('inv-table-wrap').style.display = 'none';

    new bootstrap.Modal(document.getElementById('drilldownModal')).show();

    var df   = document.getElementById('date-from').value;
    var dt   = document.getElementById('date-to').value;
    var post = { LEDGER_ID: ledgerId, VCH_TYPE: activeVch };
    if (df) post.DATE_FROM = df;
    if (dt) post.DATE_TO   = dt;

    $.ajax({
        url: '/api/inventory_reports/distributor_purchase_invoices',
        type: 'POST', data: post, headers: authHeaders(),
        success: function(resp) {
            document.getElementById('inv-loading').style.display = 'none';
            var json; try { json = JSON.parse(resp); } catch(e) { json = {}; }
            currentInvData = json.RS || [];
            renderInvoices(currentInvData);
            document.getElementById('inv-table-wrap').style.display = '';
        },
        error: function() {
            document.getElementById('inv-loading').style.display = 'none';
            toastr.error('Failed to load invoices.');
        }
    });
}

function renderInvoices(rows) {
    var tbody   = document.getElementById('inv-tbody');
    tbody.innerHTML = '';
    var tQty = 0, tGross = 0, tDisc = 0, tNet = 0;

    rows.forEach(function(r) {
        var qty   = parseFloat(r.TOTAL_QTY   || 0);   // TOTAL_QNTY aliased
        var gross = parseFloat(r.ITEM_TOTAL  || 0);   // SUM_ITEM_TOTAL aliased
        var disc  = parseFloat(r.TOTAL_DISC  || 0);   // TOTAL_DISC_AMOUNT aliased
        var net   = parseFloat(r.GRAND_TOTAL || 0);
        tQty += qty; tGross += gross; tDisc += disc; tNet += net;

        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><strong style="color:#6d28d9;">' + (r.VOUCHER_NO || '—') + '</strong></td>' +
            '<td class="inv-row-date">' + fmtDate(r.LONGDATE) + '</td>' +
            '<td class="text-end">' + fmtNum(qty) + '</td>' +
            '<td class="text-end">' + fmtMoney(gross) + '</td>' +
            '<td class="text-end text-danger">' + fmtMoney(disc) + '</td>' +
            '<td class="text-end fw-bold text-success">' + fmtMoney(net) + '</td>' +
            '<td style="font-size:11px;color:#94a3b8;">' + (r.ORDER_NO || '—') + '</td>';
        tbody.appendChild(tr);
    });

    document.getElementById('inv-ft-qty').textContent  = fmtNum(tQty);
    document.getElementById('inv-ft-gross').innerHTML  = fmtMoney(tGross);
    document.getElementById('inv-ft-disc').innerHTML   = fmtMoney(tDisc);
    document.getElementById('inv-ft-net').innerHTML    = '<strong>' + fmtMoney(tNet) + '</strong>';
}

/* ── Controls ───────────────────────────────────── */
function setVch(type) {
    activeVch = type;
    document.getElementById('btn-PURCHASE').classList.toggle('active', type === 'PURCHASE');
    document.getElementById('btn-SALE').classList.toggle('active',     type === 'SALE');
    loadData();
}

function resetFilters() {
    activeVch = 'PURCHASE';
    document.getElementById('btn-PURCHASE').classList.add('active');
    document.getElementById('btn-SALE').classList.remove('active');
    var today   = new Date();
    var fyStart = today.getMonth() >= 3 ? new Date(today.getFullYear(),3,1) : new Date(today.getFullYear()-1,3,1);
    document.getElementById('date-from').value = fyStart.toISOString().slice(0,10);
    document.getElementById('date-to').value   = today.toISOString().slice(0,10);
    loadData();
}

/* ── CSV Exports ────────────────────────────────── */
function exportCSV() {
    if (!masterData.length) { toastr.warning('No data to export.'); return; }
    var rows = [['Rank','Party Name','Ledger ID','Bills','Qty','Gross Value','Total Discount','Net Payable','Last Bill Date']];
    masterData.forEach(function(r, i) {
        rows.push([
            i+1, r.LEDGER_NAME||'', r.LEDGER_ID||'', r.INVOICE_COUNT||0,
            parseFloat(r.TOTAL_QTY||0).toFixed(2),
            parseFloat(r.ITEM_TOTAL||0).toFixed(2),
            parseFloat(r.TOTAL_DISC||0).toFixed(2),
            parseFloat(r.GRAND_TOTAL||0).toFixed(2),
            r.LAST_PURCHASE_DATE ? new Date(parseFloat(r.LAST_PURCHASE_DATE)*1000).toLocaleDateString('en-IN') : ''
        ]);
    });
    downloadCSV(rows, 'distributor_' + activeVch.toLowerCase() + '_' + new Date().toISOString().slice(0,10) + '.csv');
}

function exportInvCSV() {
    if (!currentInvData.length) { toastr.warning('No data to export.'); return; }
    var rows = [['Voucher No','Date','Qty','Gross','Discount','Net Payable','Order No']];
    currentInvData.forEach(function(r) {
        rows.push([
            r.VOUCHER_NO||'',
            r.LONGDATE ? new Date(parseFloat(r.LONGDATE)*1000).toLocaleDateString('en-IN') : '',
            parseFloat(r.TOTAL_QTY||0).toFixed(2),
            parseFloat(r.ITEM_TOTAL||0).toFixed(2),
            parseFloat(r.TOTAL_DISC||0).toFixed(2),
            parseFloat(r.GRAND_TOTAL||0).toFixed(2),
            r.ORDER_NO||''
        ]);
    });
    downloadCSV(rows, 'invoices_' + new Date().toISOString().slice(0,10) + '.csv');
}

function downloadCSV(rows, filename) {
    var csv = rows.map(function(r){ return r.map(function(c){ return '"'+String(c).replace(/"/g,'""')+'"'; }).join(','); }).join('\r\n');
    var a   = document.createElement('a');
    a.href  = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
    a.download = filename;
    a.click();
}
</script>
