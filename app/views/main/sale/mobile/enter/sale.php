<?php


$master = $data["MASTER"];
$vch = $data["VCH_SETUP"];
$default_date = $master === NULL ? date('d-m-Y') : date('d-m-Y', $master["LONGDATE"]);
$default_voucher_no = $master === NULL ? "2025-26/1" : $master["VCH_NO"];
$ledgerId = $master === NULL ? $vch["PARTY_LEDGER_ID"] : $master["LEDGER_ID"];

require view_path . "/global/head_mobile.php";
?>

<style>
/* Mobile Item List Cards */
.mobile-item-list {
    display: none; /* Show only on mobile */
    background: #f5f7fa;
}

.mobile-item-card {
    background: #fff;
    padding: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-top: 2px solid #e9ecef;
    transition: all 0.2s;
}

.mobile-item-card:active {
    transform: scale(0.99);
    background: #f8f9fa;
}

.item-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e9ecef;
}

.item-number {
    width: 32px;
    height: 32px;
    min-width: 32px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #fff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
}

.item-name-section {
    flex: 1;
    padding: 0 10px;
}

.item-name-text {
    font-size: 15px;
    font-weight: 600;
    color: #1a1a1a;
    margin: 0 0 4px 0;
    line-height: 1.3;
}

.item-description {
    font-size: 10px;
    color: #6c757d;
    margin: 0;
    font-style: italic;
}

.item-hsn {
    font-size: 11px;
    color: #6c757d;
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 6px;
    font-weight: 600;
}

.item-card-details {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 10px;
}

.item-detail-row {
    display: flex;
    flex-direction: column;
}

.item-detail-label {
    font-size: 10px;
    color: #6c757d;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.item-detail-value {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a1a;
}

.item-detail-value.price {
    color: #007bff;
}

.item-detail-value.discount {
    color: #ffc107;
}

.item-detail-value.tax {
    color: #17a2b8;
}

.item-detail-value.total {
    color: #28a745;
    font-size: 16px;
}

.item-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 10px;
    border-top: 1px solid #e9ecef;
}

.item-qty-badge {
    background: #f8f9fa;
    color: #495057;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
}

.item-actions {
    display: flex;
    gap: 8px;
}

.item-action-btn {
    width: 36px;
    height: 36px;
    min-width: 36px;
    border-radius: 8px;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}

.item-action-btn:active {
    transform: scale(0.95);
}

.item-action-btn.edit {
    background: #28a745;
}

.item-action-btn.delete {
    background: #dc3545;
}

.item-action-btn img {
    width: 18px;
    height: 18px;
    filter: brightness(0) invert(1);
}

/* Show mobile list on small screens, hide desktop table */
@media (max-width: 991px) {
    .mobile-item-list {
        display: block;
    }
    
    .table-responsive {
        display: none !important;
    }
}

/* Hide mobile list on desktop */
@media (min-width: 992px) {
    .mobile-item-list {
        display: none !important;
    }
    
    .table-responsive {
        display: block !important;
    }
}

/* Empty State */
.mobile-empty-state {
    text-align: center;
    padding: 48px 10px;
    color: #6c757d;
}

.mobile-empty-state i {
    font-size: 48px;
    color: #dee2e6;
    margin-bottom: 16px;
}

.mobile-empty-state h5 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #495057;
}

.mobile-empty-state p {
    font-size: 14px;
    color: #6c757d;
}



.mobile-summary-card {
    background: #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    overflow: hidden;
}

.summary-grand-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px;
    background: #2D0160;
    color: #fff;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
}

.summary-grand-total:active {
    opacity: 0.9;
}

.summary-total-label {
    font-size: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}

.summary-total-value {
    font-size: 24px;
    font-weight: 700;
}

.summary-toggle-icon {
    font-size: 20px;
    transition: transform 0.3s;
    margin-left: 8px;
}

.summary-toggle-icon.open {
    transform: rotate(180deg);
}

.summary-details {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease-out;
}

.summary-details.open {
    max-height: 800px;
}

.summary-detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 10px;
    border-bottom: 1px solid #f1f3f5;
}

.summary-detail-item:last-child {
    border-bottom: none;
}

.summary-detail-label {
    font-size: 14px;
    color: #495057;
    font-weight: 500;
}

.summary-detail-input {
    text-align: right;
    border: 1px solid #e9ecef;
    padding: 6px 10px;
    font-size: 14px;
    font-weight: 600;
    background: #fff;
}

.summary-detail-input:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
}

.summary-detail-input:read-only {
    background: #f8f9fa;
    color: #6c757d;
}

/* Desktop view */
@media (min-width: 992px) {
    .mobile-summary-card {
        display: none;
    }
    
    .desktop-summary {
        display: block;
    }
}

@media (max-width: 991px) {
    .desktop-summary {
        display: none;
    }
    
    .mobile-summary-card {
        display: block;
    }
}
</style>



<div class="page-wrapper pos-pg-wrapper">
    <div class="content pos-design p-0">
        <div class="page-header" style="background: #2D0160; padding: 10px; margin-bottom: 0px;">
            <div class="page-header d-flex justify-content-between align-items-center" style="background: #2D0160; margin-bottom: 0; gap: 12px;">
    <div class="add-item d-flex" style="flex: 0 0 auto; min-width: 0;">
        <div class="page-title d-flex align-items-center" style="gap: 8px; white-space: nowrap;">
            <h4 style="color: #ffffff; font-size: 16px; font-weight: 600; margin: 0; line-height: 1;">
                Sale<span class="d-none d-sm-inline"> - </span>
                <span class="d-inline d-sm-none" style="font-size: 12px; font-weight: 400; color: rgba(255, 255, 255, 0.8);"> - Create Invoice</span>
            </h4>
            <h6 class="d-none d-sm-block" style="color: rgba(255, 255, 255, 0.8); font-size: 12px; margin: 0; line-height: 1;">Create Sale Invoice</h6>
        </div>
    </div>
    
    <ul class="table-top-head d-flex align-items-center mb-0 p-0" style="gap: 6px; list-style: none; flex-shrink: 0;">
        <li>
            <a href="/sale/screen_config" 
               data-bs-toggle="tooltip" 
               data-bs-placement="top" 
               title="Sale Entry"
               class="d-flex align-items-center justify-content-center"
               style="width: 36px; height: 36px; min-width: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.1); color: #fff; transition: all 0.2s; text-decoration: none;">
                <i class="ti ti-settings" style="font-size: 18px;"></i>
            </a>
        </li>
        <li>
            <a href="/sale/sale_print" 
               data-bs-toggle="tooltip" 
               data-bs-placement="top" 
               title="Print Format"
               class="d-flex align-items-center justify-content-center"
               style="width: 36px; height: 36px; min-width: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.1); color: #fff; transition: all 0.2s; text-decoration: none;">
                <i class="ti ti-settings-2" style="font-size: 18px;"></i>
            </a>
        </li>
        <li>
            <a href="/setting/invoice" 
               data-bs-toggle="tooltip" 
               data-bs-placement="top" 
               title="Print Settings"
               class="d-flex align-items-center justify-content-center"
               style="width: 36px; height: 36px; min-width: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.1); color: #fff; transition: all 0.2s; text-decoration: none;">
                <i class="ti ti-printer" style="font-size: 18px;"></i>
            </a>
        </li>
        <li>
            <a href="javascript:void(0);" 
               data-bs-toggle="tooltip" 
               data-bs-placement="top" 
               title="Collapse" 
               id="collapse-header"
               class="d-flex align-items-center justify-content-center"
               style="width: 36px; height: 36px; min-width: 36px; border-radius: 8px; background: rgba(255, 255, 255, 0.1); color: #fff; transition: all 0.2s; text-decoration: none;">
                <i class="ti ti-chevron-up" style="font-size: 18px;"></i>
            </a>
        </li>
    </ul>
</div>

        </div>

        <?php require view_path . '/main/sale/enter/gst_readiness_panel.php'; ?>
        <div class="row pos-wrapper">

            <div class="col-12">
                <div class="card" style="margin-bottom: 0px;">
                    <div class="card-body" style="padding: 0px;">
                        <div class="row" style="padding: 10px;">
                                    <div class="col-12">
                                            <label class="form-label d-flex justify-content-between align-items-center">
  Customer Name
  <span class="badge bg-secondary" id="show_date_option" style="cursor: pointer;">
    <span style="color: #ffffff;">Change Date</span>
  </span>
  <span class="badge bg-secondary" id="add_ledger_btn" style="cursor: pointer;">
    <span style="color: #ffffff;">Create New</span>
  </span>
</label>

                                                    <select id="ledger_name">
                                                        <option value="">Select Ledger Name</option>
                                                    </select>
                                               
                                    </div>
                            <div class="col-6" style="display: none;" id="date_input_col">
                                            <label class="form-label">Invoice Date</label>
                                            <div class="input-groupicon calender-input">
                                                <i data-feather="calendar" class="info-img"></i>
                                                <input type="text" class="datetimepicker form-control" id="LONGDATE" placeholder="Choose" value="<?= $default_date ?>">
                                            </div>
                                    </div>
                            <div class="col-6" style="display: none;" id="voucher_input_col">
                                            <label class="form-label">Voucher No</label>
                                            <input type="text" class="form-control" id="voucherNo" value="<?= $default_voucher_no ?>"/>
                                    </div>
                                    <div class="col-12">
                                            <label class="form-label">Item Name Search</label>
                                            <select id="item_name_search">
                                                <option value="">Item Name Search</option>
                                            </select>
                                    </div>
                                    

                                </div>
                                
                        </div>
                    
                      <div class="page-header" style="background: #2D0160; padding: 10px; margin-bottom: 0px;">
            <div class="page-header d-flex justify-content-between align-items-center" style="background: #2D0160; margin-bottom: 0; gap: 12px;">
    <div class="add-item d-flex" style="flex: 0 0 auto; min-width: 0;">
        <div class="page-title d-flex align-items-center" style="gap: 8px; white-space: nowrap;">
            <h4 style="color: #ffffff; font-size: 16px; font-weight: 600; margin: 0; line-height: 1;">
                Product List
            </h4>
        </div>
    </div>

</div>

        </div>


                        
                        
                        <div class="row overflow-auto" style="max-height: 400px">
    <div class="mobile-item-list" id="mobile-invoice-list">
    </div>
