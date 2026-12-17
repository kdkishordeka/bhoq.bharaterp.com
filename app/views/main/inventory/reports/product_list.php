<?php
require view_path . "/global/head.php";
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    if ($report_config[$point] == 1 || $report_config == NULL) {
        echo ' checked ' . ' value="1" ';
    } else {
        echo ' value="0" ';
    }
}
?>
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold">Product List</h4>
                    <h6>Manage your products</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <!--                <li>
                                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Pdf"><img src="/assets/img/icons/pdf.svg" alt="img"></a>
                                </li>
                                <li>
                                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Excel"><img src="/assets/img/icons/excel.svg" alt="img"></a>
                                </li>-->
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>


            <?php if (UserSettings::canCreate(UserSettings::INVENTORY_MASTER)) { ?>
                <div class="page-btn import">
                    <a href="/inventory/barcode" class="btn btn-secondary color"><i
                            data-feather="upload" class="me-1"></i>Generate Barcode</a>
                </div>
                <div class="page-btn import">
                    <a href="/inventory/import_inventory" class="btn btn-secondary color"><i
                            data-feather="upload" class="me-1"></i>Import Product</a>
                </div>
                <div class="page-btn">
                    <a href="javascript:void(0);" class="btn btn-primary" id="add_item_btn"><i class="ti ti-circle-plus me-1"></i>Add Product</a>
                </div>	
            <?php } ?>

        </div>
        <!-- /product list -->
        <div class="card" style="margin-bottom: 0px; border-radius: 0px;">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                <div class="search-set">
                    <div class="search-input">
                        <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                    </div>
                </div>



                <div class="d-flex table-dropdown my-xl-auto right-content align-items-center flex-wrap row-gap-3">

                    <?php if (settings::isGodownEnabled()) { ?>
                        <div class="me-2" style="min-width: 180px;">
                            <select id="PRODUCT_LIST_GODOWN_ID" class="form-select form-select-sm">
                                <option value="0">All Godowns (Consolidated)</option>
                                <?php foreach (Session::LocationList() as $loc) { 
                                    $sel = ($loc['ID'] == Session::getActiveGodownId()) ? "selected" : "";
                                ?>
                                    <option value="<?= $loc['ID'] ?>" <?= $sel ?>><?= htmlspecialchars($loc['GODOWN_NAME']) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    <?php } ?>

                    <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                        <div class="dropdown me-2">
                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center category-filter" data-bs-toggle="dropdown" data-selected="">
                                Category
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-3">
                            </ul>
                        </div>
                    <?php } ?>
                    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>
                        <div class="dropdown me-2">
                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center sub-category-filter" data-bs-toggle="dropdown" data-selected="">
                                Sub Category
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-3">
                            </ul>
                        </div>
                    <?php } ?>
                    <?php if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) { ?>

                        <div class="dropdown me-2">
                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center company-filter" data-bs-toggle="dropdown" data-selected="">
                                Manufacturing
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-3">
                            </ul>
                        </div>
                    <?php } ?>
                    <?php if (settings::getSetting(settings::BRAND)) { ?>

                        <div class="dropdown me-2">
                            <a href="javascript:void(0);" class="dropdown-toggle btn btn-white btn-md d-inline-flex align-items-center brand-filter" data-bs-toggle="dropdown" data-selected="">
                                Brand
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-3">
                            </ul>
                        </div>
                    <?php } ?>


                    <div class="layout-hide-box">
                        <a href="javascript:void(0);" class="layout-box"><i data-feather="layout" class="feather-search"></i></a>
                        <form id="table_cloumns">
                            <div class="layout-drop-item card">
                                <div class="drop-item-head">
                                    <h5>Want to manage datatable?</h5>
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
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Code</span>
                                            <input type="checkbox" id="option3" name="3" data-column="3" class="check" <?= checked(3, $report_config) ?>>
                                            <label for="option3" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Batch No</span>
                                            <input type="checkbox" id="option4" name="4" data-column="4" class="check" <?= checked(4, $report_config) ?>>
                                            <label for="option4" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Batch Expiry</span>
                                            <input type="checkbox" id="option5" name="5" data-column="5" class="check" <?= checked(5, $report_config) ?>>
                                            <label for="option5" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Category</span>
                                            <input type="checkbox" id="option6" name="6" data-column="6" class="check" <?= checked(6, $report_config) ?>>
                                            <label for="option6" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Sub category</span>
                                            <input type="checkbox" id="option7" name="7" data-column="7" class="check" <?= checked(7, $report_config) ?>>
                                            <label for="option7" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Brand</span>
                                            <input type="checkbox" id="option8" name="8" data-column="8" class="check" <?= checked(8, $report_config) ?>>
                                            <label for="option8" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Unit</span>
                                            <input type="checkbox" id="option9" name="9" data-column="9" class="check" <?= checked(9, $report_config) ?>>
                                            <label for="option9" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Price</span>
                                            <input type="checkbox" id="option10" name="10" data-column="10" class="check" <?= checked(10, $report_config) ?>>
                                            <label for="option10" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Closing</span>
                                            <input type="checkbox" id="option11" name="11" data-column="11" class="check" <?= checked(11, $report_config) ?>>
                                            <label for="option11" class="checktoggle">	</label>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="status-toggle modal-status d-flex justify-content-between align-items-center">
                                            <span class="status-label"><i data-feather="menu" class="feather-menu"></i>Actions</span>
                                            <input type="checkbox" id="option12" name="12" data-column="12" class="check" <?= checked(12, $report_config) ?>>
                                            <label for="option12" class="checktoggle">	</label>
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
                    <table class="table datatable1">
                        <thead class="thead-light">
                            <tr>
                                <?php if (Session::isRreportConfig(0, $report_config)) { ?> <th style="width: 20px">Sl No</th><?php } ?>
                                <?php if (Session::isRreportConfig(2, $report_config) || Session::isRreportConfig(3, $report_config)) { ?> <th><?= Session::isRreportConfig(2, $report_config) ? "Product Name" : "" ?> <?= Session::isRreportConfig(2, $report_config) && Session::isRreportConfig(3, $report_config) ? "<br>" : "" ?> <?= Session::isRreportConfig(3, $report_config) ? "Product Barcode" : "" ?></th><?php } ?>
                                <?php if (Session::isRreportConfig(4, $report_config) || Session::isRreportConfig(5, $report_config)) { ?> <th><?= Session::isRreportConfig(4, $report_config) ? "Batch No" : "" ?> <?= Session::isRreportConfig(4, $report_config) && Session::isRreportConfig(5, $report_config) ? "<br>" : "" ?> <?= Session::isRreportConfig(5, $report_config) ? "Batch Expiry" : "" ?></th><?php } ?>
                                <?php if (Session::isRreportConfig(6, $report_config) || Session::isRreportConfig(7, $report_config)) { ?> <th><?= Session::isRreportConfig(6, $report_config) ? "Category" : "" ?> <?= Session::isRreportConfig(6, $report_config) && Session::isRreportConfig(7, $report_config) ? "<br>" : "" ?> <?= Session::isRreportConfig(7, $report_config) ? "Sub Category" : "" ?></th><?php } ?>
                                <?php if (Session::isRreportConfig(8, $report_config)) { ?> <th>Brand</th><?php } ?>
                                <?php if (Session::isRreportConfig(9, $report_config)) { ?> <th>Unit</th><?php } ?>
                                <?php if (Session::isRreportConfig(10, $report_config)) { ?> <th class="text-end">Price</th><?php } ?>
                                <?php if (Session::isRreportConfig(11, $report_config)) { ?> <th class="text-end">Stock</th><?php } ?>
                                <?php if (Session::isRreportConfig(12, $report_config)) { ?> <th class="no-sort" style="width: 20px;">Action</th><?php } ?>                   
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
<form id="create_item_master">
    <div class="offcanvas offcanvas-end" id="create_item_master_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add Product</h3>
                <p class="text-light">Add new product ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <?php if (settings::getSetting(settings::GODOWN)) { ?>
                    <div class = "col-12 mb-2">
                        <label class = "form-label">Warehouse :</label>
                        <select <?= Session::getTextFieldValue("GODOWN_ID", NULL) ?>></select>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="GODOWN_ID" id="GODOWN_ID" value="1"/>
                <?php } ?>
                <?php if (settings::getSetting(settings::ITEM_BARCODE)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::SHORT_CODE) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Product Barcode :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("ITEM_CODE", NULL) ?>/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="ITEM_CODE" id="ITEM_CODE" value=""/>
                <?php } ?>
                <?php if (settings::getSetting(settings::SHORT_CODE)) { ?> 
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Short Code :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("SHORT_CODE", NULL) ?>/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="SHORT_CODE" id="SHORT_CODE" value=""/>
                <?php } ?>
                <div class="col-12 mb-2">
                    <label class="form-label">Product Name :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("ITEM_NAME", NULL) ?>/>
                </div>
                <?php if (settings::getSetting(settings::PACKING)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::PACKING_UNIT) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Packing :</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PACKING", NULL) ?>/>
                    </div>
                    <?php if (settings::getSetting(settings::PACKING_UNIT)) { ?> 
                        <div class="col-12 col-lg-6 mb-2">
                            <label class="form-label">Packing Unit :</label>
                            <input type="text" class="form-control" <?= Session::getTextFieldValue("PACKING_UNIT", NULL) ?>/>
                        </div>
                    <?php } ?>
                <?php } ?>
                <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::SUB_CATEGORY) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Category :</label>
                        <select <?= Session::getTextFieldValue("GROUP_ID", NULL) ?>></select>
                        <input type="hidden" <?= Session::getTextFieldValue("GROUP_NAME", NULL) ?>/>
                    </div>
                    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>
                        <div class="col-12 col-lg-6 mb-2">
                            <label class="form-label">Sub Category :</label>
                            <select <?= Session::getTextFieldValue("CATEGORY_ID", NULL) ?>></select>
                            <input type="hidden" <?= Session::getTextFieldValue("CATEGORY_NAME", NULL) ?>/>
                        </div>
                    <?php } else { ?>
                        <input type="hidden" name="CATEGORY_ID" id="CATEGORY_ID" value="2"/>
                        <input type="hidden" name="CATEGORY_NAME" id="CATEGORY_NAME" value="UNCATEGORISED"/>
                        <?php
                    }
                } else {
                    ?>
                    <input type="hidden" name="GROUP_ID" id="GROUP_ID" value="1"/>
                    <input type="hidden" name="GROUP_NAME" id="GROUP_NAME" value="PRIMARY"/>
                    <input type="hidden" name="CATEGORY_ID" id="CATEGORY_ID" value="2"/>
                    <input type="hidden" name="CATEGORY_NAME" id="CATEGORY_NAME" value="UNCATEGORISED"/>
                    <?php
                }
                if (settings::getSetting(settings::BRAND)) {
                    ?>
                    <div class="col-12 <?= settings::getSetting(settings::ITEM_NOTE) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Brand :</label>
                        <select <?= Session::getTextFieldValue("BRAND_ID", NULL) ?>></select>
                        <input type="hidden" <?= Session::getTextFieldValue("BRAND_NAME", NULL) ?> />
                    </div>    
                <?php } else { ?>
                    <input type="hidden" name="BRAND_ID" id="BRAND_ID" value="1"/>
                    <input type="hidden" name="BRAND_NAME" id="BRAND_NAME" value="NONBRAND"/>
                    <?php
                }
                if (settings::getSetting(settings::ITEM_NOTE)) {
                    ?>
                    <div class="col-12 <?= settings::getSetting(settings::BRAND) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Description :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>/>
                    </div>    
                <?php } ?>
                <?php if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) { ?>
                    <div class="col-12">
                        <label class="form-label">Manufacturing :</label>
                        <select <?= Session::getTextFieldValue("MNF_ID", NULL) ?>></select>
                        <input type="hidden" <?= Session::getTextFieldValue("MNF_NAME", NULL) ?> />
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::ITEM_RACK_SELF)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Rack No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("RACK_NO", NULL) ?>/>
                    </div>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Self No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("SELF_NO", NULL) ?>/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::MANAGE_COLOR)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Color :</label>
                        <select <?= Session::getTextFieldValue("COLOR_NAME", NULL) ?>></select>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::MANAGE_SIZE)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Size :</label>
                        <select <?= Session::getTextFieldValue("SIZE_NAME", NULL) ?>></select>
                    </div>
                <?php } ?>
                <div class="col-12 <?= settings::getSetting(settings::MULTI_UNIT) ? "col-lg-4" : "" ?> mb-2">
                    <label class="form-label">Unit :</label>
                    <select <?= Session::getTextFieldValue("UNIT", NULL) ?>></select>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-4 mb-2">
                        <label class="form-label">Conv. :</label>
                        <input type="text" class="form-control" name="UNIT_CONVERSION" id="UNIT_CONVERSION" value="1" oninput="this.value = this.value.replace(/[^0-9]/g, ''); if(this.value < 1 && this.value !== '' ) this.value = 1;"/>
                    </div>
                    <div class="col-12 col-lg-4 mb-2">
                        <label class="form-label">Sub Unit :</label>
                        <select <?= Session::getTextFieldValue("ALT_UNIT", NULL) ?>></select>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="UNIT_CONVERSION" id="UNIT_CONVERSION" value="1"/>
                <?php } ?>
                <?php if (settings::getSetting(settings::BATCH_NO)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Batch No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" <?= Session::getTextFieldValue("BATCH_NO", NULL) ?>/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::BATCH_EXPIRY)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Expiry On :</label>
                        <div class="input-groupicon calender-input">
                            <i data-feather="calendar" class="info-img"></i>
                            <input type="text" class="form-control" <?= Session::getTextFieldValue("EXP_DATE", NULL) ?> placeholder="mm-yyyy">
                        </div>
                    </div>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Select Tax :</label>
                    <select <?= Session::getTextFieldValue("TAX_CLASS", NULL) ?>></select>
                </div>
                <input type="hidden" <?= Session::getTextFieldValue("TAX_TYPE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("TAX_CAL_TYPE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("TAX_PERCENTAGE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("GST_PERCENTAGE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("VAT_PERCENTAGE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("CESS_PERCENTAGE", NULL) ?> />
                <input type="hidden" <?= Session::getTextFieldValue("IS_GST_RCM", NULL) ?> />
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">HSN/SAC :</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("HSN_CODE", NULL) ?>/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">MRP :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("MRP_SU", NULL) ?>/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Margin (%) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("MIN_MARGIN_P", NULL) ?>/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Pr. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("COST_WITH_TAX", NULL) ?>/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Pr. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("COST_WITH_TAX_SU", NULL) ?>/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="COST_WITH_TAX_SU" id="COST_WITH_TAX_SU" value="0"/>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Sl. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("PRICE_WITH_TAX", NULL) ?>/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Sl. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" <?= Session::getTextFieldValue("PRICE_WITH_TAX_SU", NULL) ?>/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="PRICE_WITH_TAX_SU" id="PRICE_WITH_TAX_SU" value="0"/>
                <?php } ?>
            </div>
        </div>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" data-bs-dismiss="offcanvas" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset">
                        <i class="ti ti-x me-1"></i>Close
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="submitbutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="update_item_form">
    <div class="offcanvas offcanvas-end" id="update_item_master_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update Product</h3>
                <p class="text-light">Update product ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <?php if (settings::getSetting(settings::ITEM_BARCODE)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::SHORT_CODE) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Product Barcode :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="ITEM_CODE" id="UP_ITEM_CODE"/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::SHORT_CODE)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::ITEM_BARCODE) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Short Code :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="SHORT_CODE" id="UP_SHORT_CODE"/>
                    </div>
                <?php } ?>
                <div class="col-12 mb-2">
                    <label class="form-label">Product Name :</label>
                    <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="ITEM_NAME" id="UP_ITEM_NAME"/>
                </div>
                <?php if (settings::getSetting(settings::PACKING)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::PACKING_UNIT) ? "col-lg-4" : "col-lg-8" ?> mb-2">
                        <label class="form-label">Packing :</label>
                        <input type="text" class="form-control" name="PACKING" id="UP_PACKING"/>
                    </div>
                    <?php if (settings::getSetting(settings::PACKING_UNIT)) { ?>
                        <div class="col-12 col-lg-4 mb-2">
                            <label class="form-label">Packing Unit :</label>
                            <input type="text" class="form-control" name="PACKING_UNIT" id="UP_PACKING_UNIT"/>
                        </div>
                    <?php } ?>
                <?php } ?>
                <div class="col-12 <?= settings::getSetting(settings::PACKING) ? "col-lg-4" : "" ?> mb-2">
                    <label class="form-label">HSN/SAC :</label>
                    <input type="text" class="form-control" name="HSN_CODE" id="UP_HSN_CODE"/>
                </div>
                <?php if (settings::getSetting(settings::CATEGORY)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::SUB_CATEGORY) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Category :</label>
                        <select name="GROUP_ID" id="UP_GROUP_ID"></select>
                        <input type="hidden" name="GROUP_NAME" id="UP_GROUP_NAME"/>
                    </div>
                    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>
                        <div class="col-12 col-lg-6 mb-2">
                            <label class="form-label">Sub Category :</label>
                            <select name="CATEGORY_ID" id="UP_CATEGORY_ID"></select>
                            <input type="hidden" name="CATEGORY_NAME" id="UP_CATEGORY_NAME"/>
                        </div>
                    <?php } ?>
                <?php } ?>
                <?php if (settings::getSetting(settings::BRAND)) { ?>
                    <div class="col-12 <?= settings::getSetting(settings::ITEM_NOTE) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Brand :</label>
                        <select name="BRAND_ID" id="UP_BRAND_ID"></select>
                        <input type="hidden" name="BRAND_NAME" id="UP_BRAND_NAME" />
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::ITEM_NOTE)) { ?>
                    <div class="col-12  <?= settings::getSetting(settings::BRAND) ? "col-lg-6" : "" ?> mb-2">
                        <label class="form-label">Description :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="DESCRIPTION" id="UP_DESCRIPTION"/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) { ?>
                    <div class="col-12">
                        <label class="form-label">Manufacturing :</label>
                        <select name="MNF_ID" id="UP_MNF_ID"></select>
                        <input type="hidden" name="MNF_NAME" id="UP_MNF_NAME" />
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::ITEM_RACK_SELF)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Rack No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="RACK_NO" id="UP_RACK_NO"/>
                    </div>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Self No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="SELF_NO" id="UP_SELF_NO"/>
                    </div>
                <?php } ?>
                <div class="col-12 <?= settings::getSetting(settings::MULTI_UNIT) ? " col-lg-4" : '' ?> mb-2">
                    <label class="form-label">Unit :</label>
                    <select name="UNIT" id="UP_UNIT"></select>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-4 mb-2">
                        <label class="form-label">Conv. :</label>
                        <input type="text" class="form-control" name="UNIT_CONVERSION" id="UP_UNIT_CONVERSION" value="1" oninput="this.value = this.value.replace(/[^0-9]/g, ''); if(this.value < 1 && this.value !== '' ) this.value = 1;"/>
                    </div>
                    <div class="col-12 col-lg-4 mb-2">
                        <label class="form-label">Sub Unit :</label>
                        <select name="ALT_UNIT" id="UP_ALT_UNIT"></select>
                    </div>    
                <?php } ?>
            </div>
        </div>
        <input type="hidden" name="ID" id="UP_ID" value="0"/>
        <input type="hidden" name="INV_ID" id="UP_INV_ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="updatebutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="update_price_form">
    <div class="offcanvas offcanvas-end" id="update_item_price_offcanvas" style="max-width: 550px">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Update Price</h3>
                <p class="text-light">Update product ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white"  data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <?php if (settings::getSetting(settings::GODOWN)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Warehouse :</label>
                        <select name="GODOWN_ID" id="UP_GODOWN_ID"></select>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="GODOWN_ID" id="UP_GODOWN_ID" value="1"/>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Select Tax :</label>
                    <select name="TAX_CLASS" id="UP_TAX_CLASS"></select>
                </div>
                <?php if (settings::getSetting(settings::BATCH_NO)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Batch No :</label>
                        <input type="text" class="form-control" oninput="this.value = this.value.toUpperCase();" name="BATCH_NO" id="UP_BATCH_NO"/>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::BATCH_EXPIRY)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Expiry On :</label>
                        <div class="input-groupicon calender-input">
                            <i data-feather="calendar" class="info-img"></i>
                            <input type="text" class="form-control" name="EXP_DATE" id="UP_EXP_DATE" placeholder="mm-yyyy">
                        </div>
                    </div>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">MRP :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" name="MRP_SU" id="UP_MRP_SU"/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Margin (%) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" name="MIN_MARGIN_P" id="UP_MIN_MARGIN_P"/>
                </div>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Pr. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" name="COST_WITH_TAX" id="UP_COST_WITH_TAX"/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Pr. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" name="COST_WITH_TAX_SU" id="UP_COST_WITH_TAX_SU"/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" class="form-control" oninput="validateDecimal(event)" name="COST_WITH_TAX_SU" id="UP_COST_WITH_TAX_SU"/>
                <?php } ?>
                <div class="col-12 col-lg-6 mb-2">
                    <label class="form-label">Sl. Price (Unit) :</label>
                    <input type="text" class="form-control" oninput="validateDecimal(event)" name="PRICE_WITH_TAX" id="UP_PRICE_WITH_TAX"/>
                </div>
                <?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                    <div class="col-12 col-lg-6 mb-2">
                        <label class="form-label">Sl. Price (Sub unit) :</label>
                        <input type="text" class="form-control" oninput="validateDecimal(event)" name="PRICE_WITH_TAX_SU" id="UP_PRICE_WITH_TAX_SU"/>
                    </div>
                <?php } else { ?>
                    <input type="hidden" class="form-control" oninput="validateDecimal(event)" name="PRICE_WITH_TAX_SU" id="UP_PRICE_WITH_TAX_SU"/>
                <?php } ?>
            </div>
        </div>
        <input type="hidden" name="TAX_TYPE" id="UP_TAX_TYPE"/>
        <input type="hidden" name="TAX_CAL_TYPE" id="UP_TAX_CAL_TYPE"/>
        <input type="hidden" name="TAX_PERCENTAGE" id="UP_TAX_PERCENTAGE" />
        <input type="hidden" name="GST_PERCENTAGE" id="UP_GST_PERCENTAGE" />
        <input type="hidden" name="VAT_PERCENTAGE" id="UP_VAT_PERCENTAGE" />
        <input type="hidden" name="CESS_PERCENTAGE" id="UP_CESS_PERCENTAGE" />
        <input type="hidden" name="IS_GST_RCM" id="UP_IS_GST_RCM"/>
        <input type="hidden" name="UNIT_CONVERSION" id="PRICE_UNIT" value="1"/>
        <input type="hidden" name="ID" id="PR_ID" value="0"/>
        <input type="hidden" name="INV_ID" id="PR_INV_ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="row gx-3">
                <div class="col-6">
                    <a href="javascript:void(0);" id="resetbutton" class="btn btn-light close-theme w-100" 
                       role="button" aria-label="Reset">
                        <i class="ti ti-restore me-1"></i>Reset
                    </a>
                </div>
                <div class="col-6">
                    <a href="javascript:void(0);" id="pricebutton" class="btn btn-primary w-100" 
                       role="button" aria-label="Submit">
                        <i class="ti ti-check me-1"></i>Submit
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<form id="update_opening_stock" class="needs-validation" novalidate>
    <div class="offcanvas offcanvas-end" id="update_opening_stock_offcanvas" style="max-width: 550px">
        <!-- Header -->
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-primary text-white">
            <div>
                <h3 class="mb-1 text-white">Update Opening Stock</h3>
                <p class="small mb-0 opacity-75">Update initial inventory quantities</p>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <!-- Body -->
        <div class="offcanvas-body">
            <!-- Item Info -->
            <div class="card mb-3 border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-3 fw-bold">
                        <i class="fas fa-box-open me-2"></i>Item Details
                    </h6>

                    <div class="mb-3">
                        <label for="OS_ITEM_NAME" class="form-label">Item Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="OS_ITEM_NAME" 
                               oninput="this.value = this.value.toUpperCase()" required readonly>
                        <div class="invalid-feedback">Please select an item</div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="OS_OPENING_STOCK" class="form-label">Opening Stock</label>
                            <input type="text" class="form-control bg-light" id="OS_OPENING_STOCK" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="OS_CURRENT_STOCK" class="form-label">Current Stock</label>
                            <input type="text" class="form-control bg-light" id="OS_CURRENT_STOCK" readonly>
                        </div>
                    </div>

                    <!-- Hidden fields for calculations -->
                    <input type="hidden" id="OS_INWARD_STOCK" value="0">
                    <input type="hidden" id="OS_INWARD_VALUE" value="0">
                    <input type="hidden" id="OS_OUTWARD_STOCK" value="0">
                    <input type="hidden" id="OS_OUTWARD_VALUE" value="0">
                    <input type="hidden" id="OS_ITEM_ID">
                    <input type="hidden" id="OS_COST_WITHOUT_TAX_SU">

                    <!-- Unit Information (Hidden by default) -->
                    <div class="row d-none" id="unitInfoContainer">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Main Unit</label>
                            <input type="text" class="form-control" id="OS_MAIN_UNIT" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Alt Unit</label>
                            <input type="text" class="form-control" id="OS_ALT_UNIT" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stock Update Section -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-3 fw-bold">
                        <i class="fas fa-edit me-2"></i>Stock Entry
                    </h6>
                    <!-- Standard Input (Shown when UNIT_CONVERSION = 1) -->
                    <div class="mb-3" id="standardQtyContainer">
                        <label for="OS_STD_QTY" class="form-label">New Quantity <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="OS_STD_QTY" min="0" step="1" required>
                            <span class="input-group-text" id="basicUnit"></span>
                        </div>
                        <input type="hidden" id="OS_NEW_QTY">
                    </div>
                    <!-- Dual Unit Input (Shown when UNIT_CONVERSION > 1) -->
                    <div class="d-none" id="dualUnitContainer">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="OS_MAIN_QTY" class="form-label">Main Unit Qty <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="OS_MAIN_QTY" min="0" step="1" required>
                                    <span class="input-group-text" id="mainUnitLabel"></span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="OS_ALT_QTY" class="form-label">Alt Unit Qty</label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="OS_ALT_QTY" min="0" step="1">
                                    <span class="input-group-text" id="altUnitLabel"></span>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" id="OS_UNIT_CONVERSION" value="1">
                        <input type="hidden" id="OS_NEW_QTY">
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="offcanvas-footer p-3 border-top">
            <div class="d-flex gap-2">
                <button type="button" id="resetButton" class="btn btn-outline-secondary flex-grow-1">
                    <i class="fas fa-undo me-2"></i>Reset
                </button>
                <button type="submit" id="update_opening_stock_btn" class="btn btn-primary flex-grow-1">
                    <i class="fas fa-check-circle me-2"></i>Update Stock
                </button>
            </div>
        </div>
    </div>
