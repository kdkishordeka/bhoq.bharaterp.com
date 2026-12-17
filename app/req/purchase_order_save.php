<?php

class purchase_order_save extends Controller {

    private $database = null;
    private $channel = "";
    private $create_by = 1;
    private $modify_by = 1;
    private $module = "PURCHASE ORDER";
    private $vch_type = "PURCHASE ORDER";

    public function index() {
        
    }

    public function load_item_by_barcode() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $item_code = filter_input(INPUT_POST, "ITEM_BARCODE");
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->filter("ITEM_CODE = ? AND IS_ACTIVE = ?", [$item_code, 1])->fetchRow();
            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function get_product_id_by_id($id) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->create_by = $auth->getUid();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function purchase_order() {
        // Set API headers
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        if (array_key_exists('MARGIN_PERCENTAGE', $data) && $data['MARGIN_PERCENTAGE'] === null) {
            $data['MARGIN_PERCENTAGE'] = 0;
        }
        if (array_key_exists('MARKUP_PERCENTAGE', $data) && $data['MARKUP_PERCENTAGE'] === null) {
            $data['MARKUP_PERCENTAGE'] = 0;
        }


        $ledgerName = isset($data["LEDGER_NAME"]) ? $data["LEDGER_NAME"] : null;
        $Fy = isset($data["FYEAR"]) ? $data["FYEAR"] : null;
        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["CLIENT_ID"] : 0;
        unset($data["FYEAR"]);
        unset($data["LEDGER_NAME"]);
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);


        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {

                $masterId = $data['MASTER_ID'];

                if ($masterId == 0) {
                    $db_loaderxxx = new DbCompanyLoader($this->database);
                    $datxxxa = $db_loaderxxx->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->vch_type])
                            ->fetchRow();

