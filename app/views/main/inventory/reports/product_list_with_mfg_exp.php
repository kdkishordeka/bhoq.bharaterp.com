<?php require view_path . "/global/head.php"; ?>
<style>
    /* ─── Date format toggle pills ───────────────────────────────── */
    .fmt-tabs { display:flex; gap:5px; }
    .fmt-tab  {
        padding:4px 13px; border-radius:16px; font-size:12px; font-weight:600;
        border:1.5px solid #e2e8f0; cursor:pointer; background:#fff; color:#475569;
        transition:all .15s;
    }
    .fmt-tab:hover        { border-color:#6366f1; color:#6366f1; }
    .fmt-tab.fmt-active   { background:#6366f1; border-color:#6366f1; color:#fff; }

    /* ─── Hint chip ──────────────────────────────────────────────── */
    .fmt-hint {
        display:inline-block; background:#eff6ff; color:#3b82f6;
        font-size:11px; font-weight:600; padding:2px 10px; border-radius:10px;
        border:1px solid #bfdbfe; white-space:nowrap;
    }

    /* ─── Inputs ─────────────────────────────────────────────────── */
    .input-date-full  { width:140px; padding:3px 6px; font-size:12px; }
    .input-date-short { width:90px;  padding:3px 7px; font-size:13px; letter-spacing:1px; text-align:center; }

    /* ─── Row states ─────────────────────────────────────────────── */
    .saving-row   { opacity:0.4; pointer-events:none; transition:opacity .2s; }
    .saved-row td { background:#f0fdf4 !important; }
    .warn-row  td { background:#fefce8 !important; }
    .crit-row  td { background:#fff1f2 !important; }

    /* ─── Status badges ──────────────────────────────────────────── */
    .badge-ok      { background:#dcfce7; color:#15803d; font-size:11px; padding:2px 9px; border-radius:12px; font-weight:700; display:inline-block; white-space:nowrap; }
    .badge-near    { background:#fef9c3; color:#854d0e; font-size:11px; padding:2px 9px; border-radius:12px; font-weight:700; display:inline-block; white-space:nowrap; }
    .badge-expired { background:#fee2e2; color:#dc2626; font-size:11px; padding:2px 9px; border-radius:12px; font-weight:700; display:inline-block; white-space:nowrap; }
    .badge-none    { background:#f1f5f9; color:#94a3b8; font-size:11px; padding:2px 9px; border-radius:12px; font-weight:700; display:inline-block; white-space:nowrap; }

    /* ─── Edit badge ─────────────────────────────────────────────── */
    .edit-badge  { display:none; }
    .edit-active .edit-badge { display:inline-flex; }

    /* ─── Validation ─────────────────────────────────────────────── */
    input.input-invalid { border-color:#ef4444 !important; background:#fff5f5; }
    input.input-invalid::placeholder { color:#fca5a5; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0;border-radius:0;">

        <!-- ─── Page Header ──────────────────────────────────────── -->
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex align-items-center gap-3 flex-wrap">
                <div class="page-title">
                    <h4 class="fw-bold">Bulk MFG / Expiry Date Update</h4>
                    <h6>Set manufacture &amp; expiry dates for items (batch-wise)</h6>
                </div>
                <span class="badge edit-badge align-items-center gap-1"
                      style="background:#fef9c3;color:#854d0e;padding:5px 14px;border-radius:20px;font-size:12px;">
                    <i class="ti ti-pencil me-1"></i> Edit Mode — Press Enter to save each row
                </span>
            </div>
            <div class="page-btn gap-2 d-flex align-items-center">
                <a href="javascript:void(0);" class="btn btn-primary" id="edit-toggle-btn"
                   onclick="toggleEditMode()">
                    <i class="ti ti-pencil me-1"></i> Enable Edit Mode
                </a>
            </div>
        </div>

        <!-- ─── Date Format Banner (shown after Edit Mode enabled) ─── -->
        <div id="fmt-banner" style="display:none;background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:10px 24px;">
            <div class="d-flex align-items-center flex-wrap gap-3">
                <span style="font-size:13px;font-weight:600;color:#334155;">
                    <i class="ti ti-calendar me-1"></i> Date Input Format:
                </span>

                <!-- Format tabs -->
                <div class="fmt-tabs">
                    <span class="fmt-tab fmt-active" id="fmt-full"    onclick="setFmt('full')">
                        📅 Full Date <small style="font-weight:400;">(DD/MM/YYYY)</small>
                    </span>
                    <span class="fmt-tab" id="fmt-mmyyyy" onclick="setFmt('mmyyyy')">
                        📋 MM/YYYY
                    </span>
                    <span class="fmt-tab" id="fmt-mmyy"   onclick="setFmt('mmyy')">
                        📋 MM-YY
                    </span>
                </div>

                <!-- Live hint -->
                <div id="fmt-hint-box" class="d-flex align-items-center gap-2">
                    <span class="text-muted" style="font-size:12px;">Example input →</span>
                    <span class="fmt-hint" id="fmt-hint-mfg">MFG: 15/01/2024</span>
                    <span class="fmt-hint" id="fmt-hint-exp">EXP: 01/03/2026</span>
                </div>

                <div class="ms-auto">
                    <small class="text-muted">
                        <i class="ti ti-info-circle me-1"></i>
                        Month/Year formats default to <strong>1st of the month</strong>
                    </small>
                </div>
            </div>
        </div>

        <!-- ─── Filters + Table ──────────────────────────────────── -->
        <div class="card" style="border-radius:0;margin-top:0;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set flex-wrap row-gap-2">
                    <div class="search-input me-2">
                        <span class="btn-searchset">
                            <i class="ti ti-search fs-14 feather-search"></i>
                        </span>
                    </div>

                    <!-- Category -->
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-category" style="width:155px" onchange="reloadTable()">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <?php } ?>

                    <!-- Brand -->
                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-brand" style="width:145px" onchange="reloadTable()">
                            <option value="">All Brands</option>
                        </select>
                    </div>
                    <?php } ?>

                    <!-- Expiry status filter (JS-side) -->
                    <div class="me-2">
                        <select class="form-select" id="filter-exp-status" style="width:180px"
                                onchange="applyFrontendFilter()">
                            <option value="">All Items</option>
                            <option value="no_date">No Expiry Date Set</option>
                            <option value="expired">Already Expired</option>
                            <option value="near">Expiring ≤ 90 Days</option>
                            <option value="ok">Expiry &gt; 90 Days</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2" id="edit-legend" style="display:none!important;">
                    <small class="text-muted"><kbd>Enter</kbd> = save &amp; next row</small>
                    <small class="text-muted ms-2"><kbd>Tab</kbd> = next field</small>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" id="mfgexp-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28px">#</th>
                                <th>Item Name</th>
                                <th style="width:90px">Batch No</th>
                                <th>Category</th>
                                <th style="width:45px">UOM</th>
                                <th class="text-end" style="width:70px">Stock</th>
                                <th style="width:155px" id="th-mfg">
                                    MFG Date
                                    <small class="text-muted d-block" style="font-size:10px;" id="th-mfg-hint">Manufacture Date</small>
                                </th>
                                <th style="width:155px" id="th-exp">
                                    EXP Date
                                    <small class="text-muted d-block" style="font-size:10px;" id="th-exp-hint">Expiry Date</small>
                                </th>
                                <th style="width:135px">Expiry Status</th>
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
/* ═══════════════════════════════════════════════════════════════
   State
═══════════════════════════════════════════════════════════════ */
var isEdit       = false;
var currentFmt   = 'full';          // 'full' | 'mmyyyy' | 'mmyy'
var currentTable;
var NOW_SECS     = Math.floor(Date.now() / 1000);
var SECS_90D     = 90 * 86400;

/* Format meta ─────────────────────────────────────────────────── */
var FMT = {
    full   : { ph:'DD/MM/YYYY',  hint_mfg:'MFG: 15/01/2024',  hint_exp:'EXP: 01/03/2026',  header_sub:'Full date (day/month/year)' },
    mmyyyy : { ph:'MM/YYYY',     hint_mfg:'MFG: 01/2024',      hint_exp:'EXP: 03/2026',      header_sub:'Month & year only'          },
    mmyy   : { ph:'MM-YY',       hint_mfg:'MFG: 01-24',        hint_exp:'EXP: 03-26',        header_sub:'Short: MM-YY (2-digit year)' }
};

/* ═══════════════════════════════════════════════════════════════
   Auth helpers
═══════════════════════════════════════════════════════════════ */
function getAuthHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': '<?= Session::getCompanyId() ?>',
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };
}

/* ═══════════════════════════════════════════════════════════════
   Date helpers
═══════════════════════════════════════════════════════════════ */

/**
 * Unix timestamp → HTML input value string
 * full    → "2024-03-01"   (YYYY-MM-DD for type=date)
 * mmyyyy  → "03/2024"
 * mmyy    → "03-24"
 */
function tsToInputVal(ts) {
    if (!ts || parseInt(ts) <= 0) return '';
    var d  = new Date(parseInt(ts) * 1000);
    var yy = d.getFullYear();
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');

    if (currentFmt === 'full')   return yy + '-' + mm + '-' + dd;   // native date input
    if (currentFmt === 'mmyyyy') return mm + '/' + yy;
    if (currentFmt === 'mmyy')   return mm + '-' + String(yy).slice(-2);
    return yy + '-' + mm + '-' + dd;
}

/**
 * Unix timestamp → human-readable display string (read-only mode)
 */
function tsToDisplay(ts) {
    if (!ts || parseInt(ts) <= 0) return '<span class="text-muted">—</span>';
    var d   = new Date(parseInt(ts) * 1000);
    var yy  = d.getFullYear();
    var mm  = String(d.getMonth() + 1).padStart(2, '0');
    var dd  = String(d.getDate()).padStart(2, '0');
    var mon = d.toLocaleDateString('en-IN', { month:'short' });

    if (currentFmt === 'full')   return dd + ' ' + mon + ' ' + yy;
    if (currentFmt === 'mmyyyy') return mm + '/' + yy;
    if (currentFmt === 'mmyy')   return mm + '/' + String(yy).slice(-2);
    return dd + ' ' + mon + ' ' + yy;
}

/**
 * User-typed string → "YYYY-MM-DD" to send to backend
 * Returns null if the input is unrecognisable.
 */
function inputToYMD(raw, fmt) {
    raw = (raw || '').trim();
    if (!raw) return '';

    if (fmt === 'full') {
        // native date input always gives YYYY-MM-DD, just pass through
        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;   // already YMD
        // typed manually as DD/MM/YYYY
        var p1 = raw.split(/[\/\-\.]/);
        if (p1.length === 3 && p1[2].length === 4) {
            return p1[2] + '-' + p1[1].padStart(2,'0') + '-' + p1[0].padStart(2,'0');
        }
        return null; // unrecognisable
    }

    if (fmt === 'mmyyyy') {
        // MM/YYYY  or  MM-YYYY  or  M/YYYY
        var p2 = raw.split(/[\/\-]/);
        if (p2.length === 2) {
            var mo = p2[0].padStart(2,'0');
            var yr = p2[1].length === 2 ? '20' + p2[1] : p2[1];
            if (mo >= '01' && mo <= '12' && yr.length === 4) {
                return yr + '-' + mo + '-01';
            }
        }
        return null;
    }

    if (fmt === 'mmyy') {
        // MM-YY  or  MM/YY
        var p3 = raw.split(/[\/\-]/);
        if (p3.length === 2) {
            var mo3 = p3[0].padStart(2,'0');
            var yr3 = '20' + p3[1].padStart(2,'0');
            if (mo3 >= '01' && mo3 <= '12') {
                return yr3 + '-' + mo3 + '-01';
            }
        }
        return null;
    }
    return null;
}

/**
 * Build the input HTML for MFG or EXP field in edit mode
 */
function buildInput(name, rowId, ts) {
    var val = tsToInputVal(ts);
    if (currentFmt === 'full') {
        return '<input type="date" class="form-control input-date-full" name="' + name + '" id="' + name + '_' + rowId + '" value="' + val + '">';
    }
    var ph = FMT[currentFmt].ph;
    return '<input type="text" class="form-control input-date-short" name="' + name + '" id="' + name + '_' + rowId + '" ' +
           'value="' + val + '" placeholder="' + ph + '" maxlength="7" autocomplete="off">';
}

/* ═══════════════════════════════════════════════════════════════
   Expiry badge
═══════════════════════════════════════════════════════════════ */
function expiryStatus(expTs) {
    if (!expTs || parseInt(expTs) <= 0) return { cls:'badge-none', label:'Not Set' };
    var diff = parseInt(expTs) - NOW_SECS;
    if (diff < 0)         return { cls:'badge-expired', label:'Expired ' + Math.ceil(-diff/86400) + 'd ago' };
    if (diff <= SECS_90D) return { cls:'badge-near',    label:Math.ceil(diff/86400) + 'd left' };
    return                       { cls:'badge-ok',      label:Math.ceil(diff/86400) + 'd left' };
}

/* ═══════════════════════════════════════════════════════════════
   DataTable init
═══════════════════════════════════════════════════════════════ */
$(document).ready(function() {
    loadFilters();

    currentTable = $('#mfgexp-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/api/inventory',
            type: 'POST',
            data: function(d) {
                var catSel   = document.getElementById('filter-category');
                var brandSel = document.getElementById('filter-brand');
                d.category_id = '';
                d.brand_id    = '';
                if (catSel   && catSel.value)   d.category_name = catSel.value;
                if (brandSel && brandSel.value)  d.brand_name    = brandSel.value;
                return JSON.stringify(d);
            },
            headers: getAuthHeaders(),
            contentType: 'application/json',
            dataType: 'json',
            dataSrc: function(json) {
                setTimeout(colourRows, 60);
                return json.data || [];
            }
        },
        columns: [
            // #
            { data:null, orderable:false, render:function(d,t,r,m){ return m.settings._iDisplayStart + m.row + 1; } },
            // Item Name
            { data:'ITEM_NAME', defaultContent:'',
              render:function(d,t,r){ return '<strong>'+(d||'')+'</strong>'+(r.ITEM_CODE?'<br><small class="text-muted">'+r.ITEM_CODE+'</small>':''); } },
            // Batch No
            { data:'BATCH_NO', defaultContent:'',
              render:function(d){ return d?'<code style="font-size:11px;">'+d+'</code>':'<span class="text-muted">—</span>'; } },
            // Category
            { data:'CATEGORY_NAME', defaultContent:'—' },
            // UOM
            { data:'UNIT', defaultContent:'—',
              render:function(d){ return '<span style="font-size:11px;color:#64748b;">'+(d||'—')+'</span>'; } },
            // Stock
            { data:'CLOSING_STOCK', className:'text-end',
              render:function(d){ return '<span style="font-weight:600;">'+parseFloat(d||0)+'</span>'; } },
            // MFG Date
            { data:null, defaultContent:'',
              render:function(d,t,row){
                return isEdit ? buildInput('MFG_DATE', row.ID, row.MFG_DATE) : tsToDisplay(row.MFG_DATE);
              }
            },
            // EXP Date
            { data:null, defaultContent:'',
              render:function(d,t,row){
                return isEdit ? buildInput('EXP_DATE', row.ID, row.EXP_DATE) : tsToDisplay(row.EXP_DATE);
              }
            },
            // Status badge
            { data:null,
              render:function(d,t,row){ var s=expiryStatus(row.EXP_DATE); return '<span class="'+s.cls+'">'+s.label+'</span>'; }
            }
        ],
        sDom: 'fBtlpi',
        pageLength: 25,
        ordering: true,
        bFilter: true,
        language: {
            search: ' ',
            sLengthMenu: 'Row Per Page _MENU_ Entries',
            searchPlaceholder: 'Search Item Name / Code...',
            info: '_START_ - _END_ of _TOTAL_ items',
            paginate: {
                next: '<i class="fa fa-angle-right"></i>',
                previous: '<i class="fa fa-angle-left"></i>'
            }
        },
        initComplete: function() {
            $('.dataTables_filter').appendTo('.search-input');
            if (isEdit) bindKeyNav();
        },
        drawCallback: function() {
            colourRows();
            if (isEdit) bindKeyNav();
        }
    });
});

/* ═══════════════════════════════════════════════════════════════
   Date Format Switcher
═══════════════════════════════════════════════════════════════ */
function setFmt(fmt) {
    currentFmt = fmt;

    // Update tab active states
    ['full','mmyyyy','mmyy'].forEach(function(f) {
        var el = document.getElementById('fmt-' + f);
        if (el) el.classList.toggle('fmt-active', f === fmt);
    });

    // Update hint chips
    var fi = FMT[fmt];
    document.getElementById('fmt-hint-mfg').textContent = fi.hint_mfg;
    document.getElementById('fmt-hint-exp').textContent = fi.hint_exp;

    // Update column headers subtitle
    var thMfgHint = document.getElementById('th-mfg-hint');
    var thExpHint = document.getElementById('th-exp-hint');
    if (thMfgHint) thMfgHint.textContent = 'MFG — ' + fi.header_sub;
    if (thExpHint) thExpHint.textContent = 'EXP — ' + fi.header_sub;

    // Redraw table so inputs change format
    if (currentTable) currentTable.ajax.reload(null, false);
}

/* ═══════════════════════════════════════════════════════════════
   Row colouring
═══════════════════════════════════════════════════════════════ */
function colourRows() {
    $('#mfgexp-table tbody tr').each(function() {
        var rowData = currentTable.row(this).data();
        if (!rowData) return;
        $(this).removeClass('warn-row crit-row');
        var expTs = parseInt(rowData.EXP_DATE || 0);
        if (expTs > 0) {
            var diff = expTs - NOW_SECS;
            if (diff < 0)              $(this).addClass('crit-row');
            else if (diff <= SECS_90D) $(this).addClass('warn-row');
        }
    });
}

/* ═══════════════════════════════════════════════════════════════
   Filters
═══════════════════════════════════════════════════════════════ */
function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters',
        type: 'POST',
        headers: getAuthHeaders(),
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
function reloadTable() { if (currentTable) currentTable.ajax.reload(null, false); }
function applyFrontendFilter() {
    var status = document.getElementById('filter-exp-status').value;
    $.fn.dataTable.ext.search.pop();
    if (status) {
        $.fn.dataTable.ext.search.push(function(settings, data, idx) {
            if (settings.nTable.id !== 'mfgexp-table') return true;
            var rowData = currentTable.row(idx).data();
            if (!rowData) return true;
            var expTs = parseInt(rowData.EXP_DATE || 0);
            if (status === 'no_date') return expTs <= 0;
            if (status === 'expired') return expTs > 0 && (expTs - NOW_SECS) < 0;
            if (status === 'near')    return expTs > 0 && (expTs - NOW_SECS) >= 0 && (expTs - NOW_SECS) <= SECS_90D;
            if (status === 'ok')      return expTs > 0 && (expTs - NOW_SECS) > SECS_90D;
            return true;
        });
    }
    currentTable.draw();
}

/* ═══════════════════════════════════════════════════════════════
   Edit mode toggle
═══════════════════════════════════════════════════════════════ */
function toggleEditMode() {
    isEdit = !isEdit;
    var btn    = document.getElementById('edit-toggle-btn');
    var body   = document.querySelector('.page-wrapper');
    var leg    = document.getElementById('edit-legend');
    var banner = document.getElementById('fmt-banner');

    if (isEdit) {
        btn.innerHTML = '<i class="ti ti-x me-1"></i> Exit Edit Mode';
        btn.className = 'btn btn-danger';
        body.classList.add('edit-active');
        leg.style.removeProperty('display');
        banner.style.display = '';
    } else {
        btn.innerHTML = '<i class="ti ti-pencil me-1"></i> Enable Edit Mode';
        btn.className = 'btn btn-primary';
        body.classList.remove('edit-active');
        leg.style.display = 'none';
        banner.style.display = 'none';
    }
    currentTable.ajax.reload(null, false);
}

/* ═══════════════════════════════════════════════════════════════
   Keyboard navigation
═══════════════════════════════════════════════════════════════ */
function bindKeyNav() {
    currentTable.off('keydown', 'input');
    currentTable.on( 'keydown', 'input', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();

        var $row    = $(this).closest('tr');
        var $inputs = $row.find('input');
        var idx     = $inputs.index(this);
        var rowData = currentTable.row($row).data();

        if (idx < $inputs.length - 1) {
            $inputs.eq(idx + 1).focus().select();
        } else {
            if (rowData && validateAndSave(rowData.ID, $row)) {
                var $nextRow = $row.next('tr').not('.child');
                if ($nextRow.length) $nextRow.find('input').first().focus().select();
            }
        }
    });

    // Auto-save on blur of last (EXP_DATE) input
    currentTable.off('blur', 'input[name="EXP_DATE"]');
    currentTable.on( 'blur', 'input[name="EXP_DATE"]', function() {
        var $row    = $(this).closest('tr');
        var rowData = currentTable.row($row).data();
        if (rowData) validateAndSave(rowData.ID, $row);
    });
}

/* ═══════════════════════════════════════════════════════════════
   Validate & save
═══════════════════════════════════════════════════════════════ */
function validateAndSave(itemId, $row) {
    var mfgEl = document.getElementById('MFG_DATE_' + itemId);
    var expEl = document.getElementById('EXP_DATE_' + itemId);

    // Clear old validation
    if (mfgEl) mfgEl.classList.remove('input-invalid');
    if (expEl) expEl.classList.remove('input-invalid');

    var mfgYMD = mfgEl ? inputToYMD(mfgEl.value, currentFmt) : '';
    var expYMD = expEl ? inputToYMD(expEl.value, currentFmt) : '';

    // Validate: if a value was typed but is unparseable → flag it
    var hasError = false;
    if (mfgEl && mfgEl.value.trim() !== '' && mfgYMD === null) {
        mfgEl.classList.add('input-invalid');
        mfgEl.title = 'Invalid format — expected: ' + FMT[currentFmt].ph;
        hasError = true;
    }
    if (expEl && expEl.value.trim() !== '' && expYMD === null) {
        expEl.classList.add('input-invalid');
        expEl.title = 'Invalid format — expected: ' + FMT[currentFmt].ph;
        hasError = true;
    }
    if (hasError) {
        toastr.warning('Check date format. Expected: ' + FMT[currentFmt].ph, '', { timeOut: 2500 });
        return false;
    }

    saveRow(itemId, $row, mfgYMD || '', expYMD || '');
    return true;
}

function saveRow(itemId, $row, mfgYMD, expYMD) {
    $row.addClass('saving-row');

    $.ajax({
        url: '/api/product/bulk_mfg_exp_update',
        type: 'POST',
        data: { ID: itemId, MFG_DATE: mfgYMD, EXP_DATE: expYMD },
        headers: getAuthHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e){ json = {}; }
            $row.removeClass('saving-row');
            if (parseInt(json.SUCCESS) > 0) {
                $row.addClass('saved-row');
                setTimeout(function(){ $row.removeClass('saved-row'); }, 1800);
                toastr.success('Saved!', '', { timeOut: 700, positionClass: 'toast-bottom-right' });
            } else {
                toastr.error('Save failed: ' + (json.MASSAGE || 'Server error'));
            }
        },
        error: function() {
            $row.removeClass('saving-row');
            toastr.error('Connection error. Try again.');
        }
    });
}
</script>