</form>

<div class="sidebar-themesettings offcanvas offcanvas-end" id="upload_image_offcanvas">
    <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
        <div>
            <h3 class="mb-1 text-white">Upload Image</h3>
            <p class="text-light">Add new categories or modify existing ones easily.</p>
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
                    <div class="phone-img"  style="margin-left: 0px; width: 100%; margin-top: 5px; height: 100%;">
                        <img id="image_pre" src="/assets/img/products/phone-add-2.png" alt="image">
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

<?php require view_path . "/global/footer.php"; ?>
<script>
    const cfg = <?= json_encode($report_config); ?>;

    const pick = (i) => {
        if (cfg === null) {
            return true;
        }
        return parseInt(cfg[i], 10) === 1;
    };

    // Assign each column visibility
    const col_sl = pick(0);
    const col_image = pick(1);
    const col_name = pick(2);
    const col_code = pick(3);
    const col_batch_no = pick(4);
    const col_batch_expiry = pick(5);
    const col_category = pick(6);
    const col_sub_category = pick(7);
    const col_brand = pick(8);
    const col_unit = pick(9);
    const col_price = pick(10);
    const col_closing = pick(11);
    const col_actions = pick(12);

// --- Build columns dynamically ---
    const columns = [];

// SL #
    if (col_sl) {
        columns.push({
            data: null,
            className: "text-center",
            render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
        });
    }

