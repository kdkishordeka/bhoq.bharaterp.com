<?php
$ledgers = $data["ledgers"];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<style>
    /* Table Cell Styling for Inputs */
    #journal_entry_table td {
        padding: 0 !important;
        vertical-align: middle;
    }
    #journal_entry_table .form-control, 
    #journal_entry_table .form-select {
        border: 1px solid transparent !important;
        box-shadow: none !important;
        background-color: transparent !important;
        border-radius: 0 !important;
        height: 100%;
        padding: 8px 10px;
        transition: all 0.2s ease;
    }
    #journal_entry_table .form-control:focus, 
    #journal_entry_table .form-select:focus {
        border-bottom: 2px solid #6c5ffc !important;
        background-color: #f8f9fa !important;
    }

    /* Selectize Styling */
    #journal_entry_table .selectize-input {
        border: 1px solid transparent !important;
        box-shadow: none !important;
        background-color: transparent !important;
        border-radius: 0 !important;
        padding: 8px 10px !important;
        transition: all 0.2s ease;
    }
    #journal_entry_table .selectize-input.focus {
        border-bottom: 2px solid #6c5ffc !important;
        box-shadow: none !important;
        background-color: #f8f9fa !important;
    }
    #journal_entry_table .selectize-control.single .selectize-input:after {
        border-color: #888 transparent transparent transparent;
    }

    /* Total Row Styling */
    #journal_entry_table tfoot input {
        font-weight: bold;
        font-size: 1.1em;
    }
    #journal_entry_table tfoot input.unbalanced {
        background-color: #fff3cd !important;
        border-bottom: 2px solid #ffc107 !important;
    }
    #journal_entry_table tfoot input.balanced {
        background-color: #d1e7dd !important;
        border-bottom: 2px solid #198754 !important;
    }

    /* Keyboard Shortcuts Hint */
    .keyboard-hints {
        position: absolute;
        top: 10px;
        right: 60px;
        background: rgba(0,0,0,0.7);
        color: white;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 11px;
        z-index: 1;
    }
    .keyboard-hints kbd {
        padding: 2px 6px;
        font-size: 10px;
        margin: 0 2px;
    }
