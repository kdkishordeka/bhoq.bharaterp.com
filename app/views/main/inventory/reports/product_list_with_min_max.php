<?php require view_path . "/global/head.php"; ?>
<style>
    .badge-set   { background:#dcfce7; color:#15803d; font-size:11px; padding:2px 8px; border-radius:12px; font-weight:600; display:inline-block; }
    .badge-unset { background:#f1f5f9; color:#94a3b8; font-size:11px; padding:2px 8px; border-radius:12px; font-weight:600; display:inline-block; }
    .input-qty   { width:80px; text-align:right; padding:3px 6px; font-size:13px; }
    .input-days  { width:65px; text-align:right; padding:3px 6px; font-size:13px; }
    .saving-row  { opacity:0.5; }
    .saved-flash { background:#f0fdf4 !important; transition: background 1s ease; }
    .edit-mode-badge { display:none; }
    .edit-active .edit-mode-badge { display:inline-flex; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex align-items-center gap-3">
                <div class="page-title">
                    <h4 class="fw-bold">Bulk Min / Max Qty Update</h4>
                    <h6>Set reorder level (Min), max stock level (Max), and reorder days per product</h6>
                </div>
                <span class="badge edit-mode-badge align-items-center gap-1" style="background:#fef9c3;color:#854d0e;padding:5px 12px;border-radius:20px;font-size:12px;">
                    <i class="ti ti-pencil"></i> Edit Mode Active — Press Enter to save each row
                </span>
            </div>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="bulk_update_btn">
                    <i class="ti ti-pencil me-1"></i> Enable Edit Mode
                </a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set flex-wrap row-gap-2">
                    <div class="search-input me-2">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                    <!-- Category filter -->
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-category" style="width:160px" onchange="reloadTable()">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <?php } ?>
                    <!-- Brand filter -->
                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                    <div class="me-2">
                        <select class="form-select" id="filter-brand" style="width:150px" onchange="reloadTable()">
                            <option value="">All Brands</option>
                        </select>
                    </div>
                    <?php } ?>
                    <!-- Quick filter: Only items with no min/max set -->
                    <div class="me-2">
                        <select class="form-select" id="filter-set" style="width:180px" onchange="reloadTable()">
                            <option value="">All Items</option>
                            <option value="unset">Min/Max Not Set Yet</option>
                            <option value="set">Min/Max Already Set</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2" id="edit-legend" style="display:none!important;">
                    <small class="text-muted"><kbd>Enter</kbd> = save row &amp; move to next</small>
                    <small class="text-muted ms-3"><kbd>Tab</kbd> = next field</small>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" id="datatable">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px;">#</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th style="width:55px;">UOM</th>
                                <th class="text-end" style="width:90px;">Stock</th>
                                <th class="text-end" style="width:90px;">Min Qty <small class="text-muted d-block" style="font-size:10px;">(Reorder Level)</small></th>
                                <th class="text-end" style="width:90px;">Max Qty <small class="text-muted d-block" style="font-size:10px;">(Max Stock)</small></th>
                                <th class="text-end" style="width:80px;">Days <small class="text-muted d-block" style="font-size:10px;">(Reorder Days)</small></th>
                                <th style="width:80px;">Status</th>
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
var isEdit = false;
var currentTable;

$(document).ready(function() {
    loadFilters();

    $('#bulk_update_btn').on('click', toggleEditMode);

    currentTable = $('#datatable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/api/inventory',
            type: 'POST',
            data: function(d) {
                // Inject custom filters into the server-side request
                d.category_id  = '';
                d.brand_id     = '';
                var catSel  = document.getElementById('filter-category');
                var brandSel= document.getElementById('filter-brand');
                if (catSel  && catSel.value)   d.category_name = catSel.value;
                if (brandSel && brandSel.value) d.brand_name    = brandSel.value;
                return JSON.stringify(d);
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            contentType: 'application/json',
            dataType: 'json'
        },
        columns: [
            {
                data: null,
                render: function(data, type, row, meta) {
                    return meta.settings._iDisplayStart + meta.row + 1;
                }
            },
            {
                data: 'ITEM_NAME',
                defaultContent: '',
                render: function(data, type, row) {
                    return '<strong>' + (data || '') + '</strong>' +
                           (row.ITEM_CODE ? '<br><small class="text-muted">' + row.ITEM_CODE + '</small>' : '');
                }
            },
            { data: 'CATEGORY_NAME', defaultContent: '—' },
            {
                data: 'UNIT',
                defaultContent: '—',
                render: function(data) {
                    return '<span style="font-size:11px;color:#64748b;">' + (data || '—') + '</span>';
                }
            },
            {
                data: 'CLOSING_STOCK',
                className: 'text-end',
                render: function(data, type, row) {
                    var stock = parseFloat(data || 0);
                    var rolQnty = parseFloat(row.ROL_QNTY || 0);
                    var color = (rolQnty > 0 && stock <= rolQnty) ? '#dc2626' : '#1e40af';
                    return '<span style="font-weight:600;color:' + color + ';">' + stock + '</span>';
                }
            },
            // Min Qty (ROL_QNTY)
            {
                data: null,
                className: 'text-end',
                render: function(data, type, row) {
                    var val = parseFloat(row.ROL_QNTY || 0);
                    if (isEdit) {
                        return '<input type="number" min="0" step="0.01" class="form-control input-qty" ' +
                               'name="ROL_QNTY" id="ROL_QNTY_' + row.ID + '" value="' + val + '">';
                    }
                    return val > 0
                        ? '<span class="badge-set">' + val + '</span>'
                        : '<span class="badge-unset">Not Set</span>';
                }
            },
            // Max Qty (ROL_MAX_QNTY)
            {
                data: null,
                className: 'text-end',
                render: function(data, type, row) {
                    var val = parseFloat(row.ROL_MAX_QNTY || 0);
                    if (isEdit) {
                        return '<input type="number" min="0" step="0.01" class="form-control input-qty" ' +
                               'name="ROL_MAX_QNTY" id="ROL_MAX_QNTY_' + row.ID + '" value="' + val + '">';
                    }
                    return val > 0
                        ? '<span class="badge-set">' + val + '</span>'
                        : '<span class="badge-unset">Not Set</span>';
                }
            },
            // Reorder Days (ROL_DAYS)
            {
                data: null,
                className: 'text-end',
                render: function(data, type, row) {
                    var val = parseInt(row.ROL_DAYS || 0);
                    if (isEdit) {
                        return '<input type="number" min="0" step="1" class="form-control input-days" ' +
                               'name="ROL_DAYS" id="ROL_DAYS_' + row.ID + '" value="' + val + '">';
                    }
                    return val > 0
                        ? '<span class="badge-set">' + val + 'd</span>'
                        : '<span class="badge-unset">—</span>';
                }
            },
            // Status
            {
                data: null,
                render: function(data, type, row) {
                    var minSet = parseFloat(row.ROL_QNTY || 0) > 0;
                    var maxSet = parseFloat(row.ROL_MAX_QNTY || 0) > 0;
                    if (minSet && maxSet) return '<span class="badge-set"><i class="ti ti-check me-1"></i>Set</span>';
                    if (minSet || maxSet) return '<span style="background:#fef9c3;color:#854d0e;font-size:11px;padding:2px 8px;border-radius:12px;font-weight:600;display:inline-block;">Partial</span>';
                    return '<span class="badge-unset">Not Set</span>';
                }
            }
        ],
        sDom: 'fBtlpi',
        pageLength: 25,
        ordering: true,
        bFilter: true,
        language: {
            search: ' ',
            sLengthMenu: 'Row Per Page _MENU_ Entries',
            searchPlaceholder: 'Search Item Name...',
            info: '_START_ - _END_ of _TOTAL_ items',
            paginate: {
                next: '<i class="fa fa-angle-right"></i>',
                previous: '<i class="fa fa-angle-left"></i>'
            }
        },
        initComplete: function(settings, json) {
            $('.dataTables_filter').appendTo('.search-input');
            if (isEdit) initEnterKeyNav();
        },
        drawCallback: function() {
            if (isEdit) initEnterKeyNav();
        }
    });
});

function loadFilters() {
    $.ajax({
        url: '/api/inventory_reports/batch_stock_filters',
        type: 'POST',
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json;
            try { json = JSON.parse(resp); } catch(e) { return; }
            if (parseInt(json.SUCCESS) !== 1) return;
            var catSel   = document.getElementById('filter-category');
            var brandSel = document.getElementById('filter-brand');
            if (catSel) {
                (json.CATEGORIES || []).forEach(function(c) {
                    var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o);
                });
            }
            if (brandSel) {
                (json.BRANDS || []).forEach(function(b) {
                    var o = document.createElement('option'); o.value = b; o.textContent = b; brandSel.appendChild(o);
                });
            }
        }
    });
}

