<?php require view_path . "/global/head.php"; ?>
<style>
    /* CSS Variables & Design System */
    :root {
        --ai-primary: #4f46e5;
        --ai-primary-hover: #4338ca;
        --ai-primary-glow: rgba(79, 70, 229, 0.22);
        --ai-success: #10b981;
        --ai-cyan: #06b6d4;
        --ai-warning: #f59e0b;
        --ai-danger: #ef4444;
        --ai-slate-900: #0f172a;
        --ai-slate-800: #1e293b;
        --ai-slate-700: #334155;
        --ai-slate-200: #e2e8f0;
        --ai-slate-100: #f1f5f9;
        --ai-slate-50: #f8fafc;
    }

    /* Modern Buttons */
    .btn-ai-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
        color: #ffffff !important;
        border: none;
        font-weight: 600;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.28);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 8px;
    }
    .btn-ai-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
        background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
    }
    .btn-ai-success {
        background: linear-gradient(135deg, #059669 0%, #10b981 100%);
        color: #ffffff !important;
        border: none;
        font-weight: 600;
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.28);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 8px;
    }
    .btn-ai-success:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(16, 185, 129, 0.42);
        background: linear-gradient(135deg, #047857 0%, #059669 100%);
    }


    .stat-icon-lux {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    /* Modal Layout */
    .modal-fullscreen .modal-content {
        background: #f8fafc;
    }
    .modal-header-lux {
        background: #ffffff;
        color: #0f172a;
        border-bottom: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        padding: 10px 20px;
    }
    .modal-header-lux .modal-title {
        color: #0f172a !important;
        font-weight: 700;
        font-size: 16px;
    }
    .modal-header-lux small {
        color: #64748b !important;
        font-size: 12px;
    }
    .split-pane-container {
        display: flex;
        flex-direction: row;
        height: calc(100vh - 110px);
        min-height: 520px;
        gap: 10px;
    }
    .doc-viewer-pane {
        flex: 0 0 42%;
        height: 100%;
        background: #0f172a;
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        position: relative;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        border: 1px solid #1e293b;
    }
    .viewer-toolbar {
        background: rgba(15, 23, 42, 0.95);
        backdrop-filter: blur(10px);
        padding: 8px 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        gap: 6px;
        align-items: center;
        z-index: 10;
        flex-shrink: 0;
    }
    .viewer-btn {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #e2e8f0;
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 5px;
        transition: all 0.15s ease;
    }
    .viewer-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .doc-viewer-body {
        flex: 1;
        overflow: auto;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #1e293b;
        padding: 10px;
    }
    .doc-viewer-body img {
        max-width: 100%;
        border-radius: 6px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.5);
        transition: transform 0.2s ease;
    }
    .doc-viewer-body iframe {
        width: 100%;
        height: 100%;
        border: none;
        border-radius: 6px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.4);
    }

    .doc-form-pane {
        flex: 0 0 58%;
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        gap: 6px;
    }

    /* Stepper Workflow Progress */
    .stepper-nav-lux {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 4px 12px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        flex-shrink: 0;
    }
    .step-node {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        padding: 2px 8px;
        border-radius: 16px;
        transition: all 0.2s ease;
    }
    .step-node.completed {
        background: #ecfdf5;
        color: #059669;
    }
    .step-node.active {
        background: #eef2ff;
        color: #4f46e5;
        box-shadow: 0 0 0 1px rgba(79, 70, 229, 0.25);
    }
    .step-icon-circle {
        width: 17px;
        height: 17px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 9px;
        background: currentColor;
        color: #ffffff;
    }
    .step-node.completed .step-icon-circle { background: #10b981; color: #fff; }
    .step-node.active .step-icon-circle { background: #4f46e5; color: #fff; }

    /* Compact Header Card */
    .compact-header-card {
        flex-shrink: 0;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }
    .compact-header-card .card-header {
        padding: 5px 12px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    .compact-header-card .card-body {
        padding: 6px 12px;
    }
    .compact-header-card .input-group-text {
        font-size: 11px;
        padding: 2px 7px;
        height: 27px;
    }
    .compact-header-card .form-control, .compact-header-card .form-select {
        font-size: 11px;
        height: 27px;
        padding: 2px 6px;
    }

    /* Table Review Card (Flex Grow) */
    .table-card-lux {
        flex: 1 1 auto;
        min-height: 200px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    }
    .table-card-lux .card-header {
        flex-shrink: 0;
        padding: 6px 12px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    .table-card-lux .table-scroll-wrap {
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: auto;
        position: relative;
    }

    /* Segmented Filter */
    .segmented-filter-lux {
        background: #f1f5f9;
        padding: 2px;
        border-radius: 6px;
        display: inline-flex;
        gap: 2px;
    }
    .segmented-filter-lux button {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 10px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 5px;
        transition: all 0.15s ease;
    }
    .segmented-filter-lux button.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }

    /* Table Review Spreadsheets */
    .table-items-review {
        margin-bottom: 0;
        font-size: 11px;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .table-items-review thead th {
        background: #f8fafc;
        color: #334155;
        font-weight: 700;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        padding: 6px 4px;
        border-bottom: 2px solid #cbd5e1;
        border-top: none;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .table-items-review tbody td {
        padding: 4px 4px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        background: #ffffff;
    }
    .table-items-review tbody tr:hover td {
        background-color: #f8fafc;
    }
    .row-matched td {
        background-color: #fafffc !important;
    }
    .row-matched {
        border-left: 3px solid #10b981 !important;
    }
    .row-unmatched td, .row-new-item td {
        background-color: #fffbfa !important;
    }
    .row-unmatched, .row-new-item {
        border-left: 3px solid #ef4444 !important;
    }
    .row-unmatched-highlight td {
        background-color: #fee2e2 !important;
        transition: background-color 0.3s ease;
    }
    .table-items-review input, .table-items-review select {
        font-size: 11px;
        padding: 2px 4px;
        height: 25px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
    }
    .table-items-review input:focus, .table-items-review select:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.15);
        outline: none;
    }
    .orig-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 4px;
        background: #e2e8f0;
        color: #475569;
        font-size: 10px;
        flex-shrink: 0;
        cursor: help;
    }
    .badge-matched-pill {
        background: #ecfdf5;
        color: #059669;
        font-weight: 600;
        font-size: 10px;
        padding: 1px 6px;
        border-radius: 10px;
        border: 1px solid #a7f3d0;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        white-space: nowrap;
    }
    .badge-new-pill {
        background: #ecfeff;
        color: #0891b2;
        font-weight: 600;
        font-size: 10px;
        padding: 1px 6px;
        border-radius: 10px;
        border: 1px solid #a5f3fc;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        white-space: nowrap;
    }
    .badge-suggest-pill {
        background: #fffbeb;
        color: #d97706;
        font-weight: 600;
        font-size: 10px;
        padding: 1px 6px;
        border-radius: 10px;
        border: 1px solid #fde68a;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        white-space: nowrap;
    }

    /* Streamlined Reconciliation Ribbon */
    .reconcile-ribbon-lux {
        flex-shrink: 0;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        border-left: 4px solid #6366f1;
        transition: border-color 0.2s ease;
    }
    .reconcile-ribbon-lux.match-ok {
        border-left-color: #10b981;
    }
    .reconcile-ribbon-lux.match-warn {
        border-left-color: #ef4444;
    }
    .grand-total-pill {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.2);
    }

    /* Modal Footer */
    .modal-footer-lux {
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        padding: 10px 20px;
    }

    /* Pulse dot animation */
    .pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #10b981;
        display: inline-block;
        box-shadow: 0 0 0 rgba(16, 185, 129, 0.5);
        animation: pulse 1.8s infinite;
    }
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
        70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* Modern Dropzone */
    .modern-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        transition: all 0.2s ease;
    }
    .modern-dropzone:hover, .modern-dropzone.dragover {
        border-color: #6366f1;
        background: #eef2ff;
    }

    @media (max-width: 991px) {
        .split-pane-container { flex-direction: column; height: auto; }
        .doc-viewer-pane, .doc-form-pane { flex: 0 0 100%; height: 500px; }
    }

    /* Stackable Quick Create Product Modal */
    #quick_create_product_modal {
        z-index: 1080 !important;
    }
    .modal-backdrop.qp-backdrop {
        z-index: 1075 !important;
    }
</style>

<div class="page-wrapper">
    <div class="content">
        <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
            <div class="page-title">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="ti ti-sparkles me-1"></i>AI Vision Engine</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="pulse-dot me-1"></span>Review & Post Ready</span>
                </div>
                <h4 class="fw-bold mb-1"><i class="ti ti-scan text-primary me-2"></i>Smart Purchase Import (PDF / Image)</h4>
                <p class="text-muted small mb-0">Automated AI Vision Extraction, Supplier & Item Matching with Live Double-Entry ERP Posting</p>
            </div>
            <div class="page-btn d-flex align-items-center gap-2">
                <button type="button" id="LOAD_UPLOAD_BTN" class="btn btn-ai-primary d-inline-flex align-items-center px-3 py-2">
                    <i class="ti ti-cloud-upload fs-18 me-2"></i> Upload Purchase Bill
                </button>
                <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center px-3 py-2" onclick="load_data()">
                    <i class="ti ti-refresh me-1"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Progress Bar for Global Uploads -->
        <div id="upload_progress_wrap" class="progress mb-3" style="display: none; height: 8px; border-radius: 6px;">
            <div id="progress-bar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;"></div>
        </div>

        <!-- Document List Card -->
        <div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="stat-icon-lux bg-light-primary text-primary" style="width: 32px; height: 32px; font-size: 16px;">
                        <i class="ti ti-folder"></i>
                    </span>
                    <h5 class="card-title mb-0 fw-bold">Uploaded Purchase Invoices</h5>
                    <span id="docCountBadge" class="badge bg-light text-dark border ms-1 fs-12">0</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="max-width: 250px;">
                        <span class="input-group-text bg-light border-end-0"><i class="ti ti-search text-muted"></i></span>
                        <input type="text" id="invoiceSearchInput" class="form-control border-start-0" placeholder="Search supplier, bill #...">
                    </div>
                    <span class="badge bg-light text-muted border px-2 py-1"><i class="ti ti-refresh me-1"></i>Auto-Refreshes</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="documentsTable">
                        <thead class="table-light text-nowrap">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th>Invoice Info / Supplier</th>
                                <th>File Name</th>
                                <th class="text-center">Doc Preview</th>
                                <th class="text-center">Items</th>
                                <th class="text-center">Processing Status</th>
                                <th class="text-center">Created At</th>
                                <th class="text-center">Voucher #</th>
                                <th class="text-center" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="documentsTableBody">
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div> Loading invoices...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php require view_path . "/global/company_footer.php"; ?>
</div>

<!-- Upload Offcanvas Drawer -->
<div class="sidebar-themesettings offcanvas offcanvas-end shadow-lg" id="upload_document_sidebar" style="width: 460px;">
    <div class="offcanvas-header bg-dark text-white d-flex align-items-center justify-content-between px-4 py-3 border-bottom border-secondary">
        <div class="d-flex align-items-center gap-3">
            <div class="stat-icon-lux bg-primary text-white" style="width:36px;height:36px;font-size:18px;">
                <i class="ti ti-cloud-upload"></i>
            </div>
            <div>
                <h6 class="mb-0 text-white fw-bold">Upload Purchase Bill</h6>
                <small class="text-light opacity-75">Multi-modal AI Vision Extraction</small>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-4">
        <form id="uploadForm" enctype="multipart/form-data">
            <div class="form-group mb-3">
                <label class="form-label fw-bold text-dark small text-uppercase">Select Invoice File (PDF / JPG / PNG / WEBP):</label>
                <div class="modern-dropzone position-relative p-4 text-center" id="invoiceDropZone" style="cursor: pointer; min-height: 190px;">
                    <input type="file" name="file" id="invoiceFileInput" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 50;">
                    <div id="dropzonePrompt" style="pointer-events: none;">
                        <div class="stat-icon-lux bg-light-primary text-primary mx-auto mb-2" style="width: 50px; height: 50px; font-size: 24px;">
                            <i class="ti ti-cloud-upload"></i>
                        </div>
                        <h6 class="mb-1 text-dark fw-bold">Click to browse or drag & drop invoice</h6>
                        <small class="text-muted d-block mb-3">Supports PDF, JPG, PNG, WEBP files up to 25MB</small>
                        <button type="button" class="btn btn-sm btn-outline-primary px-3 rounded-pill fw-semibold">Browse Invoice File</button>
                    </div>
                    <div id="dropzoneSelectedFile" class="d-none" style="pointer-events: none;">
                        <div class="stat-icon-lux bg-light-success text-success mx-auto mb-2" style="width: 50px; height: 50px; font-size: 24px;">
                            <i class="ti ti-file-check"></i>
                        </div>
                        <h6 class="mb-1 text-dark fw-bold" id="selectedFileNameDisplay">File selected</h6>
                        <small class="text-muted d-block" id="selectedFileSizeDisplay"></small>
                        <span class="badge bg-light text-primary border mt-2">Click to replace file</span>
                    </div>
                </div>
            </div>

            <div class="card bg-light border-0 rounded-3 p-3 mb-3">
                <h6 class="fw-bold small text-dark mb-2"><i class="ti ti-sparkles text-primary me-1"></i>AI Vision Auto-Extracts:</h6>
                <div class="row g-2 small text-muted">
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>Vendor GSTIN & Name</div>
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>Invoice Date & Bill #</div>
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>HSN Codes & Batch</div>
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>Expiry & Free Scheme</div>
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>Discount & Rates</div>
                    <div class="col-6"><i class="ti ti-check text-success me-1"></i>CGST/SGST/IGST Splits</div>
                </div>
            </div>

            <button type="button" class="btn btn-ai-primary w-100 py-2 fs-14 fw-bold" id="submitUploadBtn">
                <i class="ti ti-scan me-1"></i> Upload & Extract with AI
            </button>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- SPLIT-SCREEN SMART PURCHASE REVIEW & VERIFICATION MODAL -->
