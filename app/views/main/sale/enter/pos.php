<?php
$tittle = "Sale";
$sub_tittle = "Create New Sale";

$leger = $data["ledger"];
$master = isset($data["master"]) ? $data["master"] : NULL;
$arry = $data["product"];
$vch = $data["vch"];
$ledgerName = Session::getLedgerNameById($vch["PARTY_LEDGER_ID"], $leger);
$ledgerId = $master === NULL ? $vch["PARTY_LEDGER_ID"] : $master["LEDGER_ID"];
$default_date = $master === NULL ? date('d-m-Y') : date('d-m-Y', strtotime($master["LONGDATE"]));
$default_voucher_no = $master === NULL ? "2024-25/1" : $master["VOUCHER_NO"];
$items = $arry;

$categories = [];
$image_enable = TRUE;

foreach ($items as $item) {
    $category = $item['CATEGORY_NAME'] ?: 'Uncategorized'; // Handle empty category names
    $categories[$category][] = $item;
}
?>

<?php require view_path . "/global/pos_header.php"; ?>

<style>
    .tab-wrap {
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    .tabs.owl-carousel.pos-category5 {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .tabs.owl-carousel.pos-category5 li {
        min-height: 80px;
        flex: 0 0 auto;
        text-align: center;
    }
    /* Add this CSS to your stylesheet */
    .product-image {
        height: 200px;
        object-fit: cover;
        object-position: center;
    }

    .pro-img {
        display: block;
        max-height: 200px;
        overflow: hidden;
    }
</style>
<div class="page-wrapper pos-pg-wrapper ms-0">
    <div class="content pos-design p-0">
        <?php require view_path . '/main/sale/enter/gst_readiness_panel.php'; ?>
        <div class="row pos-wrapper">
            <!-- Products -->
            <div class="col-md-12 col-lg-7 col-xl-8 d-flex">
                <div class="pos-categories tabs_wrapper p-0 flex-fill">
                    <div class="content-wrap">
                        <div class="tab-wrap">
                            <ul class="tabs owl-carousel pos-category5">
                                <li id="all" class="active">
                                    <?php if ($image_enable) { ?>
                                        <a href="javascript:void(0);">
                                            <img src="/assets/img/products/pos-product-01.png" alt="Categories">
                                        </a>
                                    <?php } ?>
                                    <h6><a href="javascript:void(0);">All</a></h6>
                                </li>
                                <?php foreach ($categories as $category_name => $category_items): ?>
                                    <li id="<?php echo strtolower(str_replace(' ', '', $category_name)); ?>">

                                        <?php if ($image_enable) { ?>
                                            <a href="javascript:void(0);">
                                                <img src="/assets/img/products/pos-product-08.png" alt="Categories">
                                            </a>
                                        <?php } ?>

                                        <h6><a href="javascript:void(0);"><?php echo $category_name; ?></a></h6>
                                        <p><?php echo count($category_items); ?> Items</p>
                                    </li>  
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="tab-content-wrap">
                            <div class="d-flex align-items-center justify-content-between flex-wrap">
                                <div class="mb-3">
                                    <h5 class="mb-1">Welcome, <?= Session::getUserName() ?></h5>
                                </div>
                                <div class="d-flex align-items-center flex-wrap mb-2 gap-3">
                                    <div class="input-icon-start search-pos position-relative mb-2">
                                        <span class="input-icon-addon">
                                            <i class="ti ti-search"></i>
                                        </span>
                                        <input type="text" class="form-control" id="item_name_search" placeholder="Search Product">
                                    </div>
                                    <?php if (settings::getSetting(settings::ITEM_BARCODE)) { ?>

                                        <div class="input-icon-start search-pos position-relative mb-2">
                                            <span class="input-icon-addon">
                                                <i class="ti ti-search"></i>
                                            </span>
                                            <input type="text" class="form-control" id="item_barcode" placeholder="Barcode">
                                        </div>
                                    <?php } ?>
                                    <?php if (settings::getSetting(settings::SHORT_CODE)) { ?>

                                        <div class="input-icon-start search-pos position-relative mb-2">
                                            <span class="input-icon-addon">
                                                <i class="ti ti-search"></i>
                                            </span>
                                            <input type="text" class="form-control" id="item_sortcode" placeholder="Short Code">
                                        </div>
                                    <?php } ?>
<!--                                    <a href="#" class="btn btn-sm btn-dark mb-2 me-2"><i class="ti ti-tag me-1"></i>View All Brands</a>
<a href="#" class="btn btn-sm btn-primary mb-2"><i class="ti ti-star me-1"></i>Featured</a>-->
                                </div>
                            </div>
                            <div class="pos-products">
                                <div class="tabs_container">
                                    <div class="tab_content active" data-tab="all">
                                        <div class="row g-3">
                                            <?php foreach ($items as $item): ?>
                                                <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
                                                    <div class="product-info card mb-0" id="<?php echo $item['ID']; ?>">
                                                        <?php if ($image_enable) { ?>
                                                            <a href="javascript:void(0);" class="pro-img">
                                                                <img src="<?= $item["IMAGE"] == "" ? "/assets/img/products/pos-product-01.png" : $item["IMAGE"] ?>" 
                                                                     alt="Products" 
                                                                     class="product-image">
                                                                <span><i class="ti ti-circle-check-filled"></i></span>
                                                            </a>
                                                        <?php } ?>
                                                        <h6 class="cat-name"><a href="javascript:void(0);"><?php echo $item['CATEGORY_NAME']; ?></a></h6>
                                                        <h6 class="product-name"><a href="javascript:void(0);"><?php echo $item['ITEM_NAME']; ?></a></h6>
                                                        <div class="d-flex align-items-center justify-content-between price">
                                                            <p class="text-gray-9 mb-0"><?= Session::getCurrencySymble() ?><?= number_format($item['MRP_SU'], 2); ?></p>
                                                            <div class="qty-item m-0">
                                                                <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                                                                <input type="text" class="form-control text-center quantity-badge" name="qty" value="0">
                                                                <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php foreach ($categories as $category_name => $category_items): ?>
                                        <div  class="tab_content" data-tab="<?php echo strtolower(str_replace(' ', '', $category_name)); ?>">
                                            <div class="row g-3">
                                                <?php foreach ($category_items as $item): ?>
                                                    <div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
                                                        <div class="product-info card mb-0" id="<?php echo $item['ID']; ?>">
                                                            <?php if ($image_enable) { ?>
                                                                <a href="javascript:void(0);" class="pro-img">
                                                                    <img src="<?= $item["IMAGE"] == "" ? "/assets/img/products/pos-product-01.png" : $item["IMAGE"] ?>" alt="Products">
                                                                    <span><i class="ti ti-circle-check-filled"></i></span>
                                                                </a>
                                                            <?php } ?>
                                                            <h6 class="cat-name"><a href="javascript:void(0);"><?php echo $item['CATEGORY_NAME']; ?></a></h6>
                                                            <h6 class="product-name"><a href="javascript:void(0);"><?php echo $item['ITEM_NAME']; ?></a></h6>
                                                            <div class="d-flex align-items-center justify-content-between price">
                                                                <p class="text-gray-9 mb-0"><?= Session::getCurrencySymble() ?><?= number_format($item['MRP_SU'], 2); ?></p>
                                                                <div class="qty-item m-0">
                                                                    <a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="minus"><i class="ti ti-minus"></i></a>
                                                                    <input type="text" class="form-control text-center" name="qty" value="0">
                                                                    <a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" data-bs-placement="top" title="plus"><i class="ti ti-plus"></i></a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /Products -->
            <!-- Order Details -->
            <div class="col-md-12 col-lg-5 col-xl-4 ps-0 theiaStickySidebar d-lg-flex" style="height: calc(100vh - 137px)">
                <aside class="product-order-list bg-secondary-transparent flex-fill" style="margin: 0px; padding: 0px; height: 100%">
                    <div class="card">
                        <div class="card-body">
                            <div class="order-head d-flex align-items-center justify-content-between w-100">
                                <div>
                                    <h3>Order List</h3>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge badge-dark fs-10 fw-medium badge-xs" id="voucherNo">2025-26/1</span>
                                    <!--<a class="link-danger fs-16" href="javascript:void(0);"><i class="ti ti-trash-x-filled"></i></a>-->
                                </div>
                            </div>
                            <div class="customer-info block-section">
                                <h5 class="mb-2">Customer Information</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="flex-grow-1">
                                        <select id="ledger_name">
                                        </select>
                                    </div>
                                    <a href="javascript:void(0);" class="btn btn-teal btn-icon fs-20" id="add_ledger_btn"><i class="ti ti-user-plus"></i></a>
<!--                                    <a href="#" class="btn btn-info btn-icon fs-20" data-bs-toggle="modal" data-bs-target="#barcode"><i class="ti ti-scan"></i></a>-->
                                </div>
                                <!--                                <div class="customer-item border border-orange bg-orange-100 d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
                                                                    <div>
                                                                        <h6 class="fs-16 fw-bold mb-1">James Anderson</h6>
                                                                        <div class="d-inline-flex align-items-center gap-2 customer-bonus">
                                                                            <p class="fs-13 d-inline-flex align-items-center gap-1">Bonus :<span class="badge bg-cyan fs-13 fw-bold p-1">148</span> </p>
                                                                            <p class="fs-13 d-inline-flex align-items-center gap-1">Loyality :<span class="badge bg-teal fs-13 fw-bold p-1">$20</span> </p>
                                                                        </div>													
                                                                    </div>
                                                                    <a href="javascript:void(0);" class="btn btn-orange btn-sm">Apply</a>
                                                                    <a href="javascript:void(0);" class="close-icon"><i class="ti ti-x"></i></a>
                                                                </div>-->
                            </div>
                            <div class="product-added block-section">
                                <div class="head-text d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center">
                                        <h5 class="me-2">Order Details</h5>
                                        <div class="badge bg-light text-gray-9 fs-12 fw-semibold py-2 border rounded">Items : <span class="text-teal" id="totalItem">0</span></div>
                                    </div>
                                    <a href="javascript:void(0);" class="d-flex align-items-center clear-icon fs-10 fw-medium">Clear all</a>
                                </div>
                                <div class="product-wrap">
                                    <!--                                    <div class="empty-cart">
                                                                            <div class="fs-24 mb-1">
                                                                                <i class="ti ti-shopping-cart"></i>
                                                                            </div>
                                                                            <p class="fw-bold">No Products Selected</p>
                                                                        </div>-->
                                    <div class="product-list border-0 p-0">
                                        <div class="table-responsive">
                                            <table class="table table-borderless">
                                                <thead>
                                                    <tr>
                                                        <th class="fw-bold bg-light">Item</th>
                                                        <th class="fw-bold bg-light" style="width: 20px">QTY</th>
                                                        <th class="fw-bold bg-light text-end" style="width: 20px">Cost</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="productContainer">

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                            <div class="order-total bg-total bg-white p-0">
                                <h5 class="mb-3">Payment Summary</h5>
                                <table class="table table-responsive table-borderless">
                                    <tr>
                                        <td>Shipping<a href="#" class="ms-3 link-default"  data-bs-toggle="modal" data-bs-target="#shipping-cost"><i class="ti ti-edit"></i></a></td>
                                        <td class="text-gray-9 text-end" id="EXTRA_CHARGE_TEXT"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td>Tax<a href="#" class="ms-3 link-default"  data-bs-toggle="modal" data-bs-target="#order-tax"><i class="ti ti-edit"></i></a></td>
                                        <td class="text-gray-9 text-end" id="TOTAL_TAX_SUM1"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>												
                                        <td><span class="text-danger">Discount</span><a href="#" class="ms-3 link-default"  data-bs-toggle="modal" data-bs-target="#discount"><i class="ti ti-edit"></i></a></td>
                                        <td class="text-danger text-end" id="CASH_DISC_AMOUNT_TEXT"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td><span class="text-danger">Discount Plan</span></td>
                                        <td class="text-danger text-end" id="DISCOUNT_PLAN_TEXT"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td><span class="text-danger">Coupon</span><a href="#" class="ms-3 link-default" data-bs-toggle="modal" data-bs-target="#coupon-code"><i class="ti ti-ticket"></i></a></td>
                                        <td class="text-danger text-end" id="COUPON_DISCOUNT_TEXT"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2" class="pt-2 pb-2">
                                            <div class="border rounded p-2">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="fw-semibold">Loyalty: Available: <span id="LOYALTY_AVAILABLE_POINTS">0</span> pts</span>
                                                    <span class="badge bg-info" id="LOYALTY_STATUS">Not Loaded</span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>												
                                        <td>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" role="switch" id="round" checked>
                                                <label class="form-check-label" for="round">Roundoff</label>
                                            </div>
                                        </td>
                                        <td class="text-gray-9 text-end" id="ROUND_OFF"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td>Sub Total</td>
                                        <td class="text-gray-9 text-end" id="TOTAL_TAXABLE"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold border-top border-dashed">Total Payable</td>
                                        <td class="text-gray-9 fw-bold text-end border-top border-dashed" id="GrandTotalAmount"><?= Session::getCurrencySymble() ?>0.00</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
            <!-- /Order Details -->

        </div>
        <div class="pos-footer bg-white p-3 border-top">
            <div class="d-flex align-items-center justify-content-end flex-wrap gap-2">
                <a href="javascript:void(0);" class="btn btn-orange d-inline-flex align-items-center justify-content-center" id="hold_order_btn"><i  class="ti ti-player-pause me-2"></i>Hold</a>
                <a href="javascript:void(0);" class="btn btn-info d-inline-flex align-items-center justify-content-center"><i  class="ti ti-trash me-2"></i>Void</a>
                <a href="javascript:void(0);" class="btn btn-cyan d-flex align-items-center justify-content-center" id="recived_payment"><i  class="ti ti-cash-banknote me-2"></i>Payment</a>
                <a href="javascript:void(0);" class="btn btn-secondary d-inline-flex align-items-center justify-content-center" id="view_invoice_button"><i class="ti ti-shopping-cart me-2"></i>View Invoice</a>
                <a href="javascript:void(0);" class="btn btn-indigo d-inline-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#reset"><i class="ti ti-reload me-2"></i>Reset</a>
                <a href="javascript:void(0);" class="btn btn-outline-dark d-inline-flex align-items-center justify-content-center" id="btn_kick_drawer" title="Kick Cash Drawer"><i class="ti ti-cash me-1"></i> Drawer</a>
                <a href="javascript:void(0);" class="btn btn-danger d-inline-flex align-items-center justify-content-center" id="print_invoice" title="Print Invoice"><i class="ti ti-printer me-2"></i> Print</a>
                <a href="/setting/printer" target="_blank" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center" title="Printer Settings"><i class="ti ti-settings"></i></a>
                <button class="btn btn-danger d-inline-flex align-items-center justify-content-center" id="GRAND_TOTAL_BTN">0.00</button>
            </div>
        </div>
    </div>
</div>
</div>
<!-- /Main Wrapper -->

<!-- Payment Completed -->
<div class="modal fade modal-default" id="payment-completed" aria-labelledby="payment-completed">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="success-wrap text-center">
                    <form action="pos.html">
                        <div class="icon-success bg-success text-white mb-2">
                            <i class="ti ti-check"></i>
                        </div>
                        <h3 class="mb-2">Payment Completed</h3>
                        <p class="mb-3">Do you want to Print Receipt for the Completed Order</p>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-md btn-secondary" onclick="printInvoice();">Print Receipt<i class="feather-arrow-right-circle icon-me-5"></i></button>
                            <button type="submit" class="btn btn-md btn-primary">Next Order</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Payment Completed -->


<!-- Products -->
<div class="modal fade modal-default pos-modal" id="products" aria-labelledby="products">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <h5 class="me-4">Products</h5>
                </div>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="card bg-light mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
                            <span class="badge bg-dark fs-12">Order ID : #45698</span>
                            <p class="fs-16">Number of Products : 02</p>
                        </div>								
                        <div class="product-wrap h-auto">
                            <div class="product-list bg-white align-items-center justify-content-between">
                                <div class="d-flex align-items-center product-info" data-bs-toggle="modal" data-bs-target="#products">
                                    <a href="javascript:void(0);" class="pro-img">
                                        <img src="/assets/img/products/pos-product-16.png" alt="Products">
                                    </a>
                                    <div class="info">
                                        <h6><a href="javascript:void(0);">Red Nike Laser</a></h6>
                                        <p>Quantity : 04</p>
                                    </div>
                                </div>
                                <p class="text-teal fw-bold">$2000</p>
                            </div>
                            <div class="product-list bg-white align-items-center justify-content-between">
                                <div class="d-flex align-items-center product-info" data-bs-toggle="modal" data-bs-target="#products">
                                    <a href="javascript:void(0);" class="pro-img">
                                        <img src="/assets/img/products/pos-product-17.png" alt="Products">
                                    </a>
                                    <div class="info">
                                        <h6><a href="javascript:void(0);">Iphone 11S</a></h6>
                                        <p>Quantity : 04</p>
                                    </div>
                                </div>
                                <p class="text-teal fw-bold">$3000</p>
                            </div>
                        </div>
                    </div>	
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Products -->
<form id="new_ledger_form">
    <div class="offcanvas offcanvas-start" id="create_ledger_offcanvas">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Add New Customer</h3>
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

<!-- Payment Card  -->
<form id="create_payment_form">
    <div class="offcanvas offcanvas-start" id="create_payment_offcanvas" style="max-width: 650px; width: 100%!important">
        <div class="offcanvas-header d-flex align-items-center justify-content-between bg-dark">
            <div>
                <h3 class="mb-1 text-white">Finalize Sale</h3>
            </div>
            <a href="javascript:void(0);" class="custom-btn-close d-flex align-items-center justify-content-center text-white" data-bs-dismiss="offcanvas"><i class="ti ti-x"></i></a>
        </div>
        <div class="themecard-body offcanvas-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Customer Phone No</label>
                        <div class="input-icon-start position-relative">
                            <input type="text" id="BUYER_PHONE_NO" name="BUYER_PHONE_NO" class="form-control" value="">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Customer Name</label>
                        <div class="input-icon-start position-relative">
                            <input type="text" id="BUYER_NAME" name="BUYER_NAME" class="form-control" value="">
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="Received-Cash mb-3">
                        <label class="form-label">Received Cash <span class="text-danger">*</span></label>
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon text-gray-9">
                                <i class="ti ti-currency-dollar"></i>
                            </span>
                            <input type="text" id="CASH_FROM_CUSTOMER" name="CASH_FROM_CUSTOMER" class="form-control" value="0.00">
                            <input type="hidden" id="RECEIPT_TO_CASH" name="RECEIPT_TO_CASH" value="0"/>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 Received-Bank">
                    <div class=" mb-3">
                        <label class="form-label">Received Bank <span class="text-danger">*</span></label>
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon text-gray-9">
                                <i class="ti ti-currency-dollar"></i>
                            </span>
                            <input type="text" id="RECEIPT_TO_BANK" name="RECEIPT_TO_BANK" class="form-control" value="0.00">
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Gift Card</h6>
                            <span class="badge bg-secondary" id="GIFT_CARD_STATUS">Not Applied</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-7">
                                <label class="form-label">Gift Card Code</label>
                                <div class="input-group">
                                    <input type="text" class="form-control text-uppercase" id="GIFT_CARD_CODE" name="GIFT_CARD_CODE" placeholder="Enter card code">
                                    <button type="button" class="btn btn-outline-primary" id="validate_gift_card_btn"><i class="ti ti-search"></i></button>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Redeem Amount</label>
                                <input type="number" min="0" step="0.01" class="form-control" id="RECEIPT_TO_GIFT_CARD" name="RECEIPT_TO_GIFT_CARD" value="0.00">
                            </div>
                            <div class="col-md-12 small text-muted">
                                Balance: <?= Session::getCurrencySymble() ?><span id="GIFT_CARD_BALANCE">0.00</span>
                                <input type="hidden" id="GIFT_CARD_ID" name="GIFT_CARD_ID" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Customer Loyalty</h6>
                            <span class="badge bg-info" id="PAYMENT_LOYALTY_STATUS">Not Loaded</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label">Redeem Points</label>
                                <input type="number" min="0" step="1" class="form-control" id="REQUESTED_POINTS" value="0" placeholder="Redeem points">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payable After Loyalty</label>
                                <input type="text" class="form-control" id="PAYMENT_LOYALTY_PROJECTED_TOTAL" value="0.00" readonly>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-4 small text-muted">Available: <span id="PAYMENT_LOYALTY_AVAILABLE_POINTS">0</span> pts</div>
                            <div class="col-md-4 small text-muted">Approved: <span id="PAYMENT_LOYALTY_APPROVED_POINTS">0</span> pts</div>
                            <div class="col-md-4 small text-muted">Redeem Value: <?= Session::getCurrencySymble() ?><span id="PAYMENT_LOYALTY_REDEEM_VALUE">0.00</span></div>
                            <div class="col-md-12 small text-muted mt-1">Estimated Earn: <span id="PAYMENT_LOYALTY_EARN_PREVIEW">0</span> pts</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Paying Total <span class="text-danger">*</span></label>
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon text-gray-9">
                                <i class="ti ti-currency-dollar"></i>
                            </span>
                            <input type="text" class="form-control" id="PAYING_GRAND_TOTAL" value="0.00" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Back Cash</label>
                        <div class="input-icon-start position-relative">
                            <span class="input-icon-addon text-gray-9">
                                <i class="ti ti-currency-dollar"></i>
                            </span>
                            <input type="text" id="CASH_TO_CUSTOMER" name="CASH_TO_CUSTOMER" class="form-control" value="0.00" readonly>
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="mb-3">
                        <label class="form-label">Payment Receiver</label>
                        <input type="text" class="form-control" id="RECEIPT_TOTAL" name="RECEIPT_TOTAL" value="0.00" readonly>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="mb-3">
                        <label class="form-label">Staff Note</label>
                        <textarea class="form-control" id="NOTES" name="NOTES" rows="3" placeholder="Type your message"></textarea>
                    </div>
                </div>
            </div>	
        </div>
        <input type="hidden" id="PAYMENT_ID" name="ID" value="0"/>
        <input type="hidden" id="PAYMENT_REQUESTED_POINTS" name="REQUESTED_POINTS" value="0"/>
        <div class="p-3 pt-0">
            <div class="d-flex gap-2">
                <button type="button" data-bs-dismiss="offcanvas" class="btn btn-light w-100" 
                        aria-label="Close Offcanvas">
                    <i class="ti ti-x"></i>Close
                </button>
                <button type="submit" id="submitpaymentbutton" class="btn btn-primary w-100" 
                        aria-label="Submit Selection">
                    <i class="ti ti-check me-1"></i>Submit
                </button>
            </div>
        </div>
    </div>
</form>
<!-- /Payment Card  -->

<!-- Hold -->
<div class="modal fade modal-default pos-modal" id="hold-order" aria-labelledby="hold-order">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Hold order</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="hold_form">
                <div class="modal-body">
                    <div class="bg-light br-10 p-4 text-center mb-3">
                        <h2 class="display-1" id="display_total_amount">0.00</h2>
                    </div>
                    <input class="form-control" type="hidden" name="VCH_STATUS" id="VCH_STATUS" value="HOLD">
                    <p>The current order will be set on hold. You can retreive this order from the pending order button. Providing a reference to it might help you to identify the order more quickly.</p>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="hold_order_button" class="btn btn-md btn-primary">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Hold -->

<!-- Edit Product -->
<div class="modal fade modal-default pos-modal" id="edit-product" aria-labelledby="edit-product">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Product</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos.html">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="mb-3">
                                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" value="Red Nike Laser Show" disabled>
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Product Price <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Tax Type <span class="text-danger">*</span></label>
                                <select class="select">
                                    <option>Exclusive</option>
                                    <option>Inclusive</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Tax <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-percentage"></i>
                                    </span>
                                    <input type="text" class="form-control" value="15">
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Discount Type <span class="text-danger">*</span></label>
                                <select class="select">
                                    <option>Percentage</option>
                                    <option>Early payment discounts</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Discount <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" value="15">
                            </div>
                        </div>
                        <div class="col-lg-6 col-sm-12 col-12">
                            <div class="mb-3">
                                <label class="form-label">Sale Unit <span class="text-danger">*</span></label>
                                <select class="select">
                                    <option>Kilogram</option>
                                    <option>Grams</option>
                                </select>
                            </div>
                        </div>
                    </div>	
                </div>										
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Edit Product -->

<!-- Delete Product -->
<div class="modal fade modal-default" id="delete" aria-labelledby="payment-completed">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="success-wrap text-center">
                    <form action="pos.html">
                        <div class="icon-success bg-danger-transparent text-danger mb-2">
                            <i class="ti ti-trash"></i>
                        </div>
                        <h3 class="mb-2">Are you Sure!</h3>
                        <p class="fs-16 mb-3">The current order will be deleted as no payment has been made so far.
                        </p>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">No, Cancel</button>
                            <button type="submit" class="btn btn-md btn-primary">Yes, Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Delete Product -->

<!-- Reset -->
<div class="modal fade modal-default" id="reset" aria-labelledby="payment-completed">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="success-wrap text-center">
                    <form action="pos.html">
                        <div class="icon-success bg-purple-transparent text-purple mb-2">
                            <i class="ti ti-transition-top"></i>
                        </div>
                        <h3 class="mb-2">Confirm Your Action</h3>
                        <p class="fs-16 mb-3">The current order will be cleared. But not deleted if it's persistent. Would you like to proceed ?</p>
                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">No, Cancel</button>
                            <button type="submit" class="btn btn-md btn-primary">Yes, Proceed</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Reset -->

<!-- Recent Transactions -->
<div class="modal fade pos-modal" id="recent_invoice_modal" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" >Recent Invoices</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="card mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap row-gap-3">
                        <div class="search-set">
                            <div class="search-input">
                                <span class="btn-searchset"><i class="ti ti-search fs-14 feather-search"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table datatable border" id="recent_invoice_table">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Sl No</th>
                                        <th>Customer</th>
                                        <th>Vch No</th>
                                        <th>Vch Date</th>
                                        <th>Amount</th>
                                        <th class="no-sort">Action</th>
                                    </tr>
                                </thead>
                                <tbody>

                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Recent Transactions -->

<!-- Orders -->
<div class="modal fade pos-modal" id="orders" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" >Orders</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="tabs-sets">
                    <ul class="nav nav-tabs" id="myTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="onhold-tab" data-bs-toggle="tab" data-bs-target="#onhold" type="button"   aria-controls="onhold" aria-selected="true" role="tab">Onhold</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="unpaid-tab" data-bs-toggle="tab" data-bs-target="#unpaid" type="button"   aria-controls="unpaid" aria-selected="false" role="tab">Unpaid</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="paid-tab" data-bs-toggle="tab" data-bs-target="#paid" type="button"   aria-controls="paid" aria-selected="false" role="tab">Paid</button>
                        </li>
                    </ul>
                    <div class="tab-content" >
                        <div class="tab-pane fade show active" id="onhold" role="tabpanel" aria-labelledby="onhold-tab">
                            <div class="input-icon-start pos-search position-relative mb-3">
                                <span class="input-icon-addon">
                                    <i class="ti ti-search"></i>
                                </span>
                                <input type="text" class="form-control" placeholder="Search Product">
                            </div>
                            <div class="order-body">
                                <div class="card bg-light mb-3">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #45698</span>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $900</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Botsford</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 24 Dec 2024 13:39:11</p>
                                            </div>
                                        </div>
                                        <div class="bg-info-transparent p-1 rounded text-center my-3">
                                            <p class="text-info fw-medium">Customer need to recheck the product once</p>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                                            <a href="javascript:void(0);" class="btn btn-md btn-orange">Open Order</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-teal" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#products">View Products</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-indigo">Print</a>
                                        </div>
                                    </div>	
                                </div>
                                <div class="card bg-light mb-0">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #666659</span>
                                        <div class="mb-3">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                    <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $900</p>
                                                </div>
                                                <div class="col-md-6">
                                                    <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Botsford</p>
                                                    <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 24 Dec 2024 13:39:11</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="unpaid" role="tabpanel" >
                            <div class="input-icon-start pos-search position-relative mb-3">
                                <span class="input-icon-addon">
                                    <i class="ti ti-search"></i>
                                </span>
                                <input type="text" class="form-control" placeholder="Search Product">
                            </div>
                            <div class="order-body">
                                <div class="card bg-light mb-3">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #45698</span>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $900</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Anastasia</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 24 Dec 2024 13:39:11</p>
                                            </div>
                                        </div>
                                        <div class="bg-info-transparent p-1 rounded text-center my-3">
                                            <p class="text-info fw-medium">Customer need to recheck the product once</p>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                                            <a href="javascript:void(0);" class="btn btn-md btn-orange">Open Order</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-teal" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#products">View Products</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-indigo">Print</a>
                                        </div>
                                    </div>	
                                </div>
                                <div class="card bg-light mb-0">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #666659</span>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $900</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Lucia</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 24 Dec 2024 13:39:11</p>
                                            </div>
                                        </div>
                                    </div>	
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="paid" role="tabpanel" >
                            <div class="input-icon-start pos-search position-relative mb-3">
                                <span class="input-icon-addon">
                                    <i class="ti ti-search"></i>
                                </span>
                                <input type="text" class="form-control" placeholder="Search Product">
                            </div>
                            <div class="order-body">
                                <div class="card bg-light mb-3">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #45698</span>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $1000</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Hugo</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 24 Dec 2024 13:39:11</p>
                                            </div>
                                        </div>
                                        <div class="bg-info-transparent p-1 rounded text-center my-3">
                                            <p class="text-info fw-medium">Customer need to recheck the product once</p>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-center flex-wrap gap-2">
                                            <a href="javascript:void(0);" class="btn btn-md btn-orange">Open Order</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-teal" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#products">View Products</a>
                                            <a href="javascript:void(0);" class="btn btn-md btn-indigo">Print</a>
                                        </div>
                                    </div>	
                                </div>
                                <div class="card bg-light mb-0">
                                    <div class="card-body">
                                        <span class="badge bg-dark fs-12 mb-2">Order ID : #666659</span>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Cashier :</span> admin</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Total :</span> $9100</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="fs-15 mb-1"><span class="fs-14 fw-bold text-gray-9">Customer :</span>  Antonio</p>
                                                <p class="fs-15"><span class="fs-14 fw-bold text-gray-9">Date :</span> 23 Dec 2024 13:39:11</p>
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
    </div>
</div>
<!-- /Orders -->

<!-- Scan -->
<div class="modal fade modal-default" id="scan-payment">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
                <div class="success-wrap scan-wrap text-center">
                    <h5><span class="text-gray-6">Amount to Pay :</span> $150</h5>
                    <div class="scan-img">
                        <img src="/assets/img/icons/scan-img.svg" alt="img">
                    </div>
                    <p class="mb-3">Scan your Phone or UPI App to Complete the payment</p>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Scan -->

<!-- Order Tax -->
<div class="modal fade modal-default" id="order-tax">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Tax</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos.html">
                <div class="modal-body pb-1">
                    <div class="mb-3">
                        <label class="form-label">Order Tax <span class="text-danger">*</span></label>
                        <select class="select">
                            <option>Select</option>
                            <option>No Tax</option>
                            <option>@10</option>
                            <option>@15</option>
                            <option>VAT</option>
                            <option>SLTAX</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Order Tax -->

<!-- Shipping Cost -->
<div class="modal fade modal-default" id="shipping-cost">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Shipping Cost</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="extra_charged_form">
                <div class="modal-body pb-1">
                    <div class="mb-3">
                        <label class="form-label">Shipping Cost <span class="text-danger">*</span></label>
                        <input id="EXTRA_CHARGE_ID" name="ID" value="" type="hidden">
                        <input id="EXTRA_CHARGE_HEAD" name="EXTRA_CHARGE_HEAD" value="Extra Charged" type="hidden">
                        <input type="text" id="EXTRA_CHARGE" name="EXTRA_CHARGE" class="form-control">
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Shipping Cost -->

<!-- Coupon Code -->
<div class="modal fade modal-default" id="coupon-code">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Coupon Code</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="coupon_form">
                <div class="modal-body pb-1">
                    <div class="mb-3">
                        <label class="form-label">Coupon Code <span class="text-danger">*</span></label>
                        <input type="hidden" id="COUPON_ID" name="ID" value="0">
                        <input type="text" class="form-control text-uppercase" id="COUPON_CODE" name="COUPON_CODE" placeholder="Enter coupon code">
                    </div>
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Applied Code</span>
                            <strong id="APPLIED_COUPON_CODE">None</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Coupon Discount</span>
                            <strong><?= Session::getCurrencySymble() ?><span id="APPLIED_COUPON_DISCOUNT">0.00</span></strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-light" id="remove_coupon_btn">Remove</button>
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-md btn-primary" id="apply_coupon_btn">Apply</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Coupon Code -->

<!-- Discount -->
<div class="modal fade modal-default" id="discount">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Discount </h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form id="discountp_form">
                <div class="modal-body pb-1">
                    <div class="mb-3">
                        <label class="form-label">% <span class="text-danger">*</span></label>
                        <input id="CASH_DISC_PERCENTAGE_ID" name="ID" value="" type="hidden">
                        <input type="text" id="CASH_DISC_PERCENTAGE" name="CASH_DISC_PERCENTAGE" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="text" id="CASH_DISC_AMOUNT" name="CASH_DISC_AMOUNT" class="form-control">
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end flex-wrap gap-2">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Discount -->

<!-- Cash Payment -->
<div class="modal fade modal-default" id="cash-payment" aria-labelledby="payment-completed">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="success-wrap">
                    <div class="text-center">
                        <div class="icon-success bg-success text-white mb-2">
                            <i class="ti ti-check"></i>
                        </div>
                        <h3 class="mb-2">Congratulations, Sale Completed</h3>
                        <div class="p-2 d-flex align-items-center justify-content-center gap-2 flex-wrap mb-3">
                            <p class="fs-13 fw-medium pe-2 border-end mb-0">Bill Amount : <span class="text-gray-9">$150</span></p>
                            <p class="fs-13 fw-medium pe-2 border-end mb-0">Total Paid : <span class="text-gray-9">$200</span></p>
                            <p class="fs-13 fw-medium mb-0">Change : <span class="text-gray-9">$50</span></p>
                        </div>
                    </div>
                    <div class="bg-success-transparent p-2 mb-3 br-5 border-start border-success d-flex align-items-center">
                        <span class="avatar avatar-sm bg-success rounded-circle flex-shrink-0 fs-16 me-2">
                            <i class="ti ti-mail-opened"></i>
                        </span>
                        <p class="fs-13 fw-medium text-gray-9">A receipt of this transaction will be sent to the registered info@customer@example.com</p>
                    </div>
                    <div class="resend-form mb-3">
                        <input type="text" class="form-control" value="infocustomer@example.com">
                        <button type="submit" class="btn btn-primary btn-xs">Resend Email</button>
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-md btn-light flex-fill" onclick="printInvoice();"><i class="ti ti-printer me-1"></i>Print Receipt</button>
                        <button type="button" class="btn btn-md btn-teal flex-fill"><i class="ti ti-gift me-1"></i>Gift Receipt</button>			
                        <a href="#" class="btn btn-md btn-dark flex-fill"><i class="ti ti-shopping-cart me-1"></i>Next Order</a>								
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Cash Payment -->

<!-- Card Payment -->
<div class="modal fade modal-default" id="card-payment">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="success-wrap">
                    <div class="text-center">
                        <div class="icon-success bg-success text-white mb-2">
                            <i class="ti ti-check"></i>
                        </div>
                        <h3 class="mb-2">Congratulations, Sale Completed</h3>
                        <div class="p-2 text-center mb-3">
                            <p class="fs-13 fw-medium">Bill Amount : <span class="text-gray-9">$150</span></p>
                        </div>
                    </div>
                    <div class="bg-success-transparent p-2 mb-3 br-5 border-start border-success d-flex align-items-center">
                        <span class="avatar avatar-sm bg-success rounded-circle flex-shrink-0 fs-16 me-2">
                            <i class="ti ti-mail-opened"></i>
                        </span>
                        <p class="fs-13 fw-medium text-gray-9">A receipt of this transaction will be sent to the registered info@customer@example.com</p>
                    </div>
                    <div class="resend-form mb-3">
                        <input type="text" class="form-control" value="infocustomer@example.com">
                        <button type="submit" class="btn btn-primary btn-xs">Resend Email</button>
                    </div>
                    <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                        <button type="button" class="btn btn-md btn-light flex-fill" onclick="printInvoice();"><i class="ti ti-printer me-1"></i>Print Receipt</button>
                        <button type="button" class="btn btn-md btn-teal flex-fill"><i class="ti ti-gift me-1"></i>Gift Receipt</button>			
                        <a href="#" class="btn btn-md btn-dark flex-fill"><i class="ti ti-shopping-cart me-1"></i>Next Order</a>								
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Card Payment -->

<!-- Active Gift Card -->
<div class="modal fade pos-modal" id="gift-payment" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pay By Gift Card</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body pb-1">
                <div class="mb-3">
                    <img src="/assets/img/icons/gift-card.svg" alt="img">
                </div>
                <div class="resend-form mb-3">
                    <input type="text" class="form-control" placeholder="Scan Barcode / Enter Number">
                    <button type="submit" class="btn btn-primary btn-xs" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#redeem-value">Check</button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Active Gift Card -->

<!-- Redeem Value -->
<div class="modal fade pos-modal" id="redeem-value" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Redeem Value</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos.html">
                <div class="modal-body">
                    <div class="bg-info-transparent p-2 br-8 mb-3">
                        <p class="text-info">Balance isn’t enough to pay, you can still make a partial payment</p>
                    </div>
                    <div class="card bg-light shadow-none text-center">
                        <div class="card-body">
                            <p class="text-gray-5 mb-1">Gift Card Number</p>
                            <h2 class="display-1">5698</h2>
                        </div>
                    </div>
                    <div class="bg-danger-transparent p-2 mb-3 br-5 border-start border-danger d-flex align-items-center">
                        <span class="avatar avatar-sm bg-danger rounded-circle fs-16 me-2">
                            <i class="ti ti-gift"></i>
                        </span>
                        <p class="fs-16 text-gray-9">Available gift card balance : $45.56</p>
                    </div>
                    <div>
                        <input type="text" class="form-control" placeholder="Enter Bill Amount">
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-md btn-primary">Make Partial Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Redeem Value -->

<!-- Redeem Value -->
<div class="modal fade pos-modal" id="redeem-fullpayment" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Redeem Value</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos.html">
                <div class="modal-body">
                    <div class="card bg-light shadow-none text-center">
                        <div class="card-body">
                            <p class="text-gray-5 mb-1">Gift Card Number</p>
                            <h2 class="display-1">5698</h2>
                        </div>
                    </div>
                    <div class="bg-success-transparent p-2 mb-3 br-5 border-start border-success">
                        <span class="avatar avatar-sm bg-success rounded-circle fs-16 me-2">
                            <i class="ti ti-gift"></i>
                        </span>
                        <p class="fs-16 text-gray-9">Available gift card balance : $45.56</p>
                    </div>
                    <div>
                        <input type="text" class="form-control" placeholder="Enter Bill Amount">
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-md btn-primary">Make  Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Redeem Value -->

<!-- Split Payment -->
<div class="modal fade pos-modal" id="split-payment" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Split Payment</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos.html">
                <div class="modal-body">
                    <div class="additem-info">
                        <div class="bg-light p-3 add-info">
                            <div class="row align-items-center g-2">
                                <div class="col-lg-2">
                                    <h6 class="fs-14 fw-semibold">Payment 2</h6>
                                </div>
                                <div class="col-lg-4">
                                    <select class="select">
                                        <option>Cash</option>
                                        <option>Card</option>
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <input type="text" class="form-control" placeholder="Enter Amount">
                                </div>
                                <div class="col-lg-2">
                                    <button class="btn btn-dark w-100">Charge</button>
                                </div>
                            </div>
                        </div>
                        <div class="bg-light p-3 add-info">
                            <div class="row align-items-center g-2">
                                <div class="col-lg-2">
                                    <h6 class="fs-14 fw-semibold">Payment 2</h6>
                                </div>
                                <div class="col-lg-4">
                                    <select class="select">
                                        <option>Cash</option>
                                        <option>Card</option>
                                    </select>
                                </div>
                                <div class="col-lg-4">
                                    <input type="text" class="form-control" placeholder="Enter Amount">
                                </div>
                                <div class="col-lg-2">
                                    <button class="btn btn-dark w-100">Charge</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <a href="#" class="btn btn-primary btn-md add-item">Add More</a>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                    <button type="button" class="btn btn-md btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" class="btn btn-md btn-primary" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#cash-payment">Complete Sale</a>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Split Payment -->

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

<!-- Payment Cheque -->
<div class="modal fade modal-default" id="payment-cheque">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Finalize Sale</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos-4.html">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Received Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Paying Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="change-item mb-3">
                                <label class="form-label">Change</label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="0.00">
                                </div>
                            </div>
                            <div class="point-item mb-3">
                                <label class="form-label">Balance Point</label>
                                <input type="text" class="form-control" value="200">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="select select-payment">
                                    <option value="credit">Credit Card</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque" selected>Cheque</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="points">Points</option>
                                </select>
                            </div>
                            <div class="quick-cash payment-content bg-light  mb-3">
                                <div class="d-flex align-items-center flex-wra gap-4">
                                    <h5 class="text-nowrap">Quick Cash</h5>
                                    <div class="d-flex align-items-center flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash21" checked>
                                            <label class="btn btn-white" for="cash21">10</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash22">
                                            <label class="btn btn-white" for="cash22">20</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash23">
                                            <label class="btn btn-white" for="cash23">50</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash24">
                                            <label class="btn btn-white" for="cash24">100</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash25">
                                            <label class="btn btn-white" for="cash25">500</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash26">
                                            <label class="btn btn-white" for="cash26">1000</label>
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
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Receiver</label>
                                <input type="text" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Sale Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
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
                    <button type="submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Payment Cheque -->

<!--  Payment Deposit -->
<div class="modal fade modal-default" id="payment-deposit">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Finalize Sale</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos-4.html">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Received Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Paying Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="change-item mb-3">
                                <label class="form-label">Change</label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="0.00">
                                </div>
                            </div>
                            <div class="point-item mb-3">
                                <label class="form-label">Balance Point</label>
                                <input type="text" class="form-control" value="200">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="select select-payment">
                                    <option value="credit">Credit Card</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="deposit" selected>Deposit</option>
                                    <option value="points">Points</option>
                                </select>
                            </div>
                            <div class="quick-cash payment-content bg-light  mb-3">
                                <div class="d-flex align-items-center flex-wra gap-4">
                                    <h5 class="text-nowrap">Quick Cash</h5>
                                    <div class="d-flex align-items-center flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash31" checked>
                                            <label class="btn btn-white" for="cash31">10</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash32">
                                            <label class="btn btn-white" for="cash32">20</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash33">
                                            <label class="btn btn-white" for="cash33">50</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash34">
                                            <label class="btn btn-white" for="cash34">100</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash35">
                                            <label class="btn btn-white" for="cash35">500</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash36">
                                            <label class="btn btn-white" for="cash36">1000</label>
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
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Receiver</label>
                                <input type="text" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Sale Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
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
                    <button type="submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Payment Deposit -->

<!-- Payment Point -->
<div class="modal fade modal-default" id="payment-points">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Finalize Sale</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form action="pos-4.html">
                <div class="modal-body pb-1">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Received Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Paying Amount <span class="text-danger">*</span></label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="1800">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="change-item mb-3">
                                <label class="form-label">Change</label>
                                <div class="input-icon-start position-relative">
                                    <span class="input-icon-addon text-gray-9">
                                        <i class="ti ti-currency-dollar"></i>
                                    </span>
                                    <input type="text" class="form-control" value="0.00">
                                </div>
                            </div>
                            <div class="point-item mb-3">
                                <label class="form-label">Balance Point</label>
                                <input type="text" class="form-control" value="200">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Type <span class="text-danger">*</span></label>
                                <select class="select select-payment">
                                    <option value="credit">Credit Card</option>
                                    <option value="cash">Cash</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="deposit">Deposit</option>
                                    <option value="points" selected>Points</option>
                                </select>
                            </div>
                            <div class="quick-cash payment-content bg-light  mb-3">
                                <div class="d-flex align-items-center flex-wra gap-4">
                                    <h5 class="text-nowrap">Quick Cash</h5>
                                    <div class="d-flex align-items-center flex-wrap gap-3">
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash41" checked>
                                            <label class="btn btn-white" for="cash41">10</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash42">
                                            <label class="btn btn-white" for="cash42">20</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash43">
                                            <label class="btn btn-white" for="cash43">50</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash44">
                                            <label class="btn btn-white" for="cash44">100</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash45">
                                            <label class="btn btn-white" for="cash45">500</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" class="btn-check" name="cash" id="cash46">
                                            <label class="btn btn-white" for="cash46">1000</label>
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
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Receiver</label>
                                <input type="text" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Payment Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label">Sale Note</label>
                                <textarea class="form-control" rows="3" placeholder="Type your message"></textarea>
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
                    <button type="submit" class="btn btn-md btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Payment Point -->

<!-- Calculator -->
<div class="modal fade pos-modal" id="calculator" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="calculator-wrap">
                    <div class="p-3">
                        <div class="d-flex align-items-center">
                            <h3>Calculator</h3>
                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">×</span>
                            </button>
                        </div>							
                        <div>
                            <input class="input" type="text" placeholder="0" readonly>
                        </div>
                    </div>
                    <div class="calculator-body d-flex justify-content-between">
                        <div class="text-center">
                            <button class="btn btn-clear" onclick="clr()">C</button>
                            <button class="btn btn-number" onclick="dis('7')">7</button>
                            <button class="btn btn-number" onclick="dis('4')">4</button>
                            <button class="btn btn-number" onclick="dis('1')">1</button>
                            <button class="btn btn-number" onclick="dis(',')">,</button>
                        </div>
                        <div class="text-center">
                            <button class="btn btn-expression" onclick="dis('/')">÷</button>
                            <button class="btn btn-number" onclick="dis('8')">8</button>
                            <button class="btn btn-number" onclick="dis('5')">5</button>
                            <button class="btn btn-number" onclick="dis('2')">2</button>
                            <button class="btn btn-number" onclick="dis('0')">0</button>									
                        </div>
                        <div class="text-center">
                            <button class="btn btn-expression" onclick="dis('%')">%</button>
                            <button class="btn btn-number" onclick="dis('9')">9</button>
                            <button class="btn btn-number" onclick="dis('6')">6</button>
                            <button class="btn btn-number" onclick="dis('3')">3</button>
                            <button class="btn btn-number" onclick="dis('.')">.</button>									
                        </div>
                        <div class="text-center">
                            <button class="btn btn-clear" onclick="back()"><i class="ti ti-backspace"></i></button>
                            <button class="btn btn-expression" onclick="dis('*')">x</button>
                            <button class="btn btn-expression" onclick="dis('-')">-</button>
                            <button class="btn btn-expression" onclick="dis('+')">+</button>
                            <button class="btn btn-clear" onclick="solve()">=</button>									
                        </div>
                    </div>							
                </div>
            </div>
        </div>
    </div>
</div>
<!-- /Calculator -->

<!-- Cash Register Details -->
<div class="modal fade pos-modal" id="cash-register" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cash Register Details</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-striped border">
                        <tr>
                            <td>Cash in Hand</td>
                            <td class="text-gray-9 fw-medium text-end">$45689</td>
                        </tr>
                        <tr>
                            <td>Total Sale Amount</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$566867.97</td>
                        </tr>
                        <tr>
                            <td>Cash Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Total Sale Return</td>
                            <td class="text-gray-9 fw-medium text-end">$1959</td>
                        </tr>
                        <tr>
                            <td>Total Expense</td>
                            <td class="text-gray-9 fw-medium text-end">$0</td>
                        </tr>
                        <tr>
                            <td class="text-gray-9 fw-bold bg-secondary-transparent">Total Cash</td>
                            <td class="text-gray-9 fw-bold text-end bg-secondary-transparent">$587130.97</td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                <button type="button" class="btn btn-md btn-primary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
<!-- /Cash Register Details -->

<!-- Today's Sale -->
<div class="modal fade pos-modal" id="today-sale" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Today's Sale</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-striped border">
                        <tr>
                            <td>Total Sale Amount</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Cash Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Credit Card Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$1959</td>
                        </tr>
                        <tr>
                            <td>Cheque Payment:</td>
                            <td class="text-gray-9 fw-medium text-end">$0</td>
                        </tr>
                        <tr>
                            <td>Deposit Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Points Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Gift Card Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Scan & Pay</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Pay Later</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Total Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Sale Return</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Expense:</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td class="text-gray-9 fw-bold bg-secondary-transparent">Total Cash</td>
                            <td class="text-gray-9 fw-bold text-end bg-secondary-transparent">$587130.97</td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                <button type="button" class="btn btn-md btn-primary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
<!-- /Today's Sale -->

<!-- Today's Profit -->
<div class="modal fade pos-modal" id="today-profit" tabindex="-1"  aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Today's Profit</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row justify-content-center g-3 mb-3">
                    <div class="col-lg-4 col-md-6 d-flex">
                        <div class="border border-success bg-success-transparent br-8 p-3 flex-fill">
                            <p class="fs-16 text-gray-9 mb-1">Total Sale</p>
                            <h3 class="text-success">$89954</h3>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 d-flex">
                        <div class="border border-danger bg-danger-transparent br-8 p-3 flex-fill">
                            <p class="fs-16 text-gray-9 mb-1">Expense</p>
                            <h3 class="text-danger">$89954</h3>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 d-flex">
                        <div class="border border-info bg-info-transparent br-8 p-3 flex-fill">
                            <p class="fs-16 text-gray-9 mb-1">Total Profit	</p>
                            <h3 class="text-info">$2145</h3>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped border">
                        <tr>
                            <td>Product Revenue</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Product Cost</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Expense</td>
                            <td class="text-gray-9 fw-medium text-end">$1959</td>
                        </tr>
                        <tr>
                            <td>Total Stock Adjustment</td>
                            <td class="text-gray-9 fw-medium text-end">$0</td>
                        </tr>
                        <tr>
                            <td>Deposit Payment</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Purchase Shipping Cost</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Total Sell Discount</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Sell Return</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Closing Stock</td>
                            <td class="text-gray-9 fw-medium text-end">$3355.84</td>
                        </tr>
                        <tr>
                            <td>Total Sales</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Sale Return</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td>Total Expense</td>
                            <td class="text-gray-9 fw-medium text-end">$565597.88</td>
                        </tr>
                        <tr>
                            <td class="text-gray-9 fw-bold bg-secondary-transparent">Total Cash</td>
                            <td class="text-gray-9 fw-bold text-end bg-secondary-transparent">$587130.97</td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-end gap-2 flex-wrap">
                <button type="button" class="btn btn-md btn-primary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>
<!-- /Today's Profit -->

<!-- jQuery -->
<script src="/assets/js/jquery-3.7.1.min.js"></script>

<!-- Feather Icon JS -->
<script src="/assets/js/feather.min.js"></script>

<!-- Slimscroll JS -->
<script src="/assets/js/jquery.slimscroll.min.js"></script>

<!-- Bootstrap Core JS -->
<script src="/assets/js/bootstrap.bundle.min.js"></script>

<!-- Chart JS -->
<script src="/assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="/assets/plugins/apexchart/chart-data.js"></script>

<!-- Datatable JS -->
<script src="/assets/js/jquery.dataTables.min.js"></script>
<script src="/assets/js/dataTables.bootstrap5.min.js"></script>

<!-- Daterangepikcer JS -->
<script src="/assets/js/moment.min.js"></script>
<script src="/assets/plugins/daterangepicker/daterangepicker.js"></script>

<!-- Owl JS -->
<script src="/assets/plugins/owlcarousel/owl.carousel.min.js"></script>
<!-- Sweetalert 2 -->
<script src="/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="/assets/plugins/sweetalert/sweetalerts.min.js"></script>
<!-- Select2 JS -->
<script src="/assets/plugins/select2/js/select2.min.js"></script>

<!-- Sticky-sidebar -->
<script src="/assets/plugins/theia-sticky-sidebar/ResizeSensor.js"></script>
<script src="/assets/plugins/theia-sticky-sidebar/theia-sticky-sidebar.js"></script>

<!-- Color Picker JS -->
<script src="/assets/plugins/@simonwep/pickr/pickr.es5.min.js"></script>

<!-- Custom JS -->
<script src="/assets/js/toastr.min.js"></script>
<script src="/assets/js/theme-colorpicker.js"></script>
<script src="/assets/js/calculator.js"></script>
<script src="/assets/js/selectize.min.js"></script>
<script src="/assets/js/script.js"></script>
<!-- Native Thermal Printer Engine (Zero 3rd-Party Apps: WebUSB, WebBluetooth, WebSerial Direct) -->
<script src="/assets/js/printer/EscPosBuilder.js?v=3.6"></script>
<script src="/assets/js/printer/drivers/WebUsbDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebBluetoothDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/WebSerialDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/NetworkSocketDriver.js?v=3.2"></script>
<script src="/assets/js/printer/drivers/LocalAgentDriver.js?v=3.5"></script>
<script src="/assets/js/printer/NativePrinter.js?v=3.9"></script>
<script>
                                let timeoutId;
                                let vch_setup = <?= json_encode($vch) ?>;
                                let master = <?= json_encode($master) ?>;
                                let ledger_id = <?= $ledgerId > 0 ? $ledgerId : 1 ?>;
                                let inclusive = true;
                                let selectizeLedgerName;
                                let selectizeItemNameSearch;
                                let ledgerMasterList = [];
                                let searchItemMasterList = <?= json_encode($arry) ?>;
                                var ledgerName = 'Walk In Customer';
                                <?php
                                $posComData = Session::getCompany();
                                $posComData = is_array($posComData) ? $posComData : [];
                                $posComName = isset($posComData['COMPANY_NAME']) ? $posComData['COMPANY_NAME'] : Session::getCompanyName();
                                $posComAddr = isset($posComData['ADDRESS']) ? $posComData['ADDRESS'] : (method_exists('Session', 'getCompanyAddress') ? Session::getCompanyAddress() : '');
                                $posComPhone = isset($posComData['PHONE']) ? $posComData['PHONE'] : (isset($posComData['MOBILE']) ? $posComData['MOBILE'] : (method_exists('Session', 'getCompanyPhone') ? Session::getCompanyPhone() : ''));
                                $posComGst = isset($posComData['GSTIN']) ? $posComData['GSTIN'] : (isset($posComData['GST_NO']) ? $posComData['GST_NO'] : (method_exists('Session', 'getCompanyGstNo') ? Session::getCompanyGstNo() : ''));
                                $posComUpi = (class_exists('invoice_settings') && defined('invoice_settings::UPI_ID')) ? invoice_settings::getSetting(invoice_settings::UPI_ID) : '';
                                ?>
                                window.POS_COMPANY_DATA = {
                                    COMPANY_NAME: <?= json_encode($posComName ?: 'BHARAT STORE') ?>,
                                    COMPANY_LOGO: <?= json_encode(system_settings::getSetting(system_settings::COMPANY_LOGO), JSON_HEX_TAG) ?>,
                                    ADDRESS: <?= json_encode($posComAddr) ?>,
                                    PHONE: <?= json_encode($posComPhone) ?>,
                                    GSTIN: <?= json_encode($posComGst) ?>,
                                    UPI_ID: <?= json_encode($posComUpi) ?>
                                };
                                var masterId, masterId_uuid, voucherNo, vch_type, longdate;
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
                                discount_plan_discount = 0;
                                discount_plan_name = "";
                                coupon_discount = 0;
                                coupon_code = "";
                                discount_amount = 0;
                                discount_precentage = 0;
                                TOTAL_AMOUNT_SUM = 0;
                                ITEM_TOTAL_EXCL_TAX_SUM = 0;
                                grand_total = 0;
                                cash_payment = 0;
                                bank_payment = 0;
                                requested_loyalty_points = 0;
                                loyalty_redeem_value = 0;
                                loyalty_available_points = 0;
                                loyalty_approved_points = 0;
                                loyalty_settings = null;
                                loyalty_tier = "NEW";
                                var offset = 0;
                                limit = 100;
                                isLoading = true;
                                ioType = "O";
                                category = "";
                                itemCurrency = "<?= Session::getCurrencySymble() ?>";
                                conversionRate = "<?= Session::getCurrency_Conversion() ?>";
                                $(document).ready(async () => {
                                    setupFormKeyEvents("#item_add_form", "#submitbutton");
                                    setupFormKeyEvents("#new_ledger_form", "#submitledgerbutton");
                                    setupFormKeyEvents("#recept", "#rSubmit");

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
                                    load_ledger_master_list();
                                    loadLoyaltyCustomerState();
                                    $(document).on("click", "#create_customer_btn", () => {
                                        $("#new_ledger_form")[0].reset();
                                        $("#create_customer").modal("show");
                                    });
                                    submit_new_ledger_form();
                                    //   enableItemSearch('#item_name_search', '#search_result', searchItemMasterList);
                                    enableItemSearch('#item_name_search', '.product-info');
                                    $("#print_invoice").on("click", function () {
                                        printInvoice();
                                    });
                                    $("#btn_kick_drawer").on("click", function () {
                                        if (window.NativePrinter) {
                                            NativePrinter.kickCashDrawer().then(() => {
                                                toastr.info("Cash drawer kick pulse sent", "Drawer");
                                            }).catch(err => {
                                                toastr.error(err.message || err, "Drawer Error");
                                            });
                                        }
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
                                        let basePrice = parseFloat($("#PRICE").val()) || PRICE;
                                        TREAD_DISC_PERCENTAGE = parseFloat($(this).val() === "" ? 0 : $(this).val());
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
                                        let amount = parseFloat($(this).val() === "" ? 0 : $(this).val());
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
                                    set_master_data();
                                    await load_invoice_item_list();
                                    await submit_invoice_item_form();
                                    delete_invoice_item();
                                    new_ledger_create_from_open();
                                    Extra_Details();
                                    shipping_details();
                                    shipping_Submit();
                                    extra_Submit();
                                    update_status();
                                    Reciept();
                                    bindCouponForm();
                                    updateCashAndTotal();
                                    updateClock(); // initial
                                    initializeProductCardEvents();
                                    setInterval(updateClock, 1000); // update every second

                                    $("#hold_order_btn").on("click", () => {
                                        if (master) {
                                            $("#hold-order").modal("show");
                                            $("#display_total_amount").text(parseFloat(master.GRAND_TOTAL).toFixed(2));
                                            $("#HOLD_ID").val(master.ID);
                                        }
                                    });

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
//
//                                    $('.product-info').on('click', function (e) {
//                                        e.preventDefault();
//                                        var product_id = $(this).attr("id");
//
//                                        var foundItem = searchItemMasterList.find(function (item) {
//                                            return item.ID === product_id;
//                                        });
//
//
//                                        if (foundItem) {
//                                            console.log(foundItem);
//
//
//                                            initItemData(foundItem);
//                                            QNTY = 1;
//                                            DEFAULT_SALE_UNIT = foundItem.ALT_UNIT;
//                                            DEFAULT_SALE_UNIT = foundItem.ALT_UNIT;
//                                            QNTY_UNIT = foundItem.ALT_UNIT;
//
//                                            if (inclusive) {
//                                                PRICE = DEFAULT_SALE_UNIT === ALT_UNIT ? foundItem.PRICE_WITH_TAX_SU
//                                                        : foundItem.PRICE_WITH_TAX;
//                                            } else {
//                                                PRICE = DEFAULT_SALE_UNIT === ALT_UNIT ? foundItem.PRICE_WITHOUT_TAX_SU
//                                                        : foundItem.PRICE_WITHOUT_TAX;
//                                            }
//                                            Calclute();
//                                            processItemCode(product_id);
//                                        }
//
//
//                                    });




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
                                        } catch (error) {
                                            console.error("Error processing item:", error);
                                            toastr.error("An error occurred while processing the item", "Error");
                                        }
                                    });
                                };
                                const processItemCode = async (enteredCode) => {
                                    const foundItem = searchItemMasterList.find(item => parseInt(item.ID) === parseInt(enteredCode));
                                    if (foundItem) {
                                        processItemCodeScan(foundItem);
                                    }
                                    // updateInvoiceItem(foundItem);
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

                                        let resp = await UpdateInvoice(existingItem);
                                        let json = JSON.parse(resp);
                                        let success = parseInt(json.SUCCESS);
                                        if (success > 0) {
                                            master = json.RS;
                                            set_master_data();
                                        }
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
                                            const newUrl = '/sale/pos/' + masterId;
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
                                        LONGDATE: "<?= Dates::get_today_duration()[0] ?>",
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
                                        IS_INCLUSIVE_OF_TAX: inclusive ? "YES" : "NO",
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
                                    discount_plan_discount = master ? parseFloat(master.DISCOUNT_PLAN_DISCOUNT || 0) : 0.00;
                                    discount_plan_name = master ? (master.DISCOUNT_PLAN_NAME || "") : "";
                                    coupon_discount = master ? parseFloat(master.COUPON_DISCOUNT || 0) : 0.00;
                                    coupon_code = master ? (master.COUPON_CODE || "") : "";
                                    requested_loyalty_points = master ? parseInt(master.REEDEM_POINT || 0, 10) : 0;
                                    if (master) {
                                        $("#voucherNo").val(master.VCH_NO);
                                    }
                                    $("#REQUESTED_POINTS").val(requested_loyalty_points);
                                    renderLoyaltyPreview();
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
                                function populateInvoiceTable() {
                                    $("#productContainer").empty();
                                    dataArrayInvoiceItem.sort((a, b) => b.UPDATE_ON - a.UPDATE_ON);
                                    dataArrayInvoiceItem.forEach(function (item) {
                                        var tr = $('<tr></tr>');
                                        var td1 = $('<td></td>');
                                        var deleteIcon = $('<a class="delete-icon"><i class="ti ti-trash-x-filled item-delete" id="' + item.ID + '"></i></a>');
                                        var productLink = $('<h6 class="fs-13 fw-normal"><a href="#" class="link-default">' + item.ITEM_NAME + '</a></h6>');
                                        var productWrapper = $('<div class="d-flex align-items-center"></div>').append(deleteIcon, productLink);
                                        td1.append(productWrapper);
                                        var td2 = $('<td></td>');
                                        var qtyDiv = $('<div class="qty-item m-0"></div>');
                                        var decButton = $('<a href="javascript:void(0);" class="dec d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" title="minus"><i class="ti ti-minus"></i></a>');
                                        var qtyInput = $('<input type="text" class="form-control text-center" name="qty" value="' + item.QNTY + '">');
                                        var incButton = $('<a href="javascript:void(0);" class="inc d-flex justify-content-center align-items-center" data-bs-toggle="tooltip" title="plus"><i class="ti ti-plus"></i></a>');
                                        // Event for INCREMENT button
                                        incButton.on('click', async function () {
                                            const foundItem = searchItemMasterList.find(i => i.ID === item.PRICING_ID);
                                            if (foundItem) {
                                                initItemData(foundItem);
//                QNTY = parseInt(item.QNTY);
//                NEW_QNTY = 1;
//                Calclute(); 
                                                await processItemCodeScan(foundItem);
                                            }
                                        });
                                        // **FIXED** Event for DECREMENT button
                                        decButton.on('click', async function () {
                                            const currentQty = parseInt(item.QNTY);
                                            if (currentQty > 1) {
                                                // If quantity is more than 1, just decrement it
                                                const foundItem = searchItemMasterList.find(i => i.ID === item.PRICING_ID);
                                                if (foundItem) {
                                                    initItemData(foundItem);
                                                    QNTY = currentQty;
                                                    NEW_QNTY = -1;
                                                    Calclute();
                                                    await updateInvoiceItem(foundItem);
                                                }
                                            } else {
                                                // If quantity is 1, trigger the full deletion process
                                                handleItemDeletion(item.ID);
                                            }
                                        });
                                        // Event for MANUAL quantity change
                                        qtyInput.on('change', async function () {
                                            const newQty = parseInt($(this).val());
                                            if (newQty && newQty >= 1) {
                                                const foundItem = searchItemMasterList.find(i => i.ID === item.PRICING_ID);
                                                if (foundItem) {
                                                    initItemData(foundItem);
                                                    QNTY = 0;
                                                    NEW_QNTY = newQty;
                                                    Calclute();
                                                    await updateInvoiceItem(foundItem);
                                                }
                                            } else {
                                                $(this).val(item.QNTY);
                                            }
                                        });
                                        qtyDiv.append(decButton, qtyInput, incButton);
                                        td2.append(qtyDiv);
                                        var td3 = $('<td class="fs-13 fw-semibold text-gray-9 text-end">' + parseFloat(item.TOTAL_AMOUNT).toFixed(2) + '</td>');
                                        tr.append(td1, td2, td3);
                                        $("#productContainer").append(tr);
                                    });
                                    $('[data-bs-toggle="tooltip"]').tooltip();
                                    updateTotals();
                                    updateProductGridSelection();
                                }


                                const updateTotals = () => {
                                    var BILLED_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.BILLED_AMOUNT || 0), 0);
                                    var TOTAL_TREAD_DISC_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC || 0), 0);
                                    ITEM_TOTAL_EXCL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => {
                                        let qnty = parseFloat(item.QNTY || item.QNTYX || 1);
                                        let unitTaxable = parseFloat(item.TREAD_DISCOUNTED_PRICE_EXCL_TAX);
                                        if (!isNaN(unitTaxable) && unitTaxable >= 0) {
                                            return acc + (unitTaxable * qnty);
                                        }
                                        let lineExcl = parseFloat(item.ITEM_TOTAL_EXCL_TAX || item.BILLED_AMOUNT_EXCL_TAX || item.TOTAL_AMOUNT_EXCL_TAX || 0);
                                        return acc + lineExcl;
                                    }, 0);
                                    var TOTAL_TAX_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TAX || 0), 0);
                                    TOTAL_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_AMOUNT || item.BILLED_AMOUNT || 0), 0);
                                    var PROFIT_AMOUNT_SUM = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.PROFIT_AMOUNT || 0), 0);
                                    TOTAL_TREAD_DISC_EXCL_TAX = dataArrayInvoiceItem.reduce((acc, item) => acc + parseFloat(item.TOTAL_TREAD_DISC_EXCL_TAX || 0), 0);
                                    let GrandTotalRaw = (TOTAL_AMOUNT_SUM + charged_amount) - adjustment_amount - discount_plan_discount - coupon_discount;
                                    let GrandTotal = Math.round(GrandTotalRaw); // Round to nearest whole number
                                    let RoundOff = (GrandTotalRaw - GrandTotal).toFixed(2); // Difference due to rounding

                                    $("#BILLED_AMOUNT_SUM").text(BILLED_AMOUNT_SUM.toFixed(2));
                                    $("#TOTAL_TREAD_DISC_SUM").text(TOTAL_TREAD_DISC_SUM.toFixed(2));
                                    $("#ITEM_TOTAL_EXCL_TAX_SUM1").val(ITEM_TOTAL_EXCL_TAX_SUM.toFixed(2));
                                    $("#ITEM_TOTAL_EXCL_TAX_SUM").text(ITEM_TOTAL_EXCL_TAX_SUM.toFixed(2));
                                    $("#CASH_DISC_AMOUNT_TEXT1").text("Discount (" + discount_precentage.toFixed(2) + "%)");
                                    $("#CASH_DISC_PERCENTAGE").val(discount_precentage.toFixed(2));
                                    $("#CASH_DISC_AMOUNT_TEXT").text(discount_amount.toFixed(2));
                                    $("#DISCOUNT_PLAN_TEXT").text((discount_plan_name !== "" ? discount_plan_name + ": " : "") + discount_plan_discount.toFixed(2));
                                    $("#COUPON_DISCOUNT_TEXT").text(coupon_discount.toFixed(2));
                                    $("#APPLIED_COUPON_CODE").text(coupon_code !== "" ? coupon_code : "None");
                                    $("#APPLIED_COUPON_DISCOUNT").text(coupon_discount.toFixed(2));
                                    $("#COUPON_CODE").val(coupon_code);
                                    $("#CASH_DISC_AMOUNT").val(discount_amount.toFixed(2));
                                    $("#TOTAL_TAXABLE").text((ITEM_TOTAL_EXCL_TAX_SUM - discount_amount).toFixed(2));
                                    $('#EXTRA_CHARGE').val(parseFloat(charged_amount).toFixed(2));
                                    $('#EXTRA_CHARGE_TEXT').text(parseFloat(charged_amount).toFixed(2));
                                    $('#ADJUSTMENT_AMOUNT').val(parseFloat(adjustment_amount).toFixed(2));
                                    $("#TOTAL_TAX_SUM").text(TOTAL_TAX_SUM.toFixed(2));
                                    $("#TOTAL_TAX_SUM1").text(TOTAL_TAX_SUM.toFixed(2));
                                    $("#TOTAL_AMOUNT_SUM").text(TOTAL_AMOUNT_SUM.toFixed(2));
                                    $("#GrandTotalAmount").text(GrandTotal.toFixed(2));
                                    $("#GRAND_TOTAL_BTN").text(GrandTotal.toFixed(2));
                                    $("#totalAmountX").text(GrandTotal.toFixed(2));
                                    $("#ROUND_OFF").text(RoundOff);
                                    $("#SUM_PROFIT_AMOUNT").text(TOTAL_AMOUNT_SUM.toFixed(2));
                                    $("#PROFIT_AMOUNT_SUM").text(PROFIT_AMOUNT_SUM.toFixed(2));
                                    $("#totalItem").text(dataArrayInvoiceItem.length);
                                    $("#totalItemLabel").text("Total (" + dataArrayInvoiceItem.length + ")");
                                    grand_total = GrandTotal.toFixed(2);
                                    renderLoyaltyPreview();
                                };
                                const roundLoyaltyPoints = (points, rule) => {
                                    const numeric = parseFloat(points || 0);
                                    switch ((rule || 'FLOOR').toUpperCase()) {
                                        case 'CEIL':
                                            return Math.ceil(numeric);
                                        case 'ROUND':
                                            return Math.round(numeric);
                                        default:
                                            return Math.floor(numeric);
                                    }
                                };
                                const estimateLoyaltyEarn = (projectedTotal) => {
                                    if (!loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1 || parseInt(loyalty_settings.EARN_ON_SALE || 0, 10) !== 1) {
                                        return 0;
                                    }
                                    if (projectedTotal < parseFloat(loyalty_settings.MIN_BILL_FOR_EARNING || 0)) {
                                        return 0;
                                    }
                                    if (parseInt(loyalty_settings.EXCLUDE_DISCOUNTED_BILLS || 0, 10) === 1 && (parseFloat(discount_amount || 0) > 0 || parseFloat(discount_plan_discount || 0) > 0 || parseFloat(coupon_discount || 0) > 0)) {
                                        return 0;
                                    }
                                    const pointsPerAmount = parseFloat(loyalty_settings.POINTS_PER_AMOUNT || 0);
                                    const amountPerPoint = parseFloat(loyalty_settings.AMOUNT_PER_POINT || 0);
                                    let rawPoints = 0;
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
                                    $("#LOYALTY_APPROVED_POINTS").text(parseInt(loyalty_approved_points || 0, 10));
                                    $("#LOYALTY_REDEEM_VALUE").text(parseFloat(loyalty_redeem_value || 0).toFixed(2));
                                    $("#LOYALTY_PROJECTED_TOTAL").text(projectedTotal.toFixed(2));
                                    $("#LOYALTY_EARN_PREVIEW").text(estimateLoyaltyEarn(projectedTotal));
                                    $("#REQUESTED_POINTS").val(parseInt(requested_loyalty_points || 0, 10));
                                    $("#PAYMENT_LOYALTY_AVAILABLE_POINTS").text(parseInt(loyalty_available_points || 0, 10));
                                    $("#PAYMENT_LOYALTY_APPROVED_POINTS").text(parseInt(loyalty_approved_points || 0, 10));
                                    $("#PAYMENT_LOYALTY_REDEEM_VALUE").text(parseFloat(loyalty_redeem_value || 0).toFixed(2));
                                    $("#PAYMENT_LOYALTY_PROJECTED_TOTAL").val(projectedTotal.toFixed(2));
                                    $("#PAYMENT_LOYALTY_EARN_PREVIEW").text(estimateLoyaltyEarn(projectedTotal));
                                    if (!loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1) {
                                        $("#LOYALTY_STATUS").removeClass('bg-success bg-warning').addClass('bg-info').text('Disabled');
                                        $("#PAYMENT_LOYALTY_STATUS").removeClass('bg-success bg-warning').addClass('bg-info').text('Disabled');
                                    } else if (parseInt(loyalty_approved_points || 0, 10) > 0) {
                                        $("#LOYALTY_STATUS").removeClass('bg-info bg-warning').addClass('bg-success').text(`Tier ${loyalty_tier || 'NEW'}`);
                                        $("#PAYMENT_LOYALTY_STATUS").removeClass('bg-info bg-warning').addClass('bg-success').text(`Tier ${loyalty_tier || 'NEW'}`);
                                    } else {
                                        $("#LOYALTY_STATUS").removeClass('bg-info bg-success').addClass('bg-warning').text(`Tier ${loyalty_tier || 'NEW'}`);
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
                                    const eligibleBillAmount = Math.max(0,
                                            parseFloat(TOTAL_AMOUNT_SUM || 0) +
                                            parseFloat(charged_amount || 0) -
                                            parseFloat(discount_plan_discount || 0) -
                                            parseFloat(coupon_discount || 0));
                                    if (!ledger_id || parseInt(ledger_id, 10) <= 0 || !loyalty_settings || parseInt(loyalty_settings.IS_ENABLED || 0, 10) !== 1) {
                                        renderLoyaltyPreview();
                                        return;
                                    }
                                    $.ajax({
                                        url: '/api/loyalty/preview_redemption',
                                        type: 'POST',
                                        data: {
                                            CUSTOMER_LEDGER_ID: ledger_id,
                                            BILL_AMOUNT: eligibleBillAmount,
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
                                    QNTY_UNIT = foundItem.ALT_UNIT;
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
                                    let baseUnitPrice = PRICE > 0 ? PRICE : (parseFloat($("#PRICE").val()) || 0);

                                     if (inclusive) {
                                         PRICE_INCL_TAX = baseUnitPrice;
                                         PRICE_EXCL_TAX = baseUnitPrice / (1 + (TAX_PERCENTAGE / 100));

                                         TREAD_DISC_AMOUNT = baseUnitPrice * (TREAD_DISC_PERCENTAGE / 100);
                                         let discPriceInclTax = baseUnitPrice - TREAD_DISC_AMOUNT;
                                         TREAD_DISCOUNTED_PRICE_INCL_TAX = discPriceInclTax > 0 ? discPriceInclTax : 0;
                                         TREAD_DISCOUNTED_PRICE_EXCL_TAX = TREAD_DISCOUNTED_PRICE_INCL_TAX / (1 + (TAX_PERCENTAGE / 100));
                                         TREAD_DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE_EXCL_TAX;
                                         TREAD_DISCOUNTED_PRICE_EX = discPriceInclTax;
                                     } else {
                                         PRICE_EXCL_TAX = baseUnitPrice;
                                         PRICE_INCL_TAX = baseUnitPrice * (1 + (TAX_PERCENTAGE / 100));

                                         TREAD_DISC_AMOUNT = baseUnitPrice * (TREAD_DISC_PERCENTAGE / 100);
                                         let discPriceExclTax = baseUnitPrice - TREAD_DISC_AMOUNT;
                                         TREAD_DISCOUNTED_PRICE_EXCL_TAX = discPriceExclTax > 0 ? discPriceExclTax : 0;
                                         TREAD_DISCOUNTED_PRICE_INCL_TAX = TREAD_DISCOUNTED_PRICE_EXCL_TAX * (1 + (TAX_PERCENTAGE / 100));
                                         TREAD_DISCOUNTED_PRICE = TREAD_DISCOUNTED_PRICE_EXCL_TAX;
                                         TREAD_DISCOUNTED_PRICE_EX = discPriceExclTax;
                                     }

                                     TAX_AMOUNT2 = TREAD_DISCOUNTED_PRICE_EXCL_TAX * (TAX_PERCENTAGE / 100);
                                     CESS_AMOUNT2 = TREAD_DISCOUNTED_PRICE_EXCL_TAX * (CESS_PERCENTAGE / 100);

                                     TOTAL_TREAD_DISC = TREAD_DISC_AMOUNT * QNTYX;
                                     TOTAL_TREAD_DISC_INCL_TAX = (PRICE_INCL_TAX - TREAD_DISCOUNTED_PRICE_INCL_TAX) * QNTYX;
                                     TOTAL_TREAD_DISC_EXCL_TAX = (PRICE_EXCL_TAX - TREAD_DISCOUNTED_PRICE_EXCL_TAX) * QNTYX;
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
                                    MARGIN_PERCENTAGE = ITEM_TOTAL_EXCL_TAX > 0 ? (PROFIT_AMOUNT / ITEM_TOTAL_EXCL_TAX) * 100 : 0;
                                    MARKUP_PERCENTAGE = COST_TOTAL_EXCL_TAX > 0 ? (PROFIT_AMOUNT / COST_TOTAL_EXCL_TAX) * 100 : 0;
                                    if (!isFinite(MARGIN_PERCENTAGE) || isNaN(MARGIN_PERCENTAGE)) MARGIN_PERCENTAGE = 0;
                                    if (!isFinite(MARKUP_PERCENTAGE) || isNaN(MARKUP_PERCENTAGE)) MARKUP_PERCENTAGE = 0;
                                    // Update UI with final calculated values
                                    $('#PRICE_EXCL_TAX').text(parseFloat(PRICE_EXCL_TAX).toFixed(2));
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
                                    $('#TREAD_DISC_AMOUNT').val(parseFloat(TREAD_DISC_AMOUNT).toFixed(2));
                                    $('#TF_GRAND_TOTAL').val(parseFloat((TOTAL_AMOUNT_INCL_TAX + charged_amount) - adjustment_amount - discount_plan_discount - coupon_discount).toFixed(2));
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
                                const bindCouponForm = () => {
                                    $(document).on("submit", "#coupon_form", function (event) {
                                        event.preventDefault();
                                        applyCoupon();
                                    });
                                    $(document).on("click", "#remove_coupon_btn", function (event) {
                                        event.preventDefault();
                                        removeCoupon();
                                    });
                                    $("#coupon-code").on("shown.bs.modal", function () {
                                        $("#COUPON_ID").val(masterId || 0);
                                        $("#COUPON_CODE").val(coupon_code || "").focus();
                                        $("#APPLIED_COUPON_CODE").text(coupon_code !== "" ? coupon_code : "None");
                                        $("#APPLIED_COUPON_DISCOUNT").text(parseFloat(coupon_discount || 0).toFixed(2));
                                    });
                                };
                                const applyCoupon = () => {
                                    if (!masterId || parseInt(masterId) <= 0) {
                                        toastr.error("Add at least one item before applying a coupon.");
                                        return;
                                    }
                                    if ($("#COUPON_CODE").val().trim() === "") {
                                        toastr.error("Coupon code is required.");
                                        return;
                                    }

                                    $("#COUPON_ID").val(masterId);
                                    $("#apply_coupon_btn").prop("disabled", true);
                                    $.ajax({
                                        url: "/api/sale_save/apply_coupon",
                                        type: "POST",
                                        data: $("#coupon_form").serialize(),
                                        headers: {
                                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                            'mid': <?= Session::getCompanyId() ?>,
                                            'uid': <?= Session::getAppUserId() ?>,
                                            'channel': 'WEB',
                                            'request-on': Date.now()
                                        },
                                        success: function (resp) {
                                            const json = JSON.parse(resp);
                                            if (parseInt(json.SUCCESS) > 0) {
                                                master = json.RS;
                                                set_master_data();
                                                updateTotals();
                                                $("#coupon-code").modal("hide");
                                                toastr.success("Coupon applied successfully.");
                                            } else {
                                                toastr.error(json.MASSAGE || "Failed to apply coupon.");
                                            }
                                        },
                                        error: function () {
                                            toastr.error("An error occurred while applying the coupon.");
                                        },
                                        complete: function () {
                                            $("#apply_coupon_btn").prop("disabled", false);
                                        }
                                    });
                                };
                                const removeCoupon = () => {
                                    if (!masterId || parseInt(masterId) <= 0) {
                                        return;
                                    }

                                    $("#remove_coupon_btn").prop("disabled", true);
                                    $.ajax({
                                        url: "/api/sale_save/remove_coupon",
                                        type: "POST",
                                        data: {ID: masterId},
                                        headers: {
                                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                            'mid': <?= Session::getCompanyId() ?>,
                                            'uid': <?= Session::getAppUserId() ?>,
                                            'channel': 'WEB',
                                            'request-on': Date.now()
                                        },
                                        success: function (resp) {
                                            const json = JSON.parse(resp);
                                            if (parseInt(json.SUCCESS) > 0) {
                                                master = json.RS;
                                                set_master_data();
                                                updateTotals();
                                                $("#coupon-code").modal("hide");
                                                toastr.success("Coupon removed successfully.");
                                            } else {
                                                toastr.error(json.MASSAGE || "Failed to remove coupon.");
                                            }
                                        },
                                        error: function () {
                                            toastr.error("An error occurred while removing the coupon.");
                                        },
                                        complete: function () {
                                            $("#remove_coupon_btn").prop("disabled", false);
                                        }
                                    });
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


                                function update_status() {
                                    $("#hold_order_button").click(function (event) {
                                        event.preventDefault();
                                        var serverUrl = '/api/sale_save/update_data/' + masterId;
                                        $.ajax({
                                            type: 'POST',
                                            url: serverUrl,
                                            data: $("#hold_form").serialize(),
                                            headers: {
                                                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                                'mid': <?= Session::getCompanyId() ?>,
                                                'uid': <?= Session::getAppUserId() ?>,
                                                'channel': 'WEB',
                                                'request-on': Date.now()
                                            },
                                            success: function (response) {
                                                $('#hold-order').modal('hide');
                                                const json = JSON.parse(response);
                                                const success = parseInt(json.SUCCESS);
                                                if (success > 0) {
                                                    toastr.success("Invoice hold successfully!");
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

                                const printInvoice = async (id) => {
                                    const targetUuid = id || masterId_uuid || (master ? master.UUID : null);
                                    if (!targetUuid && !(masterId > 0)) {
                                        toastr.warning("No invoice loaded to print", "Printer");
                                        return;
                                    }

                                    if (window.NativePrinter) {
                                        const settings = NativePrinter.getSettings();
                                        if (settings && settings.interface !== 'browser') {
                                            try {
                                                toastr.info("Sending receipt to thermal printer...", "Printing", { timeOut: 2000 });

                                                const voucherData = {
                                                    master: master || {},
                                                    items: (typeof dataArrayInvoiceItem !== 'undefined' && dataArrayInvoiceItem.length > 0) ? dataArrayInvoiceItem : [],
                                                    company: window.POS_COMPANY_DATA || {}
                                                };

                                                const res = await NativePrinter.printVoucher(targetUuid, { voucherData: voucherData });
                                                if (res && res.success) {
                                                    toastr.success("Receipt printed successfully via " + (res.method || "Thermal Printer") + "!", "Printer");
                                                    return;
                                                }
                                            } catch (err) {
                                                console.warn("Native print error, falling back to window:", err);
                                                NativePrinter.showPrinterNotConnectedAlert(err);
                                            }
                                        }
                                    }

                                    if (masterId > 0 || targetUuid) {
                                        window.open('/print_action/pos/<?= Session::getCompanyUUID() ?>/' + (targetUuid || masterId_uuid), "popupWindow", "width=1000,height=600,scrollbars=yes");
                                    }
                                };

                                const pdfInvoice = (id) => {
                                    if (masterId > 0) {
                                        window.open('/print_action/invoice_pdf/<?= Session::getCompanyUUID() ?>/A4/' + masterId_uuid, "popupWindow", "width=1000,height=600,scrollbars=yes");
                                    }
                                }


                                document.addEventListener('keydown', function (e) {
                                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'p') {
                                        if (masterId > 0) {
                                            e.preventDefault();
                                            printInvoice();
                                        }
                                    }
                                });
                                function updateClock() {
                                    const now = new Date();
                                    const time = now.toLocaleTimeString('en-US', {hour12: false});
                                    $('#liveClock').html('<img src="/assets/img/icons/clock-icon.svg" alt="img" class="me-2">' + time);
                                }

                                function enableItemSearchx(inputSelector, resultBoxSelector, itemList) {
                                    $(inputSelector).on('keyup', function () {
                                        const keyword = $(this).val().toLowerCase();
                                        const $resultBox = $(resultBoxSelector);
                                        $resultBox.empty();
                                        if (keyword.length === 0)
                                            return;
                                        const filteredItems = itemList.filter(item => item.toLowerCase().includes(keyword));
                                        if (filteredItems.length === 0) {
                                            $resultBox.append('<div>No results found</div>');
                                        } else {
                                            $.each(filteredItems, function (i, item) {
                                                $resultBox.append('<div class="item-result">' + item + '</div>');
                                            });
                                        }
                                    });
                                }

                                function enableItemSearch(inputSelector, cardSelector) {
                                    $(inputSelector).on('keyup', function () {
                                        const keyword = $(this).val().toLowerCase().trim();
                                        $(cardSelector).each(function () {
                                            const itemName = $(this).find('.product-name a').text().toLowerCase();
                                            if (itemName.includes(keyword)) {
                                                $(this).closest('.col-sm-6, .col-md-6, .col-lg-6, .col-xl-4, .col-xxl-3').show();
                                            } else {
                                                $(this).closest('.col-sm-6, .col-md-6, .col-lg-6, .col-xl-4, .col-xxl-3').hide();
                                            }
                                        });
                                    });
                                }

                                function updateProductGridSelection() {
                                    // 1. Reset all product cards to their default state
                                    $('.product-info').each(function () {
                                        $(this).removeClass('selected-item'); // Remove highlight
                                        $(this).find('.qty-item input').val('0'); // Reset quantity input to 0
                                    });
                                    // 2. Loop through each item currently in the order
                                    dataArrayInvoiceItem.forEach(function (orderItem) {
                                        // Find the corresponding product card by its ID
                                        const productCard = $('#' + orderItem.PRICING_ID);
                                        // 3. If the product card exists, update its appearance and quantity
                                        if (productCard.length > 0) {
                                            // Add the highlight class
                                            productCard.addClass('selected-item');
                                            // Find the quantity input within this specific card and set its value
                                            productCard.find('.qty-item input').val(orderItem.QNTY);
                                        }
                                    });
                                }

                                const handleItemDeletion = (itemId) => {
                                    if (!itemId)
                                        return; // Safety check

                                    Swal.fire({
                                        title: "Are you sure?",
                                        text: "This will remove the item from your order.",
                                        icon: "warning",
                                        showCancelButton: true,
                                        confirmButtonColor: "#3085d6",
                                        cancelButtonColor: "#d33",
                                        confirmButtonText: "Yes, remove it!",
                                        customClass: {
                                            confirmButton: "btn btn-primary",
                                            cancelButton: "btn btn-danger ml-1"
                                        },
                                        buttonsStyling: false,
                                    }).then(function (result) {
                                        if (result.isConfirmed) {
                                            // Find the item in the local array
                                            const existingItemIndex = dataArrayInvoiceItem.findIndex(item => item.ID === itemId);
                                            if (existingItemIndex === -1) {
                                                Swal.fire("Error", "Could not find the item to delete.", "error");
                                                return;
                                            }

                                            const itemData = dataArrayInvoiceItem[existingItemIndex];
                                            const serverUrl = '/api/sale_save/sale_item_delete';
                                            $.ajax({
                                                url: serverUrl,
                                                type: 'POST',
                                                data: JSON.stringify(itemData),
                                                contentType: 'application/json',
                                                headers: {
                                                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                                                    'mid': '<?= Session::getCompanyId() ?>',
                                                    'uid': '<?= Session::getAppUserId() ?>',
                                                    'channel': 'WEB',
                                                    'request-on': Date.now()
                                                },
                                                success: (resp) => {
                                                    const json = JSON.parse(resp);
                                                    if (parseInt(json.SUCCESS) > 0) {
                                                        master = json.RS;
                                                        set_master_data();
                                                        // IMPORTANT: Only modify the local array AFTER successful server confirmation
                                                        dataArrayInvoiceItem.splice(existingItemIndex, 1);
                                                        populateInvoiceTable(); // Re-render the entire order list
                                                        Swal.fire("Removed!", "The item has been removed from the order.", "success");
                                                    } else {
                                                        Swal.fire("Error", "There was an issue removing the item.", "error");
                                                    }
                                                },
                                                error: () => {
                                                    Swal.fire("Error", "A server error occurred while trying to remove the item.", "error");
                                                }
                                            });
                                        }
                                    });
                                };
                                const delete_invoice_item = () => {
                                    // Use event delegation on the container for dynamically added rows
                                    $("#productContainer").on("click", ".item-delete", function (e) {
                                        e.preventDefault();
                                        const itemId = $(this).attr('id');
                                        handleItemDeletion(itemId); // Call our new reusable function
                                    });
                                };
                                /**
                                 * Handles the logic for adding an item or incrementing its quantity.
                                 * This function is called when a user clicks the main product card or its '+' button.
                                 * @param {HTMLElement} element - The clicked DOM element (e.g., the 'div.product-info' or the 'a.inc').
                                 */
                                const handleProductCardIncrement = async (element) => {
                                    // Find the closest parent product card to get its ID
                                    const productCard = $(element).closest('.product-info');
                                    const productId = productCard.attr('id');
                                    // Find the full product details from the master list
                                    const foundItem = searchItemMasterList.find(item => item.ID === productId);
                                    if (foundItem) {
                                        // This function is perfect as it already handles both adding a new item
                                        // and incrementing the quantity of an existing one.
                                        await processItemCodeScan(foundItem);
                                    } else {
                                        console.error('Product details not found for ID:', productId);
                                        toastr.error("Could not find product details.");
                                    }
                                };
                                /**
                                 * Handles the logic for decrementing an item's quantity or removing it.
                                 * This function is called when a user clicks the '-' button on a product card.
                                 * @param {HTMLElement} element - The clicked DOM element (the 'a.dec').
                                 */
                                const handleProductCardDecrement = async (element) => {
                                    const productCard = $(element).closest('.product-info');
                                    const productId = productCard.attr('id');
                                    // Important: We check the current order, not the master product list.
                                    const existingItem = dataArrayInvoiceItem.find(item => item.PRICING_ID === productId);
                                    // If the item isn't in the current order, there's nothing to do.
                                    if (!existingItem) {
                                        return;
                                    }

                                    const currentQty = parseInt(existingItem.QNTY);
                                    if (currentQty > 1) {
                                        // If quantity is more than 1, decrement it by one.
                                        const foundItemInMasterList = searchItemMasterList.find(i => i.ID === productId);
                                        if (foundItemInMasterList) {
                                            initItemData(foundItemInMasterList);
                                            QNTY = currentQty;
                                            NEW_QNTY = -1; // Reset this global variable to prevent side-effects
                                            Calclute();
                                            await updateInvoiceItem(foundItemInMasterList);
                                        }
                                    } else {
                                        // If quantity is exactly 1, trigger the full item deletion process.
                                        handleItemDeletion(existingItem.ID);
                                    }
                                };
                                /**
                                 * Sets up all the necessary event listeners for the product grid using delegation.
                                 * This should be called once the document is ready.
                                 */
                                const initializeProductCardEvents = () => {
                                    const productContainer = $('.pos-products');
                                    // EVENT 1: Main card area OR '+' button click (Increment)
                                    // The default action of clicking the card is to add/increment.
                                    productContainer.on('click', '.product-info', function (e) {
                                        // We only stop the action if the click came specifically from the minus button.
                                        if ($(e.target).closest('.dec').length) {
                                            return;
                                        }
                                        e.preventDefault();
                                        handleProductCardIncrement(this);
                                    });
                                    // EVENT 2: '-' button click (Decrement/Remove)
                                    productContainer.on('click', '.product-info .dec', function (e) {
                                        e.preventDefault();
                                        // Stop the event from bubbling up to the main '.product-info' card handler.
                                        // This is crucial to prevent an increment from firing right after a decrement.
                                        e.stopPropagation();
                                        handleProductCardDecrement(this);
                                    });
                                };</script>

<!--legder-->
<script>
    $(document).ready(() => {
        selectizeLedgerName.on('change', changeLedgerName);
    });
    const load_ledger_master_list = () => {
        $.ajax({
            url: "/api/voucher/load_sales_ledger",
            type: "GET",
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
                ledgerMasterList = success > 0 ? json.RS : [];
                updateLedgerNameOption();
            }
        });
    };
    const updateLedgerNameOption = () => {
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
    const submit_new_ledger_form = () => {
        $(document).on("click", "#submitledgerbutton", (e) => {
            e.preventDefault();
            $("#submitledgerbutton").prop('disabled', true);
            if (checkIsEmpty("#N_LEDGER_NAME")) {
                toastr.error("Customer name field is required!", "Form Validation", {closeButton: true, tapToDismiss: false});
                $("#submitledgerbutton").prop('disabled', false);
                return;
            }

            $.ajax({
                url: "/api/ledger/create",
                type: "POST",
                data: $("#new_ledger_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    const json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        $("#create_ledger_offcanvas").offcanvas("hide");
                        $("#new_ledger_form")[0].reset();
                        toastr.success("Customer created successfully!");
                        ledger_id = success;
                        load_ledger_master_list();
                        loadLoyaltyCustomerState();
                    }
                }

            });
        });
    };
    const changeLedgerName = () => {
        let id = $("#ledger_name").val();
        if (checkIsEmpty("#ledger_name")) {
            return;
        }
        let found_ledger = ledgerMasterList.find(ledger => parseInt(ledger.ID) === parseInt(id));
        console.log(masterId);
        if (found_ledger) {
            ledger_id = found_ledger.ID;
            ledgerName = found_ledger.LEDGER_NAME;
            requested_loyalty_points = 0;
            if (masterId > 0) {
                if (found_ledger.ID === id) {
                    return;
                }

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
                        const json = JSON.parse(resp);
                        if (parseInt(json.SUCCESS || 0, 10) > 0) {
                            master = json.RS;
                            set_master_data();
                            updateTotals();
                        }
                    }
                }).always(() => {
                    loadLoyaltyCustomerState();
                });
            } else {
                updateTotals();
                loadLoyaltyCustomerState();
            }
        }
    };
</script>
<!--legder-->

<!--View Invoice Script-->
<script>
    $(document).ready(() => {
        $("#view_invoice_button").on("click", load_previous_invoices);
    });
    const load_previous_invoices = () => {
        $.ajax({
            url: "/api/voucher_report/load_previous_invoices",
            type: "POST",
            data: {ID: masterId},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now(),
                'contentType': 'application/json'
            },
            success: (resp) => {
                const json = JSON.parse(resp);
                let success = parseInt(json.SUCCESS);
                let masterData = success > 0 ? json.RS : [];
                let table = $("#recent_invoice_table").DataTable();
                table.clear();
                for (let i = 0; i < masterData.length; i++) {
                    let data = masterData[i];
                    let newRow = [
                        i + 1,
                        data.BUYER_NAME && data.BUYER_NAME !== '' ? data.BUYER_NAME : data.LEDGER_NAME,
                        data.VCH_NO,
                        millisToDate(data.LONGDATE * 1000),
                        parseFloat(data.GRAND_TOTAL).toFixed(2),
                        `<a class="action-set" href="javascript:void(0);" data-bs-toggle="dropdown">
                        <i class="fa fa-ellipsis-v" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:void(0);" class="dropdown-item">Edit Invoice</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item">Print Invoice</a></li>
                        <li><a href="javascript:void(0);" class="dropdown-item confirm-text">Delete</a></li>
                    </ul>`
                    ];
                    table.row.add(newRow).draw().node();
                    table.cell(i, 0).nodes().to$().addClass('text-center');
                    table.cell(i, 4).nodes().to$().addClass('text-end');
                    table.cell(i, 5).nodes().to$().addClass('text-center');
                }
                table.draw();
            }
        });
        $("#recent_invoice_modal").modal("show");
    };

    const millisToDate = (longDate) => {
        // Check if longDate is a valid number
        if (isNaN(longDate) || typeof longDate !== 'number') {
            return "00-00-0000";
        }

        var date = new Date(longDate);


        // Check if the created date is valid
        if (isNaN(date.getTime())) {
            return "00-00-0000";
        }

        var day = ("0" + date.getDate()).slice(-2);
        var month = ("0" + (date.getMonth() + 1)).slice(-2); // Months are zero-based
        var year = date.getFullYear();

        var formattedDate = day + '-' + month + '-' + year;

        return formattedDate;
    };
</script>
<!--View Invoice Script-->


<!--payment script-->
<script>
    $(document).ready(() => {
        setupFormKeyEvents("#create_payment_form", "#submitpaymentbutton");
        $(document).on("click", "#recived_payment", open_recived_payment);
        $("#CASH_FROM_CUSTOMER, #RECEIPT_TO_BANK, #RECEIPT_TO_GIFT_CARD").on("input", calculate_payment);
        // Select all text on focus for these fields
        $("#CASH_FROM_CUSTOMER, #RECEIPT_TO_BANK, #RECEIPT_TO_GIFT_CARD").on("focus", function () {
            $(this).select();
        });
        $(document).on("click", "#validate_gift_card_btn", validateGiftCardPayment);
        submit_payment_form();
    });

    const open_recived_payment = () => {
        if (masterId > 0) {
            $("#create_payment_offcanvas").off("shown.bs.offcanvas").on("shown.bs.offcanvas", function () {
                $("#BUYER_PHONE_NO").focus();
                $("#BUYER_PHONE_NO").val(master.BUYER_PHONE_NO);
                $("#BUYER_NAME").val(master.BUYER_NAME);
                $("#CASH_FROM_CUSTOMER").val(parseFloat(master.CASH_FROM_CUSTOMER).toFixed(2));
                $("#RECEIPT_TO_CASH").val(parseFloat(master.RECEIPT_TO_CASH).toFixed(2));
                $("#RECEIPT_TO_BANK").val(parseFloat(master.RECEIPT_TO_BANK).toFixed(2));
                $("#RECEIPT_TO_GIFT_CARD").val(parseFloat(master.RECEIPT_TO_GIFT_CARD || 0).toFixed(2));
                $("#GIFT_CARD_ID").val(master.GIFT_CARD_ID || 0);
                $("#GIFT_CARD_CODE").val(master.GIFT_CARD_CODE || "");
                $("#GIFT_CARD_STATUS").removeClass("bg-success bg-danger bg-secondary").addClass((master.GIFT_CARD_CODE || "") !== "" ? "bg-success" : "bg-secondary").text((master.GIFT_CARD_CODE || "") !== "" ? "Applied" : "Not Applied");
                $("#PAYING_GRAND_TOTAL").val(parseFloat(master.GRAND_TOTAL).toFixed(2));
                $("#CASH_TO_CUSTOMER").val(parseFloat(master.CASH_TO_CUSTOMER).toFixed(2));
                $("#RECEIPT_TOTAL").val(parseFloat(master.RECEIPT_TOTAL).toFixed(2));
                $("#NOTES").val(master.NOTES);
                $("#PAYMENT_ID").val(masterId);
                refreshLoyaltyPreview();
                calculate_payment();
            }).offcanvas("show");
        }
    };

    const submit_payment_form = () => {
        $(document).on("click", "#submitpaymentbutton", (e) => {
            e.preventDefault();
            if (checkIsEmpty("#CASH_FROM_CUSTOMER")) {
                $("#CASH_FROM_CUSTOMER").val(0.00);
            }
            if (checkIsEmpty("#RECEIPT_TO_BANK")) {
                $("#RECEIPT_TO_BANK").val(0.00);
            }
            if (checkIsEmpty("#RECEIPT_TO_GIFT_CARD")) {
                $("#RECEIPT_TO_GIFT_CARD").val(0.00);
            }
            calculate_payment();
            $("#PAYMENT_REQUESTED_POINTS").val(parseInt(requested_loyalty_points || 0, 10));
            $.ajax({
                url: "/api/sale_save/pos_payment_submit",
                type: "POST",
                data: $("#create_payment_form").serialize(),
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                success: (resp) => {
                    let json = JSON.parse(resp);
                    let success = parseInt(json.SUCCESS);
                    if (success > 0) {
                        master = json.RS;
                        set_master_data();
                        $("#create_payment_offcanvas").offcanvas("hide");
                        if (window.NativePrinter && NativePrinter.getSettings().autoPrint && master && master.UUID) {
                            printInvoice(master.UUID);
                        }
                    } else {
                        toastr.error(json.MASSAGE || "Payment failed.", "Payment", {closeButton: true, tapToDismiss: false});
                    }
                }
            });
        });
    };

    const calculate_payment = () => {
        let cash_from_customer = $("#CASH_FROM_CUSTOMER").val() !== "" ? parseFloat($("#CASH_FROM_CUSTOMER").val()) : 0;
        let receipt_bank = $("#RECEIPT_TO_BANK").val() !== "" ? parseFloat($("#RECEIPT_TO_BANK").val()) : 0;
        let receipt_gift_card = $("#RECEIPT_TO_GIFT_CARD").val() !== "" ? parseFloat($("#RECEIPT_TO_GIFT_CARD").val()) : 0;
        let grand_total = $("#PAYING_GRAND_TOTAL").val() !== "" ? parseFloat($("#PAYING_GRAND_TOTAL").val()) : 0;

        receipt_gift_card = Math.min(Math.max(receipt_gift_card, 0), grand_total);
        $("#RECEIPT_TO_GIFT_CARD").val(receipt_gift_card.toFixed(2));

        let receipt_to_cash = Math.min(cash_from_customer, grand_total - receipt_bank - receipt_gift_card);
        receipt_to_cash = Math.max(receipt_to_cash, 0);

        let receipt_total = receipt_to_cash + receipt_bank + receipt_gift_card;

        let cash_to_customer = (cash_from_customer + receipt_bank + receipt_gift_card) > grand_total
                ? (cash_from_customer + receipt_bank + receipt_gift_card - grand_total)
                : 0;

        $("#RECEIPT_TO_CASH").val(receipt_to_cash.toFixed(2));
        $("#CASH_TO_CUSTOMER").val(cash_to_customer.toFixed(2));
        $("#RECEIPT_TOTAL").val(receipt_total.toFixed(2));
    };

    const validateGiftCardPayment = () => {
        let code = $("#GIFT_CARD_CODE").val().trim();
        if (code === "") {
            toastr.error("Gift card code is required.", "Form Validation", {closeButton: true, tapToDismiss: false});
            return;
        }
        $.ajax({
            url: "/api/cards/validate_card",
            type: "POST",
            data: {CARD_CODE: code},
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': '<?= Session::getCompanyId() ?>',
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = JSON.parse(resp);
                if (parseInt(json.SUCCESS) > 0) {
                    let card = json.RS;
                    let balance = parseFloat(card.BALANCE_AMOUNT || 0);
                    let alreadyApplied = parseFloat(master.RECEIPT_TO_GIFT_CARD || 0);
                    if ((master.GIFT_CARD_CODE || "").toUpperCase() === (card.CARD_CODE || "").toUpperCase()) {
                        balance += alreadyApplied;
                    }
                    let grandTotal = parseFloat($("#PAYING_GRAND_TOTAL").val() || 0);
                    let cashAndBank = parseFloat($("#CASH_FROM_CUSTOMER").val() || 0) + parseFloat($("#RECEIPT_TO_BANK").val() || 0);
                    let suggested = Math.min(balance, Math.max(grandTotal - cashAndBank, 0));
                    $("#GIFT_CARD_ID").val(card.ID);
                    $("#GIFT_CARD_CODE").val(card.CARD_CODE);
                    $("#GIFT_CARD_BALANCE").text(balance.toFixed(2));
                    $("#RECEIPT_TO_GIFT_CARD").val(suggested.toFixed(2));
                    $("#GIFT_CARD_STATUS").removeClass("bg-secondary bg-danger").addClass("bg-success").text("Valid");
                    calculate_payment();
                } else {
                    $("#GIFT_CARD_STATUS").removeClass("bg-secondary bg-success").addClass("bg-danger").text("Invalid");
                    toastr.error(json.MASSAGE || "Gift card is not valid.", "Gift Card", {closeButton: true, tapToDismiss: false});
                }
            },
            error: () => {
                toastr.error("Unable to validate gift card.", "Gift Card", {closeButton: true, tapToDismiss: false});
            }
        });
    };
</script>
<!--payment script-->

</body>
</html>
