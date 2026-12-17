<?php
$recurringDb = DbManager::pdo(Config::getDatabase());
$recurringGodowns = RecurringInvoiceEngine::godownEnabled($recurringDb)
    ? $recurringDb->query("SELECT ID, GODOWN_NAME FROM " . tableName::INVENTORY_GODOWN . " WHERE IS_ACTIVE = 1 ORDER BY GODOWN_NAME")->fetchAll()
    : null;
?>
<?php require view_path . "/global/head.php"; ?>

<style>
    .pos-header-banner {
        background: linear-gradient(135deg, #2D0160 0%, #1E0044 100%);
        padding: 14px 24px;
        margin-bottom: 0px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .pos-header-banner h4 {
        color: #ffffff;
        font-weight: 700;
        font-size: 1.25rem;
        margin-bottom: 2px;
        letter-spacing: -0.2px;
    }
    .pos-header-banner h6 {
        color: rgba(255, 255, 255, 0.85);
        font-size: 0.825rem;
        font-weight: 400;
        margin-bottom: 0;
    }
    .pos-header-actions a {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        transition: all 0.2s ease;
    }
    .pos-header-actions a:hover {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .section-card {
        background: #ffffff;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        transition: border-color 0.2s ease;
    }
    .section-card:hover {
        border-color: #dee2e6;
    }
    .section-title {
        font-weight: 700;
        font-size: 0.95rem;
        color: #2D0160;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 14px;
    }
    .section-title i {
        font-size: 1.15rem;
    }
    .kpi-total-box {
        background: linear-gradient(135deg, #2D0160 0%, #1c003d 100%);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        min-height: 110px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 8px 24px -4px rgba(45, 1, 96, 0.25);
        transition: all 0.25s ease;
    }
    .kpi-total-box::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 120px;
        height: 120px;
        background: radial-gradient(circle, rgba(52, 211, 153, 0.2) 0%, rgba(255, 255, 255, 0) 70%);
        pointer-events: none;
        border-radius: 50%;
    }
    .kpi-total-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px -4px rgba(45, 1, 96, 0.35);
        border-color: rgba(255, 255, 255, 0.3);
    }
    .kpi-total-box .grand-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .kpi-total-box .grand-title {
        font-size: 0.725rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.9px;
        color: rgba(255, 255, 255, 0.8);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .kpi-total-box .grand-title i {
        font-size: 1rem;
        color: #f59e0b;
    }
    .kpi-total-box .grand-amount {
        font-size: 2.1rem;
        font-weight: 800;
        color: #34d399;
        margin-bottom: 8px;
        line-height: 1.15;
        letter-spacing: -0.5px;
        text-shadow: 0 2px 12px rgba(52, 211, 153, 0.3);
        text-align: right;
    }
    .kpi-total-box .item-badge-wrapper {
        display: flex;
        justify-content: flex-end;
    }
    .kpi-total-box .item-badge {
        font-size: 0.75rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.95);
        background: rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(4px);
        padding: 4px 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
    }
    .search-scan-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 18px;
    }
    .table-line-items {
        border-collapse: separate;
        border-spacing: 0;
    }
    .table-line-items thead th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        font-size: 0.825rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 12px 10px;
        border-bottom: 2px solid #cbd5e1;
    }
    .table-line-items tbody td {
        padding: 8px 10px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-line-items tbody tr:hover td {
        background-color: #f8fafc;
    }
    .table-line-items tfoot td {
        background-color: #f8fafc;
        padding: 12px 10px;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
    }
    .btn-action-remove {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        transition: all 0.15s ease;
    }
    .summary-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px;
    }
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.875rem;
        margin-bottom: 8px;
    }
    .summary-row.total-row {
        border-top: 2px dashed #cbd5e1;
        padding-top: 10px;
        margin-top: 10px;
        margin-bottom: 0;
    }
    .shortcut-pill {
        background: #e2e8f0;
        color: #334155;
        font-size: 0.725rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 4px;
        font-family: monospace;
    }
    .customer-info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.8rem;
        color: #1e40af;
        margin-top: 6px;
    }
</style>

