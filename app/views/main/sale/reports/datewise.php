<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";

$page_name = "Sale";
$company = Session::getArr(Session::COMPANY_DETAIL);
$canOpenEwayBill = !empty($company['IS_DATABASE']) && (Session::isAdmin() || Session::admin_access()) && Module::getStatus(Module::EWAYBILL);
?>


<style>
    /* Floating Chat Button */
    .cfg-chat-fab {
        position: fixed;
        bottom: 32px;
        right: 32px;
        z-index: 9999;
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: #007bff;
        color: #fff;
        box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
    }
    .cfg-chat-fab:hover {
        background: #0056b3;
    }

    /* Slide Panel */
    .cfg-chat-panel {
        position: fixed;
        bottom: 32px;
        right: 32px;
        width: 340px;
        max-width: 95vw;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        z-index: 10000;
        transform: translateY(120%) scale(0.98);
        opacity: 0;
        pointer-events: none;
        transition: all 0.3s cubic-bezier(.4,0,.2,1);
        display: flex;
        flex-direction: column;
    }
    .cfg-chat-panel.open {
        transform: translateY(0) scale(1);
        opacity: 1;
        pointer-events: auto;
    }

    /* Overlay */
    .cfg-chat-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.15);
        z-index: 9998;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s;
    }
    .cfg-chat-overlay.show {
        opacity: 1;
        pointer-events: auto;
    }

    /* Panel Header */
    .cfg-chat-header {
        padding: 16px 20px;
        border-bottom: 1px solid #eee;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-radius: 12px 12px 0 0;
    }
    .cfg-chat-close {
        background: none;
        border: none;
        font-size: 22px;
        color: #888;
        cursor: pointer;
        margin-left: 8px;
    }

    /* Panel Body */
    .cfg-chat-body {
        padding: 18px 20px 20px 20px;
        flex: 1 1 auto;
        overflow-y: auto;
    }
    .cfg-chat-tips {
        font-size: 13px;
        color: #555;
        margin-bottom: 10px;
        background: #f1f3f6;
        border-radius: 6px;
        padding: 8px 12px;
    }
    .cfg-chat-tips b {
        color: #007bff;
    }

    /* Status */
    #cfg-chat-status {
        font-size: 13px;
        color: #888;
        min-height: 18px;
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4><?= $page_name ?> Datewise Report</h4>
                    <h6>Manage your <?= $page_name ?> report</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">
            <div class="col-xl-2 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters" id="TOTAL_LEDGER">0</h3>
                    <p>Invoices</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                    <p>Item Total</p>
                </div>
            </div>
            <?php if (Session::isRreportConfig(5, $report_config)) { ?>
                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                        <p>Discount</p>
                    </div>
                </div>
            <?php } ?>
            <?php if (Session::isRreportConfig(6, $report_config)) { ?>
                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_DEBIT">0</h3>
                        <p>Taxable Amount</p>
                    </div>
                </div>
            <?php } ?>
            <?php if (Session::isRreportConfig(7, $report_config)) { ?>
                <div class="col-xl-2 col-sm-6 col-12">
                    <div class="card color-info bg-primary mb-4 text-end">
                        <h3 class="counters" id="TOTAL_CREDIT">0.00</h3>
                        <p>Tax</p>
                    </div>
                </div>
            <?php } ?>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters" id="TOTAL_BALANCE">0.00</h3>
                    <p>Grand Total</p>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header" style="padding: 10px;">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Choose Date </label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                                    <span class="input-icon-left">
                                        <i class="ti ti-calendar"></i>
                                    </span>
                                </div>
                            </div>
                            <?php if (settings::isGodownEnabled()) { ?>
                            <div class="col-md-3">
                                <label class="form-label">Location / Godown</label>
                                <select class="form-control" id="REPORT_GODOWN_ID">
                                    <option value="0">All Locations</option>
                                    <?php foreach (Session::LocationList() as $loc) { ?>
                                        <option value="<?= $loc['ID'] ?>" <?= ($loc['ID'] == Session::getActiveGodownId()) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($loc['GODOWN_NAME']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <?php } ?>
                            <div class="<?= settings::isGodownEnabled() ? 'col-md-3' : 'col-md-4' ?>">
                                <label class="form-label">Party</label>
                                <select class="form-control" id="PARTY_FILTER">
                                    <option value="">All Parties</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>


                            <div class="<?= settings::isGodownEnabled() ? 'col-md-3' : 'col-md-3' ?>">




                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search" value=""  placeholder="Search">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="d-flex align-items-end gap-2 justify-content-end">
                            <div class="layout-hide-box">
                                <a href="javascript:void(0);" class="layout-box" style="margin-left: 10px;"><i data-feather="layout" class="feather-search"></i></a>
                                <form id="table_columns">
                                    <div class="layout-drop-item card">
                                        <div class="drop-item-head">
                                            <h5>Want to manage report?</h5>
                                            <p>Please drag and drop your columns to reorder your table and enable/disable visibility as you wish.</p>
                                        </div>
                                        <ul id="sortable-columns">
                                            <?php
                                            $columns = [
                                                "Serial No",
                                                "Date",
                                                "Invoice No",
                                                "Party Name",
                                                "Item Total",
                                                "Discount",
                                                "Taxable",
                                                "Tax Amount",
                                                "Total Amount",
                                                "Extra Charged",
                                                "Adjustment",
                                                "Grand Total",
                                                "Action"
                                            ];
                                            foreach ($columns as $index => $label) {
                                                ?>
                                                <li class="sortable-item">
                                                    <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                        <span class="status-label">
                                                            <i data-feather="menu" class="feather-menu"></i> <?= htmlspecialchars($label) ?>
                                                        </span>
                                                        <input type="checkbox" 
                                                               id="option<?= $index ?>" 
                                                               name="<?= $index ?>" 
                                                               data-column="<?= $index ?>" 
                                                               class="check" 
                                                               <?= checked($index, $report_config) ?>>
                                                        <label for="option<?= $index ?>" class="checktoggle"></label>
                                                    </div>
                                                </li>
                                            <?php } ?>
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
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th style="width: 20px">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?> <th style="width: 100px;">Date</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th style="width: 100px;">Invoice No</th><?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?> <th>Party Name</th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th class="text-end" style="width: 100px;">Item Total</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 100px;">Discount</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 100px;">Taxable</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 100px;">Tax</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-end" style="width: 100px;">Total Amount</th><?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-end" style="width: 100px;">Extra Charge</th><?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end" style="width: 100px;">Adjustment</th><?php } ?>
                                <?php if (Session::isRreportConfig(11, $report_config)) { ?> <th class="text-center" style="width: 15px;">Grand Total</th><?php } ?>
                                <?php if (Session::isRreportConfig(12, $report_config)) { ?> <th class="text-center" style="width: 15px;">Action</th><?php } ?>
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




<!-- Floating Chat Button & Slide Panel -->
<button id="cfg-chat-open" class="cfg-chat-fab" title="Chat to configure">
    <i class="ti ti-message-circle"></i>
</button>

<div id="cfg-chat-panel" class="cfg-chat-panel">
    <div class="cfg-chat-header">
        <div class="d-flex align-items-center gap-2">
            <i class="ti ti-sliders"></i>
            <strong>Configure Report</strong>
        </div>
        <button id="cfg-chat-close" class="cfg-chat-close" aria-label="Close">&times;</button>
    </div>

    <div class="cfg-chat-body">
        <div class="cfg-chat-tips">
            <div><b>Try:</b></div>
            <div>• show discount, tax</div>
            <div>• hide action</div>
            <div>• show only date, invoice no, party name, grand total</div>
            <div>• reset</div>
            <div>• show taxable, tax and save</div>
        </div>

        <label class="form-label mt-2">Your prompt</label>
        <textarea id="cfg-chat-input" rows="3" class="form-control" placeholder="e.g., show discount and tax, hide action, save"></textarea>

        <div class="d-flex gap-2 mt-3">
            <button id="cfg-chat-send" class="btn btn-primary w-100">Apply</button>
        </div>

        <div id="cfg-chat-status" class="text-muted mt-2" style="min-height:18px;"></div>
    </div>
</div>

<div id="cfg-chat-overlay" class="cfg-chat-overlay"></div>

<?php require view_path . "/global/footer.php"; ?>
<script>


    let config = <?php echo json_encode($report_config); ?>;
    col_sl = config === null ? 1 : parseInt(config[0]);
    col_date = config === null ? 1 : parseInt(config[1]);
    col_invoice_no = config === null ? 1 : parseInt(config[2]);
    col_party_name = config === null ? 1 : parseInt(config[3]);
    col_item_total = config === null ? 1 : parseInt(config[4]);
    col_discount = config === null ? 1 : parseInt(config[5]);
    col_taxable = config === null ? 1 : parseInt(config[6]);
    col_tax = config === null ? 1 : parseInt(config[7]);
    col_total_amount = config === null ? 1 : parseInt(config[8]);
    col_charged_amount = config === null ? 1 : parseInt(config[9]);
    col_adjustment = config === null ? 1 : parseInt(config[10]);
    col_grand_total = config === null ? 1 : parseInt(config[11]);
    col_action = config === null ? 1 : parseInt(config[12]);


    let masterList = [];

    $(document).ready(function () {
        loadDataByDate();
        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();
        cfgChatInit();

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#REPORT_GODOWN_ID").on("change", function () {
            loadDataByDate();
        });

        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });

        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            $('.datatable').DataTable().search(value).draw();
        });

    });


    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
            console.log("clicked");
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    const save_dataset_column = () => {

        $(document).on("click", "#btn_column_datasets", function (e) {

            e.preventDefault();

            var checkboxes = $("input[type=checkbox]");
            checkboxes.each(function () {
                if (!$(this).is(':checked')) {
                    $(this).after($('<input type="hidden" />').attr('name', this.name).val(0));
                }
            });

            $.ajax({
                url: "/api/tbl_config/setdata/<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_DATEWISE",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                datatype: "json",
                success: function (data) {
                    window.location.reload();
                    let resp = JSON.parse(data);
                    console.log(resp);
                }

            });
        });
    };


    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    console.log('Date range changed, loading data...');
                    loadDataByDate();
                }, 500); // 500ms delay
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
            console.log('Date range applied, loading data...');
            loadDataByDate();
        });
    }

    function loadDataByDate() {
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
        const url = '/api/voucher_report/datewise_report/';
        $.ajax({
            url: url,
            type: "POST",
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "<?= strtoupper($page_name) ?>",
                GODOWN_ID: $('#REPORT_GODOWN_ID').val() || 0
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                } else {
                    masterList = [];
                    populatePartyFilter(); // <-- Add this line
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
        let table = $('.datatable').DataTable();
        table.clear();

        // Get selected party from filter
        const selectedParty = $("#PARTY_FILTER").val();

        // Filter masterList by selected party if any
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row => row.LEDGER_NAME === selectedParty);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let date = millisToDate(rowData.LONGDATE * 1000);

            let newRow = [];

            // Dynamically add data to the row based on config
            if (col_sl === 1)
                newRow.push(i + 1);
            if (col_date === 1)
                newRow.push(date);
            if (col_invoice_no === 1)
                newRow.push(rowData.VCH_NO);
            if (col_party_name === 1)
                newRow.push(rowData.LEDGER_NAME);
            if (col_item_total === 1)
                newRow.push(parseFloat(rowData.SUM_ITEM_TOTAL || rowData.ITEM_TOTAL || rowData.SUM_BILLED_AMOUNT || 0).toFixed(2));
            if (col_discount === 1)
                newRow.push(parseFloat(rowData.CASH_DISC_AMOUNT).toFixed(2));
            if (col_taxable === 1)
                newRow.push(parseFloat(rowData.TAXABLE_VALUE).toFixed(2));
            if (col_tax === 1)
                newRow.push(parseFloat(rowData.TAX_AMOUNT).toFixed(2));
            if (col_total_amount === 1)
                newRow.push(parseFloat(rowData.TOTAL_AMOUNT).toFixed(2));
            if (col_charged_amount === 1)
                newRow.push(parseFloat(rowData.EXTRA_CHARGE).toFixed(2));
            if (col_adjustment === 1)
                newRow.push(parseFloat(rowData.ADJUSTMENT).toFixed(2));
            if (col_grand_total === 1)
                newRow.push(parseFloat(rowData.GRAND_TOTAL).toFixed(2));
            if (col_action === 1)
                newRow.push(`<td class="text-center">
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="printInvoice('${rowData.UUID}')"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Print Invoice</a>
                    </li>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="editBtnClick(${rowData.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit Invoice</a>
                    </li>    
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="duplicate(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Duplicate It</a>
                    </li>
                    ${rowData.E_INVOICE_STATUS !== 'CONVERTED' ? `
                    <li>
                        <a href="/einvoice/convert/${rowData.UUID}" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Convert E-Invoice</a>
                    </li>` : ''}
                    <?php if ($canOpenEwayBill) { ?>
                    <li>
                        <a href="/voucher/sale/${encodeURIComponent(rowData.ID)}?eway_bill=1&amp;environment=production" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="">Open E-Way Bill</a>
                    </li>
                    <?php } ?>
                    <li>
                        <a href="javascript:void(0);" class="dropdown-item" onclick="delete_invoice(${rowData.ID})"><img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete</a>
                    </li>                                
                </ul>
            </td>`);

            // Add the new row to the table
            let addedNode = table.row.add(newRow).draw(false).node();
            $(addedNode).attr('title', `Double-click on the invoice you want to edit`);
            $(addedNode).on('dblclick', function () {
                rowClicked(rowData);
            });

            // --- CORRECTED STYLING LOGIC ---
            // Keep track of the current visible column index
            let visibleColumnIndex = 0;

            if (col_sl === 1)
                visibleColumnIndex++;
            if (col_date === 1)
                visibleColumnIndex++;
            if (col_invoice_no === 1)
                visibleColumnIndex++;
            if (col_party_name === 1)
                visibleColumnIndex++;

            // Apply 'text-end' for numeric columns
            if (col_item_total === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_discount === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_taxable === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_tax === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_total_amount === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_charged_amount === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_adjustment === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }
            if (col_grand_total === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-end');
                visibleColumnIndex++;
            }

            // Apply 'text-center' for the action column
            if (col_action === 1) {
                $(table.cell(i, visibleColumnIndex).node()).addClass('text-center');
                visibleColumnIndex++;
            }

            $(addedNode).tooltip();
        }

        table.draw(); // Redraw the table once at the end for better
        // Update counters (TOTAL_LEDGER must be int)
        let invoiceCount = filteredList.length; // Use filteredList for count
        let totalItem = filteredList.reduce((acc, row) => acc + (parseFloat(row.SUM_ITEM_TOTAL || row.ITEM_TOTAL || row.SUM_BILLED_AMOUNT || 0) || 0), 0);
        let totalDisc = filteredList.reduce((acc, row) => acc + (parseFloat(row.CASH_DISC_AMOUNT) || 0), 0);
        let totalTaxAble = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAXABLE_VALUE) || 0), 0);
        let totalAdj = filteredList.reduce((acc, row) => acc + (parseFloat(row.TAX_AMOUNT) || 0), 0);
        let totalGrand = filteredList.reduce((acc, row) => acc + (parseFloat(row.GRAND_TOTAL) || 0), 0);

        let amounts = [
            parseInt(invoiceCount), // TOTAL_LEDGER as int
            totalItem.toFixed(2),
            totalDisc.toFixed(2),
            totalTaxAble.toFixed(2),
            totalAdj.toFixed(2),
            totalGrand.toFixed(2)
        ];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
    }

    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.LEDGER_NAME));
        const $partyFilter = $("#PARTY_FILTER");
        $partyFilter.empty().append('<option value="">All Parties</option>');
        Array.from(partySet).sort().forEach(name => {
            $partyFilter.append(`<option value="${name}">${name}</option>`);
        });
    }



    const rowClicked = (row) => {

        console.log(row);
        if (row.CATEGORY === "COUNTER") {
            row.location = "/voucher/counter_sale/" + row.ID;
            return;
        }
        if (row.CATEGORY === "SALE") {
            window.location = "/voucher/<?= strtolower(str_replace(' ', '_', $page_name)); ?>/" + row.ID;
            return;
        }
    }

    const editBtnClick = (id) => {
        let master = masterList.find(item => parseInt(item.ID) === id);

        if (master.CATEGORY === "COUNTER") {
            window.location = "/voucher/counter_sale/" + master.ID;
            return;
        }
        if (master.CATEGORY === "SALE") {
            window.location = "/voucher/<?= strtolower(str_replace(' ', '_', $page_name)); ?>/" + master.ID;
            return;
        }
    }


    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');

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

        const fromDate = array[0];
        const toDate = array[1];
        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('<?= strtoupper(str_replace(' ', ' ', $page_name)); ?> REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // Build columns dynamically based on config
        const columns = [];
        // Track which columns are numeric for right alignment
        const numericKeys = [
            'ITEM_TOTAL', 'DISCOUNT_AMOUNT', 'TAXABLE_VALUE', 'TAX_AMOUNT',
            'TOTAL_AMOUNT', 'EXTRA_CHARGE', 'ADJUSTMENT', 'GRAND_TOTAL'
        ];
        if (col_sl)
            columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date)
            columns.push({header: 'Date', dataKey: 'date'});
        if (col_invoice_no)
            columns.push({header: 'Invoice No', dataKey: 'VCH_NO'});
        if (col_party_name)
            columns.push({header: 'Ledger A/C', dataKey: 'LEDGER_NAME'});
        if (col_item_total)
            columns.push({header: 'Item Total', dataKey: 'ITEM_TOTAL'});
        if (col_discount)
            columns.push({header: 'Discount', dataKey: 'DISCOUNT_AMOUNT'});
        if (col_taxable)
            columns.push({header: 'Taxable Amt', dataKey: 'TAXABLE_VALUE'});
        if (col_tax)
            columns.push({header: 'Tax Amt', dataKey: 'TAX_AMOUNT'});
        if (col_total_amount)
            columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'});
        if (col_charged_amount)
            columns.push({header: 'Extra Charge', dataKey: 'EXTRA_CHARGE'});
        if (col_adjustment)
            columns.push({header: 'Adjustment', dataKey: 'ADJUSTMENT'});
        if (col_grand_total)
            columns.push({header: 'Grand Total', dataKey: 'GRAND_TOTAL'});

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_sl)
                row.sl_no = index + 1;
            if (col_date)
                row.date = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no)
                row.VCH_NO = item.VCH_NO;
            if (col_party_name)
                row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_item_total)
                row.ITEM_TOTAL = parseFloat(item.SUM_ITEM_TOTAL || item.ITEM_TOTAL || item.SUM_BILLED_AMOUNT || 0).toFixed(2);
            if (col_discount)
                row.DISCOUNT_AMOUNT = parseFloat(item.CASH_DISC_AMOUNT || item.DISCOUNT_AMOUNT || 0).toFixed(2);
            if (col_taxable)
                row.TAXABLE_VALUE = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax)
                row.TAX_AMOUNT = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount)
                row.TOTAL_AMOUNT = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_charged_amount)
                row.EXTRA_CHARGE = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment)
                row.ADJUSTMENT = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total)
                row.GRAND_TOTAL = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_item_total)
            totals.ITEM_TOTAL = masterList.reduce((a, b) => a + parseFloat(b.SUM_ITEM_TOTAL || b.ITEM_TOTAL || b.SUM_BILLED_AMOUNT || 0), 0).toFixed(2);
        if (col_discount)
            totals.DISCOUNT_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.CASH_DISC_AMOUNT || b.DISCOUNT_AMOUNT || 0), 0).toFixed(2);
        if (col_taxable)
            totals.TAXABLE_VALUE = masterList.reduce((a, b) => a + parseFloat(b.TAXABLE_VALUE || 0), 0).toFixed(2);
        if (col_tax)
            totals.TAX_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.TAX_AMOUNT || 0), 0).toFixed(2);
        if (col_total_amount)
            totals.TOTAL_AMOUNT = masterList.reduce((a, b) => a + parseFloat(b.TOTAL_AMOUNT || 0), 0).toFixed(2);
        if (col_charged_amount)
            totals.EXTRA_CHARGE = masterList.reduce((a, b) => a + parseFloat(b.EXTRA_CHARGE || 0), 0).toFixed(2);
        if (col_adjustment)
            totals.ADJUSTMENT = masterList.reduce((a, b) => a + parseFloat(b.ADJUSTMENT || 0), 0).toFixed(2);
        if (col_grand_total)
            totals.GRAND_TOTAL = masterList.reduce((a, b) => a + parseFloat(b.GRAND_TOTAL || 0), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no':
                    footRow.push('Total');
                    break;
                case 'ITEM_TOTAL':
                    footRow.push(totals.ITEM_TOTAL || '');
                    break;
                case 'DISCOUNT_AMOUNT':
                    footRow.push(totals.DISCOUNT_AMOUNT || '');
                    break;
                case 'TAXABLE_VALUE':
                    footRow.push(totals.TAXABLE_VALUE || '');
                    break;
                case 'TAX_AMOUNT':
                    footRow.push(totals.TAX_AMOUNT || '');
                    break;
                case 'TOTAL_AMOUNT':
                    footRow.push(totals.TOTAL_AMOUNT || '');
                    break;
                case 'EXTRA_CHARGE':
                    footRow.push(totals.EXTRA_CHARGE || '');
                    break;
                case 'ADJUSTMENT':
                    footRow.push(totals.ADJUSTMENT || '');
                    break;
                case 'GRAND_TOTAL':
                    footRow.push(totals.GRAND_TOTAL || '');
                    break;
                default:
                    footRow.push('');
            }
        });

        // Set column styles for right alignment of numeric columns
        const columnStyles = {};
        columns.forEach((col, idx) => {
            if (numericKeys.includes(col.dataKey)) {
                columnStyles[idx] = {halign: 'right'};
            }
        });

        // ...existing code...
        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]},
            theme: 'striped',
            headStyles: {fillColor: [221, 221, 221], textColor: 0},
            alternateRowStyles: {fillColor: [245, 245, 245]},
            foot: [footRow],
            footStyles: {fillColor: [245, 245, 245], textColor: 0, fontStyle: 'bold', halign: 'right'}, // <-- align totals right
            columnStyles: columnStyles
        });
        // ...existing code...

        const fileName = `<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_REPORT_${fromDate}_to_${toDate}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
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

        const fromDate = array[0];
        const toDate = array[1];

        // Build columns dynamically based on config
        const columns = [];
        if (col_sl)
            columns.push('SL NO');
        if (col_date)
            columns.push('Date');
        if (col_invoice_no)
            columns.push('Invoice No');
        if (col_party_name)
            columns.push('Ledger A/C');
        if (col_item_total)
            columns.push('Item Total');
        if (col_discount)
            columns.push('Discount');
        if (col_taxable)
            columns.push('Taxable Amt');
        if (col_tax)
            columns.push('Tax Amt');
        if (col_total_amount)
            columns.push('Total Amount');
        if (col_charged_amount)
            columns.push('Extra Charge');
        if (col_adjustment)
            columns.push('Adjustment');
        if (col_grand_total)
            columns.push('Grand Total');

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl)
                row[columns[colIdx++]] = index + 1;
            if (col_date)
                row[columns[colIdx++]] = new Date(item.LONGDATE * 1000).toLocaleDateString();
            if (col_invoice_no)
                row[columns[colIdx++]] = item.VCH_NO;
            if (col_party_name)
                row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_item_total)
                row[columns[colIdx++]] = parseFloat(item.SUM_ITEM_TOTAL || item.ITEM_TOTAL || item.SUM_BILLED_AMOUNT || 0).toFixed(2);
            if (col_discount)
                row[columns[colIdx++]] = parseFloat(item.CASH_DISC_AMOUNT || item.DISCOUNT_AMOUNT || 0).toFixed(2);
            if (col_taxable)
                row[columns[colIdx++]] = parseFloat(item.TAXABLE_VALUE || 0).toFixed(2);
            if (col_tax)
                row[columns[colIdx++]] = parseFloat(item.TAX_AMOUNT || 0).toFixed(2);
            if (col_total_amount)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            if (col_charged_amount)
                row[columns[colIdx++]] = parseFloat(item.EXTRA_CHARGE || 0).toFixed(2);
            if (col_adjustment)
                row[columns[colIdx++]] = parseFloat(item.ADJUSTMENT || 0).toFixed(2);
            if (col_grand_total)
                row[columns[colIdx++]] = parseFloat(item.GRAND_TOTAL || 0).toFixed(2);
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config
        const totals = [];
        let colIdx = 0;
        if (col_sl)
            totals.push('Total');
        if (col_date)
            totals.push('');
        if (col_invoice_no)
            totals.push('');
        if (col_party_name)
            totals.push('');
        if (col_item_total)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.SUM_ITEM_TOTAL || row.ITEM_TOTAL || row.SUM_BILLED_AMOUNT || 0), 0).toFixed(2));
        if (col_discount)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.CASH_DISC_AMOUNT || row.DISCOUNT_AMOUNT || 0), 0).toFixed(2));
        if (col_taxable)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TAXABLE_VALUE || 0), 0).toFixed(2));
        if (col_tax)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TAX_AMOUNT || 0), 0).toFixed(2));
        if (col_total_amount)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TOTAL_AMOUNT || 0), 0).toFixed(2));
        if (col_charged_amount)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.EXTRA_CHARGE || 0), 0).toFixed(2));
        if (col_adjustment)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.ADJUSTMENT || 0), 0).toFixed(2));
        if (col_grand_total)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.GRAND_TOTAL || 0), 0).toFixed(2));

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Apply right alignment to numeric columns (for supported viewers)
        columns.forEach((col, idx) => {
            if (['Item Total', 'Discount', 'Taxable Amt', 'Tax Amt', 'Total Amount', 'Extra Charge', 'Adjustment', 'Grand Total'].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 1;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "<?= $page_name ?> Report");

        const fileName = `<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

    const duplicate = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, duplicate it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false,
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/<?= strtolower(str_replace(' ', '_', $page_name)); ?>_save/duplicate/" + id, // Updated URL for sale invoice deletion
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        contentType: 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The <?= $page_name ?> invoice has been duplicated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadDataByDate();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the <?= $page_name ?> invoice.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "There was an issue deleting the <?= $page_name ?> invoice.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The <?= $page_name ?> invoice is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    }

    const convertToEinvoice = (id) => {
        $.ajax({
            url: "/api/einvoice_api_v1/convert_to_einvoice/" + id,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                contentType: 'application/json'
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (typeof json.SALES_WORKFLOW_URL === 'string' && json.SALES_WORKFLOW_URL.startsWith('/gst_documents/sale_einvoice?')) {
                    window.location.assign(json.SALES_WORKFLOW_URL);
                    return;
                }
                if (json.SUCCESS == 1) {
                    Swal.fire({
                        icon: "success",
                        title: "Success",
                        text: "Invoice converted to E-Invoice successfully.",
                        customClass: {
                            confirmButton: "btn btn-success"
                        }
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: json.MESSAGE || "Failed to convert invoice.",
                        customClass: {
                            confirmButton: "btn btn-success"
                        }
                    });
                }
            },
            error: function (xhr, status, error) {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "There was an issue connecting to the server.",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    }

    const printInvoice = (id) => {
        window.open('/print_action/<?= strtolower(str_replace(' ', '_', $page_name)); ?>/<?= Session::getCompanyUUID() ?>/' + id, "popupWindow", "width=1000,height=600,scrollbars=yes");
    }

    const pdfInvoice = (id) => {
        window.open('/print_action/invoice_pdf/<?= Session::getCompanyUUID() ?>/' + id, "popupWindow", "width=1000,height=600,scrollbars=yes");
    }



    const delete_invoice = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false,
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/<?= strtolower(str_replace(' ', '_', $page_name)); ?>_save/remove_invoice/" + id, // Updated URL for sale invoice deletion
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        contentType: 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The <?= strtolower($page_name) ?> invoice has been deleted.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadDataByDate(); // Ensure this function updates the relevant data, possibly related to sale invoices
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the <?= strtolower($page_name) ?> invoice.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        Swal.fire({
                            icon: "error",
                            title: "Error",
                            text: "There was an issue deleting the <?= strtolower($page_name) ?> invoice.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The <?= strtolower($page_name) ?> invoice is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    }



    const millisToDate = (longDate) => {
        // Check if longDate is a valid number
        if (isNaN(longDate) || typeof longDate !== 'number') {
            return "00-00-0000";
        }

        var date = new Date(longDate);


        // Check if the created date is valid
        if (isNaN(date.getTime())) {
            return "00-00-0000";
        }

        var day = ("0" + date.getDate()).slice(-2);
        var month = ("0" + (date.getMonth() + 1)).slice(-2); // Months are zero-based
        var year = date.getFullYear();

        var formattedDate = day + '-' + month + '-' + year;

        return formattedDate;
    };




// open/close + buttons
    function cfgChatInit() {
        var btnOpen = document.getElementById('cfg-chat-open');
        var btnClose = document.getElementById('cfg-chat-close');
        var panel = document.getElementById('cfg-chat-panel');
        var overlay = document.getElementById('cfg-chat-overlay');
        var input = document.getElementById('cfg-chat-input');
        var btnSend = document.getElementById('cfg-chat-send');
        var btnSave = document.getElementById('cfg-chat-save');
        var status = document.getElementById('cfg-chat-status');

        function open() {
            panel.classList.add('open');
            overlay.classList.add('show');
            if (input)
                input.focus();
        }
        function close() {
            panel.classList.remove('open');
            overlay.classList.remove('show');
        }

        if (btnOpen)
            btnOpen.addEventListener('click', open);
        if (btnClose)
            btnClose.addEventListener('click', close);
        if (overlay)
            overlay.addEventListener('click', close);

        if (btnSend) {
            btnSend.addEventListener('click', function () {
                var txt = (input && input.value) ? input.value : "";
                applyPromptToConfig(txt);
            });
        }
        if (btnSave) {
            btnSave.addEventListener('click', function () {
                triggerSaveConfig();
                if (status)
                    status.textContent = 'Saved.';
            });
        }
    }

    /* Helper: apply columns array → checkboxes & runtime vars */
    function setCheckboxesFromArray(arr) {
        $('#table_cloumns input.check[type="checkbox"]').each(function () {
            var i = parseInt($(this).attr('name'), 10);
            var on = !!arr[i];
            $(this).prop('checked', on);
            $(this).val(on ? "1" : "0");
        });
    }

    function syncColVars(arr) {
        col_sl = parseInt(arr[0]);
        col_date = parseInt(arr[1]);
        col_invoice_no = parseInt(arr[2]);
        col_party_name = parseInt(arr[3]);
        col_item_total = parseInt(arr[4]);
        col_discount = parseInt(arr[5]);
        col_taxable = parseInt(arr[6]);
        col_tax = parseInt(arr[7]);
        col_total_amount = parseInt(arr[8]);
        col_charged_amount = parseInt(arr[9]);
        col_adjustment = parseInt(arr[10]);
        col_grand_total = parseInt(arr[11]);
        col_action = parseInt(arr[12]);
    }

    /* Save current checkbox layout using your existing API */
    function triggerSaveConfig() {
        var checkboxes = $("#table_cloumns input[type=checkbox]");
        checkboxes.each(function () {
            if (!$(this).is(':checked')) {
                $(this).siblings('input[type=hidden"][name="' + this.name + '"]').remove();
                $(this).after($('<input type="hidden" />').attr('name', this.name).val(0));
            }
        });
        $("#btn_column_datasets").trigger('click');
    }

    /* MAIN: send prompt to PHP AI endpoint and apply */
    function applyPromptToConfig(promptRaw) {
        var prompt = $.trim(promptRaw || "");
        if (!prompt) {
            toastr.warning("Type something first.", "Chat", {closeButton: true, tapToDismiss: false});
            return;
        }

        $("#cfg-chat-status").text("Thinking...");

        $.ajax({
            url: "/api/tbl_config/ai_layout/<?= strtoupper(str_replace(' ', '_', $page_name)); ?>_DATEWISE",
            type: "POST",
            data: JSON.stringify({prompt: prompt}),
            contentType: "application/json",
            headers: {
                "Authorization": "Bearer <?= Session::getAppKey() ?>",
                "mid": "<?= Session::getCompanyId() ?>",
                "uid": <?= Session::getAppUserId() ?>,
                "channel": "WEB",
                "request-on": Date.now()
            },
            success: function (data) {
                try {
                    if (typeof data === "string")
                        data = JSON.parse(data);

                    if ($.isArray(data.COLUMNS) && data.COLUMNS.length === 13) {
                        setCheckboxesFromArray(data.COLUMNS);
                        syncColVars(data.COLUMNS);
                        window.location.reload();


                        if (data.SAVE) {
                            toastr.success("Report layout saved.", "AI", {closeButton: true, tapToDismiss: false});
                            $("#cfg-chat-status").text("Applied and saved.");
                        } else {
                            toastr.info("Layout applied (not saved).", "AI", {closeButton: true, tapToDismiss: false});
                            $("#cfg-chat-status").text("Applied (not saved).");
                        }
                    } else {
                        toastr.error("Malformed AI response.", "Error");
                        $("#cfg-chat-status").text("Could not parse response.");
                    }
                } catch (e) {
                    console.error(e);
                    toastr.error("Error parsing AI response.", "Error");
                    $("#cfg-chat-status").text("Error parsing response.");
                }
            },
            error: function (xhr, status, err) {
                console.error("AI API error:", err, xhr.responseText);
                toastr.error("AI service unavailable.", "Error");
                $("#cfg-chat-status").text("Error contacting AI API.");
            }
        });
    }
</script>
