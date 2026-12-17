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
                    <h4>Debtor and Creditor List</h4>
                    <h6>Manage your ledger report</h6>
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
            <div class="page-btn">
                <a href="javascript:void(0);" class="btn btn-primary" id="add_ledger_btn"><i class="ti ti-circle-plus me-1"></i>Add New</a>
            </div>
        </div>
        <div class="row sales-cards" style="padding: <?= settings::getSetting(settings::SIDEBAR) ? '20px 20px 0px 20px' : '10px 0px 0px 0px' ?>">
           
            
            
            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary">
                    <h3 class="counter-value" id="total_ledgers">0</h3>
                    <p>Total Ledgers</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-danger text-end">
                    <h3 class="counter-value" id="total_debtors">0</h3>
                    <p>Debtors (To Receive)</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-success text-end">
                    <h3 class="counter-value" id="total_creditors">0</h3>
                    <p>Creditors (To Pay)</p>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counter-value" id="net_balance">0</h3>
                    <p>Net Balance</p>
                </div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0px; border-radius: 0px; margin-top: -15px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>
                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">
                    
                    <div class="dropdown me-2">
                        <select class="form-select" id="PARTY_TYPE_FILTER" style="min-width: 180px;">
                            <option value="">All Parties</option>
                            <option value="26">Debtors (Receivables)</option>
                            <option value="25">Creditors (Payables)</option>
                        </select>
                    </div>

                    <div class="layout-hide-box" style="margin-left: 10px;">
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
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Image</span>
                                            <input type="checkbox" id="option1" name="1" data-column="1" class="check" <?= checked(1, $report_config) ?>>
                                            <label for="option1" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Name</span>
                                            <input type="checkbox" id="option2" name="2" data-column="2" class="check" <?= checked(2, $report_config) ?>>
                                            <label for="option2" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Alias</span>
                                            <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                            <label for="option3" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Group</span>
                                            <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                            <label for="option4" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Debit</span>
                                            <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                            <label for="option5" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Credit</span>
                                            <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                            <label for="option6" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>CrDr</span>
                                            <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                            <label for="option7" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Balance</span>
                                            <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                            <label for="option8" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Outstanding</span>
                                            <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                            <label for="option9" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Actions</span>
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
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 25px">Sl No</th>
                                <th>Ledger Name</th>
                                <th style="width: 25px">Group</th>
                                <th class="d-none">Mobile</th>
                                <th class="text-end" style="width: 25px">Debit</th>
                                <th class="text-end" style="width: 25px">Credit</th>
                                <th class="text-end" style="width: 100px">Outstanding</th>
                                <th style="width: 25px">Cr/Dr</th>
                                <th class="no-sort text-center" style="width: 25px">Action</th>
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
    <div class="offcanvas offcanvas-end" id="create_update_offcanvas"  style="width: 60% !important;">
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
                
                
                <?php if (settings::getTaxType()=="GST") { ?>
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
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="update_ledger_opening_offcanvas" style="width: 60% !important;">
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

<div class="sidebar-themesettings offcanvas offcanvas-end" id="outstanding_sidebar" style="width: 60% !important;">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Outstanding Bills</h3>
            <p class="text-light" id="os_ledger_name_header"></p>
        </div>
        <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
    </div>
    <div class="themecard-body offcanvas-body p-0">
         <div class="table-responsive">
             <table class="table table-hover table-striped">
                 <thead style="position: sticky; top: 0; background: white; z-index: 10;">
                     <tr>
                         <th>Date</th>
                         <th style="min-width: 100px;">Bill No</th>
                         <th class="text-center">Age</th>
                         <th class="text-end">Amount</th>
                     </tr>
                 </thead>
                 <tbody id="os_sidebar_body">
                 </tbody>
                 <tfoot id="os_sidebar_footer" style="position: sticky; bottom: 0; background: white; z-index: 10; box-shadow: 0 -2px 10px rgba(0,0,0,0.1);">
                 </tfoot>
             </table>
         </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>
<script>
    let stateList = <?php echo json_encode($states); ?>;
    let masterList = [];
    let groupList = <?php echo json_encode($lgl); ?>;
    let selectizeLedgerGroup;
    let selectizeState;

    $(document).ready(() => {
        $('#CHILD_GROUP_ID').selectize(setSelectizeOptions);
        selectizeLedgerGroup = $('#CHILD_GROUP_ID')[0].selectize;

        selectizeLedgerGroup.on('change', (value) => {
            console.log('Selected value:', value);
            changeLegderGroup(value);
            $("#INVENTORY_VALUE").focus();
        });

        if (stateList) {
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
            $("#OPENING_BALANCE").focus();
        });

        load_all_data();
        open_ledger_create_form();
        update_image();
        create_ledger_master();
        update_ledger_address();
        update_ledger_opening();
        
        $("#PARTY_TYPE_FILTER").on("change", function() {
            updateDataTable();
        });
    });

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
                credit = $("#OPENING_BALANCE").val();
            }
            if (crdr === "DR") {
                debit = $("#OPENING_BALANCE").val();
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
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let data = json.RS;
                        $("#OP_LEDGER_NAME").val(ledger.LEDGER_NAME);
                        $("#OP_LEDGER_GROUP").val(ledger.CHILD_GROUP_NAME);
                        $("#OP_ID").val(data.ID);
                        $("#OP_LEDGER_ID").val(data.LEDGER_ID);
                        if (data.CRDR === "CR") {
                            $("#OPENING_BALANCE").val(data.CREDIT);
                            $("#CRDR").val("CR");
                        }
                        if (data.CRDR === "DR") {
                            $("#OPENING_BALANCE").val(data.DEBIT);
                            $("#CRDR").val("DR");
                        }
                        $("#update_ledger_opening_offcanvas").offcanvas("show");
                    }
                }
            });
        }
    };

    const load_all_data = () => {
        $.ajax({
            url: "/api/ledger/debtor_and_creditor",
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
                updateDataTable();
            }
        });
    };

    const updateDataTable = () => {
        let table = $('.datatable').DataTable();
        table.clear();
        
        let filterType = $("#PARTY_TYPE_FILTER").val();
        let totalLedgers = 0;
        let totalDebtors = 0;
        let totalCreditors = 0;
        let totalDebit = 0;
        let totalCredit = 0;
        let totalBalance = 0;

        for (let i = 0; i < masterList.length; i++) {
            let data = masterList[i];
            
            // Filter logic
            if (filterType !== "" && data.CHILD_GROUP_ID != filterType) {
                continue;
            }
            
            totalLedgers++;
            
            // Calculate totals
            let balance = parseFloat(data.BALANCE);
            let debit = parseFloat(data.TOTAL_DEBIT);
            let credit = parseFloat(data.TOTAL_CREDIT);
            
            totalDebit += debit;
            totalCredit += credit;
            // Net balance: Assets (Debtors/Dr) should be Positive, Liabilities (Creditors/Cr) Negative.
            // If Balance is signed correctly (- for Cr, + for Dr), then sum is correct.
            // If Balance is absolute, we need to apply sign based on CRDR.
            let signedBalance = balance;
            if (data.CRDR === 'Cr' && balance > 0) signedBalance = -balance;
            if (data.CRDR === 'Dr' && balance < 0) signedBalance = Math.abs(balance);
            
            totalBalance += signedBalance;

            // Summary Cards Logic
            // Robust check for Group
            let isDebtor = (data.CHILD_GROUP_ID == 26 || (data.CHILD_GROUP_NAME && data.CHILD_GROUP_NAME.toUpperCase().includes('DEBTOR')));
            let isCreditor = (data.CHILD_GROUP_ID == 25 || (data.CHILD_GROUP_NAME && data.CHILD_GROUP_NAME.toUpperCase().includes('CREDITOR')));
            let crdr = data.CRDR ? data.CRDR.toUpperCase() : '';

            if (isDebtor) { 
                 // Debtors (To Receive): Sum of Debit Balances
                 // If marked as DR, it's a receivable.
                 if (crdr === 'DR') {
                     totalDebtors += Math.abs(balance);
                 } else if (balance > 0 && crdr !== 'CR') {
                     // Fallback if CRDR is missing but balance is positive (Debit)
                     totalDebtors += balance;
                 }
            }
            if (isCreditor) { 
                 // Creditors (To Pay): Sum of Credit Balances
                 // If marked as CR, it's a payable.
                 if (crdr === 'CR') {
                     totalCreditors += Math.abs(balance);
                 } else if (balance < 0) {
                     // Fallback if balance is negative (Credit)
                     totalCreditors += Math.abs(balance);
                 } else if (isCreditor && Math.abs(balance) > 0 && crdr !== 'DR') {
                     // If it's strictly a creditor group and has balance, assume it's payable unless marked DR
                     // (Previous logic used simple Math.abs which worked)
                     totalCreditors += Math.abs(balance);
                 }
            }

            // Calculate outstanding balance badge
            let outstandingBadge = '';
            // Use OUTSTANDING_AMOUNT if available, otherwise fallback to BALANCE for indication
            let outAmt = data.BALANCE; // Default to balance
            if (data.OUTSTANDING_AMOUNT) outAmt = parseFloat(data.OUTSTANDING_AMOUNT);
            
            if (outAmt !== 0) {
                let badgeClass = '';
                // Logic: Debtors (26) -> Positive is bad (owed to us), Creditors (25) -> Positive is bad (we owe)
                // Outstanding usually means "Pending to be cleared".
                // Let's color code: Receivable (Debtor) = Red (Danger) or Orange? Standard is usually:
                // Money to Receive (Asset) -> Green? No, usually 'Outstanding' implies Overdue or Pending.
                // Let's stick to: 
                // Debtor (Receivable) -> Green (Good to have asset) or Red (Overdue)? 
                // Let's use: Debtor = Danger (needs collection), Creditor = Success (we hold cash)? 
                // Actually, let's keep it simple: Balance > 0 ? Danger : Success is generic.
                
                // Refined Logic based on previous step:
                if (data.CHILD_GROUP_ID == 26) { // Debtor
                    badgeClass = 'bg-danger'; // Pending Receive
                } else {
                    badgeClass = 'bg-success'; // Pending Pay
                }
                
                outstandingBadge = `
                    <span class="badge ${badgeClass}" style="cursor: pointer;" onclick="showOutstandingBills(${data.ID}, '${data.LEDGER_NAME}')">
                        ₹ ${Math.abs(outAmt).toFixed(2)}
                        <i class="ti ti-external-link ms-1"></i>
                    </span>
                `;
            } else {
                outstandingBadge = '<span class="text-muted">-</span>';
            }
            
            let actionLink = '';
            if (isDebtor) {
                // For Debtors: Receive Payment & WhatsApp Reminder
                actionLink = `<li><a href="/account/receipt/?lid=${data.ID}" class="dropdown-item"><i data-feather="download" class="info-img"></i> Receive Payment</a></li>`;
                
                if (data.PHONE_NO && data.PHONE_NO.trim() !== '') {
                    // Sanitize mobile number (remove spaces/dashes)
                    let mobile = data.PHONE_NO.replace(/[^0-9]/g, ''); 
                    let message = `Dear ${data.LEDGER_NAME}, this is a gentle reminder that your outstanding balance is ₹ ${Math.abs(balance).toFixed(2)}. Please verify and arrange for payment. Thank you.`;
                    let waUrl = `https://wa.me/${mobile}?text=${encodeURIComponent(message)}`;
                    actionLink += `<li><a href="${waUrl}" target="_blank" class="dropdown-item"><i class="fab fa-whatsapp text-success fs-16 me-2"></i> Send Reminder</a></li>`;
                }
            } else if (isCreditor) {
                // For Creditors: Make Payment
                actionLink = `<li><a href="/account/payment/?lid=${data.ID}" class="dropdown-item"><i data-feather="upload" class="info-img"></i> Make Payment</a></li>`;
            }

            // Credit Limit Check
            let limitWarning = '';
            if (isDebtor) {
                let creditLimit = data.CREDIT_LIMIT ? parseFloat(data.CREDIT_LIMIT) : 0;
                let curBalance = Math.abs(balance);
                if (creditLimit > 0 && curBalance > creditLimit) {
                    limitWarning = `<span class="ms-2" data-bs-toggle="tooltip" title="Exceeds Credit Limit: ₹ ${creditLimit.toFixed(2)}"><i class="ti ti-alert-triangle text-danger fs-16"></i></span>`;
                }
            }

            let newRow = [
                totalLedgers, // Serial Number based on filtered count
                `<div class="d-flex align-items-center">
                    <a onclick="update_item_image(${data.ID})" class="avatar avatar-md me-2">
                        <img src="${!data.IMAGE || data.IMAGE === "" ? "/assets/img/users/user-08.jpg" : data.IMAGE}" alt="${data.LEDGER_NAME}">
                    </a>
                    <a href="/ledger/ledger_statement/${data.UUID}">
                        ${data.LEDGER_NAME}
                        ${data.LEDGER_ALIAS !== "" ? '<br/>' : ''}
                        ${data.LEDGER_ALIAS !== "" ? data.LEDGER_ALIAS : ''}
                    </a>
                    ${limitWarning}
                </div>`,
                data.CHILD_GROUP_NAME,
                data.PHONE_NO, // Index 3: Mobile (Hidden but searchable)
                debit.toFixed(2),
                credit.toFixed(2),
                outstandingBadge,
                data.CRDR,
                `<td class="text-center">
                    <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        ${actionLink}
                        <li><a href="/ledger/ledger_statement/${data.UUID}" class="dropdown-item"><i data-feather="file-text" class="info-img"></i> View Statement</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="showOutstandingBills(${data.ID}, '${data.LEDGER_NAME}')"><i data-feather="list" class="info-img"></i> Outstanding Bills</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_ledger_btn_click(${data.ID})"><i data-feather="edit-2" class="info-img"></i> Update Ledger</a></li>	
                        <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_opening_btn_click(${data.ID})"><i data-feather="plus-circle" class="info-img"></i> Update Opening</a></li>	
                        <li><a href="javascript:void(0);" class="dropdown-item mb-0"><i data-feather="trash" class="info-img"></i> Delete Ledger</a></li>						
                    </ul>
                </td>`
            ];
            table.row.add(newRow).draw().node();
            // styling classes
            let rowIndex = table.rows().count() - 1; 
            table.cell(rowIndex, 0).nodes().to$().addClass('text-center');
            table.cell(rowIndex, 3).nodes().to$().addClass('d-none'); // Hide Mobile Column
            table.cell(rowIndex, 4).nodes().to$().addClass('text-end'); // Debit
            table.cell(rowIndex, 5).nodes().to$().addClass('text-end'); // Credit
            table.cell(rowIndex, 6).nodes().to$().addClass('text-end'); // Outstanding
            table.cell(rowIndex, 7).nodes().to$().addClass('text-end'); // CrDr ? No, CrDr usually center or left? previously it was text-end for index 6 (Outst). 
            // Previous: 0(center), 3(end), 4(end), 5(end), 6(end?? CrDr?), 8(center action)
            // Let's check what 6 was. 
            // 0: Sl, 1: Ledger, 2: Group, 3: Debit, 4: Credit, 5: Outst, 6: CrDr, 7: Action.
            // Previous code:
            // table.cell(rowIndex, 3).nodes().to$().addClass('text-end');
            // table.cell(rowIndex, 4).nodes().to$().addClass('text-end');
            // table.cell(rowIndex, 5).nodes().to$().addClass('text-end');
            // table.cell(rowIndex, 6).nodes().to$().addClass('text-end'); // This was CrDr? Or was columns different?
            // Actually CrDr is short text. Maybe text-center?
            // Let's assume text-center for CrDr (Index 7) and Action (Index 8).
            
            table.cell(rowIndex, 8).nodes().to$().addClass('text-center'); // Action
        }
        
        // Update Summaries
        $('#total_ledgers').html(totalLedgers);
        
        // Calculate totals from entire list for accuracy if filter is applied? 
        // Or should cards reflect filtered view? Usually cards reflect filtered view.
        // But for "Debtors" and "Creditors" distinct cards, it might make sense to show their specific totals regardless of filter, 
        // OR if I filter "Debtors", Creditors card becomes 0. That is consistent.
        
        $('#total_debtors').html('₹ ' + totalDebtors.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#total_creditors').html('₹ ' + totalCreditors.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        
        // Net Balance
        let netSign = totalBalance >= 0 ? 'Dr' : 'Cr'; 
        $('#net_balance').html('₹ ' + Math.abs(totalBalance).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' <span class="text-muted fs-6">' + netSign + '</span>');
        
        table.draw();
        feather.replace();
    };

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
        let foundItem = groupList.find(item => item.ID === grpId);
        if (foundItem) {
            $("#NATURE").val(foundItem.NATURE);
            $("#PARENT_GROUP_ID").val(foundItem.PARENT_ID);
            $("#HAS_ADDRESS").val(foundItem.HAS_ADDRESS);
        }
    };
    
    // Show Outstanding Bills Sidebar with Aging Indicators
    const showOutstandingBills = (ledgerId, ledgerName) => {
        $("#os_ledger_name_header").text(ledgerName);
        $("#os_sidebar_body").html('<tr><td colspan="4" class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></td></tr>');
        $("#os_sidebar_footer").html('');
        $("#outstanding_sidebar").offcanvas("show");

        $.ajax({
            url: "/api/ledger/get_outstanding_bills/"+ledgerId,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': `<?= Session::getCompanyId() ?>`,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (json.SUCCESS > 0 && json.RS.length > 0) {
                    let bills = json.RS;
                    let totalOutstanding = 0;
                    let billsHtml = '';
                    
                    bills.forEach(bill => {
                        let billDate = moment(parseInt(bill.LONGDATE) * 1000); 
                        let dateStr = billDate.format('DD-MM-YYYY');
                        let amount = parseFloat(bill.REF_BALANCE_TOTAL);
                        totalOutstanding += amount;
                        // Logic: if amount > 0 (Dr) = Owed to us -> Red Badge for amount
                        // If amount < 0 (Cr) = We owe -> Green Badge for amount
                        let amountBadgeClass = amount > 0 ? 'bg-danger' : 'bg-success'; 
                        
                        // Calculate Age
                        let daysOld = moment().diff(billDate, 'days');
                        let ageBadge = '';
                        // Aging colors: >60 Red, >30 Orange, else Green/Blue
                        if (daysOld > 60) {
                             ageBadge = `<span class="badge bg-danger-light text-danger ms-2">Overdue ${daysOld}d</span>`;
                        } else if (daysOld > 30) {
                             ageBadge = `<span class="badge bg-warning-light text-warning ms-2">Pending ${daysOld}d</span>`; 
                        } else {
                             ageBadge = `<span class="badge bg-success-light text-success ms-2">New ${daysOld}d</span>`;
                        }

                        billsHtml += `
                            <tr>
                                <td>${dateStr}</td>
                                <td><strong>${bill.VCH_NO}</strong></td>
                                <td class="text-center">${ageBadge}</td>
                                <td class="text-end">
                                    <span class="badge ${amountBadgeClass} fs-12">₹ ${Math.abs(amount).toFixed(2)}</span>
                                </td>
                            </tr>
                        `;
                    });
                    
                    $("#os_sidebar_body").html(billsHtml);
                    
                    let footerHtml = `
                        <tr>
                            <td colspan="3" class="text-end fw-bold p-3">Total Outstanding:</td>
                            <td class="text-end p-3">
                                <span class="badge ${totalOutstanding > 0 ? 'bg-danger' : 'bg-success'} fs-14">
                                    ₹ ${Math.abs(totalOutstanding).toFixed(2)}
                                </span>
                            </td>
                        </tr>
                    `;
                    $("#os_sidebar_footer").html(footerHtml);

                } else {
                    $("#os_sidebar_body").html('<tr><td colspan="4" class="text-center py-5 text-muted">No outstanding bills found for this ledger</td></tr>');
                    $("#os_sidebar_footer").html('');
                }
            },
            error: () => {
                 $("#os_sidebar_body").html('<tr><td colspan="4" class="text-center text-danger py-5">Failed to fetch data</td></tr>');
            }
        });
    };

</script>