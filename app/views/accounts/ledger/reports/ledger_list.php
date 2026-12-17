<?php
$states = $data["states"];

$lgl = $data["ledger_groups"];
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo ReportConfig::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

require view_path . "/global/head.php";
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Ledger List</h4>
                    <h6>Manage your ledger report</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" onclick="sync_ledger_master_data()"><i class="ti ti-refresh"></i></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf" id="generate-pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel" id="generate-excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                </li>
                <li class="me-2">
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Import" onclick="open_import_ledger()"><i class="ti ti-file-import"></i></a>
                </li>
            </ul>
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_ledger_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
            </div>
        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '10px 10px 0px 10px' : '10px 0px 0px 0px' ?>">


            <div class="col-xl-6 col-sm-6 col-6">
                <div class="card color-info bg-primary mb-4">
                    <h3 class="counters">0</h3>
                    <p>Legder</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Debit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Credit</p>
                </div>
            </div>

            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary mb-4 text-end">
                    <h3 class="counters">0</h3>
                    <p>Total Balance</p>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                    <div class="ms-3 d-flex align-items-center">
                        <input type="checkbox" id="hideZeroBalance" class="form-check-input me-2" onchange="updateDataTable()">
                        <label for="hideZeroBalance" class="form-check-label mb-0">Hide Zero Bal</label>
                    </div>
                    <div class="ms-3">
                        <select id="filter_group" class="form-select" onchange="updateDataTable()" style="max-width: 150px;">
                            <option value="">All Groups</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">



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
                                        "Image",
                                        "Party Name",
                                        "Alias Name",
                                        "Group Name",
                                        "Debit",
                                        "Credit",
                                        "Balance",
                                        "Cr/Dr",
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


            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>


                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th style="width: 20px">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config)) { ?> <th>Party Name</th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config)) { ?> <th style="width: 100px;">Group</th><?php } ?>
                                <?php if (Session::isRreportConfig(5, $report_config)) { ?> <th class="text-end" style="width: 100px;">Debit</th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config)) { ?> <th class="text-end" style="width: 100px;">Credit</th><?php } ?>
                                <?php if (Session::isRreportConfig(7, $report_config)) { ?> <th class="text-end" style="width: 100px;">Balance</th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th class="text-center" style="width: 20px;">Cr/Dr</th><?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th class="text-center" style="width: 15px;">Action</th><?php } ?>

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

<form id="ledger_form">
    <div class="offcanvas offcanvas-end" id="create_update_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Create & Update Legder</h3>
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

<div class="sidebar-themesettings offcanvas offcanvas-end" id="upload_image_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Upload Image</h3>
            <p class="text-light">Add new ledger or modify existing ones easily.</p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body">
        <div class="row">
            <div class="col-lg-12">
                <div class="input-blocks image-upload-down">
                    <label>Upload Image</label>
                    <div class="image-upload download">
                        <input type="file" name="image_link" id="fileupload" onchange="loadFile(event)" multiple>
                        <div class="image-uploads">
                            <img src="/assets/img/download-img.png" alt="img">
                            <h4>Drag and drop a <span>file to upload</span></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-12" id="imageupload">
                <div class="add-choosen">
                    <div class="phone-img" style="margin-left: 0px; width: 100%; margin-top: 5px; height: 100%;">
                        <img id="image_pre" style="max-width: 100%" src="/assets/img/products/phone-add-2.png" alt="image">
                        <a href="javascript:void(0);"><i data-feather="x" class="x-square-add remove-product"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" name="ID" id="IMAGE_ID" value="0"/>
    <div class="p-3 pt-0">
        <div class="row gx-3">
            <div class="col-6">
                <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                   role="button" aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </a>
            </div>
            <div class="col-6">
                <a href="javascript:void(0);" id="imagesubmitbutton" class="btn btn-primary w-100" 
                   role="button" aria-label="Submit Selection">
                    Update Image
                </a>
            </div>
        </div>
    </div>
</div>

<form id="ledger_opening_update_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="update_ledger_opening_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Ledger opening balance</h3>
                <p class="text-light">Legder opening modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Ledger Name :</label>
                    <input type="text" class="form-control" id="OP_LEDGER_NAME" readonly/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Ledger Group :</label>
                    <input type="text" class="form-control" id="OP_LEDGER_GROUP" readonly/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Opening Balance :</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="OPENING_BALANCE" id="OP_OPENING_BALANCE" oninput="validateDecimal(event)"/>
                        <select class="form-control" style="width: 40px" name="CRDR" id="OP_CRDR">
                            <option value="CR">CR</option>
                            <option value="DR">DR</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" id="OP_ID" name="ID"/>
        <input type="hidden" id="OP_LEDGER_ID" name="LEDGER_ID"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitopeningbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-check me-1"></i>Submit  <!-- Changed to 'check' icon -->
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="modal fade" id="ptpModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Record Promise to Pay</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ptpLid">
                <h4 id="ptpName" class="mb-3 text-primary"></h4>
                <div class="form-group">
                    <label>Promised Date</label>
                    <input type="date" class="form-control" id="ptpDate" min="<?= date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Note / Remarks</label>
                    <textarea class="form-control" id="ptpNote" rows="3" placeholder="e.g. Will pay by Cheque"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="savePtp()">Set Reminder</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="creditLimitModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Credit Limit</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="clLid">
                <h5 id="clName" class="mb-3 text-primary"></h5>
                <div class="form-group">
                    <label>Credit Limit (₹)</label>
                    <input type="number" class="form-control" id="clAmount" placeholder="0.00">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveCreditLimit()">Update Limit</button>
            </div>
        </div>
    </div>
