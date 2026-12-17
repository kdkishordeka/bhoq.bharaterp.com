<?php
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
        <div class="content" style="padding: 0px; border-radius: 0px;">
            <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
                <div class="add-item d-flex">
                    <div class="page-title">
                        <h4 class="fw-bold">Group Ledger Summary</h4>
                        <h6 class="text-muted">Analyze balances by account group</h6>
                    </div>
                </div>


                <ul class="table-top-head">

                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" onclick="exportExcel()"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                    </li>
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="exportPDF()"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                    </li>
                    <li class="me-2">
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" onclick="window.print()"><img src="/assets/img/icons/printer.svg" alt="img"></a>
                    </li>
                </ul>
            </div>
        
        
        
                <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">


            <div class="col-xl-6 col-sm-6 col-6">
                <div class="card color-info bg-primary ">
                    <h3 class="total_opening">0</h3>
                    <p>Opening Balance</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary  text-end">
                    <h3 class="total_debit">0</h3>
                    <p>Total Debit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary  text-end">
                    <h3 class="total_credit">0</h3>
                    <p>Total Credit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary  text-end">
                    <h3 class="total_closing">0</h3>
                    <p>Closing Balance</p>
                </div>
            </div>
        </div>



        <!-- Report Table -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <div class="row">
                            
                            <div class="col-6">
                            <div class="input-icon-start position-relative">
                            <span class="input-icon-addon"><i class="ti ti-calendar"></i></span>
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="Select Period">
                        </div>
                        </div>
                        <div class="col-6">
                            <select class="form-control select" id="GROUP_ID">
                            <option value="ALL">-- All Groups --</option>
                        </select>
                        </div>
                        
                        </div>
                        
                        
                    </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="hideZeroBalance">
                            <label class="form-check-label small fw-bold text-muted" for="hideZeroBalance">Hide Zero Balances</label>
                        </div>
                        <div class="input-group input-group-sm w-auto">
                            <span class="input-group-text bg-light border-end-0"><i class="ti ti-search"></i></span>
                            <input type="text" class="form-control bg-light border-start-0" id="tableSearch" placeholder="Filter Ledgers...">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="summaryTable">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4">Ledger Name</th>
                                <th class="text-end">Opening</th>
                                <th class="text-end">Debit</th>
                                <th class="text-end">Credit</th>
                                <th class="text-end pe-4">Closing</th>
                            </tr>
                        </thead>
                        <tbody id="report_body">
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="ti ti-info-circle fs-32 mb-2"></i>
                                        <p>Select a group and date range to generate the report.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-light fw-bold border-top-0 d-none" id="table_footer">
                            <tr>
                                <td class="ps-4">Grand Total</td>
                                <td class="text-end" id="foot_opening">0.00</td>
                                <td class="text-end text-success" id="foot_debit">0.00</td>
                                <td class="text-end text-warning" id="foot_credit">0.00</td>
                                <td class="text-end pe-4" id="foot_closing">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<style>
    .group-ledger-link {
        transition: all 0.2s ease;
        font-size: 14px;
        display: inline-block;
    }
    .group-ledger-link:hover {
        color: #224abe !important;
        text-decoration: underline !important;
        transform: translateX(3px);
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .animate-up {
        animation: fadeInUp 0.4s ease forwards;
    }

    /* Staggered animation for table rows */
    #report_body tr {
        opacity: 0;
    }
</style>