<!-- ========================================================================= -->
<div class="modal fade" id="smart_review_modal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header modal-header-lux d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-lux bg-light-primary text-primary" style="width: 38px; height: 38px; font-size: 19px;">
                        <i class="ti ti-scan"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="modal-title text-dark mb-0 fw-bold">Verify & Post Purchase Invoice</h5>
                            <span id="reviewDocBadge" class="badge bg-light text-primary border border-primary-subtle px-2 fw-semibold">Doc ID: #</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 fw-semibold"><span class="pulse-dot me-1"></span>Extracted</span>
                        </div>
                        <small class="text-muted">Review extracted supplier details, match ERP inventory & confirm voucher</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center fw-semibold" id="reExtractBtn">
                        <i class="ti ti-refresh me-1"></i> Re-Extract AI
                    </button>
                    <button type="button" class="btn btn-sm btn-ai-success px-3 fw-bold d-inline-flex align-items-center shadow-sm" id="postPurchaseVoucherBtn">
                        <i class="ti ti-check me-1"></i> Approve & Post Purchase
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-2 bg-light">
                <div class="split-pane-container">

                    <!-- LEFT PANE: DOCUMENT VIEWER -->
                    <div class="doc-viewer-pane">
                        <div class="viewer-toolbar justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti ti-file-text text-primary"></i>
                                <span class="small text-truncate text-light fw-semibold" id="viewerFileName" style="max-width: 240px;">Invoice Preview</span>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="viewer-btn" id="zoomInBtn" title="Zoom In"><i class="ti ti-zoom-in"></i></button>
                                <button type="button" class="viewer-btn" id="zoomOutBtn" title="Zoom Out"><i class="ti ti-zoom-out"></i></button>
                                <button type="button" class="viewer-btn" id="zoomResetBtn" title="Reset Zoom"><i class="ti ti-arrows-maximize"></i></button>
                                <a href="#" target="_blank" id="openExternalDocBtn" class="viewer-btn" title="Open in New Tab"><i class="ti ti-external-link"></i></a>
                            </div>
                        </div>
                        <div class="doc-viewer-body" id="docViewerContainer">
                            <div class="text-center text-light p-4">
                                <div class="spinner-border text-primary mb-2"></div>
                                <p class="text-muted small">Loading document preview...</p>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT PANE: INTERACTIVE ERP PURCHASE WORKBENCH -->
                    <div class="doc-form-pane">
                        <!-- Step-by-Step Workflow Progress Tracker (Slim) -->
                        <div class="stepper-nav-lux">
                            <div class="d-flex align-items-center justify-content-between text-center small flex-wrap gap-1">
                                <div class="step-node completed">
                                    <span class="step-icon-circle"><i class="ti ti-check"></i></span>
                                    <span>1. Upload Staged</span>
                                </div>
                                <i class="ti ti-chevron-right text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
                                <div class="step-node active" id="stepIndicatorHeader">
                                    <span class="step-icon-circle">2</span>
                                    <span>2. Supplier & Header</span>
                                </div>
                                <i class="ti ti-chevron-right text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
                                <div class="step-node active" id="stepIndicatorItems">
                                    <span class="step-icon-circle">3</span>
                                    <span>3. Item Mapping</span>
                                </div>
                                <i class="ti ti-chevron-right text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
                                <div class="step-node" id="stepIndicatorPost">
                                    <span class="step-icon-circle" style="background:#94a3b8;">4</span>
                                    <span>4. DB Post</span>
                                </div>
                            </div>
                        </div>

                        <!-- Duplicate Invoice Alert Banner (Clean, Wrapped) -->
                        <div id="duplicateInvoiceAlert" class="alert alert-danger py-1 px-3 mb-1 shadow-sm d-none align-items-center justify-content-between border-danger rounded-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="ti ti-alert-triangle fs-18 text-danger flex-shrink-0"></i>
                                <div style="font-size: 11px;">
                                    <strong class="text-danger">Duplicate Detected:</strong>
                                    <span id="duplicateAlertText" class="ms-1">This invoice is already recorded in BharatERP.</span>
                                </div>
                            </div>
                            <span class="badge bg-danger text-white flex-shrink-0 ms-2" style="font-size: 10px;">Already In System</span>
                        </div>

                        <!-- 1. Compact Supplier & Invoice Header Card -->
                        <div class="compact-header-card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-primary fw-bold small"><i class="ti ti-building-store me-1"></i>1. Invoice & Supplier Details</span>
                                    <span id="supplierMatchBadge" class="badge-matched-pill">Supplier Matched</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-xs btn-link text-muted p-0 text-decoration-none" id="toggleHeaderDetailsBtn" style="font-size: 11px;">
                                        <i class="ti ti-chevron-down" id="headerChevronIcon"></i> <span id="headerToggleText">More Details</span>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-1 align-items-center">
                                    <!-- Row 1: Core Fields -->
                                    <div class="col-md-5">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted fw-semibold">Supplier <span class="text-danger">*</span></span>
                                            <select class="form-select" id="supplierSelect">
                                                <option value="0">-- Select Existing Ledger --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted fw-semibold">Inv #</span>
                                            <input type="text" class="form-control" id="invoiceNumberInput" placeholder="Bill No">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted fw-semibold">Date</span>
                                            <input type="date" class="form-control" id="invoiceDateInput">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted fw-semibold">Godown</span>
                                            <select class="form-select" id="godownSelect">
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Row 2: Secondary / Tax Details -->
                                    <div class="col-md-4">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted">On Bill</span>
                                            <input type="text" class="form-control" id="supplierNameInput" placeholder="Extracted Vendor Name">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light text-muted">GSTIN</span>
                                            <input type="text" class="form-control" id="supplierGstinInput" placeholder="15-digit GSTIN">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <select class="form-select" id="taxTypeSelect" title="Tax Type">
                                            <option value="GST">GST (Intra: CGST+SGST)</option>
                                            <option value="IGST">IGST (Inter-State)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="input-group input-group-sm" title="Are rates on the physical bill inclusive or exclusive of GST?">
                                            <span class="input-group-text bg-light text-primary"><i class="ti ti-calculator"></i></span>
                                            <select class="form-select fw-semibold" id="taxInclusiveSelect">
                                                <option value="0">Rates Excl. Tax (+GST)</option>
                                                <option value="1">Rates Incl. Tax (In-Tax)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Collapsible Extra Fields (State, Phone, Bill Discount) -->
                                    <div class="col-12" id="extraHeaderFields" style="display: none;">
                                        <div class="row g-1 pt-1 border-top mt-1">
                                            <div class="col-md-4">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-light text-muted">State</span>
                                                    <input type="text" class="form-control" id="supplierStateInput" placeholder="Supplier State">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-light text-muted">Phone</span>
                                                    <input type="text" class="form-control" id="supplierPhoneInput" placeholder="Phone Number">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="input-group input-group-sm" title="Overall Bill Discount from invoice">
                                                    <span class="input-group-text bg-light text-danger fw-semibold">Bill Disc (₹)</span>
                                                    <input type="number" step="0.01" class="form-control text-end text-danger fw-semibold" id="headerDiscountInput" value="0.00" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. High-Density Line Items Table Card (Flex-Grow) -->
                        <div class="table-card-lux">
                            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="text-dark fw-bold small"><i class="ti ti-list-check me-1 text-primary"></i>2. Line Items & Product Mapping</span>
                                    <span id="itemsSummaryBadge" class="badge bg-light text-dark border px-2 py-1">0 Items</span>
                                    <span id="itemsMatchedBadge" class="badge-matched-pill">0 Matched</span>
                                    <span id="itemsNewBadge" class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-bold">0 Unmatched</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <div class="segmented-filter-lux" id="itemFilterBtnGroup">
                                        <button type="button" class="active" data-filter="all">All</button>
                                        <button type="button" data-filter="matched"><i class="ti ti-check me-1"></i>Matched</button>
                                        <button type="button" data-filter="unmatched" id="filterUnmatchedBtn"><i class="ti ti-alert-triangle me-1 text-danger"></i>Unmatched</button>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-primary text-primary fw-semibold" id="openQuickCreateProductGlobalBtn" title="Create a new product in ERP master">
                                        <i class="ti ti-box me-1"></i> + New Product
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger fw-semibold" id="btnFilterUnmatchedGlobal" title="Filter and review only unmatched items">
                                        <i class="ti ti-alert-triangle me-1 text-danger"></i> View Unmatched
                                    </button>
                                    <button type="button" class="btn btn-xs btn-ai-primary fw-semibold" id="addBlankLineBtn">
                                        <i class="ti ti-plus me-1"></i> Add Line
                                    </button>
                                </div>
                            </div>
                            <!-- Unmatched Items Warning Banner -->
                            <div id="unmatchedWarningBanner" class="alert alert-danger py-1 px-3 m-2 mb-1 d-none align-items-center justify-content-between border-danger rounded-2 shadow-sm" style="font-size: 11px;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="ti ti-alert-triangle fs-16 text-danger flex-shrink-0"></i>
                                    <div>
                                        <strong class="text-danger">Matching Required:</strong>
                                        <span id="unmatchedBannerText" class="ms-1">There are item(s) without matching. You cannot post until all items are matched to ERP products.</span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-xs btn-danger text-white py-0 px-2 fw-semibold" onclick="filter_item_rows('unmatched')">
                                    <i class="ti ti-filter me-1"></i> View Unmatched
                                </button>
                            </div>
                            <div class="table-scroll-wrap">
                                <table class="table table-items-review mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 25px;" class="text-center">#</th>
                                            <th style="min-width: 260px;">Product & Mapped ERP Product</th>
                                            <th style="width: 65px;">HSN</th>
                                            <th style="width: 65px;">Batch</th>
                                            <th style="width: 55px;">Expiry</th>
                                            <th style="width: 45px;" class="text-end">Qty</th>
                                            <th style="width: 40px;" class="text-end">Free</th>
                                            <th style="width: 45px;" class="text-center">Unit</th>
                                            <th style="width: 72px;" class="text-end">Rate (₹)</th>
                                            <th style="width: 42px;" class="text-end">Disc%</th>
                                            <th style="width: 55px;">GST%</th>
                                            <th style="width: 72px;" class="text-end">Taxable(₹)</th>
                                            <th style="width: 78px;" class="text-end">Total(₹)</th>
                                            <th style="width: 26px;" class="text-center"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="reviewItemsTableBody">
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- 3. Streamlined Reconciliation Ribbon -->
                        <div class="reconcile-ribbon-lux" id="mathReconcileCard">
                            <div class="d-flex align-items-center justify-content-between p-2 flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="small fw-bold text-dark"><i class="ti ti-scale me-1 text-primary"></i>Audit:</span>
                                    <span id="reconcileStatusBadge" class="badge-matched-pill"><i class="ti ti-circle-check"></i> Totals Match</span>
                                    <div class="small text-muted d-inline-flex align-items-center gap-1 border-start ps-2" style="font-size: 11px;">
                                        <span>Bill: <strong>₹<span id="extractedGrandTotalDisplay">0.00</span></strong></span>
                                        <span class="text-muted">vs</span>
                                        <span>Calc: <strong>₹<span id="calculatedGrandTotalDisplay">0.00</span></strong></span>
                                    </div>
                                    <div id="roundOffAutoFixWrap" style="display: none;">
                                        <button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold border-warning py-0 px-2" id="autoFixRoundOffBtn" style="height: 24px; font-size: 11px;">
                                            <i class="ti ti-wand me-1 text-warning"></i> <span id="autoFixRoundOffBtnText">Fix Diff</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-3 ms-auto flex-wrap">
                                    <div class="d-flex align-items-center gap-1 small">
                                        <span class="text-muted" style="font-size: 11px;">Taxable:</span>
                                        <span class="fw-bold" style="font-size: 12px;">₹<span id="dispTaxableTotal">0.00</span></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 small">
                                        <span class="text-muted" style="font-size: 11px;">Tax:</span>
                                        <span class="fw-bold text-primary" style="font-size: 12px;">₹<span id="dispTaxTotal">0.00</span></span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 small" title="Overall Bill Discount (₹)">
                                        <span class="text-muted" style="font-size: 11px;">Discount:</span>
                                        <input type="number" step="0.01" class="form-control form-control-sm text-end py-0 text-danger fw-semibold" id="discountAmountInput" value="0.00" style="width: 65px; height: 24px; font-size: 11px;" placeholder="0.00">
                                    </div>
                                    <div class="d-flex align-items-center gap-1 small">
                                        <span class="text-muted" style="font-size: 11px;">Freight:</span>
                                        <input type="number" step="0.01" class="form-control form-control-sm text-end py-0" id="extraChargesInput" value="0.00" style="width: 60px; height: 24px; font-size: 11px;">
                                    </div>
                                    <div class="d-flex align-items-center gap-1 small">
                                        <span class="text-muted" style="font-size: 11px;">RoundOff:</span>
                                        <input type="number" step="0.01" class="form-control form-control-sm text-end py-0" id="roundOffInput" value="0.00" style="width: 55px; height: 24px; font-size: 11px;">
                                    </div>
                                    <div class="grand-total-pill d-flex align-items-center gap-2 px-3 py-1 rounded-pill">
                                        <span class="text-white-50 text-uppercase fw-semibold" style="font-size: 10px;">Grand Total:</span>
                                        <span class="fw-bold text-white fs-14">₹<span id="dispGrandTotal">0.00</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer modal-footer-lux d-flex justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close & Save Progress</button>
                    <small class="text-muted d-none d-md-inline"><i class="ti ti-shield-check me-1 text-success"></i>Zero stock commitment until approval. All inventory and ledgers are posted in an atomic transaction.</small>
                </div>
                <button type="button" class="btn btn-ai-success px-4" id="postPurchaseVoucherBottomBtn">
                    <i class="ti ti-check me-1"></i> Approve & Post Purchase to ERP
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- QUICK CREATE PRODUCT MODAL (Stackable above Smart Review Modal) -->
<!-- ========================================================================= -->
<div class="modal fade" id="quick_create_product_modal" tabindex="-1" aria-labelledby="quickCreateProductModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
            <!-- Modal Header -->
            <div class="modal-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="stat-icon-lux bg-light-primary text-primary" style="width: 36px; height: 36px; font-size: 18px;">
                        <i class="ti ti-box"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="quickCreateProductModalLabel">Quick Create Product Master</h5>
                        <small class="text-muted">Save new inventory item directly to ERP master & link to invoice</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Form -->
            <form id="quick_create_product_form" autocomplete="off">
                <div class="modal-body p-4 bg-light">
                    <!-- Hidden Target Row Tracking -->
                    <input type="hidden" id="quick_product_target_row" value="">
                    
                    <!-- Hidden Required Fields for quick_create_product -->
                    <input type="hidden" name="GROUP_ID" id="qp_GROUP_ID" value="1">
                    <input type="hidden" name="GROUP_NAME" id="qp_GROUP_NAME" value="PRIMARY">
                    <input type="hidden" name="CATEGORY_ID" id="qp_CATEGORY_ID" value="2">
                    <input type="hidden" name="CATEGORY_NAME" id="qp_CATEGORY_NAME" value="GENERAL">
                    <input type="hidden" name="BRAND_ID" id="qp_BRAND_ID" value="1">
                    <input type="hidden" name="BRAND_NAME" id="qp_BRAND_NAME" value="NONBRAND">
                    <input type="hidden" name="SHORT_CODE" id="qp_SHORT_CODE" value="">
                    <input type="hidden" name="PACKING" value="0">
                    <input type="hidden" name="PACKING_UNIT" value="">
                    <input type="hidden" name="DESCRIPTION" value="">
                    <input type="hidden" name="RACK_NO" value="">
                    <input type="hidden" name="SELF_NO" value="">
                    <input type="hidden" name="ALT_UNIT" id="qp_ALT_UNIT" value="NOS">
                    <input type="hidden" name="UNIT_CONVERSION" value="1">
                    <input type="hidden" name="TAX_TYPE" id="qp_TAX_TYPE" value="INCLUSIVE">
                    <input type="hidden" name="TAX_CAL_TYPE" id="qp_TAX_CAL_TYPE" value="I">
                    <input type="hidden" name="TAX_PERCENTAGE" id="qp_TAX_PERCENTAGE" value="18">
                    <input type="hidden" name="GST_PERCENTAGE" id="qp_GST_PERCENTAGE" value="18">
                    <input type="hidden" name="VAT_PERCENTAGE" value="0">
                    <input type="hidden" name="CESS_PERCENTAGE" value="0">
                    <input type="hidden" name="IS_GST_RCM" value="N">
                    <input type="hidden" name="COST_WITH_TAX_SU" id="qp_COST_WITH_TAX_SU" value="0">
                    <input type="hidden" name="PRICE_WITH_TAX_SU" id="qp_PRICE_WITH_TAX_SU" value="0">
                    <input type="hidden" name="MIN_MARGIN_P" value="0">

                    <div class="card border-0 shadow-sm p-3 mb-3 bg-white" style="border-radius: 8px;">
                        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                            <i class="ti ti-info-circle me-1"></i> 1. Product Identity & Basic Details
                        </h6>
                        <div class="row g-2">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold text-dark small mb-1">Product / Item Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="ITEM_NAME" id="qp_ITEM_NAME" placeholder="e.g. ULTRA TECH CEMENT 50KG" required oninput="this.value = this.value.toUpperCase();">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">Barcode / Item Code</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control" name="ITEM_CODE" id="qp_ITEM_CODE" placeholder="Auto / Scan" oninput="this.value = this.value.toUpperCase();">
                                    <button class="btn btn-outline-secondary" type="button" id="btnGenItemCode" title="Generate Barcode"><i class="ti ti-barcode"></i></button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">HSN / SAC Code</label>
                                <input type="text" class="form-control form-control-sm" name="HSN_CODE" id="qp_HSN_CODE" placeholder="e.g. 252329">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">Base Unit <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" name="UNIT" id="qp_UNIT" required>
                                    <option value="NOS">NOS - Numbers</option>
                                    <option value="PCS">PCS - Pieces</option>
                                    <option value="BOX">BOX - Box</option>
                                    <option value="BTL">BTL - Bottle</option>
                                    <option value="KG">KG - Kilograms</option>
                                    <option value="MTR">MTR - Meters</option>
                                    <option value="PKT">PKT - Packets</option>
                                    <option value="SET">SET - Sets</option>
                                    <option value="CAN">CAN - Cans</option>
                                    <option value="DOZ">DOZ - Dozen</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">Warehouse / Godown <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" name="GODOWN_ID" id="qp_GODOWN_ID">
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-3 mb-3 bg-white" style="border-radius: 8px;">
                        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                            <i class="ti ti-calculator me-1"></i> 2. Statutory & Tax Setup
                        </h6>
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small mb-1">Tax Class / GST Rate <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" name="TAX_CLASS" id="qp_TAX_CLASS" required>
                                    <option value="1" data-tax="18" data-type="INCLUSIVE" data-nature="I">GST 18%</option>
                                    <option value="2" data-tax="12" data-type="INCLUSIVE" data-nature="I">GST 12%</option>
                                    <option value="3" data-tax="5" data-type="INCLUSIVE" data-nature="I">GST 5%</option>
                                    <option value="4" data-tax="28" data-type="INCLUSIVE" data-nature="I">GST 28%</option>
                                    <option value="5" data-tax="0" data-type="INCLUSIVE" data-nature="I">GST 0% / Exempt</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <div class="p-2 rounded bg-light border d-flex align-items-center justify-content-between mt-md-3">
                                    <span class="small text-muted">Applied GST:</span>
                                    <span class="badge bg-primary px-2 py-1 fs-12 fw-bold" id="qp_tax_badge">18% GST</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-3 mb-0 bg-white" style="border-radius: 8px;">
                        <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                            <i class="ti ti-currency-rupee me-1"></i> 3. Pricing & Batch Details
                        </h6>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">Purchase Price (₹) <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="any" min="0" class="form-control fw-bold" name="COST_WITH_TAX" id="qp_COST_WITH_TAX" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">Selling Price (₹) <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="any" min="0" class="form-control fw-bold text-success" name="PRICE_WITH_TAX" id="qp_PRICE_WITH_TAX" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1">MRP (₹) <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="any" min="0" class="form-control fw-bold text-primary" name="MRP_SU" id="qp_MRP_SU" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small mb-1">Batch Number</label>
                                <input type="text" class="form-control form-control-sm" name="BATCH_NO" id="qp_BATCH_NO" placeholder="e.g. BATCH-001" oninput="this.value = this.value.toUpperCase();">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark small mb-1">Expiry Date (mm-yyyy)</label>
                                <input type="text" class="form-control form-control-sm" name="EXP_DATE" id="qp_EXP_DATE" placeholder="e.g. 12-2026">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer bg-white border-top py-2 px-4 d-flex align-items-center justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">
                        <i class="ti ti-x me-1"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-ai-primary btn-sm px-4 fw-bold" id="btnSaveQuickProduct">
                        <i class="ti ti-check me-1"></i> Save & Link Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require view_path . "/global/footer.php"; ?>

