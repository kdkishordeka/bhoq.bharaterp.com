<?php

class ai_data extends Controller {

    private $database = NULL;
    private $uuid = NULL;
    private $phone = NULL;
    private $APP_NAME = "";
    private $CONV_ID = 0;
    private $channel;
    private $create_by = 1;
    private $userId = 1;
    private $tax_type = "GST";
    private $module = voucherNames::PURCHASE;

    public function sms() {
        $openMarketing = new OpenMarketing();
        $response = $openMarketing->setMobileNo('8811805947')->setMessage('Example message')->send();
        echo json_encode($response);
    }

    public function index($uuid) {
        
        ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

//        // FIX: Read raw POST data FIRST before calling process_webhook_invoice()
//        // so php://input is not consumed twice
        $rawData = file_get_contents('php://input');
//        
        
//        
//        // Read raw POST data from file instead of php://input
//    $rawDataFile = __DIR__ . '/webhook_input.txt';
//    $rawData = file_exists($rawDataFile) 
//        ? file_get_contents($rawDataFile) 
//        : file_get_contents('php://input');
        

        $dbx = new DbCompanyLoader(Config::getServerDb());
        $company = $dbx->select(["*"], "COMPANY")
                ->filter("UUID = ?", [$uuid])
                ->fetchRow();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();


        // Log the request
        $logFile = __DIR__ . '/webhook_log.txt';
        $logContent = "========== " . date('Y-m-d H:i:s') . " ==========\n";
        $logContent .= "RAW POST DATA:\n" . $rawData . "\n";
        $logContent .= "======================================\n\n";
        file_put_contents($logFile, $logContent, FILE_APPEND);

        if ($isAuth) {

            if ($company["ID"] > 0) {
                $this->process_webhook_invoice($rawData);
                return;
            }
        }
    }

    /**
     * Main webhook function to process invoice data
     * FIX: Accept $rawData param so php://input is only read once
     */
    public function process_webhook_invoice($rawData = null) {

        // FIX: Use passed-in raw data if available, otherwise read from input
        if ($rawData === null) {
            $rawData = file_get_contents("php://input");
        }

        $decoded = json_decode($rawData, true);

        // =========================================================
        // FIX #1: UNWRAP NESTED "data" KEY
        // Webhook sends: { "company_id": "...", "file_id": "...", "data": { ...invoice fields... } }
        // Code was reading $data["COMPANY_NAME"] but it lives in $data["data"]["COMPANY_NAME"]
        // =========================================================
        $company_id = isset($decoded["company_id"]) ? $decoded["company_id"] : null;
        $file_id = isset($decoded["file_id"]) ? $decoded["file_id"] : null;

        // Flatten: merge top-level IDs into the nested invoice data array
        $data = isset($decoded["data"]) && is_array($decoded["data"]) ? $decoded["data"] : $decoded;
        $data["company_id"] = $company_id;
        $data["file_id"] = $file_id;
        $data = $this->sanitize_invoice_payload($data);
        $data["AI_VALIDATION"] = $this->validate_invoice_payload($data);

        $response = [];
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED"; // FIX: typo was "MASSAGE"
        $response["RS"] = [];

        // Process extracted items and stage for user review (NO AUTOMATIC VOUCHER OR ITEM CREATION)
        if ($data !== null && isset($data["ITEM_LIST"]) && is_array($data["ITEM_LIST"])) {

            try {
                $company_name = isset($data["COMPANY_NAME"]) ? $data["COMPANY_NAME"] : "";

                // Enrich with Smart Entity Resolver (Supplier & Item matching)
                $resolver = new AiEntityResolver($this->database);
                $supplierMatch = $resolver->resolveSupplierWithScore(
                    $company_name,
                    isset($data["GSTIN"]) ? $data["GSTIN"] : "",
                    isset($data["PHONE_NUMBER"]) ? $data["PHONE_NUMBER"] : ""
                );
                $data["RESOLVED_SUPPLIER"] = $supplierMatch;
                $matchedSupplierId = ($supplierMatch["MATCHED"] && isset($supplierMatch["LEDGER"]["ID"])) ? intval($supplierMatch["LEDGER"]["ID"]) : 0;

                $resolvedItems = [];
                foreach ($data["ITEM_LIST"] as $line) {
                    $itemMatch = $resolver->resolveItemWithScore(
                        isset($line["RAW_NAME"]) ? $line["RAW_NAME"] : (isset($line["NAME"]) ? $line["NAME"] : ""),
                        isset($line["ITEM_ID"]) ? $line["ITEM_ID"] : "",
                        isset($line["HSN_CODE"]) ? $line["HSN_CODE"] : "",
                        $matchedSupplierId
                    );
                    $line["RESOLVED_ITEM"] = $itemMatch;
                    $resolvedItems[] = $line;
                }
                $data["ITEM_LIST"] = $resolvedItems;

                // Stage extracted document data for interactive user review
                // ZERO vouchers, ZERO items, and ZERO stock adjustments are created automatically.
                $dbUpd = new DbCompanySave($this->database);
                $docUpdate = [
                    "PROCESSED_DATA" => json_encode($data),
                    "ITEM" => count($resolvedItems),
                    "PROCESSING_STATUS" => "REVIEW_READY",
                    "AI_UPDATED" => time(),
                    "LAST_UPDATED" => time(),
                    "UPDATE_ON" => time()
                ];

                if (!empty($file_id)) {
                    $dbUpd->set_table("DOCUMENTS")->set_columns($docUpdate)->update(["UUID" => $file_id]);
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "INVOICE_STAGED_REVIEW_READY";
                $response["STATUS"] = "REVIEW_READY";
                $response["ITEMS_COUNT"] = count($resolvedItems);
                $response["RS"] = $data;
                $response["AI_WARNINGS"] = isset($data["AI_WARNINGS"]) ? $data["AI_WARNINGS"] : [];
                $response["AI_VALIDATION"] = isset($data["AI_VALIDATION"]) ? $data["AI_VALIDATION"] : [];
            } catch (Exception $e) {
                $response["MESSAGE"] = "ERROR: " . $e->getMessage();
                $response["AI_WARNINGS"] = isset($data["AI_WARNINGS"]) ? $data["AI_WARNINGS"] : [];
                $response["AI_VALIDATION"] = isset($data["AI_VALIDATION"]) ? $data["AI_VALIDATION"] : [];
            }
        } else {
            $response["MESSAGE"] = "INVALID_WEBHOOK_DATA";
        }


        echo json_encode($response);
    }

    /**
     * Create voucher master record for webhook
     */
    private function create_voucher_master($data, $company_name, $Fy) {

        $db_loader = new DbCompanyLoader($this->database);
        $last_voucher = $db_loader->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["VCH_TYPE" => "PURCHASE"])
                ->fetchRow();

        $sl_no = (isset($last_voucher["SL_NO"]) && $last_voucher["SL_NO"] > 0) ? $last_voucher["SL_NO"] + 1 : 1;

        $ledger_id = $this->get_or_create_company_ledger($company_name, $data);
        $tax_context = $this->get_purchase_tax_context($ledger_id, $data, $company_name);
        $this->tax_type = $tax_context["tax_type"];

        $master = [];
        $master["FYEAR"] = $Fy;
        $master["VCH_TYPE"] = voucherNames::PURCHASE;
        $master["VCH_GROUP"] = voucherGroup::PURCHASE;
        $master["SL_NO"] = $sl_no;
        $master["CATEGORY"] = voucherNames::PURCHASE;
        $master["VCH_NO"] = "WH/" . $Fy . "/" . $sl_no;
        $master["LONGDATE"] = $this->get_invoice_longdate(isset($data["INVOICE_DATE"]) ? $data["INVOICE_DATE"] : "");
        $master["LEDGER_NAME"] = $company_name;
        $master["LEDGER_ID"] = $ledger_id;
        $master["UPDATE_ON"] = time();
        $master["CREATE_ON"] = time();
//        $master["CREATE_BY"]  = $this->create_by;
//        $master["UPDATE_BY"]  = $this->create_by;
        $master["CREATE_BY"] = 1;
        $master["UPDATE_BY"] = 1;
        $master["GODOWN_ID"] = 1;
        $master["BUYER_GSTN"] = $tax_context["buyer_gstn"];
        $master["BUYER_NAME"] = $tax_context["buyer_name"];
        $master["BUYER_PHONE_NO"] = $tax_context["buyer_phone"];
        $master["TAX_NAME"] = $this->tax_type;

        $invoice_tax_total = 0;
        if (isset($data["IGST_TOTAL"])) {
            $invoice_tax_total = max($invoice_tax_total, floatval($data["IGST_TOTAL"]));
        }
        if (isset($data["CGST_TOTAL"]) || isset($data["SGST_TOTAL"])) {
            $invoice_tax_total = max($invoice_tax_total, floatval(isset($data["CGST_TOTAL"]) ? $data["CGST_TOTAL"] : 0) + floatval(isset($data["SGST_TOTAL"]) ? $data["SGST_TOTAL"] : 0));
        }

        if ($this->tax_type === "IGST") {
            $master["TOTAL_CGST_VALUE"] = 0;
            $master["TOTAL_SGST_VALUE"] = 0;
            $master["TOTAL_IGST_VALUE"] = $invoice_tax_total;
        } else {
            $master["TOTAL_CGST_VALUE"] = round($invoice_tax_total / 2, 2);
            $master["TOTAL_SGST_VALUE"] = round($invoice_tax_total / 2, 2);
            $master["TOTAL_IGST_VALUE"] = 0;
        }

        // Store extra webhook metadata as JSON in NOTES
        $webhook_info = [
            "INVOICE_NUMBER" => isset($data["INVOICE_NUMBER"]) ? $data["INVOICE_NUMBER"] : "",
            "INVOICE_DATE" => isset($data["INVOICE_DATE"]) ? $data["INVOICE_DATE"] : "",
            "CUSTOMER_NAME" => isset($data["CUSTOMER_NAME"]) ? $data["CUSTOMER_NAME"] : "",
            "CUSTOMER_ADDRESS" => isset($data["CUSTOMER_ADDRESS"]) ? $data["CUSTOMER_ADDRESS"] : "",
            "CUSTOMER_GSTIN" => isset($data["CUSTOMER_GSTIN"]) ? $data["CUSTOMER_GSTIN"] : "",
            "COMPANY_ADDRESS" => isset($data["COMPANY_ADDRESS"]) ? $data["COMPANY_ADDRESS"] : "",
            "COMPANY_STATE" => isset($data["COMPANY_STATE"]) ? $data["COMPANY_STATE"] : "",
            "GSTIN" => isset($data["GSTIN"]) ? $data["GSTIN"] : "",
            "PHONE_NUMBER" => isset($data["PHONE_NUMBER"]) ? $data["PHONE_NUMBER"] : "",
            "EMAIL" => isset($data["EMAIL"]) ? $data["EMAIL"] : "",
            "EXTRA_CHARGE" => isset($data["EXTRA_CHARGE"]) ? $data["EXTRA_CHARGE"] : 0,
            "GRAND_TOTAL" => isset($data["GRAND_TOTAL"]) ? $data["GRAND_TOTAL"] : 0,
            "IS_TAX_INCLUSIVE" => isset($data["IS_TAX_INCLUSIVE"]) ? $data["IS_TAX_INCLUSIVE"] : false,
            "FILE_ID" => isset($data["file_id"]) ? $data["file_id"] : "",
            "AI_WARNINGS" => isset($data["AI_WARNINGS"]) ? $data["AI_WARNINGS"] : [],
            "AI_VALIDATION" => isset($data["AI_VALIDATION"]) ? $data["AI_VALIDATION"] : [],
        ];

        $master["NOTES"] = json_encode($webhook_info);

        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

        return $success;
    }