<div class="page-wrapper pos-pg-wrapper" style="<?= settings::getSetting(settings::SIDEBAR) ? '' : 'max-width: 100%' ?>">
    <div class="content pos-design p-0">
        <!-- POS Header Banner -->
        <div class="pos-header-banner d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <a href="/subscriptions" class="btn btn-sm text-white p-1" data-bs-toggle="tooltip" title="Back to Subscriptions List">
                    <i class="ti ti-arrow-left fs-3"></i>
                </a>
                <div>
                    <h4 class="mb-0">Subscription Voucher Entry</h4>
                    <h6>Create & Configure Recurring Billing Agreement</h6>
                </div>
            </div>
            <div class="pos-header-actions d-flex align-items-center gap-2">
                <button type="button" class="btn text-white p-0" id="btn_refresh_page" onclick="location.reload();" data-bs-toggle="tooltip" title="Refresh Page">
                    <a href="javascript:void(0);"><i class="ti ti-refresh fs-5"></i></a>
                </button>
                <button type="button" class="btn text-white p-0" id="collapse-header" data-bs-toggle="tooltip" title="Toggle Header">
                    <a href="javascript:void(0);"><i class="ti ti-chevron-up fs-5"></i></a>
                </button>
            </div>
        </div>

        <form id="subscriptionVoucherForm" autocomplete="off">
            <input type="hidden" name="ID" id="sub_id" value="0">
            <input type="hidden" name="VCH_TYPE" value="SUBSCRIPTION">
            <input type="hidden" name="VCH_GROUP" value="SALE">

            <div class="row pos-wrapper g-0">
                <div class="col-12">
                    <div class="card border-0 rounded-0 shadow-none">
                        <div class="card-body p-3 p-md-4">

                            <!-- Top Section: Party & Subscription Configuration -->
                            <div class="row g-3 mb-4">
                                <div class="col-xl-9 col-lg-8 col-12">
                                    <div class="section-card p-3 h-100">
                                        <div class="section-title">
                                            <i class="ti ti-user-check"></i> Customer & Schedule Details
                                        </div>
                                        <div class="row g-3">
                                            <!-- Customer Selector -->
                                            <div class="col-lg-6 col-md-12 col-12">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    Customer / Party Name <span class="text-danger">*</span>
                                                </label>
                                                <div class="d-flex gap-2">
                                                    <div class="flex-grow-1">
                                                        <select id="sub_ledger_name" required>
                                                            <option value="">Select Customer / Ledger Name...</option>
                                                        </select>
                                                    </div>
                                                    <button type="button" class="btn btn-dark d-flex align-items-center justify-content-center px-3" id="add_ledger_btn" title="Add New Customer (Alt+C)" style="height: 38px;">
                                                        <i class="ti ti-plus me-1"></i> New
                                                    </button>
                                                </div>
                                                <div id="customer_detail_badge" class="customer-info-box d-none">
                                                    <span id="cust_phone_badge"></span>
                                                    <span id="cust_gstin_badge" class="ms-2"></span>
                                                </div>
                                            </div>

                                            <!-- Billing Frequency -->
                                            <div class="col-lg-3 col-md-6 col-12">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    Billing Frequency <span class="text-danger">*</span>
                                                </label>
                                                <select class="form-select" name="RECURRING_FREQUENCY" id="sub_frequency" required>
                                                    <option value="MONTHLY" selected>Monthly</option>
                                                    <option value="QUARTERLY">Quarterly (3 Months)</option>
                                                    <option value="SEMIANNUALLY">Semi-Annually (6 Months)</option>
                                                    <option value="ANNUALLY">Annually (1 Year)</option>
                                                    <option value="WEEKLY">Weekly</option>
                                                    <option value="DAILY">Daily</option>
                                                    <option value="CUSTOM">Custom Days</option>
                                                </select>
                                            </div>

                                            <!-- Custom Days Input -->
                                            <div class="col-lg-3 col-md-6 col-12 d-none" id="custom_days_wrapper">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    Custom Interval (Days) <span class="text-danger">*</span>
                                                </label>
                                                <input type="number" class="form-control" name="RECURRING_CUSTOM_DAYS" id="sub_custom_days" placeholder="e.g. 15" min="1">
                                            </div>

                                            <?php if ($recurringGodowns !== null) { ?>
                                                <div class="col-12 mb-3">
                                                    <label class="form-label" for="sub_godown">Godown</label>
                                                    <select class="form-select" id="sub_godown" required>
                                                        <option value="">Select godown</option>
                                                        <?php foreach ($recurringGodowns as $godown) { ?>
                                                            <option value="<?= (int) $godown['ID'] ?>"><?= htmlspecialchars($godown['GODOWN_NAME'], ENT_QUOTES, 'UTF-8') ?></option>
                                                        <?php } ?>
                                                    </select>
                                                </div>
                                            <?php } ?>
                                            <div class="col-lg-3 col-md-6 col-12">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    Start Date <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white text-muted"><i class="ti ti-calendar"></i></span>
                                                    <input type="date" class="form-control" name="RECURRING_START_DATE" id="sub_start_date" required>
                                                </div>
                                            </div>

                                            <!-- First / Next Billing Date -->
                                            <div class="col-lg-3 col-md-6 col-12">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    Next Billing Date <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white text-primary"><i class="ti ti-calendar-event"></i></span>
                                                    <input type="date" class="form-control fw-bold text-primary" name="RECURRING_NEXT_RUN_DATE" id="sub_next_run_date" required>
                                                </div>
                                            </div>

                                            <!-- End Date -->
                                            <div class="col-lg-3 col-md-6 col-12">
                                                <label class="form-label fw-semibold text-dark mb-1">
                                                    End Date <span class="text-muted fw-normal fs-12">(Optional)</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white text-muted"><i class="ti ti-calendar-off"></i></span>
                                                    <input type="date" class="form-control" name="RECURRING_END_DATE" id="sub_end_date">
                                                </div>
                                            </div>

                                            <!-- Switch Controls -->
                                            <div class="col-lg-3 col-md-6 col-12 d-flex align-items-center">
                                                <div class="pt-2">
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" name="RECURRING_AUTO_EMAIL" id="sub_auto_email" value="1" checked>
                                                        <label class="form-check-label fw-semibold text-dark fs-13" for="sub_auto_email">
                                                            <i class="ti ti-mail text-primary me-1"></i> Auto Email Invoice
                                                        </label>
                                                    </div>
                                                    <div class="form-check form-switch mb-2">
                                                        <input class="form-check-input" type="checkbox" name="RECURRING_AUTO_WHATSAPP" id="sub_auto_whatsapp" value="1">
                                                        <label class="form-check-label fw-semibold text-dark fs-13" for="sub_auto_whatsapp">Send WhatsApp invoice notification</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Grand Total KPI Card -->
                                <div class="col-xl-3 col-lg-4 col-12">
                                    <div class="kpi-total-box shadow-sm">
                                        <div class="grand-header">
                                            <div class="grand-title">
                                                <i class="ti ti-receipt-2"></i> Subscription Grand Total
                                            </div>
                                            <div class="spinner-grow spinner-grow-sm text-success" role="status" style="width: 8px; height: 8px; animation-duration: 1.5s;" title="Live Calculation">
                                                <span class="visually-hidden">Live</span>
                                            </div>
                                        </div>
                                        <div class="grand-amount" id="totalAmountX">₹0.00</div>
                                        <div class="item-badge-wrapper">
                                            <div class="item-badge" id="totalItemsBadge">
                                                <i class="ti ti-box text-warning"></i> <span id="totalItemsCount">1</span> Product(s) Selected
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Search & Barcode Toolbar -->
                            <div class="search-scan-bar mb-3">
                                <div class="row g-3 align-items-center">
                                    <div class="col-lg-7 col-md-6 col-12">
                                        <label class="form-label fw-semibold text-dark mb-1">
                                            <i class="ti ti-search text-primary me-1"></i> Search Subscription Product / Service Item
                                        </label>
                                        <select id="item_name_search">
                                            <option value="">Search by product title, code, or HSN...</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-5 col-md-6 col-12">
                                        <label class="form-label fw-semibold text-dark mb-1">
                                            <i class="ti ti-barcode text-dark me-1"></i> Scan Barcode / Item Code
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white"><i class="ti ti-scan"></i></span>
                                            <input type="text" class="form-control" id="item_barcode" placeholder="Scan barcode or enter code & press Enter...">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Line Items Header & Action Bar -->
                            <div class="mb-3">
                                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                    <i class="ti ti-list-check text-primary fs-4"></i> Line Items & Recurring Products
                                </h6>
                            </div>

                            <!-- Line Items Table -->
                            <div class="table-responsive mb-4 rounded-3 border">
                                <table class="table table-hover table-line-items mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 4%;" class="text-center">#</th>
                                            <th style="width: 30%;">Product / Service Description</th>
                                            <th style="width: 12%;" class="text-end">Rate (Excl. Tax ₹)</th>
                                            <th style="width: 10%;" class="text-end">QTY</th>
                                            <th style="width: 11%;" class="text-center">GST Rate</th>
                                            <th style="width: 11%;" class="text-end">Taxable (₹)</th>
                                            <th style="width: 10%;" class="text-end">Tax Amt (₹)</th>
                                            <th style="width: 12%;" class="text-end">Total (₹)</th>
                                            <th style="width: 4%;" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="invoicetable">
                                        <tr class="item-row" data-item-id="0">
                                            <td class="row-num text-center fw-bold text-muted">1</td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm item-name" placeholder="Item name or Service description" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-rate" value="0.00" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-qty" value="1" min="0.01" required>
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm text-center item-tax-pct">
                                                    <option value="0">0%</option>
                                                    <option value="5">5%</option>
                                                    <option value="12">12%</option>
                                                    <option value="18" selected>18%</option>
                                                    <option value="28">28%</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-taxable bg-light" value="0.00" readonly>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-tax-amt bg-light" value="0.00" readonly>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-total bg-light fw-bold text-dark" value="0.00" readonly>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-outline-danger btn-action-remove remove-row" title="Remove Item">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3" class="text-uppercase text-dark fs-13">Totals</td>
                                            <td class="text-end text-dark" id="totalQnty">1.00</td>
                                            <td></td>
                                            <td class="text-end text-dark" id="TOTAL_TAXABLE_SUM">₹0.00</td>
                                            <td class="text-end text-primary" id="TOTAL_TAX_SUM">₹0.00</td>
                                            <td class="text-end text-success fs-15" id="TOTAL_AMOUNT_SUM">₹0.00</td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Bottom Section: Tax Summary & Notes -->
                            <div class="row g-4 mb-4">
                                <div class="col-lg-6 col-12">
                                    <div class="section-card p-3 h-100">
                                        <label class="form-label fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                                            <i class="ti ti-file-text text-secondary"></i> Subscription Notes & Recurring Terms
                                        </label>
                                        <textarea class="form-control" name="REMARKS" id="sub_remarks" rows="5" placeholder="Enter recurring terms, contract agreement notes, billing instructions..."></textarea>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-12">
                                    <div class="summary-card shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                            <span class="fw-bold text-dark fs-14">GST Tax Supply Type</span>
                                            <select class="form-select form-select-sm w-auto fw-semibold border-primary" id="sub_tax_supply_type" name="TAX_SUPPLY_TYPE">
                                                <option value="INTRA" selected>Intra-State (CGST + SGST)</option>
                                                <option value="INTER">Inter-State (IGST)</option>
                                            </select>
                                        </div>

                                        <div class="summary-row">
                                            <span class="text-muted">Subtotal (Excl. Tax):</span>
                                            <strong class="text-dark" id="summary_taxable">₹0.00</strong>
                                        </div>

                                        <div id="cgst_sgst_rows">
                                            <div class="summary-row">
                                                <span class="text-muted">CGST:</span>
                                                <span class="fw-semibold text-dark" id="summary_cgst">₹0.00</span>
                                            </div>
                                            <div class="summary-row">
                                                <span class="text-muted">SGST:</span>
                                                <span class="fw-semibold text-dark" id="summary_sgst">₹0.00</span>
                                            </div>
                                        </div>

                                        <div id="igst_row" class="d-none">
                                            <div class="summary-row">
                                                <span class="text-muted">IGST:</span>
                                                <span class="fw-semibold text-dark" id="summary_igst">₹0.00</span>
                                            </div>
                                        </div>

                                        <div class="summary-row pb-2 mb-2 border-bottom">
                                            <span class="text-muted">Total GST Tax:</span>
                                            <strong class="text-primary" id="summary_total_tax">₹0.00</strong>
                                        </div>

                                        <div class="summary-row total-row">
                                            <h5 class="fw-bold text-dark mb-0">Grand Total:</h5>
                                            <h3 class="fw-bold text-success mb-0" id="summary_grand_total">₹0.00</h3>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Action Bar -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between pt-3 border-top gap-3">
                                <div class="d-flex align-items-center gap-2 text-muted fs-13">
                                    <i class="ti ti-keyboard text-dark fs-5"></i>
                                    <span>Shortcuts:</span>
                                    <span class="shortcut-pill">Alt + C</span> Add Customer
                                    <span class="shortcut-pill ms-2">Ctrl + S</span> Save Voucher
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="/subscriptions" class="btn btn-light px-4 fw-semibold">Cancel</a>
                                    <button type="submit" class="btn btn-success btn-lg px-4 fw-bold d-inline-flex align-items-center" id="saveVoucherBtn">
                                        <i class="ti ti-check me-2"></i> Save Subscription Voucher
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
$states = isset($data["STATES"]) ? $data["STATES"] : [];
?>
<!-- Add New Customer Offcanvas Drawer -->
<form id="new_ledger_form" autocomplete="off">
    <div class="sidebar-themesettings offcanvas offcanvas-end" id="create_ledger_offcanvas" style="width: 460px;">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark py-3 px-4">
            <div>
                <h4 class="mb-0 text-white fw-bold fs-16"><i class="ti ti-user-plus me-2"></i>Add New Customer</h4>
                <p class="mb-0 text-white-50 fs-12">Create customer ledger master</p>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas">
                <i class="ti ti-x fs-4"></i>
            </a>
        </div>
        <div class="themecard-body offcanvas-body p-4">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="LEDGER_NAME" id="N_LEDGER_NAME" required placeholder="Enter full customer or business name"/>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold">Phone No</label>
                    <input type="text" class="form-control" name="PHONE_NO" id="N_PHONE_NO" placeholder="10-digit phone number"/>
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" class="form-control" name="EMAIL" id="N_EMAIL" placeholder="customer@example.com"/>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Address</label>
                    <textarea class="form-control" name="ADDRESS" id="N_ADDRESS" rows="2" placeholder="Street address or office location"></textarea>
                </div>
                <?php if (count($states) > 0) { ?>
                    <div class="col-6">
                        <label class="form-label fw-semibold">State</label>
                        <select id="STATE_ID" class="form-select">
                            <option value="">Select State</option>
                            <?php foreach ($states as $state) { ?>
                                <option value="<?= $state["ID"] ?>"><?= $state["PLACE_NAME"] ?></option>
                            <?php } ?>
                        </select>
                        <input type="hidden" name="STATE" id="STATE" value=""/>
                        <input type="hidden" name="STATE_CODE" id="STATE_CODE" value="0"/>
                    </div>
                <?php } else { ?>
                    <div class="col-6">
                        <label class="form-label fw-semibold">State</label>
                        <input type="text" class="form-control" name="STATE" id="N_STATE"/>
                    </div>    
                <?php } ?>
                <div class="col-6">
                    <label class="form-label fw-semibold">Zip / Pincode</label>
                    <input type="text" class="form-control" name="ZIP" id="N_ZIP" placeholder="6-digit pincode"/>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">GSTIN</label>
                    <input type="text" class="form-control text-uppercase" name="GSTN" id="N_GSTN" placeholder="15-digit GSTIN number"/>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">PAN / IT No</label>
                    <input type="text" class="form-control text-uppercase" name="PAN_IT_NO" id="N_PAN_IT_NO" placeholder="10-digit PAN number"/>
                </div>
            </div>
        </div>
        <input type="hidden" name="ID" id="N_ID" value="0"/>
        <input type="hidden" name="HAS_ADDRESS" id="N_HAS_ADDRESS" value="YES"/>
        <input type="hidden" name="PARENT_GROUP_ID" id="N_PARENT_GROUP_ID" value="2"/>
        <input type="hidden" name="CHILD_GROUP_ID" id="N_CHILD_GROUP_ID" value="26"/>
        <input type="hidden" name="NATURE" id="N_NATURE" value="ASSET"/>
        <div class="p-4 pt-0">
            <div class="d-flex gap-2">
                <button type="button" id="resetbutton" class="btn btn-light w-50 fw-semibold">
                    <i class="ti ti-rotate-clockwise me-1"></i> Reset
                </button>
                <button type="submit" id="submitledgerbutton" class="btn btn-primary w-50 fw-bold">
                    <i class="ti ti-check me-1"></i> Save Customer
                </button>
            </div>
        </div>
    </div>
