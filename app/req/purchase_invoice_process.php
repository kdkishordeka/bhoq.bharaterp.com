<?php

class purchase_invoice_process extends Controller {

    private $database = NULL;
    private $uuid = NULL;
    private $phone = NULL;
    private $APP_NAME = "";
    private $CONV_ID = 0;
    private $channel;
    private $create_by = 1;
    private $userId = 1;
    private $module = "PURCHASE";
    private $fyear = "";

    public function ai_import($uuid) {

        Session::apiHeader();
        $auth = new OpenAuth();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->fyear = $auth->getFy();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $response["EXISTING_ITEMS_PROCESSED"] = array();
        $response["NEW_ITEMS_CREATED"] = array();


        $arr = array();
        $arr["LAST_UPDATED"] = time();
        $arr["PROCESSING_STATUS"] = "REVIEW_READY";
        $arr["AI_UPDATED"] = time();
        $arr["PROCESSED_DATA"] = json_encode($data);

        if ($isAuth) {
            if ($data !== null && isset($data["ITEM_LIST"]) && is_array($data["ITEM_LIST"])) {

                try {
                    $arr["ITEM"] = count($data["ITEM_LIST"]);
                    $fileUuid = isset($data["FILE_UUID"]) ? $data["FILE_UUID"] : (isset($data["file_id"]) ? $data["file_id"] : "");

                    if (!empty($fileUuid)) {
                        $dbxxx = new DbCompanySave($this->database);
                        $dbxxx->set_table("DOCUMENTS")->set_columns($arr)->update(["UUID" => $fileUuid]);
                    }

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "PURCHASE_STAGED_REVIEW_READY";
                    $response["ITEMS_COUNT"] = count($data["ITEM_LIST"]);
                    $response["RS"] = $data;
                } catch (Exception $e) {
                    $response["MASSAGE"] = "ERROR: " . $e->getMessage();
                }
            } else {
                $response["MASSAGE"] = "INVALID_ITEM_LIST";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    private function create_voucher_master($data, $company_name, $Fy) {

        // Get next serial number
        $db_loader = new DbCompanyLoader($this->database);
        $last_voucher = $db_loader->select(array(" MAX(SL_NO) AS SL_NO "), tableName::T_INV_VOUCHER_MASTER)
                ->where(["FYEAR" => $this->fyear, "VCH_TYPE" => $this->module])
                ->fetchRow();

        $sl_no = (isset($last_voucher["SL_NO"]) && $last_voucher["SL_NO"] > 0) ? $last_voucher["SL_NO"] + 1 : 1;

        // Find or create ledger for the company
        $ledger_id = $this->get_or_create_company_ledger($company_name, $data);

        $master = array();
        $master["FYEAR"] = $this->fyear;
        $master["VCH_TYPE"] = "PURCHASE";
        $master["VCH_GROUP"] = "WEBHOOK";
        $master["SL_NO"] = $sl_no;
        $master["CATEGORY"] = "PURCHASE";
        $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
        $master["LONGDATE"] = time();
        $master["LEDGER_NAME"] = $company_name;
        $master["LEDGER_ID"] = $ledger_id;
        $master["UPDATE_ON"] = time();
        $master["CREATE_ON"] = time();
        $master["CREATE_BY"] = $this->create_by;
        $master["UPDATE_BY"] = $this->create_by;
        $master["GODOWN_ID"] = 1; // Default godown
        // Store additional webhook data as JSON in remarks or custom fields
        $webhook_info = array(
            "COMPANY_ADDRESS" => isset($data["COMPANY_ADDRESS"]) ? $data["COMPANY_ADDRESS"] : "",
            "COMPANY_STATE" => isset($data["COMPANY_STATE"]) ? $data["COMPANY_STATE"] : "",
            "GSTIN" => isset($data["GSTIN"]) ? $data["GSTIN"] : "",
            "PHONE_NUMBER" => isset($data["PHONE_NUMBER"]) ? $data["PHONE_NUMBER"] : "",
            "EMAIL" => isset($data["EMAIL"]) ? $data["EMAIL"] : "",
            "EXTRA_CHARGE" => isset($data["EXTRA_CHARGE"]) ? $data["EXTRA_CHARGE"] : 0,
            "GRAND_TOTAL" => isset($data["GRAND_TOTAL"]) ? $data["GRAND_TOTAL"] : 0
        );

        //   $master["REMARKS"] = json_encode($webhook_info);

        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

        return $success;
    }

    private function create_voucher_item($master_id, $item, $parent_data, $Fy) {

        // Get master data for voucher details
        $db_loader = new DbCompanyLoader($this->database);
        $master = $db_loader->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => $master_id))
                ->fetchRow();

        $item_data = array();

        // Basic system fields
        $item_data["MASTER_ID"] = $master_id;
        $item_data["MODULE_TYPE"] = $this->module;
        $item_data["MODULE_ID"] = $master_id;
        $item_data["LONGDATE"] = time();
        $item_data["LEDGER_ID"] = $master["LEDGER_ID"];
        $item_data["LEDGER_ID_AC"] = 23; // Default account ledger
        $item_data["LEDGER_NAME"] = $master["LEDGER_NAME"];
        $item_data["VCH_TYPE"] = "PURCHASE";
        $item_data["VCH_NO"] = $master["VCH_NO"];
        $item_data["VOUCHER_GROUP"] = 0;
        $item_data["CATEGORY"] = "PURCHASE";
        $item_data["ITEM_CURRENCY"] = Session::getItem_Currency();
        $item_data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
        $item_data["FYEAR"] = $Fy;

        // Item identification
        $item_data["ITEM_ID"] = $this->get_or_create_item_id($item);
        $item_data["ITEM_CODE"] = isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : "";
        $item_data["ITEM_NAME"] = isset($item["NAME"]) ? $item["NAME"] : "";
        $item_data["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
        $item_data["PARTICULARS"] = "WEBHOOK INVOICE: " . $master["VCH_NO"] . " - " . $item_data["ITEM_NAME"];

        // Quantities
        $quantity = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 0;
        $item_data["QNTY_BILLED"] = $quantity;
        $item_data["QNTY"] = $quantity;
        $item_data["QNTY_CAL"] = $quantity;
        $item_data["QNTY_SHIPPED"] = $quantity;
        $item_data["QNTY_UNBILLED"] = 0;
        $item_data["QNTY_UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
        $item_data["UNIT"] = $item_data["QNTY_UNIT"];
        $item_data["IO_TYPE"] = "O"; // Outward
        // String representations of quantities for display
        $item_data["QNTY_STR_BILLED"] = strval($quantity);
        $item_data["QNTY_STR_SHIPPED"] = strval($quantity);
        $item_data["QNTY_STR_UNBILLED"] = "0";

        // Pricing
        $mrp = isset($item["MRP"]) ? floatval($item["MRP"]) : 0;
        $unit_price = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
        $tax_rate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
        $taxable_amount = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
        $total_amount = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;
        $discount_per_item = isset($item["DISCOUNT_AMOUNT_PER_ITEM"]) ? floatval($item["DISCOUNT_AMOUNT_PER_ITEM"]) : 0;

        $item_data["MRP"] = $mrp;
        $item_data["PRICE"] = $unit_price;

        // Calculate price excluding tax
        $price_excl_tax = $tax_rate > 0 ? $unit_price / (1 + ($tax_rate / 100)) : $unit_price;
        $item_data["PRICE_EXCL_TAX"] = round($price_excl_tax, 6);
        $item_data["PRICE_INCL_TAX"] = $unit_price;

        // Base price before discounts
        $item_data["BASE_PRICE_BEFORE_ALL_DISCOUNT"] = $unit_price;

        // Trade discount calculations (assuming no trade discount from webhook)
        $item_data["TREAD_DISC_PERCENTAGE"] = 0;
        $item_data["TREAD_DISC_AMOUNT"] = 0;
        $item_data["TREAD_DISCOUNTED_PRICE"] = $unit_price;
        $item_data["TREAD_DISCOUNTED_PRICE_INCL_TAX"] = $unit_price;
        $item_data["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] = $price_excl_tax;

        // Tax calculations
        $item_data["TAX_PERCENTAGE"] = $tax_rate;
        $item_data["GST_PERCENTAGE"] = $tax_rate;
        $item_data["VAT_TAX_PERCENTAGE"] = 0; // Assuming GST system
        $item_data["CESS_PERCENTAGE"] = 0;

        $tax_amount = round(($price_excl_tax * $tax_rate / 100) * $quantity, 6);
        $item_data["TAX_AMOUNT"] = $tax_amount;
        $item_data["VAT_AMOUNT"] = 0;
        $item_data["CESS_AMOUNT"] = 0;
        $item_data["TOTAL_TAX_AMOUNT"] = $tax_amount;
        $item_data["TOTAL_GST_AMOUNT"] = $tax_amount;
        $item_data["TOTAL_VAT_AMOUNT"] = 0;
        $item_data["TOTAL_CESS_AMOUNT"] = 0;
        $item_data["TOTAL_TAX"] = $tax_amount;

        // Cash discount calculations
        if ($discount_per_item > 0) {
            $item_data["CASH_DISC_AMOUNT"] = $discount_per_item;
            $item_data["CASH_DISC_PERCENTAGE"] = $unit_price > 0 ? round(($discount_per_item / $unit_price) * 100, 6) : 0;
            $item_data["TOTAL_CASH_DISC"] = round($discount_per_item * $quantity, 6);
            $item_data["TOTAL_CASH_DISC_INCL_TAX"] = round($discount_per_item * $quantity, 6);
            $item_data["TOTAL_CASH_DISC_EXCL_TAX"] = round(($discount_per_item / (1 + ($tax_rate / 100))) * $quantity, 6);
        } else {
            $item_data["CASH_DISC_AMOUNT"] = 0;
            $item_data["CASH_DISC_PERCENTAGE"] = 0;
            $item_data["TOTAL_CASH_DISC"] = 0;
            $item_data["TOTAL_CASH_DISC_INCL_TAX"] = 0;
            $item_data["TOTAL_CASH_DISC_EXCL_TAX"] = 0;
        }

        // Trade discount totals
        $item_data["TOTAL_TREAD_DISC"] = 0;
        $item_data["TOTAL_TREAD_DISC_INCL_TAX"] = 0;
        $item_data["TOTAL_TREAD_DISC_EXCL_TAX"] = 0;

        // Total discount calculations
        $item_data["TOTAL_DISC_AMOUNT"] = $item_data["TOTAL_CASH_DISC"];
        $item_data["TOTAL_DISC_AMOUNT_INCL_TAX"] = $item_data["TOTAL_CASH_DISC_INCL_TAX"];
        $item_data["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $item_data["TOTAL_CASH_DISC_EXCL_TAX"];

        // Final pricing after discounts
        $final_price = $unit_price - $discount_per_item;
        $final_price_excl_tax = $tax_rate > 0 ? $final_price / (1 + ($tax_rate / 100)) : $final_price;

        $item_data["DISCOUNTED_PRICE"] = $final_price;
        $item_data["DISC_PRICE_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["DISC_PRICE_INCL_TAX"] = $final_price;

        // Billed amounts
        $item_data["BILLED_AMOUNT"] = $final_price;
        $item_data["BILLED_AMOUNT_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["BILLED_AMOUNT_INCL_TAX"] = $final_price;

        // Shipped amounts (same as billed for webhook)
        $item_data["SHIPPED_AMOUNT"] = $final_price;
        $item_data["SHIPPED_AMOUNT_EXCL_TAX"] = round($final_price_excl_tax, 6);
        $item_data["SHIPPED_AMOUNT_INCL_TAX"] = $final_price;

        // Unbilled amounts
        $item_data["UNBILLED_AMOUNT"] = 0;
        $item_data["UNBILLED_AMOUNT_EXCL_TAX"] = 0;
        $item_data["UNBILLED_AMOUNT_INCL_TAX"] = 0;

        // MRP Total
        $item_data["MRP_TOTAL"] = round($mrp * $quantity, 6);

        // Item totals
        $item_data["ITEM_TOTAL"] = round($final_price * $quantity, 6);
        $item_data["ITEM_TOTAL_EXCL_TAX"] = round($final_price_excl_tax * $quantity, 6);
        $item_data["ITEM_TOTAL_INCL_TAX"] = round($final_price * $quantity, 6);

        // Final total calculations
        $item_data["TOTAL_AMOUNT"] = round($final_price * $quantity, 6);
        $item_data["TOTAL_AMOUNT_EXCL_TAX"] = round($final_price_excl_tax * $quantity, 6);
        $item_data["TOTAL_AMOUNT_INCL_TAX"] = round($final_price * $quantity, 6);

        // Cost calculations (using price as cost for webhook)
        $item_data["COST"] = round($price_excl_tax, 2);
        $item_data["COST_EXCL_TAX"] = round($price_excl_tax, 2);
        $item_data["COST_INCL_TAX"] = round($unit_price, 2);
        $item_data["COST_TOTAL"] = round($price_excl_tax * $quantity, 2);
        $item_data["COST_TOTAL_EXCL_TAX"] = round($price_excl_tax * $quantity, 2);
        $item_data["COST_TOTAL_INCL_TAX"] = round($unit_price * $quantity, 2);

        // Profit calculations
        $item_data["PROFIT_AMOUNT"] = round(($final_price_excl_tax - $price_excl_tax) * $quantity, 2);
        $item_data["MARGIN_PERCENTAGE"] = $final_price_excl_tax > 0 ? round((($final_price_excl_tax - $price_excl_tax) / $final_price_excl_tax) * 100, 2) : 0;
        $item_data["MARKUP_PERCENTAGE"] = $price_excl_tax > 0 ? round((($final_price_excl_tax - $price_excl_tax) / $price_excl_tax) * 100, 2) : 0;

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
        $item_data["CREATE_BY"] = $this->create_by;
        $item_data["UPDATE_ON"] = time();
        $item_data["UPDATE_BY"] = $this->create_by;
        $item_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $success = $db->set_table("INV_VOUCHER_ITEM")->set_columns($item_data)->insert();

        return $success;
    }

    /**
     * Get or create company ledger
     */
    private function get_or_create_company_ledger($company_name, $data) {

        if (empty($company_name)) {
            return 1; // Default ledger
        }

        $db_loader = new DbCompanyLoader($this->database);
        $existing_ledger = $db_loader->select(array(" * "), "LEDGER_MASTER")
                ->filter(" LEDGER_NAME = ? ", array($company_name))
                ->fetchRow();

        if (isset($existing_ledger["ID"]) && $existing_ledger["ID"] > 0) {
            return $existing_ledger["ID"];
        }

        // Create new ledger
        $ledger_data = array();
        $ledger_data["LEDGER_NAME"] = $company_name;
        $ledger_data["PARENT_GROUP_ID"] = 4; // or appropriate group
        $ledger_data["CHILD_GROUP_ID"] = 25; // or appropriate group
        $ledger_data["OPENING_BALANCE"] = 0;
        $ledger_data["CREATE_ON"] = time();
        $ledger_data["CREATE_BY"] = $this->create_by;
        $ledger_data["IS_ACTIVE"] = 1;

        if (isset($data["GSTIN"]) && !empty($data["GSTIN"])) {
            $ledger_data["GSTIN"] = $data["GSTIN"];
        }

        if (isset($data["COMPANY_STATE"]) && !empty($data["COMPANY_STATE"])) {
            $ledger_data["STATE"] = $data["COMPANY_STATE"];
        }

        $db = new DbCompanySave($this->database);
        $ledger_id = $db->set_table("LEDGER_MASTER")->set_columns($ledger_data)->insert();
        $this->create_update_opening(["ID" => $ledger_id, "OPENING_BALANCE" => 0, "CRDR" => "DR"]);





        return $ledger_id > 0 ? $ledger_id : 1; // Return 1 as default if creation fails
    }

    public function create_update_opening($arr) {
        $db = new DbCompanyLoader($this->database);
        $data = $db->select(["ID"], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $arr["ID"], "MODULE_TYPE" => "LEDGER OPENING", "LEDGER_ID_AC" => $arr["ID"], "VCH_TYPE" => "OPP. BALANCE"])->fetchRow();

        $inv_voucher = array();
        $inv_voucher["MASTER_ID"] = $arr["ID"];
        $inv_voucher["MODULE_TYPE"] = "LEDGER OPENING";
        $inv_voucher["MODULE_ID"] = $arr["ID"];
        $inv_voucher["LEDGER_ID_AC"] = $arr["ID"];
        $inv_voucher["LONGDATE"] = 0;
        $inv_voucher["VOUCHER_GROUP"] = 1;
        $inv_voucher["VCH_TYPE"] = "OPP. BALANCE";
        $inv_voucher["VCH_NO"] = $arr["ID"];
        $inv_voucher["PARTICULARS"] = "OPENING BALANCE";
        if ($arr["CRDR"] === "DR") {
            $inv_voucher["CREDIT"] = 0;
            $inv_voucher["DEBIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"];
        }
        if ($arr["CRDR"] === "CR") {
            $inv_voucher["DEBIT"] = 0;
            $inv_voucher["CREDIT"] = $arr["OPENING_BALANCE"];
            $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"];
        }
        $inv_voucher["CRDR"] = $arr["CRDR"];
        $inv_voucher["IS_ACTIVE"] = 1;

        $db_save = new DbCompanySave($this->database);
        if ($data) {
            $inv_voucher["UPDATE_ON"] = Dates::get_current_millis();
            $inv_voucher["UPDATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->update(["ID" => $data["ID"]]);
        } else {
            $inv_voucher["CREATE_ON"] = Dates::get_current_millis();
            $inv_voucher["CREATE_BY"] = $this->userId;
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->insert();
        }
    }

    /**
     * Get or create item master
     */
    private function get_or_create_item_id($item) {

        $item_code = isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : "";
        $item_name = isset($item["NAME"]) ? $item["NAME"] : "";

        if (empty($item_code) && empty($item_name)) {
            return 1; // Default item
        }

        $db_loader = new DbCompanyLoader($this->database);
        $existing_item = $db_loader->select(array(" * "), "VIEW_INVENTORY_MASTER")
                ->filter(" ITEM_NAME = ? ", array($item_name))
                ->fetchRow();

        $item_data = array();
        if (isset($existing_item["ID"]) && $existing_item["ID"] > 0) {
            return $existing_item["ID"];
        }

        // Create new item
        $item_data["ITEM_CODE"] = $item_code;
        $item_data["ITEM_NAME"] = $item_name;
        $item_data["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
        $item_data["UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "NOS";
        $item_data["CREATE_ON"] = time();
        $item_data["CREATE_BY"] = $this->create_by;
        $item_data["IS_ACTIVE"] = 1;

        $db = new DbCompanySave($this->database);
        $item_id = $db->set_table("INVENTORY_MASTER")->set_columns($item_data)->insert();

        return $item_id > 0 ? $item_id : 1; // Return 1 as default if creation fails
    }

    /**
     * Update master totals
     */
    public function update_master_totals($id) {
        //  Session::apiHeader();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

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

        $costBase = $result["SUM_COST_TOTAL_EXCL_TAX"];
        $profit = $result["SUM_PROFIT_AMOUNT"];
        $result["MASTER_MARKUP_PERCENTAGE"] = ($costBase > 0) ? round(($profit / $costBase) * 100, 2) : 0;
        $result["SUM_PROFIT_AMOUNT"] = $profit;


        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        $okx = array();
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

        //    echo json_encode($response);
    }

    /**
     * Get webhook invoice details
     */
    public function get_webhook_invoice() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $master_id = isset($data["MASTER_ID"]) ? $data["MASTER_ID"] : 0;

            if ($master_id > 0) {

                // Get master data
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                        ->where(array("ID" => $master_id, "VCH_TYPE" => "PURCHASE"))
                        ->fetchRow();

                if (isset($master["ID"]) && $master["ID"] > 0) {
                    // Get items
                    $items = $db_loader->select(array(" * "), "INV_VOUCHER_ITEM")
                            ->where(array("MASTER_ID" => $master_id, "IS_ACTIVE" => 1))
                            ->order("ID", "ASC")
                            ->fetchAll();

                    $result = array();
                    $result["MASTER"] = $master;
                    $result["ITEMS"] = $items;

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "PURCHASE_RETRIEVED";
                    $response["RS"] = $result;
                } else {
                    $response["MASSAGE"] = "PURCHASE_NOT_FOUND";
                }
            } else {
                $response["MASSAGE"] = "INVALID_MASTER_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    /**
     * Update webhook invoice status
     */
    public function update_webhook_status() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->create_by = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $master_id = isset($data["MASTER_ID"]) ? $data["MASTER_ID"] : 0;
            $status = isset($data["STATUS"]) ? $data["STATUS"] : 1;

            if ($master_id > 0) {

                $update_data = array();
                $update_data["STATUS"] = $status;
                $update_data["UPDATE_ON"] = time();
                $update_data["UPDATE_BY"] = $this->create_by;

                $db = new DbCompanySave($this->database);
                $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($update_data)->update(array("ID" => $master_id));

                if ($success > 0) {
                    // Also update items status
                    $item_update_data = array();
                    $item_update_data["IS_ACTIVE"] = $status;
                    $item_update_data["UPDATE_ON"] = time();
                    $item_update_data["UPDATE_BY"] = $this->create_by;

                    $db->set_table("INV_VOUCHER_ITEM")->set_columns($item_update_data)->update(array("MASTER_ID" => $master_id));

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "STATUS_UPDATED_SUCCESS";
                }
            } else {
                $response["MASSAGE"] = "INVALID_MASTER_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function process_from_ai($uuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        // Log raw POST data
        $rawData = file_get_contents('php://input');
        $data = json_decode($rawData, true);

        $arr = array();
        $arr["LAST_UPDATED"] = time();
        $arr["PROCESSING_STATUS"] = "COMPLETED";
        $arr["AI_UPDATED"] = time();
        $arr["PROCESSED_DATA"] = json_encode($rawData);

        $logFile = __DIR__ . '/webhook_logxxx.txt';
        $logContent = "========== " . date('Y-m-d H:i:s') . " ==========\n";
        $logContent .= "RAW POST DATA:\n" . $rawData . "\n";
        $logContent .= "======================================\n\n";
        file_put_contents($logFile, $logContent, FILE_APPEND);

        if (!$isAuth) {
            echo json_encode(array("status" => "error", "message" => "Unauthorized"));
            return;
        }

        if (!isset($data["ITEM_LIST"]) || !is_array($data["ITEM_LIST"])) {
            echo json_encode(array("status" => "error", "message" => "ITEM_LIST missing or invalid"));
            return;
        }

        $items = $data["ITEM_LIST"];
        $results = array();

        $arr["ITEM"] = count($items);
        $dbxxx = new DbCompanySave($this->database);
        $up = $dbxxx->set_table("DOCUMENTS")->set_columns($arr)->update(["UUID" => $data["FILE_UUID"]]);

        foreach ($items as $item) {
            $productData = array();
            $productData["ITEM_CODE"] = isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : "";
            $productData["ITEM_NAME"] = isset($item["NAME"]) ? $item["NAME"] : "";
            $productData["SHORT_CODE"] = "";
            $productData["GROUP_ID"] = isset($item["GROUP_ID"]) ? $item["GROUP_ID"] : 1;
            $productData["CATEGORY_ID"] = isset($item["CATEGORY_ID"]) ? $item["CATEGORY_ID"] : 2;
            $productData["GROUP_NAME"] = isset($item["GROUP"]) ? $item["GROUP"] : "PRIMARY";
            $productData["HSN_CODE"] = isset($item["HSN_CODE"]) ? $item["HSN_CODE"] : "";
            $productData["CATEGORY_NAME"] = isset($item["CATEGORY"]) ? $item["CATEGORY"] : "SUB CATEGORY";
            $productData["PACKING"] = isset($item["PACKING"]) ? $item["PACKING"] : "";
            $productData["UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "";
            $productData["ALT_UNIT"] = isset($item["ITEM_UNIT"]) ? $item["ITEM_UNIT"] : "";
            $productData["UNIT_CONVERSION"] = 1;
            $productData["UNIT_DECIMAL_SCALE"] = 1;
            $productData["UNIT_IS_SIMPLE"] = 1;
            $productData["AI_ID"] = $data["FILE_ID"];

            $db_loader = new DbCompanyLoader($this->database);
            $existingProduct = $db_loader
                    ->select(["ID"], tableName::T_INVENTORY_MASTER)
                    ->where(["ITEM_NAME" => $productData["ITEM_NAME"]])
                    ->fetchRow();

            if ($existingProduct && isset($existingProduct["ID"])) {
                $inv_id = $existingProduct["ID"];
            } else {
                $inv_id = $this->create_product($productData);
            }

            // Continue with price creation and stock voucher
            $priceData = array();
            $priceData["MASTER_ID"] = $inv_id;
            $priceData["BATCH_NO"] = isset($item["BATCH_NO"]) ? $item["BATCH_NO"] : "N/A";
            $priceData["BATCH_NO"] = isset($item["BATCH_NO"]) ? $item["BATCH_NO"] : "N/A";
            $priceData["GODOWN_ID"] = isset($item["GODOWN_ID"]) ? $item["GODOWN_ID"] : 1;
            $priceData["TAX_CLASS"] = isset($item["TAX_CLASS"]) ? $item["TAX_CLASS"] : "GST";
            $priceData["TAX_TYPE"] = isset($item["TAX_TYPE"]) ? $item["TAX_TYPE"] : "INCLUSIVE";
            $priceData["TAX_PERCENTAGE"] = isset($item["TAX_RATE_PERCENT"]) ? $item["TAX_RATE_PERCENT"] : 0;
            $priceData["CESS_PERCENTAGE"] = 0;
            $priceData["MRP"] = isset($item["MRP"]) ? $item["MRP"] : 0;
            $priceData["UNIT_CONVERSION"] = 1;
            $priceData["COST_WITH_TAX"] = isset($item["UNIT_PRICE"]) ? $item["UNIT_PRICE"] : 0;
            $priceData["COST_WITH_TAX_SU"] = $priceData["COST_WITH_TAX"];
            $priceData["PRICE_WITH_TAX"] = $priceData["COST_WITH_TAX"];
            $priceData["PRICE_WITH_TAX_SU"] = $priceData["COST_WITH_TAX"];
            $priceData["OPENING_STOCK"] = 0;
            $priceData["OPENING_VALUE"] = 0;

            if ($existingProduct && isset($existingProduct["ID"])) {
                $inv_id = $existingProduct["ID"];
            } else {
                $price_id = $this->create_price($inv_id, $priceData);

                $db2 = new DbCompanyLoader($this->database);
                $row = $db2->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $inv_id])->fetchRow();
                $this->voucher_enrty_opening_stock($row);

                $results[] = array(
                    "ITEM_ID" => $productData["ITEM_CODE"],
                    "PRODUCT_ID" => $inv_id,
                    "PRICE_ID" => $price_id
                );
            }
        }


        echo json_encode(array(
            "status" => "success",
            "message" => "Items processed",
            "result" => $results
        ));
    }

    private function create_product($data) {
        $inv_master = array();
        $inv_master["ITEM_CODE"] = $data["ITEM_CODE"];
        $inv_master["ITEM_NAME"] = $data["ITEM_NAME"];
        $inv_master["SHORT_CODE"] = $data["SHORT_CODE"];
        $inv_master["GROUP_ID"] = $data["GROUP_ID"];
        $inv_master["CATEGORY_ID"] = $data["CATEGORY_ID"];
        $inv_master["GROUP_NAME"] = $data["GROUP_NAME"];
        $inv_master["CATEGORY_NAME"] = $data["CATEGORY_NAME"];
        $inv_master["PACKING"] = $data["PACKING"];
        $inv_master["UNIT"] = $data["UNIT"];
        $inv_master["ALT_UNIT"] = $data["UNIT_CONVERSION"] == 1 ? $data["UNIT"] : $data["ALT_UNIT"];
        $inv_master["UNIT_CONVERSION"] = $data["UNIT_CONVERSION"];
        $inv_master["UNIT_DECIMAL_SCALE"] = $data["UNIT_DECIMAL_SCALE"];
        $inv_master["UNIT_IS_SIMPLE"] = $data["UNIT_IS_SIMPLE"];
        $inv_master["CREATE_ON"] = time();
        $inv_master["AI_CREATED"] = 1;


        $db = new DbCompanySave($this->database);
        $save = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($inv_master)->insert();
        return $save;
    }

    private function create_price($inv_id, $data) {
        $inv_price = [];
        $inv_price["INV_ID"] = $inv_id;
        $inv_price["GODOWN_ID"] = $data["GODOWN_ID"];
        $inv_price["TAX_CLASS"] = $data["TAX_CLASS"];
        $inv_price["TAX_TYPE"] = $data["TAX_TYPE"];
        $inv_price["TAX_PERCENTAGE"] = $data["TAX_PERCENTAGE"];
        $inv_price["CESS_PERCENTAGE"] = $data["CESS_PERCENTAGE"];
        //    $inv_price["MRP_SU"] = $data["MRP"];
        //    $inv_price["MRP"] = $data["UNIT_CONVERSION"] == 1 ? $data["MRP"] : $data["MRP"] * $data["UNIT_CONVERSION"];
        $inv_price["COST_WITH_TAX"] = $data["COST_WITH_TAX"];
        $inv_price["COST_WITH_TAX_SU"] = $data["COST_WITH_TAX_SU"];
        $inv_price["COST_WITHOUT_TAX"] = Session::getExclusiveRate($data["COST_WITH_TAX"], $data["TAX_PERCENTAGE"]);
        $inv_price["COST_WITHOUT_TAX_SU"] = Session::getExclusiveRate($data["COST_WITH_TAX_SU"], $data["TAX_PERCENTAGE"]);
        $inv_price["PRICE_WITH_TAX"] = $data["PRICE_WITH_TAX"];
        $inv_price["PRICE_WITH_TAX_SU"] = $data["PRICE_WITH_TAX_SU"];
        $inv_price["PRICE_WITHOUT_TAX"] = Session::getExclusiveRate($data["PRICE_WITH_TAX"], $data["TAX_PERCENTAGE"]);
        $inv_price["PRICE_WITHOUT_TAX_SU"] = Session::getExclusiveRate($data["PRICE_WITH_TAX_SU"], $data["TAX_PERCENTAGE"]);
        $inv_price["OPENING_STOCK"] = $data["OPENING_STOCK"];
        $inv_price["OPENING_VALUE"] = $data["OPENING_VALUE"];
        $inv_price["CLOSING_STOCK"] = $data["OPENING_STOCK"];
        $inv_price["CLOSING_VALUE"] = $data["OPENING_VALUE"];
        $inv_price["CREATE_ON"] = time();
        $inv_price["CREATE_BY"] = $this->userId;

        $db = new DbCompanySave($this->database);
        $save = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($inv_price)->insert();

        return $save;
    }

    private function voucher_enrty_opening_stock($row) {
        $db = new DbCompanyLoader($this->database);
        $vch_item = $db->select([" * "], tableName::T_INV_VOUCHER)->filter("( MODULE_TYPE = ? AND VCH_TYPE = ? ) AND ( ITEM_ID = ? AND PRICING_ID = ? ) AND IS_ACTIVE = ?", [voucherNames::INV_OPENING_STOCK, voucherNames::INV_OPENING_STOCK, $row["INV_ID"], $row["ID"], 1])
                ->fetchRow();

        $db1 = new DbCompanyLoader($this->database);
        $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->filter("( UUID = ? AND IS_ACTIVE = ? )", [DefaultLedgers::STOCK_IN_HAND, 1])->fetchRow();

        $column = array(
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
//            "MRP" => $row["MRP_SU"],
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
        );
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

    public function summary_update($id) {
        //  Session::apiHeader();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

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
                    "IFNULL(SUM(TOTAL_CASH_DISC_INCL_TAX), 0) AS CASH_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC_EXCL_TAX), 0) AS CASH_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT",
                    "IFNULL(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL",
                    "IFNULL(SUM(TOTAL_AMOUNT_EXCL_TAX), 0) AS TAXABLE_VALUE",
                    "IFNULL(SUM(TOTAL_TAX), 0) AS TAX_AMOUNT",
                    "IFNULL(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT",
                    "IFNULL(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL",
                    "IFNULL(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX",
                    "IFNULL(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX",
                    "IFNULL(AVG(MARGIN_PERCENTAGE), 0) AS MASTER_MARGIN_PERCENTAGE",
                    "IFNULL(AVG(MARKUP_PERCENTAGE), 0) AS MASTER_MARKUP_PERCENTAGE",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT",
                        ], tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1", [$id, $this->module])
                ->fetchRow();


        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        $okx = array();
        $okx["TOTAL_AMOUNT"] = $dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"];
        $okx["GRAND_TOTAL"] = ($dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"] + $dataxxxx["EXTRA_CHARGE"]) - $dataxxxx["ADJUSTMENT"];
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

        //    echo json_encode($response);
    }

    public function summary_ledgers($id) {

        //  Session::apiHeader();
        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        $db1sdsadx = new DbCompanyLoader($this->database);
        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]])
                ->fetchRow();


        $data = array();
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
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_PARTY" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $invMaster["ACID_PARTY"]]);
        }



        //Sale Accounts
        $data["LEDGER_ID_AC"] = DefaultLedgers::PURCHASE_ACCOUNT;
        $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = -$invMaster["TAXABLE_VALUE"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_ACCOUNT"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ACCOUNT" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ACCOUNT"]]);
        }


        if ($invMaster["CASH_DISC_AMOUNT"] > 0) {

            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["CASH_DISC_AMOUNT"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["CASH_DISC_AMOUNT"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


            if ($invMaster["DISCOUNT_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["DISCOUNT_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["DISCOUNT_LEDGER"]]);
            }
        }




        //GST Account
        $data["LEDGER_ID_AC"] = $vchType["GST_LEDGER_ID"];
        $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["TAX_AMOUNT"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = -$invMaster["TAX_AMOUNT"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_TAX"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_TAX" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_TAX"]]);
        }


        if ($invMaster["EXTRA_CHARGE"] > 0) {

            //Extra Charged
            $data["LEDGER_ID_AC"] = $vchType["EXTRA_CHARGE_LEDGER_ID"];
            $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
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
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["EXTRA_CHARGE_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["EXTRA_CHARGE_LEDGER"]]);
            }
        }

        if ($invMaster["ADJUSTMENT"] > 0) {
            //Adjustment
            $data["LEDGER_ID_AC"] = $vchType["ADJUSTMENT_LEDGER_ID"];
            $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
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
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ADJUSTMENT" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ADJUSTMENT"]]);
            }
        }
    }

}