</div>
                        
                        
                        <div class="mobile-summary-card">
    <div class="summary-grand-total" id="summaryToggle">
        <div class="summary-total-label">
            <span>Grand Total</span>
            <i class="ti ti-chevron-down summary-toggle-icon"></i>
        </div>
        <div class="summary-total-value" id="GRAND_TOTAL_BTN">0.00</div>
    </div>
    
    <div class="summary-details" id="summaryDetails">
        <div class="summary-detail-item">
            <span class="summary-detail-label">Sub Total</span>
            <input type="text" class="summary-detail-input" id="ITEM_TOTAL_EXCL_TAX_SUM1" value="0.00" readonly>
        </div>
        
        <form id="discountp_form">
            <div class="summary-detail-item">
                <span class="summary-detail-label">Discount (%)</span>
                <input type="hidden" id="CASH_DISC_PERCENTAGE_ID" name="ID">
                <input type="text" class="summary-detail-input" id="CASH_DISC_PERCENTAGE" name="CASH_DISC_PERCENTAGE" value="0.00">
            </div>
            
            <div class="summary-detail-item">
                <span class="summary-detail-label">Discount Amount</span>
                <input type="text" class="summary-detail-input" id="CASH_DISC_AMOUNT" name="CASH_DISC_AMOUNT" value="0.00">
            </div>
        </form>
        
        <div class="summary-detail-item">
            <span class="summary-detail-label">Taxable Value</span>
            <input type="text" class="summary-detail-input" id="TOTAL_TAXABLE" value="0.00" readonly>
        </div>
        
        <div class="summary-detail-item">
            <span class="summary-detail-label">Tax</span>
            <input type="text" class="summary-detail-input" id="TOTAL_TAX_SUM1" value="0.00" readonly>
        </div>
        
        <form id="extra_charged_form">
            <div class="summary-detail-item">
                <input type="text" class="summary-detail-input" id="EXTRA_CHARGE_HEAD" name="EXTRA_CHARGE_HEAD" value="Extra Charged" style="text-align: left; width: 150px;">
                <input type="hidden" id="EXTRA_CHARGE_ID" name="ID">
                <input type="text" class="summary-detail-input" id="EXTRA_CHARGE" name="EXTRA_CHARGE" value="0.00">
            </div>
        </form>
        
        <form id="adjustment_form">
            <div class="summary-detail-item">
                <span class="summary-detail-label">Adjustment</span>
                <input type="hidden" id="ADJUSTMENT_ID" name="ID">
                <input type="text" class="summary-detail-input" id="ADJUSTMENT_AMOUNT" name="ADJUSTMENT" value="0.00">
            </div>
        </form>

        <div class="summary-detail-item">
            <span class="summary-detail-label">Loyalty</span>
            <span class="summary-detail-input" style="border: 1px solid #e9ecef; background: #fff; text-align: right;">Available: <span id="LOYALTY_AVAILABLE_POINTS">0</span> pts</span>
        </div>
        
        <div class="summary-detail-item">
            <span class="summary-detail-label">Round Off</span>
            <input type="text" class="summary-detail-input" id="ROUND_OFF" value="0.00" readonly>
        </div>
        
        <div class="summary-detail-item" style="background: #f8f9fa;">
            <span class="summary-detail-label" style="font-weight: 700; color: #1a1a1a;">Grand Total</span>
            <input type="text" class="summary-detail-input" id="GrandTotalAmount" value="0.00" readonly style="font-weight: 700; font-size: 16px; background: #fff;">
        </div>
        
        
        
                            <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center justify-content-end flex-wrap gap-2">

                <a href="javascript:void(0);" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" id="shipping_details" title="Print Invoice">
                    <i class="ti ti-payment me-2 fs-4"></i> Shipping
                </a>

                <a href="javascript:void(0);" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" id="Extra_Details_btn" title="Print Invoice">
                    <i class="ti ti-payment me-2 fs-4"></i> Extra
                </a>

                <a href="javascript:void(0);" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" id="recived_payment" title="Print Invoice">
                    <i class="ti ti-payment me-2 fs-4"></i> Payment
                </a>

                <a href="javascript:void(0);" class="btn btn-danger btn-sm d-inline-flex align-items-center justify-content-center" id="print_invoice" title="Print Invoice">
                    <i class="ti ti-printer me-2 fs-4"></i> Print
                </a>
            </div>
        </div>
    </div>
                            
                            
</div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<form id="new_ledger_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_ledger_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add New Customer</h3>
                <!--<p class="text-light">Add new invoice item or modify existing ones easily.</p>-->
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Customer Name<samp class="text-danger">*</samp> :</label>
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
        <input type="hidden" name="PARENT_GROUP_ID" id="N_PARENT_GROUP_ID" value="2"/>
        <input type="hidden" name="CHILD_GROUP_ID" id="N_CHILD_GROUP_ID" value="26"/>
        <input type="hidden" name="NATURE" id="N_NATURE" value="ASSET"/>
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

