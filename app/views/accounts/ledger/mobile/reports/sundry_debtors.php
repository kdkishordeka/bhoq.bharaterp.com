<?php
$states = $data["states"];
$lgl = $data["ledger_groups"];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>
<style>
    /* Base Mobile-First Styles */


    .page-title { margin-bottom: 10px; }
    .page-title h4 { font-size: 18px; font-weight: 700; margin: 0 0 4px 0; color: #1a1a1a; }
    .page-title h6 { font-size: 13px; color: #6c757d; margin: 0; font-weight: 400; }

    .table-top-head { display: flex; list-style: none; padding: 0; margin: 0; gap: 8px; }
    .table-top-head li a {
        width: 32px; height: 32px; background: #f8f9fa; border-radius: 6px;
        display: flex; align-items: center; justify-content: center; transition: all 0.2s;
    }
    .table-top-head li a:active { background: #e9ecef; transform: scale(0.95); }
    .table-top-head li a img { width: 16px; height: 16px; }



    /* Filter Card */
    .card.no-search { margin: 0 !important; border-radius: 0 !important; border: none; box-shadow: none; }
    .card-header { background: #fff; border-bottom: 1px solid #e9ecef; padding: 10px !important; }

    .card-header .form-label { font-size: 13px; font-weight: 600; color: #495057; margin-bottom: 6px; }
    .card-header .form-control, .card-header .form-select { height: 44px; border-radius: 8px; border: 1px solid #dee2e6; font-size: 14px; padding: 0 12px; }

    /* Layout Box */
    .layout-hide-box { position: relative; display: inline-block; }
    .layout-box { width: 32px; height: 32px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; }

    .btn { height: 44px; border-radius: 8px; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: center; border: none; transition: all 0.2s; }
    .btn-submit { background: #28a745; color: #fff; }

    /* List View Styles */
    .mobile-list-view { display: block; width: 100%; }
    .mobile-list-item { 
        background: #fff; padding: 10px; 
        box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
        border-top: 3px solid #2D0160; 
        margin-bottom: 4px; 
        cursor: pointer;
    }

    .list-item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
    .item-name { font-size: 15px; font-weight: 700; color: #1a1a1a; flex: 1; }
    .serial-number { font-size: 12px; color: #6c757d; background: #f8f9fa; padding: 4px 10px; border-radius: 6px; font-weight: 600; }

    .list-item-details { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px; text-transform: uppercase; }
    .detail-value { font-size: 13px; font-weight: 600; color: #1a1a1a; }

    /* Empty State */
    .empty-state { text-align: center; padding: 48px 24px; color: #6c757d; }

    /* Custom class for full screen offcanvas */
    .offcanvas-fullscreen {
        width: 100vw !important;
        border-left: none !important;
    }

    @media (min-width: 768px) {
        .summary-list { grid-template-columns: repeat(4, 1fr); }
        .list-item-details { grid-template-columns: repeat(6, 1fr); }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px;">
        <div class="summary-card-wrapper">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <div class="page-title"><h4>Sundry Debtors List</h4></div>
                <ul class="table-top-head">
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" href="javascript:void(0);" onclick="generatePDF()">
                            <img src="/assets/img/icons/pdf.svg" alt="img">
                        </a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" href="javascript:void(0);" onclick="exportTableToExcel()">
                            <img src="/assets/img/icons/excel.svg" alt="img">
                        </a>
                    </li>
                    <li class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" style="color:#6c757d; width: 16px;"></i></a>
                        <form id="table_columns">
                            <div class="layout-drop-item card">
                                <ul id="sortable-columns">
                                    <?php
                                    $columns = [
                                        "Serial No", "Image", "Ledger Name", "Alias", "Group",
                                        "Debit", "Credit", "Balance", "Outstanding", "Cr/Dr", "Action"
                                    ];
                                    foreach ($columns as $index => $label) {
                                        ?>
                                        <li class="sortable-item">
                                            <div class="status-toggle d-flex justify-content-between align-items-center">
                                                <span><?= htmlspecialchars($label) ?></span>
                                                <input type="checkbox" id="option<?= $index ?>" name="<?= $index ?>" class="check" <?= checked($index, $report_config) ?>>
                                                <label for="option<?= $index ?>" class="checktoggle"></label>
                                            </div>
                                        </li>
                                    <?php } ?>
                                    <li><button type="submit" class="btn btn-submit w-100" id="btn_column_datasets" style="background: #28a745; color: #fff; margin-top: 10px;">Submit</button></li>
                                </ul>
                            </div>
                        </form>
                    </li>
                    <li><a title="Add Ledger" id="add_ledger_btn" style="cursor: pointer; background: #2D0160; color: #fff;"><i class="ti ti-plus"></i></a></li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 id="TOTAL_DEBTORS" class="counters" data-count="0">0</h3>
                    <p>Total Debtors</p>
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
                        <span id="TOTAL_RECEIVABLE" class="counters" data-count="0">0</span>
                        <span id="TOTAL_RECEIVABLE_CRDR" style="font-size: 12px; opacity: 0.8; font-weight: 600;"></span>
                    </h3>
                    <p>Total Receivable</p>
                </li>
            </ul>
        </div>

        <div class="card-header">
            <div class="row g-2">
                <div class="col-12"><input type="text" class="form-control" id="search" placeholder="Search ledger name..."></div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="mobile-list-view"><ul id="mobile-list-container"></ul></div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<form id="ledger_form">
    <div class="offcanvas offcanvas-end offcanvas-fullscreen" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Ledger</h3>
                <p class="text-light">Add new ledger or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="mb-3 col-12">
                    <label class="form-label">Ledger Name<span class="text-danger ms-1">*</span></label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("LEDGER_NAME", NULL) ?> oninput="this.value = this.value.toUpperCase()">
                </div>
                <div class="mb-3 col-12">
                    <label class="form-label">Ledger Alias</label>
                    <input type="text" class="form-control"  <?= Session::getTextFieldValue("LEDGER_ALIAS", NULL) ?>>
                </div>
                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Ledger Group</label>
                    <select <?= Session::getTextFieldValue("CHILD_GROUP_ID", NULL) ?>>
                        <option selected value="">Choose Ledger Group</option>
                        <?php
                        foreach ($lgl as $l) {
                            ?>
                            <option value="<?= $l["ID"] ?>"><?= $l["GROUP_NAME"] ?></option>
                            <?php
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Nature</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("NATURE", NULL) ?> readonly>
                </div>
                <div class="mb-3 col-12">
                    <label class="form-label">Address</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("ADDRESS", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                </div>
                <div class="mb-3 col-12 col-sm-4">
                    <label class="form-label">City</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("CITY", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                </div>
                <div class="mb-3 col-12 col-sm-4">
                    <label class="form-label">State</label>
                    <?php if (count($states) > 0) { ?>
                        <select id="STATE_ID">
                            <option value="">Select State</option>
                            <?php foreach ($states as $state) { ?>
                                <option value="<?= $state["ID"] ?>"><?= $state["PLACE_NAME"] ?></option>
                            <?php } ?>
                        </select>
                        <input type="hidden" name="STATE" id="STATE" value=""/>
                        <input type="hidden" name="STATE_CODE" id="STATE_CODE" value="0"/>
                    <?php } else { ?>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("STATE", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                    <?php } ?>
                </div>
                <div class="mb-3 col-12 col-sm-4">
                    <label class="form-label">Zip</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("ZIP", NULL) ?> oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                </div>


                <?php if (settings::getTaxType() == "GST") { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Gst No</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("GSTN", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_PAN_NO)) { ?>

                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Pan No</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PAN_IT_NO", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                    </div>
                <?php } ?>


                <div class="mb-3 col-12 col-sm-6">
                    <label class="form-label">Phone No</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("PHONE_NO", NULL) ?> oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                </div>

                <?php if (settings::getSetting(settings::LEDGER_EMAIL)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Email Id</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("EMAIL", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_SALE_TAX_NO)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Sales Tax Number</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("SALES_TAX_NO", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_CST_NO)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">CST Number</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("CST_NO", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_LICENCE_NO)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">License Number</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("LICENCE_NO", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_B_DAY)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Birth Date</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("B_DAY", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_A_DAY)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Anniversary Date</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("A_DAY", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_MEMBERSHIP_ISSUED)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Membership Issue Date</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("MEMBERSHIP_ISSUED", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <?php if (settings::getSetting(settings::LEDGER_MEMBERSHIP_EXPIRY)) { ?>
                    <div class="mb-3 col-12 col-sm-6">
                        <label class="form-label">Membership Expiry Date</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("MEMBERSHIP_EXPIRY", NULL) ?> oninput="this.value = this.value.toLowerCase();">
                    </div>
                <?php } ?>

                <div class="mb-3 col-12">
                    <label class="form-label">Opening Balance :</label>
                    <div class="input-group">
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("OPENING_BALANCE", NULL) ?>  oninput="validateDecimal(event)"/>
                        <select class="form-control" style="width: 40px !important" <?= Session::getTextFieldValue("CRDR", NULL) ?>>
                            <option value="CR">CR</option>
                            <option value="DR">DR</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0"/>
        <input type="hidden" name="INVENTORY_VALUE" id="INVENTORY_VALUE" value="YES"/>
        <input type="hidden" name="COST_CENTER" id="COST_CENTER" value="YES"/>
        <input type="hidden" name="GST_APPLICABLE" id="GST_APPLICABLE" value="NO"/>
        <input type="hidden" name="MAINTAIN_OUTSTANDING" id="MAINTAIN_OUTSTANDING" value="NO"/>
        <input type="hidden" <?= Session::getTextFieldValue("PARENT_GROUP_ID", NULL) ?>/>
        <input type="hidden" <?= Session::getTextFieldValue("HAS_ADDRESS", NULL) ?>/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="ledger_opening_update_form">
    <div class="offcanvas offcanvas-end offcanvas-fullscreen" id="update_ledger_opening_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Ledger Opening Balance</h3>
                <p class="text-light">Modify ledger opening balances easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="mb-3 col-12">
                    <label class="form-label">Ledger Name</label>
                    <input type="text" class="form-control" name="OP_LEDGER_NAME" id="OP_LEDGER_NAME" readonly>
                </div>
                <div class="mb-3 col-12">
                    <label class="form-label">Ledger Group</label>
                    <input type="text" class="form-control" name="OP_CHILD_GROUP_NAME" id="OP_CHILD_GROUP_NAME" readonly>
                </div>
                <div class="mb-3 col-12">
                    <label class="form-label">Opening Balance</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="OPENING_BALANCE" id="OP_OPENING_BALANCE" oninput="validateDecimal(event)">
                        <select name="CRDR" id="OP_CRDR" class="form-control" style="width: 40px !important">
                            <option value="CR">CR</option>
                            <option value="DR">DR</option>
                        </select>
                    </div>
                </div>

                <input type="hidden" name="ID" id="OP_ID" value="0"/>
                <input type="hidden" name="LEDGER_ID" id="OP_LEDGER_ID" value="0"/>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <button type="button" id="submitopeningbutton" class="btn btn-primary w-100">
                        <i class="ti ti-check me-1"></i>Submit
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let stateList = <?php echo json_encode($states); ?>;
    let groupList = <?php echo json_encode($lgl); ?>;
    let config = <?php echo json_encode($report_config); ?>;
    let selectizeLedgerGroup;
    let selectizeState;

    let col_sl = config === null ? 1 : parseInt(config[0]);
    let col_image = config === null ? 1 : parseInt(config[1]);
    let col_ledger_name = config === null ? 1 : parseInt(config[2]);
    let col_alias = config === null ? 1 : parseInt(config[3]);
    let col_group = config === null ? 1 : parseInt(config[4]);
    let col_debit = config === null ? 1 : parseInt(config[5]);
    let col_credit = config === null ? 1 : parseInt(config[6]);
    let col_balance = config === null ? 1 : parseInt(config[7]);
    let col_outstanding = config === null ? 1 : parseInt(config[8]);
    let col_crdr = config === null ? 1 : parseInt(config[9]);
    let col_action = config === null ? 1 : parseInt(config[10]);

    let masterList = [];

    const getSecureHeaders = () => ({
            'Authorization': `Bearer <?= Session::getAppKey() ?>`,
            'mid': `<?= Session::getCompanyId() ?>`,
            'uid': `<?= Session::getUserId() ?>`,
            'channel': 'WEB',
            'request-on': Date.now()
        });

    $(document).ready(function () {
        $('#CHILD_GROUP_ID').selectize(setSelectizeOptions);
        selectizeLedgerGroup = $('#CHILD_GROUP_ID')[0].selectize;

        selectizeLedgerGroup.on('change', (value) => {
            changeLedgerGroup(value);
        });

        if (stateList) {
            $('#STATE_ID').selectize(setSelectizeOptions);
            selectizeState = $('#STATE_ID')[0].selectize;

            selectizeState.on('change', (value) => {
                let data = stateList.find((item) => parseInt(item.ID) === parseInt(value));
                if (data) {
                    $("#STATE").val(data.PLACE_NAME);
                    $("#STATE_CODE").val(data.PLACE_CODE);
                }
            });
        }
        
        setupFormKeyEvents("#ledger_form", "#submitbutton");
        
        open_ledger_create_form();
        handle_ledger_submit();
        handle_opening_submit();
        loadData();
        save_dataset_column();
        changetabledata();

        $("#search").on("keyup", function () {
            filterMobileList($(this).val().toLowerCase());
        });
    });

    const changeLedgerGroup = (grpId) => {
        if (!grpId)
            return;
        let foundItem = groupList.find(item => parseInt(item.ID) === parseInt(grpId));
        if (foundItem) {
            $("#NATURE").val(foundItem.NATURE);
            $("#PARENT_GROUP_ID").val(foundItem.PARENT_ID);
            $("#HAS_ADDRESS").val(foundItem.HAS_ADDRESS);
        }
    };

    const open_ledger_create_form = () => {
        $("#add_ledger_btn").off('click').on("click", function () {
            $("#ledger_form")[0].reset();
            if (selectizeLedgerGroup)
                selectizeLedgerGroup.setValue("");
            if (selectizeState)
                selectizeState.setValue("");
            $("#ID").val(0);
            $("#PARENT_GROUP_ID").val(0);
            $("#HAS_ADDRESS").val("");

            let offcanvasElement = document.getElementById('create_update_offcanvas');
            let offcanvas = bootstrap.Offcanvas.getInstance(offcanvasElement) || new bootstrap.Offcanvas(offcanvasElement);
            offcanvas.show();
        });
    };

    function loadData() {
        $.ajax({
            url: '/api/ledger/debtor_and_creditor',
            type: "GET",
            headers: getSecureHeaders(),
            success: (resp) => {
                let data = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(data.SUCCESS) > 0) {
                    masterList = data.RS || [];
                    populatePartyFilter();
                    updateDataTable();
                }
            }
        });
    }

    function updateDataTable() {
        const selectedParty = $("#PARTY_GROUP").val();
        const hideZero = $("#hideZeroBalance").is(":checked");
        const searchTerm = $("#search").val().toLowerCase();

        let filteredList = masterList.filter(row => {
            // Explicitly filter for CHILD_GROUP_ID = 26 (SUNDRY DEBTOR)
            if (parseInt(row.CHILD_GROUP_ID) !== 26) {
                return false;
            }

            const matchesParty = !selectedParty || row.CHILD_GROUP_NAME === selectedParty;
            const matchesSearch = !searchTerm || (row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm));

            let matchesZeroFilter = true;
            if (hideZero) {
                const debit = parseFloat(row.TOTAL_DEBIT || 0);
                const credit = parseFloat(row.TOTAL_CREDIT || 0);
                const balance = parseFloat(row.BALANCE || 0);
                if (debit === 0 && credit === 0 && balance === 0) {
                    matchesZeroFilter = false;
                }
            }
            return matchesParty && matchesSearch && matchesZeroFilter;
        });

        const mobileList = $('#mobile-list-container');
        mobileList.empty();

        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice" style="font-size: 2rem;"></i>
                    <h5 class="mt-2">No Ledgers Found</h5>
                    <p>Try adjusting your filters or search terms</p>
                </div>
            `);
            updateCounters(0, 0, 0, 0);
            return;
        }

        let listHtml = "";
        for (let i = 0; i < filteredList.length; i++) {
            let rowData = filteredList[i];
            let dropdownId = `dropdownMenu${rowData.ID}`;

            // Added logic for balance class to prevent ReferenceError
            let balance = parseFloat(rowData.BALANCE || 0);
            let balanceBadgeClass = balance > 0 ? "text-success" : "text-danger";

            listHtml += `
            <div class="mobile-list-item">
                <div class="list-item-header">
                    ${col_sl ? `<div class="serial-number">#${i + 1}</div>` : ''}
                    ${col_ledger_name ? `<div class="item-name fw-bold">${escapeHtml(rowData.LEDGER_NAME || '')}</div>` : ''}
                
                    ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" id="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="${dropdownId}">
                            <li>
                                <a href="/account/receipt/?lid=${rowData.ID}" class="dropdown-item">
                                    <i class="ti ti-download me-2"></i> Receive Payment
                                </a>
                            </li>
                            ${rowData.PHONE_NO && rowData.PHONE_NO.trim() !== '' ? `
                            <li>
                                <a href="https://wa.me/${rowData.PHONE_NO.replace(/[^0-9]/g, '')}?text=${encodeURIComponent(`Dear ${rowData.LEDGER_NAME}, this is a gentle reminder that your outstanding balance is ₹ ${Math.abs(balance).toFixed(2)}. Please verify and arrange for payment. Thank you.`)}" target="_blank" class="dropdown-item">
                                    <i class="ti ti-brand-whatsapp text-success me-2"></i> Send Reminder
                                </a>
                            </li>` : ''}
                            <li>
                                <a href="/ledger/ledger_statement/${rowData.UUID}" class="dropdown-item">
                                    <i class="ti ti-file-text me-2"></i> View Statement
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="showOutstandingBills(${rowData.ID}, '${rowData.LEDGER_NAME.replace(/'/g, "\\'")}')">
                                    <i class="ti ti-list me-2"></i> Outstanding Bills
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="update_ledger_btn_click(${rowData.ID})">
                                    <i class="ti ti-edit me-2"></i> Update Ledger
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="update_opening_btn_click(${rowData.ID})">
                                    <i class="ti ti-plus me-2"></i> Update Opening
                                </a>
                            </li>
                        </ul>
                    </div>` : ''}
                </div>
                <div class="list-item-details">

                ${col_debit ? `
                    <div class="detail-row">
                        <span class="detail-label">Debit</span>
                        <span class="detail-value">₹ ${parseFloat(rowData.TOTAL_DEBIT || 0).toFixed(2)}</span>
                    </div>` : ''}
                ${col_credit ? `
                    <div class="detail-row">
                        <span class="detail-label">Credit</span>
                        <span class="detail-value">₹ ${parseFloat(rowData.TOTAL_CREDIT || 0).toFixed(2)}</span>
                    </div>` : ''}
                ${col_outstanding ?
                    `<div class="detail-row">
                        <span class="detail-label">Balance</span>
                        <span class="detail-value ${balanceBadgeClass}">₹ ${Math.abs(balance).toFixed(2)} ${col_crdr ? (rowData.CRDR || '') : ''}</span>
                    </div>` : ''}
                </div>
            </div>`;
        }
        mobileList.append(listHtml);

        const totalCount = filteredList.length;
        const totalDebit = filteredList.reduce((acc, item) => acc + parseFloat(item.TOTAL_DEBIT || 0), 0).toFixed(2);
        const totalCredit = filteredList.reduce((acc, item) => acc + parseFloat(item.TOTAL_CREDIT || 0), 0).toFixed(2);
        const totalBalance = filteredList.reduce((acc, item) => acc + parseFloat(item.BALANCE || 0), 0).toFixed(2);

        updateCounters(totalCount, totalDebit, totalCredit, totalBalance);
    }

    function updateCounters(count, debit, credit, balance) {
        const netBalance = parseFloat(debit || 0) - parseFloat(credit || 0);
        const absBalance = Math.abs(netBalance);
        const crdr = netBalance >= 0 ? "Dr" : "Cr";

        let amounts = [count, parseFloat(debit || 0).toFixed(2), parseFloat(credit || 0).toFixed(2), absBalance.toFixed(2)];

        $('.counters').each(function (index) {
            $(this).attr('data-count', amounts[index]);
        });
        $('#TOTAL_RECEIVABLE_CRDR').text(crdr);
        
        if (typeof countersTimer === 'function') {
            countersTimer();
        }
    }

    const update_ledger_btn_click = (id) => {
        let ledger = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (ledger) {
            $("#ledger_form")[0].reset();

            $("#ID").val(ledger.ID);
            $("#LEDGER_NAME").val(ledger.LEDGER_NAME);
            $("#LEDGER_ALIAS").val(ledger.LEDGER_ALIAS);
            if (selectizeLedgerGroup)
                selectizeLedgerGroup.setValue(ledger.CHILD_GROUP_ID);
            $("#NATURE").val(ledger.NATURE);
            $("#ADDRESS").val(ledger.ADDRESS);
            $("#CITY").val(ledger.CITY);

            if (selectizeState && stateList) {
                let state = stateList.find((st) => st.PLACE_NAME === ledger.STATE);
                if (state)
                    selectizeState.setValue(state.ID);
            }

            $("#STATE").val(ledger.STATE);
            $("#STATE_CODE").val(ledger.STATE_CODE);
            $("#ZIP").val(ledger.ZIP);
            $("#GSTN").val(ledger.GSTN);
            $("#PAN_IT_NO").val(ledger.PAN_IT_NO);
            $("#PHONE_NO").val(ledger.PHONE_NO);
            $("#EMAIL").val(ledger.EMAIL);

            $("#SALES_TAX_NO").val(ledger.SALES_TAX_NO);
            $("#CST_NO").val(ledger.CST_NO);
            $("#LICENCE_NO").val(ledger.LICENCE_NO);
            $("#B_DAY").val(ledger.B_DAY);
            $("#A_DAY").val(ledger.A_DAY);
            $("#MEMBERSHIP_ISSUED").val(ledger.MEMBERSHIP_ISSUED);
            $("#MEMBERSHIP_EXPIRY").val(ledger.MEMBERSHIP_EXPIRY);

            let openingBalance = parseFloat(ledger.OPENING_BALANCE) || 0;
            if (openingBalance < 0) {
                $("#OPENING_BALANCE").val(Math.abs(openingBalance));
                $("#CRDR").val('CR');
            } else {
                $("#OPENING_BALANCE").val(openingBalance);
                $("#CRDR").val('DR');
            }

            $("#PARENT_GROUP_ID").val(ledger.PARENT_GROUP_ID);
            $("#HAS_ADDRESS").val(ledger.HAS_ADDRESS);

            let offcanvasElement = document.getElementById('create_update_offcanvas');
            let offcanvas = bootstrap.Offcanvas.getInstance(offcanvasElement) || new bootstrap.Offcanvas(offcanvasElement);
            offcanvas.show();
        }
    };

    const delete_ledger = (id) => {
        if (confirm("Are you sure you want to delete this ledger? This action cannot be undone.")) {
            $.ajax({
                url: '/api/ledger/delete',
                type: 'POST',
                data: {ID: id},
                headers: getSecureHeaders(),
                success: function (resp) {
                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        if (typeof toastr !== 'undefined')
                            toastr.success(json.MESSAGE || "Ledger deleted successfully");
                        loadData();
                    } else {
                        if (typeof toastr !== 'undefined')
                            toastr.error(json.MESSAGE || "Failed to delete ledger");
                    }
                }
            });
        }
    };

    const handle_ledger_submit = () => {
        $(document).on("click", "#submitbutton", function (e) {
            e.preventDefault();
            let $btn = $(this);

            if (!$("#LEDGER_NAME").val().trim()) {
                if (typeof toastr !== 'undefined')
                    toastr.error("Ledger name field is required!", "Form Validation");
                return;
            }

            $btn.prop('disabled', true);
            $("#OPENING_BALANCE").val($("#OPENING_BALANCE").val() === "" ? "0" : parseFloat($("#OPENING_BALANCE").val()));

            $.ajax({
                url: "/api/ledger/create",
                type: "POST",
                data: $("#ledger_form").serialize(),
                headers: getSecureHeaders(),
                success: (resp) => {
                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        $("#ledger_form")[0].reset();
                        if (selectizeLedgerGroup)
                            selectizeLedgerGroup.setValue("");
                        if (selectizeState)
                            selectizeState.setValue("");
                        let offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('create_update_offcanvas'));
                        if (offcanvas)
                            offcanvas.hide();
                        loadData();
                        if (typeof toastr !== 'undefined')
                            toastr.success("Ledger saved successfully");
                    } else {
                        if (typeof toastr !== 'undefined')
                            toastr.error(json.MESSAGE || "Failed to create ledger");
                    }
                },
                complete: () => $btn.prop('disabled', false)
            });
        });
    };

    const update_opening_btn_click = (id) => {
        let ledger = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (ledger) {
            $("#ledger_opening_update_form")[0].reset();

            $.ajax({
                url: "/api/ledger/get_opening_by_ledger_id/" + ledger.ID,
                type: "GET",
                headers: getSecureHeaders(),
                success: (resp) => {
                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    let data = json.RS || {};

                    $("#OP_LEDGER_NAME").val(ledger.LEDGER_NAME || "");
                    $("#OP_CHILD_GROUP_NAME").val(ledger.CHILD_GROUP_NAME || "");

                    $("#OP_ID").val(data.ID || 0);
                    $("#OP_LEDGER_ID").val(ledger.ID);

                    if (data.CRDR === "CR") {
                        $("#OP_OPENING_BALANCE").val(data.CREDIT || 0);
                        $("#OP_CRDR").val("CR");
                    } else if (data.CRDR === "DR") {
                        $("#OP_OPENING_BALANCE").val(data.DEBIT || 0);
                        $("#OP_CRDR").val("DR");
                    } else {
                        let openingBalance = parseFloat(ledger.OPENING_BALANCE) || 0;
                        if (openingBalance < 0) {
                            $("#OP_OPENING_BALANCE").val(Math.abs(openingBalance));
                            $("#OP_CRDR").val('CR');
                        } else {
                            $("#OP_OPENING_BALANCE").val(openingBalance);
                            $("#OP_CRDR").val('DR');
                        }
                    }

                    let offcanvasElement = document.getElementById('update_ledger_opening_offcanvas');
                    let offcanvas = bootstrap.Offcanvas.getInstance(offcanvasElement) || new bootstrap.Offcanvas(offcanvasElement);
                    offcanvas.show();
                }
            });
        }
    };

    const handle_opening_submit = () => {
        $(document).on("click", "#submitopeningbutton", function (e) {
            e.preventDefault();
            let $btn = $(this);
            $btn.prop('disabled', true);

            let id = $("#OP_ID").val();
            let leg_id = $("#OP_LEDGER_ID").val();
            let crdr = $("#OP_CRDR").val();
            let amount = parseFloat($("#OP_OPENING_BALANCE").val()) || 0;

            let credit = crdr === "CR" ? amount : 0;
            let debit = crdr === "DR" ? amount : 0;

            $.ajax({
                url: "/api/ledger/update_opening_balance",
                type: "POST",
                data: {ID: id, LEDGER_ID: leg_id, DEBIT: debit, CREDIT: credit, CRDR: crdr},
                headers: getSecureHeaders(),
                success: (resp) => {
                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        $("#ledger_opening_update_form")[0].reset();
                        let offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('update_ledger_opening_offcanvas'));
                        if (offcanvas)
                            offcanvas.hide();
                        loadData();
                        if (typeof toastr !== 'undefined')
                            toastr.success("Opening balance updated successfully");
                    } else {
                        if (typeof toastr !== 'undefined')
                            toastr.error(json.MESSAGE || "Update failed");
                    }
                },
                complete: () => $btn.prop('disabled', false)
            });
        });
    };

    function populatePartyFilter() {
        const partySet = new Set(masterList.map(row => row.CHILD_GROUP_NAME).filter(Boolean));
        const $filter = $("#PARTY_GROUP").empty().append('<option value="">All Group</option>');
        Array.from(partySet).sort().forEach(name => $filter.append(`<option value="${name}">${escapeHtml(name)}</option>`));
    }

    function filterMobileList(val) {
        $('#mobile-list-container .mobile-list-item').each(function () {
            $(this).toggle($(this).text().toLowerCase().includes(val));
        });
    }

    function escapeHtml(unsafe) {
        return String(unsafe)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
    }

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
                url: "/api/tbl_config/setdata/<?= ReportConfig::SUNDRY_DEBTORS ?>",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: getSecureHeaders(),
                success: function () {
                    window.location.reload();
                }
            });
        });
    };

    const changetabledata = () => {
        $(document).on("change", ".check", function () {
            var getId = $(this).attr('id');
            if ($(this).prop('checked')) {
                $("#" + getId).val("1");
            } else {
                $("#" + getId).val("0");
            }
        });
    };

    // Helper function to extract data based on active filters
    function getFilteredList() {
        const selectedParty = $("#PARTY_GROUP").length ? $("#PARTY_GROUP").val() : "";
        const hideZero = $("#hideZeroBalance").length ? $("#hideZeroBalance").is(":checked") : false;
        const searchTerm = $("#search").val() ? $("#search").val().toLowerCase() : "";

        return masterList.filter(row => {
            // Explicitly filter for CHILD_GROUP_ID = 26 (SUNDRY DEBTOR)
            if (parseInt(row.CHILD_GROUP_ID) !== 26) {
                return false;
            }

            const matchesParty = !selectedParty || row.CHILD_GROUP_NAME === selectedParty;
            const matchesSearch = !searchTerm || (row.LEDGER_NAME && row.LEDGER_NAME.toLowerCase().includes(searchTerm));

            let matchesZeroFilter = true;
            if (hideZero) {
                const debit = parseFloat(row.TOTAL_DEBIT || 0);
                const credit = parseFloat(row.TOTAL_CREDIT || 0);
                const balance = parseFloat(row.BALANCE || 0);
                if (debit === 0 && credit === 0 && balance === 0) {
                    matchesZeroFilter = false;
                }
            }
            return matchesParty && matchesSearch && matchesZeroFilter;
        });
    }

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');

        const companyName = "<?= Session::getCompanyName() ?>";
        const currentDate = new Date().toLocaleDateString('en-GB');
        const exportList = getFilteredList();

        if (exportList.length === 0) {
            if (typeof toastr !== 'undefined')
                toastr.warning("No data available to export.", "Export Warning");
            return;
        }

        // Header and Titles
        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('SUNDRY DEBTORS LIST', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.setFont('helvetica', 'normal');
        doc.text(`Printed On: ${currentDate}`, 14, 30);

        const startY = 35;
        const columns = [];
        const numericKeys = ['TOTAL_DEBIT', 'TOTAL_CREDIT', 'BALANCE', 'OUTSTANDING'];

        // Map visible columns (excluding images and actions)
        if (col_sl)
            columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_ledger_name)
            columns.push({header: 'Ledger Name', dataKey: 'LEDGER_NAME'});
        if (col_alias)
            columns.push({header: 'Alias', dataKey: 'LEDGER_ALIAS'});
        if (col_group)
            columns.push({header: 'Group', dataKey: 'CHILD_GROUP_NAME'});
        if (col_debit)
            columns.push({header: 'Debit', dataKey: 'TOTAL_DEBIT'});
        if (col_credit)
            columns.push({header: 'Credit', dataKey: 'TOTAL_CREDIT'});
        if (col_balance)
            columns.push({header: 'Balance', dataKey: 'BALANCE'});
        if (col_outstanding)
            columns.push({header: 'Outstanding', dataKey: 'OUTSTANDING'});
        if (col_crdr)
            columns.push({header: 'Cr/Dr', dataKey: 'CRDR'});

        // Map Body Content
        const rows = exportList.map((item, index) => {
            const row = {};
            if (col_sl)
                row.sl_no = index + 1;
            if (col_ledger_name)
                row.LEDGER_NAME = item.LEDGER_NAME || '';
            if (col_alias)
                row.LEDGER_ALIAS = item.LEDGER_ALIAS || '';
            if (col_group)
                row.CHILD_GROUP_NAME = item.CHILD_GROUP_NAME || '';
            if (col_debit)
                row.TOTAL_DEBIT = parseFloat(item.TOTAL_DEBIT || 0).toFixed(2);
            if (col_credit)
                row.TOTAL_CREDIT = parseFloat(item.TOTAL_CREDIT || 0).toFixed(2);
            if (col_balance)
                row.BALANCE = parseFloat(item.BALANCE || 0).toFixed(2);
            if (col_outstanding)
                row.OUTSTANDING = Math.abs(parseFloat(item.BALANCE || 0)).toFixed(2);
            if (col_crdr)
                row.CRDR = item.CRDR || '';
            return row;
        });

        // Calculate Totals
        const totals = {};
        if (col_debit)
            totals.TOTAL_DEBIT = exportList.reduce((a, b) => a + parseFloat(b.TOTAL_DEBIT || 0), 0).toFixed(2);
        if (col_credit)
            totals.TOTAL_CREDIT = exportList.reduce((a, b) => a + parseFloat(b.TOTAL_CREDIT || 0), 0).toFixed(2);
        if (col_balance)
            totals.BALANCE = exportList.reduce((a, b) => a + parseFloat(b.BALANCE || 0), 0).toFixed(2);
        if (col_outstanding)
            totals.OUTSTANDING = exportList.reduce((a, b) => a + Math.abs(parseFloat(b.BALANCE || 0)), 0).toFixed(2);

        // Generate Bottom Foot Row
        const footRow = [];
        let isFirst = true;
        columns.forEach(col => {
            if (isFirst) {
                footRow.push('Total');
                isFirst = false;
            } else if (totals[col.dataKey] !== undefined) {
                footRow.push(totals[col.dataKey]);
            } else {
                footRow.push('');
            }
        });

        const columnStyles = {};
        columns.forEach((col, idx) => {
            if (numericKeys.includes(col.dataKey)) {
                columnStyles[idx] = {halign: 'right'};
            }
        });

        doc.autoTable({
            columns: columns,
            body: rows,
            startY: startY,
            styles: {fontSize: 8, lineWidth: 0.1, lineColor: [0, 0, 0]},
            theme: 'striped',
            headStyles: {fillColor: [221, 221, 221], textColor: 0},
            alternateRowStyles: {fillColor: [245, 245, 245]},
            foot: [footRow],
            footStyles: {fillColor: [245, 245, 245], textColor: 0, fontStyle: 'bold', halign: 'right'},
            columnStyles: columnStyles
        });

        doc.save(`SUNDRY_DEBTORS_${currentDate.replace(/\//g, '-')}.pdf`);
    }

    function exportTableToExcel() {
        const exportList = getFilteredList();

        if (exportList.length === 0) {
            if (typeof toastr !== 'undefined')
                toastr.warning("No data available to export.", "Export Warning");
            return;
        }

        const currentDate = new Date().toLocaleDateString('en-GB');
        const columns = [];

        // Build Excel Headers
        if (col_sl)
            columns.push('SL NO');
        if (col_ledger_name)
            columns.push('Ledger Name');
        if (col_alias)
            columns.push('Alias');
        if (col_group)
            columns.push('Group');
        if (col_debit)
            columns.push('Debit');
        if (col_credit)
            columns.push('Credit');
        if (col_balance)
            columns.push('Balance');
        if (col_outstanding)
            columns.push('Outstanding');
        if (col_crdr)
            columns.push('Cr/Dr');

        // Build Row Information
        const rows = exportList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl)
                row[columns[colIdx++]] = index + 1;
            if (col_ledger_name)
                row[columns[colIdx++]] = item.LEDGER_NAME || '';
            if (col_alias)
                row[columns[colIdx++]] = item.LEDGER_ALIAS || '';
            if (col_group)
                row[columns[colIdx++]] = item.CHILD_GROUP_NAME || '';
            if (col_debit)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_DEBIT || 0).toFixed(2);
            if (col_credit)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_CREDIT || 0).toFixed(2);
            if (col_balance)
                row[columns[colIdx++]] = parseFloat(item.BALANCE || 0).toFixed(2);
            if (col_outstanding)
                row[columns[colIdx++]] = Math.abs(parseFloat(item.BALANCE || 0)).toFixed(2);
            if (col_crdr)
                row[columns[colIdx++]] = item.CRDR || '';
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Setup the totals row dynamically based on which columns are rendered
        const totals = [];
        if (col_sl)
            totals.push('Total');
        if (col_ledger_name && !col_sl)
            totals.push('Total');
        else if (col_ledger_name)
            totals.push('');
        if (col_alias && !col_sl && !col_ledger_name)
            totals.push('Total');
        else if (col_alias)
            totals.push('');
        if (col_group && !col_sl && !col_ledger_name && !col_alias)
            totals.push('Total');
        else if (col_group)
            totals.push('');

        if (col_debit)
            totals.push(exportList.reduce((acc, row) => acc + parseFloat(row.TOTAL_DEBIT || 0), 0).toFixed(2));
        if (col_credit)
            totals.push(exportList.reduce((acc, row) => acc + parseFloat(row.TOTAL_CREDIT || 0), 0).toFixed(2));
        if (col_balance)
            totals.push(exportList.reduce((acc, row) => acc + parseFloat(row.BALANCE || 0), 0).toFixed(2));
        if (col_outstanding)
            totals.push(exportList.reduce((acc, row) => acc + Math.abs(parseFloat(row.BALANCE || 0)), 0).toFixed(2));
        if (col_crdr)
            totals.push('');

        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        // Set right-alignment for number values in the final document
        columns.forEach((col, idx) => {
            if (['Debit', 'Credit', 'Balance', 'Outstanding'].includes(col)) {
                const colLetter = XLSX.utils.encode_col(idx);
                const lastRow = rows.length + 2;
                worksheet[`${colLetter}${lastRow}`] = worksheet[`${colLetter}${lastRow}`] || {};
                worksheet[`${colLetter}${lastRow}`].s = {alignment: {horizontal: "right"}};
            }
        });

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Sundry Debtors List");

        XLSX.writeFile(workbook, `SUNDRY_DEBTORS_${currentDate.replace(/\//g, '-')}.xlsx`);
    }
</script>