</style>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding-left: 24px; padding-right: 24px; padding-top: 24px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Journal Report</h4>
                    <h6>Manage your Journal Report</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>

            <?php if (UserSettings::canCreate(UserSettings::JOURNAL)) { ?>
                <div class="page-btn">
                    <a href="/account/journal" class="btn btn-secondary me-2"><i class="ti ti-arrow-left me-1"></i>Single-Line</a>
                    <a href="javascript:void(0);" class="btn btn-primary" id="add_journal"><i class="ti ti-circle-plus me-1"></i>Add New</a>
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
        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-lg-10">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Choose Date </label>
                                    <div class="input-icon-start position-relative">
                                        <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy">
                                        <span class="input-icon-left">
                                            <i class="ti ti-calendar"></i>
                                        </span>
                                    </div>
                                </div>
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
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Vch No</span>
                                                    <input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                                    <label for="option1" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Vch Date</span>
                                                    <input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                                    <label for="option2" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Note</span>
                                                    <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                                    <label for="option3" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Debit Ledger</span>
                                                    <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                                    <label for="option4" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Credit Ledger</span>
                                                    <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                                    <label for="option5" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Ref Type</span>
                                                    <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                                    <label for="option6" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Ref No</span>
                                                    <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                                    <label for="option7" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Insta No</span>
                                                    <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                                    <label for="option8" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Amount</span>
                                                    <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                                    <label for="option9" class="checktoggle">	</label>
                                                </div>
                                            </li>
                                            <li>
                                                <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                                    <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Action</span>
                                                    <input type="checkbox" id="option10" name="10" data-column="10" class="check" <?= checked(10, $report_config) ?>>
                                                    <label for="option10" class="checktoggle">	</label>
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
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th>Sl No</th>
                                <th>Date</th>
                                <th>Vch No</th>
                                <th>Ledger A/C (Debited to)</th>
                                <th>Legder A/C (Credited by)</th>
                                <th>REF. TYPE</th>
                                <th>REF. NO.</th>
                                <th>INST NO.</th>
                                <th class="text-end">Amount</th>
                                <th class="no-sort">Action</th>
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
<form id="create_journal_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas" style="width: 80% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Journal</h3>
                <p class="text-light">Add new Journal or modify existing ones easily.</p>
            </div>
            <div class="keyboard-hints">
                <kbd>Enter</kbd> Next Field | <kbd>Tab</kbd> Navigate | <kbd>Ctrl+Enter</kbd> Submit | <kbd>Del</kbd> Remove Row
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>    
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Voucher No :</label>
                        <input type="text" id="VCH_NO" value="2024-25/1" class="form-control" readonly/>
                        <input type="hidden" <?= Session::getTextFieldValue("VCH_TYPE", NULL) ?> value="<?= voucherNames::JOURNAL ?>"/>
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
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="journal_entry_table">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 100px;">Dr/Cr</th>
                                    <th>Ledger</th>
                                    <th style="width: 150px;">Debit</th>
                                    <th style="width: 150px;">Credit</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="journal_rows">
                                <!-- Dynamic Rows -->
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-end fw-bold">Total</td>
                                    <td><input type="number" id="total_dr" class="form-control text-end" readonly value="0.00"></td>
                                    <td><input type="number" id="total_cr" class="form-control text-end" readonly value="0.00"></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                        <button type="button" class="btn btn-sm btn-secondary mt-2" onclick="addJournalRow()"><i class="ti ti-plus"></i> Add Row</button>
                    </div>
                </div>

                <input type="hidden" name="ENTRIES" id="ENTRIES_JSON">

                <div class="col-12 mt-3">
                    <div class="input-blocks">
                        <label>Note :</label>
                        <input type="text" <?= Session::getTextFieldValue("NOTES", NULL) ?> class="form-control" placeholder="Enter narration">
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

<?php require view_path . "/global/footer.php"; ?>
<script>
    let ledgers = <?= json_encode($ledgers) ?>;
    let masterList = [];
    let selectizeDrLedger;
    let selectizeCrLedger;

    $(document).ready(() => {
        // setupFormKeyEvents("#create_journal_form", "#submitbutton");
        // Removed selectize setup for single inputs
        loadDataByDate();
        journal();
        // changeDrLedger();
        // changeCrLedger();
        create_modal_open();

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            // Maybe focus first row
        });

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });
    });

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
        $.ajax({
            url: '/api/acvoucher/datewise_report/',
            type: 'POST',
            data: {START_DATE: array[0],
                END_DATE: array[1], VCH_TYPE: "<?= voucherNames::JOURNAL ?>"},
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
                updateDataTable();
            }
        });
    }
    ;

    function updateDataTable() {
        let table = $(".datatable").DataTable();
        table.clear();

        for (let i = 0; i < masterList.length; i++) {
            let d = masterList[i];
            let date = millisToDate(d.LONGDATE * 1000);

            let newRow = [
                i + 1,
                date,
                d.VCH_NO,
                d.DR_LEDGER_NAME,
                d.CR_LEDGER_NAME,
                d.REF_TYPE,
                d.REF_NO,
                d.INST_NO,
                parseFloat(d.TOTAL_AMOUNT).toFixed(2),
                `<a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item">Print Journal</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_journal_btn(${d.ID})">Edit Journal</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item confirm-text" onclick="delete_journal(${d.ID})">Delete</a></li>
                    </ul>`
            ];

            let addedNode = table.row.add(newRow).draw(false).node();

            if (1 === 1 && d.PARTICULARS && d.PARTICULARS.trim() !== "") {
                const noteContent = `
                    <div class="note-row">
                        <td colspan="${newRow.length + (1 === 1 ? 1 : 0)}" class="text-left">
                            <strong>Note:</strong> ${d.PARTICULARS}
                        </td>
                    </div>`;

                table.row(addedNode).child(noteContent).show();
            }

            let colIndex = 0;
            $(addedNode).find('td').eq(colIndex++).addClass('text-center');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-left');
            $(addedNode).find('td').eq(colIndex++).addClass('text-end');
            $(addedNode).find('td').eq(colIndex++).addClass('text-end');
            $(addedNode).find('td').eq(colIndex).addClass('text-center');

            $(addedNode).on('dblclick', function () {
                rowClicked(d.ID);
            });
        }
        table.draw();

        const cashTotalAmount = masterList.filter(item => item.CR_LEDGER_GROUP === "CASH IN HAND").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const bankTotalAmount = masterList.filter(item => item.CR_LEDGER_GROUP === "BANK A/C").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const totalAmount = masterList.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();

        let amounts = [masterList.length, cashTotalAmount, bankTotalAmount, totalAmount];

        $('.counters').each(function (index) {
            $(this).attr('data-count', amounts[index]);
        });
        countersTimer();

    }
    ;

    function create_modal_open() {
        $(document).on("click", "#add_journal", () => {
            $("#create_journal_form")[0].reset();
            $('#journal_rows').empty();
            // Add initial rows: 1 Dr, 1 Cr
            addJournalRow('Dr');
            addJournalRow('Cr');
            $("#ID").val("0");
            $("#create_update_offcanvas").offcanvas('show');
        });
    }
    ;

    function update_journal_btn(id) {
        // Show loading state
        toastr.info('Loading voucher details...', 'Please wait', {
            timeOut: 0,
            extendedTimeOut: 0,
            closeButton: false,
            tapToDismiss: false
        });

        // Fetch full voucher details including all line items via API
        $.ajax({
            url: '/api/acvoucher/get_voucher_details',
            type: 'POST',
            data: {ID: id},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: function (resp) {
                toastr.clear(); // Clear loading message

                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    let master = json.MASTER;
                    let items = json.ITEMS;

                    // Populate master fields
                    $("#VCH_NO").val(master.VCH_NO);
                    $("#VCH_TYPE").val(master.VCH_TYPE);
                    $("#LONGDATE").val(millisToDate(master.LONGDATE * 1000));
                    $("#NOTES").val(master.NOTES);
                    $("#ID").val(master.ID);

                    // Clear and reconstruct rows from items
                    $('#journal_rows').empty();

                    if (items && items.length > 0) {
                        // Multi-line voucher - load all items
                        items.forEach(function (item) {
                            let type = item.CRDR === 'DR' ? 'Dr' : 'Cr';
                            let amount = item.CRDR === 'DR' ? parseFloat(item.DEBIT) : parseFloat(item.CREDIT);
                            addJournalRow(type, item.LEDGER_ID_AC, amount);
                        });
                        toastr.success(`Loaded ${items.length} line items`, 'Success');
                    } else {
                        // Fallback: No items found, add default 2 rows
                        addJournalRow('Dr');
                        addJournalRow('Cr');
                        toastr.warning('No items found, using default template', 'Warning');
                    }

                    calcTotals();
                    $("#create_update_offcanvas").offcanvas('show');
                } else {
                    toastr.error('Failed to load voucher details', 'Error');
                }
            },
            error: function () {
                toastr.clear();
                toastr.error('Error fetching voucher details', 'Error');
            }
        });
    }
    ;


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

    function journal() {
        $(document).on("click", '#submitbutton', (e) => {
            e.preventDefault();

            // Serialize table rows
            let rows = [];
            let totalDr = 0;
            let totalCr = 0;
            let isValid = true;

            $('#journal_rows tr').each(function () {
                let drcr = $(this).find('.drcr-select').val();
                let ledgerId = $(this).find('.ledger-select').val();
                let drAmt = parseFloat($(this).find('.dr-input').val()) || 0;
                let crAmt = parseFloat($(this).find('.cr-input').val()) || 0;

                if (ledgerId === "") {
                    toastr.warning("Please select a ledger for all rows");
                    isValid = false;
                    return false;
                }

                if (drcr === "Dr") {
                    if (drAmt <= 0) {
                        toastr.warning("Debit amount required for Dr row");
                        isValid = false;
                        return false;
                    }
                    totalDr += drAmt;
                } else {
                    if (crAmt <= 0) {
                        toastr.warning("Credit amount required for Cr row");
                        isValid = false;
                        return false;
                    }
                    totalCr += crAmt;
                }

                rows.push({
                    type: drcr,
                    ledger_id: ledgerId,
                    amount: drcr === "Dr" ? drAmt : crAmt
                });
            });

            if (!isValid)
                return;

            if (rows.length < 2) {
                toastr.warning("At least 2 entries are required!");
                return;
            }

            if (Math.abs(totalDr - totalCr) > 0.01) {
                toastr.warning(`Total Debit (${totalDr}) must equal Total Credit (${totalCr})!`, "Mismatch");
                return;
            }

            $('#ENTRIES_JSON').val(JSON.stringify(rows));
            // Set TOTAL_AMOUNT for display purposes/legacy
            $('#TOTAL_AMOUNT').val(totalDr); // Or totalCr

            $('#submitbutton').prop('disabled', true);
            $.ajax({
                url: '/api/acvoucher/create',
                type: 'POST',
                data: $("#create_journal_form").serialize(),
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
                                ? "Journal updated successfully!"
                                : "Journal created successfully!";

                        toastr.success(message, "Success");

                        $("#create_journal_form")[0].reset();
                        $('#journal_rows').empty();
                        addJournalRow('Dr');
                        addJournalRow('Cr');

                        $("#create_update_offcanvas").offcanvas('hide');
                        loadDataByDate();
                    } else {
                        toastr.error("Failed to create journal. Please try again.", "Error");
                    }
                    $('#submitbutton').prop('disabled', false); // Re-enable the button
                },
                error: (jqXHR, textStatus, errorThrown) => {
                    toastr.error("An error occurred while processing your request. Please try again.", "Error");
                    $('#submitbutton').prop('disabled', false); // Re-enable the button
                }
            });
        });
    }
    ;

    // JS Functions for Dynamic Table
    function addJournalRow(defaultType = 'Dr', defaultLedger = '', defaultAmt = '') {
        let typeOptions = `<option value="Dr" ${defaultType === 'Dr' ? 'selected' : ''}>Dr</option>
                           <option value="Cr" ${defaultType === 'Cr' ? 'selected' : ''}>Cr</option>`;

        let ledgerOptions = '<option value="">Select Ledger</option>';
        ledgers.forEach(l => {
            ledgerOptions += `<option value="${l.ID}">${l.LEDGER_NAME}</option>`;
        });

        let row = `
            <tr>
                <td>
                    <select class="form-select drcr-select" onchange="handleTypeChange(this)">
                        ${typeOptions}
                    </select>
                </td>
                <td>
                    <select class="form-control select ledger-select">
                        ${ledgerOptions}
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control text-end dr-input" step="0.01" onkeyup="calcTotals()" ${defaultType === 'Cr' ? 'readonly' : ''} value="${defaultType === 'Dr' ? defaultAmt : ''}">
                </td>
                <td>
                    <input type="number" class="form-control text-end cr-input" step="0.01" onkeyup="calcTotals()" ${defaultType === 'Dr' ? 'readonly' : ''} value="${defaultType === 'Cr' ? defaultAmt : ''}">
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger io-btn" onclick="$(this).closest('tr').remove(); calcTotals();"><i class="ti ti-trash"></i></button>
                </td>
            </tr>
        `;
        $('#journal_rows').append(row);

        // Initialize Selectize
        let $select = $('#journal_rows tr:last .ledger-select').selectize({
            onChange: function (value) {
                // Optional: Auto-focus next field on selection?
                // For now, let Enter key handle navigation to keep control
            }
        });

        if (defaultLedger) {
            $select[0].selectize.setValue(defaultLedger);
        }

        // Auto-focus logic for new row (if not default load)
        if (!defaultLedger && !defaultAmt) {
            $('#journal_rows tr:last .drcr-select').focus();
    }
    }

    // Keyboard Navigation Logic
    $(document).on('keydown', '#journal_rows input, #journal_rows select, .selectize-input', function (e) {
        let $el = $(this);
        let $tr = $el.closest('tr');

        // Delete key to remove row (if more than 2 rows exist)
        if (e.key === 'Delete' && e.ctrlKey) {
            e.preventDefault();
            if ($('#journal_rows tr').length > 2) {
                $tr.remove();
                calcTotals();
                toastr.info('Row removed', 'Info');
            } else {
                toastr.warning('At least 2 rows required', 'Warning');
            }
            return;
        }

        if (e.key === 'Enter') {
            e.preventDefault();

            // Handle Type Select
            if ($el.hasClass('drcr-select')) {
                let selectize = $tr.find('.selectize-control').find('input');
                if (selectize.length)
                    selectize.focus();
            }

            // Handle Selectize (Ledger)
            // Note: Selectize input usually handles Enter to select item. 
            // We might need to listen to 'change' or check if dropdown is closed.
            // If checking specifically on the input wrapped by selectize:
            if ($el.closest('.selectize-control').length) {
                // Assuming selection is made, move to Amount
                let type = $tr.find('.drcr-select').val();
                if (type === 'Dr') {
                    $tr.find('.dr-input').removeAttr('readonly').focus();
                } else {
                    $tr.find('.cr-input').removeAttr('readonly').focus();
                }
            }

            // Handle Amount Inputs
            if ($el.hasClass('dr-input') || $el.hasClass('cr-input')) {
                // If it's the last row, add new row
                if ($tr.is(':last-child')) {
                    // Auto-guess next type? Usually opposite of previous if balancing? 
                    // Or just default Dr. Let's default to Cr if prev was Dr and unbalanced?
                    // Simple for now: just add row.
                    addJournalRow();
                } else {
                    // Move to next row
                    $tr.next().find('.drcr-select').focus();
                }
            }
        }
    });

    function handleTypeChange(select) {
        let row = $(select).closest('tr');
        let type = $(select).val();
        if (type === 'Dr') {
            row.find('.dr-input').prop('readonly', false);
            row.find('.cr-input').prop('readonly', true).val('');
        } else {
            row.find('.dr-input').prop('readonly', true).val('');
            row.find('.cr-input').prop('readonly', false);
        }
        calcTotals();
    }

    function calcTotals() {
        let tDr = 0;
        let tCr = 0;
        $('.dr-input').each(function () {
            tDr += parseFloat($(this).val()) || 0;
        });
        $('.cr-input').each(function () {
            tCr += parseFloat($(this).val()) || 0;
        });
        $('#total_dr').val(tDr.toFixed(2));
        $('#total_cr').val(tCr.toFixed(2));

        // Visual feedback for balance
        let diff = Math.abs(tDr - tCr);
        if (diff < 0.01 && tDr > 0) {
            $('#total_dr, #total_cr').removeClass('unbalanced').addClass('balanced');
        } else if (tDr > 0 || tCr > 0) {
            $('#total_dr, #total_cr').removeClass('balanced').addClass('unbalanced');
        } else {
            $('#total_dr, #total_cr').removeClass('balanced unbalanced');
        }
    }

    // Global keyboard shortcuts
    $(document).on('keydown', function (e) {
        // Ctrl+Enter to submit
        if (e.ctrlKey && e.key === 'Enter') {
            if ($('#create_update_offcanvas').hasClass('show')) {
                e.preventDefault();
                $('#submitbutton').click();
            }
        }
    });

    function generatePDF() {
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
        doc.text('JOURNAL LIST REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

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
            {header: 'Amount', dataKey: 'AMOUNT'}
        ];

        // Map the rows based on the masterList
        const rows = masterList.map((item, index) => ({
                sl_no: index + 1,
                date: longDateFormat(item.LONGDATE),
                VCH_NO: item.VCH_NO,
                DR_LEDGER_NAME: item.DR_LEDGER_NAME,
                CR_LEDGER_NAME: item.CR_LEDGER_NAME,
                REF_TYPE: item.REF_TYPE,
                REF_NO: item.REF_NO,
                INST_NO: item.INST_NO,
                AMOUNT: parseFloat(item.AMOUNT).toFixed(2)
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
        const fileName = `JOURNAL_LIST_REPORT_${fromDate}_to_${toDate}.pdf`;
        doc.save(fileName);
    }

    function exportTableToExcel() {
        const fromDate = $('#START_DATE').val();
        const toDate = $('#END_DATE').val();

        // Map masterList to create rows for the Excel file
        const rows = masterList.map((item, index) => ({
                'SL NO': index + 1,
                'Date': longDateFormat(item.LONGDATE),
                'Voucher No': item.VCH_NO,
                'Debit Ledger': item.DR_LEDGER_NAME,
                'Credit Ledger': item.CR_LEDGER_NAME,
                'Reference Type': item.REF_TYPE,
                'Reference No': item.REF_NO,
                'Instrument No': item.INST_NO,
                'Amount': parseFloat(item.AMOUNT).toFixed(2)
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
        XLSX.utils.book_append_sheet(workbook, worksheet, "Journal List Report");

        // Define the file name and download the Excel file
        const fileName = `JOURNAL_LIST_REPORT_${fromDate}_to_${toDate}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

    function delete_journal(id) {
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
                    url: "/api/acvoucher/remove/" + id, // URL remains the same if the endpoint is used for journal deletion as well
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
                                text: "The journal has been deleted.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadDataByDate(); // Ensure this function updates the relevant data, possibly related to journals
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deleting the journal.",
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
                            text: "There was an issue deleting the journal.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The journal is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    }

    const datePickerToselectize = (main, child) => {

        $(`#${main}`).on('keydown', function (event) {
            if (event.keyCode === 13) {
                event.preventDefault();

                let drLedgerSelectize = $(`#${child}`)[0].selectize;
                drLedgerSelectize.focus();
                drLedgerSelectize.open();
            }
        });
    };

    const millisToDate = (longDate) => {
        if (isNaN(longDate) || typeof longDate !== 'number') {
            return "00-00-0000";
        }

        var date = new Date(longDate);

        if (isNaN(date.getTime())) {
            return "00-00-0000";
        }

        var day = ("0" + date.getDate()).slice(-2);
        var month = ("0" + (date.getMonth() + 1)).slice(-2);
        var year = date.getFullYear();

        var formattedDate = day + '-' + month + '-' + year;

        return formattedDate;
    };
</script>