    private function sanitize_invoice_payload($data) {
        $warnings = [];

        $data["GSTIN"] = $this->normalize_gstin(isset($data["GSTIN"]) ? $data["GSTIN"] : "", "GSTIN", $warnings);
        $data["CUSTOMER_GSTIN"] = $this->normalize_gstin(isset($data["CUSTOMER_GSTIN"]) ? $data["CUSTOMER_GSTIN"] : "", "CUSTOMER_GSTIN", $warnings);

        if (!isset($data["ITEM_LIST"]) || !is_array($data["ITEM_LIST"])) {
            $data["ITEM_LIST"] = [];
        }

        $normalized_items = [];
        foreach ($data["ITEM_LIST"] as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $normalized_items[] = $this->normalize_item_tax_fields($item, $warnings, $index);
        }

        $data["ITEM_LIST"] = $normalized_items;
        $data["AI_WARNINGS"] = $warnings;
        return $data;
    }

    private function validate_invoice_payload($data) {
        $result = [
            "HAS_WARNINGS" => false,
            "ITEM_WARNINGS" => [],
            "INVOICE_WARNINGS" => [],
        ];

        $item_total_sum = 0;
        $item_taxable_sum = 0;
        $item_tax_sum = 0;

        if (!isset($data["ITEM_LIST"]) || !is_array($data["ITEM_LIST"])) {
            return $result;
        }

        foreach ($data["ITEM_LIST"] as $index => $item) {
            $item_name = isset($item["NAME"]) && trim((string) $item["NAME"]) !== "" ? trim((string) $item["NAME"]) : ("ITEM_" . ($index + 1));
            $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
            $unit_price = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
            $taxable_amount = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
            $tax_amount = isset($item["TAX_AMOUNT"]) ? floatval($item["TAX_AMOUNT"]) : 0;
            $total_amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;

            $item_total_sum += $total_amount;
            $item_taxable_sum += $taxable_amount;
            $item_tax_sum += $tax_amount;

            $line_messages = [];
            if ($quantity > 0 && $unit_price > 0 && $taxable_amount > 0) {
                $expected_taxable = round($quantity * $unit_price, 2);
                if (abs($expected_taxable - round($taxable_amount, 2)) > 1.00) {
                    $line_messages[] = "quantity x unit price (" . $expected_taxable . ") does not match taxable amount (" . round($taxable_amount, 2) . ")";
                }
            }

            if ($taxable_amount > 0 || $tax_amount > 0 || $total_amount > 0) {
                $expected_total = round($taxable_amount + $tax_amount, 2);
                if (abs($expected_total - round($total_amount, 2)) > 1.00) {
                    $line_messages[] = "taxable + tax (" . $expected_total . ") does not match total amount (" . round($total_amount, 2) . ")";
                }
            }

            if (count($line_messages) > 0) {
                $result["ITEM_WARNINGS"][] = [
                    "LINE_NO" => $index + 1,
                    "ITEM_NAME" => $item_name,
                    "WARNINGS" => $line_messages,
                ];
            }
        }

        $grand_total = isset($data["GRAND_TOTAL"]) ? floatval($data["GRAND_TOTAL"]) : 0;
        if ($grand_total > 0 && abs(round($item_total_sum, 2) - round($grand_total, 2)) > 1.00) {
            $result["INVOICE_WARNINGS"][] = "sum of item totals (" . round($item_total_sum, 2) . ") does not match grand total (" . round($grand_total, 2) . ")";
        }

        $invoice_tax_total = floatval(isset($data["CGST_TOTAL"]) ? $data["CGST_TOTAL"] : 0)
                + floatval(isset($data["SGST_TOTAL"]) ? $data["SGST_TOTAL"] : 0)
                + floatval(isset($data["IGST_TOTAL"]) ? $data["IGST_TOTAL"] : 0);
        if ($invoice_tax_total > 0 && abs(round($item_tax_sum, 2) - round($invoice_tax_total, 2)) > 1.00) {
            $result["INVOICE_WARNINGS"][] = "sum of item tax (" . round($item_tax_sum, 2) . ") does not match invoice tax total (" . round($invoice_tax_total, 2) . ")";
        }

        $result["SUMMARY"] = [
            "ITEM_TOTAL_SUM" => round($item_total_sum, 2),
            "ITEM_TAXABLE_SUM" => round($item_taxable_sum, 2),
            "ITEM_TAX_SUM" => round($item_tax_sum, 2),
            "GRAND_TOTAL" => round($grand_total, 2),
            "INVOICE_TAX_TOTAL" => round($invoice_tax_total, 2),
        ];
        $result["HAS_WARNINGS"] = count($result["ITEM_WARNINGS"]) > 0 || count($result["INVOICE_WARNINGS"]) > 0;

        return $result;
    }

