<?php
$report_config = json_decode($data["report_config"]["DATA_SETS"], TRUE);

function checked($point, $report_config) {
    echo ReportConfig::isRreportConfig($point, $report_config) ? ' checked ' . ' value="1" ' : ' value="0" ';
}

$master = $data["MASTER"];
$vch = $data["VCH_SETUP"];
$default_date = $master === NULL ? date('d-m-Y') : date('d-m-Y', $master["LONGDATE"]);
$default_voucher_no = $master === NULL ? "2024-25/1" : $master["VCH_NO"];
$ledgerId = $master === NULL ? $vch["PARTY_LEDGER_ID"] : $master["LEDGER_ID"];
$itemNote = settings::getSetting(settings::ITEM_NOTE);

require view_path . "/global/head.php";
?>
<style>
    /* Selectize Table Dropdown Styles */
    .selectize-dropdown {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        max-height: 450px;
        overflow: hidden;
    }

    .selectize-table-container {
        max-height: 420px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .selectize-dropdown table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
    }

    .selectize-dropdown thead {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        position: sticky;
        top: 0;
        z-index: 10;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .selectize-dropdown thead th {
        padding: 14px 12px;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        border-bottom: 2px solid rgba(255,255,255,0.3);
    }

    .selectize-dropdown tbody tr {
        padding: 5px;
        border-bottom: 1px solid #f0f0f0;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .selectize-dropdown tbody tr:hover {
        background: linear-gradient(90deg, #f8f9ff 0%, #fff 100%);
        transform: translateX(2px);
    }

    .selectize-dropdown tbody tr.active {
        background: linear-gradient(90deg, #e8f0ff 0%, #f0f7ff 100%);
        border-left: 3px solid #667eea;
    }

    .selectize-dropdown tbody td {
        padding: 12px 10px;
        vertical-align: middle;
        line-height: 1.5;
    }

    /* Column Widths */
    .col-item-name { 
        width: 35%; 
        min-width: 180px;
        padding-left: 15px !important;
    }

    .col-code { 
        width: 12%; 
        min-width: 80px;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .col-price { 
        width: 12%; 
        min-width: 80px;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .col-stock { 
        width: 10%; 
        min-width: 70px;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .col-unit { 
        width: 5%; 
        min-width: 70px;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .col-hsn { 
        width: 13%; 
        min-width: 90px;
        padding-left: 12px !important;
        padding-right: 12px !important;
    }

    .col-action { 
        width: 8%; 
        min-width: 60px;
        padding-right: 15px !important;
    }

    /* Stock Status Colors */
    .stock-low {
        color: #dc3545;
        font-weight: 600;
    }

    .stock-medium {
        color: #ffc107;
        font-weight: 600;
    }

    .stock-high {
        color: #28a745;
        font-weight: 600;
    }

    /* Price Styling */
    .price-high {
        color: #667eea;
        font-weight: 600;
    }

    .price-normal {
        color: #333;
    }

    /* Badge Styles */
    .selectize-dropdown .badge {
        font-size: 11px;
        padding: 5px 10px;
        border-radius: 4px;
        display: inline-block;
    }

    /* Item Name Styling */
    .selectize-dropdown .fw-semibold {
        color: #2c3e50;
        font-weight: 600;
        display: block;
        margin-bottom: 4px;
        line-height: 1.4;
    }

    .selectize-dropdown .text-muted {
        color: #6c757d;
        font-size: 11px;
        display: block;
        line-height: 1.3;
        margin-top: 2px;
    }

    /* Action Icon */
    .selectize-dropdown .col-action i {
        font-size: 20px;
        transition: transform 0.2s ease;
        display: inline-block;
    }

    .selectize-dropdown tbody tr:hover .col-action i {
        transform: scale(1.2);
    }

    /* Scrollbar Styling */
    .selectize-table-container::-webkit-scrollbar {
        width: 8px;
    }

    .selectize-table-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .selectize-table-container::-webkit-scrollbar-thumb {
        background: #667eea;
        border-radius: 10px;
    }

    .selectize-table-container::-webkit-scrollbar-thumb:hover {
        background: #764ba2;
    }

    /* No Results Message */
    .selectize-dropdown-content:empty::after {
        content: 'No items found';
        display: block;
        padding: 20px;
        text-align: center;
        color: #999;
        font-style: italic;
    }

    /* Loading State */
    .selectize-dropdown.loading::before {
        content: 'Loading...';
        display: block;
        padding: 20px;
        text-align: center;
        color: #667eea;
        font-weight: 600;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .selectize-dropdown {
            max-height: 350px;
        }

        .selectize-table-container {
            max-height: 320px;
        }

        .selectize-dropdown table {
            font-size: 11px;
        }

        .selectize-dropdown thead th {
            padding: 10px 8px;
        }

        .selectize-dropdown tbody td {
            padding: 10px 6px;
        }
    }
</style>


<div class="page-wrapper pos-pg-wrapper">
    <div class="content pos-design p-0">

        <div class="page-header" style="background: #2D0160; padding-left: 24px; padding-right: 24px; padding-bottom: 11px; padding-top: 11px; margin-bottom: 0px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 style="color: #ffffff;">Purchase</h4>
                    <h6 style="color: #ffffff;">Create Purchase Invoice</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li>
                    <a href="/purchase/screen_config" data-bs-toggle="tooltip" data-bs-placement="top" title="Change Entry Window"><i class="ti ti-settings"></i></a>
                </li>
                <li>
                    <a href="/purchase/purchase_print" data-bs-toggle="tooltip" data-bs-placement="top" title="Change Print Format"><i class="ti ti-settings-2"></i></a>
                </li>
                <li>
                    <a href="/setting/invoice" data-bs-toggle="tooltip" data-bs-placement="top" title="Print Settings"><i class="ti ti-printer"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>

            </ul>

        </div>
        <div class="row pos-wrapper">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-10">
                                <div class="row">
                                    <div class="col-lg-6 col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Supplier Name</label>
                                            <div class="row">
                                                <div class="col-lg-11 col-sm-10 col-10">
                                                    <select id="ledger_name">
                                                        <option value="">Select Ledger Name</option>
                                                    </select>
                                                </div>
                                                <div class="col-lg-1 col-sm-2 col-2 ps-0">
                                                    <div class="add-icon">
                                                        <a href="javascript:void(0);" class="bg-dark text-white p-2 rounded" id="add_ledger_btn"><i data-feather="plus-circle" class="plus"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Invoice Date</label>
                                            <div class="input-groupicon calender-input">
                                                <i data-feather="calendar" class="info-img"></i>
                                                <input type="text" class="datetimepicker form-control" id="LONGDATE" placeholder="Choose" value="<?= $default_date ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-6 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Voucher No</label>
                                            <input type="text" class="form-control" id="voucherNo" readonly value="<?= $default_voucher_no ?>"/>
                                        </div>
                                    </div>
                                    <div class="col-lg-9 col-sm-9 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Item Name Search</label>
                                            <select id="item_name_search">
                                                <option value="">Item Name Search</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-sm-3 col-12">
                                        <div class="mb-3">
                                            <label class="form-label">Barcode</label>
                                            <input type="text" class="form-control" id="item_barcode"/>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="col-lg-2 col-sm-12 col-12">
                                <div class="dash-count" style="width: 100%; height: 90%;">
                                    <div class="dash-counts" style="text-align: end; width: 100%;">
                                        <h4 id="totalAmountX">0</h4>
                                        <h5>Grand Total</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row overflow-auto" style="max-height: 400px">
                            <div class="table-responsive mb-3">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product Name</th>
                                            <th>HSN</th>
                                            <th>Batch</th>
                                            <th class="text-end">QTY</th>
                                            <th class="text-end">Price<br>Price(Exl)</th>
                                            <th class="text-end">Discount</th>
                                            <th class="text-end">Total Price<br>Total Price(Exl)</th>
                                            <th class="text-end">Taxable Amount</th>
                                            <th class="text-end">Tax</th>
                                            <th class="text-end">Subtotal</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoicetable">
                                    </tbody>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th id="totalItemLabel" colspan="3">Total</th>
                                            <th id="totalQnty" class="text-end">QTY</th>
                                            <th class="text-end">Price</th>
                                            <th class="text-end" id="TOTAL_TREAD_DISC_SUM">Discount</th>
                                            <th class="text-end" id="BILLED_AMOUNT_SUM">Total Price</th>
                                            <th class="text-end" id="ITEM_TOTAL_EXCL_TAX_SUM">Taxable Amount</th>
                                            <th class="text-end" id="TOTAL_TAX_SUM">Tax</th>
                                            <th class="text-end" id="TOTAL_AMOUNT_SUM">Subtotal</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                        <div class="row">
                            <?php if (!Session::isMobile()) { ?>
                                <div class="col-lg-4">
                                    <div class="total-order w-100 max-widthauto m-auto mb-4">
                                        <ul>
                                            <li>
                                                <h4>Total Qnty</h4>
                                                <h5 id="totalQnty1vxcvxc">0.00</h5>
                                            </li>
                                            <li>
                                                <h4>Item Count	</h4>
                                                <h5 id="totalItecvcxm"> 0.00</h5>
                                            </li>
                                            <li>
                                                <h4>Profit</h4>
                                                <h5 id="PROFIT_AMOUNT_SUM"> 0.00</h5>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="total-order w-100 max-widthauto m-auto mb-4">
                                        <ul>
                                            <li>
                                                <h4>Item Count</h4>
                                                <h5 id="totalItem"> 0.00</h5>
                                            </li>	

                                        </ul>
                                    </div>
                                </div>
                            <?php } ?>
                            <div class="col-lg-4">
                                <div class="total-order w-100 max-widthauto m-auto mb-4">
                                    <ul>
                                        <li>
                                            <h4>Sub Total</h4>
                                            <h5 style="padding: 0px;">
                                                <div class="form-group" style="margin: 0px;">
                                                    <input type="text" class="form-control" id="ITEM_TOTAL_EXCL_TAX_SUM1" style="text-align : end" value="0.00" readonly>
                                                </div>
                                            </h5>
                                        </li>
                                        <form id="discountp_form">
                                            <li>                
                                                <h4>Discount (%)</h4>
                                                <h5 style="padding: 0px;">

                                                    <div class="form-group" style="margin: 0px;">
                                                        <input id="CASH_DISC_PERCENTAGE_ID" name="ID" value="" type="hidden">
                                                        <input id="CASH_DISC_PERCENTAGE" name="CASH_DISC_PERCENTAGE" class="form-control" style="text-align : end" value="0.00" type="text">
                                                    </div>

                                                </h5>
                                            </li>
                                            <li>                
                                                <h4>Discount Amount</h4>
                                                <h5 style="padding: 0px;">
                                                    <div class="form-group" style="margin: 0px;">
                                                        <input id="CASH_DISC_AMOUNT" name="CASH_DISC_AMOUNT" class="form-control" style="text-align : end" value="0.00" type="text">
                                                    </div>
                                                </h5>
                                            </li>
                                        </form>
                                        <li>
                                            <h4>Taxable Value</h4>
                                            <h5 style="padding: 0px;">
                                                <div class="form-group" style="margin: 0px;">
                                                    <input type="text" class="form-control" id="TOTAL_TAXABLE" style="text-align : end" value="0.00" readonly>
                                                </div>
                                            </h5>
                                            </h5>
                                        </li>
                                        <li>
                                            <h4>Tax</h4>
                                            <h5 style="padding: 0px;">
                                                <div class="form-group" style="margin: 0px;">
                                                    <input type="text" class="form-control" id="TOTAL_TAX_SUM1" style="text-align : end" value="0.00" readonly>
                                                </div>
                                            </h5>
                                        </li>
                                        <form id="extra_charged_form">
                                            <li>                
                                                <h4  style="padding: 0px;">
                                                    <div class="form-group" style="margin: 0px;">
                                                        <input id="EXTRA_CHARGE_HEAD" class="form-control" name="EXTRA_CHARGE_HEAD" value="Extra Charged" type="text">
                                                    </div>
                                                </h4>
                                                <h5 style="padding: 0px;">
                                                    <div class="form-group" style="margin: 0px;">
                                                        <input id="EXTRA_CHARGE_ID" name="ID" value="" type="hidden">
                                                        <input id="EXTRA_CHARGE" name="EXTRA_CHARGE" class="form-control" style="text-align : end" value="0.00" type="text">
                                                    </div>
                                                </h5>
                                            </li>
                                        </form>
                                        <li>                
                                            <h4>Adjustment</h4>
                                            <h5 style="padding: 0px;">
                                                <form id="adjustment_form">
                                                    <div class="form-group" style="margin: 0px;">
                                                        <input id="ADJUSTMENT_ID" name="ID" value="" type="hidden">
                                                        <input id="ADJUSTMENT_AMOUNT" name="ADJUSTMENT" class="form-control" style="text-align : end" value="0.00" type="text">
                                                    </div>
                                                </form>
                                            </h5>
                                        </li>
                                        <li>                
                                            <h4>Round Off</h4>
                                            <h5 style="padding: 0px;">
                                                <div class="form-group" style="margin: 0px;">
                                                    <input id="ROUND_OFF" class="form-control" style="text-align : end" value="0.00" type="text" readonly>
                                                </div>
                                            </h5>
                                        </li>
                                        <li>
                                            <h4>Grand Total</h4>
                                            <h5 style="padding: 0px;">
                                                <div class="form-group" style="margin: 0px;">
                                                    <input type="text" class="form-control" id="GrandTotalAmount" style="text-align : end" value="0.00" readonly>
                                                </div>
                                            </h5>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center justify-content-end flex-wrap gap-2">
                <a href="javascript:void(0);" class="btn btn-danger btn-lg d-inline-flex align-items-center justify-content-center" id="shipping_details" title="Print Invoice">
                    <i class="ti ti-payment me-2 fs-4"></i> Shipping
                </a>
                <a href="javascript:void(0);" class="btn btn-danger btn-lg d-inline-flex align-items-center justify-content-center" id="Extra_Details_btn" title="Print Invoice">
                    <i class="ti ti-payment me-2 fs-4"></i> Extra Details
                </a>
                <a href="javascript:void(0);" class="btn btn-danger btn-lg d-inline-flex align-items-center justify-content-center" id="print_invoice" title="Print Invoice">
                    <i class="ti ti-printer me-2 fs-4"></i> Print
                </a>
                <button class="btn btn-danger d-inline-flex align-items-center justify-content-center" id="GRAND_TOTAL_BTN" style="text-align: right; font-size: 25px;">0.00</button>
            </div>
        </div>
    </div>
</div>

<form id="new_ledger_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_ledger_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add New Supplier</h3>
                <!--<p class="text-light">Add new invoice item or modify existing ones easily.</p>-->
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Supplier Name<samp class="text-danger">*</samp> :</label>
                    <input type="text" class="form-control" name="LEDGER_NAME" id="N_LEDGER_NAME"/>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Phone No :</label>
                    <input type="text" class="form-control" name="PHONE_NO" id="N_PHONE_NO"/>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Email :</label>
                    <input type="text" class="form-control" name="EMAIL" id="N_EMAIL"/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">Address :</label>
                    <input type="text" class="form-control" name="ADDRESS" id="N_ADDRESS"/>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">State :</label>
                    <input type="text" class="form-control" name="STATE" id="N_STATE"/>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Zip :</label>
                    <input type="text" class="form-control" name="ZIP" id="N_ZIP"/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">GSTN :</label>
                    <input type="text" class="form-control" name="GSTN" id="N_GSTN"/>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label">PAN/TIN :</label>
                    <input type="text" class="form-control" name="PAN_IT_NO" id="N_PAN_IT_NO"/>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="N_ID" value="0"/>
        <input type="hidden" name="HAS_ADDRESS" id="N_HAS_ADDRESS" value="YES"/>
        <input type="hidden" name="PARENT_GROUP_ID" id="N_PARENT_GROUP_ID" value="4"/>
        <input type="hidden" name="CHILD_GROUP_ID" id="N_CHILD_GROUP_ID" value="25"/>
        <input type="hidden" name="NATURE" id="N_NATURE" value="LIABILITY"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-100" 
                        aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </button>
                <button type="submit" id="submitledgerbutton" class="btn btn-primary w-100" 
                        aria-label="Submit Selection">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</form>

<form id="item_add_form" autocomplete="off">

    <!-- OFFCANVAS -->
    <div class="sidebar-themesettings offcanvas offcanvas-end"
         id="create_update_invoice_item_offcanvas">

        <!-- HEADER -->
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add Item To Invoice</h3>
                <p class="text-light mb-0">Add or update invoice item details</p>
            </div>
            <a href="javascript:void(0);"
               class="custom-btn-close text-white"
               data-bs-dismiss="offcanvas">
                <i class="ti ti-x"></i>
            </a>
        </div>

        <!-- BODY -->
        <div class="offcanvas-body">

            <div class="row">

                <!-- ITEM -->
                <div class="col-12 mb-3">
                    <label class="form-label">Item Name</label>
                    <input type="text" class="form-control"
                           name="ITEM_NAME" id="ITEM_NAME" readonly>
                </div>

                <!-- QTY -->
                <div class="col-4 mb-3">
                    <label class="form-label">Quantity</label>
                    <input type="number" class="form-control"
                           name="QNTY" id="QNTY" min="0" step="1">
                </div>

                <div class="col-4 mb-3">
                    <label class="form-label">Free Qty</label>
                    <input type="number" class="form-control"
                           name="QNTY_UNBILLED" id="QNTY_UNBILLED" min="0" step="1">
                </div>

                <div class="col-4 mb-3">
                    <label class="form-label">Unit</label>
                    <select class="form-control"
                            name="UNIT" id="UNIT"></select>
                </div>

                <!-- BATCH -->
                <div class="col-6 mb-3">
                    <label class="form-label">Batch No</label>
                    <input type="text" class="form-control"
                           name="BATCH_NO" id="BATCH_NO">
                </div>

                <div class="col-6 mb-3">
                    <label class="form-label">Expiry (MM-YYYY)</label>
                    <input type="text" class="form-control"
                           name="EXP_DATE" id="EXP_DATE" placeholder="MM-YYYY">
                </div>

                <!-- PRICE -->
                <div class="col-6 mb-3">
                    <label class="form-label">Price</label>
                    <input type="number" class="form-control text-end"
                           name="PRICE" id="PRICE" step="0.01">
                </div>

                <!-- DISCOUNT -->
                <div class="col-6 mb-3">
                    <label class="form-label">Discount (%)</label>
                    <input type="number" class="form-control text-end"
                           name="TREAD_DISC_PERCENTAGE"
                           id="TREAD_DISC_PERCENTAGE" step="0.01">
                </div>

                <div class="col-6 mb-3">
                    <label class="form-label">Discount Amount</label>
                    <input type="number" class="form-control text-end"
                           name="TREAD_DISC_AMOUNT"
                           id="TREAD_DISC_AMOUNT" step="0.01">
                </div>

                <div class="col-6 mb-3">
                    <label class="form-label">Total Amount</label>
                    <input type="text" class="form-control text-end"
                           id="TF_GRAND_TOTAL" readonly>
                </div>

            </div>

            <!-- SUMMARY -->
            <div class="order-total mt-2 p-3 rounded bg-light">
                <table class="table table-borderless mb-0">
                    <tr>
                        <td>Sub Total</td>
                        <td class="text-end" id="SUB_TOTAL">0.00</td>
                    </tr>
                    <tr>
                        <td class="text-danger">Trade Discount</td>
                        <td class="text-danger text-end" id="ITEM_DISCOUNT">0.00</td>
                    </tr>
                    <tr>
                        <td>Taxable Amount</td>
                        <td class="text-end" id="TAXABLE_AMOUNT">0.00</td>
                    </tr>
                    <tr id="tax_ui" style="display:none;">
                        <td id="tax_label">GST</td>
                        <td class="text-end" id="TAX_AMOUNT">0.00</td>
                    </tr>
                    <tr id="cess_ui" style="display:none;">
                        <td id="cess_label">Cess</td>
                        <td class="text-end" id="CESS_AMOUNT_UI">0.00</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Total</td>
                        <td class="fw-bold text-end" id="GRAND_TOTAL">0.00</td>
                    </tr>
                </table>
            </div>

        </div>

        <!-- HIDDEN SYSTEM FIELDS -->
        <input type="hidden" name="ID" id="ID" value="0">
        <input type="hidden" name="ITEM_ID" id="ITEM_ID">
        <input type="hidden" name="HSN_CODE" id="HSN_CODE">

        <input type="hidden" name="UNIT_BASE" id="UNIT_BASE">
        <input type="hidden" name="UNIT_ALT" id="UNIT_ALT">
        <input type="hidden" name="UNIT_CONVERSION" id="UNIT_CONVERSION">

        <input type="hidden" name="QNTY_BASE" id="QNTY_BASE">

        <input type="hidden" name="PRICE_EXCL_TAX" id="PRICE_EXCL_TAX">
        <input type="hidden" name="PRICE_INCL_TAX" id="PRICE_INCL_TAX">

        <input type="hidden" name="GST_PERCENTAGE" id="GST_PERCENTAGE">
        <input type="hidden" name="GST_AMOUNT" id="GST_AMOUNT">
        <input type="hidden" name="CESS_PERCENTAGE" id="CESS_PERCENTAGE">
        <input type="hidden" name="CESS_AMOUNT" id="CESS_AMOUNT">

        <input type="hidden" name="TOTAL_EXCL_TAX" id="TOTAL_EXCL_TAX">
        <input type="hidden" name="TOTAL_INCL_TAX" id="TOTAL_INCL_TAX">

        <!-- FOOTER -->
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="reset"
                        id="resetbutton"
                        class="btn btn-light w-100">
                    <i class="ti ti-restore me-1"></i>Reset
                </button>
                <button type="submit"
                        id="submitbutton"
                        class="btn btn-primary w-100">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>

    </div>
</form>


<!-- Payment Cash -->
<div class="modal fade modal-default" id="payment-cash">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Finalize Sale</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="recept">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Customer Phone No <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="hidden" id="CLIENT_ID" name="CLIENT_ID" class="form-control" value="0">
                                    <input type="text" id="CLIENT_PHONE" class="form-control" value="">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="CLIENT_NAME" class="form-control" value="">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="select select-payment">
                                    <option value="credit">Credit Card</option>
                                    <option value="cash">Cash</option>
                                    <option value="cashqr" selected>Cash And QR</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="points">Points</option>
                                </select>
                            </div>
                            <div class="quick-cash payment-content bg-light  mb-3">
                                <div class="d-flex align-items-center flex-wra gap-4">
                                    <h5 class="text-nowrap">Quick Cash</h5>
                                    <div class="d-flex align-items-center flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash1" checked>
                                            <label class="btn btn-white" for="cash1">10</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash2">
                                            <label class="btn btn-white" for="cash2">20</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash3">
                                            <label class="btn btn-white" for="cash3">50</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash4">
                                            <label class="btn btn-white" for="cash4">100</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash5">
                                            <label class="btn btn-white" for="cash5">500</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash6">
                                            <label class="btn btn-white" for="cash6">1000</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="point-wrap payment-content mb-3">
                                <div class=" bg-success-transparent d-flex align-items-center justify-content-between flex-wrap p-2 gap-2 br-5">
                                    <h6 class="fs-14 fw-bold text-success">You have 2000 Points to Use</h6>
                                    <a href="javascript:void(0);" class="btn btn-dark btn-md">Use for this Purchase</a>
                                </div>
                            </div>
                        </div>


                        <div class="col-md-3">
                            <div class="Received-Cash mb-3">
                                <label class="form-label">Received Cash <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" id="RECEIPT_TO_CASH" name="RECEIPT_TO_CASH" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 Received-Bank">
                            <div class=" mb-3">
                                <label class="form-label">Received Bank <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" id="RECEIPT_TO_BANK" name="RECEIPT_TO_BANK" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Paying Total <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="0">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="change-item mb-3">
                                <label class="form-label">Change</label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" id="CHANGE_COIN" name="CHANGE_COIN" class="form-control" value="0.00">
                                </div>
                            </div>
                            <div class="point-item mb-3">
                                <label class="form-label">Balance Point</label>
                                <input type="text" class="form-control" value="0">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Receiver</label>
                                <input type="text" class="form-control">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Staff Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
                            </div>
                        </div>
                    </div>							
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="rSubmit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Payment Cash  -->


<!-- Payment Cash -->
<div class="modal fade modal-default" id="Shipign_Details">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Shiping Details</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="shipping">
                <div class="modal-body pb-1">
                    <div class="row">

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Buyer Name<span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="BUYER_NAME" name="BUYER_NAME" class="form-control" value="">
                                </div>
                            </div>
                        </div>


                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Customer Phone No <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="BUYER_PHONE_NO" name="BUYER_PHONE_NO" class="form-control" value="">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">GSTN</label>
                                <input type="text" id="BUYER_GSTN" name="BUYER_GSTN" class="form-control">
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Delivery Address</label>
                                <textarea class="form-control" id="DELIVERY_ADDRESS" name="DELIVERY_ADDRESS" rows="3" placeholder="Type your message"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Delivery Mode</label>
                                <input type="text" id="DELIVERY_MODE" name="DELIVERY_MODE" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Delivery Note</label>
                                <input type="text" id="DELIVERY_NOTE" name="DELIVERY_NOTE" class="form-control">
                            </div>
                        </div>

                    </div>							
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="shipping_Submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Payment Cash  -->

<!-- Extra -->
<div class="modal fade modal-default" id="Extra_Details">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Extra Details</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="extra_details_form">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Order No<span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="ORDER_NO" name="ORDER_NO" class="form-control" value="">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Order Date<span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="ORDER_DATE" name="ORDER_DATE" class="form-control" value="">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Order Reference No <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <input type="text" id="ORDER_REFF" name="ORDER_REFF" class="form-control" value="">
                                </div>
                            </div>
                        </div>
                    </div>							
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="extra_Submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Extra  -->
<?php require view_path . "/global/footer.php"; ?>

<script>
// ───────────────── GLOBAL STATE ─────────────────
    
    let master = <?= json_encode($master) ?>;
    let voucher = <?= json_encode($vch) ?>;
    let ledger_id = 1;
    let timeout = null;
    let selectizeLedgerName = null;
    let selectizeItemNameSearch = null;
    let search_item_master_list = [];
    let ledger_master_list = [];
    let inclusive = false; // true = price includes tax
    let selectedItem = null;
    
    $(document).ready(async () => {
        
        initLedgerSelect();
        initItemSearchSelect();
        bindItemSearch();
        //bindUIHelpers();
        await load_ledger_master_list();
        
        $('#create_update_invoice_item_offcanvas').on('shown.bs.offcanvas', () => $('#QNTY').focus());
        setupFormKeyEvents("#item_add_form", "#submitbutton");
        
        $("#UNIT").on("change", function () {
            
            if (!selectedItem)
                return;
            
            const selectedUnit = $(this).val();
            const baseUnit = selectedItem.UNIT;
            
            let priceIncl = 0;
            let priceExcl = 0;
            
            if (selectedUnit === baseUnit) {
                // MAIN UNIT
                priceIncl = Number(selectedItem.COST_WITH_TAX);
                priceExcl = Number(selectedItem.COST_WITHOUT_TAX);
            } else {
                // ALT / SUB UNIT
                priceIncl = Number(selectedItem.COST_WITH_TAX_SU);
                priceExcl = Number(selectedItem.COST_WITHOUT_TAX_SU);
            }
            
            // 🔹 Update price fields
            $("#PRICE").val(priceIncl.toFixed(2));
            $("#PRICE_INCL_TAX").val(priceIncl);
            $("#PRICE_EXCL_TAX").val(priceExcl);
            
            // 🔹 Recalculate AFTER price update
            calculateItemTotals();
        });
        
        
        $(document).on("keyup change", `
            #QNTY,
            #QNTY_UNBILLED,
            #PRICE,
            #TREAD_DISC_PERCENTAGE,
            #TREAD_DISC_AMOUNT
        `, function () {
            calculateItemTotals();
        });
        
        
        $("#PRICE").on("keyup change", function () {
            const priceIncl = Number($(this).val() || 0);
            const gstPerc = Number($("#GST_PERCENTAGE").val() || 0);
            
            const priceExcl = gstPerc > 0
                    ? priceIncl / (1 + gstPerc / 100)
                    : priceIncl;
            
            $("#PRICE_INCL_TAX").val(priceIncl);
            $("#PRICE_EXCL_TAX").val(priceExcl.toFixed(6));
            
            calculateItemTotals();
        });
        
    });
    function initLedgerSelect() {
        $('#ledger_name').selectize(setSelectizeOptions);
        selectizeLedgerName = $('#ledger_name')[0].selectize;
    }
    
    function initItemSearchSelect() {
        $('#item_name_search').selectize({
            ...setSelectizeOptions,
            dropdownParent: 'body',
            maxOptions: 100,
            placeholder: 'Search items by name, code, or HSN...',
            searchField: ['ITEM_NAME', 'ITEM_CODE', 'HSN_CODE'],
            render: itemSearchRenderer()
        });
        selectizeItemNameSearch = $('#item_name_search')[0].selectize;
        selectizeItemNameSearch.on('change', onItemSelected);
    }
    
    function itemSearchRenderer() {
        return {
            dropdown() {
                return `
                <div class="selectize-dropdown">
                    <div class="selectize-table-container">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="sticky-top">
                                <tr>
                                    <th class="col-item-name">
                                        <i class="ti ti-package me-1"></i>Item Name
                                    </th>

                                    <th class="col-hsn text-center">
                                        <i class="ti ti-file-text me-1"></i>Batch No
                                    </th>
                                    <th class="col-price text-end">
                                        <i class="ti ti-currency-rupee me-1"></i>Price
                                    </th>
                                    <th class="col-stock text-end">
                                        <i class="ti ti-box me-1"></i>Stock
                                    </th>
                                    <th class="col-unit text-center">
                                        <i class="ti ti-ruler me-1"></i>Unit
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="selectize-dropdown-content"></tbody>
                        </table>
                    </div>
                </div>`;
            },
            option: function (item, escape) {
                const price = parseFloat(item.COST_WITH_TAX || 0);
                const stock = parseInt(item.CLOSING_STOCK || 0);
                
                let stockClass = stock <= 5 ? 'stock-low' : (stock <= 20 ? 'stock-medium' : 'stock-high');
                let priceClass = price > 1000 ? 'price-high' : 'price-normal';
                let stockIcon = stock <= 5 ? '⚠️' : (stock <= 20 ? '⚡' : '✓');
                
                return `
                        <tr class="selectize-option" data-value="${escape(item.value)}">
                            <td class="col-item-name">
                                <div class="fw-semibold">${escape(item.ITEM_NAME)}</div>
                                ${item.DESCRIPTION ? `<small class="text-muted">${escape(item.DESCRIPTION)}</small>` : ''}
                            </td>
                         
                            <td class="col-hsn text-center">
                                <small class="text-muted">${item.BATCH_NO && item.BATCH_NO.trim() !== '' ? item.BATCH_NO : 'N/A'}</small>
                            </td>
                            <td class="col-price text-end ${priceClass}">
                                ₹${price.toFixed(2)}
                            </td>
                            <td class="col-stock text-end ${stockClass}">
                                ${stockIcon} ${stock}
                            </td>
                            <td class="col-unit">
                                ${escape(item.UNIT)}
                            </td>

                        </tr>
                    `;
            },
            item: function (item, escape) {
                return `<div>${escape(item.ITEM_NAME)}</div>`;
            }
        };
    }
    
    function bindItemSearch() {
        $("#item_name_search-selectized").on('keyup', function () {
            clearTimeout(timeout);
            const query = this.value.trim().toLowerCase();
            if (!query)
                return;
            timeout = setTimeout(async () => {
                const cached = search_item_master_list.filter(i =>
                    i.ITEM_NAME.toLowerCase().includes(query)
                );
                cached.length
                        ? updateItemNameOption(cached)
                        : await load_item_master_list(query);
            }, 400);
        });
    }
    
    const load_item_master_list = async (searchQuery) => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_search_item_master",
                type: "POST",
                data: {SEARCH_ITEM_NAME: searchQuery},
                headers: authHeaders()
            });
            const json = JSON.parse(resp);
            if (json.SUCCESS > 0) {
                const newResults = json.RS.filter(newItem =>
                    !search_item_master_list.some(existingItem => existingItem.ID === newItem.ID)
                );
                search_item_master_list = [...search_item_master_list, ...newResults];
                updateItemNameOption(search_item_master_list);
            }
        } catch (error) {
            console.error("Error loading item master list:", error);
        }
    };
    
    function updateItemNameOption(items) {
        selectizeItemNameSearch.clearOptions();
        
        items.forEach(item => {
            selectizeItemNameSearch.addOption({
                value: item.ID,
                text: item.ITEM_NAME,
                ITEM_NAME: item.ITEM_NAME,
                ITEM_CODE: item.ITEM_CODE || 'N/A',
                COST_WITH_TAX: item.COST_WITH_TAX || 0,
                BATCH_NO: item.BATCH_NO || 0,
                CLOSING_STOCK: item.CLOSING_STOCK || 0,
                UNIT: item.UNIT || 'PCS',
                HSN_CODE: item.HSN_CODE || 'N/A'
            });
        });
        
        selectizeItemNameSearch.refreshOptions(false);
    }
    
    function onItemSelected() {
        
        const itemId = Number($("#item_name_search").val());
        const item = search_item_master_list.find(
                i => Number(i.ID) === itemId
        );
        if (!item)
            return;
        
        selectedItem = item;
        
        /* ───────── ITEM IDENTITY ───────── */
        $("#ID").val(0); // new row
        $("#ITEM_ID").val(item.INV_ID || item.ID);
        $("#ITEM_NAME").val(item.ITEM_NAME);
        $("#HSN_CODE").val(item.HSN_CODE || "");
        
        /* ───────── BATCH & EXPIRY ───────── */
        $("#BATCH_NO").val(item.BATCH_NO || "");
        $("#EXP_DATE").val(
                item.EXP_DATE && item.EXP_DATE !== "0"
                ? safeMillisToMMYYYY(Number(item.EXP_DATE) * 1000)
                : ""
                );
        
        /* ───────── UNIT & QUANTITY ───────── */
        $("#QNTY").val(1);
        $("#QNTY_UNBILLED").val(0);
        
        $("#UNIT_BASE").val(item.UNIT);
        $("#UNIT_ALT").val(item.ALT_UNIT);
        $("#UNIT_CONVERSION").val(Number(item.UNIT_CONVERSION || 1));
        
        const unitSelect = $("#UNIT").empty();
        unitSelect.append(`<option value="${item.UNIT}">${item.UNIT}</option>`);
        
        if (item.ALT_UNIT && item.ALT_UNIT !== item.UNIT) {
            unitSelect.append(`<option value="${item.ALT_UNIT}">${item.ALT_UNIT}</option>`);
        }
        
        /* ───────── TAX CONFIG ───────── */
        $("#GST_PERCENTAGE").val(Number(item.GST_PERCENTAGE || 0));
        $("#CESS_PERCENTAGE").val(Number(item.CESS_PERCENTAGE || 0));
        
        if (Number(item.GST_PERCENTAGE) > 0) {
            $("#tax_label").text(`GST (${item.GST_PERCENTAGE}%)`);
            $("#tax_ui").show();
        } else {
            $("#tax_ui").hide();
        }
        
        /* ───────── PRICE LOGIC ───────── */
        const isBaseUnit = unitSelect.val() === item.UNIT;
        
        const priceIncl = isBaseUnit
                ? Number(item.COST_WITH_TAX)
                : Number(item.COST_WITH_TAX_SU);
        
        const priceExcl = isBaseUnit
                ? Number(item.COST_WITHOUT_TAX)
                : Number(item.COST_WITHOUT_TAX_SU);
        
        $("#PRICE").val(priceIncl.toFixed(2));
        $("#PRICE_INCL_TAX").val(priceIncl);
        $("#PRICE_EXCL_TAX").val(priceExcl);
        
        /* ───────── DISCOUNT DEFAULTS ───────── */
        $("#TREAD_DISC_PERCENTAGE").val(
                Number(item.DEFAULT_PURCHASE_DISCOUNT || 0)
                );
        $("#TREAD_DISC_AMOUNT").val(0);
        
        /* ───────── STOCK INFO (OPTIONAL USE) ───────── */
        $("#QNTY").attr("max", Number(item.CLOSING_STOCK || 0));
        
        /* ───────── RESET TOTALS ───────── */
        $("#SUB_TOTAL").text("0.00");
        $("#ITEM_DISCOUNT").text("0.00");
        $("#TAXABLE_AMOUNT").text("0.00");
        $("#TAX_AMOUNT").text("0.00");
        $("#CESS_AMOUNT_UI").text("0.00");
        $("#GRAND_TOTAL").text("0.00");
        $("#TF_GRAND_TOTAL").val("0.00");
        
        /* ───────── OPEN FORM ───────── */
        $("#create_update_invoice_item_offcanvas").offcanvas("show");
    }
    
    
    async function load_ledger_master_list() {
        const resp = await $.ajax({
            url: "/api/voucher/load_purchase_ledger",
            type: "GET",
            headers: authHeaders()
        });
        
        const json = JSON.parse(resp);
        if (json.SUCCESS > 0) {
            ledger_master_list = json.RS;
            updateLedgerNameOption();
        }
    }
    
    function updateLedgerNameOption() {
        selectizeLedgerName.clearOptions();
        ledger_master_list.forEach(l =>
            selectizeLedgerName.addOption({value: l.ID, text: l.LEDGER_NAME})
        );
        selectizeLedgerName.setValue(ledger_id);
    }
    
    
    function authHeaders() {
        return {
            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
            'mid': <?= Session::getCompanyId() ?>,
            'uid': <?= Session::getAppUserId() ?>,
            'channel': 'WEB',
            'request-on': Date.now()
        };
    }
    
    function calculateItemTotals() {
        
        if (!selectedItem)
            return;
        
        /* ───────── INPUTS ───────── */
        const qnty = Number($("#QNTY").val() || 0);
        const freeQnty = Number($("#QNTY_UNBILLED").val() || 0);
        const unit = $("#UNIT").val();
        
        const priceIncl = Number($("#PRICE_INCL_TAX").val() || 0);
        const priceExcl = Number($("#PRICE_EXCL_TAX").val() || 0);
        
        const discPerc = Number($("#TREAD_DISC_PERCENTAGE").val() || 0);
        let discAmt = Number($("#TREAD_DISC_AMOUNT").val() || 0);
        
        const gstPerc = Number($("#GST_PERCENTAGE").val() || 0);
        const cessPerc = Number($("#CESS_PERCENTAGE").val() || 0);
        
        const unitConv = Number($("#UNIT_CONVERSION").val() || 1);
        const baseUnit = $("#UNIT_BASE").val();
        
        /* ───────── EFFECTIVE QUANTITY ───────── */
        const effectiveQty = (unit === baseUnit)
                ? qnty
                : qnty * unitConv;
        
        $("#QNTY_BASE").val(effectiveQty);
        
        /* ───────── SUB TOTAL ───────── */
        let subTotalExcl = effectiveQty * priceExcl;
        
        /* ───────── DISCOUNT ───────── */
        if (discPerc > 0) {
            discAmt = (subTotalExcl * discPerc) / 100;
            $("#TREAD_DISC_AMOUNT").val(discAmt.toFixed(2));
        }
        
        const taxableAmount = Math.max(subTotalExcl - discAmt, 0);
        
        /* ───────── TAX ───────── */
        const gstAmount = (taxableAmount * gstPerc) / 100;
        const cessAmount = (taxableAmount * cessPerc) / 100;
        
        /* ───────── TOTAL ───────── */
        const grandTotal = taxableAmount + gstAmount + cessAmount;
        
        /* ───────── UPDATE UI ───────── */
        $("#SUB_TOTAL").text(subTotalExcl.toFixed(2));
        $("#ITEM_DISCOUNT").text(discAmt.toFixed(2));
        $("#TAXABLE_AMOUNT").text(taxableAmount.toFixed(2));
        $("#TAX_AMOUNT").text(gstAmount.toFixed(2));
        $("#CESS_AMOUNT_UI").text(cessAmount.toFixed(2));
        $("#GRAND_TOTAL").text(grandTotal.toFixed(2));
        $("#TF_GRAND_TOTAL").val(grandTotal.toFixed(2));
        
        /* ───────── HIDDEN FIELDS (BACKEND SAFE) ───────── */
        $("#GST_AMOUNT").val(gstAmount.toFixed(2));
        $("#CESS_AMOUNT").val(cessAmount.toFixed(2));
        $("#TOTAL_EXCL_TAX").val(taxableAmount.toFixed(2));
        $("#TOTAL_INCL_TAX").val(grandTotal.toFixed(2));
    }
</script>