// Image + Name + Code (render each part only if its flag is on)
    if (col_image || col_name || col_code) {
        columns.push({
            data: null,
            render: (data, type, row) => {
                const imgHtml = col_image
                        ? `<a href="javascript:void(0);" onclick="update_item_image(${row.ID})" class="avatar avatar-md me-2">
                            <img src="${row.IMAGE ? row.IMAGE : '/assets/img/products/product-02.jpg'}" alt="${row.ITEM_NAME}">
                          </a>`
                        : "";

                // Title line: Name (optional link)
                const nameLine = col_name
                        ? `<a href="/inventory/inward_outward_details/${row.ID}">${row.ITEM_NAME}</a>`
                        : "";

                // Code line (small text)
                const codeLine = col_code && row.ITEM_CODE
                        ? `<div class="text-muted small">${row.ITEM_CODE}</div>`
                        : "";

                // If no name but code exists, still show code
                const textBlock = (nameLine || codeLine)
                        ? `<div>${nameLine}${codeLine}</div>`
                        : "";

                // If only image is on, still keep layout aligned
                return `<div class="d-flex align-items-center">${imgHtml}${textBlock}</div>`;
            }
        });
    }

    if (col_batch_no || col_batch_expiry) {
        columns.push({
            data: null,
            render: (data, type, row) => {
                const parts = [];
                if (col_batch_no && row.BATCH_NO)
                    parts.push(`${row.BATCH_NO}`);
                if (col_batch_expiry && row.EXP_DATE)
                    parts.push(`<div class="text-muted small">${safeMillisToMMYYYY(parseInt(row.EXP_DATE) * 1000)}</div>`);
                return parts.length ? parts.join("") : "";
            }
        });
    }

// Category / Subcategory (GROUP_NAME / CATEGORY_NAME)
    if (col_category || col_sub_category) {
        columns.push({
            data: null,
            render: (data, type, row) => {
                const parts = [];
                if (col_category && row.GROUP_NAME)
                    parts.push(`${row.GROUP_NAME}`);
                if (col_sub_category && row.CATEGORY_NAME)
                    parts.push(`<div class="text-muted small">${row.CATEGORY_NAME}</div>`);
                return parts.length ? parts.join("") : "";
            }
        });
    }

// Brand
    if (col_brand) {
        columns.push({data: "BRAND_NAME", defaultContent: ""});
    }

// Unit
    if (col_unit) {
        columns.push({data: "UNIT", defaultContent: ""});
    }

// Price (MRP_SU)
    if (col_price) {
        columns.push({
            data: "MRP_SU",
            className: "text-end",
            render: (data, type) => (type === "display" || type === "filter") ? (data ? parseFloat(data).toFixed(2) : "") : data,
            defaultContent: ""
        });
    }

// Closing Stock
    if (col_closing) {
        columns.push({
            data: "CLOSING_STOCK",
            className: "text-end",
            render: (data, type, row) => formatStock(data, row),
            defaultContent: ""
        });
    }

