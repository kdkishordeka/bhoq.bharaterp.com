<?php

require_once __DIR__ . '/../core/GstDocumentInput.php';
require_once __DIR__ . '/../core/GstDocumentGateway.php';
require_once __DIR__ . '/../core/GstDocumentStore.php';
require_once __DIR__ . '/../core/GstDocumentService.php';
require_once __DIR__ . '/../core/GstSetupProfiles.php';
require_once __DIR__ . '/../core/mygstcafe.php';
require_once __DIR__ . '/../core/GstDocumentMyGstCafeGateway.php';
require_once __DIR__ . '/../core/GstSaleEwayBill.php';
require_once __DIR__ . '/../core/GstSaleInvoice.php';
require_once __DIR__ . '/../core/GstDocumentMigrations.php';
require_once __DIR__ . '/../core/GstDocumentWritePolicy.php';

final class gst_documents {
    private $environment;
    private $gstin;
    private $token;
    private $company;
    private $modules;
    private $pdo;
    private $legacyGstin;
    private $includeLegacy;
    private $profiles = [];
    private $gstins = [];

    public function index() {
        $this->authenticate();
        header('Cache-Control: private, no-store');
        $csrf = $this->formToken();
        $flashKey = 'gst_documents_flash_' . $this->company;
        $environmentBase = '/gst_documents?environment=' . $this->environment;
        $fragment = $this->isAjax();
        header('Vary: X-Requested-With');
        $before = max(0, (int)GstDocumentInput::text($_GET, 'before'));
        $filters = [];
        $filterError = '';
        try {
            $filters = GstDocumentRegisterFilters::fromQuery($_GET);
        } catch (InvalidArgumentException $error) {
            $filterError = $error->getMessage();
            $before = 0;
        }
        $filterQuery = $filters ? '&' . http_build_query($filters, '', '&', PHP_QUERY_RFC3986) : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrf, GstDocumentInput::text($_POST, 'csrf'))) {
                $this->stop(403, 'The form has expired. Reload the GST register and try again.');
            }
            $actor = (int)Session::getUserId();
            $id = (int)GstDocumentInput::text($_POST, 'id');
            $flash = $this->handlePost($actor, $id);
            if (GstDocumentInput::text($_POST, 'action') === 'validate') {
                if (!$flash['success']) {
                    $this->stop(isset($flash['status']) ? $flash['status'] : 422, $flash['message']);
                }
                header('Content-Type: application/json; charset=utf-8');
                echo GstDocumentInput::encodeJson($flash['preview']);
                return;
            }
            if (!$fragment) {
                Session::init();
                $_SESSION[$flashKey][$this->environment] = $flash;
                header('Location: ' . $environmentBase . $this->gstinQuery() . $filterQuery . ($id > 0 ? '&id=' . $id : '') . ($before ? '&before=' . $before : ''), true, 303);
                return;
            }
            if (!$flash['success'] && empty($flash['recorded'])) {
                $this->stop(isset($flash['status']) ? $flash['status'] : 422, $flash['message']);
            }
        } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $id = (int)GstDocumentInput::text($_GET, 'id');
            $flash = null;
            if (!$fragment && isset($_SESSION[$flashKey][$this->environment])) {
                $flash = $_SESSION[$flashKey][$this->environment];
                unset($_SESSION[$flashKey][$this->environment]);
            }
        } else {
            $this->stop(405, 'Use GET or POST for this page.');
        }

        $environment = $this->environment;
        $modules = $this->modules;
        $providers = $writableKinds = $saleOnlyKinds = [];
        $lookupIrnByDocument = false;
        $canRunRecord = $canLookupRecord = $canLink = $canDownloadPdf = false;
        $rows = $history = [];
        $selected = $linked = null;
        $next = 0;
        $installed = false;
        $loadError = '';
        try {
            $store = $this->store();
            $installed = GstDocumentMigrations::isCurrent($this->pdo);
            if ($installed) {
                $this->loadScope($store, $id);
                $lookupIrnByDocument = $this->canLookupIrnByDocument();
                foreach ($modules as $kind => $enabled) {
                    if ($enabled && ($provider = $this->preferredProvider($kind))) {
                        $providers[$kind] = $provider;
                        if (GstDocumentWritePolicy::isCutover($this->company, $this->environment, $this->gstin, $kind)) {
                            $saleOnlyKinds[$kind] = true;
                        } elseif ($this->canWrite($kind)) {
                            $writableKinds[$kind] = $provider;
                        }
                    }
                }
            }
            if ($installed && $this->gstin !== '') {
                if ($filterError === '') {
                    $warehouseUser = !Session::isAdmin() && class_exists('settings') && settings::isGodownEnabled() ? (int)Session::getUserId() : 0;
                    $rows = $store->listDocuments($environment, $this->gstin, $before, array_keys(array_filter($modules)), $warehouseUser, $filters);
                }
                if (count($rows) === 26) {
                    array_pop($rows);
                    $next = end($rows)['ID'];
                }
                if ($id > 0) {
                    $selected = $store->find($environment, $this->gstin, $id);
                    if (!$selected || !$modules[$selected['KIND']]) {
                        $this->stop(404, 'Document not found for this GSTIN and environment.');
                    }
                    $this->requireLinkedSaleAccess($selected, 'CAN_VIEW');
                    $history = $store->history($id);
                    $provider = $selected['PROVIDER'];
                    $hasProvider = $this->hasProvider($selected['KIND'], $provider);
                    $canRunRecord = $hasProvider && $this->canWrite($selected['KIND']);
                    $canLookupRecord = $hasProvider || ($provider === 'mygstcafe' && $selected['LINKED_IRN_ID'] && !$selected['REFERENCE'] && $this->hasProvider('IRN', $provider));
                    $canDownloadPdf = $selected['KIND'] === 'EWB' && $provider === 'clear' && $hasProvider;
                    if ($selected['KIND'] === 'IRN' && $modules['EWB']) {
                        $linked = $store->related($selected, 'EWB');
                        if ($linked) {
                            $this->requireLinkedSaleAccess($linked, 'CAN_VIEW');
                        }
                        $canLink = $hasProvider && $this->hasProvider('EWB', $provider) && $this->canWrite('EWB');
                    }
                }
            }
            if ($installed && $id > 0 && !$selected) {
                $this->stop(404, 'Document not found for this GSTIN and environment.');
            }
        } catch (Exception $error) {
            $loadError = 'The GST register could not be loaded. Check the company database connection.';
        }
        $gstin = $this->gstin;
        $gstins = $this->gstins;
        $filterAction = $environmentBase . $this->gstinQuery();
        $base = $filterAction . $filterQuery;
        if ($fragment) {
            if ($loadError !== '') {
                $this->stop(503, $flash ? $flash['message'] . ' ' . $loadError : $loadError);
            }
            header('Content-Type: text/html; charset=utf-8');
            header('X-GST-Register-Url: ' . $base . ($selected ? '&id=' . (int)$selected['ID'] : '') . ($before ? '&before=' . $before : ''));
        }
        require view_path . '/main/gst_documents/index.php';
    }

    public function sale_eway_pin() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !$this->isAjax()) {
            $this->stop(405, 'Look up a PIN from the E-Way Bill panel.');
        }
        $this->authenticate();
        if (!$this->modules['EWB']) {
            $this->stop(403, 'Enable the E-Way Bill module for this company.');
        }
        session_write_close();

        try {
            $lookup = GstSaleEwayBill::lookupPin(GstDocumentInput::text($_GET, 'pin'));
        } catch (InvalidArgumentException $error) {
            $this->stop(422, $error->getMessage());
        } catch (RuntimeException $error) {
            $this->stop(503, $error->getMessage());
        }
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo GstDocumentInput::encodeJson($lookup);
    }

    public function sale_readiness() {
        $this->authenticate();
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        $id = GstDocumentInput::text($_GET, 'sale');
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->stop(405, 'Use GET to check a saved Sales voucher.');
        }
        if (!$this->includeLegacy || !preg_match('/^[1-9][0-9]{0,17}$/D', $id)) {
            $this->stop(404, 'Open a saved Sales voucher in a dedicated company database.');
        }

        $cards = [];
        $notice = '';
        $environment = $this->environment;
        try {
            $store = $this->store();
            $sale = $this->saleRows('SELECT * FROM ' . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND VCH_TYPE = 'SALE' AND CATEGORY = 'SALE' AND IS_ACTIVE = 1", [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$sale) {
                $this->stop(404, 'This saved Sales voucher could not be found.');
            }
            $this->requireSaleAccess($sale, 'CAN_VIEW');
            if (!GstDocumentMigrations::isCurrent($this->pdo)) {
                $notice = 'Run the GST register deployment migration to check voucher eligibility.';
            } else {
                $this->loadScope($store, 0);
                $this->selectSaleEwayGstin();
                $ewayGstin = $this->gstin ?: $this->legacyGstin;
                list($items, $buyer, $units) = $this->saleDetails($sale);
                foreach (array_keys(array_filter($this->modules)) as $kind) {
                    $this->gstin = $kind === 'IRN' ? $this->legacyGstin : $ewayGstin;
                    $cards[] = $this->saleDocumentReadiness($store, $sale, $items, $buyer, $units, $kind);
                }
            }
        } catch (Exception $error) {
            error_log('GST Sales eligibility read failed: ' . get_class($error));
            $this->stop(503, 'GST eligibility could not be checked. Try again.');
        }
        $fragment = $this->isAjax();
        header('Content-Type: text/html; charset=utf-8');
        header('X-GST-Sale-Readiness: 1');
        require view_path . '/main/gst_documents/sale_readiness.php';
    }

    private function saleDocumentReadiness(GstDocumentStore $store, array $sale, array $items, array $buyer, array $units, $kind) {
        $id = (string)$sale['ID'];
        $isInvoice = $kind === 'IRN';
        $label = $isInvoice ? 'E-invoice' : 'E-way bill';
        $production = $this->environment === 'production';
        $register = '/gst_documents?environment=' . $this->environment;
        $record = $store->saleDocument($this->environment, $kind, $id);
        $identity = $this->gstin !== '' && !empty($sale['LONGDATE']) ? GstSaleEwayBill::identity($sale, $this->environment, $this->gstin) : null;
        if (!$record && $identity) {
            $record = $store->related($identity, $kind);
        }
        if ($record && !$this->belongsToSale($record, $id)) {
            return $this->readinessCard($label, 'Review in register', ['A GST record already uses this voucher identity.'], $register, 'Open GST register');
        }
        if ($record && ($record['STATUS'] !== 'NEW' || $record['OPERATION_STATE'] !== 'REJECTED')) {
            return $this->existingSaleReadiness($record, $label, $register);
        }
        if ($record && (!$identity || $record['GSTIN'] !== $identity['GSTIN'] || $record['DOCUMENT_DATE'] !== $identity['DOCUMENT_DATE'] ||
                $record['DOCUMENT_KEY'] !== $identity['DOCUMENT_KEY'] || $record['PROVIDER'] !== 'mygstcafe')) {
            return $this->readinessCard($label, 'Review in register', ['The prior submission uses a different voucher date, number, GSTIN, or provider.'],
                $register . '&id=' . (int)$record['ID'], 'Open GST record');
        }
        if ($production) {
            $reference = GstDocumentInput::text($sale, $isInvoice ? 'IRN_NO' : 'EWAY_BILL_NO');
            if ($reference === '') {
                $reference = $isInvoice ? (string)$store->legacySaleIrn($id) : GstDocumentInput::text($store->legacySaleBill($id), 'EWAY_BILL_NO');
            }
            if ($reference !== '' && ($isInvoice || $reference !== '0')) {
                $valid = $isInvoice ? preg_match('/^[0-9a-f]{64}$/Di', $reference) : GstDocumentInput::isEwayBillNumber($reference);
                return $this->readinessCard($label, 'Saved on voucher', ['Check this reference in the GST register before issuing again.'],
                    $register, 'Open GST register', $valid ? $reference : '');
            }
        }

        $canWrite = $this->canWrite($kind);
        $hasProfile = $this->hasProvider($kind, 'mygstcafe');
        $saleUrl = $isInvoice ? '/gst_documents/sale_einvoice?environment=' . $this->environment . '&sale=' . $id
            : '/voucher/sale/' . $id . '?eway_bill=1&environment=' . $this->environment;
        $open = $isInvoice ? 'Review e-invoice' : 'Open E-Way Bill panel';
        $supported = true;
        $issues = [];
        if ($isInvoice) {
            $check = GstSaleInvoice::readiness($sale, $items, $buyer, $this->saleSeller(), $this->gstin, $units);
            $issues = $check['issues'];
            $supported = $check['supported'];
        } else {
            $invoice = $identity ? $store->related($identity, 'IRN') : null;
            if (!$invoice && $production && GstDocumentInput::text($sale, 'IRN_NO') === '' && $store->legacySaleIrn($id)) {
                return $this->readinessCard($label, 'Review in register', ['Reconcile the saved legacy IRN before generating its linked E-Way Bill.'],
                    $register, 'Open GST register');
            }
            if (($invoice && !$this->belongsToSale($invoice, $id)) || ($identity && ($issue = $this->linkedEwayIssue($sale, $identity, $invoice)))) {
                return $this->readinessCard($label, 'Review in register', [$issue ?? 'A related IRN already uses this voucher identity.'], $register, 'Open GST register');
            }
            $buyerGstin = $this->saleBuyerGstin($sale, $buyer);
            if ($invoice && !GstSaleEwayBill::matchesInvoice($invoice, $sale, $buyerGstin, $items)) {
                return $this->readinessCard($label, 'Review in register', ['Check the saved buyer GSTIN, invoice total and goods HSN codes against the registered E-Invoice.'],
                    $register . '&id=' . (int)$invoice['ID'], 'Open registered e-invoice');
            }
            if ($items && count(array_filter($items, function ($item) {
                $hsn = GstDocumentInput::text($item, 'HSN_CODE');
                return GstDocumentInput::isHsn($hsn) && substr($hsn, 0, 2) === '99';
            })) === count($items)) {
                return $this->readinessCard($label, 'Outside the Sales issuance workflow', ['This saved voucher contains service lines only.'], $register, 'Open GST register');
            }
            if (!$identity) {
                $issues[] = empty($sale['LONGDATE']) ? 'Save the voucher date.' : 'Set up a seller GSTIN for E-Way Bill.';
            }
            $fields = $this->saleFields($sale, $buyer, $buyerGstin);
            if ($record && $identity && !$invoice) {
                $fields = GstSaleEwayBill::retryFields($fields, GstSaleEwayBill::rejectedAttempt($record, $identity, $id, $buyerGstin));
            }
            $issues = array_merge($issues, GstSaleEwayBill::readiness($sale, $items, $units, $identity ?: [], $fields,
                Session::getCompanyName(), $buyerGstin, $this->saleBuyerName($sale, $buyer), (bool)$invoice));
            if ($invoice) {
                $label = 'E-way bill by IRN';
            }
        }
        if (!$supported) {
            return $this->readinessCard($label, 'Outside the Sales issuance workflow', $issues, $register, 'Open GST register');
        }
        if (!$canWrite) {
            return $this->readinessCard($label, 'Submissions paused', $issues, $register, 'Open GST register');
        }
        if (!$hasProfile) {
            array_unshift($issues, 'Configure a matching MyGSTCafe profile for this environment.');
            return $this->readinessCard($label, 'GST Setup needed', $issues, '/setting/gst_setup?service=' . ($isInvoice ? 'EINVOICE' : 'EWAYBILL'), 'Open GST Setup');
        }
        if ($isInvoice && !GstDocumentWritePolicy::isCutover($this->company, $this->environment, $this->gstin, 'IRN')) {
            array_unshift($issues, 'Enable the managed e-invoice workflow for this GSTIN to submit from Sales.');
            return $this->readinessCard($label, 'Sales issuance unavailable', $issues, $register, 'Open GST register');
        }
        return $this->readinessCard($label, $issues ? 'Details needed' : 'Ready for review', $issues, $saleUrl, $open);
    }

    private function belongsToSale(array $record, $saleId) {
        return empty($record['SALE_ID']) || (string)$record['SALE_ID'] === (string)$saleId;
    }

    private function existingSaleReadiness(array $record, $label, $register) {
        $status = GstDocumentService::displayedStatus($record);
        $statuses = ['REGISTERED' => 'Registered', 'PART_A' => 'Part A slip', 'EXPIRED' => 'Expired', 'CANCELLED' => 'Cancelled',
            'NEW' => 'Awaiting registration', 'DISCARDED' => 'Discarded'];
        $state = $statuses[$status] ?? 'Review in register';
        $issues = [];
        if ($record['OPERATION_STATE'] === 'REVIEW' || ($record['OPERATION_STATE'] === 'SENDING' && (int)$record['STARTED_AT'] <= time() - GstDocumentStore::OPERATION_LEASE_SECONDS)) {
            $issues[] = 'Verify the pending operation in the GST register.';
            $state = $status === 'NEW' ? 'Needs review' : $state . ' · Needs review';
        } elseif ($record['OPERATION_STATE'] === 'SENDING') {
            $state .= ' · Request in progress';
        } elseif ($status === 'PART_A') {
            $issues[] = 'Complete Part B and confirm validity before dispatch.';
        } elseif ($record['OPERATION_STATE'] === 'REJECTED') {
            $issues[] = 'Review the rejected operation in the GST register.';
        }
        $card = $this->readinessCard($label, $state, $issues, $register . '&gstin=' . rawurlencode($record['GSTIN']) . '&id=' . (int)$record['ID'],
            'Open GST record', GstDocumentInput::text($record, 'REFERENCE'));
        $card['gstin'] = $record['GSTIN'];
        return $card;
    }

    private function readinessCard($label, $state, array $issues, $url, $link, $reference = '') {
        return ['label' => $label, 'state' => $state, 'gstin' => $this->gstin, 'issues' => array_values(array_unique($issues)),
            'url' => $url, 'link' => $link, 'reference' => $reference];
    }

    public function sale_eway_bill() {
        $this->authenticate();
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        $method = $_SERVER['REQUEST_METHOD'];
        if (!$this->isAjax() || !in_array($method, ['GET', 'POST'], true)) {
            $this->stop(405, 'Open the E-Way Bill panel from a saved sale.');
        }
        if (!$this->modules['EWB']) {
            $this->stop(403, 'Enable the E-Way Bill module for this company.');
        }
        if (!$this->includeLegacy) {
            $this->stop(403, 'Generating from sales requires a dedicated company database.');
        }
        $csrf = $this->formToken();
        $id = GstDocumentInput::text($_GET, 'sale');
        if (!preg_match('/^[1-9][0-9]{0,17}$/D', $id)) {
            $this->stop(400, 'Save the sale before opening E-Way Bill.');
        }
        $production = $this->environment === 'production';
        $route = '/gst_documents/sale_eway_bill?sale=' . rawurlencode($id);
        $base = '/gst_documents?environment=' . $this->environment;
        $isPost = $method === 'POST';
        if ($isPost && !hash_equals($csrf, GstDocumentInput::text($_POST, 'csrf'))) {
            $this->stop(403, 'The form has expired. Reopen the E-Way Bill panel.');
        }
        $action = $isPost ? GstDocumentInput::text($_POST, 'action') : '';
        if ($isPost && !in_array($action, ['generate', 'preview'], true)) {
            $this->stop(422, 'Choose an E-Way Bill action.');
        }
        $preview = $action === 'preview';
        $errorMessage = '';
        $lines = $saleIssues = [];
        $retryAttempt = [];
        $workflowReady = false;
        try {
            $store = $this->store();
            if ($isPost && !$preview && $production && GstDocumentWritePolicy::legacyRestricted($this->company, 'EWB', 'production')) {
                $store->lockSale($id);
            }
            $sale = $this->saleRows("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND VCH_TYPE = 'SALE' AND IS_ACTIVE = 1", [$id])->fetch(PDO::FETCH_ASSOC);
            if (!$sale) {
                $this->stop(404, 'This active sale could not be found.');
            }
            $this->requireSaleAccess($sale, $isPost && !$preview ? 'CAN_BILL' : 'CAN_VIEW');
            $registerReady = GstDocumentMigrations::isCurrent($this->pdo);
            $canGenerate = $registerReady;
            $legacyNumber = $production ? GstDocumentInput::text($sale, 'EWAY_BILL_NO') : '';
            if ($production && !$legacyNumber && ($legacy = $store->legacySaleBill($id))) {
                $sale = array_replace($sale, $legacy);
                $legacyNumber = GstDocumentInput::text($legacy, 'EWAY_BILL_NO');
            }
            $choices = [];
            $bill = $invoice = null;
            $fields = [];
            if ($canGenerate) {
                $this->loadScope($store, 0);
                $choices = $this->selectSaleEwayGstin();
                $canGenerate = $this->hasProvider('EWB', 'mygstcafe');
                if (!$preview && !$this->canWrite('EWB')) {
                    $errorMessage = 'E-Way Bill submissions are paused for this GSTIN.';
                    $canGenerate = false;
                }
                $bill = $store->saleBill($this->environment, $id);
                if (!$bill && $this->gstin !== '' && !$legacyNumber) {
                    $identity = GstSaleEwayBill::identity($sale, $this->environment, $this->gstin);
                    $bill = $store->related($identity, 'EWB');
                    $invoice = $store->related($identity, 'IRN');
                }
            } else {
                $errorMessage = 'Run the GST register deployment migration before generating from a sale.';
            }

            $retry = $bill && $bill['STATUS'] === 'NEW' && $bill['OPERATION_STATE'] === 'REJECTED' &&
                $bill['GSTIN'] === $this->gstin && $bill['PROVIDER'] === 'mygstcafe' &&
                (!$bill['SALE_ID'] || (string)$bill['SALE_ID'] === $id);
            if ($retry && !isset($identity)) {
                $identity = GstSaleEwayBill::identity($sale, $this->environment, $this->gstin);
                $invoice = $store->related($identity, 'IRN');
            }
            $canGenerate = $canGenerate && (!$bill || ($retry && $bill['DOCUMENT_KEY'] === $identity['DOCUMENT_KEY'] &&
                $bill['DOCUMENT_DATE'] === $identity['DOCUMENT_DATE']));
            if (!$bill && !$legacyNumber && $errorMessage === '' && !$canGenerate) {
                $errorMessage = 'Add an E-Way Bill profile for this environment in GST Setup.';
            }
            if ($canGenerate && !$legacyNumber) {
                $errorMessage = $this->linkedEwayIssue($sale, $identity, $invoice);
            }
            $canGenerate = $canGenerate && !$legacyNumber && $errorMessage === '';
            if ($isPost && !$canGenerate) {
                $this->stop(409, $errorMessage ?: 'This sale already has an E-Way Bill record. Reopen the panel to check its status.');
            }
            if ($canGenerate) {
                list($rows, $buyer, $units) = $this->saleDetails($sale, !$invoice);
                $buyerGstin = $this->saleBuyerGstin($sale, $buyer);
                $buyerName = $this->saleBuyerName($sale, $buyer);
                $sellerName = Session::getCompanyName();
                list($lines, $saleIssues) = GstSaleEwayBill::review($sale, $rows, $units, $sellerName, $buyerGstin, $buyerName, (bool)$invoice);
                if ($invoice && !GstSaleEwayBill::matchesInvoice($invoice, $sale, $buyerGstin, $rows)) {
                    $errorMessage = 'Check the saved buyer GSTIN, invoice total and goods HSN codes against the registered E-Invoice.';
                    $canGenerate = false;
                    if ($isPost) {
                        $this->stop(409, $errorMessage);
                    }
                }
                $workflowReady = !$saleIssues && $errorMessage === '';
                $canGenerate = $workflowReady;
                $revision = hash('sha256', serialize([$sale, $rows, $buyer, $units, $invoice ? $invoice['REFERENCE'] : null, $this->environment, $this->gstin]));
                $fields = $this->saleFields($sale, $buyer, $buyerGstin);
                $savedBuyerSez = !$invoice && GstSaleEwayBill::isSezSale($sale);
                $fields['buyerSez'] = $savedBuyerSez ? '1' : '';
                if (!$invoice && $retry) {
                    $retryAttempt = GstSaleEwayBill::rejectedAttempt($bill, $identity, $id, $buyerGstin);
                    $fields = GstSaleEwayBill::retryFields($fields, $retryAttempt);
                }
                if ($isPost) {
                    if (!hash_equals($revision, GstDocumentInput::text($_POST, 'revision'))) {
                        throw new DomainException('The sale or its GST records changed. Reopen the panel and review the saved details.');
                    }
                    if ($action === 'generate' && $production && GstDocumentInput::text($_POST, 'confirm_production') !== '1') {
                        throw new InvalidArgumentException('Confirm that the E-Way Bill should be sent to the production portal.');
                    }
                    if ($saleIssues) {
                        throw new InvalidArgumentException($saleIssues[0]);
                    }
                    if ($preview && $invoice) {
                        throw new InvalidArgumentException('The MyGSTCafe invoice JSON preview is available for standalone e-way bills.');
                    }
                    if (!$invoice) {
                        $payload = GstSaleEwayBill::payload($sale, $rows, $units, $identity, $_POST, $sellerName, $buyerGstin, $buyerName);
                        $warning = '';
                        try {
                            GstSaleEwayBill::validateRetry($retryAttempt, $payload);
                        } catch (InvalidArgumentException $error) {
                            if (!$preview) {
                                throw $error;
                            }
                            $warning = $error->getMessage();
                        }
                        if ($preview) {
                            header('Content-Type: application/json; charset=utf-8');
                            header('X-GST-Sale-Eway-Bill-Preview: 1');
                            echo GstDocumentInput::encodeJson(['payload' => $payload, 'warning' => $warning]);
                            return;
                        }
                    }
                    $service = $this->documentService($store, (int)Session::getUserId(), $invoice ? 'IRN' : 'EWB', 'mygstcafe');
                    $recordId = $invoice ? $service->generateLinked($invoice['ID'], $_POST, $id) : $service->register('EWB', GstDocumentInput::encodeJson($payload), $id);
                    $bill = $store->find($this->environment, $this->gstin, $recordId);
                    $canGenerate = $bill['STATUS'] === 'NEW' && $bill['OPERATION_STATE'] === 'REJECTED';
                    if ($canGenerate) {
                        foreach ($fields as $key => $value) {
                            $fields[$key] = GstDocumentInput::text($_POST, $key);
                        }
                        if (!$invoice) {
                            $retryAttempt = GstSaleEwayBill::rejectedAttempt($bill, $identity, $id, $buyerGstin);
                            $fields = GstSaleEwayBill::retryFields($fields, $retryAttempt);
                        }
                    }
                }
            }
        } catch (InvalidArgumentException $error) {
            $this->stop(422, $error->getMessage());
        } catch (DomainException $error) {
            $this->stop(409, $error->getMessage());
        } catch (Exception $error) {
            error_log('GST sale E-Way Bill operation failed: ' . get_class($error));
            if ($preview) {
                $this->stop(503, 'The MyGSTCafe JSON preview could not be loaded. Reopen the E-Way Bill panel and try again.');
            }
            $this->stop(503, $isPost ? 'The result could not be loaded. Reopen the E-Way Bill panel to check the status before retrying.' : 'The E-Way Bill panel could not be loaded. Check the company database and GST Register.');
        }
        $gstin = $this->gstin;
        header('Content-Type: text/html; charset=utf-8');
        header('X-GST-Sale-Eway-Bill: 1');
        require view_path . '/main/gst_documents/sale_eway_bill.php';
    }

    public function sale_einvoice() {
        $this->authenticate();
        $this->requireKind('IRN');
        header('Cache-Control: private, no-store');
        $method = $_SERVER['REQUEST_METHOD'];
        $saleId = GstDocumentInput::text($_GET, 'sale');
        if (!$this->includeLegacy || !preg_match('/^[1-9][0-9]{0,17}$/D', $saleId)) {
            $this->stop(404, 'Open a finalized sale in a dedicated company database.');
        }
        if (!in_array($method, ['GET', 'POST'], true)) {
            $this->stop(405, 'Use GET or POST for this page.');
        }
        $csrf = $this->formToken();
        if ($method === 'POST' && !hash_equals($csrf, GstDocumentInput::text($_POST, 'csrf'))) {
            $this->stop(403, 'The form has expired. Reopen E-Invoice from the saved sale.');
        }
        $environment = $this->environment;
        $route = '/gst_documents/sale_einvoice?environment=' . $environment . '&sale=' . rawurlencode($saleId);
        $register = '/gst_documents?environment=' . $environment;
        $payload = null;
        $message = '';
        try {
            $store = $this->store();
            if (!GstDocumentMigrations::isCurrent($this->pdo)) {
                throw new DomainException('Run the GST register deployment migration before issuing from Sales.');
            }
            $this->loadScope($store, 0);
            if ($this->gstin !== $this->legacyGstin || !$this->hasProvider('IRN', 'mygstcafe') ||
                !GstDocumentWritePolicy::isCutover($this->company, $environment, $this->gstin, 'IRN')) {
                throw new DomainException('Sales e-invoice issuance is unavailable for this company GSTIN and environment. Existing records remain available in the register.');
            }
            if ($method === 'POST' && $environment === 'production') {
                $store->lockSale($saleId);
            }
            $sale = $this->saleRows('SELECT * FROM ' . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND VCH_TYPE = 'SALE' AND CATEGORY = 'SALE' AND IS_ACTIVE = 1", [$saleId])->fetch(PDO::FETCH_ASSOC);
            if (!$sale) {
                $this->stop(404, 'This finalized sale could not be found.');
            }
            $this->requireSaleAccess($sale, $method === 'POST' ? 'CAN_BILL' : 'CAN_VIEW');
            $register .= $this->gstinQuery();
            $identity = GstSaleEwayBill::identity($sale, $environment, $this->gstin);
            $current = $store->saleDocument($environment, 'IRN', $saleId) ?: $store->related($identity, 'IRN');
            if ($current && ($current['STATUS'] !== 'NEW' || $current['OPERATION_STATE'] !== 'REJECTED')) {
                header('Location: ' . $register . '&id=' . (int)$current['ID'], true, 303);
                return;
            }
            if ($environment === 'production' && (GstDocumentInput::text($sale, 'IRN_NO') !== '' || $store->legacySaleIrn($saleId))) {
                throw new DomainException('A legacy IRN exists for this sale. Reconcile it into the register before continuing.');
            }
            list($items, $buyer, $units) = $this->saleDetails($sale);
            $payload = GstSaleInvoice::payload($sale, $items, $buyer, $this->saleSeller(), $this->gstin, $units);
            $json = GstDocumentInput::encodeJson($payload);
            GstDocumentInput::fromJson($json, 'IRN', $this->gstin, new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata')), 'mygstcafe');
            $revision = hash('sha256', $json);
            if ($method === 'POST') {
                if (!hash_equals($revision, GstDocumentInput::text($_POST, 'revision'))) {
                    throw new DomainException('The saved sale changed. Reopen the e-invoice review to check the latest amounts.');
                }
                if ($environment === 'production' && GstDocumentInput::text($_POST, 'confirm_production') !== '1') {
                    throw new InvalidArgumentException('Confirm production submission before generating the IRN.');
                }
                $service = $this->documentService($store, (int)Session::getUserId(), 'IRN', 'mygstcafe');
                $recordId = $service->register('IRN', $json, $saleId);
                header('Location: ' . $register . '&id=' . $recordId, true, 303);
                return;
            }
            if ($current) {
                $message = $current['MESSAGE'];
            }
        } catch (InvalidArgumentException $error) {
            $payload = null;
            $message = $error->getMessage();
        } catch (DomainException $error) {
            $payload = null;
            $message = $error->getMessage();
        } catch (Exception $error) {
            error_log('GST sale e-invoice failed: ' . get_class($error));
            $this->stop(503, 'The operation could not be recorded. Check the register before retrying.');
        }
        require view_path . '/main/gst_documents/sale_einvoice.php';
    }

    private function requireSaleAccess(array $sale, $action) {
        if (!Session::isAdmin() && !AccessGuard::canUserAccessGodown((int)Session::getUserId(), (int)($sale['GODOWN_ID'] ?? 0), $action, null, true)) {
            $this->stop(403, 'You do not have access to the warehouse on this sale.');
        }
    }

    private function requireLinkedSaleAccess(array $record, $action) {
        if (!empty($record['SALE_ID'])) {
            $sale = $this->saleRows('SELECT GODOWN_ID FROM ' . tableName::T_INV_VOUCHER_MASTER . ' WHERE ID = ? AND VCH_TYPE = ?', [$record['SALE_ID'], 'SALE'])->fetch(PDO::FETCH_ASSOC);
            if (!$sale) {
                $this->stop(404, 'The sale linked to this GST document could not be found.');
            }
            $this->requireSaleAccess($sale, $action);
        }
    }

    private function saleRows($sql, array $parameters) {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);
        return $query;
    }

    private function saleDetails(array $sale, $includeUnits = true) {
        $items = $this->saleRows('SELECT * FROM ' . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND (MODULE_TYPE = 'SALE' OR VCH_TYPE = 'SALE') AND IS_ACTIVE = 1 ORDER BY ID", [$sale['ID']])->fetchAll(PDO::FETCH_ASSOC);
        $buyer = !empty($sale['LEDGER_ID']) ? $this->saleRows('SELECT * FROM VIEW_LEDGER_LIST WHERE ID = ? LIMIT 1', [$sale['LEDGER_ID']])->fetch(PDO::FETCH_ASSOC) : [];
        $units = $includeUnits && $items ? $this->saleRows('SELECT UPPER(UNIT), UPPER(GST_UNIT_NAME) FROM ' . tableName::T_INVENTORY_UNITS .
            " WHERE IS_ACTIVE = 1 AND GST_UNIT_NAME <> '' ORDER BY ID", [])->fetchAll(PDO::FETCH_KEY_PAIR) : [];
        return [$items, $buyer ?: [], $units];
    }

    private function saleSeller() {
        $company = Session::getArr(Session::COMPANY_DETAIL);
        return ['LglNm' => Session::getCompanyName(), 'Addr1' => Session::getCompanyAddress(),
            'Loc' => GstDocumentInput::text($company, 'CITY'), 'Pin' => GstDocumentInput::text($company, 'ZIP')];
    }

    private function saleBuyerGstin(array $sale, array $buyer) {
        return strtoupper(GstDocumentInput::text($sale, 'BUYER_GSTN') ?: GstDocumentInput::text($buyer, 'GSTN') ?: 'URP');
    }

    private function saleBuyerName(array $sale, array $buyer) {
        return GstDocumentInput::text($sale, 'BUYER_NAME') ?: GstDocumentInput::text($sale, 'LEDGER_NAME') ?: GstDocumentInput::text($buyer, 'LEDGER_NAME');
    }

    private function selectSaleEwayGstin() {
        $choices = [];
        foreach ($this->profiles as $gstin => $workflows) {
            if (!empty($workflows['EWB'])) {
                $choices[] = $gstin;
            }
        }
        if (GstDocumentInput::text($_GET, 'gstin') === '' && !in_array($this->gstin, $choices, true)) {
            $this->gstin = $choices ? $choices[0] : '';
        }
        return $choices;
    }

    private function linkedEwayIssue(array $sale, array $identity, $invoice) {
        $savedIrn = $this->environment === 'production' ? GstDocumentInput::text($sale, 'IRN_NO') : '';
        if (!$invoice) {
            return $savedIrn ? 'This sale already has an IRN. Open its E-Invoice in the GST Document Register and generate the linked E-Way Bill.' : '';
        }
        if ($invoice['DOCUMENT_DATE'] !== $identity['DOCUMENT_DATE'] || ($savedIrn && strcasecmp($savedIrn, (string)$invoice['REFERENCE']) !== 0)) {
            return 'The GST register invoice and the sale have different dates or IRNs. Review the invoice in the register.';
        }
        if (!$this->modules['IRN'] || !$this->hasProvider('IRN', 'mygstcafe') || $invoice['PROVIDER'] !== 'mygstcafe' || $invoice['STATUS'] !== 'REGISTERED' ||
            $invoice['OPERATION_STATE'] !== 'READY' || !(int)$invoice['HAS_GOODS']) {
            return 'Resolve the matching goods E-Invoice in the register before generating its E-Way Bill.';
        }
        return '';
    }

    private function saleFields(array $sale, array $buyer, $buyerGstin) {
        $company = Session::getArr(Session::COMPANY_DETAIL);
        $read = function ($key) use ($sale) { return GstDocumentInput::text($sale, $key); };
        $billingState = $buyerGstin === 'URP' ? ($read('BUYER_STATE_CODE') ?: GstDocumentInput::text($buyer, 'STATE_CODE')) : substr($buyerGstin, 0, 2);
        if ((int)$billingState < 1 || (int)$billingState > 38) {
            $billingState = '';
        }
        $dispatchAddress = $read('DISPATCH_FROM_ADDRESS') ?: $read('DISPATCH_FROM_ADDRESS1');
        $deliveryAddress = $read('SHIP_TO_ADDRESS') ?: $read('SHIP_TO_ADDRESS1');
        $dispatch = $dispatchAddress !== '' || (int)$read('DISPATCH_FROM_PINCODE') > 0;
        $delivery = $deliveryAddress !== '' || (int)$read('SHIP_TO_PINCODE') > 0;
        $transportDate = $read('TRANS_DOC_DATE');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $transportDate)) {
            $transportDate = implode('/', array_reverse(explode('-', $transportDate)));
        }
        return [
            'transactionType' => (string)(1 + (int)$delivery + (int)$dispatch * 2),
            'fromAddress' => $dispatch ? $dispatchAddress : Session::getCompanyAddress(),
            'fromCity' => $dispatch ? $read('DISPATCH_FROM_LOCATION') : GstDocumentInput::text($company, 'CITY'),
            'fromPin' => (int)$read('DISPATCH_FROM_PINCODE') ? $read('DISPATCH_FROM_PINCODE') : GstDocumentInput::text($company, 'ZIP'),
            'fromState' => (int)$read('DISPATCH_FROM_STATE_CODE') ? $read('DISPATCH_FROM_STATE_CODE') : substr($this->gstin, 0, 2),
            'toAddress' => $delivery ? $deliveryAddress : ($read('BUYER_ADDRESS1') ?: GstDocumentInput::text($buyer, 'ADDRESS')),
            'toCity' => $delivery ? $read('SHIP_TO_LOCATION') : ($read('BUYER_LOCATION') ?: GstDocumentInput::text($buyer, 'CITY')),
            'toPin' => $delivery ? $read('SHIP_TO_PINCODE') : ($read('BUYER_PINCODE') ?: GstDocumentInput::text($buyer, 'ZIP')),
            'toState' => (int)$read('SHIP_TO_STATE_CODE') ? $read('SHIP_TO_STATE_CODE') : $billingState,
            'buyerState' => $billingState,
            'TransMode' => $read('TRANSPORT_MODE_CODE') ?: '1', 'Distance' => (int)$read('TRANSPORT_DISTANCE') ?: '',
            'TransId' => $read('TRANSPORTER_ID'), 'transporterName' => $read('TRANSPORTER_NAME'),
            'VehNo' => $read('VEHICLE_NO'), 'VehType' => $read('VEHICLE_TYPE') ?: 'R',
            'TransDocNo' => $read('TRANS_DOC_NO'), 'TransDocDt' => $transportDate,
        ];
    }

    public function qr() {
        $record = $this->readInvoiceArtifact('SIGNED_QR');
        if (!function_exists('imagepng') || strlen($record['SIGNED_QR']) > 2950) {
            $this->stop(503, 'A local QR image could not be rendered.');
        }
        require_once __DIR__ . '/../core/mpdf/qrcode/qrcode.class.php';
        $qr = new QRcode($record['SIGNED_QR']);
        $qr->displayPNG(5 * $qr->getQrSize(), [255, 255, 255], [0, 0, 0], null, 6);
    }

    public function invoice_registration() {
        $record = $this->readInvoiceArtifact('SIGNED_QR');
        $qrUrl = '/gst_documents/qr?environment=' . $this->environment . $this->gstinQuery() . '&id=' . (int)$record['ID'];
        $sandbox = $this->environment === 'sandbox';
        require view_path . '/main/gst_documents/invoice_registration.php';
    }

    public function signed() {
        $record = $this->readInvoiceArtifact('SIGNED_INVOICE');
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="signed-invoice-' . $record['ID'] . '.jws"');
        echo $record['SIGNED_INVOICE'];
    }

    public function ewb_pdf() {
        $this->authenticate();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !$this->modules['EWB']) {
            $this->stop(404, 'Document not found.');
        }
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        try {
            $record = $this->loadArtifactRecord();
            if (!$record || $record['PROVIDER'] !== 'clear' || $record['KIND'] !== 'EWB' || $record['STATUS'] !== 'REGISTERED' ||
                GstDocumentService::isPartASlip($record) || !GstDocumentInput::isEwayBillNumber($record['REFERENCE'])) {
                $this->stop(404, 'The requested e-way bill is unavailable.');
            }
            session_write_close();
            $gateway = new GstDocumentGateway($this->environment, $this->token);
            $pdf = $gateway->downloadEwayBill($this->gstin, $record['REFERENCE']);
        } catch (Exception $error) {
            $this->stop(503, 'The e-way bill PDF is unavailable. Check the provider or download it from the portal.');
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="eway-bill-' . $record['REFERENCE'] . '.pdf"');
        echo $pdf;
    }

    private function readInvoiceArtifact($field) {
        $this->authenticate();
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !$this->modules['IRN']) {
            $this->stop(404, 'Document not found.');
        }
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        try {
            $record = $this->loadArtifactRecord();
        } catch (Exception $error) {
            $this->stop(503, 'The GST register could not be loaded.');
        }
        if (!$record || $record['KIND'] !== 'IRN' || $record['STATUS'] !== 'REGISTERED' || empty($record[$field])) {
            $this->stop(404, 'The requested invoice artifact is unavailable.');
        }
        return $record;
    }

    private function loadArtifactRecord() {
        $store = $this->store();
        if (!GstDocumentMigrations::isCurrent($this->pdo)) {
            return null;
        }
        $id = (int)GstDocumentInput::text($_GET, 'id');
        $this->loadScope($store, $id);
        $record = $store->find($this->environment, $this->gstin, $id);
        if ($record) {
            $this->requireLinkedSaleAccess($record, 'CAN_VIEW');
        }
        return $record;
    }

    private function handlePost($actor, &$id) {
        $action = GstDocumentInput::text($_POST, 'action');
        try {
            $store = $this->store();
            if ($actor <= 0 || !GstDocumentMigrations::isCurrent($this->pdo)) {
                throw new DomainException('Run the GST register deployment migration first.');
            }
            $this->loadScope($store, $id);
            $record = $id > 0 ? $store->find($this->environment, $this->gstin, $id) : null;
            if ($record) {
                $this->requireLinkedSaleAccess($record, in_array($action, ['validate', 'refresh'], true) ? 'CAN_VIEW' : 'CAN_BILL');
            }
            if (in_array($action, ['register', 'linked', 'update_transporter', 'extend_validity'], true) && $this->environment === 'production' &&
                GstDocumentInput::text($_POST, 'confirm_production') !== '1') {
                throw new InvalidArgumentException('Confirm that the document should be sent to the production portal.');
            }
            if ($action === 'register' || $action === 'validate') {
                $kind = GstDocumentInput::text($_POST, 'kind');
                $this->requireKind($kind);
                if ($id > 0 && (!$record || $record['KIND'] !== $kind)) {
                    throw new DomainException('Open a record for the same workflow to retry it.');
                }
                $provider = $record ? $record['PROVIDER'] : $this->preferredProvider($kind);
                if ($action === 'validate') {
                    if (!$this->hasProvider($kind, $provider)) {
                        throw new DomainException('Configure this workflow for the selected GSTIN and environment in GST Setup.');
                    }
                    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
                    $document = GstDocumentInput::fromJson($this->documentJson(), $kind, $this->gstin, $today, $provider);
                    return ['success' => true, 'preview' => [
                        'document_type' => $document['document_type'],
                        'document_number' => $document['document_number'],
                        'document_date' => $document['document_date'],
                        'warnings' => isset($document['warnings']) ? $document['warnings'] : [],
                    ]];
                }
                $this->requireWrite($kind);
                if (GstDocumentWritePolicy::isCutover($this->company, $this->environment, $this->gstin, $kind)) {
                    throw new DomainException('Use the saved Sales voucher to submit for this GSTIN.');
                }
                $service = $this->documentService($store, $actor, $kind, $provider);
                $id = $service->register($kind, $this->documentJson());
            } else {
                $kind = GstDocumentInput::text($record, 'KIND');
                $this->requireKind($kind);
                if ($action !== 'refresh') {
                    $this->requireWrite($action === 'linked' ? 'EWB' : $kind);
                }
                $provider = $record['PROVIDER'];
                $byIrn = $action === 'refresh' && $record['LINKED_IRN_ID'] && !$record['REFERENCE'] && GstDocumentInput::text($_POST, 'reference') === '';
                if ($action === 'linked') {
                    $this->requireKind('EWB');
                    if (!$this->hasProvider('EWB', $provider)) {
                        throw new DomainException('Configure the matching E-Way Bill profile first.');
                    }
                }
                $service = $this->documentService($store, $actor, $byIrn && $provider === 'mygstcafe' ? 'IRN' : $kind, $provider);
                switch ($action) {
                    case 'linked':
                        $id = $service->generateLinked($id, $_POST);
                        break;
                    case 'cancel':
                        $service->cancel($id, $_POST);
                        break;
                    case 'refresh':
                        $service->refresh($id, GstDocumentInput::text($_POST, 'reference'));
                        break;
                    case 'part_b':
                        $service->updatePartB($id, $_POST);
                        break;
                    case 'update_transporter':
                        $service->updateTransporter($id, $_POST);
                        break;
                    case 'extend_validity':
                        $service->extendValidity($id, $_POST);
                        break;
                    default:
                        throw new InvalidArgumentException('Choose a GST document action.');
                }
            }
            $result = $store->find($this->environment, $this->gstin, $id);
            $success = $result['OPERATION_STATE'] === 'READY' && ($result['MESSAGE'] === '' || in_array($action, ['register', 'update_transporter'], true));
            return ['success' => $success, 'recorded' => true, 'message' => $result['MESSAGE'] ?: ($success ? 'The provider confirmed the operation.' : 'Check the document status before proceeding.')];
        } catch (Exception $error) {
            if ($error instanceof InvalidArgumentException || $error instanceof DomainException) {
                return ['success' => false, 'message' => $error->getMessage()];
            }
            error_log('GST documents operation failed: ' . get_class($error));
            $message = $action === 'validate' ? 'The payload could not be checked. Try again.' : 'The operation could not be recorded. Check the register and provider status before retrying.';
            return ['success' => false, 'status' => 500, 'message' => $message];
        }
    }

    private function documentService(GstDocumentStore $store, $actor, $kind, $provider) {
        if (!$this->hasProvider($kind, $provider)) {
            throw new DomainException('Configure this workflow for the selected GSTIN and environment in GST Setup.');
        }
        if ($provider === 'mygstcafe') {
            $service = $kind === 'IRN' ? 'EINVOICE' : 'EWAYBILL';
            $environment = $this->environment === 'production' ? mygstcafe::PRODUCTION_ENVIRONMENT : mygstcafe::SANDBOX_ENVIRONMENT;
            $gateway = new GstDocumentMyGstCafeGateway(mygstcafe::forCurrentCompany($service, $environment, $this->gstin));
        } else {
            $gateway = new GstDocumentGateway($this->environment, $this->token);
        }
        session_write_close();
        return new GstDocumentService($store, [$gateway, 'send'], $this->environment, $this->gstin, $actor, $provider, $this->canLookupIrnByDocument());
    }

    private function canLookupIrnByDocument() {
        return GstDocumentWritePolicy::irnDocumentLookupEnabled($this->company, $this->environment, $this->gstin);
    }

    private function canWrite($kind) {
        return GstDocumentWritePolicy::canonicalAllowed($this->company, $this->environment, $this->gstin, $kind);
    }

    private function requireWrite($kind) {
        if (!$this->canWrite($kind)) {
            throw new DomainException('GST submissions are paused for this GSTIN and service. You can still refresh or print existing documents.');
        }
    }

    private function authenticate() {
        if ($this->isAjax()) {
            header('Cache-Control: private, no-store');
            if (!Session::is_login()) {
                $this->stop(401, 'Your session has expired. Sign in again to use the GST register.');
            }
        } else {
            AccessGuard::requireLogin();
        }
        if ((!Session::isAdmin() && !Session::admin_access()) || (int)Session::getUserId() <= 0 || (int)Session::getCompanyId() <= 0) {
            $this->stop(403, 'Only company administrators can access the GST register.');
        }
        $this->modules = ['IRN' => Module::getStatus(Module::EINVOICE), 'EWB' => Module::getStatus(Module::EWAYBILL)];
        if (!$this->modules['IRN'] && !$this->modules['EWB']) {
            $this->stop(403, 'Enable E-Invoice or E-Way Bill for this company to access the GST register.');
        }
        $this->company = (int)Session::getCompanyId();
        $this->environment = GstDocumentInput::text($_GET, 'environment') === 'production' ? 'production' : 'sandbox';
        $gstin = $this->environment === 'production' ? Session::getCompanyGstNo() : getenv('DULON_GST_SANDBOX_GSTIN_' . $this->company);
        $gstin = strtoupper(trim((string)$gstin));
        $validGstin = $this->environment === 'production' ? GstDocumentInput::isGstin($gstin) : preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin);
        $this->legacyGstin = $validGstin ? $gstin : '';
        $company = Session::getArr(Session::COMPANY_DETAIL);
        $this->includeLegacy = !empty($company['IS_DATABASE']);
        $this->token = (string)getenv('DULON_GST_' . strtoupper($this->environment) . '_TOKEN_' . $this->company);
    }

    private function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'], 'XMLHttpRequest') === 0;
    }

    private function loadScope(GstDocumentStore $store, $id) {
        $gstins = [];
        $usable = [];
        $configured = [];
        $production = $this->environment === 'production';
        try {
            $profiles = GstSetupProfiles::all($this->pdo, $this->company);
        } catch (PDOException $error) {
            if ((string)$error->getCode() !== '42S02') {
                throw $error;
            }
            $profiles = [];
        }
        foreach ($profiles as $profile) {
            $kind = $profile['API_ID'] === 'EINVOICE' ? 'IRN' : 'EWB';
            $gstin = strtoupper(trim($profile['COMPANY_GSTIN']));
            $valid = $production ? GstDocumentInput::isGstin($gstin) : preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin);
            if (!$this->modules[$kind] || !$valid || (int)$profile['IS_LIVE_ENVIRONMENT'] !== (int)$production) {
                continue;
            }
            $gstins[$gstin] = true;
            $usable[$gstin][$kind][] = $profile['HAS_PASSWORD'] && trim($profile['USERNAME']) !== '';
        }
        foreach ($usable as $gstin => $workflows) {
            foreach ($workflows as $kind => $logins) {
                $this->profiles[$gstin][$kind] = $logins === [true];
                if ($this->profiles[$gstin][$kind]) {
                    $configured[$gstin] = true;
                }
            }
        }
        if ($this->legacyGstin !== '') {
            $gstins[$this->legacyGstin] = true;
        }
        foreach ($store->registeredGstins($this->environment) as $gstin) {
            $gstins[$gstin] = true;
        }
        $this->gstins = array_keys($gstins);
        $requested = GstDocumentInput::text($_GET, 'gstin');
        if ($requested !== '' && !isset($gstins[$requested])) {
            $this->stop(404, 'GSTIN not found for this company and environment.');
        }
        if ($requested === '' && $id > 0) {
            $requested = $store->recordGstin($this->environment, $id);
        }
        $this->gstin = $requested !== '' ? $requested : (isset($configured[$this->legacyGstin]) ? $this->legacyGstin : key($configured));
        if (!$this->gstin) {
            $this->gstin = $this->legacyGstin ?: (string)key($gstins);
        }
    }

    private function preferredProvider($kind) {
        if ($this->hasProvider($kind, 'mygstcafe')) {
            return 'mygstcafe';
        }
        return $this->hasProvider($kind, 'clear') ? 'clear' : '';
    }

    private function hasProvider($kind, $provider) {
        if ($provider === 'mygstcafe') {
            return !empty($this->profiles[$this->gstin][$kind]);
        }
        return $provider === 'clear' && $this->gstin && $this->gstin === $this->legacyGstin && $this->token !== '';
    }

    private function gstinQuery() {
        return $this->gstin ? '&gstin=' . rawurlencode($this->gstin) : '';
    }

    private function requireKind($kind) {
        if (empty($this->modules[$kind])) {
            throw new DomainException('The document is unavailable for this module, GSTIN or environment.');
        }
    }

    private function documentJson() {
        $file = isset($_FILES['payload_file']) ? $_FILES['payload_file'] : [];
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return isset($_POST['payload']) ? $_POST['payload'] : '';
        }
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > GstDocumentInput::MAX_JSON_BYTES || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('Upload one JSON file that is 500 KB or smaller.');
        }
        $payload = file_get_contents($file['tmp_name'], false, null, 0, GstDocumentInput::MAX_JSON_BYTES + 1);
        if ($payload === false) {
            throw new InvalidArgumentException('The uploaded document could not be read.');
        }
        return $payload;
    }

    private function csrfToken() {
        if (function_exists('random_bytes')) {
            return bin2hex(random_bytes(32));
        }
        $strong = false;
        $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(32, $strong) : false;
        if (!$strong || $bytes === false || strlen($bytes) !== 32) {
            $this->stop(503, 'The server could not initialize a secure GST form.');
        }
        return bin2hex($bytes);
    }

    private function formToken() {
        $key = 'gst_documents_csrf_' . $this->company;
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = $this->csrfToken();
        }
        return $_SESSION[$key];
    }

    private function store() {
        if (!$this->pdo) {
            $this->pdo = DbManager::pdo(Config::getDatabase());
        }
        return new GstDocumentStore($this->pdo, $this->company, $this->includeLegacy);
    }

    private function stop($status, $message) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }
}
