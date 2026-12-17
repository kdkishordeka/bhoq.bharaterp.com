<?php

require_once __DIR__ . '/../core/GstDocumentWritePolicy.php';
require_once __DIR__ . '/../core/GstDocumentMigrations.php';

require_once __DIR__ . '/../core/GstSetupProfiles.php';
require_once __DIR__ . '/../core/SaleInvoiceQuantity.php';

class einvoice_api_v1 extends Controller {

    private $database = null;
    private $user_id = 0;

    private function redirectManagedWrite(OpenAuth $auth, $kind, $saleId) {
        $scope = GstDocumentWritePolicy::legacyScope($auth->getId(), $kind);
        if (!$scope) {
            return false;
        }
        $register = '/gst_documents?environment=' . $scope['environment'];
        $result = ['SUCCESS' => 0, 'RS' => [], 'REGISTER_URL' => $register,
            'MESSAGE' => 'Use the GST Document Register for this company and service.'];
        if ($scope['mode'] === 'paused') {
            $result['MESSAGE'] = 'GST submissions are paused. Existing documents are available in the register.';
        } elseif ((int)$saleId > 0) {
            $result['SALES_WORKFLOW_URL'] = $kind === 'IRN'
                ? '/gst_documents/sale_einvoice?environment=' . $scope['environment'] . '&sale=' . (int)$saleId
                : '/voucher/sale/' . (int)$saleId . '?eway_bill=1&environment=' . $scope['environment'];
            $result['SALE_URL'] = $result['SALES_WORKFLOW_URL'];
            $result['MESSAGE'] = 'Continue from the saved Sales voucher.';
        }
        echo json_encode($result);
        return true;
    }

