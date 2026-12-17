<?php
require view_path . "/global/head.php";
$reportCategory = isset($data["reportCategory"]) ? strtoupper(trim($data["reportCategory"])) : "ALL";
$reportTitles = array(
    "ALL" => "Restaurant Reports",
    "SALES" => "Sales Reports",
    "PAYMENTS" => "Payment & Due Reports",
    "ITEMS" => "Item & Profit Reports",
    "STAFF" => "Waiter / Staff Reports",
    "TABLES" => "Table Reports",
    "KITCHEN" => "Kitchen Reports",
    "INVENTORY" => "Inventory / Recipe Reports",
    "AUDIT" => "Audit Reports",
    "CUSTOMER" => "Customer Reports",
    "DAY_CLOSE" => "Day Closing Reports"
);
$reportTitle = isset($reportTitles[$reportCategory]) ? $reportTitles[$reportCategory] : $reportTitles["ALL"];
?>
<link rel="stylesheet" href="/assets/css/rms-module.css">
<div class="page-wrapper">
    <div class="content" style="padding: 0px; border-radius: 0px;">
        <div class="page-header" style="padding: 10px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?> 0px <?= settings::getSetting(settings::SIDEBAR) ? '10px' : '0px' ?>; margin-bottom: 10px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4 class="fw-bold"><?= htmlspecialchars($reportTitle, ENT_QUOTES, "UTF-8") ?></h4>
                    <h6><?= $reportCategory === "ALL" ? "Review daily sales, waiter, table, kitchen, collection, and closing reports" : "Focused category report view" ?></h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a href="/order/reports" data-bs-toggle="tooltip" data-bs-placement="top" title="Report Categories"><i class="ti ti-layout-grid"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh" id="refresh_waiter_report"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From</label>
                        <input type="date" class="form-control" id="waiter_report_from" value="<?= date("Y-m-d") ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To</label>
                        <input type="date" class="form-control" id="waiter_report_to" value="<?= date("Y-m-d") ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Search Waiter</label>
                        <input type="text" class="form-control" id="waiter_report_search" placeholder="Name">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" id="load_waiter_report"><i class="ti ti-search me-1"></i>Load Report</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row sales-cards <?= $reportCategory === "ALL" ? "" : "d-none" ?>">
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_kot">0</h3>
                    <p>Total KOT</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_invoice">0</h3>
                    <p>Invoices</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_sale">0.00</h3>
                    <p>Sales</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_receipt">0.00</h3>
                    <p>Collection</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_due">0.00</h3>
                    <p>Due</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_discount">0.00</h3>
                    <p>Discount</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_tip">0.00</h3>
                    <p>Tips</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_service_charge">0.00</h3>
                    <p>Service Charge</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_covers">0</h3>
                    <p>Covers</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_avg_cover">0.00</h3>
                    <p>Avg / Cover</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_cancel_items">0</h3>
                    <p>Cancel Items</p>
                </div>
            </div>
            <div class="col-xl-2 col-sm-6 col-12">
                <div class="card color-info bg-primary text-end">
                    <h3 class="counters" id="summary_bill_delay">0</h3>
                    <p>Avg KOT-Bill Min</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-xl-4 col-lg-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                            <input type="text" class="form-control" id="report_tab_search" placeholder="Search reports">
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-7">
                        <div class="d-flex flex-wrap gap-1" id="report_category_filter">
                            <button class="btn btn-sm btn-outline-primary rms-outline-button active" type="button" data-report-category="ALL" aria-pressed="true">All</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="SALES" aria-pressed="false">Sales</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="PAYMENTS" aria-pressed="false">Payments</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="ITEMS" aria-pressed="false">Items</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="STAFF" aria-pressed="false">Staff</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="TABLES" aria-pressed="false">Tables</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="KITCHEN" aria-pressed="false">Kitchen</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="INVENTORY" aria-pressed="false">Inventory</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="AUDIT" aria-pressed="false">Audit</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="CUSTOMER" aria-pressed="false">Customer</button>
                            <button class="btn btn-sm btn-outline-primary rms-outline-button" type="button" data-report-category="DAY_CLOSE" aria-pressed="false">Day Close</button>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-12">
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-warning flex-fill" type="button" id="pin_active_report"><i class="ti ti-star me-1"></i>Pin</button>
                            <button class="btn btn-sm btn-outline-secondary flex-fill" type="button" id="report_tab_reset"><i class="ti ti-refresh me-1"></i>Reset</button>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-1 mb-2" id="pinned_report_tabs"></div>
                <ul class="nav nav-tabs card-header-tabs rms-outline-tabs gap-1" role="tablist" id="restaurant_report_tabs">
                    <li class="nav-item" role="presentation" data-report-key="daily_sales" data-report-category="SALES" data-report-tags="daily summary close sales collection dashboard">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#daily_sales_tab" type="button" role="tab">Daily Sales</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="payments" data-report-category="PAYMENTS" data-report-tags="payment collection cash bank upi card wallet">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#payment_collection_tab" type="button" role="tab">Payments</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="due" data-report-category="PAYMENTS" data-report-tags="due outstanding unpaid partial customer">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#due_outstanding_tab" type="button" role="tab">Due</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="modes" data-report-category="SALES" data-report-tags="delivery takeaway dine in order mode">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#delivery_mode_tab" type="button" role="tab">Modes</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="charges" data-report-category="PAYMENTS" data-report-tags="charge tax service charge tip gst discount">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#charge_tax_tab" type="button" role="tab">Charges</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="reconcile" data-report-category="AUDIT" data-report-tags="reconcile sale kot inventory accounts ledger stock mismatch">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reconciliation_tab" type="button" role="tab">Reconcile</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="discount_audit" data-report-category="AUDIT" data-report-tags="discount abuse approval cashier user manual">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#discount_audit_tab" type="button" role="tab">Discount Audit</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="price_audit" data-report-category="AUDIT" data-report-tags="price override rate change below cost manual item price">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#price_override_tab" type="button" role="tab">Price Audit</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="stock" data-report-category="INVENTORY" data-report-tags="stock consumption recipe wastage ingredient">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stock_consumption_tab" type="button" role="tab">Stock</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="purchase" data-report-category="INVENTORY" data-report-tags="purchase reorder suggestion shortage ingredient">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#purchase_reorder_tab" type="button" role="tab">Purchase</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="item_sales" data-report-category="ITEMS" data-report-tags="item menu sales quantity performance">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#item_sales_tab" type="button" role="tab">Item Sales</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="profit" data-report-category="ITEMS" data-report-tags="profit margin food cost menu engineering">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#menu_profit_tab" type="button" role="tab">Profit</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="profit_trend" data-report-category="ITEMS" data-report-tags="profit trend day wise margin comparison">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#profit_trend_tab" type="button" role="tab">Profit Trend</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="category" data-report-category="ITEMS" data-report-tags="category sales profit margin mix">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#category_profit_tab" type="button" role="tab">Category</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="peak_time" data-report-category="SALES" data-report-tags="hourly peak time rush sales">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#peak_time_tab" type="button" role="tab">Peak Time</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="waiter" data-report-category="STAFF" data-report-tags="waiter staff sales kot service tip">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waiter_tab" type="button" role="tab">Waiter</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="service" data-report-category="STAFF" data-report-tags="service quality waiter rating feedback tip">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#waiter_service_tab" type="button" role="tab">Service</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="table_sales" data-report-category="TABLES" data-report-tags="table section sales covers running">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#table_sales_tab" type="button" role="tab">Table Sales</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="turnover" data-report-category="TABLES" data-report-tags="table turnover occupancy open time">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#table_turnover_tab" type="button" role="tab">Turnover</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="cancelled_items" data-report-category="AUDIT" data-report-tags="cancelled item cancel reason void waste">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#cancel_items_tab" type="button" role="tab">Cancelled Items</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="kot_delay" data-report-category="KITCHEN" data-report-tags="kot delay kitchen speed station preparation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#kot_delay_tab" type="button" role="tab">KOT Delay</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="analytics" data-report-category="KITCHEN" data-report-tags="analytics hourly station item risk performance">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#analytics_tab" type="button" role="tab">Analytics</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="cash_drawer" data-report-category="AUDIT" data-report-tags="cash drawer expense shift net cash">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#cash_drawer_tab" type="button" role="tab">Cash Drawer</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="day_close" data-report-category="DAY_CLOSE" data-report-tags="day close closing warning open kot table void">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#day_close_tab" type="button" role="tab">Day Close</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="audit" data-report-category="AUDIT" data-report-tags="audit control cancel risk user reason">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#audit_control_tab" type="button" role="tab">Audit</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="print_audit" data-report-category="AUDIT" data-report-tags="print reprint bill kot audit">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#print_audit_tab" type="button" role="tab">Print Audit</button>
                    </li>
                    <li class="nav-item" role="presentation" data-report-key="customers" data-report-category="CUSTOMER" data-report-tags="customer feedback loyalty complaint follow up">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#feedback_tab" type="button" role="tab">Customers</button>
                    </li>
                </ul>
            </div>
            <div class="card-body p-0">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="daily_sales_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-2" id="daily_sales_warning_wrap"></div>
                            <div class="row g-3 mt-1">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Gross Sales</div>
                                        <div class="fw-bold " id="daily_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collection</div>
                                        <div class="fw-bold " id="daily_collection_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash</div>
                                        <div class="fw-bold " id="daily_cash_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bank / UPI</div>
                                        <div class="fw-bold " id="daily_bank_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wallet</div>
                                        <div class="fw-bold " id="daily_wallet_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="daily_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tax</div>
                                        <div class="fw-bold " id="daily_tax_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount</div>
                                        <div class="fw-bold " id="daily_discount_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="daily_tip_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service Charge</div>
                                        <div class="fw-bold " id="daily_service_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Expenses</div>
                                        <div class="fw-bold  text-danger" id="daily_expense_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Net Collection</div>
                                        <div class="fw-bold " id="daily_net_collection">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Invoices</div>
                                        <div class="fw-bold " id="daily_invoice_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Covers</div>
                                        <div class="fw-bold " id="daily_cover_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg / Cover</div>
                                        <div class="fw-bold " id="daily_avg_cover">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Void Bills</div>
                                        <div class="fw-bold " id="daily_void_count">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Payment Collection</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="daily_payment_mode_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Mode</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Order Mode Sales</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="daily_delivery_mode_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Mode</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Due</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Hourly Sales</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="daily_hourly_sales_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Hour</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Sales</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="mb-2">Top Selling Items</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="daily_top_items_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Item</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Profit</th>
                                                    <th class="text-end">Margin</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="payment_collection_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bills</div>
                                        <div class="fw-bold " id="payment_bill_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="payment_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collected</div>
                                        <div class="fw-bold " id="payment_receipt_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash</div>
                                        <div class="fw-bold " id="payment_cash_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bank / UPI</div>
                                        <div class="fw-bold " id="payment_bank_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wallet</div>
                                        <div class="fw-bold " id="payment_wallet_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="payment_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Paid Bills</div>
                                        <div class="fw-bold " id="payment_paid_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Partial Bills</div>
                                        <div class="fw-bold  text-warning" id="payment_partial_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Unpaid Bills</div>
                                        <div class="fw-bold  text-danger" id="payment_unpaid_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="payment_tip_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service</div>
                                        <div class="fw-bold " id="payment_service_total">0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Bill</label>
                                    <input type="text" class="form-control form-control-sm" id="payment_collection_search" placeholder="Invoice, table, customer, mode">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Payment Status</label>
                                    <select class="form-select form-select-sm" id="payment_collection_status">
                                        <option value="ALL">All Status</option>
                                        <option value="PAID">Paid</option>
                                        <option value="PARTIAL">Partial</option>
                                        <option value="UNPAID">Unpaid</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Collection Type</label>
                                    <select class="form-select form-select-sm" id="payment_collection_mode">
                                        <option value="ALL">All Collections</option>
                                        <option value="CASH">Cash</option>
                                        <option value="BANK">Bank / UPI</option>
                                        <option value="WALLET">Wallet</option>
                                        <option value="DUE">Due</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="payment_collection_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="payment_collection_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Invoice</th>
                                        <th>Time</th>
                                        <th>Table</th>
                                        <th>Mode</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th class="text-end">Bill</th>
                                        <th class="text-end">Cash</th>
                                        <th class="text-end">Bank / UPI</th>
                                        <th class="text-end">Wallet</th>
                                        <th class="text-end">Tips</th>
                                        <th class="text-end">Service</th>
                                        <th class="text-end">Due</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="due_outstanding_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due Bills</div>
                                        <div class="fw-bold " id="due_bill_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due Amount</div>
                                        <div class="fw-bold  text-danger" id="due_amount_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Partial Bills</div>
                                        <div class="fw-bold  text-warning" id="due_partial_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Unpaid Bills</div>
                                        <div class="fw-bold  text-danger" id="due_unpaid_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Due</div>
                                        <div class="fw-bold " id="due_avg_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Highest Due</div>
                                        <div class="fw-bold  text-danger" id="due_highest_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Oldest Due</div>
                                        <div class="fw-bold fs-6" id="due_oldest_bill">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Customer</div>
                                        <div class="fw-bold fs-6" id="due_top_customer">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Oldest Age</div>
                                        <div class="fw-bold fs-6" id="due_oldest_age">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Due</label>
                                    <input type="text" class="form-control form-control-sm" id="due_outstanding_search" placeholder="Invoice, customer, phone, table">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Due Status</label>
                                    <select class="form-select form-select-sm" id="due_outstanding_status">
                                        <option value="ALL">All Due</option>
                                        <option value="PARTIAL">Partial</option>
                                        <option value="UNPAID">Unpaid</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Age</label>
                                    <select class="form-select form-select-sm" id="due_outstanding_age">
                                        <option value="ALL">All Ages</option>
                                        <option value="TODAY">Today</option>
                                        <option value="OVER_1">Over 1 Day</option>
                                        <option value="OVER_7">Over 7 Days</option>
                                        <option value="OVER_30">Over 30 Days</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="due_outstanding_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="due_outstanding_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Invoice</th>
                                        <th>Date</th>
                                        <th>Age</th>
                                        <th>Table</th>
                                        <th>Mode</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th class="text-end">Bill</th>
                                        <th class="text-end">Collected</th>
                                        <th class="text-end">Due</th>
                                        <th>Follow-up</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="delivery_mode_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Modes</div>
                                        <div class="fw-bold " id="mode_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bills</div>
                                        <div class="fw-bold " id="mode_bill_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="mode_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collection</div>
                                        <div class="fw-bold " id="mode_receipt_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="mode_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Bill</div>
                                        <div class="fw-bold " id="mode_avg_bill">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Mode</div>
                                        <div class="fw-bold fs-6" id="mode_top_name">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Highest Due Mode</div>
                                        <div class="fw-bold fs-6" id="mode_due_name">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collection Rate</div>
                                        <div class="fw-bold fs-6" id="mode_collection_rate">0%</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Mode</label>
                                    <input type="text" class="form-control form-control-sm" id="delivery_mode_search" placeholder="Mode, invoice, table, customer">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Mode</label>
                                    <select class="form-select form-select-sm" id="delivery_mode_filter">
                                        <option value="ALL">All Modes</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select form-select-sm" id="delivery_mode_status">
                                        <option value="ALL">All Bills</option>
                                        <option value="PAID">Paid</option>
                                        <option value="PARTIAL">Partial</option>
                                        <option value="UNPAID">Unpaid</option>
                                        <option value="DUE">Has Due</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="delivery_mode_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-5">
                                    <h6 class="mb-2">Mode Summary</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="delivery_mode_summary_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Mode</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Collection</th>
                                                    <th class="text-end">Due</th>
                                                    <th class="text-end">Share</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-7">
                                    <h6 class="mb-2">Mode Bills</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="delivery_mode_bill_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Invoice</th>
                                                    <th>Time</th>
                                                    <th>Mode</th>
                                                    <th>Table</th>
                                                    <th>Customer</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Collection</th>
                                                    <th class="text-end">Due</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="charge_tax_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bills</div>
                                        <div class="fw-bold " id="charge_bill_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="charge_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount</div>
                                        <div class="fw-bold  text-warning" id="charge_discount_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tax</div>
                                        <div class="fw-bold " id="charge_tax_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="charge_tip_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service</div>
                                        <div class="fw-bold " id="charge_service_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount Bills</div>
                                        <div class="fw-bold  text-warning" id="charge_discount_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Tax Bills</div>
                                        <div class="fw-bold  text-danger" id="charge_no_tax_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Service</div>
                                        <div class="fw-bold " id="charge_no_service_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Highest Discount</div>
                                        <div class="fw-bold fs-6" id="charge_top_discount">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Leakage Watch</div>
                                        <div class="fw-bold fs-6" id="charge_leakage_watch">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Bill</label>
                                    <input type="text" class="form-control form-control-sm" id="charge_tax_search" placeholder="Invoice, table, customer, mode">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="charge_tax_filter">
                                        <option value="ALL">All Bills</option>
                                        <option value="DISCOUNT">Discount Given</option>
                                        <option value="NO_TAX">No Tax</option>
                                        <option value="TIP">Tips</option>
                                        <option value="SERVICE">Service Charge</option>
                                        <option value="LEAKAGE">Leakage Watch</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="charge_tax_sort">
                                        <option value="DISCOUNT_DESC">Highest Discount</option>
                                        <option value="TAX_DESC">Highest Tax</option>
                                        <option value="SERVICE_DESC">Highest Service</option>
                                        <option value="TIP_DESC">Highest Tip</option>
                                        <option value="SALE_DESC">Highest Sale</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="charge_tax_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="charge_tax_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Invoice</th>
                                        <th>Time</th>
                                        <th>Table</th>
                                        <th>Mode</th>
                                        <th>Customer</th>
                                        <th class="text-end">Bill</th>
                                        <th class="text-end">Discount</th>
                                        <th class="text-end">Disc %</th>
                                        <th class="text-end">Tax</th>
                                        <th class="text-end">Tax %</th>
                                        <th class="text-end">Tip</th>
                                        <th class="text-end">Service</th>
                                        <th>Watch</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="reconciliation_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Invoices</div>
                                        <div class="fw-bold" id="reconcile_invoice_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">OK</div>
                                        <div class="fw-bold text-success" id="reconcile_ok_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Issues</div>
                                        <div class="fw-bold text-danger" id="reconcile_issue_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sale Total</div>
                                        <div class="fw-bold" id="reconcile_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Receipt Total</div>
                                        <div class="fw-bold" id="reconcile_receipt_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Ledger Diff</div>
                                        <div class="fw-bold text-danger" id="reconcile_ledger_diff">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">KOT Mismatch</div>
                                        <div class="fw-bold text-warning" id="reconcile_kot_mismatch">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Item Mismatch</div>
                                        <div class="fw-bold text-warning" id="reconcile_item_mismatch">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Payment Mismatch</div>
                                        <div class="fw-bold text-warning" id="reconcile_payment_mismatch">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Ledger Issue</div>
                                        <div class="fw-bold text-danger" id="reconcile_ledger_mismatch">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Stock Missing</div>
                                        <div class="fw-bold text-danger" id="reconcile_stock_missing">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Stock Amount</div>
                                        <div class="fw-bold" id="reconcile_stock_amount">0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label">Search</label>
                                    <input type="text" class="form-control form-control-sm" id="reconcile_search" placeholder="Invoice, table, customer, issue">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="reconcile_focus">
                                        <option value="ALL">All Invoices</option>
                                        <option value="ISSUE">Only Issues</option>
                                        <option value="KOT">KOT Mismatch</option>
                                        <option value="ITEM">Item Mismatch</option>
                                        <option value="PAYMENT">Payment Mismatch</option>
                                        <option value="LEDGER">Ledger Issue</option>
                                        <option value="STOCK">Stock Missing</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort</label>
                                    <select class="form-select form-select-sm" id="reconcile_sort">
                                        <option value="ISSUE_FIRST">Issues First</option>
                                        <option value="TIME_DESC">Latest First</option>
                                        <option value="SALE_DESC">Highest Sale</option>
                                        <option value="LEDGER_DIFF">Ledger Diff</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="reconcile_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="reconciliation_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Invoice</th>
                                        <th>Time</th>
                                        <th>Table</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th class="text-end">KOT</th>
                                        <th class="text-end">Items</th>
                                        <th class="text-end">Sale</th>
                                        <th class="text-end">Receipt</th>
                                        <th class="text-end">Due</th>
                                        <th class="text-end">Ledger Dr</th>
                                        <th class="text-end">Ledger Cr</th>
                                        <th class="text-end">Diff</th>
                                        <th class="text-end">Stock</th>
                                        <th>Issues</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="discount_audit_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount Bills</div>
                                        <div class="fw-bold " id="discount_audit_bill_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount Total</div>
                                        <div class="fw-bold  text-warning" id="discount_audit_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Discount %</div>
                                        <div class="fw-bold " id="discount_audit_avg_percent">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">High Risk</div>
                                        <div class="fw-bold  text-danger" id="discount_audit_high_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Discount Share</div>
                                        <div class="fw-bold " id="discount_audit_sale_share">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Repeat Users</div>
                                        <div class="fw-bold  text-warning" id="discount_audit_repeat_users">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Highest Discount Bill</div>
                                        <div class="fw-bold fs-6" id="discount_audit_top_bill">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Discount User</div>
                                        <div class="fw-bold fs-6" id="discount_audit_top_user">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Approval Watch</div>
                                        <div class="fw-bold fs-6 text-danger" id="discount_audit_approval_watch">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Discount</label>
                                    <input type="text" class="form-control form-control-sm" id="discount_audit_search" placeholder="Invoice, table, customer, user">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">High Above %</label>
                                    <input type="number" class="form-control form-control-sm" id="discount_audit_high_percent" min="1" max="100" step="1" value="20">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="discount_audit_focus">
                                        <option value="ALL">All Discounts</option>
                                        <option value="HIGH">High Discount</option>
                                        <option value="REPEAT_USER">Repeat User</option>
                                        <option value="DUE">Discount With Due</option>
                                        <option value="LOW_COLLECTION">Low Collection</option>
                                        <option value="APPROVAL">Approval Watch</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="discount_audit_sort">
                                        <option value="DISCOUNT_DESC">Highest Discount</option>
                                        <option value="PERCENT_DESC">Highest %</option>
                                        <option value="SALE_DESC">Highest Bill</option>
                                        <option value="DUE_DESC">Highest Due</option>
                                        <option value="TIME_DESC">Latest</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="discount_audit_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="discount_audit_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Invoice</th>
                                                    <th>Time</th>
                                                    <th>Table</th>
                                                    <th>Customer</th>
                                                    <th>User</th>
                                                    <th class="text-end">Bill</th>
                                                    <th class="text-end">Discount</th>
                                                    <th class="text-end">Disc %</th>
                                                    <th class="text-end">Collected</th>
                                                    <th class="text-end">Due</th>
                                                    <th>Risk</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Discount User Summary</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="discount_user_summary_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>User</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Discount</th>
                                                    <th class="text-end">High</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="price_override_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Changed Lines</div>
                                        <div class="fw-bold" id="price_override_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Possible Loss</div>
                                        <div class="fw-bold text-danger" id="price_override_loss">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Extra Gain</div>
                                        <div class="fw-bold text-success" id="price_override_gain">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Below Cost</div>
                                        <div class="fw-bold text-danger" id="price_override_below_cost">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">High Risk</div>
                                        <div class="fw-bold text-danger" id="price_override_high_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Reference</div>
                                        <div class="fw-bold text-warning" id="price_override_no_ref_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-6 col-md-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Loss Item</div>
                                        <div class="fw-bold fs-6" id="price_override_top_item">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-light border py-2 small mb-3">
                                Price Audit compares sold item rate with current item master rate. For exact historical approval control, add a dedicated price override log in POS save flow.
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Price Audit</label>
                                    <input type="text" class="form-control form-control-sm" id="price_override_search" placeholder="Invoice, item, table, user">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">High Below %</label>
                                    <input type="number" class="form-control form-control-sm" id="price_override_percent" min="1" max="100" step="1" value="20">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="price_override_focus">
                                        <option value="ALL">All Changes</option>
                                        <option value="LOSS">Loss Only</option>
                                        <option value="GAIN">Gain Only</option>
                                        <option value="BELOW_COST">Below Cost</option>
                                        <option value="HIGH">High Risk</option>
                                        <option value="NO_REFERENCE">No Reference</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="price_override_sort">
                                        <option value="IMPACT_DESC">Highest Impact</option>
                                        <option value="LOSS_DESC">Highest Loss</option>
                                        <option value="PERCENT_DESC">Highest % Diff</option>
                                        <option value="TIME_DESC">Latest</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="price_override_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="table-responsive">
                                <table class="table datatable" id="price_override_table">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Invoice</th>
                                            <th>Time</th>
                                            <th>Item</th>
                                            <th>Table</th>
                                            <th>User</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-end">Sold Rate</th>
                                            <th class="text-end">Ref Rate</th>
                                            <th class="text-end">Cost</th>
                                            <th class="text-end">Diff %</th>
                                            <th class="text-end">Impact</th>
                                            <th>Risk</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="stock_consumption_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Menu Items</div>
                                        <div class="fw-bold " id="stock_menu_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sold Qty</div>
                                        <div class="fw-bold " id="stock_sold_qty">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="stock_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Consumed Cost</div>
                                        <div class="fw-bold " id="stock_consumed_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Ingredient Rows</div>
                                        <div class="fw-bold " id="stock_ingredient_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Shortage Risk</div>
                                        <div class="fw-bold  text-danger" id="stock_shortage_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Recipe</div>
                                        <div class="fw-bold  text-warning" id="stock_no_recipe_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wastage Rows</div>
                                        <div class="fw-bold " id="stock_wastage_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wastage Cost</div>
                                        <div class="fw-bold  text-danger" id="stock_wastage_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Food Cost %</div>
                                        <div class="fw-bold fs-6" id="stock_food_cost_percent">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Total Stock Impact</div>
                                        <div class="fw-bold fs-6" id="stock_total_impact">0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Stock</label>
                                    <input type="text" class="form-control form-control-sm" id="stock_consumption_search" placeholder="Menu item, ingredient, reason">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="stock_consumption_focus">
                                        <option value="ALL">All</option>
                                        <option value="SHORTAGE">Shortage Risk</option>
                                        <option value="NO_RECIPE">No Recipe</option>
                                        <option value="NO_CONSUMPTION">No Consumption</option>
                                        <option value="WASTAGE">Wastage</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="stock_consumption_sort">
                                        <option value="COST_DESC">Highest Cost</option>
                                        <option value="QTY_DESC">Highest Qty</option>
                                        <option value="SALE_DESC">Highest Sale</option>
                                        <option value="RISK_FIRST">Risk First</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="stock_consumption_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-12">
                                    <h6 class="mb-2">Sold Menu Items / Recipe Cost</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="stock_menu_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Menu Item</th>
                                                    <th class="text-end">Sold Qty</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Recipe Cost</th>
                                                    <th class="text-end">Est. Profit</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-8">
                                    <h6 class="mb-2">Raw Material Consumption</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="stock_ingredient_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Ingredient</th>
                                                    <th>Used In</th>
                                                    <th class="text-end">Consumed</th>
                                                    <th class="text-end">Cost</th>
                                                    <th class="text-end">Available</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Wastage Impact</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="stock_wastage_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Reason</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Cost</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="purchase_reorder_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Ingredients</div>
                                        <div class="fw-bold " id="purchase_report_item_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Need Reorder</div>
                                        <div class="fw-bold  text-warning" id="purchase_report_reorder_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Out Of Stock</div>
                                        <div class="fw-bold  text-danger" id="purchase_report_out_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Stock OK</div>
                                        <div class="fw-bold  text-success" id="purchase_report_ok_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Est. Purchase</div>
                                        <div class="fw-bold " id="purchase_report_value">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Need</div>
                                        <div class="fw-bold fs-6" id="purchase_report_top_item">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-xl-2 col-md-4">
                                    <label class="form-label">Demand Days</label>
                                    <input type="number" class="form-control form-control-sm" id="purchase_report_days" min="1" max="90" value="7">
                                </div>
                                <div class="col-xl-2 col-md-4">
                                    <label class="form-label">Cover Days</label>
                                    <input type="number" class="form-control form-control-sm" id="purchase_report_cover_days" min="1" max="30" value="3">
                                </div>
                                <div class="col-xl-2 col-md-4">
                                    <label class="form-label">Min Stock</label>
                                    <input type="number" class="form-control form-control-sm" id="purchase_report_minimum_stock" min="0" step="0.001" value="1">
                                </div>
                                <div class="col-xl-2 col-md-4">
                                    <label class="form-label">Status</label>
                                    <select class="form-select form-select-sm" id="purchase_report_status">
                                        <option value="ALL">All</option>
                                        <option value="OUT">Out</option>
                                        <option value="REORDER">Reorder</option>
                                        <option value="OK">OK</option>
                                    </select>
                                </div>
                                <div class="col-xl-3 col-md-6">
                                    <label class="form-label">Search</label>
                                    <input type="text" class="form-control form-control-sm" id="purchase_report_search" placeholder="Ingredient or menu item">
                                </div>
                                <div class="col-xl-1 col-md-2">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="purchase_report_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="table-responsive">
                                <table class="table datatable" id="purchase_reorder_report_table">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Ingredient</th>
                                            <th>Menu Drivers</th>
                                            <th class="text-end">Available</th>
                                            <th class="text-end">Open Demand</th>
                                            <th class="text-end">Avg Daily</th>
                                            <th class="text-end">Reorder Point</th>
                                            <th class="text-end">Suggested</th>
                                            <th class="text-end">Est. Value</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="item_sales_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Items Sold</div>
                                        <div class="fw-bold " id="item_perf_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Total Qty</div>
                                        <div class="fw-bold " id="item_perf_qty">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="item_perf_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cost</div>
                                        <div class="fw-bold " id="item_perf_cost">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Profit</div>
                                        <div class="fw-bold " id="item_perf_profit">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Margin</div>
                                        <div class="fw-bold " id="item_perf_margin">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tax</div>
                                        <div class="fw-bold " id="item_perf_tax">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Cost</div>
                                        <div class="fw-bold  text-warning" id="item_perf_no_cost">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-8 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Item</div>
                                        <div class="fw-bold fs-6" id="item_perf_top_item">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Lowest Seller</div>
                                        <div class="fw-bold fs-6" id="item_perf_low_item">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-4 col-md-6">
                                    <label class="form-label">Search Item</label>
                                    <input type="text" class="form-control form-control-sm" id="item_performance_search" placeholder="Item name or unit">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="item_performance_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="QTY_DESC">Highest Qty</option>
                                        <option value="PROFIT_DESC">Highest Profit</option>
                                        <option value="MARGIN_ASC">Low Margin First</option>
                                        <option value="SALE_ASC">Lowest Sales</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Cost Status</label>
                                    <select class="form-select form-select-sm" id="item_performance_cost_filter">
                                        <option value="ALL">All Items</option>
                                        <option value="NO_COST">No Cost Only</option>
                                        <option value="HAS_COST">Has Cost</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="item_performance_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="item_performance_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Item</th>
                                        <th>Unit</th>
                                        <th class="text-end">Qty</th>
                                        <th class="text-end">Bills</th>
                                        <th class="text-end">Avg Qty/Bill</th>
                                        <th class="text-end">Sales</th>
                                        <th class="text-end">Cost</th>
                                        <th class="text-end">Tax</th>
                                        <th class="text-end">Profit</th>
                                        <th class="text-end">Margin</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="menu_profit_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="profit_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cost</div>
                                        <div class="fw-bold " id="profit_cost_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Gross Profit</div>
                                        <div class="fw-bold " id="profit_gross_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Margin</div>
                                        <div class="fw-bold " id="profit_margin_total">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Low Margin</div>
                                        <div class="fw-bold  text-warning" id="profit_low_margin_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Loss / No Cost</div>
                                        <div class="fw-bold  text-danger" id="profit_risk_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Best Profit Item</div>
                                        <div class="fw-bold fs-6" id="profit_best_item">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Lowest Margin Item</div>
                                        <div class="fw-bold fs-6" id="profit_lowest_item">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Profit Leak</div>
                                        <div class="fw-bold fs-6" id="profit_leak_value">0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Item</label>
                                    <input type="text" class="form-control form-control-sm" id="menu_profit_search" placeholder="Item name or unit">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Low Margin Below %</label>
                                    <input type="number" class="form-control form-control-sm" id="menu_profit_margin_limit" min="-100" max="100" step="1" value="25">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="menu_profit_focus">
                                        <option value="ALL">All Items</option>
                                        <option value="LOW_MARGIN">Low Margin</option>
                                        <option value="LOSS">Loss</option>
                                        <option value="NO_COST">No Cost</option>
                                        <option value="BEST">Best Profit</option>
                                        <option value="HIGH_SALE_LOW_MARGIN">High Sale Low Margin</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="menu_profit_sort">
                                        <option value="PROFIT_DESC">Highest Profit</option>
                                        <option value="MARGIN_ASC">Lowest Margin</option>
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="LEAK_DESC">Profit Leak</option>
                                        <option value="COST_DESC">Highest Cost</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="menu_profit_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="menu_profit_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Item</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Cost</th>
                                                    <th class="text-end">Profit</th>
                                                    <th class="text-end">Margin</th>
                                                    <th class="text-end">Leak</th>
                                                    <th>Category</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Menu Profit Mix</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="menu_profit_mix_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Bucket</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Profit</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="profit_trend_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Days</div>
                                        <div class="fw-bold " id="profit_trend_days">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="profit_trend_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cost</div>
                                        <div class="fw-bold " id="profit_trend_cost">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Profit</div>
                                        <div class="fw-bold " id="profit_trend_profit">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Margin</div>
                                        <div class="fw-bold " id="profit_trend_margin">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Low Margin Days</div>
                                        <div class="fw-bold  text-warning" id="profit_trend_low_days">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Best Day</div>
                                        <div class="fw-bold fs-6" id="profit_trend_best_day">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Weak Day</div>
                                        <div class="fw-bold fs-6" id="profit_trend_weak_day">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">No Cost Rows</div>
                                        <div class="fw-bold fs-6 text-danger" id="profit_trend_no_cost">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Date</label>
                                    <input type="text" class="form-control form-control-sm" id="profit_trend_search" placeholder="YYYY-MM-DD">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Low Margin Below %</label>
                                    <input type="number" class="form-control form-control-sm" id="profit_trend_margin_limit" min="-100" max="100" step="1" value="25">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="profit_trend_focus">
                                        <option value="ALL">All Days</option>
                                        <option value="LOW_MARGIN">Low Margin</option>
                                        <option value="LOSS">Loss Days</option>
                                        <option value="NO_COST">No Cost Rows</option>
                                        <option value="BEST">Best Profit</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="profit_trend_sort">
                                        <option value="DATE_ASC">Date</option>
                                        <option value="PROFIT_DESC">Highest Profit</option>
                                        <option value="MARGIN_ASC">Lowest Margin</option>
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="COST_DESC">Highest Cost</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="profit_trend_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="profit_trend_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Date</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Cost</th>
                                                    <th class="text-end">Tax</th>
                                                    <th class="text-end">Profit</th>
                                                    <th class="text-end">Margin</th>
                                                    <th class="text-end">Avg Bill</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Trend Summary</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="profit_trend_summary_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Metric</th>
                                                    <th class="text-end">Value</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="category_profit_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Categories</div>
                                        <div class="fw-bold " id="category_profit_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Items</div>
                                        <div class="fw-bold " id="category_profit_items">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="category_profit_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Profit</div>
                                        <div class="fw-bold " id="category_profit_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Margin</div>
                                        <div class="fw-bold " id="category_profit_margin">0%</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Low Margin</div>
                                        <div class="fw-bold  text-warning" id="category_profit_low_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Sales Category</div>
                                        <div class="fw-bold fs-6" id="category_profit_top_sale">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Profit Category</div>
                                        <div class="fw-bold fs-6" id="category_profit_top_profit">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Needs Review</div>
                                        <div class="fw-bold fs-6 text-danger" id="category_profit_review">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Category</label>
                                    <input type="text" class="form-control form-control-sm" id="category_profit_search" placeholder="Category name">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Low Margin Below %</label>
                                    <input type="number" class="form-control form-control-sm" id="category_profit_margin_limit" min="-100" max="100" step="1" value="25">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="category_profit_focus">
                                        <option value="ALL">All Categories</option>
                                        <option value="LOW_MARGIN">Low Margin</option>
                                        <option value="LOSS">Loss</option>
                                        <option value="NO_COST">No Cost Rows</option>
                                        <option value="TOP_SALE">Top Sales</option>
                                        <option value="TOP_PROFIT">Top Profit</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="category_profit_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="PROFIT_DESC">Highest Profit</option>
                                        <option value="MARGIN_ASC">Lowest Margin</option>
                                        <option value="SHARE_DESC">Sales Share</option>
                                        <option value="ITEM_DESC">Most Items</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="category_profit_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="category_profit_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Category</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Cost</th>
                                                    <th class="text-end">Profit</th>
                                                    <th class="text-end">Margin</th>
                                                    <th class="text-end">Share</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Category Mix</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="category_profit_mix_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Bucket</th>
                                                    <th class="text-end">Categories</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Profit</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="peak_time_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Trading Hours</div>
                                        <div class="fw-bold " id="peak_time_hours">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Peak Hour</div>
                                        <div class="fw-bold " id="peak_time_hour">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Peak Sales</div>
                                        <div class="fw-bold " id="peak_time_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Peak Bills</div>
                                        <div class="fw-bold " id="peak_time_bills">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Quiet Hour</div>
                                        <div class="fw-bold " id="peak_time_quiet">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Bill</div>
                                        <div class="fw-bold " id="peak_time_avg_bill">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Category At Peak</div>
                                        <div class="fw-bold fs-6" id="peak_time_top_category">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Best Profit Hour</div>
                                        <div class="fw-bold fs-6" id="peak_time_profit_hour">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Rush Hours</div>
                                        <div class="fw-bold fs-6" id="peak_time_rush_count">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Hour / Category</label>
                                    <input type="text" class="form-control form-control-sm" id="peak_time_search" placeholder="Hour or category">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Rush Above %</label>
                                    <input type="number" class="form-control form-control-sm" id="peak_time_rush_percent" min="1" max="100" step="1" value="70">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="peak_time_focus">
                                        <option value="ALL">All Hours</option>
                                        <option value="RUSH">Rush Hours</option>
                                        <option value="QUIET">Quiet Hours</option>
                                        <option value="HIGH_AVG">High Avg Bill</option>
                                        <option value="LOW_COLLECTION">Low Collection</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="peak_time_sort">
                                        <option value="HOUR_ASC">Hour</option>
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="BILL_DESC">Highest Bills</option>
                                        <option value="AVG_DESC">Highest Avg Bill</option>
                                        <option value="PROFIT_DESC">Highest Profit</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="peak_time_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="peak_time_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Hour</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Collection</th>
                                                    <th class="text-end">Due</th>
                                                    <th class="text-end">Avg Bill</th>
                                                    <th class="text-end">Share</th>
                                                    <th>Top Category</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Hourly Category Leaders</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="peak_time_category_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Hour</th>
                                                    <th>Category</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Profit</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="waiter_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Waiters</div>
                                        <div class="fw-bold " id="waiter_perf_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="waiter_perf_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collection</div>
                                        <div class="fw-bold " id="waiter_perf_collection">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="waiter_perf_due">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Bill</div>
                                        <div class="fw-bold " id="waiter_perf_avg_bill">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Waiter</div>
                                        <div class="fw-bold fs-6" id="waiter_perf_top">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Open KOT</div>
                                        <div class="fw-bold  text-warning" id="waiter_perf_open_kot">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cancelled KOT</div>
                                        <div class="fw-bold  text-danger" id="waiter_perf_cancel_kot">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="waiter_perf_tip">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service</div>
                                        <div class="fw-bold " id="waiter_perf_service">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Items</div>
                                        <div class="fw-bold " id="waiter_perf_items">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Invoices</div>
                                        <div class="fw-bold " id="waiter_perf_invoices">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="waiter_performance_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="INVOICE_DESC">Highest Bills</option>
                                        <option value="TIP_DESC">Highest Tips</option>
                                        <option value="DUE_DESC">Highest Due</option>
                                        <option value="OPEN_KOT_DESC">Open KOT First</option>
                                        <option value="CANCEL_DESC">Cancelled First</option>
                                        <option value="AVG_BILL_DESC">Highest Avg Bill</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select form-select-sm" id="waiter_performance_status">
                                        <option value="ALL">All Waiters</option>
                                        <option value="ACTION">Needs Action</option>
                                        <option value="OPEN_KOT">Open KOT</option>
                                        <option value="DUE">Has Due</option>
                                        <option value="CANCELLED">Has Cancelled KOT</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="waiter_performance_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="waiter_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Waiter</th>
                                        <th class="text-end">KOT</th>
                                        <th class="text-end">Billed</th>
                                        <th class="text-end">Running</th>
                                        <th class="text-end">Cancelled</th>
                                        <th class="text-end">Items</th>
                                        <th class="text-end">Invoices</th>
                                        <th class="text-end">Avg Bill</th>
                                        <th class="text-end">Running Amt</th>
                                        <th class="text-end">Sales</th>
                                        <th class="text-end">Collection</th>
                                        <th class="text-end">Due</th>
                                        <th class="text-end">Due %</th>
                                        <th class="text-end">Discount</th>
                                        <th class="text-end">Tips</th>
                                        <th class="text-end">Service</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="waiter_service_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Waiters</div>
                                        <div class="fw-bold " id="service_waiter_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="service_tip_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service Charge</div>
                                        <div class="fw-bold " id="service_charge_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Rating</div>
                                        <div class="fw-bold " id="service_avg_rating">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Complaints</div>
                                        <div class="fw-bold  text-danger" id="service_complaint_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Follow-up</div>
                                        <div class="fw-bold  text-warning" id="service_followup_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Tips</div>
                                        <div class="fw-bold fs-6" id="service_top_tip">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Best Rated</div>
                                        <div class="fw-bold fs-6" id="service_best_rating">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Needs Coaching</div>
                                        <div class="fw-bold fs-6 text-danger" id="service_risk_count">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Waiter</label>
                                    <input type="text" class="form-control form-control-sm" id="service_quality_search" placeholder="Waiter name">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="service_quality_focus">
                                        <option value="ALL">All Waiters</option>
                                        <option value="HIGH_TIP">High Tips</option>
                                        <option value="LOW_RATING">Low Rating</option>
                                        <option value="COMPLAINT">Complaints</option>
                                        <option value="FOLLOW_UP">Open Follow-up</option>
                                        <option value="NO_FEEDBACK">No Feedback</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="service_quality_sort">
                                        <option value="SCORE_DESC">Best Score</option>
                                        <option value="TIP_DESC">Highest Tips</option>
                                        <option value="RATING_DESC">Highest Rating</option>
                                        <option value="COMPLAINT_DESC">Complaints First</option>
                                        <option value="FOLLOWUP_DESC">Follow-up First</option>
                                        <option value="SALE_DESC">Highest Sales</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="service_quality_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="service_quality_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Waiter</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Tips</th>
                                                    <th class="text-end">Tip %</th>
                                                    <th class="text-end">Service</th>
                                                    <th class="text-end">Feedback</th>
                                                    <th class="text-end">Rating</th>
                                                    <th class="text-end">Complaints</th>
                                                    <th class="text-end">Score</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Recent Service Feedback</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="service_feedback_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Waiter</th>
                                                    <th>Invoice</th>
                                                    <th class="text-end">Rating</th>
                                                    <th>Type</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="table_sales_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tables</div>
                                        <div class="fw-bold " id="table_perf_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales</div>
                                        <div class="fw-bold " id="table_perf_sale">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Collection</div>
                                        <div class="fw-bold " id="table_perf_collection">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="table_perf_due">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Running</div>
                                        <div class="fw-bold  text-warning" id="table_perf_running">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Table</div>
                                        <div class="fw-bold fs-6" id="table_perf_top">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Covers</div>
                                        <div class="fw-bold " id="table_perf_covers">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg / Cover</div>
                                        <div class="fw-bold " id="table_perf_avg_cover">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Invoices</div>
                                        <div class="fw-bold " id="table_perf_invoices">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">KOT</div>
                                        <div class="fw-bold " id="table_perf_kot">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cancelled KOT</div>
                                        <div class="fw-bold  text-danger" id="table_perf_cancel_kot">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Lowest Table</div>
                                        <div class="fw-bold fs-6" id="table_perf_low">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Table</label>
                                    <input type="text" class="form-control form-control-sm" id="table_performance_search" placeholder="Table or section">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="table_performance_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="COVER_DESC">Highest Covers</option>
                                        <option value="AVG_COVER_DESC">Highest Avg / Cover</option>
                                        <option value="RUNNING_DESC">Running Amount</option>
                                        <option value="DUE_DESC">Highest Due</option>
                                        <option value="CANCEL_DESC">Cancelled First</option>
                                        <option value="SALE_ASC">Lowest Sales</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select form-select-sm" id="table_performance_status">
                                        <option value="ALL">All Tables</option>
                                        <option value="ACTION">Needs Action</option>
                                        <option value="RUNNING">Running Order</option>
                                        <option value="DUE">Has Due</option>
                                        <option value="CANCELLED">Has Cancelled KOT</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="table_performance_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="table_sales_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Table</th>
                                        <th>Section</th>
                                        <th class="text-end">KOT</th>
                                        <th class="text-end">Invoices</th>
                                        <th class="text-end">Covers</th>
                                        <th class="text-end">Avg / Cover</th>
                                        <th class="text-end">Avg Bill</th>
                                        <th class="text-end">Running Amt</th>
                                        <th class="text-end">Sales</th>
                                        <th class="text-end">Collection</th>
                                        <th class="text-end">Due</th>
                                        <th class="text-end">Due %</th>
                                        <th class="text-end">Cancelled</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="table_turnover_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Used Tables</div>
                                        <div class="fw-bold " id="turnover_table_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Occupied Now</div>
                                        <div class="fw-bold  text-warning" id="turnover_occupied_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Turns</div>
                                        <div class="fw-bold " id="turnover_total_turns">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Sitting</div>
                                        <div class="fw-bold " id="turnover_avg_minutes">0 min</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Sales / Turn</div>
                                        <div class="fw-bold " id="turnover_sale_per_turn">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Slow Tables</div>
                                        <div class="fw-bold  text-danger" id="turnover_slow_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Fastest Table</div>
                                        <div class="fw-bold fs-6" id="turnover_fastest_table">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Slowest Table</div>
                                        <div class="fw-bold fs-6" id="turnover_slowest_table">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Sales / Turn</div>
                                        <div class="fw-bold fs-6" id="turnover_top_efficiency">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Table</label>
                                    <input type="text" class="form-control form-control-sm" id="turnover_search" placeholder="Table or section">
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Slow Above Min</label>
                                    <input type="number" class="form-control form-control-sm" id="turnover_slow_minutes" min="1" max="600" step="5" value="60">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="turnover_focus">
                                        <option value="ALL">All Tables</option>
                                        <option value="OCCUPIED">Occupied Now</option>
                                        <option value="SLOW">Slow Sitting</option>
                                        <option value="FAST">Fast Turnover</option>
                                        <option value="LOW_USE">Low Use</option>
                                        <option value="HIGH_VALUE">High Value</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="turnover_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="TURN_DESC">Most Turns</option>
                                        <option value="SLOW_DESC">Slowest Sitting</option>
                                        <option value="FAST_ASC">Fastest Sitting</option>
                                        <option value="EFFICIENCY_DESC">Sales / Turn</option>
                                        <option value="OPEN_DESC">Open Longest</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="turnover_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <div class="table-responsive">
                                        <table class="table datatable" id="table_turnover_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Table</th>
                                                    <th>Section</th>
                                                    <th class="text-end">Turns</th>
                                                    <th class="text-end">Avg Sitting</th>
                                                    <th class="text-end">Open Now</th>
                                                    <th class="text-end">Covers</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Sales / Turn</th>
                                                    <th class="text-end">Avg / Cover</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Open Tables Now</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="table_turnover_open_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Table</th>
                                                    <th class="text-end">Guests</th>
                                                    <th class="text-end">Amount</th>
                                                    <th class="text-end">Open Min</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="cancel_items_tab" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table datatable" id="cancellation_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Time</th>
                                        <th>KOT</th>
                                        <th>Table</th>
                                        <th>Item</th>
                                        <th class="text-end">Qty</th>
                                        <th>Reason</th>
                                        <th>By</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="kot_delay_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Billed KOT</div>
                                        <div class="fw-bold " id="kot_speed_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg KOT Min</div>
                                        <div class="fw-bold " id="kot_speed_avg">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Late KOT</div>
                                        <div class="fw-bold  text-danger" id="kot_speed_late">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Max Delay</div>
                                        <div class="fw-bold " id="kot_speed_max">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Items</div>
                                        <div class="fw-bold " id="kot_speed_items">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Amount</div>
                                        <div class="fw-bold " id="kot_speed_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Stations</div>
                                        <div class="fw-bold " id="kot_speed_station_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Prep Min</div>
                                        <div class="fw-bold " id="kot_speed_avg_prep">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Late Items</div>
                                        <div class="fw-bold  text-danger" id="kot_speed_late_items">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Slowest Table</div>
                                        <div class="fw-bold fs-6" id="kot_speed_slowest_table">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-3 col-md-6 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Slowest Station</div>
                                        <div class="fw-bold fs-6" id="kot_speed_slowest_station">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search KOT</label>
                                    <input type="text" class="form-control form-control-sm" id="kot_delay_search" placeholder="KOT or table">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="kot_delay_sort">
                                        <option value="DELAY_DESC">Highest Delay</option>
                                        <option value="AMOUNT_DESC">Highest Amount</option>
                                        <option value="ITEM_DESC">Highest Items</option>
                                        <option value="TIME_DESC">Newest First</option>
                                        <option value="DELAY_ASC">Fastest First</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Status</label>
                                    <select class="form-select form-select-sm" id="kot_delay_status">
                                        <option value="ALL">All KOT</option>
                                        <option value="LATE">Late Only</option>
                                        <option value="FAST">Fast Only</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="kot_delay_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-8">
                                    <h6 class="mb-2">KOT Delay</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="kot_delay_report_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>KOT</th>
                                                    <th>Table</th>
                                                    <th>Created</th>
                                                    <th>Billed</th>
                                                    <th class="text-end">Minutes</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Kitchen Station Speed</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="kot_station_speed_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Station</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Late</th>
                                                    <th class="text-end">Avg Min</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="analytics_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Bill</div>
                                        <div class="fw-bold " id="adv_avg_bill">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Peak Hour</div>
                                        <div class="fw-bold " id="adv_peak_hour">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Peak Sales</div>
                                        <div class="fw-bold " id="adv_peak_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Est. Profit</div>
                                        <div class="fw-bold " id="adv_profit_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Prep Min</div>
                                        <div class="fw-bold " id="adv_avg_prep">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Risk Signals</div>
                                        <div class="fw-bold " id="adv_risk_count">0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-warning py-2 mt-3 mb-0 d-none" id="adv_cost_warning"></div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-6">
                                    <h6 class="mb-2">Hourly Sales Heatmap</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="advanced_hourly_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Hour</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Avg Bill</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-6">
                                    <h6 class="mb-2">Kitchen Station Delay</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="advanced_station_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Station</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Ready</th>
                                                    <th class="text-end">Late</th>
                                                    <th class="text-end">Avg Prep Min</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="mb-2">Item Profitability / Performance</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="advanced_item_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Item</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Cost</th>
                                                    <th class="text-end">Est. Profit</th>
                                                    <th class="text-end">Margin</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="mb-2">Void / Cancel / Reprint Risk Signals</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="advanced_risk_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Type</th>
                                                    <th>User</th>
                                                    <th class="text-end">Count</th>
                                                    <th class="text-end">Amount / Prints</th>
                                                    <th>Risk</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="cash_drawer_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash Sales</div>
                                        <div class="fw-bold " id="drawer_cash_sales">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash Tips</div>
                                        <div class="fw-bold " id="drawer_cash_tips">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash In</div>
                                        <div class="fw-bold " id="drawer_cash_in">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash Expense</div>
                                        <div class="fw-bold  text-danger" id="drawer_cash_expense">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Net Cash</div>
                                        <div class="fw-bold " id="drawer_net_cash">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bank / UPI</div>
                                        <div class="fw-bold " id="drawer_bank_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wallet</div>
                                        <div class="fw-bold " id="drawer_wallet_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Non-Cash Expense</div>
                                        <div class="fw-bold " id="drawer_non_cash_expense">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Total Expense</div>
                                        <div class="fw-bold  text-danger" id="drawer_expense_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service Charge</div>
                                        <div class="fw-bold " id="drawer_service_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Due</div>
                                        <div class="fw-bold  text-danger" id="drawer_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">After Expense</div>
                                        <div class="fw-bold " id="drawer_net_collection">0.00</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Expense</label>
                                    <input type="text" class="form-control form-control-sm" id="drawer_expense_search" placeholder="Category, paid to, reference, note">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Payment Mode</label>
                                    <select class="form-select form-select-sm" id="drawer_expense_mode">
                                        <option value="ALL">All Modes</option>
                                        <option value="CASH">Cash</option>
                                        <option value="NON_CASH">Non-Cash</option>
                                        <option value="UPI">UPI</option>
                                        <option value="BANK">Bank</option>
                                        <option value="CARD">Card</option>
                                        <option value="WALLET">Wallet</option>
                                        <option value="OTHER">Other</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="drawer_expense_sort">
                                        <option value="DATE_DESC">Newest First</option>
                                        <option value="AMOUNT_DESC">Highest Amount</option>
                                        <option value="CASH_FIRST">Cash First</option>
                                        <option value="CATEGORY_ASC">Category</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="drawer_expense_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-xl-4">
                                    <h6 class="mb-2">Cash Drawer Summary</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm" id="drawer_summary_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Line</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-xl-8">
                                    <h6 class="mb-2">Expense Register</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="drawer_expense_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Category</th>
                                                    <th>Mode</th>
                                                    <th>Paid To</th>
                                                    <th>Reference</th>
                                                    <th>Note</th>
                                                    <th class="text-end">Amount</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="day_close_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-2" id="day_close_warning_wrap"></div>
                            <div class="row g-3 mt-1">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cash</div>
                                        <div class="fw-bold " id="close_cash_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Bank / UPI</div>
                                        <div class="fw-bold " id="close_bank_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Wallet</div>
                                        <div class="fw-bold " id="close_gift_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Outstanding</div>
                                        <div class="fw-bold  text-danger" id="close_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Open KOT</div>
                                        <div class="fw-bold " id="close_open_kot">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Open Tables</div>
                                        <div class="fw-bold " id="close_open_table">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Expenses</div>
                                        <div class="fw-bold  text-danger" id="close_expense_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Tips</div>
                                        <div class="fw-bold " id="close_tip_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Service Charge</div>
                                        <div class="fw-bold " id="close_service_charge_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Net Cash</div>
                                        <div class="fw-bold " id="close_net_cash_total">0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="border rounded p-3">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                            <h6 class="mb-0">Restaurant Expenses</h6>
                                            <button class="btn btn-sm btn-outline-secondary" id="reset_expense_form" type="button">Clear</button>
                                        </div>
                                        <form id="rms_expense_form">
                                            <input type="hidden" id="EXP_ID" name="ID" value="0">
                                            <div class="row g-2 align-items-end">
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Date</label>
                                                    <input type="date" class="form-control form-control-sm" id="EXP_EXPENSE_DATE" name="EXPENSE_DATE" value="<?= date("Y-m-d") ?>">
                                                </div>
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Category</label>
                                                    <select class="form-select form-select-sm" id="EXP_CATEGORY" name="CATEGORY">
                                                        <option value="Vegetables">Vegetables</option>
                                                        <option value="Grocery">Grocery</option>
                                                        <option value="Gas">Gas</option>
                                                        <option value="Delivery Payout">Delivery Payout</option>
                                                        <option value="Staff Meal">Staff Meal</option>
                                                        <option value="Cleaning">Cleaning</option>
                                                        <option value="Maintenance">Maintenance</option>
                                                        <option value="Other">Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Payment</label>
                                                    <select class="form-select form-select-sm" id="EXP_PAYMENT_MODE" name="PAYMENT_MODE">
                                                        <option value="CASH">Cash</option>
                                                        <option value="UPI">UPI</option>
                                                        <option value="BANK">Bank</option>
                                                        <option value="CARD">Card</option>
                                                        <option value="WALLET">Wallet</option>
                                                        <option value="OTHER">Other</option>
                                                    </select>
                                                </div>
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Amount</label>
                                                    <input type="number" class="form-control form-control-sm" id="EXP_AMOUNT" name="AMOUNT" min="0" step="0.01" value="0.00">
                                                </div>
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Paid To</label>
                                                    <input type="text" class="form-control form-control-sm" id="EXP_PAID_TO" name="PAID_TO" placeholder="Vendor / staff">
                                                </div>
                                                <div class="col-lg-2 col-md-4">
                                                    <label class="form-label">Reference</label>
                                                    <input type="text" class="form-control form-control-sm" id="EXP_REFERENCE_NO" name="REFERENCE_NO" placeholder="Bill no / UPI ref">
                                                </div>
                                                <div class="col-md-9">
                                                    <label class="form-label">Note</label>
                                                    <input type="text" class="form-control form-control-sm" id="EXP_NOTE" name="NOTE" placeholder="Optional note">
                                                </div>
                                                <div class="col-md-3">
                                                    <button class="btn btn-primary btn-sm w-100" id="submit_expense_form" type="submit">Save Expense</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="mb-2">Expense Register</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_expense_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Category</th>
                                                    <th>Payment</th>
                                                    <th>Paid To</th>
                                                    <th>Reference</th>
                                                    <th>Note</th>
                                                    <th class="text-end">Amount</th>
                                                    <th class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <h6 class="mb-2">Payment Breakup</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_payment_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Mode</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <h6 class="mb-2">Service Mode</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_mode_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Mode</th>
                                                    <th class="text-end">Bills</th>
                                                    <th class="text-end">Sales</th>
                                                    <th class="text-end">Due</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <h6 class="mb-2">Invoice Checklist</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_invoice_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>#</th>
                                                    <th>Invoice</th>
                                                    <th>Time</th>
                                                    <th>Table</th>
                                                    <th>Mode</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Total</th>
                                                    <th class="text-end">Cash</th>
                                                    <th class="text-end">Bank</th>
                                                    <th class="text-end">Wallet</th>
                                                    <th class="text-end">Tip</th>
                                                    <th class="text-end">Service</th>
                                                    <th class="text-end">Due</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <h6 class="mb-2">Open KOT Before Closing</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_open_kot_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>KOT</th>
                                                    <th>Table</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Items</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <h6 class="mb-2">Open Tables Before Closing</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_open_table_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Table</th>
                                                    <th>Section</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Guests</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <h6 class="mb-2">Voided Bills</h6>
                                    <div class="table-responsive">
                                        <table class="table datatable" id="day_close_void_table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Invoice</th>
                                                    <th>Table</th>
                                                    <th>Time</th>
                                                    <th>Approved By</th>
                                                    <th>Reason</th>
                                                    <th class="text-end">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="audit_control_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Audit Events</div>
                                        <div class="fw-bold " id="audit_event_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cancelled Items</div>
                                        <div class="fw-bold  text-warning" id="audit_cancel_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Cancel Amount</div>
                                        <div class="fw-bold " id="audit_cancel_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Voided Bills</div>
                                        <div class="fw-bold  text-danger" id="audit_void_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Void Amount</div>
                                        <div class="fw-bold  text-danger" id="audit_void_amount">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Reprints</div>
                                        <div class="fw-bold " id="audit_reprint_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Print Copies</div>
                                        <div class="fw-bold " id="audit_print_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">High Risk</div>
                                        <div class="fw-bold  text-danger" id="audit_high_risk">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-8 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top User</div>
                                        <div class="fw-bold fs-6" id="audit_top_user">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Reason</div>
                                        <div class="fw-bold fs-6" id="audit_top_reason">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Audit</label>
                                    <input type="text" class="form-control form-control-sm" id="audit_control_search" placeholder="No, item, table, user, reason">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Event Type</label>
                                    <select class="form-select form-select-sm" id="audit_control_type">
                                        <option value="ALL">All Events</option>
                                        <option value="CANCEL">Cancelled Items</option>
                                        <option value="VOID">Voided Bills</option>
                                        <option value="REPRINT">Reprints</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Risk</label>
                                    <select class="form-select form-select-sm" id="audit_control_risk">
                                        <option value="ALL">All Risk</option>
                                        <option value="HIGH">High</option>
                                        <option value="WATCH">Watch</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="audit_control_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="audit_control_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Time</th>
                                        <th>Type</th>
                                        <th>No</th>
                                        <th>Table</th>
                                        <th>Item / Document</th>
                                        <th>User</th>
                                        <th>Reason</th>
                                        <th class="text-end">Qty / Prints</th>
                                        <th class="text-end">Amount</th>
                                        <th>Risk</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="print_audit_tab" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table datatable" id="print_audit_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Time</th>
                                        <th>Type</th>
                                        <th>No</th>
                                        <th>Action</th>
                                        <th class="text-end">Count</th>
                                        <th>Reason</th>
                                        <th>By</th>
                                        <th>IP</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="feedback_tab" role="tabpanel">
                        <div class="p-3 border-bottom">
                            <div class="row g-3 mb-3">
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Customers</div>
                                        <div class="fw-bold " id="customer_report_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Repeat Customers</div>
                                        <div class="fw-bold " id="customer_repeat_count">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Customer Sales</div>
                                        <div class="fw-bold " id="customer_sale_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Customer Due</div>
                                        <div class="fw-bold  text-danger" id="customer_due_total">0.00</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Feedback</div>
                                        <div class="fw-bold " id="feedback_total_summary">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Avg Rating</div>
                                        <div class="fw-bold " id="feedback_avg_summary">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Complaints</div>
                                        <div class="fw-bold  text-danger" id="feedback_complaint_summary">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-2 col-md-4 col-6">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Open Follow-up</div>
                                        <div class="fw-bold  text-warning" id="feedback_followup_summary">0</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-8 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Top Customer</div>
                                        <div class="fw-bold fs-6" id="customer_top_name">-</div>
                                    </div>
                                </div>
                                <div class="col-xl-4 col-md-12 col-12">
                                    <div class="border rounded p-2 h-100">
                                        <div class="text-muted small">Complaint Customer</div>
                                        <div class="fw-bold fs-6" id="customer_complaint_name">-</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 align-items-end">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Search Customer</label>
                                    <input type="text" class="form-control form-control-sm" id="customer_report_search" placeholder="Name, phone, invoice, table">
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Focus</label>
                                    <select class="form-select form-select-sm" id="customer_report_focus">
                                        <option value="ALL">All Customers</option>
                                        <option value="REPEAT">Repeat Customers</option>
                                        <option value="DUE">Has Due</option>
                                        <option value="FEEDBACK">Has Feedback</option>
                                        <option value="COMPLAINT">Complaints</option>
                                        <option value="FOLLOW_UP">Follow-up Open</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label">Sort By</label>
                                    <select class="form-select form-select-sm" id="customer_report_sort">
                                        <option value="SALE_DESC">Highest Sales</option>
                                        <option value="VISIT_DESC">Most Visits</option>
                                        <option value="DUE_DESC">Highest Due</option>
                                        <option value="RATING_ASC">Lowest Rating</option>
                                        <option value="RECENT_DESC">Latest Visit</option>
                                    </select>
                                </div>
                                <div class="col-lg-2 col-md-6">
                                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" id="customer_report_reset">Reset</button>
                                </div>
                            </div>
                        </div>
                        <div class="p-3">
                            <h6 class="mb-2">Customer Wise Sales / Feedback</h6>
                            <div class="table-responsive mb-3">
                                <table class="table datatable" id="customer_report_table">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Customer</th>
                                            <th>Phone</th>
                                            <th class="text-end">Visits</th>
                                            <th class="text-end">Sales</th>
                                            <th class="text-end">Collection</th>
                                            <th class="text-end">Due</th>
                                            <th class="text-end">Avg Bill</th>
                                            <th class="text-end">Rating</th>
                                            <th class="text-end">Feedback</th>
                                            <th class="text-end">Complaints</th>
                                            <th>Follow-up</th>
                                            <th>Latest</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                            <h6 class="mb-2">Feedback Register</h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table datatable" id="customer_feedback_report_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Time</th>
                                        <th>Invoice</th>
                                        <th>Table</th>
                                        <th>Customer</th>
                                        <th>Waiter</th>
                                        <th class="text-end">Rating</th>
                                        <th>Type</th>
                                        <th>Follow-up</th>
                                        <th>Comment</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="reconcile_detail_modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="reconcile_detail_title">Reconciliation Detail</h5>
                        <div class="text-muted small" id="reconcile_detail_subtitle">Invoice audit trail</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3" id="reconcile_detail_summary"></div>
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#reconcile_detail_kot" type="button" role="tab">KOT</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reconcile_detail_sale" type="button" role="tab">Sale Items</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reconcile_detail_ledger" type="button" role="tab">Ledger</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reconcile_detail_stock" type="button" role="tab">Stock</button>
                        </li>
                    </ul>
                    <div class="tab-content border border-top-0 p-3">
                        <div class="tab-pane fade show active" id="reconcile_detail_kot" role="tabpanel">
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th>KOT</th><th>Status</th><th class="text-end">Items</th><th class="text-end">Total</th><th>Active</th></tr></thead>
                                    <tbody id="reconcile_detail_kot_body"></tbody>
                                </table>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th>KOT</th><th>Item</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                                    <tbody id="reconcile_detail_kot_item_body"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="reconcile_detail_sale" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Tax</th><th class="text-end">Total</th><th class="text-end">Cost</th><th>Active</th></tr></thead>
                                    <tbody id="reconcile_detail_sale_body"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="reconcile_detail_ledger" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th>Ledger</th><th>Particulars</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr></thead>
                                    <tbody id="reconcile_detail_ledger_body"></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="reconcile_detail_stock" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead><tr><th>Finished Item</th><th>Raw Item</th><th class="text-end">Qty</th><th class="text-end">Rate</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                                    <tbody id="reconcile_detail_stock_body"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>
