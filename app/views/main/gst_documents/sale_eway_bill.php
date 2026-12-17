<?php
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$action = $route . '&environment=' . $this->environment . ($gstin ? '&gstin=' . rawurlencode($gstin) : '');
$recordUrl = function ($row) use ($base) { return $base . '&gstin=' . rawurlencode($row['GSTIN']) . '&id=' . (int)$row['ID']; };
$field = function ($name, $label, $limit, $required = false, $pattern = '', $inputmode = '', $help = '', $pinSide = '') use ($fields, $escape) { ?>
    <div class="col-md-4">
        <label class="form-label" for="sale-ewb-<?= $name ?>"><?= $escape($label) ?></label>
        <input class="form-control" id="sale-ewb-<?= $name ?>" name="<?= $name ?>" value="<?= $escape(isset($fields[$name]) ? $fields[$name] : '') ?>" maxlength="<?= $limit ?>"<?= $required ? ' required' : '' ?><?= $pattern ? ' pattern="' . $escape($pattern) . '"' : '' ?><?= $inputmode ? ' inputmode="' . $escape($inputmode) . '"' : '' ?><?= $help ? ' aria-describedby="' . $escape($help) . '"' : '' ?><?= $pinSide ? ' data-sale-ewb-pin-input="' . $escape($pinSide) . '"' : '' ?>>
        <?php if ($pinSide) { ?>
            <div data-sale-ewb-pin-lookup="<?= $escape($pinSide) ?>" hidden>
                <div class="form-text" data-sale-ewb-pin-result role="status"></div>
                <button class="btn btn-sm btn-outline-secondary mt-1" type="button" data-sale-ewb-use-pin-state hidden>Use state code</button>
            </div>
        <?php } ?>
    </div>
<?php };
$select = function ($name, $label, array $options) use ($fields, $escape) { ?>
    <div class="col-md-4">
        <label class="form-label" for="sale-ewb-<?= $name ?>"><?= $escape($label) ?></label>
        <select class="form-select" id="sale-ewb-<?= $name ?>" name="<?= $name ?>">
            <?php foreach ($options as $value => $optionLabel) { ?>
                <option value="<?= $escape($value) ?>"<?= (string)$value === (string)$fields[$name] ? ' selected' : '' ?>><?= $escape($optionLabel) ?></option>
            <?php } ?>
        </select>
    </div>
<?php }; ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <strong>Sale <?= $escape($sale['VCH_NO']) ?></strong>
        <span class="text-muted ms-2">₹<?= $escape(number_format((float)$sale['GRAND_TOTAL'], 2)) ?></span>
    </div>
    <div>
        <label class="form-label mb-0" for="sale-ewb-environment">Environment</label>
        <select class="form-select form-select-sm" id="sale-ewb-environment" data-sale-ewb-environment="<?= $escape($route) ?>">
            <option value="sandbox"<?= $production ? '' : ' selected' ?>>Sandbox</option>
            <option value="production"<?= $production ? ' selected' : '' ?>>Production</option>
        </select>
    </div>