// Actions
    if (col_actions) {
        columns.push({
            data: null,
            className: "text-center",
            render: (data, type, row) => `
                <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="true">
                  <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                </a>
                <ul class="dropdown-menu">
                  <li><a href="/inventory/inward_outward_details/${row.ID}" class="dropdown-item"><i data-feather="eye" class="info-img"></i> Inward Outward</a></li>
                  <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_item_btn_click(${row.ID})"><i data-feather="edit" class="info-img"></i> Update Item</a></li>	
                  <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_price_btn_click(${row.ID})"><i data-feather="dollar-sign" class="info-img"></i> Update Price</a></li>	
                  <li><a href="javascript:void(0);" class="dropdown-item" onclick="update_opening_btn_click(${row.ID})"><i data-feather="box" class="info-img"></i> Update Opening Stock</a></li>
                  ${(isBatchNo || isBatchExpiry || isColor || isSize) ? `<li><a href="javascript:void(0);" class="dropdown-item" onclick="create_batch_btn_click(${row.ID})"><i data-feather="edit" class="info-img"></i> Create Batch</a></li>` : ``}
                  <li><a href="javascript:void(0);" class="dropdown-item mb-0" onclick="deactivate_item(${row.INV_ID}, ${row.ID})"><i data-feather="trash-2" class="info-img"></i> Deactivate Item</a></li>
                </ul>`
        });
    }


    let isBatchNo = <?= json_encode(settings::getSetting(settings::BATCH_NO)) ?>;
    let isBatchExpiry = <?= json_encode(settings::getSetting(settings::BATCH_EXPIRY)) ?>;
    let isColor = <?= json_encode(settings::getSetting(settings::MANAGE_COLOR)) ?>;
    let isSize = <?= json_encode(settings::getSetting(settings::MANAGE_COLOR)) ?>;
    let selectizeWarehouse;
    let selectizeWarehouseUp;
    let selectizeCategory;
    let selectizeCategoryUp;
    let selectizeSubCategory;
    let selectizeSubCategoryUp;
    let selectizeBrand;
    let selectizeBrandUp;
    let selectizeUnit;
    let selectizeUnitUp;
    let selectizeSubUnit;
    let selectizeSubUnitUp;
    let selectizeTaxClass;
    let selectizeTaxClassUp;
    let selectizeManufacturing;
    let selectizeManufacturingUp;
    let selectizeColor;
    let selectizeColorUp;
    let selectizeSize;
    let selectizeSizeUp;

    let _godownList = [];
    let _category_list = [];
    let _sub_category_list = [];
    let _brand_list = [];
    let _unit_list = [];
    let _tax_class_list = [];
    let _mnf_company_list = [];
    let _color_list = [];
    let _size_list = [];

    $(document).ready(async function () {
        save_dataset_column();
        changetabledata();

        customInputCheck(['#UNIT_CONVERSION',
            '#MRP_SU',
            '#MIN_MARGIN_P',
            '#COST_WITH_TAX',
            '#COST_WITH_TAX_SU',
            '#PRICE_WITH_TAX',
            '#PRICE_WITH_TAX_SU',
            '#UP_UNIT_CONVERSION',
            '#UP_MRP_SU',
            '#UP_MIN_MARGIN_P',
            '#UP_COST_WITH_TAX',
            '#UP_COST_WITH_TAX_SU',
            '#UP_PRICE_WITH_TAX',
            '#UP_PRICE_WITH_TAX_SU',
            '#OS_STD_QTY']);

<?php if (settings::getSetting(settings::GODOWN)) { ?>
            $('#GODOWN_ID').selectize(setSelectizeOptions);
            selectizeWarehouse = $('#GODOWN_ID')[0].selectize;

            $('#UP_GODOWN_ID').selectize(setSelectizeOptions);
            selectizeWarehouseUp = $('#UP_GODOWN_ID')[0].selectize;

            await load_godown_list();
<?php } ?>

<?php if (settings::getSetting(settings::CATEGORY)) { ?>
            $('#GROUP_ID').selectize(setSelectizeOptions);
            selectizeCategory = $('#GROUP_ID')[0].selectize;
            selectizeCategory.on("change", (value) => {
                change_catgeory(value);
            });

            $('#UP_GROUP_ID').selectize(setSelectizeOptions);
            selectizeCategoryUp = $('#UP_GROUP_ID')[0].selectize;
            selectizeCategoryUp.on("change", (value) => {
                change_catgeory_update(value);
            });

    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>
                $('#CATEGORY_ID').selectize(setSelectizeOptions);
                selectizeSubCategory = $('#CATEGORY_ID')[0].selectize;
                selectizeSubCategory.on("change", (value) => {
                    change_subcatgeory(value);
                });

                $('#UP_CATEGORY_ID').selectize(setSelectizeOptions);
                selectizeSubCategoryUp = $('#UP_CATEGORY_ID')[0].selectize;
                selectizeSubCategoryUp.on("change", (value) => {
                    change_subcatgeory_update(value);
                });
    <?php
    }
}
?>
<?php if (settings::getSetting(settings::CATEGORY)) { ?>
            await load_category_list();
            await load_category_filter();

            $(document).on('click', '.category-filter + .dropdown-menu .dropdown-item', function () {
                const selectedCategory = $(this).text();
                let selectedId = $(this).data('id') || '';
                $('.category-filter').attr('data-selected', selectedId).text(selectedCategory);
                const table = $('.datatable1').DataTable();
                table.ajax.reload();
            });

    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>

                await load_sub_category_list();
                await load_subcategory_filter();

                $(document).on('click', '.sub-category-filter + .dropdown-menu .dropdown-item', function () {
                    const selectedCategory = $(this).text();
                    let selectedId = $(this).data('id') || '';
                    $('.sub-category-filter').attr('data-selected', selectedId).text(selectedCategory);
                    const table = $('.datatable1').DataTable();
                    table.ajax.reload();
                });

        <?php
    }
}
?>


<?php if (settings::getSetting(settings::BRAND)) { ?>
            $('#BRAND_ID').selectize(setSelectizeOptions);
            selectizeBrand = $('#BRAND_ID')[0].selectize;
            selectizeBrand.on("change", (value) => {
                change_brand(value);
            });

            $('#UP_BRAND_ID').selectize(setSelectizeOptions);
            selectizeBrandUp = $('#UP_BRAND_ID')[0].selectize;
            selectizeBrandUp.on("change", (value) => {
                change_brand_update(value);
            });

            await load_brand_list();
            await load_brand_filter();

            $(document).on('click', '.brand-filter + .dropdown-menu .dropdown-item', function () {
                const selectedCategory = $(this).text();
                let selectedId = $(this).data('id') || '';
                $('.brand-filter').attr('data-selected', selectedId).text(selectedCategory);
                const table = $('.datatable1').DataTable();
                table.ajax.reload();
            });

<?php } ?>

        $('#UNIT').selectize(setSelectizeOptions);
        selectizeUnit = $('#UNIT')[0].selectize;

        $('#UP_UNIT').selectize(setSelectizeOptions);
        selectizeUnitUp = $('#UP_UNIT')[0].selectize;

<?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
            $('#ALT_UNIT').selectize(setSelectizeOptions);
            selectizeSubUnit = $('#ALT_UNIT')[0].selectize;

            $('#UP_ALT_UNIT').selectize(setSelectizeOptions);
            selectizeSubUnitUp = $('#UP_ALT_UNIT')[0].selectize;
<?php } ?>

        await load_unit_list();

<?php if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) { ?>
            $('#MNF_ID').selectize(setSelectizeOptions);
            selectizeManufacturing = $('#MNF_ID')[0].selectize;
            selectizeManufacturing.on("change", (value) => {
                change_mnf(value);
            });

            $('#UP_MNF_ID').selectize(setSelectizeOptions);
            selectizeManufacturingUp = $('#UP_MNF_ID')[0].selectize;
            selectizeManufacturingUp.on("change", (value) => {
                change_mnf_update(value);
            });

            await load_mnf_list();
            await load_mnf_filter();

            $(document).on('click', '.company-filter + .dropdown-menu .dropdown-item', function () {
                const selectedCategory = $(this).text();
                let selectedId = $(this).data('id') || '';
                $('.company-filter').attr('data-selected', selectedId).text(selectedCategory);
                const table = $('.datatable1').DataTable();
                table.ajax.reload();
            });
<?php } ?>

<?php if (settings::getSetting(settings::MANAGE_COLOR)) { ?>
            $("#COLOR_NAME").selectize(setSelectizeOptions);
            selectizeColor = $("#COLOR_NAME")[0].selectize;
            await load_color_list();
<?php } ?>