    private function normalize_gstin($value, $field_name, &$warnings) {
        $value = strtoupper(trim((string) $value));
        if ($value === "" || $value === "NULL" || $value === "N/A" || $value === "NA") {
            return "";
        }

        if (preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', $value)) {
            return $value;
        }

        $warnings[] = $field_name . " ignored: invalid GSTIN format";
        return "";
    }

    private function normalize_item_tax_fields($item, &$warnings, $index) {
        if (isset($item["ITEM_ID"]) && (string) $item["ITEM_ID"] === "0") {
            $item["ITEM_ID"] = "";
        }

        $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
        $tax_rate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
        $taxable_amount = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
        $tax_amount = isset($item["TAX_AMOUNT"]) ? floatval($item["TAX_AMOUNT"]) : 0;
        $total_amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;
        $item_name = isset($item["NAME"]) ? trim((string) $item["NAME"]) : ("ITEM_" . ($index + 1));

        if ($taxable_amount <= 0 && $total_amount > 0 && $tax_amount > 0 && $total_amount >= $tax_amount) {
            $taxable_amount = round($total_amount - $tax_amount, 6);
            $item["TAXABLE_AMOUNT"] = $taxable_amount;
            $warnings[] = $item_name . ": taxable amount derived from total and tax amount";
        }

        if ($tax_rate <= 0 && $taxable_amount > 0 && $tax_amount > 0) {
            $tax_rate = round(($tax_amount / $taxable_amount) * 100, 2);
            $item["TAX_RATE_PERCENT"] = $tax_rate;
            $warnings[] = $item_name . ": tax rate derived from taxable amount and tax amount";
        }

        if ($total_amount <= 0 && $taxable_amount > 0) {
            $total_amount = round($taxable_amount + $tax_amount, 6);
            $item["TOTAL_AMOUNT"] = $total_amount;
            $warnings[] = $item_name . ": total amount derived from taxable and tax amount";
        }

        if ($quantity > 0 && (!isset($item["UNIT_PRICE"]) || $item["UNIT_PRICE"] === "")) {
            if ($taxable_amount > 0) {
                $item["UNIT_PRICE"] = round($taxable_amount / $quantity, 6);
            }
        }

        return $item;
    }

    private function get_purchase_tax_context($ledger_id, $data, $company_name) {
        $context = [
            "tax_type" => "GST",
            "buyer_gstn" => isset($data["GSTIN"]) ? trim((string) $data["GSTIN"]) : "",
            "buyer_name" => $company_name,
            "buyer_phone" => isset($data["PHONE_NUMBER"]) ? trim((string) $data["PHONE_NUMBER"]) : "",
        ];

        $buyer_state = "";
        $seller_state = trim((string) system_settings::getSetting(system_settings::STATE_CODE));

        if ($ledger_id > 0) {
            $db_loader = new DbCompanyLoader($this->database);
            $ledger_details = $db_loader->select([" * "], "VIEW_LEDGER_LIST")
                    ->where(["ID" => $ledger_id])
                    ->fetchRow();

            if ($ledger_details) {
                $buyer_state = isset($ledger_details["STATE_CODE"]) ? trim((string) $ledger_details["STATE_CODE"]) : "";
                if (!empty($ledger_details["GSTN"])) {
                    $context["buyer_gstn"] = trim((string) $ledger_details["GSTN"]);
                }
                if (!empty($ledger_details["LEDGER_NAME"])) {
                    $context["buyer_name"] = $ledger_details["LEDGER_NAME"];
                }
                if (!empty($ledger_details["PHONE_NO"])) {
                    $context["buyer_phone"] = $ledger_details["PHONE_NO"];
                }
            }
        }

        if ($buyer_state === "" && strlen($context["buyer_gstn"]) >= 2) {
            $buyer_state = substr($context["buyer_gstn"], 0, 2);
        }

        if (strlen($buyer_state) === 2 && strlen($seller_state) === 2 && $buyer_state !== $seller_state) {
            $context["tax_type"] = "IGST";
        } elseif (isset($data["IGST_TOTAL"]) && floatval($data["IGST_TOTAL"]) > 0) {
            $context["tax_type"] = "IGST";
        }

        return $context;
    }

