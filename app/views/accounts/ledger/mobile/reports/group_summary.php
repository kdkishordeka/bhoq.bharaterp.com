<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>

<style>
    /* Base Mobile-First Styles */
    * { box-sizing: border-box; }
    body { -webkit-font-smoothing: antialiased; background: #f5f7fa; }

    /* Summary Section */
    .summary-card-wrapper { background: #fff; padding: 15px; border-bottom: 1px solid #e9ecef; }
    .page-title h4 { font-size: 18px; font-weight: 700; margin: 0; color: #1a1a1a; }

    /* Tab Navigation */
    .tab-nav { display: flex; background: #eee; border-radius: 8px; padding: 4px; margin: 15px 0; }
    .tab-btn { flex: 1; text-align: center; padding: 10px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; transition: 0.3s; }
    .tab-btn.active { background: #2D0160; color: #fff; }
    .badge-count { font-size: 10px; background: rgba(0,0,0,0.1); padding: 2px 6px; border-radius: 10px; margin-left: 5px; }
    .tab-btn.active .badge-count { background: rgba(255,255,255,0.2); }

    /* Summary Grid */
    .summary-list { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .summary-item { 
        padding: 12px; text-align: center; background: #2D0160; border-radius: 8px; 
        display: flex; flex-direction: column; justify-content: center; align-items: center; 
    }
    .summary-item h3 { font-size: 16px; font-weight: 700; margin: 0 0 4px 0; color: #fff; }
    .summary-item p { font-size: 10px; margin: 0; color: rgba(255,255,255,0.8); text-transform: uppercase; font-weight: 600; }

    /* Filters */
    .filter-section { background: #fff; padding: 15px; border-bottom: 1px solid #e9ecef; }
    .form-control { height: 40px; border-radius: 8px; font-size: 14px; margin-bottom: 10px; }

    /* List View */
    .mobile-list-item { 
        background: #fff; padding: 15px; border-top: 3px solid #2D0160; 
        margin-bottom: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    .list-item-header { display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f0f0f0; }
    .item-name { font-size: 14px; font-weight: 700; color: #1a1a1a; flex: 1; margin-left: 10px; text-align: left; }
    .serial-number { font-size: 11px; color: #6c757d; background: #f8f9fa; padding: 2px 8px; border-radius: 4px; }

    .list-item-details { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 9px; color: #888; font-weight: 700; text-transform: uppercase; margin-bottom: 2px; }
    .detail-value { font-size: 12px; font-weight: 600; color: #333; }

    .empty-state { text-align: center; padding: 40px; color: #999; }

    @media (min-width: 768px) {
        .summary-list { grid-template-columns: repeat(4, 1fr); }
        .list-item-details { grid-template-columns: repeat(6, 1fr); }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">

        <div class="summary-card-wrapper">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <div class="page-title">
                    <h4>Group Ledger Summary</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" onclick="exportPDF()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                    </li>
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="exportExcel()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                    </li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box">
                            <i data-feather="layout" class="feather-search" style="color:#6c757d"></i>
                        </a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Manage Columns</h5>
                                    <p>Toggle column visibility.</p>
                                </div>
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = [
                                        "Ledger Name", "Opening", "Debit", "Credit", "Closing"
                                    ];
                                    foreach ($columns as $index => $label) {
                                        ?>
                                        <li class="sortable-item">
                                            <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                <span class="status-label">
                                                    <i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?>
                                                </span>
                                                <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" data-column="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                                <label for="option<?= $index ?>" class="checktoggle"></label>
                                            </div>
                                        </li>
                                    <?php } ?>
                                    <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button></li>
                                </ul>
                            </div>
                        </form>
                    </li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 style="display: flex; align-items: baseline; gap: 5px; color: #fff; margin: 0 0 6px 0; justify-content: center;">
                        <span style="font-size: 0.9em;">₹</span>
                        <span id="TOTAL_OPENING" class="counters" data-count="0">0</span>
                        <span id="TOTAL_OPENING_CRDR" style="font-size: 10px; opacity: 0.8; font-weight: 600;"></span>
                    </h3>
                    <p>Opening Balance</p>
                </li>
                <li class="summary-item">
                    <h3 style="display: flex; align-items: baseline; gap: 5px; color: #fff; margin: 0 0 6px 0; justify-content: center;">
                        <span style="font-size: 0.9em;">₹</span>
                        <span id="TOTAL_DEBIT" class="counters" data-count="0">0</span>
                    </h3>
                    <p>Total Debit</p>
                </li>
                <li class="summary-item">
                    <h3 style="display: flex; align-items: baseline; gap: 5px; color: #fff; margin: 0 0 6px 0; justify-content: center;">
                        <span style="font-size: 0.9em;">₹</span>
                        <span id="TOTAL_CREDIT" class="counters" data-count="0">0</span>
                    </h3>
                    <p>Total Credit</p>
                </li>
                <li class="summary-item">
                    <h3 style="display: flex; align-items: baseline; gap: 5px; color: #fff; margin: 0 0 6px 0; justify-content: center;">
                        <span style="font-size: 0.9em;">₹</span>
                        <span id="TOTAL_CLOSING" class="counters" data-count="0">0</span>
                        <span id="TOTAL_CLOSING_CRDR" style="font-size: 10px; opacity: 0.8; font-weight: 600;"></span>
                    </h3>
                    <p>Closing Balance</p>
                </li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-12 mb-2">
                        <input type="text" class="form-control" id="search" value="" placeholder="Search...">
                    </div>
                    <div class="col-12 mb-2">
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left"><i class="ti ti-calendar"></i></span>
                        </div>
                    </div>
                    <div class="col-12 mb-2">
                        <select class="form-control select" id="GROUP_ID">
                            <option value="">All Group</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-center">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="hideZeroBalance">
                            <label class="form-check-label small fw-bold text-muted" for="hideZeroBalance">Hide Zero Balances</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="mobile-list-view">
                <ul id="mobile-list-container"></ul>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    $(document).ready(() => {
        loadGroupList();

        // Auto-refresh on filter change
        $("#GROUP_ID").on("change", loadGroupSummary);
        $("#DURATION_DATE").on("change", loadGroupSummary);

        $("#hideZeroBalance").on("change", function () {
            if (lastApiResponse) {
                renderTable(lastApiResponse.RS, lastApiResponse.GROUP_NAME);
            }
        });

        $("#tableSearch").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $("#report_body tr").filter(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
            });
        });
    });

    const formatCurrency = (val) => {
        const amount = Math.abs(val).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        const suffix = val >= 0 ? ' Dr' : ' Cr';
        return '₹ ' + amount + (val !== 0 ? suffix : '');
    };

    const formatCurrencySimple = (val) => {
        return Math.abs(val).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }



    function loadGroupList() {
        $.ajax({
            url: "/api/ledger/group_list",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    const select = $("#GROUP_ID");
                    select.empty();
                    select.append('<option value="ALL">-- All Groups --</option>');
                    json.RS.forEach(group => {
                        select.append(`<option value="${group.ID}">${group.GROUP_NAME}</option>`);
                    });

                    // Re-initialize Select2 if it exists
                    if ($.fn.select2) {
                        select.select2({
                            placeholder: "-- Select Group --",
                            allowClear: false,
                            width: '100%'
                        });
                    }

                    // Auto-Select All and Trigger Report
                    select.val("ALL").trigger('change');
                    loadGroupSummary();
                }
            },
            error: () => {
                toastr.error("Failed to load group list from API");
            }
        });
    }

    let lastApiResponse = null;
    function loadGroupSummary() {
        let selectedVal = $("#GROUP_ID").val();
        let groupIds = [];

        if (selectedVal === "ALL") {
            // Collect all group IDs
            $("#GROUP_ID option").each(function () {
                let v = $(this).val();
                if (v && v !== "ALL") {
                    groupIds.push(v);
                }
            });
        } else if (selectedVal) {
            groupIds = [selectedVal];
        }

        const dateRange = $("#DURATION_DATE").val();

        if (!groupIds || groupIds.length === 0) {
            toastr.error("Please select at least one ledger group");
            return;
        }

        if (!dateRange) {
            toastr.error("Please select a date range");
            return;
        }

        const dateArray = splitting_the_date_range(dateRange);

        // UI Feedback - Table Loading
        $("#report_body").html('<tr><td colspan="5" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><br>Loading data...</td></tr>');

        $.ajax({
            url: "/api/ledger/get_group_summary",
            type: "POST",
            data: {
                GROUP_IDS: groupIds,
                START_DATE: dateArray[0],
                END_DATE: dateArray[1]
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);

                if (json.SUCCESS > 0) {
                    lastApiResponse = json;
                    updateListContainer(json.RS, json.GROUP_NAME);
                    updateSummary(json.SUMMARY);
                } else {
                    lastApiResponse = null;
                    $("#report_body").html('<tr><td colspan="5" class="text-center py-5">No transactions found for this group in the selected period.</td></tr>');
                    $("#table_footer").addClass('d-none');
                }
            },
            error: () => {
                $("#report_body").html('<tr><td colspan="5" class="text-center py-5 text-danger">Server error occurred. Please try again.</td></tr>');
                toastr.error("Server error occurred");
            }
        });
    }


    function updateListContainer(masterList, groupList) {
        const container = $("#mobile-list-container");
        const searchTerm = $("#search").val().toLowerCase();
        const hideZero = $("#hideZeroBalance").is(":checked");

        container.empty();

        const filteredList = masterList.filter(row => {
            const matchesSearch = row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm);
            let matchesZeroFilter = true;
            if (hideZero) {
                if (parseFloat(row.OPENING || 0) === 0 && parseFloat(row.DEBIT || 0) === 0 && parseFloat(row.CREDIT || 0) === 0) {
                    matchesZeroFilter = false;
                }
            }
            return matchesSearch && matchesZeroFilter;
        });

        if (filteredList.length === 0) {
            container.append('<div class="empty-state">No ledgers match your search criteria or filter settings.</div>');
            return;
        }

        filteredList.forEach((row, index) => {
            let html = `
            <div class="mobile-list-item">
                <div class="list-item-header">
                    <div class="serial-number">#${index + 1}</div>
                    <div class="item-name">${escapeHtml(row.LEDGER_NAME || '')}</div>
                </div>
                <div class="list-item-details">                
                    <div class="detail-row">
                        <span class="detail-label">Opening</span>
                        <span class="detail-value">${formatCurrency(row.OPENING)}</span>
                    </div>
                
                    <div class="detail-row">
                        <span class="detail-label text-success">Debit</span>
                        <span class="detail-value">₹ ${formatCurrencySimple(row.DEBIT)}</span>
                    </div>
                
                    <div class="detail-row">
                        <span class="detail-label text-warning">Credit</span>
                        <span class="detail-value">₹ ${formatCurrencySimple(row.CREDIT)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Closing</span>
                        <span class="detail-value fw-bold">${formatCurrency(row.CLOSING)}</span>
                    </div>
                </div>
            </div>`;
            container.append(html);
        });
    }

    function updateSummary(summary) {
        const opening = parseFloat(summary.TOTAL_OPENING || 0);
        const debit = parseFloat(summary.TOTAL_DEBIT || 0);
        const credit = parseFloat(summary.TOTAL_CREDIT || 0);
        const closing = parseFloat(summary.TOTAL_CLOSING || 0);

        const openingAbs = Math.abs(opening);
        const closingAbs = Math.abs(closing);

        const openingCrdr = opening >= 0 ? "Dr" : "Cr";
        const closingCrdr = closing >= 0 ? "Dr" : "Cr";

        $("#TOTAL_OPENING").attr('data-count', openingAbs.toFixed(2));
        $("#TOTAL_OPENING_CRDR").text(openingCrdr);

        $("#TOTAL_DEBIT").attr('data-count', debit.toFixed(2));
        $("#TOTAL_CREDIT").attr('data-count', credit.toFixed(2));

        $("#TOTAL_CLOSING").attr('data-count', closingAbs.toFixed(2));
        $("#TOTAL_CLOSING_CRDR").text(closingCrdr);

        if (typeof countersTimer === 'function') {
            countersTimer();
        }

        $("#foot_opening").text(formatCurrency(opening));
        $("#foot_debit").text(formatCurrencySimple(debit));
        $("#foot_credit").text(formatCurrencySimple(credit));
        $("#foot_closing").text(formatCurrency(closing));
    }

    function exportExcel() {
        if (!lastApiResponse || lastApiResponse.RS.length === 0) {
            toastr.error("No data available to export");
            return;
        }

        const wb = XLSX.utils.book_new();
        const wsData = [
            ["Group Ledger Summary Report"],
            ["Groups:", lastApiResponse.GROUP_NAME],
            ["Period:", $("#DURATION_DATE").val()],
            ["Export Date:", new Date().toLocaleString()],
            [""],
            ["Ledger Name", "Opening Balance", "Debit", "Credit", "Closing Balance"]
        ];

        const hideZero = $("#hideZeroBalance").is(":checked");
        lastApiResponse.RS.forEach(item => {
            const isZero = (parseFloat(item.OPENING) === 0 && parseFloat(item.DEBIT) === 0 && parseFloat(item.CREDIT) === 0);
            if (hideZero && isZero)
                return;

            wsData.push([
                item.LEDGER_NAME,
                parseFloat(item.OPENING),
                parseFloat(item.DEBIT),
                parseFloat(item.CREDIT),
                parseFloat(item.CLOSING)
            ]);
        });

        wsData.push([""]);
        wsData.push([
            "Grand Total",
            parseFloat(lastApiResponse.SUMMARY.TOTAL_OPENING),
            parseFloat(lastApiResponse.SUMMARY.TOTAL_DEBIT),
            parseFloat(lastApiResponse.SUMMARY.TOTAL_CREDIT),
            parseFloat(lastApiResponse.SUMMARY.TOTAL_CLOSING)
        ]);

        const ws = XLSX.utils.aoa_to_sheet(wsData);
        XLSX.utils.book_append_sheet(wb, ws, "Summary");

        // Truncate filename if too many groups
        let safeName = lastApiResponse.GROUP_NAME.replace(/[^a-z0-9]/gi, '_').substring(0, 50);
        XLSX.writeFile(wb, `Group_Summary_${safeName}.xlsx`);
    }

    function exportPDF() {
        if (!lastApiResponse || lastApiResponse.RS.length === 0) {
            toastr.error("No data available to export");
            return;
        }

        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('p', 'pt');
        const pageWidth = doc.internal.pageSize.width;

        doc.setFontSize(18);
        doc.setTextColor(40);
        doc.text("Group Ledger Summary Report", 40, 40);

        doc.setFontSize(10);
        doc.setTextColor(100);

        // Handle multi-line group names
        const groupText = `Groups: ${lastApiResponse.GROUP_NAME}`;
        const splitGroups = doc.splitTextToSize(groupText, pageWidth - 80);
        doc.text(splitGroups, 40, 60);

        const periodY = 60 + (splitGroups.length * 12);
        doc.text(`Period: ${$("#DURATION_DATE").val()}`, 40, periodY);
        doc.text(`Exported on: ${new Date().toLocaleString()}`, 40, periodY + 15);

        const tableData = [];
        const hideZero = $("#hideZeroBalance").is(":checked");

        lastApiResponse.RS.forEach(item => {
            const isZero = (parseFloat(item.OPENING) === 0 && parseFloat(item.DEBIT) === 0 && parseFloat(item.CREDIT) === 0);
            if (hideZero && isZero)
                return;

            tableData.push([
                item.LEDGER_NAME,
                formatCurrency(item.OPENING),
                formatCurrencySimple(item.DEBIT),
                formatCurrencySimple(item.CREDIT),
                formatCurrency(item.CLOSING)
            ]);
        });

        doc.autoTable({
            head: [['Ledger Name', 'Opening', 'Debit', 'Credit', 'Closing']],
            body: tableData,
            startY: periodY + 30,
            theme: 'striped',
            headStyles: {fillColor: [78, 115, 223]},
            foot: [[
                    'Grand Total',
                    formatCurrency(lastApiResponse.SUMMARY.TOTAL_OPENING),
                    formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_DEBIT),
                    formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_CREDIT),
                    formatCurrency(lastApiResponse.SUMMARY.TOTAL_CLOSING)
                ]],
            footStyles: {fillColor: [248, 249, 250], textColor: [0, 0, 0], fontStyle: 'bold'},
            styles: {fontSize: 9}
        });

        let safeName = lastApiResponse.GROUP_NAME.replace(/[^a-z0-9]/gi, '_').substring(0, 50);
        doc.save(`Group_Summary_${safeName}.pdf`);
    }
</script>