<?php if (settings::getSetting(settings::MANAGE_SIZE)) { ?>
            $("#SIZE_NAME").selectize(setSelectizeOptions);
            selectizeSize = $("#SIZE_NAME")[0].selectize;
            await load_size_list();
<?php } ?>

        $('#TAX_CLASS').selectize(setSelectizeOptions);
        selectizeTaxClass = $('#TAX_CLASS')[0].selectize;
        selectizeTaxClass.on("change", (value) => {
            change_tax_class(value);
        });

        $('#UP_TAX_CLASS').selectize(setSelectizeOptions);
        selectizeTaxClassUp = $('#UP_TAX_CLASS')[0].selectize;
        selectizeTaxClassUp.on("change", (value) => {
            change_tax_class_update(value);
        });

        await load_tax_class_list();

        setupFormKeyEvents("#create_item_master", "#submitbutton");
        setupFormKeyEvents("#update_item_form", "#updatebutton");
        setupFormKeyEvents("#update_price_form", "#pricebutton");


        $('.datatable1').parent().addClass('table-responsive');
        if ($('.datatable1').length > 0) {
            let table = $('.datatable1').DataTable({
                "processing": true,
                "serverSide": true,
                "ajax": {
                    "url": "/api/inventory",
                    "type": "POST",
                    "data": function (d) {
                        d.category_id = $('.category-filter').attr('data-selected') || '';
                        d.subcategory_id = $('.sub-category-filter').attr('data-selected') || '';
                        d.brand_id = $('.brand-filter').attr('data-selected') || '';
                        d.mnf_id = $('.company-filter').attr('data-selected') || '';
                        if ($('#PRODUCT_LIST_GODOWN_ID').length) {
                            d.godown_id = parseInt($('#PRODUCT_LIST_GODOWN_ID').val()) || 0;
                        }
                        return JSON.stringify(d);
                    },
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    "contentType": "application/json",
                    "dataType": "json"
                },
                columns,
                "sDom": 'fBtlpi',
                "pageLength": 25,
                "ordering": true,
                "bFilter": true,
                "language": {
                    search: ' ',
                    sLengthMenu: 'Row Per Page _MENU_ Entries',
                    searchPlaceholder: "Search Item Name...",
                    info: "_START_ - _END_ of _TOTAL_ items",
                    paginate: {
                        next: '<i class="fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i>'
                    }
                },
                initComplete: (settings, json) => {
                    $('.dataTables_filter').appendTo('#tableSearch');
                    $('.dataTables_filter').appendTo('.search-input');
                    feather.replace();
                },
                drawCallback: function () {
                    feather.replace();
                }
            });

            // Add search functionality
            $(document).on('change', '#PRODUCT_LIST_GODOWN_ID', function () {
                table.ajax.reload();
            });

            $('#tableSearch input').on('keyup', function () {
                table.search(this.value).draw();
            });
        }

        $(document).on("click", "#add_item_btn", () => {
            $("#create_item_master_offcanvas").offcanvas("show");
        });

        $(".offcanvas").on('shown.bs.offcanvas', function () {
            $(this).find('input[type="text"]:visible').first().focus();
        });

        await submit_product_create_form();
        await submit_product_update_form();
        await submit_price_update_form();
        await submit_opening_stock_update_form();

        $("#COST_WITH_TAX").on('keydown', function (e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#UNIT_CONVERSION").val() === "" ? 1 : parseInt($("#UNIT_CONVERSION").val());
                let margin_p = $("#MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#MIN_MARGIN_P").val());
                let cost_with_tax = $("#COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#COST_WITH_TAX").val());
                let price_with_tax = cost_with_tax + (cost_with_tax * (margin_p / 100));
                $("#UNIT_CONVERSION").val(unit_conv);
                $("#MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });

        $("#PRICE_WITH_TAX").on("keydown", (e) => {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#UNIT_CONVERSION").val() === "" ? 1 : parseInt($("#UNIT_CONVERSION").val());
                let margin_p = $("#MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#MIN_MARGIN_P").val());
                let cost_with_tax = $("#COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#COST_WITH_TAX").val());
                let price_with_tax = $("#PRICE_WITH_TAX").val() === "" ? 0 : parseFloat($("#PRICE_WITH_TAX").val());

                if (cost_with_tax > 0 && price_with_tax > cost_with_tax) {
                    margin_p = ((price_with_tax - cost_with_tax) / cost_with_tax) * 100;
                }
                $("#UNIT_CONVERSION").val(unit_conv);
                $("#MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });

        $("#UP_COST_WITH_TAX").on('keydown', function (e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#PRICE_UNIT").val() === "" ? 1 : parseInt($("#PRICE_UNIT").val());
                let margin_p = $("#UP_MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#UP_MIN_MARGIN_P").val());
                let cost_with_tax = $("#UP_COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#UP_COST_WITH_TAX").val());
                let price_with_tax = cost_with_tax + (cost_with_tax * (margin_p / 100));
                $("#PRICE_UNIT").val(unit_conv);
                $("#UP_MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#UP_COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#UP_PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#UP_COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#UP_PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });

        $("#UP_PRICE_WITH_TAX").on("keydown", (e) => {
            if (e.keyCode === 13) {
                e.preventDefault();
                let unit_conv = $("#PRICE_UNIT").val() === "" ? 1 : parseInt($("#PRICE_UNIT").val());
                let margin_p = $("#UP_MIN_MARGIN_P").val() === "" ? 0 : parseFloat($("#UP_MIN_MARGIN_P").val());
                let cost_with_tax = $("#UP_COST_WITH_TAX").val() === "" ? 0 : parseFloat($("#UP_COST_WITH_TAX").val());
                let price_with_tax = $("#UP_PRICE_WITH_TAX").val() === "" ? 0 : parseFloat($("#UP_PRICE_WITH_TAX").val());

                if (cost_with_tax > 0 && price_with_tax > cost_with_tax) {
                    margin_p = ((price_with_tax - cost_with_tax) / cost_with_tax) * 100;
                }
                $("#PRICE_UNIT").val(unit_conv);
                $("#UP_MIN_MARGIN_P").val(margin_p.toFixed(2));
                $("#UP_COST_WITH_TAX").val(cost_with_tax.toFixed(2));
                $("#UP_PRICE_WITH_TAX").val(price_with_tax.toFixed(2));
                $("#UP_COST_WITH_TAX_SU").val((cost_with_tax / unit_conv).toFixed(2));
                $("#UP_PRICE_WITH_TAX_SU").val((price_with_tax / unit_conv).toFixed(2));
            }
        });

        // Auto-format input as "mm-yyyy"
        $('#EXP_DATE').on('input', function (e) {
            let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
            if (value.length > 2) {
                value = value.substring(0, 2) + '-' + value.substring(2, 6);
            }
            $(this).val(value);
        });

        // Auto-format input as "mm-yyyy"
        $('#UP_EXP_DATE').on('input', function (e) {
            let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
            if (value.length > 2) {
                value = value.substring(0, 2) + '-' + value.substring(2, 6);
            }
            $(this).val(value);
        });

        // Validate on blur (when user leaves the field)
        $('#EXP_DATE').on('blur', function () {
            const value = $(this).val().trim();
            const regex = /^(0[1-9]|1[0-2])-\d{4}$/;

            if (value === "") {

            } else if (!regex.test(value)) {
                toastr.error("Invalid format! Use mm-yyyy (e.g., 05-2025)", {
                    closeButton: true,
                    tapToDismiss: false
                });
            }
        });

        // Validate on blur (when user leaves the field)
        $('#UP_EXP_DATE').on('blur', function () {
            const value = $(this).val().trim();
            const regex = /^(0[1-9]|1[0-2])-\d{4}$/;

            if (value === "") {

            } else if (!regex.test(value)) {
                toastr.error("Invalid format! Use mm-yyyy (e.g., 05-2025)", {
                    closeButton: true,
                    tapToDismiss: false
                });
            }
        });

        $("#ITEM_CODE").on("keydown", (e) => {
            if (e.keyCode === 13) {
                e.preventDefault();
                if ($("#ITEM_CODE").val() === "") {
                    $("#ITEM_CODE").val(Date.now());
                }
            }
        });

        $("#UP_ITEM_CODE").on("keydown", (e) => {
            if (e.keyCode === 13) {
                e.preventDefault();
                if ($("#UP_ITEM_CODE").val() === "") {
                    $("#UP_ITEM_CODE").val(Date.now());
                }
            }
        });

        update_image();

        // Robust focus logic for Create Item Offcanvas
        $("#create_item_master_offcanvas").on('shown.bs.offcanvas', function () {
            let focusEl = null;
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                focusEl = $("#GODOWN_ID-selectized");
<?php } elseif (settings::getSetting(settings::ITEM_BARCODE)) { ?>
                focusEl = $("#ITEM_CODE");
<?php } elseif (settings::getSetting(settings::SHORT_CODE)) { ?>
                focusEl = $("#SHORT_CODE");
<?php } else { ?>
                focusEl = $("#ITEM_NAME");
<?php } ?>

            if (focusEl && focusEl.length > 0) {
                focusEl.focus();
            } else {
                // Fallback to first visible input
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });

        // Robust focus logic for Update Item Offcanvas
        $("#update_item_master_offcanvas").on('shown.bs.offcanvas', function () {
            let focusEl = null;
<?php if (settings::getSetting(settings::ITEM_BARCODE)) { ?>
                focusEl = $("#UP_ITEM_CODE");
<?php } elseif (settings::getSetting(settings::SHORT_CODE)) { ?>
                focusEl = $("#UP_SHORT_CODE");
<?php } else { ?>
                focusEl = $("#UP_ITEM_NAME");
<?php } ?>

            if (focusEl && focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });

        // Robust focus logic for Update Price Offcanvas
        $("#update_item_price_offcanvas").on('shown.bs.offcanvas', function () {
            let focusEl = null;
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                focusEl = $("#UP_GODOWN_ID-selectized");
<?php } else { ?>
                focusEl = $("#UP_TAX_CLASS-selectized");
<?php } ?>

            if (focusEl && focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });

        // Robust focus logic for Update Opening Stock Offcanvas
        $("#update_opening_stock_offcanvas").on('shown.bs.offcanvas', function () {
            let focusEl = null;
            if ($("#OS_UNIT_CONVERSION").val() > 1) {
                focusEl = $("#OS_MAIN_QTY");
            } else {
                focusEl = $("#OS_STD_QTY");
            }

            if (focusEl && focusEl.length > 0) {
                focusEl.focus();
            } else {
                $(this).find('input:visible, select:visible, textarea:visible').first().focus();
            }
        });
    });

    const load_category_filter = async () => {
        let categoryList = _category_list;
        const $menu = $('.category-filter + .dropdown-menu');
        $menu.empty();
        $menu.append('<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="">All Category</a></li>');
        categoryList.forEach(cat => {
            $menu.append(`<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="${cat.ID}">${cat.NAME}</a></li>`);
        });
    };

    const load_subcategory_filter = async () => {
        let categoryList = _sub_category_list;
        const $menu = $('.sub-category-filter + .dropdown-menu');
        $menu.empty();
        $menu.append('<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="">All Sub Category</a></li>');
        categoryList.forEach(cat => {
            $menu.append(`<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="${cat.ID}">${cat.NAME}</a></li>`);
        });
    };

    const load_brand_filter = async () => {
        let categoryList = _brand_list;
        const $menu = $('.brand-filter + .dropdown-menu');
        $menu.empty();
        $menu.append('<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="">All Brand</a></li>');
        categoryList.forEach(cat => {
            $menu.append(`<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="${cat.ID}">${cat.BRAND_NAME}</a></li>`);
        });
    };

    const load_mnf_filter = async () => {
        let categoryList = _mnf_company_list;
        const $menu = $('.company-filter + .dropdown-menu');
        $menu.empty();
        $menu.append('<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="">All Brand</a></li>');
        categoryList.forEach(cat => {
            $menu.append(`<li><a href="javascript:void(0);" class="dropdown-item rounded-1" data-id="${cat.ID}">${cat.NAME}</a></li>`);
        });
    };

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
        // Avoid multiple bindings if this is called more than once
        $(document).off("click", "#btn_column_datasets");

        $(document).on("click", "#btn_column_datasets", function (e) {
            e.preventDefault();

            const $btn = $(this);
            const $form = $("#table_cloumns");

            // For unchecked checkboxes, send 0; avoid adding duplicates
            $form.find('input[type="checkbox"]').each(function () {
                if (!this.checked) {
                    const name = this.name;
                    if ($form.find(`input[type="hidden"][name="${name}"]`).length === 0) {
                        $('<input>', {type: 'hidden', name, value: 0}).appendTo($form);
                    }
                }
            });

            $btn.prop("disabled", true);

            $.ajax({
                url: "/api/tbl_config/setdata/PRODUCT_LIST",
                type: "POST",
                data: $form.serialize(),
                headers: {
                    'Authorization': 'Bearer <?php echo Session::getAppKey(); ?>',
                    'mid': '<?php echo Session::getCompanyId(); ?>',
                    'uid': <?php echo Session::getAppUserId(); ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                dataType: "json" // <- correct casing
            })
                    .done(function (resp) {
                        location.reload();
                    })
                    .fail(function (xhr) {
                        console.error(xhr.responseText || xhr.statusText);
                        alert("Save failed. Please try again.");
                    })
                    .always(function () {
                        $btn.prop("disabled", false);
                    });
        });
    };


    const update_item_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        let data = json.RS;

                        // Trim the specified fields
                        const trimmedData = {
                            ...data,
                            ITEM_CODE: data.ITEM_CODE ? data.ITEM_CODE.trim() : '',
                            SHORT_CODE: data.SHORT_CODE ? data.SHORT_CODE.trim() : '',
                            ITEM_NAME: data.ITEM_NAME ? data.ITEM_NAME.trim() : '',
                            DESCRIPTION: data.DESCRIPTION ? data.DESCRIPTION.trim() : ''
                        };

                        // Set form values with trimmed data
                        $("#UP_ITEM_CODE").val(trimmedData.ITEM_CODE);
                        $("#UP_SHORT_CODE").val(trimmedData.SHORT_CODE);
                        $("#UP_ITEM_NAME").val(trimmedData.ITEM_NAME);
                        $("#UP_PACKING").val(data.PACKING);
                        $("#UP_PACKING_UNIT").val(data.PACKING_UNIT);
                        $("#UP_HSN_CODE").val(data.HSN_CODE);
                        $("#UP_RACK_NO").val(data.RACK_NO);
                        $("#UP_SELF_NO").val(data.SELF_NO);

                        // Set selectize values
<?php if (settings::getSetting(settings::CATEGORY)) { ?>
                            selectizeCategoryUp.setValue(data.GROUP_ID);
    <?php if (settings::getSetting(settings::SUB_CATEGORY)) { ?>
                                selectizeSubCategoryUp.setValue(data.CATEGORY_ID);
    <?php } ?>
<?php } ?>
<?php if (settings::getSetting(settings::BRAND)) { ?>
                            selectizeBrandUp.setValue(data.BRAND_ID);
<?php } ?>
                        $("#UP_DESCRIPTION").val(trimmedData.DESCRIPTION);
                        selectizeUnitUp.setValue(data.UNIT);
                        $("#UP_UNIT_CONVERSION").val(data.UNIT_CONVERSION);

<?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                            selectizeSubUnitUp.setValue(data.ALT_UNIT);
<?php } ?>
<?php if (settings::getSetting(settings::MANUFACTURING_COMAPNY)) { ?>
                            selectizeManufacturingUp.setValue(data.MNF_ID);
<?php } ?>
                        // Set hidden fields
                        $("#UP_ID").val(data.ID);
                        $("#UP_INV_ID").val(data.INV_ID);

                        // Show the update form
                        $("#update_item_master_offcanvas").offcanvas("show");
                    } else {
                        toastr.error("Failed to load product data", {closeButton: true, tapToDismiss: false});
                    }
                } catch (error) {
                    console.error("Error processing product data:", error);
                    toastr.error("Error loading product details", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                console.error("AJAX Error:", status, error);
                toastr.error("Failed to fetch product data", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const update_price_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);

                    if (success > 0) {
                        let data = json.RS;
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                            selectizeWarehouseUp.setValue(data.GODOWN_ID);
<?php } ?>


                        // Set tax class dropdown
                        selectizeTaxClassUp.setValue(data.TAX_CLASS);

                        // Set batch information
                        $("#UP_BATCH_NO").val(data.BATCH_NO);
                        $("#UP_EXP_DATE").val(safeMillisToMMYYYY(parseInt(data.EXP_DATE) * 1000));

                        // Set pricing information
                        $("#UP_MRP_SU").val(parseFloat(data.MRP_SU).toFixed(2));
                        $("#UP_MIN_MARGIN_P").val(parseFloat(data.MIN_MARGIN_P).toFixed(2));
                        $("#UP_COST_WITH_TAX").val(parseFloat(data.COST_WITH_TAX).toFixed(2));
                        $("#UP_COST_WITH_TAX_SU").val(parseFloat(data.COST_WITH_TAX_SU).toFixed(2));
                        $("#UP_PRICE_WITH_TAX").val(parseFloat(data.PRICE_WITH_TAX).toFixed(2));
                        $("#UP_PRICE_WITH_TAX_SU").val(parseFloat(data.PRICE_WITH_TAX_SU).toFixed(2));

                        // Set hidden tax fields
                        $("#UP_TAX_TYPE").val(data.TAX_TYPE);
                        $("#UP_TAX_CAL_TYPE").val(data.TAX_CAL_TYPE);
                        $("#UP_TAX_PERCENTAGE").val(data.TAX_PERCENTAGE);
                        $("#UP_GST_PERCENTAGE").val(data.GST_PERCENTAGE);
                        $("#UP_VAT_PERCENTAGE").val(data.VAT_PERCENTAGE);
                        $("#UP_CESS_PERCENTAGE").val(data.CESS_PERCENTAGE);
                        $("#UP_IS_GST_RCM").val(data.IS_GST_RCM);

                        // Set unit conversion and IDs
                        $("#PRICE_UNIT").val(data.UNIT_CONVERSION);
                        $("#PR_ID").val(data.ID);
                        $("#PR_INV_ID").val(data.INV_ID);

                        // Show the update form
                        $("#update_item_price_offcanvas").offcanvas("show");
                    } else {
                        toastr.error("Failed to load product data", {closeButton: true, tapToDismiss: false});
                    }
                } catch (error) {
                    console.error("Error processing product data:", error);
                    toastr.error("Error loading product details", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                console.error("AJAX Error:", status, error);
                toastr.error("Failed to fetch product data", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const update_opening_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    let itemData = json.RS;
                    loadOpeningStockForm(itemData);
                    $("#update_opening_stock_offcanvas").offcanvas("show");
                }
            }
        });
    };

    const update_item_image = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                if (success > 0) {
                    let product = json.RS;
                    $("#IMAGE_ID").val(product.INV_ID);
                    var output = document.getElementById('image_pre');
                    output.src = product.IMAGE === null || product.IMAGE === "" ? "/assets/img/users/user-08.jpg" : product.IMAGE;
                    $("#upload_image_offcanvas").offcanvas('show');
                }
            }
        });
    };

    var loadFile = function (event) {
        var reader = new FileReader();
        reader.onload = function () {
            var output = document.getElementById('image_pre');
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
                url: '/api/product/image',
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
                        const table = $('.datatable1').DataTable();
                        table.ajax.reload(null, true);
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

    const submit_product_create_form = async () => {
        $(document).on("click", "#submitbutton", async (e) => {
            e.preventDefault();

            if (checkIsEmpty("#ITEM_NAME")) {
                toastr.error("Item name is required!", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#UNIT")) {
                toastr.error("Item unit is required!", {closeButton: true, tapToDismiss: false});
                return;
            }
            if (checkIsEmpty("#TAX_CLASS")) {
                toastr.error("Item tax is required!", {closeButton: true, tapToDismiss: false});
                return;
            }

            $("#submitbutton").prop('disabled', true);

            try {
                const resp = await $.ajax({
                    url: "/api/product/quick_create_product",
                    type: "POST",
                    data: $("#create_item_master").serialize(),
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });

                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);

                if (success > 0) {
                    const table = $('.datatable1').DataTable();
                    table.ajax.reload(null, true);
                    $("#create_item_master_offcanvas").offcanvas("hide");
                    $("#create_item_master")[0].reset();
                    // Show success message
                    toastr.success("Item created successfully!!", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error("Failed to create the item. Please try again.", {closeButton: true, tapToDismiss: false});
                }
            } catch (error) {
                console.error("Error creating product:", error);
                toastr.error("An error occurred while creating the item.", {closeButton: true, tapToDismiss: false});
            } finally {
                $("#submitbutton").prop('disabled', false);
            }
        });
    };

    const submit_product_update_form = async () => {
        $(document).on("click", "#updatebutton", async (e) => {
            e.preventDefault();

            if (checkIsEmpty("#UP_ITEM_NAME")) {
                toastr.error("Item name is required!", {closeButton: true, tapToDismiss: false});
                return;
            }

            try {
                $("#updatebutton").prop("disabled", true).html('<i class="ti ti-loader me-1"></i>Updating...');

                const resp = await $.ajax({
                    url: "/api/product/update",
                    type: "POST",
                    data: $("#update_item_form").serialize(),
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });

                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);

                if (success > 0) {
                    // Get the DataTable instance
                    const table = $('.datatable1').DataTable();

                    // Reload the table data from the server
                    table.ajax.reload(null, false); // false means don't reset paging

                    // Hide the update form
                    $("#update_item_master_offcanvas").offcanvas("hide");

                    // Show success message
                    toastr.success("Item updated successfully!", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || "Failed to update item", {closeButton: true, tapToDismiss: false});
                }
            } catch (error) {
                console.error("Error updating product:", error);
                toastr.error("An error occurred while updating the item", {closeButton: true, tapToDismiss: false});
            } finally {
                $("#updatebutton").prop("disabled", false).html('<i class="ti ti-check me-1"></i>Submit');
            }
        });
    };

    const submit_price_update_form = async () => {
        $(document).on("click", "#pricebutton", async(e) => {
            e.preventDefault();
            try {
                $("#pricebutton").prop("disabled", true).html('<i class="ti ti-loader me-1"></i>Updating...');

                const resp = await $.ajax({
                    url: "/api/product/update_price",
                    type: "POST",
                    data: $("#update_price_form").serialize(),
                    headers: {
                        'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });

                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);

                if (success > 0) {
                    const table = $('.datatable1').DataTable();
                    table.ajax.reload(null, false);
                    $("#update_item_price_offcanvas").offcanvas("hide");
                    toastr.success("Item price updated successfully!", {closeButton: true, tapToDismiss: false});
                } else {
                    toastr.error(json.MESSAGE || "Failed to update item", {closeButton: true, tapToDismiss: false});
                }
            } catch (error) {
                console.error("Error updating product:", error);
                toastr.error("An error occurred while updating the item", {closeButton: true, tapToDismiss: false});
            } finally {
                $("#pricebutton").prop("disabled", false).html('<i class="ti ti-check me-1"></i>Submit');
            }
        });
    };

    const submit_opening_stock_update_form = async () => {
        $(document).on("click", "#update_opening_stock_btn", (e) => {
            e.preventDefault();

            const cost_amount = parseFloat($("#OS_COST_WITHOUT_TAX_SU").val());
            const opening_stock = parseInt($("#OS_NEW_QTY").val());
            const opening_value = opening_stock * cost_amount;
            const inward_stock = parseInt($("#OS_INWARD_STOCK").val());
            const inward_value = parseFloat($("#OS_INWARD_VALUE").val());
            const outward_stock = parseInt($("#OS_OUTWARD_STOCK").val());
            const outward_value = parseFloat($("#OS_OUTWARD_VALUE").val());
            const closing_stock = opening_stock + inward_stock - outward_stock;
            const closing_value = closing_stock * cost_amount;

            const update_data = {
                ID: $("#OS_ITEM_ID").val(),
                OPENING_STOCK: opening_stock,
                OPENING_VALUE: opening_value,
                INWARD_STOCK: inward_stock,
                INWARD_VALUE: inward_value,
                OUTWARD_STOCK: outward_stock,
                OUTWARD_VALUE: outward_value,
                CLOSING_STOCK: closing_stock,
                CLOSING_VALUE: closing_value
            };
            $.ajax({
                url: "/api/product/update_opening_stock",
                type: "POST",
                data: update_data,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = json.SUCCESS;
                    if (success > 0) {
                        $('#update_opening_stock')[0].reset();
                        $('#update_opening_stock_offcanvas').offcanvas('hide');
                        $('#update_opening_stock').removeClass('was-validated');
                        const table = $('.datatable1').DataTable();
                        table.ajax.reload(null, false);
                        toastr.success("Opening Stock updated successfully!", {closeButton: true, tapToDismiss: false});
                        $('#dualUnitContainer').addClass('d-none');
                        $('#standardQtyContainer').removeClass('d-none');
                        $('#unitInfoContainer').addClass('d-none');
                    }
                }
            });
        });
    };

    const load_godown_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_godown_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _godownList = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeWarehouse.clearOptions();
            selectizeWarehouse.addOption(_godownList.map(item => ({
                    value: item.ID,
                    text: item.GODOWN_NAME
                })));

            // Select first row by default if available
            if (_godownList.length > 0) {
                selectizeWarehouse.setValue(_godownList[0].ID);
            } else {
                selectizeWarehouse.clear();
            }

            selectizeWarehouseUp.clearOptions();
            selectizeWarehouseUp.addOption(_godownList.map(item => ({
                    value: item.ID,
                    text: item.GODOWN_NAME
                })));

            // Select first row by default if available
            if (_godownList.length > 0) {
                selectizeWarehouseUp.setValue(_godownList[0].ID);
            } else {
                selectizeWarehouseUp.clear();
            }
        } catch (error) {
            console.error("Error loading godown list:", error);
        }
    };

    const load_category_list = async () => {
        const resp = await $.ajax({
            url: "/api/product/load_category_list",
            type: "GET",
            contentType: 'application/json',
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            }
        });

        const json = JSON.parse(resp);
        _category_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
        selectizeCategory.clearOptions();
        selectizeCategory.addOption(_category_list.map(item => ({
                value: item.ID,
                text: item.NAME
            })));

        // Select the first category by default if available
        if (_category_list.length > 0) {
            selectizeCategory.setValue(_category_list[0].ID);
        } else {
            selectizeCategory.clear();
        }

        selectizeCategoryUp.clearOptions();
        selectizeCategoryUp.addOption(_category_list.map(item => ({
                value: item.ID,
                text: item.NAME
            })));

        // Select the first category by default if available
        if (_category_list.length > 0) {
            selectizeCategoryUp.setValue(_category_list[0].ID);
        } else {
            selectizeCategoryUp.clear();
        }
    };

    const load_sub_category_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_sub_category_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _sub_category_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            if (typeof selectizeSubCategory !== 'undefined' && selectizeSubCategory) {
                selectizeSubCategory.clearOptions();

                // Filter and add only CATEGORY type items in one go
                const categoryOptions = _sub_category_list
                        .filter(item => parseInt(item.P_ID) === parseInt($("#GROUP_ID").val()))
                        .map(item => ({value: item.ID, text: item.NAME}));

                selectizeSubCategory.addOption(categoryOptions);

                // Select the first category by default if available
                if (categoryOptions.length > 0) {
                    selectizeSubCategory.setValue(categoryOptions[0].value);
                } else {
                    selectizeSubCategory.clear();
                }
            }

            if (typeof selectizeSubCategoryUp !== 'undefined' && selectizeSubCategoryUp) {
                selectizeSubCategoryUp.clearOptions();

                // Filter and add only CATEGORY type items in one go
                const categoryOptionsUp = _sub_category_list
                        .filter(item => parseInt(item.P_ID) === parseInt($("#UP_GROUP_ID").val()))
                        .map(item => ({value: item.ID, text: item.NAME}));

                selectizeSubCategoryUp.addOption(categoryOptionsUp);

                // Select the first category by default if available
                if (categoryOptionsUp.length > 0) {
                    selectizeSubCategoryUp.setValue(categoryOptionsUp[0].value);
                } else {
                    selectizeSubCategoryUp.clear();
                }
            }
        } catch (error) {
            console.error("Error loading sub-category list:", error);
        }
    };

    const load_brand_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_brand_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _brand_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeBrand.clearOptions();
            selectizeBrand.addOption(_brand_list.map(item => ({
                    value: item.ID,
                    text: item.BRAND_NAME
                })));

            // Select the first category by default if available
            if (_brand_list.length > 0) {
                selectizeBrand.setValue(_brand_list[0].ID);
            } else {
                selectizeBrand.clear();
            }

            selectizeBrandUp.clearOptions();
            selectizeBrandUp.addOption(_brand_list.map(item => ({
                    value: item.ID,
                    text: item.BRAND_NAME
                })));

            // Select the first category by default if available
            if (_brand_list.length > 0) {
                selectizeBrandUp.setValue(_brand_list[0].ID);
            } else {
                selectizeBrandUp.clear();
            }
        } catch (error) {
            console.error("Error loading brand list:", error);
        }
    };

    const load_unit_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_unit_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _unit_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];

            selectizeUnit.clearOptions();
            selectizeUnit.addOption(_unit_list.map(item => ({
                    value: item.UNIT,
                    text: item.UNIT
                })));

            // Select the first category by default if available
            if (_unit_list.length > 0) {
                selectizeUnit.setValue(_unit_list[0].UNIT);
            } else {
                selectizeUnit.clear();
            }

            selectizeUnitUp.clearOptions();
            selectizeUnitUp.addOption(_unit_list.map(item => ({
                    value: item.UNIT,
                    text: item.UNIT
                })));

            // Select the first category by default if available
            if (_unit_list.length > 0) {
                selectizeUnitUp.setValue(_unit_list[0].UNIT);
            } else {
                selectizeUnitUp.clear();
            }

