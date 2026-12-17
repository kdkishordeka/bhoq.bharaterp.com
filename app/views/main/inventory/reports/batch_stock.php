<?php
require view_path . "/global/head.php";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    if ($report_config[$point] == 1 || $report_config == NULL) {
        echo ' checked ' . ' value="1" ';
    } else {
        echo ' value="0" ';
    }
}
?>
<style>
    .badge-expired     { background: #fee2e2; color: #dc2626; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 600; white-space: nowrap; display:inline-block; }
    .badge-near-expiry { background: #ffedd5; color: #ea580c; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 600; white-space: nowrap; display:inline-block; }
    .badge-good        { background: #dcfce7; color: #16a34a; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 600; white-space: nowrap; display:inline-block; }
    .badge-no-expiry   { background: #f1f5f9; color: #64748b; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 600; white-space: nowrap; display:inline-block; }
    .stock-value { text-align: right; font-weight: 600; color: #1e40af; }
    .stock-qty   { text-align: right; }
    tr.row-expired     td { background: #fff5f5 !important; }
    tr.row-near-expiry td { background: #fffbf0 !important; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Batch Stock Report</h4>
                    <h6>View Stock by Batch Number — with Expiry Status &amp; Valuation</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a id="btn-export-excel" data-bs-toggle="tooltip" data-bs-placement="top" title="Export Excel" style="cursor:pointer">
                        <img src="/assets/img/icons/excel.svg" alt="Excel">
                    </a>
                </li>
                <li class="">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        
        
                <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">


            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-total">0</h3>
                    <p>Total Batches</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-value">0</h3>
                    <p>Total Stock Value</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-near">0</h3>
                    <p>Near Expiry (≤30d)</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="sc-expired">0</h3>
                    <p>Expired Batches</p>
                </div>
            </div>
        </div>
        



        <div class="card" style="border-radius: 0px; margin-top: 0;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                    
                    <div class="ms-3">
                        <select class="form-select" id="filter-batch-mode" style="width:160px">
                            <option value="all">All Items</option>
                            <option value="batch" selected>Batch Available</option>
                            <option value="nobatch">No Batch</option>
                        </select>
                    </div>
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>

                    <div class="ms-3">
                        <select class="form-select" id="filter-category" style="width:160px">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                    <?php } ?>
                    <?php if (settings::getSetting(settings::BRAND)) { ?>

                    <div class="ms-3">
                        <select class="form-select" id="filter-brand" style="width:150px">
                            <option value="">All Brands</option>
                        </select>
                    </div>
                    <?php } ?>

                    <div class="ms-3">
                        <input type="date" class="form-control" id="filter-exp-from">
                    </div>

                    <div class="ms-3">
                        <input type="date" class="form-control" id="filter-exp-to">
                    </div>

                    <div class="ms-3">

                        <button class="btn btn-primary btn-filter" onclick="loadData()">
                            <i class="ti ti-search me-1"></i> Search
                        </button> 
                    </div>

                    <div class="ms-3">


                        <button class="btn btn-outline-secondary btn-reset" onclick="resetFilters()">
                            <i class="ti ti-refresh me-1"></i> Reset
                        </button>
                    </div>

                </div>



                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                  
                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" class="feather-search"></i></a>
                        <form id="table_cloumns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Manage Columns</h5>
                                    <p>Toggle columns you want to see in the report.</p>
                                </div>
                                <ul>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Sl No</span><input type="checkbox" id="option0" name="0" data-column="0" class="check" <?= checked(0, $report_config) ?>><label for="option0" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Item Code</span><input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>><label for="option1" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Item Name</span><input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>><label for="option2" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Group</span><input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>><label for="option3" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Category</span><input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>><label for="option4" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Brand</span><input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>><label for="option5" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Mfg Company</span><input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>><label for="option6" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Rack</span><input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>><label for="option7" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Shelf</span><input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>><label for="option8" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Batch</span><input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>><label for="option9" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Expiry</span><input type="checkbox" id="option10" name="10" data-column="10" class="check" <?= checked(10, $report_config) ?>><label for="option10" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Status</span><input type="checkbox" id="option11" name="11" data-column="11" class="check" <?= checked(11, $report_config) ?>><label for="option11" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Price</span><input type="checkbox" id="option12" name="12" data-column="12" class="check" <?= checked(12, $report_config) ?>><label for="option12" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Stock</span><input type="checkbox" id="option13" name="13" data-column="13" class="check" <?= checked(13, $report_config) ?>><label for="option13" class="checktoggle"></label></div></li>
                                    <li><div class="status-toggle modal-status d-flex justify-content-between align-items-center"><span class="status-label"><i data-feather="menu" class="feather-menu"></i>Value (₹)</span><input type="checkbox" id="option14" name="14" data-column="14" class="check" <?= checked(14, $report_config) ?>><label for="option14" class="checktoggle"></label></div></li>
                                    <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Apply</button></li>
                                </ul>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable" id="batch-stock-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:30px">#</th>
                                <th style="width:70px">Code</th>
                                <th>Item Name</th>
                                <th>Group</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th>Mfg Company</th>
                                <th style="width:55px">Rack</th>
                                <th style="width:55px">Shelf</th>
                                <th style="width:80px">Batch No</th>
                                <th style="width:90px">Expiry</th>
                                <th style="width:110px">Status</th>
                                <th style="width:75px; text-align:right">Price</th>
                                <th style="width:75px; text-align:right">Stock</th>
                                <th style="width:100px; text-align:right">Value (₹)</th>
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
    let masterList = [];
    $(document).ready(() => {
    loadFilters();
    loadData();
    });
    // Load category & brand dropdowns from API
    const loadFilters = () => {
    $.ajax({
    url: '/api/inventory_reports/batch_stock_filters',
            type: 'POST',
            headers: {
            'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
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
    (json.CATEGORIES || []).forEach(function(c) {
    var o = document.createElement('option'); o.value = c; o.textContent = c; catSel.appendChild(o);
    });
    (json.BRANDS || []).forEach(function(b) {
    var o = document.createElement('option'); o.value = b; o.textContent = b; brandSel.appendChild(o);
    });
    }
    });
    };
    const resetFilters = () => {
    $('#filter-batch').val('');
    $('#filter-batch-mode').val('batch');
    $('#filter-category').val('');
    $('#filter-brand').val('');
    $('#filter-exp-from').val('');
    $('#filter-exp-to').val('');
    loadData();
    };
    const loadData = () => {
    const batchNo    = $('#filter-batch').val();
    const batchMode  = $('#filter-batch-mode').val();
    const category   = $('#filter-category').val();
    const brand      = $('#filter-brand').val();
    const expiryFrom = $('#filter-exp-from').val();
    const expiryTo   = $('#filter-exp-to').val();
    // Show loading state on cards
    ['sc-total', 'sc-value', 'sc-near', 'sc-expired'].forEach(id => {
    document.getElementById(id).textContent = '…';
    });
    $.ajax({
    url: "/api/inventory_reports/batch_stock",
            type: "POST",
            data: {
            BATCH_NO:      batchNo,
                    BATCH_MODE:    batchMode,
                    CATEGORY_NAME: category,
                    BRAND_NAME:    brand,
                    EXPIRY_FROM:   expiryFrom,
                    EXPIRY_TO:     expiryTo
            },
            headers: {
            'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
            },
            success: (resp) => {
    let json;
    try { json = JSON.parse(resp); } catch(e) { return; }
    const success = parseInt(json.SUCCESS);
    masterList = success > 0 ? json.RS : [];
    updateSummaryCards(json.SUMMARY || {});
    updateDataTable();
    },
            error: () => {
    masterList = [];
    updateDataTable();
    }
    });
    };
    const updateSummaryCards = (s) => {
    document.getElementById('sc-total').textContent = (s.TOTAL_BATCHES   ?? 0).toLocaleString();
    document.getElementById('sc-value').textContent = '₹' + parseFloat(s.TOTAL_VALUE ?? 0).toLocaleString('en-IN', {minimumFractionDigits: 0, maximumFractionDigits: 0});
    document.getElementById('sc-near').textContent = (s.NEAR_EXPIRY_COUNT ?? 0).toLocaleString();
    document.getElementById('sc-expired').textContent = (s.EXPIRED_COUNT    ?? 0).toLocaleString();
    };
    const getExpiryInfo = (expDateSec) => {
    if (!expDateSec || parseInt(expDateSec) <= 0) {
    return { badge: '<span class="badge-no-expiry">No Expiry</span>', days: null, rowClass: '' };
    }
    const now = Math.floor(Date.now() / 1000);
    const expSec = parseInt(expDateSec);
    const diffSec = expSec - now;
    const diffDays = Math.round(diffSec / 86400);
    if (diffDays < 0) {
    const ago = Math.abs(diffDays);
    return {
    badge: `<span class="badge-expired">Expired ${ago}d ago</span>`,
            days: diffDays,
            rowClass: 'row-expired'
    };
    } else if (diffDays <= 30) {
    return {
    badge: `<span class="badge-near-expiry">⚠ ${diffDays}d left</span>`,
            days: diffDays,
            rowClass: 'row-near-expiry'
    };
    } else {
    return {
    badge: `<span class="badge-good">${diffDays}d left</span>`,
            days: diffDays,
            rowClass: ''
    };
    }
    };
    const updateDataTable = () => {
    let table = $('#batch-stock-table').DataTable();
    table.clear();
    for (let i = 0; i < masterList.length; i++) {
    const d = masterList[i];
    const expSec = parseInt(d.EXP_DATE || 0);
    const expDisplay = expSec > 0 ? safeMillisToMMYYYY(expSec * 1000) : '-';
    const expiryInfo = getExpiryInfo(d.EXP_DATE);
    const stock = parseFloat(d.CLOSING_STOCK || 0);
    const price = parseFloat(d.COST_WITHOUT_TAX_SU || d.PURCHASE_PRICE || 0);
    const value = stock * price;
    const newRow = [
            i + 1,
            d.ITEM_CODE || '-',
            d.ITEM_NAME || '-',
            d.GROUP_NAME || '-',
            d.CATEGORY_NAME || '-',
            d.BRAND_NAME || '-',
            d.MNF_NAME || '-',
            d.RACK_NO || '-',
            d.SELF_NO || '-',
            d.BATCH_NO || '-',
            expDisplay,
            expiryInfo.badge,
            `<div class="text-end">${parseFloat(d.MRP_SU || 0).toFixed(2)}</div>`,
            `<div class="stock-qty">${stock.toFixed(2)} ${d.ALT_UNIT || ''}</div>`,
            `<div class="stock-value">₹${value.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>`
    ];
    const rowNode = table.row.add(newRow).node();
    if (expiryInfo.rowClass) {
    $(rowNode).addClass(expiryInfo.rowClass);
    }
    }
    table.draw();
    };
    // Export to Excel
    document.getElementById('btn-export-excel').addEventListener('click', () => {
    if (!masterList.length) { alert('No data to export.'); return; }
    const headers = ['#', 'Code', 'Item Name', 'Group', 'Category', 'Brand', 'Mfg Company', 'Rack', 'Shelf', 'Batch No', 'Expiry', 'Days Left', 'Price', 'Stock', 'Value (₹)'];
    const now = Math.floor(Date.now() / 1000);
    const rows = masterList.map((d, i) => {
    const expSec = parseInt(d.EXP_DATE || 0);
    const expDisp = expSec > 0 ? new Date(expSec * 1000).toLocaleDateString('en-IN') : '-';
    const daysLeft = expSec > 0 ? Math.round((expSec - now) / 86400) : '';
    const stock = parseFloat(d.CLOSING_STOCK || 0);
    const price = parseFloat(d.COST_WITHOUT_TAX_SU || d.PURCHASE_PRICE || 0);
    return [
            i + 1, d.ITEM_CODE, d.ITEM_NAME, d.GROUP_NAME || '', d.CATEGORY_NAME || '',
            d.BRAND_NAME || '', d.MNF_NAME || '', d.RACK_NO || '', d.SELF_NO || '',
            d.BATCH_NO, expDisp, daysLeft,
            parseFloat(d.MRP_SU || 0).toFixed(2),
            stock.toFixed(2) + ' ' + (d.ALT_UNIT || ''),
            (stock * price).toFixed(2)
    ];
    });
    let csv = headers.join(',') + '\n';
    rows.forEach(r => { csv += r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',') + '\n'; });
    const blob = new Blob([csv], {type:'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'batch_stock_report.csv';
    a.click();
    URL.revokeObjectURL(url);
    });
</script>
