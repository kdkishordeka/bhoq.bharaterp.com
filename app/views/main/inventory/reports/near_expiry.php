<?php require view_path . "/global/head.php"; ?>
<style>
    /* ─── Summary Cards ───────────────────────────────────────────── */
    .ne-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px;
        padding: 18px 24px 10px;
    }
    .ne-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px 18px;
        border: 1.5px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 4px rgba(0,0,0,.04);
        transition: box-shadow .18s;
    }
    .ne-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.09); }
    .ne-card-icon {
        width: 44px; height: 44px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; flex-shrink: 0;
    }
    .ne-card-body .label { font-size: 11px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; }
    .ne-card-body .value { font-size: 22px; font-weight: 800; color: #1e293b; line-height: 1.2; }
    .ne-card-body .sub   { font-size: 11px; color: #64748b; }

    /* ─── Window tabs ─────────────────────────────────────────────── */
    .win-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
    .win-tab  {
        padding: 5px 16px; border-radius: 20px; font-size: 12px; font-weight: 700;
        border: 1.5px solid #e2e8f0; cursor: pointer;
        background: #fff; color: #475569; transition: all .15s; white-space: nowrap;
    }
    .win-tab:hover      { border-color: #6366f1; color: #6366f1; }
    .win-tab.win-active { background: #6366f1; border-color: #6366f1; color: #fff; }
    .win-tab.win-red    { border-color: #ef4444; color: #ef4444; }
    .win-tab.win-red.win-active { background: #ef4444; border-color: #ef4444; color: #fff; }

    /* ─── Custom range ────────────────────────────────────────────── */
    #custom-range-row { display:none; }

    /* ─── Urgency rows ────────────────────────────────────────────── */
    tr.urg-expired td  { background: #fff1f2 !important; }
    tr.urg-critical td { background: #fff7ed !important; }
    tr.urg-warning td  { background: #fefce8 !important; }

    /* ─── Urgency pills ───────────────────────────────────────────── */
    .urg-pill {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700;
        white-space: nowrap;
    }
    .urg-expired  { background: #fee2e2; color: #dc2626; }
    .urg-critical { background: #ffedd5; color: #c2410c; }
    .urg-warning  { background: #fef9c3; color: #854d0e; }
    .urg-ok       { background: #dcfce7; color: #15803d; }

    /* ─── Shelf life bar ──────────────────────────────────────────── */
    .shelf-bar-wrap { width: 80px; height: 6px; background: #e2e8f0; border-radius: 3px; display:inline-block; vertical-align: middle; }
    .shelf-bar-fill { height: 100%; border-radius: 3px; transition: width .3s; }

    /* ─── No data ─────────────────────────────────────────────────── */
    .ne-no-data {
        padding: 60px 0; text-align: center; color: #94a3b8;
    }
    .ne-no-data i { font-size: 48px; display: block; margin-bottom: 12px; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding:0;border-radius:0;">

        <!-- ─── Page header ─────────────────────────────────────────── -->
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex align-items-center gap-3 flex-wrap">
                <div class="page-title">
                    <h4 class="fw-bold">Near Expiry Report</h4>
                    <h6>Items expiring within the selected window — sorted by urgency</h6>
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
                <li class="me-2">
                    <a data-bs-toggle="tooltip" title="Collapse" id="collapse-header">
                        <i class="ti ti-chevron-up"></i>
                    </a>
                </li>
            </ul>
        </div>

        <!-- ─── Summary Cards ──────────────────────────────────────── -->
        <div class="ne-cards" id="summary-cards" style="display:none !important;">
            <div class="ne-card">
                <div class="ne-card-icon" style="background:#eff6ff;">📦</div>
                <div class="ne-card-body">
                    <div class="label">Total Items</div>
                    <div class="value" id="sc-total">—</div>
                    <div class="sub">in current window</div>
                </div>
            </div>
            <div class="ne-card">
                <div class="ne-card-icon" style="background:#fff7ed;">🔥</div>
                <div class="ne-card-body">
                    <div class="label">Critical ≤ 7 Days</div>
                    <div class="value" id="sc-critical" style="color:#c2410c;">—</div>
                    <div class="sub">needs immediate action</div>
                </div>
            </div>
            <div class="ne-card">
                <div class="ne-card-icon" style="background:#fefce8;">⚠️</div>
                <div class="ne-card-body">
                    <div class="label">Warning 8–30 Days</div>
                    <div class="value" id="sc-warning" style="color:#854d0e;">—</div>
                    <div class="sub">plan ahead</div>
                </div>
            </div>
            <div class="ne-card">
                <div class="ne-card-icon" style="background:#fff1f2;">💀</div>
                <div class="ne-card-body">
                    <div class="label">Already Expired</div>
                    <div class="value" id="sc-expired" style="color:#dc2626;">—</div>
                    <div class="sub">write-off candidates</div>
                </div>
            </div>
            <div class="ne-card">
                <div class="ne-card-icon" style="background:#f0fdf4;">💰</div>
                <div class="ne-card-body">
                    <div class="label">At-Risk Value</div>
                    <div class="value" id="sc-value" style="color:#15803d; font-size:17px;">—</div>
                    <div class="sub">total stock × cost</div>
                </div>
            </div>
        </div>

        <!-- ─── Filters ─────────────────────────────────────────────── -->
        <div class="card" style="border-radius:0;margin-top:0;">
            <div class="card-header" style="flex-direction:column;align-items:flex-start;gap:12px;">

                <!-- Row 1: Window selector -->
                <div class="d-flex align-items-center flex-wrap gap-3 w-100 mb-3">
                    <span style="font-size:12px;font-weight:700;color:#475569;white-space:nowrap;">
                        <i class="ti ti-calendar-time me-1"></i>Expiry Window:
                    </span>
                    <div class="win-tabs">
                        <span class="win-tab win-red win-active" id="win-7"   onclick="setWindow(7)">🔥 ≤ 7 Days</span>
                        <span class="win-tab win-active"          id="win-30"  onclick="setWindow(30)">⚠️ ≤ 30 Days</span>
                        <span class="win-tab"                     id="win-60"  onclick="setWindow(60)">📋 ≤ 60 Days</span>
                        <span class="win-tab"                     id="win-90"  onclick="setWindow(90)">📋 ≤ 90 Days</span>
                        <span class="win-tab"                     id="win-180" onclick="setWindow(180)">📋 ≤ 180 Days</span>
                        <span class="win-tab"                     id="win-0"   onclick="setWindow(0)">📅 Custom Range</span>
                    </div>

                    <!-- Include expired toggle -->
                    <div class="form-check form-switch ms-auto">
                        <input class="form-check-input" type="checkbox" id="include-expired" onchange="loadData()">
                        <label class="form-check-label" for="include-expired" style="font-size:12px;font-weight:600;">
                            Include Already Expired
                        </label>
                    </div>
                </div>


                <!-- Row 3: Category / Brand / Search / Reset -->
                <div class="d-flex align-items-center flex-wrap gap-2 w-100 mb-3">
                    <div class="search-set">
                        <div class="search-input">
                            <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                        </div>
                    </div>


                    <!-- Row 2: Custom range (shown only when Custom is selected) -->
                    <div class="d-flex align-items-center gap-3 flex-wrap" id="custom-range-row">
                        <label class="form-label mb-0" style="font-size:12px;font-weight:600;">From:</label>
                        <input type="date" class="form-control" id="custom-from" style="width:150px;" onchange="loadData()">
                        <label class="form-label mb-0" style="font-size:12px;font-weight:600;">To:</label>
                        <input type="date" class="form-control" id="custom-to" style="width:150px;" onchange="loadData()">
                    </div>

                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                        <select class="form-select" id="filter-category" style="width:165px;" onchange="loadData()">
                            <option value="">All Categories</option>
                        </select>
                    <?php } ?>

                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                        <select class="form-select" id="filter-brand" style="width:155px;" onchange="loadData()">
                            <option value="">All Brands</option>
                        </select>
                    <?php } ?>

                    <!-- JS-side urgency filter -->
                    <select class="form-select" id="filter-urgency" style="width:180px;" onchange="applyUrgencyFilter()">
                        <option value="">All Urgency Levels</option>
                        <option value="EXPIRED">Expired</option>
                        <option value="CRITICAL">🔥 Critical (≤7d)</option>
                        <option value="WARNING">⚠️ Warning (8–30d)</option>
                        <option value="OK">✅ OK (&gt;30d)</option>
                    </select>

                    <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                        <i class="ti ti-x me-1"></i>Reset
                    </button>
                </div>
            </div>

            <!-- Loading / no data states -->
            <div id="ne-loading" style="display:none;padding:40px;text-align:center;">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2 text-muted">Loading data…</div>
            </div>
            <div id="ne-empty" class="ne-no-data" style="display:none;">
                <i class="ti ti-mood-happy"></i>
                <strong>No items expiring in this window.</strong><br>
                <span class="text-muted">Try a wider range or include expired items.</span>
            </div>

            <!-- Table -->
            <div class="card-body p-0" id="ne-table-wrap">
                <div class="table-responsive">
                    <table class="table" id="near-expiry-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28px">#</th>
                                <th style="width:80px">Item Code</th>
                                <th>Item Name</th>
                                <th style="width:80px">Batch No</th>
                                <th>Category</th>
                                <th style="width:40px">UOM</th>
                                <th style="width:80px">MFG Date</th>
                                <th style="width:80px">EXP Date</th>
                                <th style="width:105px">Days Left</th>
                                <th style="width:95px">Shelf Life</th>
                                <th class="text-end" style="width:65px">Stock</th>
                                <th class="text-end" style="width:85px">Cost Price</th>
                                <th class="text-end" style="width:90px">Stock Value</th>
                            </tr>
                        </thead>
                        <tbody id="ne-tbody"></tbody>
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
     State
     ═══════════════════════════════════════════════════════════ */
    var currentWindow = 30;   // days
    var masterData = [];
    var neTable;

    /* ═══════════════════════════════════════════════════════════
     Auth
     ═══════════════════════════════════════════════════════════ */
    function authHeaders() {
        return {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': '<?= Session::getCompanyId() ?>',
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        };
    }

    /* ═══════════════════════════════════════════════════════════
     Helpers
     ═══════════════════════════════════════════════════════════ */
    function fmtDate(ts) {
        if (!ts || parseInt(ts) <= 0)
            return '—';
        var d = new Date(parseInt(ts) * 1000);
        return d.toLocaleDateString('en-IN', {day: '2-digit', month: 'short', year: 'numeric'});
    }
    function fmtMoney(v) {
        return '₹' + parseFloat(v || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    function urgencyPill(row) {
        var d = parseInt(row.DAYS_LEFT);
        if (row.URGENCY === 'EXPIRED')
            return '<span class="urg-pill urg-expired">💀 Expired ' + Math.abs(d) + 'd ago</span>';
        if (row.URGENCY === 'CRITICAL')
            return '<span class="urg-pill urg-critical">🔥 ' + d + ' days</span>';
        if (row.URGENCY === 'WARNING')
            return '<span class="urg-pill urg-warning">⚠️ ' + d + ' days</span>';
        return '<span class="urg-pill urg-ok">✅ ' + d + ' days</span>';
    }
    function shelfBar(pct) {
        if (pct === null || pct === undefined || pct === '')
            return '—';
        var p = parseInt(pct);
        var clr = p >= 90 ? '#ef4444' : p >= 70 ? '#f97316' : p >= 50 ? '#eab308' : '#22c55e';
        return '<div class="d-flex align-items-center gap-1">' +
                '<div class="shelf-bar-wrap"><div class="shelf-bar-fill" style="width:' + p + '%;background:' + clr + ';"></div></div>' +
                '<small style="font-size:10px;color:#64748b;">' + p + '%</small></div>';
    }

    /* ═══════════════════════════════════════════════════════════
     Data load
     ═══════════════════════════════════════════════════════════ */
    $(document).ready(function () {
        loadFilters();

        neTable = $('#near-expiry-table').DataTable({
            paging: true,
            pageLength: 25,
            ordering: false, // backend already sorts by urgency
            searching: true,
            dom: 'fBtlpi',
            language: {
                search: ' ',
                sLengthMenu: 'Rows _MENU_',
                searchPlaceholder: 'Search…',
                info: '_START_ – _END_ of _TOTAL_',
                paginate: {
                    next: '<i class="fa fa-angle-right"></i>',
                    previous: '<i class="fa fa-angle-left"></i>'
                }
            },
            initComplete: function () {
                $('.dataTables_filter').appendTo('.search-input');
            }
        });

        // Default: load 7-day window on open
        setWindow(7, false);
        loadData();
    });

    function setWindow(days, andLoad) {
        currentWindow = days;

        // Reset all tab states
        ['7', '30', '60', '90', '180', '0'].forEach(function (w) {
            var el = document.getElementById('win-' + w);
            if (!el)
                return;
            el.classList.remove('win-active');
        });
        var activeEl = document.getElementById('win-' + days);
        if (activeEl)
            activeEl.classList.add('win-active');

        // Show/hide custom range row
        var customRow = document.getElementById('custom-range-row');
        customRow.style.display = (days === 0) ? '' : 'none';

        if (andLoad !== false)
            loadData();
    }

    function loadData() {
        var catSel = document.getElementById('filter-category');
        var brandSel = document.getElementById('filter-brand');

        var postData = {
            WINDOW: currentWindow > 0 ? currentWindow : 90,
            INCLUDE_EXPIRED: document.getElementById('include-expired').checked ? '1' : '0'
        };
        if (catSel && catSel.value)
            postData.CATEGORY_NAME = catSel.value;
        if (brandSel && brandSel.value)
            postData.BRAND_NAME = brandSel.value;

        // Custom range
        if (currentWindow === 0) {
            postData.CUSTOM_FROM = document.getElementById('custom-from').value;
            postData.CUSTOM_TO = document.getElementById('custom-to').value;
            if (!postData.CUSTOM_FROM || !postData.CUSTOM_TO)
                return; // wait for both
        }

        document.getElementById('ne-loading').style.display = '';
        document.getElementById('ne-table-wrap').style.display = 'none';
        document.getElementById('ne-empty').style.display = 'none';
        document.getElementById('summary-cards').style.removeProperty('display');
        document.getElementById('summary-cards').style.display = 'none';

        $.ajax({
            url: '/api/inventory_reports/inventory_near_expiry',
            type: 'POST',
            data: postData,
            headers: authHeaders(),
            success: function (resp) {
                document.getElementById('ne-loading').style.display = 'none';
                var json;
                try {
                    json = JSON.parse(resp);
                } catch (e) {
                    json = {};
                }

                masterData = (json.RS || []);

                if (!masterData.length) {
                    document.getElementById('ne-empty').style.display = '';
                    return;
                }

                document.getElementById('ne-table-wrap').style.display = '';
                updateSummary(json.SUMMARY || {});
                buildTable(masterData);
                applyUrgencyFilter();
            },
            error: function () {
                document.getElementById('ne-loading').style.display = 'none';
                toastr.error('Failed to load data. Try again.');
            }
        });
    }

    /* ═══════════════════════════════════════════════════════════
     Summary cards
     ═══════════════════════════════════════════════════════════ */
    function updateSummary(s) {
        document.getElementById('sc-total').textContent = s.TOTAL_ITEMS || 0;
        document.getElementById('sc-critical').textContent = s.CRITICAL_COUNT || 0;
        document.getElementById('sc-warning').textContent = s.WARNING_COUNT || 0;
        document.getElementById('sc-expired').textContent = s.EXPIRED_COUNT || 0;
        document.getElementById('sc-value').textContent = fmtMoney(s.TOTAL_VALUE || 0);
        document.getElementById('summary-cards').style.display = 'grid';
    }

    /* ═══════════════════════════════════════════════════════════
     Build table
     ═══════════════════════════════════════════════════════════ */
    function buildTable(rows) {
        neTable.clear();

        rows.forEach(function (row, i) {
            neTable.row.add([
                i + 1,
                row.ITEM_CODE || '—',
                '<strong>' + (row.ITEM_NAME || '—') + '</strong>' +
                        (row.HSN_CODE ? '<br><small class="text-muted">HSN: ' + row.HSN_CODE + '</small>' : ''),
                row.BATCH_NO ? '<code style="font-size:11px;">' + row.BATCH_NO + '</code>' : '—',
                row.CATEGORY_NAME || '—',
                '<span style="font-size:11px;color:#64748b;">' + (row.UOM || row.UNIT || '—') + '</span>',
                fmtDate(row.MFG_DATE),
                '<strong>' + fmtDate(row.EXP_DATE) + '</strong>',
                urgencyPill(row),
                shelfBar(row.SHELF_LIFE_PCT),
                '<span class="text-end d-block fw-bold">' + parseFloat(row.CLOSING_STOCK || 0) + '</span>',
                '<span class="text-end d-block">' + fmtMoney(row.COST_PRICE) + '</span>',
                '<span class="text-end d-block fw-bold" style="color:#0f172a;">' + fmtMoney(row.STOCK_VALUE) + '</span>'
            ]);
        });

        neTable.draw();

        // Colour rows by urgency
        neTable.rows().every(function (i) {
            var row = masterData[i];
            if (!row)
                return;
            var node = this.node();
            $(node).removeClass('urg-expired urg-critical urg-warning');
            if (row.URGENCY === 'EXPIRED')
                $(node).addClass('urg-expired');
            if (row.URGENCY === 'CRITICAL')
                $(node).addClass('urg-critical');
            if (row.URGENCY === 'WARNING')
                $(node).addClass('urg-warning');
        });
    }

    /* ═══════════════════════════════════════════════════════════
     Urgency filter (JS-side)
     ═══════════════════════════════════════════════════════════ */
    function applyUrgencyFilter() {
        var selected = document.getElementById('filter-urgency').value;
        if (!selected) {
            buildTable(masterData);
            return;
        }
        var filtered = masterData.filter(function (r) {
            return r.URGENCY === selected;
        });
        buildTable(filtered);
    }

    /* ═══════════════════════════════════════════════════════════
     Filters
     ═══════════════════════════════════════════════════════════ */
    function loadFilters() {
        $.ajax({
            url: '/api/inventory_reports/batch_stock_filters',
            type: 'POST',
            headers: authHeaders(),
            success: function (resp) {
                var json;
                try {
                    json = JSON.parse(resp);
                } catch (e) {
                    return;
                }
                if (parseInt(json.SUCCESS) !== 1)
                    return;
                var catSel = document.getElementById('filter-category');
                var brandSel = document.getElementById('filter-brand');
                if (catSel)
                    (json.CATEGORIES || []).forEach(function (c) {
                        var o = document.createElement('option');
                        o.value = c;
                        o.textContent = c;
                        catSel.appendChild(o);
                    });
                if (brandSel)
                    (json.BRANDS || []).forEach(function (b) {
                        var o = document.createElement('option');
                        o.value = b;
                        o.textContent = b;
                        brandSel.appendChild(o);
                    });
            }
        });
    }
    function resetFilters() {
        var catSel = document.getElementById('filter-category');
        var brandSel = document.getElementById('filter-brand');
        var urgSel = document.getElementById('filter-urgency');
        if (catSel)
            catSel.value = '';
        if (brandSel)
            brandSel.value = '';
        if (urgSel)
            urgSel.value = '';
        document.getElementById('include-expired').checked = false;
        setWindow(30);
    }

    /* ═══════════════════════════════════════════════════════════
     CSV Export
     ═══════════════════════════════════════════════════════════ */
    function exportCSV() {
        if (!masterData.length) {
            toastr.warning('No data to export');
            return;
        }
        var rows = [['#', 'Item Code', 'Item Name', 'Batch No', 'Category', 'UOM', 'MFG Date', 'EXP Date', 'Days Left', 'Urgency', 'Stock', 'Cost Price', 'Stock Value']];
        masterData.forEach(function (row, i) {
            rows.push([
                i + 1,
                row.ITEM_CODE || '',
                row.ITEM_NAME || '',
                row.BATCH_NO || '',
                row.CATEGORY_NAME || '',
                row.UOM || row.UNIT || '',
                fmtDate(row.MFG_DATE),
                fmtDate(row.EXP_DATE),
                row.DAYS_LEFT,
                row.URGENCY,
                parseFloat(row.CLOSING_STOCK || 0),
                parseFloat(row.COST_PRICE || 0).toFixed(2),
                parseFloat(row.STOCK_VALUE || 0).toFixed(2)
            ]);
        });
        var csv = rows.map(function (r) {
            return r.map(function (c) {
                return '"' + String(c).replace(/"/g, '""') + '"';
            }).join(',');
        }).join('\r\n');
        var blob = new Blob([csv], {type: 'text/csv'});
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'near_expiry_' + currentWindow + 'days_' + new Date().toISOString().slice(0, 10) + '.csv';
        a.click();
    }
</script>