<?php if (settings::getSetting(settings::MULTI_UNIT)) { ?>
                selectizeSubUnit.clearOptions();
                selectizeSubUnit.addOption(_unit_list.map(item => ({
                        value: item.UNIT,
                        text: item.UNIT
                    })));

                if (_unit_list.length > 0) {
                    selectizeSubUnit.setValue(_unit_list[0].UNIT);
                } else {
                    selectizeSubUnit.clear();
                }

                selectizeSubUnitUp.clearOptions();
                selectizeSubUnitUp.addOption(_unit_list.map(item => ({
                        value: item.UNIT,
                        text: item.UNIT
                    })));

                if (_unit_list.length > 0) {
                    selectizeSubUnitUp.setValue(_unit_list[0].UNIT);
                } else {
                    selectizeSubUnitUp.clear();
                }
<?php } ?>
        } catch (error) {
            console.error("Error loading unit list:", error);
        }
    };

    const load_tax_class_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_tax_class_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _tax_class_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeTaxClass.clearOptions();
            selectizeTaxClass.addOption(_tax_class_list.map(item => ({
                    value: item.ID,
                    text: item.TAX_NAME
                })));

            // Select the first category by default if available
            if (_tax_class_list.length > 0) {
                selectizeTaxClass.setValue(_tax_class_list[0].ID);
            } else {
                selectizeTaxClass.clear();
            }

            selectizeTaxClassUp.clearOptions();
            selectizeTaxClassUp.addOption(_tax_class_list.map(item => ({
                    value: item.ID,
                    text: item.TAX_NAME
                })));

            // Select the first category by default if available
            if (_tax_class_list.length > 0) {
                selectizeTaxClassUp.setValue(_tax_class_list[0].ID);
            } else {
                selectizeTaxClassUp.clear();
            }
        } catch (error) {
            console.error("Error loading tax class list:", error);
        }
    };

    const load_mnf_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/mnf_company/get_item_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _mnf_company_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeManufacturing.clearOptions();
            selectizeManufacturing.addOption(_mnf_company_list.map(item => ({
                    value: item.ID,
                    text: item.NAME
                })));

            // Select the first category by default if available
            if (_mnf_company_list.length > 0) {
                selectizeManufacturing.setValue(_mnf_company_list[0].ID);
            } else {
                selectizeManufacturing.clear();
            }

            selectizeManufacturingUp.clearOptions();
            selectizeManufacturingUp.addOption(_mnf_company_list.map(item => ({
                    value: item.ID,
                    text: item.NAME
                })));

            // Select the first category by default if available
            if (_mnf_company_list.length > 0) {
                selectizeManufacturingUp.setValue(_mnf_company_list[0].ID);
            } else {
                selectizeManufacturingUp.clear();
            }
        } catch (error) {
            console.error("Error loading manufacturing list:", error);
        }
    };

    const load_color_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/inventory/load_color_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _color_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeColor.clearOptions();
            selectizeColor.addOption(_color_list.map(item => ({
                    value: item.TYPE_NAME,
                    text: item.TYPE_NAME
                })));

            // Select the first category by default if available
            if (_color_list.length > 0) {
                selectizeColor.setValue(_color_list[0].TYPE_NAME);
            } else {
                selectizeColor.clear();
            }

