<?php
$sellerData = $data["sellerData"];
$converted = $data["converted"];
$items = json_decode($converted['ITEM_LIST_JSON'], true);
require view_path . "/global/head.php";
?>
<style>
    :root {
        --primary-deep: #2D0160;
        --secondary-light: #F8F9FA;
        --accent-purple: #6F42C1;
        --success-green: #28A745;
    }

    .page-wrapper {
        background-color: #f4f7fe;
        min-height: 100vh;
    }

    .custom-page-header {
        background: var(--primary-deep);
        padding: 20px 30px;
        border-radius: 0 0 20px 20px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .nav-tabs-custom {
        border-bottom: none;
        gap: 10px;
    }

    .nav-tabs-custom .nav-link {
        border: none;
        background: #fff;
        color: #6c757d;
        padding: 12px 20px;
        border-radius: 12px;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-tabs-custom .nav-link i {
        font-size: 1.1rem;
    }

    .nav-tabs-custom .nav-link.active {
        background: var(--accent-purple);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(111, 66, 193, 0.3);
    }

    .nav-tabs-custom .nav-link:hover:not(.active) {
        background: #f0f0f0;
        transform: translateY(-1px);
    }

    .card-custom {
        border-radius: 20px;
        border: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        margin-top: -30px;
        z-index: 10;
    }

    .form-label {
        font-size: 0.85rem;
        color: #495057;
        margin-bottom: 6px;
    }

    .form-control, .form-select {
        border-radius: 10px;
        padding: 10px 15px;
        border: 1px solid #e0e0e0;
        transition: all 0.2s;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--accent-purple);
        box-shadow: 0 0 0 3px rgba(111, 66, 193, 0.1);
    }

    .form-control[readonly] {
        background-color: #fdfdfd;
        border-style: dashed;
    }

    .table-custom thead th {
        background: #f8f9ff;
        border-bottom: 2px solid #eef0f7;
        color: #6e6e6e;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        padding: 15px;
    }

    .table-custom tbody td {
        padding: 15px;
        vertical-align: middle;
        color: #444;
    }

    .section-title {
        position: relative;
        padding-left: 15px;
        margin-bottom: 20px;
        font-weight: 700;
        color: var(--primary-deep);
    }

    .section-title::before {
        content: "";
        position: absolute;
        left: 0;
        top: 4px;
        bottom: 4px;
        width: 4px;
        background: var(--accent-purple);
        border-radius: 2px;
    }

    .x-small {
        font-size: 0.75rem;
    }

    .summary-card {
        padding: 20px;
        border-radius: 15px;
        height: 100%;
        transition: transform 0.3s;
    }

    .summary-card:hover {
        transform: scale(1.02);
    }

    .bg-gradient-purple {
        background: linear-gradient(135deg, #2D0160 0%, #6F42C1 100%);
        color: white;
    }

    .btn-irn {
        background: var(--success-green);
        border: none;
        padding: 12px 25px;
        border-radius: 12px;
        font-weight: 700;
        box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        transition: all 0.3s;
    }

    .btn-irn:hover {
        background: #218838;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
    }

    .badge-soft {
        padding: 5px 12px;
        border-radius: 8px;
        font-weight: 600;
    }

    .input-group .form-control {
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }

    .input-group .btn-search-gstin {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-top-right-radius: 10px !important;
        border-bottom-right-radius: 10px !important;
        border: 1px solid #e0e0e0;
        border-left: none;
        background-color: #fff;
        color: var(--accent-purple);
        transition: all 0.2s;
    }

    .input-group .btn-search-gstin:hover {
        background-color: var(--accent-purple);
        color: #fff;
    }
</style>

<div class="page-wrapper">
    <div class="custom-page-header d-flex justify-content-between align-items-center">
        <div class="page-title">
            <h3 class="text-white fw-bold mb-1">E-Way Bill Gateway</h3>
            <p class="text-white-50 mb-0">Review and finalize E-Way Bill generation for Invoice #<?= $converted['DOCUMENT_NUMBER'] ?></p>
        </div>
        <div class="header-actions d-flex gap-3">
            <?php if ($converted["API_STATUS"] != "CONVERTED"): ?>
                <button type="button" class="btn btn-outline-light rounded-pill px-4 text-white" id="btn_save_einvoice">
                    <i class="fa <?= isset($converted['ID']) && (int) $converted['ID'] > 0 ? "fa-sync-alt" : "fa-save" ?> me-2"></i> <?= isset($converted['ID']) && (int) $converted['ID'] > 0 ? "Update Data" : "Submit Data" ?> 
                </button>
                <?php if (isset($converted['ID']) && (int) $converted['ID'] > 0): ?>
                    <button type="button" class="btn btn-irn text-white" id="btn_generate_irn">
                        <i class="fa fa-rocket me-2"></i>Generate E-Way Bill
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge bg-success rounded-pill px-4 py-2 fs-6">
                    <i class="fa fa-check-circle me-2"></i>E-Way Bill Generated Successfully
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="content p-4">
        <form id="form_einvoice_review" novalidate onsubmit="return false;">
            <!-- Hidden Metadata -->
            <input type="hidden" name="ID" id="einvoice_id" value="<?= $converted['ID'] ?>">
            <input type="hidden" name="INVOICE_ID" value="<?= $converted['INVOICE_ID'] ?>">
            <input type="hidden" name="COMPANY_ID" value="<?= $converted['COMPANY_ID'] ?>">
            <input type="hidden" name="USER_GSTIN" value="<?= empty($converted['USER_GSTIN']) ? $sellerData['COMPANY_GSTIN'] : $converted['USER_GSTIN'] ?>">
            <input type="hidden" name="DATA_SOURCE" value="<?= $converted['DATA_SOURCE'] ?>">
            <input type="hidden" name="ITEM_LIST_JSON" value='<?= htmlspecialchars($converted['ITEM_LIST_JSON'], ENT_QUOTES) ?>'>
            <!-- Schema Metadata -->
            <input type="hidden" name="VERSION" value="<?= $converted['VERSION'] ?>">
            <input type="hidden" name="TAX_SCHEME" value="<?= $converted['TAX_SCHEME'] ?>">
            <input type="hidden" name="REVERSE_CHARGE" value="<?= $converted['REVERSE_CHARGE'] ?>">
            <input type="hidden" name="ECM_GSTIN" value="<?= $converted['ECM_GSTIN'] ?>">
            <input type="hidden" name="IGST_ON_INTRA" value="<?= $converted['IGST_ON_INTRA'] ?>">
            <input type="hidden" name="FOREIGN_CURRENCY" value="<?= isset($converted['FOREIGN_CURRENCY']) ? $converted['FOREIGN_CURRENCY'] : '' ?>">
            <input type="hidden" name="REFUND_CLAIM" value="<?= isset($converted['REFUND_CLAIM']) ? $converted['REFUND_CLAIM'] : 'N' ?>">
            <!-- Seller Metadata is now in the Seller tab -->

            <div class="card card-custom">
                <div class="card-header bg-transparent border-0 pt-4 px-4">
                    <ul class="nav nav-tabs nav-tabs-custom" id="einvoiceTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="master-tab" data-bs-toggle="tab" href="#master" role="tab">
                                <i class="fa fa-file-invoice"></i> Voucher & Items
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="seller-tab" data-bs-toggle="tab" href="#seller" role="tab">
                                <i class="fa fa-store"></i> From (Seller)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="buyer-tab" data-bs-toggle="tab" href="#buyer" role="tab">
                                <i class="fa fa-user-tie"></i> To (Buyer)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="dispatch-tab" data-bs-toggle="tab" href="#dispatch" role="tab">
                                <i class="fa fa-shipping-fast"></i> Dispatch & Shipping
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="transport-tab" data-bs-toggle="tab" href="#transport" role="tab">
                                <i class="fa fa-truck"></i> Transport
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="export-tab" data-bs-toggle="tab" href="#export" role="tab">
                                <i class="fa fa-info-circle"></i> Ref & Export
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tax-tab" data-bs-toggle="tab" href="#tax" role="tab">
                                <i class="fa fa-calculator"></i> Summary
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4">
                    <div class="tab-content" id="einvoiceTabContent">
                        <!-- Master & Items -->
                        <div class="tab-pane fade show active" id="master" role="tabpanel">
                            <div class="row g-3 mb-4">
                                <div class="col-md-3">
                                    <label class="form-label">Document Number</label>
                                    <input type="text" name="DOCUMENT_NUMBER" class="form-control" value="<?= $converted['DOCUMENT_NUMBER'] ?>" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Document Date</label>
                                    <input type="text" name="DOCUMENT_DATE" class="form-control" value="<?= $converted['DOCUMENT_DATE'] ?>" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Document Type</label>
                                    <input type="text" name="DOCUMENT_TYPE" class="form-control" value="<?= empty($converted['DOCUMENT_TYPE']) ? "INV" : $converted['DOCUMENT_TYPE'] ?>" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Supply Type</label>
                                    <input type="text" name="SUPPLY_TYPE" class="form-control" value="<?= empty($converted['SUPPLY_TYPE']) ? "B2B" : $converted['SUPPLY_TYPE'] ?>" readonly>
                                </div>
                            </div>

                            <div class="table-responsive border rounded-3 overflow-hidden">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th width="50">#</th>
                                            <th>Description</th>
                                            <th>HSN Code</th>
                                            <th>Batch / Expiry</th>
                                            <th>Barcode</th>
                                            <th class="text-end">Qty</th>
                                            <th class="text-end">Unit Price</th>
                                            <th class="text-end">Taxable</th>
                                            <th class="text-end">GST</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                            <tr>
                                                <td class="fw-bold text-muted"><?= $item['SlNo'] ?></td>
                                                <td>
                                                    <div class="fw-bold"><?= $item['PrdDesc'] ?></div>
                                                </td>
                                                <td><span class="badge bg-light text-dark"><?= $item['HsnCd'] ?></span></td>
                                                <td>
                                                    <?php if (isset($item['BchDtls']) && !empty($item['BchDtls']['Nm'])): ?>
                                                        <div class="small fw-bold text-primary"><?= $item['BchDtls']['Nm'] ?></div>
                                                        <div class="x-small text-muted"><?= $item['BchDtls']['ExpDt'] ? 'Exp: ' . $item['BchDtls']['ExpDt'] : '' ?></div>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="x-small text-muted"><?= !empty($item['Barcde']) ? $item['Barcde'] : '-' ?></span></td>
                                                <td class="text-end fw-bold"><?= number_format($item['Qty'], 2) ?> <small class="text-muted"><?= $item['Unit'] ?></small></td>
                                                <td class="text-end">₹<?= number_format($item['UnitPrice'], 2) ?></td>
                                                <td class="text-end fw-bold">₹<?= number_format($item['AssAmt'], 2) ?></td>
                                                <td class="text-end">
                                                    <div class="text-primary fw-bold"><?= $item['GstRt'] ?>%</div>
                                                </td>
                                                <td class="text-end fw-bold text-dark">₹<?= number_format($item['TotItemVal'], 2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Seller -->
                        <div class="tab-pane fade" id="seller" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100">
                                        <h5 class="section-title">From (Seller) Identity & Contact</h5>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">GSTIN / UIN <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" name="SELLER_GSTIN" id="SELLER_GSTIN" class="form-control fw-bold text-primary" value="<?= !empty($converted['SELLER_GSTIN']) ? $converted['SELLER_GSTIN'] : (isset($sellerData['SELLER_GSTIN']) ? $sellerData['SELLER_GSTIN'] : '27AAFCP0535R012') ?>" required>
                                                    <button class="btn btn-search-gstin" type="button" id="btn_search_seller_gstin" title="Search GSTIN">
                                                        <i class="fa fa-search"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Legal Name <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_LEGAL_NAME" id="SELLER_LEGAL_NAME" class="form-control" value="<?= !empty($converted['SELLER_LEGAL_NAME']) ? $converted['SELLER_LEGAL_NAME'] : (isset($sellerData['SELLER_LGLNM']) ? $sellerData['SELLER_LGLNM'] : 'NIC company pvt ltd') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Trade Name <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_TRADE_NAME" id="SELLER_TRADE_NAME" class="form-control" value="<?= !empty($converted['SELLER_TRADE_NAME']) ? $converted['SELLER_TRADE_NAME'] : (isset($sellerData['SELLER_TRDNM']) ? $sellerData['SELLER_TRDNM'] : 'NIC Industries') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_PHONE" id="SELLER_PHONE" class="form-control" value="<?= !empty($converted['SELLER_PHONE']) ? $converted['SELLER_PHONE'] : (isset($sellerData['SELLER_PH']) ? $sellerData['SELLER_PH'] : '9000000000') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Email ID <span class="text-danger">*</span></label>
                                                <input type="email" name="SELLER_EMAIL" id="SELLER_EMAIL" class="form-control" value="<?= !empty($converted['SELLER_EMAIL']) ? $converted['SELLER_EMAIL'] : (isset($sellerData['SELLER_EM']) ? $sellerData['SELLER_EM'] : 'abc@gmail.com') ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100">
                                        <h5 class="section-title">Address Details</h5>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Address Line 1 <span class="text-danger">*</span></label>
                                            <input type="text" name="SELLER_ADDRESS1" id="SELLER_ADDRESS1" class="form-control" value="<?= !empty($converted['SELLER_ADDRESS1']) ? $converted['SELLER_ADDRESS1'] : (isset($sellerData['SELLER_ADDR1']) ? $sellerData['SELLER_ADDR1'] : '5th block, kuvempu layout') ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Address Line 2 <span class="text-danger">*</span></label>
                                            <input type="text" name="SELLER_ADDRESS2" id="SELLER_ADDRESS2" class="form-control" value="<?= !empty($converted['SELLER_ADDRESS2']) ? $converted['SELLER_ADDRESS2'] : (isset($sellerData['SELLER_ADDR2']) ? $sellerData['SELLER_ADDR2'] : 'kuvempu layout') ?>" required>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Location / City <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_LOCATION" id="SELLER_LOCATION" class="form-control" value="<?= !empty($converted['SELLER_LOCATION']) ? $converted['SELLER_LOCATION'] : (isset($sellerData['SELLER_LOC']) ? $sellerData['SELLER_LOC'] : 'GANDHINAGAR') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Pincode <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_PINCODE" id="SELLER_PINCODE" class="form-control" value="<?= !empty($converted['SELLER_PINCODE']) ? $converted['SELLER_PINCODE'] : (isset($sellerData['SELLER_PIN']) ? $sellerData['SELLER_PIN'] : '400001') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">State Code <span class="text-danger">*</span></label>
                                                <input type="text" name="SELLER_STATE_CODE" id="SELLER_STATE_CODE" class="form-control" value="<?= !empty($converted['SELLER_STATE_CODE']) ? $converted['SELLER_STATE_CODE'] : (isset($sellerData['SELLER_STCD']) ? $sellerData['SELLER_STCD'] : '27') ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Buyer -->
                        <div class="tab-pane fade" id="buyer" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100">
                                        <h5 class="section-title">To (Buyer) Identity & Contact</h5>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">GSTIN / UIN <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" name="BUYER_GSTIN" id="BUYER_GSTIN" class="form-control fw-bold text-primary" value="<?= $converted['BUYER_GSTIN'] ?>" required>
                                                    <button class="btn btn-search-gstin" type="button" id="btn_search_buyer_gstin" title="Search GSTIN">
                                                        <i class="fa fa-search"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Legal Name <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_LEGAL_NAME" id="BUYER_LEGAL_NAME" class="form-control" value="<?= $converted['BUYER_LEGAL_NAME'] ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Trade Name <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_TRADE_NAME" id="BUYER_TRADE_NAME" class="form-control" value="<?= $converted['BUYER_TRADE_NAME'] ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Phone Number <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_PHONE" id="BUYER_PHONE" class="form-control" value="<?= isset($converted['BUYER_PHONE']) ? $converted['BUYER_PHONE'] : '' ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Email ID <span class="text-danger">*</span></label>
                                                <input type="email" name="BUYER_EMAIL" id="BUYER_EMAIL" class="form-control" value="<?= isset($converted['BUYER_EMAIL']) ? $converted['BUYER_EMAIL'] : '' ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light h-100">
                                        <h5 class="section-title">Address Details</h5>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Address Line 1 <span class="text-danger">*</span></label>
                                            <input type="text" name="BUYER_ADDRESS1" id="BUYER_ADDRESS1" class="form-control" value="<?= $converted['BUYER_ADDRESS1'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Address Line 2 <span class="text-danger">*</span></label>
                                            <input type="text" name="BUYER_ADDRESS2" id="BUYER_ADDRESS2" class="form-control" value="<?= isset($converted['BUYER_ADDRESS2']) ? $converted['BUYER_ADDRESS2'] : '' ?>" required>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Location / City <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_LOCATION" id="BUYER_LOCATION" class="form-control" value="<?= $converted['BUYER_LOCATION'] ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Pincode <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_PINCODE" id="BUYER_PINCODE" class="form-control" value="<?= $converted['BUYER_PINCODE'] ?>" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">State Code <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_STATE_CODE" id="BUYER_STATE_CODE" class="form-control" value="<?= $converted['BUYER_STATE_CODE'] ?>" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold">POS State <span class="text-danger">*</span></label>
                                                <input type="text" name="BUYER_POS" id="BUYER_POS" class="form-control" value="<?= isset($converted['BUYER_POS']) ? $converted['BUYER_POS'] : '' ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dispatch & Shipping -->
                        <div class="tab-pane fade" id="dispatch" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-white shadow-sm h-100">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-primary-light p-2 rounded-3 me-3">
                                                <i class="fa fa-warehouse text-primary"></i>
                                            </div>
                                            <h5 class="mb-0 fw-bold">Dispatch From</h5>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Entity Name</label>
                                                <input type="text" name="DISPATCH_NAME" class="form-control" value="<?= $converted['DISPATCH_NAME'] ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Address Line 1</label>
                                                <input type="text" name="DISPATCH_ADDRESS1" class="form-control" value="<?= $converted['DISPATCH_ADDRESS1'] ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Address Line 2</label>
                                                <input type="text" name="DISPATCH_ADDRESS2" class="form-control" value="<?= isset($converted['DISPATCH_ADDRESS2']) ? $converted['DISPATCH_ADDRESS2'] : '' ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Location</label>
                                                <input type="text" name="DISPATCH_LOCATION" class="form-control" value="<?= $converted['DISPATCH_LOCATION'] ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold">Pincode</label>
                                                <input type="text" name="DISPATCH_PINCODE" class="form-control" value="<?= $converted['DISPATCH_PINCODE'] ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold">State Code</label>
                                                <input type="text" name="DISPATCH_STATE_CODE" class="form-control" value="<?= isset($converted['DISPATCH_STATE_CODE']) ? $converted['DISPATCH_STATE_CODE'] : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-white shadow-sm h-100">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-info-light p-2 rounded-3 me-3">
                                                <i class="fa fa-map-marker-alt text-info"></i>
                                            </div>
                                            <h5 class="mb-0 fw-bold">Ship To</h5>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Recipient GSTIN</label>
                                                <div class="input-group">
                                                    <input type="text" name="SHIP_GSTIN" id="SHIP_GSTIN" class="form-control" value="<?= isset($converted['SHIP_GSTIN']) ? $converted['SHIP_GSTIN'] : '' ?>">
                                                    <button class="btn btn-search-gstin" type="button" id="btn_search_ship_gstin" title="Search GSTIN">
                                                        <i class="fa fa-search"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Legal Name</label>
                                                <input type="text" name="SHIP_NAME" id="SHIP_NAME" class="form-control" value="<?= $converted['SHIP_NAME'] ?>">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Trade Name</label>
                                                <input type="text" name="SHIP_TRADE_NAME" id="SHIP_TRADE_NAME" class="form-control" value="<?= isset($converted['SHIP_TRADE_NAME']) ? $converted['SHIP_TRADE_NAME'] : '' ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Address Line 1</label>
                                                <input type="text" name="SHIP_ADDRESS1" id="SHIP_ADDRESS1" class="form-control" value="<?= $converted['SHIP_ADDRESS1'] ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Address Line 2</label>
                                                <input type="text" name="SHIP_ADDRESS2" id="SHIP_ADDRESS2" class="form-control" value="<?= isset($converted['SHIP_ADDRESS2']) ? $converted['SHIP_ADDRESS2'] : '' ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Location</label>
                                                <input type="text" name="SHIP_LOCATION" id="SHIP_LOCATION" class="form-control" value="<?= $converted['SHIP_LOCATION'] ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold">Pincode</label>
                                                <input type="text" name="SHIP_PINCODE" id="SHIP_PINCODE" class="form-control" value="<?= $converted['SHIP_PINCODE'] ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fw-bold">State Code</label>
                                                <input type="text" name="SHIP_STATE_CODE" id="SHIP_STATE_CODE" class="form-control" value="<?= isset($converted['SHIP_STATE_CODE']) ? $converted['SHIP_STATE_CODE'] : '' ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Transport -->
                        <div class="tab-pane fade" id="transport" role="tabpanel">
                            <div class="row g-4">
                                <div class="col-md-8">
                                    <div class="p-4 border rounded-4 bg-light">
                                        <h5 class="section-title">Logistics Information</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Transport Mode</label>
                                                <select name="TRANSPORT_MODE_CODE" class="form-select">
                                                    <option value="1" <?= $converted['TRANSPORT_MODE_CODE'] == '1' ? 'selected' : '' ?>>Road</option>
                                                    <option value="2" <?= $converted['TRANSPORT_MODE_CODE'] == '2' ? 'selected' : '' ?>>Rail</option>
                                                    <option value="3" <?= $converted['TRANSPORT_MODE_CODE'] == '3' ? 'selected' : '' ?>>Air</option>
                                                    <option value="4" <?= $converted['TRANSPORT_MODE_CODE'] == '4' ? 'selected' : '' ?>>Ship</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Distance (approx. KM)</label>
                                                <div class="input-group">
                                                    <input type="number" name="TRANSPORT_DISTANCE" class="form-control" value="<?= $converted['TRANSPORT_DISTANCE'] ?>">
                                                    <span class="input-group-text bg-white">KM</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Transporter ID</label>
                                                <div class="input-group">
                                                    <input type="text" name="TRANSPORTER_ID" id="TRANSPORTER_ID" class="form-control" value="<?= $converted['TRANSPORTER_ID'] ?>" placeholder="Enter GSTIN">
                                                    <button class="btn btn-search-gstin" type="button" id="btn_search_transporter_gstin" title="Search Transporter ID">
                                                        <i class="fa fa-search"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Transporter Name</label>
                                                <input type="text" name="TRANSPORTER_NAME" id="TRANSPORTER_NAME" class="form-control" value="<?= $converted['TRANSPORTER_NAME'] ?>" placeholder="Enter Name">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Vehicle Number</label>
                                                <input type="text" name="VEHICLE_NO" id="VEHICLE_NO" class="form-control text-uppercase" value="<?= $converted['VEHICLE_NO'] ?>" placeholder="e.g. DL01AB1234">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Vehicle Type</label>
                                                <select name="VEHICLE_TYPE" id="VEHICLE_TYPE" class="form-select">
                                                    <option value="R" <?= $converted['VEHICLE_TYPE'] == 'R' ? 'selected' : '' ?>>Regular</option>
                                                    <option value="O" <?= $converted['VEHICLE_TYPE'] == 'O' ? 'selected' : '' ?>>Over Dimensional Cargo (ODC)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Trans. Doc No</label>
                                                <input type="text" name="TRANSPORTER_DOC_NO" id="TRANSPORTER_DOC_NO" class="form-control" value="<?= isset($converted['TRANSPORTER_DOC_NO']) ? $converted['TRANSPORTER_DOC_NO'] : '' ?>" placeholder="Enter Doc No">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Trans. Doc Date</label>
                                                <input type="text" name="TRANSPORTER_DOC_DATE" id="TRANSPORTER_DOC_DATE" class="form-control" value="<?= isset($converted['TRANSPORTER_DOC_DATE']) ? $converted['TRANSPORTER_DOC_DATE'] : '' ?>" placeholder="DD/MM/YYYY">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-4 border rounded-4 bg-white shadow-sm h-100 d-flex flex-column justify-content-center align-items-center text-center">
                                        <div class="bg-light p-4 rounded-circle mb-3">
                                            <i class="fa fa-truck-moving fa-3x text-muted"></i>
                                        </div>
                                        <h6 class="fw-bold mb-2">Transport Auto-Fill</h6>
                                        <p class="text-muted small">Transport details help in generating E-Way Bill along with E-Invoice.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- References & Export -->
                        <div class="tab-pane fade" id="export" role="tabpanel">
                            <div class="row g-4">
                                <!-- References -->
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light">
                                        <h5 class="section-title">Document References</h5>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label fw-bold">Invoice Remarks</label>
                                                <input type="text" name="INVOICE_REMARKS" class="form-control" value="<?= isset($converted['INVOICE_REMARKS']) ? $converted['INVOICE_REMARKS'] : '' ?>" placeholder="Enter any specific remarks">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">PO Reference</label>
                                                <input type="text" name="PO_REFERENCE" class="form-control" value="<?= isset($converted['PO_REFERENCE']) ? $converted['PO_REFERENCE'] : '' ?>" placeholder="e.g. PO/123">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">PO Date</label>
                                                <input type="text" name="PO_REFERENCE_DATE" class="form-control" value="<?= isset($converted['PO_REFERENCE_DATE']) ? $converted['PO_REFERENCE_DATE'] : '' ?>" placeholder="DD/MM/YYYY">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Period Start</label>
                                                <input type="text" name="INVOICE_PERIOD_START" class="form-control" value="<?= isset($converted['INVOICE_PERIOD_START']) ? $converted['INVOICE_PERIOD_START'] : '' ?>" placeholder="DD/MM/YYYY">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Period End</label>
                                                <input type="text" name="INVOICE_PERIOD_END" class="form-control" value="<?= isset($converted['INVOICE_PERIOD_END']) ? $converted['INVOICE_PERIOD_END'] : '' ?>" placeholder="DD/MM/YYYY">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Export -->
                                <div class="col-md-6">
                                    <div class="p-4 border rounded-4 bg-light">
                                        <h5 class="section-title">Export Information</h5>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Export Country Code</label>
                                                <input type="text" name="EXPORT_COUNTRY" class="form-control" value="<?= isset($converted['EXPORT_COUNTRY']) ? $converted['EXPORT_COUNTRY'] : '' ?>" placeholder="e.g. AE, US">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Port Code</label>
                                                <input type="text" name="PORT_CODE" class="form-control" value="<?= isset($converted['PORT_CODE']) ? $converted['PORT_CODE'] : '' ?>" placeholder="e.g. INMAA1">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Shipping Bill No</label>
                                                <input type="text" name="EXPORT_SHIP_BILL_NO" class="form-control" value="<?= isset($converted['EXPORT_SHIP_BILL_NO']) ? $converted['EXPORT_SHIP_BILL_NO'] : '' ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Shipping Bill Date</label>
                                                <input type="text" name="EXPORT_SHIP_BILL_DATE" class="form-control" value="<?= isset($converted['EXPORT_SHIP_BILL_DATE']) ? $converted['EXPORT_SHIP_BILL_DATE'] : '' ?>" placeholder="DD/MM/YYYY">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Export Duty</label>
                                                <input type="number" step="0.01" name="EXPORT_DUTY" class="form-control" value="<?= isset($converted['EXPORT_DUTY']) ? $converted['EXPORT_DUTY'] : '0.00' ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tax & Value -->
                        <div class="tab-pane fade" id="tax" role="tabpanel">
                            <!-- Hidden Totals for Submission -->
                            <input type="hidden" name="TOTAL_ASSESSABLE_VALUE" value="<?= $converted['TOTAL_ASSESSABLE_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_CGST_VALUE" value="<?= $converted['TOTAL_CGST_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_SGST_VALUE" value="<?= $converted['TOTAL_SGST_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_IGST_VALUE" value="<?= $converted['TOTAL_IGST_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_CESS_VALUE" value="<?= $converted['TOTAL_CESS_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_CESS_VALUE_OF_STATE" value="<?= $converted['TOTAL_CESS_VALUE_OF_STATE'] ?>">
                            <input type="hidden" name="TOTAL_OTHER_CHARGE" value="<?= $converted['TOTAL_OTHER_CHARGE'] ?>">
                            <input type="hidden" name="ROUND_OFF_AMOUNT" value="<?= $converted['ROUND_OFF_AMOUNT'] ?>">
                            <input type="hidden" name="TOTAL_INVOICE_VALUE" value="<?= $converted['TOTAL_INVOICE_VALUE'] ?>">
                            <input type="hidden" name="TOTAL_INVOICE_VALUE_FC" value="<?= $converted['TOTAL_INVOICE_VALUE_FC'] ?>">
                            <input type="hidden" name="TOTAL_DISCOUNT" value="<?= $converted['TOTAL_DISCOUNT'] ?>">

                            <div class="row g-4">
                                <div class="col-md-4">
                                    <div class="summary-card bg-white border border-2 shadow-sm">
                                        <h5 class="section-title">Assessable Value</h5>
                                        <div class="d-flex justify-content-between mb-3">
                                            <span class="text-muted">Net Taxable Value</span>
                                            <span class="fw-bold text-dark">₹<?= number_format($converted['TOTAL_ASSESSABLE_VALUE'], 2) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-0">
                                            <span class="text-muted">Total Other Charges</span>
                                            <span class="fw-bold text-danger">+ ₹<?= number_format($converted['TOTAL_OTHER_CHARGE'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-card bg-white border border-2 shadow-sm">
                                        <h5 class="section-title">Tax Summary</h5>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted small">CGST Total</span>
                                            <span class="fw-bold">₹<?= number_format($converted['TOTAL_CGST_VALUE'], 2) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-muted small">SGST Total</span>
                                            <span class="fw-bold">₹<?= number_format($converted['TOTAL_SGST_VALUE'], 2) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between border-top pt-2">
                                            <span class="text-muted small">IGST Total</span>
                                            <span class="fw-bold text-primary">₹<?= number_format($converted['TOTAL_IGST_VALUE'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="summary-card bg-gradient-purple text-white shadow-lg">
                                        <h5 class="text-white-50 fw-bold mb-4 border-bottom border-white border-opacity-25 pb-2">Final Invoice Value</h5>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Round Off Difference</span>
                                            <span class="fw-bold">₹<?= number_format($converted['ROUND_OFF_AMOUNT'], 2) ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-baseline mt-3">
                                            <span class="fw-bold">Grand Total</span>
                                            <span class="fs-2 fw-bolder">₹<?= number_format($converted['TOTAL_INVOICE_VALUE'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </form>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>
<?php require view_path . "/global/footer.php"; ?>

<script>
    $(document).ready(function () {
        // Search Seller GSTIN API call
        $('#btn_search_seller_gstin').on('click', function () {
            var gstin = $('#SELLER_GSTIN').val().trim();
            if (!gstin) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Input Required',
                    text: 'Please enter a GSTIN before searching.',
                    confirmButtonColor: '#6F42C1'
                });
                return;
            }

            var $btn = $(this);
            var originalContent = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/einvoice/fetch_gstin/' + encodeURIComponent(gstin),
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.SUCCESS == 1 && res.RS) {
                        var rs = res.RS;
                        $('#SELLER_LEGAL_NAME').val(rs.LEGAL_NAME || '');
                        $('#SELLER_TRADE_NAME').val(rs.TRADE_NAME || '');

                        if (rs.ADDRESS) {
                            var addr1 = [rs.ADDRESS.BUILDING_NO, rs.ADDRESS.STREET].filter(Boolean).join(', ');
                            var addr2 = [rs.ADDRESS.LOCALITY, rs.ADDRESS.DISTRICT].filter(Boolean).join(', ');

                            $('#SELLER_ADDRESS1').val(addr1);
                            $('#SELLER_ADDRESS2').val(addr2);
                            $('#SELLER_LOCATION').val(rs.ADDRESS.LOCALITY || rs.ADDRESS.DISTRICT || '');
                            $('#SELLER_PINCODE').val(rs.ADDRESS.PINCODE || '');
                        }

                        // Extract state code from GSTIN first 2 digits
                        if (rs.GSTIN && rs.GSTIN.length >= 2) {
                            $('#SELLER_STATE_CODE').val(rs.GSTIN.substring(0, 2));
                        } else if (gstin.length >= 2) {
                            $('#SELLER_STATE_CODE').val(gstin.substring(0, 2));
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'GSTIN Found',
                            text: 'Seller details updated successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Search Failed',
                            text: res.MASSAGE || res.MESSAGE || 'GSTIN details not found or inactive.',
                            confirmButtonColor: '#6F42C1'
                        });
                    }
                },
                error: function (xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to communicate with the GST verification server.',
                        confirmButtonColor: '#6F42C1'
                    });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalContent);
                }
            });
        });

        // Search Buyer GSTIN API call
        $('#btn_search_buyer_gstin').on('click', function () {
            var gstin = $('#BUYER_GSTIN').val().trim();
            if (!gstin) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Input Required',
                    text: 'Please enter a Buyer GSTIN before searching.',
                    confirmButtonColor: '#6F42C1'
                });
                return;
            }

            var $btn = $(this);
            var originalContent = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/einvoice/fetch_gstin/' + encodeURIComponent(gstin),
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.SUCCESS == 1 && res.RS) {
                        var rs = res.RS;
                        $('#BUYER_LEGAL_NAME').val(rs.LEGAL_NAME || '');
                        $('#BUYER_TRADE_NAME').val(rs.TRADE_NAME || '');

                        if (rs.ADDRESS) {
                            var addr1 = [rs.ADDRESS.BUILDING_NO, rs.ADDRESS.STREET].filter(Boolean).join(', ');
                            var addr2 = [rs.ADDRESS.LOCALITY, rs.ADDRESS.DISTRICT].filter(Boolean).join(', ');

                            $('#BUYER_ADDRESS1').val(addr1);
                            $('#BUYER_ADDRESS2').val(addr2);
                            $('#BUYER_LOCATION').val(rs.ADDRESS.LOCALITY || rs.ADDRESS.DISTRICT || '');
                            $('#BUYER_PINCODE').val(rs.ADDRESS.PINCODE || '');
                        }

                        // Extract state code from GSTIN first 2 digits
                        var stateCode = '';
                        if (rs.GSTIN && rs.GSTIN.length >= 2) {
                            stateCode = rs.GSTIN.substring(0, 2);
                        } else if (gstin.length >= 2) {
                            stateCode = gstin.substring(0, 2);
                        }

                        if (stateCode) {
                            $('#BUYER_STATE_CODE').val(stateCode);
                            $('#BUYER_POS').val(stateCode);
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'GSTIN Found',
                            text: 'Buyer details updated successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Search Failed',
                            text: res.MASSAGE || res.MESSAGE || 'GSTIN details not found or inactive.',
                            confirmButtonColor: '#6F42C1'
                        });
                    }
                },
                error: function (xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to communicate with the GST verification server.',
                        confirmButtonColor: '#6F42C1'
                    });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalContent);
                }
            });
        });

        // Search Ship GSTIN API call
        $('#btn_search_ship_gstin').on('click', function () {
            var gstin = $('#SHIP_GSTIN').val().trim();
            if (!gstin) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Input Required',
                    text: 'Please enter a Ship GSTIN before searching.',
                    confirmButtonColor: '#6F42C1'
                });
                return;
            }

            var $btn = $(this);
            var originalContent = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/einvoice/fetch_gstin/' + encodeURIComponent(gstin),
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.SUCCESS == 1 && res.RS) {
                        var rs = res.RS;
                        $('#SHIP_NAME').val(rs.LEGAL_NAME || '');
                        $('#SHIP_TRADE_NAME').val(rs.TRADE_NAME || '');

                        if (rs.ADDRESS) {
                            var addr1 = [rs.ADDRESS.BUILDING_NO, rs.ADDRESS.STREET].filter(Boolean).join(', ');
                            var addr2 = [rs.ADDRESS.LOCALITY, rs.ADDRESS.DISTRICT].filter(Boolean).join(', ');

                            $('#SHIP_ADDRESS1').val(addr1);
                            $('#SHIP_ADDRESS2').val(addr2);
                            $('#SHIP_LOCATION').val(rs.ADDRESS.LOCALITY || rs.ADDRESS.DISTRICT || '');
                            $('#SHIP_PINCODE').val(rs.ADDRESS.PINCODE || '');
                        }

                        // Extract state code from GSTIN first 2 digits
                        if (rs.GSTIN && rs.GSTIN.length >= 2) {
                            $('#SHIP_STATE_CODE').val(rs.GSTIN.substring(0, 2));
                        } else if (gstin.length >= 2) {
                            $('#SHIP_STATE_CODE').val(gstin.substring(0, 2));
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'GSTIN Found',
                            text: 'Ship details updated successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Search Failed',
                            text: res.MASSAGE || res.MESSAGE || 'GSTIN details not found or inactive.',
                            confirmButtonColor: '#6F42C1'
                        });
                    }
                },
                error: function (xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to communicate with the GST verification server.',
                        confirmButtonColor: '#6F42C1'
                    });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalContent);
                }
            });
        });

        // Search Transporter GSTIN API call
        $('#btn_search_transporter_gstin').on('click', function () {
            var gstin = $('#TRANSPORTER_ID').val().trim();
            if (!gstin) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Input Required',
                    text: 'Please enter a Transporter ID before searching.',
                    confirmButtonColor: '#6F42C1'
                });
                return;
            }

            var $btn = $(this);
            var originalContent = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/einvoice/fetch_gstin/' + encodeURIComponent(gstin),
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res.SUCCESS == 1 && res.RS) {
                        var rs = res.RS;
                        // Use Trade Name first, fallback to Legal Name
                        var transName = rs.TRADE_NAME || rs.LEGAL_NAME || '';
                        $('#TRANSPORTER_NAME').val(transName);

                        Swal.fire({
                            icon: 'success',
                            title: 'Transporter Found',
                            text: 'Transporter name updated successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Search Failed',
                            text: res.MASSAGE || res.MESSAGE || 'Transporter details not found or inactive.',
                            confirmButtonColor: '#6F42C1'
                        });
                    }
                },
                error: function (xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to communicate with the GST verification server.',
                        confirmButtonColor: '#6F42C1'
                    });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalContent);
                }
            });
        });

        // Save/Update Review Data
        $('#btn_save_einvoice').on('click', function () {
            var form = document.getElementById('form_einvoice_review');
            const sellerAddr = ($('#SELLER_ADDRESS1').val() || '').trim();
            const sellerLoc = ($('#SELLER_LOCATION').val() || '').trim();
            const sellerPin = ($('#SELLER_PINCODE').val() || '').trim();
            if (!sellerAddr || !sellerLoc || !sellerPin) {
                const tabTrigger = document.querySelector('[href="#tab-seller"]');
                if (tabTrigger) new bootstrap.Tab(tabTrigger).show();
                toastr.warning('Please complete all required Seller address fields.');
                return;
            }
            const buyerAddr = ($('#BUYER_ADDRESS1').val() || '').trim();
            const buyerLoc = ($('#BUYER_LOCATION').val() || '').trim();
            const buyerPin = ($('#BUYER_PINCODE').val() || '').trim();
            if (!buyerAddr || !buyerLoc || !buyerPin) {
                const tabTrigger = document.querySelector('[href="#tab-buyer"]');
                if (tabTrigger) new bootstrap.Tab(tabTrigger).show();
                setTimeout(() => {
                    if (!buyerAddr) $('#BUYER_ADDRESS1').focus();
                    else if (!buyerLoc) $('#BUYER_LOCATION').focus();
                    else if (!buyerPin) $('#BUYER_PINCODE').focus();
                }, 200);
                toastr.warning('Please complete all required Buyer address fields.');
                return;
            }
            var $btn = $(this);
            var formData = $('#form_einvoice_review').serialize();
            $btn.prop('disabled', true).addClass('opacity-50');
            var originalContent = $btn.html();
            $btn.html('<i class="fa fa-spinner fa-spin me-2"></i>Processing...');
            $.ajax({
                url: '/api/einvoice_api_v1/submit_convert_ewaybill',
                type: 'POST',
                data: formData,
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                dataType: 'json',
                success: function (res) {
                    if (typeof res.SALES_WORKFLOW_URL === 'string' && res.SALES_WORKFLOW_URL.startsWith('/voucher/sale/')) {
                        window.location.assign(res.SALES_WORKFLOW_URL);
                        return false;
                    }
                    if (res.SUCCESS > 0) {
                        alert('Data ' + (res.MESSAGE == 'TXN_CREATED' ? 'Submitted' : 'Updated') + ' Successfully!');
                        // Update URL to the permanent update endpoint
                        window.history.replaceState(null, '', '/einvoice/update_ewaybill/' + res.RS.UUID);
                        // Reload to refresh the state and show IRN button
                        location.reload();
                    } else {
                        alert('Error: ' + res.MESSAGE);
                    }
                },
                error: function () {
                    alert('Server communication error.');
                },
                complete: function () {
                    $btn.prop('disabled', false).removeClass('opacity-50').html(originalContent);
                }
            });
        });
        // Generate E-Way Bill
        $('#btn_generate_irn').on('click', function () {
            var $btn = $(this);
            Swal.fire({
                title: 'Generate E-Way Bill?',
                text: "Proceed to generate E-Way Bill for this invoice? This action will register the transport on the GST Portal.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#6F42C1',
                cancelButtonColor: '#d33',
                confirmButtonText: '<i class="fa fa-rocket me-2"></i>Yes, Generate!',
                cancelButtonText: 'No, Cancel',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '/api/einvoice_api_v1/generate_ewaybill/<?= $converted['ID'] ?>',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                            'mid': <?= Session::getCompanyId() ?>,
                            'uid': <?= Session::getAppUserId() ?>,
                            'channel': 'WEB',
                            'request-on': Date.now()
                        },
                        dataType: 'json'
                    }).then(res => {
                        if (typeof res.SALES_WORKFLOW_URL === 'string' && res.SALES_WORKFLOW_URL.startsWith('/voucher/sale/')) {
                            window.location.assign(res.SALES_WORKFLOW_URL);
                            return false;
                        }
                        if (res.SUCCESS == 1) {
                            return res;
                        }
                        throw new Error(res.MESSAGE || 'Failed to generate E-Way Bill');
                    }).catch(error => {
                        Swal.showValidationMessage(`Error: ${error.message || error}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Success!',
                        text: 'E-Way Bill generated successfully.',
                        icon: 'success',
                        confirmButtonColor: '#6F42C1'
                    }).then(() => {
                        location.reload();
                    });
                }
            });
        });
    });
</script>