    private function readManagedIrn(OpenAuth $auth, array $record, $legacyId) {
        $scope = GstDocumentWritePolicy::legacyScope($auth->getId(), 'IRN');
        if (!$scope) {
            return false;
        }
        Session::init();
        if (!Session::is_login() || (!Session::isAdmin() && !Session::admin_access()) || (int)Session::getCompanyId() !== (int)$auth->getId()) {
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'UNAUTHORIZED']);
            return true;
        }
        $register = '/gst_documents?environment=' . $scope['environment'];
        try {
            $pdo = DbManager::pdo($this->database);
            if ($scope['gstin'] !== '' && GstDocumentMigrations::isCurrent($pdo)) {
                $query = $pdo->prepare("SELECT ID, SALE_ID, REFERENCE AS Irn, ACK_NUMBER AS AckNo, ISSUED_AT AS AckDt, STATUS AS Status
                    FROM GST_DOCUMENTS WHERE COMPANY_ID = ? AND ENVIRONMENT = ? AND GSTIN = ? AND KIND = 'IRN'
                    AND (LEGACY_SOURCE_ID = ? OR SALE_ID = ?) ORDER BY LEGACY_SOURCE_ID = ? DESC LIMIT 1");
                $query->execute([$auth->getId(), $scope['environment'], $scope['gstin'], $legacyId, $record['INVOICE_ID'] ?? 0, $legacyId]);
                $confirmed = $query->fetch(PDO::FETCH_ASSOC);
                if ($confirmed) {
                    if (!$this->canViewManagedSale($pdo, $confirmed['SALE_ID'])) {
                        echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'UNAUTHORIZED']);
                        return true;
                    }
                    unset($confirmed['SALE_ID']);
                    $register .= '&id=' . (int)$confirmed['ID'];
                    echo json_encode(['SUCCESS' => (int)(bool)$confirmed['Irn'], 'DATA' => $confirmed, 'REGISTER_URL' => $register,
                        'MESSAGE' => 'Open the register to refresh the saved status from the provider.']);
                    return true;
                }
            }
        } catch (Exception $error) {
            error_log('Legacy GST status read failed: ' . get_class($error));
        }
        echo json_encode(['SUCCESS' => 0, 'REGISTER_URL' => $register, 'MESSAGE' => 'Open the GST Document Register to check the invoice status.']);
        return true;
    }

    private function canViewManagedSale(PDO $pdo, $saleId) {
        if (!(int)$saleId || Session::isAdmin() || !settings::isGodownEnabled()) {
            return true;
        }
        $query = $pdo->prepare('SELECT GODOWN_ID FROM ' . tableName::T_INV_VOUCHER_MASTER . ' WHERE ID = ? AND VCH_TYPE = ?');
        $query->execute([$saleId, 'SALE']);
        return AccessGuard::canUserAccessGodown((int)Session::getUserId(), (int)$query->fetchColumn(), 'CAN_VIEW', $this->database, true);
    }

    private function applyManagedReport(OpenAuth $auth, array $rows, array $scopes) {
        $pdo = DbManager::pdo($this->database);
        $confirmed = [];
        if ($rows && GstDocumentMigrations::isCurrent($pdo)) {
            foreach ($scopes as $kind => $scope) {
                if (!$scope || $scope['gstin'] === '') {
                    continue;
                }
                foreach (array_chunk(array_column($rows, 'ID'), 200) as $batch) {
                    $slots = implode(', ', array_fill(0, count($batch), '?'));
                    $query = $pdo->prepare('SELECT ID, STATUS, REFERENCE, ACK_NUMBER, ISSUED_AT, VALID_UNTIL,
                        LEGACY_SOURCE_ID, SIGNED_QR IS NOT NULL AS HAS_QR FROM GST_DOCUMENTS
                        WHERE COMPANY_ID = ? AND ENVIRONMENT = ? AND GSTIN = ? AND KIND = ? AND LEGACY_SOURCE_ID IN (' . $slots . ')');
                    $query->execute(array_merge([$auth->getId(), $scope['environment'], $scope['gstin'], $kind], $batch));
                    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $document) {
                        $confirmed[$kind][$document['LEGACY_SOURCE_ID']] = $document;
                    }
                }
            }
        }
        foreach ($rows as $key => &$row) {
            if (!$this->canViewManagedSale($pdo, $row['INVOICE_ID'])) {
                unset($rows[$key]);
                continue;
            }
            foreach ($scopes as $kind => $scope) {
                // A legacy row has no environment. Only an explicit import link proves its origin.
                $current = $confirmed[$kind][$row['ID']] ?? null;
                if (!$current || !$current['REFERENCE']) {
                    continue;
                }
                if ($kind === 'IRN') {
                    $row['IRN'] = $current['REFERENCE'];
                    $row['IRN_STATUS'] = $current['STATUS'] === 'CANCELLED' ? 'CNL' : 'ACT';
                    $row['ACK_NO'] = $current['ACK_NUMBER'];
                    $row['ACK_DATE'] = $current['ISSUED_AT'];
                    $row['QR_CODE_URL'] = $current['HAS_QR'] && $current['STATUS'] === 'REGISTERED'
                        ? '/gst_documents/qr?environment=' . $scope['environment'] . '&id=' . (int)$current['ID'] : '';
                } else {
                    $row['EWB_NO'] = $current['REFERENCE'];
                    $row['EWB_STATUS'] = ['REGISTERED' => 'ACT', 'CANCELLED' => 'CNL'][$current['STATUS']] ?? $current['STATUS'];
                    $row['EWB_DATE'] = $current['ISSUED_AT'];
                    $row['EWB_VALID_TILL'] = $current['VALID_UNTIL'];
                }
            }
        }
        unset($row);
        return array_values($rows);
    }

    private function save_qr_image($signedQrCode, $companyId) {
        if (empty($signedQrCode) || !ctype_digit((string) $companyId)) {
            return "";
        }

        $qrApiUrl = "https://quickchart.io/qr?text=" . urlencode($signedQrCode) . "&size=300";
        $context = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0]]);
        $maxBytes = 1024 * 1024;
        $qrImageData = @file_get_contents($qrApiUrl, false, $context, 0, $maxBytes + 1);
        $info = $qrImageData && strlen($qrImageData) <= $maxBytes ? @getimagesizefromstring($qrImageData) : false;
        if (!$info || $info[2] !== IMAGETYPE_PNG) {
            return "";
        }
        return LocalImageStorage::save('einvoice_qr/' . $companyId, 'qr', 'png', $qrImageData);
    }

    public function convert_to_einvoice($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);

        // 1. Fetch Invoice Master
        $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
        if (!$master) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND"]);
            return;
        }

        if ($this->redirectManagedWrite($auth, 'IRN', $master["ID"])) {
            return;
        }

        // 2. Fetch Invoice Items
        $items = $loader->select(["*"], tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND (MODULE_TYPE = 'SALE' OR VCH_TYPE = 'SALE') AND IS_ACTIVE = 1 ", [$id])
                ->fetchAll();

        // 3. Fetch Seller (Company) Details
        $companyId = $auth->getId();
        $sellerData = $auth->getCompany();

        // 4. Fetch Buyer (Ledger) Details
        $buyerData = $loader->select(array("*"), "VIEW_LEDGER_LIST")->where(array("ID" => $master["LEDGER_ID"]))->fetchRow();

        // 5. Construct JSON Payload (Consolidated)
        $payload = array(
            "user_gstin" => isset($sellerData["GSTN"]) ? $sellerData["GSTN"] : (isset($sellerData["GSTIN"]) ? $sellerData["GSTIN"] : ''),
            "Version" => "1.1",
            "TranDtls" => array(
                "TaxSch" => "GST",
                "SupTyp" => isset($master["SUPPLY_TYPE"]) ? $master["SUPPLY_TYPE"] : "B2B",
                "RegRev" => (isset($master["IS_GST_RCM"]) && $master["IS_GST_RCM"] == "YES") ? "Y" : "N",
                "EcmGstin" => isset($master["ECOMMERCE_GSTIN"]) ? $master["ECOMMERCE_GSTIN"] : null,
                "IgstOnIntra" => isset($master["IGST_ON_INTRA"]) ? $master["IGST_ON_INTRA"] : "N"
            ),
            "DocDtls" => array(
                "Typ" => isset($master["DOCUMENT_TYPE"]) ? $master["DOCUMENT_TYPE"] : "INV",
                "No" => $master["VCH_NO"],
                "Dt" => date("d/m/Y", $master["LONGDATE"])
            ),
            "SellerDtls" => array(
                "Gstin" => isset($sellerData["GSTN"]) ? $sellerData["GSTN"] : '',
                "LglNm" => isset($sellerData["COMPANY_NAME"]) ? $sellerData["COMPANY_NAME"] : "N/A",
                "TrdNm" => isset($sellerData["TAG_LINE"]) ? $sellerData["TAG_LINE"] : "N/A",
                "Addr1" => isset($sellerData["ADDRESS"]) ? $sellerData["ADDRESS"] : "N/A",
                "Addr2" => isset($sellerData["LANDMARK"]) ? $sellerData["LANDMARK"] : "N/A",
                "Loc" => isset($sellerData["CITY"]) ? $sellerData["CITY"] : "N/A",
                "Pin" => isset($sellerData["ZIP"]) ? (int) $sellerData["ZIP"] : 0,
                "Stcd" => substr(isset($sellerData["GSTN"]) ? $sellerData["GSTN"] : '', 0, 2),
                "Ph" => isset($sellerData["PHONE_NO"]) ? $sellerData["PHONE_NO"] : "9000000000",
                "Em" => isset($sellerData["EMAIL"]) ? $sellerData["EMAIL"] : "abc@gmail.com",
            ),
            "BuyerDtls" => array(
                "Gstin" => isset($buyerData["GSTN"]) ? $buyerData["GSTN"] : "URP",
                "LglNm" => isset($buyerData["LEDGER_NAME"]) ? $buyerData["LEDGER_NAME"] : "N/A",
                "TrdNm" => isset($buyerData["LEDGER_ALIAS"]) ? $buyerData["LEDGER_ALIAS"] : "N/A",
                "Pos" => isset($buyerData["STATE_CODE"]) ? $buyerData["STATE_CODE"] : "00",
                "Addr1" => isset($buyerData["ADDRESS"]) ? $buyerData["ADDRESS"] : "N/A",
                "Addr2" => null,
                "Loc" => isset($buyerData["CITY"]) ? $buyerData["CITY"] : "N/A",
                "Pin" => isset($buyerData["ZIP"]) ? (int) $buyerData["ZIP"] : 0,
                "Stcd" => isset($buyerData["STATE_CODE"]) ? $buyerData["STATE_CODE"] : "00",
                "Ph" => isset($buyerData["PHONE_NO"]) ? $buyerData["PHONE_NO"] : "91111111111",
                "Em" => isset($buyerData["EMAIL"]) ? $buyerData["EMAIL"] : "xyz@yahoo.com"
            ),
            "ItemList" => array(),
            "ValDtls" => array(
                "AssVal" => round((float) (isset($master["TAXABLE_VALUE"]) ? $master["TAXABLE_VALUE"] : 0), 2),
                "CgstVal" => round((float) (isset($master["TOTAL_CGST_VALUE"]) ? $master["TOTAL_CGST_VALUE"] : 0), 2),
                "SgstVal" => round((float) (isset($master["TOTAL_SGST_VALUE"]) ? $master["TOTAL_SGST_VALUE"] : 0), 2),
                "IgstVal" => round((float) (isset($master["TOTAL_IGST_VALUE"]) ? $master["TOTAL_IGST_VALUE"] : 0), 2),
                "CesVal" => round((float) (isset($master["TOTAL_CESS_VALUE"]) ? $master["TOTAL_CESS_VALUE"] : 0), 2),
                "StCesVal" => round((float) (isset($master["TOTAL_STATE_CESS_VALUE"]) ? $master["TOTAL_STATE_CESS_VALUE"] : 0), 2),
                "RndOffAmt" => round((float) (isset($master["ROUND_OFF"]) ? $master["ROUND_OFF"] : 0), 2),
                "TotInvVal" => round((float) (isset($master["GRAND_TOTAL"]) ? $master["GRAND_TOTAL"] : 0), 2),
                "TotInvValFc" => 0,
                "Discount" => round((float) (isset($master["TOTAL_DISC_AMOUNT"]) ? $master["TOTAL_DISC_AMOUNT"] : 0), 2),
                "OthChrg" => round((float) (isset($master["EXTRA_CHARGE"]) ? $master["EXTRA_CHARGE"] : 0), 2)
            ),
            // MyGSTCafe specific wrappers (keeping them just in case)
            "transaction_details" => array(
                "supply_type" => isset($master["SUPPLY_TYPE"]) ? $master["SUPPLY_TYPE"] : "B2B",
                "sub_supply_type" => (isset($master["SUB_SUPPLY_TYPE"]) ? $master["SUB_SUPPLY_TYPE"] : "Supply"),
                "transaction_type" => 1
            ),
            "document_details" => array(
                "document_type" => isset($master["DOCUMENT_TYPE"]) ? $master["DOCUMENT_TYPE"] : "INV",
                "document_number" => $master["VCH_NO"],
                "document_date" => date("d/m/Y", $master["LONGDATE"])
            )
        );

        foreach ($items as $index => $item) {
            $itemPayload = array(
                "SlNo" => (string) ($index + 1),
                "PrdDesc" => isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "N/A",
                "IsServc" => "N",
                "HsnCd" => isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "",
                "Qty" => (float) (isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0),
                "Unit" => (isset($item["UNIT"]) ? $item["UNIT"] : (isset($item["QNTY_UNIT"]) ? $item["QNTY_UNIT"] : "NOS")),
                "UnitPrice" => (float) (isset($item["PRICE"]) ? $item["PRICE"] : 0),
                "TotAmt" => round((float) (isset($item["BILLED_AMOUNT"]) ? $item["BILLED_AMOUNT"] : 0), 2),
                "Discount" => round((float) (isset($item["TOTAL_DISC_AMOUNT"]) ? $item["TOTAL_DISC_AMOUNT"] : 0), 2),
                "PreTaxVal" => 0,
                "AssAmt" => round((float) (isset($item["BILLED_AMOUNT_EXCL_TAX"]) ? $item["BILLED_AMOUNT_EXCL_TAX"] : 0), 2),
                "GstRt" => (float) (isset($item["GST_PERCENTAGE"]) ? $item["GST_PERCENTAGE"] : 0),
                "CgstAmt" => round((float) (isset($item["CGST_AMOUNT"]) ? $item["CGST_AMOUNT"] : 0), 2),
                "SgstAmt" => round((float) (isset($item["SGST_AMOUNT"]) ? $item["SGST_AMOUNT"] : 0), 2),
                "IgstAmt" => round((float) (isset($item["IGST_AMOUNT"]) ? $item["IGST_AMOUNT"] : 0), 2),
                "CesAmt" => round((float) (isset($item["CESS_AMOUNT"]) ? $item["CESS_AMOUNT"] : 0), 2),
                "CesRt" => (float) (isset($item["CESS_PERCENTAGE"]) ? $item["CESS_PERCENTAGE"] : 0),
                "TotItemVal" => round((float) (isset($item["ITEM_TOTAL_INCL_TAX"]) ? $item["ITEM_TOTAL_INCL_TAX"] : 0), 2)
            );
            $freeQty = SaleInvoiceQuantity::freeInEnteredUnit($item);
            if ($freeQty > 0) {
                $itemPayload['Qty'] = (float) $item['QNTY'];
                $itemPayload['FreeQty'] = round($freeQty, 3);
                $itemPayload['Unit'] = SaleInvoiceQuantity::gstUnit($item);
                $itemPayload['UnitPrice'] = (float) $item['PRICE_EXCL_TAX'];
                $itemPayload['TotAmt'] = round($itemPayload['Qty'] * $itemPayload['UnitPrice'], 2);
                $itemPayload['AssAmt'] = round((float) $item['TOTAL_AMOUNT_EXCL_TAX'], 2);
                $itemPayload['Discount'] = round($itemPayload['TotAmt'] - $itemPayload['AssAmt'], 2);
                $itemPayload['CgstAmt'] = round((float) $item['TOTAL_CGST_VALUE'], 2);
                $itemPayload['SgstAmt'] = round((float) $item['TOTAL_SGST_VALUE'], 2);
                $itemPayload['IgstAmt'] = round((float) $item['TOTAL_IGST_VALUE'], 2);
                $itemPayload['CesAmt'] = round((float) $item['TOTAL_CESS_AMOUNT'], 2);
                $itemPayload['TotItemVal'] = round((float) $item['TOTAL_AMOUNT_INCL_TAX'], 2);
            }
            $payload['ItemList'][] = $itemPayload;
        }

        // 6. Save to EWAYBILL_EINVOICE
        $saveData = array(
            "COMPANY_ID" => $companyId,
            "INVOICE_ID" => $master["ID"],
            "USER_GSTIN" => $payload["user_gstin"],
            "DATA_SOURCE" => "ERP",
            "API_STATUS" => "PENDING",
            "DOCUMENT_TYPE" => $payload["document_details"]["document_type"],
            "DOCUMENT_NUMBER" => $payload["document_details"]["document_number"],
            "DOCUMENT_DATE" => $payload["document_details"]["document_date"],
            "SUPPLY_TYPE" => $payload["transaction_details"]["supply_type"],
            "SUB_SUPPLY_TYPE" => (isset($master["SUB_SUPPLY_TYPE"]) ? $master["SUB_SUPPLY_TYPE"] : "Supply"),
            "TRANSACTION_TYPE" => "Regular",
            "TAX_SCHEME" => $payload["TranDtls"]["TaxSch"],
            "REG_REV" => $payload["TranDtls"]["RegRev"],
            "ECM_GSTIN" => $payload["TranDtls"]["EcmGstin"],
            "IGST_ON_INTRA" => $payload["TranDtls"]["IgstOnIntra"],
            /* ---------- Seller ---------- */
            "SELLER_GSTIN" => $payload["SellerDtls"]["Gstin"],
            "SELLER_LEGAL_NAME" => $payload["SellerDtls"]["LglNm"],
            "SELLER_ADDRESS1" => $payload["SellerDtls"]["Addr1"],
            "SELLER_LOCATION" => $payload["SellerDtls"]["Loc"],
            "SELLER_PINCODE" => (string) $payload["SellerDtls"]["Pin"],
            "SELLER_STATE_CODE" => $payload["SellerDtls"]["Stcd"],
            /* ---------- Buyer ---------- */
            "BUYER_GSTIN" => $payload["BuyerDtls"]["Gstin"],
            "BUYER_LEGAL_NAME" => $payload["BuyerDtls"]["LglNm"],
            "BUYER_ADDRESS1" => $payload["BuyerDtls"]["Addr1"],
            "BUYER_LOCATION" => $payload["BuyerDtls"]["Loc"],
            "BUYER_PINCODE" => (string) $payload["BuyerDtls"]["Pin"],
            "BUYER_STATE_CODE" => $payload["BuyerDtls"]["Stcd"],
            "BUYER_PLACE_OF_SUPPLY" => $payload["BuyerDtls"]["Pos"],
            /* ---------- Tax & Value ---------- */
            "TAXABLE_AMOUNT" => $payload["ValDtls"]["AssVal"],
            "TOTAL_CGST_VALUE" => $payload["ValDtls"]["CgstVal"],
            "TOTAL_SGST_VALUE" => $payload["ValDtls"]["SgstVal"],
            "TOTAL_IGST_VALUE" => $payload["ValDtls"]["IgstVal"],
            "TOTAL_CESS_VALUE" => $payload["ValDtls"]["CesVal"],
            "TOTAL_INVOICE_VALUE" => $payload["ValDtls"]["TotInvVal"],
            "ROUND_OFF_AMOUNT" => round((float) (isset($master["ROUND_OFF"]) ? $master["ROUND_OFF"] : 0), 2),
            /* ---------- Metadata ---------- */
            "API_REQUEST_RAW" => json_encode($payload),
            "CREATE_ON" => Dates::get_current_millis(),
            "CREATE_BY" => $auth->getUid(),
            "IS_ACTIVE" => 1
        );

        $save = new DbCompanySave($this->database);
        $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($saveData)->insert();

        // 7. Update Invoice Master Status
        $save->set_table(tableName::T_INV_VOUCHER_MASTER)
                ->set_columns(array("E_INVOICE_STATUS" => "CONVERTED"))
                ->update(array("ID" => $master["ID"]));

        echo json_encode(array(
            "SUCCESS" => 1,
            "MESSAGE" => "CONVERT_SUCCESS",
            "JSON" => $payload
        ));
    }

    public function generate_einvoice($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);
        $save = new DbCompanySave($this->database);

        $record = $loader->select(["*"], tableName::EWAYBILL_EINVOICE)->where(["ID" => $id])->fetchRow();
        if (!$record) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "RECORD_NOT_FOUND"]);
            return;
        }
        if ($this->redirectManagedWrite($auth, 'IRN', $record["INVOICE_ID"])) {
            return;
        }

        $sellerData = $loader->select([" * "], tableName::E_INVOICE_CREDENTIALS)->fetchRow();
        $payload = json_decode($record["API_REQUEST_RAW"], true);
        try {
            $profilePassword = GstProfilePassword::read($sellerData ?: []);
        } catch (GstProfilePasswordException $error) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => $error->getMessage()]);
            return;
        }

        // --- Environment Awareness ---
        $isLive = (isset($sellerData['IS_LIVE_ENVIRONMENT']) && $sellerData['IS_LIVE_ENVIRONMENT'] == 1);
        $baseUrl = $isLive ? "https://api.mygstcafe.com" : "https://testapi.mygstcafe.com";
        $url = $baseUrl . "/eicore/v1.03/Invoice";

        $headers = array(
            "Content-Type: application/json",
            "GSTIN: " . (isset($sellerData["GSTIN"]) ? $sellerData["GSTIN"] : ""),
            "CustomerName: " . (isset($sellerData["CUSTOMER_NAME"]) ? $sellerData["CUSTOMER_NAME"] : ""),
            "Branch: " . (isset($sellerData["BRANCH"]) ? $sellerData["BRANCH"] : ""),
            "UserName: " . (isset($sellerData["USERNAME"]) ? $sellerData["USERNAME"] : ""),
            "Password: " . $profilePassword,
            "CustomerId: " . (isset($sellerData["CUSTOMER_ID"]) ? $sellerData["CUSTOMER_ID"] : ""),
            "APIId: " . (isset($sellerData["API_ID"]) ? $sellerData["API_ID"] : ""),
            "APISecret: " . (isset($sellerData["API_SECRET"]) ? $sellerData["API_SECRET"] : ""),
            "Source: " . (isset($sellerData["SOURCE"]) ? $sellerData["SOURCE"] : "ERP")
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "CURL_ERROR: " . $curlError]);
            return;
        }

        $resData = json_decode($response, true);
        $timestamp = Dates::get_current_millis();

        if ($httpCode == 200 || $httpCode == 201) {
            if (isset($resData['status_cd']) && $resData['status_cd'] == 1) {
                // --- Robust Data Extraction ---
                $data = isset($resData['data']) ? $resData['data'] : (isset($resData['response_data']) ? $resData['response_data'] : (isset($resData['Data']) ? $resData['Data'] : $resData));
                $ewbNo = isset($data['EwbNo']) ? $data['EwbNo'] : (isset($data['ewb_no']) ? $data['ewb_no'] : "");

                $signedQrCode = isset($data['signed_qr_code']) ? $data['signed_qr_code'] : (isset($data['SignedQRCode']) ? $data['SignedQRCode'] : (isset($data['SignedQrCode']) ? $data['SignedQrCode'] : ""));
                $qrCodeUrl = isset($record['QR_CODE_URL']) ? $record['QR_CODE_URL'] : "";

                if (empty($qrCodeUrl) && !empty($signedQrCode)) {
                    $comp = isset($record['COMPANY_ID']) ? $record['COMPANY_ID'] : "0";
                    $qrCodeUrl = $this->save_qr_image($signedQrCode, $comp);
                }

                $updateData = [
                    "API_STATUS" => "CONVERTED",
                    "IRN" => isset($data['irn']) ? $data['irn'] : (isset($data['Irn']) ? $data['Irn'] : ""),
                    "ACK_NO" => isset($data['ack_no']) ? $data['ack_no'] : (isset($data['AckNo']) ? $data['AckNo'] : ""),
                    "ACK_DATE" => isset($data['ack_date']) ? $data['ack_date'] : (isset($data['AckDt']) ? $data['AckDt'] : ""),
                    "SIGNED_QR_CODE" => $signedQrCode,
                    "QR_CODE_URL" => $qrCodeUrl,
                    "SIGNED_INVOICE" => isset($data['signed_invoice']) ? $data['signed_invoice'] : (isset($data['SignedInvoice']) ? $data['SignedInvoice'] : ""),
                    "EWB_NO" => $ewbNo,
                    "EWB_DATE" => isset($data['EwbDt']) ? $data['EwbDt'] : (isset($data['ewb_date']) ? $data['ewb_date'] : ""),
                    "EWB_VALID_TILL" => isset($data['EwbValidTill']) ? $data['EwbValidTill'] : (isset($data['ewb_valid_till']) ? $data['ewb_valid_till'] : ""),
                    "IRN_STATUS" => isset($data['Status']) ? $data['Status'] : (isset($data['status']) ? $data['status'] : "ACT"),
                    "EWB_STATUS" => !empty($ewbNo) ? "ACT" : "",
                    "EWB_GENERATE_STATUS" => !empty($ewbNo) ? 1 : 0,
                    "ALERTS" => (isset($resData['infodtls']) && !empty($resData['infodtls'])) ? json_encode($resData['infodtls']) : "",
                    "API_RESPONSE_RAW" => $response,
                    "LAST_API_CALL" => $timestamp,
                    "UPDATE_ON" => $timestamp
                ];
                $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($updateData)->update(["ID" => $id]);

                echo json_encode(["SUCCESS" => 1, "MESSAGE" => "E-Invoice Generated Successfully", "DATA" => $data]);
            } else {
                // Check for Duplicate IRN in infodtls (IRP error 2150)
                if (isset($resData['infodtls']) && is_array($resData['infodtls'])) {
                    foreach ($resData['infodtls'] as $info) {
                        if (isset($info['InfCd']) && $info['InfCd'] == 'DUPIRN' && isset($info['Desc'])) {
                            $dupData = $info['Desc'];
                            $updateData = [
                                "API_STATUS" => "CONVERTED",
                                "IRN" => isset($dupData['Irn']) ? $dupData['Irn'] : (isset($dupData['irn']) ? $dupData['irn'] : ""),
                                "ACK_NO" => isset($dupData['AckNo']) ? $dupData['AckNo'] : (isset($dupData['ack_no']) ? $dupData['ack_no'] : ""),
                                "ACK_DATE" => isset($dupData['AckDt']) ? $dupData['AckDt'] : (isset($dupData['ack_date']) ? $dupData['ack_date'] : ""),
                                "IRN_STATUS" => isset($dupData['Status']) ? $dupData['Status'] : (isset($dupData['status']) ? $dupData['status'] : "ACT"),
                                "ERROR_MESSAGE" => "Duplicate IRN - Fetched from IRP",
                                "API_RESPONSE_RAW" => $response,
                                "LAST_API_CALL" => $timestamp,
                                "UPDATE_ON" => $timestamp
                            ];
                            $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($updateData)->update(["ID" => $id]);

                            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Duplicate IRN - Details Updated", "DATA" => $dupData]);
                            return;
                        }
                    }
                }

                $errorMsg = "API Error";
                if (isset($resData['Error']) && is_array($resData['Error'])) {
                    $errors = [];
                    foreach ($resData['Error'] as $err) {
                        $errors[] = $err['ErrorMessage'];
                    }
                    $errorMsg = implode(" | ", $errors);
                } elseif (isset($resData['message'])) {
                    $errorMsg = $resData['message'];
                }

                $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns([
                    "ERROR_MESSAGE" => $errorMsg,
                    "API_RESPONSE_RAW" => $response,
                    "LAST_API_CALL" => $timestamp,
                    "UPDATE_ON" => $timestamp
                ])->update(["ID" => $id]);
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => $errorMsg, "DEBUG" => $resData]);
            }
        } else {
            $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns([
                "ERROR_MESSAGE" => "HTTP_" . $httpCode,
                "API_RESPONSE_RAW" => $response,
                "LAST_API_CALL" => $timestamp,
                "UPDATE_ON" => $timestamp
            ])->update(["ID" => $id]);
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "API_ERROR", "STATUS" => $httpCode, "RESPONSE" => $response]);
        }
    }

    public function generate_ewaybill($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);
        $save = new DbCompanySave($this->database);

        $record = $loader->select(["*"], tableName::EWAYBILL_EINVOICE)->where(["ID" => $id])->fetchRow();
        if (!$record) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "RECORD_NOT_FOUND"]);
            return;
        }
        if ($this->redirectManagedWrite($auth, 'EWB', $record["INVOICE_ID"])) {
            return;
        }

        $company = $auth->getResult();
        if (!empty($company['IS_DATABASE']) && !empty($record['INVOICE_ID'])) {
            $sale = $loader->select(['ID', 'VCH_TYPE', 'CATEGORY'], tableName::T_INV_VOUCHER_MASTER)
                    ->where(['ID' => $record['INVOICE_ID']])->fetchRow();
            if ($sale && $sale['VCH_TYPE'] === voucherNames::SALE && $sale['CATEGORY'] === voucherNames::SALE) {
                echo json_encode([
                    'SUCCESS' => 0,
                    'MESSAGE' => 'Open the saved sale and use its E-Way Bill panel.',
                    'SALE_URL' => '/voucher/sale/' . rawurlencode((string)$sale['ID']) . '?eway_bill=1&environment=production',
                ]);
                return;
            }
        }
        $credentials = $loader->select([" * "], tableName::E_INVOICE_CREDENTIALS)->where(["API_ID" => "EWAYBILL"])->fetchRow();
        if (!$credentials) {
            $credentials = $loader->select([" * "], tableName::E_INVOICE_CREDENTIALS)->fetchRow();
        }
        $payload = json_decode($record["API_REQUEST_RAW"], true);
        if (empty($payload)) {
            $payload = $this->generate_ewaybill_api_payload($record);
        }

        if (!class_exists('MyGstCafeEwayClient')) {
            require_once core_path . '/MyGstCafeEwayClient.php';
        }
        $client = new MyGstCafeEwayClient($credentials);
        $apiResult = $client->generateEwayBill($payload);
        $timestamp = Dates::get_current_millis();

        if ($apiResult["SUCCESS"] == 1) {
            $data = $apiResult["DATA"] ?: $apiResult["RAW"];
            $ewbNo = strval(isset($data['ewayBillNo']) ? $data['ewayBillNo'] : (isset($data['EwbNo']) ? $data['EwbNo'] : ""));
            $ewbDate = strval(isset($data['ewayBillDate']) ? $data['ewayBillDate'] : (isset($data['EwbDt']) ? $data['EwbDt'] : date("d/m/Y H:i:s")));
            $validTill = strval(isset($data['validUpto']) ? $data['validUpto'] : (isset($data['EwbValidTill']) ? $data['EwbValidTill'] : date("d/m/Y 23:59:59", strtotime("+2 days"))));
            $pdfUrl = strval(isset($data['pdf_url']) ? $data['pdf_url'] : (isset($data['url']) ? $data['url'] : "https://ewaybillgst.gov.in/pdf/" . $ewbNo));

            $updateData = [
                "API_STATUS" => "CONVERTED",
                "EWB_NO" => $ewbNo,
                "EWB_DATE" => $ewbDate,
                "EWB_VALID_TILL" => $validTill,
                "EWB_STATUS" => "ACT",
                "EWB_GENERATE_STATUS" => 1,
                "EWAYBILL_PDF_URL" => $pdfUrl,
                "API_RESPONSE_RAW" => is_string($apiResult['RAW']) ? $apiResult['RAW'] : json_encode($apiResult['RAW']),
                "LAST_API_CALL" => $timestamp,
                "UPDATE_ON" => $timestamp
            ];
            $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($updateData)->update(["ID" => $id]);

            // Keep T_INV_VOUCHER_MASTER in sync
            if (!empty($record["INVOICE_ID"])) {
                $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns([
                    "EWAY_BILL_NO" => $ewbNo,
                    "EWAY_BILL_DATE" => $ewbDate,
                    "EWAY_BILL_VALID_UPTO" => $validTill,
                    "EWAY_BILL_VALID_TILL" => $validTill,
                    "EWAY_BILL_STATUS" => "GENERATED",
                    "EWAY_BILL_PDF_URL" => $pdfUrl,
                    "E_INVOICE_STATUS" => "CONVERTED"
                ])->update(["ID" => $record["INVOICE_ID"]]);
            }

            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "E-Way Bill Generated Successfully",
                "DATA" => $data,
                "EWAY_BILL_NO" => $ewbNo,
                "EWAY_BILL_DATE" => $ewbDate,
                "VALID_UPTO" => $validTill,
                "PDF_URL" => $pdfUrl
            ]);
        } else {
            $errorMsg = !empty($apiResult['MESSAGE']) ? $apiResult['MESSAGE'] : "API Error";
            $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns([
                "ERROR_MESSAGE" => $errorMsg,
                "API_RESPONSE_RAW" => is_string($apiResult['RAW']) ? $apiResult['RAW'] : json_encode($apiResult['RAW']),
                "LAST_API_CALL" => $timestamp,
                "UPDATE_ON" => $timestamp
            ])->update(["ID" => $id]);
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => $errorMsg, "DEBUG" => $apiResult]);
        }
    }

    public function get_irn_details($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);
        $save = new DbCompanySave($this->database);

        $record = $loader->select(["*"], tableName::EWAYBILL_EINVOICE)->where(["ID" => $id])->fetchRow();
        if ($this->readManagedIrn($auth, $record ?: [], $id)) {
            return;
        }
        if (!$record || empty($record['IRN'])) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "IRN_NOT_FOUND_IN_RECORD"]);
            return;
        }

        $sellerData = $loader->select([" * "], tableName::E_INVOICE_CREDENTIALS)->fetchRow();

        try {
            $profilePassword = GstProfilePassword::read($sellerData ?: []);
        } catch (GstProfilePasswordException $error) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => $error->getMessage()]);
            return;
        }

        $isLive = (isset($sellerData['IS_LIVE_ENVIRONMENT']) && $sellerData['IS_LIVE_ENVIRONMENT'] == 1);
        $baseUrl = $isLive ? "https://api.mygstcafe.com" : "https://testapi.mygstcafe.com";
        $url = $baseUrl . "/eicore/v1.03//Invoice/irn/" . $record['IRN'];

        $headers = array(
            "Content-Type: application/json",
            "GSTIN: " . (isset($sellerData["GSTIN"]) ? $sellerData["GSTIN"] : ""),
            "CustomerName: " . (isset($sellerData["CUSTOMER_NAME"]) ? $sellerData["CUSTOMER_NAME"] : ""),
            "Branch: " . (isset($sellerData["BRANCH"]) ? $sellerData["BRANCH"] : ""),
            "UserName: " . (isset($sellerData["USERNAME"]) ? $sellerData["USERNAME"] : ""),
            "Password: " . $profilePassword,
            "CustomerId: " . (isset($sellerData["CUSTOMER_ID"]) ? $sellerData["CUSTOMER_ID"] : ""),
            "APIId: " . (isset($sellerData["API_ID"]) ? $sellerData["API_ID"] : ""),
            "APISecret: " . (isset($sellerData["API_SECRET"]) ? $sellerData["API_SECRET"] : ""),
            "Source: " . (isset($sellerData["SOURCE"]) ? $sellerData["SOURCE"] : "ERP")
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "CURL_ERROR: " . $curlError]);
            return;
        }

        $resData = json_decode($response, true);
        $timestamp = Dates::get_current_millis();

        if ($httpCode == 200 || $httpCode == 201) {
            if (isset($resData['status_cd']) && $resData['status_cd'] == 1) {
                $data = isset($resData['data']) ? $resData['data'] : (isset($resData['response_data']) ? $resData['response_data'] : (isset($resData['Data']) ? $resData['Data'] : $resData));

                $ewbNo = isset($data['EwbNo']) ? $data['EwbNo'] : (isset($data['ewb_no']) ? $data['ewb_no'] : "");

                $signedQrCode = isset($data['signed_qr_code']) ? $data['signed_qr_code'] : (isset($data['SignedQRCode']) ? $data['SignedQRCode'] : (isset($data['SignedQrCode']) ? $data['SignedQrCode'] : ""));
                $qrCodeUrl = isset($record['QR_CODE_URL']) ? $record['QR_CODE_URL'] : "";

                if (empty($qrCodeUrl) && !empty($signedQrCode)) {
                    $comp = isset($record['COMPANY_ID']) ? $record['COMPANY_ID'] : "0";
                    $qrCodeUrl = $this->save_qr_image($signedQrCode, $comp);
                }

                $updateData = [
                    "API_STATUS" => "CONVERTED",
                    "IRN" => isset($data['irn']) ? $data['irn'] : (isset($data['Irn']) ? $data['Irn'] : $record['IRN']),
                    "ACK_NO" => isset($data['ack_no']) ? $data['ack_no'] : (isset($data['AckNo']) ? $data['AckNo'] : ""),
                    "ACK_DATE" => isset($data['ack_date']) ? $data['ack_date'] : (isset($data['AckDt']) ? $data['AckDt'] : ""),
                    "SIGNED_QR_CODE" => $signedQrCode,
                    "QR_CODE_URL" => $qrCodeUrl,
                    "SIGNED_INVOICE" => isset($data['signed_invoice']) ? $data['signed_invoice'] : (isset($data['SignedInvoice']) ? $data['SignedInvoice'] : ""),
                    "EWB_NO" => $ewbNo,
                    "EWB_DATE" => isset($data['EwbDt']) ? $data['EwbDt'] : (isset($data['ewb_date']) ? $data['ewb_date'] : ""),
                    "EWB_VALID_TILL" => isset($data['EwbValidTill']) ? $data['EwbValidTill'] : (isset($data['ewb_valid_till']) ? $data['ewb_valid_till'] : ""),
                    "IRN_STATUS" => isset($data['Status']) ? $data['Status'] : (isset($data['status']) ? $data['status'] : "ACT"),
                    "EWB_STATUS" => !empty($ewbNo) ? "ACT" : "",
                    "EWB_GENERATE_STATUS" => !empty($ewbNo) ? 1 : 0,
                    "API_RESPONSE_RAW" => $response,
                    "LAST_API_CALL" => $timestamp,
                    "UPDATE_ON" => $timestamp
                ];
                $save->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($updateData)->update(["ID" => $id]);

                echo json_encode(["SUCCESS" => 1, "MESSAGE" => "IRN Details Fetched Successfully", "DATA" => $data]);
            } else {
                $errorMsg = isset($resData['message']) ? $resData['message'] : "API Error";
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => $errorMsg, "DEBUG" => $resData]);
            }
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "API_ERROR", "STATUS" => $httpCode, "RESPONSE" => $response]);
        }
    }

    public function get_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);

        $scopes = ['IRN' => GstDocumentWritePolicy::legacyScope($auth->getId(), 'IRN'), 'EWB' => GstDocumentWritePolicy::legacyScope($auth->getId(), 'EWB')];
        $managed = $scopes['IRN'] || $scopes['EWB'];
        if ($managed && (!Session::is_login() || (!Session::isAdmin() && !Session::admin_access()) || (int)Session::getCompanyId() !== (int)$auth->getId())) {
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'UNAUTHORIZED', 'RS' => []]);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $startTime = Dates::get_first_millis($arr["START_DATE"]);
        $endTime = Dates::get_last_millis($arr["END_DATE"]);

        $scopeFilter = !empty($auth->getResult()['IS_DATABASE'])
            ? '(COMPANY_ID = ? OR COMPANY_ID = 0 OR COMPANY_ID IS NULL)' : 'COMPANY_ID = ?';
        $results = $loader->select(array("*"), tableName::EWAYBILL_EINVOICE)
                ->filter("CREATE_ON >= ? AND CREATE_ON <= ? AND IS_ACTIVE = 1 AND $scopeFilter", [($startTime * 1000), ($endTime * 1000), $auth->getId()])
                ->fetchAll();
        if ($managed) {
            try {
                $results = $this->applyManagedReport($auth, $results ?: [], $scopes);
            } catch (Exception $error) {
                error_log('Legacy GST report read failed: ' . get_class($error));
                echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Open the GST Document Register to view saved documents.', 'RS' => []]);
                return;
            }
        }

        if (count($results) > 0) {
            echo json_encode(array("SUCCESS" => 1, "RS" => $results));
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "NO_DATA_FOUND", "RS" => array()));
        }
    }

    public function save_credentials() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany() || (int)$auth->getId() <= 0) {
            echo json_encode(["SUCCESS" => -1, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }

        try {
            $input = filter_input_array(INPUT_POST) ?: [];
            $id = filter_var(isset($input['ID']) && $input['ID'] !== '' ? $input['ID'] : 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($id === false || !empty($input['API_KEY']) || !empty($input['API_SECRET']) || !empty($input['CUSTOMER_ID'])) {
                throw new InvalidArgumentException('Use GST Setup to manage the taxpayer profile and server configuration for MyGSTCafe ASP credentials.');
            }
            $loader = new DbCompanyLoader($auth->getDatabase());
            $pdo = $loader->getPdo();
            $companyId = (int)$auth->getId();
            $current = [];
            if ($id > 0) {
                foreach (GstSetupProfiles::all($pdo, $companyId) as $profile) {
                    if ((int)$profile['ID'] === $id) {
                        $current = $profile;
                        break;
                    }
                }
                if (!$current) {
                    throw new InvalidArgumentException('Select a valid taxpayer profile in GST Setup.');
                }
            }
            if (!isset($input['COMPANY_GSTIN']) && isset($input['GSTIN'])) {
                $input['COMPANY_GSTIN'] = $input['GSTIN'];
            }
            $profile = array_replace(['API_ID' => 'EINVOICE', 'IS_LIVE_ENVIRONMENT' => '0', 'COMPANY_GSTIN' => '', 'USERNAME' => '', 'PASSWORD' => ''], $current, $input);
            foreach (['API_ID', 'IS_LIVE_ENVIRONMENT', 'COMPANY_GSTIN', 'USERNAME', 'PASSWORD'] as $field) {
                if (!is_scalar($profile[$field])) {
                    throw new InvalidArgumentException('Enter a valid GSTIN, environment and API login.');
                }
            }
            $savedId = GstSetupProfiles::save($pdo, $companyId, $id, (string)$profile['API_ID'], (string)$profile['IS_LIVE_ENVIRONMENT'],
                strtoupper(trim((string)$profile['COMPANY_GSTIN'])), trim((string)$profile['USERNAME']), (string)$profile['PASSWORD'], false);
            $response = ["SUCCESS" => $savedId, "MESSAGE" => $id > 0 ? "TXN_UPDATED" : "TXN_INSERTED"];
        } catch (InvalidArgumentException $error) {
            $response = ["SUCCESS" => 0, "MESSAGE" => $error->getMessage()];
        } catch (GstProfilePasswordException $error) {
            $response = ["SUCCESS" => 0, "MESSAGE" => $error->getMessage()];
        } catch (Exception $error) {
            $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED"];
        }
        echo json_encode($response);
    }

    public function submit_convert_einvoice() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = [];

        $this->database = $auth->getDatabase();
        $this->user_id = $auth->getUid();

        $arr = filter_input_array(INPUT_POST);
        if ($this->redirectManagedWrite($auth, 'IRN', isset($arr["INVOICE_ID"]) ? $arr["INVOICE_ID"] : 0)) {
            return;
        }
        $id = $arr["ID"];
        unset($arr["ID"]);

        $arr["API_REQUEST_RAW"] = json_encode($this->generate_api_payload($arr));

        $db = new DbCompanySave($this->database);
        $load = new DbCompanyLoader($this->database);
        if ($id > 0) {
            $arr["UPDATE_ON"] = Dates::get_current_millis();
            $arr["UPDATE_BY"] = $this->user_id;
            $up = $db->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($arr)->update(["ID" => $id]);
            if ($up >= 0) {
                $data = $load->select([" * "], tableName::EWAYBILL_EINVOICE)->where(["ID" => $id])->fetchRow();
                $response["SUCCESS"] = $id;
                $response["MESSAGE"] = "TXN_UPDATED";
                $response["RS"] = $data;
            }
        } else {
            $arr["CREATE_ON"] = Dates::get_current_millis();
            $arr["CREATE_BY"] = $this->user_id;
            $sv = $db->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($arr)->insert();
            if ($sv > 0) {
                $db->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns(array("E_INVOICE_STATUS" => "CONVERTED"))
                        ->update(array("ID" => $arr["INVOICE_ID"]));
                $data = $load->select([" * "], tableName::EWAYBILL_EINVOICE)->where(["ID" => $sv])->fetchRow();
                $response["SUCCESS"] = $sv;
                $response["MESSAGE"] = "TXN_CREATED";
                $response["RS"] = $data;
            }
        }
    }

    public function submit_convert_ewaybill() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = [];

        $this->database = $auth->getDatabase();
        $this->user_id = $auth->getUid();

        $arr = filter_input_array(INPUT_POST);
        if ($this->redirectManagedWrite($auth, 'EWB', isset($arr["INVOICE_ID"]) ? $arr["INVOICE_ID"] : 0)) {
            return;
        }
        $id = $arr["ID"];
        unset($arr["ID"]);

        $arr["API_REQUEST_RAW"] = json_encode($this->generate_ewaybill_api_payload($arr));

        $db = new DbCompanySave($this->database);
        $load = new DbCompanyLoader($this->database);
        if ($id > 0) {
            $arr["UPDATE_ON"] = Dates::get_current_millis();
            $arr["UPDATE_BY"] = $this->user_id;
            $up = $db->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($arr)->update(["ID" => $id]);
            if ($up >= 0) {
                $data = $load->select([" * "], tableName::EWAYBILL_EINVOICE)->where(["ID" => $id])->fetchRow();
                $response["SUCCESS"] = $id;
                $response["MESSAGE"] = "TXN_UPDATED";
                $response["RS"] = $data;
            }
        } else {
            $arr["CREATE_ON"] = Dates::get_current_millis();
            $arr["CREATE_BY"] = $this->user_id;
            $sv = $db->set_table(tableName::EWAYBILL_EINVOICE)->set_columns($arr)->insert();
            if ($sv > 0) {
                $db->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns(array("E_INVOICE_STATUS" => "CONVERTED"))
                        ->update(array("ID" => $arr["INVOICE_ID"]));
                $data = $load->select([" * "], tableName::EWAYBILL_EINVOICE)->where(["ID" => $sv])->fetchRow();
                $response["SUCCESS"] = $sv;
                $response["MESSAGE"] = "TXN_CREATED";
                $response["RS"] = $data;
            }
        }
        echo json_encode($response);
    }

    private function generate_ewaybill_api_payload($data) {
        $itemList = isset($data["ITEM_LIST_JSON"]) ? json_decode($data["ITEM_LIST_JSON"], true) : [];
        if (!is_array($itemList)) {
            $itemList = [];
        }

        $ewaybillItemList = [];
        foreach ($itemList as $index => $item) {
            $gstRt = (float) (isset($item["GstRt"]) ? $item["GstRt"] : 0);
            $cgstAmt = (float) (isset($item["CgstAmt"]) ? $item["CgstAmt"] : 0);
            $sgstAmt = (float) (isset($item["SgstAmt"]) ? $item["SgstAmt"] : 0);
            $igstAmt = (float) (isset($item["IgstAmt"]) ? $item["IgstAmt"] : 0);
            $isIgstItem = ($igstAmt > 0) || (isset($data["IGST_ON_INTRA"]) && $data["IGST_ON_INTRA"] == "Y") || (!empty($data["TOTAL_IGST_VALUE"]) && floatval($data["TOTAL_IGST_VALUE"]) > 0);

            $cgstRate = $isIgstItem ? 0.0 : ($cgstAmt > 0 ? $gstRt / 2 : ($gstRt / 2));
            $sgstRate = $isIgstItem ? 0.0 : ($sgstAmt > 0 ? $gstRt / 2 : ($gstRt / 2));
            $igstRate = $isIgstItem ? $gstRt : 0.0;

            $ewaybillItemList[] = [
                "productName" => $this->clean_str(isset($item["PrdDesc"]) ? $item["PrdDesc"] : "", 3, 100, true),
                "productDesc" => $this->clean_str(isset($item["PrdDesc"]) ? $item["PrdDesc"] : "", 3, 100, true),
                "hsnCode" => (int) (isset($item["HsnCd"]) ? $item["HsnCd"] : 0),
                "quantity" => round((isset($item['Qty']) ? (float) $item['Qty'] : 0.0)
                    + (isset($item['FreeQty']) ? (float) $item['FreeQty'] : 0.0), 2),
                "qtyUnit" => isset($item["Unit"]) ? $item["Unit"] : "NOS",
                "cgstRate" => round($cgstRate, 2),
                "sgstRate" => round($sgstRate, 2),
                "igstRate" => round($igstRate, 2),
                "cessRate" => (float) (isset($item["CesRt"]) ? $item["CesRt"] : 0),
                "cessNonadvol" => round((float) (isset($item["CesNonAdvlAmt"]) ? $item["CesNonAdvlAmt"] : 0), 2),
                "taxableAmount" => round((float) (isset($item["AssAmt"]) ? $item["AssAmt"] : 0), 2)
            ];
        }

        $subSupplyType = "1";
        if (isset($data["SUB_SUPPLY_TYPE"])) {
            if (is_numeric($data["SUB_SUPPLY_TYPE"])) {
                $subSupplyType = (string) $data["SUB_SUPPLY_TYPE"];
            } else {
                $sub = strtolower($data["SUB_SUPPLY_TYPE"]);
                if (strpos($sub, "supply") !== false)
                    $subSupplyType = "1";
                elseif (strpos($sub, "import") !== false)
                    $subSupplyType = "2";
                elseif (strpos($sub, "export") !== false)
                    $subSupplyType = "3";
                elseif (strpos($sub, "job") !== false)
                    $subSupplyType = "4";
                elseif (strpos($sub, "own") !== false)
                    $subSupplyType = "5";
                elseif (strpos($sub, "return") !== false)
                    $subSupplyType = "7";
                else
                    $subSupplyType = "8";
            }
        }

        $transactionType = 1;
        if (isset($data["TRANSACTION_TYPE"])) {
            if (is_numeric($data["TRANSACTION_TYPE"])) {
                $transactionType = (int) $data["TRANSACTION_TYPE"];
            } else {
                $trans = strtolower($data["TRANSACTION_TYPE"]);
                if (strpos($trans, "regular") !== false)
                    $transactionType = 1;
                elseif (strpos($trans, "bill to") !== false)
                    $transactionType = 2;
                elseif (strpos($trans, "bill from") !== false)
                    $transactionType = 3;
                elseif (strpos($trans, "combination") !== false)
                    $transactionType = 4;
            }
        }

        return [
            "supplyType" => (isset($data["SUPPLY_TYPE"]) && (strpos($data["SUPPLY_TYPE"], "B") === 0 || $data["SUPPLY_TYPE"] === "O")) ? "O" : "I",
            "subSupplyType" => $subSupplyType,
            "subSupplyDesc" => isset($data["SUB_SUPPLY_DESC"]) ? $data["SUB_SUPPLY_DESC"] : "",
            "docType" => (isset($data["DOCUMENT_TYPE"]) && $data["DOCUMENT_TYPE"] === "Invoice") ? "INV" : (isset($data["DOCUMENT_TYPE"]) ? $data["DOCUMENT_TYPE"] : "INV"),
            "docNo" => isset($data["DOCUMENT_NUMBER"]) ? $data["DOCUMENT_NUMBER"] : "",
            "docDate" => isset($data["DOCUMENT_DATE"]) ? $data["DOCUMENT_DATE"] : "",
            "fromGstin" => isset($data["SELLER_GSTIN"]) ? $data["SELLER_GSTIN"] : "",
            "fromTrdName" => $this->clean_str(isset($data["SELLER_LEGAL_NAME"]) ? $data["SELLER_LEGAL_NAME"] : "", 3, 100, true),
            "fromAddr1" => $this->clean_str(isset($data["SELLER_ADDRESS1"]) ? $data["SELLER_ADDRESS1"] : "", 1, 100, true),
            "fromAddr2" => $this->clean_str(isset($data["SELLER_ADDRESS2"]) ? $data["SELLER_ADDRESS2"] : "", 3, 100),
            "fromPlace" => $this->clean_str(isset($data["SELLER_LOCATION"]) ? $data["SELLER_LOCATION"] : "", 3, 50, true),
            "fromPincode" => (int) (isset($data["SELLER_PINCODE"]) ? $data["SELLER_PINCODE"] : 0),
            "actFromStateCode" => (int) (isset($data["SELLER_STATE_CODE"]) ? $data["SELLER_STATE_CODE"] : 0),
            "fromStateCode" => (int) (isset($data["SELLER_STATE_CODE"]) ? $data["SELLER_STATE_CODE"] : 0),
            "toGstin" => isset($data["BUYER_GSTIN"]) ? $data["BUYER_GSTIN"] : "",
            "toTrdName" => $this->clean_str(isset($data["BUYER_LEGAL_NAME"]) ? $data["BUYER_LEGAL_NAME"] : "", 3, 100, true),
            "toAddr1" => $this->clean_str(isset($data["BUYER_ADDRESS1"]) ? $data["BUYER_ADDRESS1"] : "", 1, 100, true),
            "toAddr2" => $this->clean_str(isset($data["BUYER_ADDRESS2"]) ? $data["BUYER_ADDRESS2"] : "", 3, 100),
            "toPlace" => $this->clean_str(isset($data["BUYER_LOCATION"]) ? $data["BUYER_LOCATION"] : "", 3, 50, true),
            "toPincode" => (int) (isset($data["BUYER_PINCODE"]) ? $data["BUYER_PINCODE"] : 0),
            "actToStateCode" => (int) (isset($data["BUYER_STATE_CODE"]) ? $data["BUYER_STATE_CODE"] : 0),
            "toStateCode" => (int) (isset($data["BUYER_STATE_CODE"]) ? $data["BUYER_STATE_CODE"] : 0),
            "transactionType" => $transactionType,
            "otherValue" => (string) (isset($data["ROUND_OFF_AMOUNT"]) ? $data["ROUND_OFF_AMOUNT"] : 0),
            "totalValue" => round((float) (isset($data["TOTAL_ASSESSABLE_VALUE"]) ? $data["TOTAL_ASSESSABLE_VALUE"] : 0), 2),
            "cgstValue" => round((float) (isset($data["TOTAL_CGST_VALUE"]) ? $data["TOTAL_CGST_VALUE"] : 0), 2),
            "sgstValue" => round((float) (isset($data["TOTAL_SGST_VALUE"]) ? $data["TOTAL_SGST_VALUE"] : 0), 2),
            "igstValue" => round((float) (isset($data["TOTAL_IGST_VALUE"]) ? $data["TOTAL_IGST_VALUE"] : 0), 2),
            "cessValue" => round((float) (isset($data["TOTAL_CESS_VALUE"]) ? $data["TOTAL_CESS_VALUE"] : 0), 2),
            "cessNonAdvolValue" => round((float) (isset($data["CESS_NONADVOL_VALUE"]) ? $data["CESS_NONADVOL_VALUE"] : 0), 2),
            "totInvValue" => round((float) (isset($data["TOTAL_INVOICE_VALUE"]) ? $data["TOTAL_INVOICE_VALUE"] : 0), 2),
            "transporterId" => isset($data["TRANSPORTER_ID"]) ? $data["TRANSPORTER_ID"] : "",
            "transporterName" => isset($data["TRANSPORTER_NAME"]) ? $data["TRANSPORTER_NAME"] : "",
            "transDocNo" => isset($data["TRANSPORTER_DOC_NO"]) ? $data["TRANSPORTER_DOC_NO"] : "",
            "transMode" => isset($data["TRANSPORT_MODE_CODE"]) ? $data["TRANSPORT_MODE_CODE"] : "1",
            "transDistance" => (string) (isset($data["TRANSPORT_DISTANCE"]) ? $data["TRANSPORT_DISTANCE"] : "0"),
            "transDocDate" => isset($data["TRANSPORTER_DOC_DATE"]) ? $data["TRANSPORTER_DOC_DATE"] : "",
            "vehicleNo" => isset($data["VEHICLE_NO"]) ? $data["VEHICLE_NO"] : "",
            "vehicleType" => isset($data["VEHICLE_TYPE"]) ? $data["VEHICLE_TYPE"] : "R",
            "itemList" => $ewaybillItemList
        ];
    }

    private function generate_api_payload($data) {
        $itemList = isset($data["ITEM_LIST_JSON"]) ? json_decode($data["ITEM_LIST_JSON"], true) : [];
        if (!is_array($itemList)) {
            $itemList = [];
        }

        // Clean and round items
        foreach ($itemList as $index => &$item) {
            $item["SlNo"] = (string) ($index + 1);
            $item["IsServc"] = (isset($item["IsServc"]) && !empty($item["IsServc"])) ? $item["IsServc"] : "N";
            $item["HsnCd"] = isset($item["HsnCd"]) ? (string) $item["HsnCd"] : "";

            // Rounding to 2 decimal places for regex matching ^\d+.?\d{0,2}$
            $item["Qty"] = round((float) (isset($item["Qty"]) ? $item["Qty"] : 0), 2);
            $item["UnitPrice"] = round((float) (isset($item["UnitPrice"]) ? $item["UnitPrice"] : 0), 2);
            $item["TotAmt"] = round((float) (isset($item["TotAmt"]) ? $item["TotAmt"] : 0), 2);
            $item["Discount"] = round((float) (isset($item["Discount"]) ? $item["Discount"] : 0), 2);
            $item["PreTaxVal"] = round((float) (isset($item["PreTaxVal"]) ? $item["PreTaxVal"] : 0), 2);
            $item["AssAmt"] = round((float) (isset($item["AssAmt"]) ? $item["AssAmt"] : 0), 2);
            $item["GstRt"] = (float) (isset($item["GstRt"]) ? $item["GstRt"] : 0);
            $item["IgstAmt"] = round((float) (isset($item["IgstAmt"]) ? $item["IgstAmt"] : 0), 2);
            $item["CgstAmt"] = round((float) (isset($item["CgstAmt"]) ? $item["CgstAmt"] : 0), 2);
            $item["SgstAmt"] = round((float) (isset($item["SgstAmt"]) ? $item["SgstAmt"] : 0), 2);
            $item["CesAmt"] = round((float) (isset($item["CesAmt"]) ? $item["CesAmt"] : 0), 2);
            $item["CesRt"] = (float) (isset($item["CesRt"]) ? $item["CesRt"] : 0);
            $item["TotItemVal"] = round((float) (isset($item["TotItemVal"]) ? $item["TotItemVal"] : 0), 2);

            // Add Batch Details if available
            if (!empty($item["BatchNo"])) {
                $item["BchDtls"] = [
                    "Nm" => $item["BatchNo"],
                    "ExpDt" => isset($item["ExpDate"]) ? $item["ExpDate"] : null,
                    "WrDt" => isset($item["MfgDate"]) ? $item["MfgDate"] : null
                ];
            }
        }

        $payload = [
            "Version" => isset($data["VERSION"]) ? $data["VERSION"] : "1.1",
            "TranDtls" => [
                "TaxSch" => isset($data["TAX_SCHEME"]) ? $data["TAX_SCHEME"] : "GST",
                "SupTyp" => isset($data["SUPPLY_TYPE"]) ? $data["SUPPLY_TYPE"] : "B2B",
                "RegRev" => (isset($data["REVERSE_CHARGE"]) && $data["REVERSE_CHARGE"] == "Y") ? "Y" : "N",
                "EcmGstin" => !empty($data["ECM_GSTIN"]) ? $data["ECM_GSTIN"] : null,
                "IgstOnIntra" => (isset($data["IGST_ON_INTRA"]) && $data["IGST_ON_INTRA"] == "Y") ? "Y" : "N"
            ],
            "DocDtls" => [
                "Typ" => isset($data["DOCUMENT_TYPE"]) ? $data["DOCUMENT_TYPE"] : "INV",
                "No" => isset($data["DOCUMENT_NUMBER"]) ? $data["DOCUMENT_NUMBER"] : "",
                "Dt" => isset($data["DOCUMENT_DATE"]) ? $data["DOCUMENT_DATE"] : ""
            ],
            "SellerDtls" => [
                "Gstin" => isset($data["SELLER_GSTIN"]) ? $data["SELLER_GSTIN"] : "",
                "LglNm" => $this->clean_str(isset($data["SELLER_LEGAL_NAME"]) ? $data["SELLER_LEGAL_NAME"] : "", 3, 100, true),
                "TrdNm" => $this->clean_str(isset($data["SELLER_TRADE_NAME"]) ? $data["SELLER_TRADE_NAME"] : "", 3, 100),
                "Addr1" => $this->clean_str(isset($data["SELLER_ADDRESS1"]) ? $data["SELLER_ADDRESS1"] : "", 1, 100, true),
                "Addr2" => $this->clean_str(isset($data["SELLER_ADDRESS2"]) ? $data["SELLER_ADDRESS2"] : "", 3, 100),
                "Loc" => $this->clean_str(isset($data["SELLER_LOCATION"]) ? $data["SELLER_LOCATION"] : "", 3, 50, true),
                "Pin" => (int) (isset($data["SELLER_PINCODE"]) ? $data["SELLER_PINCODE"] : 0),
                "Stcd" => str_pad(isset($data["SELLER_STATE_CODE"]) ? $data["SELLER_STATE_CODE"] : "", 2, "0", STR_PAD_LEFT),
                "Ph" => $this->clean_str(isset($data["SELLER_PHONE"]) ? $data["SELLER_PHONE"] : "", 6, 12),
                "Em" => $this->clean_str(isset($data["SELLER_EMAIL"]) ? $data["SELLER_EMAIL"] : "", 6, 100)
            ],
            "BuyerDtls" => [
                "Gstin" => isset($data["BUYER_GSTIN"]) ? $data["BUYER_GSTIN"] : "",
                "LglNm" => $this->clean_str(isset($data["BUYER_LEGAL_NAME"]) ? $data["BUYER_LEGAL_NAME"] : "", 3, 100, true),
                "TrdNm" => $this->clean_str(isset($data["BUYER_TRADE_NAME"]) ? $data["BUYER_TRADE_NAME"] : "", 3, 100),
                "Pos" => str_pad(isset($data["BUYER_POS"]) ? $data["BUYER_POS"] : "", 2, "0", STR_PAD_LEFT),
                "Addr1" => $this->clean_str(isset($data["BUYER_ADDRESS1"]) ? $data["BUYER_ADDRESS1"] : "", 1, 100, true),
                "Addr2" => $this->clean_str(isset($data["BUYER_ADDRESS2"]) ? $data["BUYER_ADDRESS2"] : "", 3, 100),
                "Loc" => $this->clean_str(isset($data["BUYER_LOCATION"]) ? $data["BUYER_LOCATION"] : "", 3, 50, true),
                "Pin" => (int) (isset($data["BUYER_PINCODE"]) ? $data["BUYER_PINCODE"] : 0),
                "Stcd" => str_pad(isset($data["BUYER_STATE_CODE"]) ? $data["BUYER_STATE_CODE"] : "", 2, "0", STR_PAD_LEFT),
                "Ph" => $this->clean_str(isset($data["BUYER_PHONE"]) ? $data["BUYER_PHONE"] : "", 6, 12),
                "Em" => $this->clean_str(isset($data["BUYER_EMAIL"]) ? $data["BUYER_EMAIL"] : "", 6, 100)
            ],
            "DispDtls" => null,
            "ShipDtls" => null,
            "ItemList" => $itemList,
            "ValDtls" => [
                "AssVal" => round((float) (isset($data["TOTAL_ASSESSABLE_VALUE"]) ? $data["TOTAL_ASSESSABLE_VALUE"] : 0), 2),
                "CgstVal" => round((float) (isset($data["TOTAL_CGST_VALUE"]) ? $data["TOTAL_CGST_VALUE"] : 0), 2),
                "SgstVal" => round((float) (isset($data["TOTAL_SGST_VALUE"]) ? $data["TOTAL_SGST_VALUE"] : 0), 2),
                "IgstVal" => round((float) (isset($data["TOTAL_IGST_VALUE"]) ? $data["TOTAL_IGST_VALUE"] : 0), 2),
                "CesVal" => round((float) (isset($data["TOTAL_CESS_VALUE"]) ? $data["TOTAL_CESS_VALUE"] : 0), 2),
                "StCesVal" => round((float) (isset($data["TOTAL_CESS_VALUE_OF_STATE"]) ? $data["TOTAL_CESS_VALUE_OF_STATE"] : 0), 2),
                "Discount" => round((float) (isset($data["TOTAL_DISCOUNT"]) ? $data["TOTAL_DISCOUNT"] : 0), 2),
                "OthChrg" => round((float) (isset($data["TOTAL_OTHER_CHARGE"]) ? $data["TOTAL_OTHER_CHARGE"] : 0), 2),
                "RndOffAmt" => round((float) (isset($data["ROUND_OFF_AMOUNT"]) ? $data["ROUND_OFF_AMOUNT"] : 0), 2),
                "TotInvVal" => round((float) (isset($data["TOTAL_INVOICE_VALUE"]) ? $data["TOTAL_INVOICE_VALUE"] : 0), 2),
                "TotInvValFc" => round((float) (isset($data["TOTAL_INVOICE_VALUE_FC"]) ? $data["TOTAL_INVOICE_VALUE_FC"] : 0), 2)
            ],
            "EwbDtls" => null
        ];

        // Only include EwbDtls if TransDocNo or VehNo is provided
        if (!empty($data["TRANSPORTER_DOC_NO"]) || !empty($data["VEHICLE_NO"])) {
            $payload["EwbDtls"] = [
                "TransId" => isset($data["TRANSPORTER_ID"]) ? $data["TRANSPORTER_ID"] : "",
                "TransName" => isset($data["TRANSPORTER_NAME"]) ? $data["TRANSPORTER_NAME"] : "",
                "TransMode" => isset($data["TRANSPORT_MODE_CODE"]) ? $data["TRANSPORT_MODE_CODE"] : "1",
                "Distance" => (int) (isset($data["TRANSPORT_DISTANCE"]) ? $data["TRANSPORT_DISTANCE"] : 0),
                "TransDocNo" => isset($data["TRANSPORTER_DOC_NO"]) ? $data["TRANSPORTER_DOC_NO"] : "",
                "TransDocDt" => isset($data["TRANSPORTER_DOC_DATE"]) ? $data["TRANSPORTER_DOC_DATE"] : "",
                "VehNo" => isset($data["VEHICLE_NO"]) ? $data["VEHICLE_NO"] : "",
                "VehType" => isset($data["VEHICLE_TYPE"]) ? $data["VEHICLE_TYPE"] : "R"
            ];
        }

        // Add DispDtls if provided
        if (!empty($data["DISPATCH_NAME"])) {
            $payload["DispDtls"] = [
                "Nm" => $this->clean_str($data["DISPATCH_NAME"], 3, 100, true),
                "Addr1" => $this->clean_str($data["DISPATCH_ADDRESS1"], 1, 100, true),
                "Addr2" => $this->clean_str($data["DISPATCH_ADDRESS2"], 3, 100),
                "Loc" => $this->clean_str($data["DISPATCH_LOCATION"], 3, 50, true),
                "Pin" => (int) $data["DISPATCH_PINCODE"],
                "Stcd" => str_pad($data["DISPATCH_STATE_CODE"], 2, "0", STR_PAD_LEFT)
            ];
        }

        // Add ShipDtls if provided
        if (!empty($data["SHIP_NAME"])) {
            $payload["ShipDtls"] = [
                "Gstin" => isset($data["SHIP_GSTIN"]) && !empty($data["SHIP_GSTIN"]) ? $data["SHIP_GSTIN"] : "URP",
                "LglNm" => $this->clean_str($data["SHIP_NAME"], 3, 100, true),
                "TrdNm" => $this->clean_str($data["SHIP_TRADE_NAME"], 3, 100),
                "Addr1" => $this->clean_str($data["SHIP_ADDRESS1"], 1, 100, true),
                "Addr2" => $this->clean_str($data["SHIP_ADDRESS2"], 3, 100),
                "Loc" => $this->clean_str($data["SHIP_LOCATION"], 3, 50, true),
                "Pin" => (int) $data["SHIP_PINCODE"],
                "Stcd" => str_pad($data["SHIP_STATE_CODE"], 2, "0", STR_PAD_LEFT)
            ];
        }

        // Add ExpDtls if provided
        if (!empty($data["EXPORT_COUNTRY"])) {
            $payload["ExpDtls"] = [
                "ShipBNo" => $this->clean_str(isset($data["EXPORT_SHIP_BILL_NO"]) ? $data["EXPORT_SHIP_BILL_NO"] : "", 1, 20),
                "ShipBDt" => isset($data["EXPORT_SHIP_BILL_DATE"]) ? $data["EXPORT_SHIP_BILL_DATE"] : null,
                "CntCode" => $data["EXPORT_COUNTRY"],
                "Port" => $this->clean_str(isset($data["PORT_CODE"]) ? $data["PORT_CODE"] : "", 1, 10),
                "ExpDuty" => round((float) (isset($data["EXPORT_DUTY"]) ? $data["EXPORT_DUTY"] : 0), 2),
                "ForCur" => isset($data["FOREIGN_CURRENCY"]) ? $data["FOREIGN_CURRENCY"] : null,
                "RefClm" => isset($data["REFUND_CLAIM"]) ? $data["REFUND_CLAIM"] : "N"
            ];
        }

        // Add RefDtls
        $refDtls = [];
        if (!empty($data["INVOICE_REMARKS"])) {
            $refDtls["InvRm"] = $this->clean_str($data["INVOICE_REMARKS"], 0, 100);
        }
        if (!empty($data["INVOICE_PERIOD_START"]) || !empty($data["INVOICE_PERIOD_END"])) {
            $refDtls["DocPerdDtls"] = [
                "InvStDt" => $data["INVOICE_PERIOD_START"],
                "InvEndDt" => $data["INVOICE_PERIOD_END"]
            ];
        }
        if (!empty($data["PO_REFERENCE"]) || !empty($data["CONTRACT_REFERENCE"]) || !empty($data["PROJECT_REFERENCE"])) {
            $refDtls["ContrDtls"] = [
                    [
                    "PORefr" => $this->clean_str($data["PO_REFERENCE"], 0, 100),
                    "PORefDt" => $data["PO_REFERENCE_DATE"],
                    "ProjRefr" => $this->clean_str($data["PROJECT_REFERENCE"], 0, 100),
                    "RecAdvRefr" => $this->clean_str($data["RECEIPT_ADVICE_NO"], 0, 100),
                    "RecAdvDt" => $data["RECEIPT_ADVICE_DATE"],
                    "ContrRefr" => $this->clean_str($data["CONTRACT_REFERENCE"], 0, 100)
                ]
            ];
        }
        if (!empty($data["PRECEDING_DOCUMENTS_JSON"])) {
            $precDocs = json_decode($data["PRECEDING_DOCUMENTS_JSON"], true);
            if (is_array($precDocs)) {
                $refDtls["PrecDocDtls"] = $precDocs;
            }
        }
        if (!empty($refDtls)) {
            $payload["RefDtls"] = $refDtls;
        }

        // Add PayDtls if available
        if (!empty($data["PAYMENT_MODE"])) {
            $payload["PayDtls"] = [
                "Nm" => $data["PAYEE_NAME"],
                "AccDet" => $data["BANK_ACCOUNT_NUMBER"],
                "Mode" => $data["PAYMENT_MODE"],
                "FinInsBr" => $data["IFSC_CODE"],
                "PayTerm" => $data["PAYMENT_TERMS"],
                "PayInstr" => $data["PAYMENT_INSTRUCTION"],
                "CrTrn" => isset($data["CREDIT_TRANSFER"]) ? $data["CREDIT_TRANSFER"] : null,
                "DirDr" => isset($data["DIRECT_DEBIT"]) ? $data["DIRECT_DEBIT"] : null,
                "CrDay" => (int) $data["CREDIT_DAYS"],
                "PaidAmt" => round((float) $data["PAID_AMOUNT"], 2),
                "PaymtDue" => round((float) $data["OUTSTANDING_AMOUNT"], 2)
            ];
        }

        return $payload;
    }

    private function clean_str($str, $minLen = 0, $maxLen = 100, $required = false) {
        $str = trim((string) $str);
        if (empty($str)) {
            return $required ? str_pad("", $minLen, "N/A") : null;
        }
        if (strlen($str) < $minLen) {
            return $required ? str_pad($str, $minLen, " ") : null;
        }
        return substr($str, 0, $maxLen);
    }

}