//            selectizeManufacturingUp.clearOptions();
//            selectizeManufacturingUp.addOption(_mnf_company_list.map(item => ({
//                    value: item.ID,
//                    text: item.NAME
//                })));
//
//            // Select the first category by default if available
//            if (_mnf_company_list.length > 0) {
//                selectizeManufacturingUp.setValue(_mnf_company_list[0].ID);
//            } else {
//                selectizeManufacturingUp.clear();
//            }
        } catch (error) {
            console.error("Error loading color list:", error);
        }
    };

    const load_size_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/inventory/load_size_list",
                type: "GET",
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });

            const json = JSON.parse(resp);
            _size_list = parseInt(json.SUCCESS) > 0 ? json.RS : [];
            selectizeSize.clearOptions();
            selectizeSize.addOption(_size_list.map(item => ({
                    value: item.TYPE_NAME,
                    text: item.TYPE_NAME
                })));

            // Select the first category by default if available
            if (_size_list.length > 0) {
                selectizeSize.setValue(_size_list[0].TYPE_NAME);
            } else {
                selectizeSize.clear();
            }

//            selectizeManufacturingUp.clearOptions();
//            selectizeManufacturingUp.addOption(_mnf_company_list.map(item => ({
//                    value: item.ID,
//                    text: item.NAME
//                })));
//
//            // Select the first category by default if available
//            if (_mnf_company_list.length > 0) {
//                selectizeManufacturingUp.setValue(_mnf_company_list[0].ID);
//            } else {
//                selectizeManufacturingUp.clear();
//            }
        } catch (error) {
            console.error("Error loading size list:", error);
        }
    };

    const change_tax_class = (value) => {
        let tax = _tax_class_list.find(item => parseInt(item.ID) === parseInt(value));
        if (tax) {
            $("#TAX_TYPE").val(tax.TAX_TYPE);
            $("#TAX_CAL_TYPE").val(tax.TAX_NATURE);
            $("#TAX_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#GST_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#VAT_PERCENTAGE").val(tax.VAT);
            $("#CESS_PERCENTAGE").val(tax.CESS);
            $("#IS_GST_RCM").val(tax.IS_REVERSE_CHARGE);
        }
    };

    const change_tax_class_update = (value) => {
        let tax = _tax_class_list.find(item => parseInt(item.ID) === parseInt(value));
        if (tax) {
            $("#UP_TAX_TYPE").val(tax.TAX_TYPE);
            $("#UP_TAX_CAL_TYPE").val(tax.TAX_NATURE);
            $("#UP_TAX_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#UP_GST_PERCENTAGE").val(tax.INTEGRATED_TAX);
            $("#UP_VAT_PERCENTAGE").val(tax.VAT);
            $("#UP_CESS_PERCENTAGE").val(tax.CESS);
            $("#UP_IS_GST_RCM").val(tax.IS_REVERSE_CHARGE);
        }
    };

    const change_catgeory = (value) => {
        let category = _category_list.find(item => parseInt(item.ID) === parseInt(value));
        if (category) {
            $("#GROUP_NAME").val(category.NAME);

            if (typeof selectizeSubCategory !== 'undefined' && selectizeSubCategory) {
                selectizeSubCategory.clearOptions();
                const categoryOptions = _sub_category_list
                        .filter(item => parseInt(item.P_ID) === parseInt($("#GROUP_ID").val()))
                        .map(item => ({value: item.ID, text: item.NAME}));

                selectizeSubCategory.addOption(categoryOptions);

                if (categoryOptions.length > 0) {
                    selectizeSubCategory.setValue(categoryOptions[0].value);
                } else {
                    selectizeSubCategory.clear();
                }
            }
        }
    };

    const change_catgeory_update = (value) => {
        let category = _category_list.find(item => parseInt(item.ID) === parseInt(value));
        if (category) {
            $("#UP_GROUP_NAME").val(category.NAME);

            if (typeof selectizeSubCategoryUp !== 'undefined' && selectizeSubCategoryUp) {
                selectizeSubCategoryUp.clearOptions();
                const categoryOptions = _sub_category_list
                        .filter(item => parseInt(item.P_ID) === parseInt($("#UP_GROUP_ID").val()))
                        .map(item => ({value: item.ID, text: item.NAME}));

                selectizeSubCategoryUp.addOption(categoryOptions);

                if (categoryOptions.length > 0) {
                    selectizeSubCategoryUp.setValue(categoryOptions[0].value);
                } else {
                    selectizeSubCategoryUp.clear();
                }
            }
        }
    };

    const change_subcatgeory = (value) => {
        let category = _sub_category_list.find(item => parseInt(item.ID) === parseInt(value));
        if (category) {
            $("#CATEGORY_NAME").val(category.NAME);
        }
    };

    const change_subcatgeory_update = (value) => {
        let category = _sub_category_list.find(item => parseInt(item.ID) === parseInt(value));
        if (category) {
            $("#UP_CATEGORY_NAME").val(category.NAME);
        }
    };

    const change_brand = (value) => {
        let brand = _brand_list.find(item => parseInt(item.ID) === parseInt(value));
        if (brand) {
            $("#BRAND_NAME").val(brand.BRAND_NAME);
        }
    };

    const change_brand_update = (value) => {
        let brand = _brand_list.find(item => parseInt(item.ID) === parseInt(value));
        if (brand) {
            $("#UP_BRAND_NAME").val(brand.BRAND_NAME);
        }
    };

    const change_mnf = (value) => {
        let mnf = _mnf_company_list.find(item => parseInt(item.ID) === parseInt(value));
        if (mnf) {
            $("#MNF_NAME").val(mnf.NAME);
        }
    };

    const change_mnf_update = (value) => {
        let mnf = _mnf_company_list.find(item => parseInt(item.ID) === parseInt(value));
        if (mnf) {
            $("#UP_MNF_NAME").val(mnf.NAME);
        }
    };

    function loadOpeningStockForm(itemData) {
        $('#update_opening_stock').removeClass('was-validated')[0].reset();

        $('#OS_ITEM_NAME').val(itemData.ITEM_NAME);
        $('#OS_ITEM_ID').val(itemData.ID);
        $('#OS_COST_WITHOUT_TAX_SU').val(itemData.COST_WITHOUT_TAX_SU);

        $('#OS_OPENING_STOCK').val(formatStock(itemData.OPENING_STOCK, itemData))
                .data('raw-value', itemData.OPENING_STOCK);
        $('#OS_CURRENT_STOCK').val(formatStock(itemData.CLOSING_STOCK, itemData));

        $('#OS_INWARD_STOCK').val(itemData.INWARD_STOCK || 0);
        $('#OS_INWARD_VALUE').val(itemData.INWARD_VALUE || 0);
        $('#OS_OUTWARD_STOCK').val(itemData.OUTWARD_STOCK || 0);
        $('#OS_OUTWARD_VALUE').val(itemData.OUTWARD_VALUE || 0);

        const unitConversion = itemData.UNIT_CONVERSION || 1;
        $('#OS_UNIT_CONVERSION').val(unitConversion);

        if (unitConversion > 1) {
            $('#unitInfoContainer').removeClass('d-none');
            $('#OS_MAIN_UNIT').val(itemData.UNIT);
            $('#OS_ALT_UNIT').val(itemData.ALT_UNIT);

            $('#standardQtyContainer').addClass('d-none');
            $('#dualUnitContainer').removeClass('d-none');

            $('#mainUnitLabel').text(itemData.UNIT);
            $('#altUnitLabel').text(itemData.ALT_UNIT);
            $('#maxAltUnitLabel').text(itemData.ALT_UNIT);

            const openingTotal = itemData.OPENING_STOCK || 0;
            const mainQty = Math.floor(openingTotal / unitConversion);
            const altQty = openingTotal % unitConversion;

            $('#OS_MAIN_QTY').val(mainQty);
            $('#OS_ALT_QTY').val(altQty);
            $('#OS_NEW_QTY').val(openingTotal);

            $('#OS_ALT_QTY').attr('max', unitConversion - 1);

            $('#OS_MAIN_QTY, #OS_ALT_QTY').off('input').on('input', function () {
                const main = parseInt($('#OS_MAIN_QTY').val()) || 0;
                const alt = parseInt($('#OS_ALT_QTY').val()) || 0;
                const totalQty = (main * unitConversion) + alt;
                const inward = parseInt($("#OS_INWARD_STOCK").val()) || 0;
                const outward = parseInt($("#OS_OUTWARD_STOCK").val()) || 0;
                const new_current_stock = totalQty + inward - outward;
                $('#OS_NEW_QTY').val(totalQty);
                $('#OS_CURRENT_STOCK').val(formatStock(new_current_stock, itemData));
            });
        } else {
            $('#standardQtyContainer').removeClass('d-none');
            $('#dualUnitContainer').addClass('d-none');
            $('#unitInfoContainer').addClass('d-none');
            $('#basicUnit').text(itemData.UNIT || itemData.ALT_UNIT);

            $('#OS_STD_QTY').val(itemData.OPENING_STOCK || 0);
            $('#OS_NEW_QTY').val(itemData.OPENING_STOCK || 0);

            $('#OS_STD_QTY').off('input').on('input', function () {
                const qty = parseInt($(this).val()) || 0;
                const inward = parseInt($("#OS_INWARD_STOCK").val()) || 0;
                const outward = parseInt($("#OS_OUTWARD_STOCK").val()) || 0;
                const new_current_stock = qty + inward - outward;
                $('#OS_NEW_QTY').val(qty);
                $('#OS_CURRENT_STOCK').val(formatStock(new_current_stock, itemData));
            });
        }
    }

    const deactivate_item = (inv_id, p_id) => {
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, deactivate it!",
            customClass: {
                confirmButton: "btn btn-primary",
                cancelButton: "btn btn-danger ml-1"
            },
            buttonsStyling: false
        }).then(function (result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/api/product/deactivate_item/" + inv_id + "/" + p_id,
                    type: 'GET',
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
                            Swal.fire({
                                icon: "success",
                                title: "Deleted!",
                                text: "The item has been deactivated.",
                                customClass: {
                                    confirmButton: "btn btn-success"
                                }
                            });
                            const table = $('.datatable1').DataTable();
                            table.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: "There was an issue deactivating the item.",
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
                            text: "There was an issue deactivating the item.",
                            customClass: {
                                confirmButton: "btn btn-success"
                            }
                        });
                    }
                });
            } else if (result.dismiss === Swal.DismissReason.cancel) {
                Swal.fire({
                    title: "Cancelled",
                    text: "The item is safe :)",
                    icon: "error",
                    customClass: {
                        confirmButton: "btn btn-success"
                    }
                });
            }
        });
    };

    const create_batch_btn_click = (id) => {
        $.ajax({
            url: "/api/product/get_product_by_id/" + id,
            type: "GET",
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                try {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        let data = json.RS;
<?php if (settings::getSetting(settings::GODOWN)) { ?>
                            selectizeWarehouseUp.setValue(data.GODOWN_ID);
<?php } ?>


                        // Set tax class dropdown
                        selectizeTaxClassUp.setValue(data.TAX_CLASS);

                        // Set batch information
                        $("#UP_BATCH_NO").val("");
                        $("#UP_EXP_DATE").val("");

                        // Set pricing information
                        $("#UP_MRP_SU").val(parseFloat(data.MRP_SU).toFixed(2));
                        $("#UP_MIN_MARGIN_P").val(parseFloat(data.MIN_MARGIN_P).toFixed(2));
                        $("#UP_COST_WITH_TAX").val(parseFloat(data.COST_WITH_TAX).toFixed(2));
                        $("#UP_COST_WITH_TAX_SU").val(parseFloat(data.COST_WITH_TAX_SU).toFixed(2));
                        $("#UP_PRICE_WITH_TAX").val(parseFloat(data.PRICE_WITH_TAX).toFixed(2));
                        $("#UP_PRICE_WITH_TAX_SU").val(parseFloat(data.PRICE_WITH_TAX_SU).toFixed(2));

                        // Set hidden tax fields
                        $("#UP_TAX_TYPE").val(data.TAX_TYPE);
                        $("#UP_TAX_CAL_TYPE").val(data.TAX_CAL_TYPE);
                        $("#UP_TAX_PERCENTAGE").val(data.TAX_PERCENTAGE);
                        $("#UP_GST_PERCENTAGE").val(data.GST_PERCENTAGE);
                        $("#UP_VAT_PERCENTAGE").val(data.VAT_PERCENTAGE);
                        $("#UP_CESS_PERCENTAGE").val(data.CESS_PERCENTAGE);
                        $("#UP_IS_GST_RCM").val(data.IS_GST_RCM);

                        // Set unit conversion and IDs
                        $("#PRICE_UNIT").val(data.UNIT_CONVERSION);
                        $("#PR_ID").val(0);
                        $("#PR_INV_ID").val(data.INV_ID);

                        // Show the update form
                        $("#update_item_price_offcanvas").offcanvas("show");
                    } else {
                        toastr.error("Failed to load product data", {closeButton: true, tapToDismiss: false});
                    }
                } catch (error) {
                    console.error("Error processing product data:", error);
                    toastr.error("Error loading product details", {closeButton: true, tapToDismiss: false});
                }
            },
            error: (xhr, status, error) => {
                console.error("AJAX Error:", status, error);
                toastr.error("Failed to fetch product data", {closeButton: true, tapToDismiss: false});
            }
        });
    };
</script>