function reloadTable() {
    if (currentTable) currentTable.ajax.reload(null, false);
}

function toggleEditMode() {
    isEdit = !isEdit;
    var btn = document.getElementById('bulk_update_btn');
    var body = document.querySelector('.page-wrapper');

    if (isEdit) {
        btn.innerHTML = '<i class="ti ti-x me-1"></i> Exit Edit Mode';
        btn.className = 'btn btn-danger';
        body.classList.add('edit-active');
        document.getElementById('edit-legend').style.removeProperty('display');
    } else {
        btn.innerHTML = '<i class="ti ti-pencil me-1"></i> Enable Edit Mode';
        btn.className = 'btn btn-primary';
        body.classList.remove('edit-active');
        document.getElementById('edit-legend').style.display = 'none';
    }
    currentTable.ajax.reload(null, false);
}

function initEnterKeyNav() {
    currentTable.off('keydown', 'input');
    currentTable.on('keydown', 'input', function(e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();

        var $row     = $(this).closest('tr');
        var $inputs  = $row.find('input');
        var curIdx   = $inputs.index(this);
        var rowData  = currentTable.row($row).data();

        if (curIdx < $inputs.length - 1) {
            // Move to next input in same row
            $inputs.eq(curIdx + 1).focus().select();
        } else {
            // Last input — save and go to next row
            submitRowData(rowData.ID, $row);
            var $nextRow = $row.next('tr').not('.child');
            if ($nextRow.length) {
                $nextRow.find('input').first().focus().select();
            } else {
                var info = currentTable.page.info();
                if (info.page < info.pages - 1) {
                    currentTable.page('next').draw('page');
                } else {
                    currentTable.page('first').draw('page');
                }
            }
        }
    });

    // Also auto-save on blur of last input in row
    currentTable.off('blur', 'input[name="ROL_DAYS"]');
    currentTable.on('blur', 'input[name="ROL_DAYS"]', function() {
        var $row    = $(this).closest('tr');
        var rowData = currentTable.row($row).data();
        if (rowData) submitRowData(rowData.ID, $row);
    });
}

function submitRowData(itemId, $row) {
    var minQty  = $('#ROL_QNTY_'     + itemId).val();
    var maxQty  = $('#ROL_MAX_QNTY_' + itemId).val();
    var days    = $('#ROL_DAYS_'     + itemId).val();

    if ($row) $row.addClass('saving-row');

    $.ajax({
        url: '/api/product/bulk_min_max_update',
        type: 'POST',
        data: {
            ID:          itemId,
            ROL_QNTY:    minQty,
            ROL_MAX_QNTY:maxQty,
            ROL_DAYS:    days
        },
        headers: {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        },
        success: function(resp) {
            var json;
            try { json = JSON.parse(resp); } catch(e) { json = {}; }
            if ($row) {
                $row.removeClass('saving-row');
                if (parseInt(json.SUCCESS) > 0) {
                    $row.addClass('saved-flash');
                    setTimeout(function() { $row.removeClass('saved-flash'); }, 1500);
                    toastr.success('Saved!', '', { timeOut: 800, positionClass: 'toast-bottom-right' });
                } else {
                    toastr.error('Save failed!');
                }
            }
        },
        error: function() {
            if ($row) $row.removeClass('saving-row');
            toastr.error('Connection error!');
        }
    });
}
</script>
