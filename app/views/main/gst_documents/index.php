<?php
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$environmentName = $environment === 'production' ? 'Production' : 'Sandbox';
$kindNames = ['IRN' => 'E-invoice', 'EWB' => 'E-way bill'];
$portalStatuses = ['NEW' => 'Awaiting registration', 'REGISTERED' => 'Registered', 'PART_A' => 'Part A slip', 'CANCELLED' => 'Cancelled', 'EXPIRED' => 'Expired', 'DISCARDED' => 'Discarded'];
$stateNames = ['READY' => 'Confirmed', 'SENDING' => 'In progress', 'REVIEW' => 'Needs review', 'REJECTED' => 'Rejected'];
$leaseCutoff = time() - GstDocumentStore::OPERATION_LEASE_SECONDS;
$displayedOperationState = function (array $record) use ($leaseCutoff) {
    $state = $record['OPERATION_STATE'];
    return $state === 'SENDING' && (int)$record['STARTED_AT'] <= $leaseCutoff ? 'REVIEW' : $state;
};
$registerTimezone = new DateTimeZone('Asia/Kolkata');
$registerTime = function ($value) use ($registerTimezone) {
    $timestamp = (int)$value;
    return $timestamp > 0 ? (new DateTimeImmutable('@' . $timestamp))->setTimezone($registerTimezone) : null;
};
$actionNames = ['generate_irn' => 'Generate IRN', 'generate_ewb' => 'Generate e-way bill', 'generate_linked' => 'Generate e-way bill by IRN', 'fetch_irn' => 'Refresh IRN', 'fetch_ewb' => 'Refresh e-way bill', 'cancel_irn' => 'Cancel IRN', 'cancel_ewb' => 'Cancel e-way bill', 'part_b' => 'Update Part B', 'update_transporter' => 'Update transporter', 'extend_validity' => 'Extend validity'];
$fieldMarkup = function ($action, $id = 0) use ($escape, $csrf) { ?>
    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="<?= $escape($action) ?>">
    <?php if ($id > 0) { ?><input type="hidden" name="id" value="<?= (int)$id ?>"><?php } ?>
<?php };
$postAction = $base . ($before ? '&before=' . (int)$before : '');
$documentUrl = function ($id) use ($base, $before) { return $base . '&id=' . (int)$id . ($before ? '&before=' . (int)$before : ''); };
$transportFields = function ($prefix, $linkedForm) { ?>
    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>-mode">Mode</label>
        <select class="form-select" id="<?= $prefix ?>-mode" name="TransMode">
            <?php if ($linkedForm) { ?><option value="">Part A only</option><?php } ?>
            <option value="1">Road</option><option value="2">Rail</option><option value="3">Air</option><option value="4">Ship</option>
        </select>
    </div>
    <?php if ($linkedForm) { ?>
        <div class="col-md-4"><label class="form-label" for="gst-distance">Distance (km)</label><input class="form-control" id="gst-distance" name="Distance" type="number" min="1" max="4000" required></div>
        <div class="col-md-4"><label class="form-label" for="gst-transporter">Transporter ID</label><input class="form-control text-uppercase" id="gst-transporter" name="TransId" maxlength="15"></div>
    <?php } ?>
    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>-vehicle">Road vehicle number</label><input class="form-control text-uppercase" id="<?= $prefix ?>-vehicle" name="VehNo" maxlength="20"></div>
    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>-vehicle-type">Vehicle type</label><select class="form-select" id="<?= $prefix ?>-vehicle-type" name="VehType"><option value="R">Regular</option><option value="O">Over-dimensional cargo</option></select></div>
    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>-transport-doc">Transport document number</label><input class="form-control" id="<?= $prefix ?>-transport-doc" name="TransDocNo" maxlength="15"></div>
    <div class="col-md-4"><label class="form-label" for="<?= $prefix ?>-transport-date">Transport document date</label><input class="form-control" id="<?= $prefix ?>-transport-date" name="TransDocDt" placeholder="DD/MM/YYYY" maxlength="10"></div>
<?php };
$canRetry = $selected && $canRunRecord && !isset($saleOnlyKinds[$selected['KIND']]) && $selected['STATUS'] === 'NEW' && $selected['OPERATION_STATE'] === 'REJECTED' && !$selected['LINKED_IRN_ID'] && empty($selected['SALE_ID']);
$formProviders = $canRetry ? [$selected['KIND'] => $selected['PROVIDER']] : $writableKinds;
$providerNames = ['mygstcafe' => 'MyGSTCafe', 'clear' => 'Clear'];
if (!$fragment) {
    require view_path . '/global/head.php';
?>
<div class="page-wrapper">
    <main class="content" id="gst-documents">
        <div class="alert alert-danger" id="gst-register-error" role="alert" tabindex="-1" hidden></div>
        <div id="gst-register-content">
<?php } ?>
        <div class="page-header">
            <div class="page-title"><h1 class="h4 mb-1">GST Document Register</h1><p class="text-muted mb-0">Generate and track GST e-invoices and e-way bills.</p></div>
            <nav class="btn-group" aria-label="GST environment">
                <a href="/gst_documents?environment=sandbox" class="btn <?= $environment === 'sandbox' ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $environment === 'sandbox' ? 'aria-current="page"' : '' ?>>Sandbox</a>
                <a href="/gst_documents?environment=production" class="btn <?= $environment === 'production' ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $environment === 'production' ? 'aria-current="page"' : '' ?>>Production</a>
            </nav>
        </div>

        <?php if ($loadError) { ?><div class="alert alert-danger" role="alert"><?= $escape($loadError) ?></div><?php } ?>
        <?php if ($flash) { ?><div class="alert <?= $flash['success'] ? 'alert-success' : 'alert-warning' ?>" role="status" data-gst-result><?= $escape($flash['message']) ?></div><?php } ?>

        <?php if (!$installed && !$loadError) { ?>
            <section class="card"><div class="card-body">
                <h2 class="h5">GST register update required</h2>
                <p>Ask your deployment administrator to run the GST register migration for this company.</p>
            </div></section>
        <?php } ?>

        <?php if ($installed) { ?>
            <div class="alert <?= $providers ? ($environment === 'production' ? 'alert-warning' : 'alert-info') : 'alert-secondary' ?>">
                <strong><?= $environmentName ?></strong><?= $gstin ? ' · GSTIN ' . $escape($gstin) : '' ?>
                <?php if ($environment === 'production' && $providers) { ?><span>· Submissions go to the live GST portals.</span><?php } ?>
                <?php if ($gstins && count($gstins) > 1) { ?>
                    <form method="get" action="/gst_documents" class="d-flex flex-wrap gap-2 align-items-center mt-2">
                        <input type="hidden" name="environment" value="<?= $escape($environment) ?>">
                        <label for="gst-register-gstin">Registration</label>
                        <select name="gstin" id="gst-register-gstin" class="form-select w-auto">
                            <?php foreach ($gstins as $option) { ?><option value="<?= $escape($option) ?>" <?= $option === $gstin ? 'selected' : '' ?>><?= $escape($option) ?></option><?php } ?>
                        </select>
                        <button class="btn btn-outline-secondary" type="submit">Open registration</button>
                    </form>
                <?php } ?>
                <?php foreach ($modules as $kind => $enabled) { if (!$enabled) { continue; } ?>
                    <div class="mt-1"><?= $escape($kindNames[$kind]) ?> · <?php if (isset($providers[$kind])) { ?><?= $escape($providerNames[$providers[$kind]]) ?><?php } else { ?><a href="/setting/gst_setup?service=<?= $kind === 'IRN' ? 'EINVOICE' : 'EWAYBILL' ?>">Configure a matching <?= $escape($environmentName) ?> profile</a><?php } ?></div>
                     <?php if (isset($saleOnlyKinds[$kind])) { ?>
                         <div class="text-muted">Submit from the saved Sales voucher</div>
                     <?php } elseif (isset($providers[$kind]) && !isset($writableKinds[$kind])) { ?>
                         <div class="text-muted">Submissions paused</div>
                     <?php } ?>
                <?php } ?>
            </div>

            <?php if ($formProviders) { ?>
                <details class="card" <?= $canRetry ? 'open' : '' ?>>
                    <summary class="card-header fw-semibold"><?= $canRetry ? 'Retry this GST document' : 'Submit GST document' ?></summary>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data" action="<?= $escape($postAction) ?>">
                            <?php $fieldMarkup('register', $canRetry ? $selected['ID'] : 0); ?>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label" for="gst-kind">Document workflow</label>
                                    <select class="form-select" id="gst-kind" name="kind">
                                        <?php foreach ($formProviders as $kind => $provider) { ?>
                                            <option value="<?= $escape($kind) ?>"><?= $kind === 'IRN' ? 'E-invoice' : 'Standalone e-way bill' ?> · <?= $escape($providerNames[$provider]) ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label" for="gst-payload-file">Upload document JSON</label>
                                    <input class="form-control" type="file" name="payload_file" id="gst-payload-file" accept=".json,application/json" aria-describedby="gst-file-help">
                                    <div id="gst-file-help" class="form-text">One file, up to 500 KB. The file takes precedence over pasted JSON.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="gst-payload">Document JSON</label>
                                    <textarea class="form-control font-monospace" name="payload" id="gst-payload" rows="8" spellcheck="false" aria-describedby="gst-format-help"><?= $canRetry ? $escape($selected['PAYLOAD']) : '' ?></textarea>
                                    <div class="form-text" id="gst-format-help">Paste one JSON document from your billing export.
                                        <?php if (isset($formProviders['IRN'])) { ?>Use the e-invoice 1.1 format for E-Invoices.<?php } ?>
                                        <?php if (isset($formProviders['EWB']) && $formProviders['EWB'] === 'mygstcafe') { ?>For standalone E-Way Bills, use MyGSTCafe JSON with <code>docType</code>, <code>docNo</code>, <code>docDate</code> and <code>itemList</code>.<?php } ?>
                                        <?php if (isset($formProviders['EWB']) && $formProviders['EWB'] === 'clear') { ?>Use the <a href="https://docs.cleartax.in/cleartax-docs/e-invoicing-api/e-invoicing-api-reference/cleartax-e-invoicing-apis-xml-schema/e-waybills-apis/bulk-generate-e-waybill-for-non-irn-documents" target="_blank" rel="noopener noreferrer">Clear standalone e-way bill schema</a>.<?php } ?>
                                        <?php if ($modules['EWB'] && $modules['IRN']) { ?>For a linked E-Way Bill, open the registered invoice below.<?php } ?>
                                    </div>
                                </div>
                                <?php if ($environment === 'production') { ?>
                                    <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="confirm_production" value="1" required> Submit this document to production</label></div>
                                <?php } ?>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-secondary" data-gst-check-payload hidden>Check payload</button>
                                    <button type="submit" class="btn btn-primary">Submit to <?= $escape($environmentName) ?></button>
                                </div>
                                <div class="col-12" data-gst-payload-result role="status" tabindex="-1" hidden>
                                    <div class="alert alert-info mb-0">
                                        <p class="mb-1" data-gst-payload-identity></p>
                                        <div>Local checks passed. Provider validation happens on submission.</div>
                                        <ul class="mt-2 mb-0" data-gst-payload-warnings hidden></ul>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </details>
            <?php } ?>

            <?php if ($selected) {
                $id = (int)$selected['ID'];
                $displayedStatus = GstDocumentService::displayedStatus($selected);
                $partA = $displayedStatus === 'PART_A';
                $active = $displayedStatus === 'REGISTERED';
                $pending = in_array($selected['OPERATION_STATE'], ['REVIEW', 'SENDING'], true);
                $displayedState = $displayedOperationState($selected);
                $relatedActive = $linked && (in_array($linked['STATUS'], ['REGISTERED', 'PART_A'], true) || in_array($linked['OPERATION_STATE'], ['REVIEW', 'SENDING'], true));
                $isIrn = $selected['KIND'] === 'IRN';
                $lookupByDocument = $isIrn ? GstDocumentService::canLookupIrnByDocument($selected, $lookupIrnByDocument) : GstDocumentService::canLookupEwayBillByDocument($selected);
                $lookupByIrn = !$isIrn && $selected['LINKED_IRN_ID'];
                $referenceOptional = $lookupByDocument || $lookupByIrn;
                $artifactQuery = '?environment=' . $environment . '&gstin=' . rawurlencode($gstin) . '&id=' . $id;
                $lastAction = $selected['LAST_ACTION'];
                $lastActionTime = $registerTime($selected['OPERATION_STATE'] === 'SENDING' ? $selected['STARTED_AT'] : $selected['UPDATED_AT']);
                $nextAction = '';
                if ($pending) {
                    if ($displayedState === 'SENDING') {
                        $nextAction = 'Wait for the request to finish.';
                    } else {
                        $nextAction = $canLookupRecord ? 'Refresh from the portal before retrying.' : 'Verify the result in the portal before retrying.';
                    }
                } elseif ($canRetry) {
                    $nextAction = 'Correct the rejected document and retry the submission.';
                }
                ?>
                <section class="card" aria-labelledby="gst-selected-title"><div class="card-body">
                    <h2 class="h5" id="gst-selected-title"><?= $escape($kindNames[$selected['KIND']]) ?> <?= $escape($selected['DOCUMENT_NUMBER']) ?></h2>
                    <dl class="row mb-2">
                        <dt class="col-md-3">Document</dt><dd class="col-md-9"><?= $escape($selected['DOCUMENT_TYPE']) ?> · <?= $escape($selected['DOCUMENT_DATE']) ?></dd>
                        <dt class="col-md-3">Portal status</dt><dd class="col-md-9"><?= $escape(isset($portalStatuses[$displayedStatus]) ? $portalStatuses[$displayedStatus] : $displayedStatus) ?></dd>
                        <dt class="col-md-3">Provider</dt><dd class="col-md-9"><?= $escape($providerNames[$selected['PROVIDER']]) ?></dd>
                        <dt class="col-md-3">Reference</dt><dd class="col-md-9 text-break"><?= $escape($selected['REFERENCE'] ?: '—') ?></dd>
                        <?php if ($lastAction !== '') { ?>
                            <dt class="col-md-3">Last action</dt><dd class="col-md-9">
                                <?= $escape(isset($actionNames[$lastAction]) ? $actionNames[$lastAction] : $lastAction) ?>
                                <?php if ($lastActionTime) { ?>· <time datetime="<?= $escape($lastActionTime->format(DATE_ATOM)) ?>"><?= $escape($lastActionTime->format('d M Y H:i')) ?> IST</time><?php } ?>
                            </dd>
                        <?php } ?>
                        <?php if ($nextAction !== '') { ?><dt class="col-md-3">Next action</dt><dd class="col-md-9"><?= $escape($nextAction) ?></dd><?php } ?>
                        <?php if (!empty($selected['SALE_ID'])) { ?><dt class="col-md-3">Sale</dt><dd class="col-md-9"><a href="/voucher/sale/<?= $escape($selected['SALE_ID']) ?>">Open sale invoice</a></dd><?php } ?>
                        <?php if ($selected['ACK_NUMBER']) { ?><dt class="col-md-3">Acknowledgement</dt><dd class="col-md-9"><?= $escape($selected['ACK_NUMBER']) ?></dd><?php } ?>
                        <?php if ($selected['ISSUED_AT']) { ?><dt class="col-md-3">Issued at</dt><dd class="col-md-9"><?= $escape($selected['ISSUED_AT']) ?></dd><?php } ?>
                        <?php if ($selected['CANCELLED_AT']) { ?><dt class="col-md-3">Cancelled at</dt><dd class="col-md-9"><?= $escape($selected['CANCELLED_AT']) ?></dd><?php } ?>
                        <?php if (!$isIrn && ($active || $selected['VALID_UNTIL'])) { ?><dt class="col-md-3">Valid until</dt><dd class="col-md-9"><?= $escape($selected['VALID_UNTIL'] ?: 'Refresh from the portal to check validity.') ?></dd><?php } ?>
                        <?php if ($linked) { ?><dt class="col-md-3">Related e-way bill</dt><dd class="col-md-9"><a href="<?= $escape($documentUrl($linked['ID'])) ?>"><?= $escape($linked['REFERENCE'] ?: 'Open e-way bill record') ?></a></dd><?php } ?>
                        <?php if (!$isIrn && $selected['LINKED_IRN_ID'] && $modules['IRN']) { ?><dt class="col-md-3">Linked invoice</dt><dd class="col-md-9"><a href="<?= $escape($documentUrl($selected['LINKED_IRN_ID'])) ?>">Open e-invoice</a></dd><?php } ?>
                    </dl>
                    <?php if ($partA) { ?><p class="alert alert-warning"><?= $pending ? 'Wait for confirmed validity before dispatch.' : 'Complete Part B to obtain a validity period before dispatch.' ?></p><?php } ?>
                    <?php if ($pending || $selected['OPERATION_STATE'] === 'REJECTED') {
                        $operationMessage = $selected['OPERATION_STATE'] === 'SENDING' ? '' : $selected['MESSAGE'];
                        ?>
                        <div class="alert alert-warning"><?= $escape($stateNames[$displayedState]) ?>.<?= $operationMessage ? ' ' . $escape($operationMessage) : '' ?></div>
                    <?php } ?>
                    <?php if ($isIrn && $active && ($selected['SIGNED_QR'] || $selected['SIGNED_INVOICE'])) { ?>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                             <?php if ($selected['SIGNED_QR']) { ?><a class="btn btn-outline-secondary" href="/gst_documents/invoice_registration<?= $escape($artifactQuery) ?>" target="_blank" rel="noopener">Print registration summary</a><?php } ?>
                            <?php if ($selected['SIGNED_INVOICE']) { ?><a class="btn btn-outline-secondary" href="/gst_documents/signed<?= $escape($artifactQuery) ?>">Download signed invoice</a><?php } ?>
                        </div>
                    <?php } ?>
                    <?php if ($active && $canDownloadPdf) { ?><p><a class="btn btn-outline-secondary" href="/gst_documents/ewb_pdf<?= $escape($artifactQuery) ?>">Download e-way bill PDF</a></p><?php } ?>
                    <?php if ($canLookupRecord && ($selected['REFERENCE'] || $pending)) { ?>
                        <form class="row g-2 align-items-end mb-3" method="post" action="<?= $escape($postAction) ?>">
                            <?php $fieldMarkup('refresh', $id); ?>
                            <?php if (!$selected['REFERENCE']) { ?>
                                <div class="col-md-7">
                                    <label class="form-label" for="gst-reference">Portal <?= $isIrn ? 'IRN' : 'e-way bill number' ?><?= $referenceOptional ? ' (optional)' : '' ?></label>
                                    <input class="form-control" id="gst-reference" name="reference" aria-describedby="gst-reference-help" spellcheck="false" autocomplete="off"
                                        <?= $isIrn ? 'pattern="[a-fA-F0-9]{64}" maxlength="64"' : 'inputmode="numeric" pattern="[1-9][0-9]{11}([0-9]{2})?" maxlength="14"' ?>
                                        <?= $referenceOptional ? '' : 'required' ?>>
                                </div>
                            <?php } ?>
                            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Refresh from portal</button></div>
                            <?php if (!$selected['REFERENCE']) { ?>
                                <div class="col-12 form-text" id="gst-reference-help">
                                    <?= $isIrn ? 'Enter the 64-character IRN from the portal.' : 'Enter the 12- or 14-digit e-way bill number from the portal.' ?>
                                    <?php if ($lookupByDocument) { ?>
                                        <?php if ($selected['DOCUMENT_TYPE'] === 'CHL') { ?>
                                            Leave blank to search by delivery challan <?= $escape($selected['DOCUMENT_NUMBER']) ?>.
                                        <?php } else { ?>
                                            Leave blank to search by document <?= $escape($selected['DOCUMENT_TYPE'] . ' ' . $selected['DOCUMENT_NUMBER']) ?>.
                                        <?php } ?>
                                    <?php } elseif ($lookupByIrn) { ?>
                                        Leave blank to look up by linked IRN.
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </form>
                    <?php } ?>
                    <?php if (($canRunRecord || $canLink) && ($active || $partA) && !$pending) { ?>
                        <?php if ($isIrn && $canLink && $selected['DOCUMENT_TYPE'] === 'INV' && $selected['HAS_GOODS'] && (!$linked || ($linked['STATUS'] === 'NEW' && $linked['OPERATION_STATE'] === 'REJECTED' && empty($linked['SALE_ID'])))) { ?>
                            <details class="border rounded p-3 mb-3"><summary class="fw-semibold">Generate e-way bill by IRN</summary>
                                <form class="row g-3 mt-1" method="post" action="<?= $escape($postAction) ?>">
                                    <?php $fieldMarkup('linked', $id); $transportFields('gst-linked', true); ?>
                                    <?php if ($environment === 'production') { ?>
                                        <div class="col-12"><label><input type="checkbox" class="form-check-input" name="confirm_production" value="1" required> Submit this e-way bill to production</label></div>
                                    <?php } ?>
                                    <div class="col-12"><button type="submit" class="btn btn-primary">Generate linked e-way bill</button></div>
                                </form>
                            </details>
                        <?php } ?>
                        <?php if ($canRunRecord && !$isIrn) { ?>
                            <details class="border rounded p-3 mb-3"><summary class="fw-semibold"><?= $partA ? 'Complete Part B' : 'Update Part B' ?></summary>
                                <form class="row g-3 mt-1" method="post" action="<?= $escape($postAction) ?>">
                                    <?php $fieldMarkup('part_b', $id); $transportFields('gst-part-b', false); ?>
                                    <div class="col-md-4"><label class="form-label" for="gst-from-place">Current place</label><input class="form-control" id="gst-from-place" name="FromPlace" minlength="2" maxlength="50" required></div>
                                    <div class="col-md-4"><label class="form-label" for="gst-from-state">Current state code</label><input class="form-control" id="gst-from-state" name="FromState" inputmode="numeric" pattern="[0-9]{2}" maxlength="2" required></div>
                                    <div class="col-md-4"><label class="form-label" for="gst-part-b-reason">Reason</label><select class="form-select" id="gst-part-b-reason" name="ReasonCode"><option value="FIRST_TIME">First update</option><option value="BREAKDOWN">Breakdown</option><option value="TRANSSHIPMENT">Transshipment</option><option value="OTHERS">Other</option></select></div>
                                    <div class="col-12"><label class="form-label" for="gst-part-b-remarks">Remarks</label><input class="form-control" id="gst-part-b-remarks" name="ReasonRemark" maxlength="50" required></div>
                                    <div class="col-12"><button type="submit" class="btn btn-primary">Submit Part B update</button></div>
                                </form>
                            </details>
                        <?php } ?>
                        <?php if ($canRunRecord && $active && !$relatedActive) { ?>
                            <details class="border rounded p-3 mb-3"><summary class="fw-semibold">Cancel <?= $isIrn ? 'IRN' : 'e-way bill' ?></summary>
                                <form class="row g-3 mt-1" method="post" action="<?= $escape($postAction) ?>">
                                    <?php $fieldMarkup('cancel', $id); ?>
                                    <div class="col-md-4"><label class="form-label" for="gst-cancel-reason">Reason</label><select class="form-select" id="gst-cancel-reason" name="reason"><option value="1">Duplicate</option><option value="2">Data entry mistake</option><option value="3">Order cancelled</option><option value="4">Other</option></select></div>
                                    <div class="col-md-8"><label class="form-label" for="gst-cancel-remarks">Remarks</label><input class="form-control" id="gst-cancel-remarks" name="remarks" minlength="3" maxlength="50" required></div>
                                    <div class="col-12"><button type="submit" class="btn btn-outline-danger">Submit cancellation</button></div>
                                </form>
                            </details>
                        <?php } ?>
                    <?php } ?>
                    <?php if ($canRunRecord && GstDocumentService::canUpdateTransporter($selected)) { ?>
                        <details class="border rounded p-3 mb-3"><summary class="fw-semibold">Update transporter</summary>
                            <form class="row g-3 mt-1" method="post" action="<?= $escape($postAction) ?>">
                                <?php $fieldMarkup('update_transporter', $id); ?>
                                <div class="col-md-6"><label class="form-label" for="gst-new-transporter">New transporter GSTIN or TRANSIN</label><input class="form-control text-uppercase" id="gst-new-transporter" name="TransporterId" pattern="[0-9]{2}[A-Za-z0-9]{13}" maxlength="15" required></div>
                                <?php if ($environment === 'production') { ?>
                                    <div class="col-12"><label><input type="checkbox" class="form-check-input" name="confirm_production" value="1" required> Update the transporter on the production portal</label></div>
                                <?php } ?>
                                <div class="col-12"><button class="btn btn-primary" type="submit">Submit transporter update</button></div>
                            </form>
                        </details>
                    <?php } ?>
                    <?php if ($canRunRecord && GstDocumentService::canExtendValidity($selected)) { ?>
                        <details class="border rounded p-3 mb-3"><summary class="fw-semibold">Extend validity</summary>
                            <form class="row g-3 mt-1" method="post" action="<?= $escape($postAction) ?>">
                                <?php $fieldMarkup('extend_validity', $id); ?>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-place">Current place</label><input class="form-control" id="gst-extension-place" name="FromPlace" minlength="2" maxlength="50" required></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-state">Current state code</label><input class="form-control" id="gst-extension-state" name="FromState" inputmode="numeric" pattern="[0-9]{2}" maxlength="2" required></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-pin">Current PIN</label><input class="form-control" id="gst-extension-pin" name="FromPincode" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" required></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-distance">Remaining distance (km)</label><input class="form-control" id="gst-extension-distance" name="RemainingDistance" type="number" min="0" max="4000" step="1" required></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-reason">Reason</label><select class="form-select" id="gst-extension-reason" name="ExtensionReason" required><option value="">Select a reason</option><?php foreach (GstDocumentService::extensionReasons() as $code => $reason) { ?><option value="<?= (int)$code ?>"><?= $escape($reason) ?></option><?php } ?></select></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-remarks">Remarks</label><input class="form-control" id="gst-extension-remarks" name="ExtensionRemarks" minlength="3" maxlength="100" required></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-mode">Current transport mode</label><select class="form-select" id="gst-extension-mode" name="TransMode" required><option value="">Select a mode</option><option value="1">Road</option><option value="2">Rail</option><option value="3">Air</option><option value="4">Ship</option><option value="5">Held in transit</option></select></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-vehicle">Road vehicle number</label><input class="form-control text-uppercase" id="gst-extension-vehicle" name="VehNo" maxlength="15"></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-doc">Transport document number</label><input class="form-control" id="gst-extension-doc" name="TransDocNo" maxlength="15"></div>
                                <div class="col-md-4"><label class="form-label" for="gst-extension-date">Transport document date</label><input class="form-control" id="gst-extension-date" name="TransDocDt" placeholder="DD/MM/YYYY" maxlength="10"></div>
                                <div class="col-md-8"><label class="form-label" for="gst-extension-transit">Holding location type (for transit)</label><select class="form-select" id="gst-extension-transit" name="TransitType"><option value="">Select location type</option><option value="R">Road</option><option value="W">Warehouse</option><option value="O">Other</option></select></div>
                                <?php foreach ([1, 2, 3] as $line) { ?>
                                    <div class="col-md-4"><label class="form-label" for="gst-extension-address-<?= $line ?>">Transit address line <?= $line ?></label><input class="form-control" id="gst-extension-address-<?= $line ?>" name="addressLine<?= $line ?>" maxlength="120"></div>
                                <?php } ?>
                                <?php if ($environment === 'production') { ?>
                                    <div class="col-12"><label><input type="checkbox" class="form-check-input" name="confirm_production" value="1" required> Request an extension on the production portal</label></div>
                                <?php } ?>
                                <div class="col-12"><button class="btn btn-primary" type="submit">Submit extension request</button></div>
                            </form>
                        </details>
                    <?php } elseif ($canRunRecord && !$isIrn && !$pending && $selected['PROVIDER'] === 'mygstcafe' && ($active || $displayedStatus === 'EXPIRED')) { ?>
                        <p class="text-muted">The extension window is 8 hours before to 8 hours after confirmed expiry.</p>
                    <?php } ?>
                    <?php if ($history) { ?>
                        <details><summary class="fw-semibold">Operation history</summary><ul class="list-group list-group-flush mt-1">
                            <?php foreach ($history as $event) { ?>
                                <li class="list-group-item px-0"><?= $escape(isset($actionNames[$event['ACTION']]) ? $actionNames[$event['ACTION']] : $event['ACTION']) ?> · <?= $escape(ucfirst(strtolower($event['OUTCOME']))) ?> · <?= $escape((new DateTimeImmutable('@' . (int)$event['CREATED_AT']))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y H:i')) ?> IST · User <?= (int)$event['ACTOR_ID'] ?><?= $event['MESSAGE'] ? ' · ' . $escape($event['MESSAGE']) : '' ?></li>
                            <?php } ?>
                        </ul></details>
                    <?php } ?>
                </div></section>
            <?php } ?>

            <?php if ($gstin) { ?>
                <section class="card" aria-labelledby="gst-document-list-title"><div class="card-body">
                    <h2 class="h5" id="gst-document-list-title">Documents</h2>
                    <?php
                    $activeStatus = isset($filters['status']) ? $filters['status'] : '';
                    $showValidity = $activeStatus === 'expiring';
                    $quickStatuses = ['' => 'All statuses', 'review' => 'Needs review', 'rejected' => 'Rejected'];
                    if ($modules['EWB']) {
                        $quickStatuses += ['part_a' => 'Part A slips', 'expiring' => 'Expiring within 24 hours'];
                    }
                    $filterHref = function (array $values) use ($filterAction) {
                        return $filterAction . ($values ? '&' . http_build_query($values, '', '&', PHP_QUERY_RFC3986) : '') . '#gst-document-list-title';
                    };
                    ?>
                    <?php if ($filterError !== '') { ?><p class="alert alert-warning" role="alert" data-gst-filter-error><?= $escape($filterError) ?></p><?php } ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <nav class="d-flex flex-wrap gap-2" aria-label="Filter documents by status">
                            <?php foreach ($quickStatuses as $value => $label) {
                                $statusFilters = $filters;
                                unset($statusFilters['status']);
                                if ($value !== '') {
                                    $statusFilters['status'] = $value;
                                }
                                if (in_array($value, ['part_a', 'expiring'], true) && isset($statusFilters['kind']) && $statusFilters['kind'] === 'IRN') {
                                    unset($statusFilters['kind']);
                                }
                                ?>
                                <a class="btn btn-sm <?= $value === $activeStatus ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $escape($filterHref($statusFilters)) ?>" <?= $value === $activeStatus ? 'aria-current="true"' : '' ?>><?= $escape($label) ?></a>
                            <?php } ?>
                        </nav>
                        <?php if ($filters || $filterError !== '') { ?><a href="<?= $escape($filterHref([])) ?>">Clear filters</a><?php } ?>
                    </div>
                    <form method="get" action="/gst_documents#gst-document-list-title" class="row g-2 align-items-start mb-3" role="search" aria-label="Search GST documents">
                        <input type="hidden" name="environment" value="<?= $escape($environment) ?>">
                        <input type="hidden" name="gstin" value="<?= $escape($gstin) ?>">
                        <?php if ($activeStatus !== '') { ?><input type="hidden" name="status" value="<?= $escape($activeStatus) ?>"><?php } ?>
                        <div class="col-sm-6 col-xl-2">
                            <label for="gst-filter-kind" class="form-label">Document type</label>
                            <select name="kind" id="gst-filter-kind" class="form-select">
                                <option value="">All types</option>
                                <?php foreach ($kindNames as $kind => $label) { if ($modules[$kind]) { ?>
                                    <option value="<?= $escape($kind) ?>" <?= isset($filters['kind']) && $filters['kind'] === $kind ? 'selected' : '' ?>><?= $escape($label) ?></option>
                                <?php } } ?>
                            </select>
                        </div>
                        <div class="col-sm-6 col-xl-2">
                            <label for="gst-filter-from" class="form-label">Document date from</label>
                            <input name="date_from" id="gst-filter-from" class="form-control" type="date" value="<?= $escape(isset($filters['date_from']) ? $filters['date_from'] : '') ?>">
                        </div>
                        <div class="col-sm-6 col-xl-2">
                            <label for="gst-filter-to" class="form-label">Document date to</label>
                            <input name="date_to" id="gst-filter-to" class="form-control" type="date" value="<?= $escape(isset($filters['date_to']) ? $filters['date_to'] : '') ?>">
                        </div>
                        <div class="col-sm-6 col-xl-4">
                            <label for="gst-filter-identifier" class="form-label">Exact identifier</label>
                            <input name="identifier" id="gst-filter-identifier" class="form-control" type="search" value="<?= $escape(isset($filters['identifier']) ? $filters['identifier'] : '') ?>" maxlength="64" spellcheck="false" autocomplete="off" aria-describedby="gst-filter-identifier-help">
                            <div id="gst-filter-identifier-help" class="form-text">Document number, IRN, or e-way bill number</div>
                        </div>
                        <div class="col-auto align-self-end mb-xl-4"><button class="btn btn-primary" type="submit">Apply filters</button></div>
                    </form>
                    <?php if (!$rows) { ?>
                        <p class="text-muted mb-0"><?= $filters ? 'No documents match these filters.' : 'No documents for this GSTIN and environment.' ?></p>
                    <?php } else { ?>
                        <div class="table-responsive"><table class="table align-middle">
                            <thead><tr>
                                <th scope="col">Document</th><th scope="col">Date</th><th scope="col">Workflow</th><th scope="col">Portal status</th>
                                <?php if ($showValidity) { ?><th scope="col">Valid until (IST)</th><?php } ?>
                                <th scope="col">Last operation</th>
                            </tr></thead>
                            <tbody><?php foreach ($rows as $row) {
                                $rowStatus = GstDocumentService::displayedStatus($row);
                                ?>
                                <tr>
                                    <td><a href="<?= $escape($documentUrl($row['ID'])) ?>"><?= $escape($row['DOCUMENT_NUMBER']) ?></a></td>
                                    <td><?= $escape($row['DOCUMENT_DATE']) ?></td>
                                    <td><?= $escape($kindNames[$row['KIND']]) ?></td>
                                    <td><?= $escape(isset($portalStatuses[$rowStatus]) ? $portalStatuses[$rowStatus] : $rowStatus) ?></td>
                                    <?php if ($showValidity) { $validUntil = $registerTime($row['VALID_UNTIL_AT']); ?>
                                        <td><?php if ($validUntil) { ?><time datetime="<?= $escape($validUntil->format(DATE_ATOM)) ?>"><?= $escape($validUntil->format('d M Y H:i')) ?></time><?php } else { ?>—<?php } ?></td>
                                    <?php } ?>
                                    <td><?= $escape($stateNames[$displayedOperationState($row)]) ?></td>
                                </tr>
                            <?php } ?></tbody>
                        </table></div>
                    <?php } ?>
                    <?php if ($next || $before) { ?>
                        <nav class="d-flex flex-wrap gap-2" aria-label="Document pages">
                            <?php if ($next) { ?><a class="btn btn-outline-secondary" href="<?= $escape($base . '&before=' . (int)$next . '#gst-document-list-title') ?>">Older documents</a><?php } ?>
                            <?php if ($before) { ?><a class="btn btn-outline-secondary" href="<?= $escape($base . '#gst-document-list-title') ?>">Latest documents</a><?php } ?>
                        </nav>
                    <?php } ?>
                </div></section>
            <?php } ?>
        <?php } ?>
<?php if (!$fragment) { ?>
        </div>
    </main>
    <dialog class="border-0 rounded p-3 shadow" id="gst-register-qr" aria-labelledby="gst-register-qr-title">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
            <h2 class="h6 mb-0" id="gst-register-qr-title">Signed E-Invoice QR</h2>
            <form method="dialog"><button type="submit" class="btn btn-outline-secondary btn-sm" autofocus>Close</button></form>
        </div>
        <img class="img-fluid" alt="Signed E-Invoice QR code">
    </dialog>
    <script src="/assets/js/gst-document-register.js" defer></script>
    <?php require view_path . '/global/company_footer.php'; ?>
</div>
<?php require view_path . '/global/footer.php'; } ?>
