<?php
$ledger = $data["ledger"];
$ledger_id = isset($ledger["ID"]) ? (int) $ledger["ID"] : 0;
$ledger_name = isset($ledger["LEDGER_NAME"]) ? $ledger["LEDGER_NAME"] : "";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo ReportConfig::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

function ledger_statement_json($value) {
    $flags = JSON_HEX_TAG;
    if (defined("JSON_INVALID_UTF8_SUBSTITUTE")) {
        $flags |= constant("JSON_INVALID_UTF8_SUBSTITUTE");
    }
    $json = json_encode($value, $flags);
    return $json === false ? '""' : $json;
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Ledger Statement</h4>
                    <h6><?= htmlspecialchars($ledger_name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a href="#" id="export-ledger-pdf" data-bs-toggle="tooltip" data-bs-placement="top" title="Export PDF"><img src="/assets/img/icons/pdf.svg" alt="Export PDF"></a>
                </li>
                <li class="me-2">
                    <a href="#" id="export-ledger-excel" data-bs-toggle="tooltip" data-bs-placement="top" title="Export Excel"><img src="/assets/img/icons/excel.svg" alt="Export Excel"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <div class="row" style="padding-left: 24px; padding-right: 24px;">
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card border border-success sale-widget flex-fill">
                    <div class="card-body d-flex align-items-center">
                        <span class="sale-icon bg-success text-white">
                            <i class="ti ti-notebook fs-24"></i> 
                        </span>
                        <div class="ms-2">
                            <p class="fw-medium mb-1">Total Ledger</p>
                            <div>
                                <h3 id="total_ledger">0</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card border border-info sale-widget flex-fill">
                    <div class="card-body d-flex align-items-center">
                        <span class="sale-icon bg-info text-white">
                            <i class="ti ti-arrow-down-right fs-24"></i> 
                        </span>
                        <div class="ms-2">
                            <p class="fw-medium mb-1">Total Debit</p>
                            <div>
                                <h3 id="total_debit"><?= Session::getCurrencySymble() ?> 0.00</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card border border-orange sale-widget flex-fill">
                    <div class="card-body d-flex align-items-center">
                        <span class="sale-icon bg-orange text-white">
                            <i class="ti ti-arrow-up-right fs-24"></i> 
                        </span>
                        <div class="ms-2">
                            <p class="fw-medium mb-1">Total Credit</p>
                            <div>
                                <h3 id="total_credit"><?= Session::getCurrencySymble() ?> 0.00</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-12 d-flex">
                <div class="card border border-danger sale-widget flex-fill">
                    <div class="card-body d-flex align-items-center">
                        <span class="sale-icon bg-danger text-white">
                            <i class="ti ti-scale fs-24"></i>
                        </span>
                        <div class="ms-2">
                            <p class="fw-medium mb-1">Total Balance</p>
                            <div>
                                <h3 id="total_balance"><?= Session::getCurrencySymble() ?> 0.00</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="mb-3">
                            <div class="search-set">
                                <div class="search-input">
                                    <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="mb-3">
                            <div class="input-icon-start position-relative">
                                <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="mm/dd/yyyy - mm/dd/yyyy">
                                <span class="input-icon-left">
                                    <i class="ti ti-calendar"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="mb-3 d-flex align-items-start gap-2">
                            <button class="btn btn-primary w-100" id="generate_report">Generate Report</button>
                        
                        <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="me-3 layout-box"><i data-feather="layout" class="feather-search"></i></a>

                                <form id="table_cloumns">
                                    <div class="layout-drop-item card">
                                        <div class="drop-item-head">
                                            <h5>Want to manage report?</h5>
                                            <p>Please drag and drop your column to reorder your table and enable see option as you want.</p>
                                        </div>
                                        <ul>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Serial No</span>
                                                    <input type="checkbox" id="option0" name="0" data-column="0" class="check" <?= checked(0, $report_config) ?>>
                                                    <label for="option0" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Image</span>
                                                    <input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                                    <label for="option1" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Name</span>
                                                    <input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                                    <label for="option2" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Alias</span>
                                                    <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                                    <label for="option3" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Group</span>
                                                    <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                                    <label for="option4" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Debit</span>
                                                    <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                                    <label for="option5" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Credit</span>
                                                    <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                                    <label for="option6" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>CrDr</span>
                                                    <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                                    <label for="option7" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Balance</span>
                                                    <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                                    <label for="option8" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Actions</span>
                                                    <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                                    <label for="option9" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
                                            </li>
                                        </ul>
                                    </div>
                                </form>
                            </div>
                        
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="ledger-statement-table" class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 25px">Sl No</th>
                                <th style="width: 25px">Date</th>
                                <th>Particulars</th>
                                <th style="width: 25px">Vch Type</th>
                                <th class="text-end" style="width: 25px">Debit</th>
                                <th class="text-end" style="width: 25px">Credit</th>
                                <th class="text-end" style="width: 25px">Balance</th>
                                <th style="width: 25px">Cr/Dr</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    const ledgerId = <?= $ledger_id ?>;
    const ledgerName = <?= ledger_statement_json($ledger_name) ?>;
    const companyName = <?= ledger_statement_json(Session::getCompanyName()) ?>;
    const amountColumns = [4, 5, 6];
    const $statementTable = $("#ledger-statement-table");
    const statementHeaders = $statementTable.find("thead th").map(function () {
        return $(this).text();
    }).get();
    let statement = null;
    let statementRequest = null;

    $(document).ready(() => {
        loadDataByDate();

        $("#generate_report").on("click", loadDataByDate);
        $("#export-ledger-pdf").on("click", (event) => {
            event.preventDefault();
            exportStatementPdf();
        });
        $("#export-ledger-excel").on("click", (event) => {
            event.preventDefault();
            exportStatementExcel();
        });
    });

    const loadDataByDate = () => {
        statementRequest?.abort();
        statement = null;

        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange) {
            toastr.warning("Please enter a date range!", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        const array = splitting_the_date_range(dateRange);
        if (!array) {
            toastr.warning("Invalid date range. Please enter a valid date range in the format MM/DD/YYYY - MM/DD/YYYY.", "Form validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        statementRequest = $.ajax({
            url: "/api/ledger/ledger_statement",
            type: "POST",
            dataType: "json",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                LEDGER_ID: ledgerId
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (response) => {
                if (Number(response?.SUCCESS) < 0 || !Array.isArray(response?.RS)) {
                    toastr.error("Unable to load the ledger statement.");
                    return;
                }

                statement = buildStatement(response.RS, dateRange);
                updateDataTable(statement);
            },
            error: (_, status) => {
                if (status !== "abort") {
                    toastr.error("Unable to load the ledger statement.");
                }
            },
            complete: () => {
                statementRequest = null;
            }
        });
    };

    function buildStatement(entries, dateRange) {
        let totalDebit = 0;
        let totalCredit = 0;
        const rows = entries.map((entry, index) => {
            const debit = Number(entry.DEBIT || 0);
            const credit = Number(entry.CREDIT || 0);
            totalDebit += debit;
            totalCredit += credit;

            return [
                index + 1,
                formatTimestampToDate(entry.LONGDATE * 1000),
                entry.PARTICULARS ?? "",
                entry.VCH_TYPE ?? "",
                debit,
                credit,
                Math.abs(Number(entry.BALANCE || 0)),
                entry.CRDR ?? ""
            ];
        });
        const closingRow = rows[rows.length - 1];
        const totals = ["", "", "Total / Closing Balance", "",
            Number(totalDebit.toFixed(2)), Number(totalCredit.toFixed(2)),
            Number((closingRow?.[6] ?? 0).toFixed(2)), closingRow?.[7] ?? "Dr"];

        return {dateRange, rows, totals};
    }

    function formatStatementRow(row) {
        return row.map((value, index) => amountColumns.includes(index) ? value.toFixed(2) : value);
    }

    function updateDataTable(report) {
        const table = $statementTable.DataTable();
        table.clear().rows.add(report.rows.map(formatStatementRow)).draw();
        table.column(0).nodes().to$().addClass("text-center");
        table.columns(amountColumns).nodes().flatten().to$().addClass("text-end");
        feather.replace();

        const [, , , , debit, credit, closing, crDr] = formatStatementRow(report.totals);
        const currency = <?= ledger_statement_json(Session::getCurrencySymble()) ?>;
        $("#total_ledger").text(report.rows.length);
        $("#total_debit").text(`${currency} ${debit}`);
        $("#total_credit").text(`${currency} ${credit}`);
        $("#total_balance").text(`${currency} ${closing} ${crDr}`);
    }

    function getStatementForExport() {
        if (statementRequest) {
            toastr.warning("Wait for the report to finish loading before exporting.");
            return null;
        }
        if (!statement || statement.dateRange !== $("#DURATION_DATE").val()) {
            toastr.warning("Generate the report for the selected date range before exporting.");
            return null;
        }
        if (!statement.rows.length) {
            toastr.warning("There are no ledger entries to export.");
            return null;
        }
        return statement;
    }

    function statementFilename(report) {
        const [from, to] = report.dateRange.split(" - ").map((date) => date.replace(/\//g, "-"));
        return `Ledger_Statement_${from}_to_${to}`;
    }

    function exportStatementPdf() {
        const report = getStatementForExport();
        if (!report) {
            return;
        }
        const Pdf = window.jspdf?.jsPDF;
        if (!Pdf || typeof Pdf.API.autoTable !== "function") {
            toastr.error("PDF export is unavailable. Reload the page and try again.");
            return;
        }

        const doc = new Pdf("landscape", "mm", "a4");
        doc.setFontSize(16);
        doc.text("Ledger Statement", 14, 15);
        doc.setFontSize(10);
        const details = doc.splitTextToSize(
            `${companyName}\nLedger: ${ledgerName}\nPeriod: ${report.dateRange}`,
            doc.internal.pageSize.getWidth() - 28
        );
        doc.text(details, 14, 22);
        doc.autoTable({
            startY: 22 + details.length * 5,
            head: [statementHeaders],
            body: report.rows.map(formatStatementRow),
            foot: [formatStatementRow(report.totals)],
            showFoot: "lastPage",
            styles: {fontSize: 8},
            columnStyles: {0: {halign: "center"}},
            didParseCell: ({column, cell}) => {
                if (amountColumns.includes(column.index)) {
                    cell.styles.halign = "right";
                }
            }
        });
        doc.save(`${statementFilename(report)}.pdf`);
    }

    function exportStatementExcel() {
        const report = getStatementForExport();
        if (!report) {
            return;
        }
        const xlsx = window.XLSX;
        if (!xlsx) {
            toastr.error("Excel export is unavailable. Reload the page and try again.");
            return;
        }

        const heading = [["Ledger Statement"], ["Company", companyName], ["Ledger", ledgerName],
            ["Period", report.dateRange], [], statementHeaders];
        const sheet = xlsx.utils.aoa_to_sheet([...heading, ...report.rows, report.totals]);
        sheet["!cols"] = [8, 14, 52, 22, 16, 16, 16, 8].map((wch) => ({wch}));
        amountColumns.forEach((column) => {
            for (let row = heading.length; row <= heading.length + report.rows.length; row++) {
                const address = xlsx.utils.encode_cell({r: row, c: column});
                sheet[address].z = "0.00";
            }
        });

        const workbook = xlsx.utils.book_new();
        xlsx.utils.book_append_sheet(workbook, sheet, "Ledger Statement");
        xlsx.writeFile(workbook, `${statementFilename(report)}.xlsx`);
    }
</script>
