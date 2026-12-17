<?php
$master = $data["MASTER"];
$vch = $data["VCH_SETUP"];
$default_date = $master === NULL ? date('d-m-Y') : date('d-m-Y', $master["LONGDATE"]);
$default_voucher_no = $master === NULL ? "2025-26/1" : $master["VCH_NO"];
$ledgerId = $master === NULL ? $vch["PARTY_LEDGER_ID"] : $master["LEDGER_ID"];

require view_path . "/global/head.php";
?>
<style>
    :root {
        --purple-main: #2D0160;
        --purple-light: #5205A8;
        --purple-accent: #6F42C1;
        --purple-soft: #F3EEFF;
        --bg-light: #F4F7FE;
        --card-radius: 12px;
        --border-color: #E2E8F0;
        --text-primary: #1E293B;
        --text-secondary: #64748B;
    }

    .pos-pg-wrapper {
        background-color: var(--bg-light);
        min-height: 100vh;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .page-header-custom {
        background: linear-gradient(135deg, var(--purple-main) 0%, var(--purple-light) 100%);
        padding: 14px 24px;
        margin-bottom: 0;
        border-radius: 0 0 16px 16px;
        box-shadow: 0 4px 15px rgba(45, 1, 96, 0.18);
    }

    .page-header-custom h4 {
        color: #ffffff !important;
        font-weight: 700;
        font-size: 1.25rem;
        margin: 0;
    }

    .page-header-custom h6 {
        color: rgba(255, 255, 255, 0.85) !important;
        margin: 2px 0 0 0;
        font-weight: 400;
        font-size: 0.85rem;
    }

    .shortcut-badge {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff !important;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        backdrop-filter: blur(4px);
    }

    .header-actions-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .header-actions-list a {
        color: rgba(255, 255, 255, 0.9);
        font-size: 1.15rem;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(4px);
    }

    .header-actions-list a:hover {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.28);
        transform: translateY(-2px);
    }

    /* Top Entry Card */
    .pos-card-main {
        border-radius: 16px;
        border: 1px solid #E2E8F0;
        background: #ffffff;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
    }

    .form-label-custom {
        font-size: 0.82rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 5px;
        letter-spacing: 0.2px;
    }

    /* Selectize custom styling */
    .selectize-input {
        min-height: 38px !important;
        padding: 7px 12px !important;
        border-radius: 8px !important;
        border: 1px solid #CBD5E1 !important;
        box-shadow: none !important;
        background: #F8FAFC !important;
        font-size: 0.88rem !important;
        display: flex !important;
        align-items: center !important;
        transition: all 0.2s ease;
    }

    .selectize-input.focus {
        border-color: var(--purple-accent) !important;
        background: #FFFFFF !important;
        box-shadow: 0 0 0 3px rgba(111, 66, 193, 0.15) !important;
    }

    .selectize-dropdown {
        border-radius: 10px !important;
        border: 1px solid #E2E8F0 !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
        z-index: 99999 !important;
    }

    /* Datepicker Popup High Z-Index & Elevation Fix */
    .bootstrap-datetimepicker-widget,
    .datetimepicker-widget,
    .datepicker,
    .ui-datepicker {
        z-index: 99999 !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18) !important;
        border-radius: 12px !important;
        border: 1px solid #E2E8F0 !important;
        background: #FFFFFF !important;
        padding: 8px !important;
    }

    /* Tax Mode Segmented Control */
    .tax-mode-toggle {
        background: #F1F5F9;
        padding: 3px;
        border-radius: 8px;
        border: 1px solid #CBD5E1;
        display: flex;
        height: 38px;
    }

    .tax-mode-toggle .btn-check+.btn-tax-mode {
        flex: 1;
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748B;
        border: none;
        border-radius: 6px;
        padding: 4px 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .tax-mode-toggle .btn-check:checked+.btn-tax-mode {
        background: var(--purple-main);
        color: #FFFFFF;
        box-shadow: 0 2px 6px rgba(45, 1, 96, 0.25);
    }

    /* Grand Total Card Display */
    .grand-total-display {
        background: linear-gradient(135deg, #1E1E2F 0%, #2D0160 100%);
        border-radius: 12px;
        color: #fff;
        padding: 14px 18px;
        text-align: right;
        box-shadow: inset 0 0 12px rgba(0, 0, 0, 0.25), 0 4px 12px rgba(45, 1, 96, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.1);
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .grand-total-display h4 {
        font-size: 2.1rem;
        font-weight: 800;
        color: #00F2FE;
        margin: 0;
        line-height: 1.1;
        letter-spacing: -0.5px;
    }

    .grand-total-display h5 {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 1.2px;
        color: rgba(255, 255, 255, 0.7);
        margin: 4px 0 0 0;
        font-weight: 600;
    }

    /* Table Invoice Styling */
    .table-invoice-wrapper {
        position: relative;
        border-radius: 12px;
        border: 1px solid #E2E8F0;
        background: #ffffff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }

    .table-invoice {
        margin-bottom: 0;
    }

    .table-invoice th {
        position: sticky;
        top: 0;
        z-index: 5 !important;
        background: #F8FAFC !important;
        color: #334155;
        font-weight: 700;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #E2E8F0;
        padding: 12px 10px;
        vertical-align: middle;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
    }

    .table-invoice td {
        vertical-align: middle;
        font-size: 0.86rem;
        padding: 10px 10px;
        color: #1E293B;
        border-bottom: 1px solid #F1F5F9;
    }

    .table-invoice tbody tr:hover {
        background-color: #F8FAFC;
    }

    .table-invoice tfoot tr {
        background-color: #F1F5F9 !important;
        border-top: 2px solid #CBD5E1;
    }

    .table-invoice tfoot td {
        font-weight: 700;
        color: #0F172A;
        padding: 12px 10px;
    }

    .note-text {
        font-size: 0.76rem;
        color: #64748B;
        font-style: italic;
    }

    /* Info Metrics Bar */
    .metric-card {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        transition: all 0.2s ease;
    }

    .metric-card:hover {
        background: #FFFFFF;
        border-color: #CBD5E1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    .metric-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        background: var(--purple-soft);
        color: var(--purple-main);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .metric-info label {
        font-size: 0.75rem;
        color: #64748B;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin: 0;
        display: block;
    }

    .metric-info span {
        font-size: 1.1rem;
        font-weight: 700;
        color: #0F172A;
    }

    /* Calculation Summary Card */
    .calc-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
    }

    .calc-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }

    .calc-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
    }

    .calc-input-sm {
        height: 32px;
        font-size: 0.86rem;
        border-radius: 6px;
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
        font-weight: 600;
    }

    .calc-input-sm:focus {
        background: #FFFFFF;
        border-color: var(--purple-accent);
    }

    /* Tabler Icons Font Alignment & Display Fix */
    .ti {
        font-family: "tabler-icons" !important;
        font-style: normal !important;
        font-weight: normal !important;
        display: inline-block !important;
        line-height: 1 !important;
        vertical-align: middle;
    }

    /* Sticky Footer Bar Fix */
    .pos-footer-sticky {
        position: sticky !important;
        bottom: 0 !important;
        z-index: 1040 !important;
        background: #FFFFFF !important;
        border-top: 1px solid #E2E8F0 !important;
        padding: 12px 24px !important;
        box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.08) !important;
        margin-top: 20px;
    }

    .btn-action-purple {
        background: #F3EEFF;
        color: var(--purple-main);
        border: 1px solid #D8B4FE;
        font-weight: 600;
        font-size: 0.88rem;
        border-radius: 8px;
        padding: 8px 16px;
        height: 42px;
        transition: all 0.2s ease;
    }

    .btn-action-purple:hover {
        background: var(--purple-main);
        color: #FFFFFF;
        border-color: var(--purple-main);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(45, 1, 96, 0.2);
    }

    .btn-payment-main {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #FFFFFF;
        font-weight: 700;
        font-size: 0.95rem;
        border: none;
        border-radius: 8px;
        padding: 8px 22px;
        height: 42px;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
        transition: all 0.2s ease;
    }

    .btn-payment-main:hover {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);
    }

    .btn-grand-total {
        background: #0F172A;
        color: #00F2FE;
        font-size: 1.25rem;
        font-weight: 800;
        border: 1px solid #334155;
        border-radius: 8px;
        padding: 6px 18px;
        height: 42px;
        letter-spacing: 0.5px;
    }

    /* Modal & Offcanvas Close Button Visibility & Styling Fix */
    .btn-close,
    .custom-btn-close {
        width: 32px !important;
        height: 32px !important;
        border-radius: 50% !important;
        background-color: rgba(255, 255, 255, 0.2) !important;
        color: #ffffff !important;
        opacity: 1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-decoration: none !important;
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
        padding: 0 !important;
        font-size: 1.1rem !important;
        line-height: 1 !important;
        box-shadow: none !important;
        filter: none !important;
        background-image: none !important;
    }

    .btn-close:hover,
    .custom-btn-close:hover {
        background-color: #EF4444 !important;
        color: #ffffff !important;
        opacity: 1 !important;
        border-color: #EF4444 !important;
        transform: rotate(90deg) scale(1.05);
    }

    .modal-header:not(.bg-dark) .btn-close {
        background-color: rgba(0, 0, 0, 0.08) !important;
        color: #1E293B !important;
        border-color: rgba(0, 0, 0, 0.15) !important;
    }

    .modal-header:not(.bg-dark) .btn-close:hover {
        background-color: #EF4444 !important;
        color: #ffffff !important;
        border-color: #EF4444 !important;
    }

</style>