                    $master = array();
                    $master["FYEAR"] = $auth->getFy();
                    $master["VCH_TYPE"] = $this->vch_type;
                    $master["VCH_GROUP"] = voucherGroup::PURCHASE_ORDER;
                    $master["SL_NO"] = $datxxxa["SL_NO"] + 1;
                    $master["CATEGORY"] = $this->vch_type;
                    $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
                    $master["LONGDATE"] = $data["LONGDATE"];
                    $master["LEDGER_NAME"] = $ledgerName;
                    $master["LEDGER_ID"] = $data["LEDGER_ID"];
                    $master["UPDATE_ON"] = time();
                    $master["CREATE_ON"] = time();
                    $master["CREATE_BY"] = $this->create_by;
                    $master["UPDATE_BY"] = $this->create_by;
                    $master["GODOWN_ID"] = settings::resolveGodownId(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
                    $master["LEAD_ID"] = $lead_id;
                    $master["CLIENT_ID"] = $client_id;

                    $db = new DbCompanySave($this->database);
                    $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                    if ($success > 0) {
                        $data["MODULE_TYPE"] = $this->module;
                        $data["MODULE_ID"] = $success;
                        $data["LEDGER_ID"] = $data["LEDGER_ID"];
//                        $data["LEDGER_ID_AC"] = 23;
                        $data["PARTICULARS"] = $this->vch_type . " : " . $data["VCH_NO"];
                        $data["DESCRIPTION"] = $data["ITEM_NAME"];
                        $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["CREDIT"] = 0;
                        $data["CRDR"] = "Dr";
                        $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["MASTER_ID"] = $success;
                        $data["VCH_NO"] = $master["VCH_NO"];
                        $data["IO_TYPE"] = "N/A";
                        $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                        $data["LONGDATE"] = time();
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                        $data["IS_ACTIVE"] = 1;


                        $dbxx = new DbCompanySave($this->database);
                        $success111 = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                        $this->summary_update_purchase($success);


                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $success])
                                ->fetchRow();


                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                } else {

                    $data["LEDGER_ID"] = $data["LEDGER_ID"];
                    $data["MODULE_TYPE"] = $this->module;
                    $data["MODULE_ID"] = $masterId;
//                    $data["LEDGER_ID_AC"] = 23;
                    $data["PARTICULARS"] = $this->vch_type . " : " . $data["VCH_NO"];
                    $data["DESCRIPTION"] = $data["ITEM_NAME"];
                    $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "N/A";
                    $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                    $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                    $data["IS_ACTIVE"] = 1;

                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"]])->order("ID", "DESC")->fetchRow();

                    if ($datarsdasd["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $datarsdasd["ID"]]);
                    } else {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                    }


                    $db_loader = new DbCompanyLoader($this->database);
                    $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                    $this->summary_update_purchase($data["MASTER_ID"]);

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $datars;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function summary_update_purchase($id) {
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

    public function loadVoucherItem($id) {
        // Set API headers
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        Session::siteHeader();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if ($isAuth) {

            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                    ->fetchAll();


            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function purchase_update() {
        Session::siteHeader();
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        if (array_key_exists('MARGIN_PERCENTAGE', $data) && $data['MARGIN_PERCENTAGE'] === null) {
            $data['MARGIN_PERCENTAGE'] = 0;
        }
        if (array_key_exists('MARKUP_PERCENTAGE', $data) && $data['MARKUP_PERCENTAGE'] === null) {
            $data['MARKUP_PERCENTAGE'] = 0;
        }

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();


        $itemName = isset($data["ITEM_NAME"]) ? $data["ITEM_NAME"] : "";
        unset($data["ITEM_NAME"]);
        unset($data["ITEM_CODE"]);

        $ledgerName = isset($data["LEDGER_NAME"]) ? $data["LEDGER_NAME"] : "";
        unset($data["LEDGER_NAME"]);
        $fy = $data["FYEAR"];
        unset($data["FYEAR"]);

        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["CLIENT_ID"] : 0;
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {
                $masterId = $data['MASTER_ID'];
                if ($masterId == 0) {
                    
                } else {
                    $data["LEDGER_ID_AC"] = 23;
                    $data["MODULE_TYPE"] = $this->module;
                    $data["MODULE_ID"] = $data["MASTER_ID"];
                    $data["PARTICULARS"] = $this->vch_type . " : " . (isset($data["VCH_NO"]) ? $data["VCH_NO"] : "");
                    $data["DESCRIPTION"] = $itemName;
                    $data["DEBIT"] = isset($data["COST_TOTAL_EXCL_TAX"]) ? $data["COST_TOTAL_EXCL_TAX"] : 0;
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["IO_TYPE"] = "N/A";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["CONVERSION_RATE"] = 1;
                    $data["IS_ACTIVE"] = 1;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"]])->order("ID", "DESC")->fetchRow();

                    if ($datarsdasd["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $datarsdasd["ID"]]);
                    } else {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                    }

                    $db_loader = new DbCompanyLoader($this->database);
                    $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                    $this->summary_update_purchase($data["MASTER_ID"]);

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $datars;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }


        echo json_encode($response);
    }

    public function remove_invoice($id) {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {


            if ($id > 0) {



                $datax = array();
                $datax["UPDATE_ON"] = time();
                $datax["UPDATE_BY"] = Session::getUserId();
                $datax["IS_ACTIVE"] = 0;

                $db_loaderdasds = new DbCompanyLoader($this->database);
                $itemlist = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();


                $dbxx1 = new DbCompanySave($this->database);
                $success11 = $dbxx1->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);

                foreach ($itemlist as $data) {

                    $dbxx = new DbCompanySave($this->database);
                    $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($datax)->update(["ID" => $data["ID"]]);
                }




                $db_loader = new DbCompanyLoader($this->database);
                $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $id])->fetchRow();

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $datars;
            }
        }

        echo json_encode($response);
    }

    public function purchase_item_delete() {


        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        unset($data["NAME"]);
        unset($data["CODE"]);
        unset($data["LEDGER_NAME"]);
        unset($data["FYEAR"]);
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);



        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {

                $masterId = $data['MASTER_ID'];

                if ($masterId > 0) {


                    $data["LEDGER_ID_AC"] = $data["LEDGER_ID"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "N/A";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["IS_ACTIVE"] = 0;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $vch_item_detais = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"], "IS_ACTIVE" => 1])->fetchRow();

                    if ($vch_item_detais["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $vch_item_detais["ID"]]);

                        $this->summary_update_purchase($data["MASTER_ID"]);

                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function update_discount_p() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $id = $data["ID"];
            $percentage = floatval($data["CASH_DISC_PERCENTAGE"]);
            $percentage_divider = $percentage / 100;

            unset($data["ID"]);

            $db_m = new DbCompanyLoader($this->database);
            $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {
                $datax = array();
                $datax["UPDATE_ON"] = time();
                $datax["UPDATE_BY"] = $this->userId;

                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();

                foreach ($itemlist as $item) {
                    // Calculate Discount Amounts


                    $discount_amount = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE"], 6);
                    $discount_amount_with_tax = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE_INCL_TAX"], 6);
                    $discount_amount_without_tax = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"], 6);




                    // Update item data with discount calculations
                    $dataitem = array();
                    $dataitem["CASH_DISC_PERCENTAGE"] = $percentage;
                    $dataitem["CASH_DISC_AMOUNT"] = round($discount_amount * $item["QNTY_BILLED"], 6);

                    // Recalculate Discounted Prices
                    $dataitem["DISCOUNTED_PRICE"] = round($item["TREAD_DISCOUNTED_PRICE"] - $discount_amount, 6);
                    $dataitem["DISC_PRICE_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $discount_amount_with_tax, 6);
                    $dataitem["DISC_PRICE_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $discount_amount_without_tax, 6);
                    $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TREAD_DISC_AMOUNT"] = round($item["TREAD_DISCOUNTED_PRICE"] * ($item["TREAD_DISC_PERCENTAGE"] / 100), 6);
                    // Recalculate Taxes
                    $dataitem["TAX_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["VAT_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["VAT_TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["CESS_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["CESS_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);

                    // Billed and Shipped Amounts
                    $dataitem["BILLED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["BILLED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    $dataitem["SHIPPED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    // Total Discounts and Tax Amounts
                    $dataitem["TOTAL_CASH_DISC"] = round($discount_amount * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_DISC_AMOUNT"] = round($dataitem["TOTAL_CASH_DISC"] + $item["TOTAL_TREAD_DISC"], 6);
                    $dataitem["TOTAL_TAX_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_GST_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_VAT_AMOUNT"] = $dataitem["VAT_AMOUNT"];
                    $dataitem["TOTAL_CESS_AMOUNT"] = $dataitem["CESS_AMOUNT"];



                    $dataitem["TOTAL_TREAD_DISC"] = round($dataitem["TREAD_DISC_AMOUNT"] * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $dataitem["DISC_PRICE_INCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $dataitem["DISC_PRICE_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_INCL_TAX"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = round($dataitem["BILLED_AMOUNT_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["PROFIT_AMOUNT"] = round(($dataitem["DISCOUNTED_PRICE"] - $item["COST_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $dataitem["TOTAL_CASH_DISC_INCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_INCL_TAX"];
                    $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"];

                    $dataitem["TOTAL_TAX"] = round($dataitem["TOTAL_TAX_AMOUNT"] + $dataitem["TOTAL_VAT_AMOUNT"] + $dataitem["TOTAL_CESS_AMOUNT"], 6);

                    // Final Amounts

                    $dataitem["UPDATE_ON"] = time();
                    $dataitem["UPDATE_BY"] = $this->userId;



                    // Update Database with New Values
                    $db_save = new DbCompanySave($this->database);
                    $success = $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $item["ID"]]);
                }

                // Update Voucher Master Data
                $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);

                $this->summary_update_purchase($id);

                // Handle Success and Update Sales Summary
                if ($success > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }
        echo json_encode($response);
    }

    public function update_discount_amount() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $response = [
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $id = $data["ID"];
            $totalDiscountAmount = floatval($data["CASH_DISC_AMOUNT"]); // total fixed amount
            $CASH_DISC_PERCENTAGE = floatval($data["CASH_DISC_PERCENTAGE"]); // total fixed amount
            unset($data["ID"]);

            $db = new DbCompanyLoader($this->database);
            $master = $db->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();

                // Calculate total value for proportional discount allocation
                $totalValue = 0;
                foreach ($itemlist as $item) {
                    $totalValue += $item["TREAD_DISCOUNTED_PRICE"] * $item["QNTY_BILLED"];
                }

                foreach ($itemlist as $item) {
                    $itemTotal = $item["TREAD_DISCOUNTED_PRICE"] * $item["QNTY_BILLED"];
                    $allocatedDisc = ($totalValue > 0) ? ($itemTotal / $totalValue) * $totalDiscountAmount : 0;
                    $discPerUnit = $item["QNTY_BILLED"] > 0 ? $allocatedDisc / $item["QNTY_BILLED"] : 0;

                    $dataitem = [];

                    // Basic discount info
                    $dataitem["CASH_DISC_AMOUNT"] = round($allocatedDisc, 6);
                    $dataitem["CASH_DISC_PERCENTAGE"] = round(($discPerUnit / $item["TREAD_DISCOUNTED_PRICE"]) * 100, 6);

                    // Discounted Prices
                    $dataitem["DISCOUNTED_PRICE"] = round($item["TREAD_DISCOUNTED_PRICE"] - $discPerUnit, 6);
                    $dataitem["DISC_PRICE_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $discPerUnit, 6);
                    $dataitem["DISC_PRICE_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $discPerUnit, 6);

                    // Recalculate based on QNTY_BILLED
                    $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TREAD_DISC_AMOUNT"] = round($item["TREAD_DISCOUNTED_PRICE"] * ($item["TREAD_DISC_PERCENTAGE"] / 100), 6);
                    $dataitem["TOTAL_TREAD_DISC"] = round($dataitem["TREAD_DISC_AMOUNT"] * $item["QNTY_BILLED"], 6);

                    // Tax Recalculations
                    $dataitem["TAX_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["VAT_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["VAT_TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["CESS_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["CESS_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);

                    // Billing & Shipping
                    $dataitem["BILLED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["BILLED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    // Total Discounts and Totals
                    $dataitem["TOTAL_CASH_DISC"] = round($allocatedDisc, 6);
                    $dataitem["TOTAL_DISC_AMOUNT"] = round($dataitem["TOTAL_CASH_DISC"] + $item["TOTAL_TREAD_DISC"], 6);
                    $dataitem["TOTAL_TAX_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_GST_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_VAT_AMOUNT"] = $dataitem["VAT_AMOUNT"];
                    $dataitem["TOTAL_CESS_AMOUNT"] = $dataitem["CESS_AMOUNT"];

                    $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $dataitem["DISC_PRICE_INCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $dataitem["DISC_PRICE_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_AMOUNT"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_INCL_TAX"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = round($dataitem["BILLED_AMOUNT_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $dataitem["TOTAL_CASH_DISC_INCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_INCL_TAX"];
                    $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"];
                    $dataitem["TOTAL_TAX"] = round($dataitem["TOTAL_TAX_AMOUNT"] + $dataitem["TOTAL_VAT_AMOUNT"] + $dataitem["TOTAL_CESS_AMOUNT"], 6);
                    $dataitem["PROFIT_AMOUNT"] = round(($dataitem["DISCOUNTED_PRICE"] - $item["COST_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["UPDATE_ON"] = time();
                    $dataitem["UPDATE_BY"] = $this->userId;

                    // Save
                    $db_save = new DbCompanySave($this->database);
                    $success = $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $item["ID"]]);
                }

                // Update master
                $masterUpdate = [
                    "CASH_DISC_AMOUNT" => $totalDiscountAmount,
                    "CASH_DISC_PERCENTAGE" => $CASH_DISC_PERCENTAGE,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ];
                $db_master = new DbCompanySave($this->database);
                $db_master->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterUpdate)->update(["ID" => $id]);

                $this->summary_update_purchase($id);

                $updated = $db->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $updated;
            }
        }

        echo json_encode($response);
    }

    public function update_amount() {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {

            $data = filter_input_array(INPUT_POST);
            $id = $data["ID"];
            unset($data["ID"]);

            $db_m = new DbCompanyLoader($this->database);
            $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {

                $data["UPDATE_ON"] = time();
                $data["UPDATE_BY"] = Session::getUserId();
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $id]);

                $this->summary_update_purchase($id);


                if ($success > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }

        echo json_encode($response);
    }

    public function change_date() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $data = filter_input_array(INPUT_POST);
        $p = $data["DATE"];
        $id = $data["ID"];

        if ($isAuth) {
            $datax = array();
            $datax["LONGDATE"] = $p;
            $db = new DbCompanySave($this->database);
            $success = $db->set_table("INV_VOUCHER_MASTER")->set_columns($datax)->update(["ID" => $id]);
            $db1 = new DbCompanySave($this->database);
            $success1 = $db1->set_table(tableName::T_INV_VOUCHER)->set_columns($datax)->update(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module]);


            if ($success > 0) {

                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], "INV_VOUCHER_MASTER")
                        ->where(["ID" => $id])
                        ->fetchRow();

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function change_ledger() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $master_id = $arr["MASTER_ID"];
            $ledger_id = $arr["LEDGER_ID"];
            $ledger_name = $arr["LEDGER_NAME"];
            $voucher_group = $arr["VOUCHER_GROUP"];

            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" ID = ? AND VCH_TYPE = ? ", [$master_id, voucherNames::SALE])
                    ->fetchRow();


            $ac_array = [
                "LEDGER_ID_AC" => $ledger_id,
                "VOUCHER_GROUP" => $voucher_group,
                "DEBIT" => $row["GRAND_TOTAL"],
                "CREDIT" => 0.00,
                "CRDR" => "DR",
                "BALANCE" => $row["GRAND_TOTAL"],
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
            ];

            $db1 = new DbCompanySave($this->database);
            $db1->set_table(tableName::T_INV_VOUCHER)
                    ->set_columns($ac_array)
                    ->update(["ID" => $row["ACID_PARTY"]]);
            $master_array = [
                "LEDGER_ID" => $ledger_id,
                "LEDGER_NAME" => $ledger_name,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ];

            $db2 = new DbCompanySave($this->database);
            $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                    ->set_columns($master_array)
                    ->update(["ID" => $master_id]);

            $db3 = new DbCompanySave($this->database);
            $db3->set_table(tableName::T_INV_VOUCHER)
                    ->set_columns(["LEDGER_ID" => $ledger_id, "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId])
                    ->update(["MASTER_ID" => $master_id, "MODULE_TYPE" => $this->module]);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function update_data($id) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $arr = filter_input_array(INPUT_POST);


        if ($isAuth) {

            $db2 = new DbCompanySave($this->database);
            $success = $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                    ->set_columns($arr)
                    ->update(["ID" => $id]);



            if ($success > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function change_voucher_no($id) {
        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $this->database = $auth->getDatabase();
        $data = filter_input_array(INPUT_POST);

        if (empty($data["VOUCHER_NO"])) {
            $response["MESSAGE"] = "VOUCHER_NO_REQUIRED";
            echo json_encode($response);
            return;
        }

        $voucher_no = $data["VOUCHER_NO"];
        $db_m = new DbCompanyLoader($this->database);

        $existing = $db_m->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        if (!$existing) {
            $response["MESSAGE"] = "VOUCHER_NOT_FOUND";
            echo json_encode($response);
            return;
        }
//
//        $duplicateCheck = $db_m
//                ->select(["ID"], tableName::T_INV_VOUCHER_MASTER)
//->filter("VCH_TYPE = ? AND VCH_NO = ? AND MODULE_TYPE = ? AND ID <> ?", ["SALE", $voucher_no, "SALE", $id])
//                ->fetchRow();
//        
//        
//        file_put_contents("voucher_debug.log", json_encode([
//    'VCH_NO' => $voucher_no,
//    'VCH_TYPE' => "SALE",
//    'MODULE_TYPE' => "SALE",
//    'ID' => $id
//]) . "\n", FILE_APPEND);
//
//
//        if ($duplicateCheck) {
//            $response["MESSAGE"] = "VOUCHER_NO_ALREADY_EXISTS";
//            echo json_encode($response);
//            return;
//        }

        $updateData = ["VCH_NO" => $voucher_no];

        $db = new DbCompanySave($this->database);
        $success1 = $db->set_table("INV_VOUCHER_MASTER")
                ->set_columns($updateData)
                ->update(["ID" => $id]);

        $db2 = new DbCompanySave($this->database);
        $success2 = $db2->set_table(tableName::T_INV_VOUCHER)
                ->set_columns($updateData)
                ->update(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module]);

        if ($success1 || $success2) {
            $updated = $db_m->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $updated;
        }

        echo json_encode($response);
    }

}
