<?php
require view_path . "/global/head.php";
$cfg = isset($reportConfig) && is_array($reportConfig) ? $reportConfig : array();
$title = isset($cfg["title"]) ? $cfg["title"] : "Restaurant Report";
$summary = isset($cfg["summary"]) ? $cfg["summary"] : "";
$sections = isset($cfg["sections"]) && is_array($cfg["sections"]) ? $cfg["sections"] : array();
$cards = isset($cfg["cards"]) && is_array($cfg["cards"]) ? $cfg["cards"] : array();
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<style>
    .rms-category-report-grid { display: grid; gap: 10px; grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .rms-category-report-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; }
    .rms-category-report-card span { color: #667085; display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .rms-category-report-card strong { color: #111827; display: block; font-size: 22px; line-height: 1.2; margin-top: 4px; }
    .rms-report-card-compare { color: #667085; font-size: 11px; margin-top: 5px; min-height: 16px; }
    .rms-report-card-compare.is-up { color: #067647; }
    .rms-report-card-compare.is-down { color: #b42318; }
    .rms-category-section { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 12px; overflow: hidden; }
    .rms-category-section-head { align-items: center; border-bottom: 1px solid #eef2f7; display: flex; gap: 10px; justify-content: space-between; padding: 12px; }
    .rms-category-section-body { padding: 0; }
    .rms-category-section .table { margin-bottom: 0; }
    .rms-report-empty { color: #667085; padding: 22px; text-align: center; }

    /* Modern Executive Filter Card */
    .rms-report-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #1f123f;
        border-radius: 12px;
        box-shadow: 0 4px 18px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        transition: all 0.2s ease;
        overflow: hidden;
    }
    .rms-report-filter-card .card-body {
        padding: 16px 18px;
    }
    .rms-filter-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #475467;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
    }
    .rms-filter-input-group {
        position: relative;
        display: flex;
        align-items: center;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .rms-filter-input-group .input-icon {
        position: absolute;
        left: 12px;
        color: #64748b;
        font-size: 15px;
        pointer-events: none;
        z-index: 4;
        transition: color 0.2s ease;
    }
    .rms-filter-input-group .form-control {
        padding-left: 36px;
        height: 38px;
        font-size: 13px;
        font-weight: 500;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        background: #fbfcfe;
        color: #111827;
        transition: all 0.2s ease;
    }
    .rms-filter-input-group .form-control:focus {
        background: #ffffff;
        border-color: #1f123f;
        box-shadow: 0 0 0 3px rgba(31, 18, 63, 0.12);
        outline: none;
    }
    .rms-filter-input-group:focus-within .input-icon {
        color: #1f123f;
    }
    .rms-filter-search-clear {
        position: absolute;
        right: 10px;
        background: transparent;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        z-index: 5;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        transition: all 0.15s ease;
    }
    .rms-filter-search-clear:hover {
        color: #0f172a;
        background: #e2e8f0;
    }
    .rms-filter-btn-load {
        height: 38px;
        background: linear-gradient(135deg, #1f123f 0%, #361f6c 100%);
        border: none;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.3px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(31, 18, 63, 0.22);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .rms-filter-btn-load:hover {
        background: linear-gradient(135deg, #2b1954 0%, #46288c 100%);
        box-shadow: 0 6px 16px rgba(31, 18, 63, 0.3);
        transform: translateY(-1px);
        color: #ffffff;
    }
    .rms-filter-btn-load:active {
        transform: translateY(0);
        box-shadow: 0 2px 6px rgba(31, 18, 63, 0.2);
    }

    /* Secondary Controls Toolbar */
    .rms-report-filter-secondary {
        border-top: 1px solid #edf2f7;
        margin-top: 12px;
        padding-top: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* Date presets */
    .rms-report-presets {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        padding: 3px 4px;
    }
    .rms-report-presets .btn {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 11px;
        line-height: 1.4;
        transition: all 0.18s ease;
    }

    /* Compare Period Box */
    .rms-report-compare-box {
        align-items: center;
        background: #fbfbfe;
        border: 1px solid #e0dbed;
        border-radius: 9px;
        color: #1f123f;
        display: inline-flex;
        gap: 8px;
        padding: 6px 12px;
        cursor: pointer;
        user-select: none;
        transition: all 0.2s ease;
        margin: 0;
        font-size: 12.5px;
    }
    .rms-report-compare-box:hover {
        background: #f5f0fc;
        border-color: #c4b5e8;
    }
    .rms-report-compare-box.active,
    .rms-report-compare-box:has(#rms_report_compare_toggle:checked) {
        background: #eee8f8;
        border-color: #8b6dce;
        box-shadow: 0 2px 8px rgba(139, 109, 206, 0.16);
    }
    .rms-report-compare-box .form-check-input {
        cursor: pointer;
        width: 1.15em;
        height: 1.15em;
        margin: 0;
    }
    .rms-report-compare-box .form-check-input:checked {
        background-color: #1f123f;
        border-color: #1f123f;
    }

    /* Comparison Banner Note */
    .rms-report-compare-note {
        background: linear-gradient(135deg, #f5f3ff 0%, #ede9fe 100%);
        border: 1px solid #ddd6fe;
        border-left: 4px solid #7c3aed;
        border-radius: 8px;
        color: #5b21b6;
        font-size: 12px;
        font-weight: 600;
        margin-top: 10px;
        padding: 8px 14px;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 1px 4px rgba(124, 58, 237, 0.08);
    }

    /* Export Actions */
    .rms-report-export-actions {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .rms-export-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-right: 2px;
        align-items: center;
    }
    .rms-export-btn {
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 11px;
        display: inline-flex;
        align-items: center;
        transition: all 0.2s ease;
        background: #ffffff;
        border: 1px solid #e2e8f0;
    }
    .rms-export-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
    }
    .rms-export-print {
        color: #334155;
        border-color: #cbd5e1;
    }
    .rms-export-print:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .rms-export-csv {
        color: #0284c7;
        border-color: #bae6fd;
        background: #f0f9ff;
    }
    .rms-export-csv:hover {
        background: #e0f2fe;
        color: #0369a1;
        border-color: #7dd3fc;
    }
    .rms-export-excel {
        color: #16a34a;
        border-color: #bbf7d0;
        background: #f0fdf4;
    }
    .rms-export-excel:hover {
        background: #dcfce7;
        color: #15803d;
        border-color: #86efac;
    }
    .rms-export-pdf {
        color: #dc2626;
        border-color: #fecaca;
        background: #fef2f2;
    }
    .rms-export-pdf:hover {
        background: #fee2e2;
        color: #b91c1c;
        border-color: #fca5a5;
    }

    @media (max-width: 991px) {
        .rms-report-filter-secondary {
            flex-direction: column;
            align-items: stretch;
            gap: 12px;
        }
        .rms-report-presets {
            width: 100%;
            justify-content: center;
        }
        .rms-report-export-actions {
            width: 100%;
            justify-content: center;
        }
        .rms-report-compare-box {
            justify-content: center;
        }
    }
    .rms-report-chart-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; }
    .rms-report-chart-head { align-items: center; border-bottom: 1px solid #eef2f7; display: flex; gap: 10px; justify-content: space-between; padding: 12px; }
    .rms-report-chart-head h5 { margin: 0; }
    .rms-report-chart-head select { max-width: 260px; }
    .rms-report-chart-body { height: 320px; padding: 14px; position: relative; }
    .rms-report-chart-empty { align-items: center; color: #667085; display: none; height: 100%; justify-content: center; text-align: center; }
    .rms-report-drillable { cursor: pointer; }
    .rms-report-drillable:hover td { background: #f8f7fb; }
    .rms-report-drill-card { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; }
    .rms-report-drill-card span { color: #667085; display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .rms-report-drill-card strong { display: block; font-size: 18px; line-height: 1.2; margin-top: 3px; }
    @media print {
        .header, .sidebar, .page-header .table-top-head, .rms-report-filter-card, .company-footer, .footer { display: none !important; }
        .page-wrapper, .content { margin: 0 !important; padding: 0 !important; }
        .rms-category-section { break-inside: avoid; }
    }
    @media (max-width: 991px) { .rms-category-report-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px) {
        .rms-report-chart-head { align-items: flex-start; flex-direction: column; }
        .rms-report-chart-head select { max-width: 100%; }
        .rms-report-chart-body { height: 260px; }
    }
</style>
<div class="page-wrapper rms-module-shell">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header rms-module-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold"><?= htmlspecialchars($title, ENT_QUOTES, "UTF-8") ?></h4>
                    <h6><?= htmlspecialchars($summary, ENT_QUOTES, "UTF-8") ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/reports" data-bs-toggle="tooltip" data-bs-placement="top" title="Report Center"><i class="ti ti-layout-grid"></i></a></li>
                <li><a href="javascript:void(0);" data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="rms_category_report_refresh"><i class="ti ti-refresh"></i></a></li>
            </ul>
        </div>

        <div class="card rms-module-panel mb-3 rms-report-filter-card">
            <div class="card-body">
                <div class="row g-2 align-items-end mb-2">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label rms-filter-label" for="rms_report_from">
                            <i class="ti ti-calendar-event me-1 text-primary"></i>From Date
                        </label>
                        <div class="rms-filter-input-group">
                            <i class="ti ti-calendar-event input-icon"></i>
                            <input type="date" class="form-control" id="rms_report_from" value="<?= date("Y-m-d") ?>">
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label rms-filter-label" for="rms_report_to">
                            <i class="ti ti-calendar me-1 text-primary"></i>To Date
                        </label>
                        <div class="rms-filter-input-group">
                            <i class="ti ti-calendar input-icon"></i>
                            <input type="date" class="form-control" id="rms_report_to" value="<?= date("Y-m-d") ?>">
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-8">
                        <label class="form-label rms-filter-label" for="rms_report_search">
                            <i class="ti ti-search me-1 text-primary"></i>Filter Results
                        </label>
                        <div class="rms-filter-input-group">
                            <i class="ti ti-search input-icon"></i>
                            <input type="text" class="form-control" id="rms_report_search" placeholder="Search visible rows (bill, item, table...)">
                            <button type="button" class="rms-filter-search-clear d-none" id="rms_report_search_clear" title="Clear search"><i class="ti ti-x"></i></button>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-4">
                        <label class="form-label rms-filter-label opacity-0 d-none d-md-block">&nbsp;</label>
                        <button class="btn btn-primary w-100 rms-filter-btn-load" id="rms_category_report_load">
                            <i class="ti ti-filter me-1"></i>Load
                        </button>
                    </div>
                </div>

                <div class="rms-report-filter-secondary">
                    <div class="rms-report-presets">
                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button active" data-date-preset="today" aria-pressed="true">Today</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-date-preset="yesterday" aria-pressed="false">Yesterday</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-date-preset="week" aria-pressed="false">This Week</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-date-preset="month" aria-pressed="false">This Month</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rms-outline-button" data-date-preset="last_month" aria-pressed="false">Last Month</button>
                    </div>

                    <label class="rms-report-compare-box mb-0" for="rms_report_compare_toggle">
                        <input type="checkbox" class="form-check-input m-0" id="rms_report_compare_toggle">
                        <i class="ti ti-git-compare"></i>
                        <span class="fw-semibold">Compare previous period</span>
                    </label>

                    <div class="rms-report-export-actions">
                        <button type="button" class="btn btn-sm rms-export-btn rms-export-print" data-export-type="print" title="Print Report"><i class="ti ti-printer me-1"></i>Print</button>
                        <button type="button" class="btn btn-sm rms-export-btn rms-export-csv" data-export-type="csv" title="Export CSV"><i class="ti ti-file-spreadsheet me-1"></i>CSV</button>
                        <button type="button" class="btn btn-sm rms-export-btn rms-export-excel" data-export-type="excel" title="Export Excel"><i class="ti ti-file-type-xls me-1"></i>Excel</button>
                        <button type="button" class="btn btn-sm rms-export-btn rms-export-pdf" data-export-type="pdf" title="Export PDF"><i class="ti ti-file-type-pdf me-1"></i>PDF</button>
                    </div>
                </div>

                <div class="rms-report-compare-note d-none" id="rms_report_compare_note"></div>
            </div>
        </div>

        <div class="rms-module-metrics rms-category-report-grid mb-3" id="rms_report_cards" style="--rms-metric-columns: 4;">
            <?php foreach ($cards as $card) { ?>
                <div class="rms-module-metric rms-category-report-card">
                    <span><?= htmlspecialchars($card["label"], ENT_QUOTES, "UTF-8") ?></span>
                    <strong data-summary-key="<?= htmlspecialchars($card["key"], ENT_QUOTES, "UTF-8") ?>" data-summary-type="<?= htmlspecialchars(isset($card["type"]) ? $card["type"] : "number", ENT_QUOTES, "UTF-8") ?>">0</strong>
                    <div class="rms-report-card-compare" data-comparison-key="<?= htmlspecialchars($card["key"], ENT_QUOTES, "UTF-8") ?>" data-comparison-type="<?= htmlspecialchars(isset($card["type"]) ? $card["type"] : "number", ENT_QUOTES, "UTF-8") ?>"></div>
                </div>
            <?php } ?>
        </div>

        <div class="rms-module-panel rms-report-chart-card mb-3" id="rms_report_chart_card">
            <div class="rms-report-chart-head">
                <div>
                    <h5>Chart Summary</h5>
                    <div class="text-muted small" id="rms_report_chart_hint">Top values from the selected report section</div>
                </div>
                <select class="form-select form-select-sm" id="rms_report_chart_section">
                    <?php foreach ($sections as $index => $section) { ?>
                        <option value="<?= intval($index) ?>"><?= htmlspecialchars($section["title"], ENT_QUOTES, "UTF-8") ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="rms-report-chart-body">
                <canvas id="rms_report_chart"></canvas>
                <div class="rms-report-chart-empty" id="rms_report_chart_empty">No chart data available</div>
            </div>
        </div>

        <div id="rms_category_report_sections">
            <?php foreach ($sections as $index => $section) { ?>
                <div class="rms-category-section" data-section-index="<?= intval($index) ?>">
                    <div class="rms-category-section-head">
                        <div>
                            <h5 class="mb-0"><?= htmlspecialchars($section["title"], ENT_QUOTES, "UTF-8") ?></h5>
                            <div class="text-muted small"><?= htmlspecialchars(isset($section["summary"]) ? $section["summary"] : "", ENT_QUOTES, "UTF-8") ?></div>
                        </div>
                        <span class="badge bg-light text-dark" data-section-count="<?= intval($index) ?>">0 rows</span>
                    </div>
                    <div class="rms-category-section-body">
                        <div class="table-responsive">
                            <table class="table table-sm rms-module-table">
                                <thead class="thead-light">
                                    <tr>
                                        <?php foreach ($section["columns"] as $column) { ?>
                                            <th class="<?= isset($column["class"]) ? htmlspecialchars($column["class"], ENT_QUOTES, "UTF-8") : "" ?>"><?= htmlspecialchars($column["label"], ENT_QUOTES, "UTF-8") ?></th>
                                        <?php } ?>
                                    </tr>
                                </thead>
                                <tbody data-section-body="<?= intval($index) ?>">
                                    <tr><td colspan="<?= count($section["columns"]) ?>" class="rms-module-empty rms-report-empty">Load report to view data</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top px-2 py-2 small" data-section-pagination="<?= intval($index) ?>">
                            <span class="text-muted" data-section-page-label="<?= intval($index) ?>">Page 1 of 1</span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Report pagination">
                                <button type="button" class="btn btn-outline-secondary rms-report-page-prev" data-section-page-index="<?= intval($index) ?>" disabled>Previous</button>
                                <button type="button" class="btn btn-outline-secondary rms-report-page-next" data-section-page-index="<?= intval($index) ?>" disabled>Next</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<div class="modal fade" id="rms_report_drill_modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="rms_report_drill_title">Report Details</h5>
                    <div class="text-muted small" id="rms_report_drill_subtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3" id="rms_report_drill_summary"></div>
                <div id="rms_report_drill_content">
                    <div class="rms-report-empty">Select a report row to view details</div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="javascript:void(0);" target="_blank" class="btn btn-outline-primary d-none" id="rms_report_drill_print"><i class="ti ti-printer me-1"></i>Print Bill</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    const rmsCategoryReport = <?= json_encode(array("sections" => $sections, "cards" => $cards)) ?>;
    const rmsHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };
    const rmsCompanyUuid = <?= json_encode(Session::getCompanyUUID()) ?>;
    let rmsReportDataCache = {};
    let rmsReportCompareDataCache = {};
    let rmsVisibleRowsBySection = {};
    let rmsReportPageBySection = {};
    const rmsReportPageSize = 50;
    let rmsReportChart = null;

    $(document).ready(() => {
        $("#rms_category_report_load,#rms_category_report_refresh").on("click", loadRmsCategoryReport);
        $("#rms_report_search").on("keyup change input", function () {
            const hasVal = ($(this).val() || "").trim() !== "";
            $("#rms_report_search_clear").toggleClass("d-none", !hasVal);
            rmsReportPageBySection = {};
            renderRmsCategorySections();
            renderRmsCategoryChart();
        });
        $("#rms_report_search_clear").on("click", function () {
            $("#rms_report_search").val("").trigger("change").focus();
        });
        $("#rms_report_from, #rms_report_to").on("change", function () {
            $("[data-date-preset]").removeClass("active").attr("aria-pressed", "false");
        });
        $("#rms_report_chart_section").on("change", renderRmsCategoryChart);
        $("#rms_report_compare_toggle").on("change", function () {
            $(this).closest(".rms-report-compare-box").toggleClass("active", this.checked);
            loadRmsCategoryReport();
        });
        $("#rms_category_report_sections").on("click", ".rms-report-drillable", function () {
            openReportDrillDown($(this).data("section-index"), $(this).data("row-index"));
        });
        $("#rms_category_report_sections").on("click", ".rms-report-page-prev, .rms-report-page-next", function () {
            const sectionIndex = parseInt($(this).data("section-page-index"), 10) || 0;
            const direction = $(this).hasClass("rms-report-page-next") ? 1 : -1;
            rmsReportPageBySection[sectionIndex] = Math.max(0, (rmsReportPageBySection[sectionIndex] || 0) + direction);
            renderRmsCategorySections();
        });
        $("[data-date-preset]").on("click", function () {
            applyDatePreset($(this).data("date-preset"));
        });
        $("[data-export-type]").on("click", function () {
            exportCategoryReport($(this).data("export-type"));
        });
        loadRmsCategoryReport();
    });

    const loadRmsCategoryReport = () => {
        $("#rms_category_report_load").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading');
        rmsReportDataCache = {};
        rmsReportCompareDataCache = {};
        rmsVisibleRowsBySection = {};
        rmsReportPageBySection = {};
        const endpoints = [...new Set((rmsCategoryReport.sections || []).map(section => section.endpoint))];
        const jobs = Promise.all(endpoints.map(endpoint => loadRmsReportEndpoint(endpoint, rmsReportDataCache, currentReportRange())));
        const compareJobs = isComparisonEnabled() ? Promise.all(endpoints.map(endpoint => loadRmsReportEndpoint(endpoint, rmsReportCompareDataCache, previousReportRange()))) : Promise.resolve();
        updateComparisonNote();
        Promise.all([jobs, compareJobs]).then(() => {
            renderRmsCategorySummary();
            renderRmsCategorySections();
            renderRmsCategoryChart();
        }).finally(() => {
            $("#rms_category_report_load").prop("disabled", false).html('<i class="ti ti-search me-1"></i>Load');
        });
    };

    const loadRmsReportEndpoint = (endpoint, cache, range) => new Promise((resolve) => {
        cache = cache || rmsReportDataCache;
        if (cache[endpoint]) {
            resolve(cache[endpoint]);
            return;
        }
        const data = {from: range.from, to: range.to};
        if (endpoint === "get_purchase_reorder_suggestions") {
            data.days = 7;
            data.cover_days = 3;
            data.minimum_stock = 1;
        }
        $.ajax({
            url: "/api/rms_order/" + endpoint,
            type: "GET",
            headers: rmsHeaders,
            data: data,
            success: (resp) => {
                const json = parseReportJson(resp);
                cache[endpoint] = parseInt(json.SUCCESS || 0) > 0 ? json : {SUMMARY: {}, RS: []};
                resolve(cache[endpoint]);
            },
            error: () => {
                cache[endpoint] = {SUMMARY: {}, RS: []};
                resolve(cache[endpoint]);
            }
        });
    });

    const isComparisonEnabled = () => $("#rms_report_compare_toggle").is(":checked");

    const currentReportRange = () => ({
        from: $("#rms_report_from").val(),
        to: $("#rms_report_to").val()
    });

    const previousReportRange = () => {
        const current = currentReportRange();
        const from = parseDateInputValue(current.from);
        const to = parseDateInputValue(current.to);
        if (!from || !to) {
            return current;
        }
        const days = Math.max(1, Math.round((to.getTime() - from.getTime()) / 86400000) + 1);
        const previousTo = new Date(from);
        previousTo.setDate(previousTo.getDate() - 1);
        const previousFrom = new Date(previousTo);
        previousFrom.setDate(previousFrom.getDate() - days + 1);
        return {
            from: formatDateInput(previousFrom),
            to: formatDateInput(previousTo)
        };
    };

    const updateComparisonNote = () => {
        if (!isComparisonEnabled()) {
            $("#rms_report_compare_note").addClass("d-none").text("");
            return;
        }
        const range = previousReportRange();
        $("#rms_report_compare_note").removeClass("d-none").html('<i class="ti ti-info-circle me-1"></i>Comparing with previous period: <strong>' + escapeHtml(range.from) + '</strong> to <strong>' + escapeHtml(range.to) + '</strong>');
    };

    const renderRmsCategorySummary = () => {
        $("[data-summary-key]").each(function () {
            const key = $(this).data("summary-key");
            const type = $(this).data("summary-type") || "number";
            let value = 0;
            Object.values(rmsReportDataCache).some((payload) => {
                if (payload && payload.SUMMARY && payload.SUMMARY[key] !== undefined) {
                    value = payload.SUMMARY[key];
                    return true;
                }
                return false;
            });
            $(this).text(formatReportValue(value, type));
        });
        renderRmsCategoryComparison();
    };

    const renderRmsCategoryComparison = () => {
        $("[data-comparison-key]").each(function () {
            const key = $(this).data("comparison-key");
            const type = $(this).data("comparison-type") || "number";
            if (!isComparisonEnabled()) {
                $(this).removeClass("is-up is-down").text("");
                return;
            }
            const current = findSummaryValue(rmsReportDataCache, key);
            const previous = findSummaryValue(rmsReportCompareDataCache, key);
            const delta = parseFloat(current || 0) - parseFloat(previous || 0);
            const percent = parseFloat(previous || 0) !== 0 ? (delta / Math.abs(parseFloat(previous || 0))) * 100 : null;
            const direction = delta >= 0 ? "is-up" : "is-down";
            const arrow = delta >= 0 ? "Up" : "Down";
            const percentText = percent === null ? "" : " (" + Math.abs(percent).toFixed(1) + "%)";
            $(this).removeClass("is-up is-down").addClass(direction).text(arrow + " " + formatReportValue(Math.abs(delta), type) + percentText + " vs previous");
        });
    };

    const findSummaryValue = (cache, key) => {
        let value = 0;
        Object.values(cache || {}).some((payload) => {
            if (payload && payload.SUMMARY && payload.SUMMARY[key] !== undefined) {
                value = payload.SUMMARY[key];
                return true;
            }
            return false;
        });
        return value;
    };

    const renderRmsCategorySections = () => {
        const search = ($("#rms_report_search").val() || "").toLowerCase().trim();
        (rmsCategoryReport.sections || []).forEach((section, index) => {
            const payload = rmsReportDataCache[section.endpoint] || {};
            let rows = Array.isArray(payload[section.rowsKey]) ? payload[section.rowsKey] : (Array.isArray(payload.RS) ? payload.RS : []);
            if (search !== "") {
                rows = rows.filter(row => JSON.stringify(row).toLowerCase().indexOf(search) >= 0);
            }
            const body = $('[data-section-body="' + index + '"]');
            const count = $('[data-section-count="' + index + '"]');
            count.text(rows.length + " row" + (rows.length === 1 ? "" : "s"));
            const totalPages = Math.max(1, Math.ceil(rows.length / rmsReportPageSize));
            const page = Math.min(Math.max(0, rmsReportPageBySection[index] || 0), totalPages - 1);
            rmsReportPageBySection[index] = page;
            const pageRows = rows.slice(page * rmsReportPageSize, (page + 1) * rmsReportPageSize);
            rmsVisibleRowsBySection[index] = pageRows;
            $('[data-section-page-label="' + index + '"]').text("Page " + (page + 1) + " of " + totalPages);
            $('[data-section-page-index="' + index + '"].rms-report-page-prev').prop("disabled", page <= 0);
            $('[data-section-page-index="' + index + '"].rms-report-page-next').prop("disabled", page >= totalPages - 1);
            if (rows.length === 0) {
                body.html('<tr><td colspan="' + section.columns.length + '" class="rms-report-empty">No data found</td></tr>');
                return;
            }
            body.html(pageRows.map((row, rowIndex) => {
                const drillContext = getReportDrillContext(section, row);
                const rowClass = drillContext ? ' class="rms-report-drillable"' : "";
                const rowAttrs = drillContext ? ' data-section-index="' + index + '" data-row-index="' + rowIndex + '" title="Click to view details"' : "";
                return '<tr' + rowClass + rowAttrs + '>' + section.columns.map(column => {
                const type = column.type || "text";
                const cls = column.class || "";
                return '<td class="' + escapeHtml(cls) + '">' + escapeHtml(formatReportValue(row[column.key], type)) + '</td>';
                }).join("") + '</tr>';
            }).join(""));
        });
    };

    const getReportDrillContext = (section, row) => {
        section = section || {};
        row = row || {};
        const rowsKey = String(section.rowsKey || "").toUpperCase();
        const endpoint = String(section.endpoint || "");
        if (endpoint === "sale_inventory_account_reconciliation" && parseInt(row.MASTER_ID || row.ID || 0) > 0) {
            return {type: "reconciliation", id: parseInt(row.MASTER_ID || row.ID || 0)};
        }
        if (rowsKey === "OPEN_KOTS" && parseInt(row.ID || 0) > 0) {
            return {type: "kot", id: parseInt(row.ID || 0)};
        }
        if (rowsKey === "OPEN_TABLES" && parseInt(row.CURRENT_ORDER_ID || 0) > 0) {
            return {type: "kot", id: parseInt(row.CURRENT_ORDER_ID || 0)};
        }
        if ((rowsKey === "CANCELLATIONS" || rowsKey === "KOT_DELAY") && parseInt(row.MASTER_ID || row.KOT_ID || 0) > 0) {
            return {type: "kot", id: parseInt(row.MASTER_ID || row.KOT_ID || 0)};
        }
        if ((rowsKey === "INVOICES" || rowsKey === "VOIDED_BILLS" || endpoint === "price_override_report") && parseInt(row.MASTER_ID || row.ID || 0) > 0) {
            return {type: "sale", id: parseInt(row.MASTER_ID || row.ID || 0)};
        }
        return null;
    };

    const openReportDrillDown = (sectionIndex, rowIndex) => {
        const section = (rmsCategoryReport.sections || [])[parseInt(sectionIndex || 0)] || {};
        const row = ((rmsVisibleRowsBySection || {})[parseInt(sectionIndex || 0)] || [])[parseInt(rowIndex || 0)] || {};
        const context = getReportDrillContext(section, row);
        if (!context) {
            return;
        }
        $("#rms_report_drill_title").text("Loading details...");
        $("#rms_report_drill_subtitle").text(section.title || "");
        $("#rms_report_drill_summary").html("");
        $("#rms_report_drill_content").html('<div class="rms-report-empty"><span class="spinner-border spinner-border-sm me-1"></span>Loading details</div>');
        $("#rms_report_drill_print").addClass("d-none").attr("href", "javascript:void(0);");
        bootstrap.Modal.getOrCreateInstance(document.getElementById("rms_report_drill_modal")).show();
        if (context.type === "sale") {
            loadSaleDrillDown(context.id, row);
        } else if (context.type === "kot") {
            loadKotDrillDown(context.id, row, section);
        } else if (context.type === "reconciliation") {
            loadReconciliationDrillDown(context.id);
        }
    };

    const loadSaleDrillDown = (masterId, sourceRow) => {
        $.ajax({
            url: "/api/rms_order/get_invoice_details",
            type: "POST",
            headers: rmsHeaders,
            data: {MASTER_ID: masterId},
            success: (resp) => {
                const json = parseReportJson(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    showReportDrillError(json.MESSAGE || json.MASSAGE || "Unable to load invoice details.");
                    return;
                }
                renderSaleDrillDown(json, sourceRow || {});
            },
            error: () => showReportDrillError("Unable to load invoice details.")
        });
    };

    const renderSaleDrillDown = (json, sourceRow) => {
        const master = json.MASTER || {};
        const items = json.ITEMS || [];
        const feedback = json.FEEDBACK || {};
        $("#rms_report_drill_title").text("Invoice " + (master.VCH_NO || sourceRow.VCH_NO || ("#" + (master.ID || ""))));
        $("#rms_report_drill_subtitle").text([formatReportValue(master.LONGDATE || sourceRow.LONGDATE, "date"), master.BUYER_NAME || sourceRow.CUSTOMER || "", master.DELIVERY_MODE || sourceRow.DELIVERY_MODE || ""].filter(Boolean).join(" | "));
        $("#rms_report_drill_summary").html([
            drillCard("Bill", formatReportValue(master.GRAND_TOTAL || sourceRow.GRAND_TOTAL, "money")),
            drillCard("Receipt", formatReportValue(master.RECEIPT_TOTAL || sourceRow.RECEIPT_TOTAL, "money")),
            drillCard("Due", formatReportValue(master.OUTSTANDING_BALANCE || sourceRow.OUTSTANDING_BALANCE, "money")),
            drillCard("Items", formatReportValue(master.ITEM_COUNT || items.length, "number")),
            drillCard("Table", sourceRow.TABLE_NAME || master.TABLE_ID || "-"),
            drillCard("Customer", master.BUYER_NAME || sourceRow.CUSTOMER || "Walk-in")
        ].join(""));
        $("#rms_report_drill_content").html(`
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Item</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Tax</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>${items.length ? items.map(item => `
                        <tr>
                            <td>
                                <div class="fw-semibold">${escapeHtml(item.ITEM_NAME || "-")}</div>
                                ${item.DESCRIPTION ? `<div class="text-muted small">${escapeHtml(item.DESCRIPTION)}</div>` : ``}
                            </td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.QNTY_BILLED || item.QNTY, "number"))} ${escapeHtml(item.UNIT || "")}</td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.PRICE, "money"))}</td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.TOTAL_TAX_AMOUNT || item.TAX_AMOUNT, "money"))}</td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.TOTAL_AMOUNT, "money"))}</td>
                        </tr>`).join("") : emptyPlainRow(5, "No invoice items found.")}</tbody>
                </table>
            </div>
            ${feedback && feedback.RATING ? `<div class="alert alert-light border mb-0"><strong>Feedback:</strong> ${escapeHtml(feedback.RATING)} / 5 ${feedback.FEEDBACK_NOTE ? "- " + escapeHtml(feedback.FEEDBACK_NOTE) : ""}</div>` : ``}
        `);
        if (parseInt(master.ID || 0) > 0) {
            $("#rms_report_drill_print").removeClass("d-none").attr("href", "/print_action/rms_pos/" + encodeURIComponent(rmsCompanyUuid) + "/" + parseInt(master.ID));
        }
    };

    const loadKotDrillDown = (masterId, sourceRow, section) => {
        $.ajax({
            url: "/api/rms_order/get_order_items/" + parseInt(masterId || 0),
            type: "GET",
            headers: rmsHeaders,
            success: (resp) => {
                const json = parseReportJson(resp);
                renderKotDrillDown(json, sourceRow || {}, section || {}, masterId);
            },
            error: () => showReportDrillError("Unable to load KOT details.")
        });
    };

    const renderKotDrillDown = (json, sourceRow, section, masterId) => {
        const items = parseInt(json.SUCCESS || 0) > 0 && Array.isArray(json.RS) ? json.RS : [];
        $("#rms_report_drill_title").text("KOT " + (sourceRow.VCH_NO || sourceRow.KOT_NO || ("#" + masterId)));
        $("#rms_report_drill_subtitle").text([section.title || "KOT Details", sourceRow.TABLE_NAME || "", sourceRow.WAITER_NAME || "", sourceRow.STATUS || sourceRow.VCH_STATUS || ""].filter(Boolean).join(" | "));
        $("#rms_report_drill_summary").html([
            drillCard("KOT", sourceRow.VCH_NO || sourceRow.KOT_NO || ("#" + masterId)),
            drillCard("Table", sourceRow.TABLE_NAME || "-"),
            drillCard("Items", formatReportValue(sourceRow.ITEM_COUNT || items.length, "number")),
            drillCard("Amount", formatReportValue(sourceRow.GRAND_TOTAL || sourceRow.AMOUNT || sourceRow.CURRENT_BILLING_AMOUNT, "money")),
            drillCard("Waiter", sourceRow.WAITER_NAME || "-"),
            drillCard("Status", sourceRow.STATUS || sourceRow.VCH_STATUS || "-")
        ].join(""));
        $("#rms_report_drill_content").html(`
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Item</th>
                            <th>Station</th>
                            <th>Status</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>${items.length ? items.map(item => `
                        <tr>
                            <td>
                                <div class="fw-semibold">${escapeHtml(item.ITEM_NAME || "-")}</div>
                                ${item.DESCRIPTION ? `<div class="text-muted small">${escapeHtml(item.DESCRIPTION)}</div>` : ``}
                            </td>
                            <td>${escapeHtml(item.KITCHEN_STATION || "-")}</td>
                            <td>${escapeHtml(item.KITCHEN_STATUS || "-")}</td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.QNTY_BILLED || item.QNTY, "number"))} ${escapeHtml(item.UNIT || "")}</td>
                            <td class="text-end">${escapeHtml(formatReportValue(item.TOTAL_AMOUNT, "money"))}</td>
                        </tr>`).join("") : emptyPlainRow(5, "No active KOT items found.")}</tbody>
                </table>
            </div>
            ${sourceRow.CANCEL_REASON ? `<div class="alert alert-warning mb-0"><strong>Cancel Reason:</strong> ${escapeHtml(sourceRow.CANCEL_REASON)}</div>` : ``}
        `);
    };

    const loadReconciliationDrillDown = (masterId) => {
        $.ajax({
            url: "/api/rms_order/sale_inventory_account_reconciliation_detail",
            type: "GET",
            headers: rmsHeaders,
            data: {MASTER_ID: masterId},
            success: (resp) => {
                const json = parseReportJson(resp);
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    showReportDrillError(json.MESSAGE || json.MASSAGE || "Unable to load reconciliation details.");
                    return;
                }
                renderReconciliationDrillDown(json);
            },
            error: () => showReportDrillError("Unable to load reconciliation details.")
        });
    };

    const renderReconciliationDrillDown = (json) => {
        const master = json.MASTER || {};
        const summary = json.SUMMARY || {};
        $("#rms_report_drill_title").text("Reconciliation " + (master.VCH_NO || ("#" + (master.ID || ""))));
        $("#rms_report_drill_subtitle").text([formatReportValue(master.LONGDATE, "date"), master.BUYER_NAME || "", master.DELIVERY_MODE || ""].filter(Boolean).join(" | "));
        $("#rms_report_drill_summary").html([
            drillCard("Bill", formatReportValue(master.GRAND_TOTAL, "money")),
            drillCard("KOT Total", formatReportValue(summary.KOT_TOTAL, "money")),
            drillCard("Sale Items", formatReportValue(summary.SALE_ITEM_TOTAL, "money")),
            drillCard("Ledger Diff", formatReportValue(summary.LEDGER_DIFF, "money")),
            drillCard("Stock", formatReportValue(summary.STOCK_AMOUNT, "money")),
            drillCard("Receipt", formatReportValue(master.RECEIPT_TOTAL, "money"))
        ].join(""));
        $("#rms_report_drill_content").html(`
            ${detailTable("Linked KOT", ["KOT", "Status", "Items", "Amount"], (json.KOTS || []).map(row => [row.VCH_NO || ("#" + row.ID), row.VCH_STATUS || "-", formatReportValue(row.ITEM_COUNT, "number"), formatReportValue(row.GRAND_TOTAL, "money")]))}
            ${detailTable("Sale Items", ["Item", "Qty", "Tax", "Total"], (json.SALE_ITEMS || []).map(row => [row.ITEM_NAME || "-", formatReportValue(row.QNTY_BILLED, "number") + " " + (row.UNIT || ""), formatReportValue(row.TOTAL_TAX_AMOUNT, "money"), formatReportValue(row.TOTAL_AMOUNT, "money")]))}
            ${detailTable("Ledger Rows", ["Ledger", "Particulars", "Debit", "Credit"], (json.LEDGER_ROWS || []).map(row => [row.LEDGER_NAME || "-", row.PARTICULARS || "-", formatReportValue(row.DEBIT, "money"), formatReportValue(row.CREDIT, "money")]))}
            ${detailTable("Stock Movements", ["Finished", "Raw", "Qty", "Amount"], (json.STOCK_ROWS || []).map(row => [row.FINISHED_ITEM_NAME || "-", row.RAW_ITEM_NAME || "-", formatReportValue(row.QNTY, "number") + " " + (row.UNIT || ""), formatReportValue(row.AMOUNT, "money")]))}
        `);
        if (parseInt(master.ID || 0) > 0) {
            $("#rms_report_drill_print").removeClass("d-none").attr("href", "/print_action/rms_pos/" + encodeURIComponent(rmsCompanyUuid) + "/" + parseInt(master.ID));
        }
    };

    const showReportDrillError = (message) => {
        $("#rms_report_drill_title").text("Details unavailable");
        $("#rms_report_drill_subtitle").text("");
        $("#rms_report_drill_summary").html("");
        $("#rms_report_drill_content").html('<div class="alert alert-danger mb-0">' + escapeHtml(message || "Unable to load details.") + '</div>');
    };

    const drillCard = (label, value) => '<div class="col-xl-2 col-md-4 col-6"><div class="rms-report-drill-card"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value) + '</strong></div></div>';

    const detailTable = (title, headers, rows) => `
        <div class="mb-3">
            <h6 class="fw-bold mb-2">${escapeHtml(title)}</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="thead-light"><tr>${headers.map(header => `<th>${escapeHtml(header)}</th>`).join("")}</tr></thead>
                    <tbody>${rows.length ? rows.map(row => `<tr>${row.map(cell => `<td>${escapeHtml(cell)}</td>`).join("")}</tr>`).join("") : emptyPlainRow(headers.length, "No rows found.")}</tbody>
                </table>
            </div>
        </div>`;

    const emptyPlainRow = (colspan, message) => '<tr><td colspan="' + parseInt(colspan || 1) + '" class="rms-report-empty">' + escapeHtml(message || "No data found") + '</td></tr>';

    const parseReportJson = (resp) => {
        try {
            return typeof resp === "string" ? JSON.parse(resp) : (resp || {});
        } catch (e) {
            return {};
        }
    };

    const renderRmsCategoryChart = () => {
        const chartCanvas = document.getElementById("rms_report_chart");
        const emptyBox = $("#rms_report_chart_empty");
        const hintBox = $("#rms_report_chart_hint");
        if (!chartCanvas || typeof Chart === "undefined") {
            $("#rms_report_chart_card").hide();
            return;
        }
        $("#rms_report_chart_card").show();
        const section = (rmsCategoryReport.sections || [])[parseInt($("#rms_report_chart_section").val() || 0)];
        if (!section) {
            showEmptyReportChart("No report section selected");
            return;
        }
        const rows = getFilteredSectionRows(section);
        const metricColumn = getChartMetricColumn(section);
        if (!metricColumn || rows.length === 0) {
            showEmptyReportChart("No chart data available");
            return;
        }
        const labelColumn = getChartLabelColumn(section, metricColumn);
        const points = rows.map(row => ({
            label: String(formatReportValue(row[labelColumn.key], labelColumn.type || "text")),
            value: parseFloat(row[metricColumn.key] || 0)
        })).filter(point => !isNaN(point.value) && point.value !== 0)
            .sort((a, b) => Math.abs(b.value) - Math.abs(a.value))
            .slice(0, 10);
        if (points.length === 0) {
            showEmptyReportChart("No numeric values available");
            return;
        }
        const datasets = [{
            label: metricColumn.label || metricColumn.key || "Value",
            data: points.map(point => point.value),
            backgroundColor: "rgba(31, 18, 63, 0.82)",
            borderColor: "#1F123F",
            borderWidth: 1,
            borderRadius: 5
        }];
        if (isComparisonEnabled()) {
            const compareRows = getFilteredSectionRows(section, rmsReportCompareDataCache);
            const compareValues = chartCompareValuesByLabel(compareRows, labelColumn, metricColumn);
            datasets.push({
                label: "Previous period",
                data: points.map(point => compareValues[point.label] || 0),
                backgroundColor: "rgba(102, 112, 133, 0.45)",
                borderColor: "#667085",
                borderWidth: 1,
                borderRadius: 5
            });
        }
        emptyBox.hide();
        $(chartCanvas).show();
        hintBox.text("Top " + points.length + " by " + (metricColumn.label || metricColumn.key || "value"));
        if (rmsReportChart) {
            rmsReportChart.destroy();
        }
        rmsReportChart = new Chart(chartCanvas.getContext("2d"), {
            type: "bar",
            data: {
                labels: points.map(point => point.label),
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {display: isComparisonEnabled()},
                    tooltip: {
                        callbacks: {
                            label: (context) => (context.dataset.label || "Value") + ": " + formatReportValue(context.parsed.y, metricColumn.type || "number")
                        }
                    }
                },
                scales: {
                    x: {ticks: {autoSkip: false, maxRotation: 45, minRotation: 0}},
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => metricColumn.type === "money" ? Number(value).toLocaleString("en-IN") : value
                        }
                    }
                }
            }
        });
    };

    const showEmptyReportChart = (message) => {
        if (rmsReportChart) {
            rmsReportChart.destroy();
            rmsReportChart = null;
        }
        $("#rms_report_chart").hide();
        $("#rms_report_chart_empty").text(message || "No chart data available").css("display", "flex");
        $("#rms_report_chart_hint").text("Top values from the selected report section");
    };

    const getFilteredSectionRows = (section, cache) => {
        cache = cache || rmsReportDataCache;
        const payload = cache[section.endpoint] || {};
        let rows = Array.isArray(payload[section.rowsKey]) ? payload[section.rowsKey] : (Array.isArray(payload.RS) ? payload.RS : []);
        const search = ($("#rms_report_search").val() || "").toLowerCase().trim();
        if (search !== "") {
            rows = rows.filter(row => JSON.stringify(row).toLowerCase().indexOf(search) >= 0);
        }
        return rows;
    };

    const chartCompareValuesByLabel = (rows, labelColumn, metricColumn) => {
        const values = {};
        (rows || []).forEach(row => {
            const label = String(formatReportValue(row[labelColumn.key], labelColumn.type || "text"));
            const value = parseFloat(row[metricColumn.key] || 0);
            if (!isNaN(value)) {
                values[label] = (values[label] || 0) + value;
            }
        });
        return values;
    };

    const getChartMetricColumn = (section) => {
        return (section.columns || []).find(column => ["money", "number"].indexOf(column.type || "text") >= 0);
    };

    const getChartLabelColumn = (section, metricColumn) => {
        return (section.columns || []).find(column => column.key !== metricColumn.key && ["money", "number", "date"].indexOf(column.type || "text") < 0)
            || (section.columns || []).find(column => column.key !== metricColumn.key)
            || metricColumn;
    };

    const formatReportValue = (value, type) => {
        if (Array.isArray(value)) {
            return value.join(", ");
        }
        if (type === "money") {
            return Number(parseFloat(value || 0)).toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        if (type === "number") {
            return Number(parseFloat(value || 0)).toLocaleString("en-IN", {minimumFractionDigits: 0, maximumFractionDigits: 2});
        }
        if (type === "date") {
            const timestamp = parseInt(value || 0);
            return timestamp > 0 ? new Date(timestamp * 1000).toLocaleString("en-IN") : "-";
        }
        return value === undefined || value === null || value === "" ? "-" : value;
    };
    const applyDatePreset = (preset) => {
        const today = new Date();
        const start = new Date(today.getFullYear(), today.getMonth(), today.getDate());
        const end = new Date(start);
        if (preset === "yesterday") {
            start.setDate(start.getDate() - 1);
            end.setDate(end.getDate() - 1);
        } else if (preset === "week") {
            const day = start.getDay() || 7;
            start.setDate(start.getDate() - day + 1);
        } else if (preset === "month") {
            start.setDate(1);
        } else if (preset === "last_month") {
            start.setMonth(start.getMonth() - 1, 1);
            end.setDate(0);
        }
        $("#rms_report_from").val(formatDateInput(start));
        $("#rms_report_to").val(formatDateInput(end));
        $("[data-date-preset]").removeClass("active").attr("aria-pressed", "false");
        $('[data-date-preset="' + preset + '"]').addClass("active").attr("aria-pressed", "true");
        loadRmsCategoryReport();
    };
    const exportCategoryReport = (type) => {
        type = String(type || "csv").toLowerCase();
        if (type === "print" || type === "pdf") {
            window.print();
            return;
        }
        const csv = buildCategoryReportCsv();
        const extension = type === "excel" ? "xls" : "csv";
        const mime = type === "excel" ? "application/vnd.ms-excel" : "text/csv";
        downloadTextFile(reportFileName(extension), csv, mime);
    };
    const buildCategoryReportCsv = () => {
        const lines = [];
        lines.push([<?= json_encode($title) ?>]);
        lines.push(["From", $("#rms_report_from").val(), "To", $("#rms_report_to").val()]);
        if (isComparisonEnabled()) {
            const range = previousReportRange();
            lines.push(["Compared With", range.from, "To", range.to]);
            lines.push([]);
            lines.push(["Summary", "Current", "Previous", "Change"]);
            (rmsCategoryReport.cards || []).forEach(card => {
                const type = card.type || "number";
                const current = findSummaryValue(rmsReportDataCache, card.key);
                const previous = findSummaryValue(rmsReportCompareDataCache, card.key);
                const delta = parseFloat(current || 0) - parseFloat(previous || 0);
                lines.push([card.label || card.key || "", formatReportValue(current, type), formatReportValue(previous, type), formatReportValue(delta, type)]);
            });
        }
        lines.push([]);
        (rmsCategoryReport.sections || []).forEach((section, index) => {
            const payload = rmsReportDataCache[section.endpoint] || {};
            let rows = Array.isArray(payload[section.rowsKey]) ? payload[section.rowsKey] : (Array.isArray(payload.RS) ? payload.RS : []);
            const search = ($("#rms_report_search").val() || "").toLowerCase().trim();
            if (search !== "") {
                rows = rows.filter(row => JSON.stringify(row).toLowerCase().indexOf(search) >= 0);
            }
            lines.push([section.title || "Report"]);
            lines.push((section.columns || []).map(column => column.label || column.key || ""));
            rows.forEach(row => {
                lines.push((section.columns || []).map(column => formatReportValue(row[column.key], column.type || "text")));
            });
            lines.push([]);
        });
        return lines.map(row => row.map(csvCell).join(",")).join("\r\n");
    };
    const csvCell = (value) => {
        value = String(value === undefined || value === null ? "" : value);
        return '"' + value.replace(/"/g, '""') + '"';
    };
    const reportFileName = (extension) => {
        const title = <?= json_encode($title) ?>.toLowerCase().replace(/[^a-z0-9]+/g, "_").replace(/^_+|_+$/g, "");
        return title + "_" + ($("#rms_report_from").val() || "from") + "_to_" + ($("#rms_report_to").val() || "to") + "." + extension;
    };
    const downloadTextFile = (name, content, mime) => {
        const blob = new Blob([content], {type: mime + ";charset=utf-8;"});
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    };
    const formatDateInput = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const day = String(date.getDate()).padStart(2, "0");
        return year + "-" + month + "-" + day;
    };
    const parseDateInputValue = (value) => {
        value = String(value || "");
        const parts = value.split("-");
        if (parts.length !== 3) {
            return null;
        }
        const date = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        return isNaN(date.getTime()) ? null : date;
    };
    const escapeHtml = (value) => $("<div>").text(value || "").html();
</script>
