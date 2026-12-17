<?php
$ledgers = $data["ledgers"];
$cost_centers = isset($data["cost_centers"]) ? $data["cost_centers"] : [];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo Session::isRreportConfig($point, $report_config) ? ' checked value="1" ' : ' value="0" ';
}

require view_path . "/global/head_mobile.php";
?>
<style>
    /* Base Mobile-First Styles */
    * { box-sizing: border-box; }
    body { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
    .page-wrapper { min-height: 100vh; background: #f5f7fa; }

    /* Summary Card Wrapper */
    .summary-card-wrapper {
        background: #fff;
        padding: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        border: 1px solid #e9ecef;
    }

    .page-title { margin-bottom: 10px; }
    .page-title h4 { font-size: 18px; font-weight: 700; margin: 0 0 4px 0; color: #1a1a1a; }

    .table-top-head { display: flex; list-style: none; padding: 0; margin: 0; gap: 8px; }
    .table-top-head li a {
        width: 32px; height: 32px; background: #f8f9fa; border-radius: 6px;
        display: flex; align-items: center; justify-content: center; transition: all 0.2s;
    }
    .table-top-head li a:active { background: #e9ecef; transform: scale(0.95); }
    .table-top-head li a img { width: 16px; height: 16px; }

    /* Summary List Grid */
    .summary-list {
        list-style: none; padding: 0; margin: 0;
        display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;
    }

    .summary-item {
        padding: 10px; text-align: center; transition: all 0.2s; min-height: 60px;
        display: flex; background: #2D0160; flex-direction: column;
        justify-content: center; align-items: center; border-radius: 8px;
    }
    .summary-item:active { transform: scale(0.98); opacity: 0.9; }
    .summary-item h3 { font-size: 16px; font-weight: 700; margin: 0 0 6px 0; color: #fff; line-height: 1; }
    .summary-item p { font-size: 10px; margin: 0; color: rgba(255,255,255,0.95); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

    /* Filter Card */
    .card.no-search { margin: 0 !important; border-radius: 0 !important; border: none; box-shadow: none; }
    .card-header { background: #fff; border-bottom: 1px solid #e9ecef; padding: 10px !important; }

    .card-header .form-label { font-size: 13px; font-weight: 600; color: #495057; margin-bottom: 6px; }
    .card-header .form-control, .card-header .form-select { height: 44px; border-radius: 8px; border: 1px solid #dee2e6; font-size: 14px; padding: 0 12px; }
    .card-header .input-icon-start { position: relative; }
    .card-header .input-icon-left { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d; pointer-events: none; }
    .card-header .input-icon-start input { padding-left: 40px; }

    /* List View Styles */
    .mobile-list-view { display: block; width: 100%; }
    .mobile-list-view ul { list-style: none; padding: 0; margin: 0; }
    .mobile-list-item { 
        background: #fff; padding: 10px; 
        box-shadow: 0 2px 8px rgba(0,0,0,0.08); 
        border-top: 3px solid #2D0160; 
        margin-bottom: 4px; 
        position: relative;
    }

    .list-item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #e9ecef; }
    .invoice-number { font-size: 15px; font-weight: 700; color: #1a1a1a; flex: 1; }
    .serial-number { font-size: 12px; color: #6c757d; background: #f8f9fa; padding: 4px 10px; border-radius: 6px; font-weight: 600; }
    .party-name { font-size: 13px; font-weight: 600; color: #495057; margin-bottom: 10px; display: block; }

    .list-item-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .detail-row { display: flex; flex-direction: column; }
    .detail-label { font-size: 10px; color: #6c757d; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 4px; text-transform: uppercase; }
    .detail-value { font-size: 13px; font-weight: 600; color: #1a1a1a; }
    .detail-value.grand-total { color: #28a745; font-size: 14px; }

    /* Layout Box */
    .layout-hide-box { position: relative; display: inline-block; }
    .layout-box { width: 32px; height: 32px; background: #f8f9fa; border-radius: 6px; display: flex; align-items: center; justify-content: center; }

    @media (min-width: 768px) {
        .summary-card-wrapper { padding: 20px; }
        .summary-list { grid-template-columns: repeat(4, 1fr); }
        .list-item-details { grid-template-columns: repeat(4, 1fr); }
    }
</style>

<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="summary-card-wrapper">
            <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 10px;">
                <div class="page-title">
                    <h4>Contra Report</h4>
                </div>
                <ul class="table-top-head d-flex list-unstyled mb-0">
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
                        <a href="javascript:void(0);" class="layout-box">
                            <i data-feather="layout" style="color:#6c757d; width: 16px;"></i>
                        </a>
                    </li>
                    <li>
                        <a data-bs-toggle="tooltip" data-bs-placement="top" title="Add Contra" id="add_contra_btn" style="cursor: pointer; background: #2D0160; color: #fff;">
                            <i class="ti ti-plus"></i>
                        </a>
                    </li>
                </ul>
            </div>
            <ul class="summary-list">
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_LEDGER">0</h3>
                    <p>Total Vouchers</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_CASH">0</h3>
                    <p>Total Cash</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_BANK">0</h3>
                    <p>Total Bank</p>
                </li>
                <li class="summary-item">
                    <h3 class="counters" id="TOTAL_BALANCE">0.00</h3>
                    <p>Total Amount</p>
                </li>
            </ul>
        </div>

        <div class="card no-search" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header">
                <div class="row align-items-end">
                    <div class="col-12 mb-2">
                        <input type="text" class="form-control" id="search" placeholder="Search Items">
                    </div>
                    <div class="col-6">
                        <div class="input-icon-start position-relative">
                            <input type="text" class="form-control date-range bookingrange" id="DURATION_DATE" placeholder="dd/mm/yyyy - dd/mm/yyyy" readonly>
                            <span class="input-icon-left"><i class="ti ti-calendar"></i></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <select class="form-control" id="PARTY_FILTER">
                            <option value="">All Parties</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="mobile-list-view">
                    <ul id="mobile-list-container"></ul>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<form id="create_contra_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Contra</h3>
                <p class="text-light">Add new contras or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>    
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Voucher No :</label>
                        <input type="text" id="VCH_NO" value="2024-25/1" class="form-control" readonly/>
                        <input type="hidden"  name="VCH_TYPE" id="VCH_TYPE"  value="CONTRA"/>
                        <input type="hidden"  name="MODE" id="MODE"  value="CASH"/>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Date :</label>
                        <div class="input-groupicon">
                            <input type="text" class="datetimepicker form-control" id="LONGDATE" name="LONGDATE" class="datetimepicker" value="<?= date('d-m-Y') ?>" placeholder="dd-mm-yyyy">
                            <div class="addonset">
                                <img src="/assets/img/icons/calendars.svg" alt="img">
                            </div>
                        </div>

                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Pay To | Dr</label>
                        <select  name="DR_LEDGER_ID" id="DR_LEDGER_ID" >
                            <option value="">N/A</option>
                            <?php foreach ($ledgers as $ledger) { ?>
                                <option value="<?= $ledger["ID"] ?>"><?= $ledger["LEDGER_NAME"] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <?php if (settings::getSetting(settings::SIMPLE_ENTRY_ACCOUNTS)) { ?>
                    <input type="hidden" id="DR_LEDGER_GROUP" readonly>
                    <input type="hidden" id="DR_CURRENT_BALANCE" readonly>
                <?php } else { ?>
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
                <?php } ?>

                <div class="col-12">
                    <div class="input-blocks">
                        <label>Paid By | Cr</label>
                        <select  name="CR_LEDGER_ID" id="CR_LEDGER_ID" >
                            <option value="">N/A</option>
                            <?php
                            foreach ($ledgers as $ledger) {
                                if (strpos(strtoupper($ledger["CHILD_GROUP_NAME"]), "CASH") !== false || strpos(strtoupper($ledger["CHILD_GROUP_NAME"]), "BANK") !== false) {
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

                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Tax Amount :</label>
                        <input type="text"  name="TAX_AMOUNT" id="TAX_AMOUNT"  class="form-control">
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Total Amount :</label>
                        <input type="text" class="form-control"  name="TOTAL_AMOUNT" id="TOTAL_AMOUNT"  >
                    </div>
                </div>    
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Note :</label>
                        <input type="text"  name="NOTES" id="NOTES"  class="form-control">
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
                        <i class="ti ti-check me-1"></i>Submit  </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="create_share_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_share_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Share Voucher</h3>
                <p class="text-light">Manage share vouchers.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas">
                <i class="ti ti-x"></i>
            </a>
        </div>    
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Voucher No :</label>
                        <input type="text" id="SHARE_VCH_NO" name="VCH_NO" class="form-control" readonly/>
                        <input type="hidden" name="VCH_TYPE" id="SHARE_VCH_TYPE" value="CONTRA"/> 
                        <input type="hidden" name="MODE" id="SHARE_MODE" value="CASH"/>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="input-blocks">
                        <label>Date :</label>
                        <div class="input-groupicon">
                            <input type="text" class="form-control" id="SHARE_LONGDATE" name="LONGDATE" placeholder="dd-mm-yyyy" readonly/>
                            <div class="addonset">
                                <img src="/assets/img/icons/calendars.svg" alt="img">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Ledger A/C (Debited To)</label>
                        <input type="text" class="form-control" id="SHARE_DR_LEDGER_NAME" readonly/>
                        <input type="hidden" name="DR_LEDGER_ID" id="SHARE_DR_LEDGER_ID" />
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="input-blocks">
                        <label>Amount :</label>
                        <input type="text" class="form-control" name="TOTAL_AMOUNT" id="SHARE_TOTAL_AMOUNT" readonly/>
                    </div>
                </div>

                <div class="col-12">
                    <div class="input-blocks">
                        <label>Send Via :</label>
                        <input type="hidden" id="COMM_METHOD" name="COMM_METHOD" value="Email">

                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-primary flex-fill method-btn" data-value="Email">
                                <i class="ti ti-mail me-1"></i> Email
                            </button>
                            <button type="button" class="btn btn-light flex-fill method-btn" data-value="Whatsapp">
                                <i class="ti ti-brand-whatsapp me-1"></i> Whatsapp
                            </button>
                            <button type="button" class="btn btn-light flex-fill method-btn" data-value="SMS">
                                <i class="ti ti-message-2 me-1"></i> SMS
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label id="DYNAMIC_CONTACT_LABEL">Enter Email :</label>
                        <input type="email" class="form-control" name="CONTACT_DETAIL" id="DYNAMIC_CONTACT_INPUT" placeholder="user@example.com">
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Remark :</label>
                        <input type="text" name="REMARK" id="SHARE_REMARK" class="form-control" placeholder="Enter share details or remarks">
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" name="ID" id="SHARE_ID" value="0"/>

        <div class="p-3 pt-0">
            <div class="row gx-3 justify-content-end">
                <div class="col-6">
                    <a href="javascript:void(0);" id="send_share_btn" class="btn btn-primary w-100" role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Send
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>
<script>
    const cfg = <?= json_encode($report_config); ?>;
    const pick = (i) => {
        if (cfg === null)
            return true;
        return parseInt(cfg[i], 10) === 1;
    };
    // Config flags matching PHP indices
    const col_sl = pick(0);
    const col_date = pick(1);
    const col_vch_no = pick(2);
    const col_ledger_debited = pick(3);
    const col_ledger_credited = pick(4);
    const col_ref_type = pick(5);
    const col_ref_no = pick(6);
    const col_inst_no = pick(7);
    const col_amount = pick(8);
    const col_action = pick(9);
    let ledgers = <?= json_encode($ledgers); ?>;
    let cost_centers = <?= json_encode($cost_centers); ?>;
    let masterList = [];
    let selectizeDrLedger;
    let selectizeCrLedger;
    let currentShareLedgerEmail = "";
    let currentShareLedgerPhone = "";
    $(document).ready(function () {
        // Init Selectize and Form
        $('#DR_LEDGER_ID').selectize(setSelectizeOptions);
        $('#CR_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeDrLedger = $('#DR_LEDGER_ID')[0].selectize;
        selectizeCrLedger = $('#CR_LEDGER_ID')[0].selectize;
        load_ledger_options();
        create_modal_open();
        contra();
        shareVoucherLogic();
        // Data Loading
        loadDataByDate();
        setupAutoDateRefresh();
        // Mobile List Search
        $("#search").on("keyup", function () {
            var value = $(this).val().toLowerCase();
            filterMobileList(value);
        });
        $("#PARTY_FILTER").on("change", function () {
            updateDataTable();
        });
        // Column Management
        save_dataset_column();
        changetabledata();
        setupFormKeyEvents("#create_contra_form", "#submitbutton");
        // Event Listeners for Form
        selectizeDrLedger.on('change', changeDrLedger);
        selectizeCrLedger.on('change', changeCrLedger);
        $("#create_update_offcanvas").on('shown.bs.offcanvas', function () {
            selectizeDrLedger.focus();
        });
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    });
    // --- Search Logic for List View ---
    function filterMobileList(searchValue) {
        const $listItems = $('#mobile-list-container .mobile-list-item');
        if (!searchValue) {
            $listItems.show();
            return;
        }
        $listItems.each(function () {
            const $item = $(this);
            const text = $item.text().toLowerCase();
            if (text.includes(searchValue)) {
                $item.show();
            } else {
                $item.hide();
            }
        });
    }

    const open_share_voucher = (id) => {
        let foundVoucher = masterList.find(voucher => parseInt(voucher.ID) === parseInt(id));
        if (!foundVoucher) {
            toastr.error("Voucher details not found.", "Error");
            return;
        }

        $("#SHARE_ID").val(id);
        $("#SHARE_VCH_NO").val(foundVoucher.VCH_NO || "");
        $("#SHARE_VCH_TYPE").val(foundVoucher.VCH_TYPE || "CONTRA");
        $("#SHARE_DR_LEDGER_NAME").val(foundVoucher.DR_LEDGER_NAME || "");
        $("#SHARE_DR_LEDGER_ID").val(foundVoucher.DR_LEDGER_ID || "");
        $("#SHARE_LONGDATE").val(formatTimestampToDate(foundVoucher.LONGDATE * 1000) || "");
        $("#SHARE_TOTAL_AMOUNT").val(parseFloat(foundVoucher.TOTAL_AMOUNT || 0).toFixed(2));
        currentShareLedgerEmail = "";
        currentShareLedgerPhone = "";
        if (foundVoucher.DR_LEDGER_ID && ledgers.length > 0) {
            let ledgerObj = ledgers.find(l => l.ID == foundVoucher.DR_LEDGER_ID);
            if (ledgerObj) {
                if (ledgerObj.EMAIL && ledgerObj.EMAIL.trim() !== "") {
                    currentShareLedgerEmail = ledgerObj.EMAIL;
                }

                if (ledgerObj.PHONE_NO && ledgerObj.PHONE_NO.trim() !== "") {
                    currentShareLedgerPhone = ledgerObj.PHONE_NO;
                }
            }
        }

        $("#COMM_METHOD").val("Email");
        $(".method-btn").removeClass("btn-primary").addClass("btn-light");
        $(".method-btn[data-value='Email']").removeClass("btn-light").addClass("btn-primary");
        $('#DYNAMIC_CONTACT_LABEL').text('Enter Email :');
        $('#DYNAMIC_CONTACT_INPUT')
                .attr('type', 'email')
                .attr('placeholder', 'user@example.com')
                .val("");
        if (currentShareLedgerEmail !== "") {
            $('#DYNAMIC_CONTACT_INPUT').val(currentShareLedgerEmail);
        }

        $("#create_share_offcanvas").offcanvas('show');
    };
    const load_ledger_options = () => {
        if (ledgers.length > 0) {
            let optionsHtml = '<option value="">N/A</option>';
            let newOptions = ledgers.map(item => {
                optionsHtml += `<option value="${item.ID}">${item.LEDGER_NAME}</option>`;
                return {
                    value: item.ID,
                    text: item.LEDGER_NAME
                };
            });
            // 1. Fill DR_LEDGER_ID (Pay To - Party/Other) with ALL ledgers
            $("#DR_LEDGER_ID").html(optionsHtml);
            if (selectizeDrLedger) {
                selectizeDrLedger.clear();
                selectizeDrLedger.clearOptions();
                selectizeDrLedger.addOption(newOptions);
                selectizeDrLedger.refreshOptions(false);
            }

            // 2. Fill CR_LEDGER_ID (Paid By) with ONLY Cash/Bank
            let cashBankList = ledgers.filter(item => {
                let groupName = (item.CHILD_GROUP_NAME || "").toUpperCase();
                return groupName.includes("CASH") || groupName.includes("BANK");
            });
            let cashBankOptions = cashBankList.map(item => ({
                value: item.ID,
                text: item.LEDGER_NAME
            }));
            let crOptionsHtml = '<option value="">N/A</option>';
            cashBankList.forEach(item => {
                crOptionsHtml += `<option value="${item.ID}">${item.LEDGER_NAME}</option>`;
            });
            $("#CR_LEDGER_ID").html(crOptionsHtml);
            if (selectizeCrLedger) {
                selectizeCrLedger.clear();
                selectizeCrLedger.clearOptions();
                selectizeCrLedger.addOption(cashBankOptions);
                selectizeCrLedger.refreshOptions(false);
            }
        }
    };
    const shareVoucherLogic = () => {
        $('.method-btn').on('click', function () {
            $('.method-btn').removeClass('btn-primary').addClass('btn-light');
            $(this).removeClass('btn-light').addClass('btn-primary');
            var selectedMethod = $(this).data('value');
            $('#COMM_METHOD').val(selectedMethod);
            var contactLabel = $('#DYNAMIC_CONTACT_LABEL');
            var contactInput = $('#DYNAMIC_CONTACT_INPUT');
            contactInput.val("");
            if (selectedMethod === 'Email') {
                contactLabel.text('Enter Email :');
                contactInput
                        .attr('type', 'email')
                        .attr('placeholder', 'user@example.com');
                if (currentShareLedgerEmail && currentShareLedgerEmail !== "") {
                    contactInput.val(currentShareLedgerEmail);
                }

            } else {
                contactLabel.text('Enter Mobile No :');
                contactInput
                        .attr('type', 'text')
                        .attr('placeholder', 'Enter mobile number');
                if (currentShareLedgerPhone && currentShareLedgerPhone !== "") {
                    contactInput.val(currentShareLedgerPhone);
                }
            }
        });
        // Handle Submit
        $("#send_share_btn").on("click", function (e) {
            e.preventDefault();
            const contactDetail = $("#DYNAMIC_CONTACT_INPUT").val();
            const method = $("#COMM_METHOD").val();
            if (!contactDetail) {
                toastr.warning(`Please enter valid ${method} details.`, "Validation");
                $("#DYNAMIC_CONTACT_INPUT").focus();
                return;
            }

            let $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending...');
            $.ajax({
                url: 'api/acvoucher/share',
                type: 'POST',
                data: $("#create_share_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Voucher shared successfully!", "Success");
                        $("#create_share_offcanvas").offcanvas('hide');
                    } else {
                        toastr.error(json.MESSAGE || "Failed to share voucher.", "Error");
                    }
                },
                error: () => {
                    toastr.error("Server error while sharing.", "Error");
                },
                complete: () => {
                    $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Send');
                }
            });
        });
    };
    const changetabledata = () => {
        $(document).on("change", ".check", function (e) {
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
                url: "/api/tbl_config/setdata/CONTRA_LIST",
                type: 'POST',
                data: $("#table_columns").serialize(),
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (data) {
                    window.location.reload();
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
            return;
        }
        const array = splitting_the_date_range(dateRange);
        if (!array) {
            return;
        }

        const url = '/api/acvoucher/datewise_report/';
        $.ajax({
            url: url,
            type: "POST",
            data: {START_DATE: array[0], END_DATE: array[1], VCH_TYPE: "CONTRA"},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'uid': '<?= Session::getUserId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                let data = JSON.parse(resp);
                let success = parseInt(data.SUCCESS);
                if (success > 0) {
                    masterList = data.RS;
                } else {
                    masterList = [];
                }
                populatePartyFilter();
                updateDataTable();
            }
        });
    }

    function populatePartyFilter() {
        const $partyFilter = $("#PARTY_FILTER");
        const currentVal = $partyFilter.val();
        $partyFilter.empty().append('<option value="">All Parties</option>');
        const partySet = new Set();
        masterList.forEach(row => {
            if (row.DR_LEDGER_NAME)
                partySet.add(row.DR_LEDGER_NAME);
            if (row.CR_LEDGER_NAME)
                partySet.add(row.CR_LEDGER_NAME);
        });
        Array.from(partySet).sort().forEach(name => {
            $partyFilter.append(`<option value="${name}">${name}</option>`);
        });
        $partyFilter.val(currentVal);
    }

    const updateDataTable = () => {
        const selectedParty = $("#PARTY_FILTER").val();
        let filteredList = masterList;
        if (selectedParty) {
            filteredList = masterList.filter(row =>
                row.DR_LEDGER_NAME === selectedParty || row.CR_LEDGER_NAME === selectedParty
            );
        }

        const mobileList = $('#mobile-list-container');
        mobileList.empty();
        if (filteredList.length === 0) {
            mobileList.html(`
                <div class="empty-state">
                    <i class="ti ti-file-invoice"></i>
                    <h5>No Contra Vouchers Found</h5>
                    <p>Try adjusting your filters or date range</p>
                </div>
            `);
            updateCounters(filteredList);
            return;
        }

        filteredList.forEach((rowData) => {
            let dropdownId = `dropdownMenu${rowData.ID}`;
            // Build the List Item
            let listItem = `
            <li class="mobile-list-item" data-id="${rowData.ID}">
                <div class="list-item-header">
                    <div class="invoice-number ps-2">${col_ledger_debited ? rowData.DR_LEDGER_NAME : ''}</div>
                    
                    ${col_action ? `
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" id="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="${dropdownId}">
                            <li>
                                <a href="javascript:void(0);" onclick="print_receipt('${rowData.UUID}')" class="dropdown-item">
                                    <img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Print Voucher
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="update_contra_btn(${rowData.ID})">
                                    <img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Edit Voucher
                                </a>
                            </li>
                             <li>
                                <a href="javascript:void(0);" class="dropdown-item" onclick="open_share_voucher(${rowData.ID})">
                                    <i class="ti ti-share me-2"></i> Share Voucher
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item confirm-text" onclick="delete_contra(${rowData.ID})">
                                    <img src="/assets/img/icons/delete1.svg" class="me-2" alt="img">Delete
                                </a>
                            </li>
                        </ul>
                    </div>` : ''}
                </div>
                
                ${col_ledger_credited ? `<div class="party-name ps-1"><i class="ti ti-arrow-down me-1 text-muted"></i> Paid By: ${rowData.CR_LEDGER_NAME}</div>` : ''}
                
                <div class="list-item-details">
                    ${col_vch_no ? `
                    <div class="detail-row">
                        <span class="detail-label">Vch No.</span>
                        <span class="detail-value">${rowData.VCH_NO}</span>
                    </div>` : ''}
                    
                    ${col_date ? `
                    <div class="detail-row">
                        <span class="detail-label">Date</span>
                        <span class="detail-value">${formatTimestampToDate(rowData.LONGDATE * 1000)}</span>
                    </div>` : ''}
                    
                    ${col_ref_type ? `
                    <div class="detail-row">
                        <span class="detail-label">Ref Type</span>
                        <span class="detail-value">${rowData.REF_TYPE || '-'}</span>
                    </div>` : ''}
                    
                    ${col_amount ? `
                    <div class="detail-row">
                        <span class="detail-label">Amount</span>
                        <span class="detail-value grand-total">₹${parseFloat(rowData.TOTAL_AMOUNT || 0).toFixed(2)}</span>
                    </div>` : ''}
                </div>
                ${rowData.NOTES && rowData.NOTES.trim() !== "" ? `
                    <div class="mt-2 text-muted small">
                        <strong>Note:</strong> ${rowData.NOTES}
                    </div>` : ''}
            </li>`;
            mobileList.append(listItem);
        });
        updateCounters(filteredList);
    };
    function updateCounters(filteredList) {
        let voucherCount = filteredList.length;
        let cashTotal = filteredList
                .filter(row => row.CR_LEDGER_GROUP === "CASH IN HAND")
                .reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);
        let bankTotal = filteredList
                .filter(row => row.CR_LEDGER_GROUP === "BANK A/C")
                .reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);
        let totalAmount = filteredList.reduce((acc, row) => acc + (parseFloat(row.TOTAL_AMOUNT) || 0), 0);
        $('#TOTAL_LEDGER').text(voucherCount);
        $('#TOTAL_CASH').text(cashTotal.toFixed(2));
        $('#TOTAL_BANK').text(bankTotal.toFixed(2));
        $('#TOTAL_BALANCE').text(totalAmount.toFixed(2));
    }

    // --- Form & Action Logic ---

    const create_modal_open = () => {
        $(document).on("click", "#add_contra_btn", () => {
            $("#create_contra_form")[0].reset();
            selectizeDrLedger.setValue("");
            selectizeCrLedger.setValue("");
            $("#create_update_offcanvas").offcanvas('show');
        })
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
    const contra = () => {
        $("#submitbutton").on("click", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#CR_LEDGER_ID")) {
                toastr.warning("Please select paid by account!", "Form validation");
                selectizeCrLedger.focus();
                return;
            }
            if (checkIsEmpty("#DR_LEDGER_ID")) {
                toastr.warning("Please select pay to name!", "Form validation");
                selectizeDrLedger.focus();
                return;
            }
            if ($("#DR_LEDGER_ID").val() === $("#CR_LEDGER_ID").val()) {
                toastr.warning("Debit and Credit Ledger cannot be the same!", "Form Validation");
                selectizeDrLedger.focus();
                return;
            }
            if (checkIsEmpty("#TOTAL_AMOUNT")) {
                toastr.warning("Amount is required!", "Form validation");
                $("#TOTAL_AMOUNT").focus();
                return;
            }

            $('#submitbutton').prop('disabled', true);
            $.ajax({
                url: '/api/acvoucher/create',
                type: 'POST',
                data: $("#create_contra_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': '<?= Session::getUserId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let message = ($("#ID").val() > 0) ?
                                "Contra updated successfully!" :
                                "Contra created successfully!";
                        toastr.success(message, "Success");
                        $("#create_contra_form")[0].reset();
                        selectizeCrLedger.setValue("");
                        selectizeDrLedger.setValue("");
                        const offcanvasElement = document.getElementById('create_update_offcanvas');
                        const offcanvasInstance = bootstrap.Offcanvas.getInstance(offcanvasElement);
                        if (offcanvasInstance)
                            offcanvasInstance.hide();
                        setTimeout(() => {
                            loadDataByDate();
                        }, 300);
                    } else {
                        toastr.error("Failed to create contra. Please try again.", "Error");
                    }
                    $('#submitbutton').prop('disabled', false);
                },
                error: (jqXHR, textStatus, errorThrown) => {
                    toastr.error("An error occurred while processing your request. Please try again.", "Error");
                    $('#submitbutton').prop('disabled', false);
                }
            });
        });
    };
    const update_contra_btn = (id) => {
        let foundVoucher = masterList.find(voucher => parseInt(voucher.ID) === parseInt(id));
        if (foundVoucher) {
            $("#VCH_NO").val(foundVoucher.VCH_NO || "");
            $("#VCH_TYPE").val(foundVoucher.VCH_TYPE || "");
            $("#LONGDATE").val(formatTimestampToDate(foundVoucher.LONGDATE * 1000) || "");
            if (selectizeDrLedger)
                selectizeDrLedger.setValue(foundVoucher.DR_LEDGER_ID || "");
            if (selectizeCrLedger)
                selectizeCrLedger.setValue(foundVoucher.CR_LEDGER_ID || "");
            $("#TOTAL_AMOUNT").val(parseFloat(foundVoucher.TOTAL_AMOUNT || 0).toFixed(2));
            $("#NOTES").val(foundVoucher.NOTES || "");
            $("#ID").val(foundVoucher.ID);
            $("#TAX_AMOUNT").val(foundVoucher.TAX_AMOUNT || "");
            $("#create_update_offcanvas").offcanvas('show');
        } else {
            toastr.error("Contra not found.");
        }
    };
    const delete_contra = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, delete it!",
            customClass: {confirmButton: "btn btn-primary", cancelButton: "btn btn-danger ml-1"},
            buttonsStyling: false,
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/acvoucher/remove/" + id,
                    type: 'GET',
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': '<?= Session::getUserId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        contentType: 'application/json'
                    },
                    success: (resp) => {
                        let json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS) > 0) {
                            Swal.fire({icon: "success", title: "Deleted!", text: "The contra has been deleted.", customClass: {confirmButton: "btn btn-success"}});
                            loadDataByDate();
                        } else {
                            Swal.fire({icon: "error", title: "Error", text: "There was an issue deleting the contra.", customClass: {confirmButton: "btn btn-success"}});
                        }
                    }
                });
            }
        });
    }

    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');
        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange)
            return;
        const array = splitting_the_date_range(dateRange);
        if (!array)
            return;
        const fromDate = array[0];
        const toDate = array[1];
        const companyName = "<?= Session::getCompanyName() ?>";
        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('CONTRA REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});
        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});
        doc.setFontSize(10);
        doc.text(`Date From: ${fromDate}`, 14, 30);
        doc.text(`Date To: ${toDate}`, doc.internal.pageSize.getWidth() - 14, 30, {align: 'right'});
        const startY = 35;
        const columns = [];
        const numericKeys = ['AMOUNT'];
        if (col_sl)
            columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_date)
            columns.push({header: 'Date', dataKey: 'date'});
        if (col_vch_no)
            columns.push({header: 'Vch No', dataKey: 'VCH_NO'});
        if (col_ledger_debited)
            columns.push({header: 'Debited From', dataKey: 'DR_LEDGER_NAME'});
        if (col_ledger_credited)
            columns.push({header: 'Credited To', dataKey: 'CR_LEDGER_NAME'});
        if (col_ref_type)
            columns.push({header: 'Ref Type', dataKey: 'REF_TYPE'});
        if (col_ref_no)
            columns.push({header: 'Ref No', dataKey: 'REF_NO'});
        if (col_inst_no)
            columns.push({header: 'Inst No', dataKey: 'INST_NO'});
        if (col_amount)
            columns.push({header: 'Total Amount', dataKey: 'TOTAL_AMOUNT'});
        let filteredList = masterList;
        if ($("#PARTY_FILTER").val()) {
            filteredList = masterList.filter(row => row.DR_LEDGER_NAME === $("#PARTY_FILTER").val() || row.CR_LEDGER_NAME === $("#PARTY_FILTER").val());
        }

        const rows = filteredList.map((item, index) => {
            const row = {};
            if (col_sl)
                row.sl_no = index + 1;
            if (col_date)
                row.date = formatTimestampToDate(item.LONGDATE * 1000);
            if (col_vch_no)
                row.VCH_NO = item.VCH_NO;
            if (col_ledger_debited)
                row.DR_LEDGER_NAME = item.DR_LEDGER_NAME;
            if (col_ledger_credited)
                row.CR_LEDGER_NAME = item.CR_LEDGER_NAME;
            if (col_ref_type)
                row.REF_TYPE = item.REF_TYPE || '-';
            if (col_ref_no)
                row.REF_NO = item.REF_NO || '-';
            if (col_inst_no)
                row.INST_NO = item.INST_NO || '-';
            if (col_amount)
                row.TOTAL_AMOUNT = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            return row;
        });
        const totals = {};
        if (col_amount)
            totals.TOTAL_AMOUNT = filteredList.reduce((a, b) => a + parseFloat(b.TOTAL_AMOUNT || 0), 0).toFixed(2);
        const footRow = [];
        columns.forEach(col => {
            if (col.dataKey === 'sl_no')
                footRow.push('Total');
            else if (totals[col.dataKey] !== undefined)
                footRow.push(totals[col.dataKey]);
            else
                footRow.push('');
        });
        const columnStyles = {};
        columns.forEach((col, idx) => {
            if (numericKeys.includes(col.dataKey))
                columnStyles[idx] = {halign: 'right'};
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
        doc.save(`CONTRA_REPORT_${fromDate}_to_${toDate}.pdf`);
    }

    function exportTableToExcel() {
        const dateRange = $("#DURATION_DATE").val();
        if (!dateRange)
            return;
        const array = splitting_the_date_range(dateRange);
        if (!array)
            return;
        const fromDate = array[0];
        const toDate = array[1];
        const columns = [];
        if (col_sl)
            columns.push('SL NO');
        if (col_date)
            columns.push('Date');
        if (col_vch_no)
            columns.push('Vch No');
        if (col_ledger_debited)
            columns.push('Debited From');
        if (col_ledger_credited)
            columns.push('Credited To');
        if (col_ref_type)
            columns.push('Ref Type');
        if (col_ref_no)
            columns.push('Ref No');
        if (col_inst_no)
            columns.push('Inst No');
        if (col_amount)
            columns.push('Total Amount');
        let filteredList = masterList;
        if ($("#PARTY_FILTER").val()) {
            filteredList = masterList.filter(row => row.DR_LEDGER_NAME === $("#PARTY_FILTER").val() || row.CR_LEDGER_NAME === $("#PARTY_FILTER").val());
        }

        const rows = filteredList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl)
                row[columns[colIdx++]] = index + 1;
            if (col_date)
                row[columns[colIdx++]] = formatTimestampToDate(item.LONGDATE * 1000);
            if (col_vch_no)
                row[columns[colIdx++]] = item.VCH_NO;
            if (col_ledger_debited)
                row[columns[colIdx++]] = item.DR_LEDGER_NAME;
            if (col_ledger_credited)
                row[columns[colIdx++]] = item.CR_LEDGER_NAME;
            if (col_ref_type)
                row[columns[colIdx++]] = item.REF_TYPE || '-';
            if (col_ref_no)
                row[columns[colIdx++]] = item.REF_NO || '-';
            if (col_inst_no)
                row[columns[colIdx++]] = item.INST_NO || '-';
            if (col_amount)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2);
            return row;
        });
        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});
        const totals = [];
        if (col_sl)
            totals.push('Total');
        if (col_date)
            totals.push('');
        if (col_vch_no)
            totals.push('');
        if (col_ledger_debited)
            totals.push('');
        if (col_ledger_credited)
            totals.push('');
        if (col_ref_type)
            totals.push('');
        if (col_ref_no)
            totals.push('');
        if (col_inst_no)
            totals.push('');
        if (col_amount)
            totals.push(filteredList.reduce((acc, row) => acc + parseFloat(row.TOTAL_AMOUNT || 0), 0).toFixed(2));
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Contra Report");
        XLSX.writeFile(workbook, `CONTRA_REPORT_${fromDate}_to_${toDate}.xlsx`);
    }
</script>