<script>
    let masterList = [];
    let currentDocDetails = null;
    let erpItemList = [];
    let erpLedgerList = [];
    let erpGodownList = [];
    let quickTaxClasses = [];
    let zoomLevel = 1.0;

    $(document).ready(() => {
        load_data();
        init_upload_handlers();
        init_review_handlers();
        load_quick_tax_and_units();

        $("#invoiceSearchInput").on("keyup search input", function () {
            renderDocumentsTable();
        });
    });

    const init_upload_handlers = () => {
        $("#LOAD_UPLOAD_BTN").on("click", () => {
            $("#upload_document_sidebar").offcanvas("show");
        });

        const $fileInput = $("#invoiceFileInput");
        const $dropZone = $("#invoiceDropZone");
        const $prompt = $("#dropzonePrompt");
        const $selected = $("#dropzoneSelectedFile");

        $fileInput.on("change", function () {
            const f = this.files[0];
            if (f) {
                $("#selectedFileNameDisplay").text(f.name);
                $("#selectedFileSizeDisplay").text((f.size / 1024).toFixed(1) + " KB | " + (f.type || "Document"));
                $prompt.addClass("d-none");
                $selected.removeClass("d-none");
                $dropZone.addClass("border-success bg-light");
            } else {
                $prompt.removeClass("d-none");
                $selected.addClass("d-none");
                $dropZone.removeClass("border-success bg-light");
            }
        });

        $dropZone.on("dragover dragenter", function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropZone.addClass("border-primary bg-light-primary");
        });

        $dropZone.on("dragleave dragend drop", function (e) {
            e.preventDefault();
            e.stopPropagation();
            $dropZone.removeClass("border-primary bg-light-primary");
        });

        $("#submitUploadBtn").on("click", () => {
            uploadInvoiceDocument();
        });
    };

    const uploadInvoiceDocument = () => {
        const fileInput = $('#invoiceFileInput')[0];
        const file = fileInput ? fileInput.files[0] : null;

        if (!file) {
            alert("Please select a PDF or Image file first.");
            return;
        }

        const formData = new FormData();
        formData.append('file', file);

        const $btn = $('#submitUploadBtn');
        const $progressWrap = $('#upload_progress_wrap');
        const $progressBar = $('#progress-bar');

        $.ajax({
            url: '/api/documents/fileUpload_purchase',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: formData,
            processData: false,
            contentType: false,
            xhr: function () {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener("progress", function (evt) {
                    if (evt.lengthComputable) {
                        const percent = Math.round((evt.loaded / evt.total) * 100);
                        $progressBar.css("width", percent + "%");
                    }
                }, false);
                return xhr;
            },
            beforeSend: function () {
                $btn.html('<i class="spinner-border spinner-border-sm me-1"></i> Extracting AI Data...').prop('disabled', true);
                $progressWrap.show();
                $progressBar.css("width", "10%").text("Uploading & Processing...");
            },
            success: function (response) {
                let json = {};
                try {
                    json = typeof response === 'string' ? JSON.parse(response) : response;
                } catch (e) {
                    json = {SUCCESS: 0, MESSAGE: response};
                }

                if (parseInt(json.SUCCESS) === 1) {
                    $("#upload_document_sidebar").offcanvas("hide");
                    $('#uploadForm')[0].reset();
                    $("#dropzonePrompt").removeClass("d-none");
                    $("#dropzoneSelectedFile").addClass("d-none");
                    $("#invoiceDropZone").removeClass("border-success bg-light");
                    load_data();

                    // If extraction is already REVIEW_READY, open the review screen immediately with full bundled data!
                    if (json.STATUS === "REVIEW_READY" && json.RS) {
                        if (json.RS.DOCUMENT && json.RS.LEDGERS) {
                            open_smart_review_modal(json.RS.DOCUMENT.ID, json.RS);
                        } else if (json.RS.DOCUMENT_ID) {
                            open_smart_review_modal(json.RS.DOCUMENT_ID);
                        }
                    }
                } else {
                    alert("Upload Failed: " + (json.MESSAGE || "Unknown error"));
                }
            },
            error: function (xhr, status, error) {
                alert("Upload error: " + error);
            },
            complete: function () {
                $btn.html('<i class="ti ti-scan me-1"></i> Upload & Extract with AI').prop('disabled', false);
                $progressWrap.hide();
                $progressBar.css("width", "0%");
            }
        });
    };

    const load_data = () => {
        $.ajax({
            url: "/api/documents/purchase",
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = {};
                try {
                    json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                } catch (e) {
                    json = {SUCCESS: 0, RS: []};
                }
                masterList = parseInt(json.SUCCESS) > 0 && Array.isArray(json.RS) ? json.RS : [];
                updateDataTable();
                updateStats();
            }
        });
    };

    const updateStats = () => {
        let total = masterList.length;
        let ready = masterList.filter(d => d.PROCESSING_STATUS === 'REVIEW_READY').length;
        let completed = masterList.filter(d => d.PROCESSING_STATUS === 'COMPLETED').length;

        if ($('#docCountBadge').length) $('#docCountBadge').text(total);
        if ($('#stat_total_docs').length) $('#stat_total_docs').text(total);
        if ($('#stat_ready_docs').length) $('#stat_ready_docs').text(ready);
        if ($('#stat_completed_docs').length) $('#stat_completed_docs').text(completed);
    };

    const renderDocumentsTable = () => {
        const $tbody = $("#documentsTableBody");
        $tbody.empty();

        let searchTerm = ($("#invoiceSearchInput").val() || "").trim().toLowerCase();
        let displayList = masterList;

        if (searchTerm) {
            displayList = masterList.filter(data => {
                let parsedObj = null;
                try {
                    if (data.PROCESSED_DATA) parsedObj = JSON.parse(data.PROCESSED_DATA);
                } catch (e) {}

                let supplier = (parsedObj && parsedObj.COMPANY_NAME ? parsedObj.COMPANY_NAME : (data.PROCESS_NOTE || '')).toLowerCase();
                let invNo = (parsedObj && parsedObj.INVOICE_NUMBER ? parsedObj.INVOICE_NUMBER : '').toLowerCase();
                let fileName = (data.FILE_NAME || '').toLowerCase();
                let masterId = (data.MASTER_ID || '').toString();
                let status = (data.PROCESSING_STATUS || '').toLowerCase();

                return supplier.includes(searchTerm) || invNo.includes(searchTerm) || fileName.includes(searchTerm) || masterId.includes(searchTerm) || status.includes(searchTerm);
            });
        }

        if (!displayList || displayList.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="ti ti-file-search fs-36 d-block mb-2 text-secondary opacity-50"></i>
                        <h6 class="fw-semibold text-secondary mb-1">${searchTerm ? 'No Matching Invoices Found' : 'No Purchase Invoices Found'}</h6>
                        <p class="small text-muted mb-0">${searchTerm ? 'Try searching with a different keyword.' : 'Upload a PDF or image bill to start automated AI extraction.'}</p>
                    </td>
                </tr>
            `);
            return;
        }

        let rowsHtml = '';
        for (let i = 0; i < displayList.length; i++) {
            let data = displayList[i];

            // Status badge logic
            let statusHtml = '';
            let actionHtml = '';

            let parsedObj = null;
            try {
                if (data.PROCESSED_DATA)
                    parsedObj = JSON.parse(data.PROCESSED_DATA);
            } catch (e) {
            }

            let supplierDisplay = parsedObj && parsedObj.COMPANY_NAME ? parsedObj.COMPANY_NAME : (data.PROCESS_NOTE || 'General Purchase');
            let invoiceNoDisplay = parsedObj && parsedObj.INVOICE_NUMBER ? parsedObj.INVOICE_NUMBER : '-';
            let grandTotalDisplay = parsedObj && parsedObj.GRAND_TOTAL ? '₹' + parseFloat(parsedObj.GRAND_TOTAL).toLocaleString('en-IN') : '-';

            if (data.PROCESSING_STATUS === 'COMPLETED') {
                statusHtml = '<span class="badge-matched-pill"><i class="ti ti-circle-check"></i> POSTED</span>';
                actionHtml = `<button class="btn btn-xs btn-outline-success rounded-pill me-1 d-inline-flex align-items-center px-2 py-1" onclick="open_smart_review_modal(${data.ID})"><i class="ti ti-eye me-1"></i> View</button>`;
            } else if (data.PROCESSING_STATUS === 'REVIEW_READY') {
                statusHtml = '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1 fw-bold d-inline-flex align-items-center"><span class="pulse-dot me-1" style="background:#f59e0b;"></span>READY FOR REVIEW</span>';
                actionHtml = `<button class="btn btn-xs btn-ai-primary me-1 fw-bold d-inline-flex align-items-center px-2 py-1" onclick="open_smart_review_modal(${data.ID})"><i class="ti ti-edit me-1"></i>Review & Post</button>`;
            } else if (data.PROCESSING_STATUS === 'PROCESSING' || data.PROCESSING_STATUS === 'PENDING') {
                statusHtml = '<span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1 fw-semibold d-inline-flex align-items-center"><i class="spinner-border spinner-border-sm me-1"></i>EXTRACTING...</span>';
                actionHtml = `<button class="btn btn-xs btn-outline-primary rounded-pill me-1" onclick="check_job_status('${data.JOB_ID || ''}')"><i class="ti ti-refresh me-1"></i> Status</button>`;
            } else {
                statusHtml = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-semibold d-inline-flex align-items-center">FAILED</span>';
                actionHtml = `<button class="btn btn-xs btn-outline-warning rounded-pill me-1" onclick="re_extract_doc(${data.ID})"><i class="ti ti-refresh me-1"></i> Re-Extract</button>`;
            }

            actionHtml += `<button class="btn btn-xs btn-outline-danger rounded-circle p-1" style="width:26px;height:26px;" onclick="delete_document(${data.ID})" title="Delete"><i class="ti ti-trash"></i></button>`;

            let filePreviewLink = `<a href="${data.FILE_PATH}" target="_blank" class="btn btn-xs btn-light border rounded-pill d-inline-flex align-items-center px-2 py-1">
                <i class="ti ti-${data.FILE_TYPE === 'PDF' ? 'file-type-pdf text-danger' : 'photo text-primary'} me-1"></i> View
            </a>`;

            let lastUpdated = data.LAST_UPDATED ? new Date(parseInt(data.LAST_UPDATED) * 1000).toLocaleString('en-IN') : '-';

            let supplierCell = `<div class="d-flex align-items-center gap-2">
                <div class="stat-icon-lux bg-light-primary text-primary" style="width: 32px; height: 32px; font-size: 15px;">
                    <i class="ti ti-building"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark">${supplierDisplay}</div>
                    <small class="text-muted"><span class="fw-semibold">#${invoiceNoDisplay}</span> • ${grandTotalDisplay}</small>
                </div>
            </div>`;

            rowsHtml += `<tr>
                <td class="text-center fw-semibold text-muted">${i + 1}</td>
                <td>${supplierCell}</td>
                <td><span class="small text-truncate d-inline-block fw-semibold text-secondary" style="max-width: 170px;" title="${data.FILE_NAME}">${data.FILE_NAME}</span></td>
                <td class="text-center">${filePreviewLink}</td>
                <td class="text-center"><span class="badge bg-light text-dark border rounded-pill px-2 py-1">${data.ITEM || 0} Items</span></td>
                <td class="text-center">${statusHtml}</td>
                <td class="text-center"><span class="small text-muted">${lastUpdated}</span></td>
                <td class="text-center">${data.MASTER_ID > 0 ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2">#${data.MASTER_ID}</span>` : '<span class="text-muted">-</span>'}</td>
                <td class="text-center"><div class="d-flex align-items-center justify-content-center">${actionHtml}</div></td>
            </tr>`;
        }

        $tbody.html(rowsHtml);
    };

    const updateDataTable = renderDocumentsTable;

    // Polling for processing items
    setInterval(() => {
        let hasProcessing = masterList.some(item => item.PROCESSING_STATUS === 'PROCESSING' || item.PROCESSING_STATUS === 'PENDING');
        if (hasProcessing) {
            load_data();
        }
    }, 5000);

    // =========================================================================
    // SMART REVIEW & CONFIRMATION MODAL LOGIC
    // =========================================================================
    const init_review_handlers = () => {
        $("#zoomInBtn").on("click", () => {
            zoomLevel += 0.15;
            $("#docViewerImg").css("transform", `scale(${zoomLevel})`);
        });

        $("#zoomOutBtn").on("click", () => {
            if (zoomLevel > 0.4) {
                zoomLevel -= 0.15;
                $("#docViewerImg").css("transform", `scale(${zoomLevel})`);
            }
        });

        $("#zoomResetBtn").on("click", () => {
            zoomLevel = 1.0;
            $("#docViewerImg").css("transform", "scale(1)");
        });

        $("#addBlankLineBtn").on("click", () => {
            add_review_item_row({
                RAW_NAME: "",
                NAME: "",
                ITEM_ID: "",
                HSN_CODE: "",
                BATCH_NO: "",
                EXPIRY_DATE: "",
                ITEM_UNIT: "NOS",
                QUANTITY: 1,
                FREE_QUANTITY: 0,
                UNIT_PRICE: 0,
                DISCOUNT_PERCENT: 0,
                TAX_RATE_PERCENT: 18,
                TAXABLE_AMOUNT: 0,
                TOTAL_AMOUNT: 0
            });
            recalculate_totals();
            update_item_mapping_summary();
        });

        $("#supplierSelect").on("change", function () {
            let selectedLedgerId = parseInt($(this).val());
            if (selectedLedgerId > 0) {
                let found = erpLedgerList.find(l => parseInt(l.ID) === selectedLedgerId);
                if (found) {
                    $("#supplierNameInput").val(found.LEDGER_NAME);
                    $("#supplierGstinInput").val(found.GSTN || '');
                    $("#supplierPhoneInput").val(found.PHONE_NO || '');
                    $("#supplierMatchBadge").attr("class", "badge-matched-pill").html('<i class="ti ti-circle-check"></i> Linked: ' + found.LEDGER_NAME);
                }
            } else {
                $("#supplierMatchBadge").attr("class", "badge-new-pill").html('<i class="ti ti-sparkles"></i> New Supplier (Will Create Ledger)');
            }
        });

        $("#toggleHeaderDetailsBtn").on("click", function (e) {
            e.preventDefault();
            const $extra = $("#extraHeaderFields");
            const $icon = $("#headerChevronIcon");
            const $txt = $("#headerToggleText");
            if ($extra.is(":visible")) {
                $extra.slideUp(150);
                $icon.removeClass("ti-chevron-up").addClass("ti-chevron-down");
                $txt.text("More Details");
            } else {
                $extra.slideDown(150);
                $icon.removeClass("ti-chevron-down").addClass("ti-chevron-up");
                $txt.text("Less Details");
            }
        });

        $("#taxInclusiveSelect").on("change", function () {
            $("#reviewItemsTableBody tr").each(function () {
                const rowId = $(this).attr("id");
                if (rowId) {
                    const idx = rowId.replace("review_row_", "");
                    recalculate_row(idx);
                }
            });
            recalculate_totals();
        });

        $("#taxTypeSelect, #extraChargesInput, #roundOffInput").on("input change", () => {
            recalculate_totals();
        });

        $("#discountAmountInput").on("input change", function () {
            $("#headerDiscountInput").val($(this).val());
            recalculate_totals();
        });

        $("#headerDiscountInput").on("input change", function () {
            $("#discountAmountInput").val($(this).val());
            recalculate_totals();
        });

        $("#autoFixRoundOffBtn").on("click", () => {
            let extractedGrand = parseFloat($("#extractedGrandTotalDisplay").text()) || 0;
            let currentCalcGrand = parseFloat($("#dispGrandTotal").text()) || 0;
            let diff = Math.round((extractedGrand - currentCalcGrand) * 100) / 100;
            if (Math.abs(diff) > 0.001) {
                let curRoundOff = parseFloat($("#roundOffInput").val()) || 0;
                let newRoundOff = Math.round((curRoundOff + diff) * 100) / 100;
                $("#roundOffInput").val(newRoundOff.toFixed(2));
                recalculate_totals();
                $("#roundOffAutoFixWrap").fadeOut(200);
            }
        });

        $(document).on("click", "#itemFilterBtnGroup button", function () {
            const filter = $(this).data("filter");
            filter_item_rows(filter);
        });

        $("#btnFilterUnmatchedGlobal, #setAllUnmatchedNewBtn").on("click", () => {
            filter_item_rows("unmatched");
            const $first = $("#reviewItemsTableBody tr:visible").first();
            if ($first.length) {
                $first[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                $first.find(".erp-item-select").focus();
            }
        });

        $("#postPurchaseVoucherBtn, #postPurchaseVoucherBottomBtn").on("click", () => {
            submit_final_purchase_voucher();
        });

        $("#reExtractBtn").on("click", () => {
            if (currentDocDetails && currentDocDetails.DOCUMENT) {
                re_extract_doc(currentDocDetails.DOCUMENT.ID);
            }
        });

        // Quick Create Product Handlers
        $(document).on("click", ".btn-quick-add-row-item", function () {
            const rowIdx = $(this).data("row");
            open_quick_create_product_modal(rowIdx);
        });

        $("#openQuickCreateProductGlobalBtn").on("click", function () {
            open_quick_create_product_modal(null);
        });

        $("#btnSaveQuickProduct").on("click", function () {
            submit_quick_create_product();
        });

        $("#btnGenItemCode").on("click", function () {
            $("#qp_ITEM_CODE").val(Date.now());
        });

        $("#qp_COST_WITH_TAX").on("input", function () {
            const cost = $(this).val();
            const currentPrice = $("#qp_PRICE_WITH_TAX").val();
            if (!currentPrice || parseFloat(currentPrice) === 0) {
                $("#qp_PRICE_WITH_TAX").val(cost);
            }
            const currentMrp = $("#qp_MRP_SU").val();
            if (!currentMrp || parseFloat(currentMrp) === 0) {
                $("#qp_MRP_SU").val(cost);
            }
        });

        $("#qp_TAX_CLASS").on("change", function () {
            const selId = parseInt($(this).val()) || 0;
            let match = quickTaxClasses.find(t => parseInt(t.ID) === selId);
            if (match) {
                update_quick_tax_fields(match);
            } else {
                const opt = $(this).find("option:selected");
                const taxVal = parseFloat(opt.data("tax")) || 0;
                const taxType = opt.data("type") || "INCLUSIVE";
                const taxNat = opt.data("nature") || "I";
                update_quick_tax_fields({
                    TAX_TYPE: taxType,
                    TAX_NATURE: taxNat,
                    INTEGRATED_TAX: taxVal,
                    TAX_NAME: opt.text()
                });
            }
        });

        $("#quick_create_product_modal").on('show.bs.modal', function () {
            setTimeout(() => {
                $('.modal-backdrop:last').addClass('qp-backdrop').css('z-index', 1075);
            }, 10);
        });

        $("#quick_create_product_modal").on('hidden.bs.modal', function () {
            if ($("#smart_review_modal").hasClass('show')) {
                $('body').addClass('modal-open');
            }
        });
    };

    const open_smart_review_modal = (docId, preloadedData = null) => {
        $("#smart_review_modal").modal("show");
        $("#reviewDocBadge").text(`Doc ID: #${docId}`);

        // If data is already preloaded from upload response, display immediately without roundtrip!
        if (preloadedData && preloadedData.DOCUMENT && preloadedData.LEDGERS) {
            currentDocDetails = preloadedData;
            render_review_workspace(preloadedData);
            return;
        }

        $("#docViewerContainer").html('<div class="text-center text-light p-4"><div class="spinner-border text-primary mb-2"></div><p>Loading document details & AI extraction...</p></div>');

        $.ajax({
            url: `/api/documents/get_document_details?id=${docId}`,
            type: "GET",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let res = null;
                if (typeof resp === 'string') {
                    let clean = resp.trim();
                    let firstBrace = clean.indexOf('{');
                    if (firstBrace > 0) {
                        clean = clean.substring(firstBrace);
                    }
                    try {
                        res = JSON.parse(clean);
                    } catch (e) {
                        res = { SUCCESS: 0, MESSAGE: resp };
                    }
                } else {
                    res = resp;
                }
                if (res && res.SUCCESS === 1 && res.RS) {
                    currentDocDetails = res.RS;
                    render_review_workspace(res.RS);
                } else {
                    alert("Failed to load document: " + (res ? (res.MESSAGE || "Unknown error") : "Empty response"));
                    $("#smart_review_modal").modal("hide");
                }
            },
            error: () => {
                alert("Network error fetching document details.");
                $("#smart_review_modal").modal("hide");
            }
        });
    };

    const render_review_workspace = (data) => {
        erpItemList = data.ITEMS || [];
        erpLedgerList = data.LEDGERS || [];
        erpGodownList = data.GODOWNS || [];

        const doc = data.DOCUMENT;
        const parsed = data.PARSED_DATA || {};

        // Duplicate Invoice Detection Banner
        if (data.DUPLICATE_INFO && data.DUPLICATE_INFO.FOUND) {
            let dup = data.DUPLICATE_INFO;
            $("#duplicateAlertText").html(`Invoice <strong>#${dup.BILL_NO}</strong> from <strong>${dup.SUPPLIER_NAME || 'this supplier'}</strong> is already recorded in Voucher <strong>#${dup.VCH_NO}</strong> (Date: ${dup.DATE}, Total: ₹${parseFloat(dup.TOTAL).toLocaleString('en-IN')}).`);
            $("#duplicateInvoiceAlert").removeClass("d-none").addClass("d-flex");
        } else {
            $("#duplicateInvoiceAlert").removeClass("d-flex").addClass("d-none");
        }

        // 1. Render Left Viewer
        $("#viewerFileName").text(doc.FILE_NAME || "Invoice Document");
        $("#openExternalDocBtn").attr("href", doc.FILE_PATH);
        zoomLevel = 1.0;

        if (doc.FILE_TYPE === "PDF" || doc.FILE_PATH.endsWith('.pdf')) {
            $("#docViewerContainer").html(`<iframe src="${doc.FILE_PATH}#toolbar=0" title="PDF Document"></iframe>`);
        } else {
            $("#docViewerContainer").html(`<img id="docViewerImg" src="${doc.FILE_PATH}" alt="Invoice Image" style="transform: scale(1);">`);
        }

        // 2. Populate Supplier Dropdown
        let supplierOptions = '<option value="0">+ Create as New Supplier / Party</option>';
        erpLedgerList.forEach(l => {
            supplierOptions += `<option value="${l.ID}">${l.LEDGER_NAME} ${l.GSTN ? ' (' + l.GSTN + ')' : ''}</option>`;
        });
        $("#supplierSelect").html(supplierOptions);

        // 3. Populate Godown Dropdown
        let godownOptions = '';
        erpGodownList.forEach(g => {
            godownOptions += `<option value="${g.ID}">${g.NAME || g.GODOWN_NAME || 'Main Warehouse'}</option>`;
        });
        if (!godownOptions)
            godownOptions = '<option value="1">Main Warehouse</option>';
        $("#godownSelect").html(godownOptions);

        // 4. Fill Header Fields
        const resolvedSupplier = parsed.RESOLVED_SUPPLIER || {};
        if (resolvedSupplier.MATCHED && resolvedSupplier.LEDGER && resolvedSupplier.LEDGER.ID) {
            $("#supplierSelect").val(resolvedSupplier.LEDGER.ID);
            $("#supplierNameInput").val(resolvedSupplier.LEDGER.LEDGER_NAME || parsed.COMPANY_NAME || '');
            $("#supplierGstinInput").val(resolvedSupplier.LEDGER.GSTN || parsed.GSTIN || '');
            $("#supplierPhoneInput").val(resolvedSupplier.LEDGER.PHONE_NO || parsed.PHONE_NUMBER || '');
            $("#supplierStateInput").val(resolvedSupplier.LEDGER.STATE_CODE || parsed.COMPANY_STATE || '');
            $("#supplierMatchBadge").attr("class", "badge-matched-pill").html('<i class="ti ti-circle-check"></i> ' + (resolvedSupplier.MATCH_TEXT || "100% Matched"));
        } else {
            $("#supplierSelect").val("0");
            $("#supplierNameInput").val(parsed.COMPANY_NAME || '');
            $("#supplierGstinInput").val(parsed.GSTIN || '');
            $("#supplierPhoneInput").val(parsed.PHONE_NUMBER || '');
            $("#supplierStateInput").val(parsed.COMPANY_STATE || '');
            $("#supplierMatchBadge").attr("class", "badge-new-pill").html('<i class="ti ti-sparkles"></i> New Supplier (Will Create Ledger)');
        }

        $("#invoiceNumberInput").val(parsed.INVOICE_NUMBER || '');
        $("#invoiceDateInput").val(parsed.INVOICE_DATE || new Date().toISOString().split('T')[0]);
        $("#taxTypeSelect").val(parsed.TAX_TYPE === 'IGST' ? 'IGST' : 'GST');
        $("#extraChargesInput").val(parsed.EXTRA_CHARGE || '0.00');
        $("#roundOffInput").val(parsed.ROUND_OFF || '0.00');

        // Extracted grand total for reference
        $("#extractedGrandTotalDisplay").text(parseFloat(parsed.GRAND_TOTAL || 0).toFixed(2));

        // Auto-detect Tax Inclusive vs Exclusive
        const items = parsed.ITEM_LIST || [];
        let grossSum = 0;
        items.forEach(it => {
            let q = parseFloat(it.QUANTITY) || 1;
            let p = parseFloat(it.UNIT_PRICE) || 0;
            grossSum += (q * p);
        });
        const billGrandTotal = parseFloat(parsed.GRAND_TOTAL) || 0;
        const billTaxableTotal = parseFloat(parsed.TAXABLE_AMOUNT) || 0;

        let detectedTaxInclusive = "0";
        if (parsed.IS_TAX_INCLUSIVE === true || parsed.IS_TAX_INCLUSIVE === "1" || parsed.TAX_INCLUSIVE === 1) {
            detectedTaxInclusive = "1";
        } else if (billGrandTotal > 0 && Math.abs(grossSum - billGrandTotal) <= 2.0) {
            detectedTaxInclusive = "1";
        } else if (billTaxableTotal > 0 && Math.abs(grossSum - billTaxableTotal) <= 2.0) {
            detectedTaxInclusive = "0";
        }
        $("#taxInclusiveSelect").val(detectedTaxInclusive);

        // 5. Render Line Items
        $("#reviewItemsTableBody").empty();
        if (items.length > 0) {
            items.forEach((item, idx) => {
                add_review_item_row(item, idx + 1);
            });
        } else {
            $("#addBlankLineBtn").click();
        }

        // Extracted discount & smart sign detection
        let rawDiscount = parseFloat(
            parsed.DISCOUNT_AMOUNT !== undefined ? parsed.DISCOUNT_AMOUNT :
            (parsed.DISCOUNT !== undefined ? parsed.DISCOUNT :
            (parsed.CASH_DISC_AMOUNT !== undefined ? parsed.CASH_DISC_AMOUNT : 0))
        ) || 0;

        // If discount is extracted, test whether it was deducted or added on the physical invoice
        if (rawDiscount !== 0 && billGrandTotal > 0) {
            let sumLineTotals = 0;
            $("#reviewItemsTableBody tr").each(function () {
                sumLineTotals += parseFloat($(this).find(".row-total").val()) || 0;
            });
            let curExtra = parseFloat($("#extraChargesInput").val()) || 0;
            let curRoundOff = parseFloat($("#roundOffInput").val()) || 0;

            let testDeduct = Math.round((sumLineTotals - Math.abs(rawDiscount) + curExtra + curRoundOff) * 100) / 100;
            let testAdd = Math.round((sumLineTotals + Math.abs(rawDiscount) + curExtra + curRoundOff) * 100) / 100;
            let diffDeduct = Math.abs(billGrandTotal - testDeduct);
            let diffAdd = Math.abs(billGrandTotal - testAdd);

            if (diffAdd < diffDeduct && diffAdd <= 2.0) {
                // The physical bill added the discount ledger amount (e.g. Tally discount charge)
                rawDiscount = -Math.abs(rawDiscount);
            } else {
                rawDiscount = Math.abs(rawDiscount);
            }
        }

        $("#discountAmountInput").val(rawDiscount !== 0 ? rawDiscount.toFixed(2) : '0.00');
        $("#headerDiscountInput").val(rawDiscount !== 0 ? rawDiscount.toFixed(2) : '0.00');
        if (Math.abs(rawDiscount) > 0) {
            $("#extraHeaderFields").show();
            $("#btnToggleExtraHeader").html('<i class="ti ti-chevron-up"></i> Less Details');
        }

        recalculate_totals();
        update_item_mapping_summary();
    };

    const add_review_item_row = (item, lineNo) => {
        const idx = $("#reviewItemsTableBody tr").length + 1;
        const resolved = item.RESOLVED_ITEM || {};
        const isMatched = (resolved.MATCHED && resolved.ITEM && parseInt(resolved.ITEM.ID) > 0);
        const rowClass = isMatched ? 'row-matched' : 'row-unmatched';

        let rowDiscPct = parseFloat(item.DISCOUNT_PERCENT) || 0;
        if (rowDiscPct === 0 && parseFloat(item.DISCOUNT_AMOUNT_PER_ITEM) > 0 && parseFloat(item.UNIT_PRICE) > 0) {
            let itemQ = parseFloat(item.QUANTITY) || 1;
            rowDiscPct = Math.round((parseFloat(item.DISCOUNT_AMOUNT_PER_ITEM) / (parseFloat(item.UNIT_PRICE) * itemQ)) * 10000) / 100;
        }

        let itemSelectHtml = `<select class="form-select form-select-sm erp-item-select py-0 ${!isMatched ? 'border-danger' : ''}" data-row="${idx}" style="font-size:11px; height:24px; padding-top:1px; padding-bottom:1px;">
            <option value="0" ${!isMatched ? 'selected' : ''}>⚠️ -- Not Matched (Select Product) --</option>`;

        erpItemList.forEach(p => {
            let isSel = (resolved.MATCHED && resolved.ITEM && parseInt(resolved.ITEM.ID) === parseInt(p.ID)) ? 'selected' : '';
            itemSelectHtml += `<option value="${p.ID}" ${isSel}>${p.ITEM_NAME} ${p.ITEM_CODE ? ' [' + p.ITEM_CODE + ']' : ''}</option>`;
        });
        itemSelectHtml += `</select>`;

        let badgeHtml = '';
        if (isMatched && resolved.SCORE >= 90) {
            badgeHtml = `<span class="badge-matched-pill" style="font-size:10px;"><i class="ti ti-circle-check"></i> ${resolved.MATCH_TEXT || 'Matched'}</span>`;
        } else if (isMatched) {
            badgeHtml = `<span class="badge-suggest-pill" style="font-size:10px;"><i class="ti ti-bulb"></i> ${resolved.MATCH_TEXT || 'Suggested'}</span>`;
        } else {
            badgeHtml = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10px; padding:1px 6px; border-radius:10px;"><i class="ti ti-alert-triangle"></i> Unmatched</span>`;
        }

        let rawNameText = (item.RAW_NAME || '').trim();
        let currentItemName = (item.NAME || item.RAW_NAME || '').trim();
        let rawNameEscaped = rawNameText.replace(/"/g, '&quot;');
        let originalChipHtml = rawNameText ? `<span class="orig-chip" title="On Bill: ${rawNameEscaped}"><i class="ti ti-file-text"></i></span>` : '';

        let tr = `
            <tr id="review_row_${idx}" class="${rowClass}">
                <td class="text-center fw-bold text-muted p-1">${idx}</td>
                <td class="p-1">
                    <div class="d-flex align-items-center gap-1 mb-1">
                        ${originalChipHtml}
                        <input type="text" class="form-control form-control-sm row-item-name fw-semibold py-0" value="${currentItemName.replace(/"/g, '&quot;')}" placeholder="Product Name" style="font-size:11.5px; height:24px;">
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <div class="flex-grow-1">${itemSelectHtml}</div>
                        <button type="button" class="btn btn-xs btn-outline-primary px-1 py-0 flex-shrink-0 btn-quick-add-row-item" data-row="${idx}" title="Quick Create & Link Product Master in ERP" style="height:24px; font-size:10px; line-height:22px;">
                            <i class="ti ti-plus"></i> New
                        </button>
                        <div class="row-item-badge-wrap flex-shrink-0">${badgeHtml}</div>
                        <input type="hidden" class="row-raw-name" value="${rawNameEscaped}">
                    </div>
                </td>
                <td class="p-1"><input type="text" class="form-control form-control-sm row-hsn py-0" value="${item.HSN_CODE || ''}" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="text" class="form-control form-control-sm row-batch py-0" value="${item.BATCH_NO || ''}" placeholder="Batch" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="text" class="form-control form-control-sm row-expiry py-0" value="${item.EXPIRY_DATE || ''}" placeholder="MM/YY" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-qty text-end fw-semibold py-0" value="${item.QUANTITY || 1}" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-free-qty text-end text-muted py-0" value="${item.FREE_QUANTITY || 0}" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="text" class="form-control form-control-sm row-unit text-uppercase py-0 text-center" value="${item.ITEM_UNIT || 'NOS'}" style="font-size:11px; height:25px; padding:2px 2px;"></td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-rate text-end py-0" value="${item.UNIT_PRICE || 0}" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-disc text-end py-0" value="${rowDiscPct}" style="font-size:11px; height:25px; padding:2px 4px;"></td>
                <td class="p-1">
                    <select class="form-select form-select-sm row-tax-rate py-0" style="font-size:11px; height:25px; padding:2px 2px;">
                        <option value="0" ${parseFloat(item.TAX_RATE_PERCENT) === 0 ? 'selected' : ''}>0%</option>
                        <option value="5" ${parseFloat(item.TAX_RATE_PERCENT) === 5 ? 'selected' : ''}>5%</option>
                        <option value="12" ${parseFloat(item.TAX_RATE_PERCENT) === 12 ? 'selected' : ''}>12%</option>
                        <option value="18" ${parseFloat(item.TAX_RATE_PERCENT) === 18 || !item.TAX_RATE_PERCENT ? 'selected' : ''}>18%</option>
                        <option value="28" ${parseFloat(item.TAX_RATE_PERCENT) === 28 ? 'selected' : ''}>28%</option>
                    </select>
                </td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-taxable text-end bg-light fw-semibold py-0" value="${item.TAXABLE_AMOUNT || 0}" style="font-size:11px; height:25px; padding:2px 4px;" readonly></td>
                <td class="p-1"><input type="number" step="any" class="form-control form-control-sm row-total text-end fw-bold bg-light text-dark py-0" value="${item.TOTAL_AMOUNT || 0}" style="font-size:11px; height:25px; padding:2px 4px;" readonly></td>
                <td class="text-center p-1">
                    <button type="button" class="btn btn-xs btn-outline-danger rounded-circle p-0" style="width:22px;height:22px;line-height:20px;" onclick="$('#review_row_${idx}').remove(); recalculate_totals(); update_item_mapping_summary();" title="Remove Line"><i class="ti ti-trash" style="font-size:11px;"></i></button>
                </td>
            </tr>
        `;

        $("#reviewItemsTableBody").append(tr);

        // Dynamic visual update on selecting product vs new
        $(`#review_row_${idx} .erp-item-select`).on("change", function () {
            const selVal = parseInt($(this).val()) || 0;
            const $parentRow = $(`#review_row_${idx}`);
            if (selVal > 0) {
                $(this).removeClass("border-danger");
                $parentRow.removeClass("row-new-item row-unmatched table-danger row-unmatched-highlight").addClass("row-matched");
                let matchedProduct = erpItemList.find(p => parseInt(p.ID) === selVal);
                let nameTxt = matchedProduct ? matchedProduct.ITEM_NAME : 'Selected Product';
                $parentRow.find(".row-item-badge-wrap").html(`<span class="badge-matched-pill" style="font-size:10px;"><i class="ti ti-circle-check"></i> Linked</span>`);
            } else {
                $(this).addClass("border-danger");
                $parentRow.removeClass("row-matched").addClass("row-unmatched");
                $parentRow.find(".row-item-badge-wrap").html(`<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:10px; padding:1px 6px; border-radius:10px;"><i class="ti ti-alert-triangle"></i> Unmatched</span>`);
            }
            update_item_mapping_summary();
        });

        // Bind live row recalculation
        $(`#review_row_${idx} input, #review_row_${idx} select`).on("input change", function () {
            recalculate_row(idx);
            recalculate_totals();
        });

        recalculate_row(idx);
    };

    const update_item_mapping_summary = () => {
        let total = 0;
        let matched = 0;
        let unmatched = 0;

        $("#reviewItemsTableBody tr").each(function () {
            total++;
            const itemId = parseInt($(this).find(".erp-item-select").val()) || 0;
            if (itemId > 0) {
                matched++;
            } else {
                unmatched++;
            }
        });

        $("#itemsSummaryBadge").text(`${total} Items`);
        $("#itemsMatchedBadge").html(`<i class="ti ti-circle-check"></i> ${matched} Matched`);

        if (unmatched > 0) {
            $("#itemsNewBadge").attr("class", "badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-bold").html(`<i class="ti ti-alert-triangle me-1"></i>${unmatched} Unmatched`);
            $("#unmatchedBannerText").html(`<strong>${unmatched} item(s) without matching:</strong> All invoice items must be matched to an ERP product before final submission is allowed. Click <strong>+ New</strong> on each row to quick-create or select an existing product.`);
            $("#unmatchedWarningBanner").removeClass("d-none").addClass("d-flex");

            $("#stepIndicatorItems").removeClass("completed").addClass("active");
            $("#stepIndicatorPost").removeClass("active").find(".step-icon-circle").css("background", "#94a3b8");

            $("#postPurchaseVoucherBtn, #postPurchaseVoucherBottomBtn")
                .attr("title", `Cannot post: ${unmatched} item(s) without matching`)
                .addClass("opacity-75");
        } else {
            $("#itemsNewBadge").attr("class", "badge-matched-pill").html(`<i class="ti ti-circle-check me-1"></i>All Matched`);
            $("#unmatchedWarningBanner").removeClass("d-flex").addClass("d-none");

            if (total > 0) {
                $("#stepIndicatorItems").addClass("completed");
                $("#stepIndicatorPost").addClass("active").find(".step-icon-circle").css("background", "#4f46e5");
            }
            $("#postPurchaseVoucherBtn, #postPurchaseVoucherBottomBtn")
                .removeAttr("title")
                .removeClass("opacity-75");
        }

        $('#itemFilterBtnGroup button[data-filter="all"]').text(`All (${total})`);
        $('#itemFilterBtnGroup button[data-filter="matched"]').html(`<i class="ti ti-check me-1"></i>Matched (${matched})`);
        $('#itemFilterBtnGroup button[data-filter="unmatched"], #itemFilterBtnGroup button[data-filter="new"]').html(`<i class="ti ti-alert-triangle me-1 text-danger"></i>Unmatched (${unmatched})`);
    };

    const filter_item_rows = (filterType) => {
        $("#itemFilterBtnGroup button").removeClass("active");
        $(`#itemFilterBtnGroup button[data-filter="${filterType}"]`).addClass("active");

        if (filterType === "all") {
            $("#reviewItemsTableBody tr").show();
        } else if (filterType === "matched") {
            $("#reviewItemsTableBody tr").each(function () {
                const itemId = parseInt($(this).find(".erp-item-select").val()) || 0;
                if (itemId > 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        } else if (filterType === "new" || filterType === "unmatched") {
            $("#reviewItemsTableBody tr").each(function () {
                const itemId = parseInt($(this).find(".erp-item-select").val()) || 0;
                if (itemId <= 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    };

    const recalculate_row = (rowIdx) => {
        const $row = $(`#review_row_${rowIdx}`);
        const qty = parseFloat($row.find(".row-qty").val()) || 0;
        const rate = parseFloat($row.find(".row-rate").val()) || 0;
        const discPct = parseFloat($row.find(".row-disc").val()) || 0;
        const taxRate = parseFloat($row.find(".row-tax-rate").val()) || 0;
        const isTaxInclusive = ($("#taxInclusiveSelect").val() === "1");

        let gross = qty * rate;
        if (discPct > 0) {
            gross -= (gross * discPct / 100);
        }

        let taxable = 0;
        let taxAmt = 0;
        let total = 0;

        if (isTaxInclusive) {
            total = Math.round(gross * 100) / 100;
            taxable = Math.round((total / (1 + (taxRate / 100))) * 100) / 100;
            taxAmt = Math.round((total - taxable) * 100) / 100;
        } else {
            taxable = Math.round(gross * 100) / 100;
            taxAmt = Math.round((taxable * (taxRate / 100)) * 100) / 100;
            total = Math.round((taxable + taxAmt) * 100) / 100;
        }

        $row.find(".row-taxable").val(taxable.toFixed(2));
        $row.find(".row-total").val(total.toFixed(2));
    };

    const recalculate_totals = () => {
        let sumTaxable = 0;
        let sumTax = 0;
        let sumTotal = 0;

        $("#reviewItemsTableBody tr").each(function () {
            const taxable = parseFloat($(this).find(".row-taxable").val()) || 0;
            const total = parseFloat($(this).find(".row-total").val()) || 0;

            sumTaxable += taxable;
            sumTax += Math.round((total - taxable) * 100) / 100;
            sumTotal += total;
        });

        const discount = parseFloat($("#discountAmountInput").val()) || 0;
        const extra = parseFloat($("#extraChargesInput").val()) || 0;
        const roundOff = parseFloat($("#roundOffInput").val()) || 0;
        const grandTotal = Math.round((sumTotal - discount + extra + roundOff) * 100) / 100;

        $("#dispTaxableTotal").text(sumTaxable.toFixed(2));
        $("#dispTaxTotal").text(sumTax.toFixed(2));
        $("#dispGrandTotal").text(grandTotal.toFixed(2));
        $("#calculatedGrandTotalDisplay").text(grandTotal.toFixed(2));

        // Reconcile with extracted physical invoice total
        const extractedGrandTotal = parseFloat($("#extractedGrandTotalDisplay").text()) || 0;
        const diff = Math.round((extractedGrandTotal - grandTotal) * 100) / 100;
        const absDiff = Math.abs(diff);

        if (extractedGrandTotal > 0 && absDiff <= 0.01) {
            $("#mathReconcileCard").removeClass("match-warn").addClass("match-ok");
            $("#reconcileStatusBadge").attr("class", "badge-matched-pill").html('<i class="ti ti-circle-check"></i> Totals Match (₹0.00 Diff)');
            $("#roundOffAutoFixWrap").hide();
        } else if (extractedGrandTotal > 0) {
            $("#mathReconcileCard").removeClass("match-ok").addClass("match-warn");
            let sign = diff > 0 ? '+₹' : '-₹';
            $("#reconcileStatusBadge").attr("class", "badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1").html(`<i class="ti ti-alert-triangle me-1"></i> Discrepancy: ₹${absDiff.toFixed(2)}`);

            // Show 1-Click Fix if difference is within ₹500.00
            if (absDiff >= 0.01 && absDiff <= 500.0) {
                $("#autoFixRoundOffBtnText").text(`Auto-Balance (${sign}${absDiff.toFixed(2)})`);
                $("#roundOffAutoFixWrap").show();
            } else {
                $("#roundOffAutoFixWrap").hide();
            }
        } else {
            $("#mathReconcileCard").removeClass("match-warn").addClass("match-ok");
            $("#reconcileStatusBadge").attr("class", "badge-matched-pill").html('<i class="ti ti-circle-check"></i> Ready');
            $("#roundOffAutoFixWrap").hide();
        }
    };

    const submit_final_purchase_voucher = () => {
        // Guard against accidental duplicate submission
        if (!$("#duplicateInvoiceAlert").hasClass("d-none")) {
            if (!confirm("⚠️ WARNING: This invoice appears to ALREADY BE RECORDED in your system as a duplicate.\n\nDo you still wish to proceed and post another purchase voucher?")) {
                return;
            }
        }

        const supplierName = $("#supplierNameInput").val().trim();
        if (!supplierName) {
            alert("Please enter a valid Supplier Name.");
            return;
        }

        const invoiceNo = $("#invoiceNumberInput").val().trim();
        if (!invoiceNo) {
            alert("Please enter an Invoice / Bill Number.");
            return;
        }

        const items = [];
        let hasError = false;
        let matchedCount = 0;
        let unmatchedItems = [];

        $("#reviewItemsTableBody tr").each(function (index) {
            const rowNumber = index + 1;
            const itemName = $(this).find(".row-item-name").val().trim();
            const itemId = parseInt($(this).find(".erp-item-select").val()) || 0;
            const rawName = $(this).find(".row-raw-name").val();
            const hsn = $(this).find(".row-hsn").val().trim();
            const batch = $(this).find(".row-batch").val().trim();
            const expiry = $(this).find(".row-expiry").val().trim();
            const qty = parseFloat($(this).find(".row-qty").val()) || 0;
            const freeQty = parseFloat($(this).find(".row-free-qty").val()) || 0;
            const unit = $(this).find(".row-unit").val().trim();
            const rate = parseFloat($(this).find(".row-rate").val()) || 0;
            const disc = parseFloat($(this).find(".row-disc").val()) || 0;
            const taxRate = parseFloat($(this).find(".row-tax-rate").val()) || 0;
            const taxable = parseFloat($(this).find(".row-taxable").val()) || 0;
            const total = parseFloat($(this).find(".row-total").val()) || 0;

            if (!itemName || qty <= 0) {
                hasError = true;
            }

            if (itemId <= 0) {
                unmatchedItems.push({
                    row: rowNumber,
                    name: itemName || `Item #${rowNumber}`,
                    $row: $(this)
                });
            } else {
                matchedCount++;
            }

            const discAmt = Math.round((qty * rate * disc / 100) * 100) / 100;
            items.push({
                ITEM_NAME: itemName,
                ITEM_ID: itemId,
                RAW_NAME: rawName,
                HSN_CODE: hsn,
                BATCH_NO: batch,
                EXPIRY_DATE: expiry,
                QUANTITY: qty,
                FREE_QUANTITY: freeQty,
                ITEM_UNIT: unit,
                UNIT_PRICE: rate,
                MRP: rate,
                DISCOUNT_PERCENT: disc,
                DISCOUNT_AMOUNT_PER_ITEM: discAmt,
                TAX_RATE_PERCENT: taxRate,
                TAXABLE_AMOUNT: taxable,
                TOTAL_AMOUNT: total
            });
        });

        if (hasError || items.length === 0) {
            alert("Please ensure all item rows have a valid Product Name and Quantity > 0.");
            return;
        }

        // STRICT REQUIREMENT: Invoice items without matching are NOT allowed for final submit
        if (unmatchedItems.length > 0) {
            // Highlight all unmatched rows
            $("#reviewItemsTableBody tr").removeClass("table-danger row-unmatched-highlight");
            unmatchedItems.forEach(u => {
                u.$row.addClass("table-danger row-unmatched-highlight");
                u.$row.find(".erp-item-select").addClass("border-danger");
            });

            // Filter to show unmatched items immediately
            filter_item_rows("unmatched");

            // Focus and scroll to first unmatched item
            const $first = unmatchedItems[0].$row;
            if ($first.length) {
                $first[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    $first.find(".erp-item-select").focus();
                }, 300);
            }

            let unmatchedNames = unmatchedItems.slice(0, 6).map(u => `• Row ${u.row}: "${u.name}"`).join("\n");
            if (unmatchedItems.length > 6) {
                unmatchedNames += `\n• ...and ${unmatchedItems.length - 6} more item(s)`;
            }

            const alertMsg = `❌ SUBMISSION BLOCKED: UNMATCHED INVOICE ITEMS\n` +
                `=========================================\n` +
                `Invoice items without matching are NOT allowed for final submit.\n\n` +
                `There are ${unmatchedItems.length} unmatched item(s):\n\n` +
                `${unmatchedNames}\n\n` +
                `Every invoice item must be matched to an ERP product before posting.\n` +
                `Please select an existing ERP product from the dropdown or click "+ New" to create & link it.`;

            alert(alertMsg);
            return;
        }

        const grandTotal = parseFloat($("#dispGrandTotal").text()) || 0;
        const discountAmount = parseFloat($("#discountAmountInput").val()) || 0;
        const godownName = $("#godownSelect option:selected").text() || 'Main Warehouse';

        // Step 4 Confirmation Dialog
        let discSummaryText = (discountAmount !== 0) ? `• Bill Discount: ₹${discountAmount.toLocaleString('en-IN', {minimumFractionDigits: 2})}\n` : '';
        const confirmMsg = `📋 CONFIRM PURCHASE VOUCHER POSTING\n` +
            `-----------------------------------------\n` +
            `• Supplier: ${supplierName}\n` +
            `• Invoice No: ${invoiceNo} (${$("#invoiceDateInput").val()})\n` +
            `• Warehouse: ${godownName}\n` +
            discSummaryText +
            `• Grand Total: ₹${grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}\n\n` +
            `• All ${items.length} Line Item(s) Verified & Matched to ERP Master\n\n` +
            `Are you sure you want to approve and save this purchase voucher directly to the database?`;

        if (!confirm(confirmMsg)) {
            return;
        }

        const payload = {
            DOCUMENT_ID: currentDocDetails && currentDocDetails.DOCUMENT ? currentDocDetails.DOCUMENT.ID : 0,
            SUPPLIER_ID: parseInt($("#supplierSelect").val()) || 0,
            SUPPLIER_NAME: supplierName,
            SUPPLIER_GSTIN: $("#supplierGstinInput").val().trim(),
            SUPPLIER_PHONE: $("#supplierPhoneInput").val().trim(),
            SUPPLIER_STATE: $("#supplierStateInput").val().trim(),
            INVOICE_NUMBER: invoiceNo,
            INVOICE_DATE: $("#invoiceDateInput").val(),
            GODOWN_ID: parseInt($("#godownSelect").val()) || 1,
            TAX_TYPE: $("#taxTypeSelect").val(),
            DISCOUNT_AMOUNT: discountAmount,
            EXTRA_CHARGE: parseFloat($("#extraChargesInput").val()) || 0,
            ROUND_OFF: parseFloat($("#roundOffInput").val()) || 0,
            GRAND_TOTAL: grandTotal,
            ITEMS: items
        };

        const $btns = $("#postPurchaseVoucherBtn, #postPurchaseVoucherBottomBtn");
        $btns.prop("disabled", true).html('<i class="spinner-border spinner-border-sm me-1"></i> Posting to ERP...');

        $.ajax({
            url: "/api/purchase_save/finalize_smart_import",
            type: "POST",
            contentType: "application/json",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: JSON.stringify(payload),
            success: (resp) => {
                let res = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (parseInt(res.SUCCESS) > 0) {
                    alert(`✅ Purchase Voucher Posted Successfully!\n\nVoucher No: #${res.VCH_NO || res.SUCCESS}\nTotal Items: ${res.ITEMS_COUNT || items.length}`);
                    $("#smart_review_modal").modal("hide");
                    load_data();
                } else {
                    alert("Failed to post purchase: " + (res.MESSAGE || "Unknown error"));
                }
            },
            error: (xhr, status, error) => {
                alert("Error posting purchase: " + error);
            },
            complete: () => {
                $btns.prop("disabled", false).html('<i class="ti ti-check me-1"></i> Approve & Post Purchase');
            }
        });
    };

    const re_extract_doc = (docId) => {
        if (!confirm("Re-run AI extraction for this invoice?"))
            return;

        $.ajax({
            url: "/api/documents/re_extract",
            type: "POST",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: {id: docId},
            success: (resp) => {
                let res = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (parseInt(res.SUCCESS) === 1) {
                    alert("AI Re-extraction complete!");
                    if ($('#smart_review_modal').is(':visible')) {
                        open_smart_review_modal(docId);
                    } else {
                        load_data();
                    }
                } else {
                    alert("Re-extraction failed: " + (res.MESSAGE || "Unknown error"));
                }
            }
        });
    };

    const delete_document = (docId) => {
        if (!confirm("Are you sure you want to delete this document?"))
            return;

        $.ajax({
            url: "/api/documents/delete_document",
            type: "POST",
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            data: {id: docId},
            success: () => {
                load_data();
            }
        });
    };

    const check_job_status = (jobId) => {
        if (!jobId) {
            alert("No background job ID associated.");
            return;
        }
        $.ajax({
            url: `/api/documents/check_job?job_id=${jobId}`,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (response) => {
                let res = typeof response === 'string' ? JSON.parse(response) : response;
                alert("Job Status: " + (res.status || 'CHECKING'));
                load_data();
            }
        });
    };

    // =========================================================================
    // QUICK CREATE PRODUCT MODULE (Calls POST /api/product/quick_create_product)
    // =========================================================================

    const load_quick_tax_and_units = async () => {
        try {
            const resp = await $.ajax({
                url: "/api/product/load_tax_class_list",
                type: "GET",
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const json = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (parseInt(json.SUCCESS) > 0 && Array.isArray(json.RS) && json.RS.length > 0) {
                quickTaxClasses = json.RS;
                let options = '';
                quickTaxClasses.forEach(t => {
                    options += `<option value="${t.ID}" data-tax="${t.INTEGRATED_TAX || 0}" data-type="${t.TAX_TYPE || 'INCLUSIVE'}" data-nature="${t.TAX_NATURE || 'I'}">${t.TAX_NAME} (${t.INTEGRATED_TAX || 0}%)</option>`;
                });
                $("#qp_TAX_CLASS").html(options);
                update_quick_tax_fields(quickTaxClasses[0]);
            }
        } catch (e) {
            console.error("Error loading tax classes for quick product:", e);
        }

        try {
            const respUnits = await $.ajax({
                url: "/api/product/load_unit_list",
                type: "GET",
                headers: {
                    'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                    'mid': <?= Session::getCompanyId() ?>,
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                }
            });
            const jsonUnits = typeof respUnits === 'string' ? JSON.parse(respUnits) : respUnits;
            if (parseInt(jsonUnits.SUCCESS) > 0 && Array.isArray(jsonUnits.RS) && jsonUnits.RS.length > 0) {
                let uOpts = '';
                jsonUnits.RS.forEach(u => {
                    uOpts += `<option value="${u.UNIT}">${u.UNIT} ${u.NAME ? '- ' + u.NAME : ''}</option>`;
                });
                if (uOpts) {
                    $("#qp_UNIT").html(uOpts);
                }
            }
        } catch (e) {
            console.error("Error loading units for quick product:", e);
        }
    };

    const update_quick_tax_fields = (tax) => {
        if (!tax) return;
        $("#qp_TAX_TYPE").val(tax.TAX_TYPE || 'INCLUSIVE');
        $("#qp_TAX_CAL_TYPE").val(tax.TAX_NATURE || 'I');
        $("#qp_TAX_PERCENTAGE").val(tax.INTEGRATED_TAX || 0);
        $("#qp_GST_PERCENTAGE").val(tax.INTEGRATED_TAX || 0);
        $("#qp_tax_badge").text((tax.INTEGRATED_TAX || 0) + "% GST (" + (tax.TAX_NAME || 'Tax') + ")");
    };

    const open_quick_create_product_modal = (rowIdx = null) => {
        $("#quick_create_product_form")[0].reset();
        $("#quick_product_target_row").val(rowIdx || '');

        // Populate Godowns from current erpGodownList
        let gOptions = '';
        erpGodownList.forEach(g => {
            gOptions += `<option value="${g.ID}">${g.NAME || g.GODOWN_NAME || 'Main Warehouse'}</option>`;
        });
        if (!gOptions) gOptions = '<option value="1">Main Warehouse</option>';
        $("#qp_GODOWN_ID").html(gOptions);
        if ($("#godownSelect").val()) {
            $("#qp_GODOWN_ID").val($("#godownSelect").val());
        }

        if (rowIdx && $(`#review_row_${rowIdx}`).length > 0) {
            const $row = $(`#review_row_${rowIdx}`);
            const itemName = $row.find(".row-item-name").val().trim();
            const hsn = $row.find(".row-hsn").val().trim();
            const batch = $row.find(".row-batch").val().trim();
            const expiry = $row.find(".row-expiry").val().trim();
            const unit = $row.find(".row-unit").val().trim().toUpperCase();
            const rate = parseFloat($row.find(".row-rate").val()) || 0;
            const taxRate = parseFloat($row.find(".row-tax-rate").val()) || 18;

            $("#qp_ITEM_NAME").val(itemName);
            $("#qp_HSN_CODE").val(hsn);
            $("#qp_BATCH_NO").val(batch);

            // Expiry date format normalization
            if (expiry) {
                let expNorm = expiry.replace('/', '-');
                if (/^\d{2}-\d{2}$/.test(expNorm)) {
                    expNorm = expNorm.substring(0, 3) + '20' + expNorm.substring(3);
                }
                $("#qp_EXP_DATE").val(expNorm);
            }

            // Unit prefill
            if (unit) {
                if ($(`#qp_UNIT option[value="${unit}"]`).length === 0) {
                    $("#qp_UNIT").append(`<option value="${unit}">${unit}</option>`);
                }
                $("#qp_UNIT").val(unit);
                $("#qp_ALT_UNIT").val(unit);
            }

            // Rates
            $("#qp_COST_WITH_TAX").val(rate > 0 ? rate.toFixed(2) : '');
            $("#qp_PRICE_WITH_TAX").val(rate > 0 ? rate.toFixed(2) : '');
            $("#qp_MRP_SU").val(rate > 0 ? rate.toFixed(2) : '');
            $("#qp_COST_WITH_TAX_SU").val(rate > 0 ? rate.toFixed(2) : '0');
            $("#qp_PRICE_WITH_TAX_SU").val(rate > 0 ? rate.toFixed(2) : '0');

            // Tax Class matching
            if (quickTaxClasses.length > 0) {
                let matchedTax = quickTaxClasses.find(t => Math.round(parseFloat(t.INTEGRATED_TAX)) === Math.round(taxRate));
                if (matchedTax) {
                    $("#qp_TAX_CLASS").val(matchedTax.ID);
                    update_quick_tax_fields(matchedTax);
                } else {
                    $("#qp_TAX_CLASS").val(quickTaxClasses[0].ID);
                    update_quick_tax_fields(quickTaxClasses[0]);
                }
            } else {
                let $fallbackOpt = $(`#qp_TAX_CLASS option[data-tax="${taxRate}"]`);
                if ($fallbackOpt.length > 0) {
                    $("#qp_TAX_CLASS").val($fallbackOpt.val());
                    update_quick_tax_fields({
                        TAX_TYPE: $fallbackOpt.data('type') || 'INCLUSIVE',
                        TAX_NATURE: $fallbackOpt.data('nature') || 'I',
                        INTEGRATED_TAX: taxRate,
                        TAX_NAME: $fallbackOpt.text()
                    });
                }
            }
        } else {
            $("#qp_ITEM_NAME").val('');
            $("#qp_HSN_CODE").val('');
            $("#qp_BATCH_NO").val('');
            $("#qp_EXP_DATE").val('');
            $("#qp_COST_WITH_TAX").val('');
            $("#qp_PRICE_WITH_TAX").val('');
            $("#qp_MRP_SU").val('');
        }

        $("#quick_create_product_modal").modal("show");
        setTimeout(() => {
            $("#qp_ITEM_NAME").focus();
        }, 300);
    };

    const submit_quick_create_product = () => {
        const itemName = $("#qp_ITEM_NAME").val().trim();
        if (!itemName) {
            if (typeof toastr !== 'undefined') {
                toastr.error("Product Name is required!");
            } else {
                alert("Product Name is required!");
            }
            $("#qp_ITEM_NAME").focus();
            return;
        }

        const unit = $("#qp_UNIT").val();
        if (!unit) {
            if (typeof toastr !== 'undefined') {
                toastr.error("Please select a base unit!");
            } else {
                alert("Please select a base unit!");
            }
            return;
        }

        const taxClass = $("#qp_TAX_CLASS").val();
        if (!taxClass) {
            if (typeof toastr !== 'undefined') {
                toastr.error("Please select a Tax Class!");
            } else {
                alert("Please select a Tax Class!");
            }
            return;
        }

        const cost = parseFloat($("#qp_COST_WITH_TAX").val()) || 0;
        const price = parseFloat($("#qp_PRICE_WITH_TAX").val()) || cost;
        const mrp = parseFloat($("#qp_MRP_SU").val()) || price;

        $("#qp_COST_WITH_TAX_SU").val(cost);
        $("#qp_PRICE_WITH_TAX_SU").val(price);
        $("#qp_MRP_SU").val(mrp);

        if (!$("#qp_ITEM_CODE").val().trim()) {
            $("#qp_ITEM_CODE").val(Date.now());
        }

        const $btn = $("#btnSaveQuickProduct");
        $btn.prop("disabled", true).html('<i class="spinner-border spinner-border-sm me-1"></i> Saving...');

        $.ajax({
            url: "/api/product/quick_create_product",
            type: "POST",
            data: $("#quick_create_product_form").serialize(),
            headers: {
                'Authorization': `Bearer <?= Session::getAppKey() ?>`,
                'mid': <?= Session::getCompanyId() ?>,
                'uid': <?= Session::getAppUserId() ?>,
                'channel': 'WEB',
                'request-on': Date.now()
            },
            success: (resp) => {
                let json = null;
                try {
                    json = typeof resp === 'string' ? JSON.parse(resp) : resp;
                } catch (e) {
                    console.error("JSON parse error:", resp);
                }

                if (json && parseInt(json.SUCCESS) > 0 && json.RS) {
                    const newProduct = json.RS;

                    // 1. Add to local erpItemList
                    erpItemList.push(newProduct);

                    // 2. Append new option to all row selects
                    const optCode = newProduct.ITEM_CODE ? ` [${newProduct.ITEM_CODE}]` : '';
                    const newOption = `<option value="${newProduct.ID}">${newProduct.ITEM_NAME}${optCode}</option>`;
                    $(".erp-item-select").append(newOption);

                    // 3. Link to target review row
                    const targetRow = $("#quick_product_target_row").val();
                    if (targetRow && $(`#review_row_${targetRow}`).length > 0) {
                        const $row = $(`#review_row_${targetRow}`);
                        $row.find(".erp-item-select").val(newProduct.ID).trigger("change");
                        $row.find(".row-item-name").val(newProduct.ITEM_NAME);
                        if (newProduct.HSN_CODE) {
                            $row.find(".row-hsn").val(newProduct.HSN_CODE);
                        }
                        if (newProduct.TAX_PERCENTAGE !== undefined && parseFloat(newProduct.TAX_PERCENTAGE) > 0) {
                            $row.find(".row-tax-rate").val(parseFloat(newProduct.TAX_PERCENTAGE));
                        }
                        recalculate_row(targetRow);
                        recalculate_totals();
                    }

                    update_item_mapping_summary();
                    $("#quick_create_product_modal").modal("hide");

                    if (typeof toastr !== 'undefined') {
                        toastr.success(`Product "${newProduct.ITEM_NAME}" created & linked successfully!`);
                    } else {
                        alert(`Product "${newProduct.ITEM_NAME}" created & linked successfully!`);
                    }
                } else {
                    let err = (json && (json.MASSAGE || json.MESSAGE)) || "Failed to save product in database.";
                    if (typeof toastr !== 'undefined') {
                        toastr.error("Failed to create product: " + err);
                    } else {
                        alert("Failed to create product: " + err);
                    }
                }
            },
            error: (xhr, status, error) => {
                if (typeof toastr !== 'undefined') {
                    toastr.error("Network error creating product: " + error);
                } else {
                    alert("Network error creating product: " + error);
                }
            },
            complete: () => {
                $btn.prop("disabled", false).html('<i class="ti ti-check me-1"></i> Save & Link Product');
            }
        });
    };
</script>