</div>
<?php if ($choices && (!$bill || $canGenerate) && !$legacyNumber) { ?>
    <label for="sale-ewb-gstin" class="form-label">Seller GSTIN</label>
    <select id="sale-ewb-gstin" class="form-select form-select-sm mb-3" data-sale-ewb-gstin="<?= $escape($route . '&environment=' . $this->environment) ?>">
        <?php if (!in_array($gstin, $choices, true)) { ?><option value="" selected>Choose a GST profile</option><?php } ?>
        <?php foreach ($choices as $choice) { ?><option value="<?= $escape($choice) ?>"<?= $choice === $gstin ? ' selected' : '' ?>><?= $escape($choice) ?></option><?php } ?>
    </select>
<?php } ?>
<?php if ($legacyNumber) { ?>
    <div class="alert alert-info">E-Way Bill <?= $escape($legacyNumber) ?><?= empty($sale['EWAY_BILL_STATUS']) ? '' : ' · ' . $escape($sale['EWAY_BILL_STATUS']) ?></div>
    <?php if (GstDocumentInput::isEwayBillNumber($legacyNumber)) { ?>
        <a class="btn btn-outline-primary" href="/voucher/ewaybill_print/<?= $escape($id) ?>" target="_blank" rel="noopener">View existing E-Way Bill</a>
    <?php } ?>
<?php } elseif ($bill) {
    $states = ['REJECTED' => 'Rejected', 'SENDING' => 'In progress', 'REVIEW' => 'Needs review'];
    $statuses = ['NEW' => 'Awaiting registration', 'PART_A' => 'Part A slip', 'REGISTERED' => 'Registered', 'CANCELLED' => 'Cancelled', 'EXPIRED' => 'Expired', 'DISCARDED' => 'Discarded'];
    $billStatus = GstDocumentService::displayedStatus($bill);
    $partA = $billStatus === 'PART_A';
    $status = isset($states[$bill['OPERATION_STATE']]) ? $states[$bill['OPERATION_STATE']] : (isset($statuses[$billStatus]) ? $statuses[$billStatus] : 'Check register status');
    $registered = $billStatus === 'REGISTERED';
    $canPrint = $registered && $bill['OPERATION_STATE'] === 'READY' && !empty($bill['SALE_ID']) &&
        (string)$bill['SALE_ID'] === (string)$id && GstDocumentInput::isEwayBillNumber($bill['REFERENCE']);
    ?>
    <div class="alert <?= $status === 'Registered' && $bill['VALID_UNTIL'] ? 'alert-success' : 'alert-warning' ?>" role="status" tabindex="-1" data-sale-ewb-result>
        <strong><?= $escape($status) ?></strong><?= $bill['REFERENCE'] ? ' · ' . $escape($bill['REFERENCE']) : '' ?>
        <?php if ($bill['ISSUED_AT']) { ?><div>Issued <?= $escape($bill['ISSUED_AT']) ?></div><?php } ?>
        <?php if ($bill['VALID_UNTIL']) { ?><div>Valid until <?= $escape($bill['VALID_UNTIL']) ?></div><?php } ?>
        <?php if ($partA) { ?><div>Complete Part B in the GST Document Register before dispatch.</div><?php } ?>
        <?php if ($registered && !$bill['VALID_UNTIL']) { ?><div>Check validity and Part B in the GST Document Register before dispatch.</div><?php } ?>
        <?php if ($bill['MESSAGE']) { ?><div><?= $escape($bill['MESSAGE']) ?></div><?php } ?>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-outline-primary" href="<?= $escape($recordUrl($bill)) ?>" target="_blank" rel="noopener"><?= $partA ? 'Complete Part B in the register' : 'Manage in GST Document Register' ?></a>
        <button class="btn btn-outline-secondary" type="button" data-sale-ewb-refresh="<?= $escape($action) ?>">Reload register status</button>
        <?php if ($canPrint) { ?>
            <a class="btn btn-outline-secondary" href="/voucher/ewaybill_print/<?= $escape($id) ?><?= $production ? '' : '?environment=sandbox' ?>" target="_blank" rel="noopener"><?= $production ? 'Print registration summary' : 'Print Sandbox summary' ?></a>
        <?php } ?>
    </div>
<?php } ?>
<?php if (!$registerReady && !$legacyNumber) { ?>
    <div class="alert alert-warning" role="status">Ask your deployment administrator to run the GST register migration before generating an E-Way Bill from a sale.</div>
    <a class="btn btn-outline-secondary" href="<?= $escape($base) ?>" target="_blank" rel="noopener">Open GST Document Register</a>
<?php } elseif ($errorMessage && !$legacyNumber && !$saleIssues) { ?>
    <div class="alert alert-warning" role="status" data-sale-ewb-result tabindex="-1"><?= $escape($errorMessage) ?></div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= $escape($invoice ? $recordUrl($invoice) : $base) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary">Open GST Document Register</a>
        <?php if (!$choices) { ?><a href="/setting/gst_setup?service=EWAYBILL" target="_blank" rel="noopener" class="btn btn-outline-secondary">Open GST Setup</a><?php } ?>
    </div>
<?php } ?>
<?php if ($saleIssues && !$legacyNumber) { ?>
    <div class="alert alert-warning" role="status" tabindex="-1" data-sale-ewb-result>
        <strong>Review this sale before generating an E-Way Bill.</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($saleIssues as $issue) { ?><li><?= $escape($issue) ?></li><?php } ?>
        </ul>
    </div>
<?php } ?>
<?php if ($lines && !$legacyNumber) { ?>
    <details class="border rounded mb-3"<?= $saleIssues ? ' open' : '' ?>>
        <summary class="px-3 py-2">Saved invoice items (<?= count($lines) ?>)</summary>
        <div class="table-responsive px-3">
            <table class="table table-sm align-middle">
                <thead>
                    <tr><th scope="col">Item</th><th scope="col">HSN / SAC</th><th scope="col" class="text-end">Quantity</th><th scope="col">GST unit</th><th scope="col" class="text-end">Taxable amount</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line) { ?>
                        <tr>
                            <td><?= $escape($line['name']) ?></td>
                            <td><?= $line['hsn'] !== '' ? $escape($line['hsn']) : 'Missing' ?></td>
                            <td class="text-end"><?= $escape($line['quantity']) ?></td>
                            <td><?= $line['unit'] !== '' ? $escape($line['unit']) : 'Missing' ?></td>
                            <td class="text-end">₹<?= $escape(number_format((float)$line['taxable'], 2)) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </details>
<?php } ?>
<?php if ($canGenerate && $workflowReady) { ?>
    <form action="<?= $escape($action) ?>" method="post" data-sale-ewb-form
        <?php if (!$invoice) { ?>data-sale-ewb-pin-url="/gst_documents/sale_eway_pin"
            data-sale-ewb-seller-state="<?= $escape(substr($gstin, 0, 2)) ?>"
            data-sale-ewb-buyer-state="<?= $buyerGstin !== 'URP' ? $escape(substr($buyerGstin, 0, 2)) : '' ?>"<?php } ?>>
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <input type="hidden" name="action" value="generate">
        <input type="hidden" name="revision" value="<?= $escape($revision) ?>">
        <?php if ($invoice) { ?>
            <p class="alert alert-info">This E-Way Bill will use the <a class="alert-link" href="<?= $escape($recordUrl($invoice)) ?>" target="_blank" rel="noopener">registered E-Invoice</a>.</p>
        <?php } else { ?>
            <p class="mb-3">Buyer <strong><?= $escape($buyerName) ?></strong> <span class="text-muted"><?= $escape($buyerGstin) ?></span></p>
            <fieldset class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2">Dispatch and delivery</legend>
                <div class="row g-3">
                    <?php $select('transactionType', 'Transaction', [1 => 'Regular', 2 => 'Bill to / Ship to', 3 => 'Bill from / Dispatch from', 4 => 'Bill to / Ship to and Bill from / Dispatch from']); ?>
                    <?php if ($buyerGstin === 'URP') { $field('buyerState', 'Buyer billing state code', 2, true, '[0-9]{1,2}', 'numeric'); } ?>
                </div>
                <p class="form-text mb-2">The seller GSTIN determines the bill-from state. If the actual dispatch state differs, choose Bill from / Dispatch from or the combined option.</p>
                <?php if ($buyerGstin !== 'URP') { ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" id="sale-ewb-buyerSez" type="checkbox" name="buyerSez" value="1" aria-describedby="sale-ewb-buyerSez-help"
                            <?= $savedBuyerSez || $fields['buyerSez'] === '1' ? 'checked' : '' ?><?= $savedBuyerSez ? ' disabled' : '' ?>>
                        <label class="form-check-label" for="sale-ewb-buyerSez">Bill to a Special Economic Zone (SEZ) buyer</label>
                        <div class="form-text" id="sale-ewb-buyerSez-help">
                            <?php if (!empty($retryAttempt['sezRequired'])) { ?>MyGSTCafe identified this bill-to GSTIN as an SEZ unit. Keep this selected for the retry.
                            <?php } elseif ($savedBuyerSez) { ?>The saved sale specifies an SEZ buyer.<?php } ?>
                            For an SEZ buyer, the bill-to state is sent as 99. Enter the actual delivery state below.
                        </div>
                    </div>
                <?php } ?>
                <?php if (!empty($retryAttempt['dispatchMismatch'])) {
                    $rejectedPin = GstDocumentInput::text($retryAttempt['payload'], 'fromPincode');
                    $rejectedState = sprintf('%02d', (int)GstDocumentInput::text($retryAttempt['payload'], 'actFromStateCode'));
                ?>
                    <p class="text-danger small mt-3 mb-2" id="sale-ewb-dispatch-help" data-sale-ewb-rejected-dispatch
                        data-rejected-pin="<?= $escape($rejectedPin) ?>" data-rejected-state="<?= $escape($rejectedState) ?>">
                        MyGSTCafe rejected dispatch PIN <strong><?= $escape($rejectedPin) ?></strong> with state code <strong><?= $escape($rejectedState) ?></strong>.
                        Enter the PIN and state code of the actual dispatch address.
                    </p>
                <?php } ?>
                <div class="row g-3 mt-0">
                    <?php
                    foreach (['from' => 'Dispatch', 'to' => 'Delivery'] as $prefix => $label) {
                        $help = $prefix === 'from' && !empty($retryAttempt['dispatchMismatch']) ? 'sale-ewb-dispatch-help' : '';
                        $field($prefix . 'Address', $label . ' address', 120, true);
                        $field($prefix . 'City', $label . ' city', 50, true);
                        $field($prefix . 'Pin', $label . ' PIN', 6, true, '[1-9][0-9]{5}', 'numeric', $help, $prefix);
                        $field($prefix . 'State', 'Actual ' . strtolower($label) . ' state code', 2, true, '[0-9]{1,2}', 'numeric', $help);
                    }
                    ?>
                </div>
            </fieldset>
        <?php } ?>
        <fieldset class="border rounded p-3 mb-3">
            <legend class="float-none w-auto px-2">Transport</legend>
            <div class="row g-3">
                <?php
                $select('TransMode', 'Mode', ['1' => 'Road', '2' => 'Rail', '3' => 'Air', '4' => 'Ship', '' => 'Part A only']);
                ?>
                <div class="col-md-4">
                    <label class="form-label" for="sale-ewb-Distance">Distance in km</label>
                    <input type="number" min="<?= $invoice ? '1' : '0' ?>" max="4000" step="1" class="form-control" id="sale-ewb-Distance" name="Distance" value="<?= $escape($fields['Distance']) ?>"<?= $invoice ? ' required' : ' aria-describedby="sale-ewb-distance-help"' ?>>
                    <?php if (!$invoice) { ?><div class="form-text" id="sale-ewb-distance-help">Leave blank to calculate the distance from the PIN codes.</div><?php } ?>
                </div>
                <?php
                $field('TransId', 'Transporter ID', 15, false, '[0-9]{2}[A-Za-z0-9]{13}');
                if (!$invoice) { $field('transporterName', 'Transporter name', 100); }
                $field('VehNo', 'Road vehicle number', 20, false, '[A-Za-z0-9]{4,20}');
                $select('VehType', 'Vehicle type', ['R' => 'Regular', 'O' => 'Over-dimensional cargo']);
                $field('TransDocNo', 'Transport document number', 15, false, '[A-Za-z0-9\/\-]{1,15}');
                $field('TransDocDt', 'Transport document date (DD/MM/YYYY)', 10, false, '[0-9]{2}/[0-9]{2}/[0-9]{4}');
                ?>
            </div>
        </fieldset>
        <?php if ($production) { ?>
            <div class="form-check mb-3">
                <input class="form-check-input" id="sale-ewb-confirm" type="checkbox" name="confirm_production" value="1" required>
                <label class="form-check-label" for="sale-ewb-confirm">Submit this sale to the production GST portal.</label>
            </div>
        <?php } ?>
        <div class="d-flex flex-wrap gap-2">
            <?php if (!$invoice) { ?>
                <button class="btn btn-outline-secondary" type="button" data-sale-ewb-preview aria-controls="sale-ewb-preview-result">Preview MyGSTCafe JSON</button>
            <?php } ?>
            <button class="btn btn-success" type="submit"><?= $production ? 'Generate E-Way Bill' : 'Generate Sandbox E-Way Bill' ?></button>
        </div>
        <?php if (!$invoice) { ?>
            <section class="border rounded p-3 mt-3" id="sale-ewb-preview-result" data-sale-ewb-preview-result aria-labelledby="sale-ewb-preview-title" tabindex="-1" hidden>
                <h3 class="h6" id="sale-ewb-preview-title">MyGSTCafe request JSON</h3>
                <div class="alert alert-warning py-2" role="status" data-sale-ewb-preview-warning hidden></div>
                <pre class="mb-0 overflow-auto" style="max-height:22rem;" data-sale-ewb-preview-json></pre>
            </section>
        <?php } ?>
    </form>
<?php } ?>
