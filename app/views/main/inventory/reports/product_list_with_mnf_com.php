<?php
$mnf_coms = $data["mnf_coms"];
require view_path . "/global/head.php";
?>
<style>
/* ─── Summary Cards ─────────────────────────────────────── */
.mnf-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 14px;
    margin-bottom: 10px;
}
.mnf-card {
    background: #fff; border-radius: 12px; padding: 14px 16px;
    border: 1.5px solid #e2e8f0;
    display: flex; align-items: center; gap: 12px;
    box-shadow: 0 1px 4px rgba(0,0,0,.04);
    cursor: pointer; transition: all .18s;
}
.mnf-card:hover       { box-shadow: 0 4px 14px rgba(0,0,0,.09); transform: translateY(-1px); }
.mnf-card.card-active { border-color: #6366f1; background: #f5f3ff; }
.mnf-card-icon  { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
.mnf-card-label { font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; letter-spacing:.4px; }
.mnf-card-value { font-size:20px; font-weight:800; color:#1e293b; line-height:1.2; }
.mnf-card-sub   { font-size:10px; color:#64748b; }

/* ─── Edit mode banner ──────────────────────────────────── */
#edit-banner {
    display: none;
    background: linear-gradient(90deg,#4f46e5,#7c3aed);
    color:#fff; padding:10px 24px;
    align-items:center; gap:12px;
    font-size:13px; font-weight:600;
}
#edit-banner.visible { display:flex; }
#edit-banner .hint   { opacity:.8; font-size:12px; font-weight:400; }

/* ─── Unassigned / feedback row colours ────────────────── */
tr.row-unassigned td { background:#fffbeb !important; }
tr.row-saving     td { opacity:.5; }
tr.row-saved      td { background:#f0fdf4 !important; }
tr.row-error      td { background:#fff1f2 !important; }

/* ─── View-mode pills ───────────────────────────────────── */
.pill-assigned   { display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:12px;background:#ede9fe;color:#6d28d9;font-size:11px;font-weight:700; }
.pill-unassigned { display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:12px;background:#fef9c3;color:#854d0e;font-size:11px;font-weight:700; }

/* ═══════════════════════════════════════════════════════
   Custom Searchable Dropdown
═══════════════════════════════════════════════════════ */
.csd-wrap {
    position: relative;
    display: inline-block;
    width: 100%;
    min-width: 200px;
    max-width: 280px;
    font-size: 13px;
}

/* The "box" that mimics a select */
.csd-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 5px 10px;
    background: #fff;
    border: 1.5px solid #d1d5db;
    border-radius: 8px;
    cursor: pointer;
    user-select: none;
    transition: border-color .15s, box-shadow .15s;
    min-height: 34px;
    gap: 6px;
}
.csd-box:hover        { border-color: #6366f1; }
.csd-box.open         { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); border-radius: 8px 8px 0 0; }
.csd-box .csd-label   { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #1e293b; }
.csd-box .csd-label.placeholder { color: #94a3b8; }
.csd-box .csd-arrow   { flex-shrink:0; font-size: 10px; color: #94a3b8; transition: transform .15s; }
.csd-box.open .csd-arrow { transform: rotate(180deg); }

/* Saving indicator in box */
.csd-box.saving { border-color: #f59e0b; background: #fffbeb; }
.csd-box.saved  { border-color: #22c55e; background: #f0fdf4; }
.csd-box.error  { border-color: #ef4444; background: #fff1f2; }

/* The dropdown panel */
.csd-panel {
    display: none;
    position: absolute;
    top: 100%;
    left: 0; right: 0;
    background: #fff;
    border: 1.5px solid #6366f1;
    border-top: none;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
    z-index: 9999;
    overflow: hidden;
}
.csd-panel.open { display: block; }

/* Search input inside panel */
.csd-search {
    padding: 7px 10px;
    border: none;
    border-bottom: 1.5px solid #e2e8f0;
    outline: none;
    width: 100%;
    font-size: 12px;
    background: #f8fafc;
    box-sizing: border-box;
}
.csd-search::placeholder { color: #94a3b8; }

/* Options list */
.csd-list {
    max-height: 200px;
    overflow-y: auto;
    overscroll-behavior: contain;
}
.csd-option {
    padding: 7px 12px;
    cursor: pointer;
    font-size: 12px;
    color: #1e293b;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: background .1s;
}
.csd-option:hover,
.csd-option.focused { background: #eff6ff; color: #1d4ed8; }
.csd-option.selected { background: #ede9fe; color: #6d28d9; font-weight: 700; }
.csd-option.no-results { color: #94a3b8; cursor: default; font-style: italic; }
.csd-option.no-results:hover { background: none; color: #94a3b8; }

/* Scrollbar */
.csd-list::-webkit-scrollbar { width: 4px; }
.csd-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 2px; }

/* ─── Filter chip ───────────────────────────────────────── */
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
            <h4 class="fw-bold">Product List — Manufacturing Company</h4>
            <h6>Assign & manage manufacturing companies for all products</h6>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a onclick="exportCSV()" class="btn btn-outline-success btn-sm" style="cursor:pointer;">
            <i class="ti ti-table-export me-1"></i> Export CSV
        </a>
        <button class="btn btn-primary btn-sm" id="bulk_update_btn" onclick="toggleEdit()">
            <i class="ti ti-edit me-1"></i> Enable Bulk Edit
        </button>
    </div>
</div>

<!-- ─── Summary Cards ────────────────────────────────────── -->
<div class="mnf-cards" id="summary-cards" style="display:none;">
    <div class="mnf-card" id="card-all" onclick="filterByAssignment('')">
        <div class="mnf-card-icon" style="background:#eff6ff;">📦</div>
        <div>
            <div class="mnf-card-label">Total Products</div>
            <div class="mnf-card-value" id="sc-total">—</div>
            <div class="mnf-card-sub">all active items</div>
        </div>
    </div>
    <div class="mnf-card" id="card-assigned" onclick="filterByAssignment('assigned')">
        <div class="mnf-card-icon" style="background:#ede9fe;">✅</div>
        <div>
            <div class="mnf-card-label">Assigned</div>
            <div class="mnf-card-value" id="sc-assigned" style="color:#6d28d9;">—</div>
            <div class="mnf-card-sub">MNF company set</div>
        </div>
    </div>
    <div class="mnf-card" id="card-unassigned" onclick="filterByAssignment('unassigned')">
        <div class="mnf-card-icon" style="background:#fef9c3;">⚠️</div>
        <div>
            <div class="mnf-card-label">Unassigned</div>
            <div class="mnf-card-value" id="sc-unassigned" style="color:#854d0e;">—</div>
            <div class="mnf-card-sub">no company set</div>
        </div>
    </div>
    <div class="mnf-card" style="cursor:default;">
        <div class="mnf-card-icon" style="background:#f0fdf4;">📊</div>
        <div>
            <div class="mnf-card-label">Coverage</div>
            <div class="mnf-card-value" id="sc-pct" style="color:#15803d;">—</div>
            <div class="mnf-card-sub">% products assigned</div>
        </div>
    </div>
</div>

<!-- ─── Edit Mode Banner ─────────────────────────────────── -->
<div id="edit-banner">
    <i class="ti ti-edit" style="font-size:18px;"></i>
    <span>Bulk Edit Mode Active</span>
    <span class="hint">— Click any dropdown to change the Manufacturing Company. Saves instantly.</span>
    <button class="btn btn-sm ms-auto" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4);" onclick="toggleEdit()">
        <i class="ti ti-x me-1"></i> Exit Edit Mode
    </button>
</div>

<!-- ─── Filters ───────────────────────────────────────────── -->
<div class="card" style="border-radius:0;margin-top:0;">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
            <div class="search-set">
                <div class="search-input">
                    <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                </div>
            </div>

            <select class="form-select" id="filter-category" style="width:165px;" onchange="applyFilters()">
                <option value="">All Categories</option>
            </select>

            <select class="form-select" id="filter-assignment" style="width:180px;" onchange="applyFilters()">
                <option value="">All Products</option>
                <option value="assigned">✅ Assigned Only</option>
                <option value="unassigned">⚠️ Unassigned Only</option>
            </select>

            <span class="filter-chip" id="active-chip">
                <span id="chip-label"></span>
                <a onclick="filterByAssignment('')" style="cursor:pointer;font-weight:800;">✕</a>
            </span>

            <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                <i class="ti ti-x me-1"></i> Reset
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table" id="datatable">
                <thead class="thead-light">
                    <tr>
                        <th style="width:28px">#</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Sub Category</th>
                        <th style="width:55px">Unit</th>
                        <th style="width:260px">Manufacturing Company</th>
                        <th class="text-end" style="width:85px">Price</th>
                        <th class="text-end" style="width:70px">Stock</th>
                        <th style="width:90px">Status</th>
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
/* ═══════════════════════════════════════════════════════════
   MNF Company data (from PHP)
═══════════════════════════════════════════════════════════ */
var MNF_LIST = <?= json_encode(array_values($mnf_coms)) ?>;  // [{ID, NAME}, ...]

var isEdit           = false;
var activeAssignment = '';
var currentTable;

/* ═══════════════════════════════════════════════════════════
   Auth
═══════════════════════════════════════════════════════════ */
function authHeaders() {
    return {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };
}

/* ═══════════════════════════════════════════════════════════
   DataTable init
═══════════════════════════════════════════════════════════ */
$(document).ready(function() {

    /* ── Client-side row filter for MNF assignment ──────────
       DataTables custom search runs after each server draw.  */
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'datatable') return true;  // only this table
        if (!activeAssignment) return true;
        var row = currentTable ? currentTable.row(dataIndex).data() : null;
        if (!row) return true;
        if (activeAssignment === 'assigned')   return !!row.MNF_ID;
        if (activeAssignment === 'unassigned') return !row.MNF_ID;
        return true;
    });

    currentTable = $('#datatable').DataTable({
        processing : true,
        serverSide : true,
        ajax: {
            url: '/api/inventory',
            type: 'POST',
            data: function(d) {
                // Merge our custom filters into the DataTable payload
                var catSel = document.getElementById('filter-category');
                if (catSel && catSel.value) {
                    d.CATEGORY_NAME = catSel.value;
                }
                return JSON.stringify(d);
            },
            headers: authHeaders(),
            contentType: 'application/json',
            dataType: 'json'
        },
        columns: [
            {
                data: null, orderable: false,
                render: function(d, t, r, m) {
                    return t === 'display' ? m.settings._iDisplayStart + m.row + 1 : '';
                }
            },
            {
                data: 'ITEM_NAME', defaultContent: '',
                render: function(d, t, r) {
                    if (t !== 'display') return d || '';
                    return '<strong>' + (d || '—') + '</strong>' +
                           (r.ITEM_CODE ? '<br><small class="text-muted">' + r.ITEM_CODE + '</small>' : '');
                }
            },
            { data: 'GROUP_NAME',    defaultContent: '—' },
            { data: 'CATEGORY_NAME', defaultContent: '—' },
            { data: 'UNIT',          defaultContent: '—' },
            {
                data: null, orderable: false,
                render: function(d, t, r) {
                    if (t !== 'display') return r.MNF_NAME || '';
                    if (isEdit) {
                        return buildCsdHtml(r.INV_ID, r.MNF_ID, r.MNF_NAME);
                    }
                    return r.MNF_NAME
                        ? '<span class="pill-assigned">🏭 ' + r.MNF_NAME + '</span>'
                        : '<span class="pill-unassigned">⚠️ Not Set</span>';
                }
            },
            {
                data: null, className: 'text-end',
                render: function(d, t, r) {
                    var p = parseFloat(r.PRICE_WITH_TAX);
                    return isNaN(p) ? '—' : '₹' + p.toFixed(2);
                }
            },
            {
                data: 'CLOSING_STOCK', className: 'text-end fw-bold',
                render: function(d, t, r) {
                    if (t !== 'display') return d || 0;
                    return (parseFloat(d) || 0) + ' <small class="text-muted">' + (r.UNIT || '') + '</small>';
                }
            },
            {
                data: null, orderable: false,
                render: function(d, t, r) {
                    if (t !== 'display') return r.MNF_ID ? 1 : 0;
                    return r.MNF_ID
                        ? '<span class="badge" style="background:#dcfce7;color:#15803d;">Assigned</span>'
                        : '<span class="badge" style="background:#fef9c3;color:#854d0e;">Pending</span>';
                }
            }
        ],
        sDom: 'fBtlpi',
        pageLength: 25,
        ordering: true,
        language: {
            search: ' ',
            sLengthMenu: 'Rows _MENU_',
            searchPlaceholder: 'Search product…',
            info: '_START_ – _END_ of _TOTAL_ items',
            paginate: {
                next: '<i class="fa fa-angle-right"></i>',
                previous: '<i class="fa fa-angle-left"></i>'
            }
        },
        initComplete: function(settings, json) {
            $('.dataTables_filter').appendTo('.search-input');
            document.getElementById('summary-cards').style.display = 'grid';
            loadSummary();
            loadCategoryFilter();
        },
        drawCallback: function() {
            attachCsdListeners();
            colorUnassignedRows();
        }
    });
});

/* ═══════════════════════════════════════════════════════════
   ╔══════════════════════════════════════╗
   ║  CUSTOM SEARCHABLE DROPDOWN (CSD)   ║
   ╚══════════════════════════════════════╝
═══════════════════════════════════════════════════════════ */

/**
 * Build the HTML for one CSD widget.
 *  rowId    – INV_ID (used for row targeting & save)
 *  curId    – current MNF_ID (may be null/0)
 *  curName  – current MNF_NAME (may be empty)
 */
function buildCsdHtml(rowId, curId, curName) {
    var label    = curName ? curName : '';
    var isEmpty  = !curName;
    return (
        '<div class="csd-wrap" data-row-id="' + rowId + '" data-selected-id="' + (curId || '') + '">' +
            '<div class="csd-box">' +
                '<span class="csd-label' + (isEmpty ? ' placeholder' : '') + '">' +
                    (isEmpty ? '— Select Company —' : label) +
                '</span>' +
                '<span class="csd-arrow">▼</span>' +
            '</div>' +
            '<div class="csd-panel">' +
                '<input type="text" class="csd-search" placeholder="🔍  Search company…" autocomplete="off">' +
                '<div class="csd-list"></div>' +
            '</div>' +
        '</div>'
    );
}

/**
 * Render options into a CSD list.
 * Highlights the currently selected item and the keyboard-focused one.
 */
function renderCsdOptions($list, query, selectedId, focusIdx) {
    var q   = query.trim().toLowerCase();
    var filtered = [];

    // Always offer "Clear" option first
    filtered.push({ ID: '', NAME: '— Clear (No Company) —', clear: true });

    MNF_LIST.forEach(function(item) {
        if (!q || item.NAME.toLowerCase().indexOf(q) !== -1) {
            filtered.push(item);
        }
    });

    if (filtered.length === 1 && q) {
        // Only the Clear option remains
        filtered.push({ ID: null, NAME: 'No results for "' + query + '"', noResult: true });
    }

    var html = '';
    filtered.forEach(function(item, idx) {
        var cls = 'csd-option';
        if (item.noResult) cls += ' no-results';
        else if (String(item.ID) === String(selectedId) && item.ID !== '') cls += ' selected';
        if (idx === focusIdx) cls += ' focused';
        html += '<div class="' + cls + '" data-id="' + (item.ID !== null ? item.ID : '') + '" data-name="' + (item.NAME || '') + '">' +
                    (item.clear ? '✕ ' : item.noResult ? '' : '🏭 ') + item.NAME +
                '</div>';
    });

    $list.html(html);
    return filtered.length;
}

/* ── One global tracker so only one panel is open ───────── */
var openCsd = null;  // {$wrap, $box, $panel, $search, $list, focusIdx, filtered}

function closeCsd() {
    if (!openCsd) return;
    openCsd.$panel.removeClass('open');
    openCsd.$box.removeClass('open');
    openCsd = null;
}

function openCsdFor($wrap) {
    closeCsd();

    var $box    = $wrap.find('.csd-box');
    var $panel  = $wrap.find('.csd-panel');
    var $search = $wrap.find('.csd-search');
    var $list   = $wrap.find('.csd-list');
    var selId   = $wrap.attr('data-selected-id') || '';

    $box.addClass('open');
    $panel.addClass('open');

    openCsd = { $wrap: $wrap, $box: $box, $panel: $panel, $search: $search, $list: $list, focusIdx: -1 };

    // Render full list
    renderCsdOptions($list, '', selId, -1);

    // Focus search
    setTimeout(function() { $search.focus(); }, 0);
}

/* Attach all listeners after each DataTable redraw */
function attachCsdListeners() {
    if (!isEdit) return;

    /* Click on box → open / close */
    $(document).off('click.csd-box').on('click.csd-box', '.csd-box', function(e) {
        e.stopPropagation();
        var $wrap = $(this).closest('.csd-wrap');
        if ($wrap.find('.csd-panel').hasClass('open')) {
            closeCsd();
        } else {
            openCsdFor($wrap);
        }
    });

    /* Typing in search → filter list */
    $(document).off('input.csd-search').on('input.csd-search', '.csd-search', function(e) {
        if (!openCsd) return;
        openCsd.focusIdx = -1;
        var selId = openCsd.$wrap.attr('data-selected-id') || '';
        renderCsdOptions(openCsd.$list, $(this).val(), selId, -1);
    });

    /* Keyboard inside search */
    $(document).off('keydown.csd-search').on('keydown.csd-search', '.csd-search', function(e) {
        if (!openCsd) return;
        var $opts    = openCsd.$list.find('.csd-option:not(.no-results)');
        var total    = $opts.length;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            openCsd.focusIdx = Math.min(openCsd.focusIdx + 1, total - 1);
            highlightFocus($opts, openCsd.focusIdx);

        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            openCsd.focusIdx = Math.max(openCsd.focusIdx - 1, 0);
            highlightFocus($opts, openCsd.focusIdx);

        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (openCsd.focusIdx >= 0 && openCsd.focusIdx < total) {
                var $opt = $opts.eq(openCsd.focusIdx);
                selectCsdOption(openCsd.$wrap, $opt.attr('data-id'), $opt.attr('data-name'));
            }

        } else if (e.key === 'Escape') {
            closeCsd();
        } else if (e.key === 'Tab') {
            // Tab → close current, move to next row's CSD
            e.preventDefault();
            var $wrap = openCsd.$wrap;
            closeCsd();
            focusNextCsd($wrap);
        }
    });

    /* Click an option */
    $(document).off('click.csd-option').on('click.csd-option', '.csd-option:not(.no-results)', function(e) {
        e.stopPropagation();
        if (!openCsd) return;
        selectCsdOption(openCsd.$wrap, $(this).attr('data-id'), $(this).attr('data-name'));
    });

    /* Click outside → close */
    $(document).off('click.csd-outside').on('click.csd-outside', function() {
        closeCsd();
    });
}

function highlightFocus($opts, idx) {
    $opts.removeClass('focused');
    if (idx >= 0) {
        $opts.eq(idx).addClass('focused');
        $opts.eq(idx)[0].scrollIntoView({ block: 'nearest' });
    }
}

function selectCsdOption($wrap, id, name) {
    var rowId    = $wrap.attr('data-row-id');
    var prevId   = $wrap.attr('data-selected-id');

    // Update widget label
    var $label   = $wrap.find('.csd-label');
    if (id === '' || id === null || id === undefined) {
        $label.text('— Select Company —').addClass('placeholder');
        $wrap.attr('data-selected-id', '');
    } else {
        $label.text(name).removeClass('placeholder');
        $wrap.attr('data-selected-id', id);
    }

    closeCsd();

    // Only save if changed
    if (String(id) === String(prevId)) {
        focusNextCsd($wrap);
        return;
    }

    saveMnfCompany(rowId, id, name, $wrap);
}

/* ─── Move keyboard focus to the next row's CSD ───────── */
function focusNextCsd($wrap) {
    var $nextRow = $wrap.closest('tr').next('tr');
    if (!$nextRow.length) return;
    var $nextCsd = $nextRow.find('.csd-wrap');
    if ($nextCsd.length) {
        openCsdFor($nextCsd);
    }
}

/* ═══════════════════════════════════════════════════════════
   Save to backend
═══════════════════════════════════════════════════════════ */
function saveMnfCompany(rowId, mnfId, mnfName, $wrap) {
    var $box = $wrap.find('.csd-box');
    var $row = $wrap.closest('tr');

    $box.addClass('saving').removeClass('saved error');
    $row.addClass('row-saving').removeClass('row-saved row-error');

    $.ajax({
        url    : '/api/product/update_mnf_company',
        method : 'POST',
        data   : { ID: rowId, MNF_ID: mnfId || '', MNF_NAME: mnfName || '' },
        headers: authHeaders(),
        success: function() {
            $box.removeClass('saving').addClass('saved');
            $row.removeClass('row-saving').addClass('row-saved');
            setTimeout(function() {
                $box.removeClass('saved');
                $row.removeClass('row-saved');
            }, 2000);
            toastr.success(mnfName ? ('Set: <strong>' + mnfName + '</strong>') : 'Company cleared', '', { timeOut: 2000 });
            // Reload summary counts
            loadSummary();
        },
        error: function() {
            $box.removeClass('saving').addClass('error');
            $row.removeClass('row-saving').addClass('row-error');
            toastr.error('Failed to save — please try again.');
        }
    });
}

/* ═══════════════════════════════════════════════════════════
   Toggle Edit mode
═══════════════════════════════════════════════════════════ */
function toggleEdit() {
    isEdit = !isEdit;
    var btn    = document.getElementById('bulk_update_btn');
    var banner = document.getElementById('edit-banner');

    if (isEdit) {
        btn.innerHTML = '<i class="ti ti-x me-1"></i> Exit Edit Mode';
        btn.className = 'btn btn-warning btn-sm';
        banner.classList.add('visible');
    } else {
        closeCsd();
        btn.innerHTML = '<i class="ti ti-edit me-1"></i> Enable Bulk Edit';
        btn.className = 'btn btn-primary btn-sm';
        banner.classList.remove('visible');
    }
    currentTable.ajax.reload(null, false);
}

/* ═══════════════════════════════════════════════════════════
   Colour unassigned rows
═══════════════════════════════════════════════════════════ */
function colorUnassignedRows() {
    currentTable.rows().every(function() {
        var d = this.data(), node = this.node();
        if (!d || !node) return;
        $(node).toggleClass('row-unassigned', !d.MNF_ID && !isEdit);
    });
}

/* ═══════════════════════════════════════════════════════════
   Summary cards
═══════════════════════════════════════════════════════════ */
function loadSummary() {
    $.ajax({
        url    : '/api/inventory_reports/mnf_company_summary',
        type   : 'POST',
        headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e){ return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var s = json.SUMMARY || {};
            document.getElementById('sc-total').textContent      = s.TOTAL      || 0;
            document.getElementById('sc-assigned').textContent   = s.ASSIGNED   || 0;
            document.getElementById('sc-unassigned').textContent = s.UNASSIGNED || 0;
            var pct = s.TOTAL > 0 ? Math.round((s.ASSIGNED / s.TOTAL) * 100) : 0;
            document.getElementById('sc-pct').textContent = pct + '%';
        }
    });
}

/* ═══════════════════════════════════════════════════════════
   Filter helpers
═══════════════════════════════════════════════════════════ */
function loadCategoryFilter() {
    $.ajax({
        url    : '/api/inventory_reports/batch_stock_filters',
        type   : 'POST',
        headers: authHeaders(),
        success: function(resp) {
            var json; try { json = JSON.parse(resp); } catch(e){ return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var sel = document.getElementById('filter-category');
            (json.CATEGORIES || []).forEach(function(c) {
                var o = document.createElement('option');
                o.value = c; o.textContent = c; sel.appendChild(o);
            });
        }
    });
}

function applyFilters() {
    activeAssignment = document.getElementById('filter-assignment').value;
    updateChip(activeAssignment);
    // Category change → server reload; assignment change → just redraw (client-side search plugin)
    currentTable.draw();  // triggers custom search extension on current page
    currentTable.ajax.reload(null, false);  // also re-fetch from server with category filter
}

function filterByAssignment(val) {
    activeAssignment = val;
    document.getElementById('filter-assignment').value = val;
    updateChip(val);
    ['all','assigned','unassigned'].forEach(function(id) {
        var el = document.getElementById('card-' + id);
        if (el) el.classList.remove('card-active');
    });
    var map = { '': 'all', 'assigned': 'assigned', 'unassigned': 'unassigned' };
    var el = document.getElementById('card-' + (map[val] || 'all'));
    if (el) el.classList.add('card-active');
    // Apply client-side search immediately on current loaded rows
    currentTable.draw();
}

function updateChip(val) {
    var chip = document.getElementById('active-chip');
    var labels = { 'assigned': '✅ Assigned Only', 'unassigned': '⚠️ Unassigned Only' };
    if (val && labels[val]) {
        document.getElementById('chip-label').textContent = labels[val];
        chip.classList.add('visible');
    } else {
        chip.classList.remove('visible');
    }
}

function resetFilters() {
    activeAssignment = '';
    document.getElementById('filter-category').value   = '';
    document.getElementById('filter-assignment').value = '';
    document.getElementById('active-chip').classList.remove('visible');
    ['all','assigned','unassigned'].forEach(function(id) {
        var el = document.getElementById('card-' + id);
        if (el) el.classList.remove('card-active');
    });
    currentTable.ajax.reload(null, false);
}

/* ═══════════════════════════════════════════════════════════
   CSV Export
═══════════════════════════════════════════════════════════ */
function exportCSV() {
    var rows = [['#','Product Name','Item Code','Category','Sub Category','Unit','MNF Company','Price','Stock']];
    var data = currentTable.data().toArray();
    data.forEach(function(row, i) {
        rows.push([
            i + 1,
            row.ITEM_NAME || '', row.ITEM_CODE || '',
            row.GROUP_NAME || '', row.CATEGORY_NAME || '',
            row.UNIT || '', row.MNF_NAME || '',
            parseFloat(row.PRICE_WITH_TAX || 0).toFixed(2),
            parseFloat(row.CLOSING_STOCK  || 0)
        ]);
    });
    var csv  = rows.map(function(r){ return r.map(function(c){ return '"' + String(c).replace(/"/g,'""') + '"'; }).join(','); }).join('\r\n');
    var blob = new Blob([csv], { type:'text/csv' });
    var a    = document.createElement('a');
    a.href   = URL.createObjectURL(blob);
    a.download = 'product_mnf_company_' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
}
</script>