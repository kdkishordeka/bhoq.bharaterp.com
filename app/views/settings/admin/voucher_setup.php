<?php
$rows = $data["ledgers"];
require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Voucher Setup</h4>
                    <h6>Manage your settings on portal</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_new_voucher_setup"><i class="ti ti-circle-plus me-1"></i>NEW</a>
            </div>
        </div>
        <div class="settings-wrapper d-flex">
            <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px;">
                <div class="sidebar-inner slimscroll">
                    <div id="sidebar-menu5" class="sidebar-menu">
                        <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                        <ul>
                            <?php foreach (Menu::getSettingsMenu() as $menu): ?>
                                <li class="submenu" style="margin-bottom: 2px;">
                                    <a href="javascript:void(0);">
                                        <i data-feather="<?= $menu['icon']; ?>"></i>
                                        <span><?= $menu['label']; ?></span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <?php if (!empty($menu['sub_menu'])): ?>
                                        <ul>
                                            <?php foreach ($menu['sub_menu'] as $sub): ?>
                                                <li><a href="<?= $sub['url']; ?>"><?= $sub['label']; ?></a></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card flex-fill mb-0 w-50">
                <!--                <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                                    <div class="search-set">
                                        <div class="search-input">
                                            <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                                        </div>
                                    </div>
                                    <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                                        <div class="dropdown">
                                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center" data-bs-toggle="dropdown">
                                                Status
                                            </a>
                                            <ul class="dropdown-menu  dropdown-menu-end p-3">
                                                <li>
                                                    <a href="javascript:void(0);" class="dropdown-item rounded-1">Active</a>
                                                </li>
                                                <li>
                                                    <a href="javascript:void(0);" class="dropdown-item rounded-1">Inactive</a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>-->
                <div class="card-body p-0">
                    <div class="table-responsive no-search">
                        <table class="table datatable">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 25px;">Sl No</th>
                                    <th>Voucher Name</th>
                                    <th>Voucher Category</th>
                                    <th>Voucher Prefix</th>
                                    <th>Print Name</th>
                                    <th>Description</th>
                                    <th class="text-center" style="width: 25px;">Action</th>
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
</div>
<form id="vch_type_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="vch_type_sidebar">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Voucher</h3>
                <p class="text-light">Add new voucher or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label>Voucher Name :</label>
                        <input class="form-control" type="text" <?= Session::getTextFieldValue("CATEGORY_NAME", NULL) ?> readonly/>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label>Parent Group :</label>
                        <input class="form-control" type="text" <?= Session::getTextFieldValue("VOUCHER_NAME", NULL) ?> readonly/>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Description :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>/>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label>Voucher Prefix :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("VOUCHER_PREFIX", NULL) ?>/>
                    </div>
                </div>
                <div class="col-12 col-sm-6">
                    <div class="input-blocks">
                        <label>Print Name :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PRINT_NAME", NULL) ?>/>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Default Party :</label>
                        <select <?= Session::getTextFieldValue("PARTY_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Default Cash Ledger :</label>
                        <select <?= Session::getTextFieldValue("CASH_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Default Account :</label>
                        <select <?= Session::getTextFieldValue("AC_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Default Bank Ledger :</label>
                        <select <?= Session::getTextFieldValue("BANK_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Gift Card Ledger :</label>
                        <select <?= Session::getTextFieldValue("GIFT_CARD_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Delivery Charge :</label>
                        <select <?= Session::getTextFieldValue("DELIVERY_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Vat Ledger :</label>
                        <select <?= Session::getTextFieldValue("VAT_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Gst Ledger :</label>
                        <select <?= Session::getTextFieldValue("GST_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Cess Ledger :</label>
                        <select <?= Session::getTextFieldValue("CESS_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>TCS Ledger :</label>
                        <select <?= Session::getTextFieldValue("TCS_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Rebate Ledger :</label>
                        <select <?= Session::getTextFieldValue("REBATE_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Discount Ledger :</label>
                        <select <?= Session::getTextFieldValue("DISCOUNT_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Extra Charge Ledger :</label>
                        <select <?= Session::getTextFieldValue("EXTRA_CHARGE_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Adjustment Ledger :</label>
                        <select <?= Session::getTextFieldValue("ADJUSTMENT_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="input-blocks">
                        <label>Round Off Ledger :</label>
                        <select <?= Session::getTextFieldValue("ROUND_OFF_LEDGER_ID", NULL) ?>>
                            <option value="0">N/A</option>
                            <?php
                            foreach ($rows as $row) {
                                ?>
                                <option value="<?= $row["ID"] ?>"><?= $row["LEDGER_NAME"] ?></option>
                                <?php
                            }
                            ?>
                        </select>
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
                    <a href="javascript:void(0);" id="btnSubmit" class="btn btn-primary w-100" 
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
    let masterList = [];
    let selectizePartyLedger;
    let selectizeCashLedger;
    let selectizeAcLedger;
    let selectizeBankLedger;
    let selectizeGiftCardLedger;
    let selectizeDeliveryLedger;
    let selectizeVatLedger;
    let selectizeGstLedger;
    let selectizeCessLedger;
    let selectizeTcsLedger;
    let selectizeRebateLedger;
    let selectizeDiscountLedger;
    let selectizeExtraChargeLedger;
    let selectizeAdjustmentLedger;
    let selectizeRoundOffLedger;

    $(document).ready(() => {
        load_data();

        $('#PARTY_LEDGER_ID').selectize(setSelectizeOptions);
        selectizePartyLedger = $('#PARTY_LEDGER_ID')[0].selectize;

        $('#CASH_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeCashLedger = $('#CASH_LEDGER_ID')[0].selectize;

        $('#AC_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeAcLedger = $('#AC_LEDGER_ID')[0].selectize;

        $('#BANK_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeBankLedger = $('#BANK_LEDGER_ID')[0].selectize;

        $('#GIFT_CARD_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeGiftCardLedger = $('#GIFT_CARD_LEDGER_ID')[0].selectize;

        $('#DELIVERY_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeDeliveryLedger = $('#DELIVERY_LEDGER_ID')[0].selectize;

        $('#VAT_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeVatLedger = $('#VAT_LEDGER_ID')[0].selectize;

        $('#GST_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeGstLedger = $('#GST_LEDGER_ID')[0].selectize;

        $('#CESS_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeCessLedger = $('#CESS_LEDGER_ID')[0].selectize;

        $('#TCS_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeTcsLedger = $('#TCS_LEDGER_ID')[0].selectize;

        $('#REBATE_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeRebateLedger = $('#REBATE_LEDGER_ID')[0].selectize;

        $('#DISCOUNT_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeDiscountLedger = $('#DISCOUNT_LEDGER_ID')[0].selectize;

        $('#EXTRA_CHARGE_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeExtraChargeLedger = $('#EXTRA_CHARGE_LEDGER_ID')[0].selectize;

        $('#ADJUSTMENT_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeAdjustmentLedger = $('#ADJUSTMENT_LEDGER_ID')[0].selectize;

        $('#ROUND_OFF_LEDGER_ID').selectize(setSelectizeOptions);
        selectizeRoundOffLedger = $('#ROUND_OFF_LEDGER_ID')[0].selectize;

        inputNextInput("#DESCRIPTION", "#VOUCHER_PREFIX");
        inputNextInput("#VOUCHER_PREFIX", "#PRINT_NAME");
        otherNextSelectize("#PRINT_NAME", selectizePartyLedger);

        selectizeEnterKeyEvent(selectizePartyLedger, selectizeCashLedger);
        selectizeEnterKeyEvent(selectizeCashLedger, selectizeAcLedger);
        selectizeEnterKeyEvent(selectizeAcLedger, selectizeBankLedger);
        selectizeEnterKeyEvent(selectizeBankLedger, selectizeGiftCardLedger);
        selectizeEnterKeyEvent(selectizeGiftCardLedger, selectizeDeliveryLedger);
        selectizeEnterKeyEvent(selectizeDeliveryLedger, selectizeVatLedger);
        selectizeEnterKeyEvent(selectizeVatLedger, selectizeGstLedger);
        selectizeEnterKeyEvent(selectizeGstLedger, selectizeCessLedger);
        selectizeEnterKeyEvent(selectizeCessLedger, selectizeTcsLedger);
        selectizeEnterKeyEvent(selectizeTcsLedger, selectizeRebateLedger);
        selectizeEnterKeyEvent(selectizeRebateLedger, selectizeDiscountLedger);
        selectizeEnterKeyEvent(selectizeDiscountLedger, selectizeExtraChargeLedger);
        selectizeEnterKeyEvent(selectizeExtraChargeLedger, selectizeAdjustmentLedger);
        selectizeEnterKeyEvent(selectizeAdjustmentLedger, selectizeRoundOffLedger);
        selectizeFormTrigger(selectizeRoundOffLedger, "#btnSubmit");
        submitFormData();
    });

    const submitFormData = () => {
        $("#btnSubmit").on("click", (e) => {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            $btn.prop('disabled', true);

            $.ajax({
                url: "/api/voucher_type/update",
                type: "POST",
                data: $("#vch_type_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Voucher Type updated successfully!", "Success", {closeButton: true, tapToDismiss: false});
                        $("#vch_type_sidebar").offcanvas('hide');
                    }
                },
                error: function (xhr, status, error) {
                    toastr.error("An error occurred while updating voucher type", "Error");
                },
                complete: function () {
                    $btn.prop('disabled', false);
                }
            });
        });
    };

    const load_data = () => {

        $.ajax({
            url: "/api/voucher_type",
            type: "GET",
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
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();

        for (let i = 0; i < masterList.length; i++) {
            let row = masterList[i];

            let newRow = [
                i + 1,
                row.VOUCHER_NAME,
                row.CATEGORY_NAME,
                row.VOUCHER_PREFIX,
                row.PRINT_NAME,
                row.DESCRIPTION,
                `<td class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item"><img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">View Details</a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="update_voucher_type(${row.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Update Voucher</a>
                        </li>						
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item" onclick="set_defaul(${row.ID})"><img src="/assets/img/icons/edit.svg" class="me-2" alt="img">Set Default</a>
                        </li>						
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw();
            table.cell(i, 6).nodes().to$().addClass('text-center');
        }
        table.draw();
    };

    const update_voucher_type = (id) => {
        let foundVoucherType = masterList.find(item => parseInt(item.ID) === parseInt(id));

        if (foundVoucherType) {
            $("#CATEGORY_NAME").val(foundVoucherType.CATEGORY_NAME);
            $("#VOUCHER_NAME").val(foundVoucherType.VOUCHER_NAME);
            $("#DESCRIPTION").val(foundVoucherType.DESCRIPTION);
            $("#VOUCHER_PREFIX").val(foundVoucherType.VOUCHER_PREFIX);
            $("#PRINT_NAME").val(foundVoucherType.PRINT_NAME);
            selectizePartyLedger.setValue(foundVoucherType.PARTY_LEDGER_ID);
            selectizeCashLedger.setValue(foundVoucherType.CASH_LEDGER_ID);
            selectizeAcLedger.setValue(foundVoucherType.AC_LEDGER_ID);
            selectizeBankLedger.setValue(foundVoucherType.BANK_LEDGER_ID);
            selectizeGiftCardLedger.setValue(foundVoucherType.GIFT_CARD_LEDGER_ID);
            selectizeDeliveryLedger.setValue(foundVoucherType.DELIVERY_LEDGER_ID);
            selectizeVatLedger.setValue(foundVoucherType.VAT_LEDGER_ID);
            selectizeGstLedger.setValue(foundVoucherType.GST_LEDGER_ID);
            selectizeCessLedger.setValue(foundVoucherType.CESS_LEDGER_ID);
            selectizeTcsLedger.setValue(foundVoucherType.TCS_LEDGER_ID);
            selectizeRebateLedger.setValue(foundVoucherType.REBATE_LEDGER_ID);
            selectizeDiscountLedger.setValue(foundVoucherType.DISCOUNT_LEDGER_ID);
            selectizeExtraChargeLedger.setValue(foundVoucherType.EXTRA_CHARGE_LEDGER_ID);
            selectizeAdjustmentLedger.setValue(foundVoucherType.EXTRA_CHARGE_LEDGER_ID);
            selectizeRoundOffLedger.setValue(foundVoucherType.ADJUSTMENT_LEDGER_ID);
            $("#ID").val(foundVoucherType.ID);
            $("#vch_type_sidebar").offcanvas('show');

            setTimeout(() => {
                $("#DESCRIPTION").focus();
            }, 300);
        }
    };

    const set_defaul = (id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/voucher_type/set_default_data/",
                    type: 'POST',
                    data: {ID: id},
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
                                title: "Updated!",
                                text: "The default value has been updated successfully.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            loadData();
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue updating the default value.",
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
                            text: "There was an issue updating the default value.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The default value update has been cancelled.",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };
</script>
