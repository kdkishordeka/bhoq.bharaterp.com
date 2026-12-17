<?php require view_path . "/global/head.php"; ?>
<style>
/* ── Summary stat cards ──────────────────────────── */
.bt-stat-bar { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin-bottom: 10px; }
.bt-stat { background:#fff; border-radius:12px; padding:16px; box-shadow:0 3px 12px rgba(0,0,0,.06); border-left:4px solid #e5e7eb; transition:transform 0.2s, box-shadow 0.2s; }
.bt-stat:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(0,0,0,.1); }
.bt-stat.c1{border-color:#3b82f6;} /* Items */
.bt-stat.c2{border-color:#10b981;} /* Sold Qty */
.bt-stat.c3{border-color:#8b5cf6;} /* Sale Value */
.bt-stat.c4{border-color:#ec4899;} /* Cost Value */
.bt-stat.c5{border-color:#f59e0b;} /* Profit */

.bt-stat-label { font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; }
.bt-stat-value { font-size:20px; font-weight:900; color:#1e293b; margin-top:4px; }
.bt-stat-sub   { font-size:11px; color:#94a3b8; margin-top:4px; }

/* ── Progress bar for Margin % ───────────────────── */
.margin-bar { height:6px; background:#f1f5f9; border-radius:10px; overflow:hidden; width:100%; display:inline-block; margin-top:4px; }
.margin-fill { height:100%; border-radius:10px; transition:width 0.5s ease-in-out; }
.margin-high { background:linear-gradient(90deg, #10b981, #34d399); }
.margin-med  { background:linear-gradient(90deg, #f59e0b, #fbbf24); }
.margin-low  { background:linear-gradient(90deg, #ef4444, #f87171); }

/* ── Table Styling ───────────────────────────────── */
#prof-table tbody tr { transition:background-color 0.15s; }
#prof-table tbody tr:hover { background-color:#f8fafc; cursor:pointer; }
.badge-margin { font-size:11px; font-weight:800; padding:4px 8px; border-radius:6px; }
</style>

<div class="page-wrapper">
<div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
    <div class="add-item d-flex align-items-center gap-3 flex-wrap">
        <div class="page-title">
            <h4 class="fw-bold" style="font-size:22px;color:#1e293b;">📈 Item Profitability & Margin</h4>
            <h6 style="color:#64748b;font-weight:500;">Analyze gross profit and margin percentages across sold items</h6>
        </div>
    </div>
    <ul class="table-top-head">
        <li class="me-2"><a onclick="exportCSV()" data-bs-toggle="tooltip" title="Export CSV" style="cursor:pointer;background:#f8fafc;padding:8px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);"><img src="/assets/img/icons/excel.svg" alt="CSV" style="width:20px;"></a></li>
        <li class="me-2"><a onclick="window.print()" data-bs-toggle="tooltip" title="Print" style="cursor:pointer;background:#f8fafc;padding:8px 12px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);"><i class="ti ti-printer" style="font-size:18px;color:#64748b;"></i></a></li>
    </ul>
</div>


<!-- ── Summary Stats ───────────────────────────────── -->
<div class="bt-stat-bar">
    <div class="bt-stat c1">
        <div class="bt-stat-label">Total Items Sold</div>
        <div class="bt-stat-value" id="s-items">—</div>
        <div class="bt-stat-sub">Unique products recorded</div>
    </div>
    <div class="bt-stat c2">
        <div class="bt-stat-label">Quantity Sold</div>
        <div class="bt-stat-value text-success" id="s-qty">—</div>
        <div class="bt-stat-sub">Total units delivered</div>
    </div>
    <div class="bt-stat c3">
        <div class="bt-stat-label">Total Sales Value</div>
        <div class="bt-stat-value" id="s-sale" style="color:#8b5cf6;">—</div>
        <div class="bt-stat-sub">Total revenue excluding tax</div>
    </div>
    <div class="bt-stat c4">
        <div class="bt-stat-label">Total Cost Value</div>
        <div class="bt-stat-value" id="s-cost" style="color:#ec4899;">—</div>
        <div class="bt-stat-sub">Total cost of goods sold</div>
    </div>
    <div class="bt-stat c5">
        <div class="bt-stat-label" style="display:flex;justify-content:space-between;">
            <span>Gross Profit</span>
            <span id="s-margin-pct" style="color:#10b981;font-weight:900;">—</span>
        </div>
        <div class="bt-stat-value" id="s-profit" style="color:#f59e0b;">—</div>
        <div class="margin-bar"><div class="margin-fill margin-high" id="s-margin-bar" style="width:0%;"></div></div>
    </div>
</div>

<!-- ── Table ───────────────────────────────────────── -->
<div class="card" style="border-radius:12px; border:none; box-shadow:0 3px 15px rgba(0,0,0,.05); overflow:hidden;">
    
    
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        
                
                
        
        <div class="row g-3 align-items-end w-100">
            <div class="col-md-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"></span>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1" style="font-size:12px;color:#475569;">From Date</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-calendar"></i></span>
                    <input type="date" id="f-date-from" class="form-control border-start-0 ps-0" style="font-weight:600;color:#1e293b;font-size:13px;">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1" style="font-size:12px;color:#475569;">To Date</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="ti ti-calendar"></i></span>
                    <input type="date" id="f-date-to" class="form-control border-start-0 ps-0" style="font-weight:600;color:#1e293b;font-size:13px;">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1" style="font-size:12px;color:#475569;">Category</label>
                <select id="f-category" class="form-select" style="font-weight:500;font-size:13px;">
                    <option value="">All Categories</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold mb-1" style="font-size:12px;color:#475569;">Brand</label>
                <select id="f-brand" class="form-select" style="font-weight:500;font-size:13px;">
                    <option value="">All Brands</option>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary px-4 fw-bold" onclick="loadData()" id="btn-load" style="border-radius:8px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;">
                    Generate
                </button>
            </div>
            
        </div>
    </div>
    
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 datatable" id="prof-table">
                <thead style="background:#f8fafc; border-bottom:2px solid #e2e8f0;">
                    <tr>
                        <th style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Item Code</th>
                        <th style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Item Description</th>
                        <th class="text-end" style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Sold Qty</th>
                        <th class="text-end" style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Sale Value</th>
                        <th class="text-end" style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Cost Value</th>
                        <th class="text-end" style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Gross Profit</th>
                        <th class="text-end" style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;padding:12px 16px;">Margin %</th>
                    </tr>
                </thead>
                <tbody id="prof-tbody">
                </tbody>
            </table>
        </div>
    </div>
</div>

</div><!-- /content -->
<?php require view_path . "/global/company_footer.php"; ?>
</div><!-- /page-wrapper -->
<?php require view_path . "/global/footer.php"; ?>

<script>
var currData = [];
var currSum  = {};

$(document).ready(function() {
    loadSelects();
    var d = new Date();
    document.getElementById('f-date-to').value = d.toISOString().split('T')[0];
    d.setDate(1);
    document.getElementById('f-date-from').value = d.toISOString().split('T')[0];
});

function loadSelects() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters',
        type: 'POST',
        headers: authHeaders(),
        success: function(resp){
            var json; try { json = JSON.parse(resp); } catch(e){ return; }
            if(json.SUCCESS == 1) {
                var cHtml = '<option value="">All Categories</option>';
                var bHtml = '<option value="">All Brands</option>';
                (json.CATEGORIES || []).forEach(function(c){ cHtml += '<option>'+c+'</option>'; });
                (json.BRANDS || []).forEach(function(b){ bHtml += '<option>'+b+'</option>'; });
                $('#f-category').html(cHtml);
                $('#f-brand').html(bHtml);
            }
        }
    });
}

function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB', 'request-on': Date.now()
    };
}
function fmtMny(v) { return '₹'+parseFloat(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function fmtNum(v) { return parseFloat(v||0).toLocaleString('en-IN',{maximumFractionDigits:2}); }

function loadData() {
    var btn = document.getElementById('btn-load');
    btn.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i> Loading...';
    btn.disabled = true;

    $.ajax({
        url: '/api/inventory_reports/item_profitability_report',
        type: 'POST',
        headers: authHeaders(),
        data: {
            DATE_FROM: $('#f-date-from').val(),
            DATE_TO: $('#f-date-to').val(),
            CATEGORY_NAME: $('#f-category').val(),
            BRAND_NAME: $('#f-brand').val()
        },
        success: function(resp) {
            btn.innerHTML = '<i class="ti ti-refresh me-1"></i> Generate';
            btn.disabled = false;
            var json; try { json = JSON.parse(resp); } catch(e){ json = {}; }
            
            if(json.SUCCESS != 1) {
                toastr.error(json.MESSAGE || 'Failed to fetch data.');
                return;
            }
            if(!json.RS || json.RS.length === 0) {
                if($.fn.DataTable.isDataTable('#prof-table')) {
                    $('#prof-table').DataTable().clear().draw();
                } else {
                    $('#prof-tbody').empty();
                }
                updateStats({GRAND_QTY:0,GRAND_SALE:0,GRAND_COST:0,GRAND_PROFIT:0,GRAND_MARGIN:0,TOTAL_ITEMS:0});
                toastr.info('No sales data found for the selected criteria.');
                return;
            }

            currData = json.RS;
            currSum  = json.SUMMARY;
            renderTable(json.RS);
            updateStats(json.SUMMARY);
        },
        error: function() {
            btn.innerHTML = '<i class="ti ti-refresh me-1"></i> Generate';
            btn.disabled = false;
            toastr.error('Server error.');
        }
    });
}

function updateStats(s) {
    $('#s-items').text(s.TOTAL_ITEMS);
    $('#s-qty').text(fmtNum(s.GRAND_QTY));
    $('#s-sale').text(fmtMny(s.GRAND_SALE));
    $('#s-cost').text(fmtMny(s.GRAND_COST));
    
    var gp = parseFloat(s.GRAND_PROFIT || 0);
    var elGp = $('#s-profit');
    elGp.text((gp >= 0 ? '' : '-') + fmtMny(Math.abs(gp)));
    elGp.css('color', gp >= 0 ? '#10b981' : '#ef4444');

    var mrg = parseFloat(s.GRAND_MARGIN || 0);
    $('#s-margin-pct').text(mrg.toFixed(1) + '%');
    $('#s-margin-pct').css('color', mrg >= 20 ? '#10b981' : (mrg >= 5 ? '#f59e0b' : '#ef4444'));

    var bar = $('#s-margin-bar');
    bar.css('width', Math.min(100, Math.max(0, mrg)) + '%');
    bar.removeClass('margin-high margin-med margin-low');
    if (mrg >= 20) bar.addClass('margin-high');
    else if (mrg >= 5) bar.addClass('margin-med');
    else bar.addClass('margin-low');
}

function renderTable(rows) {
    if ($.fn.DataTable.isDataTable('#prof-table')) {
        var table = $('#prof-table').DataTable();
        table.clear();

        rows.forEach(function(r) {
            var qty  = parseFloat(r.TOTAL_QTY);
            var sVal = parseFloat(r.TOTAL_SALE);
            var cVal = parseFloat(r.TOTAL_COST);
            var pVal = parseFloat(r.GROSS_PROFIT);
            var mPct = parseFloat(r.MARGIN_PCT);
            
            var bgClass, txtClass;
            if(mPct >= 20) { bgClass = '#dcfce7'; txtClass = '#16a34a'; }
            else if(mPct >= 5) { bgClass = '#fef3c7'; txtClass = '#d97706'; }
            else { bgClass = '#fee2e2'; txtClass = '#dc2626'; }

            var badge = '<span class="badge-margin" style="background:'+bgClass+';color:'+txtClass+';">' + mPct.toFixed(1) + '%</span>';
            var profColor = pVal >= 0 ? '#16a34a' : '#dc2626';

            table.row.add([
                `<span style="color:#64748b;font-weight:700;font-size:12px;">${r.ITEM_CODE||'—'}</span>`,
                `<div style="font-weight:700;font-size:13px;color:#1e293b;">${r.ITEM_NAME||'—'}</div><div style="font-size:11px;color:#94a3b8;margin-top:2px;">${r.CATEGORY_NAME||'—'} &bull; ${r.BRAND_NAME||'—'}</div>`,
                `<div class="text-end" style="font-weight:800;font-size:14px;color:#334155;">${fmtNum(qty)}</div>`,
                `<div class="text-end" style="font-weight:700;color:#6d28d9;font-size:13px;">${fmtMny(sVal)}</div>`,
                `<div class="text-end" style="font-weight:600;color:#94a3b8;font-size:13px;">${fmtMny(cVal)}</div>`,
                `<div class="text-end" style="font-weight:900;color:${profColor};font-size:14px;">${fmtMny(pVal)}</div>`,
                `<div class="text-end">${badge}</div>`
            ]);
        });
        table.draw();
    }
}

function exportCSV() {
    if(!currData.length) { toastr.warning('No data to export.'); return; }
    var rows = [['Item Code', 'Item Name', 'Category', 'Brand', 'Sold Qty', 'Avg Unit Sale Price', 'Unit Cost Price', 'Total Sale Value', 'Total Cost Value', 'Gross Profit', 'Margin %']];
    currData.forEach(function(r){
        rows.push([
            r.ITEM_CODE||'', r.ITEM_NAME||'', r.CATEGORY_NAME||'', r.BRAND_NAME||'',
            parseFloat(r.TOTAL_QTY||0).toFixed(2),
            parseFloat(r.AVG_SALE_PRICE||0).toFixed(2),
            parseFloat(r.UNIT_COST||0).toFixed(2),
            parseFloat(r.TOTAL_SALE||0).toFixed(2),
            parseFloat(r.TOTAL_COST||0).toFixed(2),
            parseFloat(r.GROSS_PROFIT||0).toFixed(2),
            parseFloat(r.MARGIN_PCT||0).toFixed(2)
        ]);
    });
    var csv = rows.map(function(r){return r.map(function(c){return '"'+String(c).replace(/"/g,'""')+'"';}).join(',');}).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
    a.download = 'Profitability_Report.csv';
    a.click();
}
</script>
