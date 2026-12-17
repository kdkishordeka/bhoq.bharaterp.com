<?php
$settings_raw = $data["settings"];
$settings = array();
foreach ($settings_raw as $setting) {
    $settings[$setting['SETTING_KEY']] = $setting['SETTING_VALUE'];
}
require view_path . "/global/head.php";
?>
<style>
    .settings-tabs-wrapper .nav-tabs {
        background: #f8f9fa;
        border-bottom: 2px solid #eee;
    }
    .settings-tabs-wrapper .nav-link {
        color: #666;
        font-weight: 500;
        padding: 15px 25px;
        border: none;
        position: relative;
        transition: all 0.3s ease;
    }
    .settings-tabs-wrapper .nav-link.active {
        color: #007bff;
        background: transparent;
    }
    .settings-tabs-wrapper .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 3px;
        background: #007bff;
    }
    .card-switch {
        cursor: pointer;
    }
    .bg-light-primary {
        background-color: rgba(0, 123, 255, 0.1);
    }
    .form-check-input:checked {
        background-color: #007bff;
        border-color: #007bff;
    }
    .tab-pane {
        animation: fadeIn 0.4s ease;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .save-indicator {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        display: none;
    }
    .logo-upload-card {
        border: 2px dashed #e0e6ed;
        border-radius: 12px;
        padding: 24px;
        text-align: center;
        background: #fff;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
        border-color: #007bff;
        background: #f8fbff;
    }
    .logo-upload-card:hover {
        background: #f0f7ff;
        border-color: #0056b3;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,123,255,0.1);
    }
    .logo-preview-box {
        width: 100px;
        height: 100px;
        margin: 0 auto 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        padding: 8px;
        position: relative;
    }
    .logo-preview-box img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
    .upload-hint {
        color: #6c757d;
        font-size: 0.85rem;
    }
</style>
<div id="save-indicator" class="save-indicator border bg-white shadow-sm p-3 rounded d-flex align-items-center">
    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
    <span class="small fw-semibold">Saving changes...</span>
</div>
<div class="page-wrapper">
    <div class="content settings-content" style="padding: 0px;">
        <div class="page-header settings-pg-header" style="padding-top: 20px; padding-left: 20px; padding-right: 20px;">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Invoice Settings</h4>
                    <h6>Configure all invoice-related options</h6>
                </div>
            </div>
            <ul class="table-top-head">
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Refresh"><i class="ti ti-refresh"></i></a></li>
                <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="Collapse" id="collapse-header"><i class="ti ti-chevron-up"></i></a></li>
            </ul>
        </div>
        <div class="row">
            <div class="col-xl-12">
                <div class="settings-wrapper d-flex">
                    <div class="settings-sidebar" id="sidebar2" style="margin-right: 0px; border-radius: 0px;">
                        <div class="sidebar-inner slimscroll">
                            <div id="sidebar-menu5" class="sidebar-menu">
                                <h4 class="fw-bold fs-18 mb-2 pb-2">Settings</h4>
                                <ul>
                                    <?php foreach (Menu::getSettingsMenu() as $menu): ?>
                                        <li class="submenu" style="margin-bottom: 2px;">
                                            <a href="javascript:void(0);">
                                                <i data-feather="<?= $menu['icon']; ?>"></i>
                                                <span><?= $menu['label']; ?></span>
                                                <span class="menu-arrow"></span>
                                            </a>
                                            <?php if (!empty($menu['sub_menu'])): ?>
                                                <ul>
                                                    <?php foreach ($menu['sub_menu'] as $sub): ?>
                                                        <li><a href="<?= $sub['url']; ?>"><?= $sub['label']; ?></a></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card flex-fill mb-0 w-100" style="border-radius: 0px; border: none; box-shadow: none;">
                        <div class="card-body p-0">
                            <!-- Modern Tab Navigation -->
                            <div class="settings-tabs-wrapper">
                                <ul class="nav nav-tabs nav-tabs-solid nav-tabs-rounded border-bottom px-4 pt-3" id="invoiceSettingsTabs" role="tablist" style="padding: 0px !important; margin: 0px !important">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-selected="true">General</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="display-tab" data-bs-toggle="tab" data-bs-target="#display" type="button" role="tab" aria-selected="false">Display</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="styling-tab" data-bs-toggle="tab" data-bs-target="#styling" type="button" role="tab" aria-selected="false">Styling</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="advanced-tab" data-bs-toggle="tab" data-bs-target="#advanced" type="button" role="tab" aria-selected="false">Advanced</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="bank-payment-tab" data-bs-toggle="tab" data-bs-target="#bank-payment" type="button" role="tab" aria-selected="false">Bank & Payment</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="notes-tab" data-bs-toggle="tab" data-bs-target="#notes" type="button" role="tab" aria-selected="false">Notes</button>
                                    </li>
                                </ul>

                                <div class="tab-content border-0 p-4" id="invoiceSettingsTabsContent">
                                    <!-- General Settings Tab -->
                                    <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                                        <div class="row g-4">
                                            <div class="col-12">
                                                <div class="mb-4">
                                                    <label class="form-label fw-bold d-block mb-3">Company Identity</label>
                                                    <div class="logo-upload-card" onclick="document.getElementById('logo_upload_input').click()">
                                                        <div class="logo-preview-box">
                                                            <img id="image_pre" src="<?= system_settings::getSetting(system_settings::COMPANY_LOGO) ?>" alt="Logo">
                                                        </div>
                                                        <h6 class="mb-1 text-primary">Click to Upload Logo</h6>
                                                        <p class="upload-hint mb-0">Drag and drop or click to replace current logo</p>
                                                        <p class="text-muted extra-small mt-2" style="font-size: 0.75rem;">Recommended: 450x450px • Max: 5MB • Formats: PNG, JPG, SVG</p>
                                                        <input type="file" id="logo_upload_input" accept="image/*" onchange="loadFile(event)" style="display: none;">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Tax System</label>
                                                    <select id="TAX_SYSTEM" class="form-select">
                                                        <?php $ts = (isset($settings['TAX_SYSTEM']) ? $settings['TAX_SYSTEM'] : ''); ?>
                                                        <option value="GST" <?= $ts == 'GST' ? 'selected' : '' ?>>GST</option>
                                                        <option value="VAT" <?= $ts == 'VAT' ? 'selected' : '' ?>>VAT</option>
                                                        <option value="NONE" <?= $ts == 'NONE' ? 'selected' : '' ?>>None</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Default Tax %</label>
                                                    <div class="input-group">
                                                        <input type="number" step="0.01" id="DEFAULT_TAX_PERCENTAGE" class="form-control" value="<?= (isset($settings['DEFAULT_TAX_PERCENTAGE']) ? $settings['DEFAULT_TAX_PERCENTAGE'] : '') ?>">
                                                        <span class="input-group-text">%</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Currency Code</label>
                                                    <input type="text" id="CURRENCY_CODE" class="form-control" value="<?= (isset($settings['CURRENCY_CODE']) ? $settings['CURRENCY_CODE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Currency Symbol</label>
                                                    <input type="text" id="CURRENCY_SYMBOL" class="form-control" value="<?= (isset($settings['CURRENCY_SYMBOL']) ? $settings['CURRENCY_SYMBOL'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Exchange Rate</label>
                                                    <input type="number" step="0.0001" id="EXCHANGE_RATE" class="form-control" value="<?= (isset($settings['EXCHANGE_RATE']) ? $settings['EXCHANGE_RATE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Invoice Language</label>
                                                    <select id="INVOICE_LANGUAGE" class="form-select">
                                                        <?php $lang = (isset($settings['INVOICE_LANGUAGE']) ? $settings['INVOICE_LANGUAGE'] : ''); ?>
                                                        <option value="EN" <?= $lang == 'EN' ? 'selected' : '' ?>>English</option>
                                                        <option value="FR" <?= $lang == 'FR' ? 'selected' : '' ?>>French</option>
                                                        <option value="ES" <?= $lang == 'ES' ? 'selected' : '' ?>>Spanish</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <h6 class="border-bottom pb-2 mb-3">Numbering & Series</h6>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Invoice Prefix</label>
                                                    <input type="text" id="INVOICE_PREFIX" class="form-control" value="<?= (isset($settings['INVOICE_PREFIX']) ? $settings['INVOICE_PREFIX'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Number Padding</label>
                                                    <input type="number" id="NUMBER_PADDING" class="form-control" value="<?= (isset($settings['NUMBER_PADDING']) ? $settings['NUMBER_PADDING'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Reset Series</label>
                                                    <select id="RESET_SERIES_TYPE" class="form-select">
                                                        <?php $rst = (isset($settings['RESET_SERIES_TYPE']) ? $settings['RESET_SERIES_TYPE'] : ''); ?>
                                                        <option value="YEARLY" <?= $rst == 'YEARLY' ? 'selected' : '' ?>>Yearly</option>
                                                        <option value="MONTHLY" <?= $rst == 'MONTHLY' ? 'selected' : '' ?>>Monthly</option>
                                                        <option value="NEVER" <?= $rst == 'NEVER' ? 'selected' : '' ?>>Never</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Print Copies</label>
                                                    <input type="number" id="PRINT_COPIES" class="form-control" value="<?= (isset($settings['PRINT_COPIES']) ? $settings['PRINT_COPIES'] : '') ?>">
                                                </div>
                                            </div>

                                            <div class="col-12 mt-4">
                                                <div class="card bg-light border-0">
                                                    <div class="card-body p-3">
                                                        <div class="row g-3">
                                                            <div class="col-md-6">
                                                                <div class="form-check form-switch card-switch">
                                                                    <input class="form-check-input" type="checkbox" id="ENABLE_AUTO_NUMBERING" <?= (isset($settings['ENABLE_AUTO_NUMBERING']) ? $settings['ENABLE_AUTO_NUMBERING'] : 0) == 1 ? "checked" : "" ?>>
                                                                    <label class="form-check-label fw-semibold" for="ENABLE_AUTO_NUMBERING">Enable Auto Numbering</label>
                                                                    <div class="text-muted small">Automatically increment invoice numbers</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="form-check form-switch card-switch">
                                                                    <input class="form-check-input" type="checkbox" id="AUTO_PRINT_ON_SAVE" <?= (isset($settings['AUTO_PRINT_ON_SAVE']) ? $settings['AUTO_PRINT_ON_SAVE'] : 0) == 1 ? "checked" : "" ?>>
                                                                    <label class="form-check-label fw-semibold" for="AUTO_PRINT_ON_SAVE">Auto Print on Save</label>
                                                                    <div class="text-muted small">Trigger print dialog immediately after saving</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="form-check form-switch card-switch">
                                                                    <input class="form-check-input" type="checkbox" id="INCLUDE_TAX_IN_PRICE" <?= (isset($settings['INCLUDE_TAX_IN_PRICE']) ? $settings['INCLUDE_TAX_IN_PRICE'] : 0) == 1 ? "checked" : "" ?>>
                                                                    <label class="form-check-label fw-semibold" for="INCLUDE_TAX_IN_PRICE">Include Tax in Price</label>
                                                                    <div class="text-muted small">Product prices already contain taxes</div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Display Options Tab -->
                                    <div class="tab-pane fade" id="display" role="tabpanel" aria-labelledby="display-tab">
                                        <div class="row g-3">
                                            <?php
                                            $display_settings = [
                                                'SHOW_LOGO' => 'Show Logo',
                                                'SHOW_GST' => 'Show GST Details',
                                                'SHOW_HSN_CODE' => 'Show HSN/SAC Code',
                                                'SHOW_DISCOUNT' => 'Show Discount Column',
                                                'SHOW_QR_CODE' => 'Show UPI QR Code',
                                                'SHOW_BARCODE' => 'Show Item Barcode',
                                                'SHOW_CUSTOMER_PHONE' => 'Show Customer Phone',
                                                'SHOW_CUSTOMER_EMAIL' => 'Show Customer Email',
                                                'SHOW_SHIPPING_ADDRESS' => 'Show Shipping Address',
                                                'SHOW_TAX_BREAKUP' => 'Show Tax Breakup Table',
                                                'SHOW_PAYMENT_MODE' => 'Show Payment Mode',
                                                'SHOW_AMOUNT_IN_WORDS' => 'Show Amount in Words',
                                                'SHOW_BALANCE_DUE' => 'Show Balance Due',
                                                'SHOW_EWAY_BILL' => 'Show E-way Bill No',
                                                'SHOW_WATERMARK' => 'Show Watermark',
                                                'ENABLE_TAX_SUMMARY' => 'Enable Tax Summary',
                                                'ENABLE_DUPLICATE_COPY_LABEL' => 'Show Duplicate Copy Label',
                                                'SHOW_COUNTRY_OF_ORIGIN' => 'Show Country of Origin',
                                                'SHOW_PORT_INFO' => 'Show Port Information'
                                            ];

                                            foreach ($display_settings as $key => $label):
                                                ?>
                                                <div class="col-md-6 col-lg-4">
                                                    <div class="border rounded p-3 h-100 bg-white shadow-sm d-flex align-items-center">
                                                        <div class="form-check form-switch flex-grow-1">
                                                            <input class="form-check-input" type="checkbox" id="<?= $key ?>" <?= (isset($settings[$key]) ? $settings[$key] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label fw-semibold mb-0" for="<?= $key ?>"><?= $label ?></label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Styling Tab -->
                                    <div class="tab-pane fade" id="styling" role="tabpanel" aria-labelledby="styling-tab">
                                        <div class="row g-4">
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Font Name</label>
                                                    <select id="FONT_NAME" class="form-select">
                                                        <?php $fn = (isset($settings['FONT_NAME']) ? $settings['FONT_NAME'] : ''); ?>
                                                        <option value="Arial" <?= $fn == 'Arial' ? 'selected' : '' ?>>Arial</option>
                                                        <option value="Helvetica" <?= $fn == 'Helvetica' ? 'selected' : '' ?>>Helvetica</option>
                                                        <option value="Times New Roman" <?= $fn == 'Times New Roman' ? 'selected' : '' ?>>Times New Roman</option>
                                                        <option value="Roboto" <?= $fn == 'Roboto' ? 'selected' : '' ?>>Roboto</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Font Size (px)</label>
                                                    <input type="number" id="FONT_SIZE" class="form-control" value="<?= (isset($settings['FONT_SIZE']) ? $settings['FONT_SIZE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Color Theme</label>
                                                    <div class="d-flex gap-2 align-items-center">
                                                        <input type="color" id="COLOR_THEME_PICKER" class="form-control form-control-color" value="<?= (isset($settings['COLOR_THEME']) ? $settings['COLOR_THEME'] : '#000000') ?>" title="Choose your color">
                                                        <input type="text" id="COLOR_THEME" class="form-control" value="<?= (isset($settings['COLOR_THEME']) ? $settings['COLOR_THEME'] : '') ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Paper Size</label>
                                                    <select id="PAPER_SIZE" class="form-select">
                                                        <?php $ps = (isset($settings['PAPER_SIZE']) ? $settings['PAPER_SIZE'] : ''); ?>
                                                        <option value="A4" <?= $ps == 'A4' ? 'selected' : '' ?>>A4 (Standard)</option>
                                                        <option value="A5" <?= $ps == 'A5' ? 'selected' : '' ?>>A5 (Compact)</option>
                                                        <option value="Letter" <?= $ps == 'Letter' ? 'selected' : '' ?>>Letter</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Layout Orientation</label>
                                                    <select id="LAYOUT_ORIENTATION" class="form-select">
                                                        <?php $lo = (isset($settings['LAYOUT_ORIENTATION']) ? $settings['LAYOUT_ORIENTATION'] : ''); ?>
                                                        <option value="Portrait" <?= $lo == 'Portrait' ? 'selected' : '' ?>>Portrait</option>
                                                        <option value="Landscape" <?= $lo == 'Landscape' ? 'selected' : '' ?>>Landscape</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Advanced Tab -->
                                    <div class="tab-pane fade" id="advanced" role="tabpanel" aria-labelledby="advanced-tab">
                                        <div class="row g-4">
                                            <div class="col-md-6">
                                                <div class="card border h-100">
                                                    <div class="card-header bg-light py-2 fw-semibold">Compliance Features</div>
                                                    <div class="card-body">
                                                        <div class="form-check form-switch mb-3">
                                                            <input class="form-check-input" type="checkbox" id="E_INVOICE_ENABLED" <?= (isset($settings['E_INVOICE_ENABLED']) ? $settings['E_INVOICE_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="E_INVOICE_ENABLED">E-Invoice Enabled</label>
                                                        </div>
                                                        <div class="form-check form-switch mb-3">
                                                            <input class="form-check-input" type="checkbox" id="DIGITAL_SIGNATURE_ENABLED" <?= (isset($settings['DIGITAL_SIGNATURE_ENABLED']) ? $settings['DIGITAL_SIGNATURE_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="DIGITAL_SIGNATURE_ENABLED">Digital Signature Enabled</label>
                                                        </div>
                                                        <div class="form-check form-switch mb-3">
                                                            <input class="form-check-input" type="checkbox" id="BLOCKCHAIN_HASH_ENABLED" <?= (isset($settings['BLOCKCHAIN_HASH_ENABLED']) ? $settings['BLOCKCHAIN_HASH_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="BLOCKCHAIN_HASH_ENABLED">Blockchain Hash (Audit Proof)</label>
                                                        </div>
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" id="EXPORT_INVOICE_ENABLED" <?= (isset($settings['EXPORT_INVOICE_ENABLED']) ? $settings['EXPORT_INVOICE_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="EXPORT_INVOICE_ENABLED">Export Invoice Features</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card border h-100">
                                                    <div class="card-header bg-light py-2 fw-semibold">Identification & Shipping</div>
                                                    <div class="card-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small">Barcode Type</label>
                                                            <select id="BARCODE_TYPE" class="form-select">
                                                                <?php $bt = (isset($settings['BARCODE_TYPE']) ? $settings['BARCODE_TYPE'] : ''); ?>
                                                                <option value="CODE128" <?= $bt == 'CODE128' ? 'selected' : '' ?>>CODE128</option>
                                                                <option value="EAN13" <?= $bt == 'EAN13' ? 'selected' : '' ?>>EAN13</option>
                                                                <option value="QR" <?= $bt == 'QR' ? 'selected' : '' ?>>QR Code</option>
                                                            </select>
                                                        </div>
                                                        <div class="form-check form-switch mb-3">
                                                            <input class="form-check-input" type="checkbox" id="INVOICE_BARCODE_ENABLED" <?= (isset($settings['INVOICE_BARCODE_ENABLED']) ? $settings['INVOICE_BARCODE_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="INVOICE_BARCODE_ENABLED">Gen. Barcode for Invoice No</label>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small">Inco Terms</label>
                                                            <input type="text" id="INCO_TERMS" class="form-control" value="<?= (isset($settings['INCO_TERMS']) ? $settings['INCO_TERMS'] : '') ?>">
                                                        </div>
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" id="REVERSE_CHARGE_ENABLED" <?= (isset($settings['REVERSE_CHARGE_ENABLED']) ? $settings['REVERSE_CHARGE_ENABLED'] : 0) == 1 ? "checked" : "" ?>>
                                                            <label class="form-check-label" for="REVERSE_CHARGE_ENABLED">Enable Reverse Charge</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bank & Payment Tab -->
                                    <div class="tab-pane fade" id="bank-payment" role="tabpanel" aria-labelledby="bank-payment-tab">
                                        <div class="row g-4">
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Bank Name</label>
                                                    <input type="text" id="BANK_NAME" class="form-control" value="<?= (isset($settings['BANK_NAME']) ? $settings['BANK_NAME'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">A/C Holder Name</label>
                                                    <input type="text" id="ACCOUNT_HOLDER_NAME" class="form-control" value="<?= (isset($settings['ACCOUNT_HOLDER_NAME']) ? $settings['ACCOUNT_HOLDER_NAME'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Account Number</label>
                                                    <input type="text" id="ACCOUNT_NUMBER" class="form-control" value="<?= (isset($settings['ACCOUNT_NUMBER']) ? $settings['ACCOUNT_NUMBER'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">IFSC Code</label>
                                                    <input type="text" id="IFSC_CODE" class="form-control" value="<?= (isset($settings['IFSC_CODE']) ? $settings['IFSC_CODE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Branch Name</label>
                                                    <input type="text" id="BRANCH_NAME" class="form-control" value="<?= (isset($settings['BRANCH_NAME']) ? $settings['BRANCH_NAME'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Account Type</label>
                                                    <input type="text" id="ACCOUNT_TYPE" class="form-control" value="<?= (isset($settings['ACCOUNT_TYPE']) ? $settings['ACCOUNT_TYPE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-lg-3">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">SWIFT Code</label>
                                                    <input type="text" id="SWIFT_CODE" class="form-control" value="<?= (isset($settings['SWIFT_CODE']) ? $settings['SWIFT_CODE'] : '') ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="card border bg-light">
                                                    <div class="card-body">
                                                        <div class="row g-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">UPI ID</label>
                                                                <input type="text" id="UPI_ID" class="form-control" value="<?= (isset($settings['UPI_ID']) ? $settings['UPI_ID'] : '') ?>" placeholder="merchant@upi">
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label fw-semibold">QR Code Format</label>
                                                                <input type="text" id="QR_CODE_DATA_FORMAT" class="form-control" value="<?= htmlspecialchars(isset($settings['QR_CODE_DATA_FORMAT']) ? $settings['QR_CODE_DATA_FORMAT'] : '') ?>">
                                                                <small class="text-muted">Use {AMOUNT} placeholder for dynamic total</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Notes Tab -->
                                    <div class="tab-pane fade" id="notes" role="tabpanel" aria-labelledby="notes-tab">
                                        <div class="row g-4">
                                            <div class="col-md-6">
                                                <div class="card border">
                                                    <div class="card-header bg-light py-2 fw-semibold">Custom Field 1</div>
                                                    <div class="card-body">
                                                        <div class="mb-3">
                                                            <label class="form-label small">Label</label>
                                                            <input type="text" id="CUSTOM_FIELD1_LABEL" class="form-control" value="<?= (isset($settings['CUSTOM_FIELD1_LABEL']) ? $settings['CUSTOM_FIELD1_LABEL'] : '') ?>">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small">Default Value</label>
                                                            <input type="text" id="CUSTOM_FIELD1_VALUE" class="form-control" value="<?= (isset($settings['CUSTOM_FIELD1_VALUE']) ? $settings['CUSTOM_FIELD1_VALUE'] : '') ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="card border">
                                                    <div class="card-header bg-light py-2 fw-semibold">Custom Field 2</div>
                                                    <div class="card-body">
                                                        <div class="mb-3">
                                                            <label class="form-label small">Label</label>
                                                            <input type="text" id="CUSTOM_FIELD2_LABEL" class="form-control" value="<?= (isset($settings['CUSTOM_FIELD2_LABEL']) ? $settings['CUSTOM_FIELD2_LABEL'] : '') ?>">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small">Default Value</label>
                                                            <input type="text" id="CUSTOM_FIELD2_VALUE" class="form-control" value="<?= (isset($settings['CUSTOM_FIELD2_VALUE']) ? $settings['CUSTOM_FIELD2_VALUE'] : '') ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Declaration Note</label>
                                                <textarea id="CUSTOM_DECLARATION_NOTE" class="form-control" rows="2"><?= (isset($settings['CUSTOM_DECLARATION_NOTE']) ? $settings['CUSTOM_DECLARATION_NOTE'] : '') ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Terms & Conditions</label>
                                                <div id="summernote SALE_TNC" class="border rounded"><?= (isset($settings['SALE_TNC']) ? $settings['SALE_TNC'] : '') ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top text-end p-4">
                            <button type="button" class="btn btn-light me-2" onclick="location.reload()">Reset Changes</button>
                            <button type="button" class="btn btn-primary px-5" onclick="toastr.success('Settings are automatically saved!')">Refresh Preview</button>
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
    $(document).ready(() => {


        $('.note-codable').on('change', (e) => {
            console.log(e);
        });
    });






    const loadFile = function (event) {
        const file = event.target.files[0];
        if (!file)
            return;

        const reader = new FileReader();
        reader.onload = function () {
            const base64Image = reader.result;
            document.getElementById('image_pre').src = base64Image;
            const id = $("#IMAGE_ID").val();
            $.ajax({
                url: '/api/system_setting/company_logo',
                type: "POST",
                data: {
                    IMAGE: base64Image,
                },
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                beforeSend: () => {
                    toastr.info("Uploading image...", {closeButton: true, tapToDismiss: false});
                },
                success: (resp) => {
                    const json = JSON.parse(resp);
                    if (parseInt(json.SUCCESS) > 0) {
                        toastr.success("Logo updated successfully!", {closeButton: true, tapToDismiss: false});
                    } else {
                        toastr.error(json.MASSAGE || "Update failed.", {closeButton: true});
                    }
                },
                error: (xhr, status, error) => {
                    console.error("Error:", status, error);
                    toastr.error("Image upload failed. Please try again.", {closeButton: true});
                }
            });
        };
        reader.readAsDataURL(file);
    };


</script>
<script>
    $(document).ready(function () {
        // Summernote initialization with auto-save on blur
        $('#summernote\\ SALE_TNC').summernote({
            height: 200,
            callbacks: {
                onBlur: function () {
                    const id = 'SALE_TNC';
                    const value = $('#summernote\\ SALE_TNC').summernote('code');
                    updateSetting(id, value);
                }
            }
        });

        // Generic change/blur event for all inputs having setting keys as their IDs
        $(document).on('change blur', '[id]', function () {
            const $el = $(this);
            const id = $el.attr('id');

            // Skip helper elements not intended for settings
            if (id === 'COLOR_THEME_PICKER' || id === 'save-indicator' || id === 'logo_upload_input')
                return;

            let value;
            if ($el.is(':checkbox')) {
                value = $el.is(':checked') ? 1 : 0;
            } else if ($el.is('input, textarea, select')) {
                value = $el.val();
            } else {
                return;
            }

            updateSetting(id, value);
        });

        // Color picker sync
        $('#COLOR_THEME_PICKER').on('input', function () {
            const color = $(this).val();
            $('#COLOR_THEME').val(color);
        });

        $('#COLOR_THEME').on('blur', function () {
            const color = $(this).val();
            if (/^#[0-9A-F]{6}$/i.test(color)) {
                $('#COLOR_THEME_PICKER').val(color);
            }
        });

        // Reusable function to send data to API
        function updateSetting(id, value) {
            $("#save-indicator").fadeIn(200);
            $.ajax({
                url: '/api/invoice_setting/update_config',
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer <?= Session::getAppKey() ?>',
                    'mid': '<?= Session::getCompanyId() ?>',
                    'uid': <?= Session::getAppUserId() ?>,
                    'channel': 'WEB',
                    'request-on': Date.now()
                },
                data: {
                    SETTING_KEY: id,
                    SETTING_VALUE: value
                },
                success: function (response) {
                    console.log(`Setting ${id} updated successfully.`, response);
                    setTimeout(() => {
                        $("#save-indicator").fadeOut(400);
                    }, 500);
                },
                error: function (xhr) {
                    console.error(`Failed to update setting ${id}:`, xhr.responseText);
                    $("#save-indicator").html('<span class="text-danger small fw-semibold">Error saving!</span>').delay(2000).fadeOut(400, function () {
                        $(this).html('<div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div><span class="small fw-semibold">Saving changes...</span>');
                    });
                }
            });
        }
    });
</script>