<script>
    $(document).ready(() => {
        loadGroupList();
        
        // Auto-refresh on filter change
        $("#GROUP_ID").on("change", loadGroupSummary);
        $("#DURATION_DATE").on("change", loadGroupSummary);
        
        // Handle Date Range Picker Apply Event logic if specific event needed
        // Assuming global daterangepicker writes to input and triggers change or we can bind specifically
        $('.date-range').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('DD-MM-YYYY') + ' - ' + picker.endDate.format('DD-MM-YYYY'));
            loadGroupSummary();
        });

        $("#hideZeroBalance").on("change", function() {
            if (lastApiResponse) {
                renderTable(lastApiResponse.RS, lastApiResponse.GROUP_NAME);
            }
        });
        
        $("#tableSearch").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#report_body tr").filter(function() {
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
            $("#GROUP_ID option").each(function() {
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
                    renderTable(json.RS, json.GROUP_NAME);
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

    function renderTable(data, groupName) {
        $("#report_title").text("Ledger List");
        const tbody = $("#report_body");
        tbody.empty();
        
        const hideZero = $("#hideZeroBalance").is(":checked");
        let filteredCount = 0;
        
        data.forEach(item => {
            // Logic to determine if row is "Zero": No Opening AND No Movements (Dr/Cr)
            const isZero = (parseFloat(item.OPENING) === 0 && parseFloat(item.DEBIT) === 0 && parseFloat(item.CREDIT) === 0);
            
            if (hideZero && isZero) return;
            filteredCount++;

            const row = `
                <tr>
                    <td class="ps-4 py-3">
                        <div class="d-flex flex-column">
                            <a href="/ledger/ledger_statement/${item.UUID}" target="_blank" class="fw-bold text-primary text-decoration-none group-ledger-link">
                                ${item.LEDGER_NAME}
                            </a>
                            <span class="text-muted small">${item.CHILD_GROUP_NAME} ${item.LEDGER_ALIAS ? ' | ' + item.LEDGER_ALIAS : ''}</span>
                        </div>
                    </td>
                    <td class="text-end py-3">${formatCurrency(item.OPENING)}</td>
                    <td class="text-end py-3 text-success">₹ ${formatCurrencySimple(item.DEBIT)}</td>
                    <td class="text-end py-3 text-warning">₹ ${formatCurrencySimple(item.CREDIT)}</td>
                    <td class="text-end pe-4 py-3 fw-bold">${formatCurrency(item.CLOSING)}</td>
                </tr>
            `;
            tbody.append(row);
        });
        
        if (filteredCount === 0) {
            tbody.html('<tr><td colspan="5" class="text-center py-5 animate-up">All ledgers in this group currently have a zero balance.</td></tr>');
        } else {
            // Apply staggered animation to rows
            tbody.find('tr').each(function(index) {
                $(this).css('animation-delay', (index * 0.05) + 's').addClass('animate-up');
            });
        }
        
        $("#table_footer").removeClass('d-none').addClass('animate-up');
    }

    function updateSummary(summary) {
        // Updated to matching classes from new HTML structure
        $(".total_opening").text(formatCurrency(summary.TOTAL_OPENING));
        $(".total_debit").text('₹ ' + formatCurrencySimple(summary.TOTAL_DEBIT));
        $(".total_credit").text('₹ ' + formatCurrencySimple(summary.TOTAL_CREDIT));
        $(".total_closing").text(formatCurrency(summary.TOTAL_CLOSING));
        
        $("#foot_opening").text(formatCurrency(summary.TOTAL_OPENING));
        $("#foot_debit").text(formatCurrencySimple(summary.TOTAL_DEBIT));
        $("#foot_credit").text(formatCurrencySimple(summary.TOTAL_CREDIT));
        $("#foot_closing").text(formatCurrency(summary.TOTAL_CLOSING));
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
            if (hideZero && isZero) return;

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

        const { jsPDF } = window.jspdf;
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
            if (hideZero && isZero) return;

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
            headStyles: { fillColor: [78, 115, 223] },
            foot: [[
                'Grand Total',
                formatCurrency(lastApiResponse.SUMMARY.TOTAL_OPENING),
                formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_DEBIT),
                formatCurrencySimple(lastApiResponse.SUMMARY.TOTAL_CREDIT),
                formatCurrency(lastApiResponse.SUMMARY.TOTAL_CLOSING)
            ]],
            footStyles: { fillColor: [248, 249, 250], textColor: [0, 0, 0], fontStyle: 'bold' },
            styles: { fontSize: 9 }
        });

        let safeName = lastApiResponse.GROUP_NAME.replace(/[^a-z0-9]/gi, '_').substring(0, 50);
        doc.save(`Group_Summary_${safeName}.pdf`);
    }
</script>