<script>
    let waiterReportRows = [];
    let restaurantReport = {SUMMARY: {}, TABLES: [], CANCELLATIONS: [], KOT_DELAY: []};
    let advancedRestaurantReport = {SUMMARY: {}, HOURLY_SALES: [], HOURLY_CATEGORY: [], ITEM_PERFORMANCE: [], DAILY_PROFIT: [], CATEGORY_PERFORMANCE: [], STATION_DELAY: [], RISK_SIGNALS: []};
    let dayClosingReport = {SUMMARY: {}, PAYMENT_MODES: [], DELIVERY_MODES: [], OPEN_TABLES: [], OPEN_KOTS: [], INVOICES: [], VOIDED_BILLS: [], EXPENSES: [], CLOSE_WARNINGS: []};
    let stockConsumptionReport = {SUMMARY: {}, MENU_ITEMS: [], INGREDIENTS: [], WASTAGE: []};
    let purchaseReorderReport = {SUMMARY: {}, RS: []};
    let priceOverrideReport = {SUMMARY: {}, RS: []};
    let reconciliationReport = {SUMMARY: {}, RS: []};
    let printAuditRows = [];
    let feedbackReportRows = [];
    const REPORT_PIN_KEY = "rms_restaurant_report_pins";
    const DEFAULT_REPORT_PINS = ["daily_sales", "day_close", "discount_audit", "kot_delay", "stock"];
    let reportActiveCategory = "<?= htmlspecialchars($reportCategory, ENT_QUOTES, "UTF-8") ?>";
    const waiterReportHeaders = {
        'Authorization': 'Bearer <?= Session::getAppKey() ?>',
        'mid': <?= Session::getCompanyId() ?>,
        'uid': <?= Session::getAppUserId() ?>,
        'channel': 'WEB',
        'request-on': Date.now()
    };

    $(document).ready(() => {
        initReportDashboardUx();
        openReportTabFromHash();
        loadWaiterReport();
        $("#load_waiter_report, #refresh_waiter_report").on("click", loadWaiterReport);
        $("#report_tab_search").on("keyup change", filterReportTabs);
        $("#report_tab_reset").on("click", resetReportDashboardView);
        $("#pin_active_report").on("click", toggleActiveReportPin);
        $("#report_category_filter [data-report-category]").on("click", function () {
            setReportCategory($(this).data("report-category"));
        });
        $(document).on("click", ".pinned-report-tab", function () {
            showReportTab($(this).attr("data-report-target"));
        });
        $(document).on("shown.bs.tab", "#restaurant_report_tabs .nav-link", updateReportPinButton);
        $("#waiter_report_search").on("keyup change", updateWaiterReportTable);
        $("#waiter_performance_sort, #waiter_performance_status").on("change", updateWaiterReportTable);
        $("#waiter_performance_reset").on("click", resetWaiterPerformanceFilters);
        $("#service_quality_search, #service_quality_focus, #service_quality_sort").on("keyup change", updateServiceQualityReport);
        $("#service_quality_reset").on("click", resetServiceQualityFilters);
        $("#table_performance_search, #table_performance_sort, #table_performance_status").on("keyup change", updateTableSalesReportTable);
        $("#table_performance_reset").on("click", resetTablePerformanceFilters);
        $("#turnover_search, #turnover_focus, #turnover_sort, #turnover_slow_minutes").on("keyup change", updateTableTurnoverReport);
        $("#turnover_reset").on("click", resetTableTurnoverFilters);
        $("#kot_delay_search, #kot_delay_sort, #kot_delay_status").on("keyup change", updateKotDelayReportTable);
        $("#kot_delay_reset").on("click", resetKotDelayFilters);
        $("#audit_control_search, #audit_control_type, #audit_control_risk").on("keyup change", updateAuditControlTable);
        $("#audit_control_reset").on("click", resetAuditControlFilters);
        $("#payment_collection_search, #payment_collection_status, #payment_collection_mode").on("keyup change", updatePaymentCollectionTable);
        $("#payment_collection_reset").on("click", resetPaymentCollectionFilters);
        $("#due_outstanding_search, #due_outstanding_status, #due_outstanding_age").on("keyup change", updateDueOutstandingTable);
        $("#due_outstanding_reset").on("click", resetDueOutstandingFilters);
        $("#delivery_mode_search, #delivery_mode_filter, #delivery_mode_status").on("keyup change", updateDeliveryModeBillTable);
        $("#delivery_mode_reset").on("click", resetDeliveryModeFilters);
        $("#charge_tax_search, #charge_tax_filter, #charge_tax_sort").on("keyup change", updateChargeTaxTable);
        $("#charge_tax_reset").on("click", resetChargeTaxFilters);
        $("#discount_audit_search, #discount_audit_focus, #discount_audit_sort, #discount_audit_high_percent").on("keyup change", updateDiscountAuditReport);
        $("#discount_audit_reset").on("click", resetDiscountAuditFilters);
        $("#price_override_search, #price_override_focus, #price_override_sort, #price_override_percent").on("keyup change", updatePriceOverrideReport);
        $("#price_override_reset").on("click", resetPriceOverrideFilters);
        $("#reconcile_search, #reconcile_focus, #reconcile_sort").on("keyup change", updateReconciliationReport);
        $("#reconcile_reset").on("click", resetReconciliationFilters);
        $(document).on("click", ".reconcile-detail-btn", function () {
            openReconciliationDetail($(this).attr("data-master-id"));
        });
        $("#stock_consumption_search, #stock_consumption_focus, #stock_consumption_sort").on("keyup change", updateStockConsumptionTables);
        $("#stock_consumption_reset").on("click", resetStockConsumptionFilters);
        $("#purchase_report_search, #purchase_report_status").on("keyup change", updatePurchaseReorderTable);
        $("#purchase_report_days, #purchase_report_cover_days, #purchase_report_minimum_stock").on("change", loadPurchaseReorderReport);
        $("#purchase_report_reset").on("click", resetPurchaseReorderFilters);
        $("#customer_report_search, #customer_report_focus, #customer_report_sort").on("keyup change", updateCustomerReportTable);
        $("#customer_report_reset").on("click", resetCustomerReportFilters);
        $("#drawer_expense_search, #drawer_expense_mode, #drawer_expense_sort").on("keyup change", updateCashDrawerExpenseTable);
        $("#drawer_expense_reset").on("click", resetCashDrawerFilters);
        $("#item_performance_search, #item_performance_sort, #item_performance_cost_filter").on("keyup change", updateItemPerformanceReportTable);
        $("#item_performance_reset").on("click", resetItemPerformanceFilters);
        $("#menu_profit_search, #menu_profit_focus, #menu_profit_sort, #menu_profit_margin_limit").on("keyup change", updateMenuProfitReport);
        $("#menu_profit_reset").on("click", resetMenuProfitFilters);
        $("#profit_trend_search, #profit_trend_focus, #profit_trend_sort, #profit_trend_margin_limit").on("keyup change", updateProfitTrendReport);
        $("#profit_trend_reset").on("click", resetProfitTrendFilters);
        $("#category_profit_search, #category_profit_focus, #category_profit_sort, #category_profit_margin_limit").on("keyup change", updateCategoryProfitReport);
        $("#category_profit_reset").on("click", resetCategoryProfitFilters);
        $("#peak_time_search, #peak_time_focus, #peak_time_sort, #peak_time_rush_percent").on("keyup change", updatePeakTimeReport);
        $("#peak_time_reset").on("click", resetPeakTimeFilters);
        $("#rms_expense_form").on("submit", submitExpenseForm);
        $("#reset_expense_form").on("click", resetExpenseForm);
    });

    const initReportDashboardUx = () => {
        renderPinnedReportTabs();
        setReportCategory(reportActiveCategory);
        filterReportTabs();
        updateReportPinButton();
    };

    const openReportTabFromHash = () => {
        const target = (window.location.hash || "").trim();
        if (target !== "") {
            showReportTab(target);
        }
    };

    const reportTabItems = () => $("#restaurant_report_tabs .nav-item");

    const reportTabByKey = (key) => reportTabItems().filter(function () {
        return String($(this).data("report-key") || "") === String(key || "");
    }).first();

    const activeReportTabItem = () => $("#restaurant_report_tabs .nav-link.active").closest(".nav-item");

    const storedReportPins = () => {
        let raw = null;
        try {
            raw = localStorage.getItem(REPORT_PIN_KEY);
        } catch (e) {
            raw = null;
        }
        let pins = raw === null ? DEFAULT_REPORT_PINS : [];
        if (raw !== null) {
            try {
                pins = JSON.parse(raw);
            } catch (e) {
                pins = DEFAULT_REPORT_PINS;
            }
        }
        if (!Array.isArray(pins)) {
            pins = DEFAULT_REPORT_PINS;
        }
        return pins.filter((key, index) => pins.indexOf(key) === index && reportTabByKey(key).length > 0);
    };

    const saveReportPins = (pins) => {
        try {
            localStorage.setItem(REPORT_PIN_KEY, JSON.stringify(pins));
        } catch (e) {
        }
    };

    const renderPinnedReportTabs = () => {
        const wrap = $("#pinned_report_tabs");
        wrap.empty();
        const pins = storedReportPins();
        if (pins.length === 0) {
            wrap.append('<span class="text-muted small">No pinned reports</span>');
            return;
        }
        pins.forEach((key) => {
            const item = reportTabByKey(key);
            const link = item.find(".nav-link").first();
            const label = link.text().trim();
            const target = link.attr("data-bs-target");
            wrap.append(`<button class="btn btn-sm btn-outline-dark rms-outline-button pinned-report-tab" type="button" data-report-target="${escapeHtml(target)}"><i class="ti ti-pin me-1"></i>${escapeHtml(label)}</button>`);
        });
    };

    const filterReportTabs = () => {
        const search = ($("#report_tab_search").val() || "").toLowerCase().trim();
        let firstVisible = null;
        reportTabItems().each(function () {
            const item = $(this);
            const category = String(item.data("report-category") || "").toUpperCase();
            const label = item.find(".nav-link").first().text().toLowerCase();
            const tags = String(item.data("report-tags") || "").toLowerCase();
            const categoryMatch = reportActiveCategory === "ALL" || category === reportActiveCategory;
            const searchMatch = search === "" || (label + " " + tags + " " + category.toLowerCase()).includes(search);
            const visible = categoryMatch && searchMatch;
            item.toggleClass("d-none", !visible);
            if (visible && firstVisible === null) {
                firstVisible = item;
            }
        });
        if ($("#restaurant_report_tabs .nav-link.active").closest(".nav-item").hasClass("d-none") && firstVisible) {
            showReportTab(firstVisible.find(".nav-link").attr("data-bs-target"));
        }
    };

    const setReportCategory = (category) => {
        reportActiveCategory = String(category || "ALL").toUpperCase();
        $("#report_category_filter [data-report-category]").each(function () {
            const active = String($(this).data("report-category") || "").toUpperCase() === reportActiveCategory;
            $(this).toggleClass("active", active).attr("aria-pressed", String(active));
        });
        filterReportTabs();
    };

    const showReportTab = (target) => {
        const link = $(`#restaurant_report_tabs .nav-link[data-bs-target="${target}"]`);
        if (link.length === 0) {
            return;
        }
        if (link.closest(".nav-item").hasClass("d-none")) {
            $("#report_tab_search").val("");
            setReportCategory("ALL");
        }
        if (window.bootstrap && bootstrap.Tab) {
            bootstrap.Tab.getOrCreateInstance(link[0]).show();
        } else {
            link.trigger("click");
        }
    };

    const toggleActiveReportPin = () => {
        const item = activeReportTabItem();
        const key = String(item.data("report-key") || "");
        if (key === "") {
            return;
        }
        let pins = storedReportPins();
        if (pins.indexOf(key) >= 0) {
            pins = pins.filter(pin => pin !== key);
        } else {
            pins.unshift(key);
        }
        saveReportPins(pins);
        renderPinnedReportTabs();
        updateReportPinButton();
    };

    const updateReportPinButton = () => {
        const key = String(activeReportTabItem().data("report-key") || "");
        const isPinned = storedReportPins().indexOf(key) >= 0;
        $("#pin_active_report")
                .toggleClass("btn-warning", isPinned)
                .toggleClass("btn-outline-warning", !isPinned)
                .html(isPinned ? '<i class="ti ti-star-filled me-1"></i>Unpin' : '<i class="ti ti-star me-1"></i>Pin');
    };

    const resetReportDashboardView = () => {
        $("#report_tab_search").val("");
        setReportCategory("ALL");
        saveReportPins(DEFAULT_REPORT_PINS);
        renderPinnedReportTabs();
        updateReportPinButton();
    };

    const loadWaiterReport = () => {
        $("#load_waiter_report").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
        loadRestaurantReport();
        loadAdvancedRestaurantReport();
        loadDayClosingReport();
        loadStockConsumptionReport();
        loadPurchaseReorderReport();
        loadPriceOverrideReport();
        loadReconciliationReport();
        loadPrintAuditReport();
        loadCustomerFeedbackReport();
        $.ajax({
            url: "/api/rms_order/waiter_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                waiterReportRows = parseInt(json.SUCCESS) > 0 ? json.RS : [];
                updateWaiterSummary(json.SUMMARY || {});
                updateWaiterPerformanceReport();
                updateServiceQualityReport();
            },
            error: () => {
                waiterReportRows = [];
                updateWaiterSummary({});
                updateWaiterPerformanceReport();
                updateServiceQualityReport();
                toastr.error("Unable to load waiter report.", "Report", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                $("#load_waiter_report").prop("disabled", false).html('<i class="ti ti-search me-1"></i>Load Report');
            }
        });
    };

    const loadRestaurantReport = () => {
        $.ajax({
            url: "/api/rms_order/restaurant_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                restaurantReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, TABLES: [], CANCELLATIONS: [], KOT_DELAY: []};
                updateRestaurantSummary(restaurantReport.SUMMARY || {});
                updateTablePerformanceReport();
                updateTableTurnoverReport();
                updateCancellationReportTable();
                updateKitchenSpeedReport();
                updateAuditControlReport();
            },
            error: () => {
                restaurantReport = {SUMMARY: {}, TABLES: [], CANCELLATIONS: [], KOT_DELAY: []};
                updateRestaurantSummary({});
                updateTablePerformanceReport();
                updateTableTurnoverReport();
                updateCancellationReportTable();
                updateKitchenSpeedReport();
                updateAuditControlReport();
                toastr.error("Unable to load restaurant reports.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadAdvancedRestaurantReport = () => {
        $.ajax({
            url: "/api/rms_order/advanced_restaurant_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                advancedRestaurantReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, HOURLY_SALES: [], HOURLY_CATEGORY: [], ITEM_PERFORMANCE: [], DAILY_PROFIT: [], CATEGORY_PERFORMANCE: [], STATION_DELAY: [], RISK_SIGNALS: []};
                updateAdvancedRestaurantReport();
                updateDailySalesSummary();
            },
            error: () => {
                advancedRestaurantReport = {SUMMARY: {}, HOURLY_SALES: [], HOURLY_CATEGORY: [], ITEM_PERFORMANCE: [], DAILY_PROFIT: [], CATEGORY_PERFORMANCE: [], STATION_DELAY: [], RISK_SIGNALS: []};
                updateAdvancedRestaurantReport();
                updateDailySalesSummary();
                toastr.error("Unable to load advanced analytics.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const updateWaiterSummary = (summary) => {
        $("#summary_kot").text(parseInt(summary.KOT_COUNT || 0));
        $("#summary_invoice").text(parseInt(summary.INVOICE_COUNT || 0));
        $("#summary_sale").text(formatMoney(summary.SALE_TOTAL || 0));
        $("#summary_receipt").text(formatMoney(summary.RECEIPT_TOTAL || 0));
        $("#summary_due").text(formatMoney(summary.OUTSTANDING_TOTAL || 0));
        $("#summary_discount").text(formatMoney(summary.DISCOUNT_TOTAL || 0));
        $("#summary_tip").text(formatMoney(summary.TIP_TOTAL || 0));
        $("#summary_service_charge").text(formatMoney(summary.SERVICE_CHARGE_TOTAL || 0));
    };

    const updateRestaurantSummary = (summary) => {
        $("#summary_covers").text(parseInt(summary.GUEST_COUNT || 0));
        $("#summary_avg_cover").text(formatMoney(summary.AVG_BILL_PER_COVER || 0));
        $("#summary_cancel_items").text(parseInt(summary.CANCELLED_ITEM_COUNT || 0));
        $("#summary_bill_delay").text(formatNumber(summary.AVG_KOT_TO_BILL_MINUTES || 0));
    };

    const updateDailySalesSummary = () => {
        const summary = dayClosingReport.SUMMARY || {};
        $("#daily_sale_total").text(formatMoney(summary.SALE_TOTAL || 0));
        $("#daily_collection_total").text(formatMoney(summary.RECEIPT_TOTAL || 0));
        $("#daily_cash_total").text(formatMoney(summary.CASH_TOTAL || 0));
        $("#daily_bank_total").text(formatMoney(summary.BANK_TOTAL || 0));
        $("#daily_wallet_total").text(formatMoney(summary.GIFT_CARD_TOTAL || 0));
        $("#daily_due_total").text(formatMoney(summary.OUTSTANDING_TOTAL || 0));
        $("#daily_tax_total").text(formatMoney(summary.TAX_TOTAL || 0));
        $("#daily_discount_total").text(formatMoney(summary.DISCOUNT_TOTAL || 0));
        $("#daily_tip_total").text(formatMoney(summary.TIP_TOTAL || 0));
        $("#daily_service_total").text(formatMoney(summary.SERVICE_CHARGE_TOTAL || 0));
        $("#daily_expense_total").text(formatMoney(summary.EXPENSE_TOTAL || 0));
        $("#daily_net_collection").text(formatMoney(summary.NET_COLLECTION_AFTER_EXPENSE || 0));
        $("#daily_invoice_count").text(parseInt(summary.INVOICE_COUNT || 0));
        $("#daily_cover_count").text(parseInt(summary.GUEST_COUNT || 0));
        $("#daily_avg_cover").text(formatMoney(summary.AVG_BILL_PER_COVER || 0));
        $("#daily_void_count").text(`${parseInt(summary.VOID_BILL_COUNT || 0)} / ${formatMoney(summary.VOID_BILL_TOTAL || 0)}`);

        updateDailySalesWarnings();
        updateDailyPaymentModeTable();
        updateDailyDeliveryModeTable();
        updateDailyHourlySalesTable();
        updateDailyTopItemsTable();
    };

    const updateDailySalesWarnings = () => {
        const warningWrap = $("#daily_sales_warning_wrap");
        warningWrap.empty();
        const warnings = dayClosingReport.CLOSE_WARNINGS || [];
        if (warnings.length === 0) {
            warningWrap.append('<div class="col-12"><div class="alert alert-success mb-0 py-2">No open KOT, open table, due, or void warning found for this date range.</div></div>');
            return;
        }
        warnings.forEach((warning) => {
            warningWrap.append(`<div class="col-md-6 col-xl-3"><div class="alert alert-warning mb-0 py-2">${escapeHtml(warning)}</div></div>`);
        });
    };

    const updateDailyPaymentModeTable = () => {
        const body = $("#daily_payment_mode_table tbody");
        body.empty();
        const rows = dayClosingReport.PAYMENT_MODES || [];
        if (rows.length === 0) {
            body.append(emptyPlainRow(2, "No payment collection found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr><td>${escapeHtml(row.MODE || "-")}</td><td class="text-end">${formatMoney(row.AMOUNT)}</td></tr>`);
        });
    };

    const updateDailyDeliveryModeTable = () => {
        const body = $("#daily_delivery_mode_table tbody");
        body.empty();
        const rows = dayClosingReport.DELIVERY_MODES || [];
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No order mode sales found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr>
                <td>${escapeHtml(row.MODE || "-")}</td>
                <td class="text-end">${formatNumber(row.INVOICE_COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.OUTSTANDING_TOTAL)}</td>
            </tr>`);
        });
    };

    const updateDailyHourlySalesTable = () => {
        const body = $("#daily_hourly_sales_table tbody");
        body.empty();
        const rows = advancedRestaurantReport.HOURLY_SALES || [];
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No hourly sales found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr>
                <td>${escapeHtml(row.HOUR_LABEL || "-")}</td>
                <td class="text-end">${formatNumber(row.INVOICE_COUNT)}</td>
                <td class="text-end">${formatNumber(row.ITEM_COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
            </tr>`);
        });
    };

    const updateDailyTopItemsTable = () => {
        const body = $("#daily_top_items_table tbody");
        body.empty();
        const rows = [...(advancedRestaurantReport.ITEM_PERFORMANCE || [])]
            .sort((first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0))
            .slice(0, 15);
        if (rows.length === 0) {
            body.append(emptyPlainRow(7, "No item sales found."));
            return;
        }
        rows.forEach((row, index) => {
            const costBadge = parseInt(row.COST_MISSING || 0) > 0 ? ' <span class="badge bg-warning text-dark ms-1">No Cost</span>' : '';
            body.append(`<tr>
                <td>${index + 1}</td>
                <td>${escapeHtml(row.ITEM_NAME || "-")}${costBadge}</td>
                <td class="text-end">${formatNumber(row.QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                <td class="text-end">${formatNumber(row.BILL_COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.PROFIT_AMOUNT)}</td>
                <td class="text-end">${formatNumber(row.MARGIN_PERCENTAGE)}%</td>
            </tr>`);
        });
    };

    const emptyPlainRow = (colspan, message) => `<tr><td colspan="${colspan}" class="text-center text-muted">${escapeHtml(message)}</td></tr>`;

    const loadDayClosingReport = () => {
        $.ajax({
            url: "/api/rms_order/day_closing_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                dayClosingReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, PAYMENT_MODES: [], DELIVERY_MODES: [], OPEN_TABLES: [], OPEN_KOTS: [], INVOICES: [], VOIDED_BILLS: [], EXPENSES: [], CLOSE_WARNINGS: []};
                updateDayClosingReport();
                updateTableTurnoverReport();
                updateDailySalesSummary();
                updateAuditControlReport();
                updatePaymentCollectionReport();
                updateDueOutstandingReport();
                updateDeliveryModeReport();
                updateChargeTaxReport();
                updateCustomerReport();
                updateCashDrawerReport();
            },
            error: () => {
                dayClosingReport = {SUMMARY: {}, PAYMENT_MODES: [], DELIVERY_MODES: [], OPEN_TABLES: [], OPEN_KOTS: [], INVOICES: [], VOIDED_BILLS: [], EXPENSES: [], CLOSE_WARNINGS: []};
                updateDayClosingReport();
                updateTableTurnoverReport();
                updateDailySalesSummary();
                updateAuditControlReport();
                updatePaymentCollectionReport();
                updateDueOutstandingReport();
                updateDeliveryModeReport();
                updateChargeTaxReport();
                updateCustomerReport();
                updateCashDrawerReport();
                toastr.error("Unable to load day closing report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadPrintAuditReport = () => {
        $.ajax({
            url: "/api/rms_order/print_audit_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                printAuditRows = parseInt(json.SUCCESS) > 0 ? (json.RS || []) : [];
                updatePrintAuditReportTable();
                updateAuditControlReport();
            },
            error: () => {
                printAuditRows = [];
                updatePrintAuditReportTable();
                updateAuditControlReport();
                toastr.error("Unable to load print audit report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadStockConsumptionReport = () => {
        $.ajax({
            url: "/api/rms_order/get_stock_consumption_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                stockConsumptionReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, MENU_ITEMS: [], INGREDIENTS: [], WASTAGE: []};
                updateStockConsumptionReport();
            },
            error: () => {
                stockConsumptionReport = {SUMMARY: {}, MENU_ITEMS: [], INGREDIENTS: [], WASTAGE: []};
                updateStockConsumptionReport();
                toastr.error("Unable to load stock consumption report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadPurchaseReorderReport = () => {
        $.ajax({
            url: "/api/rms_order/get_purchase_reorder_suggestions",
            type: "GET",
            data: {
                days: Math.min(90, Math.max(1, parseInt($("#purchase_report_days").val() || 7))),
                cover_days: Math.min(30, Math.max(1, parseInt($("#purchase_report_cover_days").val() || 3))),
                minimum_stock: Math.max(0, parseFloat($("#purchase_report_minimum_stock").val() || 0))
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                purchaseReorderReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, RS: []};
                updatePurchaseReorderReport();
            },
            error: () => {
                purchaseReorderReport = {SUMMARY: {}, RS: []};
                updatePurchaseReorderReport();
                toastr.error("Unable to load purchase reorder report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadPriceOverrideReport = () => {
        $.ajax({
            url: "/api/rms_order/price_override_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                priceOverrideReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, RS: []};
                updatePriceOverrideReport();
            },
            error: () => {
                priceOverrideReport = {SUMMARY: {}, RS: []};
                updatePriceOverrideReport();
                toastr.error("Unable to load price audit report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadReconciliationReport = () => {
        $.ajax({
            url: "/api/rms_order/sale_inventory_account_reconciliation",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                reconciliationReport = parseInt(json.SUCCESS) > 0 ? json : {SUMMARY: {}, RS: []};
                updateReconciliationReport();
            },
            error: () => {
                reconciliationReport = {SUMMARY: {}, RS: []};
                updateReconciliationReport();
                toastr.error("Unable to load reconciliation report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const loadCustomerFeedbackReport = () => {
        $.ajax({
            url: "/api/rms_order/customer_feedback_report",
            type: "GET",
            data: {
                from: $("#waiter_report_from").val(),
                to: $("#waiter_report_to").val()
            },
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                feedbackReportRows = parseInt(json.SUCCESS) > 0 ? (json.RS || []) : [];
                updateCustomerFeedbackSummary(json.SUMMARY || {});
                updateCustomerReport();
                updateCustomerFeedbackReportTable();
                updateServiceQualityReport();
            },
            error: () => {
                feedbackReportRows = [];
                updateCustomerFeedbackSummary({});
                updateCustomerReport();
                updateCustomerFeedbackReportTable();
                updateServiceQualityReport();
                toastr.error("Unable to load customer feedback report.", "Report", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const updateWaiterPerformanceReport = () => {
        let sale = 0;
        let collection = 0;
        let due = 0;
        let tips = 0;
        let service = 0;
        let items = 0;
        let invoices = 0;
        let openKot = 0;
        let cancelledKot = 0;
        let topWaiter = null;

        waiterReportRows.forEach((row) => {
            sale += parseFloat(row.SALE_TOTAL || 0);
            collection += parseFloat(row.RECEIPT_TOTAL || 0);
            due += parseFloat(row.OUTSTANDING_TOTAL || 0);
            tips += parseFloat(row.TIP_TOTAL || 0);
            service += parseFloat(row.SERVICE_CHARGE_TOTAL || 0);
            items += parseFloat(row.ITEM_COUNT || 0);
            invoices += parseInt(row.INVOICE_COUNT || 0);
            openKot += parseInt(row.UNBILLED_KOT_COUNT || 0);
            cancelledKot += parseInt(row.CANCELLED_KOT_COUNT || 0);
            if (!topWaiter || parseFloat(row.SALE_TOTAL || 0) > parseFloat(topWaiter.SALE_TOTAL || 0)) {
                topWaiter = row;
            }
        });

        $("#waiter_perf_count").text(formatNumber(waiterReportRows.length));
        $("#waiter_perf_sale").text(formatMoney(sale));
        $("#waiter_perf_collection").text(formatMoney(collection));
        $("#waiter_perf_due").text(formatMoney(due));
        $("#waiter_perf_avg_bill").text(formatMoney(invoices > 0 ? sale / invoices : 0));
        $("#waiter_perf_top").text(waiterSummaryLabel(topWaiter));
        $("#waiter_perf_open_kot").text(formatNumber(openKot));
        $("#waiter_perf_cancel_kot").text(formatNumber(cancelledKot));
        $("#waiter_perf_tip").text(formatMoney(tips));
        $("#waiter_perf_service").text(formatMoney(service));
        $("#waiter_perf_items").text(formatNumber(items));
        $("#waiter_perf_invoices").text(formatNumber(invoices));
        updateWaiterReportTable();
    };

    const updateWaiterReportTable = () => {
        let table = $("#waiter_report_table").DataTable();
        table.clear();
        waiterPerformanceRows().forEach((row, index) => {
            const invoices = parseInt(row.INVOICE_COUNT || 0);
            const sales = parseFloat(row.SALE_TOTAL || 0);
            const due = parseFloat(row.OUTSTANDING_TOTAL || 0);
            const avgBill = invoices > 0 ? sales / invoices : 0;
            const duePercent = sales > 0 ? (due / sales) * 100 : 0;
            table.row.add([
                index + 1,
                escapeHtml(row.WAITER_NAME || "-"),
                alignEnd(row.KOT_COUNT),
                alignEnd(row.BILLED_KOT_COUNT),
                alignEnd(row.UNBILLED_KOT_COUNT),
                alignEnd(row.CANCELLED_KOT_COUNT),
                alignEnd(row.ITEM_COUNT),
                alignEnd(row.INVOICE_COUNT),
                alignEnd(formatMoney(avgBill)),
                alignEnd(formatMoney(row.RUNNING_ORDER_TOTAL)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_TOTAL)),
                alignEnd(formatNumber(duePercent) + "%"),
                alignEnd(formatMoney(row.DISCOUNT_TOTAL)),
                alignEnd(formatMoney(row.TIP_TOTAL)),
                alignEnd(formatMoney(row.SERVICE_CHARGE_TOTAL)),
                waiterPerformanceStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const waiterPerformanceRows = () => {
        let search = ($("#waiter_report_search").val() || "").toLowerCase().trim();
        const status = ($("#waiter_performance_status").val() || "ALL").toUpperCase();
        const sort = ($("#waiter_performance_sort").val() || "SALE_DESC").toUpperCase();
        let rows = waiterReportRows.filter(row => search === "" || (row.WAITER_NAME || "").toLowerCase().includes(search));

        if (status === "ACTION") {
            rows = rows.filter(row => parseInt(row.UNBILLED_KOT_COUNT || 0) > 0 || parseFloat(row.OUTSTANDING_TOTAL || 0) > 0 || parseInt(row.CANCELLED_KOT_COUNT || 0) > 0);
        } else if (status === "OPEN_KOT") {
            rows = rows.filter(row => parseInt(row.UNBILLED_KOT_COUNT || 0) > 0);
        } else if (status === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_TOTAL || 0) > 0);
        } else if (status === "CANCELLED") {
            rows = rows.filter(row => parseInt(row.CANCELLED_KOT_COUNT || 0) > 0);
        }

        const avgBill = row => parseInt(row.INVOICE_COUNT || 0) > 0 ? parseFloat(row.SALE_TOTAL || 0) / parseInt(row.INVOICE_COUNT || 0) : 0;
        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            INVOICE_DESC: (first, second) => parseInt(second.INVOICE_COUNT || 0) - parseInt(first.INVOICE_COUNT || 0),
            TIP_DESC: (first, second) => parseFloat(second.TIP_TOTAL || 0) - parseFloat(first.TIP_TOTAL || 0),
            DUE_DESC: (first, second) => parseFloat(second.OUTSTANDING_TOTAL || 0) - parseFloat(first.OUTSTANDING_TOTAL || 0),
            OPEN_KOT_DESC: (first, second) => parseInt(second.UNBILLED_KOT_COUNT || 0) - parseInt(first.UNBILLED_KOT_COUNT || 0),
            CANCEL_DESC: (first, second) => parseInt(second.CANCELLED_KOT_COUNT || 0) - parseInt(first.CANCELLED_KOT_COUNT || 0),
            AVG_BILL_DESC: (first, second) => avgBill(second) - avgBill(first)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const resetWaiterPerformanceFilters = () => {
        $("#waiter_report_search").val("");
        $("#waiter_performance_sort").val("SALE_DESC");
        $("#waiter_performance_status").val("ALL");
        updateWaiterReportTable();
    };

    const waiterSummaryLabel = (row) => {
        if (!row) {
            return "-";
        }
        return `${row.WAITER_NAME || "-"} (${formatMoney(row.SALE_TOTAL || 0)})`;
    };

    const waiterPerformanceStatusBadge = (row) => {
        const openKot = parseInt(row.UNBILLED_KOT_COUNT || 0);
        const due = parseFloat(row.OUTSTANDING_TOTAL || 0);
        const cancelled = parseInt(row.CANCELLED_KOT_COUNT || 0);
        let badges = [];
        if (openKot > 0) {
            badges.push('<span class="badge bg-warning text-dark me-1">Open KOT</span>');
        }
        if (due > 0) {
            badges.push('<span class="badge bg-danger me-1">Due</span>');
        }
        if (cancelled > 0) {
            badges.push('<span class="badge bg-secondary me-1">Cancelled</span>');
        }
        if (badges.length === 0) {
            badges.push('<span class="badge bg-success">OK</span>');
        }
        return badges.join("");
    };

    const updateServiceQualityReport = () => {
        const rows = serviceQualityRowsRaw();
        let tips = 0;
        let service = 0;
        let ratingTotal = 0;
        let ratingCount = 0;
        let complaints = 0;
        let followups = 0;
        let risk = 0;
        let topTip = null;
        let bestRating = null;

        rows.forEach(row => {
            tips += parseFloat(row.TIP_TOTAL || 0);
            service += parseFloat(row.SERVICE_CHARGE_TOTAL || 0);
            complaints += parseInt(row.COMPLAINT_COUNT || 0);
            followups += parseInt(row.FOLLOW_UP_OPEN || 0);
            if (parseFloat(row.AVG_RATING || 0) > 0) {
                ratingTotal += parseFloat(row.AVG_RATING || 0) * parseInt(row.FEEDBACK_COUNT || 0);
                ratingCount += parseInt(row.FEEDBACK_COUNT || 0);
            }
            if (serviceQualityStatusText(row) === "COACHING") {
                risk++;
            }
            if (!topTip || parseFloat(row.TIP_TOTAL || 0) > parseFloat(topTip.TIP_TOTAL || 0)) {
                topTip = row;
            }
            if (parseFloat(row.AVG_RATING || 0) > 0 && (!bestRating || parseFloat(row.AVG_RATING || 0) > parseFloat(bestRating.AVG_RATING || 0))) {
                bestRating = row;
            }
        });

        $("#service_waiter_count").text(formatNumber(rows.length));
        $("#service_tip_total").text(formatMoney(tips));
        $("#service_charge_total").text(formatMoney(service));
        $("#service_avg_rating").text(formatNumber(ratingCount > 0 ? ratingTotal / ratingCount : 0));
        $("#service_complaint_count").text(formatNumber(complaints));
        $("#service_followup_count").text(formatNumber(followups));
        $("#service_top_tip").text(serviceQualityLabel(topTip, "TIP"));
        $("#service_best_rating").text(serviceQualityLabel(bestRating, "RATING"));
        $("#service_risk_count").text(formatNumber(risk));
        updateServiceQualityTable();
        updateServiceFeedbackTable();
    };

    const updateServiceQualityTable = () => {
        let table = $("#service_quality_report_table").DataTable();
        table.clear();
        serviceQualityRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.WAITER_NAME || "-"),
                alignEnd(formatNumber(row.INVOICE_COUNT)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.TIP_TOTAL)),
                alignEnd(formatNumber(serviceTipPercent(row)) + "%"),
                alignEnd(formatMoney(row.SERVICE_CHARGE_TOTAL)),
                alignEnd(formatNumber(row.FEEDBACK_COUNT)),
                alignEnd(formatNumber(row.AVG_RATING)),
                alignEnd(formatNumber(row.COMPLAINT_COUNT)),
                alignEnd(formatNumber(serviceQualityScore(row))),
                serviceQualityStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateServiceFeedbackTable = () => {
        const body = $("#service_feedback_table tbody");
        body.empty();
        const rows = [...(feedbackReportRows || [])].slice(0, 8);
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No service feedback found."));
            return;
        }
        rows.forEach(row => {
            body.append(`<tr>
                <td>${escapeHtml(row.WAITER_NAME || "-")}</td>
                <td>${escapeHtml(row.VCH_NO || "-")}</td>
                <td class="text-end">${formatNumber(row.RATING)}</td>
                <td>${feedbackTypeBadge(row.FEEDBACK_TYPE)}</td>
            </tr>`);
        });
    };

    const serviceQualityRowsRaw = () => {
        const map = {};
        waiterReportRows.forEach(row => {
            const key = serviceWaiterKey(row.WAITER_ID, row.WAITER_NAME);
            map[key] = {
                WAITER_ID: parseInt(row.WAITER_ID || 0),
                WAITER_NAME: row.WAITER_NAME || "Unassigned",
                INVOICE_COUNT: parseInt(row.INVOICE_COUNT || 0),
                SALE_TOTAL: parseFloat(row.SALE_TOTAL || 0),
                TIP_TOTAL: parseFloat(row.TIP_TOTAL || 0),
                SERVICE_CHARGE_TOTAL: parseFloat(row.SERVICE_CHARGE_TOTAL || 0),
                FEEDBACK_COUNT: 0,
                RATING_TOTAL: 0,
                SERVICE_RATING_TOTAL: 0,
                COMPLAINT_COUNT: 0,
                FOLLOW_UP_OPEN: 0,
                AVG_RATING: 0,
                AVG_SERVICE_RATING: 0
            };
        });
        feedbackReportRows.forEach(row => {
            const key = serviceWaiterKey(row.WAITER_ID, row.WAITER_NAME);
            if (!map[key]) {
                map[key] = {
                    WAITER_ID: parseInt(row.WAITER_ID || 0),
                    WAITER_NAME: row.WAITER_NAME || "Unassigned",
                    INVOICE_COUNT: 0,
                    SALE_TOTAL: 0,
                    TIP_TOTAL: 0,
                    SERVICE_CHARGE_TOTAL: 0,
                    FEEDBACK_COUNT: 0,
                    RATING_TOTAL: 0,
                    SERVICE_RATING_TOTAL: 0,
                    COMPLAINT_COUNT: 0,
                    FOLLOW_UP_OPEN: 0,
                    AVG_RATING: 0,
                    AVG_SERVICE_RATING: 0
                };
            }
            const rating = parseFloat(row.RATING || 0);
            const serviceRating = parseFloat(row.SERVICE_RATING || 0);
            if (rating > 0) {
                map[key].FEEDBACK_COUNT++;
                map[key].RATING_TOTAL += rating;
            }
            if (serviceRating > 0) {
                map[key].SERVICE_RATING_TOTAL += serviceRating;
            }
            if (String(row.FEEDBACK_TYPE || "").toUpperCase() === "COMPLAINT") {
                map[key].COMPLAINT_COUNT++;
            }
            if (parseInt(row.FOLLOW_UP_REQUIRED || 0) > 0 && String(row.FOLLOW_UP_STATUS || "").toUpperCase() !== "CLOSED") {
                map[key].FOLLOW_UP_OPEN++;
            }
        });
        return Object.values(map).map(row => {
            row.AVG_RATING = row.FEEDBACK_COUNT > 0 ? row.RATING_TOTAL / row.FEEDBACK_COUNT : 0;
            row.AVG_SERVICE_RATING = row.FEEDBACK_COUNT > 0 ? row.SERVICE_RATING_TOTAL / row.FEEDBACK_COUNT : 0;
            return row;
        });
    };

    const serviceQualityRows = () => {
        const search = ($("#service_quality_search").val() || "").toLowerCase().trim();
        const focus = ($("#service_quality_focus").val() || "ALL").toUpperCase();
        const sort = ($("#service_quality_sort").val() || "SCORE_DESC").toUpperCase();
        const avgTipPercent = serviceAverageTipPercent();
        let rows = serviceQualityRowsRaw();

        if (search !== "") {
            rows = rows.filter(row => [row.WAITER_NAME, serviceQualityStatusText(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "HIGH_TIP") {
            rows = rows.filter(row => serviceTipPercent(row) >= avgTipPercent && parseFloat(row.TIP_TOTAL || 0) > 0);
        } else if (focus === "LOW_RATING") {
            rows = rows.filter(row => parseFloat(row.AVG_RATING || 0) > 0 && parseFloat(row.AVG_RATING || 0) < 3.5);
        } else if (focus === "COMPLAINT") {
            rows = rows.filter(row => parseInt(row.COMPLAINT_COUNT || 0) > 0);
        } else if (focus === "FOLLOW_UP") {
            rows = rows.filter(row => parseInt(row.FOLLOW_UP_OPEN || 0) > 0);
        } else if (focus === "NO_FEEDBACK") {
            rows = rows.filter(row => parseInt(row.FEEDBACK_COUNT || 0) <= 0);
        }

        const sorters = {
            SCORE_DESC: (first, second) => serviceQualityScore(second) - serviceQualityScore(first),
            TIP_DESC: (first, second) => parseFloat(second.TIP_TOTAL || 0) - parseFloat(first.TIP_TOTAL || 0),
            RATING_DESC: (first, second) => parseFloat(second.AVG_RATING || 0) - parseFloat(first.AVG_RATING || 0),
            COMPLAINT_DESC: (first, second) => parseInt(second.COMPLAINT_COUNT || 0) - parseInt(first.COMPLAINT_COUNT || 0),
            FOLLOWUP_DESC: (first, second) => parseInt(second.FOLLOW_UP_OPEN || 0) - parseInt(first.FOLLOW_UP_OPEN || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.SCORE_DESC);
        return rows;
    };

    const serviceWaiterKey = (id, name) => {
        const waiterId = parseInt(id || 0);
        return waiterId > 0 ? "ID:" + waiterId : "NAME:" + String(name || "Unassigned").toLowerCase().trim();
    };

    const serviceTipPercent = (row) => parseFloat(row.SALE_TOTAL || 0) > 0 ? (parseFloat(row.TIP_TOTAL || 0) / parseFloat(row.SALE_TOTAL || 0)) * 100 : 0;

    const serviceAverageTipPercent = () => {
        const rows = serviceQualityRowsRaw();
        const sale = rows.reduce((total, row) => total + parseFloat(row.SALE_TOTAL || 0), 0);
        const tips = rows.reduce((total, row) => total + parseFloat(row.TIP_TOTAL || 0), 0);
        return sale > 0 ? (tips / sale) * 100 : 0;
    };

    const serviceQualityScore = (row) => {
        const ratingScore = parseFloat(row.AVG_RATING || 0) > 0 ? (parseFloat(row.AVG_RATING || 0) / 5) * 60 : 30;
        const tipScore = Math.min(20, serviceTipPercent(row) * 2);
        const feedbackScore = Math.min(10, parseInt(row.FEEDBACK_COUNT || 0) * 2);
        const penalty = (parseInt(row.COMPLAINT_COUNT || 0) * 8) + (parseInt(row.FOLLOW_UP_OPEN || 0) * 5);
        return Math.max(0, Math.min(100, ratingScore + tipScore + feedbackScore - penalty));
    };

    const serviceQualityStatusText = (row) => {
        if (parseInt(row.COMPLAINT_COUNT || 0) > 0 || parseInt(row.FOLLOW_UP_OPEN || 0) > 0 || (parseFloat(row.AVG_RATING || 0) > 0 && parseFloat(row.AVG_RATING || 0) < 3.5)) {
            return "COACHING";
        }
        if (parseInt(row.FEEDBACK_COUNT || 0) <= 0) {
            return "NO_FEEDBACK";
        }
        if (serviceTipPercent(row) >= serviceAverageTipPercent() && parseFloat(row.TIP_TOTAL || 0) > 0) {
            return "HIGH_TIP";
        }
        return "OK";
    };

    const serviceQualityStatusBadge = (row) => {
        const status = serviceQualityStatusText(row);
        if (status === "COACHING") {
            return '<span class="badge bg-danger">Coaching</span>';
        }
        if (status === "NO_FEEDBACK") {
            return '<span class="badge bg-secondary">No Feedback</span>';
        }
        if (status === "HIGH_TIP") {
            return '<span class="badge bg-success">High Tips</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const serviceQualityLabel = (row, type) => {
        if (!row) {
            return "-";
        }
        if (type === "RATING") {
            return `${row.WAITER_NAME || "-"} (${formatNumber(row.AVG_RATING || 0)})`;
        }
        return `${row.WAITER_NAME || "-"} (${formatMoney(row.TIP_TOTAL || 0)})`;
    };

    const resetServiceQualityFilters = () => {
        $("#service_quality_search").val("");
        $("#service_quality_focus").val("ALL");
        $("#service_quality_sort").val("SCORE_DESC");
        updateServiceQualityReport();
    };

    const updateTablePerformanceReport = () => {
        const rows = restaurantReport.TABLES || [];
        let sale = 0;
        let collection = 0;
        let due = 0;
        let running = 0;
        let covers = 0;
        let invoices = 0;
        let kot = 0;
        let cancelledKot = 0;
        let topTable = null;
        let lowTable = null;

        rows.forEach((row) => {
            sale += parseFloat(row.SALE_TOTAL || 0);
            collection += parseFloat(row.RECEIPT_TOTAL || 0);
            due += parseFloat(row.OUTSTANDING_TOTAL || 0);
            running += parseFloat(row.RUNNING_ORDER_TOTAL || 0);
            covers += parseInt(row.GUEST_COUNT || 0);
            invoices += parseInt(row.INVOICE_COUNT || 0);
            kot += parseInt(row.KOT_COUNT || 0);
            cancelledKot += parseInt(row.CANCELLED_KOT_COUNT || 0);
            if (!topTable || parseFloat(row.SALE_TOTAL || 0) > parseFloat(topTable.SALE_TOTAL || 0)) {
                topTable = row;
            }
            if (!lowTable || parseFloat(row.SALE_TOTAL || 0) < parseFloat(lowTable.SALE_TOTAL || 0)) {
                lowTable = row;
            }
        });

        $("#table_perf_count").text(formatNumber(rows.length));
        $("#table_perf_sale").text(formatMoney(sale));
        $("#table_perf_collection").text(formatMoney(collection));
        $("#table_perf_due").text(formatMoney(due));
        $("#table_perf_running").text(formatMoney(running));
        $("#table_perf_top").text(tableSummaryLabel(topTable));
        $("#table_perf_covers").text(formatNumber(covers));
        $("#table_perf_avg_cover").text(formatMoney(covers > 0 ? sale / covers : 0));
        $("#table_perf_invoices").text(formatNumber(invoices));
        $("#table_perf_kot").text(formatNumber(kot));
        $("#table_perf_cancel_kot").text(formatNumber(cancelledKot));
        $("#table_perf_low").text(tableSummaryLabel(lowTable));
        updateTableSalesReportTable();
    };

    const updateTableSalesReportTable = () => {
        let table = $("#table_sales_report_table").DataTable();
        table.clear();
        tablePerformanceRows().forEach((row, index) => {
            const invoices = parseInt(row.INVOICE_COUNT || 0);
            const sales = parseFloat(row.SALE_TOTAL || 0);
            const due = parseFloat(row.OUTSTANDING_TOTAL || 0);
            const avgBill = invoices > 0 ? sales / invoices : 0;
            const duePercent = sales > 0 ? (due / sales) * 100 : 0;
            table.row.add([
                index + 1,
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.SECTION || "-"),
                alignEnd(row.KOT_COUNT),
                alignEnd(row.INVOICE_COUNT),
                alignEnd(row.GUEST_COUNT),
                alignEnd(formatMoney(row.AVG_BILL_PER_COVER)),
                alignEnd(formatMoney(avgBill)),
                alignEnd(formatMoney(row.RUNNING_ORDER_TOTAL)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_TOTAL)),
                alignEnd(formatNumber(duePercent) + "%"),
                alignEnd(row.CANCELLED_KOT_COUNT),
                tablePerformanceStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const tablePerformanceRows = () => {
        const search = ($("#table_performance_search").val() || "").toLowerCase().trim();
        const status = ($("#table_performance_status").val() || "ALL").toUpperCase();
        const sort = ($("#table_performance_sort").val() || "SALE_DESC").toUpperCase();
        let rows = [...(restaurantReport.TABLES || [])];

        if (search !== "") {
            rows = rows.filter((row) => {
                return String(row.TABLE_NAME || "").toLowerCase().includes(search) || String(row.SECTION || "").toLowerCase().includes(search);
            });
        }
        if (status === "ACTION") {
            rows = rows.filter(row => parseFloat(row.RUNNING_ORDER_TOTAL || 0) > 0 || parseFloat(row.OUTSTANDING_TOTAL || 0) > 0 || parseInt(row.CANCELLED_KOT_COUNT || 0) > 0);
        } else if (status === "RUNNING") {
            rows = rows.filter(row => parseFloat(row.RUNNING_ORDER_TOTAL || 0) > 0);
        } else if (status === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_TOTAL || 0) > 0);
        } else if (status === "CANCELLED") {
            rows = rows.filter(row => parseInt(row.CANCELLED_KOT_COUNT || 0) > 0);
        }

        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            COVER_DESC: (first, second) => parseInt(second.GUEST_COUNT || 0) - parseInt(first.GUEST_COUNT || 0),
            AVG_COVER_DESC: (first, second) => parseFloat(second.AVG_BILL_PER_COVER || 0) - parseFloat(first.AVG_BILL_PER_COVER || 0),
            RUNNING_DESC: (first, second) => parseFloat(second.RUNNING_ORDER_TOTAL || 0) - parseFloat(first.RUNNING_ORDER_TOTAL || 0),
            DUE_DESC: (first, second) => parseFloat(second.OUTSTANDING_TOTAL || 0) - parseFloat(first.OUTSTANDING_TOTAL || 0),
            CANCEL_DESC: (first, second) => parseInt(second.CANCELLED_KOT_COUNT || 0) - parseInt(first.CANCELLED_KOT_COUNT || 0),
            SALE_ASC: (first, second) => parseFloat(first.SALE_TOTAL || 0) - parseFloat(second.SALE_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const resetTablePerformanceFilters = () => {
        $("#table_performance_search").val("");
        $("#table_performance_sort").val("SALE_DESC");
        $("#table_performance_status").val("ALL");
        updateTableSalesReportTable();
    };

    const tableSummaryLabel = (row) => {
        if (!row) {
            return "-";
        }
        return `${row.TABLE_NAME || "-"} (${formatMoney(row.SALE_TOTAL || 0)})`;
    };

    const tablePerformanceStatusBadge = (row) => {
        let badges = [];
        if (parseFloat(row.RUNNING_ORDER_TOTAL || 0) > 0) {
            badges.push('<span class="badge bg-warning text-dark me-1">Running</span>');
        }
        if (parseFloat(row.OUTSTANDING_TOTAL || 0) > 0) {
            badges.push('<span class="badge bg-danger me-1">Due</span>');
        }
        if (parseInt(row.CANCELLED_KOT_COUNT || 0) > 0) {
            badges.push('<span class="badge bg-secondary me-1">Cancelled</span>');
        }
        if (badges.length === 0) {
            badges.push('<span class="badge bg-success">OK</span>');
        }
        return badges.join("");
    };

    const updateTableTurnoverReport = () => {
        const rows = restaurantReport.TABLES || [];
        let turns = 0;
        let totalMinutes = 0;
        let sale = 0;
        let slowCount = 0;
        let occupiedCount = tableTurnoverOpenRows().length;
        let fastest = null;
        let slowest = null;
        let efficient = null;

        rows.forEach((row) => {
            const rowTurns = parseInt(row.TURNOVER_COUNT || 0);
            const avgMinutes = parseFloat(row.AVG_TURNOVER_MINUTES || 0);
            const rowSale = parseFloat(row.SALE_TOTAL || 0);
            turns += rowTurns;
            totalMinutes += avgMinutes * rowTurns;
            sale += rowSale;
            if (avgMinutes > tableTurnoverSlowMinutes()) {
                slowCount++;
            }
            if (rowTurns > 0 && (!fastest || avgMinutes < parseFloat(fastest.AVG_TURNOVER_MINUTES || 0))) {
                fastest = row;
            }
            if (rowTurns > 0 && (!slowest || avgMinutes > parseFloat(slowest.AVG_TURNOVER_MINUTES || 0))) {
                slowest = row;
            }
            if (rowTurns > 0 && (!efficient || tableSalePerTurn(row) > tableSalePerTurn(efficient))) {
                efficient = row;
            }
        });

        $("#turnover_table_count").text(formatNumber(rows.length));
        $("#turnover_occupied_count").text(formatNumber(occupiedCount));
        $("#turnover_total_turns").text(formatNumber(turns));
        $("#turnover_avg_minutes").text(formatNumber(turns > 0 ? totalMinutes / turns : 0) + " min");
        $("#turnover_sale_per_turn").text(formatMoney(turns > 0 ? sale / turns : 0));
        $("#turnover_slow_count").text(formatNumber(slowCount));
        $("#turnover_fastest_table").text(tableTurnoverLabel(fastest, "TIME"));
        $("#turnover_slowest_table").text(tableTurnoverLabel(slowest, "TIME"));
        $("#turnover_top_efficiency").text(tableTurnoverLabel(efficient, "EFFICIENCY"));
        updateTableTurnoverTable();
        updateTableTurnoverOpenTable();
    };

    const updateTableTurnoverTable = () => {
        let table = $("#table_turnover_report_table").DataTable();
        table.clear();
        tableTurnoverRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.SECTION || "-"),
                alignEnd(formatNumber(row.TURNOVER_COUNT)),
                alignEnd(formatNumber(row.AVG_TURNOVER_MINUTES) + " min"),
                alignEnd(formatNumber(tableCurrentOpenMinutes(row)) + " min"),
                alignEnd(formatNumber(row.GUEST_COUNT)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(tableSalePerTurn(row))),
                alignEnd(formatMoney(row.AVG_BILL_PER_COVER)),
                tableTurnoverStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateTableTurnoverOpenTable = () => {
        const body = $("#table_turnover_open_table tbody");
        const rows = tableTurnoverOpenRows();
        body.empty();
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No open tables now."));
            return;
        }
        rows.forEach(row => {
            body.append(`<tr>
                <td>${escapeHtml(row.TABLE_NAME || "-")}</td>
                <td class="text-end">${formatNumber(row.GUEST_COUNT)}</td>
                <td class="text-end">${formatMoney(row.AMOUNT)}</td>
                <td class="text-end">${formatNumber(row.OPEN_MINUTES)}</td>
            </tr>`);
        });
    };

    const tableTurnoverRows = () => {
        const search = ($("#turnover_search").val() || "").toLowerCase().trim();
        const focus = ($("#turnover_focus").val() || "ALL").toUpperCase();
        const sort = ($("#turnover_sort").val() || "SALE_DESC").toUpperCase();
        let rows = [...(restaurantReport.TABLES || [])];

        if (search !== "") {
            rows = rows.filter(row => [row.TABLE_NAME, row.SECTION, tableTurnoverStatusText(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "OCCUPIED") {
            rows = rows.filter(row => tableIsCurrentlyOccupied(row));
        } else if (focus === "SLOW") {
            rows = rows.filter(row => parseFloat(row.AVG_TURNOVER_MINUTES || 0) > tableTurnoverSlowMinutes());
        } else if (focus === "FAST") {
            rows = rows.filter(row => parseInt(row.TURNOVER_COUNT || 0) > 0 && parseFloat(row.AVG_TURNOVER_MINUTES || 0) <= tableTurnoverSlowMinutes());
        } else if (focus === "LOW_USE") {
            rows = rows.filter(row => parseInt(row.TURNOVER_COUNT || 0) <= 1);
        } else if (focus === "HIGH_VALUE") {
            const avgSalePerTurn = tableAverageSalePerTurn();
            rows = rows.filter(row => tableSalePerTurn(row) > avgSalePerTurn && parseInt(row.TURNOVER_COUNT || 0) > 0);
        }

        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            TURN_DESC: (first, second) => parseInt(second.TURNOVER_COUNT || 0) - parseInt(first.TURNOVER_COUNT || 0),
            SLOW_DESC: (first, second) => parseFloat(second.AVG_TURNOVER_MINUTES || 0) - parseFloat(first.AVG_TURNOVER_MINUTES || 0),
            FAST_ASC: (first, second) => parseFloat(first.AVG_TURNOVER_MINUTES || 999999) - parseFloat(second.AVG_TURNOVER_MINUTES || 999999),
            EFFICIENCY_DESC: (first, second) => tableSalePerTurn(second) - tableSalePerTurn(first),
            OPEN_DESC: (first, second) => tableCurrentOpenMinutes(second) - tableCurrentOpenMinutes(first)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const tableTurnoverOpenRows = () => {
        return [...(dayClosingReport.OPEN_TABLES || [])].map(row => {
            const serviceStart = parseInt(row.SERVICE_START || row.CURRENT_SERVICE_START || 0);
            return {
                TABLE_ID: parseInt(row.TABLE_ID || 0),
                TABLE_NAME: row.TABLE_NAME || "-",
                GUEST_COUNT: parseInt(row.GUEST_COUNT || row.CURRENT_GUEST_COUNT || 0),
                AMOUNT: parseFloat(row.AMOUNT || row.BILLING_AMOUNT || row.CURRENT_BILLING_AMOUNT || 0),
                OPEN_MINUTES: serviceStart > 0 ? Math.max(0, Math.round((Date.now() / 1000 - serviceStart) / 60)) : 0
            };
        });
    };

    const tableIsCurrentlyOccupied = (row) => {
        const tableId = parseInt(row.TABLE_ID || 0);
        return tableTurnoverOpenRows().some(open => parseInt(open.TABLE_ID || 0) === tableId) || parseFloat(row.RUNNING_ORDER_TOTAL || 0) > 0 || parseInt(row.CURRENT_ORDER_ID || 0) > 0;
    };

    const tableCurrentOpenMinutes = (row) => {
        const tableId = parseInt(row.TABLE_ID || 0);
        const open = tableTurnoverOpenRows().find(open => parseInt(open.TABLE_ID || 0) === tableId);
        if (open) {
            return open.OPEN_MINUTES;
        }
        const serviceStart = parseInt(row.CURRENT_SERVICE_START || 0);
        return serviceStart > 0 ? Math.max(0, Math.round((Date.now() / 1000 - serviceStart) / 60)) : 0;
    };

    const tableTurnoverSlowMinutes = () => Math.max(1, Math.min(600, parseInt($("#turnover_slow_minutes").val() || 60)));
    const tableSalePerTurn = (row) => parseInt(row.TURNOVER_COUNT || 0) > 0 ? parseFloat(row.SALE_TOTAL || 0) / parseInt(row.TURNOVER_COUNT || 0) : 0;

    const tableAverageSalePerTurn = () => {
        const rows = restaurantReport.TABLES || [];
        const turns = rows.reduce((total, row) => total + parseInt(row.TURNOVER_COUNT || 0), 0);
        const sale = rows.reduce((total, row) => total + parseFloat(row.SALE_TOTAL || 0), 0);
        return turns > 0 ? sale / turns : 0;
    };

    const tableTurnoverStatusText = (row) => {
        if (tableIsCurrentlyOccupied(row)) {
            return "OCCUPIED";
        }
        if (parseFloat(row.AVG_TURNOVER_MINUTES || 0) > tableTurnoverSlowMinutes()) {
            return "SLOW";
        }
        if (parseInt(row.TURNOVER_COUNT || 0) <= 1) {
            return "LOW_USE";
        }
        if (tableSalePerTurn(row) > tableAverageSalePerTurn() && parseInt(row.TURNOVER_COUNT || 0) > 0) {
            return "HIGH_VALUE";
        }
        return "OK";
    };

    const tableTurnoverStatusBadge = (row) => {
        const status = tableTurnoverStatusText(row);
        if (status === "OCCUPIED") {
            return '<span class="badge bg-warning text-dark">Occupied</span>';
        }
        if (status === "SLOW") {
            return '<span class="badge bg-danger">Slow</span>';
        }
        if (status === "LOW_USE") {
            return '<span class="badge bg-secondary">Low Use</span>';
        }
        if (status === "HIGH_VALUE") {
            return '<span class="badge bg-success">High Value</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const tableTurnoverLabel = (row, type) => {
        if (!row) {
            return "-";
        }
        if (type === "EFFICIENCY") {
            return `${row.TABLE_NAME || "-"} (${formatMoney(tableSalePerTurn(row))})`;
        }
        return `${row.TABLE_NAME || "-"} (${formatNumber(row.AVG_TURNOVER_MINUTES || 0)} min)`;
    };

    const resetTableTurnoverFilters = () => {
        $("#turnover_search").val("");
        $("#turnover_slow_minutes").val(60);
        $("#turnover_focus").val("ALL");
        $("#turnover_sort").val("SALE_DESC");
        updateTableTurnoverReport();
    };

    const updateCancellationReportTable = () => {
        let table = $("#cancellation_report_table").DataTable();
        table.clear();
        (restaurantReport.CANCELLATIONS || []).forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatUnixTime(row.CANCELLED_ON)),
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.ITEM_NAME || "-"),
                alignEnd((parseFloat(row.QNTY_BILLED || 0) || 0) + " " + (row.UNIT || "")),
                escapeHtml(row.CANCEL_REASON || "-"),
                escapeHtml(row.CANCELLED_BY_NAME || "-")
            ]).draw().node();
        });
        table.draw();
    };

    const updateKitchenSpeedReport = () => {
        const kotRows = restaurantReport.KOT_DELAY || [];
        const stationRows = advancedRestaurantReport.STATION_DELAY || [];
        let minutes = 0;
        let items = 0;
        let amount = 0;
        let lateKot = 0;
        let maxDelay = 0;
        let slowestKot = null;
        let stationPrep = 0;
        let readyStationCount = 0;
        let lateItems = 0;
        let slowestStation = null;

        kotRows.forEach((row) => {
            const delay = parseFloat(row.DELAY_MINUTES || 0);
            minutes += delay;
            items += parseFloat(row.ITEM_COUNT || 0);
            amount += parseFloat(row.AMOUNT || 0);
            if (delay > kotLateThreshold()) {
                lateKot++;
            }
            if (delay > maxDelay) {
                maxDelay = delay;
                slowestKot = row;
            }
        });

        stationRows.forEach((row) => {
            if (parseFloat(row.AVG_PREP_MINUTES || 0) > 0) {
                stationPrep += parseFloat(row.AVG_PREP_MINUTES || 0);
                readyStationCount++;
            }
            lateItems += parseInt(row.LATE_ITEM_COUNT || 0);
            if (!slowestStation || parseFloat(row.AVG_PREP_MINUTES || 0) > parseFloat(slowestStation.AVG_PREP_MINUTES || 0)) {
                slowestStation = row;
            }
        });

        $("#kot_speed_count").text(formatNumber(kotRows.length));
        $("#kot_speed_avg").text(formatNumber(kotRows.length > 0 ? minutes / kotRows.length : 0));
        $("#kot_speed_late").text(formatNumber(lateKot));
        $("#kot_speed_max").text(formatNumber(maxDelay));
        $("#kot_speed_items").text(formatNumber(items));
        $("#kot_speed_amount").text(formatMoney(amount));
        $("#kot_speed_station_count").text(formatNumber(stationRows.length));
        $("#kot_speed_avg_prep").text(formatNumber(readyStationCount > 0 ? stationPrep / readyStationCount : 0));
        $("#kot_speed_late_items").text(formatNumber(lateItems));
        $("#kot_speed_slowest_table").text(slowestKot ? `${slowestKot.TABLE_NAME || "-"} (${formatNumber(slowestKot.DELAY_MINUTES)} min)` : "-");
        $("#kot_speed_slowest_station").text(slowestStation ? `${slowestStation.STATION_NAME || slowestStation.STATION_CODE || "-"} (${formatNumber(slowestStation.AVG_PREP_MINUTES)} min)` : "-");
        updateKotDelayReportTable();
        updateKotStationSpeedTable();
    };

    const updateKotDelayReportTable = () => {
        let table = $("#kot_delay_report_table").DataTable();
        table.clear();
        kotDelayRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.KOT_NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(formatUnixTime(row.CREATED_ON)),
                escapeHtml(formatUnixTime(row.BILLED_ON)),
                alignEnd(formatNumber(row.DELAY_MINUTES)),
                alignEnd(row.ITEM_COUNT),
                alignEnd(formatMoney(row.AMOUNT)),
                kotDelayStatusBadge(row.DELAY_MINUTES)
            ]).draw().node();
        });
        table.draw();
    };

    const updateKotStationSpeedTable = () => {
        const body = $("#kot_station_speed_table tbody");
        body.empty();
        const rows = [...(advancedRestaurantReport.STATION_DELAY || [])]
            .sort((first, second) => parseFloat(second.AVG_PREP_MINUTES || 0) - parseFloat(first.AVG_PREP_MINUTES || 0));
        if (rows.length === 0) {
            body.append(emptyPlainRow(5, "No station speed found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr>
                <td>${escapeHtml(row.STATION_NAME || row.STATION_CODE || "-")}</td>
                <td class="text-end">${formatNumber(row.ITEM_COUNT)}</td>
                <td class="text-end">${formatNumber(row.LATE_ITEM_COUNT)}</td>
                <td class="text-end">${formatNumber(row.AVG_PREP_MINUTES)}</td>
                <td>${stationSpeedStatusBadge(row)}</td>
            </tr>`);
        });
    };

    const kotDelayRows = () => {
        const search = ($("#kot_delay_search").val() || "").toLowerCase().trim();
        const status = ($("#kot_delay_status").val() || "ALL").toUpperCase();
        const sort = ($("#kot_delay_sort").val() || "DELAY_DESC").toUpperCase();
        let rows = [...(restaurantReport.KOT_DELAY || [])];

        if (search !== "") {
            rows = rows.filter((row) => {
                return String(row.KOT_NO || "").toLowerCase().includes(search) || String(row.TABLE_NAME || "").toLowerCase().includes(search);
            });
        }
        if (status === "LATE") {
            rows = rows.filter(row => parseFloat(row.DELAY_MINUTES || 0) > kotLateThreshold());
        } else if (status === "FAST") {
            rows = rows.filter(row => parseFloat(row.DELAY_MINUTES || 0) <= kotLateThreshold());
        }

        const sorters = {
            DELAY_DESC: (first, second) => parseFloat(second.DELAY_MINUTES || 0) - parseFloat(first.DELAY_MINUTES || 0),
            AMOUNT_DESC: (first, second) => parseFloat(second.AMOUNT || 0) - parseFloat(first.AMOUNT || 0),
            ITEM_DESC: (first, second) => parseInt(second.ITEM_COUNT || 0) - parseInt(first.ITEM_COUNT || 0),
            TIME_DESC: (first, second) => parseInt(second.BILLED_ON || 0) - parseInt(first.BILLED_ON || 0),
            DELAY_ASC: (first, second) => parseFloat(first.DELAY_MINUTES || 0) - parseFloat(second.DELAY_MINUTES || 0)
        };
        rows.sort(sorters[sort] || sorters.DELAY_DESC);
        return rows;
    };

    const resetKotDelayFilters = () => {
        $("#kot_delay_search").val("");
        $("#kot_delay_sort").val("DELAY_DESC");
        $("#kot_delay_status").val("ALL");
        updateKotDelayReportTable();
    };

    const kotLateThreshold = () => parseInt((advancedRestaurantReport.SUMMARY || {}).KOT_LATE_MINUTES || 20);

    const kotDelayStatusBadge = (minutes) => {
        if (parseFloat(minutes || 0) > kotLateThreshold()) {
            return '<span class="badge bg-danger">Late</span>';
        }
        return '<span class="badge bg-success">Fast</span>';
    };

    const stationSpeedStatusBadge = (row) => {
        if (parseInt(row.LATE_ITEM_COUNT || 0) > 0) {
            return '<span class="badge bg-danger">Late Items</span>';
        }
        if (parseFloat(row.AVG_PREP_MINUTES || 0) > kotLateThreshold()) {
            return '<span class="badge bg-warning text-dark">Slow</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const updateAdvancedRestaurantReport = () => {
        const summary = advancedRestaurantReport.SUMMARY || {};
        $("#adv_avg_bill").text(formatMoney(summary.AVG_BILL || 0));
        $("#adv_peak_hour").text(summary.PEAK_HOUR || "-");
        $("#adv_peak_total").text(formatMoney(summary.PEAK_HOUR_TOTAL || 0));
        $("#adv_profit_total").text(formatMoney(summary.EST_PROFIT_TOTAL || 0));
        $("#adv_avg_prep").text(formatNumber(summary.AVG_STATION_PREP_MINUTES || 0));
        $("#adv_risk_count").text(parseInt(summary.RISK_SIGNAL_COUNT || 0));
        if (parseInt(summary.COST_MISSING_COUNT || 0) > 0) {
            $("#adv_cost_warning").removeClass("d-none").text(summary.COST_MISSING_COUNT + " item rows have zero cost, so profit is an estimate. Add recipe/item cost for accurate profitability.");
        } else {
            $("#adv_cost_warning").addClass("d-none").text("");
        }
        updateAdvancedHourlyTable();
        updateAdvancedStationTable();
        updateAdvancedItemTable();
        updateAdvancedRiskTable();
        updateItemPerformanceReport();
        updateMenuProfitReport();
        updateProfitTrendReport();
        updateCategoryProfitReport();
        updatePeakTimeReport();
        updateKitchenSpeedReport();
        updateAuditControlReport();
    };

    const updateAdvancedHourlyTable = () => {
        let table = $("#advanced_hourly_table").DataTable();
        table.clear();
        (advancedRestaurantReport.HOURLY_SALES || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.HOUR_LABEL || "-"),
                alignEnd(row.INVOICE_COUNT),
                alignEnd(row.ITEM_COUNT),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.AVG_BILL))
            ]).draw().node();
        });
        table.draw();
    };

    const updateAdvancedStationTable = () => {
        let table = $("#advanced_station_table").DataTable();
        table.clear();
        (advancedRestaurantReport.STATION_DELAY || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.STATION_NAME || row.STATION_CODE || "-"),
                alignEnd(row.ITEM_COUNT),
                alignEnd(row.READY_ITEM_COUNT),
                alignEnd(row.LATE_ITEM_COUNT),
                alignEnd(formatNumber(row.AVG_PREP_MINUTES)),
                alignEnd(formatMoney(row.AMOUNT))
            ]).draw().node();
        });
        table.draw();
    };

    const updateAdvancedItemTable = () => {
        let table = $("#advanced_item_table").DataTable();
        table.clear();
        (advancedRestaurantReport.ITEM_PERFORMANCE || []).forEach((row, index) => {
            table.row.add([
                index + 1,
                `${escapeHtml(row.ITEM_NAME || "-")}${parseInt(row.COST_MISSING || 0) > 0 ? ' <span class="badge bg-warning text-dark ms-1">No Cost</span>' : ''}`,
                alignEnd(formatNumber(row.QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(row.BILL_COUNT),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.COST_TOTAL)),
                alignEnd(formatMoney(row.PROFIT_AMOUNT)),
                alignEnd(formatNumber(row.MARGIN_PERCENTAGE) + "%")
            ]).draw().node();
        });
        table.draw();
    };

    const updateItemPerformanceReport = () => {
        const rows = advancedRestaurantReport.ITEM_PERFORMANCE || [];
        let qty = 0;
        let sale = 0;
        let cost = 0;
        let tax = 0;
        let profit = 0;
        let noCost = 0;
        let topItem = null;
        let lowItem = null;

        rows.forEach((row) => {
            qty += parseFloat(row.QNTY || 0);
            sale += parseFloat(row.SALE_TOTAL || 0);
            cost += parseFloat(row.COST_TOTAL || 0);
            tax += parseFloat(row.TAX_TOTAL || 0);
            profit += parseFloat(row.PROFIT_AMOUNT || 0);
            noCost += parseInt(row.COST_MISSING || 0) > 0 ? 1 : 0;
            if (!topItem || parseFloat(row.SALE_TOTAL || 0) > parseFloat(topItem.SALE_TOTAL || 0)) {
                topItem = row;
            }
            if (!lowItem || parseFloat(row.SALE_TOTAL || 0) < parseFloat(lowItem.SALE_TOTAL || 0)) {
                lowItem = row;
            }
        });

        $("#item_perf_count").text(formatNumber(rows.length));
        $("#item_perf_qty").text(formatNumber(qty));
        $("#item_perf_sale").text(formatMoney(sale));
        $("#item_perf_cost").text(formatMoney(cost));
        $("#item_perf_profit").text(formatMoney(profit));
        $("#item_perf_margin").text(sale > 0 ? formatNumber((profit / sale) * 100) + "%" : "0%");
        $("#item_perf_tax").text(formatMoney(tax));
        $("#item_perf_no_cost").text(formatNumber(noCost));
        $("#item_perf_top_item").text(itemSummaryLabel(topItem));
        $("#item_perf_low_item").text(itemSummaryLabel(lowItem));
        updateItemPerformanceReportTable();
    };

    const updateItemPerformanceReportTable = () => {
        let table = $("#item_performance_report_table").DataTable();
        table.clear();
        itemPerformanceRows().forEach((row, index) => {
            const qty = parseFloat(row.QNTY || 0);
            const bills = parseInt(row.BILL_COUNT || 0);
            table.row.add([
                index + 1,
                escapeHtml(row.ITEM_NAME || "-"),
                escapeHtml(row.UNIT || "-"),
                alignEnd(formatNumber(qty)),
                alignEnd(formatNumber(bills)),
                alignEnd(formatNumber(bills > 0 ? qty / bills : 0)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.COST_TOTAL)),
                alignEnd(formatMoney(row.TAX_TOTAL)),
                alignEnd(formatMoney(row.PROFIT_AMOUNT)),
                alignEnd(formatNumber(row.MARGIN_PERCENTAGE) + "%"),
                itemCostStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const itemPerformanceRows = () => {
        const search = ($("#item_performance_search").val() || "").trim().toLowerCase();
        const costFilter = ($("#item_performance_cost_filter").val() || "ALL").toUpperCase();
        const sort = ($("#item_performance_sort").val() || "SALE_DESC").toUpperCase();
        let rows = [...(advancedRestaurantReport.ITEM_PERFORMANCE || [])];

        if (search !== "") {
            rows = rows.filter((row) => {
                return String(row.ITEM_NAME || "").toLowerCase().includes(search) || String(row.UNIT || "").toLowerCase().includes(search);
            });
        }
        if (costFilter === "NO_COST") {
            rows = rows.filter((row) => parseInt(row.COST_MISSING || 0) > 0);
        } else if (costFilter === "HAS_COST") {
            rows = rows.filter((row) => parseInt(row.COST_MISSING || 0) <= 0);
        }

        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            QTY_DESC: (first, second) => parseFloat(second.QNTY || 0) - parseFloat(first.QNTY || 0),
            PROFIT_DESC: (first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0),
            MARGIN_ASC: (first, second) => parseFloat(first.MARGIN_PERCENTAGE || 0) - parseFloat(second.MARGIN_PERCENTAGE || 0),
            SALE_ASC: (first, second) => parseFloat(first.SALE_TOTAL || 0) - parseFloat(second.SALE_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const resetItemPerformanceFilters = () => {
        $("#item_performance_search").val("");
        $("#item_performance_sort").val("SALE_DESC");
        $("#item_performance_cost_filter").val("ALL");
        updateItemPerformanceReportTable();
    };

    const itemSummaryLabel = (row) => {
        if (!row) {
            return "-";
        }
        return `${row.ITEM_NAME || "-"} (${formatMoney(row.SALE_TOTAL || 0)})`;
    };

    const itemCostStatusBadge = (row) => {
        if (parseInt(row.COST_MISSING || 0) > 0) {
            return '<span class="badge bg-warning text-dark">No Cost</span>';
        }
        if (parseFloat(row.MARGIN_PERCENTAGE || 0) < 0) {
            return '<span class="badge bg-danger">Loss</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const updateMenuProfitReport = () => {
        const rows = advancedRestaurantReport.ITEM_PERFORMANCE || [];
        const marginLimit = menuProfitMarginLimit();
        let sale = 0;
        let cost = 0;
        let profit = 0;
        let lowMargin = 0;
        let risk = 0;
        let leak = 0;
        let bestItem = null;
        let lowestItem = null;

        rows.forEach(row => {
            const rowSale = parseFloat(row.SALE_TOTAL || 0);
            const rowCost = parseFloat(row.COST_TOTAL || 0);
            const rowProfit = parseFloat(row.PROFIT_AMOUNT || 0);
            const rowMargin = parseFloat(row.MARGIN_PERCENTAGE || 0);
            sale += rowSale;
            cost += rowCost;
            profit += rowProfit;
            if (rowMargin < marginLimit && rowSale > 0) {
                lowMargin++;
                leak += Math.max(0, ((marginLimit / 100) * rowSale) - rowProfit);
            }
            if (rowProfit < 0 || parseInt(row.COST_MISSING || 0) > 0) {
                risk++;
            }
            if (!bestItem || rowProfit > parseFloat(bestItem.PROFIT_AMOUNT || 0)) {
                bestItem = row;
            }
            if ((!lowestItem || rowMargin < parseFloat(lowestItem.MARGIN_PERCENTAGE || 0)) && rowSale > 0) {
                lowestItem = row;
            }
        });

        $("#profit_sale_total").text(formatMoney(sale));
        $("#profit_cost_total").text(formatMoney(cost));
        $("#profit_gross_total").text(formatMoney(profit));
        $("#profit_margin_total").text(sale > 0 ? formatNumber((profit / sale) * 100) + "%" : "0%");
        $("#profit_low_margin_count").text(formatNumber(lowMargin));
        $("#profit_risk_count").text(formatNumber(risk));
        $("#profit_best_item").text(itemSummaryLabel(bestItem));
        $("#profit_lowest_item").text(profitMarginSummaryLabel(lowestItem));
        $("#profit_leak_value").text(formatMoney(leak));
        updateMenuProfitTable();
        updateMenuProfitMixTable();
    };

    const updateMenuProfitTable = () => {
        let table = $("#menu_profit_report_table").DataTable();
        table.clear();
        menuProfitRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                `${escapeHtml(row.ITEM_NAME || "-")}${parseInt(row.COST_MISSING || 0) > 0 ? ' <span class="badge bg-warning text-dark ms-1">No Cost</span>' : ''}`,
                alignEnd(formatNumber(row.QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.COST_TOTAL)),
                alignEnd(formatMoney(row.PROFIT_AMOUNT)),
                alignEnd(formatNumber(row.MARGIN_PERCENTAGE) + "%"),
                alignEnd(formatMoney(menuProfitLeak(row))),
                menuProfitCategoryBadge(row),
                escapeHtml(menuProfitAction(row))
            ]).draw().node();
        });
        table.draw();
    };

    const updateMenuProfitMixTable = () => {
        const body = $("#menu_profit_mix_table tbody");
        const buckets = {};
        body.empty();
        (advancedRestaurantReport.ITEM_PERFORMANCE || []).forEach(row => {
            const bucket = menuProfitCategory(row);
            if (!buckets[bucket]) {
                buckets[bucket] = {COUNT: 0, SALE_TOTAL: 0, PROFIT_AMOUNT: 0};
            }
            buckets[bucket].COUNT++;
            buckets[bucket].SALE_TOTAL += parseFloat(row.SALE_TOTAL || 0);
            buckets[bucket].PROFIT_AMOUNT += parseFloat(row.PROFIT_AMOUNT || 0);
        });
        const order = ["STAR", "WORKHORSE", "PUZZLE", "LOW_PRIORITY", "LOSS", "NO_COST"];
        if (Object.keys(buckets).length === 0) {
            body.append(emptyPlainRow(4, "No profit mix found."));
            return;
        }
        order.filter(bucket => buckets[bucket]).forEach(bucket => {
            const row = buckets[bucket];
            body.append(`<tr>
                <td>${menuProfitCategoryBadge({PROFIT_BUCKET: bucket})}</td>
                <td class="text-end">${formatNumber(row.COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.PROFIT_AMOUNT)}</td>
            </tr>`);
        });
    };

    const menuProfitRows = () => {
        const search = ($("#menu_profit_search").val() || "").trim().toLowerCase();
        const focus = ($("#menu_profit_focus").val() || "ALL").toUpperCase();
        const sort = ($("#menu_profit_sort").val() || "PROFIT_DESC").toUpperCase();
        let rows = [...(advancedRestaurantReport.ITEM_PERFORMANCE || [])];

        if (search !== "") {
            rows = rows.filter(row => [row.ITEM_NAME, row.UNIT, menuProfitCategory(row), menuProfitAction(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "LOW_MARGIN") {
            rows = rows.filter(row => parseFloat(row.MARGIN_PERCENTAGE || 0) < menuProfitMarginLimit() && parseFloat(row.SALE_TOTAL || 0) > 0);
        } else if (focus === "LOSS") {
            rows = rows.filter(row => parseFloat(row.PROFIT_AMOUNT || 0) < 0);
        } else if (focus === "NO_COST") {
            rows = rows.filter(row => parseInt(row.COST_MISSING || 0) > 0);
        } else if (focus === "BEST") {
            rows = rows.filter(row => menuProfitCategory(row) === "STAR");
        } else if (focus === "HIGH_SALE_LOW_MARGIN") {
            rows = rows.filter(row => menuProfitCategory(row) === "WORKHORSE");
        }

        const sorters = {
            PROFIT_DESC: (first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0),
            MARGIN_ASC: (first, second) => parseFloat(first.MARGIN_PERCENTAGE || 0) - parseFloat(second.MARGIN_PERCENTAGE || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            LEAK_DESC: (first, second) => menuProfitLeak(second) - menuProfitLeak(first),
            COST_DESC: (first, second) => parseFloat(second.COST_TOTAL || 0) - parseFloat(first.COST_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.PROFIT_DESC);
        return rows;
    };

    const menuProfitMarginLimit = () => Math.max(-100, Math.min(100, parseFloat($("#menu_profit_margin_limit").val() || 25)));

    const menuProfitSaleMedian = () => {
        const values = (advancedRestaurantReport.ITEM_PERFORMANCE || [])
            .map(row => parseFloat(row.SALE_TOTAL || 0))
            .filter(value => value > 0)
            .sort((first, second) => first - second);
        if (values.length === 0) {
            return 0;
        }
        const middle = Math.floor(values.length / 2);
        return values.length % 2 ? values[middle] : (values[middle - 1] + values[middle]) / 2;
    };

    const menuProfitCategory = (row) => {
        if (row.PROFIT_BUCKET) {
            return row.PROFIT_BUCKET;
        }
        if (parseInt(row.COST_MISSING || 0) > 0) {
            return "NO_COST";
        }
        if (parseFloat(row.PROFIT_AMOUNT || 0) < 0) {
            return "LOSS";
        }
        const highSale = parseFloat(row.SALE_TOTAL || 0) >= menuProfitSaleMedian();
        const highMargin = parseFloat(row.MARGIN_PERCENTAGE || 0) >= menuProfitMarginLimit();
        if (highSale && highMargin) {
            return "STAR";
        }
        if (highSale && !highMargin) {
            return "WORKHORSE";
        }
        if (!highSale && highMargin) {
            return "PUZZLE";
        }
        return "LOW_PRIORITY";
    };

    const menuProfitCategoryBadge = (row) => {
        const category = menuProfitCategory(row);
        const badges = {
            STAR: '<span class="badge bg-success">Star</span>',
            WORKHORSE: '<span class="badge bg-warning text-dark">High Sale Low Margin</span>',
            PUZZLE: '<span class="badge bg-info">High Margin Low Sale</span>',
            LOW_PRIORITY: '<span class="badge bg-secondary">Low Priority</span>',
            LOSS: '<span class="badge bg-danger">Loss</span>',
            NO_COST: '<span class="badge bg-danger">No Cost</span>'
        };
        return badges[category] || '<span class="badge bg-secondary">Review</span>';
    };

    const menuProfitAction = (row) => {
        const category = menuProfitCategory(row);
        if (category === "NO_COST") {
            return "Add recipe/cost";
        }
        if (category === "LOSS") {
            return "Fix price or cost";
        }
        if (category === "WORKHORSE") {
            return "Raise price or reduce portion cost";
        }
        if (category === "PUZZLE") {
            return "Promote or bundle";
        }
        if (category === "STAR") {
            return "Keep visible";
        }
        return "Review demand";
    };

    const menuProfitLeak = (row) => {
        const sale = parseFloat(row.SALE_TOTAL || 0);
        const profit = parseFloat(row.PROFIT_AMOUNT || 0);
        return Math.max(0, ((menuProfitMarginLimit() / 100) * sale) - profit);
    };

    const profitMarginSummaryLabel = (row) => {
        if (!row) {
            return "-";
        }
        return `${row.ITEM_NAME || "-"} (${formatNumber(row.MARGIN_PERCENTAGE || 0)}%)`;
    };

    const resetMenuProfitFilters = () => {
        $("#menu_profit_search").val("");
        $("#menu_profit_margin_limit").val(25);
        $("#menu_profit_focus").val("ALL");
        $("#menu_profit_sort").val("PROFIT_DESC");
        updateMenuProfitReport();
    };

    const updateProfitTrendReport = () => {
        const rows = advancedRestaurantReport.DAILY_PROFIT || [];
        const marginLimit = profitTrendMarginLimit();
        let sale = 0;
        let cost = 0;
        let profit = 0;
        let noCost = 0;
        let lowDays = 0;
        let bestDay = null;
        let weakDay = null;

        rows.forEach(row => {
            const rowSale = parseFloat(row.SALE_TOTAL || 0);
            const rowCost = parseFloat(row.COST_TOTAL || 0);
            const rowProfit = parseFloat(row.PROFIT_AMOUNT || 0);
            const rowMargin = parseFloat(row.MARGIN_PERCENTAGE || 0);
            sale += rowSale;
            cost += rowCost;
            profit += rowProfit;
            noCost += parseInt(row.NO_COST_ROWS || 0);
            if (rowSale > 0 && rowMargin < marginLimit) {
                lowDays++;
            }
            if (!bestDay || rowProfit > parseFloat(bestDay.PROFIT_AMOUNT || 0)) {
                bestDay = row;
            }
            if ((!weakDay || rowMargin < parseFloat(weakDay.MARGIN_PERCENTAGE || 0)) && rowSale > 0) {
                weakDay = row;
            }
        });

        $("#profit_trend_days").text(formatNumber(rows.length));
        $("#profit_trend_sale").text(formatMoney(sale));
        $("#profit_trend_cost").text(formatMoney(cost));
        $("#profit_trend_profit").text(formatMoney(profit));
        $("#profit_trend_margin").text(sale > 0 ? formatNumber((profit / sale) * 100) + "%" : "0%");
        $("#profit_trend_low_days").text(formatNumber(lowDays));
        $("#profit_trend_best_day").text(profitTrendDayLabel(bestDay, "PROFIT"));
        $("#profit_trend_weak_day").text(profitTrendDayLabel(weakDay, "MARGIN"));
        $("#profit_trend_no_cost").text(formatNumber(noCost));
        updateProfitTrendTable();
        updateProfitTrendSummaryTable();
    };

    const updateProfitTrendTable = () => {
        let table = $("#profit_trend_report_table").DataTable();
        table.clear();
        profitTrendRows().forEach(row => {
            table.row.add([
                escapeHtml(formatDateOnly(row.SALE_DATE)),
                alignEnd(formatNumber(row.BILL_COUNT)),
                alignEnd(formatNumber(row.QNTY)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.COST_TOTAL)),
                alignEnd(formatMoney(row.TAX_TOTAL)),
                alignEnd(formatMoney(row.PROFIT_AMOUNT)),
                alignEnd(formatNumber(row.MARGIN_PERCENTAGE) + "%"),
                alignEnd(formatMoney(row.AVG_BILL)),
                profitTrendStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateProfitTrendSummaryTable = () => {
        const body = $("#profit_trend_summary_table tbody");
        const rows = advancedRestaurantReport.DAILY_PROFIT || [];
        const sortedByProfit = [...rows].sort((first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0));
        const sortedBySale = [...rows].sort((first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0));
        const sortedByMargin = [...rows].filter(row => parseFloat(row.SALE_TOTAL || 0) > 0).sort((first, second) => parseFloat(first.MARGIN_PERCENTAGE || 0) - parseFloat(second.MARGIN_PERCENTAGE || 0));
        const lossDays = rows.filter(row => parseFloat(row.PROFIT_AMOUNT || 0) < 0).length;
        const noCostDays = rows.filter(row => parseInt(row.NO_COST_ROWS || 0) > 0).length;
        const lines = [
            ["Highest sales day", profitTrendDayLabel(sortedBySale[0], "SALE")],
            ["Highest profit day", profitTrendDayLabel(sortedByProfit[0], "PROFIT")],
            ["Lowest margin day", profitTrendDayLabel(sortedByMargin[0], "MARGIN")],
            ["Loss days", formatNumber(lossDays)],
            ["Days with missing cost", formatNumber(noCostDays)]
        ];
        body.empty();
        if (rows.length === 0) {
            body.append(emptyPlainRow(2, "No daily profit trend found."));
            return;
        }
        lines.forEach(line => {
            body.append(`<tr><td>${escapeHtml(line[0])}</td><td class="text-end">${escapeHtml(line[1])}</td></tr>`);
        });
    };

    const profitTrendRows = () => {
        const search = ($("#profit_trend_search").val() || "").trim().toLowerCase();
        const focus = ($("#profit_trend_focus").val() || "ALL").toUpperCase();
        const sort = ($("#profit_trend_sort").val() || "DATE_ASC").toUpperCase();
        let rows = [...(advancedRestaurantReport.DAILY_PROFIT || [])];

        if (search !== "") {
            rows = rows.filter(row => [row.SALE_DATE, profitTrendStatusText(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "LOW_MARGIN") {
            rows = rows.filter(row => parseFloat(row.SALE_TOTAL || 0) > 0 && parseFloat(row.MARGIN_PERCENTAGE || 0) < profitTrendMarginLimit());
        } else if (focus === "LOSS") {
            rows = rows.filter(row => parseFloat(row.PROFIT_AMOUNT || 0) < 0);
        } else if (focus === "NO_COST") {
            rows = rows.filter(row => parseInt(row.NO_COST_ROWS || 0) > 0);
        } else if (focus === "BEST") {
            rows = rows.filter(row => profitTrendStatusText(row) === "BEST");
        }

        const sorters = {
            DATE_ASC: (first, second) => String(first.SALE_DATE || "").localeCompare(String(second.SALE_DATE || "")),
            PROFIT_DESC: (first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0),
            MARGIN_ASC: (first, second) => parseFloat(first.MARGIN_PERCENTAGE || 0) - parseFloat(second.MARGIN_PERCENTAGE || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            COST_DESC: (first, second) => parseFloat(second.COST_TOTAL || 0) - parseFloat(first.COST_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.DATE_ASC);
        return rows;
    };

    const profitTrendMarginLimit = () => Math.max(-100, Math.min(100, parseFloat($("#profit_trend_margin_limit").val() || 25)));

    const profitTrendStatusText = (row) => {
        if (parseInt(row.NO_COST_ROWS || 0) > 0) {
            return "NO_COST";
        }
        if (parseFloat(row.PROFIT_AMOUNT || 0) < 0) {
            return "LOSS";
        }
        if (parseFloat(row.SALE_TOTAL || 0) > 0 && parseFloat(row.MARGIN_PERCENTAGE || 0) < profitTrendMarginLimit()) {
            return "LOW_MARGIN";
        }
        const maxProfit = Math.max(...(advancedRestaurantReport.DAILY_PROFIT || []).map(day => parseFloat(day.PROFIT_AMOUNT || 0)), 0);
        if (maxProfit > 0 && parseFloat(row.PROFIT_AMOUNT || 0) === maxProfit) {
            return "BEST";
        }
        return "OK";
    };

    const profitTrendStatusBadge = (row) => {
        const status = profitTrendStatusText(row);
        if (status === "NO_COST") {
            return '<span class="badge bg-danger">No Cost</span>';
        }
        if (status === "LOSS") {
            return '<span class="badge bg-danger">Loss</span>';
        }
        if (status === "LOW_MARGIN") {
            return '<span class="badge bg-warning text-dark">Low Margin</span>';
        }
        if (status === "BEST") {
            return '<span class="badge bg-success">Best</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const profitTrendDayLabel = (row, type) => {
        if (!row) {
            return "-";
        }
        if (type === "SALE") {
            return `${formatDateOnly(row.SALE_DATE)} (${formatMoney(row.SALE_TOTAL)})`;
        }
        if (type === "MARGIN") {
            return `${formatDateOnly(row.SALE_DATE)} (${formatNumber(row.MARGIN_PERCENTAGE)}%)`;
        }
        return `${formatDateOnly(row.SALE_DATE)} (${formatMoney(row.PROFIT_AMOUNT)})`;
    };

    const resetProfitTrendFilters = () => {
        $("#profit_trend_search").val("");
        $("#profit_trend_margin_limit").val(25);
        $("#profit_trend_focus").val("ALL");
        $("#profit_trend_sort").val("DATE_ASC");
        updateProfitTrendReport();
    };

    const updateCategoryProfitReport = () => {
        const rows = advancedRestaurantReport.CATEGORY_PERFORMANCE || [];
        const marginLimit = categoryProfitMarginLimit();
        let sale = 0;
        let cost = 0;
        let profit = 0;
        let itemCount = 0;
        let lowMargin = 0;
        let review = 0;
        let topSale = null;
        let topProfit = null;

        rows.forEach(row => {
            const rowSale = parseFloat(row.SALE_TOTAL || 0);
            const rowCost = parseFloat(row.COST_TOTAL || 0);
            const rowProfit = parseFloat(row.PROFIT_AMOUNT || 0);
            const rowMargin = parseFloat(row.MARGIN_PERCENTAGE || 0);
            sale += rowSale;
            cost += rowCost;
            profit += rowProfit;
            itemCount += parseInt(row.ITEM_COUNT || 0);
            if (rowSale > 0 && rowMargin < marginLimit) {
                lowMargin++;
            }
            if (rowProfit < 0 || parseInt(row.NO_COST_ROWS || 0) > 0 || (rowSale > 0 && rowMargin < marginLimit)) {
                review++;
            }
            if (!topSale || rowSale > parseFloat(topSale.SALE_TOTAL || 0)) {
                topSale = row;
            }
            if (!topProfit || rowProfit > parseFloat(topProfit.PROFIT_AMOUNT || 0)) {
                topProfit = row;
            }
        });

        $("#category_profit_count").text(formatNumber(rows.length));
        $("#category_profit_items").text(formatNumber(itemCount));
        $("#category_profit_sale").text(formatMoney(sale));
        $("#category_profit_total").text(formatMoney(profit));
        $("#category_profit_margin").text(sale > 0 ? formatNumber((profit / sale) * 100) + "%" : "0%");
        $("#category_profit_low_count").text(formatNumber(lowMargin));
        $("#category_profit_top_sale").text(categoryProfitLabel(topSale, "SALE"));
        $("#category_profit_top_profit").text(categoryProfitLabel(topProfit, "PROFIT"));
        $("#category_profit_review").text(formatNumber(review));
        updateCategoryProfitTable();
        updateCategoryProfitMixTable();
    };

    const updateCategoryProfitTable = () => {
        let table = $("#category_profit_report_table").DataTable();
        table.clear();
        categoryProfitRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.CATEGORY_NAME || "Uncategorised"),
                alignEnd(formatNumber(row.ITEM_COUNT)),
                alignEnd(formatNumber(row.BILL_COUNT)),
                alignEnd(formatNumber(row.QNTY)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.COST_TOTAL)),
                alignEnd(formatMoney(row.PROFIT_AMOUNT)),
                alignEnd(formatNumber(row.MARGIN_PERCENTAGE) + "%"),
                alignEnd(formatNumber(row.SALE_SHARE_PERCENTAGE) + "%"),
                categoryProfitStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateCategoryProfitMixTable = () => {
        const body = $("#category_profit_mix_table tbody");
        const buckets = {};
        body.empty();
        (advancedRestaurantReport.CATEGORY_PERFORMANCE || []).forEach(row => {
            const bucket = categoryProfitStatusText(row);
            if (!buckets[bucket]) {
                buckets[bucket] = {COUNT: 0, SALE_TOTAL: 0, PROFIT_AMOUNT: 0};
            }
            buckets[bucket].COUNT++;
            buckets[bucket].SALE_TOTAL += parseFloat(row.SALE_TOTAL || 0);
            buckets[bucket].PROFIT_AMOUNT += parseFloat(row.PROFIT_AMOUNT || 0);
        });
        const order = ["TOP_PROFIT", "LOW_MARGIN", "LOSS", "NO_COST", "OK"];
        if (Object.keys(buckets).length === 0) {
            body.append(emptyPlainRow(4, "No category mix found."));
            return;
        }
        order.filter(bucket => buckets[bucket]).forEach(bucket => {
            const row = buckets[bucket];
            body.append(`<tr>
                <td>${categoryProfitStatusBadge({STATUS_BUCKET: bucket})}</td>
                <td class="text-end">${formatNumber(row.COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.PROFIT_AMOUNT)}</td>
            </tr>`);
        });
    };

    const categoryProfitRows = () => {
        const search = ($("#category_profit_search").val() || "").trim().toLowerCase();
        const focus = ($("#category_profit_focus").val() || "ALL").toUpperCase();
        const sort = ($("#category_profit_sort").val() || "SALE_DESC").toUpperCase();
        let rows = [...(advancedRestaurantReport.CATEGORY_PERFORMANCE || [])];

        if (search !== "") {
            rows = rows.filter(row => [row.CATEGORY_NAME, categoryProfitStatusText(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "LOW_MARGIN") {
            rows = rows.filter(row => parseFloat(row.SALE_TOTAL || 0) > 0 && parseFloat(row.MARGIN_PERCENTAGE || 0) < categoryProfitMarginLimit());
        } else if (focus === "LOSS") {
            rows = rows.filter(row => parseFloat(row.PROFIT_AMOUNT || 0) < 0);
        } else if (focus === "NO_COST") {
            rows = rows.filter(row => parseInt(row.NO_COST_ROWS || 0) > 0);
        } else if (focus === "TOP_SALE") {
            rows = rows.filter(row => categoryProfitLabel(row, "SALE") === categoryProfitLabel(categoryTopRow("SALE"), "SALE"));
        } else if (focus === "TOP_PROFIT") {
            rows = rows.filter(row => categoryProfitStatusText(row) === "TOP_PROFIT");
        }

        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            PROFIT_DESC: (first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0),
            MARGIN_ASC: (first, second) => parseFloat(first.MARGIN_PERCENTAGE || 0) - parseFloat(second.MARGIN_PERCENTAGE || 0),
            SHARE_DESC: (first, second) => parseFloat(second.SALE_SHARE_PERCENTAGE || 0) - parseFloat(first.SALE_SHARE_PERCENTAGE || 0),
            ITEM_DESC: (first, second) => parseInt(second.ITEM_COUNT || 0) - parseInt(first.ITEM_COUNT || 0)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const categoryProfitMarginLimit = () => Math.max(-100, Math.min(100, parseFloat($("#category_profit_margin_limit").val() || 25)));

    const categoryTopRow = (type) => {
        const rows = advancedRestaurantReport.CATEGORY_PERFORMANCE || [];
        if (rows.length === 0) {
            return null;
        }
        const key = type === "PROFIT" ? "PROFIT_AMOUNT" : "SALE_TOTAL";
        return [...rows].sort((first, second) => parseFloat(second[key] || 0) - parseFloat(first[key] || 0))[0];
    };

    const categoryProfitStatusText = (row) => {
        if (row.STATUS_BUCKET) {
            return row.STATUS_BUCKET;
        }
        if (parseInt(row.NO_COST_ROWS || 0) > 0) {
            return "NO_COST";
        }
        if (parseFloat(row.PROFIT_AMOUNT || 0) < 0) {
            return "LOSS";
        }
        if (parseFloat(row.SALE_TOTAL || 0) > 0 && parseFloat(row.MARGIN_PERCENTAGE || 0) < categoryProfitMarginLimit()) {
            return "LOW_MARGIN";
        }
        const topProfit = categoryTopRow("PROFIT");
        if (topProfit && String(topProfit.CATEGORY_NAME || "") === String(row.CATEGORY_NAME || "")) {
            return "TOP_PROFIT";
        }
        return "OK";
    };

    const categoryProfitStatusBadge = (row) => {
        const status = categoryProfitStatusText(row);
        if (status === "NO_COST") {
            return '<span class="badge bg-danger">No Cost</span>';
        }
        if (status === "LOSS") {
            return '<span class="badge bg-danger">Loss</span>';
        }
        if (status === "LOW_MARGIN") {
            return '<span class="badge bg-warning text-dark">Low Margin</span>';
        }
        if (status === "TOP_PROFIT") {
            return '<span class="badge bg-success">Top Profit</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const categoryProfitLabel = (row, type) => {
        if (!row) {
            return "-";
        }
        if (type === "PROFIT") {
            return `${row.CATEGORY_NAME || "Uncategorised"} (${formatMoney(row.PROFIT_AMOUNT)})`;
        }
        return `${row.CATEGORY_NAME || "Uncategorised"} (${formatMoney(row.SALE_TOTAL)})`;
    };

    const resetCategoryProfitFilters = () => {
        $("#category_profit_search").val("");
        $("#category_profit_margin_limit").val(25);
        $("#category_profit_focus").val("ALL");
        $("#category_profit_sort").val("SALE_DESC");
        updateCategoryProfitReport();
    };

    const updatePeakTimeReport = () => {
        const rows = advancedRestaurantReport.HOURLY_SALES || [];
        const categoryRows = advancedRestaurantReport.HOURLY_CATEGORY || [];
        const peakRow = [...rows].sort((first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0))[0] || null;
        const quietRow = [...rows].filter(row => parseFloat(row.SALE_TOTAL || 0) > 0).sort((first, second) => parseFloat(first.SALE_TOTAL || 0) - parseFloat(second.SALE_TOTAL || 0))[0] || null;
        const profitRow = [...categoryRows].sort((first, second) => parseFloat(second.PROFIT_AMOUNT || 0) - parseFloat(first.PROFIT_AMOUNT || 0))[0] || null;
        const saleTotal = rows.reduce((total, row) => total + parseFloat(row.SALE_TOTAL || 0), 0);
        const billTotal = rows.reduce((total, row) => total + parseInt(row.INVOICE_COUNT || 0), 0);
        const maxSale = peakRow ? parseFloat(peakRow.SALE_TOTAL || 0) : 0;
        const rushCount = rows.filter(row => peakTimeIsRush(row, maxSale)).length;

        $("#peak_time_hours").text(formatNumber(rows.length));
        $("#peak_time_hour").text(peakRow ? (peakRow.HOUR_LABEL || "-") : "-");
        $("#peak_time_sale").text(formatMoney(peakRow ? peakRow.SALE_TOTAL : 0));
        $("#peak_time_bills").text(formatNumber(peakRow ? peakRow.INVOICE_COUNT : 0));
        $("#peak_time_quiet").text(quietRow ? (quietRow.HOUR_LABEL || "-") : "-");
        $("#peak_time_avg_bill").text(formatMoney(billTotal > 0 ? saleTotal / billTotal : 0));
        $("#peak_time_top_category").text(peakRow ? peakTimeCategoryLabel(peakTimeTopCategory(peakRow.SALE_HOUR)) : "-");
        $("#peak_time_profit_hour").text(profitRow ? `${profitRow.HOUR_LABEL || "-"} (${formatMoney(profitRow.PROFIT_AMOUNT)})` : "-");
        $("#peak_time_rush_count").text(formatNumber(rushCount));
        updatePeakTimeTable();
        updatePeakTimeCategoryTable();
    };

    const updatePeakTimeTable = () => {
        let table = $("#peak_time_report_table").DataTable();
        table.clear();
        const totalSale = (advancedRestaurantReport.HOURLY_SALES || []).reduce((total, row) => total + parseFloat(row.SALE_TOTAL || 0), 0);
        peakTimeRows().forEach(row => {
            table.row.add([
                escapeHtml(row.HOUR_LABEL || "-"),
                alignEnd(formatNumber(row.INVOICE_COUNT)),
                alignEnd(formatNumber(row.ITEM_COUNT)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_TOTAL)),
                alignEnd(formatMoney(row.AVG_BILL)),
                alignEnd(totalSale > 0 ? formatNumber((parseFloat(row.SALE_TOTAL || 0) / totalSale) * 100) + "%" : "0%"),
                escapeHtml(peakTimeCategoryLabel(peakTimeTopCategory(row.SALE_HOUR))),
                peakTimeStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updatePeakTimeCategoryTable = () => {
        const body = $("#peak_time_category_table tbody");
        const leaders = [];
        body.empty();
        (advancedRestaurantReport.HOURLY_SALES || []).forEach(row => {
            const top = peakTimeTopCategory(row.SALE_HOUR);
            if (top) {
                leaders.push(top);
            }
        });
        if (leaders.length === 0) {
            body.append(emptyPlainRow(4, "No hourly category leaders found."));
            return;
        }
        leaders.forEach(row => {
            body.append(`<tr>
                <td>${escapeHtml(row.HOUR_LABEL || "-")}</td>
                <td>${escapeHtml(row.CATEGORY_NAME || "Uncategorised")}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.PROFIT_AMOUNT)}</td>
            </tr>`);
        });
    };

    const peakTimeRows = () => {
        const search = ($("#peak_time_search").val() || "").trim().toLowerCase();
        const focus = ($("#peak_time_focus").val() || "ALL").toUpperCase();
        const sort = ($("#peak_time_sort").val() || "HOUR_ASC").toUpperCase();
        let rows = [...(advancedRestaurantReport.HOURLY_SALES || [])];
        const maxSale = rows.reduce((max, row) => Math.max(max, parseFloat(row.SALE_TOTAL || 0)), 0);
        const avgBill = peakTimeAverageBill();

        if (search !== "") {
            rows = rows.filter(row => [row.HOUR_LABEL, peakTimeCategoryLabel(peakTimeTopCategory(row.SALE_HOUR)), peakTimeStatusText(row)].join(" ").toLowerCase().includes(search));
        }
        if (focus === "RUSH") {
            rows = rows.filter(row => peakTimeIsRush(row, maxSale));
        } else if (focus === "QUIET") {
            rows = rows.filter(row => peakTimeIsQuiet(row, maxSale));
        } else if (focus === "HIGH_AVG") {
            rows = rows.filter(row => parseFloat(row.AVG_BILL || 0) > avgBill);
        } else if (focus === "LOW_COLLECTION") {
            rows = rows.filter(row => peakTimeCollectionRatio(row) < 80 && parseFloat(row.SALE_TOTAL || 0) > 0);
        }

        const hourProfit = hour => (advancedRestaurantReport.HOURLY_CATEGORY || [])
            .filter(row => parseInt(row.SALE_HOUR || 0) === parseInt(hour || 0))
            .reduce((total, row) => total + parseFloat(row.PROFIT_AMOUNT || 0), 0);
        const sorters = {
            HOUR_ASC: (first, second) => parseInt(first.SALE_HOUR || 0) - parseInt(second.SALE_HOUR || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            BILL_DESC: (first, second) => parseInt(second.INVOICE_COUNT || 0) - parseInt(first.INVOICE_COUNT || 0),
            AVG_DESC: (first, second) => parseFloat(second.AVG_BILL || 0) - parseFloat(first.AVG_BILL || 0),
            PROFIT_DESC: (first, second) => hourProfit(second.SALE_HOUR) - hourProfit(first.SALE_HOUR)
        };
        rows.sort(sorters[sort] || sorters.HOUR_ASC);
        return rows;
    };

    const peakTimeTopCategory = (hour) => {
        const rows = (advancedRestaurantReport.HOURLY_CATEGORY || []).filter(row => parseInt(row.SALE_HOUR || 0) === parseInt(hour || 0));
        if (rows.length === 0) {
            return null;
        }
        return [...rows].sort((first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0))[0];
    };

    const peakTimeCategoryLabel = (row) => {
        if (!row) {
            return "-";
        }
        return `${row.CATEGORY_NAME || "Uncategorised"} (${formatMoney(row.SALE_TOTAL)})`;
    };

    const peakTimeRushPercent = () => Math.max(1, Math.min(100, parseFloat($("#peak_time_rush_percent").val() || 70)));
    const peakTimeIsRush = (row, maxSale) => maxSale > 0 && parseFloat(row.SALE_TOTAL || 0) >= ((peakTimeRushPercent() / 100) * maxSale);
    const peakTimeIsQuiet = (row, maxSale) => maxSale > 0 && parseFloat(row.SALE_TOTAL || 0) > 0 && parseFloat(row.SALE_TOTAL || 0) <= (0.25 * maxSale);
    const peakTimeCollectionRatio = (row) => {
        const sale = parseFloat(row.SALE_TOTAL || 0);
        return sale > 0 ? (parseFloat(row.RECEIPT_TOTAL || 0) / sale) * 100 : 100;
    };

    const peakTimeAverageBill = () => {
        const rows = advancedRestaurantReport.HOURLY_SALES || [];
        const sale = rows.reduce((total, row) => total + parseFloat(row.SALE_TOTAL || 0), 0);
        const bills = rows.reduce((total, row) => total + parseInt(row.INVOICE_COUNT || 0), 0);
        return bills > 0 ? sale / bills : 0;
    };

    const peakTimeStatusText = (row) => {
        const maxSale = (advancedRestaurantReport.HOURLY_SALES || []).reduce((max, item) => Math.max(max, parseFloat(item.SALE_TOTAL || 0)), 0);
        if (peakTimeCollectionRatio(row) < 80 && parseFloat(row.SALE_TOTAL || 0) > 0) {
            return "LOW_COLLECTION";
        }
        if (peakTimeIsRush(row, maxSale)) {
            return "RUSH";
        }
        if (peakTimeIsQuiet(row, maxSale)) {
            return "QUIET";
        }
        if (parseFloat(row.AVG_BILL || 0) > peakTimeAverageBill()) {
            return "HIGH_AVG";
        }
        return "NORMAL";
    };

    const peakTimeStatusBadge = (row) => {
        const status = peakTimeStatusText(row);
        if (status === "LOW_COLLECTION") {
            return '<span class="badge bg-danger">Low Collection</span>';
        }
        if (status === "RUSH") {
            return '<span class="badge bg-success">Rush</span>';
        }
        if (status === "QUIET") {
            return '<span class="badge bg-secondary">Quiet</span>';
        }
        if (status === "HIGH_AVG") {
            return '<span class="badge bg-info">High Avg</span>';
        }
        return '<span class="badge bg-light text-dark">Normal</span>';
    };

    const resetPeakTimeFilters = () => {
        $("#peak_time_search").val("");
        $("#peak_time_rush_percent").val(70);
        $("#peak_time_focus").val("ALL");
        $("#peak_time_sort").val("HOUR_ASC");
        updatePeakTimeReport();
    };

    const updateAdvancedRiskTable = () => {
        let table = $("#advanced_risk_table").DataTable();
        table.clear();
        (advancedRestaurantReport.RISK_SIGNALS || []).forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.LABEL || row.TYPE || "-"),
                escapeHtml(row.USER_NAME || "-"),
                alignEnd(row.COUNT),
                alignEnd(row.TYPE === "REPRINT" ? formatNumber(row.AMOUNT) : formatMoney(row.AMOUNT)),
                riskBadge(row.RISK_LEVEL)
            ]).draw().node();
        });
        table.draw();
    };

    const updateAuditControlReport = () => {
        const rows = auditControlRawRows();
        let cancelCount = 0;
        let cancelAmount = 0;
        let voidCount = 0;
        let voidAmount = 0;
        let reprintCount = 0;
        let printCount = 0;
        let highRisk = 0;
        let users = {};
        let reasons = {};

        rows.forEach((row) => {
            if (row.TYPE === "CANCEL") {
                cancelCount++;
                cancelAmount += parseFloat(row.AMOUNT || 0);
            } else if (row.TYPE === "VOID") {
                voidCount++;
                voidAmount += parseFloat(row.AMOUNT || 0);
            } else if (row.TYPE === "REPRINT") {
                reprintCount++;
                printCount += parseInt(row.COUNT || 0);
            }
            if (row.RISK === "HIGH") {
                highRisk++;
            }
            const user = row.USER || "-";
            users[user] = (users[user] || 0) + 1;
            const reason = row.REASON || "-";
            if (reason !== "-") {
                reasons[reason] = (reasons[reason] || 0) + 1;
            }
        });

        $("#audit_event_count").text(formatNumber(rows.length));
        $("#audit_cancel_count").text(formatNumber(cancelCount));
        $("#audit_cancel_amount").text(formatMoney(cancelAmount));
        $("#audit_void_count").text(formatNumber(voidCount));
        $("#audit_void_amount").text(formatMoney(voidAmount));
        $("#audit_reprint_count").text(formatNumber(reprintCount));
        $("#audit_print_count").text(formatNumber(printCount));
        $("#audit_high_risk").text(formatNumber(highRisk));
        $("#audit_top_user").text(topAuditLabel(users));
        $("#audit_top_reason").text(topAuditLabel(reasons));
        updateAuditControlTable();
    };

    const updateAuditControlTable = () => {
        let table = $("#audit_control_table").DataTable();
        table.clear();
        auditControlRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatUnixTime(row.TIME)),
                auditTypeBadge(row.TYPE),
                escapeHtml(row.NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.ITEM || "-"),
                escapeHtml(row.USER || "-"),
                escapeHtml(row.REASON || "-"),
                alignEnd(row.COUNT_LABEL || formatNumber(row.COUNT)),
                alignEnd(row.TYPE === "REPRINT" ? "-" : formatMoney(row.AMOUNT)),
                riskBadge(row.RISK)
            ]).draw().node();
        });
        table.draw();
    };

    const auditControlRows = () => {
        const search = ($("#audit_control_search").val() || "").toLowerCase().trim();
        const type = ($("#audit_control_type").val() || "ALL").toUpperCase();
        const risk = ($("#audit_control_risk").val() || "ALL").toUpperCase();
        let rows = auditControlRawRows();
        if (type !== "ALL") {
            rows = rows.filter(row => row.TYPE === type);
        }
        if (risk !== "ALL") {
            rows = rows.filter(row => row.RISK === risk);
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.NO, row.TABLE_NAME, row.ITEM, row.USER, row.REASON, row.TYPE_LABEL].join(" ").toLowerCase().includes(search);
            });
        }
        rows.sort((first, second) => parseInt(second.TIME || 0) - parseInt(first.TIME || 0));
        return rows;
    };

    const auditControlRawRows = () => {
        let rows = [];
        (restaurantReport.CANCELLATIONS || []).forEach((row) => {
            const amount = parseFloat(row.TOTAL_AMOUNT || 0);
            const reason = trimAuditText(row.CANCEL_REASON);
            rows.push({
                TYPE: "CANCEL",
                TYPE_LABEL: "Cancelled Item",
                TIME: parseInt(row.CANCELLED_ON || 0),
                NO: row.VCH_NO || "-",
                TABLE_NAME: row.TABLE_NAME || "-",
                ITEM: row.ITEM_NAME || "-",
                USER: row.CANCELLED_BY_NAME || "-",
                REASON: reason,
                COUNT: parseFloat(row.QNTY_BILLED || 0),
                COUNT_LABEL: `${formatNumber(row.QNTY_BILLED)} ${row.UNIT || ""}`,
                AMOUNT: amount,
                RISK: reason === "-" || amount >= 1000 ? "HIGH" : "WATCH"
            });
        });
        (dayClosingReport.VOIDED_BILLS || []).forEach((row) => {
            rows.push({
                TYPE: "VOID",
                TYPE_LABEL: "Voided Bill",
                TIME: parseInt(row.CANCELLED_ON || 0),
                NO: row.VCH_NO || "-",
                TABLE_NAME: row.TABLE_NAME || "-",
                ITEM: "Sale bill",
                USER: row.VOID_APPROVED_NAME || "-",
                REASON: trimAuditText(row.CANCEL_REASON),
                COUNT: 1,
                COUNT_LABEL: "1",
                AMOUNT: parseFloat(row.GRAND_TOTAL || 0),
                RISK: "HIGH"
            });
        });
        printAuditRows.filter(row => String(row.PRINT_ACTION || "").toUpperCase() === "REPRINT").forEach((row) => {
            const reason = trimAuditText(row.PRINT_REASON);
            const printCount = parseInt(row.PRINT_COUNT || 0);
            rows.push({
                TYPE: "REPRINT",
                TYPE_LABEL: "Reprint",
                TIME: parseInt(row.PRINTED_ON || 0),
                NO: row.VCH_NO || "-",
                TABLE_NAME: parseInt(row.TABLE_ID || 0) > 0 ? "Table #" + row.TABLE_ID : "-",
                ITEM: row.DOC_TYPE || "Document",
                USER: row.PRINTED_BY_NAME || "-",
                REASON: reason,
                COUNT: printCount,
                COUNT_LABEL: formatNumber(printCount),
                AMOUNT: 0,
                RISK: reason === "-" || printCount > 1 ? "HIGH" : "WATCH"
            });
        });
        return rows;
    };

    const resetAuditControlFilters = () => {
        $("#audit_control_search").val("");
        $("#audit_control_type").val("ALL");
        $("#audit_control_risk").val("ALL");
        updateAuditControlTable();
    };

    const auditTypeBadge = (type) => {
        if (type === "VOID") {
            return '<span class="badge bg-danger">Void</span>';
        }
        if (type === "REPRINT") {
            return '<span class="badge bg-warning text-dark">Reprint</span>';
        }
        return '<span class="badge bg-secondary">Cancel</span>';
    };

    const trimAuditText = (value) => {
        const text = String(value || "").trim();
        return text !== "" ? text : "-";
    };

    const topAuditLabel = (map) => {
        let label = "-";
        let count = 0;
        Object.keys(map).forEach((key) => {
            if (map[key] > count) {
                label = key;
                count = map[key];
            }
        });
        return count > 0 ? `${label} (${formatNumber(count)})` : "-";
    };

    const updatePaymentCollectionReport = () => {
        const summary = dayClosingReport.SUMMARY || {};
        $("#payment_bill_count").text(formatNumber(summary.INVOICE_COUNT || 0));
        $("#payment_sale_total").text(formatMoney(summary.SALE_TOTAL || 0));
        $("#payment_receipt_total").text(formatMoney(summary.RECEIPT_TOTAL || 0));
        $("#payment_cash_total").text(formatMoney(summary.CASH_TOTAL || 0));
        $("#payment_bank_total").text(formatMoney(summary.BANK_TOTAL || 0));
        $("#payment_wallet_total").text(formatMoney(summary.GIFT_CARD_TOTAL || 0));
        $("#payment_due_total").text(formatMoney(summary.OUTSTANDING_TOTAL || 0));
        $("#payment_paid_count").text(formatNumber(summary.PAID_INVOICE_COUNT || 0));
        $("#payment_partial_count").text(formatNumber(summary.PARTIAL_INVOICE_COUNT || 0));
        $("#payment_unpaid_count").text(formatNumber(summary.UNPAID_INVOICE_COUNT || 0));
        $("#payment_tip_total").text(formatMoney(summary.TIP_TOTAL || 0));
        $("#payment_service_total").text(formatMoney(summary.SERVICE_CHARGE_TOTAL || 0));
        updatePaymentCollectionTable();
    };

    const updatePaymentCollectionTable = () => {
        let table = $("#payment_collection_table").DataTable();
        table.clear();
        paymentCollectionRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.DELIVERY_MODE || "-"),
                escapeHtml(paymentCustomerName(row)),
                badgeForPayment(row.PAYMENT_STATUS),
                alignEnd(formatMoney(row.GRAND_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TO_CASH)),
                alignEnd(formatMoney(row.RECEIPT_TO_BANK)),
                alignEnd(formatMoney(row.RECEIPT_TO_GIFT_CARD)),
                alignEnd(formatMoney(row.TIP_AMOUNT)),
                alignEnd(formatMoney(row.SERVICE_CHARGE_AMOUNT)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE))
            ]).draw().node();
        });
        table.draw();
    };

    const paymentCollectionRows = () => {
        const search = ($("#payment_collection_search").val() || "").toLowerCase().trim();
        const status = ($("#payment_collection_status").val() || "ALL").toUpperCase();
        const mode = ($("#payment_collection_mode").val() || "ALL").toUpperCase();
        let rows = [...(dayClosingReport.INVOICES || [])];
        if (status !== "ALL") {
            rows = rows.filter(row => String(row.PAYMENT_STATUS || "").toUpperCase() === status);
        }
        if (mode === "CASH") {
            rows = rows.filter(row => parseFloat(row.RECEIPT_TO_CASH || 0) > 0);
        } else if (mode === "BANK") {
            rows = rows.filter(row => parseFloat(row.RECEIPT_TO_BANK || 0) > 0);
        } else if (mode === "WALLET") {
            rows = rows.filter(row => parseFloat(row.RECEIPT_TO_GIFT_CARD || 0) > 0);
        } else if (mode === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_BALANCE || 0) > 0);
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.VCH_NO, row.TABLE_NAME, row.DELIVERY_MODE, paymentCustomerName(row), row.PAYMENT_STATUS].join(" ").toLowerCase().includes(search);
            });
        }
        rows.sort((first, second) => parseInt(second.LONGDATE || 0) - parseInt(first.LONGDATE || 0));
        return rows;
    };

    const resetPaymentCollectionFilters = () => {
        $("#payment_collection_search").val("");
        $("#payment_collection_status").val("ALL");
        $("#payment_collection_mode").val("ALL");
        updatePaymentCollectionTable();
    };

    const paymentCustomerName = (row) => {
        const customer = String(row.CUSTOMER || "").trim();
        const phone = String(row.PHONE || "").trim();
        if (customer !== "" && phone !== "") {
            return `${customer} / ${phone}`;
        }
        return customer || phone || "-";
    };

    const updateDueOutstandingReport = () => {
        const rows = dueOutstandingRawRows();
        let dueTotal = 0;
        let partialCount = 0;
        let unpaidCount = 0;
        let highestDue = 0;
        let oldest = null;
        let customers = {};

        rows.forEach((row) => {
            const due = parseFloat(row.OUTSTANDING_BALANCE || 0);
            dueTotal += due;
            highestDue = Math.max(highestDue, due);
            if (String(row.PAYMENT_STATUS || "").toUpperCase() === "PARTIAL") {
                partialCount++;
            } else {
                unpaidCount++;
            }
            if (!oldest || parseInt(row.LONGDATE || 0) < parseInt(oldest.LONGDATE || 0)) {
                oldest = row;
            }
            const customer = paymentCustomerName(row);
            customers[customer] = (customers[customer] || 0) + due;
        });

        $("#due_bill_count").text(formatNumber(rows.length));
        $("#due_amount_total").text(formatMoney(dueTotal));
        $("#due_partial_count").text(formatNumber(partialCount));
        $("#due_unpaid_count").text(formatNumber(unpaidCount));
        $("#due_avg_amount").text(formatMoney(rows.length > 0 ? dueTotal / rows.length : 0));
        $("#due_highest_amount").text(formatMoney(highestDue));
        $("#due_oldest_bill").text(oldest ? `${oldest.VCH_NO || "-"} (${formatMoney(oldest.OUTSTANDING_BALANCE || 0)})` : "-");
        $("#due_top_customer").text(topDueCustomerLabel(customers));
        $("#due_oldest_age").text(oldest ? dueAgeLabel(oldest) : "-");
        updateDueOutstandingTable();
    };

    const updateDueOutstandingTable = () => {
        let table = $("#due_outstanding_table").DataTable();
        table.clear();
        dueOutstandingRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(dueAgeLabel(row)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.DELIVERY_MODE || "-"),
                escapeHtml(paymentCustomerName(row)),
                badgeForPayment(row.PAYMENT_STATUS),
                alignEnd(formatMoney(row.GRAND_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE)),
                dueFollowUpBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const dueOutstandingRows = () => {
        const search = ($("#due_outstanding_search").val() || "").toLowerCase().trim();
        const status = ($("#due_outstanding_status").val() || "ALL").toUpperCase();
        const age = ($("#due_outstanding_age").val() || "ALL").toUpperCase();
        let rows = dueOutstandingRawRows();
        if (status !== "ALL") {
            rows = rows.filter(row => String(row.PAYMENT_STATUS || "").toUpperCase() === status);
        }
        if (age !== "ALL") {
            rows = rows.filter(row => dueAgeMatches(row, age));
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.VCH_NO, row.TABLE_NAME, row.DELIVERY_MODE, paymentCustomerName(row), row.PAYMENT_STATUS].join(" ").toLowerCase().includes(search);
            });
        }
        rows.sort((first, second) => parseFloat(second.OUTSTANDING_BALANCE || 0) - parseFloat(first.OUTSTANDING_BALANCE || 0));
        return rows;
    };

    const dueOutstandingRawRows = () => {
        return [...(dayClosingReport.INVOICES || [])].filter(row => parseFloat(row.OUTSTANDING_BALANCE || 0) > 0);
    };

    const resetDueOutstandingFilters = () => {
        $("#due_outstanding_search").val("");
        $("#due_outstanding_status").val("ALL");
        $("#due_outstanding_age").val("ALL");
        updateDueOutstandingTable();
    };

    const dueAgeDays = (row) => {
        const billTime = parseInt(row.LONGDATE || 0);
        if (billTime <= 0) {
            return 0;
        }
        return Math.max(0, Math.floor((Date.now() / 1000 - billTime) / 86400));
    };

    const dueAgeLabel = (row) => {
        const days = dueAgeDays(row);
        if (days <= 0) {
            return "Today";
        }
        return days + (days === 1 ? " day" : " days");
    };

    const dueAgeMatches = (row, age) => {
        const days = dueAgeDays(row);
        if (age === "TODAY") {
            return days <= 0;
        }
        if (age === "OVER_1") {
            return days > 1;
        }
        if (age === "OVER_7") {
            return days > 7;
        }
        if (age === "OVER_30") {
            return days > 30;
        }
        return true;
    };

    const dueFollowUpBadge = (row) => {
        const days = dueAgeDays(row);
        if (days > 7) {
            return '<span class="badge bg-danger">Call Now</span>';
        }
        if (days > 1) {
            return '<span class="badge bg-warning text-dark">Follow Up</span>';
        }
        return '<span class="badge bg-info">Fresh Due</span>';
    };

    const topDueCustomerLabel = (customers) => {
        let label = "-";
        let amount = 0;
        Object.keys(customers).forEach((key) => {
            if (customers[key] > amount) {
                label = key;
                amount = customers[key];
            }
        });
        return amount > 0 ? `${label} (${formatMoney(amount)})` : "-";
    };

    const updateDeliveryModeReport = () => {
        const rows = deliveryModeSummaryRows();
        const invoices = dayClosingReport.INVOICES || [];
        let sale = 0;
        let receipt = 0;
        let due = 0;
        let topMode = null;
        let dueMode = null;

        rows.forEach((row) => {
            sale += parseFloat(row.SALE_TOTAL || 0);
            receipt += parseFloat(row.RECEIPT_TOTAL || 0);
            due += parseFloat(row.OUTSTANDING_TOTAL || 0);
            if (!topMode || parseFloat(row.SALE_TOTAL || 0) > parseFloat(topMode.SALE_TOTAL || 0)) {
                topMode = row;
            }
            if (!dueMode || parseFloat(row.OUTSTANDING_TOTAL || 0) > parseFloat(dueMode.OUTSTANDING_TOTAL || 0)) {
                dueMode = row;
            }
        });

        $("#mode_count").text(formatNumber(rows.length));
        $("#mode_bill_count").text(formatNumber(invoices.length));
        $("#mode_sale_total").text(formatMoney(sale));
        $("#mode_receipt_total").text(formatMoney(receipt));
        $("#mode_due_total").text(formatMoney(due));
        $("#mode_avg_bill").text(formatMoney(invoices.length > 0 ? sale / invoices.length : 0));
        $("#mode_top_name").text(topMode ? `${topMode.MODE || "-"} (${formatMoney(topMode.SALE_TOTAL || 0)})` : "-");
        $("#mode_due_name").text(dueMode ? `${dueMode.MODE || "-"} (${formatMoney(dueMode.OUTSTANDING_TOTAL || 0)})` : "-");
        $("#mode_collection_rate").text(sale > 0 ? formatNumber((receipt / sale) * 100) + "%" : "0%");
        updateDeliveryModeFilter(rows);
        updateDeliveryModeSummaryTable(rows, sale);
        updateDeliveryModeBillTable();
    };

    const deliveryModeSummaryRows = () => {
        const map = {};
        (dayClosingReport.INVOICES || []).forEach((row) => {
            const mode = row.DELIVERY_MODE || "No Mode";
            if (!map[mode]) {
                map[mode] = {MODE: mode, INVOICE_COUNT: 0, SALE_TOTAL: 0, RECEIPT_TOTAL: 0, OUTSTANDING_TOTAL: 0};
            }
            map[mode].INVOICE_COUNT++;
            map[mode].SALE_TOTAL += parseFloat(row.GRAND_TOTAL || 0);
            map[mode].RECEIPT_TOTAL += parseFloat(row.RECEIPT_TOTAL || 0);
            map[mode].OUTSTANDING_TOTAL += parseFloat(row.OUTSTANDING_BALANCE || 0);
        });
        return Object.values(map).sort((first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0));
    };

    const updateDeliveryModeFilter = (rows) => {
        const selected = $("#delivery_mode_filter").val() || "ALL";
        const select = $("#delivery_mode_filter");
        select.empty().append('<option value="ALL">All Modes</option>');
        rows.forEach((row) => select.append(`<option value="${escapeHtml(row.MODE)}">${escapeHtml(row.MODE)}</option>`));
        select.val(rows.some(row => row.MODE === selected) ? selected : "ALL");
    };

    const updateDeliveryModeSummaryTable = (rows, totalSale) => {
        const body = $("#delivery_mode_summary_table tbody");
        body.empty();
        if (rows.length === 0) {
            body.append(emptyPlainRow(6, "No delivery mode summary found."));
            return;
        }
        rows.forEach((row) => {
            const share = totalSale > 0 ? (parseFloat(row.SALE_TOTAL || 0) / totalSale) * 100 : 0;
            body.append(`<tr>
                <td>${escapeHtml(row.MODE || "-")}</td>
                <td class="text-end">${formatNumber(row.INVOICE_COUNT)}</td>
                <td class="text-end">${formatMoney(row.SALE_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.RECEIPT_TOTAL)}</td>
                <td class="text-end">${formatMoney(row.OUTSTANDING_TOTAL)}</td>
                <td class="text-end">${formatNumber(share)}%</td>
            </tr>`);
        });
    };

    const updateDeliveryModeBillTable = () => {
        let table = $("#delivery_mode_bill_table").DataTable();
        table.clear();
        deliveryModeBillRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.DELIVERY_MODE || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(paymentCustomerName(row)),
                badgeForPayment(row.PAYMENT_STATUS),
                alignEnd(formatMoney(row.GRAND_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE))
            ]).draw().node();
        });
        table.draw();
    };

    const deliveryModeBillRows = () => {
        const search = ($("#delivery_mode_search").val() || "").toLowerCase().trim();
        const mode = $("#delivery_mode_filter").val() || "ALL";
        const status = ($("#delivery_mode_status").val() || "ALL").toUpperCase();
        let rows = [...(dayClosingReport.INVOICES || [])];
        if (mode !== "ALL") {
            rows = rows.filter(row => String(row.DELIVERY_MODE || "") === mode);
        }
        if (status === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_BALANCE || 0) > 0);
        } else if (status !== "ALL") {
            rows = rows.filter(row => String(row.PAYMENT_STATUS || "").toUpperCase() === status);
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.VCH_NO, row.TABLE_NAME, row.DELIVERY_MODE, paymentCustomerName(row), row.PAYMENT_STATUS].join(" ").toLowerCase().includes(search);
            });
        }
        rows.sort((first, second) => parseFloat(second.GRAND_TOTAL || 0) - parseFloat(first.GRAND_TOTAL || 0));
        return rows;
    };

    const resetDeliveryModeFilters = () => {
        $("#delivery_mode_search").val("");
        $("#delivery_mode_filter").val("ALL");
        $("#delivery_mode_status").val("ALL");
        updateDeliveryModeBillTable();
    };

    const updateChargeTaxReport = () => {
        const rows = dayClosingReport.INVOICES || [];
        let sale = 0;
        let discount = 0;
        let tax = 0;
        let tip = 0;
        let service = 0;
        let discountCount = 0;
        let noTaxCount = 0;
        let noServiceCount = 0;
        let leakageCount = 0;
        let topDiscount = null;

        rows.forEach((row) => {
            const bill = parseFloat(row.GRAND_TOTAL || 0);
            const rowDiscount = parseFloat(row.DISCOUNT_AMOUNT || 0);
            const rowTax = parseFloat(row.TAX_AMOUNT || 0);
            const rowService = parseFloat(row.SERVICE_CHARGE_AMOUNT || 0);
            sale += bill;
            discount += rowDiscount;
            tax += rowTax;
            tip += parseFloat(row.TIP_AMOUNT || 0);
            service += rowService;
            if (rowDiscount > 0) {
                discountCount++;
            }
            if (bill > 0 && rowTax <= 0) {
                noTaxCount++;
            }
            if (bill > 0 && rowService <= 0) {
                noServiceCount++;
            }
            if (chargeTaxWatchLevel(row) !== "OK") {
                leakageCount++;
            }
            if (!topDiscount || rowDiscount > parseFloat(topDiscount.DISCOUNT_AMOUNT || 0)) {
                topDiscount = row;
            }
        });

        $("#charge_bill_count").text(formatNumber(rows.length));
        $("#charge_sale_total").text(formatMoney(sale));
        $("#charge_discount_total").text(formatMoney(discount));
        $("#charge_tax_total").text(formatMoney(tax));
        $("#charge_tip_total").text(formatMoney(tip));
        $("#charge_service_total").text(formatMoney(service));
        $("#charge_discount_count").text(formatNumber(discountCount));
        $("#charge_no_tax_count").text(formatNumber(noTaxCount));
        $("#charge_no_service_count").text(formatNumber(noServiceCount));
        $("#charge_top_discount").text(topDiscount && parseFloat(topDiscount.DISCOUNT_AMOUNT || 0) > 0 ? `${topDiscount.VCH_NO || "-"} (${formatMoney(topDiscount.DISCOUNT_AMOUNT || 0)})` : "-");
        $("#charge_leakage_watch").text(formatNumber(leakageCount));
        updateChargeTaxTable();
    };

    const updateChargeTaxTable = () => {
        let table = $("#charge_tax_table").DataTable();
        table.clear();
        chargeTaxRows().forEach((row, index) => {
            const bill = parseFloat(row.GRAND_TOTAL || 0);
            const discount = parseFloat(row.DISCOUNT_AMOUNT || 0);
            const tax = parseFloat(row.TAX_AMOUNT || 0);
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.DELIVERY_MODE || "-"),
                escapeHtml(paymentCustomerName(row)),
                alignEnd(formatMoney(bill)),
                alignEnd(formatMoney(discount)),
                alignEnd(formatNumber(bill > 0 ? (discount / bill) * 100 : 0) + "%"),
                alignEnd(formatMoney(tax)),
                alignEnd(formatNumber(bill > 0 ? (tax / bill) * 100 : 0) + "%"),
                alignEnd(formatMoney(row.TIP_AMOUNT)),
                alignEnd(formatMoney(row.SERVICE_CHARGE_AMOUNT)),
                chargeTaxWatchBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const chargeTaxRows = () => {
        const search = ($("#charge_tax_search").val() || "").toLowerCase().trim();
        const filter = ($("#charge_tax_filter").val() || "ALL").toUpperCase();
        const sort = ($("#charge_tax_sort").val() || "DISCOUNT_DESC").toUpperCase();
        let rows = [...(dayClosingReport.INVOICES || [])];
        if (filter === "DISCOUNT") {
            rows = rows.filter(row => parseFloat(row.DISCOUNT_AMOUNT || 0) > 0);
        } else if (filter === "NO_TAX") {
            rows = rows.filter(row => parseFloat(row.GRAND_TOTAL || 0) > 0 && parseFloat(row.TAX_AMOUNT || 0) <= 0);
        } else if (filter === "TIP") {
            rows = rows.filter(row => parseFloat(row.TIP_AMOUNT || 0) > 0);
        } else if (filter === "SERVICE") {
            rows = rows.filter(row => parseFloat(row.SERVICE_CHARGE_AMOUNT || 0) > 0);
        } else if (filter === "LEAKAGE") {
            rows = rows.filter(row => chargeTaxWatchLevel(row) !== "OK");
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.VCH_NO, row.TABLE_NAME, row.DELIVERY_MODE, paymentCustomerName(row)].join(" ").toLowerCase().includes(search);
            });
        }
        const sorters = {
            DISCOUNT_DESC: (first, second) => parseFloat(second.DISCOUNT_AMOUNT || 0) - parseFloat(first.DISCOUNT_AMOUNT || 0),
            TAX_DESC: (first, second) => parseFloat(second.TAX_AMOUNT || 0) - parseFloat(first.TAX_AMOUNT || 0),
            SERVICE_DESC: (first, second) => parseFloat(second.SERVICE_CHARGE_AMOUNT || 0) - parseFloat(first.SERVICE_CHARGE_AMOUNT || 0),
            TIP_DESC: (first, second) => parseFloat(second.TIP_AMOUNT || 0) - parseFloat(first.TIP_AMOUNT || 0),
            SALE_DESC: (first, second) => parseFloat(second.GRAND_TOTAL || 0) - parseFloat(first.GRAND_TOTAL || 0)
        };
        rows.sort(sorters[sort] || sorters.DISCOUNT_DESC);
        return rows;
    };

    const resetChargeTaxFilters = () => {
        $("#charge_tax_search").val("");
        $("#charge_tax_filter").val("ALL");
        $("#charge_tax_sort").val("DISCOUNT_DESC");
        updateChargeTaxTable();
    };

    const chargeTaxWatchLevel = (row) => {
        const bill = parseFloat(row.GRAND_TOTAL || 0);
        const discount = parseFloat(row.DISCOUNT_AMOUNT || 0);
        const tax = parseFloat(row.TAX_AMOUNT || 0);
        if (bill > 0 && discount / bill >= 0.2) {
            return "HIGH_DISCOUNT";
        }
        if (bill > 0 && tax <= 0) {
            return "NO_TAX";
        }
        return "OK";
    };

    const chargeTaxWatchBadge = (row) => {
        const level = chargeTaxWatchLevel(row);
        if (level === "HIGH_DISCOUNT") {
            return '<span class="badge bg-danger">High Discount</span>';
        }
        if (level === "NO_TAX") {
            return '<span class="badge bg-warning text-dark">No Tax</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const updateDiscountAuditReport = () => {
        const rows = discountAuditRawRows();
        const saleTotal = (dayClosingReport.INVOICES || []).reduce((total, row) => total + parseFloat(row.GRAND_TOTAL || 0), 0);
        let billTotal = 0;
        let discountTotal = 0;
        let highCount = 0;
        let approvalCount = 0;
        let topBill = null;
        const userRows = Object.values(discountAuditUserMap(rows));
        rows.forEach((row) => {
            const bill = parseFloat(row.GRAND_TOTAL || 0);
            const discount = parseFloat(row.DISCOUNT_AMOUNT || 0);
            billTotal += bill;
            discountTotal += discount;
            if (discountAuditRiskLevel(row) === "HIGH") {
                highCount++;
            }
            if (discountAuditNeedsApproval(row)) {
                approvalCount++;
            }
            if (!topBill || discount > parseFloat(topBill.DISCOUNT_AMOUNT || 0)) {
                topBill = row;
            }
        });
        const topUser = userRows.sort((first, second) => second.DISCOUNT_TOTAL - first.DISCOUNT_TOTAL)[0] || null;
        $("#discount_audit_bill_count").text(formatNumber(rows.length));
        $("#discount_audit_total").text(formatMoney(discountTotal));
        $("#discount_audit_avg_percent").text(billTotal > 0 ? formatNumber((discountTotal / billTotal) * 100) + "%" : "0%");
        $("#discount_audit_high_count").text(formatNumber(highCount));
        $("#discount_audit_sale_share").text(saleTotal > 0 ? formatNumber((discountTotal / saleTotal) * 100) + "%" : "0%");
        $("#discount_audit_repeat_users").text(formatNumber(userRows.filter(row => row.COUNT > 1).length));
        $("#discount_audit_top_bill").text(topBill ? `${topBill.VCH_NO || "-"} (${formatMoney(topBill.DISCOUNT_AMOUNT || 0)})` : "-");
        $("#discount_audit_top_user").text(topUser ? `${topUser.USER} (${formatMoney(topUser.DISCOUNT_TOTAL)})` : "-");
        $("#discount_audit_approval_watch").text(formatNumber(approvalCount));
        updateDiscountAuditTable();
        updateDiscountUserSummaryTable();
    };

    const updateDiscountAuditTable = () => {
        let table = $("#discount_audit_table").DataTable();
        table.clear();
        discountAuditRows().forEach((row, index) => {
            const bill = parseFloat(row.GRAND_TOTAL || 0);
            const discount = parseFloat(row.DISCOUNT_AMOUNT || 0);
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(paymentCustomerName(row)),
                escapeHtml(discountAuditUserName(row)),
                alignEnd(formatMoney(bill)),
                alignEnd(formatMoney(discount)),
                alignEnd(formatNumber(bill > 0 ? (discount / bill) * 100 : 0) + "%"),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE)),
                discountAuditRiskBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateDiscountUserSummaryTable = () => {
        const body = $("#discount_user_summary_table tbody");
        body.empty();
        const rows = Object.values(discountAuditUserMap()).sort((first, second) => second.DISCOUNT_TOTAL - first.DISCOUNT_TOTAL);
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No discount user summary found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr>
                <td>${escapeHtml(row.USER)}</td>
                <td class="text-end">${formatNumber(row.COUNT)}</td>
                <td class="text-end">${formatMoney(row.DISCOUNT_TOTAL)}</td>
                <td class="text-end">${formatNumber(row.HIGH_COUNT)}</td>
            </tr>`);
        });
    };

    const discountAuditRawRows = () => {
        return [...(dayClosingReport.INVOICES || [])].filter(row => parseFloat(row.DISCOUNT_AMOUNT || 0) > 0);
    };

    const discountAuditRows = () => {
        const search = ($("#discount_audit_search").val() || "").toLowerCase().trim();
        const focus = ($("#discount_audit_focus").val() || "ALL").toUpperCase();
        const sort = ($("#discount_audit_sort").val() || "DISCOUNT_DESC").toUpperCase();
        const userMap = discountAuditUserMap();
        let rows = discountAuditRawRows();
        if (focus === "HIGH") {
            rows = rows.filter(row => discountAuditRiskLevel(row) === "HIGH");
        } else if (focus === "REPEAT_USER") {
            rows = rows.filter(row => {
                const user = discountAuditUserName(row);
                return userMap[user] && userMap[user].COUNT > 1;
            });
        } else if (focus === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_BALANCE || 0) > 0);
        } else if (focus === "LOW_COLLECTION") {
            rows = rows.filter(row => discountAuditCollectionPercent(row) < 80);
        } else if (focus === "APPROVAL") {
            rows = rows.filter(row => discountAuditNeedsApproval(row));
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [
                    row.VCH_NO,
                    row.TABLE_NAME,
                    row.DELIVERY_MODE,
                    paymentCustomerName(row),
                    row.PHONE,
                    discountAuditUserName(row)
                ].join(" ").toLowerCase().includes(search);
            });
        }
        const sorters = {
            DISCOUNT_DESC: (first, second) => parseFloat(second.DISCOUNT_AMOUNT || 0) - parseFloat(first.DISCOUNT_AMOUNT || 0),
            PERCENT_DESC: (first, second) => discountAuditPercent(second) - discountAuditPercent(first),
            SALE_DESC: (first, second) => parseFloat(second.GRAND_TOTAL || 0) - parseFloat(first.GRAND_TOTAL || 0),
            DUE_DESC: (first, second) => parseFloat(second.OUTSTANDING_BALANCE || 0) - parseFloat(first.OUTSTANDING_BALANCE || 0),
            TIME_DESC: (first, second) => parseInt(second.LONGDATE || 0) - parseInt(first.LONGDATE || 0)
        };
        rows.sort(sorters[sort] || sorters.DISCOUNT_DESC);
        return rows;
    };

    const resetDiscountAuditFilters = () => {
        $("#discount_audit_search").val("");
        $("#discount_audit_high_percent").val("20");
        $("#discount_audit_focus").val("ALL");
        $("#discount_audit_sort").val("DISCOUNT_DESC");
        updateDiscountAuditReport();
    };

    const discountAuditUserMap = (rows = discountAuditRawRows()) => {
        const users = {};
        rows.forEach((row) => {
            const user = discountAuditUserName(row);
            if (!users[user]) {
                users[user] = {USER: user, COUNT: 0, DISCOUNT_TOTAL: 0, SALE_TOTAL: 0, HIGH_COUNT: 0};
            }
            users[user].COUNT++;
            users[user].DISCOUNT_TOTAL += parseFloat(row.DISCOUNT_AMOUNT || 0);
            users[user].SALE_TOTAL += parseFloat(row.GRAND_TOTAL || 0);
            if (discountAuditRiskLevel(row) === "HIGH") {
                users[user].HIGH_COUNT++;
            }
        });
        return users;
    };

    const discountAuditUserName = (row) => {
        const updateName = (row.UPDATE_BY_NAME || "").trim();
        const createName = (row.CREATE_BY_NAME || "").trim();
        if (updateName !== "" && updateName !== "-") {
            return updateName;
        }
        if (createName !== "" && createName !== "-") {
            return createName;
        }
        return "Unknown";
    };

    const discountAuditPercent = (row) => {
        const bill = parseFloat(row.GRAND_TOTAL || 0);
        const discount = parseFloat(row.DISCOUNT_AMOUNT || 0);
        return bill > 0 ? (discount / bill) * 100 : 0;
    };

    const discountAuditCollectionPercent = (row) => {
        const bill = parseFloat(row.GRAND_TOTAL || 0);
        const receipt = parseFloat(row.RECEIPT_TOTAL || 0);
        return bill > 0 ? (receipt / bill) * 100 : 100;
    };

    const discountAuditThreshold = () => {
        const value = parseFloat($("#discount_audit_high_percent").val() || 20);
        return isNaN(value) || value <= 0 ? 20 : value;
    };

    const discountAuditNeedsApproval = (row) => {
        return discountAuditPercent(row) >= discountAuditThreshold() || parseFloat(row.DISCOUNT_AMOUNT || 0) >= 1000;
    };

    const discountAuditRiskLevel = (row) => {
        if (discountAuditNeedsApproval(row)) {
            return "HIGH";
        }
        if (parseFloat(row.OUTSTANDING_BALANCE || 0) > 0) {
            return "DUE";
        }
        if (discountAuditCollectionPercent(row) < 80) {
            return "LOW_COLLECTION";
        }
        return "WATCH";
    };

    const discountAuditRiskBadge = (row) => {
        const level = discountAuditRiskLevel(row);
        if (level === "HIGH") {
            return '<span class="badge bg-danger">Approval</span>';
        }
        if (level === "DUE") {
            return '<span class="badge bg-warning text-dark">Due</span>';
        }
        if (level === "LOW_COLLECTION") {
            return '<span class="badge bg-danger">Low Collection</span>';
        }
        return '<span class="badge bg-info">Watch</span>';
    };

    const updatePriceOverrideReport = () => {
        const summary = priceOverrideReport.SUMMARY || {};
        const rows = priceOverrideRows();
        $("#price_override_count").text(formatNumber(summary.ROW_COUNT || (priceOverrideReport.RS || []).length || 0));
        $("#price_override_loss").text(formatMoney(summary.LOSS_AMOUNT || 0));
        $("#price_override_gain").text(formatMoney(summary.GAIN_AMOUNT || 0));
        $("#price_override_below_cost").text(formatNumber(summary.BELOW_COST_COUNT || 0));
        $("#price_override_high_count").text(formatNumber(summary.HIGH_RISK_COUNT || 0));
        $("#price_override_no_ref_count").text(formatNumber(summary.REFERENCE_MISSING_COUNT || 0));
        $("#price_override_top_item").text(summary.TOP_LOSS_ITEM || "-");
        updatePriceOverrideTable(rows);
    };

    const updatePriceOverrideTable = (rows = priceOverrideRows()) => {
        let table = $("#price_override_table").DataTable();
        table.clear();
        rows.forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.ITEM_NAME || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.USER_NAME || "-"),
                alignEnd(`${formatNumber(row.QNTY_BILLED)} ${escapeHtml(row.UNIT || "")}`),
                alignEnd(formatMoney(row.SOLD_PRICE)),
                alignEnd(formatMoney(row.REFERENCE_PRICE)),
                alignEnd(formatMoney(row.REFERENCE_COST)),
                alignEnd(formatNumber(row.DIFF_PERCENTAGE) + "%"),
                alignEnd(formatMoney(row.IMPACT_AMOUNT)),
                priceOverrideRiskBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const priceOverrideRows = () => {
        const search = ($("#price_override_search").val() || "").toLowerCase().trim();
        const focus = ($("#price_override_focus").val() || "ALL").toUpperCase();
        const sort = ($("#price_override_sort").val() || "IMPACT_DESC").toUpperCase();
        const highPercent = Math.max(1, parseFloat($("#price_override_percent").val() || 20));
        let rows = [...(priceOverrideReport.RS || [])];
        if (focus === "LOSS") {
            rows = rows.filter(row => parseFloat(row.IMPACT_AMOUNT || 0) < 0);
        } else if (focus === "GAIN") {
            rows = rows.filter(row => parseFloat(row.IMPACT_AMOUNT || 0) > 0);
        } else if (focus === "BELOW_COST") {
            rows = rows.filter(row => String(row.RISK || "").toUpperCase() === "BELOW_COST");
        } else if (focus === "HIGH") {
            rows = rows.filter(row => priceOverrideRiskLevel(row, highPercent) === "HIGH" || priceOverrideRiskLevel(row, highPercent) === "BELOW_COST");
        } else if (focus === "NO_REFERENCE") {
            rows = rows.filter(row => String(row.RISK || "").toUpperCase() === "NO_REFERENCE");
        }
        if (search !== "") {
            rows = rows.filter(row => [
                row.VCH_NO,
                row.ITEM_NAME,
                row.TABLE_NAME,
                row.DELIVERY_MODE,
                row.CUSTOMER,
                row.PHONE,
                row.USER_NAME,
                row.RISK
            ].join(" ").toLowerCase().includes(search));
        }
        const absImpact = row => Math.abs(parseFloat(row.IMPACT_AMOUNT || 0));
        const sorters = {
            IMPACT_DESC: (first, second) => absImpact(second) - absImpact(first),
            LOSS_DESC: (first, second) => parseFloat(first.IMPACT_AMOUNT || 0) - parseFloat(second.IMPACT_AMOUNT || 0),
            PERCENT_DESC: (first, second) => Math.abs(parseFloat(second.DIFF_PERCENTAGE || 0)) - Math.abs(parseFloat(first.DIFF_PERCENTAGE || 0)),
            TIME_DESC: (first, second) => parseInt(second.LONGDATE || 0) - parseInt(first.LONGDATE || 0)
        };
        rows.sort(sorters[sort] || sorters.IMPACT_DESC);
        return rows;
    };

    const resetPriceOverrideFilters = () => {
        $("#price_override_search").val("");
        $("#price_override_percent").val("20");
        $("#price_override_focus").val("ALL");
        $("#price_override_sort").val("IMPACT_DESC");
        updatePriceOverrideReport();
    };

    const priceOverrideRiskLevel = (row, highPercent = Math.max(1, parseFloat($("#price_override_percent").val() || 20))) => {
        const risk = String(row.RISK || "WATCH").toUpperCase();
        if (risk === "NO_REFERENCE" || risk === "BELOW_COST") {
            return risk;
        }
        const diffPercent = parseFloat(row.DIFF_PERCENTAGE || 0);
        const impact = parseFloat(row.IMPACT_AMOUNT || 0);
        if (diffPercent <= (0 - highPercent) || impact <= -500 || risk === "HIGH") {
            return "HIGH";
        }
        if (diffPercent >= highPercent || impact >= 500 || risk === "PRICE_UP") {
            return "PRICE_UP";
        }
        return "WATCH";
    };

    const priceOverrideRiskBadge = (row) => {
        const level = priceOverrideRiskLevel(row);
        if (level === "BELOW_COST") {
            return '<span class="badge bg-danger">Below Cost</span>';
        }
        if (level === "HIGH") {
            return '<span class="badge bg-danger">High</span>';
        }
        if (level === "NO_REFERENCE") {
            return '<span class="badge bg-warning text-dark">No Ref</span>';
        }
        if (level === "PRICE_UP") {
            return '<span class="badge bg-success">Price Up</span>';
        }
        return '<span class="badge bg-info">Watch</span>';
    };

    const updateReconciliationReport = () => {
        const summary = reconciliationReport.SUMMARY || {};
        const rows = reconciliationRows();
        $("#reconcile_invoice_count").text(formatNumber(summary.INVOICE_COUNT || (reconciliationReport.RS || []).length || 0));
        $("#reconcile_ok_count").text(formatNumber(summary.OK_COUNT || 0));
        $("#reconcile_issue_count").text(formatNumber(summary.ISSUE_COUNT || 0));
        $("#reconcile_sale_total").text(formatMoney(summary.SALE_TOTAL || 0));
        $("#reconcile_receipt_total").text(formatMoney(summary.RECEIPT_TOTAL || 0));
        $("#reconcile_ledger_diff").text(formatMoney(summary.LEDGER_DIFF_TOTAL || 0));
        $("#reconcile_kot_mismatch").text(formatNumber(summary.KOT_MISMATCH_COUNT || 0));
        $("#reconcile_item_mismatch").text(formatNumber(summary.ITEM_MISMATCH_COUNT || 0));
        $("#reconcile_payment_mismatch").text(formatNumber(summary.PAYMENT_MISMATCH_COUNT || 0));
        $("#reconcile_ledger_mismatch").text(formatNumber(summary.LEDGER_MISMATCH_COUNT || 0));
        $("#reconcile_stock_missing").text(formatNumber(summary.STOCK_MISSING_COUNT || 0));
        $("#reconcile_stock_amount").text(formatMoney(summary.STOCK_AMOUNT_TOTAL || 0));
        updateReconciliationTable(rows);
    };

    const updateReconciliationTable = (rows = reconciliationRows()) => {
        let table = $("#reconciliation_report_table").DataTable();
        table.clear();
        rows.forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.CUSTOMER || "-"),
                reconciliationStatusBadge(row.STATUS),
                alignEnd(formatMoney(row.KOT_TOTAL || 0)),
                alignEnd(formatMoney(row.ITEM_TOTAL || 0)),
                alignEnd(formatMoney(row.SALE_TOTAL || 0)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL || 0)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE || 0)),
                alignEnd(formatMoney(row.LEDGER_DEBIT || 0)),
                alignEnd(formatMoney(row.LEDGER_CREDIT || 0)),
                alignEnd(formatMoney(row.LEDGER_DIFF || 0)),
                alignEnd(formatNumber(row.STOCK_ROWS || 0) + " / " + formatMoney(row.STOCK_AMOUNT || 0)),
                reconciliationIssuesHtml(row),
                `<button type="button" class="btn btn-sm btn-outline-primary reconcile-detail-btn" data-master-id="${parseInt(row.MASTER_ID || 0)}">View</button>`
            ]).draw().node();
        });
        table.draw();
    };

    const reconciliationRows = () => {
        const search = ($("#reconcile_search").val() || "").toLowerCase().trim();
        const focus = ($("#reconcile_focus").val() || "ALL").toUpperCase();
        const sort = ($("#reconcile_sort").val() || "ISSUE_FIRST").toUpperCase();
        let rows = [...(reconciliationReport.RS || [])];

        if (focus === "ISSUE") {
            rows = rows.filter(row => String(row.STATUS || "").toUpperCase() === "ISSUE");
        } else if (focus !== "ALL") {
            rows = rows.filter(row => reconciliationIssueText(row).toUpperCase().includes(focus));
        }

        if (search !== "") {
            rows = rows.filter(row => [
                row.VCH_NO,
                row.TABLE_NAME,
                row.CUSTOMER,
                row.DELIVERY_MODE,
                row.KOT_NOS,
                reconciliationIssueText(row)
            ].join(" ").toLowerCase().includes(search));
        }

        const sorters = {
            ISSUE_FIRST: (first, second) => {
                const firstIssue = String(first.STATUS || "").toUpperCase() === "ISSUE" ? 1 : 0;
                const secondIssue = String(second.STATUS || "").toUpperCase() === "ISSUE" ? 1 : 0;
                if (firstIssue !== secondIssue) {
                    return secondIssue - firstIssue;
                }
                return parseInt(second.LONGDATE || 0) - parseInt(first.LONGDATE || 0);
            },
            TIME_DESC: (first, second) => parseInt(second.LONGDATE || 0) - parseInt(first.LONGDATE || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            LEDGER_DIFF: (first, second) => Math.abs(parseFloat(second.LEDGER_DIFF || 0)) - Math.abs(parseFloat(first.LEDGER_DIFF || 0))
        };
        rows.sort(sorters[sort] || sorters.ISSUE_FIRST);
        return rows;
    };

    const resetReconciliationFilters = () => {
        $("#reconcile_search").val("");
        $("#reconcile_focus").val("ALL");
        $("#reconcile_sort").val("ISSUE_FIRST");
        updateReconciliationReport();
    };

    const reconciliationStatusBadge = (status) => {
        status = String(status || "OK").toUpperCase();
        if (status === "ISSUE") {
            return '<span class="badge bg-danger">Issue</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const reconciliationIssueText = (row) => Array.isArray(row.ISSUES) ? row.ISSUES.join(", ") : String(row.ISSUES || "");

    const reconciliationIssuesHtml = (row) => {
        const issues = reconciliationIssueText(row);
        if (issues === "") {
            return '<span class="badge bg-success">OK</span>';
        }
        return escapeHtml(issues);
    };

    const openReconciliationDetail = (masterId) => {
        masterId = parseInt(masterId || 0);
        if (masterId <= 0) {
            toastr.error("Invalid invoice selected.", "Reconcile", {closeButton: true, tapToDismiss: false});
            return;
        }
        $("#reconcile_detail_title").text("Loading...");
        $("#reconcile_detail_subtitle").text("Please wait");
        $("#reconcile_detail_summary").html("");
        $("#reconcile_detail_kot_body").html(emptyPlainRow(5, "Loading KOT rows..."));
        $("#reconcile_detail_kot_item_body").html(emptyPlainRow(6, "Loading KOT items..."));
        $("#reconcile_detail_sale_body").html(emptyPlainRow(7, "Loading sale items..."));
        $("#reconcile_detail_ledger_body").html(emptyPlainRow(5, "Loading ledger rows..."));
        $("#reconcile_detail_stock_body").html(emptyPlainRow(6, "Loading stock rows..."));
        bootstrap.Modal.getOrCreateInstance(document.getElementById("reconcile_detail_modal")).show();

        $.ajax({
            url: "/api/rms_order/sale_inventory_account_reconciliation_detail",
            type: "GET",
            data: {MASTER_ID: masterId},
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS || 0) <= 0) {
                    toastr.error(json.MESSAGE || json.MASSAGE || "Unable to load invoice detail.", "Reconcile", {closeButton: true, tapToDismiss: false});
                    return;
                }
                renderReconciliationDetail(json);
            },
            error: () => {
                toastr.error("Unable to load invoice detail.", "Reconcile", {closeButton: true, tapToDismiss: false});
            }
        });
    };

    const renderReconciliationDetail = (json) => {
        const master = json.MASTER || {};
        const summary = json.SUMMARY || {};
        const reportRow = (reconciliationReport.RS || []).find(row => parseInt(row.MASTER_ID || 0) === parseInt(master.ID || 0)) || {};
        $("#reconcile_detail_title").text("Invoice " + (master.VCH_NO || ("#" + (master.ID || ""))));
        $("#reconcile_detail_subtitle").text([
            formatUnixTime(master.LONGDATE),
            master.BUYER_NAME || master.BUYER_PHONE_NO || "",
            reconciliationIssueText(reportRow) || "OK"
        ].filter(Boolean).join(" | "));
        $("#reconcile_detail_summary").html([
            reconciliationDetailCard("Bill", formatMoney(master.GRAND_TOTAL || 0), ""),
            reconciliationDetailCard("KOT", formatMoney(summary.KOT_TOTAL || 0), ""),
            reconciliationDetailCard("Sale Items", formatMoney(summary.SALE_ITEM_TOTAL || 0), ""),
            reconciliationDetailCard("Receipt", formatMoney(master.RECEIPT_TOTAL || 0), ""),
            reconciliationDetailCard("Due", formatMoney(master.OUTSTANDING_BALANCE || 0), "text-danger"),
            reconciliationDetailCard("Ledger Diff", formatMoney(summary.LEDGER_DIFF || 0), Math.abs(parseFloat(summary.LEDGER_DIFF || 0)) > 0.05 ? "text-danger" : "text-success"),
            reconciliationDetailCard("Stock", formatMoney(summary.STOCK_AMOUNT || 0), "")
        ].join(""));
        renderReconciliationKotRows(json.KOTS || []);
        renderReconciliationKotItemRows(json.KOT_ITEMS || []);
        renderReconciliationSaleRows(json.SALE_ITEMS || []);
        renderReconciliationLedgerRows(json.LEDGER_ROWS || []);
        renderReconciliationStockRows(json.STOCK_ROWS || []);
    };

    const reconciliationDetailCard = (label, value, className = "") => `
        <div class="col-xl-2 col-md-4 col-6">
            <div class="border rounded p-2 h-100">
                <div class="text-muted small">${escapeHtml(label)}</div>
                <div class="fw-bold ${className}">${escapeHtml(value)}</div>
            </div>
        </div>`;

    const renderReconciliationKotRows = (rows) => {
        const body = $("#reconcile_detail_kot_body");
        if (!rows.length) {
            body.html(emptyPlainRow(5, "No linked KOT found."));
            return;
        }
        body.html(rows.map(row => `
            <tr>
                <td>${escapeHtml(row.VCH_NO || ("#" + row.ID))}</td>
                <td>${escapeHtml(row.VCH_STATUS || "-")}</td>
                <td class="text-end">${formatNumber(row.ITEM_COUNT || 0)}</td>
                <td class="text-end">${formatMoney(row.GRAND_TOTAL || 0)}</td>
                <td>${reconciliationActiveBadge(row.IS_ACTIVE)}</td>
            </tr>`).join(""));
    };

    const renderReconciliationKotItemRows = (rows) => {
        const body = $("#reconcile_detail_kot_item_body");
        if (!rows.length) {
            body.html(emptyPlainRow(6, "No KOT item rows found."));
            return;
        }
        body.html(rows.map(row => `
            <tr>
                <td>${escapeHtml(row.VCH_NO || ("#" + row.MASTER_ID))}</td>
                <td>${escapeHtml(row.ITEM_NAME || "-")}</td>
                <td class="text-end">${formatNumber(row.QNTY_BILLED || 0)} ${escapeHtml(row.UNIT || "")}</td>
                <td class="text-end">${formatMoney(row.PRICE || 0)}</td>
                <td class="text-end">${formatMoney(row.TOTAL_AMOUNT || 0)}</td>
                <td>${escapeHtml(row.KITCHEN_STATUS || (parseInt(row.IS_ACTIVE || 0) > 0 ? "ACTIVE" : "INACTIVE"))}</td>
            </tr>`).join(""));
    };

    const renderReconciliationSaleRows = (rows) => {
        const body = $("#reconcile_detail_sale_body");
        if (!rows.length) {
            body.html(emptyPlainRow(7, "No sale item rows found."));
            return;
        }
        body.html(rows.map(row => `
            <tr>
                <td>${escapeHtml(row.ITEM_NAME || "-")}</td>
                <td class="text-end">${formatNumber(row.QNTY_BILLED || 0)} ${escapeHtml(row.UNIT || "")}</td>
                <td class="text-end">${formatMoney(row.PRICE || 0)}</td>
                <td class="text-end">${formatMoney(row.TOTAL_TAX_AMOUNT || 0)}</td>
                <td class="text-end">${formatMoney(row.TOTAL_AMOUNT || 0)}</td>
                <td class="text-end">${formatMoney(row.COST_TOTAL || 0)}</td>
                <td>${reconciliationActiveBadge(row.IS_ACTIVE)}</td>
            </tr>`).join(""));
    };

    const renderReconciliationLedgerRows = (rows) => {
        const body = $("#reconcile_detail_ledger_body");
        if (!rows.length) {
            body.html(emptyPlainRow(5, "No ledger posting rows found."));
            return;
        }
        body.html(rows.map(row => `
            <tr>
                <td>${escapeHtml(row.LEDGER_NAME || ("Ledger #" + (row.LEDGER_ID_AC || "")))}</td>
                <td>${escapeHtml(row.PARTICULARS || row.VCH_NO || "-")}</td>
                <td class="text-end">${formatMoney(row.DEBIT || 0)}</td>
                <td class="text-end">${formatMoney(row.CREDIT || 0)}</td>
                <td class="text-end">${formatMoney(row.BALANCE || 0)}</td>
            </tr>`).join(""));
    };

    const renderReconciliationStockRows = (rows) => {
        const body = $("#reconcile_detail_stock_body");
        if (!rows.length) {
            body.html(emptyPlainRow(6, "No recipe stock movement found."));
            return;
        }
        body.html(rows.map(row => `
            <tr>
                <td>${escapeHtml(row.FINISHED_ITEM_NAME || "-")}</td>
                <td>${escapeHtml(row.RAW_ITEM_NAME || "-")}</td>
                <td class="text-end">${formatNumber(row.QNTY || 0)} ${escapeHtml(row.UNIT || "")}</td>
                <td class="text-end">${formatMoney(row.RATE || 0)}</td>
                <td class="text-end">${formatMoney(row.AMOUNT || 0)}</td>
                <td>${parseInt(row.IS_REVERSED || 0) > 0 ? '<span class="badge bg-warning text-dark">Reversed</span>' : escapeHtml(row.DIRECTION || "OUT")}</td>
            </tr>`).join(""));
    };

    const reconciliationActiveBadge = (value) => parseInt(value || 0) > 0 ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>';

    const updateStockConsumptionReport = () => {
        const summary = stockConsumptionReport.SUMMARY || {};
        const sale = parseFloat(summary.SALE_TOTAL || 0);
        const consumed = parseFloat(summary.CONSUMED_AMOUNT || 0);
        const wastage = parseFloat(summary.WASTAGE_AMOUNT || 0);
        $("#stock_menu_count").text(formatNumber(summary.MENU_ITEM_COUNT || 0));
        $("#stock_sold_qty").text(formatNumber(summary.SOLD_QNTY || 0));
        $("#stock_sale_total").text(formatMoney(sale));
        $("#stock_consumed_amount").text(formatMoney(consumed));
        $("#stock_ingredient_count").text(formatNumber(summary.INGREDIENT_ROW_COUNT || 0));
        $("#stock_shortage_count").text(formatNumber(summary.SHORTAGE_RISK_COUNT || 0));
        $("#stock_no_recipe_count").text(formatNumber(summary.NO_RECIPE_COUNT || 0));
        $("#stock_wastage_count").text(formatNumber(summary.WASTAGE_ROW_COUNT || 0));
        $("#stock_wastage_amount").text(formatMoney(wastage));
        $("#stock_food_cost_percent").text(sale > 0 ? formatNumber((consumed / sale) * 100) + "%" : "0%");
        $("#stock_total_impact").text(formatMoney(consumed + wastage));
        updateStockConsumptionTables();
    };

    const updateStockConsumptionTables = () => {
        updateStockMenuTable();
        updateStockIngredientTable();
        updateStockWastageTable();
    };

    const updateStockMenuTable = () => {
        let table = $("#stock_menu_table").DataTable();
        table.clear();
        stockMenuRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.ITEM_NAME || "-"),
                alignEnd(formatNumber(row.SOLD_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatNumber(row.BILL_COUNT)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.RECIPE_CONSUMED_COST)),
                alignEnd(formatMoney(row.EST_PROFIT)),
                stockMenuStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const updateStockIngredientTable = () => {
        let table = $("#stock_ingredient_table").DataTable();
        table.clear();
        stockIngredientRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.RAW_ITEM_NAME || "-"),
                escapeHtml(row.FINISHED_ITEM_NAME || "-"),
                alignEnd(formatNumber(row.CONSUMED_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatMoney(row.CONSUMED_AMOUNT)),
                alignEnd(formatNumber(row.AVAILABLE_QNTY) + " " + escapeHtml(row.UNIT || "")),
                stockIngredientRiskBadge(row.RISK)
            ]).draw().node();
        });
        table.draw();
    };

    const updateStockWastageTable = () => {
        const body = $("#stock_wastage_table tbody");
        body.empty();
        const rows = stockWastageRows();
        if (rows.length === 0) {
            body.append(emptyPlainRow(4, "No wastage impact found."));
            return;
        }
        rows.forEach((row) => {
            body.append(`<tr>
                <td>${escapeHtml(row.ITEM_NAME || "-")}</td>
                <td>${escapeHtml(row.REASON_TYPE || "-")}</td>
                <td class="text-end">${formatNumber(row.WASTAGE_QNTY)} ${escapeHtml(row.UNIT || "")}</td>
                <td class="text-end">${formatMoney(row.WASTAGE_AMOUNT)}</td>
            </tr>`);
        });
    };

    const stockSearchText = () => ($("#stock_consumption_search").val() || "").toLowerCase().trim();
    const stockFocus = () => ($("#stock_consumption_focus").val() || "ALL").toUpperCase();
    const stockSort = () => ($("#stock_consumption_sort").val() || "COST_DESC").toUpperCase();

    const stockMenuRows = () => {
        const search = stockSearchText();
        const focus = stockFocus();
        let rows = [...(stockConsumptionReport.MENU_ITEMS || [])];
        if (search !== "") {
            rows = rows.filter(row => [row.ITEM_NAME, row.UNIT, row.RISK].join(" ").toLowerCase().includes(search));
        }
        if (focus === "NO_RECIPE") {
            rows = rows.filter(row => String(row.RISK || "").toUpperCase() === "NO_RECIPE");
        } else if (focus === "NO_CONSUMPTION") {
            rows = rows.filter(row => String(row.RISK || "").toUpperCase() === "NO_CONSUMPTION");
        } else if (focus === "SHORTAGE" || focus === "WASTAGE") {
            rows = [];
        }
        return sortStockRows(rows, "MENU");
    };

    const stockIngredientRows = () => {
        const search = stockSearchText();
        const focus = stockFocus();
        let rows = [...(stockConsumptionReport.INGREDIENTS || [])];
        if (search !== "") {
            rows = rows.filter(row => [row.RAW_ITEM_NAME, row.FINISHED_ITEM_NAME, row.UNIT, row.RISK].join(" ").toLowerCase().includes(search));
        }
        if (focus === "SHORTAGE") {
            rows = rows.filter(row => String(row.RISK || "").toUpperCase() !== "OK");
        } else if (focus === "NO_RECIPE" || focus === "NO_CONSUMPTION" || focus === "WASTAGE") {
            rows = [];
        }
        return sortStockRows(rows, "INGREDIENT");
    };

    const stockWastageRows = () => {
        const search = stockSearchText();
        const focus = stockFocus();
        let rows = [...(stockConsumptionReport.WASTAGE || [])];
        if (search !== "") {
            rows = rows.filter(row => [row.ITEM_NAME, row.REASON_TYPE, row.UNIT].join(" ").toLowerCase().includes(search));
        }
        if (focus !== "ALL" && focus !== "WASTAGE") {
            rows = [];
        }
        return sortStockRows(rows, "WASTAGE");
    };

    const sortStockRows = (rows, type) => {
        const sort = stockSort();
        const costKey = type === "MENU" ? "RECIPE_CONSUMED_COST" : (type === "WASTAGE" ? "WASTAGE_AMOUNT" : "CONSUMED_AMOUNT");
        const qtyKey = type === "MENU" ? "SOLD_QNTY" : (type === "WASTAGE" ? "WASTAGE_QNTY" : "CONSUMED_QNTY");
        const riskWeight = row => {
            const risk = String(row.RISK || "").toUpperCase();
            if (risk === "OUT" || risk === "NO_RECIPE") {
                return 3;
            }
            if (risk === "LOW" || risk === "NO_CONSUMPTION") {
                return 2;
            }
            return 0;
        };
        const sorters = {
            COST_DESC: (first, second) => parseFloat(second[costKey] || 0) - parseFloat(first[costKey] || 0),
            QTY_DESC: (first, second) => parseFloat(second[qtyKey] || 0) - parseFloat(first[qtyKey] || 0),
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            RISK_FIRST: (first, second) => riskWeight(second) - riskWeight(first)
        };
        rows.sort(sorters[sort] || sorters.COST_DESC);
        return rows;
    };

    const resetStockConsumptionFilters = () => {
        $("#stock_consumption_search").val("");
        $("#stock_consumption_focus").val("ALL");
        $("#stock_consumption_sort").val("COST_DESC");
        updateStockConsumptionTables();
    };

    const stockMenuStatusBadge = (row) => {
        const risk = String(row.RISK || "OK").toUpperCase();
        if (risk === "NO_RECIPE") {
            return '<span class="badge bg-danger">No Recipe</span>';
        }
        if (risk === "NO_CONSUMPTION") {
            return '<span class="badge bg-warning text-dark">No Consumption</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const stockIngredientRiskBadge = (risk) => {
        risk = String(risk || "OK").toUpperCase();
        if (risk === "OUT") {
            return '<span class="badge bg-danger">Out</span>';
        }
        if (risk === "LOW") {
            return '<span class="badge bg-warning text-dark">Low</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const updatePurchaseReorderReport = () => {
        const summary = purchaseReorderReport.SUMMARY || {};
        const rows = purchaseReorderReport.RS || [];
        const okCount = rows.filter(row => String(row.STATUS || "OK").toUpperCase() === "OK").length;
        const topItem = [...rows].sort((first, second) => parseFloat(second.SUGGESTED_QNTY || 0) - parseFloat(first.SUGGESTED_QNTY || 0))[0];

        $("#purchase_report_item_count").text(formatNumber(summary.ITEM_COUNT || rows.length || 0));
        $("#purchase_report_reorder_count").text(formatNumber(summary.REORDER_COUNT || 0));
        $("#purchase_report_out_count").text(formatNumber(summary.OUT_COUNT || 0));
        $("#purchase_report_ok_count").text(formatNumber(okCount));
        $("#purchase_report_value").text(formatMoney(summary.ESTIMATED_PURCHASE_VALUE || 0));
        $("#purchase_report_top_item").text(topItem ? (topItem.RAW_ITEM_NAME || "-") : "-");
        updatePurchaseReorderTable();
    };

    const updatePurchaseReorderTable = () => {
        let table = $("#purchase_reorder_report_table").DataTable();
        table.clear();
        purchaseReorderRows().forEach((row, index) => {
            const menuItems = (row.MENU_ITEMS || []).slice(0, 4).join(", ");
            const more = (row.MENU_ITEMS || []).length > 4 ? " +" + ((row.MENU_ITEMS || []).length - 4) : "";
            table.row.add([
                index + 1,
                escapeHtml(row.RAW_ITEM_NAME || "-"),
                escapeHtml(menuItems + more || "-"),
                alignEnd(formatNumber(row.AVAILABLE_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatNumber(row.OPEN_REQUIRED_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatNumber(row.AVG_DAILY_REQUIRED_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd(formatNumber(row.REORDER_POINT_QNTY) + " " + escapeHtml(row.UNIT || "")),
                alignEnd('<span class="fw-semibold">' + formatNumber(row.SUGGESTED_QNTY) + " " + escapeHtml(row.UNIT || "") + '</span>'),
                alignEnd(formatMoney(row.ESTIMATED_VALUE)),
                purchaseReorderStatusBadge(row.STATUS)
            ]).draw().node();
        });
        table.draw();
    };

    const purchaseReorderRows = () => {
        const search = ($("#purchase_report_search").val() || "").toLowerCase().trim();
        const status = ($("#purchase_report_status").val() || "ALL").toUpperCase();
        let rows = [...(purchaseReorderReport.RS || [])];
        if (status !== "ALL") {
            rows = rows.filter(row => String(row.STATUS || "OK").toUpperCase() === status);
        }
        if (search !== "") {
            rows = rows.filter(row => [row.RAW_ITEM_NAME, row.STATUS, (row.MENU_ITEMS || []).join(" ")].join(" ").toLowerCase().includes(search));
        }
        rows.sort((first, second) => {
            const weight = (row) => {
                const rowStatus = String(row.STATUS || "OK").toUpperCase();
                if (rowStatus === "OUT") {
                    return 3;
                }
                if (rowStatus === "REORDER") {
                    return 2;
                }
                return 1;
            };
            const statusDiff = weight(second) - weight(first);
            if (statusDiff !== 0) {
                return statusDiff;
            }
            return parseFloat(second.SUGGESTED_QNTY || 0) - parseFloat(first.SUGGESTED_QNTY || 0);
        });
        return rows;
    };

    const purchaseReorderStatusBadge = (status) => {
        status = String(status || "OK").toUpperCase();
        if (status === "OUT") {
            return '<span class="badge bg-danger">Out</span>';
        }
        if (status === "REORDER") {
            return '<span class="badge bg-warning text-dark">Reorder</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const resetPurchaseReorderFilters = () => {
        $("#purchase_report_days").val(7);
        $("#purchase_report_cover_days").val(3);
        $("#purchase_report_minimum_stock").val(1);
        $("#purchase_report_status").val("ALL");
        $("#purchase_report_search").val("");
        loadPurchaseReorderReport();
    };

    const updateCashDrawerReport = () => {
        const summary = dayClosingReport.SUMMARY || {};
        const nonCashExpense = parseFloat(summary.EXPENSE_TOTAL || 0) - parseFloat(summary.CASH_EXPENSE_TOTAL || 0);
        const cashIn = parseFloat(summary.CASH_TOTAL || 0) + parseFloat(summary.CASH_TIP_TOTAL || 0);

        $("#drawer_cash_sales").text(formatMoney(summary.CASH_TOTAL || 0));
        $("#drawer_cash_tips").text(formatMoney(summary.CASH_TIP_TOTAL || 0));
        $("#drawer_cash_in").text(formatMoney(cashIn));
        $("#drawer_cash_expense").text(formatMoney(summary.CASH_EXPENSE_TOTAL || 0));
        $("#drawer_net_cash").text(formatMoney(summary.NET_CASH_TOTAL || 0));
        $("#drawer_bank_total").text(formatMoney(summary.BANK_TOTAL || 0));
        $("#drawer_wallet_total").text(formatMoney(summary.GIFT_CARD_TOTAL || 0));
        $("#drawer_non_cash_expense").text(formatMoney(nonCashExpense));
        $("#drawer_expense_total").text(formatMoney(summary.EXPENSE_TOTAL || 0));
        $("#drawer_service_total").text(formatMoney(summary.SERVICE_CHARGE_TOTAL || 0));
        $("#drawer_due_total").text(formatMoney(summary.OUTSTANDING_TOTAL || 0));
        $("#drawer_net_collection").text(formatMoney(summary.NET_COLLECTION_AFTER_EXPENSE || 0));
        updateCashDrawerSummaryTable();
        updateCashDrawerExpenseTable();
    };

    const updateCashDrawerSummaryTable = () => {
        const summary = dayClosingReport.SUMMARY || {};
        const lines = [
            ["Cash sales", parseFloat(summary.CASH_TOTAL || 0), "plus"],
            ["Cash tips", parseFloat(summary.CASH_TIP_TOTAL || 0), "plus"],
            ["Cash expenses", -parseFloat(summary.CASH_EXPENSE_TOTAL || 0), "minus"],
            ["Net cash drawer", parseFloat(summary.NET_CASH_TOTAL || 0), "total"],
            ["Bank / UPI collection", parseFloat(summary.BANK_TOTAL || 0), "plus"],
            ["Wallet collection", parseFloat(summary.GIFT_CARD_TOTAL || 0), "plus"],
            ["Total expenses", -parseFloat(summary.EXPENSE_TOTAL || 0), "minus"],
            ["Net collection after expense", parseFloat(summary.NET_COLLECTION_AFTER_EXPENSE || 0), "total"]
        ];
        const body = $("#drawer_summary_table tbody");
        body.empty();
        lines.forEach((line) => {
            const amountClass = line[2] === "minus" ? "text-danger" : (line[2] === "total" ? "fw-bold" : "");
            body.append(`<tr><td>${escapeHtml(line[0])}</td><td class="text-end ${amountClass}">${formatMoney(line[1])}</td></tr>`);
        });
    };

    const updateCashDrawerExpenseTable = () => {
        let table = $("#drawer_expense_table").DataTable();
        table.clear();
        cashDrawerExpenseRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatDateOnly(row.EXPENSE_DATE)),
                escapeHtml(row.CATEGORY || "-"),
                expenseModeBadge(row.PAYMENT_MODE),
                escapeHtml(row.PAID_TO || "-"),
                escapeHtml(row.REFERENCE_NO || "-"),
                escapeHtml(row.NOTE || "-"),
                alignEnd(formatMoney(row.AMOUNT)),
                cashDrawerExpenseStatus(row)
            ]).draw().node();
        });
        table.draw();
    };

    const cashDrawerExpenseRows = () => {
        const search = ($("#drawer_expense_search").val() || "").toLowerCase().trim();
        const mode = ($("#drawer_expense_mode").val() || "ALL").toUpperCase();
        const sort = ($("#drawer_expense_sort").val() || "DATE_DESC").toUpperCase();
        let rows = [...(dayClosingReport.EXPENSES || [])];
        if (mode === "NON_CASH") {
            rows = rows.filter(row => String(row.PAYMENT_MODE || "").toUpperCase() !== "CASH");
        } else if (mode !== "ALL") {
            rows = rows.filter(row => String(row.PAYMENT_MODE || "").toUpperCase() === mode);
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.CATEGORY, row.PAYMENT_MODE, row.PAID_TO, row.REFERENCE_NO, row.NOTE].join(" ").toLowerCase().includes(search);
            });
        }
        const sorters = {
            DATE_DESC: (first, second) => parseInt(second.EXPENSE_DATE || 0) - parseInt(first.EXPENSE_DATE || 0),
            AMOUNT_DESC: (first, second) => parseFloat(second.AMOUNT || 0) - parseFloat(first.AMOUNT || 0),
            CASH_FIRST: (first, second) => (String(second.PAYMENT_MODE || "").toUpperCase() === "CASH" ? 1 : 0) - (String(first.PAYMENT_MODE || "").toUpperCase() === "CASH" ? 1 : 0),
            CATEGORY_ASC: (first, second) => String(first.CATEGORY || "").localeCompare(String(second.CATEGORY || ""))
        };
        rows.sort(sorters[sort] || sorters.DATE_DESC);
        return rows;
    };

    const resetCashDrawerFilters = () => {
        $("#drawer_expense_search").val("");
        $("#drawer_expense_mode").val("ALL");
        $("#drawer_expense_sort").val("DATE_DESC");
        updateCashDrawerExpenseTable();
    };

    const cashDrawerExpenseStatus = (row) => {
        if (String(row.PAYMENT_MODE || "").toUpperCase() === "CASH") {
            return '<span class="badge bg-danger">Cash Out</span>';
        }
        return '<span class="badge bg-info">Non-Cash</span>';
    };

    const updateDayClosingReport = () => {
        let summary = dayClosingReport.SUMMARY || {};
        $("#close_cash_total").text(formatMoney(summary.CASH_TOTAL || 0));
        $("#close_bank_total").text(formatMoney(summary.BANK_TOTAL || 0));
        $("#close_gift_total").text(formatMoney(summary.GIFT_CARD_TOTAL || 0));
        $("#close_due_total").text(formatMoney(summary.OUTSTANDING_TOTAL || 0));
        $("#close_open_kot").text(parseInt(summary.OPEN_KOT_COUNT || 0));
        $("#close_open_table").text(parseInt(summary.OPEN_TABLE_COUNT || 0));
        $("#close_expense_total").text(formatMoney(summary.EXPENSE_TOTAL || 0));
        $("#close_tip_total").text(formatMoney(summary.TIP_TOTAL || 0));
        $("#close_service_charge_total").text(formatMoney(summary.SERVICE_CHARGE_TOTAL || 0));
        $("#close_net_cash_total").text(formatMoney(summary.NET_CASH_TOTAL || 0));

        let warningWrap = $("#day_close_warning_wrap");
        warningWrap.empty();
        let warnings = dayClosingReport.CLOSE_WARNINGS || [];
        if (warnings.length === 0) {
            warningWrap.append('<div class="col-12"><div class="alert alert-success mb-0 py-2">Ready to close: no open KOT, open table, due, or void warning found for this date range.</div></div>');
        } else {
            warnings.forEach((warning) => warningWrap.append(`<div class="col-md-6 col-xl-3"><div class="alert alert-warning mb-0 py-2">${escapeHtml(warning)}</div></div>`));
        }

        updateDayClosePaymentTable();
        updateDayCloseExpenseTable();
        updateDayCloseModeTable();
        updateDayCloseInvoiceTable();
        updateDayCloseOpenKotTable();
        updateDayCloseOpenTableTable();
        updateDayCloseVoidTable();
        updateDiscountAuditReport();
    };

    const updateDayClosePaymentTable = () => {
        let table = $("#day_close_payment_table").DataTable();
        table.clear();
        (dayClosingReport.PAYMENT_MODES || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.MODE || "-"),
                alignEnd(formatMoney(row.AMOUNT))
            ]).draw().node();
        });
        table.draw();
    };

    const updateDayCloseExpenseTable = () => {
        let table = $("#day_close_expense_table").DataTable();
        table.clear();
        (dayClosingReport.EXPENSES || []).forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatDateOnly(row.EXPENSE_DATE)),
                escapeHtml(row.CATEGORY || "-"),
                expenseModeBadge(row.PAYMENT_MODE),
                escapeHtml(row.PAID_TO || "-"),
                escapeHtml(row.REFERENCE_NO || "-"),
                escapeHtml(row.NOTE || "-"),
                alignEnd(formatMoney(row.AMOUNT)),
                `<div class="text-center">
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editExpense(${row.ID})">Edit</button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteExpense(${row.ID})">Delete</button>
                </div>`
            ]).draw().node();
        });
        table.draw();
    };

    const resetExpenseForm = () => {
        $("#rms_expense_form")[0].reset();
        $("#EXP_ID").val(0);
        $("#EXP_EXPENSE_DATE").val($("#waiter_report_from").val() || "<?= date("Y-m-d") ?>");
        $("#EXP_AMOUNT").val("0.00");
        $("#submit_expense_form").html("Save Expense");
    };

    const editExpense = (id) => {
        const row = (dayClosingReport.EXPENSES || []).find(expense => parseInt(expense.ID) === parseInt(id));
        if (!row) {
            toastr.error("Expense row not found.", "Expense", {closeButton: true, tapToDismiss: false});
            return;
        }
        $("#EXP_ID").val(row.ID);
        $("#EXP_EXPENSE_DATE").val(formatDateInput(row.EXPENSE_DATE));
        $("#EXP_CATEGORY").val(row.CATEGORY || "Other");
        $("#EXP_PAYMENT_MODE").val((row.PAYMENT_MODE || "CASH").toUpperCase());
        $("#EXP_AMOUNT").val(parseFloat(row.AMOUNT || 0).toFixed(2));
        $("#EXP_PAID_TO").val(row.PAID_TO || "");
        $("#EXP_REFERENCE_NO").val(row.REFERENCE_NO || "");
        $("#EXP_NOTE").val(row.NOTE || "");
        $("#submit_expense_form").html("Update Expense");
    };

    const submitExpenseForm = (event) => {
        event.preventDefault();
        const amount = parseFloat($("#EXP_AMOUNT").val() || 0);
        if (!$("#EXP_CATEGORY").val()) {
            toastr.error("Expense category is required.", "Expense", {closeButton: true, tapToDismiss: false});
            return;
        }
        if (amount <= 0) {
            toastr.error("Expense amount is required.", "Expense", {closeButton: true, tapToDismiss: false});
            return;
        }

        $("#submit_expense_form").prop("disabled", true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
        $.ajax({
            url: "/api/rms_order/save_rms_expense",
            type: "POST",
            data: $("#rms_expense_form").serialize(),
            headers: waiterReportHeaders,
            success: (resp) => {
                let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                if (parseInt(json.SUCCESS) > 0) {
                    toastr.success("Expense saved successfully.", "Expense", {closeButton: true, tapToDismiss: false});
                    resetExpenseForm();
                    loadDayClosingReport();
                } else {
                    toastr.error(friendlyExpenseMessage(json.MESSAGE || json.MASSAGE), "Expense", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("Expense save failed.", "Expense", {closeButton: true, tapToDismiss: false});
            },
            complete: () => {
                $("#submit_expense_form").prop("disabled", false).html($("#EXP_ID").val() > 0 ? "Update Expense" : "Save Expense");
            }
        });
    };

    const deleteExpense = (id) => {
        Swal.fire({
            title: "Delete expense?",
            text: "This will remove it from day closing totals.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Delete",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#d33"
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: "/api/rms_order/delete_rms_expense",
                type: "POST",
                data: {ID: id},
                headers: waiterReportHeaders,
                success: (resp) => {
                    let json = typeof resp === "string" ? JSON.parse(resp) : resp;
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Expense deleted successfully.", "Expense", {closeButton: true, tapToDismiss: false});
                        loadDayClosingReport();
                    } else {
                        toastr.error(friendlyExpenseMessage(json.MESSAGE || json.MASSAGE), "Expense", {closeButton: true, tapToDismiss: false});
                    }
                },
                error: () => {
                    toastr.error("Expense delete failed.", "Expense", {closeButton: true, tapToDismiss: false});
                }
            });
        });
    };

    const friendlyExpenseMessage = (message) => {
        const messages = {
            "EXPENSE_CATEGORY_REQUIRED": "Expense category is required.",
            "EXPENSE_AMOUNT_REQUIRED": "Expense amount is required.",
            "EXPENSE_NOT_FOUND": "Expense was not found."
        };
        return messages[message] || message || "Expense action failed.";
    };

    const updateDayCloseModeTable = () => {
        let table = $("#day_close_mode_table").DataTable();
        table.clear();
        (dayClosingReport.DELIVERY_MODES || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.MODE || "-"),
                alignEnd(row.INVOICE_COUNT),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_TOTAL))
            ]).draw().node();
        });
        table.draw();
    };

    const updateDayCloseInvoiceTable = () => {
        let table = $("#day_close_invoice_table").DataTable();
        table.clear();
        (dayClosingReport.INVOICES || []).forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(formatUnixTime(row.LONGDATE)),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.DELIVERY_MODE || "-"),
                badgeForPayment(row.PAYMENT_STATUS),
                alignEnd(formatMoney(row.GRAND_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TO_CASH)),
                alignEnd(formatMoney(row.RECEIPT_TO_BANK)),
                alignEnd(formatMoney(row.RECEIPT_TO_GIFT_CARD)),
                alignEnd(formatMoney(row.TIP_AMOUNT)),
                alignEnd(formatMoney(row.SERVICE_CHARGE_AMOUNT)),
                alignEnd(formatMoney(row.OUTSTANDING_BALANCE))
            ]).draw().node();
        });
        table.draw();
    };

    const updateDayCloseOpenKotTable = () => {
        let table = $("#day_close_open_kot_table").DataTable();
        table.clear();
        (dayClosingReport.OPEN_KOTS || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.VCH_STATUS || "-"),
                alignEnd(row.ITEM_COUNT),
                alignEnd(formatMoney(row.GRAND_TOTAL))
            ]).draw().node();
        });
        table.draw();
    };

    const updateDayCloseOpenTableTable = () => {
        let table = $("#day_close_open_table_table").DataTable();
        table.clear();
        (dayClosingReport.OPEN_TABLES || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(row.SECTION || "-"),
                escapeHtml(row.STATUS || "-"),
                alignEnd(row.GUEST_COUNT),
                alignEnd(formatMoney(row.BILLING_AMOUNT))
            ]).draw().node();
        });
        table.draw();
    };

    const updateDayCloseVoidTable = () => {
        let table = $("#day_close_void_table").DataTable();
        table.clear();
        (dayClosingReport.VOIDED_BILLS || []).forEach((row) => {
            table.row.add([
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(formatUnixTime(row.CANCELLED_ON)),
                escapeHtml(row.VOID_APPROVED_NAME || "-"),
                escapeHtml(row.CANCEL_REASON || "-"),
                alignEnd(formatMoney(row.GRAND_TOTAL))
            ]).draw().node();
        });
        table.draw();
    };

    const updatePrintAuditReportTable = () => {
        let table = $("#print_audit_report_table").DataTable();
        table.clear();
        printAuditRows.forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatUnixTime(row.PRINTED_ON)),
                escapeHtml(row.DOC_TYPE || "-"),
                escapeHtml(row.VCH_NO || "-"),
                printActionBadge(row.PRINT_ACTION),
                alignEnd(row.PRINT_COUNT),
                escapeHtml(row.PRINT_REASON || "-"),
                escapeHtml(row.PRINTED_BY_NAME || "-"),
                escapeHtml(row.IP_ADDRESS || "-")
            ]).draw().node();
        });
        table.draw();
    };

    const updateCustomerReport = () => {
        const rows = customerReportRawRows();
        let sale = 0;
        let due = 0;
        let repeatCount = 0;
        let topCustomer = null;
        let complaintCustomer = null;

        rows.forEach((row) => {
            sale += parseFloat(row.SALE_TOTAL || 0);
            due += parseFloat(row.OUTSTANDING_TOTAL || 0);
            if (parseInt(row.VISIT_COUNT || 0) > 1) {
                repeatCount++;
            }
            if (!topCustomer || parseFloat(row.SALE_TOTAL || 0) > parseFloat(topCustomer.SALE_TOTAL || 0)) {
                topCustomer = row;
            }
            if (parseInt(row.COMPLAINT_COUNT || 0) > 0 && (!complaintCustomer || parseInt(row.COMPLAINT_COUNT || 0) > parseInt(complaintCustomer.COMPLAINT_COUNT || 0))) {
                complaintCustomer = row;
            }
        });

        $("#customer_report_count").text(formatNumber(rows.length));
        $("#customer_repeat_count").text(formatNumber(repeatCount));
        $("#customer_sale_total").text(formatMoney(sale));
        $("#customer_due_total").text(formatMoney(due));
        $("#customer_top_name").text(topCustomer ? `${topCustomer.NAME || "-"} (${formatMoney(topCustomer.SALE_TOTAL || 0)})` : "-");
        $("#customer_complaint_name").text(complaintCustomer ? `${complaintCustomer.NAME || "-"} (${formatNumber(complaintCustomer.COMPLAINT_COUNT)} complaints)` : "-");
        updateCustomerReportTable();
    };

    const updateCustomerReportTable = () => {
        let table = $("#customer_report_table").DataTable();
        table.clear();
        customerReportRows().forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(row.NAME || "-"),
                escapeHtml(row.PHONE || "-"),
                alignEnd(formatNumber(row.VISIT_COUNT)),
                alignEnd(formatMoney(row.SALE_TOTAL)),
                alignEnd(formatMoney(row.RECEIPT_TOTAL)),
                alignEnd(formatMoney(row.OUTSTANDING_TOTAL)),
                alignEnd(formatMoney(row.VISIT_COUNT > 0 ? row.SALE_TOTAL / row.VISIT_COUNT : 0)),
                alignEnd(row.RATING_COUNT > 0 ? formatNumber(row.RATING_TOTAL / row.RATING_COUNT) + "/5" : "-"),
                alignEnd(formatNumber(row.FEEDBACK_COUNT)),
                alignEnd(formatNumber(row.COMPLAINT_COUNT)),
                customerFollowUpBadge(row),
                escapeHtml(formatUnixTime(row.LATEST_ON)),
                customerStatusBadge(row)
            ]).draw().node();
        });
        table.draw();
    };

    const customerReportRows = () => {
        const search = ($("#customer_report_search").val() || "").toLowerCase().trim();
        const focus = ($("#customer_report_focus").val() || "ALL").toUpperCase();
        const sort = ($("#customer_report_sort").val() || "SALE_DESC").toUpperCase();
        let rows = customerReportRawRows();
        if (focus === "REPEAT") {
            rows = rows.filter(row => parseInt(row.VISIT_COUNT || 0) > 1);
        } else if (focus === "DUE") {
            rows = rows.filter(row => parseFloat(row.OUTSTANDING_TOTAL || 0) > 0);
        } else if (focus === "FEEDBACK") {
            rows = rows.filter(row => parseInt(row.FEEDBACK_COUNT || 0) > 0);
        } else if (focus === "COMPLAINT") {
            rows = rows.filter(row => parseInt(row.COMPLAINT_COUNT || 0) > 0);
        } else if (focus === "FOLLOW_UP") {
            rows = rows.filter(row => parseInt(row.FOLLOW_UP_OPEN || 0) > 0);
        }
        if (search !== "") {
            rows = rows.filter((row) => {
                return [row.NAME, row.PHONE, row.INVOICES.join(" "), row.TABLES.join(" ")].join(" ").toLowerCase().includes(search);
            });
        }
        const avgRating = row => parseInt(row.RATING_COUNT || 0) > 0 ? parseFloat(row.RATING_TOTAL || 0) / parseInt(row.RATING_COUNT || 0) : 999;
        const sorters = {
            SALE_DESC: (first, second) => parseFloat(second.SALE_TOTAL || 0) - parseFloat(first.SALE_TOTAL || 0),
            VISIT_DESC: (first, second) => parseInt(second.VISIT_COUNT || 0) - parseInt(first.VISIT_COUNT || 0),
            DUE_DESC: (first, second) => parseFloat(second.OUTSTANDING_TOTAL || 0) - parseFloat(first.OUTSTANDING_TOTAL || 0),
            RATING_ASC: (first, second) => avgRating(first) - avgRating(second),
            RECENT_DESC: (first, second) => parseInt(second.LATEST_ON || 0) - parseInt(first.LATEST_ON || 0)
        };
        rows.sort(sorters[sort] || sorters.SALE_DESC);
        return rows;
    };

    const customerReportRawRows = () => {
        const map = {};
        (dayClosingReport.INVOICES || []).forEach((row) => {
            const key = customerReportKey(row.CUSTOMER, row.PHONE);
            if (!map[key]) {
                map[key] = blankCustomerReportRow(row.CUSTOMER || "Walk-in Customer", row.PHONE || "");
            }
            map[key].VISIT_COUNT++;
            map[key].SALE_TOTAL += parseFloat(row.GRAND_TOTAL || 0);
            map[key].RECEIPT_TOTAL += parseFloat(row.RECEIPT_TOTAL || 0);
            map[key].OUTSTANDING_TOTAL += parseFloat(row.OUTSTANDING_BALANCE || 0);
            map[key].LATEST_ON = Math.max(parseInt(map[key].LATEST_ON || 0), parseInt(row.LONGDATE || 0));
            map[key].INVOICES.push(row.VCH_NO || "");
            map[key].TABLES.push(row.TABLE_NAME || "");
        });
        feedbackReportRows.forEach((row) => {
            const key = customerReportKey(row.CUSTOMER_NAME, row.CUSTOMER_PHONE);
            if (!map[key]) {
                map[key] = blankCustomerReportRow(row.CUSTOMER_NAME || "Walk-in Customer", row.CUSTOMER_PHONE || "");
            }
            const rating = parseInt(row.RATING || 0);
            map[key].FEEDBACK_COUNT++;
            if (rating > 0) {
                map[key].RATING_TOTAL += rating;
                map[key].RATING_COUNT++;
            }
            if (String(row.FEEDBACK_TYPE || "").toUpperCase() === "COMPLAINT") {
                map[key].COMPLAINT_COUNT++;
            }
            if (parseInt(row.FOLLOW_UP_REQUIRED || 0) > 0 && String(row.FOLLOW_UP_STATUS || "").toUpperCase() !== "CLOSED") {
                map[key].FOLLOW_UP_OPEN++;
            }
            map[key].LATEST_ON = Math.max(parseInt(map[key].LATEST_ON || 0), parseInt(row.CREATE_ON || 0));
            map[key].INVOICES.push(row.VCH_NO || "");
            map[key].TABLES.push(row.TABLE_NAME || "");
        });
        return Object.values(map);
    };

    const blankCustomerReportRow = (name, phone) => ({
        NAME: String(name || "").trim() || "Walk-in Customer",
        PHONE: String(phone || "").trim(),
        VISIT_COUNT: 0,
        SALE_TOTAL: 0,
        RECEIPT_TOTAL: 0,
        OUTSTANDING_TOTAL: 0,
        FEEDBACK_COUNT: 0,
        RATING_TOTAL: 0,
        RATING_COUNT: 0,
        COMPLAINT_COUNT: 0,
        FOLLOW_UP_OPEN: 0,
        LATEST_ON: 0,
        INVOICES: [],
        TABLES: []
    });

    const customerReportKey = (name, phone) => {
        const cleanPhone = String(phone || "").replace(/\D/g, "");
        if (cleanPhone !== "") {
            return "P:" + cleanPhone;
        }
        return "N:" + String(name || "Walk-in Customer").trim().toLowerCase();
    };

    const resetCustomerReportFilters = () => {
        $("#customer_report_search").val("");
        $("#customer_report_focus").val("ALL");
        $("#customer_report_sort").val("SALE_DESC");
        updateCustomerReportTable();
    };

    const customerFollowUpBadge = (row) => {
        if (parseInt(row.FOLLOW_UP_OPEN || 0) > 0) {
            return '<span class="badge bg-warning text-dark">Open</span>';
        }
        return '<span class="badge bg-success">Clear</span>';
    };

    const customerStatusBadge = (row) => {
        if (parseInt(row.COMPLAINT_COUNT || 0) > 0) {
            return '<span class="badge bg-danger">Complaint</span>';
        }
        if (parseFloat(row.OUTSTANDING_TOTAL || 0) > 0) {
            return '<span class="badge bg-warning text-dark">Due</span>';
        }
        if (parseInt(row.VISIT_COUNT || 0) > 1) {
            return '<span class="badge bg-info">Repeat</span>';
        }
        return '<span class="badge bg-success">OK</span>';
    };

    const updateCustomerFeedbackSummary = (summary) => {
        $("#feedback_total_summary").text(parseInt(summary.TOTAL || 0));
        $("#feedback_avg_summary").text(formatNumber(summary.AVG_RATING || 0));
        $("#feedback_complaint_summary").text(parseInt(summary.COMPLAINT_COUNT || 0));
        $("#feedback_followup_summary").text(parseInt(summary.FOLLOW_UP_OPEN || 0));
    };

    const updateCustomerFeedbackReportTable = () => {
        let table = $("#customer_feedback_report_table").DataTable();
        table.clear();
        feedbackReportRows.forEach((row, index) => {
            table.row.add([
                index + 1,
                escapeHtml(formatUnixTime(row.CREATE_ON)),
                escapeHtml(row.VCH_NO || "-"),
                escapeHtml(row.TABLE_NAME || "-"),
                escapeHtml(customerFeedbackName(row)),
                escapeHtml(row.WAITER_NAME || "-"),
                alignEnd(feedbackRatingText(row.RATING)),
                feedbackTypeBadge(row.FEEDBACK_TYPE),
                feedbackFollowUpBadge(row),
                escapeHtml(row.FEEDBACK_NOTE || "-")
            ]).draw().node();
        });
        table.draw();
    };

    const customerFeedbackName = (row) => {
        let name = row.CUSTOMER_NAME || "";
        let phone = row.CUSTOMER_PHONE || "";
        if (name && phone) {
            return name + " / " + phone;
        }
        return name || phone || "-";
    };

    const feedbackRatingText = (rating) => {
        rating = parseInt(rating || 0);
        return rating > 0 ? rating + "/5" : "-";
    };

    const feedbackTypeBadge = (type) => {
        type = (type || "GENERAL").toUpperCase();
        const labels = {GENERAL: "General", COMPLAINT: "Complaint", COMPLIMENT: "Compliment", SUGGESTION: "Suggestion"};
        const classes = {GENERAL: "bg-secondary", COMPLAINT: "bg-danger", COMPLIMENT: "bg-success", SUGGESTION: "bg-info"};
        return `<span class="badge ${classes[type] || classes.GENERAL}">${labels[type] || type}</span>`;
    };

    const feedbackFollowUpBadge = (row) => {
        if (parseInt(row.FOLLOW_UP_REQUIRED || 0) <= 0) {
            return '<span class="badge bg-light text-dark">No</span>';
        }
        let status = (row.FOLLOW_UP_STATUS || "OPEN").toUpperCase();
        const classes = {OPEN: "bg-warning text-dark", CONTACTED: "bg-info", CLOSED: "bg-success"};
        return `<span class="badge ${classes[status] || classes.OPEN}">${status}</span>`;
    };

    const printActionBadge = (action) => {
        action = (action || "PRINT").toUpperCase();
        if (action === "REPRINT") {
            return '<span class="badge bg-warning text-dark">Reprint</span>';
        }
        return '<span class="badge bg-success">Print</span>';
    };

    const riskBadge = (risk) => {
        risk = (risk || "WATCH").toUpperCase();
        if (risk === "HIGH") {
            return '<span class="badge bg-danger">High</span>';
        }
        return '<span class="badge bg-warning text-dark">Watch</span>';
    };

    const expenseModeBadge = (mode) => {
        mode = (mode || "CASH").toUpperCase();
        const labels = {CASH: "Cash", BANK: "Bank", UPI: "UPI", CARD: "Card", WALLET: "Wallet", OTHER: "Other"};
        const classes = {CASH: "bg-success", BANK: "bg-info", UPI: "bg-primary", CARD: "bg-secondary", WALLET: "bg-dark", OTHER: "bg-light text-dark"};
        return `<span class="badge ${classes[mode] || classes.OTHER}">${labels[mode] || mode}</span>`;
    };

    const badgeForPayment = (status) => {
        status = (status || "").toUpperCase();
        if (status === "PAID") {
            return '<span class="badge bg-success">Paid</span>';
        }
        if (status === "PARTIAL") {
            return '<span class="badge bg-warning text-dark">Partial</span>';
        }
        return '<span class="badge bg-danger">Unpaid</span>';
    };

    const alignEnd = (value) => `<div class="text-end">${value || 0}</div>`;
    const formatMoney = (value) => Number(parseFloat(value || 0)).toLocaleString("en-IN", {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const formatNumber = (value) => Number(parseFloat(value || 0)).toLocaleString("en-IN", {minimumFractionDigits: 0, maximumFractionDigits: 2});
    const formatUnixTime = (value) => {
        const timestamp = parseInt(value || 0);
        if (timestamp <= 0) {
            return "-";
        }
        return new Date(timestamp * 1000).toLocaleString("en-IN");
    };
    const formatDateOnly = (value) => {
        const raw = String(value || "");
        if (/^\d{4}-\d{2}-\d{2}/.test(raw)) {
            return raw.substring(0, 10);
        }
        const timestamp = parseInt(value || 0);
        if (timestamp <= 0) {
            return "-";
        }
        return new Date(timestamp * 1000).toLocaleDateString("en-IN");
    };
    const formatDateInput = (value) => {
        const timestamp = parseInt(value || 0);
        if (timestamp <= 0) {
            return "<?= date("Y-m-d") ?>";
        }
        const date = new Date(timestamp * 1000);
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const day = String(date.getDate()).padStart(2, "0");
        return `${date.getFullYear()}-${month}-${day}`;
    };
    const escapeHtml = (value) => $("<div>").text(value || "").html();
</script>
