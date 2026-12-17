<?php require view_path . "/global/head.php"; ?>
<style>
    /* ─── Summary Cards ──────────────────────────────────────────── */
    .sls-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
        gap: 14px;
        margin-bottom: 10px;
    }
    .sls-card {
        background: #fff;
        border-radius: 12px;
        padding: 16px 18px;
        border: 1.5px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 4px rgba(0,0,0,.04);
        cursor: pointer;
        transition: all .18s;
    }
    .sls-card:hover         { box-shadow: 0 4px 16px rgba(0,0,0,.10); transform: translateY(-1px); }
    .sls-card.card-active   { border-width: 2px; }
    .sls-card-icon  { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
    .sls-card-label { font-size:11px; font-weight:600; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; }
    .sls-card-value { font-size:22px; font-weight:800; color:#1e293b; line-height:1.2; }
    .sls-card-sub   { font-size:11px; color:#64748b; }

    /* ─── Life tier row colours ──────────────────────────────────── */
    tr.tier-expired  td { background: #fff1f2 !important; }
    tr.tier-critical td { background: #fff7ed !important; }
    tr.tier-near     td { background: #fefce8 !important; }
    tr.tier-good     td { background: #f0fdf4 !important; }

    /* ─── Life tier badges ───────────────────────────────────────── */
    .tier-badge {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 12px; border-radius: 20px;
        font-size: 11px; font-weight: 700; white-space: nowrap;
    }
    .tier-expired  { background:#fee2e2; color:#dc2626; }
    .tier-critical { background:#ffedd5; color:#c2410c; }
    .tier-near     { background:#fef9c3; color:#854d0e; }
    .tier-good     { background:#dcfce7; color:#15803d; }
    .tier-none     { background:#f1f5f9; color:#94a3b8; }

    /* ─── Shelf life bar ─────────────────────────────────────────── */
    .shelf-wrap { width:85px; height:7px; background:#e2e8f0; border-radius:4px; display:inline-block; vertical-align:middle; }
    .shelf-fill { height:100%; border-radius:4px; }

    /* ─── Active filter chip ─────────────────────────────────────── */
    .filter-chip {
        display: none; align-items: center; gap: 6px;
        background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 20px;
        padding: 4px 12px; font-size: 12px; font-weight: 600; color: #1d4ed8;
    }
    .filter-chip.visible { display: inline-flex; }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex align-items-center gap-3 flex-wrap">
                <div class="page-title">
                    <h4 class="fw-bold">Stock Life Statement</h4>
                    <h6>Shelf life analysis of all batch-tracked inventory — worst first</h6>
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

        <!-- ─── Summary Cards (clickable tier filters) ──────────────── -->
        <div class="sls-cards" id="summary-cards" style="display:none;">
            <div class="sls-card" id="card-all" onclick="filterByTier('')">
                <div class="sls-card-icon" style="background:#eff6ff;">📦</div>
                <div>
                    <div class="sls-card-label">Total Items</div>
                    <div class="sls-card-value" id="sc-total">—</div>
                    <div class="sls-card-sub">with expiry date</div>
                </div>
            </div>
            <div class="sls-card" id="card-expired" onclick="filterByTier('EXPIRED')">
                <div class="sls-card-icon" style="background:#fff1f2;">💀</div>
                <div>
                    <div class="sls-card-label">Expired</div>
                    <div class="sls-card-value" id="sc-expired" style="color:#dc2626;">—</div>
                    <div class="sls-card-sub">write-off risk</div>
                </div>
            </div>
            <div class="sls-card" id="card-critical" onclick="filterByTier('CRITICAL')">
                <div class="sls-card-icon" style="background:#fff7ed;">🔥</div>
                <div>
                    <div class="sls-card-label">Critical &lt; 30 Days</div>
                    <div class="sls-card-value" id="sc-critical" style="color:#c2410c;">—</div>
                    <div class="sls-card-sub">immediate attention</div>
                </div>
            </div>
            <div class="sls-card" id="card-near" onclick="filterByTier('NEAR')">
                <div class="sls-card-icon" style="background:#fefce8;">⚠️</div>
                <div>
                    <div class="sls-card-label">Near 30–90 Days</div>
                    <div class="sls-card-value" id="sc-near" style="color:#854d0e;">—</div>
                    <div class="sls-card-sub">plan ahead</div>
                </div>
            </div>
            <div class="sls-card" id="card-good" onclick="filterByTier('GOOD')">
                <div class="sls-card-icon" style="background:#f0fdf4;">✅</div>
                <div>
                    <div class="sls-card-label">Good &gt; 90 Days</div>
                    <div class="sls-card-value" id="sc-good" style="color:#15803d;">—</div>
                    <div class="sls-card-sub">healthy stock</div>
                </div>
            </div>
            <div class="sls-card" id="card-value" style="cursor:default;">
                <div class="sls-card-icon" style="background:#f5f3ff;">💰</div>
                <div>
                    <div class="sls-card-label">Total Stock Value</div>
                    <div class="sls-card-value" id="sc-value" style="color:#6d28d9;font-size:16px;">—</div>
                    <div class="sls-card-sub">stock × cost price</div>
                </div>
            </div>
        </div>

        <!-- ─── Filters & Table ──────────────────────────────────────── -->
        <div class="card" style="border-radius:0;margin-top:0;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <!-- Search -->
                    <div class="search-set">
                        <div class="search-input">
                            <span class="btn-searchset"><i class="ti ti-search fs-14"></i></span>
                        </div>
                    </div>

                    <!-- Category -->
                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                        <select class="form-select" id="filter-category" style="width:165px;" onchange="loadData()">
                            <option value="">All Categories</option>
                        </select>
                    <?php } ?>

                    <!-- Brand -->
                    <?php if (settings::getSetting(settings::BRAND)) { ?>
                        <select class="form-select" id="filter-brand" style="width:155px;" onchange="loadData()">
                            <option value="">All Brands</option>
                        </select>
                    <?php } ?>

                    <!-- With stock toggle -->
                    <div class="form-check form-switch ms-1">
                        <input class="form-check-input" type="checkbox" id="with-stock" checked onchange="loadData()">
                        <label class="form-check-label" for="with-stock" style="font-size:12px;font-weight:600;">With Stock Only</label>
                    </div>

                    <!-- Active tier chip -->
                    <span class="filter-chip" id="active-chip">
                        <span id="chip-label">Filtering: All</span>
                        <a onclick="filterByTier('')" style="cursor:pointer;color:#1d4ed8;font-weight:800;">✕</a>
                    </span>

                    <!-- Reset -->
                    <button class="btn btn-outline-secondary btn-sm" onclick="resetFilters()">
                        <i class="ti ti-x me-1"></i> Reset
                    </button>
                </div>

                <!-- Legend -->
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <small><span class="tier-badge tier-expired">💀 Expired</span></small>
                    <small><span class="tier-badge tier-critical">🔥 Critical &lt;30d</span></small>
                    <small><span class="tier-badge tier-near">⚠️ Near &lt;90d</span></small>
                    <small><span class="tier-badge tier-good">✅ Good &gt;90d</span></small>
                </div>
            </div>

            <!-- Loading -->
            <div id="sls-loading" style="display:none;padding:50px;text-align:center;">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2 text-muted">Analysing stock life…</div>
            </div>

            <div class="card-body p-0" id="sls-table-wrap" style="display:none;">
                <div class="table-responsive">
                    <table class="table" id="sls-table">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28px">#</th>
                                <th style="width:80px">Item Code</th>
                                <th>Item Name</th>
                                <th style="width:85px">Batch No</th>
                                <th>Category</th>
                                <th style="width:40px">UOM</th>
                                <th style="width:80px">MFG Date</th>
                                <th style="width:80px">EXP Date</th>
                                <th style="width:110px">Days Left</th>
                                <th style="width:110px">Shelf Life</th>
                                <th class="text-end" style="width:65px">Stock</th>
                                <th class="text-end" style="width:90px">Cost Price</th>
                                <th class="text-end" style="width:95px">Stock Value</th>
                                <th style="width:115px">Status</th>
                            </tr>
                        </thead>
                        <tbody id="sls-tbody"></tbody>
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
    var masterData = [];
    var activeFilter = '';
    var slsTable;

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

    function tierBadge(row) {
        var d = parseInt(row.DAYS_LEFT);
        switch (row.LIFE_TIER) {
            case 'EXPIRED':
                return '<span class="tier-badge tier-expired">💀 Expired ' + Math.abs(d) + 'd ago</span>';
            case 'CRITICAL':
                return '<span class="tier-badge tier-critical">🔥 ' + d + ' days</span>';
            case 'NEAR':
                return '<span class="tier-badge tier-near">⚠️ ' + d + ' days</span>';
            case 'GOOD':
                return '<span class="tier-badge tier-good">✅ ' + d + ' days</span>';
            default:
                return '<span class="tier-badge tier-none">No Date</span>';
        }
    }

    function daysDisplay(row) {
        var d = row.DAYS_LEFT;
        if (d === null || d === undefined)
            return '—';
        d = parseInt(d);
        if (d < 0)
            return '<span style="color:#dc2626;font-weight:700;">' + Math.abs(d) + 'd expired</span>';
        return '<span style="font-weight:600;">' + d + ' days</span>';
    }

    function shelfBar(pct) {
        if (pct === null || pct === undefined)
            return '—';
        var p = parseInt(pct);
        var clr = p >= 90 ? '#ef4444' : p >= 70 ? '#f97316' : p >= 50 ? '#eab308' : '#22c55e';
        return '<div class="d-flex align-items-center gap-1">' +
                '<div class="shelf-wrap"><div class="shelf-fill" style="width:' + p + '%;background:' + clr + ';"></div></div>' +
                '<small style="font-size:10px;color:#64748b;">' + p + '%</small></div>';
    }

    function tierRowClass(tier) {
        switch (tier) {
            case 'EXPIRED':
                return 'tier-expired';
            case 'CRITICAL':
                return 'tier-critical';
            case 'NEAR':
                return 'tier-near';
            case 'GOOD':
                return 'tier-good';
            default:
                return '';
        }
    }

    /* ═══════════════════════════════════════════════════════════
     DataTable init
     ═══════════════════════════════════════════════════════════ */
    $(document).ready(function () {
        loadFilters();

        slsTable = $('#sls-table').DataTable({
            paging: true,
            pageLength: 25,
            ordering: false,
            searching: true,
            dom: 'fBtlpi',
            language: {
                search: ' ',
                sLengthMenu: 'Rows _MENU_',
                searchPlaceholder: 'Search item / batch…',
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

        loadData();
    });

    /* ═══════════════════════════════════════════════════════════
     Load data
     ═══════════════════════════════════════════════════════════ */
    function loadData() {
        var catSel = document.getElementById('filter-category');
        var brandSel = document.getElementById('filter-brand');

        var postData = {
            WITH_STOCK: document.getElementById('with-stock').checked ? '1' : '0'
        };
        if (catSel && catSel.value)
            postData.CATEGORY_NAME = catSel.value;
        if (brandSel && brandSel.value)
            postData.BRAND_NAME = brandSel.value;
        if (activeFilter)
            postData.TIER = activeFilter;

        document.getElementById('sls-loading').style.display = '';
        document.getElementById('sls-table-wrap').style.display = 'none';
        document.getElementById('summary-cards').style.display = 'none';

        $.ajax({
            url: '/api/inventory_reports/stock_life_statement',
            type: 'POST',
            data: postData,
            headers: authHeaders(),
            success: function (resp) {
                document.getElementById('sls-loading').style.display = 'none';
                var json;
                try {
                    json = JSON.parse(resp);
                } catch (e) {
                    json = {};
                }

                masterData = json.RS || [];
                updateSummary(json.SUMMARY || {});
                buildTable(masterData);

                document.getElementById('sls-table-wrap').style.display = '';
                document.getElementById('summary-cards').style.display = 'grid';
            },
            error: function () {
                document.getElementById('sls-loading').style.display = 'none';
                toastr.error('Failed to load data.');
            }
        });
    }

    /* ═══════════════════════════════════════════════════════════
     Summary cards
     ═══════════════════════════════════════════════════════════ */
    function updateSummary(s) {
        document.getElementById('sc-total').textContent = s.TOTAL_ITEMS || 0;
        document.getElementById('sc-expired').textContent = s.EXPIRED_COUNT || 0;
        document.getElementById('sc-critical').textContent = s.CRITICAL_COUNT || 0;
        document.getElementById('sc-near').textContent = s.NEAR_COUNT || 0;
        document.getElementById('sc-good').textContent = s.GOOD_COUNT || 0;
        document.getElementById('sc-value').textContent = fmtMoney(s.TOTAL_VALUE || 0);
    }

    /* ═══════════════════════════════════════════════════════════
     Build table rows
     ═══════════════════════════════════════════════════════════ */
    function buildTable(rows) {
        slsTable.clear();

        rows.forEach(function (row, i) {
            slsTable.row.add([
                i + 1,
                row.ITEM_CODE || '—',
                '<strong>' + (row.ITEM_NAME || '—') + '</strong>' +
                        (row.HSN_CODE ? '<br><small class="text-muted">HSN: ' + row.HSN_CODE + '</small>' : ''),
                row.BATCH_NO ? '<code style="font-size:11px;">' + row.BATCH_NO + '</code>' : '<span class="text-muted">—</span>',
                row.CATEGORY_NAME || '—',
                '<span style="font-size:11px;color:#64748b;">' + (row.UOM || '—') + '</span>',
                fmtDate(row.MFG_DATE),
                '<strong>' + fmtDate(row.EXP_DATE) + '</strong>',
                daysDisplay(row),
                shelfBar(row.SHELF_LIFE_PCT),
                '<span class="text-end d-block fw-bold">' + parseFloat(row.CLOSING_STOCK || 0) + '</span>',
                '<span class="text-end d-block">' + fmtMoney(row.COST_PRICE) + '</span>',
                '<span class="text-end d-block fw-bold">' + fmtMoney(row.STOCK_VALUE) + '</span>',
                tierBadge(row)
            ]);
        });

        slsTable.draw();

        // Colour rows by tier
        slsTable.rows().every(function (i) {
            var row = rows[i];
            if (!row)
                return;
            var cls = tierRowClass(row.LIFE_TIER);
            if (cls)
                $(this.node()).addClass(cls);
        });
    }

    /* ═══════════════════════════════════════════════════════════
     Card click tier filter
     ═══════════════════════════════════════════════════════════ */
    var TIER_LABELS = {'': 'All Items', EXPIRED: '💀 Expired', CRITICAL: '🔥 Critical <30d', NEAR: '⚠️ Near 30–90d', GOOD: '✅ Good >90d'};

    function filterByTier(tier) {
        activeFilter = tier;

        // Highlight active card
        ['all', 'expired', 'critical', 'near', 'good'].forEach(function (id) {
            document.getElementById('card-' + id).classList.remove('card-active');
        });
        var cardMap = {'': 'all', EXPIRED: 'expired', CRITICAL: 'critical', NEAR: 'near', GOOD: 'good'};
        var card = document.getElementById('card-' + (cardMap[tier] || 'all'));
        if (card)
            card.classList.add('card-active');

        // Update active chip
        var chip = document.getElementById('active-chip');
        if (tier) {
            document.getElementById('chip-label').textContent = 'Showing: ' + TIER_LABELS[tier];
            chip.classList.add('visible');
        } else {
            chip.classList.remove('visible');
        }

        loadData();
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
        activeFilter = '';
        ['all', 'expired', 'critical', 'near', 'good'].forEach(function (id) {
            var el = document.getElementById('card-' + id);
            if (el)
                el.classList.remove('card-active');
        });
        document.getElementById('active-chip').classList.remove('visible');
        var catSel = document.getElementById('filter-category');
        var brandSel = document.getElementById('filter-brand');
        if (catSel)
            catSel.value = '';
        if (brandSel)
            brandSel.value = '';
        document.getElementById('with-stock').checked = true;
        loadData();
    }

    /* ═══════════════════════════════════════════════════════════
     CSV Export
     ═══════════════════════════════════════════════════════════ */
    function exportCSV() {
        if (!masterData.length) {
            toastr.warning('No data to export');
            return;
        }
        var rows = [['#', 'Item Code', 'Item Name', 'Batch No', 'Category', 'UOM', 'MFG Date', 'EXP Date', 'Days Left', 'Shelf Life %', 'Stock', 'Cost Price', 'Stock Value', 'Status']];
        masterData.forEach(function (row, i) {
            rows.push([
                i + 1,
                row.ITEM_CODE || '',
                row.ITEM_NAME || '',
                row.BATCH_NO || '',
                row.CATEGORY_NAME || '',
                row.UOM || '',
                fmtDate(row.MFG_DATE),
                fmtDate(row.EXP_DATE),
                row.DAYS_LEFT !== null ? row.DAYS_LEFT : '',
                row.SHELF_LIFE_PCT !== null ? row.SHELF_LIFE_PCT + '%' : '',
                parseFloat(row.CLOSING_STOCK || 0),
                parseFloat(row.COST_PRICE || 0).toFixed(2),
                parseFloat(row.STOCK_VALUE || 0).toFixed(2),
                row.LIFE_TIER || ''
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
        a.download = 'stock_life_statement_' + new Date().toISOString().slice(0, 10) + '.csv';
        a.click();
    }
</script>
