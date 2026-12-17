<?php
$item = $data["item"];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Inward Outward Report</h4>
                    <h6><?= $item["ITEM_NAME"] ?> | <?= $item["GROUP_NAME"] ?> | <?= $item["CATEGORY_NAME"] ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <!-- ─── Summary Cards ───────────────────────────────────────── -->
        <div class="row sales-cards" style="padding:0 <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0' ?> 0">
            <div class="col-xl mb-4">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_VOUCHER">0</h3>
                    <p>Total Voucher</p>
                </div>
            </div>
            <div class="col-xl mb-4">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_OPENING">0</h3>
                    <p>Opening</p>
                </div>
            </div>
            <div class="col-xl mb-4">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_INWARD">0</h3>
                    <p>Inward</p>
                </div>
            </div>
            <div class="col-xl mb-4">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_OUTWARD">0</h3>
                    <p>Outward</p>
                </div>
            </div>
            <div class="col-xl mb-4">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_CLOSING">0</h3>
                    <p>Closing</p>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body pb-1">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Choose Date&nbsp;</label>
                                    <div class="input-icon-start position-relative">
                                        <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd-mm-yyyy - dd-mm-yyyy">
                                        <span class="input-icon-left">
                                            <i class="ti ti-calendar"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Ledger Name</label>
                                    <select class="select" id="LEDGER_FILTER">
                                        <option value="">All</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Voucher Type</label>
                                    <select class="select" id="VCH_TYPE_FILTER">
                                        <option value="">All</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>Sl No</th>
                                <th>Date</th>
                                <th>Ledger Name</th>
                                <th>Voucher Type</th>
                                <th>Voucher No</th>
                                <th class="text-end">Inward Stock</th>
                                <th class="text-end">Inward Value</th>
                                <th class="text-end">Outward Stock</th>
                                <th class="text-end">Outward Value</th>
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
    let item = <?= json_encode($item) ?>;
    let masterList = [];

    // Custom filtering function for DataTables
    $.fn.dataTable.ext.search.push(
            function (settings, data, dataIndex) {
                let ledgerFilter = $('#LEDGER_FILTER').val();
                let vchTypeFilter = $('#VCH_TYPE_FILTER').val();

                let ledgerName = data[2]; // Ledger is 3rd column (index 2)
                let vchType = data[3];    // VCH_TYPE is 4th column (index 3)

                if (
                        (ledgerFilter === "" || ledgerName === ledgerFilter) &&
                        (vchTypeFilter === "" || vchType === vchTypeFilter)
                        ) {
                    return true;
                }
                return false;
            }
    );

    function isIOInward(row) {
        if (!row) return false;
        let io = (row.IO_TYPE || '').toString().trim().toUpperCase();
        if (io === 'IN' || io === 'I' || io === 'INWARD') return true;
        if (io === 'OUT' || io === 'O' || io === 'OUTWARD') return false;
        return parseFloat(row.QNTY_CAL || 0) > 0;
    }

    function isIOOutward(row) {
        if (!row) return false;
        let io = (row.IO_TYPE || '').toString().trim().toUpperCase();
        if (io === 'OUT' || io === 'O' || io === 'OUTWARD') return true;
        if (io === 'IN' || io === 'I' || io === 'INWARD') return false;
        return parseFloat(row.QNTY_CAL || 0) < 0;
    }

    function getItemQty(data) {
        let qShipped = parseFloat(data.QNTY_SHIPPED);
        if (!isNaN(qShipped) && qShipped > 0) return qShipped;
        let qBilled = parseFloat(data.QNTY_BILLED);
        if (!isNaN(qBilled) && qBilled > 0) return qBilled;
        let qRaw = parseFloat(data.QNTY);
        if (!isNaN(qRaw) && qRaw > 0) return qRaw;
        let qCal = Math.abs(parseFloat(data.QNTY_CAL));
        if (!isNaN(qCal) && qCal > 0) return qCal;
        return 0;
    }

    function getItemValue(data, qty) {
        let billedAmt = parseFloat(data.BILLED_AMOUNT_INCL_TAX || 0);
        if (!isNaN(billedAmt) && billedAmt > 0) return billedAmt;
        let totalAmt = parseFloat(data.TOTAL_AMOUNT || data.TOTAL_AMOUNT_INCL_TAX || 0);
        if (!isNaN(totalAmt) && totalAmt > 0) return totalAmt;
        let itemTotal = parseFloat(data.ITEM_TOTAL_INCL_TAX || data.ITEM_TOTAL || 0);
        if (!isNaN(itemTotal) && itemTotal > 0) return itemTotal;
        let price = parseFloat(data.PRICE || data.PRICE_INCL_TAX || 0);
        if (!isNaN(price) && price > 0) return qty * price;
        let cost = parseFloat(data.COST || data.COST_INCL_TAX || 0);
        if (!isNaN(cost) && cost > 0) return qty * cost;
        let mrp = parseFloat(data.MRP || 0);
        if (!isNaN(mrp) && mrp > 0) return qty * mrp;
        return 0;
    }

    function formatQty(qty) {
        if (isNaN(qty)) return "0";
        return Number(qty.toFixed(4)).toString();
    }

    $(document).ready(() => {
        // ... (DataTables init will happen later, but we can bind the change events first to avoid rebinding on multiple reloads)
        $('#LEDGER_FILTER, #VCH_TYPE_FILTER').on('change', function () {
            let table = $('.datatable').DataTable();
            table.draw();
        });

        load_data();
        setupAutoDateRefresh();
    });

    function setupAutoDateRefresh() {
        let debounceTimer;

        // Event handler for date range change
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();

            // Clear any existing timer
            clearTimeout(debounceTimer);

            // Only proceed if date range has value and looks valid
            if (dateRange && dateRange.includes(' - ')) {
                // Add a small delay to avoid too many API calls while typing
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    load_data();
                }, 500); // 500ms delay
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            load_data();
        });
    }

    const load_data = () => {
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
        $.ajax({
            url: "/api/product/inward_outward_details",
            type: "POST",
            data: {ID: item.ID, START_DATE: array[0], END_DATE: array[1]},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                masterList = success > 0 ? json.RS : [];
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        // Used to track unique values for select options
        let uniqueLedgers = new Set();
        let uniqueVchTypes = new Set();

        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];

            let displayLedger = data.LEDGER_NAME || '';
            let moduleType = (data.MODULE_TYPE || '').toString().toUpperCase();
            let vchType = (data.VCH_TYPE || '').toString().toUpperCase();

            // Improve display name for Godown Transfer vouchers
            if (moduleType === 'GODOWN TRANSFER' || vchType === 'GODOWN TRANSFER') {
                if (data.PARTICULARS && data.PARTICULARS.trim()) {
                    displayLedger = data.PARTICULARS;
                } else if (!displayLedger || displayLedger === 'CASH') {
                    displayLedger = 'Godown Transfer' + (data.COURSE_NAME ? ' (' + data.COURSE_NAME + ')' : '');
                }
            }

            // Add unique values
            if (displayLedger)
                uniqueLedgers.add(displayLedger);
            if (data.VCH_TYPE)
                uniqueVchTypes.add(data.VCH_TYPE);

            let is_in = isIOInward(data);
            let is_out = isIOOutward(data);
            let qnty = getItemQty(data);
            let val = getItemValue(data, qnty);
            let unit = data.ALT_UNIT || data.UNIT || '';

            let inwardStock = is_in ? formatQty(qnty) + ' ' + unit : '0 ' + unit;
            let inwardVal = is_in ? val.toFixed(2) : '0.00';
            let outwardStock = is_out ? formatQty(qnty) + ' ' + unit : '0 ' + unit;
            let outwardVal = is_out ? val.toFixed(2) : '0.00';

            let newRow = [
                i + 1,
                formatTimestampToDate(data.LONGDATE * 1000),
                displayLedger,
                data.VCH_TYPE || data.MODULE_TYPE || '',
                data.VCH_NO || '',
                inwardStock,
                inwardVal,
                outwardStock,
                outwardVal
            ];

            let rowNode = table.row.add(newRow).draw(false).node();
            $(rowNode).find('td:eq(5), td:eq(6), td:eq(7), td:eq(8)').addClass('text-end');
            $(rowNode).css('cursor', 'pointer');

            // Attach double click event to row
            $(rowNode).on('dblclick', function () {
                let url = "";
                if (moduleType === "GODOWN TRANSFER" || vchType === "GODOWN TRANSFER") {
                    url = "/godown_transfer/view/" + data.MASTER_ID;
                } else if (moduleType === "SALE" || vchType.indexOf("SALE") !== -1 || vchType.indexOf("TAX INVOICE") !== -1) {
                    if (vchType.indexOf("RETURN") !== -1 || moduleType.indexOf("RETURN") !== -1) {
                        url = "/voucher/sale_return/" + data.MASTER_ID;
                    } else {
                        url = "/voucher/sale/" + data.MASTER_ID;
                    }
                } else if (moduleType === "PURCHASE" || vchType.indexOf("PURCHASE") !== -1) {
                    if (vchType.indexOf("RETURN") !== -1 || moduleType.indexOf("RETURN") !== -1) {
                        url = "/voucher/purchase_return/" + data.MASTER_ID;
                    } else {
                        url = "/voucher/purchase/" + data.MASTER_ID;
                    }
                } else if (moduleType === "STOCK ADJ IN" || vchType.indexOf("STOCK ADJ IN") !== -1) {
                    url = "/voucher/stock_adj_in/" + data.MASTER_ID;
                } else if (moduleType === "STOCK ADJ OUT" || vchType.indexOf("STOCK ADJ OUT") !== -1) {
                    url = "/voucher/stock_adj_out/" + data.MASTER_ID;
                }
                if (url !== "") {
                    window.location = url;
                }
            });
        }

        table.draw();

        // Populate Ledger Dropdown
        let ledgerSelect = $('#LEDGER_FILTER');
        let currentLedgerValue = ledgerSelect.val(); // Keep currently selected value if possible
        ledgerSelect.empty().append('<option value="">All</option>');
        Array.from(uniqueLedgers).sort().forEach(ledger => {
            ledgerSelect.append(`<option value="${ledger}">${ledger}</option>`);
        });
        ledgerSelect.val(currentLedgerValue || "");

        // Populate VCH_TYPE Dropdown
        let vchTypeSelect = $('#VCH_TYPE_FILTER');
        let currentTypeValue = vchTypeSelect.val();
        vchTypeSelect.empty().append('<option value="">All</option>');
        Array.from(uniqueVchTypes).sort().forEach(type => {
            vchTypeSelect.append(`<option value="${type}">${type}</option>`);
        });
        vchTypeSelect.val(currentTypeValue || "");

        // Re-initialize select boxes style plugins via DulonERP existing mechanisms or simply refresh them if using Select2
        if ($.fn.select2) {
            $('.select').select2();
        }

        load_total_count();
    };

    const load_total_count = () => {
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

        $.ajax({
            url: "/api/product/get_previous_inward_outward_details",
            type: "POST",
            data: {ID: item.ID, START_DATE: array[0]},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS) || 0;
                let opening_stock = 0;
                let inward_stock = 0;
                let outward_stock = 0;
                if (success > 0 && json.RS && json.RS.CLOSING_STOCK !== undefined) {
                    opening_stock = parseFloat(json.RS.CLOSING_STOCK) || 0;
                }
                for (let i = 0; i < masterList.length; i++) {
                    let data = masterList[i];
                    let qnty = getItemQty(data);
                    if (isIOInward(data)) {
                        inward_stock += qnty;
                    }
                    if (isIOOutward(data)) {
                        outward_stock += qnty;
                    }
                }
                let closing_stock = opening_stock + inward_stock - outward_stock;
                let amounts = [
                    masterList.length,
                    formatQty(opening_stock),
                    formatQty(inward_stock),
                    formatQty(outward_stock),
                    formatQty(closing_stock)
                ];
                $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
                if (typeof countersTimer === 'function') {
                    countersTimer();
                    setTimeout(() => {
                        $('#TOTAL_VOUCHER').text(masterList.length);
                    }, 2050);
                } else {
                    $('.counters').each((index, elem) => $(elem).text(amounts[index]));
                }
            }
        });
    };
</script>
