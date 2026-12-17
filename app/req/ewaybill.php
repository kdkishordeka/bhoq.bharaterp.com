<?php

require_once __DIR__ . '/../core/GstDocumentWritePolicy.php';
require_once __DIR__ . '/../core/SaleInvoiceQuantity.php';

class ewaybill extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $companyId = 0;

    public function __construct() {
        parent::__construct();
    }

    private function legacyMutationRestricted(OpenAuth $auth, $saleId = null) {
        $scope = GstDocumentWritePolicy::legacyScope($auth->getId(), 'EWB');
        if (!$scope) {
            return false;
        }
        $response = [
            'SUCCESS' => 0,
            'MESSAGE' => 'Open the GST Document Register or the saved sale to perform this action.',
            'REGISTER_URL' => '/gst_documents?environment=' . $scope['environment'],
            'RS' => [],
        ];
        if ($scope['mode'] === 'paused') {
            $response['MESSAGE'] = 'E-Way Bill submissions are paused. Existing documents remain available in the register.';
        } elseif ((int)$saleId > 0) {
            $response['SALE_URL'] = '/voucher/sale/' . (int)$saleId . '?eway_bill=1&environment=' . $scope['environment'];
        }
        echo json_encode($response);
        return true;
    }

    /**
     * Get E-Way Bill details for an invoice from database
     */
    public function get_ewaybill_details($invoice_id) {
        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => array()
        );

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        $this->database = $auth->getDatabase();
        $db = new DbCompanyLoader($this->database);

        // First check in EWAYBILL_EINVOICE table
        $row = $db->select([" * "], tableName::EWAYBILL_EINVOICE)->where(["INVOICE_ID" => $invoice_id, "IS_ACTIVE" => 1])->fetchRow();
        if ($row) {
            $parsedItems = !empty($row['ITEM_LIST_JSON']) ? json_decode($row['ITEM_LIST_JSON'], true) : [];
            $needsRebuild = empty($parsedItems);
            if (!$needsRebuild) {
                $hasValidTaxable = false;
                foreach ($parsedItems as $it) {
                    if (!empty($it['AssAmt']) && floatval($it['AssAmt']) > 0) {
                        $hasValidTaxable = true;
                        break;
                    }
                }
                if (!$hasValidTaxable) {
                    $needsRebuild = true;
                }
            }

            if ($needsRebuild) {
                $items = $db->select(["*"], tableName::T_INV_VOUCHER)->filter("MASTER_ID = ? AND (MODULE_TYPE = 'SALE' OR VCH_TYPE = 'SALE') AND IS_ACTIVE = 1", [$invoice_id])->fetchAll();
                $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $invoice_id])->fetchRow();
                $isIgst = (!empty($row["TOTAL_IGST_VALUE"]) && floatval($row["TOTAL_IGST_VALUE"]) > 0) || (!empty($master["TAX_NAME"]) && strtoupper($master["TAX_NAME"]) === "IGST");

                $calc = $this->calculateAndFormatItems($items, $isIgst, $master ?: []);
                $row['ITEM_LIST_JSON'] = json_encode($calc['items']);
                if (floatval($row['TOTAL_ASSESSABLE_VALUE']) <= 0) {
                    $row['TOTAL_ASSESSABLE_VALUE'] = $calc['totalTaxable'];
                    $row['TOTAL_CGST_VALUE'] = $calc['totalCgst'];
                    $row['TOTAL_SGST_VALUE'] = $calc['totalSgst'];
                    $row['TOTAL_IGST_VALUE'] = $calc['totalIgst'];
                    $row['TOTAL_CESS_VALUE'] = $calc['totalCess'];
                    if (floatval($row['TOTAL_INVOICE_VALUE']) <= 0) {
                        $row['TOTAL_INVOICE_VALUE'] = $calc['totalInvoiceValue'];
                    }
                }
                // Persist the repaired items to DB
                $saveDb = new DbCompanySave($this->database);
                $saveDb->set_table(tableName::EWAYBILL_EINVOICE)->set_columns([
                    "ITEM_LIST_JSON" => $row['ITEM_LIST_JSON'],
                    "TOTAL_ASSESSABLE_VALUE" => $row['TOTAL_ASSESSABLE_VALUE'],
                    "TOTAL_CGST_VALUE" => $row['TOTAL_CGST_VALUE'],
                    "TOTAL_SGST_VALUE" => $row['TOTAL_SGST_VALUE'],
                    "TOTAL_IGST_VALUE" => $row['TOTAL_IGST_VALUE'],
                    "TOTAL_CESS_VALUE" => $row['TOTAL_CESS_VALUE'],
                    "TOTAL_INVOICE_VALUE" => $row['TOTAL_INVOICE_VALUE']
                ])->update(["ID" => $row["ID"]]);
            }

            $response["SUCCESS"] = $row["ID"];
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $row;
            echo json_encode($response);
            return;
        }

        // Fallback: check directly in T_INV_VOUCHER_MASTER and prefill
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $invoice_id])->fetchRow();
        if ($master) {
            $items = $db->select(["*"], tableName::T_INV_VOUCHER)->filter("MASTER_ID = ? AND (MODULE_TYPE = 'SALE' OR VCH_TYPE = 'SALE') AND IS_ACTIVE = 1", [$invoice_id])->fetchAll();
            $buyerData = !empty($master["LEDGER_ID"]) ? $db->select(["*"], "VIEW_LEDGER_LIST")->where(["ID" => $master["LEDGER_ID"]])->fetchRow() : [];
            $sellerData = $db->select([" * "], tableName::E_INVOICE_CREDENTIALS)->fetchRow();
            if (!$sellerData) {
                $sellerData = Session::getArr(Session::COMPANY_DETAIL);
            }

            $isIgst = (!empty($master["TAX_NAME"]) && strtoupper($master["TAX_NAME"]) === "IGST") || (!empty($master["TOTAL_IGST_VALUE"]) && floatval($master["TOTAL_IGST_VALUE"]) > 0);
            $calc = $this->calculateAndFormatItems($items, $isIgst, $master);
            $formattedItems = $calc['items'];
            $totalTaxable = $calc['totalTaxable'];
            $totalCgst = $calc['totalCgst'];
            $totalSgst = $calc['totalSgst'];
            $totalIgst = $calc['totalIgst'];
            $totalCess = $calc['totalCess'];
            $totalInvoiceValue = $calc['totalInvoiceValue'];

            $prefill = [
                "ID" => 0,
                "UUID" => !empty($master["UUID"]) ? $master["UUID"] : "",
                "INVOICE_ID" => $master["ID"],
                "DOCUMENT_NUMBER" => !empty($master["VCH_NO"]) ? $master["VCH_NO"] : "",
                "DOCUMENT_DATE" => date("d/m/Y", !empty($master["LONGDATE"]) ? $master["LONGDATE"] : time()),
                "DOCUMENT_TYPE" => !empty($master["DOCUMENT_TYPE"]) ? $master["DOCUMENT_TYPE"] : "INV",
                "SUPPLY_TYPE" => !empty($master["SUPPLY_TYPE"]) ? $master["SUPPLY_TYPE"] : "B2B",
                "SUB_SUPPLY_TYPE" => !empty($master["SUB_SUPPLY_TYPE"]) ? $master["SUB_SUPPLY_TYPE"] : "1",
                "SUB_SUPPLY_DESC" => !empty($master["SUB_SUPPLY_DESCRIPTION"]) ? $master["SUB_SUPPLY_DESCRIPTION"] : "",
                "TRANSACTION_TYPE" => "Regular",
                // Seller
                "SELLER_GSTIN" => isset($sellerData["SELLER_GSTIN"]) ? $sellerData["SELLER_GSTIN"] : (isset($sellerData["COMPANY_GSTIN"]) ? $sellerData["COMPANY_GSTIN"] : (isset($sellerData["GSTIN"]) ? $sellerData["GSTIN"] : "27AAFCP0535R012")),
                "SELLER_LEGAL_NAME" => isset($sellerData["SELLER_LGLNM"]) ? $sellerData["SELLER_LGLNM"] : (isset($sellerData["COMPANY_NAME"]) ? $sellerData["COMPANY_NAME"] : "NIC Company"),
                "SELLER_TRADE_NAME" => isset($sellerData["SELLER_TRDNM"]) ? $sellerData["SELLER_TRDNM"] : (isset($sellerData["COMPANY_NAME"]) ? $sellerData["COMPANY_NAME"] : "NIC Industries"),
                "SELLER_ADDRESS1" => isset($sellerData["SELLER_ADDR1"]) ? $sellerData["SELLER_ADDR1"] : (isset($sellerData["COMPANY_ADDRESS"]) ? $sellerData["COMPANY_ADDRESS"] : ""),
                "SELLER_ADDRESS2" => isset($sellerData["SELLER_ADDR2"]) ? $sellerData["SELLER_ADDR2"] : "",
                "SELLER_LOCATION" => isset($sellerData["SELLER_LOC"]) ? $sellerData["SELLER_LOC"] : (isset($sellerData["COMPANY_CITY"]) ? $sellerData["COMPANY_CITY"] : ""),
                "SELLER_PINCODE" => isset($sellerData["SELLER_PIN"]) ? $sellerData["SELLER_PIN"] : (isset($sellerData["COMPANY_ZIP"]) ? $sellerData["COMPANY_ZIP"] : ""),
                "SELLER_STATE_CODE" => isset($sellerData["SELLER_STCD"]) ? $sellerData["SELLER_STCD"] : (isset($sellerData["COMPANY_STATE_CODE"]) ? $sellerData["COMPANY_STATE_CODE"] : "18"),
                "SELLER_PHONE" => isset($sellerData["SELLER_PH"]) ? $sellerData["SELLER_PH"] : (isset($sellerData["COMPANY_PHONE"]) ? $sellerData["COMPANY_PHONE"] : ""),
                "SELLER_EMAIL" => isset($sellerData["SELLER_EM"]) ? $sellerData["SELLER_EM"] : (isset($sellerData["COMPANY_EMAIL"]) ? $sellerData["COMPANY_EMAIL"] : ""),
                // Buyer
                "BUYER_GSTIN" => !empty($master["BUYER_GSTN"]) ? $master["BUYER_GSTN"] : (!empty($buyerData["GSTN"]) ? $buyerData["GSTN"] : "URP"),
                "BUYER_LEGAL_NAME" => !empty($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : (!empty($buyerData["LEDGER_NAME"]) ? $buyerData["LEDGER_NAME"] : ""),
                "BUYER_TRADE_NAME" => !empty($buyerData["LEDGER_ALIAS"]) ? $buyerData["LEDGER_ALIAS"] : (!empty($buyerData["LEDGER_NAME"]) ? $buyerData["LEDGER_NAME"] : ""),
                "BUYER_ADDRESS1" => !empty($master["BUYER_ADDRESS1"]) ? $master["BUYER_ADDRESS1"] : (!empty($buyerData["ADDRESS"]) ? $buyerData["ADDRESS"] : ""),
                "BUYER_ADDRESS2" => !empty($master["BUYER_ADDRESS2"]) ? $master["BUYER_ADDRESS2"] : "",
                "BUYER_LOCATION" => !empty($master["BUYER_LOCATION"]) ? $master["BUYER_LOCATION"] : (!empty($buyerData["CITY"]) ? $buyerData["CITY"] : ""),
                "BUYER_PINCODE" => !empty($master["BUYER_PINCODE"]) ? $master["BUYER_PINCODE"] : (!empty($buyerData["ZIP"]) ? $buyerData["ZIP"] : ""),
                "BUYER_STATE_CODE" => !empty($master["BUYER_STATE_CODE"]) ? $master["BUYER_STATE_CODE"] : (!empty($buyerData["STATE_CODE"]) ? $buyerData["STATE_CODE"] : "00"),
                "BUYER_POS" => !empty($master["BUYER_POS"]) ? $master["BUYER_POS"] : (!empty($buyerData["STATE_CODE"]) ? $buyerData["STATE_CODE"] : "00"),
                "BUYER_PHONE" => !empty($buyerData["PHONE_NO"]) ? $buyerData["PHONE_NO"] : "",
                "BUYER_EMAIL" => !empty($buyerData["EMAIL"]) ? $buyerData["EMAIL"] : "",
                // Dispatch
                "DISPATCH_NAME" => isset($sellerData["SELLER_LGLNM"]) ? $sellerData["SELLER_LGLNM"] : (isset($sellerData["COMPANY_NAME"]) ? $sellerData["COMPANY_NAME"] : ""),
                "DISPATCH_ADDRESS1" => isset($sellerData["SELLER_ADDR1"]) ? $sellerData["SELLER_ADDR1"] : "",
                "DISPATCH_ADDRESS2" => isset($sellerData["SELLER_ADDR2"]) ? $sellerData["SELLER_ADDR2"] : "",
                "DISPATCH_LOCATION" => isset($sellerData["SELLER_LOC"]) ? $sellerData["SELLER_LOC"] : "",
                "DISPATCH_PINCODE" => isset($sellerData["SELLER_PIN"]) ? $sellerData["SELLER_PIN"] : "",
                "DISPATCH_STATE_CODE" => isset($sellerData["SELLER_STCD"]) ? $sellerData["SELLER_STCD"] : "",
                // Ship To
                "SHIP_GSTIN" => !empty($master["SHIP_TO_GSTIN"]) ? $master["SHIP_TO_GSTIN"] : (!empty($buyerData["GSTN"]) ? $buyerData["GSTN"] : "URP"),
                "SHIP_NAME" => !empty($master["SHIP_TO_NAME"]) ? $master["SHIP_TO_NAME"] : (!empty($buyerData["LEDGER_NAME"]) ? $buyerData["LEDGER_NAME"] : ""),
                "SHIP_TRADE_NAME" => !empty($buyerData["LEDGER_ALIAS"]) ? $buyerData["LEDGER_ALIAS"] : "",
                "SHIP_ADDRESS1" => !empty($master["SHIP_TO_ADDRESS1"]) ? $master["SHIP_TO_ADDRESS1"] : (!empty($buyerData["ADDRESS"]) ? $buyerData["ADDRESS"] : ""),
                "SHIP_ADDRESS2" => !empty($master["SHIP_TO_ADDRESS2"]) ? $master["SHIP_TO_ADDRESS2"] : "",
                "SHIP_LOCATION" => !empty($master["SHIP_TO_LOCATION"]) ? $master["SHIP_TO_LOCATION"] : (!empty($buyerData["CITY"]) ? $buyerData["CITY"] : ""),
                "SHIP_PINCODE" => !empty($master["SHIP_TO_PINCODE"]) ? $master["SHIP_TO_PINCODE"] : (!empty($buyerData["ZIP"]) ? $buyerData["ZIP"] : ""),
                "SHIP_STATE_CODE" => !empty($master["SHIP_TO_STATE_CODE"]) ? $master["SHIP_TO_STATE_CODE"] : (!empty($buyerData["STATE_CODE"]) ? $buyerData["STATE_CODE"] : "00"),
                // Transport
                "TRANSPORT_MODE_CODE" => !empty($master["TRANSPORT_MODE_CODE"]) ? $master["TRANSPORT_MODE_CODE"] : "1",
                "TRANSPORT_DISTANCE" => !empty($master["TRANSPORT_DISTANCE"]) ? $master["TRANSPORT_DISTANCE"] : "0",
                "TRANSPORTER_ID" => !empty($master["TRANSPORTER_ID"]) ? $master["TRANSPORTER_ID"] : "",
                "TRANSPORTER_NAME" => !empty($master["TRANSPORTER_NAME"]) ? $master["TRANSPORTER_NAME"] : "",
                "VEHICLE_NO" => !empty($master["VEHICLE_NO"]) ? $master["VEHICLE_NO"] : "",
                "VEHICLE_TYPE" => !empty($master["VEHICLE_TYPE"]) ? $master["VEHICLE_TYPE"] : "R",
                "TRANSPORTER_DOC_NO" => !empty($master["TRANS_DOC_NO"]) ? $master["TRANS_DOC_NO"] : "",
                "TRANSPORTER_DOC_DATE" => !empty($master["TRANS_DOC_DATE"]) ? $master["TRANS_DOC_DATE"] : "",
                // References & Export
                "INVOICE_REMARKS" => !empty($master["REMARKS"]) ? $master["REMARKS"] : "",
                "PO_REFERENCE" => !empty($master["PO_REFERENCE"]) ? $master["PO_REFERENCE"] : "",
                "PO_REFERENCE_DATE" => !empty($master["PO_REFERENCE_DATE"]) ? $master["PO_REFERENCE_DATE"] : "",
                "EXPORT_COUNTRY" => "",
                "PORT_CODE" => "",
                "EXPORT_SHIP_BILL_NO" => "",
                "EXPORT_SHIP_BILL_DATE" => "",
                "EXPORT_DUTY" => 0.00,
                // Status
                "EWB_NO" => !empty($master["EWAY_BILL_NO"]) ? $master["EWAY_BILL_NO"] : "",
                "EWB_DATE" => !empty($master["EWAY_BILL_DATE"]) ? $master["EWAY_BILL_DATE"] : "",
                "EWB_VALID_TILL" => !empty($master["EWAY_BILL_VALID_UPTO"]) ? $master["EWAY_BILL_VALID_UPTO"] : (!empty($master["EWAY_BILL_VALID_TILL"]) ? $master["EWAY_BILL_VALID_TILL"] : ""),
                "EWB_STATUS" => !empty($master["EWAY_BILL_STATUS"]) ? $master["EWAY_BILL_STATUS"] : "PENDING",
                "PDF_URL" => !empty($master["EWAY_BILL_PDF_URL"]) ? $master["EWAY_BILL_PDF_URL"] : "",
                // Totals
                "TOTAL_ASSESSABLE_VALUE" => round($totalTaxable, 2),
                "TOTAL_CGST_VALUE" => round($totalCgst, 2),
                "TOTAL_SGST_VALUE" => round($totalSgst, 2),
                "TOTAL_IGST_VALUE" => round($totalIgst, 2),
                "TOTAL_CESS_VALUE" => round($totalCess, 2),
                "ROUND_OFF_AMOUNT" => floatval(!empty($master["ROUND_OFF"]) ? $master["ROUND_OFF"] : 0),
                "TOTAL_INVOICE_VALUE" => floatval(!empty($master["GRAND_TOTAL"]) ? $master["GRAND_TOTAL"] : $totalInvoiceValue),
                "ITEM_LIST_JSON" => json_encode($formattedItems)
            ];

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_PREFILLED";
            $response["RS"] = $prefill;
            echo json_encode($response);
            return;
        }
        echo json_encode($response);
    }

    /**
     * Helper to format line items and calculate accurate tax values for E-Way Bill
     */
    private function calculateAndFormatItems($items, $isIgst = false, $master = []) {
        $formattedItems = [];
        $totalTaxable = 0.0;
        $totalCgst = 0.0;
        $totalSgst = 0.0;
        $totalIgst = 0.0;
        $totalCess = 0.0;
        $totalInvoiceVal = 0.0;

        foreach ($items as $idx => $it) {
            $qty = floatval(!empty($it["QNTY_BILLED"]) ? $it["QNTY_BILLED"] : (!empty($it["QNTY"]) ? $it["QNTY"] : 1));
            $unit = strtoupper(substr(!empty($it["UNIT"]) ? $it["UNIT"] : "NOS", 0, 3));
            $freeQty = SaleInvoiceQuantity::freeInEnteredUnit($it);
            if ($freeQty > 0) {
                $qty = (float) $it['QNTY'];
                $unit = SaleInvoiceQuantity::gstUnit($it);
            }
            $unitPrice = floatval(!empty($it["PRICE_EXCL_TAX"]) ? $it["PRICE_EXCL_TAX"] : (!empty($it["PRICE"]) ? $it["PRICE"] : 0));
            $discount = floatval(!empty($it["TOTAL_DISC_AMOUNT"]) ? $it["TOTAL_DISC_AMOUNT"] : 0);

            // Assessable / Taxable Value
            if (!empty($it["TOTAL_AMOUNT_EXCL_TAX"]) && floatval($it["TOTAL_AMOUNT_EXCL_TAX"]) > 0) {
                $taxable = floatval($it["TOTAL_AMOUNT_EXCL_TAX"]);
            } elseif (!empty($it["BILLED_AMOUNT_EXCL_TAX"]) && floatval($it["BILLED_AMOUNT_EXCL_TAX"]) > 0) {
                $taxable = floatval($it["BILLED_AMOUNT_EXCL_TAX"]);
            } elseif (!empty($it["ITEM_TOTAL_EXCL_TAX"]) && floatval($it["ITEM_TOTAL_EXCL_TAX"]) > 0) {
                $taxable = floatval($it["ITEM_TOTAL_EXCL_TAX"]);
            } elseif (!empty($it["BILLED_AMOUNT"]) && floatval($it["BILLED_AMOUNT"]) > 0) {
                $taxable = floatval($it["BILLED_AMOUNT"]);
            } else {
                $taxable = round(max(0, ($qty * $unitPrice) - $discount), 2);
            }

            // GST Rate %
            if (isset($it["GST_PERCENTAGE"]) && floatval($it["GST_PERCENTAGE"]) > 0) {
                $rate = floatval($it["GST_PERCENTAGE"]);
            } elseif (isset($it["TAX_PERCENTAGE"]) && floatval($it["TAX_PERCENTAGE"]) > 0) {
                $rate = floatval($it["TAX_PERCENTAGE"]);
            } elseif (isset($it["TAX_RATE"]) && floatval($it["TAX_RATE"]) > 0) {
                $rate = floatval($it["TAX_RATE"]);
            } elseif (!empty($it["TOTAL_TAX_AMOUNT"]) && $taxable > 0) {
                $rate = round((floatval($it["TOTAL_TAX_AMOUNT"]) / $taxable) * 100, 2);
            } elseif (!empty($it["TOTAL_TAX"]) && $taxable > 0) {
                $rate = round((floatval($it["TOTAL_TAX"]) / $taxable) * 100, 2);
            } else {
                $rate = 0.0;
            }

            // CGST / SGST / IGST breakdown
            $itemTaxAmount = !empty($it["TOTAL_TAX_AMOUNT"]) && floatval($it["TOTAL_TAX_AMOUNT"]) > 0 
                ? floatval($it["TOTAL_TAX_AMOUNT"]) 
                : (!empty($it["TOTAL_TAX"]) && floatval($it["TOTAL_TAX"]) > 0 
                    ? floatval($it["TOTAL_TAX"]) 
                    : round(($taxable * $rate) / 100, 2));

            if ($isIgst) {
                $igstAmt = !empty($it["IGST_AMOUNT"]) && floatval($it["IGST_AMOUNT"]) > 0 ? floatval($it["IGST_AMOUNT"]) : $itemTaxAmount;
                $cgstAmt = 0.0;
                $sgstAmt = 0.0;
            } else {
                $igstAmt = 0.0;
                $cgstAmt = !empty($it["CGST_AMOUNT"]) && floatval($it["CGST_AMOUNT"]) > 0 
                    ? (floatval($it["CGST_AMOUNT"]) * ($qty > 1 && floatval($it["CGST_AMOUNT"]) < ($itemTaxAmount / 2) ? $qty : 1)) 
                    : round($itemTaxAmount / 2, 2);
                $sgstAmt = !empty($it["SGST_AMOUNT"]) && floatval($it["SGST_AMOUNT"]) > 0 
                    ? (floatval($it["SGST_AMOUNT"]) * ($qty > 1 && floatval($it["SGST_AMOUNT"]) < ($itemTaxAmount / 2) ? $qty : 1)) 
                    : round($itemTaxAmount / 2, 2);
            }

            // Cess
            $cessAmt = floatval(!empty($it["TOTAL_CESS_AMOUNT"]) ? $it["TOTAL_CESS_AMOUNT"] : 0);
            $cessRate = floatval(!empty($it["CESS_PERCENTAGE"]) ? $it["CESS_PERCENTAGE"] : 0);

            // Total line value
            if (!empty($it["TOTAL_AMOUNT_INCL_TAX"]) && floatval($it["TOTAL_AMOUNT_INCL_TAX"]) > 0) {
                $totItemVal = floatval($it["TOTAL_AMOUNT_INCL_TAX"]);
            } elseif (!empty($it["TOTAL_AMOUNT"]) && floatval($it["TOTAL_AMOUNT"]) > 0) {
                $totItemVal = floatval($it["TOTAL_AMOUNT"]);
            } else {
                $totItemVal = round($taxable + $igstAmt + $cgstAmt + $sgstAmt + $cessAmt, 2);
            }

            $totalTaxable += $taxable;
            $totalCgst += $cgstAmt;
            $totalSgst += $sgstAmt;
            $totalIgst += $igstAmt;
            $totalCess += $cessAmt;
            $totalInvoiceVal += $totItemVal;

            $formattedItems[] = [
                "SlNo" => strval($idx + 1),
                "PrdDesc" => !empty($it["ITEM_NAME"]) ? $it["ITEM_NAME"] : ("Item " . ($idx + 1)),
                "HsnCd" => strval(!empty($it["HSN_CODE"]) ? $it["HSN_CODE"] : "8481"),
                "Qty" => $qty,
                "Unit" => $unit,
                "UnitPrice" => round($unitPrice, 2),
                "TotAmt" => round($qty * $unitPrice, 2),
                "Discount" => round($discount, 2),
                "AssAmt" => round($taxable, 2),
                "GstRt" => round($rate, 2),
                "IgstAmt" => round($igstAmt, 2),
                "CgstAmt" => round($cgstAmt, 2),
                "SgstAmt" => round($sgstAmt, 2),
                "CesRt" => round($cessRate, 2),
                "CesAmt" => round($cessAmt, 2),
                "TotItemVal" => round($totItemVal, 2)
            ] + ($freeQty > 0 ? ['FreeQty' => round($freeQty, 3)] : []);
        }

        // If master has explicit tax totals, use them for invoice totals if available
        if (!empty($master)) {
            if (!empty($master["TAXABLE_VALUE"]) && floatval($master["TAXABLE_VALUE"]) > 0) {
                $totalTaxable = floatval($master["TAXABLE_VALUE"]);
            }
            if (!empty($master["TOTAL_CGST_VALUE"]) && floatval($master["TOTAL_CGST_VALUE"]) > 0) {
                $totalCgst = floatval($master["TOTAL_CGST_VALUE"]);
            }
            if (!empty($master["TOTAL_SGST_VALUE"]) && floatval($master["TOTAL_SGST_VALUE"]) > 0) {
                $totalSgst = floatval($master["TOTAL_SGST_VALUE"]);
            }
            if (!empty($master["TOTAL_IGST_VALUE"]) && floatval($master["TOTAL_IGST_VALUE"]) > 0) {
                $totalIgst = floatval($master["TOTAL_IGST_VALUE"]);
            }
            if (!empty($master["TOTAL_CESS_VALUE"]) && floatval($master["TOTAL_CESS_VALUE"]) > 0) {
                $totalCess = floatval($master["TOTAL_CESS_VALUE"]);
            }
            if (!empty($master["GRAND_TOTAL"]) && floatval($master["GRAND_TOTAL"]) > 0) {
                $totalInvoiceVal = floatval($master["GRAND_TOTAL"]);
            }
        }

        return [
            "items" => $formattedItems,
            "totalTaxable" => round($totalTaxable, 2),
            "totalCgst" => round($totalCgst, 2),
            "totalSgst" => round($totalSgst, 2),
            "totalIgst" => round($totalIgst, 2),
            "totalCess" => round($totalCess, 2),
            "totalInvoiceValue" => round($totalInvoiceVal, 2)
        ];
    }

    public function getStateNameByCode($code) {
        $states = array(
            "01" => "JAMMU AND KASHMIR", "02" => "HIMACHAL PRADESH", "03" => "PUNJAB",
            "04" => "CHANDIGARH", "05" => "UTTARAKHAND", "06" => "HARYANA",
            "07" => "DELHI", "08" => "RAJASTHAN", "09" => "UTTAR PRADESH",
            "10" => "BIHAR", "11" => "SIKKIM", "12" => "ARUNACHAL PRADESH",
            "13" => "NAGALAND", "14" => "MANIPUR", "15" => "MIZORAM",
            "16" => "TRIPURA", "17" => "MEGHALAYA", "18" => "ASSAM",
            "19" => "WEST BENGAL", "20" => "JHARKHAND", "21" => "ODISHA",
            "22" => "CHHATTISGARH", "23" => "MADHYA PRADESH", "24" => "GUJARAT",
            "27" => "MAHARASHTRA", "29" => "KARNATAKA", "30" => "GOA",
            "32" => "KERALA", "33" => "TAMIL NADU", "36" => "TELANGANA", "37" => "ANDHRA PRADESH"
        );
        $key = str_pad(strval($code), 2, "0", STR_PAD_LEFT);
        return isset($states[$key]) ? $states[$key] : "ASSAM";
    }

    public function getStateCodeByName($stateName) {
        if (empty($stateName)) {
            return 18;
        }
        $stateName = strtoupper(trim($stateName));
        $map = array(
            "JAMMU AND KASHMIR" => 1, "HIMACHAL PRADESH" => 2, "PUNJAB" => 3,
            "CHANDIGARH" => 4, "UTTARAKHAND" => 5, "HARYANA" => 6,
            "DELHI" => 7, "RAJASTHAN" => 8, "UTTAR PRADESH" => 9,
            "BIHAR" => 10, "SIKKIM" => 11, "ARUNACHAL PRADESH" => 12,
            "NAGALAND" => 13, "MANIPUR" => 14, "MIZORAM" => 15,
            "TRIPURA" => 16, "MEGHALAYA" => 17, "ASSAM" => 18,
            "WEST BENGAL" => 19, "JHARKHAND" => 20, "ODISHA" => 21,
            "CHHATTISGARH" => 22, "MADHYA PRADESH" => 23, "GUJARAT" => 24,
            "MAHARASHTRA" => 27, "KARNATAKA" => 29, "GOA" => 30,
            "KERALA" => 32, "TAMIL NADU" => 33, "TELANGANA" => 36, "ANDHRA PRADESH" => 37
        );
        foreach ($map as $name => $code) {
            if (strpos($stateName, $name) !== false || strpos($name, $stateName) !== false) {
                return $code;
            }
        }
        return 18;
    }

    /**
     * Test API connection with active credentials
     */
    public function test_generate() {
        Session::apiHeader();
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Open GST Setup and submit a sandbox generation test. This endpoint requires POST.']);
            return;
        }
        $auth = new OpenAuth();
        Session::init();
        $token = filter_input(INPUT_POST, 'CSRF_TOKEN');
        $expected = Session::getString('EWAY_SANDBOX_CSRF');
        if (is_string($token) && $expected !== '' && hash_equals($expected, $token) && Session::is_login()) {
            $database = Config::getDatabase();
            $companyId = Session::getCompanyId();
        } elseif ($auth->authCompany()) {
            $database = $auth->getDatabase();
            $companyId = $auth->getId();
        } else {
            http_response_code(403);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Unauthorized test request.']);
            return;
        }
        if (GstDocumentWritePolicy::legacyRestricted($companyId, 'EWB', 'sandbox')) {
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Use the GST Document Register for sandbox e-way bill submissions.']);
            return;
        }
        $client = new MyGstCafeEwayClient($database);
        if (!$client->isSandbox()) {
            http_response_code(409);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Save Sandbox / Test in Gateway Environment before generating a test document.']);
            return;
        }
        $type = filter_input(INPUT_POST, 'DOCUMENT_TYPE');
        $raw = filter_input(INPUT_POST, 'PAYLOAD');
        $payload = is_string($raw) && strlen($raw) <= 131072 ? json_decode($raw, true) : null;
        $invoice = $type === 'invoice';
        if (!is_array($payload) || !in_array($type, ['invoice', 'ewaybill'], true)
                || ($invoice && (empty($payload['DocDtls']['No']) || empty($payload['DocDtls']['Dt']) || empty($payload['ItemList'])))
                || (!$invoice && (empty($payload['docNo']) || empty($payload['docDate']) || empty($payload['itemList'])))) {
            http_response_code(400);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Enter a JSON payload with a document number, date and line items.']);
            return;
        }
        if ($invoice) {
            if (!isset($payload['SellerDtls']) || !is_array($payload['SellerDtls'])) {
                http_response_code(400);
                echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Include the sandbox seller details in SellerDtls.']);
                return;
            }
            $payload['SellerDtls']['Gstin'] = $client->getGstin();
        } else {
            $payload['fromGstin'] = $client->getGstin();
        }
        $result = $client->generateSandboxDocument($type, $payload);
        $data = is_array($result['DATA']) ? $result['DATA'] : [];
        $fields = array_flip(['Irn', 'AckNo', 'AckDt', 'EwbNo', 'EwbDt', 'EwbValidTill',
            'ewayBillNo', 'ewayBillDate', 'validUpto']);
        $details = array_intersect_key($data, $fields);
        echo json_encode([
            'SUCCESS' => $result['SUCCESS'],
            'MESSAGE' => $result['SUCCESS'] ? 'Sandbox document generated.' : $result['ERROR'],
            'HTTP_STATUS' => $result['HTTP_STATUS'],
            'DETAILS' => $details
        ]);
    }

    public function test_connection() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();
        $client = new MyGstCafeEwayClient($this->database);

        $checkGstin = $client->getGstin();
        $res = $client->getGstinDetails($checkGstin);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Connected to MyGSTCafe E-Way System successfully!" : ("Connection Failed: " . ($res["ERROR"] ?: "Check Credentials")),
            "ENVIRONMENT" => $client->getEnvironment(),
            "ACTIVE_GSTIN" => $checkGstin,
            "DETAILS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Master Lookup: GSTIN Details
     */
    public function get_gstin_details($gstinToCheck = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($gstinToCheck)) {
            $gstinToCheck = isset($_POST['gstin']) ? $_POST['gstin'] : (isset($_GET['gstin']) ? $_GET['gstin'] : '');
        }
        $gstinToCheck = trim(strtoupper($gstinToCheck));

        if (empty($gstinToCheck)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "GSTIN is required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getGstinDetails($gstinToCheck);

        if ($res["SUCCESS"] == 1) {
            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "GSTIN Details Retrieved",
                "RS" => $res["DATA"] ?: $res["RAW"]
            ]);
        } else {
            echo json_encode([
                "SUCCESS" => 0,
                "MESSAGE" => $res["ERROR"] ?: "Failed to retrieve GSTIN details",
                "STATUS" => $res["HTTP_STATUS"],
                "RESPONSE" => $res["RAW"]
            ]);
        }
    }

    public function getGstinDetails($gstinToCheck) {
        return $this->get_gstin_details($gstinToCheck);
    }

    /**
     * Master Lookup: Transporter Details
     */
    public function get_transporter_details($gstinToCheck = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($gstinToCheck)) {
            $gstinToCheck = isset($_POST['gstin']) ? $_POST['gstin'] : (isset($_GET['gstin']) ? $_GET['gstin'] : '');
        }
        $gstinToCheck = trim(strtoupper($gstinToCheck));

        if (empty($gstinToCheck)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Transporter GSTIN is required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getTransporterDetails($gstinToCheck);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Transporter Details Retrieved" : ($res["ERROR"] ?: "Failed to retrieve transporter details"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Master Lookup: HSN Details
     */
    public function get_hsn_details($hsn = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($hsn)) {
            $hsn = isset($_POST['hsn']) ? $_POST['hsn'] : (isset($_GET['hsn']) ? $_GET['hsn'] : '');
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getHsnDetails($hsn);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "HSN Details Retrieved" : ($res["ERROR"] ?: "Failed to retrieve HSN details"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Inquire: Get E-Way Bill By Number
     */
    public function get_eway_by_number($ewbNo = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($ewbNo)) {
            $ewbNo = isset($_POST['ewbNo']) ? $_POST['ewbNo'] : (isset($_GET['ewbNo']) ? $_GET['ewbNo'] : '');
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getEwayBillByNumber($ewbNo);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "E-Way Bill Details Retrieved" : ($res["ERROR"] ?: "Failed to retrieve E-Way Bill"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Legacy token stub (Masters India)
     */
    public function getTokenFromMastersIndia() {
        echo json_encode(array(
            "SUCCESS" => 0,
            "MESSAGE" => "Masters India token retrieval is unavailable.",
            "TOKEN" => ""
        ));
    }

    public function update_config($key, $value) {
        $this->database = Config::getDatabase();
        $arr = array("SETTING_VALUE" => $value);
        $db = new DbCompanySave($this->database);

        if (strlen($key) > 0) {
            $result = $db->set_table("SYSTEM_SETTINGS")->set_columns($arr)->update(["SETTING_KEY" => $key]);
        }

        if (isset($result) && $result > 0) {
            $dbLoader = new DbCompanyLoader($this->database);
            $rows = $dbLoader->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
            Session::setSession(Session::SYSTEM_SETTINGS, $rows);
        }
    }

    public function generate_ewaybill($id) {
        return $this->generateEwayBill($id);
    }

    /**
     * Main E-Way Bill Generation Method
     * Supports Regular, Bill To - Ship To, Bill From - Dispatch From, and Combination
     * Includes Automatic Distance Calculation fallback (transDistance = 0)
     */
    public function generateEwayBill($id) {
        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => array()
        );

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if ($this->legacyMutationRestricted($auth, $id)) {
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $id = intval($id);
        if ($id <= 0) {
            $response["MESSAGE"] = "INVALID_MASTER_ID";
            echo json_encode($response);
            return;
        }

        $loader = new DbCompanyLoader($this->database);
        $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

        if (!$master) {
            $response["MESSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        // Check if already generated
        if (!empty($master["EWAY_BILL_NO"]) && strtoupper(trim($master["EWAY_BILL_STATUS"])) === "GENERATED") {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "E-Way Bill already exists for this invoice!";
            $response["EWAY_BILL_NO"] = $master["EWAY_BILL_NO"];
            $response["EWAY_BILL_DATE"] = $master["EWAY_BILL_DATE"];
            $response["VALID_UPTO"] = $master["EWAY_BILL_VALID_UPTO"] ?: $master["EWAY_BILL_VALID_TILL"];
            $response["PDF_URL"] = $master["EWAY_BILL_PDF_URL"];
            $response["RS"] = array_merge($master, [
                "ewayBillNo" => $master["EWAY_BILL_NO"],
                "ewayBillDate" => $master["EWAY_BILL_DATE"],
                "validUpto" => $master["EWAY_BILL_VALID_UPTO"] ?: $master["EWAY_BILL_VALID_TILL"],
                "MASTER" => $master
            ]);
            echo json_encode($response);
            return;
        }

        $company = $auth->getResult();
        if (!empty($company['IS_DATABASE']) && $master['VCH_TYPE'] === voucherNames::SALE && $master['CATEGORY'] === voucherNames::SALE) {
            $response['MESSAGE'] = 'Open the saved sale and use its E-Way Bill panel.';
            $response['SALE_URL'] = '/voucher/sale/' . $id . '?eway_bill=1&environment=production';
            echo json_encode($response);
            return;
        }

        $items = $loader->select(["*"], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "IS_ACTIVE" => 1])->fetchAll();
        if (empty($items)) {
            $response["MESSAGE"] = "NO_ITEMS_FOUND_IN_INVOICE";
            echo json_encode($response);
            return;
        }

        if (empty($company) || !is_array($company)) {
            $company = Session::getArr(Session::COMPANY_DETAIL);
        }

        $client = new MyGstCafeEwayClient($this->database);
        $activeGstin = $client->getGstin();

        // 1. Determine Seller / Bill From info
        $fromTrdName = !empty($company["COMPANY_NAME"]) ? $company["COMPANY_NAME"] : Session::getCompanyName();
        if (empty($fromTrdName)) {
            $fromTrdName = "BharatERP Client";
        }
        $fromAddr1 = !empty($company["ADDRESS"]) ? $company["ADDRESS"] : (!empty($company["ADDRESS_LINE_1"]) ? $company["ADDRESS_LINE_1"] : "Main Road");
        $fromAddr2 = !empty($company["LANDMARK"]) ? $company["LANDMARK"] : (!empty($company["ADDRESS_LINE_2"]) ? $company["ADDRESS_LINE_2"] : "");
        $fromPlace = !empty($company["CITY"]) ? $company["CITY"] : "Guwahati";
        $fromPincode = intval(!empty($company["ZIP"]) ? $company["ZIP"] : (!empty($company["PINCODE"]) ? $company["PINCODE"] : 781001));

        if (!empty($company["STATE_CODE"])) {
            $fromStateCode = intval($company["STATE_CODE"]);
        } else if (!empty($company["STATE"])) {
            $fromStateCode = $this->getStateCodeByName($company["STATE"]);
        } else {
            $fromStateCode = 18;
        }

        // In Sandbox mode, if activeGstin starts with 27, ensure fromStateCode is 27 (Maharashtra)
        if ($client->getEnvironment() === 'Sandbox' && strpos($activeGstin, '27') === 0) {
            $fromStateCode = 27;
            $fromPlace = "Mumbai";
            $fromPincode = 400001;
        }

        // 2. Determine Buyer / Bill To info
        $toGstin = (!empty($master["BUYER_GSTN"]) && strtoupper(trim($master["BUYER_GSTN"])) !== "URP") ? trim($master["BUYER_GSTN"]) : "URP";
        $toTrdName = !empty($master["BUYER_NAME"]) ? $master["BUYER_NAME"] : ($master["LEDGER_NAME"] ?: "WALK-IN CUSTOMER");
        $toAddr1 = !empty($master["SHIP_TO_ADDRESS1"]) ? $master["SHIP_TO_ADDRESS1"] : (!empty($master["ADDRESS"]) ? $master["ADDRESS"] : "Customer Destination");
        $toAddr2 = !empty($master["SHIP_TO_ADDRESS2"]) ? $master["SHIP_TO_ADDRESS2"] : "";
        $toPlace = !empty($master["SHIP_TO_LOCATION"]) ? $master["SHIP_TO_LOCATION"] : (!empty($master["CITY"]) ? $master["CITY"] : "Destination City");
        $toPincode = intval(!empty($master["SHIP_TO_PINCODE"]) ? $master["SHIP_TO_PINCODE"] : (!empty($master["PINCODE"]) ? $master["PINCODE"] : 400001));

        if (!empty($master["SHIP_TO_STATE_CODE"])) {
            $toStateCode = intval($master["SHIP_TO_STATE_CODE"]);
        } else if (!empty($master["STATE_CODE"])) {
            $toStateCode = intval($master["STATE_CODE"]);
        } else if (!empty($master["STATE"])) {
            $toStateCode = $this->getStateCodeByName($master["STATE"]);
        } else {
            $toStateCode = $fromStateCode;
        }

        // 3. Transaction Type (1: Regular, 2: Bill To - Ship To, 3: Bill From - Dispatch From, 4: Combination)
        $txType = intval(!empty($master["TRANSACTION_TYPE"]) ? $master["TRANSACTION_TYPE"] : 1);
        $actFromStateCode = $fromStateCode;
        $actToStateCode = $toStateCode;

        if ($txType == 3 || $txType == 4) {
            if (!empty($master["DISPATCH_FROM_STATE_CODE"])) {
                $actFromStateCode = intval($master["DISPATCH_FROM_STATE_CODE"]);
            }
            if (!empty($master["DISPATCH_FROM_ADDRESS"])) {
                $fromAddr1 = $master["DISPATCH_FROM_ADDRESS"];
            }
            if (!empty($master["DISPATCH_FROM_PINCODE"])) {
                $fromPincode = intval($master["DISPATCH_FROM_PINCODE"]);
            }
        }

        if ($txType == 2 || $txType == 4) {
            if (!empty($master["SHIP_TO_STATE_CODE"])) {
                $actToStateCode = intval($master["SHIP_TO_STATE_CODE"]);
            }
            if (!empty($master["SHIP_TO_ADDRESS1"])) {
                $toAddr1 = $master["SHIP_TO_ADDRESS1"];
            }
            if (!empty($master["SHIP_TO_PINCODE"])) {
                $toPincode = intval($master["SHIP_TO_PINCODE"]);
            }
        }

        $isIntrastate = ($actFromStateCode === $actToStateCode);

        // 4. Calculate Item Details
        $itemList = array();
        $index = 1;
        $totalTaxableAmount = 0;
        $totalCgst = 0;
        $totalSgst = 0;
        $totalIgst = 0;
        $totalCess = 0;

        foreach ($items as $item) {
            $taxable = floatval($item["TOTAL_TREAD_DISC_EXCL_TAX"] > 0 ? $item["TOTAL_TREAD_DISC_EXCL_TAX"] : $item["BILLED_AMOUNT_EXCL_TAX"]);
            $quantity = (float) ($item['QNTY_BILLED'] > 0 ? $item['QNTY_BILLED'] : 1);
            $quantityUnit = !empty($item['UNIT']) ? strtoupper(substr($item['UNIT'], 0, 3)) : 'NOS';
            $freeQty = SaleInvoiceQuantity::freeInEnteredUnit($item);
            if ($freeQty > 0) {
                $quantity = round((float) $item['QNTY'] + $freeQty, 3);
                $quantityUnit = SaleInvoiceQuantity::gstUnit($item);
                $taxable = (float) $item['TOTAL_AMOUNT_EXCL_TAX'];
            }
            $taxRate = floatval($item["GST_PERCENTAGE"] > 0 ? $item["GST_PERCENTAGE"] : $item["TAX_PERCENTAGE"]);
            $cessRate = floatval($item["CESS_PERCENTAGE"]);

            $cgstRate = $isIntrastate ? ($taxRate / 2) : 0;
            $sgstRate = $isIntrastate ? ($taxRate / 2) : 0;
            $igstRate = $isIntrastate ? 0 : $taxRate;

            $cgstAmt = $isIntrastate ? ($taxable * ($cgstRate / 100)) : 0;
            $sgstAmt = $isIntrastate ? ($taxable * ($sgstRate / 100)) : 0;
            $igstAmt = $isIntrastate ? 0 : ($taxable * ($igstRate / 100));
            $cessAmt = $taxable * ($cessRate / 100);

            $totalTaxableAmount += $taxable;
            $totalCgst += $cgstAmt;
            $totalSgst += $sgstAmt;
            $totalIgst += $igstAmt;
            $totalCess += $cessAmt;

            $cleanHsn = intval(!empty($item["HSN_CODE"]) ? preg_replace('/[^0-9]/', '', $item["HSN_CODE"]) : 8481);

            $itemList[] = array(
                "itemNo" => $index,
                "productName" => !empty($item["ITEM_NAME"]) ? substr($item["ITEM_NAME"], 0, 100) : ("Item " . $index),
                "productDesc" => !empty($item["DESCRIPTION"]) ? substr($item["DESCRIPTION"], 0, 100) : "Goods Supply",
                "hsnCode" => $cleanHsn > 0 ? $cleanHsn : 8481,
                "quantity" => $quantity,
                "qtyUnit" => $quantityUnit,
                "cgstRate" => round($cgstRate, 2),
                "sgstRate" => round($sgstRate, 2),
                "igstRate" => round($igstRate, 2),
                "cessRate" => round($cessRate, 2),
                "cessNonAdvol" => 0,
                "taxableAmount" => round($taxable, 2)
            );
            $index++;
        }

        $grandTotal = floatval($master["GRAND_TOTAL"] > 0 ? $master["GRAND_TOTAL"] : ($totalTaxableAmount + $totalCgst + $totalSgst + $totalIgst + $totalCess));

        // Dates format: dd/mm/yyyy
        $rawDate = !empty($master["LONGDATE"]) ? floatval($master["LONGDATE"]) : 0;
        if ($rawDate > 1000000000000) {
            $rawDate = $rawDate / 1000;
        }
        $now = time();
        $daysDiff = ($now - $rawDate) / 86400;

        if ($rawDate <= 0 || $daysDiff > 175 || $rawDate > ($now + 86400)) {
            $docDateStr = date("d/m/Y");
        } else {
            $docDateStr = date("d/m/Y", intval($rawDate));
        }

        $transDate = !empty($master["TRANS_DOC_DATE"]) ? strtotime($master["TRANS_DOC_DATE"]) : 0;
        if ($transDate <= 0 || (($now - $transDate) / 86400) > 175) {
            $transDocDateStr = $docDateStr;
        } else {
            $transDocDateStr = date("d/m/Y", $transDate);
        }

        // Distance: If 0, NIC auto-calculates distance from PIN-to-PIN!
        $configuredDist = !empty($master["TRANSPORT_DISTANCE"]) ? intval($master["TRANSPORT_DISTANCE"]) : 0;
        $distanceStr = strval($configuredDist);

        $ewayPayload = array(
            "userGstin" => $activeGstin,
            "supplyType" => !empty($master["SUPPLY_TYPE"]) ? $master["SUPPLY_TYPE"] : "O",
            "subSupplyType" => !empty($master["SUB_SUPPLY_TYPE"]) ? $master["SUB_SUPPLY_TYPE"] : "1",
            "subSupplyDesc" => !empty($master["SUB_SUPPLY_DESCRIPTION"]) ? $master["SUB_SUPPLY_DESCRIPTION"] : "",
            "docType" => !empty($master["DOCUMENT_TYPE"]) ? $master["DOCUMENT_TYPE"] : "INV",
            "docNo" => !empty($master["VCH_NO"]) ? $master["VCH_NO"] : ("INV/" . $id),
            "docDate" => $docDateStr,
            "fromGstin" => $activeGstin,
            "fromTrdName" => $fromTrdName,
            "fromAddr1" => $fromAddr1,
            "fromAddr2" => $fromAddr2,
            "fromPlace" => $fromPlace,
            "fromPincode" => $fromPincode,
            "actFromStateCode" => $actFromStateCode,
            "fromStateCode" => $fromStateCode,
            "toGstin" => $toGstin,
            "toTrdName" => $toTrdName,
            "toAddr1" => $toAddr1,
            "toAddr2" => $toAddr2,
            "toPlace" => $toPlace,
            "toPincode" => $toPincode,
            "actToStateCode" => $actToStateCode,
            "toStateCode" => $toStateCode,
            "transactionType" => $txType,
            "otherValue" => 0,
            "totalValue" => round($totalTaxableAmount, 2),
            "cgstValue" => round($totalCgst, 2),
            "sgstValue" => round($totalSgst, 2),
            "igstValue" => round($totalIgst, 2),
            "cessValue" => round($totalCess, 2),
            "cessNonAdvolValue" => 0,
            "totInvValue" => round($grandTotal, 2),
            "transporterId" => !empty($master["TRANSPORTER_ID"]) ? trim($master["TRANSPORTER_ID"]) : "",
            "transporterName" => !empty($master["TRANSPORTER_NAME"]) ? trim($master["TRANSPORTER_NAME"]) : "",
            "transMode" => !empty($master["TRANSPORT_MODE_CODE"]) ? strval($master["TRANSPORT_MODE_CODE"]) : "1",
            "transDistance" => $distanceStr,
            "transDocNo" => !empty($master["TRANS_DOC_NO"]) ? trim($master["TRANS_DOC_NO"]) : "",
            "transDocDate" => $transDocDateStr,
            "vehicleNo" => !empty($master["VEHICLE_NO"]) ? str_replace(" ", "", strtoupper($master["VEHICLE_NO"])) : "AS01AB1234",
            "vehicleType" => !empty($master["VEHICLE_TYPE"]) ? $master["VEHICLE_TYPE"] : "R",
            "itemList" => $itemList
        );

        // Execute API call via Managed MyGSTCafe Client
        $apiResult = $client->generateEwayBill($ewayPayload);

        if ($apiResult["SUCCESS"] == 1) {
            $resData = $apiResult["DATA"] ?: $apiResult["RAW"];
            $ewayNo = strval(isset($resData['ewayBillNo']) ? $resData['ewayBillNo'] : (isset($resData['eway_bill_no']) ? $resData['eway_bill_no'] : ""));
            $ewayDate = strval(isset($resData['ewayBillDate']) ? $resData['ewayBillDate'] : (isset($resData['eway_bill_date']) ? $resData['eway_bill_date'] : date("d/m/Y H:i:s")));
            $validTill = strval(isset($resData['validUpto']) ? $resData['validUpto'] : (isset($resData['valid_till']) ? $resData['valid_till'] : date("d/m/Y 23:59:59", strtotime("+2 days"))));
            $pdfUrl = strval(isset($resData['pdf_url']) ? $resData['pdf_url'] : (isset($resData['url']) ? $resData['url'] : "https://ewaybillgst.gov.in/pdf/" . $ewayNo));

            $updateData = array(
                "EWAY_BILL_NO" => $ewayNo,
                "EWAY_BILL_DATE" => $ewayDate,
                "EWAY_BILL_STATUS" => "GENERATED",
                "EWAY_BILL_VALID_TILL" => $validTill,
                "EWAY_BILL_VALID_UPTO" => $validTill,
                "EWAY_BILL_PDF_URL" => $pdfUrl,
                "E_INVOICE_STATUS" => "GENERATED"
            );

            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($updateData)->update(["ID" => $id]);

            $updatedMaster = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            $msg = "E-Way Bill Generated Successfully!";
            if (!empty($apiResult["ALERT"])) {
                $msg .= " Note: " . $apiResult["ALERT"];
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = $msg;
            $response["EWAY_BILL_NO"] = $ewayNo;
            $response["EWAY_BILL_DATE"] = $ewayDate;
            $response["VALID_UPTO"] = $validTill;
            $response["PDF_URL"] = $pdfUrl;
            $response["RS"] = array_merge($updatedMaster ?: [], [
                "ewayBillNo" => $ewayNo,
                "ewayBillDate" => $ewayDate,
                "validUpto" => $validTill,
                "MASTER" => $updatedMaster
            ]);
        } else {
            $response["SUCCESS"] = 0;
            $response["MESSAGE"] = $apiResult["ERROR"] ?: "Failed to generate E-Way Bill from portal.";
            $response["HTTP_STATUS"] = $apiResult["HTTP_STATUS"];
            $response["API_RESPONSE"] = $apiResult["RAW"];
        }

        echo json_encode($response);
    }

    public function cancel_ewaybill($id) {
        return $this->cancelEwayBill($id);
    }

    /**
     * Live E-Way Bill Cancellation via Portal
     * Reason Codes: 1: Duplicate, 2: Order Cancelled, 3: Data Entry Error, 4: Others
     */
    public function cancelEwayBill($id) {
        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => array()
        );

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();
        $id = intval($id);

        if ($id <= 0) {
            $response["MESSAGE"] = "INVALID_ID";
            echo json_encode($response);
            return;
        }

        $loader = new DbCompanyLoader($this->database);
        $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

        if (!$master) {
            $response["MESSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        if (empty($master["EWAY_BILL_NO"])) {
            $response["MESSAGE"] = "No E-Way Bill found for this invoice.";
            echo json_encode($response);
            return;
        }

        if (strtoupper(trim($master["EWAY_BILL_STATUS"])) === "CANCELLED") {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "E-Way Bill is already cancelled.";
            $response["RS"] = $master;
            echo json_encode($response);
            return;
        }

        // Reason code: 1: Duplicate, 2: Order Cancelled, 3: Data Entry Error, 4: Others
        $cancelRsnCode = isset($_POST['cancelRsnCode']) ? intval($_POST['cancelRsnCode']) : 2;
        $cancelRmrk = isset($_POST['cancelRmrk']) ? trim($_POST['cancelRmrk']) : "Order Cancelled by User";
        if (empty($cancelRmrk)) {
            $cancelRmrk = "Order Cancelled";
        }

        $client = new MyGstCafeEwayClient($this->database);
        $apiResult = $client->cancelEwayBill($master["EWAY_BILL_NO"], $cancelRsnCode, $cancelRmrk);

        if ($apiResult["SUCCESS"] == 1) {
            $resData = $apiResult["DATA"] ?: $apiResult["RAW"];
            $cancelDate = isset($resData['cancelDate']) ? $resData['cancelDate'] : date("d/m/Y H:i:s");

            $updateData = array(
                "EWAY_BILL_STATUS" => "CANCELLED",
                "EWAY_BILL_CANCEL_DATE" => $cancelDate,
                "EWAY_BILL_CANCEL_REASON" => $cancelRsnCode,
                "EWAY_BILL_CANCEL_REMARKS" => $cancelRmrk
            );

            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($updateData)->update(["ID" => $id]);

            $updatedMaster = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "E-Way Bill Cancelled Successfully on Portal!";
            $response["CANCEL_DATE"] = $cancelDate;
            $response["RS"] = $updatedMaster;
        } else {
            $response["SUCCESS"] = 0;
            $response["MESSAGE"] = $apiResult["ERROR"] ?: "Portal rejected cancellation.";
            $response["API_RESPONSE"] = $apiResult["RAW"];
        }

        echo json_encode($response);
    }

    /**
     * Update Part-B / Vehicle Details
     */
    public function update_part_b($id = 0) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $id = intval($id ?: (isset($post['id']) ? $post['id'] : 0));

        $loader = new DbCompanyLoader($this->database);
        $master = $id > 0 ? $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow() : null;

        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : ($master ? $master['EWAY_BILL_NO'] : '');
        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $payload = [
            "ewbNo" => $ewbNo,
            "vehicleNo" => !empty($post['vehicleNo']) ? str_replace(' ', '', strtoupper($post['vehicleNo'])) : '',
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : '',
            "fromState" => intval(!empty($post['fromState']) ? $post['fromState'] : 18),
            "reasonCode" => !empty($post['reasonCode']) ? strval($post['reasonCode']) : "1",
            "reasonRem" => !empty($post['reasonRem']) ? $post['reasonRem'] : "Transshipment",
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y'),
            "transMode" => !empty($post['transMode']) ? strval($post['transMode']) : "1",
            "vehicleType" => !empty($post['vehicleType']) ? $post['vehicleType'] : "R"
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->updatePartB($payload);

        if ($res["SUCCESS"] == 1) {
            if ($id > 0) {
                $resData = $res["DATA"] ?: $res["RAW"];
                $validUpto = isset($resData['validUpto']) ? $resData['validUpto'] : '';
                $update = [
                    "VEHICLE_NO" => $payload["vehicleNo"],
                    "TRANS_DOC_NO" => $payload["transDocNo"],
                    "TRANS_DOC_DATE" => $payload["transDocDate"]
                ];
                if (!empty($validUpto)) {
                    $update["EWAY_BILL_VALID_UPTO"] = $validUpto;
                }
                $saver = new DbCompanySave($this->database);
                $saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($update)->update(["ID" => $id]);
            }
            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "Vehicle / Part-B Updated Successfully!",
                "RS" => $res["DATA"] ?: $res["RAW"]
            ]);
        } else {
            echo json_encode([
                "SUCCESS" => 0,
                "MESSAGE" => $res["ERROR"] ?: "Failed to update Part-B",
                "API_RESPONSE" => $res["RAW"]
            ]);
        }
    }

    /**
     * Update Transporter ID
     */
    public function update_transporter($id = 0) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $id = intval($id ?: (isset($post['id']) ? $post['id'] : 0));

        $loader = new DbCompanyLoader($this->database);
        $master = $id > 0 ? $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow() : null;

        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : ($master ? $master['EWAY_BILL_NO'] : '');
        $transporterId = !empty($post['transporterId']) ? trim($post['transporterId']) : '';
        $transporterName = !empty($post['transporterName']) ? trim($post['transporterName']) : '';

        if (empty($ewbNo) || empty($transporterId)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number and Transporter ID are required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->updateTransporterId($ewbNo, $transporterId, $transporterName);

        if ($res["SUCCESS"] == 1) {
            if ($id > 0) {
                $saver = new DbCompanySave($this->database);
                $saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns([
                    "TRANSPORTER_ID" => $transporterId,
                    "TRANSPORTER_NAME" => $transporterName
                ])->update(["ID" => $id]);
            }
            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "Transporter Updated Successfully!",
                "RS" => $res["DATA"] ?: $res["RAW"]
            ]);
        } else {
            echo json_encode([
                "SUCCESS" => 0,
                "MESSAGE" => $res["ERROR"] ?: "Failed to update transporter",
                "API_RESPONSE" => $res["RAW"]
            ]);
        }
    }

    /**
     * Extend Validity of E-Way Bill (allowed strictly within [-8h, +8h] of expiry)
     */
    public function extend_validity($id = 0) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $id = intval($id ?: (isset($post['id']) ? $post['id'] : 0));

        $loader = new DbCompanyLoader($this->database);
        $master = $id > 0 ? $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow() : null;

        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : ($master ? $master['EWAY_BILL_NO'] : '');
        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $payload = [
            "ewbNo" => $ewbNo,
            "vehicleNo" => !empty($post['vehicleNo']) ? str_replace(' ', '', strtoupper($post['vehicleNo'])) : '',
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : '',
            "fromState" => intval(!empty($post['fromState']) ? $post['fromState'] : 18),
            "remainingDistance" => intval(!empty($post['remainingDistance']) ? $post['remainingDistance'] : 50),
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y'),
            "transMode" => !empty($post['transMode']) ? strval($post['transMode']) : "1",
            "extnRsnCode" => !empty($post['extnRsnCode']) ? strval($post['extnRsnCode']) : "1",
            "extnRemarks" => !empty($post['extnRemarks']) ? $post['extnRemarks'] : "Breakdown / Delay",
            "fromPincode" => intval(!empty($post['fromPincode']) ? $post['fromPincode'] : 781001),
            "consignmentStatus" => !empty($post['consignmentStatus']) ? $post['consignmentStatus'] : "M",
            "transitType" => !empty($post['transitType']) ? $post['transitType'] : "R",
            "addressLine1" => !empty($post['addressLine1']) ? $post['addressLine1'] : "",
            "addressLine2" => !empty($post['addressLine2']) ? $post['addressLine2'] : "",
            "addressLine3" => !empty($post['addressLine3']) ? $post['addressLine3'] : ""
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->extendValidity($payload);

        if ($res["SUCCESS"] == 1) {
            if ($id > 0) {
                $resData = $res["DATA"] ?: $res["RAW"];
                $validUpto = isset($resData['validUpto']) ? $resData['validUpto'] : '';
                $times = intval($master ? $master['EWAY_BILL_EXTENDED_TIMES'] : 0) + 1;
                $update = ["EWAY_BILL_EXTENDED_TIMES" => $times];
                if (!empty($validUpto)) {
                    $update["EWAY_BILL_VALID_UPTO"] = $validUpto;
                }
                $saver = new DbCompanySave($this->database);
                $saver->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($update)->update(["ID" => $id]);
            }
            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "Validity Extended Successfully!",
                "RS" => $res["DATA"] ?: $res["RAW"]
            ]);
        } else {
            echo json_encode([
                "SUCCESS" => 0,
                "MESSAGE" => $res["ERROR"] ?: "Failed to extend validity",
                "API_RESPONSE" => $res["RAW"]
            ]);
        }
    }

    /**
     * Reject E-Way Bill (within 72 hours of generation by another party)
     */
    public function reject_ewaybill() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : '';

        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->rejectEwayBill($ewbNo);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "E-Way Bill Rejected Successfully!" : ($res["ERROR"] ?: "Failed to reject E-Way Bill"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Initiate Multi-Vehicle Movement
     */
    public function initiate_multi_vehicle() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : '';

        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $payload = [
            "ewbNo" => $ewbNo,
            "groupNo" => !empty($post['groupNo']) ? $post['groupNo'] : "1",
            "totalQuantity" => floatval(!empty($post['totalQuantity']) ? $post['totalQuantity'] : 0),
            "unitCode" => !empty($post['unitCode']) ? strtoupper($post['unitCode']) : "NOS",
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : "",
            "fromStateCode" => intval(!empty($post['fromStateCode']) ? $post['fromStateCode'] : 18),
            "reasonCode" => !empty($post['reasonCode']) ? strval($post['reasonCode']) : "1",
            "reasonRem" => !empty($post['reasonRem']) ? $post['reasonRem'] : "Transshipment",
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y'),
            "transMode" => !empty($post['transMode']) ? strval($post['transMode']) : "1"
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->initiateMultiVehicleMovement($payload);

        if ($res["SUCCESS"] == 1) {
            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_EWAY_MULTI_VEHICLE)->set_columns([
                "EWB_NO" => $ewbNo,
                "GROUP_NO" => $payload["groupNo"],
                "TOTAL_QUANTITY" => $payload["totalQuantity"],
                "UNIT_CODE" => $payload["unitCode"],
                "FROM_PLACE" => $payload["fromPlace"],
                "FROM_STATE" => $payload["fromStateCode"],
                "REASON_CODE" => $payload["reasonCode"],
                "REASON_REMARK" => $payload["reasonRem"],
                "STATUS" => "INITIATED",
                "CREATE_ON" => time()
            ])->insert();
        }

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Multi-Vehicle Movement Initiated Successfully!" : ($res["ERROR"] ?: "Failed to initiate multi-vehicle movement"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Add Multi-Vehicle Details
     */
    public function add_multi_vehicle_details() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : '';

        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $payload = [
            "ewbNo" => $ewbNo,
            "groupNo" => !empty($post['groupNo']) ? $post['groupNo'] : "1",
            "vehicleNo" => !empty($post['vehicleNo']) ? str_replace(' ', '', strtoupper($post['vehicleNo'])) : '',
            "quantity" => floatval(!empty($post['quantity']) ? $post['quantity'] : 0),
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y')
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->addMultiVehicleDetails($payload);

        if ($res["SUCCESS"] == 1) {
            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_EWAY_MULTI_VEHICLE)->set_columns([
                "EWB_NO" => $ewbNo,
                "GROUP_NO" => $payload["groupNo"],
                "VEHICLE_NO" => $payload["vehicleNo"],
                "QUANTITY" => $payload["quantity"],
                "TRANS_DOC_NO" => $payload["transDocNo"],
                "TRANS_DOC_DATE" => $payload["transDocDate"],
                "STATUS" => "ADDED",
                "CREATE_ON" => time()
            ])->insert();
        }

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Vehicle Added to Multi-Vehicle Movement!" : ($res["ERROR"] ?: "Failed to add vehicle"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Generate Consolidated E-Way Bill (Trip Sheet)
     */
    public function generate_consolidated_eway() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $bills = isset($post['tripSheetEwbBills']) ? (is_array($post['tripSheetEwbBills']) ? $post['tripSheetEwbBills'] : json_decode($post['tripSheetEwbBills'], true)) : [];

        if (empty($bills)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "At least one E-Way Bill is required for consolidated trip sheet."]);
            return;
        }

        $payload = [
            "vehicleNo" => !empty($post['vehicleNo']) ? str_replace(' ', '', strtoupper($post['vehicleNo'])) : '',
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : '',
            "fromState" => intval(!empty($post['fromState']) ? $post['fromState'] : 18),
            "transMode" => !empty($post['transMode']) ? strval($post['transMode']) : "1",
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y'),
            "tripSheetEwbBills" => $bills
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->generateConsolidatedEwayBill($payload);

        if ($res["SUCCESS"] == 1) {
            $resData = $res["DATA"] ?: $res["RAW"];
            $cEwbNo = isset($resData['cEwbNo']) ? $resData['cEwbNo'] : '';
            $cEwbDate = isset($resData['cEwbDate']) ? $resData['cEwbDate'] : date('d/m/Y H:i:s');

            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_EWAY_CONSOLIDATED)->set_columns([
                "CEWB_NO" => $cEwbNo,
                "CONSOLIDATED_EWB_NO" => $cEwbNo,
                "CEWB_DATE" => $cEwbDate,
                "CONSOLIDATED_EWB_DATE" => $cEwbDate,
                "VEHICLE_NO" => $payload["vehicleNo"],
                "FROM_PLACE" => $payload["fromPlace"],
                "FROM_STATE" => $payload["fromState"],
                "TRANS_MODE" => $payload["transMode"],
                "TRANS_DOC_NO" => $payload["transDocNo"],
                "TRANS_DOC_DATE" => $payload["transDocDate"],
                "BUNDLED_EWB_LIST" => json_encode($bills),
                "EWB_BILLS_JSON" => json_encode($bills),
                "STATUS" => "GENERATED",
                "CREATE_ON" => time()
            ])->insert();

            echo json_encode([
                "SUCCESS" => 1,
                "MESSAGE" => "Consolidated E-Way Bill Generated Successfully!",
                "C_EWB_NO" => $cEwbNo,
                "C_EWB_DATE" => $cEwbDate,
                "RS" => $resData
            ]);
        } else {
            echo json_encode([
                "SUCCESS" => 0,
                "MESSAGE" => $res["ERROR"] ?: "Failed to generate consolidated E-Way Bill",
                "API_RESPONSE" => $res["RAW"]
            ]);
        }
    }

    /**
     * Change Multi-Vehicle Details (Swap broken vehicle)
     */
    public function change_multi_vehicle() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $ewbNo = !empty($post['ewbNo']) ? trim($post['ewbNo']) : '';

        if (empty($ewbNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "E-Way Bill Number is required"]);
            return;
        }

        $payload = [
            "ewbNo" => $ewbNo,
            "groupNo" => intval(!empty($post['groupNo']) ? $post['groupNo'] : 1),
            "oldvehicleNo" => !empty($post['oldvehicleNo']) ? str_replace(' ', '', strtoupper($post['oldvehicleNo'])) : '',
            "newVehicleNo" => !empty($post['newVehicleNo']) ? str_replace(' ', '', strtoupper($post['newVehicleNo'])) : '',
            "oldTranNo" => !empty($post['oldTranNo']) ? $post['oldTranNo'] : '',
            "newTranNo" => !empty($post['newTranNo']) ? $post['newTranNo'] : '',
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : '',
            "fromState" => intval(!empty($post['fromState']) ? $post['fromState'] : 18),
            "reasonCode" => strval(!empty($post['reasonCode']) ? $post['reasonCode'] : "1"),
            "reasonRem" => !empty($post['reasonRem']) ? substr(trim($post['reasonRem']), 0, 50) : "Vehicle replaced"
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->changeMultiVehicle($payload);

        if ($res["SUCCESS"] == 1) {
            $saver = new DbCompanySave($this->database);
            $saver->set_table(tableName::T_INV_EWAY_MULTI_VEHICLE)->set_columns([
                "EWB_NO" => $ewbNo,
                "GROUP_NO" => $payload["groupNo"],
                "VEHICLE_NO" => $payload["newVehicleNo"],
                "REPLACED_BY_VEHICLE" => $payload["newVehicleNo"],
                "FROM_PLACE" => $payload["fromPlace"],
                "FROM_STATE" => $payload["fromState"],
                "REASON_CODE" => $payload["reasonCode"],
                "REASON_REMARK" => $payload["reasonRem"],
                "STATUS" => "REPLACED",
                "CREATE_ON" => time()
            ])->insert();
        }

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Vehicle Replaced in Multi-Vehicle Movement!" : ($res["ERROR"] ?: "Failed to change vehicle"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Get Trip Sheet Details for Consolidated E-Way Bill
     */
    public function get_trip_sheet($tripSheetNo = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($tripSheetNo)) {
            $tripSheetNo = isset($_POST['tripSheetNo']) ? $_POST['tripSheetNo'] : (isset($_GET['tripSheetNo']) ? $_GET['tripSheetNo'] : '');
        }
        $tripSheetNo = trim($tripSheetNo);

        if (empty($tripSheetNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Trip Sheet Number is required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getTripSheet($tripSheetNo);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Trip Sheet Details Retrieved" : ($res["ERROR"] ?: "Failed to retrieve Trip Sheet"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Regenerate Consolidated E-Way Bill (Trip Sheet vehicle update)
     */
    public function regenerate_consolidated_eway() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        if ($this->legacyMutationRestricted($auth)) {
            return;
        }
        $this->database = $auth->getDatabase();

        $post = filter_input_array(INPUT_POST) ?: [];
        $tripSheetNo = !empty($post['tripSheetNo']) ? trim($post['tripSheetNo']) : '';

        if (empty($tripSheetNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Trip Sheet Number is required"]);
            return;
        }

        $payload = [
            "tripSheetNo" => preg_replace('/[^0-9]/', '', $tripSheetNo),
            "vehicleNo" => !empty($post['vehicleNo']) ? str_replace(' ', '', strtoupper($post['vehicleNo'])) : '',
            "fromPlace" => !empty($post['fromPlace']) ? $post['fromPlace'] : '',
            "fromState" => intval(!empty($post['fromState']) ? $post['fromState'] : 18),
            "transDocNo" => !empty($post['transDocNo']) ? $post['transDocNo'] : "",
            "transDocDate" => !empty($post['transDocDate']) ? $post['transDocDate'] : date('d/m/Y'),
            "transMode" => !empty($post['transMode']) ? strval($post['transMode']) : "1",
            "reasonCode" => intval(!empty($post['reasonCode']) ? $post['reasonCode'] : 1),
            "reasonRem" => !empty($post['reasonRem']) ? substr(trim($post['reasonRem']), 0, 50) : "Vehicle updated"
        ];

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->regenerateConsolidatedEway($payload);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Consolidated E-Way Bill Regenerated Successfully!" : ($res["ERROR"] ?: "Failed to regenerate trip sheet"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Inquiry: Get E-Way Bill Generated by Consigner
     */
    public function get_eway_by_consignor_doc($docNo = null, $docType = "INV") {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($docNo)) {
            $docNo = isset($_POST['docNo']) ? $_POST['docNo'] : (isset($_GET['docNo']) ? $_GET['docNo'] : '');
        }
        if (isset($_POST['docType']) && !empty($_POST['docType'])) {
            $docType = $_POST['docType'];
        } elseif (isset($_GET['docType']) && !empty($_GET['docType'])) {
            $docType = $_GET['docType'];
        }

        $docNo = trim($docNo);
        if (empty($docNo)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Document Number is required"]);
            return;
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getEwayBillGeneratedByConsigner($docNo, $docType);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "E-Way Bill Details Retrieved" : ($res["ERROR"] ?: "No E-Way Bill found for document"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Inquiry: Get E-Way Bills for Transporter by Date / GSTIN / State
     */
    public function get_eway_bills_for_transporter($date = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($date)) {
            $date = isset($_POST['date']) ? $_POST['date'] : (isset($_GET['date']) ? $_GET['date'] : date('d/m/Y'));
        }

        $client = new MyGstCafeEwayClient($this->database);

        $genGstin = isset($_POST['genGstin']) ? $_POST['genGstin'] : (isset($_GET['genGstin']) ? $_GET['genGstin'] : '');
        $stateCode = isset($_POST['stateCode']) ? $_POST['stateCode'] : (isset($_GET['stateCode']) ? $_GET['stateCode'] : '');

        if (!empty($genGstin)) {
            $res = $client->getEwayBillsForTransporterByGstin($date, $genGstin);
        } elseif (!empty($stateCode)) {
            $res = $client->getEwayBillsForTransporterByState($date, $stateCode);
        } else {
            $res = $client->getEwayBillsForTransporter($date);
        }

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Transporter E-Way Bills Retrieved" : ($res["ERROR"] ?: "No E-Way Bills found"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Inquiry: Get Inward E-Way Bills of Other Party
     */
    public function get_eway_bills_of_other_party($date = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($date)) {
            $date = isset($_POST['date']) ? $_POST['date'] : (isset($_GET['date']) ? $_GET['date'] : date('d/m/Y'));
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getEwayBillsOfOtherParty($date);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Inward E-Way Bills Retrieved" : ($res["ERROR"] ?: "No inward E-Way Bills found"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Inquiry: Get E-Way Bills Rejected by Other Party
     */
    public function get_eway_bills_rejected($date = null) {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        if (empty($date)) {
            $date = isset($_POST['date']) ? $_POST['date'] : (isset($_GET['date']) ? $_GET['date'] : date('d/m/Y'));
        }

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getEwayBillsRejectedByOthers($date);

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Rejected E-Way Bills Retrieved" : ($res["ERROR"] ?: "No rejected E-Way Bills found"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

    /**
     * Master Lookup: Official Error List
     */
    public function get_error_catalog() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"]);
            return;
        }
        $this->database = $auth->getDatabase();

        $client = new MyGstCafeEwayClient($this->database);
        $res = $client->getErrorList();

        echo json_encode([
            "SUCCESS" => $res["SUCCESS"],
            "MESSAGE" => $res["SUCCESS"] == 1 ? "Master Error List Retrieved" : ($res["ERROR"] ?: "Failed to retrieve Error List"),
            "RS" => $res["DATA"] ?: $res["RAW"]
        ]);
    }

}