</div>

<form id="ledger_import_form" enctype="multipart/form-data">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="import_ledger_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Import Ledger</h3>
                <p class="text-light">Upload csv file to import ledgers.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <p>Download sample file from <a href="/assets/sample_ledger.csv" download class="text-primary">here</a>.</p>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Select CSV File :</label>
                    <input type="file" class="form-control" name="import_file" id="import_file" accept=".csv" required/>
                </div>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset Settings">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitimportbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit Selection">
                        <i class="ti ti-upload me-1"></i>Upload
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>

<script>
    const open_import_ledger = () => {
        $("#import_ledger_offcanvas").offcanvas("show");
    };

    $(document).ready(() => {
        $("#submitimportbutton").click((e) => {
            e.preventDefault();
            $("#submitimportbutton").prop('disabled', true);

            var formData = new FormData($("#ledger_import_form")[0]);

            $.ajax({
                url: "/api/ledger/import_csv",
                type: "POST",
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#ledger_import_form")[0].reset();
                        $("#import_ledger_offcanvas").offcanvas('hide');
                        $("#submitimportbutton").prop('disabled', false);
                        load_all_data();
                        toastr.success(json.MESSAGE || "Ledgers imported successfully", "Success", {closeButton: true, tapToDismiss: false});
                    } else {
                        $("#submitimportbutton").prop('disabled', false);
                        let errorMsg = json.MESSAGE || "Failed to import ledgers";
                        toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: (xhr, status, error) => {
                    $("#submitimportbutton").prop('disabled', false);
                    let errorMsg = "An error occurred while processing your request";
                    if (xhr.responseJSON && xhr.responseJSON.MESSAGE) {
                        errorMsg = xhr.responseJSON.MESSAGE;
                    }
                    toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                }
            });
        });
    });

    let stateList = <?php echo json_encode($states); ?>;
    let masterList = [];
    let groupList = <?php echo json_encode($lgl); ?>;
    let selectizeLedgerGroup;
    let selectizeState;
    let ptpMap = {};
    const loadPtpData = () => {
        $.ajax({
            url: '/api/collections/get_priority_list',
            type: 'GET',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS) {
                    json.RS.forEach(item => {
                        if (item.PTP)
                            ptpMap[item.LID] = item.PTP;
                    });
                    updateDataTable();
                }
            }
        });
    };




    let config = <?php echo json_encode($report_config); ?> || [];
    const cfg = config || [];
            const col_sl = parseInt(cfg[0] ?? 1);
            const col_image = parseInt(cfg[1] ?? 0);
            const col_ledger_name = parseInt(cfg[2] ?? 1);
            const col_alias = parseInt(cfg[3] ?? 0);
            const col_group = parseInt(cfg[4] ?? 1);
            const col_debit = parseInt(cfg[5] ?? 1);
            const col_credit = parseInt(cfg[6] ?? 1);
            const col_balance = parseInt(cfg[7] ?? 1);
            const col_crdr = parseInt(cfg[8] ?? 1);
            const col_action = parseInt(cfg[9] ?? 1);


    $(document).ready(() => {
        $('#CHILD_GROUP_ID').selectize(setSelectizeOptions);
        selectizeLedgerGroup = $('#CHILD_GROUP_ID')[0].selectize;

        selectizeLedgerGroup.on('change', (value) => {
            console.log('Selected value:', value);
            changeLegderGroup(value);
            $("#INVENTORY_VALUE").focus();
        });

        if (stateList.length > 0) {
            $('#STATE_ID').selectize(setSelectizeOptions);
            selectizeState = $('#STATE_ID')[0].selectize;

            selectizeState.on('change', (value) => {
                console.log('Selected value:', value);
                let data = stateList.find((item) => parseInt(item.ID) === parseInt(value));
                if (data) {
                    $("#STATE").val(data.PLACE_NAME);
                    $("#STATE_CODE").val(data.PLACE_CODE);
                }
            });
        }

        setupFormKeyEvents("#ledger_form", "#submitbutton");
        setupFormKeyEvents("#ledger_address_update_form", "#submitaddressbutton");
        setupFormKeyEvents("#ledger_opening_update_form", "#submitopeningbutton");

        $("#create_update_offcanvas").on('shown.bs.offcanvas', () => {
            $("#LEDGER_NAME").focus();
        });

        $("#address_update_offcanvas").on('shown.bs.offcanvas', () => {
            $("#ADDRESS").focus();
        });

        $("#update_ledger_opening_offcanvas").on('shown.bs.offcanvas', () => {
            $("#OP_OPENING_BALANCE").focus();
        });


        $('#generate-pdf').click(function () {
            generatePDF();
        });

        $('#generate-excel').click(function () {
            exportTableToExcel();
        });

        load_all_data();
        loadPtpData();
        open_ledger_create_form();
        update_image();
        save_dataset_column();
        changetabledata();
        create_ledger_master();
        update_ledger_address();
        update_ledger_opening();
        openLedgerDraftFromQuery();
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
                url: "/api/tbl_config/setdata/LEDGER_LIST",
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


    const create_ledger_master = () => {
        $(document).on("click", "#submitbutton", (e) => {
            e.preventDefault();
            $("#submitbutton").prop('disabled', true);
            if (checkIsEmpty("#LEDGER_NAME")) {
                toastr.error("Ledger name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                $("#submitbutton").prop('disabled', false);
                return;
            }
            if (checkIsEmpty("#CHILD_GROUP_ID")) {
                toastr.error("Ledger group field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                selectizeLedgerGroup.focus();
                $("#submitbutton").prop('disabled', false);
                return;
            }

            $("#OPENING_BALANCE").val($("#OPENING_BALANCE").val() === "" ? "0" : parseFloat($("#OPENING_BALANCE").val()));

            $.ajax({
                url: "/api/ledger/create",
                type: "POST",
                data: $("#ledger_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#ledger_form")[0].reset();
                        selectizeLedgerGroup.setValue("");
                        $("#create_update_offcanvas").offcanvas('hide');
                        $("#submitbutton").prop('disabled', false);
                        load_all_data();
                        toastr.success("Ledger form submitted successfully", "Success", {closeButton: true, tapToDismiss: false});
                    } else {
                        // Handle API success=false case
                        $("#submitbutton").prop('disabled', false);
                        let errorMsg = json.MESSAGE || "Failed to create ledger";
                        toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: (xhr, status, error) => {
                    $("#submitbutton").prop('disabled', false);
                    let errorMsg = "An error occurred while processing your request";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMsg = xhr.statusText;
                    }
                    toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                }
            });
        });
    };

    const update_ledger_address = () => {
        $(document).on("click", "#submitaddressbutton", (e) => {
            e.preventDefault();
            $("#submitaddressbutton").prop('disabled', true);
            $.ajax({
                url: "/api/ledger/create",
                type: "POST",
                data: $("#ledger_address_update_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#ledger_address_update_form")[0].reset();
                        $("#address_update_offcanvas").offcanvas('hide');
                        $("#submitaddressbutton").prop('disabled', false);
                        load_all_data();
                        toastr.success("Ledger address form submitted successfully", "Success", {closeButton: true, tapToDismiss: false});
                    } else {
                        // Handle API success=false case
                        $("#submitaddressbutton").prop('disabled', false);
                        let errorMsg = json.MESSAGE || "Failed to update ledger address";
                        toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: (xhr, status, error) => {
                    $("#submitaddressbutton").prop('disabled', false);
                    let errorMsg = "An error occurred while processing your request";
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMsg = xhr.statusText;
                    }
                    toastr.error(errorMsg, "Error", {closeButton: true, tapToDismiss: false});
                }
            });
        });
    };

    const update_ledger_opening = () => {
        $(document).on("click", "#submitopeningbutton", (e) => {
            e.preventDefault();
            $("#submitopeningbutton").attr("disabled", true);

            let id = $("#OP_ID").val();
            let leg_id = $("#OP_LEDGER_ID").val();
            let crdr = $("#CRDR").val();
            let credit = 0;
            let debit = 0;

            if (crdr === "CR") {
                credit = $("#OP_OPENING_BALANCE").val();
            }
            if (crdr === "DR") {
                debit = $("#OP_OPENING_BALANCE").val();
            }
            $.ajax({
                url: "/api/ledger/update_opening_balance",
                type: "POST",
                data: {ID: id, LEDGER_ID: leg_id, DEBIT: debit, CREDIT: credit, CRDR: crdr},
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
                        $("#ledger_opening_update_form")[0].reset();
                        $("#update_ledger_opening_offcanvas").offcanvas('hide');
                        $("#submitopeningbutton").prop('disabled', false);
                        load_all_data();
                        toastr.success("Ledger opening form submitted successfully", "Success", {closeButton: true, tapToDismiss: false});
                    }
                },
                complete: () => {
                    $("#submitopeningbutton").attr("disabled", false);
                },
                error: () => {
                    $("#submitopeningbutton").attr("disabled", false);
                }
            });
        });
    };

    const open_ledger_create_form = () => {
        $(document).on("click", "#add_ledger_btn", () => {
            $("#ledger_form")[0].reset();
            selectizeLedgerGroup.setValue("");
            $("#ID").val(0);
            $("#PARENT_GROUP_ID").val(0);
            $("#HAS_ADDRESS").val("");
            $("#create_update_offcanvas").offcanvas('show');
        });
    };

    function openLedgerDraftFromQuery() {
        const params = new URLSearchParams(window.location.search);
        const hasDraft = params.has("ai_new") || params.has("name") || params.has("phone") || params.has("gstin") || params.has("email") || params.has("group") || params.has("address") || params.has("city") || params.has("state") || params.has("pan") || params.has("opening");
        if (!hasDraft) {
            return;
        }

        $("#ledger_form")[0].reset();
        $("#ID").val(0);
        $("#PARENT_GROUP_ID").val(0);
        $("#HAS_ADDRESS").val("");

        const name = params.get("name") || "";
        const group = params.get("group") || "";
        const phone = params.get("phone") || "";
        const gstin = params.get("gstin") || "";
        const email = params.get("email") || "";
        const pan = params.get("pan") || "";
        const address = params.get("address") || "";
        const city = params.get("city") || "";
        const state = params.get("state") || "";
        const opening = params.get("opening") || "";
        const crdr = params.get("crdr") || "";

        if (name) {
            $("#LEDGER_NAME").val(name.toUpperCase());
        }
        if (group && selectizeLedgerGroup) {
            selectizeLedgerGroup.setValue(group);
        }
        if (phone) {
            $("#PHONE_NO").val(phone.replace(/\D/g, ""));
        }
        if (gstin) {
            $("#GSTN").val(gstin.toUpperCase());
        }
        if (email) {
            $("#EMAIL").val(email.toLowerCase());
        }
        if (pan) {
            $("#PAN_IT_NO").val(pan.toUpperCase());
        }
        if (address) {
            $("#ADDRESS").val(address.toUpperCase());
        }
        if (city) {
            $("#CITY").val(city.toUpperCase());
        }
        if (state) {
            $("#STATE").val(state.toUpperCase());
<?php if (count($states) > 0) { ?>
            const foundState = stateList.find((st) => (st.PLACE_NAME || "").toUpperCase() === state.toUpperCase() || String(st.PLACE_CODE || "") === state);
            if (foundState && selectizeState) {
                selectizeState.setValue(foundState.ID);
            }
<?php } ?>
        }
        if (opening) {
            $("#OPENING_BALANCE").val(opening);
        }
        if (crdr) {
            $("#CRDR").val(crdr.toUpperCase() === "CR" ? "CR" : "DR");
        }

        $("#create_update_offcanvas").offcanvas('show');
    }

    const update_ledger_btn_click = (id) => {
        let ledger = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (ledger) {
            $("#LEDGER_NAME").val(ledger.LEDGER_NAME);
            $("#LEDGER_ALIAS").val(ledger.LEDGER_ALIAS);
            selectizeLedgerGroup.setValue(ledger.CHILD_GROUP_ID);
            $("#NATURE").val(ledger.NATURE);
            $("#INVENTORY_VALUE").val(ledger.INVENTORY_VALUE);
            $("#COST_CENTER").val(ledger.COST_CENTER);
            $("#GST_APPLICABLE").val(ledger.GST_APPLICABLE);
            $("#MAINTAIN_OUTSTANDING").val(ledger.MAINTAIN_OUTSTANDING);
            $("#PARENT_GROUP_ID").val(ledger.PARENT_GROUP_ID);
            $("#HAS_ADDRESS").val(ledger.HAS_ADDRESS);
            $("#ADDRESS").val(ledger.ADDRESS);
            $("#CITY").val(ledger.CITY);

<?php if (count($states) > 0) { ?>
                let state = stateList.find((st) => st.PLACE_NAME === ledger.STATE);
                if (state) {
                    selectizeState.setValue(state.ID);
                }

<?php } ?>
            $("#STATE").val(ledger.STATE);
            $("#STATE_CODE").val(ledger.STATE_CODE);
            $("#ZIP").val(ledger.ZIP);
            $("#GSTN").val(ledger.GSTN);
            $("#PAN_IT_NO").val(ledger.PAN_IT_NO);
            $("#PHONE_NO").val(ledger.PHONE_NO);
            $("#EMAIL").val(ledger.EMAIL);

            // Handle opening balance and CR/DR
            let openingBalance = parseFloat(ledger.OPENING_BALANCE) || 0;
            if (openingBalance < 0) {
                $("#OPENING_BALANCE").val(Math.abs(openingBalance));
                $("#CRDR").val('CR');
            } else {
                $("#OPENING_BALANCE").val(openingBalance);
                $("#CRDR").val('DR');
            }

            $("#ID").val(ledger.ID);
            $("#create_update_offcanvas").offcanvas('show');
        }
    };

    const update_opening_btn_click = (id) => {
        let ledger = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (ledger) {
            $.ajax({
                url: "/api/ledger/get_opening_by_ledger_id/" + ledger.ID,
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = (typeof resp === "string") ? JSON.parse(resp) : resp;

                    let success = parseInt(json.SUCCESS || 0);
                    let data = json.RS || {};

                    if (success === 0) {
                        data = {
                            ID: 0,
                            LEDGER_ID_AC: ledger.ID,
                            CRDR: "CR",
                            CREDIT: 0.00,
                            DEBIT: 0.00
                        };
                    }

                    $("#OP_LEDGER_NAME").val(ledger.LEDGER_NAME || "");
                    $("#OP_LEDGER_GROUP").val(ledger.CHILD_GROUP_NAME || "");
                    $("#OP_ID").val(data.ID || 0);
                    $("#OP_LEDGER_ID").val(data.LEDGER_ID_AC || 0);

                    if (data.CRDR === "CR") {
                        $("#OP_OPENING_BALANCE").val(data.CREDIT || 0);
                        $("#OP_CRDR").val("CR");
                    } else if (data.CRDR === "DR") {
                        $("#OP_OPENING_BALANCE").val(data.DEBIT || 0);
                        $("#OP_CRDR").val("DR");
                    }

                    // Bootstrap 5 correct offcanvas show
                    let offcanvasEl = document.getElementById("update_ledger_opening_offcanvas");
                    let offcanvas = new bootstrap.Offcanvas(offcanvasEl);
                    offcanvas.show();
                }
            });
        }
    };

    const load_all_data = () => {
        $.ajax({
            url: "/api/ledger",
            type: "GET",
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

                // Populate Group Filter
                let groupSet = new Set(masterList.map(item => item.CHILD_GROUP_NAME).filter(Boolean));
                let groupSel = $("#filter_group");
                // Keep first option
                groupSel.find('option:not(:first)').remove();
                Array.from(groupSet).sort().forEach(g => {
                    groupSel.append(new Option(g, g));
                });

                updateDataTable();
            }
        });
    };


    const updateDataTable = () => {
        // Build Column Definitions
        let col_def = [];
        if (col_sl)
            col_def.push({title: "Sl"});
        if (col_ledger_name)
            col_def.push({title: "Ledger Name"});
        if (col_group)
            col_def.push({title: "Group"});
        if (col_debit)
            col_def.push({title: "Debit", className: "text-end"});
        if (col_credit)
            col_def.push({title: "Credit", className: "text-end"});
        if (col_balance)
            col_def.push({title: "Balance", className: "text-end"});
        if (col_crdr)
            col_def.push({title: "Cr/Dr"});
        if (col_action)
            col_def.push({title: "Action", className: "text-center"});

        // Get filter value
        const partyFilter = ($("#filter_party_name").val() || "").toLowerCase();
        const hideZero = $("#hideZeroBalance").is(":checked");
        const groupFilter = $("#filter_group").val();

        let table = $('.datatable').DataTable();
        table.clear();

        // Determine visible column positions based on config mapping
        let colPos = {};
        let idx = 0;
        if (col_sl) {
            colPos.sl = idx++;
        }
        if (col_ledger_name) {
            colPos.name = idx++;
        }
        if (col_group) {
            colPos.group = idx++;
        }
        if (col_debit) {
            colPos.debit = idx++;
        }
        if (col_credit) {
            colPos.credit = idx++;
        }
        if (col_balance) {
            colPos.balance = idx++;
        }
        if (col_crdr) {
            colPos.crdr = idx++;
        }
        if (col_action) {
            colPos.action = idx++;
        }

        // Calculate Max Balance for Visual Bars
        let maxBal = 0;
        masterList.forEach(m => maxBal = Math.max(maxBal, Math.abs(parseFloat(m.BALANCE || 0))));

        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];

            // Filter by Party Name
            if (partyFilter && !(data.LEDGER_NAME || '').toLowerCase().includes(partyFilter)) {
                continue;
            }

            // Filter Zero Balance
            if (hideZero && parseFloat(data.BALANCE || 0) === 0) {
                continue;
            }

            // Filter Group
            if (groupFilter && data.CHILD_GROUP_NAME !== groupFilter) {
                continue;
            }

            // Build name cell (may include image & alias depending on config)
            let nameCellParts = [];
            if (col_image) {
                let imgSrc = !data.IMAGE || data.IMAGE === "" ? "/assets/img/users/user-08.jpg" : data.IMAGE;
                nameCellParts.push(`<a onclick="update_item_image(${data.ID})" class="avatar avatar-md me-2"><img src="${imgSrc}" alt="${escapeHtml(data.LEDGER_NAME || '')}"></a>`);
            }
            // Main name + optional alias
            let ledgerLink = `<a href="/ledger/ledger_statement/${data.UUID}">${escapeHtml(data.LEDGER_NAME || '')}`;
            if (col_alias && data.LEDGER_ALIAS) {
                ledgerLink += `<br/><small class="text-muted">${escapeHtml(data.LEDGER_ALIAS)}</small>`;
            }

            // Contact Icons
            let contactIcons = "";
            if (data.PHONE_NO)
                contactIcons += `<i class="fa fa-phone text-success ms-2" title="${data.PHONE_NO}"></i>`;
            // Warning for Debtors without Phone
            else if ((data.CHILD_GROUP_NAME || "").includes("DEBTOR"))
                contactIcons += `<i class="fa fa-exclamation-triangle text-warning ms-2" title="Missing Phone"></i>`;

            ledgerLink += contactIcons;

            // PTP Badge
            let ptp = ptpMap[data.ID];
            if (ptp) {
                let color = ptp.BROKEN ? 'badge bg-danger' : 'badge bg-warning';
                let text = ptp.BROKEN ? 'BROKEN' : 'PTP ' + ptp.DATE;
                ledgerLink += ` <span class="${color} ms-1" style="font-size:10px">${text}</span>`;
            }
            nameCellParts.push(ledgerLink += `</a>`);
            let nameCell = `<div class="d-flex align-items-center">${nameCellParts.join('')}</div>`;


            // Build action cell
            let actionCell = `<div class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="/ledger/ledger_statement/${data.UUID}" class="dropdown-item"><i data-feather="file-text" class="info-img"></i> View Statement</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_ledger_btn_click(${data.ID})"><i data-feather="edit-2" class="info-img"></i> Update Ledger</a></li>	
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_opening_btn_click(${data.ID})"><i data-feather="plus-circle" class="info-img"></i> Update Opening</a></li>                        
                        <li><a href="javascript:void(0);" class="dropdown-item mb-0 text-danger" onclick="delete_ledger('${data.ID}')"><i data-feather="trash" class="info-img"></i> Delete Ledger</a></li>								
                    </ul>
                </div>`;

            // Compose row according to visible columns
            let row = [];
            if (col_sl)
                row.push(i + 1);
            if (col_ledger_name)
                row.push(nameCell);
            if (col_group)
                row.push(escapeHtml(data.CHILD_GROUP_NAME || ''));
            if (col_debit)
                row.push(formatNumber(data.TOTAL_DEBIT));
            if (col_credit)
                row.push(formatNumber(data.TOTAL_CREDIT));
            if (col_balance) {
                let balVal = Math.abs(parseFloat(data.BALANCE || 0));
                let percentage = maxBal > 0 ? (balVal / maxBal) * 100 : 0;
                let barColor = data.CRDR === 'Dr' ? 'bg-primary' : 'bg-warning'; // Dr=Blue, Cr=Orange

                let balHtml = `<div class="text-end">${formatNumber(balVal)}</div>
                               <div class="progress" style="height: 3px; margin-top: 3px; min-width: 60px;">
                                   <div class="progress-bar ${barColor}" style="width: ${percentage}%"></div>
                               </div>`;
                row.push(balHtml);
            }
            if (col_crdr)
                row.push(escapeHtml(data.CRDR || ''));
            if (col_action)
                row.push(actionCell);

            let added = table.row.add(row).draw(false).node();

            // Add classes to numeric / special columns using computed positions
            if (typeof colPos.debit !== 'undefined') {
                table.cell(i, colPos.debit).nodes().to$().addClass('text-end');
            }
            if (typeof colPos.credit !== 'undefined') {
                table.cell(i, colPos.credit).nodes().to$().addClass('text-end');
            }
            if (typeof colPos.balance !== 'undefined') {
                table.cell(i, colPos.balance).nodes().to$().addClass('text-end');
            }
            if (typeof colPos.sl !== 'undefined') {
                table.cell(i, colPos.sl).nodes().to$().addClass('text-center');
            }
            if (typeof colPos.action !== 'undefined') {
                table.cell(i, colPos.action).nodes().to$().addClass('text-center');
            }
        }
        table.draw();
        feather.replace();

        // Update counters
        const invoiceCount = masterList.length;
        const debitTotalAmount = masterList.reduce((acc, item) => acc + parseFloat(item.TOTAL_DEBIT || 0), 0).toFixed(2);
        const creditTotalAmount = masterList.reduce((acc, item) => acc + parseFloat(item.TOTAL_CREDIT || 0), 0).toFixed(2);
        const creditTotalBalance = masterList.reduce((acc, item) => acc + parseFloat(item.BALANCE || 0), 0).toFixed(2);

        let amounts = [parseInt(invoiceCount), parseFloat(debitTotalAmount).toFixed(2), parseFloat(creditTotalAmount).toFixed(2), parseFloat(creditTotalBalance).toFixed(2)];
        $('.counters').each((index, elem) => $(elem).attr('data-count', amounts[index]));
        countersTimer();
    };

    // Utility helpers
    function formatNumber(val) {
        let num = parseFloat(val || 0);
        if (isNaN(num))
            num = 0;
        return num.toFixed(2);
    }

    function escapeHtml(unsafe) {
        return String(unsafe)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
    }


    const update_item_image = (id) => {
        let product = masterList.find(item => parseInt(item.ID) === parseInt(id));
        if (product) {
            $("#IMAGE_ID").val(product.ID);
            var output = document.getElementById('image_pre');
            output.src = product.IMAGE === null || product.IMAGE === "" ? "/assets/img/users/user-08.jpg" : product.IMAGE;
            $("#upload_image_offcanvas").offcanvas('show');
        }
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            const output = document.getElementById('image_pre');
            const phoneImgDiv = document.querySelector('.phone-img');
            phoneImgDiv.style.display = 'block';
            output.src = reader.result;
            console.log(output);
        };
        reader.readAsDataURL(event.target.files[0]);
    };

    const update_image = () => {
        $("#imagesubmitbutton").off("click").on("click", (e) => {
            e.preventDefault();
            let image = $('#image_pre').attr('src');
            let id = $("#IMAGE_ID").val();
            if (!image) {
                toastr.warning("Please upload an image before submitting.", {closeButton: true, tapToDismiss: false});
                return;
            }
            $.ajax({
                url: '/api/ledger/ledger_image',
                type: "POST",
                data: {
                    IMAGE: image, ID: id
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now(),
                    'contentType': 'application/json'
                },
                beforeSend: () => {
                    $("#imagesubmitbutton").text("Please Wait...");
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    console.log("Success:", resp);
                    if (success > 0) {
                        toastr.success("Image updated successfully!", {closeButton: true, tapToDismiss: false});
                        $("#upload_image_offcanvas").offcanvas('hide');
                        $("#imagesubmitbutton").text("Update Image");
                        load_all_data();
                    } else {
                        toastr.error(json.MASSAGE, {closeButton: true, tapToDismiss: false});
                        $("#upload_image_offcanvas").offcanvas('hide');
                        $("#imagesubmitbutton").text("Update Image");
                    }
                },
                error: (xhr, status, error) => {
                    console.error("Error:", status, error);
                    toastr.error("An error occurred. Please try again.", {closeButton: true, tapToDismiss: false});
                    $("#upload_image_offcanvas").offcanvas('hide');
                    $("#imagesubmitbutton").text("Update Image");
                }
            });
        });
    };

    const changeLegderGroup = (grpId) => {
        if (!grpId) {
            return;
        }
        let foundItem = groupList.find(item => parseInt(item.ID) === parseInt(grpId));
        if (foundItem) {
            $("#NATURE").val(foundItem.NATURE);
            $("#PARENT_GROUP_ID").val(foundItem.PARENT_ID);
            $("#HAS_ADDRESS").val(foundItem.HAS_ADDRESS);
        }
    };



    function generatePDF() {
        const {jsPDF} = window.jspdf;
        const doc = new jsPDF('landscape', 'mm', 'a4');

        // Remove unused date range logic for ledger list
        const companyName = "<?= Session::getCompanyName() ?>";

        doc.setFontSize(16);
        doc.setFont('helvetica', 'bold');
        doc.text('LEDGER LIST REPORT', doc.internal.pageSize.getWidth() / 2, 15, {align: 'center'});

        doc.setFontSize(16);
        doc.text(companyName, doc.internal.pageSize.getWidth() / 2, 24, {align: 'center'});

        doc.setFontSize(10);
        doc.text(`Date: ${new Date().toLocaleDateString()}`, 14, 30);

        const startY = 35;

        // Build columns dynamically based on config
        const columns = [];
        if (col_sl)
            columns.push({header: 'SL NO', dataKey: 'sl_no'});
        if (col_ledger_name)
            columns.push({header: 'Party Name', dataKey: 'LEDGER_NAME'});
        if (col_group)
            columns.push({header: 'Group', dataKey: 'CHILD_GROUP_NAME'});
        if (col_debit)
            columns.push({header: 'Debit', dataKey: 'TOTAL_DEBIT'});
        if (col_credit)
            columns.push({header: 'Credit', dataKey: 'TOTAL_CREDIT'});
        if (col_balance)
            columns.push({header: 'Balance', dataKey: 'BALANCE'});
        if (col_crdr)
            columns.push({header: 'Cr/Dr', dataKey: 'CRDR'});

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            if (col_sl)
                row.sl_no = index + 1;
            if (col_ledger_name)
                row.LEDGER_NAME = item.LEDGER_NAME;
            if (col_group)
                row.CHILD_GROUP_NAME = item.CHILD_GROUP_NAME;
            if (col_debit)
                row.TOTAL_DEBIT = parseFloat(item.TOTAL_DEBIT || 0).toFixed(2);
            if (col_credit)
                row.TOTAL_CREDIT = parseFloat(item.TOTAL_CREDIT || 0).toFixed(2);
            if (col_balance)
                row.BALANCE = Math.abs(parseFloat(item.BALANCE || 0)).toFixed(2);
            if (col_crdr)
                row.CRDR = item.CRDR;
            return row;
        });

        // Compute totals for all visible numeric fields
        const totals = {};
        if (col_debit)
            totals.TOTAL_DEBIT = masterList.reduce((a, b) => a + parseFloat(b.TOTAL_DEBIT || 0), 0).toFixed(2);
        if (col_credit)
            totals.TOTAL_CREDIT = masterList.reduce((a, b) => a + parseFloat(b.TOTAL_CREDIT || 0), 0).toFixed(2);
        if (col_balance)
            totals.BALANCE = masterList.reduce((a, b) => a + Math.abs(parseFloat(b.BALANCE || 0)), 0).toFixed(2);

        // Build footer row
        const footRow = [];
        columns.forEach(col => {
            switch (col.dataKey) {
                case 'sl_no':
                    footRow.push('Total');
                    break;
                case 'TOTAL_DEBIT':
                    footRow.push(totals.TOTAL_DEBIT || '');
                    break;
                case 'TOTAL_CREDIT':
                    footRow.push(totals.TOTAL_CREDIT || '');
                    break;
                case 'BALANCE':
                    footRow.push(totals.BALANCE || '');
                    break;
                default:
                    footRow.push('');
            }
        });

        // Set column styles for right alignment of numeric columns
        const columnStyles = {};
        columns.forEach((col, idx) => {
            if (['TOTAL_DEBIT', 'TOTAL_CREDIT', 'BALANCE'].includes(col.dataKey)) {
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

        const fileName = `LEDGER_LIST_REPORT_${new Date().toLocaleDateString().replace(/\//g, '-')}.pdf`;
        doc.save(fileName);
    }


    function exportTableToExcel() {
        // Build columns dynamically based on config
        const columns = [];
        if (col_sl)
            columns.push('SL NO');
        if (col_ledger_name)
            columns.push('Party Name');
        if (col_group)
            columns.push('Group');
        if (col_debit)
            columns.push('Debit');
        if (col_credit)
            columns.push('Credit');
        if (col_balance)
            columns.push('Balance');
        if (col_crdr)
            columns.push('Cr/Dr');

        // Build row data
        const rows = masterList.map((item, index) => {
            const row = {};
            let colIdx = 0;
            if (col_sl)
                row[columns[colIdx++]] = index + 1;
            if (col_ledger_name)
                row[columns[colIdx++]] = item.LEDGER_NAME;
            if (col_group)
                row[columns[colIdx++]] = item.CHILD_GROUP_NAME;
            if (col_debit)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_DEBIT || 0).toFixed(2);
            if (col_credit)
                row[columns[colIdx++]] = parseFloat(item.TOTAL_CREDIT || 0).toFixed(2);
            if (col_balance)
                row[columns[colIdx++]] = Math.abs(parseFloat(item.BALANCE || 0)).toFixed(2);
            if (col_crdr)
                row[columns[colIdx++]] = item.CRDR;
            return row;
        });

        const worksheet = XLSX.utils.json_to_sheet(rows, {header: columns});

        // Calculate totals based on config
        const totals = [];
        let colIdx = 0;
        if (col_sl)
            totals.push('Total');
        if (col_ledger_name)
            totals.push('');
        if (col_group)
            totals.push('');
        if (col_debit)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TOTAL_DEBIT || 0), 0).toFixed(2));
        if (col_credit)
            totals.push(masterList.reduce((acc, row) => acc + parseFloat(row.TOTAL_CREDIT || 0), 0).toFixed(2));
        if (col_balance)
            totals.push(masterList.reduce((acc, row) => acc + Math.abs(parseFloat(row.BALANCE || 0)), 0).toFixed(2));
        if (col_crdr)
            totals.push('');

        // Add total row at the bottom
        XLSX.utils.sheet_add_aoa(worksheet, [totals], {origin: -1});

        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Ledger List");

        const fileName = `LEDGER_LIST_REPORT_${new Date().toLocaleDateString().replace(/\//g, '-')}.xlsx`;
        XLSX.writeFile(workbook, fileName);
    }

    const sync_ledger_master_data = () => {
        toastr.info(
                "Synchronizing ledger master data with the server, please wait...",
                "Ledger Master Synchronizing",
                {
                    closeButton: true,
                    tapToDismiss: false,
                    timeOut: 0,
                    extendedTimeOut: 0
                }
        );

        $.ajax({
            url: '/api/global_database/sync_ledger_master_data',
            type: 'GET',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                toastr.clear();
                let json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);

                if (success > 0) {
                    toastr.success(
                            "Ledger master data successfully synchronized!",
                            "Ledger Master Synchronizing",
                            {
                                closeButton: true,
                                tapToDismiss: true,
                                timeOut: 3000
                            }
                    );
                    load_all_data();
                } else {
                    toastr.error(
                            "Failed to synchronize ledger master data. Please try again.",
                            "Ledger Master Synchronizing",
                            {
                                closeButton: true,
                                tapToDismiss: true,
                                timeOut: 5000
                            }
                    );
                }
            },
            error: () => {
                toastr.clear();
                toastr.error(
                        "An error occurred while synchronizing ledger master data. Please try again later.",
                        "Ledger Master Synchronizing",
                        {
                            closeButton: true,
                            tapToDismiss: true,
                            timeOut: 5000
                        }
                );
            }
        });
    };

    function openPtp(lid, name) {
        $("#ptpLid").val(lid);
        $("#ptpName").text(name);
        $("#ptpDate").val('');
        $("#ptpNote").val('');
        $("#ptpModal").modal('show');
    }

    function savePtp() {
        let lid = $("#ptpLid").val();
        let date = $("#ptpDate").val();
        let note = $("#ptpNote").val();
        if (!date) {
            toastr.warning("Please select a date");
            return;
        }
        $.ajax({
            url: '/api/collections/save_ptp', type: 'POST', data: {LID: lid, PTP_DATE: date, NOTE: note},
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS) {
                    $("#ptpModal").modal('hide');
                    toastr.success(json.MESSAGE);
                    loadPtpData();
                } else {
                    toastr.error("Failed");
                }
            }
        });
    }

    function delete_ledger(id) {
        if (confirm("Are you sure you want to delete this ledger? This action cannot be undone.")) {
            $.ajax({
                url: '/api/ledger/delete',
                type: 'POST',
                data: {ID: id},
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (resp) {
                    let json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success(json.MESSAGE);
                        load_all_data();
                    } else {
                        toastr.error(json.MESSAGE);
                    }
                }
            });
        }
    }

    function openCreditLimit(id, name, current) {
        $("#clLid").val(id);
        $("#clName").text(name);
        $("#clAmount").val(parseFloat(current || 0));
        $("#creditLimitModal").modal('show');
    }

    function saveCreditLimit() {
        let id = $("#clLid").val();
        let limit = $("#clAmount").val();
        $.ajax({
            url: '/api/ledger/update_credit_limit', type: 'POST', data: {ID: id, CREDIT_LIMIT: limit},
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                let json = JSON.parse(resp);
                if (json.SUCCESS) {
                    $("#creditLimitModal").modal('hide');
                    toastr.success(json.MESSAGE);
                    load_all_data();
                } else {
                    toastr.error(json.MESSAGE);
                }
            }
        }
        );
    }

</script>