<div class="page-wrapper pos-pg-wrapper">
    <div class="content pos-design p-0">
        <!-- Header -->
        <div class="page-header-custom d-flex justify-content-between align-items-center">
            <div class="add-item d-flex align-items-center gap-3">
                <div class="page-title">
                    <h4>Sale Invoice</h4>
                    <h6>Create GST Sale & E-Way Bill Entry <span class="shortcut-badge ms-2">F1: Search Item | F2: Select Party | F8: Payment</span></h6>
                </div>
            </div>
            <ul class="header-actions-list">
                <?php if (Module::getStatus(Module::FREE_WHATSAPP)) { ?>
                    <li>
                        <a id="share_whatsapp_btn" data-bs-toggle="tooltip" data-bs-placement="top" title="Share via WhatsApp"><i class="ti ti-brand-whatsapp"></i></a>
                    </li>
                <?php } ?>
                <li>
                    <a href="/sale/screen_config" data-bs-toggle="tooltip" data-bs-placement="top" title="Screen Settings"><i class="ti ti-settings"></i></a>
                </li>
                <li>
                    <a href="/sale/sale_print" data-bs-toggle="tooltip" data-bs-placement="top" title="Print Format"><i class="ti ti-settings-2"></i></a>
                </li>
                <li>
                    <a href="/setting/invoice" data-bs-toggle="tooltip" data-bs-placement="top" title="Printer Settings"><i class="ti ti-printer"></i></a>
                </li>
                <li>
                    <a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a>
                </li>
            </ul>
        </div>

        <?php require view_path . '/main/sale/enter/gst_readiness_panel.php'; ?>
        <div class="row pos-wrapper p-3">
            <div class="col-12">
                <div class="card pos-card-main border-0 shadow-sm">
                    <div class="card-body p-3">
                        <!-- Top Entry Form Fields -->
                        <div class="row mb-3 g-2 align-items-stretch">
                            <div class="col-lg-10">
                                <div class="row g-2">
                                    <div class="col-lg-5 col-md-6 col-12">
                                        <label class="form-label-custom">Customer Name <span class="text-danger">*</span></label>
                                        <div class="d-flex gap-1">
                                            <div class="flex-grow-1">
                                                <select id="ledger_name">
                                                    <option value="">Select Customer Ledger</option>
                                                </select>
                                            </div>
                                            <button type="button" class="btn btn-dark btn-sm d-flex align-items-center justify-content-center px-3" id="add_ledger_btn" title="Add New Customer" style="height: 38px; border-radius: 8px;">
                                                <i data-feather="plus-circle" style="width: 16px; height: 16px;"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-lg-3 col-md-3 col-12">
                                        <label class="form-label-custom">Invoice Date</label>
                                        <div class="input-groupicon calender-input">
                                            <i data-feather="calendar" class="info-img"></i>
                                            <input type="text" class="datetimepicker form-control form-control-sm" style="height: 38px; border-radius: 8px;" id="LONGDATE" placeholder="Choose Date" value="<?= $default_date ?>">
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-md-3 col-12">
                                        <label class="form-label-custom">Voucher No</label>
                                        <input type="text" class="form-control form-control-sm" style="height: 38px; border-radius: 8px;" id="voucherNo" value="<?= $default_voucher_no ?>" />
                                    </div>
                                    <div class="col-lg-5 col-md-6 col-12">
                                        <label class="form-label-custom">Item Search (F1)</label>
                                        <select id="item_name_search">
                                            <option value="">Search by Item Name / HSN / Code...</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-3 col-6">
                                        <label class="form-label-custom">Barcode</label>
                                        <input type="text" class="form-control form-control-sm" style="height: 38px; border-radius: 8px;" id="item_barcode" placeholder="Scan Barcode..." />
                                    </div>
                                    <div class="col-lg-2 col-md-3 col-6">
                                        <label class="form-label-custom">Sort Code</label>
                                        <input type="text" class="form-control form-control-sm" style="height: 38px; border-radius: 8px;" id="item_sortcode" placeholder="Sort Code..." />
                                    </div>
                                    <div class="col-lg-2 col-md-3 col-12">
                                        <label class="form-label-custom">Tax Mode</label>
                                        <div class="tax-mode-toggle">
                                            <input type="radio" class="btn-check" name="tax_mode" id="tax_inclusive" value="inclusive" autocomplete="off">
                                            <label class="btn-tax-mode" for="tax_inclusive">Incl</label>

                                            <input type="radio" class="btn-check" name="tax_mode" id="tax_exclusive" value="exclusive" checked autocomplete="off">
                                            <label class="btn-tax-mode" for="tax_exclusive">Excl</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-2 col-md-12 col-12">
                                <div class="grand-total-display">
                                    <h4 id="totalAmountX">0.00</h4>
                                    <h5>Grand Total</h5>
                                </div>
                            </div>
                        </div>

                        <!-- Invoice Item Table -->
                        <div class="table-invoice-wrapper mb-3 overflow-auto" style="max-height: 380px;">
                            <table class="table table-hover table-invoice mb-0">
                                <thead>
                                    <tr>
                                        <th width="45">#</th>
                                        <th>Product Details</th>
                                        <th width="100">HSN</th>
                                        <th class="text-end" width="110">QTY</th>
                                        <th class="text-end" width="120">Price<br><small class="text-muted">(Excl Tax)</small></th>
                                        <th class="text-end" width="110">Discount</th>
                                        <th class="text-end" width="120">Unit Taxable<br><small class="text-muted">(Excl Tax)</small></th>
                                        <th class="text-end" width="130">Total Taxable</th>
                                        <th class="text-end" width="110">Tax</th>
                                        <th class="text-end" width="130">Subtotal</th>
                                        <th class="text-center" width="90">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="invoicetable">
                                    <!-- Dynamic Rows Rendered Here -->
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold bg-light">
                                        <td>#</td>
                                        <td id="totalItemLabel" colspan="2">Total (0)</td>
                                        <td id="totalQnty" class="text-end">0.00</td>
                                        <td class="text-end">-</td>
                                        <td class="text-end" id="TOTAL_TREAD_DISC_SUM">0.00</td>
                                        <td class="text-end" id="BILLED_AMOUNT_SUM">0.00</td>
                                        <td class="text-end" id="ITEM_TOTAL_EXCL_TAX_SUM">0.00</td>
                                        <td class="text-end" id="TOTAL_TAX_SUM">0.00</td>
                                        <td class="text-end" id="TOTAL_AMOUNT_SUM">0.00</td>
                                        <td class="text-center">-</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- Bottom Calculation Summary -->
                        <div class="row g-3">
                            <?php if (!Session::isMobile()) { ?>
                                <div class="col-lg-7">
                                    <div class="row g-2">
                                        <div class="col-sm-4">
                                            <div class="metric-card">
                                                <div class="metric-icon">
                                                    <i class="ti ti-box"></i>
                                                </div>
                                                <div class="metric-info">
                                                    <label>Total Billed Items</label>
                                                    <span id="totalItem">0</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="metric-card">
                                                <div class="metric-icon">
                                                    <i class="ti ti-scale"></i>
                                                </div>
                                                <div class="metric-info">
                                                    <label>Total Quantity</label>
                                                    <span id="totalQntyFooter">0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="metric-card">
                                                <div class="metric-icon" style="background: #E8F5E9; color: #2E7D32;">
                                                    <i class="ti ti-trending-up"></i>
                                                </div>
                                                <div class="metric-info">
                                                    <label>Est. Profit</label>
                                                    <span class="text-success" id="PROFIT_AMOUNT_SUM">0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                            <div class="col-lg-5 ms-auto">
                                <div class="calc-card">
                                    <div class="calc-row">
                                        <span class="calc-label">Sub Total</span>
                                        <input type="text" class="form-control form-control-sm text-end fw-bold calc-input-sm" id="ITEM_TOTAL_EXCL_TAX_SUM1" style="width: 140px;" value="0.00" readonly>
                                    </div>
                                    <form id="discountp_form">
                                        <div class="calc-row">
                                            <span class="calc-label">Cash Disc</span>
                                            <div class="d-flex align-items-center gap-1" style="width: 170px;">
                                                <input id="CASH_DISC_PERCENTAGE_ID" name="ID" value="" type="hidden">
                                                <input id="CASH_DISC_PERCENTAGE" name="CASH_DISC_PERCENTAGE" class="form-control form-control-sm text-end calc-input-sm" placeholder="%" value="0.00" type="text" style="width: 70px;">
                                                <span class="text-muted fs-7">%</span>
                                                <input id="CASH_DISC_AMOUNT" name="CASH_DISC_AMOUNT" class="form-control form-control-sm text-end calc-input-sm" placeholder="Amt" value="0.00" type="text" style="width: 80px;">
                                            </div>
                                        </div>
                                    </form>
                                    <div class="calc-row">
                                        <span class="calc-label">Taxable Value</span>
                                        <input type="text" class="form-control form-control-sm text-end fw-bold calc-input-sm" id="TOTAL_TAXABLE" style="width: 140px;" value="0.00" readonly>
                                    </div>
                                    <div class="calc-row">
                                        <span class="calc-label">Total GST Tax</span>
                                        <input type="text" class="form-control form-control-sm text-end fw-bold text-primary calc-input-sm" id="TOTAL_TAX_SUM1" style="width: 140px;" value="0.00" readonly>
                                    </div>
                                    <form id="extra_charged_form">
                                        <div class="calc-row">
                                            <input id="EXTRA_CHARGE_HEAD" class="form-control form-control-sm fw-semibold calc-input-sm" name="EXTRA_CHARGE_HEAD" value="Extra Charges" type="text" style="width: 130px; border-style: dashed;">
                                            <input id="EXTRA_CHARGE_ID" name="ID" value="" type="hidden">
                                            <input id="EXTRA_CHARGE" name="EXTRA_CHARGE" class="form-control form-control-sm text-end calc-input-sm" style="width: 140px;" value="0.00" type="text">
                                        </div>
                                    </form>
                                    <form id="adjustment_form">
                                        <div class="calc-row">
                                            <span class="calc-label">Adjustment</span>
                                            <input id="ADJUSTMENT_ID" name="ID" value="" type="hidden">
                                            <input id="ADJUSTMENT_AMOUNT" name="ADJUSTMENT" class="form-control form-control-sm text-end calc-input-sm" style="width: 140px;" value="0.00" type="text">
                                        </div>
                                    </form>
                                    <div class="calc-row">
                                        <span class="calc-label">Round Off</span>
                                        <input id="ROUND_OFF" class="form-control form-control-sm text-end calc-input-sm" style="width: 140px;" value="0.00" type="text" readonly>
                                    </div>
                                    <div class="calc-row pt-2 mt-1 border-top">
                                        <span class="fw-bold text-dark">Grand Total</span>
                                        <input type="text" class="form-control form-control-sm text-end fw-bold text-success calc-input-sm" id="GrandTotalAmount" style="width: 140px; background: #ECFDF5; border-color: #A7F3D0;" value="0.00" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Action Footer Bar -->
        <div class="pos-footer pos-footer-sticky">
            <div class="d-flex align-items-center justify-content-end flex-wrap gap-2">
                <button type="button" class="btn btn-success d-inline-flex align-items-center text-white" style="height: 42px; border-radius: 8px; font-weight: 700; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);" id="generate_ewaybill_btn" title="Open E-Way Bill" aria-haspopup="dialog" aria-controls="Sale_Eway_Bill_Modal" aria-expanded="false">
                    <i class="ti ti-truck-delivery fa fa-truck me-2"></i> E-Way Bill
                </button>
                <button type="button" class="btn btn-payment-main d-inline-flex align-items-center" id="recived_payment" title="Finalize Payment (F8)">
                    <i class="ti ti-credit-card fa fa-credit-card me-2"></i> Payment (F8)
                </button>
                <button type="button" class="btn btn-outline-dark d-inline-flex align-items-center px-3" style="height: 42px; border-radius: 8px; font-weight: 600;" id="print_invoice" title="Print Invoice (Ctrl+P)">
                    <i class="ti ti-printer fa fa-print me-2"></i> Print
                </button>
                <button class="btn btn-grand-total ms-1" id="GRAND_TOTAL_BTN">0.00</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Offcanvas -->
<form id="new_ledger_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_ledger_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add New Customer</h3>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas" aria-label="Close"><i class="ti ti-x fa fa-times"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row g-2">
                <div class="col-12 mb-2">
                    <label class="form-label">Customer Name <span class="text-danger">*</span> :</label>
                    <input type="text" class="form-control" name="LEDGER_NAME" id="N_LEDGER_NAME" required />
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Phone No :</label>
                    <input type="text" class="form-control" name="PHONE_NO" id="N_PHONE_NO" />
                </div>
                <?php if (settings::getSetting(settings::LEDGER_EMAIL)) { ?>
                    <div class="col-6 mb-2">
                        <label class="form-label">Email :</label>
                        <input type="email" class="form-control" name="EMAIL" id="N_EMAIL" />
                    </div>
                <?php } ?>
                <div class="col-12 mb-2">
                    <label class="form-label">Address :</label>
                    <input type="text" class="form-control" name="ADDRESS" id="N_ADDRESS" />
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">State :</label>
                    <input type="text" class="form-control" name="STATE" id="N_STATE" />
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Zip :</label>
                    <input type="text" class="form-control" name="ZIP" id="N_ZIP" />
                </div>
                <?php if (settings::getTaxType() == "GST") { ?>
                    <div class="col-12 mb-2">
                        <label class="form-label">GSTIN No</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("GSTN", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::LEDGER_PAN_NO)) { ?>
                    <div class="col-12 mb-2">
                        <label class="form-label">Pan No</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("PAN_IT_NO", NULL) ?> oninput="this.value = this.value.toUpperCase();">
                    </div>
                <?php } ?>
            </div>
        </div>
        <input type="hidden" name="ID" id="N_ID" value="0" />
        <input type="hidden" name="HAS_ADDRESS" id="N_HAS_ADDRESS" value="YES" />
        <input type="hidden" name="PARENT_GROUP_ID" id="N_PARENT_GROUP_ID" value="2" />
        <input type="hidden" name="CHILD_GROUP_ID" id="N_CHILD_GROUP_ID" value="26" />
        <input type="hidden" name="NATURE" id="N_NATURE" value="ASSET" />
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-100" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" id="submitledgerbutton" class="btn btn-primary w-100">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Add / Edit Item Offcanvas -->
<form id="item_add_form">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_update_invoice_item_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add Item To Invoice</h3>
                <p class="text-light mb-0">Configure item quantity, unit price & discount.</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas" aria-label="Close"><i class="ti ti-x fa fa-times"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row g-2">
                <div class="col-12 mb-2">
                    <label class="form-label">Item Name</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("ITEM_NAME", NULL) ?> readonly>
                </div>
                <div class="col-12 mb-2">
                    <label class="form-label" for="sale_item_hsn_code">HSN / SAC</label>
                    <input type="text" class="form-control" id="sale_item_hsn_code" name="HSN_CODE"
                           inputmode="numeric" maxlength="8" pattern="(?!00)(?:[0-9]{4}|[0-9]{6}|[0-9]{8})"
                           title="Enter 4, 6 or 8 digits with a chapter code from 01 to 99" aria-describedby="sale_item_hsn_help">
                    <div class="form-text" id="sale_item_hsn_help">Use 4, 6 or 8 digits. The chapter code starts at 01. This applies to the invoice line.</div>
                </div>
                <?php if (settings::getSetting(settings::GODOWN)) { ?>
                    <div class="col-12 mb-2">
                        <label class="form-label">Location / Godown</label>
                        <select name="GODOWN_ID" id="GODOWN_ID" class="form-control">
                            <?php foreach (Session::LocationList() as $i) { ?>
                                <option value="<?= $i["ID"] ?>"><?= $i["GODOWN_NAME"] ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>
                <?php if (settings::getSetting(settings::ITEM_NOTE)) { ?>
                    <div class="col-12 mb-2">
                        <label class="form-label">Note / Remark</label>
                        <input type="text" class="form-control" <?= Session::getTextFieldValue("DESCRIPTION", NULL) ?>>
                    </div>
                <?php } ?>
                <div class="col-6 mb-2">
                    <label class="form-label">Quantity</label>
                    <input type="text" class="form-control" <?= Session::getTextFieldValue("QNTY", NULL) ?>>
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Unit</label>
                    <select name="UNIT" id="UNIT" class="form-control"></select>
                </div>
                <div class="col-6 mb-2">
                    <label class="form-label">Unit Price</label>
                    <input type="text" class="form-control text-end" <?= Session::getTextFieldValue("PRICE", NULL) ?>>
                </div>
                <?php if (settings::getSetting(settings::DISCOUNT_ON_ITEM)) { ?>
                    <div class="col-6 mb-2">
                        <label class="form-label">Discount (%)</label>
                        <input type="text" class="form-control text-end" <?= Session::getTextFieldValue("TREAD_DISC_PERCENTAGE", NULL) ?>>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label">Discount Amt</label>
                        <input type="text" class="form-control text-end" <?= Session::getTextFieldValue("TREAD_DISC_AMOUNT", NULL) ?>>
                    </div>
                <?php } ?>
                <div class="col-6 mb-2">
                    <label class="form-label">Line Total</label>
                    <input type="text" class="form-control text-end fw-bold" id="TF_GRAND_TOTAL" readonly>
                </div>
            </div>
            <div class="order-total bg-light p-3 rounded-3 mt-3">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td>Sub Total</td>
                        <td class="text-end fw-bold" id="SUB_TOTAL">0.00</td>
                    </tr>
                    <tr>
                        <td class="text-danger">Trade Discount</td>
                        <td class="text-danger text-end fw-bold" id="ITEM_DISCOUNT">0.00</td>
                    </tr>
                    <tr>
                        <td>Taxable Amount</td>
                        <td class="text-end fw-bold" id="TAXALBE_AMOUNT">0.00</td>
                    </tr>
                    <tr id="tax_ui" style="display: none;">
                        <td id="tax_label">Tax GST</td>
                        <td class="text-end fw-bold" id="TAX_AMOUNT">0.00</td>
                    </tr>
                    <tr id="cess_ui" style="display: none;">
                        <td id="cess_label">Cess</td>
                        <td class="text-end fw-bold" id="CESS_AMOUNT">0.00</td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold">Item Grand Total</td>
                        <td class="text-end fw-bold text-success" id="GRAND_TOTAL">0.00</td>
                    </tr>
                </table>
            </div>
        </div>
        <input type="hidden" name="ID" id="ID" value="0" />
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light w-100" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" id="submitbutton" class="btn btn-primary w-100">
                    <i class="ti ti-check me-1"></i>Add To Invoice
                </button>
            </div>
        </div>
    </div>
</form>

<!-- Payment Modal -->
<div class="modal fade modal-default" id="payment-cash">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-white">Finalize Payment & Sale</h5>
                <button type="button" class="btn-close btn-close-white text-white" data-bs-dismiss="modal" aria-label="Close"><i class="ti ti-x fa fa-times"></i></button>
            </div>
            <form id="recept">
                <div class="modal-body pb-1">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Customer Phone</label>
                            <input type="hidden" id="CLIENT_ID" name="CLIENT_ID" value="0">
                            <input type="text" id="CLIENT_PHONE" name="BUYER_PHONE_NO" class="form-control" value="" placeholder="Enter Customer Phone">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Customer Name</label>
                            <input type="text" id="CLIENT_NAME" name="BUYER_NAME" class="form-control" value="" placeholder="Enter Customer Name">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Payment Mode</label>
                            <select class="form-select select-payment">
                                <option value="cashqr" selected>Cash & QR</option>
                                <option value="cash">Cash Only</option>
                                <option value="credit">Credit / Ledger Account</option>
                                <option value="cheque">Cheque</option>
                                <option value="deposit">Deposit</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Received Cash</label>
                            <input type="text" id="RECEIPT_TO_CASH" name="RECEIPT_TO_CASH" class="form-control text-end" value="0">
                        </div>
                        <div class="col-md-3 Received-Bank">
                            <label class="form-label">Received Bank / UPI</label>
                            <input type="text" id="RECEIPT_TO_BANK" name="RECEIPT_TO_BANK" class="form-control text-end" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Change / Balance</label>
                            <input type="text" id="CHANGE_COIN" name="CHANGE_COIN" class="form-control text-end fw-bold" value="0.00" readonly>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="rSubmit" class="btn btn-success"><i class="ti ti-check me-1"></i> Save Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="Sale_Eway_Bill_Modal" tabindex="-1" aria-labelledby="sale-ewb-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sale-ewb-title">E-Way Bill</h5>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" aria-label="Close E-Way Bill">Close</button>
            </div>
            <div class="modal-body">
                <div data-sale-ewb-error class="alert alert-danger" role="alert" tabindex="-1" hidden></div>
                <p data-sale-ewb-notice class="text-muted" role="status" hidden></p>
                <div data-sale-ewb-recovery class="mb-3" hidden>
                    <button type="button" class="btn btn-outline-primary me-2" data-sale-ewb-reload>Reload panel</button>
                    <a class="btn btn-outline-secondary" href="/company/select_company" target="_blank" rel="noopener" data-sale-ewb-company-refresh hidden>Refresh company session</a>
                </div>
                <div data-sale-ewb-panel></div>
            </div>
        </div>
    </div>
</div>

<!-- Extra Details Modal -->
<div class="modal fade modal-default" id="Extra_Details">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title text-white">Extra Details & PO References</h5>
                <button type="button" class="btn-close btn-close-white text-white" data-bs-dismiss="modal" aria-label="Close"><i class="ti ti-x fa fa-times"></i></button>
            </div>
            <form id="extra_details_form">
                <div class="modal-body pb-1">
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label">Order / PO No</label>
                            <input type="text" id="ORDER_NO" name="ORDER_NO" class="form-control" value="">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Order Date</label>
                            <input type="text" id="ORDER_DATE" name="ORDER_DATE" class="form-control datetimepicker" value="">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Order Ref No</label>
                            <input type="text" id="ORDER_REFF" name="ORDER_REFF" class="form-control" value="">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="extra_Submit" class="btn btn-primary">Save Extra Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- WhatsApp Share Modal -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border: 2px solid var(--purple-main); border-radius: 12px;">
            <form id="whatsApp_share_form">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-success">
                        <i class="fab fa-whatsapp me-2"></i>Share Invoice via WhatsApp
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"><i class="ti ti-x fa fa-times"></i></button>
                </div>
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label for="mobileNumber" class="form-label fw-medium">Mobile Number</label>
                        <input type="tel" class="form-control" id="mobileNumber" name="MOBILE_NO" placeholder="e.g. 9876543210" oninput="this.value = this.value.replace(/[^0-9]/g, '');">
                        <small class="text-muted mt-1 d-block">Enter 10-digit mobile number without country code</small>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="SAVE_MOBILE_NO" id="saveContact">
                        <label class="form-check-label" for="saveContact">Save mobile number to customer ledger</label>
                    </div>
                </div>
                <input type="hidden" id="shareMasterId" name="ID" value="0" />
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" id="sendWhatsappBtn" class="btn btn-success text-white">
                        <i class="fab fa-whatsapp me-2"></i>Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script src="/assets/js/sale-eway-bill.js?v=5"></script>
<script>
    // State & Scope Declarations
    let timeoutId;
    let vch_setup = <?= json_encode($vch) ?>;
    let master = <?= json_encode($master) ?>;
    let ledger_id = <?= $ledgerId > 0 ? $ledgerId : 1 ?>;
    let selectizeLedgerName;
    let selectizeItemNameSearch;
    let ledgerMasterList = [];
    let searchItemMasterList = [];

    var ledgerName = "",
            masterId = 0,
            masterId_uuid = 0,
            voucherNo = "",
            vch_type = "",
            longdate = 0,
            fy = "";
    var leadId = 0,
            clientId = 0;
    var dataArrayInvoiceItem = [];
    let editingSaleLine = null;

    // Form Field Transient State
    var QNTY = 1,
            NEW_QNTY = 0,
            QNTYX = 1,
            QNTY_UNIT = "",
            UNIT = "",
            ALT_UNIT = "",
            UNIT_CONVERSION = 1,
            UNIT_DECIMAL_SCALE = 0;
    var PRICE = 0,
            PRICE_INCL_TAX = 0,
            PRICE_EXCL_TAX = 0,
            PRICE_WITHOUT_TAX = 0,
            PRICE_WITH_TAX = 0,
            PRICE_WITHOUT_TAX_SU = 0,
            PRICE_WITH_TAX_SU = 0;
    var COST = 0,
            COST_INCL_TAX = 0,
            COST_EXCL_TAX = 0,
            COST_WITHOUT_TAX = 0,
            COST_WITH_TAX = 0,
            COST_WITHOUT_TAX_SU = 0,
            COST_WITH_TAX_SU = 0;
    var TREAD_DISC_PERCENTAGE = 0,
            TREAD_DISC_AMOUNT = 0,
            TREAD_DISCOUNTED_PRICE = 0,
            TREAD_DISCOUNTED_PRICE_INCL_TAX = 0,
            TREAD_DISCOUNTED_PRICE_EXCL_TAX = 0;
    var CASH_DISC_PERCENTAGE = 0,
            CASH_DISC_AMOUNT = 0,
            DISCOUNTED_PRICE = 0,
            DISC_PRICE_INCL_TAX = 0,
            DISC_PRICE_EXCL_TAX = 0;
    var TAX_TYPE = "GST",
            TAX_CLASS = "",
            TAX_PERCENTAGE = 0,
            CESS_PERCENTAGE = 0,
            GST_PERCENTAGE = 0,
            VAT_TAX_PERCENTAGE = 0;
    var TAX_AMOUNT = 0,
            CESS_AMOUNT = 0,
            TOTAL_TAX_AMOUNT = 0,
            TOTAL_CESS_AMOUNT = 0,
            TOTAL_TAX = 0;
    var ITEM_TOTAL = 0,
            ITEM_TOTAL_INCL_TAX = 0,
            ITEM_TOTAL_EXCL_TAX = 0,
            BILLED_AMOUNT = 0,
            BILLED_AMOUNT_INCL_TAX = 0,
            BILLED_AMOUNT_EXCL_TAX = 0;
    var TOTAL_TREAD_DISC = 0,
            TOTAL_TREAD_DISC_INCL_TAX = 0,
            TOTAL_TREAD_DISC_EXCL_TAX = 0,
            TOTAL_CASH_DISC = 0,
            TOTAL_CASH_DISC_INCL_TAX = 0,
            TOTAL_CASH_DISC_EXCL_TAX = 0;
    var TOTAL_DISC_AMOUNT = 0,
            TOTAL_AMOUNT = 0,
            TOTAL_AMOUNT_INCL_TAX = 0,
            TOTAL_AMOUNT_EXCL_TAX = 0,
            COST_TOTAL = 0,
            COST_TOTAL_INCL_TAX = 0,
            COST_TOTAL_EXCL_TAX = 0;
    var PROFIT_AMOUNT = 0,
            MARGIN_PERCENTAGE = 0,
            MARKUP_PERCENTAGE = 0,
            MRP = 0,
            MRP_SU = 0,
            MRP_TOTAL = 0;
    var ITEM_NAME = "",
            ITEM_ID = 0,
            PRICING_ID = 0,
            ITEM_CODE = "",
            GROUP_ID = 0,
            GROUP_NAME = "",
            PACKING = "",
            PACKING_UNIT = "";
    var DESCRIPTION = "",
            CATEGORY_ID = 0,
            CATEGORY_NAME = "",
            BRAND_ID = 0,
            BRAND_NAME = "",
            BATCH_NO = "",
            GODOWN_ID = 1;
    var SIZE = "",
            COLOR = "",
            EXP_DATE = "",
            DEFAULT_SALE_UNIT = "";

    var inclusive = false;
    var charged_amount = 0,
            adjustment_amount = 0,
            discount_amount = 0,
            discount_precentage = 0,
            grand_total = 0;
    var itemCurrency = "<?= Session::getCurrencySymble() ?>";
    var conversionRate = "<?= Session::getCurrency_Conversion() ?>";

    // Helper Safe JSON Parser
    const safeJsonParse = (data) => {
        if (typeof data === 'object' && data !== null)
            return data;
        try {
            return JSON.parse(data);
        } catch (e) {
            console.error("JSON parse error:", e, data);
            return {
                SUCCESS: 0,
                MESSAGE: "Invalid server response format"
            };
        }
    };

    $(document).ready(() => {
        setupSaleEwayBill(() => masterId || (master && master.ID), () => master && master.EWAY_BILL_NO);
    });

    $(document).ready(async () => {
        // Form Key Shortcuts & Navigation
        setupFormKeyEvents("#item_add_form", "#submitbutton");
        setupFormKeyEvents("#new_ledger_form", "#submitledgerbutton");
        setupFormKeyEvents("#recept", "#rSubmit");

        customInputCheck(['#QNTY', '#PRICE', '#TREAD_DISC_PERCENTAGE', '#TREAD_DISC_AMOUNT', '#TF_GRAND_TOTAL']);

        // Selectize Customers
        $('#ledger_name').selectize({
            ...setSelectizeOptions,
            render: {
                option: function (item, escape) {
                    const addrParts = [item.ADDRESS, item.CITY, item.ZIP].filter(p => p && p.trim() !== '');
                    const fullAddress = addrParts.join(', ');
                    return `
                        <div style="padding:7px 12px;border-bottom:1px solid #f0f0f0;">
                            <div style="font-weight:600;font-size:13px;color:#1a1a2e;">${escape(item.text)}</div>
                            ${fullAddress ? `<div style="font-size:11px;color:#6c757d;margin-top:2px;"><i class="ti ti-map-pin" style="font-size:10px;"></i> ${escape(fullAddress)}</div>` : ''}
                        </div>
                    `;
                },
                item: function (item, escape) {
                    const addrParts = [item.ADDRESS, item.CITY, item.ZIP].filter(p => p && p.trim() !== '');
                    const fullAddress = addrParts.join(', ');
                    return `
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span style="font-weight:600;font-size:13px;">${escape(item.text)}</span>
                            ${fullAddress ? `<span style="font-size:11px;color:#6c757d;">— ${escape(fullAddress)}</span>` : ''}
                        </div>
                    `;
                }
            }
        });
        selectizeLedgerName = $('#ledger_name')[0].selectize;

        // Selectize Items Search
        $('#item_name_search').selectize(setSelectizeOptions);
        selectizeItemNameSearch = $('#item_name_search')[0].selectize;

        // Debounced Item Search
        $('#item_name_search-selectized').on('keyup', function () {
            const searchQuery = $(this).val().trim();
            if (timeoutId)
                clearTimeout(timeoutId);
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

        // Initialize Focus
        focusItemSearch();

        // Print Triggers
        $("#print_invoice").on("click", printInvoice);
        $("#print_pdf").on("click", pdfInvoice);

        // Inputs Event Bindings
        $("#QNTY").on("keyup change", function (e) {
            e.preventDefault();
            QNTY = parseFloat($(this).val() || 0);
            Calclute();
        });

        $("#PRICE").on("keyup change", function (e) {
            e.preventDefault();
            PRICE = parseFloat($(this).val() || 0);
            Calclute();
        });

        $("#TREAD_DISC_PERCENTAGE").on("keyup change", function (e) {
            e.preventDefault();
            let basePrice = parseFloat($("#PRICE").val()) || PRICE;
            TREAD_DISC_PERCENTAGE = parseFloat($(this).val() || 0);
            if (basePrice > 0) {
                TREAD_DISC_AMOUNT = basePrice * (TREAD_DISC_PERCENTAGE / 100);
                if (!$('#TREAD_DISC_AMOUNT').is(':focus')) {
                    $("#TREAD_DISC_AMOUNT").val(TREAD_DISC_AMOUNT.toFixed(2));
                }
            } else {
                TREAD_DISC_AMOUNT = 0;
                if (!$('#TREAD_DISC_AMOUNT').is(':focus')) {
                    $("#TREAD_DISC_AMOUNT").val("0.00");
                }
            }
            Calclute();
        });

        $("#TREAD_DISC_AMOUNT").on("keyup change", function (e) {
            e.preventDefault();
            let amount = parseFloat($(this).val() || 0);
            let basePrice = parseFloat($("#PRICE").val()) || PRICE;
            TREAD_DISC_AMOUNT = amount;
            if (basePrice > 0) {
                TREAD_DISC_PERCENTAGE = (amount / basePrice) * 100;
                if (!$('#TREAD_DISC_PERCENTAGE').is(':focus')) {
                    $("#TREAD_DISC_PERCENTAGE").val(TREAD_DISC_PERCENTAGE.toFixed(2));
                }
            } else {
                TREAD_DISC_PERCENTAGE = 0;
                if (!$('#TREAD_DISC_PERCENTAGE').is(':focus')) {
                    $("#TREAD_DISC_PERCENTAGE").val("0.00");
                }
            }
            Calclute();
        });

        $("#UNIT").on("change keypress", function (e) {
            if (e.type === "change" || (e.type === "keypress" && e.which === 13)) {
                QNTY_UNIT = $(this).val() || 0;
                if (inclusive) {
                    PRICE = (QNTY_UNIT === UNIT) ? PRICE_WITH_TAX : PRICE_WITH_TAX_SU;
                } else {
                    PRICE = (QNTY_UNIT === UNIT) ? PRICE_WITHOUT_TAX : PRICE_WITHOUT_TAX_SU;
                }
                $("#PRICE").val(parseFloat(PRICE).toFixed(2)).focus();
                e.preventDefault();
                Calclute();
            }
        });

        selectizeLedgerName.on('change', changeLedgerName);
        selectizeItemNameSearch.on('change', chnageSearchItemName);

        // Load Initial Master Data & Lists
        set_master_data();
        await load_ledger_master_list();
        await load_invoice_item_list();

        // Register Event Handlers
        submit_invoice_item_form();
        delete_invoice_item();
        new_ledger_create_from_open();
        recived_payment();
        Extra_Details();
        shipping_details();
        transpoter_details();
        shipping_Submit();
        transpoter_Submit();
        extra_Submit();
        Reciept();
        updateCashAndTotal();
        submit_new_ledger_form();

        $('#create_ledger_offcanvas').on('shown.bs.offcanvas', function () {
            $('#N_LEDGER_NAME').focus();
        });

        // Cash Discount Calculations
        $("#CASH_DISC_PERCENTAGE").on("keyup change", function (e) {
            e.preventDefault();
            let discount_percentage = parseFloat($(this).val() || 0);
            let discount_amount = (TOTAL_TREAD_DISC_EXCL_TAX / 100) * discount_percentage;
            $("#CASH_DISC_AMOUNT").val(discount_amount.toFixed(2));
        });

        $("#CASH_DISC_AMOUNT").on("keyup change", function (e) {
            e.preventDefault();
            let discount_amount = parseFloat($(this).val() || 0);
            let discount_percentage = TOTAL_TREAD_DISC_EXCL_TAX > 0 ? (discount_amount / TOTAL_TREAD_DISC_EXCL_TAX) * 100 : 0;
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
            charged_amount = parseFloat($(this).val() || 0);
        });

        $("#ADJUSTMENT_AMOUNT").on("keyup change", function (e) {
            e.preventDefault();
            adjustment_amount = parseFloat($(this).val() || 0);
        });

        $('#EXTRA_CHARGE').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                charged_amount = parseFloat($('#EXTRA_CHARGE').val() || 0);
                updateExtraCharged();
            }
        });

        $('#ADJUSTMENT_AMOUNT').keypress(function (event) {
            if (event.which === 13) {
                event.preventDefault();
                adjustment_amount = parseFloat($('#ADJUSTMENT_AMOUNT').val() || 0);
                updateAdjustment();
            }
        });

        let descriptionTimeout;
        $('#DESCRIPTION').on('input', function () {
            clearTimeout(descriptionTimeout);
            descriptionTimeout = setTimeout(() => {
                DESCRIPTION = $(this).val();
            }, 300);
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

        $('#LONGDATE').on('dp.change', function (e) {
            if (masterId > 0)
                changedate();
        });

        $('#voucherNo').on('blur keypress', function (e) {
            if ((e.type === 'blur' || e.which === 13) && masterId > 0) {
                change_invoice_no();
            }
        });

        // Dynamic Payment Selector Setup
        if ($('.select-payment').length > 0) {
            $('.modal').each(function () {
                let $modal = $(this);

                function updatePaymentContent($m) {
                    const selectedValue = $m.find('.select-payment').val();
                    $m.find('.payment-content, .change-item, .point-item').hide();
                    if (selectedValue === 'cash' || selectedValue === 'cashqr') {
                        $m.find('.change-item').show();
                        if (selectedValue === 'cashqr')
                            $m.find('.Received-Bank').show();
                    }
                }
                $modal.on('shown.bs.modal', function () {
                    updatePaymentContent($modal);
                });
                $modal.find('.select-payment').on('change', function () {
                    updatePaymentContent($modal);
                });
            });
        }

        // WhatsApp Modal Trigger
        $(document).on("click", "#share_whatsapp_btn", () => {
            if (master) {
                let phone_no = master.BUYER_PHONE_NO || '';
                if (!phone_no) {
                    let ledger = ledgerMasterList.find(item => parseInt(item.ID) === parseInt(master.LEDGER_ID));
                    if (ledger)
                        phone_no = ledger.PHONE_NO;
                }
                $("#mobileNumber").val(phone_no);
                $("#shareMasterId").val(master.ID);
                $("#shareModal").modal("show");
            }
        });

        $("#shareModal").on('shown.bs.modal', () => {
            $("#mobileNumber").focus();
        });
        $(document).on("click", "#sendWhatsappBtn", sale_invoice_on_whatsapp);

        $("input[name='tax_mode']").on("change", function () {
            inclusive = $(this).val() === "inclusive";
            updateTaxModeOnServer();
        });

        // Keyboard Shortucts Handler (F1, F2, F8, Ctrl+P)
        $(document).on('keydown', function (e) {
            if ($('#Sale_Eway_Bill_Modal').hasClass('show')) {
                return;
            }
            if (e.key === 'F1') {
                e.preventDefault();
                focusItemSearch();
            } else if (e.key === 'F2') {
                e.preventDefault();
                if (selectizeLedgerName)
                    selectizeLedgerName.focus();
            } else if (e.key === 'F8') {
                e.preventDefault();
                $("#recived_payment").trigger('click');
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                if (masterId > 0) {
                    e.preventDefault();
                    printInvoice();
                }
            }
        });
    });

    const saleLineEditFields = () => JSON.stringify($('#item_add_form').serializeArray().filter(field => field.name !== 'HSN_CODE'));

    const submit_invoice_item_form = () => {
        $(document).off("click", "#submitbutton").on("click", "#submitbutton", async (e) => {
            e.preventDefault();
            if (!ledger_id || ledger_id <= 0) {
                if (selectizeLedgerName)
                    selectizeLedgerName.focus();
                toastr.warning("Please select a customer ledger name!", "Validation Warning");
                $("#create_update_invoice_item_offcanvas").offcanvas('hide');
                return;
            }

            if (checkIsEmpty("#QNTY")) {
                toastr.warning("Quantity is required!", "Validation Warning");
                return;
            }

            const hsnInput = document.getElementById('sale_item_hsn_code');
            hsnInput.value = hsnInput.value.trim();
            if (!hsnInput.reportValidity()) {
                return;
            }

            try {
                if (editingSaleLine && editingSaleLine.fields === saleLineEditFields()) {
                    if (hsnInput.value !== String(editingSaleLine.item.HSN_CODE || '')) {
                        await saveSaleLineHsn(editingSaleLine.item, hsnInput.value);
                    }
                } else {
                    await processItemCode(ItemCode, hsnInput.value);
                }
                $("#create_update_invoice_item_offcanvas").offcanvas('hide');
                if (selectizeItemNameSearch) {
                    selectizeItemNameSearch.setValue("");
                    selectizeItemNameSearch.focus();
                }
            } catch (error) {
                console.error("Error processing item submission:", error);
                toastr.error(error.responseJSON && error.responseJSON.MESSAGE ? error.responseJSON.MESSAGE : "An error occurred while processing the item", "Error");
            }
        });
    };

    const saveSaleLineHsn = async (item, hsnCode) => {
        const response = await $.ajax({
            type: 'POST',
            url: '/api/sale_save/sale_update_hsn',
            contentType: 'application/json',
            data: JSON.stringify({
                ID: item.ID,
                MASTER_ID: item.MASTER_ID,
                PRICING_ID: item.PRICING_ID || 0,
                PREVIOUS_HSN_CODE: String(item.HSN_CODE || ''),
                HSN_CODE: hsnCode
            }),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            }
        });
        const result = safeJsonParse(response);
        if (!(parseInt(result.SUCCESS, 10) > 0)) {
            throw new Error('Unable to save the invoice line HSN.');
        }
        item.HSN_CODE = result.HSN_CODE;
        populateInvoiceTable();
    };

    const processItemCode = async (enteredCode, hsnCode) => {
        const foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(enteredCode));
        if (!foundItem) {
            toastr.warning("No matching item found!", "Validation Warning");
            throw new Error("Item not found");
        }
        await updateInvoiceItem(foundItem, hsnCode);
    };

    const processItemBarCode = async (item_barcode) => {
        if (!item_barcode || typeof item_barcode !== 'string') {
            toastr.warning('Please enter a valid barcode', 'Invalid Input');
            return;
        }
        $("#item_barcode").val('').focus();
        try {
            const resp = await $.ajax({
                url: '/api/sale_save/load_item_by_barcode',
                method: 'POST',
                data: {
                    ITEM_BARCODE: item_barcode.trim()
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = safeJsonParse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success(`Item ${json.RS.ITEM_NAME} loaded`, 'Success');
                processItemCodeScan(json.RS);
            } else {
                toastr.warning('Item not found for barcode', 'No Results');
            }
        } catch (error) {
            console.error('Error processing barcode:', error);
            toastr.error('Failed to process barcode scan.', 'Error');
        }
    };

    const processItemSortCode = async (item_sortcode) => {
        if (!item_sortcode || typeof item_sortcode !== 'string') {
            toastr.warning('Please enter a valid sort code', 'Invalid Input');
            return;
        }
        $("#item_sortcode").val('').focus();
        try {
            const resp = await $.ajax({
                url: '/api/sale_save/load_item_by_sortcode',
                method: 'POST',
                data: {
                    ITEM_SORTCODE: item_sortcode.trim()
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = safeJsonParse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                toastr.success(`Item ${json.RS.ITEM_NAME} loaded`, 'Success');
                processItemCodeScan(json.RS);
            } else {
                toastr.warning('Item not found for sort code', 'No Results');
            }
        } catch (error) {
            console.error('Error processing sort code:', error);
            toastr.error('Failed to process sort code.', 'Error');
        }
    };

    const updateInvoiceItem = async (foundItem, hsnCode) => {
        const existingItemIndex = hsnCode !== undefined && editingSaleLine
            ? dataArrayInvoiceItem.indexOf(editingSaleLine.item)
            : dataArrayInvoiceItem.findIndex(item => parseInt(item.PRICING_ID) === parseInt(foundItem.ID));
        if (hsnCode !== undefined && editingSaleLine && existingItemIndex === -1) {
            throw new Error('The sale line changed. Reload the sale before editing it again.');
        }
        if (existingItemIndex !== -1) {
            let existingItem = dataArrayInvoiceItem[existingItemIndex];
            existingItem.MASTER_ID = masterId;
            existingItem.LEDGER_ID = ledger_id;
            existingItem.VCH_NO = voucherNo;
            existingItem.LEDGER_NAME = ledgerName;
            existingItem.CATEGORY = CATEGORY_NAME;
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
            existingItem.UNIT = UNIT;
            existingItem.ALT_UNIT = ALT_UNIT;
            existingItem.UNIT_CONVERSION = UNIT_CONVERSION;
            existingItem.UNIT_DECIMAL_SCALE = UNIT_DECIMAL_SCALE;
            existingItem.IS_INCLUSIVE_OF_TAX = inclusive ? "YES" : "NO";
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
            existingItem.CASH_DISC_PERCENTAGE = CASH_DISC_PERCENTAGE || 0;
            existingItem.CASH_DISC_AMOUNT = CASH_DISC_AMOUNT || 0;
            existingItem.DISCOUNTED_PRICE = DISCOUNTED_PRICE;
            existingItem.DISC_PRICE_INCL_TAX = DISC_PRICE_INCL_TAX;
            existingItem.DISC_PRICE_EXCL_TAX = DISC_PRICE_EXCL_TAX;
            existingItem.TAX_CLASS = TAX_CLASS;
            existingItem.TAX_TYPE = TAX_TYPE;
            existingItem.TAX_PERCENTAGE = TAX_PERCENTAGE;
            existingItem.TAX_AMOUNT = TAX_AMOUNT;
            existingItem.CESS_PERCENTAGE = CESS_PERCENTAGE;
            existingItem.CESS_AMOUNT = CESS_AMOUNT;
            existingItem.MRP_TOTAL = MRP_TOTAL;
            existingItem.BILLED_AMOUNT = BILLED_AMOUNT;
            existingItem.BILLED_AMOUNT_INCL_TAX = BILLED_AMOUNT_INCL_TAX;
            existingItem.BILLED_AMOUNT_EXCL_TAX = BILLED_AMOUNT_EXCL_TAX;
            existingItem.SHIPPED_AMOUNT = BILLED_AMOUNT;
            existingItem.SHIPPED_AMOUNT_INCL_TAX = BILLED_AMOUNT_INCL_TAX;
            existingItem.SHIPPED_AMOUNT_EXCL_TAX = BILLED_AMOUNT_EXCL_TAX;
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
            existingItem.UPDATE_ON = getCurrentTimeInSeconds();
            existingItem.UPDATE_BY = <?= Session::getUserId() ?>;

            const itemData = hsnCode === undefined ? existingItem :
                { ...existingItem, HSN_CODE: hsnCode, SALE_LINE_HSN_EDIT: '1' };
            const jsonObject = safeJsonParse(await UpdateInvoice(itemData));
            if (parseInt(jsonObject.SUCCESS, 10) > 0 && jsonObject.RS) {
                if (hsnCode !== undefined) existingItem.HSN_CODE = hsnCode;
                master = jsonObject.RS;
                set_master_data();
            } else if (hsnCode !== undefined) {
                throw new Error('The sale line could not be saved.');
            }
        } else {
            let newItem = createNewItem(foundItem, hsnCode);
            dataArrayInvoiceItem.push(newItem);
            await sendInvoiceDataToServer(dataArrayInvoiceItem.length - 1);
        }
        populateInvoiceTable();
    };

    const sendInvoiceDataToServer = async (id) => {
        try {
            if (id < 0 || id >= dataArrayInvoiceItem.length)
                return;
            const itemData = dataArrayInvoiceItem[id];
            if (!itemData)
                return;

            const response = await $.ajax({
                type: 'POST',
                url: '/api/sale_save/sale',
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
            const jsonObject = safeJsonParse(response);
            if (parseInt(jsonObject.SUCCESS) > 0) {
                if (jsonObject.ITEM && jsonObject.ITEM.ID) itemData.ID = jsonObject.ITEM.ID;
                masterId = jsonObject.RS.ID;
                masterId_uuid = jsonObject.RS.UUID;
                const newUrl = '/voucher/sale/' + masterId;
                window.history.replaceState({
                    path: newUrl
                }, '', newUrl);
                voucherNo = jsonObject.RS.VCH_NO;
                $("#voucherNo").val(voucherNo);
                dataArrayInvoiceItem.forEach(item => {
                    item.MASTER_ID = masterId;
                });
                master = jsonObject.RS;
                set_master_data();
            }
            return jsonObject;
        } catch (error) {
            console.error('Error sending invoice data:', error);
            throw error;
        }
    };

    const UpdateInvoice = async (itemData) => {
        try {
            if (!itemData)
                return;
            return await $.ajax({
                type: 'POST',
                url: '/api/sale_save/sale_update',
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
        } catch (error) {
            console.error('Error updating invoice item:', error);
            throw error;
        }
    };

    const createNewItem = (foundItem, hsnCode = foundItem.HSN_CODE) => {
        return {
            MASTER_ID: masterId,
            LONGDATE: getFirstSecondOfDate($("#LONGDATE").val()),
            LEDGER_ID: ledger_id,
            LEDGER_NAME: ledgerName,
            LEAD_ID: 0,
            CLIENT_ID: 0,
            VCH_TYPE: vch_type,
            VCH_NO: voucherNo,
            CATEGORY: CATEGORY_NAME,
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
            HSN_CODE: hsnCode,
            GODOWN_ID: GODOWN_ID,
            DESCRIPTION: DESCRIPTION,
            EXP_DATE: foundItem.EXP_DATE,
            QNTY_BILLED: qnty_in_alt_unit,
            QNTY: QNTYX,
            QNTY_CAL: -QNTYX,
            QNTY_UNIT: QNTY_UNIT,
            QNTY_SHIPPED: qnty_in_alt_unit,
            QNTY_UNBILLED: 0,
            IS_INCLUSIVE_OF_TAX: inclusive ? "YES" : "NO",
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
            CASH_DISC_PERCENTAGE: CASH_DISC_PERCENTAGE || 0,
            CASH_DISC_AMOUNT: CASH_DISC_AMOUNT || 0,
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
        discount_amount = (master && master.CASH_DISC_AMOUNT !== null) ? parseFloat(master.CASH_DISC_AMOUNT) || 0 : 0;
        discount_precentage = (master && master.CASH_DISC_PERCENTAGE !== null) ? parseFloat(master.CASH_DISC_PERCENTAGE) || 0 : 0;
        charged_amount = master ? parseFloat(master.EXTRA_CHARGE) || 0 : 0;
        adjustment_amount = master ? parseFloat(master.ADJUSTMENT) || 0 : 0;

        if (master && master.IS_INCLUSIVE_OF_TAX) {
            inclusive = master.IS_INCLUSIVE_OF_TAX === "YES";
            $("#tax_inclusive").prop("checked", inclusive);
            $("#tax_exclusive").prop("checked", !inclusive);
        }

    };

    const load_invoice_item_list = async () => {
        if (master && master.ID > 0) {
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
                let json = safeJsonParse(resp);
                dataArrayInvoiceItem = json.RS || [];
                populateInvoiceTable();
            } catch (error) {
                console.error("Error loading invoice item list:", error);
            }
        }
    };

    // Optimized High-Performance Single-Pass Table Rendering
    const populateInvoiceTable = () => {
        dataArrayInvoiceItem.sort((a, b) => (b.MODIFY_ON || 0) - (a.MODIFY_ON || 0));

        const rowsHtml = dataArrayInvoiceItem.map((item, index) => {
            const rowNo = index + 1;
            const descHtml = item.DESCRIPTION ? `<br><span class="note-text">${escapeHtml(item.DESCRIPTION)}</span>` : '';
            const priceUnit = parseFloat(item.PRICE || 0).toFixed(2);
            const priceExcl = parseFloat(item.PRICE_EXCL_TAX || 0).toFixed(2);
            const discAmt = parseFloat(item.TREAD_DISC_AMOUNT || 0).toFixed(2);
            const discPercHtml = item.TREAD_DISC_PERCENTAGE ? `<br><small class="text-muted">${parseFloat(item.TREAD_DISC_PERCENTAGE).toFixed(2)}%</small>` : '';
            const unitTaxableIncl = parseFloat(item.TREAD_DISCOUNTED_PRICE_INCL_TAX || 0).toFixed(2);
            const unitTaxableExcl = parseFloat(item.TREAD_DISCOUNTED_PRICE_EXCL_TAX || 0).toFixed(2);
            const totTaxableExcl = parseFloat(item.TOTAL_TREAD_DISC_EXCL_TAX || 0).toFixed(2);
            const taxAmt = parseFloat(item.TOTAL_TAX || 0).toFixed(2);
            const taxPercHtml = item.TAX_PERCENTAGE ? `<br><small class="text-muted">${parseFloat(item.TAX_PERCENTAGE).toFixed(2)}%</small>` : '';
            const billedAmt = parseFloat(item.BILLED_AMOUNT || 0).toFixed(2);

            return `
                <tr>
                    <td>${rowNo}</td>
                    <td><strong>${escapeHtml(item.ITEM_NAME)}</strong>${descHtml}</td>
                    <td><span class="badge bg-light text-dark">${escapeHtml(item.HSN_CODE || '')}</span></td>
                    <td class="text-end fw-bold">${item.QNTY} <small class="text-muted">${escapeHtml(item.QNTY_UNIT || '')}</small></td>
                    <td class="text-end">${priceUnit}<br><small class="text-muted">${priceExcl}</small></td>
                    <td class="text-end">${discAmt}${discPercHtml}</td>
                    <td class="text-end">${unitTaxableIncl}<br><small class="text-muted">${unitTaxableExcl}</small></td>
                    <td class="text-end fw-semibold">${totTaxableExcl}</td>
                    <td class="text-end">${taxAmt}${taxPercHtml}</td>
                    <td class="text-end fw-bold text-dark">${billedAmt}</td>
                    <td class="text-center">
                        <a class="me-2" href="javascript:void(0);" onclick="editBtnClick(${parseInt(item.PRICING_ID, 10) || 0}, ${parseInt(item.ID, 10) || 0})" title="Edit Item"><img src="/assets/img/icons/edit.svg" alt="Edit"></a>
                        <a class="item-delete" href="javascript:void(0);" id="${item.PRICING_ID}" title="Delete Item"><img src="/assets/img/icons/delete.svg" alt="Delete"></a>
                    </td>
                </tr>
            `;
        }).join("");

        $("#invoicetable").html(rowsHtml);
        updateTotals();
    };

    const escapeHtml = (str) => {
        if (!str)
            return '';
        return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    };

    const updateTotals = () => {
        var BILLED_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.BILLED_AMOUNT || 0), 0);
        var TOTAL_TREAD_DISC_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC || 0), 0);

        ITEM_TOTAL_EXCL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => {
            let qnty = parseFloat(item.QNTY || 1);
            let unitTaxable = parseFloat(item.TREAD_DISCOUNTED_PRICE_EXCL_TAX);
            if (!isNaN(unitTaxable) && unitTaxable >= 0) {
                return acc + (unitTaxable * qnty);
            }
            return acc + parseFloat(item.ITEM_TOTAL_EXCL_TAX || item.BILLED_AMOUNT_EXCL_TAX || 0);
        }, 0);

        var TOTAL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TAX || 0), 0);
        TOTAL_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT || item.BILLED_AMOUNT || 0), 0);
        var PROFIT_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.PROFIT_AMOUNT || 0), 0);
        TOTAL_TREAD_DISC_EXCL_TAX = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC_EXCL_TAX || 0), 0);

        var TOTAL_QNTY_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.QNTY || 0), 0);

        let taxableBaseAfterCashDisc = Math.max(0, ITEM_TOTAL_EXCL_TAX_SUM - discount_amount);
        let GrandTotalRaw = (master && master.GRAND_TOTAL !== null && master.GRAND_TOTAL !== undefined) ? parseFloat(master.GRAND_TOTAL) : (taxableBaseAfterCashDisc + TOTAL_TAX_SUM + charged_amount - adjustment_amount);
        let GrandTotal = Math.round(GrandTotalRaw);
        let RoundOff = (master && master.ROUND_OFF !== null && master.ROUND_OFF !== undefined) ? parseFloat(master.ROUND_OFF).toFixed(2) : (GrandTotalRaw - GrandTotal).toFixed(2);

        $("#BILLED_AMOUNT_SUM").text(BILLED_AMOUNT_SUM.toFixed(2));
        $("#TOTAL_TREAD_DISC_SUM").text(TOTAL_TREAD_DISC_SUM.toFixed(2));
        $("#ITEM_TOTAL_EXCL_TAX_SUM1").val(ITEM_TOTAL_EXCL_TAX_SUM.toFixed(2));
        $("#ITEM_TOTAL_EXCL_TAX_SUM").text(ITEM_TOTAL_EXCL_TAX_SUM.toFixed(2));
        $("#CASH_DISC_PERCENTAGE").val(discount_precentage.toFixed(2));
        $("#CASH_DISC_AMOUNT").val(discount_amount.toFixed(2));
        $("#TOTAL_TAXABLE").val(taxableBaseAfterCashDisc.toFixed(2));
        $('#EXTRA_CHARGE').val(parseFloat(charged_amount).toFixed(2));
        $('#ADJUSTMENT_AMOUNT').val(parseFloat(adjustment_amount).toFixed(2));

        let taxDisplaySum = (master && master.TAX_AMOUNT !== null && master.TAX_AMOUNT !== undefined) ? (parseFloat(master.TAX_AMOUNT) + parseFloat(master.TOTAL_CESS_VALUE || 0)) : TOTAL_TAX_SUM;
        $("#TOTAL_TAX_SUM").text(TOTAL_TAX_SUM.toFixed(2));
        $("#TOTAL_TAX_SUM1").val(taxDisplaySum.toFixed(2));
        $("#TOTAL_AMOUNT_SUM").text(BILLED_AMOUNT_SUM.toFixed(2));
        $("#GrandTotalAmount").val(GrandTotal.toFixed(2));
        $("#GRAND_TOTAL_BTN").text(GrandTotal.toFixed(2));
        $("#totalAmountX").text(GrandTotal.toFixed(2));
        $("#ROUND_OFF").val(RoundOff);
        $("#PROFIT_AMOUNT_SUM").text(PROFIT_AMOUNT_SUM.toFixed(2));
        $("#totalItem").text(dataArrayInvoiceItem.length);
        $("#totalItemLabel").text("Total (" + dataArrayInvoiceItem.length + ")");
        $("#totalQnty").text(TOTAL_QNTY_SUM.toFixed(2));
        $("#totalQntyFooter").text(TOTAL_QNTY_SUM.toFixed(2));

        grand_total = GrandTotal.toFixed(2);
    };

    const chnageSearchItemName = () => {
        let search_item_id = $("#item_name_search").val();
        if (!search_item_id)
            return;

        const foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(search_item_id));
        if (foundItem) {
            editingSaleLine = null;
            setSaleItemHsnOnly(false);
            initItemData(foundItem);
            QNTY = 1;
            $('#QNTY').val(QNTY);
            $('#ITEM_NAME').val(ITEM_NAME);
            const savedItem = dataArrayInvoiceItem.find(item => parseInt(item.PRICING_ID) === parseInt(foundItem.ID));
            $('#sale_item_hsn_code').val((savedItem ? savedItem.HSN_CODE : foundItem.HSN_CODE) || '');
            $('#DESCRIPTION').val(DESCRIPTION);
            $('#TREAD_DISC_PERCENTAGE').val("0.00");

            PRICE = inclusive ?
                    (DEFAULT_SALE_UNIT === ALT_UNIT ? parseFloat(foundItem.PRICE_WITH_TAX_SU) : parseFloat(foundItem.PRICE_WITH_TAX)) :
                    (DEFAULT_SALE_UNIT === ALT_UNIT ? parseFloat(foundItem.PRICE_WITHOUT_TAX_SU) : parseFloat(foundItem.PRICE_WITHOUT_TAX));

            $('#PRICE').val(parseFloat(PRICE).toFixed(2));

            let dropdown = $('select[name="UNIT"]');
            dropdown.empty();
            dropdown.append(`<option value="${foundItem.UNIT}">${foundItem.UNIT}</option>`);
            if (foundItem.ALT_UNIT)
                dropdown.append(`<option value="${foundItem.ALT_UNIT}">${foundItem.ALT_UNIT}</option>`);

            QNTY_UNIT = foundItem.DEFAULT_SALE_UNIT || foundItem.UNIT;
            dropdown.val(QNTY_UNIT);

            $("#create_update_invoice_item_offcanvas").offcanvas('show');
            $('#create_update_invoice_item_offcanvas').one('shown.bs.offcanvas', function () {
                $('#QNTY').focus();
            });

            $('#tax_label').html((TAX_TYPE || 'GST') + " (<strong>" + (TAX_PERCENTAGE || 0) + "</strong>%)");
            $('#tax_ui').toggle(parseFloat(TAX_PERCENTAGE) > 0);
            $('#cess_label').html("Cess (<strong>" + (CESS_PERCENTAGE || 0) + "</strong>%)");
            $('#cess_ui').toggle(parseFloat(CESS_PERCENTAGE) > 0);

            ItemCode = foundItem.ID;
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
            const json = safeJsonParse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                ledgerMasterList = json.RS || [];
                updateLedgerNameOption();
            }
        } catch (error) {
            console.error("Error loading ledger master list:", error);
        }
    };

    const updateLedgerNameOption = () => {
        if (!selectizeLedgerName)
            return;
        selectizeLedgerName.clearOptions();
        ledgerMasterList.forEach(item => {
            selectizeLedgerName.addOption({
                value: item.ID,
                text: item.LEDGER_NAME,
                ADDRESS: item.ADDRESS || '',
                CITY: item.CITY || '',
                ZIP: item.ZIP || ''
            });
        });
        selectizeLedgerName.setValue(ledger_id);
    };

    const load_item_master_list = async (searchQuery) => {
        try {
            const resp = await $.ajax({
                url: "/api/voucher/load_search_item_master",
                type: "POST",
                data: {
                    SEARCH_ITEM_NAME: searchQuery
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = safeJsonParse(resp);
            if (parseInt(json.SUCCESS) > 0) {
                const newResults = (json.RS || []).filter(newItem =>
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
        if (!selectizeItemNameSearch)
            return;
        selectizeItemNameSearch.clearOptions();
        items.forEach(item => {
            selectizeItemNameSearch.addOption({
                value: item.ID,
                text: item.ITEM_NAME + " | Price: ₹" + item.PRICE_WITH_TAX + " | Stock: " + item.CLOSING_STOCK
            });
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
        GODOWN_ID = foundItem.GODOWN_ID || 1;
        SIZE = foundItem.SIZE;
        COLOR = foundItem.COLOR;
        UNIT = foundItem.UNIT;
        EXP_DATE = foundItem.EXP_DATE;
        ALT_UNIT = foundItem.ALT_UNIT;
        UNIT_CONVERSION = parseFloat(foundItem.UNIT_CONVERSION || 1);
        UNIT_DECIMAL_SCALE = foundItem.UNIT_DECIMAL_SCALE === "" ? 0 : foundItem.UNIT_DECIMAL_SCALE;
        DEFAULT_SALE_UNIT = foundItem.DEFAULT_SALE_UNIT;
        TAX_TYPE = foundItem.TAX_TYPE || "GST";
        TAX_PERCENTAGE = TAX_TYPE === "GST" ? parseFloat(foundItem.GST_PERCENTAGE || 0) : parseFloat(foundItem.VAT_PERCENTAGE || 0);
        CESS_PERCENTAGE = parseFloat(foundItem.CESS_PERCENTAGE || 0);
        GST_PERCENTAGE = foundItem.GST_PERCENTAGE;
        VAT_TAX_PERCENTAGE = foundItem.VAT_PERCENTAGE;
        TAX_CLASS = foundItem.TAX_CLASS;
        COST_WITH_TAX = parseFloat(foundItem.COST_WITH_TAX || 0);
        COST_WITH_TAX_SU = parseFloat(foundItem.COST_WITH_TAX_SU || 0);
        COST_WITHOUT_TAX = parseFloat(foundItem.COST_WITHOUT_TAX || 0);
        COST_WITHOUT_TAX_SU = parseFloat(foundItem.COST_WITHOUT_TAX_SU || 0);
        PRICE_WITH_TAX = parseFloat(foundItem.PRICE_WITH_TAX || 0);
        PRICE_WITH_TAX_SU = parseFloat(foundItem.PRICE_WITH_TAX_SU || 0);
        PRICE_WITHOUT_TAX = parseFloat(foundItem.PRICE_WITHOUT_TAX || 0);
        PRICE_WITHOUT_TAX_SU = parseFloat(foundItem.PRICE_WITHOUT_TAX_SU || 0);
        MRP = parseFloat(foundItem.MRP || 0);
        MRP_SU = parseFloat(foundItem.MRP_SU || 0);
        CASH_DISC_PERCENTAGE = 0;
        CASH_DISC_AMOUNT = 0;
    };

    const Calclute = () => {
        QNTYX = parseFloat(QNTY || 0) + parseFloat(NEW_QNTY || 0);

        let totalTaxRatePerc = (parseFloat(TAX_PERCENTAGE) || 0) + (parseFloat(CESS_PERCENTAGE) || 0);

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
            PRICE_INCL_TAX = PRICE;
            PRICE_EXCL_TAX = PRICE / (1 + (totalTaxRatePerc / 100));
        } else {
            if (QNTY_UNIT === UNIT) {
                qnty_in_alt_unit = QNTYX * UNIT_CONVERSION;
                TOTAL_PRICE = PRICE * QNTYX;
                COST = COST_WITHOUT_TAX;
                COST_INCL_TAX = COST_WITH_TAX;
                COST_EXCL_TAX = COST_WITHOUT_TAX;
            } else if (QNTY_UNIT === ALT_UNIT) {
                qnty_in_alt_unit = QNTYX;
                TOTAL_PRICE = PRICE * QNTYX;
                COST = COST_WITHOUT_TAX_SU;
                COST_INCL_TAX = COST_WITH_TAX_SU;
                COST_EXCL_TAX = COST_WITHOUT_TAX_SU;
                MRP = MRP_SU;
            }
            PRICE_EXCL_TAX = PRICE;
            PRICE_INCL_TAX = PRICE * (1 + (totalTaxRatePerc / 100));
        }

        let baseUnitPrice = PRICE > 0 ? PRICE : (parseFloat($("#PRICE").val()) || 0);

        if (inclusive) {
            PRICE_INCL_TAX = baseUnitPrice;
            PRICE_EXCL_TAX = baseUnitPrice / (1 + (totalTaxRatePerc / 100));

            let treadDiscIncl = baseUnitPrice * (TREAD_DISC_PERCENTAGE / 100);
            let discPriceInclTax = Math.max(0, baseUnitPrice - treadDiscIncl);

            TREAD_DISCOUNTED_PRICE_INCL_TAX = discPriceInclTax;
            TREAD_DISCOUNTED_PRICE_EXCL_TAX = discPriceInclTax / (1 + (totalTaxRatePerc / 100));
            TREAD_DISC_AMOUNT = PRICE_EXCL_TAX - TREAD_DISCOUNTED_PRICE_EXCL_TAX;
            TREAD_DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE_EXCL_TAX;
        } else {
            PRICE_EXCL_TAX = baseUnitPrice;
            PRICE_INCL_TAX = baseUnitPrice * (1 + (totalTaxRatePerc / 100));

            TREAD_DISC_AMOUNT = baseUnitPrice * (TREAD_DISC_PERCENTAGE / 100);
            let discPriceExclTax = Math.max(0, baseUnitPrice - TREAD_DISC_AMOUNT);

            TREAD_DISCOUNTED_PRICE_EXCL_TAX = discPriceExclTax;
            TREAD_DISCOUNTED_PRICE_INCL_TAX = discPriceExclTax * (1 + (totalTaxRatePerc / 100));
            TREAD_DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE_EXCL_TAX;
        }

        TOTAL_TREAD_DISC = TREAD_DISC_AMOUNT * QNTYX;
        TOTAL_TREAD_DISC_INCL_TAX = (PRICE_INCL_TAX - TREAD_DISCOUNTED_PRICE_INCL_TAX) * QNTYX;
        TOTAL_TREAD_DISC_EXCL_TAX = (PRICE_EXCL_TAX - TREAD_DISCOUNTED_PRICE_EXCL_TAX) * QNTYX;

        CASH_DISC_AMOUNT = TREAD_DISCOUNTED_PRICE * (CASH_DISC_PERCENTAGE / 100);
        DISCOUNTED_PRICE = Math.max(0, TREAD_DISCOUNTED_PRICE - CASH_DISC_AMOUNT);

        TAX_AMOUNT = DISCOUNTED_PRICE * (TAX_PERCENTAGE / 100);
        CESS_AMOUNT = DISCOUNTED_PRICE * (CESS_PERCENTAGE / 100);

        DISC_PRICE_INCL_TAX = DISCOUNTED_PRICE + TAX_AMOUNT + CESS_AMOUNT;
        DISC_PRICE_EXCL_TAX = DISCOUNTED_PRICE;

        TOTAL_CASH_DISC = CASH_DISC_AMOUNT * QNTYX;
        TOTAL_CASH_DISC_INCL_TAX = (TREAD_DISCOUNTED_PRICE_INCL_TAX - DISC_PRICE_INCL_TAX) * QNTYX;
        TOTAL_CASH_DISC_EXCL_TAX = CASH_DISC_AMOUNT * QNTYX;

        ITEM_TOTAL = PRICE * QNTYX;
        ITEM_TOTAL_INCL_TAX = PRICE_INCL_TAX * QNTYX;
        ITEM_TOTAL_EXCL_TAX = PRICE_EXCL_TAX * QNTYX;
        MRP_TOTAL = MRP * QNTYX;

        BILLED_AMOUNT = PRICE * QNTYX;
        BILLED_AMOUNT_INCL_TAX = PRICE_INCL_TAX * QNTYX;
        BILLED_AMOUNT_EXCL_TAX = PRICE_EXCL_TAX * QNTYX;

        TOTAL_TAX_AMOUNT = TAX_AMOUNT * QNTYX;
        TOTAL_CESS_AMOUNT = CESS_AMOUNT * QNTYX;
        TOTAL_TAX = TOTAL_TAX_AMOUNT + TOTAL_CESS_AMOUNT;

        TOTAL_AMOUNT = DISC_PRICE_INCL_TAX * QNTYX;
        TOTAL_AMOUNT_INCL_TAX = DISC_PRICE_INCL_TAX * QNTYX;
        TOTAL_AMOUNT_EXCL_TAX = DISC_PRICE_EXCL_TAX * QNTYX;

        TOTAL_DISC_AMOUNT = TOTAL_TREAD_DISC + TOTAL_CASH_DISC;

        COST_TOTAL = COST * QNTYX;
        COST_TOTAL_INCL_TAX = COST_INCL_TAX * QNTYX;
        COST_TOTAL_EXCL_TAX = COST_EXCL_TAX * QNTYX;

        PROFIT_AMOUNT = (DISCOUNTED_PRICE * QNTYX) - COST_TOTAL_EXCL_TAX;
        MARGIN_PERCENTAGE = (DISCOUNTED_PRICE * QNTYX) > 0 ? (PROFIT_AMOUNT / (DISCOUNTED_PRICE * QNTYX)) * 100 : 0;
        MARKUP_PERCENTAGE = COST_TOTAL_EXCL_TAX > 0 ? (PROFIT_AMOUNT / COST_TOTAL_EXCL_TAX) * 100 : 0;

        $('#SUB_TOTAL').text(parseFloat(ITEM_TOTAL_EXCL_TAX).toFixed(2));
        $('#ITEM_DISCOUNT').text(parseFloat(TOTAL_TREAD_DISC).toFixed(2));
        $('#TAXALBE_AMOUNT').text(parseFloat(TOTAL_TREAD_DISC_EXCL_TAX).toFixed(2));
        $('#TAX_AMOUNT').text(parseFloat(TOTAL_TAX).toFixed(2));
        $('#GRAND_TOTAL').text(parseFloat(TOTAL_AMOUNT_INCL_TAX).toFixed(2));
        $('#EXTRA_CHARGE').val(parseFloat(charged_amount).toFixed(2));
        $('#ADJUSTMENT_AMOUNT').val(parseFloat(adjustment_amount).toFixed(2));

        if (!$('#TREAD_DISC_AMOUNT').is(':focus')) {
            $('#TREAD_DISC_AMOUNT').val(parseFloat(TREAD_DISC_AMOUNT).toFixed(2));
        }
        if (!$('#TREAD_DISC_PERCENTAGE').is(':focus')) {
            $('#TREAD_DISC_PERCENTAGE').val(parseFloat(TREAD_DISC_PERCENTAGE).toFixed(2));
        }
        $('#TF_GRAND_TOTAL').val(parseFloat((TOTAL_AMOUNT_INCL_TAX + charged_amount) - adjustment_amount).toFixed(2));
    };

    const getFirstSecondOfDate = (dateString) => {
        if (!dateString)
            return Math.floor(Date.now() / 1000);
        var parts = dateString.split('-');
        var year = parseInt(parts[2], 10);
        var month = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[0], 10);
        var date = new Date(year, month, day, 0, 0, 1);
        return Math.floor(date.getTime() / 1000);
    };

    const getCurrentTimeInSeconds = () => Math.floor(Date.now() / 1000);

    const setSaleItemHsnOnly = (hsnOnly) => {
        $("#item_add_form").find("#QNTY, #UNIT, #PRICE, #DESCRIPTION, #TREAD_DISC_PERCENTAGE, #TREAD_DISC_AMOUNT, #GODOWN_ID")
            .prop("disabled", hsnOnly);
    };

    const editBtnClick = (item_id, lineId) => {
        if (!item_id) {
            proceedWithEdit(item_id, lineId);
            return;
        }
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
                    let json = safeJsonParse(resp);
                    if (parseInt(json.SUCCESS) > 0 && json.RS) {
                        searchItemMasterList.push(json.RS);
                        updateItemNameOption(searchItemMasterList);
                    }
                    proceedWithEdit(item_id, lineId);
                }
            });
        } else {
            proceedWithEdit(item_id, lineId);
        }
    };

    const proceedWithEdit = (itemId, lineId) => {
        const item = dataArrayInvoiceItem.find(line => lineId > 0 && parseInt(line.ID, 10) === lineId);
        if (!item)
            return;

        const itemdata = searchItemMasterList.find(itemx => parseInt(itemx.ID, 10) === itemId);

        setSaleItemHsnOnly(!itemdata);
        $("#ITEM_NAME").val(item.ITEM_NAME);
        $("#DESCRIPTION").val(item.DESCRIPTION);
        $("#create_update_invoice_item_offcanvas").offcanvas('show');
        $('#create_update_invoice_item_offcanvas').one('shown.bs.offcanvas', function () {
            $(itemdata ? '#QNTY' : '#sale_item_hsn_code').focus();
        });

        if (selectizeItemNameSearch)
            selectizeItemNameSearch.setValue(item.PRICING_ID, true);
        if (itemdata)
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
            if (itemdata.ALT_UNIT)
                dropdown.append(`<option value="${itemdata.ALT_UNIT}">${itemdata.ALT_UNIT}</option>`);
        }
        dropdown.val(QNTY_UNIT);

        if (itemdata) {
            Calclute();
        } else {
            $("#TF_GRAND_TOTAL").val(parseFloat(item.TOTAL_AMOUNT || 0).toFixed(2));
        }
        ItemCode = itemId;
        $("#QNTY").val(item.QNTY);
        $("#PRICE").val(parseFloat(item.PRICE).toFixed(2));
        $("#DESCRIPTION").val(item.DESCRIPTION);
        $("#TREAD_DISC_PERCENTAGE").val(parseFloat(item.TREAD_DISC_PERCENTAGE).toFixed(2));
        $("#sale_item_hsn_code").val(item.HSN_CODE || '');
        editingSaleLine = { item: item, fields: saleLineEditFields() };
    };

    const delete_invoice_item = () => {
        $("#invoicetable").on("click", ".item-delete", function (e) {
            e.preventDefault();
            var itemId = $(this).attr('id');
            ItemCode = itemId;
            Swal.fire({
                title: "Are you sure?",
                text: "Delete line item from invoice?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!"
            }).then(function (result) {
                if (result.isConfirmed) {
                    var existingItemIndex = dataArrayInvoiceItem.findIndex(item => parseInt(item.PRICING_ID) === parseInt(itemId));
                    if (existingItemIndex !== -1) {
                        var existingItem = dataArrayInvoiceItem.splice(existingItemIndex, 1)[0];
                        $.ajax({
                            url: '/api/sale_save/sale_item_delete',
                            type: 'POST',
                            data: JSON.stringify(existingItem),
                            contentType: 'application/json',
                            headers: {
                                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                'mid': <?= Session::getCompanyId() ?>,
                                'uid': <?= Session::getAppUserId() ?>,
                                'channel': 'WEB',
                                'request-on': Date.now()
                            },
                            success: (resp) => {
                                let json = safeJsonParse(resp);
                                if (parseInt(json.SUCCESS) > 0) {
                                    if (json.RS) {
                                        master = json.RS;
                                        set_master_data();
                                    }
                                    toastr.success("Item deleted successfully!");
                                    populateInvoiceTable();
                                } else {
                                    toastr.error(json.MESSAGE || "Failed to delete item.");
                                }
                            }
                        });
                    }
                }
            });
        });
    };

    const new_ledger_create_from_open = () => {
        $(document).on("click", "#add_ledger_btn", () => {
            $("#create_ledger_offcanvas").offcanvas("show");
        });
    };

    const recived_payment = () => {
        $(document).on("click", "#recived_payment", () => {
            if (masterId > 0) {
                const selectedLedger = ledgerMasterList.find(l => parseInt(l.ID) === parseInt(ledger_id)) || null;
                const initialPhone = (master && master.BUYER_PHONE_NO && master.BUYER_PHONE_NO.trim() !== '')
                        ? master.BUYER_PHONE_NO
                        : (selectedLedger ? (selectedLedger.PHONE_NO || selectedLedger.MOBILE_NO || '') : (master ? (master.PHONE_NO || '') : ''));

                const initialName = (master && master.BUYER_NAME && master.BUYER_NAME.trim() !== '')
                        ? master.BUYER_NAME
                        : (selectedLedger ? (selectedLedger.LEDGER_NAME || selectedLedger.text || '') : (master ? (master.LEDGER_NAME || '') : ''));

                const initialCash = (master && parseFloat(master.RECEIPT_TO_CASH) > 0)
                        ? parseFloat(master.RECEIPT_TO_CASH)
                        : (parseFloat(grand_total) || 0);

                const initialBank = (master && parseFloat(master.RECEIPT_TO_BANK) > 0)
                        ? parseFloat(master.RECEIPT_TO_BANK)
                        : 0;

                $("#payment-cash").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#CLIENT_PHONE").val(initialPhone).focus();
                    $("#CLIENT_NAME").val(initialName);
                    $("#RECEIPT_TO_CASH").val(initialCash > 0 ? initialCash.toFixed(2) : "0.00");
                    $("#RECEIPT_TO_BANK").val(initialBank > 0 ? initialBank.toFixed(2) : "0.00");

                    calculateModalChange();
                }).modal("show");
            } else {
                toastr.info("Please add at least one item to invoice first.", "Invoice Empty");
            }
        });
    };

    const shipping_details = () => {
        $(document).on("click", "#shipping_details", () => {
            if (masterId > 0) {
                $("#Shipign_Details").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#SHIPPING_BILL_NO").focus().val(master.SHIPPING_BILL_NO || '');
                    $("#SHIPPING_BILL_DATE").val(master.SHIPPING_BILL_DATE || '');
                    $("#SHIP_TO_GSTIN").val(master.SHIP_TO_GSTIN || '');
                    $("#SHIP_TO_LEGAL_NAME").val(master.SHIP_TO_LEGAL_NAME || '');
                    $("#SHIP_TO_TRADE_NAME").val(master.SHIP_TO_TRADE_NAME || '');
                    $("#SHIP_TO_ADDRESS1").val(master.SHIP_TO_ADDRESS1 || '');
                    $("#SHIP_TO_ADDRESS2").val(master.SHIP_TO_ADDRESS2 || '');
                    $("#SHIP_TO_LOCATION").val(master.SHIP_TO_LOCATION || '');
                    $("#SHIP_TO_PINCODE").val(master.SHIP_TO_PINCODE || '');
                    $("#SHIP_TO_STATE_CODE").val(master.SHIP_TO_STATE_CODE || '');
                    $("#DELIVERY_MODE").val(master.DELIVERY_MODE || '');
                    $("#DELIVERY_NOTE").val(master.DELIVERY_NOTE || '');
                }).modal("show");
            } else {
                toastr.info("Please add at least one item to create invoice master.", "Invoice Empty");
            }
        });
    };

    const transpoter_details = () => {
        $(document).on("click", "#transpoter_details", () => {
            if (masterId > 0) {
                $("#Transpoter_Details").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#TRANSPORTER_ID").focus().val(master.TRANSPORTER_ID || '');
                    $("#TRANSPORTER_NAME").val(master.TRANSPORTER_NAME || '');
                    $("#TRANSPORT_MODE_CODE").val(master.TRANSPORT_MODE_CODE || '1');
                    $("#TRANSPORT_DISTANCE").val(master.TRANSPORT_DISTANCE || '');
                    $("#VEHICLE_NO").val(master.VEHICLE_NO || '');
                    $("#VEHICLE_TYPE").val(master.VEHICLE_TYPE || 'R');
                    $("#TRANS_DOC_NO").val(master.TRANS_DOC_NO || '');
                    $("#TRANS_DOC_DATE").val(master.TRANS_DOC_DATE || '');
                }).modal("show");
            } else {
                toastr.info("Please add at least one item to create invoice master.", "Invoice Empty");
            }
        });
    };

    const Extra_Details = () => {
        $(document).on("click", "#Extra_Details_btn", () => {
            if (masterId > 0) {
                $("#Extra_Details").off("shown.bs.modal").on("shown.bs.modal", function () {
                    $("#ORDER_NO").val(master.ORDER_NO || '').focus();
                    $("#ORDER_DATE").val(master.ORDER_DATE || '');
                    $("#ORDER_REFF").val(master.ORDER_REFF || '');
                }).modal("show");
            } else {
                toastr.info("Please add at least one item to create invoice master.", "Invoice Empty");
            }
        });
    };

    const submit_new_ledger_form = () => {
        $(document).off("click", "#submitledgerbutton").on("click", "#submitledgerbutton", async (e) => {
            try {
                e.preventDefault();
                $("#submitledgerbutton").prop('disabled', true);
                if (checkIsEmpty("#N_LEDGER_NAME")) {
                    toastr.error("Customer name field is required!", "Form Validation");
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
                const json = safeJsonParse(response);
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    $("#new_ledger_form")[0].reset();
                    $("#create_ledger_offcanvas").offcanvas("hide");
                    toastr.success("Customer created successfully!");
                    ledger_id = success;
                    await load_ledger_master_list();
                } else {
                    toastr.error(json.MESSAGE || "Failed to create customer ledger");
                }
            } catch (error) {
                console.error("Error submitting ledger form:", error);
                toastr.error("An error occurred while creating ledger");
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
                const json = safeJsonParse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Discount updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update discount.");
                }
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
                const json = safeJsonParse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Discount updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update discount.");
                }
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
                const json = safeJsonParse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Extra charge updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update extra charge.");
                }
            }
        });
    };

    const updateAdjustment = () => {
        $("#ADJUSTMENT_ID").val(masterId);
        $.ajax({
            url: '/api/sale_save/update_amount',
            type: 'POST',
            data: $('#adjustment_form').serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (resp) {
                const json = safeJsonParse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Adjustment updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                } else {
                    toastr.error("Failed to update adjustment.");
                }
            }
        });
    };

    const focusItemSearch = () => {
        setTimeout(() => {
            if (selectizeItemNameSearch && selectizeItemNameSearch.focus) {
                selectizeItemNameSearch.focus();
            } else {
                $('#item_name_search-selectized').focus();
            }
        }, 300);
    };

    function processItemCodeScan(foundItem) {
        initItemData(foundItem);
        QNTY = 1;
        QNTY_UNIT = foundItem.ALT_UNIT || foundItem.UNIT;
        UNIT = foundItem.UNIT;
        ALT_UNIT = foundItem.ALT_UNIT;
        PRICE = parseFloat(foundItem.PRICE_WITH_TAX_SU || foundItem.PRICE_WITH_TAX || 0);
        COST = parseFloat(foundItem.COST_WITH_TAX_SU || foundItem.COST_WITH_TAX || 0);
        COST_INCL_TAX = COST;
        COST_EXCL_TAX = parseFloat(foundItem.COST_WITHOUT_TAX_SU || 0);
        TREAD_DISC_PERCENTAGE = 0;
        TAX_PERCENTAGE = parseFloat(foundItem.TAX_PERCENTAGE || 0);
        CESS_PERCENTAGE = parseFloat(foundItem.CESS_PERCENTAGE || 0);

        const existingItemIndex = dataArrayInvoiceItem.findIndex(item => parseInt(item.PRICING_ID) === parseInt(foundItem.ID));
        if (existingItemIndex !== -1) {
            const existingItem = dataArrayInvoiceItem[existingItemIndex];
            QNTY = parseFloat(existingItem.QNTY || 0) + 1;
            Calclute();
            updateInvoiceItem(foundItem);
        } else {
            Calclute();
            let newItem = createNewItem(foundItem);
            dataArrayInvoiceItem.push(newItem);
            sendInvoiceDataToServer(dataArrayInvoiceItem.length - 1);
        }
        populateInvoiceTable();
    }

    function calculateModalChange() {
        const cash = parseFloat($("#RECEIPT_TO_CASH").val()) || 0;
        const bank = parseFloat($("#RECEIPT_TO_BANK").val()) || 0;
        const totalPaid = cash + bank;
        const gTotal = parseFloat(grand_total) || 0;
        const change = totalPaid > gTotal ? (totalPaid - gTotal) : 0;
        $("#CHANGE_COIN").val(change.toFixed(2));
    }

    function updateCashAndTotal() {
        $(document).on("input keyup change", "#RECEIPT_TO_CASH, #RECEIPT_TO_BANK", function () {
            calculateModalChange();
        });

        $(".quick-cash input[type='radio']").on("click", function () {
            const $label = $(this).next("label");
            const addAmount = parseFloat($label.text()) || 0;
            const $cashField = $("#RECEIPT_TO_CASH");
            const currentCash = parseFloat($cashField.val()) || 0;
            const newCash = currentCash + addAmount;
            $cashField.val(newCash.toFixed(2));

            calculateModalChange();
        });
    }

    function Reciept() {
        $("#rSubmit").off('click').on("click", function (event) {
            event.preventDefault();
            if (!masterId || masterId <= 0)
                return;
            $.ajax({
                type: 'POST',
                url: '/api/sale_save/receipt_on_sale/' + masterId,
                data: $("#recept").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (resp) {
                    const json = safeJsonParse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Receipt updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#payment-cash').modal('hide');
                    } else {
                        toastr.error("Failed to update receipt.");
                    }
                }
            });
        });
    }

    function shipping_Submit() {
        $("#shipping_Submit").off('click').on("click", function (event) {
            event.preventDefault();
            if (!masterId || masterId <= 0)
                return;
            $.ajax({
                type: 'POST',
                url: '/api/sale_save/update_data/' + masterId,
                data: $("#shipping").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    const json = safeJsonParse(response);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Shipping details updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#Shipign_Details').modal('hide');
                    } else {
                        toastr.error("Failed to update shipping details.");
                    }
                }
            });
        });
    }

    function transpoter_Submit() {
        $("#transpoter_Submit").off('click').on("click", function (event) {
            event.preventDefault();
            if (!masterId || masterId <= 0)
                return;
            $.ajax({
                type: 'POST',
                url: '/api/sale_save/update_data/' + masterId,
                data: $("#transpoter").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    const json = safeJsonParse(response);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Transporter details updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#Transpoter_Details').modal('hide');
                    } else {
                        toastr.error("Failed to update transporter details.");
                    }
                }
            });
        });
    }

    function extra_Submit() {
        $("#extra_Submit").off('click').on("click", function (event) {
            event.preventDefault();
            if (!masterId || masterId <= 0)
                return;
            $.ajax({
                type: 'POST',
                url: '/api/sale_save/update_data/' + masterId,
                data: $("#extra_details_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: function (response) {
                    const json = safeJsonParse(response);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Extra details updated successfully!");
                        master = json.RS;
                        set_master_data();
                        $('#Extra_Details').modal('hide');
                    } else {
                        toastr.error("Failed to update extra details.");
                    }
                }
            });
        });
    }

    const changeLedgerName = () => {
        let id = $("#ledger_name").val();
        if (!id)
            return;
        let found_ledger = ledgerMasterList.find(ledger => parseInt(ledger.ID) === parseInt(id));
        if (found_ledger && parseInt(ledger_id) !== parseInt(id)) {
            ledger_id = found_ledger.ID;
            ledgerName = found_ledger.LEDGER_NAME;
            if (masterId > 0) {
                $.ajax({
                    url: "/api/sale_save/change_ledger",
                    type: "POST",
                    data: {
                        MASTER_ID: masterId,
                        LEDGER_ID: found_ledger.ID,
                        LEDGER_NAME: found_ledger.LEDGER_NAME,
                        VOUCHER_GROUP: found_ledger.PARENT_GROUP_ID
                    },
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'channel': 'WEB',
                        'request-on': Date.now()
                    },
                    success: () => {
                        toastr.success("Customer ledger updated successfully!");
                        focusItemSearch();
                    }
                });
            } else {
                focusItemSearch();
            }
        } else if (found_ledger) {
            ledgerName = found_ledger.LEDGER_NAME;
        }
    };

    function updateTaxModeOnServer() {
        if (!masterId || masterId <= 0)
            return;
        var data = {
            ID: masterId,
            IS_INCLUSIVE_OF_TAX: inclusive ? "YES" : "NO"
        };
        $.ajax({
            url: '/api/sale_save/update_data/' + masterId,
            type: 'POST',
            data: data,
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function (response) {
                const json = safeJsonParse(response);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Tax mode updated successfully!");
                    master = json.RS;
                    set_master_data();
                    load_invoice_item_list();
                }
            }
        });
    }

    function changedate() {
        const dateValue = $("#LONGDATE").val();
        if (!dateValue || !masterId || masterId <= 0)
            return;
        $.ajax({
            url: '/api/sale_save/change_date',
            type: 'POST',
            data: {
                "ID": masterId,
                "DATE": getFirstSecondOfDate(dateValue)
            },
            headers: {
                'Authorization': `Bearer ${'<?= Session::getAppKey() ?>'}`,
                'mid': `${'<?= Session::getCompanyId() ?>'}`,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function () {
                toastr.success("Invoice date updated successfully!");
            }
        });
    }

    function change_invoice_no() {
        const dateValue = $("#voucherNo").val();
        if (!dateValue || !masterId || masterId <= 0)
            return;
        $.ajax({
            url: '/api/sale_save/change_voucher_no/' + masterId,
            type: 'POST',
            data: {
                "VOUCHER_NO": dateValue
            },
            headers: {
                'Authorization': `Bearer ${'<?= Session::getAppKey() ?>'}`,
                'mid': `${'<?= Session::getCompanyId() ?>'}`,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: function () {
                toastr.success("Voucher number updated successfully!");
            }
        });
    }

    const printInvoice = () => {
        if (masterId > 0) {
            window.open('/print_action/sale/<?= Session::getCompanyUUID() ?>/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
        }
    };

    const pdfInvoice = () => {
        if (masterId > 0) {
            window.open('/print_action/invoice_pdf/<?= Session::getCompanyUUID() ?>/A4/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
        }
    };

    const sale_invoice_on_whatsapp = () => {
        const btn = $("#sendWhatsappBtn");
        const originalBtnHtml = btn.html();

        if (checkIsEmpty("#mobileNumber")) {
            toastr.warning("Mobile number is required!", "Form Validation");
            return false;
        }

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Sending...');

        $.ajax({
            url: "/api/share_document/sale_invoice_on_whatsapp",
            type: "POST",
            data: $("#whatsApp_share_form").serialize(),
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = safeJsonParse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Invoice sent successfully via WhatsApp!", "Success");
                    $('#shareModal').modal('hide');
                } else {
                    toastr.error(json.MESSAGE || "Failed to send invoice via WhatsApp.");
                }
            },
            error: (xhr) => {
                toastr.error(xhr.responseJSON?.MESSAGE || "An error occurred while sending WhatsApp message.");
            },
            complete: () => {
                btn.prop('disabled', false).html(originalBtnHtml);
            }
        });
    };
</script>
