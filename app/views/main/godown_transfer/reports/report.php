<?php
$reportType = $data["REPORT_TYPE"];
$reportTitle = $data["REPORT_TITLE"];
$godowns = isset($data["GODOWNS"]) ? $data["GODOWNS"] : [];
$permissions = isset($data["PERMISSIONS"]) ? $data["PERMISSIONS"] : [];
$canCreate = !empty($permissions["CAN_CREATE"]);
$canUpdate = !empty($permissions["CAN_UPDATE"]);
$canDelete = !empty($permissions["CAN_DELETE"]);
$canPrint = !empty($permissions["CAN_PRINT"]);
require view_path . "/global/head.php";
?>
<style>
    @media print {
        .no-print,
        .page-btn,
        .report-action-cell,
        .report-action-head {
            display: none !important;
        }
        .page-wrapper,
        .content,
        .card {
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
        }
        #REPORT_TABLE {
            width: 100%;
            border-collapse: collapse;
        }
        #REPORT_TABLE th,
        #REPORT_TABLE td {
            border: 1px solid #333;
            padding: 6px;
        }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold"><?= $reportTitle ?></h4>
                    <h6>Godown transfer report</h6>
                </div>
            </div>
            <div class="page-btn">
                <a href="/godown_transfer/datewise" class="btn btn-light"><i class="ti ti-list me-1"></i>Transfer List</a>
                <?php if ($canCreate) { ?>
                    <a href="/godown_transfer" class="btn btn-primary"><i class="ti ti-circle-plus me-1"></i>New Transfer</a>
                <?php } ?>
            </div>
        </div>

        <div class="card no-print" style="margin-bottom: 10px; border-radius: 0px;">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="text" class="datetimepicker form-control" id="START_DATE" value="<?= date('d-m-Y') ?>">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">End Date</label>
                            <input type="text" class="datetimepicker form-control" id="END_DATE" value="<?= date('d-m-Y') ?>">
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">From Godown</label>
                            <select class="form-control" id="FROM_GODOWN_ID">
                                <option value="">All</option>
                                <?php foreach ($godowns as $godown) { ?>
                                    <option value="<?= $godown["ID"] ?>"><?= $godown["GODOWN_NAME"] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">To Godown</label>
                            <select class="form-control" id="TO_GODOWN_ID">
                                <option value="">All</option>
                                <?php foreach ($godowns as $godown) { ?>
                                    <option value="<?= $godown["ID"] ?>"><?= $godown["GODOWN_NAME"] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <label class="form-label">Item</label>
                            <input type="hidden" id="ITEM_ID" value="">
                            <input type="text" class="form-control" id="ITEM_SEARCH" placeholder="All items">
                            <div class="list-group mt-1" id="ITEM_RESULTS" style="position:absolute; z-index: 20; width: 18%;"></div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-sm-6 col-12">
                        <div class="mb-3">
                            <button type="button" class="btn btn-primary w-100" id="LOAD_REPORT">
                                <i class="ti ti-search me-1"></i>Load Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex justify-content-between align-items-center no-print">
                <h5 class="mb-0"><?= $reportTitle ?></h5>
                <div>
                    <button type="button" class="btn btn-success btn-sm me-1" id="EXPORT_EXCEL">
                        <i class="ti ti-file-spreadsheet me-1"></i>Excel
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" id="EXPORT_PDF">
                        <i class="ti ti-file-type-pdf me-1"></i>PDF
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table" id="REPORT_TABLE">
                        <thead class="thead-light"></thead>
                        <tbody></tbody>
                        <tfoot></tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const reportType = "<?= $reportType ?>";
    const reportTitle = "<?= addslashes($reportTitle) ?>";
    let itemSearchTimer = null;
    let itemResults = [];
    let currentRows = [];
    const canUpdateTransfer = <?= $canUpdate ? "true" : "false" ?>;
    const canDeleteTransfer = <?= $canDelete ? "true" : "false" ?>;
    const canPrintTransfer = <?= $canPrint ? "true" : "false" ?>;
    const authHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    const qty = (value) => Number(value || 0).toFixed(3).replace(/\.?0+$/, '');

    const reportColumns = {
        from_godown: [
            {key: "TRANSFER_DATE", label: "Date", align: "start", dateFromLong: true},
            {key: "VCH_NO", label: "Voucher No", align: "start"},
            {key: "GODOWN_NAME", label: "From Godown", align: "start"},
            {key: "TO_GODOWN_NAME", label: "To Godown", align: "start"},
            {key: "VCH_STATUS", label: "Status", align: "start", status: true},
            {key: "TOTAL_QNTY", label: "Total Qty", align: "end", qty: true}
        ],
        to_godown: [
            {key: "TRANSFER_DATE", label: "Date", align: "start", dateFromLong: true},
            {key: "VCH_NO", label: "Voucher No", align: "start"},
            {key: "FROM_GODOWN_NAME", label: "From Godown", align: "start"},
            {key: "GODOWN_NAME", label: "To Godown", align: "start"},
            {key: "VCH_STATUS", label: "Status", align: "start", status: true},
            {key: "TOTAL_QNTY", label: "Total Qty", align: "end", qty: true}
        ],
        item: [
            {key: "TRANSFER_DATE", label: "Date", align: "start", dateFromLong: true},
            {key: "VCH_NO", label: "Voucher No", align: "start"},
            {key: "ITEM_NAME", label: "Item", align: "start"},
            {key: "ITEM_CODE", label: "Code", align: "start"},
            {key: "FROM_GODOWN_NAME", label: "From", align: "start"},
            {key: "TO_GODOWN_NAME", label: "To", align: "start"},
            {key: "VCH_STATUS", label: "Status", align: "start", status: true},
            {key: "TOTAL_QNTY", label: "Total Qty", align: "end", qty: true}
        ],
        date_summary: [
            {key: "TRANSFER_DATE", label: "Date", align: "start"},
            {key: "VCH_NO", label: "Voucher No", align: "start"},
            {key: "FROM_GODOWN_NAME", label: "From Godown", align: "start"},
            {key: "TO_GODOWN_NAME", label: "To Godown", align: "start"},
            {key: "VCH_STATUS", label: "Status", align: "start", status: true},
            {key: "TOTAL_QNTY", label: "Total Qty", align: "end", qty: true}
        ]
    };

    const formatDate = (seconds) => {
        const date = new Date(Number(seconds) * 1000);
        return `${String(date.getDate()).padStart(2, '0')}-${String(date.getMonth() + 1).padStart(2, '0')}-${date.getFullYear()}`;
    };

    const renderCell = (row, col) => {
        if (col.qty) {
            return qty(row[col.key]);
        }
        if (col.dateFromLong) {
            return formatDate(row.LONGDATE);
        }
        if (col.status) {
            const isActive = Number(row.IS_ACTIVE) === 1;
            const status = row[col.key] || (isActive ? "Active" : "Cancelled");
            return `<span class="badge ${isActive ? 'bg-success' : 'bg-danger'}">${status}</span>`;
        }
        return row[col.key] || '';
    };

    const renderActions = (row) => {
        const isActive = Number(row.IS_ACTIVE) === 1;
        return `<a href="/godown_transfer/view/${row.ID}" class="btn btn-sm btn-outline-secondary me-1"><i class="ti ti-eye"></i></a>
            ${isActive && canPrintTransfer ? `<a href="/print_action/godown_transfer/<?= Session::getCompanyUUID() ?>/${row.UUID}" target="_blank" class="btn btn-sm btn-outline-dark me-1"><i class="ti ti-printer"></i></a>` : ''}
            ${isActive && canUpdateTransfer ? `<a href="/godown_transfer/edit/${row.ID}" class="btn btn-sm btn-outline-primary me-1"><i class="ti ti-edit"></i></a>` : ''}
            ${isActive && canDeleteTransfer ? `<button type="button" class="btn btn-sm btn-outline-danger cancel-transfer" data-id="${row.ID}"><i class="ti ti-ban"></i></button>` : ''}`;
    };

    const renderReport = (rows) => {
        currentRows = rows || [];
        const columns = reportColumns[reportType] || [];
        const header = `<tr><th>#</th>${columns.map(col => `<th class="text-${col.align}">${col.label}</th>`).join("")}<th class="text-center report-action-head">Action</th></tr>`;
        let totalQty = 0;
        const body = rows.map((row, index) => {
            totalQty += Number(row.TOTAL_QNTY || 0);
            return `<tr>
                <td>${index + 1}</td>
                ${columns.map(col => `<td class="text-${col.align}">${renderCell(row, col)}</td>`).join("")}
                <td class="text-center report-action-cell">${renderActions(row)}</td>
            </tr>`;
        }).join("");

        $("#REPORT_TABLE thead").html(header);
        $("#REPORT_TABLE tbody").html(body || `<tr><td colspan="${columns.length + 2}" class="text-center text-muted">No report data found</td></tr>`);
        $("#REPORT_TABLE tfoot").html(`<tr>
            <th colspan="${columns.length}" class="text-end">Total</th>
            <th class="text-end">${qty(totalQty)}</th>
            <th class="report-action-cell"></th>
        </tr>`);
    };

    const stripHtml = (value) => $("<div>").html(value).text();
    const exportFileName = () => `${reportTitle.replace(/[^a-z0-9]+/gi, '_').replace(/^_+|_+$/g, '')}_${$("#START_DATE").val()}_to_${$("#END_DATE").val()}`;

    const exportExcel = () => {
        const columns = reportColumns[reportType] || [];
        if (!currentRows.length) {
            toastr.warning("No report data to export");
            return;
        }
        let totalQty = 0;
        let table = `<table><thead><tr><th>#</th>${columns.map(col => `<th>${col.label}</th>`).join("")}</tr></thead><tbody>`;
        currentRows.forEach((row, index) => {
            totalQty += Number(row.TOTAL_QNTY || 0);
            table += `<tr><td>${index + 1}</td>${columns.map(col => `<td>${stripHtml(renderCell(row, col))}</td>`).join("")}</tr>`;
        });
        table += `</tbody><tfoot><tr><th colspan="${columns.length}">Total</th><th>${qty(totalQty)}</th></tr></tfoot></table>`;

        const html = `<html><head><meta charset="UTF-8"></head><body><h3>${reportTitle}</h3>${table}</body></html>`;
        const blob = new Blob([html], {type: "application/vnd.ms-excel;charset=utf-8"});
        const link = document.createElement("a");
        link.href = URL.createObjectURL(blob);
        link.download = exportFileName() + ".xls";
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(link.href);
    };

    const exportPdf = () => {
        if (!currentRows.length) {
            toastr.warning("No report data to export");
            return;
        }
        window.print();
    };

    const loadReport = () => {
        $("#LOAD_REPORT").prop("disabled", true);
        $.ajax({
            url: "/api/godown_transfer_save/report/" + reportType,
            type: "POST",
            data: {
                START_DATE: $("#START_DATE").val(),
                END_DATE: $("#END_DATE").val(),
                FROM_GODOWN_ID: $("#FROM_GODOWN_ID").val(),
                TO_GODOWN_ID: $("#TO_GODOWN_ID").val(),
                ITEM_ID: $("#ITEM_ID").val()
            },
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                if (Number(json.SUCCESS) >= 0) {
                    renderReport(json.RS || []);
                } else {
                    toastr.error(json.MASSAGE || "Report failed");
                }
            },
            error: function () {
                toastr.error("Report failed");
            },
            complete: function () {
                $("#LOAD_REPORT").prop("disabled", false);
            }
        });
    };

    const searchItems = () => {
        const term = $("#ITEM_SEARCH").val();
        if (!term || term.length < 2) {
            itemResults = [];
            $("#ITEM_RESULTS").empty();
            $("#ITEM_ID").val("");
            return;
        }
        $.ajax({
            url: "/api/godown_transfer_save/search_transfer_items",
            type: "POST",
            data: {TERM: term},
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                itemResults = json.RS || [];
                const html = itemResults.map((item, index) => {
                    return `<button type="button" class="list-group-item list-group-item-action item-result" data-index="${index}">${item.ITEM_NAME} (${item.ITEM_CODE || 'No Code'})</button>`;
                }).join("");
                $("#ITEM_RESULTS").html(html || `<div class="list-group-item text-muted">No item found</div>`);
            }
        });
    };

    $("#ITEM_SEARCH").on("keyup", function () {
        $("#ITEM_ID").val("");
        clearTimeout(itemSearchTimer);
        itemSearchTimer = setTimeout(searchItems, 300);
    });

    $(document).on("click", ".item-result", function () {
        const item = itemResults[Number($(this).data("index"))];
        $("#ITEM_ID").val(item.ITEM_ID);
        $("#ITEM_SEARCH").val(item.ITEM_NAME);
        $("#ITEM_RESULTS").empty();
    });

    $("#FROM_GODOWN_ID, #TO_GODOWN_ID").on("change", loadReport);
    $("#EXPORT_EXCEL").on("click", exportExcel);
    $("#EXPORT_PDF").on("click", exportPdf);

    $(document).on("click", ".cancel-transfer", function () {
        const id = $(this).data("id");
        if (!confirm("Cancel this transfer and reverse its stock movement?")) {
            return;
        }
        $.ajax({
            url: "/api/godown_transfer_save/cancel/" + id,
            type: "POST",
            headers: authHeaders,
            success: function (resp) {
                const json = JSON.parse(resp);
                if (Number(json.SUCCESS) > 0) {
                    toastr.success("Godown transfer cancelled");
                    loadReport();
                } else {
                    toastr.error(json.MASSAGE || "Cancel failed");
                }
            },
            error: function () {
                toastr.error("Cancel failed");
            }
        });
    });

    $("#LOAD_REPORT").on("click", loadReport);
    loadReport();
</script>
