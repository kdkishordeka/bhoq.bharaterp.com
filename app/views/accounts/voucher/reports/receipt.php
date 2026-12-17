<?php
$ledgers = $data["ledgers"];
$cost_centers = isset($data["cost_centers"]) ? $data["cost_centers"] : [];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">            
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Receipt Report</h4>
                    <h6>Manage your Receipt Report</h6>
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

            <?php if (UserSettings::canCreate(UserSettings::PAYMENT)) { ?>
                <div class="page-btn">
                    <a href="javascript:void(0);" class="btn btn-primary" id="add_receipt"><i class="ti ti-circle-plus me-1"></i>Add New</a>
                </div>
            <?php } ?>

        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">

            <div class="col-xl-6 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0</h3>
                    <p>Total Voucher</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Cash</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Bank</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Amount</p>
                </div>
            </div>
        </div>
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px; margin-top: -10px;">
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
                            <div class="col-md-4">
                                <label class="form-label">Ledger Filter</label>
                                <select class="form-control" id="LEDGER_FILTER">
                                    <option value="">All Ledgers</option>
                                    <!-- Options will be populated dynamically -->
                                </select>
                            </div>
                            <div class="col-md-3">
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
                                                "Vch No",
                                                "Legder A/C (Credited by)",
                                                "Ledger A/C (Debited to)",
                                                "Ref. Type",
                                                "Ref. No.",
                                                "Inst No.",
                                                "Amount",
                                                "Note",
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
                                                <button type="button" class="btn btn-submit w-100" id="btn_column_datasets">Submit</button>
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
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?><th class="text-center" style="width: 15px;">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(1, $report_config)) { ?><th class="text-left">Date</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?><th class="text-left">Vch No</th><?php } ?>
                                <?php if (Session::isRreportConfig(3, $report_config)) { ?><th class="text-left">Legder A/C (Credited by)</th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?><th class="text-left">Ledger A/C (Debited to)</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?><th class="text-left">Ref. Type</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?><th class="text-left">Ref. No.</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?><th class="text-left">Inst No.</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?><th class="text-end">Amount</th><?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?><th class="text-center no-sort" style="width: 20px;">Action</th><?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- /product list -->
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<form id="create_receipt_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas" style="width: 60% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Receipt</h3>
                <p class="text-light">Add new Receipt or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>    
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Voucher No :</label>
                        <input type="text" id="VCH_NO" value="2024-25/1" class="form-control" readonly/>
                        <input type="hidden" <?= Session::getTextFieldValue("VCH_TYPE", NULL) ?> value="<?= voucherNames::RECEIPT ?>"/>
                        <input type="hidden" <?= Session::getTextFieldValue("MODE", NULL) ?> value="CASH"/>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Date :</label>
                        <div class="input-groupicon">
                            <input type="text" class="datetimepicker form-control" id="LONGDATE" name="LONGDATE" class="datetimepicker" value="<?= date("d-m-Y") ?>" placeholder="dd-mm-yyyy">
                            <div class="addonset">
                                <img src="/assets/img/icons/calendars.svg" alt="img">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Receive From | Cr.</label>
                        <select <?= Session::getTextFieldValue("CR_LEDGER_ID", NULL) ?>  onchange="changeCrLedger()">
                            <option value="">N/A</option>
                            <?php
                            foreach ($ledgers as $ledger) {
                                ?>
                                <option value="<?= $ledger["ID"] ?>"><?= $ledger["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <?php if (settings::getSetting(settings::SIMPLE_ENTRY_ACCOUNTS)) { ?>
                    <input type="hidden" id="CR_LEDGER_GROUP" readonly>
                    <input type="hidden" id="CR_CURRENT_BALANCE" readonly>
                <?php } else { ?>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Ledger Group :</label>
                            <input type="text" class="form-control" id="CR_LEDGER_GROUP" readonly>
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Current Balance :</label>
                            <input type="text" class="form-control" id="CR_CURRENT_BALANCE" readonly>
                        </div>
                    </div>
                <?php } ?>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Cost Center (Project) :</label>
                        <select class="form-control" name="COST_CENTER_ID" id="COST_CENTER_ID">
                            <option value="0">None</option>
                            <?php foreach ($cost_centers as $cc) { ?>
                                <option value="<?= $cc['ID'] ?>"><?= $cc['NAME'] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Received By | Dr.</label>
                        <select <?= Session::getTextFieldValue("DR_LEDGER_ID", NULL) ?> onchange="changeDrLedger()">
                            <option value="">N/A</option>
                            <?php
                            foreach ($ledgers as $ledger) {
                                if ($ledger["CHILD_GROUP_ID"] == 16 || $ledger["CHILD_GROUP_ID"] == 13) {
                                    ?>
                                    <option value="<?= $ledger["ID"] ?>"><?= $ledger["LEDGER_NAME"] ?></option>
                                    <?php
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <?php if (settings::getSetting(settings::SIMPLE_ENTRY_ACCOUNTS)) { ?>
                    <input type="hidden" id="DR_LEDGER_GROUP" readonly>
                    <input type="hidden" id="DR_CURRENT_BALANCE" readonly>
                <?php } else {
                    ?>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Ledger Group :</label>
                            <input type="text" class="form-control" id="DR_LEDGER_GROUP" readonly>
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Current Balance :</label>
                            <input type="text" class="form-control" id="DR_CURRENT_BALANCE" readonly>
                        </div>
                    </div>
                    <?php
                }
                if (settings::getSetting(settings::SIMPLE_ENTRY_ACCOUNTS)) {
                    ?>
                    <div class="col-sm-12">
                        <div class="input-blocks">
                            <label>Amount :</label>
                            <input type="text" class="form-control" <?= Session::getTextFieldValue("TOTAL_AMOUNT", NULL) ?> >
                        </div>
                    </div>    
                    <?php
                } else {
                    ?>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Tax Amount :</label>
                            <input type="text" <?= Session::getTextFieldValue("TAX_AMOUNT", NULL) ?> class="form-control">
                        </div>
                    </div>
                    <div class="col-sm-12 col-md-6">
                        <div class="input-blocks">
                            <label>Total Amount :</label>
                            <input type="text" <?= Session::getTextFieldValue("TOTAL_AMOUNT", NULL) ?> class="form-control">
                        </div>
                    </div>
                    <?php
                }
                ?>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Ref. Type :</label>
                        <select class="form-control" name="REF_TYPE" id="REF_TYPE" onchange="changeRefType()">
                            <option value="On Account" selected>On Account</option>
                            <option value="Agst Ref">Against Reference</option>
                            <option value="New Ref">New Reference</option>
                            <option value="Advance">Advance</option>
                        </select>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6" id="ref_no_container">
                    <div class="input-blocks">
                        <label>Ref. No / Bill No :</label>
                        <div class="input-group">
                            <input type="text" class="form-control" name="REF_NO" id="REF_NO" placeholder="Select bill or enter no">
                            <button class="btn btn-outline-secondary" type="button" id="btn_fetch_bills" style="display:none;" onclick="fetchOutstandingBills()"><i class="ti ti-search"></i></button>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Note :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("NOTES", NULL) ?>>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit  <!-- Changed to 'check' icon -->
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Bill Selection Sidebar -->
<div class="sidebar-themesettings offcanvas offcanvas-end" id="billSelectionOffcanvas" style="width: 60% !important;">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-primary">
        <div>
            <h3 class="mb-1 text-white">Select Outstanding Bill</h3>
            <p class="text-light mb-0">Choose bill to settle</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <div class="keyboard-hints bg-dark bg-opacity-50 px-3 py-2 rounded">
                <small class="text-white"><kbd>↑</kbd> <kbd>↓</kbd> Navigate | <kbd>Enter</kbd> Select | <kbd>Esc</kbd> Close</small>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas">
                <i class="ti ti-x"></i>
            </a>
        </div>
    </div>
    <div class="offcanvas-body p-0">
        <div class="p-3 border-bottom bg-light">
            <div class="input-icon-start position-relative">
                <input type="text" class="form-control" id="bill_search" placeholder="Search by bill number..." autocomplete="off">
                <span class="input-icon-left">
                    <i class="ti ti-search"></i>
                </span>
            </div>
        </div>
        <div class="table-responsive" style="max-height: calc(100vh - 200px); overflow-y: auto;">
            <table class="table table-hover mb-0" id="outstanding_bills_table">
                <thead class="sticky-top bg-white">
                    <tr>
                        <th style="width: 120px;">Date</th>
                        <th>Bill No</th>
                        <th class="text-end" style="width: 150px;">Pending Amt</th>
                        <th class="text-center" style="width: 100px;">Action</th>
                    </tr>
                </thead>
                <tbody id="outstanding_bills_body">
                    <tr><td colspan="4" class="text-center py-5 text-muted">Select a customer first</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="offcanvas-footer border-top p-3 bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong id="total_bills_count">0</strong> <span class="text-muted">bills found</span>
            </div>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="offcanvas">
                <i class="ti ti-x me-1"></i>Close
            </button>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>

    let config = <?php echo json_encode($report_config); ?>;

    col_sl = config === null ? 1 : parseInt(config[0]);
    col_date = config === null ? 1 : parseInt(config[1]);
    col_vch_no = config === null ? 1 : parseInt(config[2]);
    col_ledger_credited = config === null ? 1 : parseInt(config[3]);
    col_ledger_debited = config === null ? 1 : parseInt(config[4]);
    col_ref_type = config === null ? 1 : parseInt(config[5]);
    col_ref_no = config === null ? 1 : parseInt(config[6]);
    col_inst_no = config === null ? 1 : parseInt(config[7]);
    col_amount = config === null ? 1 : parseInt(config[8]);
    col_note = config === null ? 1 : parseInt(config[9]);
    col_action = config === null ? 1 : parseInt(config[10]);

    let ledgers = <?= json_encode($ledgers) ?>;
    let masterList = [];
    let filteredList = [];
    let selectizeDrLedger;
    let selectizeCrLedger;

    $(document).ready(() => {        
        $('#DR_LEDGER_ID').selectize(setSelectizeOptions);
        $('#CR_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeDrLedger = $('#DR_LEDGER_ID')[0].selectize;
        selectizeCrLedger = $('#CR_LEDGER_ID')[0].selectize;
        setupFormKeyEvents("#create_receipt_form", "#submitbutton");
        
        // Auto-select ledger from URL parameter (Direct Action from Debtors List)
        const urlParams = new URLSearchParams(window.location.search);
        const ledgerId = urlParams.get('lid');
        const draftAmount = urlParams.get('amount');
        const draftMode = (urlParams.get('mode') || '').toLowerCase();
        const draftNote = urlParams.get('note');
        if (ledgerId || draftAmount || draftMode || draftNote) {
            const moneyGroupId = draftMode === 'bank' ? 13 : 16;
            const moneyLedger = ledgers.find(item => parseInt(item.CHILD_GROUP_ID) === moneyGroupId);
            if (ledgerId) {
                selectizeCrLedger.setValue(ledgerId);
            }
            if (moneyLedger) {
                selectizeDrLedger.setValue(String(moneyLedger.ID));
            }
            if (draftAmount) {
                $("#TOTAL_AMOUNT").val(draftAmount);
            }
            if (draftNote) {
                $("#NOTES").val(draftNote);
            }
            $("#create_update_offcanvas").offcanvas('show');
        }
        selectizeCrLedger = $('#CR_LEDGER_ID')[0].selectize;

        loadDataByDate();
        receipt();
        changeDrLedger();
        changeCrLedger();
        create_modal_open();

        save_dataset_column();
        changetabledata();
        setupAutoDateRefresh();

        selectizeDrLedger.on('change', changeDrLedger);
        selectizeCrLedger.on('change', changeCrLedger);

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            selectizeCrLedger.focus();
        });

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        $("#LEDGER_FILTER").on("change", function () {
            updateDataTable();
        });


        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });

        // Initialize reference type handling
        changeRefType();
    });

    // Handle Reference Type Changes
    const changeRefType = () => {
        const refType = $('#REF_TYPE').val();
        const $btnFetch = $('#btn_fetch_bills');
        const $refNo = $('#REF_NO');

        if (refType === 'Agst Ref') {
            $btnFetch.show();
            $refNo.prop('readonly', true).attr('placeholder', 'Click search to select bill');
        } else if (refType === 'New Ref') {
            $btnFetch.hide();
            $refNo.prop('readonly', false).attr('placeholder', 'Enter new reference number');
        } else {
            $btnFetch.hide();
            $refNo.prop('readonly', false).attr('placeholder', 'Optional reference');
        }
    };

    // Fetch Outstanding Bills for Selected Customer
    const fetchOutstandingBills = () => {
        const ledgerId = $('#CR_LEDGER_ID').val();

        if (!ledgerId) {
            toastr.warning('Please select a customer first');
            return;
        }

        $('#outstanding_bills_body').html('<tr><td colspan="4" class="text-center py-5"><i class="ti ti-loader rotate"></i> Loading...</td></tr>');
        const offcanvas = new bootstrap.Offcanvas(document.getElementById('billSelectionOffcanvas'));
        offcanvas.show();

        // Focus search box when sidebar opens
        setTimeout(() => $('#bill_search').focus(), 300);

        $.ajax({
            url: "/api/ledger/get_outstanding_bills",
            type: "POST",
            data: {LEDGER_ID: ledgerId},
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0) {
                    renderOutstandingBills(json.RS);
                } else {
                    $('#outstanding_bills_body').html('<tr><td colspan="4" class="text-center py-5 text-muted">No outstanding bills found</td></tr>');
                    $('#total_bills_count').text('0');
                }
            },
            error: () => {
                toastr.error('Failed to fetch bills');
                $('#outstanding_bills_body').html('<tr><td colspan="4" class="text-center py-5 text-danger">Error loading bills</td></tr>');
                $('#total_bills_count').text('0');
            }
        });
    };

    // Render Outstanding Bills in Sidebar
    let billsData = [];
    const renderOutstandingBills = (bills) => {
        billsData = bills; // Store for search
        let html = '';
        bills.forEach((bill, index) => {
            const date = moment(parseInt(bill.LONGDATE) * 1000).format('DD-MM-YYYY');
            const amount = parseFloat(bill.REF_BALANCE_TOTAL).toFixed(2);
            html += `
                <tr class="bill-row" data-index="${index}" data-bill-no="${bill.VCH_NO}" data-amount="${amount}" tabindex="0">
                    <td>${date}</td>
                    <td><strong>${bill.VCH_NO}</strong></td>
                    <td class="text-end"><strong>₹ ${amount}</strong></td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-primary" onclick="selectBill('${bill.VCH_NO}', ${amount})">
                            <i class="ti ti-check me-1"></i>Select
                        </button>
                    </td>
                </tr>
            `;
        });
        $('#outstanding_bills_body').html(html);
        $('#total_bills_count').text(bills.length);

        // Initialize keyboard navigation
        initBillKeyboardNav();
    };

    // Initialize Keyboard Navigation for Bills
    let currentBillIndex = -1;
    const initBillKeyboardNav = () => {
        const $rows = $('.bill-row');

        // Highlight first row by default
        if ($rows.length > 0) {
            currentBillIndex = 0;
            highlightBillRow(0);
        }

        // Search functionality
        $('#bill_search').off('keyup').on('keyup', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter') {
                e.preventDefault();
                if (e.key === 'ArrowDown') {
                    $('#outstanding_bills_body .bill-row').first().focus();
                    highlightBillRow(0);
                }
                return;
            }

            const searchTerm = $(this).val().toLowerCase();
            let visibleCount = 0;

            $('.bill-row').each(function () {
                const billNo = $(this).data('bill-no').toLowerCase();
                if (billNo.includes(searchTerm)) {
                    $(this).show();
                    visibleCount++;
                } else {
                    $(this).hide();
                }
            });

            $('#total_bills_count').text(visibleCount);
            currentBillIndex = -1;
        });

        // Arrow key navigation
        $(document).off('keydown.billnav').on('keydown.billnav', function (e) {
            const $visibleRows = $('.bill-row:visible');
            if ($visibleRows.length === 0)
                return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentBillIndex = Math.min(currentBillIndex + 1, $visibleRows.length - 1);
                highlightBillRow(currentBillIndex);
                scrollToRow(currentBillIndex);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentBillIndex = Math.max(currentBillIndex - 1, 0);
                highlightBillRow(currentBillIndex);
                scrollToRow(currentBillIndex);
            } else if (e.key === 'Enter' && currentBillIndex >= 0) {
                e.preventDefault();
                const $row = $visibleRows.eq(currentBillIndex);
                const billNo = $row.data('bill-no');
                const amount = $row.data('amount');
                selectBill(billNo, amount);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                bootstrap.Offcanvas.getInstance(document.getElementById('billSelectionOffcanvas')).hide();
            }
        });

        // Click to select row
        $rows.off('click').on('click', function () {
            const index = $('.bill-row:visible').index(this);
            currentBillIndex = index;
            highlightBillRow(index);
        });
    };

    // Highlight Bill Row
    const highlightBillRow = (index) => {
        $('.bill-row').removeClass('table-active bg-light');
        const $visibleRows = $('.bill-row:visible');
        if (index >= 0 && index < $visibleRows.length) {
            $visibleRows.eq(index).addClass('table-active bg-light');
        }
    };

    // Scroll to Row
    const scrollToRow = (index) => {
        const $visibleRows = $('.bill-row:visible');
        if (index >= 0 && index < $visibleRows.length) {
            const $row = $visibleRows.eq(index);
            const container = $('.table-responsive')[0];
            const rowTop = $row.position().top;
            const rowHeight = $row.outerHeight();
            const containerHeight = $(container).height();

            if (rowTop < 0) {
                container.scrollTop += rowTop;
            } else if (rowTop + rowHeight > containerHeight) {
                container.scrollTop += (rowTop + rowHeight - containerHeight);
            }
        }
    };

    // Select a Bill
    const selectBill = (billNo, amount) => {
        $('#REF_NO').val(billNo);
        $('#TOTAL_AMOUNT').val(amount).focus();
        bootstrap.Offcanvas.getInstance(document.getElementById('billSelectionOffcanvas')).hide();
        toastr.success(`Bill ${billNo} selected - ₹${amount}`);

        // Cleanup keyboard navigation
        $(document).off('keydown.billnav');
    };

    // Cleanup on sidebar close
    $('#billSelectionOffcanvas').on('hidden.bs.offcanvas', function () {
        $(document).off('keydown.billnav');
        $('#bill_search').val('');
        currentBillIndex = -1;
    });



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
                url: "/api/tbl_config/setdata/RECEIPT_LIST",
                type: 'POST',
                data: $("#table_columns").serialize(),
                datatype: "json",
                success: function (data) {
                    let resp = JSON.parse(data);
                    window.location.reload();
                }

            });
        });
    };


    const loadDataByDate = () => {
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
            url: '/api/acvoucher/datewise_report',
            type: 'POST',
            data: {
                START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "<?= voucherNames::RECEIPT ?>"
            },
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
                masterList = success > 0 ? json.RS : [];
                populateLedgerFilter();
                updateDataTable();
            }
        });
    };

    // 2. Add function to populate the Party filter dropdown
    function populateLedgerFilter() {
        const ledgerSet = new Set();
        masterList.forEach(row => {
            if (row.DR_LEDGER_NAME) ledgerSet.add(row.DR_LEDGER_NAME);
            if (row.CR_LEDGER_NAME) ledgerSet.add(row.CR_LEDGER_NAME);
        });
        const $ledgerFilter = $("#LEDGER_FILTER");
        $ledgerFilter.empty().append('<option value="">All Ledgers</option>');
        Array.from(ledgerSet).sort().forEach(name => {
            $ledgerFilter.append(`<option value="${name}">${name}</option>`);
        });
    }



    const updateDataTable = () => {
        let table = $(".datatable").DataTable();
        table.clear();

        // Get selected ledger from filter
        const selectedLedger = $("#LEDGER_FILTER").val();

        // Filter masterList by selected ledger if any
        filteredList = masterList;
        if (selectedLedger) {
            filteredList = masterList.filter(row => row.DR_LEDGER_NAME === selectedLedger || row.CR_LEDGER_NAME === selectedLedger);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let d = filteredList[i];
            let date = millisToDate(d.LONGDATE * 1000);

            let newRow = [];
            let alignments = [];

            if (col_sl === 1) {
                newRow.push(i + 1);
                alignments.push('text-center');
            }
            if (col_date === 1) {
                newRow.push(date);
                alignments.push('text-left');
            }
            if (col_vch_no === 1) {
                newRow.push(d.VCH_NO);
                alignments.push('text-left');
            }
            if (col_ledger_credited === 1) {
                newRow.push(d.CR_LEDGER_NAME);
                alignments.push('text-left');
            }
            if (col_ledger_debited === 1) {
                newRow.push(d.DR_LEDGER_NAME);
                alignments.push('text-left');
            }
            if (col_ref_type === 1) {
                newRow.push(d.REF_TYPE);
                alignments.push('text-left');
            }
            if (col_ref_no === 1) {
                newRow.push(d.REF_NO);
                alignments.push('text-left');
            }
            if (col_inst_no === 1) {
                newRow.push(d.INST_NO);
                alignments.push('text-left');
            }
            if (col_amount === 1) {
                newRow.push(parseFloat(d.TOTAL_AMOUNT).toFixed(2));
                alignments.push('text-end');
            }
            if (col_action === 1) {
                newRow.push(`
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_receipt_btn(${d.ID})">Edit Payment</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="print('${d.UUID}')">Print Receipt</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item confirm-text" onclick="delete_receipt(${d.ID})">Delete</a></li>
                    </ul>
                `);
                alignments.push('text-center');
            }

            let addedNode = table.row.add(newRow).draw(false).node();

            // Apply alignment classes
            $(addedNode).find('td').each(function (idx) {
                $(this).addClass(alignments[idx]);
            });

            if (col_note === 1 && d.NOTES && d.NOTES.trim() !== "") {
                const noteContent = `<strong>Note:</strong> ${d.NOTES}`;
                table.row(addedNode).child(noteContent, 'child-note-row').show();
            }
        }
        table.draw();

        // Update counters using filteredList
        const cashTotalAmount = filteredList.filter(item => item.DR_LEDGER_GROUP === "CASH IN HAND").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const bankTotalAmount = filteredList.filter(item => item.DR_LEDGER_GROUP === "BANK A/C").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const totalAmount = filteredList.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();

        let amounts = [filteredList.length, cashTotalAmount, bankTotalAmount, totalAmount];

        $('.counters').each(function (index) {
            $(this).attr('data-count', amounts[index]);
        });
        countersTimer();
    };

    const receipt = () => {
        $("#submitbutton").on("click", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#CR_LEDGER_ID")) {
                toastr.warning("Please select paid by account!", "Form validation");
                selectizeCrLedger.focus();
                return;
            }
            if (checkIsEmpty("#DR_LEDGER_ID")) {
                toastr.warning("Please select pay to name!", "Form validation");
                selectizeCrLedger.focus();
                return;
            }
            if ($("#DR_LEDGER_ID").val() === $("#CR_LEDGER_ID").val()) {
                toastr.warning("Debit and Credit Ledger cannot be the same!", "Form Validation");
                selectizeDrLedger.focus();
                return;
            }
            if (checkIsEmpty("#AMOUNT")) {
                toastr.warning("Amount is required!", "Form validation");
                $("#AMOUNT").focus();
                return;
            }
            $('#btnSubmit').prop('disabled', true);
            $.ajax({
                url: '/api/acvoucher/create',
                type: 'POST',
                data: $("#create_receipt_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let message = ($("#ID").val() > 0)
                                ? "Receipt updated successfully!"
                                : "Receipt created successfully!";

                        toastr.success(message, "Success");
                        $("#create_receipt_form")[0].reset();
                        selectizeCrLedger.setValue("");
                        selectizeDrLedger.setValue("");
                        $("#create_update_offcanvas").offcanvas('hide');
                        loadDataByDate();
                    } else {
                        toastr.error("Failed to create receipt. Please try again.", "Error");
                    }
                    $('#btnSubmit').prop('disabled', false); // Re-enable the button
                },
                error: (jqXHR, textStatus, errorThrown) => {
                    toastr.error("An error occurred while processing your request. Please try again.", "Error");
                    $('#btnSubmit').prop('disabled', false); // Re-enable the button
                }
            });
        });
    };

    const create_modal_open = () => {
        $(document).on("click", "#add_receipt", () => {
            $("#create_receipt_form")[0].reset();
            $("#COST_CENTER_ID").val(0);
            selectizeDrLedger.setValue("");
            selectizeCrLedger.setValue("");
            $("#create_update_offcanvas").offcanvas('show');
            setTimeout(() => {
                selectizeCrLedger.focus();
            }, 300);
        });
    };

    const update_receipt_btn = (id) => {
        let foundVoucher = masterList.find(voucher => parseInt(voucher.ID) === parseInt(id));
        if (foundVoucher) {
            $("#VCH_NO").val(foundVoucher.VCH_NO);
            $("#VCH_TYPE").val(foundVoucher.VCH_TYPE);
            $("#LONGDATE").val(millisToDate(foundVoucher.LONGDATE * 1000));
            selectizeDrLedger.setValue(foundVoucher.DR_LEDGER_ID);
            selectizeCrLedger.setValue(foundVoucher.CR_LEDGER_ID);
            $("#TOTAL_AMOUNT").val(parseFloat(foundVoucher.TOTAL_AMOUNT).toFixed());
            $("#GRAND_TOTAL").val(foundVoucher.GRAND_TOTAL);
            $("#TAX_AMOUNT").val(foundVoucher.TAX_AMOUNT);
            $("#COST_CENTER_ID").val(foundVoucher.COST_CENTER_ID || 0);
            $("#REF_TYPE").val(foundVoucher.REF_TYPE || "On Account");
            $("#REF_NO").val(foundVoucher.REF_NO || "");
            changeRefType();
            $("#NOTES").val(foundVoucher.NOTES);
            $("#ID").val(foundVoucher.ID);
            $("#TOTAL_AMOUNT").focus();
            $("#create_update_offcanvas").offcanvas('show');
            setTimeout(() => {
                selectizeCrLedger.focus();
            }, 300);
        }
    };


    const changeDrLedger = () => {
        if (checkIsEmpty("#DR_LEDGER_ID")) {
            $("#DR_LEDGER_GROUP").val("");
            $("#DR_CURRENT_BALANCE").val("");
            return;
        }
        let ledger = ledgers.find(item => item.ID === $("#DR_LEDGER_ID").val());
        if (ledger) {
            $("#DR_LEDGER_GROUP").val(ledger.CHILD_GROUP_NAME);
            let drcd = ledger.BALANCE >= 0 ? " Dr" : " Cr";
            $("#DR_CURRENT_BALANCE").val(Math.abs(ledger.BALANCE).toFixed(2) + drcd);
        }
    };

    const changeCrLedger = () => {
        if (checkIsEmpty("#CR_LEDGER_ID")) {
            $("#CR_LEDGER_GROUP").val("");
            $("#CR_CURRENT_BALANCE").val("");
            return;
        }
        let ledger = ledgers.find(item => item.ID === $("#CR_LEDGER_ID").val());
        if (ledger) {
            $("#CR_LEDGER_GROUP").val(ledger.CHILD_GROUP_NAME);
            let drcd = ledger.BALANCE >= 0 ? " Dr" : " Cr";
            $("#CR_CURRENT_BALANCE").val(Math.abs(ledger.BALANCE).toFixed(2) + drcd);
        }
    };

    const selectizeOptions = {
        onDropdownOpen: function () {
            var $options = $('.selectize-dropdown-content').find('.option');
            if ($options.length > 0) {
                $($options[0]).addClass('highlighted');
            }
        }
    };

    const generatePDF = () => {
        if (!masterList || masterList.length === 0) {
            alert("No data available to generate the report.");
            return;
        }

        var companyName = "<?= Session::getCompanyName() ?>";
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');

        const fromDate = document.getElementById('START_DATE').value;
        const toDate = document.getElementById('END_DATE').value;

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('RECEIPT LIST REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(18);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});

        const startY = 35;

        // Define columns for the payment list
        const columns = [
            {header: 'SL NO', dataKey: 'sl_no'},
            {header: 'Date', dataKey: 'date'},
            {header: 'Voucher No', dataKey: 'VCH_NO'},
            {header: 'DR Ledger', dataKey: 'DR_LEDGER_NAME'},
            {header: 'CR Ledger', dataKey: 'CR_LEDGER_NAME'},
            {header: 'Ref Type', dataKey: 'REF_TYPE'},
            {header: 'Ref No', dataKey: 'REF_NO'},
            {header: 'Inst No', dataKey: 'INST_NO'},
            {header: 'Amount', dataKey: 'TOTAL_AMOUNT'}
        ];

        // Map the rows based on the masterList
        const rows = masterList.map((item, index) => ({
                sl_no: index + 1,
                date: millisToDate(item.LONGDATE),
                VCH_NO: item.VCH_NO,
                DR_LEDGER_NAME: item.DR_LEDGER_NAME,
                CR_LEDGER_NAME: item.CR_LEDGER_NAME,
                REF_TYPE: item.REF_TYPE,
                REF_NO: item.REF_NO,
                INST_NO: item.INST_NO,
                AMOUNT: parseFloat(item.TOTAL_AMOUNT).toFixed(2)
            }));

        // Calculate total amount for payments
        const totalAmount = masterList.reduce((acc, item) => acc + parseFloat(item.AMOUNT), 0).toFixed(2);

        // Add the table to the PDF using autoTable
        doc.autoTable({
            head: [columns.map(col => col.header)],
            body: rows.map(row => Object.values(row)),
            startY: startY,
            styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]},
            theme: 'striped',
            headStyles: {fillColor: [221, 221, 221], textColor: 0},
            alternateRowStyles: {fillColor: [245, 245, 245]},
            foot: [['', '', '', '', '', '', '', 'Total', totalAmount]],
            footStyles: {fillColor: [245, 245, 245], textColor: 0, fontStyle: 'bold'}
        });

        // Save the generated PDF
        const fileName = `RECEIPT_LIST_REPORT_${fromDate}_to_${toDate}.pdf`;
        doc.save(fileName);
    }

    const exportTableToExcel = () => {
        const fromDate = $('#START_DATE').val();
        const toDate = $('#END_DATE').val();

        // Map masterList to create rows for the Excel file
        const rows = masterList.map((item, index) => ({
                'SL NO': index + 1,
                'Date': millisToDate(item.LONGDATE),
                'Voucher No': item.VCH_NO,
                'Debit Ledger': item.DR_LEDGER_NAME,
                'Credit Ledger': item.CR_LEDGER_NAME,
                'Reference Type': item.REF_TYPE,
                'Reference No': item.REF_NO,
                'Instrument No': item.INST_NO,
                'Amount': parseFloat(item.TOTAL_AMOUNT).toFixed(2)
            }));

        // Create worksheet from JSON data
        const worksheet = XLSX.utils.json_to_sheet(rows);

        // Calculate totals for the footer row
        const totalAmount = masterList.reduce((acc, item) => acc + parseFloat(item.AMOUNT), 0).toFixed(2);

        // Add footer row with totals to the worksheet
        XLSX.utils.sheet_add_aoa(worksheet, [
            ['Total', '', '', '', '', '', '', '', totalAmount]
        ], {origin: -1});

        // Create a new workbook and append the worksheet
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Receipt List Report");

        // Define the file name and download the Excel file
        const fileName = `RECEIPT_LIST_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

    const delete_receipt = (id) => {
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
                    url: "/api/acvoucher/remove/" + id, // URL remains the same if the endpoint is used for receipt deletion as well
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        'contentType': 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        let success = parseInt(json.SUCCESS);
                        if (success > 0) {
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The receipt has been deleted.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadDataByDate(); // Ensure this function updates the relevant data, possibly related to receipts
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the receipt.",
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
                            text: "There was an issue deleting the receipt.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The receipt is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };


    const datePickerToselectize = (main, child) => {

        $(`#${main}`).on('keydown', function (event) {
            if (event.keyCode === 13) { // 13 is the key code for Enter key
                event.preventDefault(); // Prevent default behavior (form submission)

                // Focus on the next text field
                let drLedgerSelectize = $(`#${child}`)[0].selectize;
                drLedgerSelectize.focus();
                drLedgerSelectize.open();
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




    const print = (id) => {
        window.open('/print_action/receipt/<?= Session::getCompanyUUID() ?>/' + id, "popupWindow", "width=1000,height=600,scrollbars=yes");
    };

    const share_document = (id) => {
        const loadingToast = toastr.info('Please wait, sending receipt to WhatsApp...', '', {
            timeOut: 0,
            extendedTimeOut: 0,
            closeButton: false
        });

        $.ajax({
            url: "/api/share_document/receipt_on_whatsapp",
            type: "POST",
            data: {ID: id},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                toastr.clear(loadingToast);

                let json = JSON.parse(resp);

                if (json.SUCCESS === 1) {
                    toastr.success('Receipt shared successfully on WhatsApp!', 'Success');
                } else {
                    let errorMessage = 'Failed to share receipt';

                    if (json.MASSAGE === "NO_PHONE_NUMBER") {
                        errorMessage = 'Customer phone number not found';
                    } else if (json.MASSAGE === "RECORD_NOT_FOUND") {
                        errorMessage = 'Receipt record not found';
                    } else if (json.MASSAGE === "UNAUTHORIZED") {
                        errorMessage = 'Unauthorized access';
                    } else if (json.MASSAGE === "TXN_FAILED") {
                        errorMessage = 'Transaction failed while sending WhatsApp message';
                    }

                    toastr.error(errorMessage, 'Error');
                }
            },
            error: (xhr, status, error) => {
                toastr.clear(loadingToast);

                console.error(xhr.responseText);
                toastr.error('An error occurred while processing your request', 'Server Error');
            }
        });
    };

</script>