<form id="item_add_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_invoice_item_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add Item To Invoice</h3>
                <p class="text-light">Add new invoice item or modify existing ones easily.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label">Item Name</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("ITEM_NAME", NULL) ?>>
                </div>
                
                <?php if (settings::getSetting(settings::GODOWN)) { ?>
                <div class="col-12 mb-3">
                                        <div class="input-blocks">
                                            <label class="form-label">Select Location</label>
                                            <select name="GODOWN_ID" id="GODOWN_ID" class="form-control">
                                                <?php foreach (Session::LocationList() as $i) {
                                                    ?>
                                                    <option value="<?= $i["ID"] ?>"><?= $i["GODOWN_NAME"] ?></option> 
                                                <?php } ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php } ?>
                                <?php if (settings::getSetting(settings::ITEM_NOTE)) { ?>

                <div class="col-12 mb-3">
                    <label class="form-label">Note</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
                </div>
                
                                <?php } ?>

                <div class="col-6 mb-3">
                    <label class="form-label">Qnty</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("QNTY", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Unit</label>
                    <select name="UNIT" id="UNIT" class="form-control">

                    </select>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Price</label>
                    <input type="text" class="form-control" style="text-align: right" <?= Session::getTextFieldValue("PRICE", NULL) ?>>
                </div>
                
                                <?php if (settings::getSetting(settings::DISCOUNT_ON_ITEM)) { ?>
                <div class="col-6 mb-3">
                    <label class="form-label">Discount (%)</label>
                    <input type="text" class="form-control" style="text-align: right" <?= Session::getTextFieldValue("TREAD_DISC_PERCENTAGE", NULL) ?>>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Discount</label>
                    <input type="text" class="form-control" style="text-align: right" <?= Session::getTextFieldValue("TREAD_DISC_AMOUNT", NULL) ?>>
                </div>
                
                                <?php } ?>
                
                <div class="col-6 mb-3">
                    <label class="form-label">Total</label>
                    <input type="text" class="form-control" style="text-align: right" id="TF_GRAND_TOTAL">
                </div>
            </div>
            <div class="order-total" style="background-color: #f3f6f9; padding: 10px; border-radius: 8px;">
                <table class="table table-responsive table-borderless" style="background-color: #f3f6f9;">
                    <tr>
                        <td>Sub Total</td>
                        <td class="text-end strong-digits" id="SUB_TOTAL">0.00</td>
                    </tr>
                    <tr>
                        <td class="danger">Trade Discount</td>
                        <td class="danger text-end strong-digits" id="ITEM_DISCOUNT">0.00</td>
                    </tr>
                    <tr>
                        <td>Taxable Amount</td>
                        <td class="text-end strong-digits" id="TAXALBE_AMOUNT">0.00</td>
                    </tr>
                    <tr id="tax_ui" style="display: none;">
                        <td id="tax_label">Tax (GST 5%)</td>
                        <td class="text-end strong-digits" id="TAX_AMOUNT">0.00</td>
                    </tr>
                    <tr id="cess_ui" style="display: none;">
                        <td id="cess_label">Cess (Cess 1%)</td>
                        <td class="text-end strong-digits" id="CESS_AMOUNT">0.00</td>
                    </tr>
                    <tr>
                        <td>Total</td>
                        <td class="text-end strong-digits" id="GRAND_TOTAL">0.00</td>
                    </tr>
                </table>
            </div>
            
            <input type="hidden" name="ID" id="ID" value="0"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-100" 
                        aria-label="Reset Settings">
                    <i class="ti ti-restore me-1"></i>Reset
                </button>
                <button type="submit" id="submitbutton" class="btn btn-primary w-100" 
                        aria-label="Submit Selection">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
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
                                    <input type="hidden" id="PAYMENT_REQUESTED_POINTS" name="REQUESTED_POINTS" class="form-control" value="0">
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
                                <div class="border rounded p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Customer Loyalty</h6>
                                        <span class="badge bg-info" id="PAYMENT_LOYALTY_STATUS">Not Loaded</span>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label">Redeem Points</label>
                                            <input id="REQUESTED_POINTS" class="form-control" value="0" type="number" min="0" step="1" placeholder="Redeem points">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Payable After Loyalty</label>
                                            <input id="PAYMENT_LOYALTY_PROJECTED_TOTAL" class="form-control" value="0.00" type="text" readonly>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-md-4 small text-muted">Available: <span id="PAYMENT_LOYALTY_AVAILABLE_POINTS">0</span> pts</div>
                                        <div class="col-md-4 small text-muted">Approved: <span id="PAYMENT_LOYALTY_APPROVED_POINTS">0</span> pts</div>
                                        <div class="col-md-4 small text-muted">Redeem Value: <span id="PAYMENT_LOYALTY_REDEEM_VALUE">0.00</span></div>
                                        <div class="col-md-12 small text-muted mt-1">Estimated Earn: <span id="PAYMENT_LOYALTY_EARN_PREVIEW">0</span> pts</div>
                                    </div>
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
    let timeoutId;
    let vch_setup = <?= json_encode($vch) ?>;
    let master = <?= json_encode($master) ?>;
    let ledger_id = <?= $ledgerId > 0 ? $ledgerId : 1 ?>;
    let inclusive = true;
    let selectizeLedgerName;
    let selectizeItemNameSearch;
    let ledgerMasterList = [];
    let searchItemMasterList = [];
    var ledgerName, masterId, masterId_uuid, voucherNo, vch_type, longdate;
    var leadId, clientId;
    var locationId, locationName;
    var dataArrayInvoiceItem = [];
    TotalQntyInBtls = 1, QntyInBtls = 1, QntyInCase = 0, SunUnitValue = 0, ItemCode = "", discount = 0, itemPrice = 0;
    item_autoload = false;
    qnty_in_entry = 0;
    qnty_in_unt = 0;
    qnty_in_alt_unit = 0;
    qnty_in_total = 0;
    inclusive = true;
    godown_id = 1;
    CASH_DISC_PERCENTAGE = 0;
    TREAD_DISC_PERCENTAGE = 0;
    DESCRIPTION = "";
    NEW_QNTY = 0;
    PRICE = 0;
    charged_amount = 0;
    adjustment_amount = 0;
    discount_amount = 0;
    discount_precentage = 0;
    grand_total = 0;
    requested_loyalty_points = 0;
    loyalty_redeem_value = 0;
    loyalty_available_points = 0;
    loyalty_approved_points = 0;
    loyalty_settings = null;
    loyalty_tier = "NEW";
    cash_payment = 0;
    bank_payment = 0;
    var offset = 0;
    limit = 100;
    isLoading = true;
    ioType = "O";
    category = "";
    itemCurrency = "<?= Session::getCurrencySymble() ?>";
    conversionRate = "<?= Session::getCurrency_Conversion() ?>";


    $(document).ready(async () => {
        
        $('#summaryToggle').on('click', function() {
            const $details = $('#summaryDetails');
            const $icon = $('.summary-toggle-icon');

            $details.toggleClass('open');
            $icon.toggleClass('open');
        });
        
        setupFormKeyEvents("#item_add_form", "#submitbutton");
        setupFormKeyEvents("#new_ledger_form", "#submitledgerbutton");
        setupFormKeyEvents("#recept", "#rSubmit");
        customInputCheck([  '#QNTY', 
                            '#PRICE', 
                            '#TREAD_DISC_PERCENTAGE', 
                            '#TREAD_DISC_AMOUNT', 
                            '#TF_GRAND_TOTAL']);
        $('#ledger_name').selectize(setSelectizeOptions);
        selectizeLedgerName = $('#ledger_name')[0].selectize;
        $('#item_name_search').selectize(setSelectizeOptions);
        selectizeItemNameSearch = $('#item_name_search')[0].selectize;
        $('#item_name_search-selectized').on('keyup', async function () {
            const searchQuery = $(this).val().trim();
            if (timeoutId) {
                clearTimeout(timeoutId);
            }
            timeoutId = setTimeout(async () => {
                if (searchQuery.length > 0) {
                    const cachedResults = searchItemMasterList.filter(item =>
                        item.ITEM_NAME.toLowerCase().includes(searchQuery.toLowerCase())
                    );
                    if (cachedResults.length > 0) {
                        updateItemNameOption(cachedResults);
                    } else {
                        await load_item_master_list(searchQuery);
                    }
                }
            }, 200);
        });
        focusItemSearch();

        $("#print_invoice").on("click", function () {
            printInvoice();
        });
        $("#print_pdf").on("click", function () {
            pdfInvoice();
        });

        $("#QNTY").on("keyup change", function (e) {
            e.preventDefault();
            QNTY = parseFloat($(this).val() === "" ? 0 : $(this).val());
            Calclute();
        });
        $("#PRICE").on("keyup change", function (e) {
            e.preventDefault();
            PRICE = parseFloat($(this).val() === "" ? 0 : $(this).val());
            Calclute();
        });
        $("#TREAD_DISC_PERCENTAGE").on("keyup change", function (e) {
            e.preventDefault();
            TREAD_DISC_PERCENTAGE = parseFloat($(this).val() === "" ? 0 : $(this).val());
            Calclute();
        });
        $("#UNIT").on("change keypress", function (e) {
            if (e.type === "change" || (e.type === "keypress" && e.which === 13)) {
                QNTY_UNIT = $(this).val() === "" ? 0 : $(this).val();
                if (inclusive) {
                    if (QNTY_UNIT === UNIT) {
                        PRICE = PRICE_WITH_TAX;
                    }
                    if (QNTY_UNIT === ALT_UNIT) {
                        PRICE = PRICE_WITH_TAX_SU;
                    }
                } else {
                    if (QNTY_UNIT === UNIT) {
                        PRICE = PRICE_WITHOUT_TAX;
                    }
                    if (QNTY_UNIT === ALT_UNIT) {
                        PRICE = PRICE_WITHOUT_TAX_SU;
                    }
                }

                $("#PRICE").val(parseFloat(PRICE).toFixed(2));
                $("#PRICE").focus();
                e.preventDefault();
                Calclute();
            }
        });
        selectizeLedgerName.on('change', changeLedgerName);
        selectizeItemNameSearch.on('change', chnageSearchItemName);
        set_master_data();
        await load_ledger_master_list();
        await load_invoice_item_list();
        loadLoyaltyCustomerState();
        await submit_invoice_item_form();
        new_ledger_create_from_open();
        recived_payment();
        Extra_Details();
        shipping_details();
        shipping_Submit();
        extra_Submit();
        Reciept();
        updateCashAndTotal();
        await submit_new_ledger_form();
        $('#create_ledger_offcanvas').on('shown.bs.offcanvas', function () {
            $('#N_LEDGER_NAME').focus();
        });
        // Calculate Amount from Percentage
        $("#CASH_DISC_PERCENTAGE").on("keyup change", function (e) {
            e.preventDefault();
            let discount_percentage = parseFloat($(this).val() === "" ? 0 : $(this).val());
            let discount_amount = (TOTAL_TREAD_DISC_EXCL_TAX / 100) * discount_percentage;
            $("#CASH_DISC_AMOUNT").val(discount_amount.toFixed(2));
        });
        // Calculate Percentage from Amount
        $("#CASH_DISC_AMOUNT").on("keyup change", function (e) {
            e.preventDefault();
            let discount_amount = parseFloat($(this).val() === "" ? 0 : $(this).val());
            let discount_percentage = (discount_amount / TOTAL_TREAD_DISC_EXCL_TAX) * 100;
            $("#CASH_DISC_PERCENTAGE").val(discount_percentage.toFixed(2));
        });
        $('#CASH_DISC_PERCENTAGE').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                updateDiscount();
            }
        });
        $('#CASH_DISC_AMOUNT').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                updateDiscountAmount();
            }
        });
        $("#EXTRA_CHARGE").on("keyup change", function (e) {
            e.preventDefault();
            charged_amount = parseFloat($(this).val() === "" ? 0 : $(this).val());
        });
        $("#ADJUSTMENT_AMOUNT").on("keyup change", function (e) {
            e.preventDefault();
            adjustment_amount = parseFloat($(this).val() === "" ? 0 : $(this).val());
            renderLoyaltyPreview();
        });
        $("#REQUESTED_POINTS").on("keyup change", function (e) {
            e.preventDefault();
            requested_loyalty_points = parseInt($(this).val() === "" ? 0 : $(this).val(), 10);
            refreshLoyaltyPreview();
        });
        $('#EXTRA_CHARGE').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                charged_amount = $('#EXTRA_CHARGE').val();
                updateExtraCharged();
            }
        });
        $('#ADJUSTMENT_AMOUNT').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                adjustment_amount = $('#ADJUSTMENT_AMOUNT').val();
                updateAdjustment();
            }
        });
        let descriptionTimeout;
        $('#DESCRIPTION').on('input', function() {
            clearTimeout(descriptionTimeout);
            descriptionTimeout = setTimeout(() => {
                DESCRIPTION = $(this).val();
            }, 300); // Wait 300ms after user stops typing
        });
        $("#item_barcode").keypress(async (event) => {
            if (event.which === 13) {
                event.preventDefault();
                let item_barcode = $("#item_barcode").val();
                if (item_barcode !== "") {
                    await processItemBarCode(item_barcode);
                }
            }
        });
        $("#item_sortcode").keypress(async (event) => {
            if (event.which === 13) {
                event.preventDefault();
                let item_sortcode = $("#item_sortcode").val();
                if (item_sortcode !== "") {
                    await processItemSortCode(item_sortcode);
                }
            }
        });
        $("#show_date_option").on("click", function() {
            $("#date_input_col").show();
            $("#voucher_input_col").show();
            $("#LONGDATE").focus();
        });

        $('#LONGDATE').on('dp.change', function (e) {
            console.log('Date changed:', e.date.format('DD-MM-YYYY'));
            if (masterId > 0) {
                changedate();
            }
        });

        $('#voucherNo').on('blur', function () {
            if (masterId > 0) {
                change_invoice_no();
            }
        });

        $('#voucherNo').on('keypress', function (e) {
            if (e.which === 13 && masterId > 0) {
                change_invoice_no();
            }
        });




        if ($('.select-payment').length > 0) {
            $('.modal').each(function () {
                let $modal = $(this);

                const optionMap = {
                    cash: 'quick-cash',
                    cashqr: 'quick-cash',
                    points: 'point-wrap',
                    card: 'card-wrap',
                    credit: '', // Handle separately
                    cheque: '', // Handle separately
                    deposit: ''       // Handle separately
                };

                function updatePaymentContent($modal) {
                    const selectedValue = $modal.find('.select-payment').val();

                    // Hide all dynamic elements first
                    $modal.find('.payment-content').hide();
                    $modal.find('.change-item').hide();
                    $modal.find('.point-item').hide();

                    // Show mapped content
                    if (selectedValue && optionMap[selectedValue]) {
                        $modal.find(`.${optionMap[selectedValue]}`).show();
                    }

                    // Special handling
                    switch (selectedValue) {
                        case 'points':
                            $modal.find('.point-item').show();
                            break;

                        case 'cash':
                            $modal.find('.change-item').show();
                            break;

                        case 'cashqr':
                            $modal.find('.change-item').show();
                            $modal.find('.Received-Bank').show();
                            break;

                        case 'credit':
                        case 'cheque':
                        case 'deposit':
                            // If needed, show/hide specific inputs
                            break;

                        default:
                            break;
                    }

                    $modal.find('#RECEIPT_TO_CASH').focus();
                }



                // Init on modal open
                $modal.on('shown.bs.modal', function () {
                    updatePaymentContent($modal);
                });

                // On dropdown change
                $modal.find('.select-payment').on('change', function () {
                    updatePaymentContent($modal);
                });

                // Init immediately in case modal is preloaded
                updatePaymentContent($modal);

            });


        }


    });



    const submit_invoice_item_form = async () => {
        $(document).on("click", "#submitbutton", async (e) => {
            e.preventDefault();
            if (!ledger_id || ledger_id <= 0) {
                selectizeLedgerName.focus();
                toastr.warning("Please select ledger name!", "Form validation", {closeButton: true, tapToDismiss: false});
                $("#create_update_invoice_item_offcanvas").offcanvas('hide');
                return;
            }

            if (checkIsEmpty("#QNTY")) {
                toastr.warning("Qnty is required!", "Form validation", {closeButton: true, tapToDismiss: false});
                return;
            }

            try {
                await processItemCode(ItemCode);
                $("#create_update_invoice_item_offcanvas").offcanvas('hide');
                selectizeItemNameSearch.setValue("");
                selectizeItemNameSearch.focus();
            } catch (error) {
                console.error("Error processing item:", error);
                toastr.error("An error occurred while processing the item", "Error");
            }
        });
    };
    const processItemCode = async (enteredCode) => {
        const foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(enteredCode));
        if (!foundItem) {
            toastr.warning("No matching item found!", "Form validation", {closeButton: true, tapToDismiss: false});
            throw new Error("Item not found");
        }
        updateInvoiceItem(foundItem);
    };
    const processItemBarCode = async (item_barcode) => {
        // Validate barcode input
        if (!item_barcode || typeof item_barcode !== 'string') {
            toastr.warning('Please enter a valid barcode', 'Invalid Input');
            return;
        }

        // Clear barcode input field
        $("#item_barcode").val('').focus();
        try {
            //   toastr.info('Searching for item...', 'Please wait', {timeOut: 2000});
            const resp = await $.ajax({
                url: '/api/sale_save/load_item_by_barcode',
                method: 'POST',
                data: {ITEM_BARCODE: item_barcode.trim()},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);

            if (success > 0) {
                const itemData = json.RS;
//                const itemExists = searchItemMasterList.some(item => item.ID === itemData.ID);
//
//                if (!itemExists) {
//                    searchItemMasterList = [...searchItemMasterList, itemData];
//                }
                toastr.success(`Item ${itemData.ITEM_NAME} loaded`, 'Success');
                processItemCodeScan(itemData);
            } else {
                toastr.warning('Item not found', 'No Results');
            }

        } catch (error) {
            console.error('Error processing barcode:', error);
            if (error.status === 404) {
                toastr.error('Barcode service unavailable', 'Service Error');
            } else if (error.status === 401) {
                toastr.error('Session expired. Please refresh page.', 'Authentication Error');
            } else {
                toastr.error('Failed to process barcode. Please try again.', 'Error');
            }
        }
    };

    const processItemSortCode = async (item_sortcode) => {
        // Validate barcode input
        if (!item_sortcode || typeof item_sortcode !== 'string') {
            toastr.warning('Please enter a valid barcode', 'Invalid Input');
            return;
        }

        // Clear barcode input field
        $("#item_sortcode").val('').focus();
        try {
            //   toastr.info('Searching for item...', 'Please wait', {timeOut: 2000});
            const resp = await $.ajax({
                url: '/api/sale_save/load_item_by_sortcode',
                method: 'POST',
                data: {ITEM_SORTCODE: item_sortcode.trim()},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            const success = parseInt(json.SUCCESS);

            if (success > 0) {
                const itemData = json.RS;
                toastr.success(`Item ${itemData.ITEM_NAME} loaded`, 'Success');
                processItemCodeScan(itemData);
            } else {
                toastr.warning('Item not found', 'No Results');
            }

        } catch (error) {
            console.error('Error processing barcode:', error);
            if (error.status === 404) {
                toastr.error('Barcode service unavailable', 'Service Error');
            } else if (error.status === 401) {
                toastr.error('Session expired. Please refresh page.', 'Authentication Error');
            } else {
                toastr.error('Failed to process barcode. Please try again.', 'Error');
            }
        }
    };
    const updateInvoiceItem = async (foundItem) => {
        var existingItemIndex = dataArrayInvoiceItem.findIndex(item => item.PRICING_ID === foundItem.ID);
        if (existingItemIndex !== -1) {

            let existingItem = dataArrayInvoiceItem[existingItemIndex];
            existingItem.MASTER_ID = masterId;
            existingItem.LEDGER_ID = ledger_id;
            existingItem.VCH_NO = voucherNo;
            existingItem.LEDGER_NAME = ledgerName;
            existingItem.CATEGORY = category;
            existingItem.ITEM_CURRENCY = itemCurrency;
            existingItem.CONVERSION_RATE = conversionRate;
            existingItem.FYEAR = fy;
            existingItem.GODOWN_ID = GODOWN_ID;
            existingItem.DESCRIPTION = DESCRIPTION;
            existingItem.QNTY_BILLED = qnty_in_alt_unit;
            existingItem.QNTY = QNTYX;
            existingItem.QNTY_CAL = -QNTYX;
            existingItem.QNTY_UNIT = QNTY_UNIT;
            existingItem.QNTY_SHIPPED = qnty_in_alt_unit;
            existingItem.QNTY_UNBILLED = 0;
//                QNTY_STR_UNBILLED = qntyStrUnbilled;
//                QNTY_STR_BILLED = qntyStrBilled;
//                QNTY_STR_SHIPPED = qntyStrShipped;
//                PKGING_QNTY = pkgingQnty;
//                PKGING_UNIT = pkgingUnit;
//                PKGING_STR_QNTY = pkgingStrQnty;
//                GST_UQC = gstUqc;
            existingItem.UNIT = UNIT;
            existingItem.ALT_UNIT = ALT_UNIT;
            existingItem.UNIT_CONVERSION = UNIT_CONVERSION;
            existingItem.UNIT_DECIMAL_SCALE = UNIT_DECIMAL_SCALE;
            existingItem.MRP = MRP;
            existingItem.PRICE = PRICE;
            existingItem.PRICE_INCL_TAX = PRICE_INCL_TAX;
            existingItem.PRICE_EXCL_TAX = PRICE_EXCL_TAX;
            existingItem.COST = COST;
            existingItem.COST_INCL_TAX = COST_INCL_TAX;
            existingItem.COST_EXCL_TAX = COST_EXCL_TAX;
            existingItem.TREAD_DISC_PERCENTAGE = TREAD_DISC_PERCENTAGE;
            existingItem.TREAD_DISC_AMOUNT = TREAD_DISC_AMOUNT;
            existingItem.TREAD_DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE;
            existingItem.TREAD_DISCOUNTED_PRICE_INCL_TAX = TREAD_DISCOUNTED_PRICE_INCL_TAX;
            existingItem.TREAD_DISCOUNTED_PRICE_EXCL_TAX = TREAD_DISCOUNTED_PRICE_EXCL_TAX;
            existingItem.CASH_DISC_PERCENTAGE = CASH_DISC_PERCENTAGE;
            existingItem.CASH_DISC_AMOUNT = CASH_DISC_AMOUNT;
            existingItem.DISCOUNTED_PRICE = DISCOUNTED_PRICE;
            existingItem.DISC_PRICE_INCL_TAX = DISC_PRICE_INCL_TAX;
            existingItem.DISC_PRICE_EXCL_TAX = DISC_PRICE_EXCL_TAX;
            existingItem.TAX_CLASS = TAX_CLASS;
            existingItem.TAX_TYPE = TAX_TYPE;
            existingItem.TAX_PERCENTAGE = TAX_PERCENTAGE;
            existingItem.TAX_AMOUNT = TAX_AMOUNT;
            existingItem.CESS_PERCENTAGE = CESS_PERCENTAGE;
            existingItem.CESS_AMOUNT = CESS_AMOUNT;
//                IS_GST_RCM = isGstRcm;
            existingItem.MRP_TOTAL = MRP_TOTAL;
            existingItem.BILLED_AMOUNT = BILLED_AMOUNT;
            existingItem.BILLED_AMOUNT_INCL_TAX = BILLED_AMOUNT_INCL_TAX;
            existingItem.BILLED_AMOUNT_EXCL_TAX = BILLED_AMOUNT_EXCL_TAX;
            existingItem.SHIPPED_AMOUNT = BILLED_AMOUNT;
            existingItem.SHIPPED_AMOUNT_INCL_TAX = BILLED_AMOUNT_INCL_TAX;
            existingItem.SHIPPED_AMOUNT_EXCL_TAX = BILLED_AMOUNT_EXCL_TAX;
            existingItem.UNBILLED_AMOUNT = 0;
            existingItem.UNBILLED_AMOUNT_INCL_TAX = 0;
            existingItem.UNBILLED_AMOUNT_EXCL_TAX = 0;
            existingItem.TOTAL_TREAD_DISC = TOTAL_TREAD_DISC;
            existingItem.TOTAL_TREAD_DISC_INCL_TAX = TOTAL_TREAD_DISC_INCL_TAX;
            existingItem.TOTAL_TREAD_DISC_EXCL_TAX = TOTAL_TREAD_DISC_EXCL_TAX;
            existingItem.TOTAL_CASH_DISC = TOTAL_CASH_DISC;
            existingItem.TOTAL_CASH_DISC_INCL_TAX = TOTAL_CASH_DISC_INCL_TAX;
            existingItem.TOTAL_CASH_DISC_EXCL_TAX = TOTAL_CASH_DISC_EXCL_TAX;
            existingItem.TOTAL_DISC_AMOUNT = TOTAL_DISC_AMOUNT;
            existingItem.ITEM_TOTAL = ITEM_TOTAL;
            existingItem.ITEM_TOTAL_INCL_TAX = ITEM_TOTAL_INCL_TAX;
            existingItem.ITEM_TOTAL_EXCL_TAX = ITEM_TOTAL_EXCL_TAX;
            existingItem.TOTAL_TAX_AMOUNT = TOTAL_TAX_AMOUNT;
            existingItem.TOTAL_CESS_AMOUNT = TOTAL_CESS_AMOUNT;
            existingItem.TOTAL_TAX = TOTAL_TAX;
            existingItem.TOTAL_AMOUNT = TOTAL_AMOUNT;
            existingItem.TOTAL_AMOUNT_INCL_TAX = TOTAL_AMOUNT_INCL_TAX;
            existingItem.TOTAL_AMOUNT_EXCL_TAX = TOTAL_AMOUNT_EXCL_TAX;
            existingItem.COST_TOTAL = COST_TOTAL;
            existingItem.COST_TOTAL_INCL_TAX = COST_TOTAL_INCL_TAX;
            existingItem.COST_TOTAL_EXCL_TAX = COST_TOTAL_EXCL_TAX;
            existingItem.PROFIT_AMOUNT = PROFIT_AMOUNT;
            existingItem.MARGIN_PERCENTAGE = MARGIN_PERCENTAGE;
            existingItem.MARKUP_PERCENTAGE = MARKUP_PERCENTAGE;
            existingItem.IS_STOCK_RECONCILED = "N";
            existingItem.IS_TREAD_DISC_IN_P = TREAD_DISC_PERCENTAGE > 0 ? "Y" : "N";
            existingItem.IS_CASH_DISC_IN_P = CASH_DISC_PERCENTAGE > 0 ? "Y" : "N";
            existingItem.HAS_ADDITIONAL_INFO = "";
            existingItem.UPDATE_ON = getCurrentTimeInSeconds();
            existingItem.UPDATE_BY = <?= Session::getUserId() ?>

            await UpdateInvoice(existingItem);
        } else {
            let newItem = createNewItem(foundItem);
            dataArrayInvoiceItem.push(newItem);
            await sendInvoiceDataToServer(dataArrayInvoiceItem.length - 1);
        }
        populateInvoiceTable();
    };
    const sendInvoiceDataToServer = async (id) => {
        try {
            // Validate input
            if (id < 0 || id >= dataArrayInvoiceItem.length) {
                console.log('Invalid item id:', id);
                throw new Error('Invalid item id');
            }

            const itemData = dataArrayInvoiceItem[id];
            if (!itemData) {
                console.log('No data found for item id:', id);
                throw new Error('Item data not found');
            }

            const url = '/api/sale_save/sale';
            const response = await $.ajax({
                type: 'POST',
                url: url,
                data: JSON.stringify(itemData),
                contentType: 'application/json',
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            // Process successful response
            const jsonObject = JSON.parse(response);
            if (parseInt(jsonObject.SUCCESS) > 0) {
                masterId = jsonObject.RS.ID;
                masterId_uuid = jsonObject.RS.UUID;
                const newUrl = '/voucher/sale/' + masterId;
                // Update application state
                window.history.replaceState({path: newUrl}, '', newUrl);
                voucherNo = jsonObject.RS.VCH_NO;
                $("#voucherNo").text(voucherNo);
                // Update all items with master ID
                dataArrayInvoiceItem.forEach(item => {
                    item.MASTER_ID = masterId;
                });
                master = jsonObject.RS;
                set_master_data();
            }

            return jsonObject;
        } catch (error) {
            console.error('Error sending invoice data:', error);
            throw error; // Re-throw to allow calling code to handle
        }
    };
    const UpdateInvoice = async (itemData) => {
        try {
            if (!itemData) {
                console.log('Invalid item data:', itemData);
                console.log('No data found for the item.');
                return;
            }
            const serverUrl = '/api/sale_save/sale_update';
            const response = await $.ajax({
                type: 'POST',
                url: serverUrl,
                data: JSON.stringify(itemData),
                contentType: 'application/json',
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            return response;
        } catch (error) {
            console.error('Error sending invoice data:', error);
            throw error;
        }
    };
    const createNewItem = (foundItem) => {
        return {
            MASTER_ID: masterId,
            LONGDATE: getFirstSecondOfDate($("#LONGDATE").val()),
            LEDGER_ID: ledger_id,
            LEDGER_NAME: ledgerName,
            LEAD_ID: 0,
            CLIENT_ID: 0,
            VCH_TYPE: vch_type,
            VCH_NO: voucherNo,
            CATEGORY: category,
            ITEM_CURRENCY: itemCurrency,
            CONVERSION_RATE: conversionRate,
            ITEM_ID: foundItem.INV_ID,
            PRICING_ID: foundItem.ID,
            ITEM_CODE: foundItem.ITEM_CODE,
            ITEM_NAME: foundItem.ITEM_NAME,
            FYEAR: fy,
            PACKING: PACKING,
            PACKING_UNIT: PACKING_UNIT,
            ITEM_LEDGER_ID: 0,
            BATCH_NO: foundItem.BATCH_NO,
            HSN_CODE: foundItem.HSN_CODE,
            GODOWN_ID: GODOWN_ID,
            DESCRIPTION: DESCRIPTION,
            EXP_DATE: foundItem.EXP_DATE,
            QNTY_BILLED: qnty_in_alt_unit,
            QNTY: QNTYX,
            QNTY_CAL: -QNTYX,
            QNTY_UNIT: QNTY_UNIT,
            QNTY_SHIPPED: qnty_in_alt_unit,
            QNTY_UNBILLED: 0,
//                QNTY_STR_UNBILLED: qntyStrUnbilled,
//                QNTY_STR_BILLED: qntyStrBilled,
//                QNTY_STR_SHIPPED: qntyStrShipped,
//                PKGING_QNTY: pkgingQnty,
//                PKGING_UNIT: pkgingUnit,
//                PKGING_STR_QNTY: pkgingStrQnty,
//                GST_UQC: gstUqc,
            UNIT: UNIT,
            ALT_UNIT: ALT_UNIT,
            UNIT_CONVERSION: UNIT_CONVERSION,
            UNIT_DECIMAL_SCALE: UNIT_DECIMAL_SCALE,
            MRP: MRP,
            PRICE: PRICE,
            PRICE_INCL_TAX: PRICE_INCL_TAX,
            PRICE_EXCL_TAX: PRICE_EXCL_TAX,
            COST: COST,
            COST_INCL_TAX: COST_INCL_TAX,
            COST_EXCL_TAX: COST_EXCL_TAX,
            TREAD_DISC_PERCENTAGE: TREAD_DISC_PERCENTAGE,
            TREAD_DISC_AMOUNT: TREAD_DISC_AMOUNT,
            TREAD_DISCOUNTED_PRICE: TREAD_DISCOUNTED_PRICE,
            TREAD_DISCOUNTED_PRICE_INCL_TAX: TREAD_DISCOUNTED_PRICE_INCL_TAX,
            TREAD_DISCOUNTED_PRICE_EXCL_TAX: TREAD_DISCOUNTED_PRICE_EXCL_TAX,
            CASH_DISC_PERCENTAGE: CASH_DISC_PERCENTAGE,
            CASH_DISC_AMOUNT: CASH_DISC_AMOUNT,
            DISCOUNTED_PRICE: DISCOUNTED_PRICE,
            DISC_PRICE_INCL_TAX: DISC_PRICE_INCL_TAX,
            DISC_PRICE_EXCL_TAX: DISC_PRICE_EXCL_TAX,
            TAX_CLASS: TAX_CLASS,
            TAX_TYPE: TAX_TYPE,
            TAX_PERCENTAGE: TAX_PERCENTAGE,
            VAT_TAX_PERCENTAGE: VAT_TAX_PERCENTAGE,
            GST_PERCENTAGE: GST_PERCENTAGE,
            CESS_PERCENTAGE: CESS_PERCENTAGE,
            TAX_AMOUNT: TAX_AMOUNT,
            CESS_AMOUNT: CESS_AMOUNT,
//                IS_GST_RCM: isGstRcm,
            MRP_TOTAL: MRP_TOTAL,
            BILLED_AMOUNT: BILLED_AMOUNT,
            BILLED_AMOUNT_INCL_TAX: BILLED_AMOUNT_INCL_TAX,
            BILLED_AMOUNT_EXCL_TAX: BILLED_AMOUNT_EXCL_TAX,
            SHIPPED_AMOUNT: BILLED_AMOUNT,
            SHIPPED_AMOUNT_INCL_TAX: BILLED_AMOUNT_INCL_TAX,
            SHIPPED_AMOUNT_EXCL_TAX: BILLED_AMOUNT_EXCL_TAX,
            UNBILLED_AMOUNT: 0,
            UNBILLED_AMOUNT_INCL_TAX: 0,
            UNBILLED_AMOUNT_EXCL_TAX: 0,
            TOTAL_TREAD_DISC: TOTAL_TREAD_DISC,
            TOTAL_TREAD_DISC_INCL_TAX: TOTAL_TREAD_DISC_INCL_TAX,
            TOTAL_TREAD_DISC_EXCL_TAX: TOTAL_TREAD_DISC_EXCL_TAX,
            TOTAL_CASH_DISC: TOTAL_CASH_DISC,
            TOTAL_CASH_DISC_INCL_TAX: TOTAL_CASH_DISC_INCL_TAX,
            TOTAL_CASH_DISC_EXCL_TAX: TOTAL_CASH_DISC_EXCL_TAX,
            TOTAL_DISC_AMOUNT: TOTAL_DISC_AMOUNT,
            ITEM_TOTAL: ITEM_TOTAL,
            ITEM_TOTAL_INCL_TAX: ITEM_TOTAL_INCL_TAX,
            ITEM_TOTAL_EXCL_TAX: ITEM_TOTAL_EXCL_TAX,
            TOTAL_TAX_AMOUNT: TOTAL_TAX_AMOUNT,
            TOTAL_CESS_AMOUNT: TOTAL_CESS_AMOUNT,
            TOTAL_TAX: TOTAL_TAX,
            TOTAL_AMOUNT: TOTAL_AMOUNT,
            TOTAL_AMOUNT_INCL_TAX: TOTAL_AMOUNT_INCL_TAX,
            TOTAL_AMOUNT_EXCL_TAX: TOTAL_AMOUNT_EXCL_TAX,
            COST_TOTAL: COST_TOTAL,
            COST_TOTAL_INCL_TAX: COST_TOTAL_INCL_TAX,
            COST_TOTAL_EXCL_TAX: COST_TOTAL_EXCL_TAX,
            PROFIT_AMOUNT: PROFIT_AMOUNT,
            MARGIN_PERCENTAGE: MARGIN_PERCENTAGE,
            MARKUP_PERCENTAGE: MARKUP_PERCENTAGE,
            IS_STOCK_RECONCILED: "N",
            IS_TREAD_DISC_IN_P: TREAD_DISC_PERCENTAGE > 0 ? "Y" : "N",
            IS_CASH_DISC_IN_P: CASH_DISC_PERCENTAGE > 0 ? "Y" : "N",
            HAS_ADDITIONAL_INFO: "",
            CREATE_ON: getCurrentTimeInSeconds(),
            CREATE_BY: <?= Session::getUserId() ?>,
            UPDATE_ON: getCurrentTimeInSeconds(),
            UPDATE_BY: <?= Session::getUserId() ?>
        };
    };

    const set_master_data = () => {
        vch_type = master ? master.VCH_TYPE : "<?= $vch["VOUCHER_NAME"] ?>";
        leadId = master ? master.LEAD_ID : 0;
        clientId = master ? master.CLIENT_ID : 0;
        masterId = master ? master.ID : 0;
        masterId_uuid = master ? master.UUID : 0;
        voucherNo = master ? master.VCH_NO : 0;
        longdate = master ? master.LONGDATE : <?= time() ?>;
        fy = master ? master.FYEAR : "<?= system_settings::getSetting(system_settings::FYEAR) ?>";
        discount_amount = master ? parseFloat(master.CASH_DISC_AMOUNT) : 0.00;
        discount_precentage = master ? parseFloat(master.CASH_DISC_PERCENTAGE) : 0.00;
        charged_amount = master ? parseFloat(master.EXTRA_CHARGE) : 0.00;
        adjustment_amount = master ? parseFloat(master.ADJUSTMENT) : 0.00;
        requested_loyalty_points = master ? parseInt(master.REEDEM_POINT || 0, 10) : 0;
        $("#REQUESTED_POINTS").val(requested_loyalty_points);
        renderLoyaltyPreview();
        if (master) {
            $("#voucherNo").val(master.VCH_NO);
        }
    };


    const load_invoice_item_list = async () => {
        if (master) {
            try {
                const resp = await $.ajax({
                    url: "/api/sale_save/loadVoucherItem/" + master.ID,
                    type: "GET",
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': <?= Session::getCompanyId() ?>,
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                let json = JSON.parse(resp);
                dataArrayInvoiceItem = json.RS;
                populateInvoiceTable();
            } catch (error) {
                console.error("Error loading invoice item list:", error);
            }
        }
    };
    
    
    const populateInvoiceTable = () => {
    $("#mobile-invoice-list").empty();
    
    if (dataArrayInvoiceItem.length === 0) {
        $("#mobile-invoice-list").html(`
            <div class="mobile-empty-state">
                <i class="ti ti-shopping-cart-off"></i>
                <h5>No Items Added</h5>
                <p>Start adding items to your invoice</p>
            </div>
        `);
        updateTotals();
        return;
    }
    
    var ok = 1;
    dataArrayInvoiceItem.sort((a, b) => b.MODIFY_ON - a.MODIFY_ON);
    dataArrayInvoiceItem.forEach(function (item, index) {
    let dropdownId = `dropdownMenu${item.ID}`;
        // Mobile Card View
        var mobileCard = `
            <div class="mobile-item-card">
                <div class="item-card-header">
                    <div class="item-number">${ok}</div>
                    <div class="item-name-section">
                        <h6 class="item-name-text">${item.ITEM_NAME}</h6>
                        ${item.DESCRIPTION ? `<p class="item-description">${item.DESCRIPTION}</p>` : ''}
                    </div>
                    <div class="list-item-actions dropdown">
                        <a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true" aria-controls="${dropdownId}">
                            <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" id="${dropdownId}">
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item action-print" onclick="editBtnClick(${item.PRICING_ID})" >
                                    <img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Edit
                                </a>
                            </li>
                            <li>
                                <a href="javascript:void(0);" class="dropdown-item action-print" onclick="deleteBtnClick(${item.PRICING_ID})" >
                                    <img src="/assets/img/icons/eye1.svg" class="me-2" alt="img">Delete
                                </a>
                            </li>                            
                        </ul>
                    </div>
                </div>
                
                <div class="item-card-details">
                    <div class="item-detail-row">
                        <span class="item-detail-label">Quantity</span>
                        <span class="item-detail-value">${item.QNTY} ${item.QNTY_UNIT}</span>
                    </div>
                    
                    <div class="item-detail-row">
                        <span class="item-detail-label">Price</span>
                        <span class="item-detail-value price">${parseFloat(item.PRICE).toFixed(2)}</span>
                    </div>
                    
                    ${item.TREAD_DISC_AMOUNT > 0 ? `
                    <div class="item-detail-row">
                        <span class="item-detail-label">Discount</span>
                        <span class="item-detail-value discount">${parseFloat(item.TREAD_DISC_AMOUNT).toFixed(2)}</span>
                    </div>` : ''}
                    
                    <div class="item-detail-row">
                        <span class="item-detail-label">Taxable</span>
                        <span class="item-detail-value">${parseFloat(item.TOTAL_TREAD_DISC_EXCL_TAX).toFixed(2)}</span>
                    </div>
                    
                    <div class="item-detail-row">
                        <span class="item-detail-label">Tax (${parseFloat(item.TAX_PERCENTAGE).toFixed(0)}%)</span>
                        <span class="item-detail-value tax">${parseFloat(item.TOTAL_TAX).toFixed(2) }</span>
                    </div>
                    
                    <div class="item-detail-row">
                        <span class="item-detail-label">Total</span>
                        <span class="item-detail-value total">${parseFloat(item.TOTAL_AMOUNT).toFixed(2)}</span>
                    </div>
                </div>
            </div>
        `;
        
        $("#mobile-invoice-list").append(mobileCard);
        ok++;
    });
    
    
    
    updateTotals();
};
    
    const updateTotals = () => {
        var BILLED_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.BILLED_AMOUNT), 0);
        var TOTAL_TREAD_DISC_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC), 0);
        ITEM_TOTAL_EXCL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TREAD_DISCOUNTED_PRICE_EXCL_TAX), 0);
        var TOTAL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TAX), 0);
        TOTAL_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT), 0);
        var PROFIT_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.PROFIT_AMOUNT), 0);
        TOTAL_TREAD_DISC_EXCL_TAX = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC_EXCL_TAX), 0);
        let GrandTotalRaw = (TOTAL_AMOUNT_SUM + charged_amount) - adjustment_amount;
        let GrandTotal = Math.round(GrandTotalRaw); // Round to nearest whole number
        let RoundOff = (GrandTotalRaw - GrandTotal).toFixed(2); // Difference due to rounding

        $("#BILLED_AMOUNT_SUM").text(BILLED_AMOUNT_SUM.toFixed(2));
        $("#TOTAL_TREAD_DISC_SUM").text(TOTAL_TREAD_DISC_SUM.toFixed(2));
        $("#ITEM_TOTAL_EXCL_TAX_SUM1").val(TOTAL_TREAD_DISC_EXCL_TAX.toFixed(2));
        $("#ITEM_TOTAL_EXCL_TAX_SUM").text((TOTAL_TREAD_DISC_EXCL_TAX).toFixed(2));
        $("#CASH_DISC_AMOUNT_TEXT1").text("Discount (" + discount_precentage.toFixed(2) + "%)");
        $("#CASH_DISC_PERCENTAGE").val(discount_precentage.toFixed(2));
        $("#CASH_DISC_AMOUNT_TEXT").text(discount_amount.toFixed(2));
        $("#CASH_DISC_AMOUNT").val(discount_amount.toFixed(2));
        $("#TOTAL_TAXABLE").val((TOTAL_TREAD_DISC_EXCL_TAX - discount_amount).toFixed(2));
        $('#EXTRA_CHARGE').val(parseFloat(charged_amount).toFixed(2));
        $('#ADJUSTMENT_AMOUNT').val(parseFloat(adjustment_amount).toFixed(2));
        $("#TOTAL_TAX_SUM").text(TOTAL_TAX_SUM.toFixed(2));
        $("#TOTAL_TAX_SUM1").val(TOTAL_TAX_SUM.toFixed(2));
        $("#TOTAL_AMOUNT_SUM").text(TOTAL_AMOUNT_SUM.toFixed(2));
        $("#GrandTotalAmount").val(GrandTotal.toFixed(2));
        $("#GRAND_TOTAL_BTN").text(GrandTotal.toFixed(2));
        $("#totalAmountX").text(GrandTotal.toFixed(2));
        $("#ROUND_OFF").val(RoundOff);
        $("#SUM_PROFIT_AMOUNT").text(TOTAL_AMOUNT_SUM.toFixed(2));
        $("#PROFIT_AMOUNT_SUM").text(PROFIT_AMOUNT_SUM.toFixed(2));
        $("#totalItem").text(dataArrayInvoiceItem.length);
        $("#totalItemLabel").text("Total (" + dataArrayInvoiceItem.length + ")");

        grand_total = GrandTotal.toFixed(2);
        renderLoyaltyPreview();



    };

    const roundLoyaltyPoints = (points, rule) => {
        points = parseFloat(points || 0);
        if (rule === 'CEIL') {
            return Math.ceil(points);
        }
        if (rule === 'ROUND') {
            return Math.round(points);
        }
        return Math.floor(points);
    };

    const estimateLoyaltyEarn = (projectedTotal) => {
        if (!loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1 || parseInt(loyalty_settings.EARN_ON_SALE || 0, 10) !== 1) {
            return 0;
        }
        if (projectedTotal < parseFloat(loyalty_settings.MIN_BILL_FOR_EARNING || 0)) {
            return 0;
        }
        if (parseInt(loyalty_settings.EXCLUDE_DISCOUNTED_BILLS || 0, 10) === 1 && parseFloat(discount_amount || 0) > 0) {
            return 0;
        }
        let rawPoints = 0;
        const pointsPerAmount = parseFloat(loyalty_settings.POINTS_PER_AMOUNT || 0);
        const amountPerPoint = parseFloat(loyalty_settings.AMOUNT_PER_POINT || 0);
        if (pointsPerAmount > 0) {
            rawPoints = projectedTotal * pointsPerAmount;
        } else if (amountPerPoint > 0) {
            rawPoints = projectedTotal / amountPerPoint;
        }
        return Math.max(0, roundLoyaltyPoints(rawPoints, loyalty_settings.ROUNDING_RULE || 'FLOOR'));
    };

    const renderLoyaltyPreview = () => {
        const baseGrandTotal = parseFloat(grand_total || 0);
        const projectedTotal = Math.max(0, Math.round(Math.max(0, baseGrandTotal - parseFloat(loyalty_redeem_value || 0))));
        $("#LOYALTY_AVAILABLE_POINTS").text(parseInt(loyalty_available_points || 0, 10));
        $("#PAYMENT_LOYALTY_AVAILABLE_POINTS").text(parseInt(loyalty_available_points || 0, 10));
        $("#PAYMENT_LOYALTY_APPROVED_POINTS").text(parseInt(loyalty_approved_points || 0, 10));
        $("#PAYMENT_LOYALTY_REDEEM_VALUE").text(parseFloat(loyalty_redeem_value || 0).toFixed(2));
        $("#PAYMENT_LOYALTY_PROJECTED_TOTAL").val(projectedTotal.toFixed(2));
        $("#PAYMENT_LOYALTY_EARN_PREVIEW").text(estimateLoyaltyEarn(projectedTotal));
        $("#REQUESTED_POINTS").val(parseInt(requested_loyalty_points || 0, 10));
        if (!loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1) {
            $("#PAYMENT_LOYALTY_STATUS").removeClass('bg-success bg-warning').addClass('bg-info').text('Disabled');
        } else if (parseInt(loyalty_approved_points || 0, 10) > 0) {
            $("#PAYMENT_LOYALTY_STATUS").removeClass('bg-info bg-warning').addClass('bg-success').text(`Tier ${loyalty_tier || 'NEW'}`);
        } else {
            $("#PAYMENT_LOYALTY_STATUS").removeClass('bg-info bg-success').addClass('bg-warning').text(`Tier ${loyalty_tier || 'NEW'}`);
        }
    };

    const loadLoyaltyCustomerState = () => {
        if (!ledger_id || parseInt(ledger_id, 10) <= 0) {
            loyalty_settings = null;
            loyalty_available_points = 0;
            loyalty_approved_points = 0;
            loyalty_redeem_value = 0;
            loyalty_tier = "NEW";
            renderLoyaltyPreview();
            return;
        }
        $.ajax({
            url: '/api/loyalty/get_customer_balance',
            type: 'POST',
            data: {CUSTOMER_LEDGER_ID: ledger_id},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS, 10) > 0 && json.RS) {
                    loyalty_settings = json.RS.SETTINGS || null;
                    loyalty_available_points = parseInt(json.RS.LOYALTY_POINTS || 0, 10);
                    loyalty_tier = json.RS.CURRENT_TIER || "NEW";
                } else {
                    loyalty_settings = null;
                    loyalty_available_points = 0;
                    loyalty_tier = "NEW";
                }
                refreshLoyaltyPreview();
            },
            error: () => {
                loyalty_settings = null;
                loyalty_available_points = 0;
                loyalty_approved_points = 0;
                loyalty_redeem_value = 0;
                loyalty_tier = "NEW";
                renderLoyaltyPreview();
            }
        });
    };

    const refreshLoyaltyPreview = () => {
        loyalty_approved_points = 0;
        loyalty_redeem_value = 0;
        if (!ledger_id || parseInt(ledger_id, 10) <= 0 || !loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1) {
            renderLoyaltyPreview();
            return;
        }
        $.ajax({
            url: '/api/loyalty/preview_redemption',
            type: 'POST',
            data: {
                CUSTOMER_LEDGER_ID: ledger_id,
                BILL_AMOUNT: parseFloat(TOTAL_AMOUNT_SUM || 0) + parseFloat(charged_amount || 0),
                REQUESTED_POINTS: parseInt(requested_loyalty_points || 0, 10)
            },
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                if (parseInt(json.SUCCESS, 10) > 0 && json.RS) {
                    loyalty_available_points = parseInt(json.RS.AVAILABLE_POINTS || 0, 10);
                    loyalty_approved_points = parseInt(json.RS.APPROVED_POINTS || 0, 10);
                    loyalty_redeem_value = parseFloat(json.RS.REDEEM_VALUE || 0);
                }
                renderLoyaltyPreview();
            },
            error: () => {
                loyalty_approved_points = 0;
                loyalty_redeem_value = 0;
                renderLoyaltyPreview();
            }
        });
    };
    const chnageSearchItemName = () => {
        let search_item_id = $("#item_name_search").val();
        const foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(search_item_id));
        if (foundItem) {
            initItemData(foundItem);
            QNTY = 1;
            $('#QNTY').val(QNTY);
            $('#ITEM_NAME').val(ITEM_NAME);
            $('#DESCRIPTION').val(DESCRIPTION);
            $('#TREAD_DISC_PERCENTAGE').val("0.00");
            if (inclusive) {
                PRICE = DEFAULT_SALE_UNIT === ALT_UNIT ? parseFloat(foundItem.PRICE_WITH_TAX_SU) : parseFloat(foundItem.PRICE_WITH_TAX);
            } else {
                PRICE = DEFAULT_SALE_UNIT === ALT_UNIT ? parseFloat(foundItem.PRICE_WITHOUT_TAX_SU) : parseFloat(foundItem.PRICE_WITHOUT_TAX);
            }

            $('#PRICE').val(parseFloat(PRICE).toFixed(2));
            let salesUnit = foundItem.DEFAULT_SALE_UNIT || '';
            if (salesUnit === '') {
                QNTY_UNIT = foundItem.UNIT;
                let dropdown = $('select[name="UNIT"]');
                dropdown.empty();
                dropdown.append(`<option value="${foundItem.UNIT}">${foundItem.UNIT}</option>`);
                dropdown.append(`<option value="${foundItem.ALT_UNIT}">${foundItem.ALT_UNIT}</option>`);
            } else {
                let unit = foundItem.UNIT;
                let altUnit = foundItem.ALT_UNIT;
                if (salesUnit === unit) {
                    QNTY_UNIT = unit;
                    $('select[name="UNIT"]').val(unit);
                } else if (salesUnit === altUnit) {
                    QNTY_UNIT = altUnit;
                    $('select[name="UNIT"]').val(altUnit);
                }
            }

            // Show the offcanvas
            $("#create_update_invoice_item_offcanvas").offcanvas('show');
            // Listen for the 'shown.bs.offcanvas' event to focus on #QNTY
            $('#create_update_invoice_item_offcanvas').on('shown.bs.offcanvas', function () {
                $('#QNTY').focus();
            });
            $('#tax_label').html(TAX_TYPE + " (<strong>" + TAX_PERCENTAGE + "</strong>%)");
            $('#tax_ui').toggle(parseInt(TAX_PERCENTAGE) > 0);
            $('#cess_label').html("(<strong>" + CESS_PERCENTAGE + "</strong>%)");
            $('#cess_ui').toggle(parseInt(CESS_PERCENTAGE) > 0);
            SunUnitValue = parseInt(foundItem.SUB_UNIT_VALUE);
            ItemCode = foundItem.ID;
            itemPrice = parseFloat(foundItem.SELLING_PRICE_ALT_UNIT);
            discount = parseFloat(foundItem.MAX_WS_DISC);
            Calclute();
        }
    };
    const load_ledger_master_list = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_sales_ledger",
                type: "GET",
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            if (json.SUCCESS > 0) {
                ledgerMasterList = json.RS;
                updateLedgerNameOption();
            }
        } catch (error) {
            console.error("Error loading ledger master list:", error);
        }
    };
    const updateLedgerNameOption = () => {
        selectizeLedgerName.clearOptions();
        ledgerMasterList.forEach(item => {
            selectizeLedgerName.addOption({value: item.ID, text: item.LEDGER_NAME});
        });
        selectizeLedgerName.setValue(ledger_id);
    };
    const load_item_master_list = async (searchQuery) => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_search_item_master",
                type: "POST",
                data: {SEARCH_ITEM_NAME: searchQuery},
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = JSON.parse(resp);
            if (json.SUCCESS > 0) {
                const newResults = json.RS.filter(newItem =>
                    !searchItemMasterList.some(existingItem => existingItem.ID === newItem.ID)
                );
                searchItemMasterList = [...searchItemMasterList, ...newResults];
                updateItemNameOption(searchItemMasterList);
            }
        } catch (error) {
            console.error("Error loading item master list:", error);
        }
    };
    const updateItemNameOption = (items) => {
        selectizeItemNameSearch.clearOptions();
        items.forEach(item => {
            selectizeItemNameSearch.addOption({value: item.ID, text: item.ITEM_NAME + " | Price. " + item.PRICE_WITH_TAX + " | Stock " + item.CLOSING_STOCK});
        });
        selectizeItemNameSearch.refreshOptions(false);
    };
    const initItemData = (foundItem) => {
        ITEM_NAME = foundItem.ITEM_NAME;
        ITEM_ID = foundItem.INV_ID;
        PRICING_ID = foundItem.PRICING_ID;
        ITEM_CODE = foundItem.ITEM_CODE;
        GROUP_ID = foundItem.GROUP_ID;
        GROUP_NAME = foundItem.GROUP_NAME;
        PACKING_UNIT = foundItem.PACKING_UNIT;
        PACKING = foundItem.PACKING;
        DESCRIPTION = foundItem.DESCRIPTION;
        CATEGORY_ID = foundItem.CATEGORY_ID;
        CATEGORY_NAME = foundItem.CATEGORY_NAME;
        BRAND_ID = foundItem.BRAND_ID;
        BRAND_NAME = foundItem.BRAND_NAME;
        BATCH_NO = foundItem.BATCH_NO;
        GODOWN_ID = foundItem.GODOWN_ID;
        SIZE = foundItem.SIZE;
        COLOR = foundItem.COLOR;
        UNIT = foundItem.UNIT;
        EXP_DATE = foundItem.EXP_DATE;
        HSN_CODE = foundItem.HSN_CODE;
        ALT_UNIT = foundItem.ALT_UNIT;
        UNIT_CONVERSION = foundItem.UNIT_CONVERSION;
        UNIT_DECIMAL_SCALE = foundItem.UNIT_DECIMAL_SCALE === "" ? 0 : foundItem.UNIT_DECIMAL_SCALE;
        DEFAULT_SALE_UNIT = foundItem.DEFAULT_SALE_UNIT;
        TAX_TYPE = foundItem.TAX_TYPE;
        TAX_PERCENTAGE = TAX_TYPE === "GST" ? parseFloat(foundItem.GST_PERCENTAGE) : parseFloat(foundItem.VAT_PERCENTAGE);
        CESS_PERCENTAGE = parseFloat(foundItem.CESS_PERCENTAGE);
        GST_PERCENTAGE = foundItem.GST_PERCENTAGE;
        VAT_TAX_PERCENTAGE = foundItem.VAT_PERCENTAGE;
        TAX_CLASS = foundItem.TAX_CLASS;
        COST_WITH_TAX = foundItem.COST_WITH_TAX;
        COST_WITH_TAX_SU = foundItem.COST_WITH_TAX_SU;
        COST_WITHOUT_TAX = foundItem.COST_WITHOUT_TAX;
        COST_WITHOUT_TAX_SU = foundItem.COST_WITHOUT_TAX_SU;
        PRICE_WITH_TAX = foundItem.PRICE_WITH_TAX;
        PRICE_WITH_TAX_SU = foundItem.PRICE_WITH_TAX_SU;
        PRICE_WITHOUT_TAX = foundItem.PRICE_WITHOUT_TAX;
        PRICE_WITHOUT_TAX_SU = foundItem.PRICE_WITHOUT_TAX_SU;
        MRP = foundItem.MRP;
        MRP_SU = foundItem.MRP_SU;
    };
    const Calclute = () => {
        // Ensure all quantities are parsed as integers
        QNTYX = parseInt(QNTY) + parseInt(NEW_QNTY);
        if (inclusive) {
            if (QNTY_UNIT === UNIT) {
                qnty_in_alt_unit = QNTYX * UNIT_CONVERSION;
                TOTAL_PRICE = PRICE * QNTYX;
                COST = COST_WITH_TAX;
                COST_INCL_TAX = COST_WITH_TAX;
                COST_EXCL_TAX = COST_WITHOUT_TAX;
            } else if (QNTY_UNIT === ALT_UNIT) {
                qnty_in_alt_unit = QNTYX;
                TOTAL_PRICE = PRICE * QNTYX;
                COST = COST_WITH_TAX_SU;
                COST_INCL_TAX = COST_WITH_TAX_SU;
                COST_EXCL_TAX = COST_WITHOUT_TAX_SU;
                MRP = MRP_SU;
            }
        }

        // Calculate Tax and CESS before discount
        TAX_AMOUNT1 = PRICE * (TAX_PERCENTAGE / 100);
        CESS_AMOUNT1 = PRICE * (CESS_PERCENTAGE / 100);
        // Calculate Price Excluding Tax (before discounts)
        PRICE_INCL_TAX = PRICE;
        PRICE_EXCL_TAX = PRICE / (1 + (TAX_PERCENTAGE / 100));
        // Calculate Trade Discount (before tax application)
        TREAD_DISC_AMOUNT = PRICE_EXCL_TAX * (TREAD_DISC_PERCENTAGE / 100);
        TREAD_DISCOUNTED_PRICE = PRICE_EXCL_TAX - TREAD_DISC_AMOUNT;
        TREAD_DISCOUNTED_PRICE_EX = PRICE - TREAD_DISC_AMOUNT;
        // Apply Trade Discount on Taxable Amount
        TAX_AMOUNT2 = TREAD_DISCOUNTED_PRICE * (TAX_PERCENTAGE / 100);
        CESS_AMOUNT2 = TREAD_DISCOUNTED_PRICE * (CESS_PERCENTAGE / 100);
        // Calculate Total Discount for Trade
        TOTAL_TREAD_DISC = TREAD_DISC_AMOUNT * QNTYX;
        TREAD_DISCOUNTED_PRICE_INCL_TAX = TREAD_DISCOUNTED_PRICE + TAX_AMOUNT2 + CESS_AMOUNT2;
        TREAD_DISCOUNTED_PRICE_EXCL_TAX = TREAD_DISCOUNTED_PRICE;
        TOTAL_TREAD_DISC_INCL_TAX = TREAD_DISCOUNTED_PRICE_INCL_TAX * QNTYX;
        TOTAL_TREAD_DISC_EXCL_TAX = TREAD_DISCOUNTED_PRICE_EXCL_TAX * QNTYX;
        // Apply Cash Discount after Trade Discount
        CASH_DISC_AMOUNT = TREAD_DISCOUNTED_PRICE * (CASH_DISC_PERCENTAGE / 100);
        DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE - CASH_DISC_AMOUNT;
        // Calculate Tax and Cess after Cash Discount
        TAX_AMOUNT = DISCOUNTED_PRICE * (TAX_PERCENTAGE / 100);
        CESS_AMOUNT = DISCOUNTED_PRICE * (CESS_PERCENTAGE / 100);
        // Final Price after applying both Trade and Cash Discounts
        DISC_PRICE_INCL_TAX = DISCOUNTED_PRICE + TAX_AMOUNT + CESS_AMOUNT;
        DISC_PRICE_EXCL_TAX = DISCOUNTED_PRICE;
        // Calculate Total Cash Discount (including and excluding taxes)
        TOTAL_CASH_DISC = CASH_DISC_AMOUNT * QNTYX;
        TOTAL_CASH_DISC_INCL_TAX = DISC_PRICE_INCL_TAX * QNTYX;
        TOTAL_CASH_DISC_EXCL_TAX = DISC_PRICE_EXCL_TAX * QNTYX;
        // Calculate Item Totals (with/without tax)
        ITEM_TOTAL = PRICE * QNTYX;
        ITEM_TOTAL_INCL_TAX = PRICE_INCL_TAX * QNTYX;
        ITEM_TOTAL_EXCL_TAX = PRICE_EXCL_TAX * QNTYX;
        MRP_TOTAL = MRP * QNTYX; // Assuming MRP is based on quantity

        BILLED_AMOUNT = PRICE * QNTYX;
        BILLED_AMOUNT_INCL_TAX = PRICE_INCL_TAX * QNTYX;
        BILLED_AMOUNT_EXCL_TAX = PRICE_EXCL_TAX * QNTYX;

        console.log("→ Calculated PRICE_INCL_TAX:", PRICE_INCL_TAX);
        console.log("→ Calculated QNTYX:", QNTYX);
        console.log("→ Calculated BILLED_AMOUNT_INCL_TAX:", BILLED_AMOUNT_INCL_TAX);


        TOTAL_TAX_AMOUNT = TAX_AMOUNT * QNTYX;
        TOTAL_CESS_AMOUNT = CESS_AMOUNT * QNTYX;
        TOTAL_TAX = TOTAL_TAX_AMOUNT + TOTAL_CESS_AMOUNT;
        // Final Total Amount after applying all discounts
        TOTAL_AMOUNT = DISC_PRICE_INCL_TAX * QNTYX;
        TOTAL_AMOUNT_INCL_TAX = DISC_PRICE_INCL_TAX * QNTYX;
        TOTAL_AMOUNT_EXCL_TAX = DISC_PRICE_EXCL_TAX * QNTYX;
        // Totals with discount (trade + cash)
        TOTAL_DISC_AMOUNT = TOTAL_TREAD_DISC + TOTAL_CASH_DISC;
        // Cost Calculation (including/excluding tax)
        COST_TOTAL = COST * QNTYX;
        COST_TOTAL_INCL_TAX = COST_INCL_TAX * QNTYX;
        COST_TOTAL_EXCL_TAX = COST_EXCL_TAX * QNTYX;
        // Profit & Margin Calculation
        PROFIT_AMOUNT = ITEM_TOTAL_EXCL_TAX - COST_TOTAL_EXCL_TAX;
        MARGIN_PERCENTAGE = (PROFIT_AMOUNT / ITEM_TOTAL_EXCL_TAX) * 100;
        MARKUP_PERCENTAGE = (PROFIT_AMOUNT / COST_TOTAL_EXCL_TAX) * 100;
        // Update UI with final calculated values
        $('#PRICE_EXCL_TAX').text(parseFloat(PRICE_EXCL_TAX).toFixed(2));
        $('#SUB_TOTAL').text(parseFloat(ITEM_TOTAL_EXCL_TAX).toFixed(2));
        $('#ITEM_DISCOUNT').text(parseFloat(TOTAL_TREAD_DISC).toFixed(2));
        $('#TAXALBE_AMOUNT').text(parseFloat(PRICE_EXCL_TAX - TOTAL_TREAD_DISC).toFixed(2));
        $('#TAX_AMOUNT').text(parseFloat(TAX_AMOUNT + CESS_AMOUNT).toFixed(2));
        $('#GRAND_TOTAL').text(parseFloat(TOTAL_AMOUNT_INCL_TAX).toFixed(2));
        $('#EXTRA_CHARGE').val(parseFloat(charged_amount).toFixed(2));
        $('#ADJUSTMENT_AMOUNT').val(parseFloat(adjustment_amount).toFixed(2));
        $('#TREAD_DISC_AMOUNT').val(parseFloat(TREAD_DISC_AMOUNT).toFixed(2));
        $('#TF_GRAND_TOTAL').val(parseFloat((TOTAL_AMOUNT_INCL_TAX + charged_amount) - adjustment_amount).toFixed(2));
    };
    const getFirstSecondOfDate = (dateString) => {
        var parts = dateString.split('-'); // Split the string into [day, month, year]
        var year = parseInt(parts[2], 10);
        var month = parseInt(parts[1], 10) - 1; // Month is 0-indexed
        var day = parseInt(parts[0], 10);
        var date = new Date(year, month, day, 0, 0, 1);
        return Math.floor(date.getTime() / 1000); // Convert to seconds
    };
    const getCurrentTimeInSeconds = () => {
        return Math.floor(Date.now() / 1000);
    };
    
    
    const deleteBtnClick = (itemId) => {
        const existingItemIndex = dataArrayInvoiceItem.findIndex(item => parseInt(item.PRICING_ID) === parseInt(itemId));
        var item = null;
        if (existingItemIndex !== -1) {
            item = dataArrayInvoiceItem[existingItemIndex];
            console.log('Found item:', item);
        } else {
            console.log('No item found with PRICING_ID:', itemId);
            return;
        }

        const itemdata = dataArrayInvoiceItem.find(itemx => parseInt(itemx.PRICING_ID) === parseInt(itemId)) || null;
        
    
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
                    var serverUrl = '/api/sale_save/sale_item_delete';
                    $.ajax({
                        url: serverUrl,
                        type: 'POST',
                        data: JSON.stringify(itemdata),
                        contentType: 'application/json',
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
                                dataArrayInvoiceItem.splice(existingItemIndex, 1);
                                Swal.fire({
                                    icon: "success",
                                    title: "Deleted!",
                                    text: "The item has been deleted.",
                                    customClass: {
                                        confirmButton: "btn btn-success"
                                    }
                                });
                                populateInvoiceTable();
                            } else {
                                Swal.fire({
                                    icon: "error",
                                    title: "Error",
                                    text: "There was an issue deleting the item.",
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
                                text: "There was an issue deleting the item.",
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

    const editBtnClick = (item_id) => {
        let data = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(item_id));
        if (!data) {
            $.ajax({
                url: "/api/sale_save/get_product_id_by_id/" + item_id,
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
                        searchItemMasterList.push(json.RS);
                        updateItemNameOption(searchItemMasterList);
                        proceedWithEdit(success);
                    }
                }
            });
        } else {
            proceedWithEdit(data.ID);
        }
    };

    const proceedWithEdit = (itemId) => {
        const existingItemIndex = dataArrayInvoiceItem.findIndex(item => parseInt(item.PRICING_ID) === parseInt(itemId));
        var item = null;
        if (existingItemIndex !== -1) {
            item = dataArrayInvoiceItem[existingItemIndex];
            console.log('Found item:', item);
        } else {
            console.log('No item found with PRICING_ID:', itemId);
            return;
        }

        const itemdata = searchItemMasterList.find(itemx => parseInt(itemx.ID) === parseInt(item.PRICING_ID)) || null;
        $("#ITEM_NAME").val(item.ITEM_NAME);
        $("#DESCRIPTION").val(item.DESCRIPTION);
        // Show the offcanvas
        $("#create_update_invoice_item_offcanvas").offcanvas('show');
        // Listen for the 'shown.bs.offcanvas' event to focus on #QNTY
        $('#create_update_invoice_item_offcanvas').on('shown.bs.offcanvas', function () {
            $('#QNTY').focus();
        });
        selectizeItemNameSearch.setValue(item.PRICING_ID);
        console.log('itemdata', itemdata);
        initItemData(itemdata);
        QNTY_UNIT = item.QNTY_UNIT;
        PRICE = item.PRICE;
        TREAD_DISC_PERCENTAGE = item.TREAD_DISC_PERCENTAGE;
        DESCRIPTION = item.DESCRIPTION;
        QNTY = item.QNTY;
        NEW_QNTY = 0;
        const dropdown = $('select[name="UNIT"]');
        dropdown.empty();
        if (itemdata) {
            dropdown.append(`<option value="${itemdata.UNIT}">${itemdata.UNIT}</option>`);
            if (itemdata.ALT_UNIT) {
                dropdown.append(`<option value="${itemdata.ALT_UNIT}">${itemdata.ALT_UNIT}</option>`);
            }
        }

        dropdown.val(QNTY_UNIT);
        Calclute();
        ItemCode = itemId;
        $("#QNTY").val(item.QNTY);
        $("#PRICE").val(parseFloat(item.PRICE).toFixed(2));
        $("#DESCRIPTION").val(item.DESCRIPTION);
        $("#TREAD_DISC_PERCENTAGE").val(parseFloat(item.TREAD_DISC_PERCENTAGE).toFixed(2));
        $("#QNTY").focus();
    };

    const new_ledger_create_from_open = () => {
        $(document).on("click", "#add_ledger_btn", () => {
            $("#create_ledger_offcanvas").offcanvas("show");
        });
    };
    const recived_payment = () => {
        $(document).on("click", "#recived_payment", () => {

            if (masterId > 0) {
                $("#payment-cash").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#CLIENT_PHONE").focus();
                    $("#CLIENT_PHONE").val(master.BUYER_PHONE_NO);
                    $("#CLIENT_NAME").val(master.BUYER_NAME);
                    $("#RECEIPT_TO_CASH").val(master.RECEIPT_TO_CASH);
                    $("#RECEIPT_TO_BANK").val(master.RECEIPT_TO_BANK);
                    refreshLoyaltyPreview();
                }).modal("show");
            }
        });
    };
    const shipping_details = () => {
        $(document).on("click", "#shipping_details", () => {
            if (masterId > 0) {
                $("#Shipign_Details").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#BUYER_NAME").focus();
                    $("#BUYER_NAME").val(master.BUYER_NAME);
                    $("#BUYER_PHONE_NO").val(master.BUYER_PHONE_NO);
                    $("#BUYER_GSTN").val(master.BUYER_GSTN);
                    $("#DELIVERY_ADDRESS").val(master.DELIVERY_ADDRESS);
                    $("#DELIVERY_MODE").val(master.DELIVERY_MODE);
                    $("#DELIVERY_NOTE").val(master.DELIVERY_NOTE);
                }).modal("show");
            }
        });
    };

    const Extra_Details = () => {
        $(document).on("click", "#Extra_Details_btn", () => {

            if (masterId > 0) {

                $("#Extra_Details").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#ORDER_NO").val(master.ORDER_NO);
                    $("#ORDER_DATE").val(master.ORDER_DATE);
                    $("#ORDER_REFF").val(master.ORDER_REFF);
                    $("#ORDER_NO").focus();
                }).modal("show");
            }
        });
    };

    const submit_new_ledger_form = async () => {
        $(document).on("click", "#submitledgerbutton", async (e) => {
            try {
                e.preventDefault();
                $("#submitledgerbutton").prop('disabled', true);
                if (checkIsEmpty("#N_LEDGER_NAME")) {
                    toastr.error("Customer name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                    $("#submitledgerbutton").prop('disabled', false);
                    return;
                }

                const response = await $.ajax({
                    url: "/api/ledger/create",
                    type: "POST",
                    data: $("#new_ledger_form").serialize(),
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                const json = JSON.parse(response);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    $("#new_ledger_form")[0].reset();
                    $("#create_ledger_offcanvas").offcanvas("hide");
                    toastr.success("Customer created successfully!");
                    ledger_id = success;
                    await load_ledger_master_list();
                } else {
                    toastr.error(json.MESSAGE || "Failed to create ledger");
                }
            } catch (error) {
                console.error("Error submitting ledger form:", error);
                toastr.error("An error occurred while submitting the form");
            } finally {
                $("#submitledgerbutton").prop('disabled', false);
            }
        });
    };
    const updateDiscount = () => {
        $("#CASH_DISC_PERCENTAGE_ID").val(masterId);
        $.ajax({
            url: "/api/sale_save/update_discount_p",
            type: "POST",
            data: $('#discountp_form').serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    toastr.success("Discount updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update discount. Please try again.");
                }
            },
            error: () => {
                toastr.error("An error occurred while updating. Please try again.");
            }
        });
    };
    const updateDiscountAmount = () => {
        $("#CASH_DISC_PERCENTAGE_ID").val(masterId);
        $.ajax({
            url: "/api/sale_save/update_discount_amount",
            type: "POST",
            data: $('#discountp_form').serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    toastr.success("Discount updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update discount. Please try again.");
                }
            },
            error: () => {
                toastr.error("An error occurred while updating. Please try again.");
            }
        });
    };
    const updateExtraCharged = () => {
        $("#EXTRA_CHARGE_ID").val(masterId);
        $.ajax({
            url: '/api/sale_save/update_amount',
            type: 'POST',
            data: $('#extra_charged_form').serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    toastr.success("Extra Charge updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update extra charge. Please try again.");
                }
            },
            error: function () {
                toastr.error("An error occurred while updating. Please try again.");
            }
        });
    };
    const updateAdjustment = () => {
        $("#ADJUSTMENT_ID").val(masterId);
        $.ajax({
            url: '/api/sale_save/update_amount',
            type: 'POST',
            data: $('#adjustment_form').serialize(),
            contentType: 'application/x-www-form-urlencoded',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                const json = JSON.parse(resp);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    toastr.success("Adjustment updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update adjustment. Please try again.");
                }
            },
            error: function () {
                toastr.error("An error occurred while updating. Please try again.");
            }
        });
    };
    
    
    const focusItemSearch = () => {
        setTimeout(() => {
            if (selectizeItemNameSearch && selectizeItemNameSearch.focus) {
                selectizeItemNameSearch.focus();
            } else {
                // Fallback: focus on the selectized input directly
                $('#item_name_search-selectized').focus();
            }
        }, 500);
    };

    function processItemCodeScan(item_array) {
        const foundItem = item_array;

        initItemData(foundItem);
        // Default quantity
        QNTY = 1;
        QNTY_UNIT = foundItem.ALT_UNIT;
        UNIT = foundItem.UNIT;
        ALT_UNIT = foundItem.ALT_UNIT;
        PRICE = foundItem.PRICE_WITH_TAX_SU;
        COST = foundItem.COST_WITH_TAX_SU;
        COST_INCL_TAX = foundItem.COST_WITH_TAX_SU;
        COST_EXCL_TAX = foundItem.COST_WITHOUT_TAX_SU;
        TREAD_DISC_PERCENTAGE = 0;
        TAX_PERCENTAGE = foundItem.TAX_PERCENTAGE;
        CESS_PERCENTAGE = foundItem.CESS_PERCENTAGE;
        GST_PERCENTAGE = foundItem.GST_PERCENTAGE;
        VAT_TAX_PERCENTAGE = foundItem.VAT_PERCENTAGE;
        TAX_CLASS = foundItem.TAX_CLASS;
        TAX_TYPE = foundItem.TAX_TYPE;

        console.log("CESS_PERCENTAGE " + CESS_PERCENTAGE);

        const existingItemIndex = dataArrayInvoiceItem.findIndex(item => item.PRICING_ID === foundItem.ID);
        if (existingItemIndex !== -1) {
            const existingItem = dataArrayInvoiceItem[existingItemIndex];
            QNTY = parseInt(existingItem.QNTY) + 1;
            Calclute(); // Assuming this is your total recalculation function
            updateInvoiceItem(foundItem); // This should include updated QNTY if needed
        } else {
            Calclute();
            let newItem = createNewItem(foundItem);
            dataArrayInvoiceItem.push(newItem);
            sendInvoiceDataToServer(dataArrayInvoiceItem.length - 1);
        }
        populateInvoiceTable();
    }

    function updateCashAndTotal() {
        $(".quick-cash input[type='radio']").on("click", function () {
            const $label = $(this).next("label");
            const addAmount = parseFloat($label.text()) || 0;

            // Update Received Cash
            const $cashField = $("#RECEIPT_TO_CASH");
            const currentCash = parseFloat($cashField.val()) || 0;
            const newCash = currentCash + addAmount;
            $cashField.val(newCash.toFixed(2));

            // Calculate total (Cash + Bank)
            const currentBank = parseFloat($("#RECEIPT_TO_BANK").val()) || 0;
            const total = newCash + currentBank;

            // Update Paying Total
            $("label:contains('Paying Total')")
                    .closest(".mb-3")
                    .find("input.form-control")
                    .val(total.toFixed(2));

            // Update Change Coin if element exists
            if ($("#CHANGE_COIN").length) {
                const change = grand_total > 0 ? grand_total - total : 0;
                $("#CHANGE_COIN").val(Math.abs(change.toFixed(2)));
            }
        });
    }


    function Reciept() {
        $("#rSubmit").click(function (event) {
            event.preventDefault();
            $("#PAYMENT_REQUESTED_POINTS").val(parseInt(requested_loyalty_points || 0, 10));
            var serverUrl = '/api/sale_save/receipt_on_sale/' + masterId;
            $.ajax({
                type: 'POST',
                url: serverUrl,
                data: $("#recept").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (resp) {
                    const json = JSON.parse(resp);
                    const success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Recipt updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#payment-cash').modal('hide');
                    } else {
                        toastr.error("Failed to update adjustment. Please try again.");
                    }
                },
                error: function (xhr, status, error) {
                    if (xhr.status === 0 && xhr.statusText === 'error' && error === 'ERR_INTERNET_DISCONNECTED') {
                        // Handle internet disconnected error
                        alert('Internet connection lost. Please check your connection and try again.');
                    } else {
                        // Handle other errors
                        console.error('An error occurred:', error);
                    }
                }
            });

        });
    }


    function shipping_Submit() {
        $("#shipping_Submit").click(function (event) {
            event.preventDefault();
            var serverUrl = '/api/sale_save/update_data/' + masterId;
            $.ajax({
                type: 'POST',
                url: serverUrl,
                data: $("#shipping").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    const json = JSON.parse(response);
                    const success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Adjustment updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#Shipign_Details').modal('hide');
                    } else {
                        toastr.error("Failed to update adjustment. Please try again.");
                    }
                },
                error: function (xhr, status, error) {
                    if (xhr.status === 0 && xhr.statusText === 'error' && error === 'ERR_INTERNET_DISCONNECTED') {
                        // Handle internet disconnected error
                        alert('Internet connection lost. Please check your connection and try again.');
                    } else {
                        // Handle other errors
                        console.error('An error occurred:', error);
                    }
                }
            });

        });
    }



    function extra_Submit() {
        $("#extra_Submit").click(function (event) {
            event.preventDefault();
            var serverUrl = '/api/sale_save/update_data/' + masterId;
            $.ajax({
                type: 'POST',
                url: serverUrl,
                data: $("#extra_details_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                     $('#Extra_Details').modal('hide');
                    const json = JSON.parse(response);
                    const success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        toastr.success("Adjustment updated successfully!");
                        master = json.RS;
                        set_master_data();
                    } else {
                        toastr.error("Failed to update adjustment. Please try again.");
                    }
                },
                error: function (xhr, status, error) {
                    if (xhr.status === 0 && xhr.statusText === 'error' && error === 'ERR_INTERNET_DISCONNECTED') {
                        // Handle internet disconnected error
                        alert('Internet connection lost. Please check your connection and try again.');
                    } else {
                        // Handle other errors
                        console.error('An error occurred:', error);
                    }
                }
            });

        });
    }


    const changeLedgerName = () => {
        let id = $("#ledger_name").val();
        if (checkIsEmpty("#ledger_name")) {
            return;
        }
        let found_ledger = ledgerMasterList.find(ledger => parseInt(ledger.ID) === parseInt(id));
        if (found_ledger) {
            ledger_id = found_ledger.ID;
            ledgerName = found_ledger.LEDGER_NAME;
            requested_loyalty_points = 0;
            loadLoyaltyCustomerState();

            if (masterId > 0) {
                $.ajax({
                    url: "/api/sale_save/change_ledger",
                    type: "POST",
                    data: {MASTER_ID: masterId, LEDGER_ID: found_ledger.ID, LEDGER_NAME: found_ledger.LEDGER_NAME, VOUCHER_GROUP: found_ledger.PARENT_GROUP_ID},
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now(),
                        'contentType': 'application/json'
                    },
                    success: (resp) => {
                        toastr.success("Ledger Changed updated successfully!");
                    }
                });
            }
        }
    };



    function changedate() {
        const dateValue = $("#LONGDATE").val();

        if (!dateValue) {
            console.error("Invalid date");
            return;
        }

        $.ajax({
            url: '/api/sale_save/change_date',
            type: 'POST',
            data: {
                "ID": masterId,
                "DATE": getFirstSecondOfDate(dateValue)
            },
            contentType: 'application/x-www-form-urlencoded',
            headers: {
                'Authorization': `Bearer ${'<?= Session::getAppKey() ?>'}`,
                'mid': `${'<?= Session::getCompanyId() ?>'}`,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (response) {
                toastr.success("Invoice Date updated successfully!");
            },
            error: function (xhr, status, error) {
                console.error('Error updating date:', xhr.responseText || error);
            }
        });
    }


    function change_invoice_no() {
        const dateValue = $("#voucherNo").val();

        if (!dateValue) {
            console.error("Invalid date");
            return;
        }

        $.ajax({
            url: '/api/sale_save/change_voucher_no/' + masterId,
            type: 'POST',
            data: {
                "VOUCHER_NO": dateValue
            },
            contentType: 'application/x-www-form-urlencoded',
            headers: {
                'Authorization': `Bearer ${'<?= Session::getAppKey() ?>'}`,
                'mid': `${'<?= Session::getCompanyId() ?>'}`,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (response) {
                        toastr.success("Invoice No updated successfully!");
            },
            error: function (xhr, status, error) {
                console.error('Error updating date:', xhr.responseText || error);
            }
        });
    }

    const printInvoice = (id) => {
        if (masterId > 0) {
            window.open('/print_action/sale/<?= Session::getCompanyUUID() ?>/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
        }
    }

    const pdfInvoice = (id) => {
        if (masterId > 0) {
            window.open('/print_action/invoice_pdf/<?= Session::getCompanyUUID() ?>/A4/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
        }
    }


    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
            if (masterId > 0) {
                e.preventDefault();
                window.open('/print_action/sale/<?= Session::getCompanyUUID() ?>/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
            }
        }
    });

</script>