</form>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let stateList = <?= json_encode($states) ?>;
    let selectizeState = null;
    let selectizeLedgerName = null;
    let selectizeItemNameSearch = null;
    let ledgerMasterList = [];
    let searchItemMasterList = [];
    let ledger_id = 0;
    let ledgerName = '';
    let bsOffcanvas = null;

    function escapeHtml(text) {
        if (!text)
            return '';
        return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
    }

    function formatMoney(num) {
        let val = parseFloat(num) || 0;
        return '₹' + val.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    // Auto calculate Next Run Date based on frequency & start date
    function calculateNextRunDate(startDateStr, frequency, customDays) {
        const date = new Date(startDateStr + 'T00:00:00Z');
        if (Number.isNaN(date.getTime())) {
            return startDateStr;
        }

        const days = {DAILY: 1, WEEKLY: 7, BIWEEKLY: 14, CUSTOM: Math.max(1, parseInt(customDays, 10) || 0)};
        const months = {MONTHLY: 1, QUARTERLY: 3, SEMIANNUALLY: 6, ANNUALLY: 12};
        if (days[frequency]) {
            date.setUTCDate(date.getUTCDate() + days[frequency]);
        } else {
            const anchor = date.getUTCDate();
            date.setUTCDate(1);
            date.setUTCMonth(date.getUTCMonth() + (months[frequency] || 1));
            const lastDay = new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 0)).getUTCDate();
            date.setUTCDate(Math.min(anchor, lastDay));
        }
        return date.toISOString().slice(0, 10);
    }

    $(document).ready(function () {
        // Initialize Default Dates
        let todayStr = new Date().toISOString().split('T')[0];
        $('#sub_start_date').val(todayStr);
        $('#sub_next_run_date').val(calculateNextRunDate(todayStr, 'MONTHLY'));

        let selectizeOptionsConfig = (typeof setSelectizeOptions !== 'undefined') ? setSelectizeOptions : {};

        // Offcanvas instance for Add Customer
        const offcanvasEl = document.getElementById('create_ledger_offcanvas');
        if (offcanvasEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
            bsOffcanvas = new bootstrap.Offcanvas(offcanvasEl);
        }

        $('#add_ledger_btn').on('click', function () {
            if (bsOffcanvas) {
                bsOffcanvas.show();
            } else {
                $('#create_ledger_offcanvas').addClass('show').css('visibility', 'visible');
            }
        });

        $('#resetbutton').on('click', function () {
            $('#new_ledger_form')[0].reset();
        });

        // Initialize State Selectize
        if (stateList && stateList.length > 0) {
            $('#STATE_ID').selectize(selectizeOptionsConfig);
            if ($('#STATE_ID')[0] && $('#STATE_ID')[0].selectize) {
                selectizeState = $('#STATE_ID')[0].selectize;
                selectizeState.on('change', (value) => {
                    let data = stateList.find((item) => parseInt(item.ID) === parseInt(value));
                    if (data) {
                        $("#STATE").val(data.PLACE_NAME);
                        $("#STATE_CODE").val(data.PLACE_CODE);
                    }
                });
            }
        }

        // Frequency Change Handler
        $('#sub_frequency, #sub_custom_days').on('change input', function () {
            let freq = $('#sub_frequency').val();
            if (freq === 'CUSTOM') {
                $('#custom_days_wrapper').removeClass('d-none');
            } else {
                $('#custom_days_wrapper').addClass('d-none');
            }
            let startDate = $('#sub_start_date').val();
            let cDays = $('#sub_custom_days').val();
            $('#sub_next_run_date').val(calculateNextRunDate(startDate, freq, cDays));
        });

        $('#sub_start_date').on('change', function () {
            let startDate = $(this).val();
            let freq = $('#sub_frequency').val();
            let cDays = $('#sub_custom_days').val();
            $('#sub_next_run_date').val(calculateNextRunDate(startDate, freq, cDays));
        });

        // Customer Selectize Initialization
        $('#sub_ledger_name').selectize({
            ...selectizeOptionsConfig,
            valueField: 'value',
            labelField: 'text',
            searchField: ['text', 'ADDRESS', 'CITY', 'PHONE_NO', 'GSTN'],
            render: {
                option: function (item, escape) {
                    const addrParts = [item.ADDRESS, item.CITY, item.ZIP].filter(p => p && p.trim() !== '');
                    const fullAddress = addrParts.join(', ');
                    return `
                        <div style="padding:7px 12px;border-bottom:1px solid #f0f0f0;">
                            <div style="font-weight:600;font-size:13px;color:#1a1a2e;">${escape(item.text)}</div>
                            ${item.PHONE_NO ? `<div style="font-size:11px;color:#4b5563;"><i class="ti ti-phone" style="font-size:10px;"></i> ${escape(item.PHONE_NO)}</div>` : ''}
                            ${fullAddress ? `<div style="font-size:11px;color:#6c757d;"><i class="ti ti-map-pin" style="font-size:10px;"></i> ${escape(fullAddress)}</div>` : ''}
                        </div>
                    `;
                },
                item: function (item, escape) {
                    return `
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span style="font-weight:600;font-size:13px;">${escape(item.text)}</span>
                            ${item.PHONE_NO ? `<span style="font-size:11px;color:#4b5563;">(${escape(item.PHONE_NO)})</span>` : ''}
                        </div>
                    `;
                }
            }
        });

        if ($('#sub_ledger_name')[0] && $('#sub_ledger_name')[0].selectize) {
            selectizeLedgerName = $('#sub_ledger_name')[0].selectize;
            selectizeLedgerName.on('change', function (val) {
                let found = ledgerMasterList.find(item => parseInt(item.ID) === parseInt(val));
                if (found) {
                    ledger_id = parseInt(found.ID);
                    ledgerName = found.LEDGER_NAME;

                    // Display info badge
                    let phone = found.PHONE_NO || found.MOBILE || '';
                    let gstn = found.GSTN || '';
                    if (phone || gstn) {
                        $('#cust_phone_badge').html(phone ? `<i class="ti ti-phone me-1"></i>${phone}` : '');
                        $('#cust_gstin_badge').html(gstn ? `<i class="ti ti-receipt-2 me-1"></i>GSTIN: ${gstn}` : '');
                        $('#customer_detail_badge').removeClass('d-none');
                    } else {
                        $('#customer_detail_badge').addClass('d-none');
                    }
                } else {
                    ledger_id = 0;
                    ledgerName = '';
                    $('#customer_detail_badge').addClass('d-none');
                }
            });
        }

        // Load Sales Ledgers
        const load_ledger_master_list = async () => {
            try {
                const resp = await $.ajax({
                    url: "/api/voucher/load_sales_ledger",
                    type: "GET",
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                const json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0 || json.STATUS === 200 || json.STATUS === "200" || Array.isArray(json.RS)) {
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
                    ZIP: item.ZIP || '',
                    GSTN: item.GSTN || '',
                    PHONE_NO: item.PHONE_NO || item.MOBILE || ''
                });
            });
            selectizeLedgerName.refreshOptions(false);

            if (ledger_id <= 0 && ledgerMasterList.length > 0) {
                let defaultLedger = ledgerMasterList.find(item =>
                    item.LEDGER_NAME && (
                            item.LEDGER_NAME.toUpperCase().includes('WALK-IN') ||
                            item.LEDGER_NAME.toUpperCase().includes('CASH')
                            )
                ) || ledgerMasterList[0];
                if (defaultLedger) {
                    ledger_id = parseInt(defaultLedger.ID);
                    ledgerName = defaultLedger.LEDGER_NAME;
                }
            }
            if (ledger_id > 0) {
                selectizeLedgerName.setValue(ledger_id, true);
            }
        };

        load_ledger_master_list();

        // Submit New Customer Ledger Form (Offcanvas)
        $('#new_ledger_form').on('submit', async function (e) {
            e.preventDefault();
            let $btn = $('#submitledgerbutton');
            $btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i> Saving...');

            try {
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
                const json = (typeof response === 'string') ? JSON.parse(response) : response;
                const success = parseInt(json.SUCCESS);
                if (success > 0) {
                    $("#new_ledger_form")[0].reset();
                    if (bsOffcanvas) {
                        bsOffcanvas.hide();
                    } else {
                        $('#create_ledger_offcanvas').removeClass('show');
                    }
                    toastr.success("New customer created successfully!");
                    ledger_id = success;
                    await load_ledger_master_list();
                    if (selectizeLedgerName) {
                        selectizeLedgerName.setValue(ledger_id);
                    }
                } else {
                    toastr.error(json.MESSAGE || "Failed to create customer ledger.");
                }
            } catch (error) {
                console.error("Error submitting ledger form:", error);
                toastr.error("An error occurred while creating customer.");
            } finally {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i> Save Customer');
            }
        });

        // Item Search Selectize Initialization
        $('#item_name_search').selectize({
            ...selectizeOptionsConfig,
            onChange: function (val) {
                if (!val)
                    return;
                let foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(val) || parseInt(item.INV_ID) === parseInt(val));
                if (foundItem) {
                    addOrUpdateSubscriptionItem(foundItem);
                    if (selectizeItemNameSearch) {
                        selectizeItemNameSearch.clear(true);
                    }
                }
            }
        });

        if ($('#item_name_search')[0] && $('#item_name_search')[0].selectize) {
            selectizeItemNameSearch = $('#item_name_search')[0].selectize;
        }

        let itemSearchTimeout = null;
        $(document).on('keyup', '#item_name_search-selectized', function () {
            const searchQuery = $(this).val().trim();
            if (itemSearchTimeout)
                clearTimeout(itemSearchTimeout);
            itemSearchTimeout = setTimeout(async () => {
                if (searchQuery.length > 0) {
                    const cachedResults = searchItemMasterList.filter(item =>
                        (item.ITEM_NAME && item.ITEM_NAME.toLowerCase().includes(searchQuery.toLowerCase())) ||
                                (item.ITEM_CODE && item.ITEM_CODE.toLowerCase().includes(searchQuery.toLowerCase()))
                    );
                    if (cachedResults.length > 0) {
                        updateItemNameOption(cachedResults);
                    } else {
                        await load_item_master_list(searchQuery);
                    }
                }
            }, 250);
        });

        const load_item_master_list = async (searchQuery) => {
            try {
                const resp = await $.ajax({
                    url: "/api/voucher/load_search_item_master",
                    type: "POST",
                    data: {SEARCH_ITEM_NAME: searchQuery},
                    headers: {
                        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                        'mid': '<?= Session::getCompanyId() ?>',
                        'uid': <?= Session::getAppUserId() ?>,
                        'channel': 'WEB',
                        'request-on': Date.now()
                    }
                });
                const json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0 && Array.isArray(json.RS)) {
                    const newResults = json.RS.filter(newItem =>
                        !searchItemMasterList.some(existing => parseInt(existing.ID) === parseInt(newItem.ID))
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
                let price = parseFloat(item.PRICE_WITH_TAX || item.PRICE_WITHOUT_TAX || item.PRICE || 0).toFixed(2);
                let stock = item.CLOSING_STOCK !== undefined ? ` (Stock: ${item.CLOSING_STOCK})` : '';
                selectizeItemNameSearch.addOption({
                    value: item.ID,
                    text: `${item.ITEM_NAME} — ₹${price}${stock}`
                });
            });
            selectizeItemNameSearch.refreshOptions(false);
        };

        // Barcode Scanner Listener
        $('#item_barcode').on('keydown', async function (e) {
            if (e.which === 13) { // Enter key
                e.preventDefault();
                let barcodeVal = $(this).val().trim();
                if (!barcodeVal)
                    return;

                let foundItem = searchItemMasterList.find(item =>
                    (item.BARCODE && item.BARCODE.toLowerCase() === barcodeVal.toLowerCase()) ||
                            (item.ITEM_CODE && item.ITEM_CODE.toLowerCase() === barcodeVal.toLowerCase())
                );

                if (foundItem) {
                    addOrUpdateSubscriptionItem(foundItem);
                    $(this).val('');
                } else {
                    await load_item_master_list(barcodeVal);
                    foundItem = searchItemMasterList.find(item =>
                        (item.BARCODE && item.BARCODE.toLowerCase() === barcodeVal.toLowerCase()) ||
                                (item.ITEM_CODE && item.ITEM_CODE.toLowerCase() === barcodeVal.toLowerCase()) ||
                                (item.ITEM_NAME && item.ITEM_NAME.toLowerCase().includes(barcodeVal.toLowerCase()))
                    );
                    if (foundItem) {
                        addOrUpdateSubscriptionItem(foundItem);
                        $(this).val('');
                    } else {
                        toastr.warning(`No product found matching barcode "${barcodeVal}"`);
                    }
                }
            }
        });

        function setSelectOption($select, val) {
            val = parseFloat(val) || 0;
            if ($select.find(`option[value="${val}"]`).length === 0) {
                $select.append(`<option value="${val}">${val}%</option>`);
            }
            $select.val(val);
        }

        const addOrUpdateSubscriptionItem = (foundItem) => {
            let itemName = foundItem.ITEM_NAME || '';
            let taxPct = parseFloat(foundItem.GST_PERCENTAGE || foundItem.TAX_PERCENTAGE || foundItem.VAT_PERCENTAGE || 18);
            let itemRate = parseFloat(foundItem.PRICE_WITHOUT_TAX || foundItem.PRICE || foundItem.PRICE_WITH_TAX || 0);
            let itemId = foundItem.ID || foundItem.INV_ID || 0;
            let itemCode = foundItem.ITEM_CODE || foundItem.BARCODE || '';
            let hsnCode = foundItem.HSN_CODE || foundItem.HSN_SAC_CODE || '';
            let unitStr = foundItem.UNIT || foundItem.QNTY_UNIT || foundItem.UNIT_NAME || 'PCS';

            if (!foundItem.PRICE_WITHOUT_TAX && foundItem.PRICE_WITH_TAX && taxPct > 0) {
                itemRate = itemRate / (1 + (taxPct / 100));
            }

            let $existingRow = null;
            $('.item-row').each(function () {
                let rowItemName = $(this).find('.item-name').val().trim();
                let rowItemId = $(this).attr('data-item-id');
                if ((rowItemId && parseInt(rowItemId) === parseInt(itemId) && parseInt(itemId) > 0) ||
                        (rowItemName !== '' && rowItemName.toLowerCase() === itemName.toLowerCase())) {
                    $existingRow = $(this);
                    return false;
                }
            });

            if ($existingRow) {
                let currentQty = parseFloat($existingRow.find('.item-qty').val()) || 0;
                let newQty = currentQty + 1;
                $existingRow.find('.item-qty').val(newQty);
            } else {
                let $firstRow = $('.item-row').first();
                if ($('.item-row').length === 1 && $firstRow.find('.item-name').val().trim() === '') {
                    $firstRow.attr('data-item-id', itemId);
                    $firstRow.attr('data-item-code', itemCode);
                    $firstRow.attr('data-hsn-code', hsnCode);
                    $firstRow.attr('data-unit', unitStr);
                    $firstRow.find('.item-name').val(itemName);
                    $firstRow.find('.item-rate').val(itemRate.toFixed(2));
                    $firstRow.find('.item-qty').val(1);
                    setSelectOption($firstRow.find('.item-tax-pct'), taxPct);
                } else {
                    let rowCount = $('.item-row').length + 1;
                    let newRowHtml = `
                        <tr class="item-row" data-item-id="${itemId}" data-item-code="${escapeHtml(itemCode)}" data-hsn-code="${escapeHtml(hsnCode)}" data-unit="${escapeHtml(unitStr)}">
                            <td class="row-num text-center fw-bold text-muted">${rowCount}</td>
                            <td>
                                <input type="text" class="form-control form-control-sm item-name" value="${escapeHtml(itemName)}" placeholder="Item name or Service description" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-rate" value="${itemRate.toFixed(2)}" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-qty" value="1" min="0.01" required>
                            </td>
                            <td>
                                <select class="form-select form-select-sm text-center item-tax-pct">
                                    <option value="0" ${taxPct === 0 ? 'selected' : ''}>0%</option>
                                    <option value="5" ${taxPct === 5 ? 'selected' : ''}>5%</option>
                                    <option value="12" ${taxPct === 12 ? 'selected' : ''}>12%</option>
                                    <option value="18" ${taxPct === 18 ? 'selected' : ''}>18%</option>
                                    <option value="28" ${taxPct === 28 ? 'selected' : ''}>28%</option>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-taxable bg-light" value="0.00" readonly>
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-tax-amt bg-light" value="0.00" readonly>
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control form-control-sm text-end item-total bg-light fw-bold text-dark" value="0.00" readonly>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-action-remove remove-row" title="Remove Item">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                    $('#invoicetable').append(newRowHtml);
                    updateRowNumbers();
                }
            }
            recalculateTotals();
            if (typeof toastr !== 'undefined') {
                toastr.success(`Added "${itemName}" to subscription line items`);
            }
        };

        // Recalculate Totals & Tax
        $(document).on('input change', '.item-qty, .item-rate, .item-tax-pct, #sub_tax_supply_type', function () {
            recalculateTotals();
        });

        $('#add_item_row').on('click', function (e) {
            e.preventDefault();
            let rowCount = $('.item-row').length + 1;
            let newRow = `
                <tr class="item-row" data-item-id="0" data-item-code="" data-hsn-code="" data-unit="PCS">
                    <td class="row-num text-center fw-bold text-muted">${rowCount}</td>
                    <td>
                        <input type="text" class="form-control form-control-sm item-name" placeholder="Item name or Service description" required>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm text-end item-rate" value="0.00" required>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm text-end item-qty" value="1" min="0.01" required>
                    </td>
                    <td>
                        <select class="form-select form-select-sm text-center item-tax-pct">
                            <option value="0">0%</option>
                            <option value="5">5%</option>
                            <option value="12">12%</option>
                            <option value="18" selected>18%</option>
                            <option value="28">28%</option>
                        </select>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm text-end item-taxable bg-light" value="0.00" readonly>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm text-end item-tax-amt bg-light" value="0.00" readonly>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm text-end item-total bg-light fw-bold text-dark" value="0.00" readonly>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-outline-danger btn-action-remove remove-row" title="Remove Item">
                            <i class="ti ti-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
            $('#invoicetable').append(newRow);
            updateRowNumbers();
            recalculateTotals();
        });

        $(document).on('click', '.remove-row', function (e) {
            e.preventDefault();
            if ($('.item-row').length > 1) {
                $(this).closest('tr').remove();
                updateRowNumbers();
                recalculateTotals();
            } else {
                toastr.warning("At least one line item is required for subscription voucher.");
            }
        });

        function updateRowNumbers() {
            $('.item-row').each(function (idx) {
                $(this).find('.row-num').text(idx + 1);
            });
            $('#totalItemsCount').text($('.item-row').length);
        }

        function recalculateTotals() {
            let grandTotal = 0;
            let totalQty = 0;
            let totalTaxable = 0;
            let totalTax = 0;

            $('.item-row').each(function () {
                let qty = parseFloat($(this).find('.item-qty').val()) || 0;
                let rate = parseFloat($(this).find('.item-rate').val()) || 0;
                let taxPct = parseFloat($(this).find('.item-tax-pct').val()) || 0;

                let taxable = Math.round((qty * rate) * 100) / 100;
                let taxAmt = Math.round((taxable * (taxPct / 100)) * 100) / 100;
                let rowTotal = Math.round((taxable + taxAmt) * 100) / 100;

                $(this).find('.item-taxable').val(taxable.toFixed(2));
                $(this).find('.item-tax-amt').val(taxAmt.toFixed(2));
                $(this).find('.item-total').val(rowTotal.toFixed(2));

                totalQty += qty;
                totalTaxable += taxable;
                totalTax += taxAmt;
                grandTotal += rowTotal;
            });

            totalTaxable = Math.round(totalTaxable * 100) / 100;
            totalTax = Math.round(totalTax * 100) / 100;
            grandTotal = Math.round(grandTotal * 100) / 100;

            let taxSupplyType = $('#sub_tax_supply_type').val() || 'INTRA';
            let cgst = 0, sgst = 0, igst = 0;
            if (taxSupplyType === 'INTER') {
                igst = totalTax;
                $('#cgst_sgst_rows').addClass('d-none');
                $('#igst_row').removeClass('d-none');
            } else {
                cgst = Math.round((totalTax / 2) * 100) / 100;
                sgst = Math.round((totalTax - cgst) * 100) / 100;
                $('#cgst_sgst_rows').removeClass('d-none');
                $('#igst_row').addClass('d-none');
            }

            $('#totalQnty').text(totalQty.toFixed(2));
            $('#TOTAL_TAXABLE_SUM').text(formatMoney(totalTaxable));
            $('#TOTAL_TAX_SUM').text(formatMoney(totalTax));
            $('#TOTAL_AMOUNT_SUM').text(formatMoney(grandTotal));
            $('#totalAmountX').text(formatMoney(grandTotal));
            $('#totalItemsCount').text($('.item-row').length);

            $('#summary_taxable').text(formatMoney(totalTaxable));
            $('#summary_cgst').text(formatMoney(cgst));
            $('#summary_sgst').text(formatMoney(sgst));
            $('#summary_igst').text(formatMoney(igst));
            $('#summary_total_tax').text(formatMoney(totalTax));
            $('#summary_grand_total').text(formatMoney(grandTotal));
        }

        // Keyboard Shortcuts Listener
        $(document).on('keydown', function (e) {
            if (e.altKey && (e.key === 'n' || e.key === 'N')) {
                e.preventDefault();
                $('#add_item_row').click();
            }
            if (e.altKey && (e.key === 'c' || e.key === 'C')) {
                e.preventDefault();
                $('#add_ledger_btn').click();
            }
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                $('#subscriptionVoucherForm').submit();
            }
        });

        // Submit Main Subscription Voucher Form
        $('#subscriptionVoucherForm').on('submit', function (e) {
            e.preventDefault();
            let $btn = $('#saveVoucherBtn');
            $btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i> Saving Voucher...');

            if (!ledger_id || ledger_id <= 0) {
                toastr.warning("Please select a Customer / Party Name!", "Form Validation", {closeButton: true, tapToDismiss: false});
                $btn.prop('disabled', false).html('<i class="ti ti-check me-2"></i> Save Subscription Voucher');
                return;
            }

            let items = [];
            let totalTaxable = 0;
            let totalTax = 0;
            let grandTotal = 0;

            $('.item-row').each(function () {
                let name = $(this).find('.item-name').val();
                let qty = parseFloat($(this).find('.item-qty').val()) || 0;
                let rate = parseFloat($(this).find('.item-rate').val()) || 0;
                let taxPct = parseFloat($(this).find('.item-tax-pct').val()) || 0;
                let itemId = parseInt($(this).attr('data-item-id')) || 0;
                let itemCode = $(this).attr('data-item-code') || '';
                let hsnCode = $(this).attr('data-hsn-code') || '';
                let unitStr = $(this).attr('data-unit') || 'PCS';

                let taxable = Math.round((qty * rate) * 100) / 100;
                let taxAmt = Math.round((taxable * (taxPct / 100)) * 100) / 100;
                let rowTotal = Math.round((taxable + taxAmt) * 100) / 100;

                totalTaxable += taxable;
                totalTax += taxAmt;
                grandTotal += rowTotal;

                if (name && name.trim() !== '') {
                    items.push({
                        ITEM_ID: itemId,
                        INV_ID: itemId,
                        ITEM_CODE: itemCode,
                        ITEM_NAME: name,
                        HSN_CODE: hsnCode,
                        UNIT: unitStr,
                        QNTY: qty,
                        RATE: rate,
                        GST_PERCENTAGE: taxPct,
                        TAX_PERCENTAGE: taxPct,
                        TAXABLE_AMT: taxable,
                        TAX_AMT: taxAmt,
                        TOTAL_AMOUNT: rowTotal,
                        NET_AMT: rowTotal
                    });
                }
            });

            if (items.length === 0) {
                toastr.warning("At least one subscription product or service item is required!", "Form Validation");
                $btn.prop('disabled', false).html('<i class="ti ti-check me-2"></i> Save Subscription Voucher');
                return;
            }

            totalTaxable = Math.round(totalTaxable * 100) / 100;
            totalTax = Math.round(totalTax * 100) / 100;
            grandTotal = Math.round(grandTotal * 100) / 100;

            let taxSupplyType = $('#sub_tax_supply_type').val() || 'INTRA';
            let cgstAmt = taxSupplyType === 'INTER' ? 0 : Math.round((totalTax / 2) * 100) / 100;
            let sgstAmt = taxSupplyType === 'INTER' ? 0 : Math.round((totalTax - cgstAmt) * 100) / 100;
            let igstAmt = taxSupplyType === 'INTER' ? totalTax : 0;

            let formData = {
                ID: $('#sub_id').val(),
                VCH_TYPE: 'SUBSCRIPTION',
                VCH_GROUP: 'SALE',
                ACID_PARTY: ledger_id,
                LEDGER_ID: ledger_id,
                LEDGER_NAME: ledgerName,
                RECURRING_FREQUENCY: $('#sub_frequency').val(),
                RECURRING_CUSTOM_DAYS: $('#sub_custom_days').val(),
                TAX_SUPPLY_TYPE: taxSupplyType,
                TAXABLE_AMT: totalTaxable,
                TAX_AMT: totalTax,
                CGST_AMT: cgstAmt,
                SGST_AMT: sgstAmt,
                IGST_AMT: igstAmt,
                NET_AMT: grandTotal,
                RECURRING_START_DATE: $('#sub_start_date').val(),
                RECURRING_NEXT_RUN_DATE: $('#sub_next_run_date').val(),
                GODOWN_ID: $('#sub_godown').val() || 0,
                RECURRING_END_DATE: $('#sub_end_date').val(),
                RECURRING_AUTO_EMAIL: $('#sub_auto_email').is(':checked') ? 1 : 0,
                RECURRING_AUTO_WHATSAPP: $('#sub_auto_whatsapp').is(':checked') ? 1 : 0,
                REMARKS: $('#sub_remarks').val(),
                ITEMS: items
            };

            $.ajax({
                url: '/api/subscriptions/save_as',
                type: 'POST',
                data: JSON.stringify(formData),
                contentType: 'application/json',
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': `<?= Session::getCompanyId() ?>`,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB'
                },
                success: function (resp) {
                    $btn.prop('disabled', false).html('<i class="ti ti-check me-2"></i> Save Subscription Voucher');
                    let json = (typeof resp === 'string') ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Subscription Voucher Entry saved successfully!");
                        setTimeout(function () {
                            window.location.href = '/subscriptions';
                        }, 1000);
                    } else {
                        toastr.error(json.MESSAGE || "Failed to save subscription voucher.");
                    }
                },
                error: function (xhr, status, error) {
                    $btn.prop('disabled', false).html('<i class="ti ti-check me-2"></i> Save Subscription Voucher');
                    toastr.error("Error connecting to server. Please try again.");
                }
            });
        });

        // Trigger initial totals calculation
        recalculateTotals();
    });
</script>