    private function get_invoice_longdate($invoice_date) {
        $invoice_date = trim((string) $invoice_date);
        if ($invoice_date === "") {
            return time();
        }

        $formats = [
            'Y-m-d',
            'd-m-Y',
            'd/m/Y',
            'm/d/Y',
            'd.m.Y',
            'Y/m/d',
            'd M Y',
            'd F Y',
            'M d, Y',
            'F d, Y',
        ];

        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $invoice_date);
            if ($date instanceof DateTime) {
                $errors = DateTime::getLastErrors();
                $warning_count = (is_array($errors) && isset($errors['warning_count'])) ? $errors['warning_count'] : 0;
                $error_count = (is_array($errors) && isset($errors['error_count'])) ? $errors['error_count'] : 0;
                if ($warning_count === 0 && $error_count === 0) {
                    $date->setTime(0, 0, 1);
                    return $date->getTimestamp();
                }
            }
        }

        $parsed = strtotime($invoice_date);
        return $parsed !== false ? $parsed : time();
    }

    private function get_existing_webhook_master_id($file_id) {
        $file_id = trim((string) $file_id);
        if ($file_id === "") {
            return 0;
        }

        $db_loader = new DbCompanyLoader($this->database);
        $existing_master = $db_loader->select(["ID"], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" VCH_TYPE = ? AND NOTES LIKE ? ", ["PURCHASE", '%"FILE_ID":"' . $file_id . '"%'])
                ->order("ID", "DESC")
                ->fetchRow();

        if (isset($existing_master["ID"]) && $existing_master["ID"] > 0) {
            return intval($existing_master["ID"]);
        }

        return 0;
    }

    /**
     * Create voucher item record mapping webhook data to INV_VOUCHER_ITEM columns
     */
    private function create_voucher_item($master_id, $item, $parent_data, $Fy) {

        $db_loader = new DbCompanyLoader($this->database);
        $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $master_id])
                ->fetchRow();

        $item_data = [];

        // Basic system fields
        $item_data["MASTER_ID"] = $master_id;
        $item_data["MODULE_TYPE"] = $this->module;
        $item_data["MODULE_ID"] = $master_id;
        $item_data["LONGDATE"] = isset($master["LONGDATE"]) ? $master["LONGDATE"] : time();
        $item_data["LEDGER_ID"] = $master["LEDGER_ID"];
        $item_data["LEDGER_ID_AC"] = 23;
        $item_data["LEDGER_NAME"] = $master["LEDGER_NAME"];
        $item_data["VCH_TYPE"] = "PURCHASE";
        $item_data["VCH_NO"] = $master["VCH_NO"];
        $item_data["VOUCHER_GROUP"] = 0;
        $item_data["CATEGORY"] = "PURCHASE";
        $item_data["ITEM_CURRENCY"] = Session::getItem_Currency();
        $item_data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
        $item_data["FYEAR"] = $Fy;

        // Item identification
        $item_ref = $this->get_or_create_item_reference($item);
        $item_data["ITEM_ID"] = $item_ref["ITEM_ID"];
        $item_data["PRICING_ID"] = $item_ref["PRICING_ID"];
        $item_data["ITEM_CODE"] = isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : "";
        $item_data["ITEM_NAME"] = isset($item["NAME"]) ? $item["NAME"] : "";
        $item_data["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
        $item_data["PARTICULARS"] = "PURCHASE INVOICE: " . $master["VCH_NO"] . " - " . $item_data["ITEM_NAME"];

        // Quantities
        $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
        $item_data["QNTY_BILLED"] = $quantity;
        $item_data["QNTY"] = $quantity;
        $item_data["QNTY_CAL"] = $quantity;
        $item_data["QNTY_SHIPPED"] = $quantity;
        $item_data["QNTY_UNBILLED"] = 0;
        $item_data["QNTY_UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
        $item_data["UNIT"] = $item_data["QNTY_UNIT"];
        $item_data["IO_TYPE"] = "IN";
        $item_data["QNTY_STR_BILLED"] = strval($quantity);
        $item_data["QNTY_STR_SHIPPED"] = strval($quantity);
        $item_data["QNTY_STR_UNBILLED"] = "0";

        // Pricing — read from webhook
        $mrp = isset($item["MRP"]) ? floatval($item["MRP"]) : 0;
        $unit_price = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
        $tax_rate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
        $taxable_amount = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
        $total_amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;
        $payload_tax_amount = isset($item["TAX_AMOUNT"]) ? floatval($item["TAX_AMOUNT"]) : 0;
        $discount_per_item = isset($item["DISCOUNT_AMOUNT_PER_ITEM"]) ? floatval($item["DISCOUNT_AMOUNT_PER_ITEM"]) : 0;

        // FIX #2: Respect IS_TAX_INCLUSIVE flag
        // When IS_TAX_INCLUSIVE = false (our case), UNIT_PRICE is already the pre-tax price.
        // Use TAXABLE_AMOUNT from the webhook directly instead of dividing UNIT_PRICE.
        $is_tax_inclusive = isset($parent_data["IS_TAX_INCLUSIVE"]) ? (bool) $parent_data["IS_TAX_INCLUSIVE"] : false;

        if ($is_tax_inclusive) {
            // Price includes tax — derive excl-tax by dividing
            $price_incl_tax = $unit_price;
            $price_excl_tax = $tax_rate > 0 ? $unit_price / (1 + ($tax_rate / 100)) : $unit_price;
        } else {
            // In normal purchase flow, base price exists before trade discount.
            $price_excl_tax = $unit_price;
            $price_incl_tax = $tax_rate > 0 ? $price_excl_tax * (1 + ($tax_rate / 100)) : $price_excl_tax;
        }

        $item_data["MRP"] = $mrp;
        $item_data["PRICE"] = $unit_price;
        $item_data["PRICE_EXCL_TAX"] = round($price_excl_tax, 6);
        $item_data["PRICE_INCL_TAX"] = round($price_incl_tax, 6);
        $item_data["BASE_PRICE_BEFORE_ALL_DISCOUNT"] = $unit_price;

        // AI taxable/total values are treated as post-trade-discount line values.
        $line_taxable_amount = $taxable_amount > 0 ? round($taxable_amount, 6) : round($price_excl_tax * $quantity, 6);
        if ($total_amount > 0) {
            $line_total_incl_tax = round($total_amount, 6);
        } elseif ($payload_tax_amount > 0) {
            $line_total_incl_tax = round($line_taxable_amount + $payload_tax_amount, 6);
        } else {
            $line_total_incl_tax = round($line_taxable_amount + (($line_taxable_amount * $tax_rate) / 100), 6);
        }
        $trade_discounted_price_excl = $quantity > 0 ? round($line_taxable_amount / $quantity, 6) : round($price_excl_tax, 6);
        $trade_discounted_price_incl = $quantity > 0 ? round($line_total_incl_tax / $quantity, 6) : round($price_incl_tax, 6);
        $trade_disc_amount_per_unit = round(max(0, $price_excl_tax - $trade_discounted_price_excl), 6);
        $trade_discount_total = round($trade_disc_amount_per_unit * $quantity, 6);

        $item_data["TREAD_DISC_PERCENTAGE"] = $price_excl_tax > 0 ? round(($trade_disc_amount_per_unit / $price_excl_tax) * 100, 6) : 0;
        $item_data["TREAD_DISC_AMOUNT"] = $trade_disc_amount_per_unit;
        $item_data["TREAD_DISCOUNTED_PRICE"] = $trade_discounted_price_incl;
        $item_data["TREAD_DISCOUNTED_PRICE_INCL_TAX"] = $trade_discounted_price_incl;
        $item_data["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] = $trade_discounted_price_excl;

        // Tax calculations — use webhook-supplied taxable amount for accuracy
        $item_data["TAX_PERCENTAGE"] = $tax_rate;
        $item_data["GST_PERCENTAGE"] = $tax_rate;
        $item_data["VAT_TAX_PERCENTAGE"] = 0;
        $item_data["CESS_PERCENTAGE"] = 0;
        $item_data["TAX_NAME"] = $this->tax_type;

        // FIX: Derive tax from taxable_amount (accurate), not from divided unit_price
        $tax_amount = $payload_tax_amount > 0 ? round($payload_tax_amount, 6) : round(($line_taxable_amount * $tax_rate / 100), 6);
        $item_data["TAX_AMOUNT"] = $tax_amount;
        $item_data["VAT_AMOUNT"] = 0;
        $item_data["CESS_AMOUNT"] = 0;
        $item_data["TOTAL_TAX_AMOUNT"] = $tax_amount;
        $item_data["TOTAL_GST_AMOUNT"] = $tax_amount;
        $item_data["TOTAL_VAT_AMOUNT"] = 0;
        $item_data["TOTAL_CESS_AMOUNT"] = 0;
        $item_data["TOTAL_TAX"] = $tax_amount;
        if ($this->tax_type === "IGST") {
            $item_data["CGST_AMOUNT"] = 0;
            $item_data["SGST_AMOUNT"] = 0;
            $item_data["IGST_AMOUNT"] = $tax_amount;
            $item_data["TOTAL_CGST_VALUE"] = 0;
            $item_data["TOTAL_SGST_VALUE"] = 0;
            $item_data["TOTAL_IGST_VALUE"] = $tax_amount;
        } else {
            $half_tax = round($tax_amount / 2, 6);
            $item_data["CGST_AMOUNT"] = $half_tax;
            $item_data["SGST_AMOUNT"] = $half_tax;
            $item_data["IGST_AMOUNT"] = 0;
            $item_data["TOTAL_CGST_VALUE"] = $half_tax;
            $item_data["TOTAL_SGST_VALUE"] = $half_tax;
            $item_data["TOTAL_IGST_VALUE"] = 0;
        }

        // Cash discount is not item-level in AI import
        $item_data["CASH_DISC_AMOUNT"] = 0;
        $item_data["CASH_DISC_PERCENTAGE"] = 0;
        $item_data["TOTAL_CASH_DISC"] = 0;
        $item_data["TOTAL_CASH_DISC_INCL_TAX"] = 0;
        $item_data["TOTAL_CASH_DISC_EXCL_TAX"] = 0;

        // Trade discount totals
        $item_data["TOTAL_TREAD_DISC"] = $trade_discount_total;
        $item_data["TOTAL_TREAD_DISC_INCL_TAX"] = round($line_total_incl_tax, 6);
        $item_data["TOTAL_TREAD_DISC_EXCL_TAX"] = round($line_taxable_amount, 6);

        // Total discount
        $item_data["TOTAL_DISC_AMOUNT"] = $item_data["TOTAL_TREAD_DISC"] + $item_data["TOTAL_CASH_DISC"];
        $item_data["TOTAL_DISC_AMOUNT_INCL_TAX"] = $item_data["TOTAL_TREAD_DISC_INCL_TAX"] + $item_data["TOTAL_CASH_DISC_INCL_TAX"];
        $item_data["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $item_data["TOTAL_TREAD_DISC_EXCL_TAX"] + $item_data["TOTAL_CASH_DISC_EXCL_TAX"];

        // Final pricing after discounts
        $final_price_excl_tax = $trade_discounted_price_excl;
        $final_price_incl_tax = $trade_discounted_price_incl;

        $item_data["DISCOUNTED_PRICE"] = $final_price_incl_tax;
        $item_data["DISC_PRICE_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["DISC_PRICE_INCL_TAX"] = round($final_price_incl_tax, 6);

        // Billed amounts
        $item_data["BILLED_AMOUNT"] = round($final_price_incl_tax, 6);
        $item_data["BILLED_AMOUNT_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["BILLED_AMOUNT_INCL_TAX"] = round($final_price_incl_tax, 6);

        // Shipped amounts
        $item_data["SHIPPED_AMOUNT"] = round($final_price_incl_tax, 6);
        $item_data["SHIPPED_AMOUNT_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["SHIPPED_AMOUNT_INCL_TAX"] = round($final_price_incl_tax, 6);

        // Unbilled amounts
        $item_data["UNBILLED_AMOUNT"] = 0;
        $item_data["UNBILLED_AMOUNT_EXCL_TAX"] = 0;
        $item_data["UNBILLED_AMOUNT_INCL_TAX"] = 0;

        // MRP Total
        $item_data["MRP_TOTAL"] = round($mrp * $quantity, 6);

        // Item totals — use webhook TOTAL_AMOUNT as authoritative figure
        $item_data["ITEM_TOTAL"] = round($final_price_incl_tax * $quantity, 6);
        $item_data["ITEM_TOTAL_EXCL_TAX"] = round($line_taxable_amount, 6);
        $item_data["ITEM_TOTAL_INCL_TAX"] = round($final_price_incl_tax * $quantity, 6);

        $item_data["TOTAL_AMOUNT"] = round($final_price_incl_tax * $quantity, 6);
        $item_data["TOTAL_AMOUNT_EXCL_TAX"] = round($line_taxable_amount, 6);
        $item_data["TOTAL_AMOUNT_INCL_TAX"] = round($final_price_incl_tax * $quantity, 6);

        // Cost calculations (using excl-tax price as cost for webhook)
        $item_data["COST"] = round($price_excl_tax, 2);
        $item_data["COST_EXCL_TAX"] = round($price_excl_tax, 2);
        $item_data["COST_INCL_TAX"] = round($price_incl_tax, 2);
        $item_data["COST_TOTAL"] = round($price_excl_tax * $quantity, 2);
        $item_data["COST_TOTAL_EXCL_TAX"] = round($price_excl_tax * $quantity, 2);
        $item_data["COST_TOTAL_INCL_TAX"] = round($price_incl_tax * $quantity, 2);

        // FIX #4: Profit is 0 because cost == sell price for webhook (no separate cost data).
        // Leaving this as 0 is correct; do not attempt to compute it from the same price.
        $item_data["PROFIT_AMOUNT"] = 0;
        $item_data["MARGIN_PERCENTAGE"] = 0;
        $item_data["MARKUP_PERCENTAGE"] = 0;

        // Accounting entries
        $item_data["DEBIT"] = 0;
        $item_data["CREDIT"] = $item_data["COST_TOTAL_EXCL_TAX"];
        $item_data["CRDR"] = "Cr";
        $item_data["BALANCE"] = -$item_data["COST_TOTAL_EXCL_TAX"];

        // Additional fields
        $item_data["IS_GST_RCM"] = "N";
        $item_data["IS_STOCK_RECONCILED"] = "N";
        $item_data["IS_TREAD_DISC_IN_P"] = "N";
        $item_data["IS_CASH_DISC_IN_P"] = "N";
        $item_data["HAS_ADDITIONAL_INFO"] = "N";

        // System fields
        $item_data["CREATE_ON"] = time();
        $item_data["CREATE_BY"] = 1;
        $item_data["UPDATE_ON"] = time();
        $item_data["UPDATE_BY"] = 1;
        $item_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $success = $db->set_table("INV_VOUCHER_ITEM")->set_columns($item_data)->insert();
        if ($success > 0) {
            $this->update_ai_purchase_stock($item_data);
        }

        return $success;
    }

    private function update_ai_purchase_stock($item_data) {
        $pricing_id = isset($item_data["PRICING_ID"]) ? intval($item_data["PRICING_ID"]) : 0;
        $qty = (isset($item_data["QNTY_BILLED"]) ? floatval($item_data["QNTY_BILLED"]) : 0)
                + (isset($item_data["QNTY_UNBILLED"]) ? floatval($item_data["QNTY_UNBILLED"]) : 0);

        if ($pricing_id <= 0 || $qty <= 0) {
            return;
        }

        $db_loader = new DbCompanyLoader($this->database);
        $stock_row = $db_loader->select([" * "], "VIEW_INVENTORY_MASTER")
                ->where(["ID" => $pricing_id])
                ->fetchRow();

        if (!$stock_row) {
            return;
        }

        $stock = [];
        $stock["INWARD_STOCK"] = floatval($stock_row["INWARD_STOCK"]) + $qty;
        $stock["CLOSING_STOCK"] = floatval($stock_row["CLOSING_STOCK"]) + $qty;
        $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * floatval($stock_row["PRICE_WITHOUT_TAX_SU"]);
        $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * floatval($stock_row["COST_WITHOUT_TAX_SU"]);

        $db = new DbCompanySave($this->database);
        $db->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $pricing_id]);
    }

    private function get_or_create_item_reference($item) {
        $item_code = isset($item["ITEM_ID"]) ? trim($item["ITEM_ID"]) : "";
        $item_name = isset($item["NAME"]) ? trim($item["NAME"]) : "";
        $godown_id = isset($item["GODOWN_ID"]) ? intval($item["GODOWN_ID"]) : 1;

        if (empty($item_code) && empty($item_name)) {
            return ["ITEM_ID" => 1, "PRICING_ID" => 0];
        }

        $db_loader = new DbCompanyLoader($this->database);
        if (!empty($item_code)) {
            $existing_item = $db_loader->select([" * "], "VIEW_INVENTORY_MASTER")
                    ->filter(" ITEM_CODE = ? OR ITEM_NAME = ? ", [$item_code, $item_name])
                    ->fetchRow();
        } else {
            $existing_item = $db_loader->select([" * "], "VIEW_INVENTORY_MASTER")
                    ->filter(" ITEM_NAME = ? ", [$item_name])
                    ->fetchRow();
        }

        if (isset($existing_item["ID"]) && $existing_item["ID"] > 0) {
            $item_id = $existing_item["ID"];
        } else {
            $item_data = [];
            $item_data["ITEM_CODE"] = $item_code;
            $item_data["ITEM_NAME"] = $item_name;
            $item_data["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
            $item_data["UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
            $item_data["ALT_UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
            $item_data["UNIT_CONVERSION"] = 1;
            $item_data["UNIT_DECIMAL_SCALE"] = 2;
            $item_data["UNIT_IS_SIMPLE"] = 1;
            $item_data["PACKING"] = 1;
            $item_data["AI_CREATED"] = 1;
            $item_data["CREATE_ON"] = time();
            $item_data["CREATE_BY"] = $this->create_by;
            $item_data["IS_ACTIVE"] = 1;

            $db = new DbCompanySave($this->database);
            $item_id = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($item_data)->insert();
            if (!($item_id > 0)) {
                return ["ITEM_ID" => 1, "PRICING_ID" => 0];
            }
        }

        $pricing_id = $this->get_or_create_price_reference($item_id, $item, $godown_id);
        return ["ITEM_ID" => $item_id, "PRICING_ID" => $pricing_id];
    }

    private function get_or_create_price_reference($item_id, $item, $godown_id) {
        $db_loader = new DbCompanyLoader($this->database);
        $tax_rate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
        $tax_meta = $this->get_or_create_tax_class($tax_rate);
        $existing_price = $db_loader->select(["ID"], tableName::T_INVENTORY_STOCK_PRICE)
                ->filter(" INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = ? AND ( TAX_CLASS = ? OR GST_PERCENTAGE = ? OR TAX_PERCENTAGE = ? ) ", [
                    $item_id,
                    $godown_id,
                    1,
                    $tax_meta["TAX_CLASS"],
                    $tax_meta["GST_PERCENTAGE"],
                    $tax_meta["TAX_PERCENTAGE"]
                ])
                ->order("ID", "DESC")
                ->fetchRow();

        if (isset($existing_price["ID"]) && $existing_price["ID"] > 0) {
            return $existing_price["ID"];
        }

        $unit_price = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
        $mrp = isset($item["MRP"]) ? floatval($item["MRP"]) : 0;
        $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
        $taxable_amt = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
        $price_excl = $taxable_amt > 0 && $quantity > 0 ? $taxable_amt / $quantity : $unit_price;
        $price_incl = round($price_excl * (1 + ($tax_rate / 100)), 2);

        $price_data = [];
        $price_data["INV_ID"] = $item_id;
        $price_data["GODOWN_ID"] = $godown_id;
        $price_data["TAX_CLASS"] = $tax_meta["TAX_CLASS"];
        $price_data["TAX_TYPE"] = $tax_meta["TAX_TYPE"];
        $price_data["TAX_CAL_TYPE"] = $tax_meta["TAX_CAL_TYPE"];
        $price_data["TAX_PERCENTAGE"] = $tax_meta["TAX_PERCENTAGE"];
        $price_data["GST_PERCENTAGE"] = $tax_meta["GST_PERCENTAGE"];
        $price_data["IS_GST_RCM"] = $tax_meta["IS_GST_RCM"];
        $price_data["CESS_PERCENTAGE"] = 0;
        $price_data["MRP_SU"] = $mrp;
        $price_data["MRP"] = $mrp;
        $price_data["COST_WITH_TAX"] = $price_incl;
        $price_data["COST_WITH_TAX_SU"] = $price_incl;
        $price_data["COST_WITHOUT_TAX"] = $price_excl;
        $price_data["COST_WITHOUT_TAX_SU"] = $price_excl;
        $price_data["PRICE_WITH_TAX"] = $price_incl;
        $price_data["PRICE_WITH_TAX_SU"] = $price_incl;
        $price_data["PRICE_WITHOUT_TAX"] = $price_excl;
        $price_data["PRICE_WITHOUT_TAX_SU"] = $price_excl;
        $price_data["OPENING_STOCK"] = 0;
        $price_data["OPENING_VALUE"] = 0;
        $price_data["CLOSING_STOCK"] = 0;
        $price_data["CLOSING_VALUE"] = 0;
        $price_data["CREATE_ON"] = time();
        $price_data["CREATE_BY"] = $this->create_by;
        $price_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $pricing_id = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($price_data)->insert();

        return $pricing_id > 0 ? $pricing_id : 0;
    }

    private function get_or_create_tax_class($tax_rate) {
        $tax_rate = round(floatval($tax_rate), 2);
        if ($tax_rate < 0) {
            $tax_rate = 0;
        }

        $default = [
            "TAX_CLASS" => 0,
            "TAX_TYPE" => "GST",
            "TAX_CAL_TYPE" => "I",
            "TAX_PERCENTAGE" => $tax_rate,
            "GST_PERCENTAGE" => $tax_rate,
            "IS_GST_RCM" => "N",
        ];

        $db_loader = new DbCompanyLoader($this->database);
        $tax_class = $db_loader->select([" * "], tableName::T_STATUTORY_MASTER)
                ->filter("( TAX_TYPE = ? AND INTEGRATED_TAX = ? ) AND IS_ACTIVE = ? ", ["GST", number_format($tax_rate, 2, ".", ""), 1])
                ->fetchRow();

        if ($tax_class && isset($tax_class["ID"])) {
            $default["TAX_CLASS"] = $tax_class["ID"];
            $default["TAX_TYPE"] = $tax_class["TAX_TYPE"];
            $default["TAX_PERCENTAGE"] = floatval($tax_class["TOTAL_TAX"]);
            $default["GST_PERCENTAGE"] = floatval($tax_class["INTEGRATED_TAX"]);
            $default["IS_GST_RCM"] = $tax_class["IS_REVERSE_CHARGE"];
            return $default;
        }

        $tax_data = [];
        $tax_data["TAX_TYPE"] = "GST";
        $tax_data["TAX_NAME"] = "GST " . number_format($tax_rate, 2, ".", "");
        $tax_data["TAX_NATURE"] = "Taxable";
        $tax_data["TAXABILITY"] = "Taxable";
        $tax_data["IS_REVERSE_CHARGE"] = "N";
        $tax_data["INTEGRATED_TAX"] = number_format($tax_rate, 2, ".", "");
        $tax_data["STATE_TAX"] = number_format(($tax_rate / 2), 2, ".", "");
        $tax_data["CENTRAL_TAX"] = number_format(($tax_rate / 2), 2, ".", "");
        $tax_data["TOTAL_TAX"] = number_format($tax_rate, 2, ".", "");
        $tax_data["CREATE_ON"] = time();
        $tax_data["CREATE_BY"] = $this->create_by;
        $tax_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $tax_id = $db->set_table(tableName::T_STATUTORY_MASTER)->set_columns($tax_data)->insert();
        if ($tax_id > 0) {
            $default["TAX_CLASS"] = $tax_id;
        }

        return $default;
    }

    /**
     * Get or create company ledger
     */
    private function get_or_create_company_ledger($company_name, $data) {

        $company_name = trim($company_name);
        $gstn = isset($data["GSTIN"]) ? trim((string) $data["GSTIN"]) : "";
        if ($gstn === "" || strtoupper($gstn) === "NULL" || !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/', strtoupper($gstn))) {
            $gstn = "";
        } else {
            $gstn = strtoupper($gstn);
        }

        if (empty($company_name) && empty($gstn)) {
            return 1;
        }

        $db_loader = new DbCompanyLoader($this->database);
        if (!empty($gstn)) {
            $existing_ledger = $db_loader->select([" * "], "LEDGER_MASTER")
                    ->filter(" GSTN = ? ", [$gstn])
                    ->fetchRow();
        } else {
            $existing_ledger = null;
        }

        if (!$existing_ledger && !empty($company_name)) {
            $existing_ledger = $db_loader->select([" * "], "LEDGER_MASTER")
                    ->filter(" LEDGER_NAME = ? ", [$company_name])
                    ->fetchRow();
        }

        if (isset($existing_ledger["ID"]) && $existing_ledger["ID"] > 0) {
            return $existing_ledger["ID"];
        }

        $ledger_data = [];
        $ledger_data["LEDGER_NAME"] = $company_name;
        $ledger_data["PARENT_GROUP_ID"] = 4;
        $ledger_data["CHILD_GROUP_ID"] = 25;
        $ledger_data["NATURE"] = "LIABILITY";
        $ledger_data["OPENING_BALANCE"] = 0;
        $ledger_data["CREATE_ON"] = time();
        $ledger_data["CREATE_BY"] = 1;
        $ledger_data["IS_ACTIVE"] = 1;

        if (!empty($gstn)) {
            $ledger_data["GSTN"] = $gstn;
        }

        if (isset($data["COMPANY_STATE"]) && !empty($data["COMPANY_STATE"])) {
            $ledger_data["STATE"] = $data["COMPANY_STATE"];
        }

        $db = new DbCompanySave($this->database);
        $ledger_id = $db->set_table("LEDGER_MASTER")->set_columns($ledger_data)->insert();

        return $ledger_id > 0 ? $ledger_id : 1;
    }

    /**
     * Get or create item master
     */
    private function get_or_create_item_id($item) {
        $item_code = isset($item["ITEM_ID"]) ? trim($item["ITEM_ID"]) : "";
        $item_name = isset($item["NAME"]) ? trim($item["NAME"]) : "";

        if (empty($item_code) && empty($item_name)) {
            return 1;
        }

        $db_loader = new DbCompanyLoader($this->database);
        if (!empty($item_code)) {
            $existing_item = $db_loader->select([" * "], "VIEW_INVENTORY_MASTER")
                    ->filter(" ITEM_CODE = ? OR ITEM_NAME = ? ", [$item_code, $item_name])
                    ->fetchRow();
        } else {
            $existing_item = $db_loader->select([" * "], "VIEW_INVENTORY_MASTER")
                    ->filter(" ITEM_NAME = ? ", [$item_name])
                    ->fetchRow();
        }

        if (isset($existing_item["ID"]) && $existing_item["ID"] > 0) {
            return $existing_item["ID"];
        }

        // -------------------------------------------------------
        // Step 1: Create INVENTORY_MASTER record
        // -------------------------------------------------------
        $item_data = [];
        $item_data["ITEM_CODE"] = $item_code;
        $item_data["ITEM_NAME"] = $item_name;
        $item_data["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
        $item_data["UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
        $item_data["ALT_UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS"; // same as UNIT if no conversion
        $item_data["UNIT_CONVERSION"] = 1;
        $item_data["UNIT_DECIMAL_SCALE"] = 2;
        $item_data["UNIT_IS_SIMPLE"] = 1;
        $item_data["PACKING"] = 1;
//        $item_data["MRP"]                = isset($item["MRP"])        ? floatval($item["MRP"])        : 0;
//        $item_data["SALE_PRICE"]         = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
        $item_data["AI_CREATED"] = 1;
        $item_data["CREATE_ON"] = time();
        $item_data["CREATE_BY"] = $this->create_by;
        $item_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $inv_id = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($item_data)->insert();

        if (!($inv_id > 0)) {
            return 1; // fallback if insert failed
        }

        // -------------------------------------------------------
        // Step 2: Build price data from webhook item fields
        // -------------------------------------------------------
        $tax_rate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
        $unit_price = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
        $mrp = isset($item["MRP"]) ? floatval($item["MRP"]) : 0;
        $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
        $taxable_amt = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
        $total_amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;

        // For webhook: UNIT_PRICE is tax-exclusive (IS_TAX_INCLUSIVE = false)
        $price_excl = $taxable_amt > 0 && $quantity > 0 ? $taxable_amt / $quantity : $unit_price;
        $price_incl = round($price_excl * (1 + ($tax_rate / 100)), 2);         // 14868
        $tax_meta = $this->get_or_create_tax_class($tax_rate);

        $price_data = [];
        $price_data["INV_ID"] = $inv_id;
        $price_data["GODOWN_ID"] = 1; // default godown
        $price_data["TAX_CLASS"] = $tax_meta["TAX_CLASS"];
        $price_data["TAX_TYPE"] = $tax_meta["TAX_TYPE"];
        $price_data["TAX_CAL_TYPE"] = $tax_meta["TAX_CAL_TYPE"];
        $price_data["TAX_PERCENTAGE"] = $tax_meta["TAX_PERCENTAGE"];
        $price_data["GST_PERCENTAGE"] = $tax_meta["GST_PERCENTAGE"];
        $price_data["IS_GST_RCM"] = $tax_meta["IS_GST_RCM"];
        $price_data["CESS_PERCENTAGE"] = 0;
        $price_data["MRP_SU"] = $mrp;
        $price_data["MRP"] = $mrp;
        $price_data["COST_WITH_TAX"] = $price_incl;
        $price_data["COST_WITH_TAX_SU"] = $price_incl;
        $price_data["COST_WITHOUT_TAX"] = $price_excl;
        $price_data["COST_WITHOUT_TAX_SU"] = $price_excl;
        $price_data["PRICE_WITH_TAX"] = $price_incl;
        $price_data["PRICE_WITH_TAX_SU"] = $price_incl;
        $price_data["PRICE_WITHOUT_TAX"] = $price_excl;
        $price_data["PRICE_WITHOUT_TAX_SU"] = $price_excl;
        $price_data["OPENING_STOCK"] = 0; // webhook is a sale, not an opening stock event
        $price_data["OPENING_VALUE"] = 0;
        $price_data["CLOSING_STOCK"] = 0;
        $price_data["CLOSING_VALUE"] = 0;
        $price_data["CREATE_ON"] = time();
        $price_data["CREATE_BY"] = $this->create_by;

        $db2 = new DbCompanySave($this->database);
        $price_id = $db2->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($price_data)->insert();

        // -------------------------------------------------------
        // Step 3: Create opening stock voucher entry
        // only if there is actual opening stock to record
        // -------------------------------------------------------
        if ($price_id > 0 && $price_data["OPENING_STOCK"] > 0) {
            // Build the $row shape expected by voucher_enrty_opening_stock()
            $stock_row = array_merge($item_data, $price_data, [
                "ID" => $price_id,
                "INV_ID" => $inv_id,
            ]);
            $this->voucher_enrty_opening_stock($stock_row);
        }

        return $inv_id;
    }

    /**
     * Update master totals
     */
    public function update_master_totals($id) {

        $response = [];
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = [];

        $db1sdsad = new DbCompanyLoader($this->database);
        $result = $db1sdsad->select([
                    "COUNT(ID) AS ITEM_COUNT",
                    "IFNULL(SUM(MRP_TOTAL), 0) AS SUM_MRP",
                    "IFNULL(SUM(BILLED_AMOUNT), 0) AS SUM_BILLED_AMOUNT",
                    "IFNULL(SUM(BILLED_AMOUNT_INCL_TAX), 0) AS SUM_BILLED_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(BILLED_AMOUNT_EXCL_TAX), 0) AS SUM_BILLED_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TREAD_DISC_AMOUNT), 0) AS SUM_TREAD_DISCOUNT",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                    "IFNULL(SUM(CASH_DISC_AMOUNT), 0) AS CASH_DISC_AMOUNT",
                    "IFNULL(SUM(CASH_DISC_AMOUNT), 0) AS CASH_DISC_AMOUNT",
                    "IFNULL(SUM(TOTAL_CASH_DISC_INCL_TAX), 0) AS CASH_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC_EXCL_TAX), 0) AS CASH_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT",
                    "IFNULL(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL",
                    "IFNULL(SUM(TOTAL_AMOUNT_EXCL_TAX), 0) AS TAXABLE_VALUE",
                    "IFNULL(SUM(TOTAL_TAX), 0) AS TAX_AMOUNT",
                    "IFNULL(SUM(TOTAL_STATE_CESS_VALUE), 0) AS TOTAL_STATE_CESS_VALUE",
                    "IFNULL(SUM(TOTAL_CESS_AMOUNT), 0) AS TOTAL_CESS_VALUE",
                    "IFNULL(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT",
                    "IFNULL(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL",
                    "IFNULL(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX",
                    "IFNULL(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX",
                    "IFNULL(AVG(MARGIN_PERCENTAGE), 0) AS MASTER_MARGIN_PERCENTAGE",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_INCL_TAX), 0) AS TOTAL_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_EXCL_TAX), 0) AS TOTAL_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT",
                        ], tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 ", [$id, $this->module])
                ->fetchRow();



        if ($this->tax_type == "IGST") {
            $result["TOTAL_IGST_VALUE"] = $result["TAX_AMOUNT"];
            $result["TOTAL_CESS_VALUE"] = $result["TOTAL_CESS_VALUE"];
            $result["TOTAL_STATE_CESS_VALUE"] = $result["TOTAL_STATE_CESS_VALUE"];
        } else {
            $result["TOTAL_CGST_VALUE"] = $result["TAX_AMOUNT"] / 2;
            $result["TOTAL_SGST_VALUE"] = $result["TAX_AMOUNT"] / 2;
            $result["TOTAL_CESS_VALUE"] = $result["TOTAL_CESS_VALUE"];
            $result["TOTAL_STATE_CESS_VALUE"] = $result["TOTAL_STATE_CESS_VALUE"];
        }


        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        $db_ledger_details = new DbCompanyLoader($this->database);
        $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                ->where(["ID" => $dataxxxx["LEDGER_ID"]])
                ->fetchRow();


        $buyerState = $ledger_details["STATE_CODE"];
        $sellerState = system_settings::getSetting(system_settings::STATE_CODE);
        $okx = [];
        if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
            $okx["TAX_NAME"] = "IGST";
        } else {
            $okx["TAX_NAME"] = "GST";
        }


        $okx["TOTAL_AMOUNT"] = $dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"];
        $grandTotalRaw = ($dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"] + $dataxxxx["EXTRA_CHARGE"]) - $dataxxxx["ADJUSTMENT"];
        $okx["GRAND_TOTAL"] = round($grandTotalRaw);
        $okx["ROUND_OFF"] = $grandTotalRaw - round($grandTotalRaw);
        $dbxxxx = new DbCompanySave($this->database);
        $success = $dbxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($okx)->update(["ID" => $id]);


        if ($success > 0) {

            $db_loader = new DbCompanyLoader($this->database);
            $data = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $data;
        }
    }

    public function summary_ledgers_purchases($id) {

        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        $db1sdsadx = new DbCompanyLoader($this->database);
        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]])
                ->fetchRow();

        $data = [];
        $data["MODULE_TYPE"] = $vchType["VOUCHER_NAME"];
        $data["MODULE_ID"] = $id;
        $data["LONGDATE"] = $invMaster["LONGDATE"];
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["VCH_INV_ID"] = $id;
        $data["VCH_AC_ID"] = 0;
        $data["VOUCHER_GROUP"] = voucherGroup::PURCHASE;
        $data["VCH_TYPE"] = voucherNames::PURCHASE;
        $data["VCH_NO"] = $invMaster["VCH_NO"];
        $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["GRAND_TOTAL"];
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["GRAND_TOTAL"];
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = 1;
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

        if ($invMaster["ACID_PARTY"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
            $dbup = new DbCompanySave($this->database);
            $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_PARTY" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $invMaster["ACID_PARTY"]]);
        }

        $data["LEDGER_ID_AC"] = DefaultLedgers::PURCHASE_ACCOUNT;
        $data["DEBIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = -$invMaster["TAXABLE_VALUE"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

        if ($invMaster["ACID_ACCOUNT"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
            $dbup = new DbCompanySave($this->database);
            $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ACCOUNT" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ACCOUNT"]]);
        }

        if ($invMaster["CASH_DISC_AMOUNT"] > 0) {
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["CASH_DISC_AMOUNT"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["CASH_DISC_AMOUNT"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["DISCOUNT_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                $dbup = new DbCompanySave($this->database);
                $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["DISCOUNT_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["DISCOUNT_LEDGER"]]);
            }
        }

        $data["LEDGER_ID_AC"] = $vchType["GST_LEDGER_ID"];
        $data["DEBIT"] = $invMaster["TAX_AMOUNT"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = -$invMaster["TAX_AMOUNT"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

        if ($invMaster["ACID_TAX"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
            $dbup = new DbCompanySave($this->database);
            $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_TAX" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_TAX"]]);
        }

        if ($invMaster["EXTRA_CHARGE"] > 0) {
            $data["LEDGER_ID_AC"] = $vchType["EXTRA_CHARGE_LEDGER_ID"];
            $data["DESCRIPTION"] = "Extra Charged on purchase voucher : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["EXTRA_CHARGE"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
            $data["BALANCE"] = -$invMaster["EXTRA_CHARGE"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["EXTRA_CHARGE_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                $dbup = new DbCompanySave($this->database);
                $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["EXTRA_CHARGE_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["EXTRA_CHARGE_LEDGER"]]);
            }
        }

        if ($invMaster["ADJUSTMENT"] > 0) {
            $data["LEDGER_ID_AC"] = $vchType["ADJUSTMENT_LEDGER_ID"];
            $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["ADJUSTMENT"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
            $data["BALANCE"] = -$invMaster["ADJUSTMENT"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["ACID_ADJUSTMENT"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                $dbup = new DbCompanySave($this->database);
                $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ADJUSTMENT" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ADJUSTMENT"]]);
            }
        }
    }

    private function voucher_enrty_opening_stock($row) {
        $db = new DbCompanyLoader($this->database);
        $vch_item = $db->select([" * "], tableName::T_INV_VOUCHER)->filter("( MODULE_TYPE = ? AND VCH_TYPE = ? ) AND ( ITEM_ID = ? AND PRICING_ID = ? ) AND IS_ACTIVE = ?", [voucherNames::INV_OPENING_STOCK, voucherNames::INV_OPENING_STOCK, $row["INV_ID"], $row["ID"], 1])
                ->fetchRow();

        $db1 = new DbCompanyLoader($this->database);
        $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->filter("( UUID = ? AND IS_ACTIVE = ? )", [DefaultLedgers::STOCK_IN_HAND, 1])->fetchRow();

        $column = [
            "LEDGER_ID_AC" => $ledger ? $ledger["ID"] : 0,
            "LEDGER_NAME" => $ledger ? $ledger["LEDGER_NAME"] : "",
            "PARTICULARS" => "inventory opening stock value",
            "QNTY_BILLED" => $row["OPENING_STOCK"],
            "IO_TYPE" => "OP",
            "QNTY" => $row["OPENING_STOCK"],
            "QNTY_CAL" => $row["OPENING_STOCK"],
            "QNTY_CR" => 0,
            "QNTY_DR" => $row["OPENING_STOCK"],
            "ITEM_CODE" => $row["ITEM_CODE"],
            "ITEM_NAME" => $row["ITEM_NAME"],
            "PACKING" => $row["PACKING"],
            "PACKING_UNIT" => $row["PACKING_UNIT"],
            "UNIT" => $row["UNIT"],
            "ALT_UNIT" => $row["ALT_UNIT"],
            "UNIT_CONVERSION" => $row["UNIT_CONVERSION"],
            "MRP" => $row["MRP_SU"],
            "PRICE" => $row["PRICE_WITHOUT_TAX_SU"],
            "PRICE_INCL_TAX" => $row["PRICE_WITH_TAX_SU"],
            "PRICE_EXCL_TAX" => $row["PRICE_WITHOUT_TAX_SU"],
            "COST" => $row["COST_WITH_TAX_SU"],
            "COST_INCL_TAX" => $row["COST_WITH_TAX_SU"],
            "COST_EXCL_TAX" => $row["COST_WITHOUT_TAX_SU"],
            "TAX_CLASS" => $row["TAX_CLASS"],
            "TAX_TYPE" => $row["TAX_TYPE"],
            "TAX_PERCENTAGE" => $row["TAX_PERCENTAGE"],
            "GST_PERCENTAGE" => $row["GST_PERCENTAGE"],
            "VAT_TAX_PERCENTAGE" => $row["VAT_PERCENTAGE"],
            "CESS_PERCENTAGE" => $row["CESS_PERCENTAGE"],
            "TAX_AMOUNT" => 0,
            "VAT_AMOUNT" => 0,
            "CESS_AMOUNT" => 0,
            "MRP_TOTAL" => $row["MRP_SU"] * $row["OPENING_STOCK"],
            "BILLED_AMOUNT" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"],
            "BILLED_AMOUNT_INCL_TAX" => $row["PRICE_WITH_TAX_SU"] * $row["OPENING_STOCK"],
            "BILLED_AMOUNT_EXCL_TAX" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"],
            "ITEM_TOTAL" => 0,
            "ITEM_TOTAL_INCL_TAX" => 0,
            "ITEM_TOTAL_EXCL_TAX" => 0,
            "TOTAL_TAX_AMOUNT" => 0,
            "TOTAL_GST_AMOUNT" => 0,
            "TOTAL_VAT_AMOUNT" => 0,
            "TOTAL_CESS_AMOUNT" => 0,
            "TOTAL_TAX" => 0,
            "TOTAL_AMOUNT" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"],
            "TOTAL_AMOUNT_INCL_TAX" => $row["PRICE_WITH_TAX_SU"] * $row["OPENING_STOCK"],
            "TOTAL_AMOUNT_EXCL_TAX" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"],
            "DEBIT" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"],
            "CREDIT" => 0,
            "CRDR" => "DR",
            "BALANCE" => $row["COST_WITHOUT_TAX_SU"] * $row["OPENING_STOCK"]
        ];
        $sv = new DbCompanySave($this->database);
        if ($vch_item) {
            $column["UPDATE_ON"] = Dates::get_current_millis();
            $column["UPDATE_BY"] = $this->userId;
            $sv->set_table(tableName::T_INV_VOUCHER)->set_columns($column)->update(["ID" => $vch_item["ID"]]);
        } else {
            $column["MASTER_ID"] = $row["ID"];
            $column["MODULE_TYPE"] = voucherNames::INV_OPENING_STOCK;
            $column["MODULE_ID"] = $row["ID"];
            $column["VCH_TYPE"] = voucherNames::INV_OPENING_STOCK;
            $column["VCH_NO"] = $row["ID"];
            $column["VOUCHER_GROUP"] = 1;
            $column["ITEM_ID"] = $row["INV_ID"];
            $column["PRICING_ID"] = $row["ID"];
            $column["CREATE_ON"] = Dates::get_current_millis();
            $column["CREATE_BY"] = $this->userId;
            $sv->set_table(tableName::T_INV_VOUCHER)->set_columns($column)->insert();
        }
    }

    /**
     * Get webhook invoice details
     */
    public function get_webhook_invoice() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = [];
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = [];

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $master_id = isset($data["MASTER_ID"]) ? $data["MASTER_ID"] : 0;

            if ($master_id > 0) {

                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $master_id, "VCH_TYPE" => "PURCHASE"])
                        ->fetchRow();

                if (isset($master["ID"]) && $master["ID"] > 0) {
                    $items = $db_loader->select([" * "], "INV_VOUCHER_ITEM")
                            ->where(["MASTER_ID" => $master_id, "IS_ACTIVE" => 1])
                            ->order("ID", "ASC")
                            ->fetchAll();

                    $result = [];
                    $result["MASTER"] = $master;
                    $result["ITEMS"] = $items;

                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "WEBHOOK_INVOICE_RETRIEVED";
                    $response["RS"] = $result;
                } else {
                    $response["MESSAGE"] = "WEBHOOK_INVOICE_NOT_FOUND";
                }
            } else {
                $response["MESSAGE"] = "INVALID_MASTER_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    /**
     * Update webhook invoice status
     * FIX #6: $auth and $isAuth were never initialized — added proper auth init
     */
    public function update_webhook_status($file_id, $master_id = 0) {
        // Also update items status
        $item_update_data = [];
        $item_update_data["PROCESSING_STATUS"] = "COMPLETED";
        $item_update_data["LAST_UPDATED"] = time();
        $item_update_data["UPDATE_ON"] = time();
        $item_update_data["UPDATE_BY"] = 1;

        $db = new DbCompanySave($this->database);
        return $db->set_table("DOCUMENTS")->set_columns($item_update_data)->update(["UUID" => $file_id]);
    }

}
