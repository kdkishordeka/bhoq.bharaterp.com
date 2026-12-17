<?php
$ledgers = $data["ledgers"];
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
                    <!--<a href="/account/journal_multiline" class="btn btn-secondary me-2"><i class="ti ti-list-details me-1"></i>Multi-Line</a>-->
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
                                                "Ledger A/C (Debited to)",
                                                "Legder A/C (Credited by)",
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
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas" style="width: 60% !important;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Journal</h3>
                <p class="text-light">Add new Journal or modify existing ones easily.</p>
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
                    <div class="input-blocks">
                        <label>Pay To | Dr</label>
                        <select <?= Session::getTextFieldValue("DR_LEDGER_ID", NULL) ?>>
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
                <?php }
                ?>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Paid By | Cr</label>
                        <select <?= Session::getTextFieldValue("CR_LEDGER_ID", NULL) ?>>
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
                <?php } if (settings::getSetting(settings::SIMPLE_ENTRY_ACCOUNTS)) {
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
                        <label>Ref Type :</label>
                        <select class="form-control" name="REF_TYPE" id="REF_TYPE">
                            <option value="">N/A</option>
                            <option value="New Ref">New Ref</option>
                            <option value="Agst Ref">Agst Ref</option>
                            <option value="Advance">Advance</option>
                            <option value="On Account">On Account</option>
                        </select>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Ref No :</label>
                        <input type="text" class="form-control" name="REF_NO" id="REF_NO">
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Note :</label>
                        <input type="text" <?= Session::getTextFieldValue("NOTES", NULL) ?> class="form-control">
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
    let filteredList = [];
    let selectizeDrLedger;
    let selectizeCrLedger;
    $(document).ready(() => {
        $('#DR_LEDGER_ID').selectize(setSelectizeOptions);
        $('#CR_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeDrLedger = $('#DR_LEDGER_ID')[0].selectize;
        selectizeCrLedger = $('#CR_LEDGER_ID')[0].selectize;
        setupFormKeyEvents("#create_journal_form", "#submitbutton");

        loadDataByDate();
        journal();
        changeDrLedger();
        changeCrLedger();
        create_modal_open();

        selectizeDrLedger.on('change', changeDrLedger);
        selectizeCrLedger.on('change', changeCrLedger);

        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            selectizeDrLedger.focus();
        });

        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        setupAutoDateRefresh();
        $("#LEDGER_FILTER").on("change", function () {
            updateDataTable();
        });
    });

    function setupAutoDateRefresh() {
        let debounceTimer;
        $("#DURATION_DATE").on('change input blur', function () {
            const dateRange = $(this).val();
            clearTimeout(debounceTimer);
            if (dateRange && dateRange.includes(' - ')) {
                debounceTimer = setTimeout(function () {
                    loadDataByDate();
                }, 500);
            }
        });

        $("#DURATION_DATE").on('apply.daterangepicker', function (ev, picker) {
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
        $.ajax({
            url: '/api/acvoucher/datewise_report',
            type: 'POST',
            data: {START_DATE: array[0],
                END_DATE: array[1],
                VCH_TYPE: "<?= voucherNames::JOURNAL ?>"},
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
    }

    const populateLedgerFilter = () => {
        const ledgerSet = new Set();
        masterList.forEach(row => {
            if (row.DR_LEDGER_NAME)
                ledgerSet.add(row.DR_LEDGER_NAME);
            if (row.CR_LEDGER_NAME)
                ledgerSet.add(row.CR_LEDGER_NAME);
        });
        const $ledgerFilter = $("#LEDGER_FILTER");
        const currentSelection = $ledgerFilter.val();
        $ledgerFilter.empty().append('<option value="">All Ledgers</option>');
        Array.from(ledgerSet).sort().forEach(name => {
            $ledgerFilter.append(`<option value="${name}">${name}</option>`);
        });
        $ledgerFilter.val(currentSelection);
    };

    function updateDataTable() {
        let table = $(".datatable").DataTable();
        table.clear();

        const selectedLedger = $("#LEDGER_FILTER").val();
        filteredList = masterList;
        if (selectedLedger) {
            filteredList = masterList.filter(row => row.DR_LEDGER_NAME === selectedLedger || row.CR_LEDGER_NAME === selectedLedger);
        }

        for (let i = 0; i < filteredList.length; i++) {
            let d = filteredList[i];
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

        const cashTotalAmount = filteredList.filter(item => item.CR_LEDGER_GROUP === "CASH IN HAND").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const bankTotalAmount = filteredList.filter(item => item.CR_LEDGER_GROUP === "BANK A/C").reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();
        const totalAmount = filteredList.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0).toFixed();

        let amounts = [filteredList.length, cashTotalAmount, bankTotalAmount, totalAmount];

        $('.counters').each(function (index) {
            $(this).attr('data-count', amounts[index]);
        });
        countersTimer();

    }
    ;

    function create_modal_open() {
        $(document).on("click", "#add_journal", () => {
            $("#create_journal_form")[0].reset();
            selectizeDrLedger.setValue("");
            selectizeCrLedger.setValue("");

            $("#create_update_offcanvas").offcanvas('show');
            $("#ID").val("0");
        });
    }
    ;

    function update_journal_btn(id) {
        let foundVoucher = masterList.find(voucher => parseInt(voucher.ID) === parseInt(id));
        if (foundVoucher) {
            $("#VCH_NO").val(foundVoucher.VCH_NO);
            $("#VCH_TYPE").val(foundVoucher.VCH_TYPE);
            $("#LONGDATE").val(millisToDate(foundVoucher.LONGDATE * 1000));
            selectizeDrLedger.setValue(foundVoucher.DR_LEDGER_ID);
            selectizeCrLedger.setValue(foundVoucher.CR_LEDGER_ID);
            $("#TOTAL_AMOUNT").val(parseFloat(foundVoucher.TOTAL_AMOUNT).toFixed());
            $("#REF_TYPE").val(foundVoucher.REF_TYPE);
            $("#REF_NO").val(foundVoucher.REF_NO);
            $("#NOTES").val(foundVoucher.NOTES);
            $("#ID").val(foundVoucher.ID);

            $("#create_update_offcanvas").offcanvas('show');
        }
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
            if (checkIsEmpty("#DR_LEDGER_ID")) {
                toastr.warning("Please select pay to name!", "Form validation");

                return;
            }
            if (checkIsEmpty("#CR_LEDGER_ID")) {
                toastr.warning("Please select paid by account!", "Form validation");
                return;
            }
            if ($("#DR_LEDGER_ID").val() === $("#CR_LEDGER_ID").val()) {
                toastr.warning("Debit and Credit Ledger cannot be the same!", "Form Validation");
                return;
            }
            if (checkIsEmpty("#TOTAL_AMOUNT")) {
                toastr.warning("Amount is required!", "Form validation");
                return;
            }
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
                        selectizeCrLedger.setValue("");
                        selectizeDrLedger.setValue("");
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




