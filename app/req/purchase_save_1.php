<?php

class purchase_save extends Controller {

    private $database = null;
    private $channel = "";
    private $create_by = 1;
    private $modify_by = 0;
    private $userId = 1;
    private $tax_type = "GST";
    private $module = voucherNames::PURCHASE;

    private function get_godown_name($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["GODOWN_NAME"], tableName::T_INVENTORY_GODOWN)
                ->where(["ID" => $id])
                ->fetchRow();
        return $row ? $row["GODOWN_NAME"] : "Main Godown";
    }

    private function get_counter_details($id = 0) {
        $db = new DbCompanyLoader($this->database);
        if ($id > 0) {
            $row = $db->select(["ID", "COUNTER_NAME"], tableName::T_COUNTER_POS)
                    ->where(["ID" => $id])
                    ->fetchRow();
            if ($row)
                return $row;
        }
        $row = $db->select(["ID", "COUNTER_NAME"], tableName::T_COUNTER_POS)
                ->where(["IS_ACTIVE" => 1])
                ->limit(1)
                ->fetchRow();
        return $row ? $row : ["ID" => 1, "COUNTER_NAME" => "Main Counter"];
    }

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

    public function purchase() {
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

        $ledgerName = $data["LEDGER_NAME"];
        $Fy = $data["FYEAR"];
        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["LEAD_ID"] : 0;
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
                            ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->module])
                            ->fetchRow();

                    $master = array();
                    $master["FYEAR"] = $auth->getFy();
                    $master["VCH_TYPE"] = "PURCHASE";
                    $master["VCH_GROUP"] = voucherGroup::PURCHASE;
                    $master["SL_NO"] = $datxxxa["SL_NO"] + 1;
                    $master["CATEGORY"] = "PURCHASE";
                    $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
                    $master["LONGDATE"] = $data["LONGDATE"];
                    $master["LEDGER_NAME"] = $ledgerName;
                    $master["LEDGER_ID"] = $data["LEDGER_ID"];
                    $master["UPDATE_ON"] = time();
                    $master["CREATE_ON"] = time();
                    $master["CREATE_BY"] = $this->create_by;
                    $master["UPDATE_BY"] = $this->create_by;
                    $master["GODOWN_ID"] = $data["GODOWN_ID"];
                    $master["GODOWN_NAME"] = $this->get_godown_name($master["GODOWN_ID"]);

                    $counter = $this->get_counter_details(isset($data["COUNTER_ID"]) ? $data["COUNTER_ID"] : 0);
                    $master["COUNTER_ID"] = $counter["ID"];
                    $master["COUNTER_NAME"] = $counter["COUNTER_NAME"];

                    $master["LEAD_ID"] = $lead_id;

                    $master["CLIENT_ID"] = $client_id;
                    if (isset($data["IS_INCLUSIVE_OF_TAX"])) {
                        $master["IS_INCLUSIVE_OF_TAX"] = $data["IS_INCLUSIVE_OF_TAX"];
                    }

                    $db_ledger_details = new DbCompanyLoader($this->database);
                    $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                            ->where(["ID" => $master["LEDGER_ID"]])
                            ->fetchRow();


                    $buyerState = $ledger_details["STATE_CODE"];
                    $sellerState = system_settings::getSetting(system_settings::STATE_CODE);
                    if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
                        $this->tax_type = "IGST";
                        $data["IGST_AMOUNT"] = $data["TAX_AMOUNT"];
                    } else {
                        $this->tax_type = "GST";
                        $data["CGST_AMOUNT"] = $data["TAX_AMOUNT"] / 2;
                        $data["SGST_AMOUNT"] = $data["TAX_AMOUNT"] / 2;
                    }

                    $master["BUYER_GSTN"] = $ledger_details["GSTN"];
                    $master["BUYER_NAME"] = $ledger_details["LEDGER_NAME"];
                    $master["BUYER_PHONE_NO"] = $ledger_details["PHONE_NO"];

                    $db = new DbCompanySave($this->database);
                    $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                    if ($success > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $success])
                                ->fetchRow();

                        $db_stock = new DbCompanyLoader($this->database);
                        $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                                ->where(["ID" => $data["PRICING_ID"], "GODOWN_ID" => $data["GODOWN_ID"]])
                                ->fetchRow();

                        $stock = array();
                        $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $data["QNTY_BILLED"] + $data["QNTY_UNBILLED"];
                        $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $data["QNTY_BILLED"] + $data["QNTY_UNBILLED"];
                        $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                        $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                        $dbskt = new DbCompanySave($this->database);
                        $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                        $data["MODULE_TYPE"] = $this->module;
                        $data["MODULE_ID"] = $success;

                        if (!isset($data["ITEM_ID"]) || $data["ITEM_ID"] == 0) {
                            $data["ITEM_ID"] = $data_stock["INV_ID"];
                        }

                        $data["LEDGER_ID"] = $data["LEDGER_ID"];
                        $data["LEDGER_ID_AC"] = 23;
                        $data["PARTICULARS"] = "PURCHASE : " . $data["VCH_NO"];
                        $data["DESCRIPTION"] = $data["ITEM_NAME"];
                        $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["CREDIT"] = 0;
                        $data["CRDR"] = "Dr";
                        $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["MASTER_ID"] = $success;
                        $data["VCH_NO"] = $master["VCH_NO"];
                        $data["IO_TYPE"] = "IN";


                        $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                        $data["LONGDATE"] = time();
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                        $data["IS_ACTIVE"] = 1;


                        $dbxx = new DbCompanySave($this->database);
                        $success111 = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                        $this->summary_update_purchase($success);
                        $this->summary_ledgers_purchases($success);

                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                } else {

                    $data["LEDGER_ID"] = $data["LEDGER_ID"];
                    $data["MODULE_TYPE"] = $this->module;
                    $data["MODULE_ID"] = $masterId;
                    $data["LEDGER_ID_AC"] = 23;
                    $data["PARTICULARS"] = "PURCHASE : " . $data["VCH_NO"];
                    $data["DESCRIPTION"] = $data["ITEM_NAME"];
                    $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "IN";

                    $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                    $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                    $data["IS_ACTIVE"] = 1;

                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    if (!isset($data["ITEM_ID"]) || $data["ITEM_ID"] == 0) {
                        $data["ITEM_ID"] = $data_stock["INV_ID"];
                    }

                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"]])->order("ID", "DESC")->fetchRow();

                    if ($datarsdasd) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $datarsdasd["ID"]]);
                    } else {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                    }
                }

                $stock = array();

                $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $data["QNTY_BILLED"] + $data["QNTY_UNBILLED"];
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $data["QNTY_BILLED"] + $data["QNTY_UNBILLED"];
                $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                $db_stock_save = new DbCompanySave($this->database);
                $successxxx = $db_stock_save->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);


                $db_loader = new DbCompanyLoader($this->database);
                $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                $this->summary_update_purchase($data["MASTER_ID"]);
                $this->summary_ledgers_purchases($data["MASTER_ID"]);

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $datars;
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
                    "IFNULL(SUM(TOTAL_TREAD_DISC), 0) AS SUM_TREAD_DISCOUNT",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC), 0) AS CASH_DISC_AMOUNT",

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

        //    echo json_encode($response);
    }

    public function summary_ledgers_purchases($id) {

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

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();


        unset($data["ITEM_NAME"]);
        unset($data["ITEM_CODE"]);

        $ledgerName = $data["LEDGER_NAME"];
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
                    $data["PARTICULARS"] = "PURCHASE : " . $data["VCH_NO"];
                    //    $data["DESCRIPTION"] = $data["ITEM_NAME"];
                    $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["IO_TYPE"] = "IN";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["CONVERSION_RATE"] = 1;
                    $data["IS_ACTIVE"] = 1;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                            ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"], "IS_ACTIVE" => 1])
                            ->fetchRow();


                    if ($datarsdasd["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)
                                ->set_columns($data)
                                ->update(["ID" => $datarsdasd["ID"]]);
                    }
                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    $stock = array();
                    $adjustment = ($data["QNTY_BILLED"] + $data["QNTY_UNBILLED"]) - ($datarsdasd["QNTY_BILLED"] + $datarsdasd["QNTY_UNBILLED"]); // Net change in quantity
                    $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $adjustment;
                    $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $adjustment;
                    $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"]; // Value at purchase price
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"]; // Value at cost price

                    $dbskt = new DbCompanySave($this->database);
                    $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    if ($successxxx > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $this->summary_update_purchase($data["MASTER_ID"]);
                        $this->summary_ledgers_purchases($data["MASTER_ID"]);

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

                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    $stock = array();
                    $stock["INWARD_STOCK"] = ($data_stock["INWARD_STOCK"] - ($data["QNTY_BILLED"] + $data["QNTY_UNBILLED"]));
                    $stock["CLOSING_STOCK"] = ($data_stock["CLOSING_STOCK"] - ($data["QNTY_BILLED"] + $data["QNTY_UNBILLED"]));
                    $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];




                    $dbskt = new DbCompanySave($this->database);
                    $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    $this->summary_ledgers_purchases_delete($data["MASTER_ID"]);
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
                    $data["IO_TYPE"] = "O";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["IS_ACTIVE"] = 0;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $vch_item_detais = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"], "IS_ACTIVE" => 1])->fetchRow();

                    if ($vch_item_detais["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $vch_item_detais["ID"]]);

                        $db_stock = new DbCompanyLoader($this->database);
                        $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                                ->where(["ID" => $vch_item_detais["PRICING_ID"]])
                                ->fetchRow();

                        $stock = array();
                        $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] - ($vch_item_detais["QNTY_BILLED"] + $vch_item_detais["QNTY_UNBILLED"]);
                        $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - ($vch_item_detais["QNTY_BILLED"] + $vch_item_detais["QNTY_UNBILLED"]);
                        $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                        $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                        $dbskt = new DbCompanySave($this->database);
                        $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                        $this->summary_update_purchase($data["MASTER_ID"]);
                        $this->summary_ledgers_purchases($data["MASTER_ID"]);





                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $response["SUCCESS"] = $successxxx;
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

    public function receipt_on_purchase($id) {
        Session::apiHeader();


        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $data = filter_input_array(INPUT_POST);

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $cash = $data["RECEIPT_TO_CASH"];
        $bank = $data["RECEIPT_TO_BANK"];
        $total = $cash + $bank;

        $datax = array();
        $datax["RECEIPT_TO_CASH"] = $cash;
        $datax["RECEIPT_TO_BANK"] = $bank;
        $datax["RECEIPT_TOTAL"] = $total;

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);
            if ($success > 0) {



                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                $this->summary_update_purchase($id);
                $this->summary_ledgers_purchases($id);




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

    public function summary_ledgers_purchases_delete($id) {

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
        $data["DEBIT"] = $invMaster["GRAND_TOTAL"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["GRAND_TOTAL"];
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = 1;
        $data["IS_ACTIVE"] = 0;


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
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAXABLE_VALUE"];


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
            $data["DEBIT"] = $invMaster["CASH_DISC_AMOUNT"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["CASH_DISC_AMOUNT"];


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
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAX_AMOUNT"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAX_AMOUNT"];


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
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["EXTRA_CHARGE"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["EXTRA_CHARGE"];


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
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["ADJUSTMENT"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["ADJUSTMENT"];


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



        //RECEIPT_CASH_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["CASH_LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " + $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_CASH"];


        if ($invMaster["RECEIPT_CASH_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_CASH_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_CASH_VCH_ID"]]);
        }

        //RECEIPT_CASH_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " + $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_CASH"];


        if ($invMaster["ACID_CASH_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_CASH_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_CASH_RCPT_CR"]]);
        }

        //RECEIPT_BANK_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["BANK_LEDGER_ID"];
        $data["PARTICULARS"] = "PURCHASE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_BANK"];


        if ($invMaster["RECEIPT_BANK_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_BANK_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_BANK_VCH_ID"]]);
        }

        //RECEIPT_BANK_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "PURCHASE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_BANK"];


        if ($invMaster["ACID_BANK_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_BANK_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_BANK_RCPT_CR"]]);
        }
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
                $this->summary_ledgers_purchases($id);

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
                $this->summary_ledgers_purchases($id);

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
                $this->summary_ledgers_purchases($id);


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

    public function order_to_purchase($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();



        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();


        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->create_by = $auth->getUid();

            $loader = new DbCompanyLoader($this->database);
            $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();


            $loader_item = new DbCompanyLoader($this->database);
            $items = $loader_item->
                    select(["*"], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => "PURCHASE ORDER", "IS_ACTIVE" => 1])
                    ->fetchAll();

            // Get next SL_NO
            $loader1 = new DbCompanyLoader($this->database);
            $slData = $loader1->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->module])
                    ->fetchRow();
            $newSlNo = $slData["SL_NO"] + 1;

            // Duplicate master
            unset($master["ID"]);
            $master["SL_NO"] = $newSlNo;
            $master["SL_NO"] = $newSlNo;
            $master["VCH_NO"] = $master["FYEAR"] . "/" . $newSlNo;
            $master["CREATE_ON"] = time();
            $master["LONGDATE"] = time();
            $master["CATEGORY"] = voucherNames::PURCHASE;
            $master["VCH_GROUP"] = voucherGroup::PURCHASE;
            $master["VCH_TYPE"] = voucherNames::PURCHASE;
            $master["CREATE_BY"] = $this->create_by;
            $master["UPDATE_ON"] = time();
            $master["UPDATE_BY"] = $this->create_by;
            $master["ACID_PARTY"] = 0;
            $master["ACID_ACCOUNT"] = 0;
            $master["DISCOUNT_LEDGER"] = 0;
            $master["ACID_TAX"] = 0;
            $master["EXTRA_CHARGE_LEDGER"] = 0;
            $master["ACID_ADJUSTMENT"] = 0;
            $master["ACID_ROFF"] = 0;
            $master["CONVERT_FROM"] = "Purchase Order";
            $master["CONVERT_ID"] = $id;
            $master["RECEIPT_CASH_VCH_ID"] = 0;
            $master["ACID_CASH_RCPT_CR"] = 0;
            $master["RECEIPT_BANK_VCH_ID"] = 0;
            $master["ACID_BANK_RCPT_CR"] = 0;
            $master["OUTSTANDING_BALANCE"] = 0;
            $master["RECEIPT_TO_CASH"] = 0;
            $master["RECEIPT_TO_BANK"] = 0;
            $master["RECEIPT_TOTAL"] = 0;

            if (!isset($master["GODOWN_NAME"]) || $master["GODOWN_NAME"] == "") {
                $master["GODOWN_NAME"] = $this->get_godown_name($master["GODOWN_ID"]);
            }

            if (!isset($master["COUNTER_NAME"]) || $master["COUNTER_NAME"] == "") {
                $counter = $this->get_counter_details(isset($master["COUNTER_ID"]) ? $master["COUNTER_ID"] : 0);
                $master["COUNTER_ID"] = $counter["ID"];
                $master["COUNTER_NAME"] = $counter["COUNTER_NAME"];
            }


            $save = new DbCompanySave($this->database);

            $newMasterId = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();



            $old_master = array();
            $old_master["VCH_STATUS"] = "Converted";
            $old_master["CONVERT_TO"] = "Purchase";
            $old_master["CONVERT_TO_ID"] = $newMasterId;
            $old_master["STATUS_CHANGE_ON"] = time();

            $dbxxxxxx = new DbCompanySave($this->database);
            $success11 = $dbxxxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($old_master)->update(["ID" => $id]);




            $db_ledger_details = new DbCompanyLoader($this->database);
            $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                    ->where(["ID" => $master["LEDGER_ID"]])
                    ->fetchRow();

            $buyerState = $ledger_details["STATE_CODE"];
            $sellerState = system_settings::getSetting(system_settings::STATE_CODE);


            // Duplicate items
            foreach ($items as $item) {



                unset($item["ID"]);
                unset($item["UUID"]);
                $item["MASTER_ID"] = $newMasterId;
                $item["MODULE_ID"] = $newMasterId;
                $item["LEDGER_ID_AC"] = 23;
                $item["MODULE_TYPE"] = $this->module;
                $item["LONGDATE"] = $master["LONGDATE"];
                $item["VCH_NO"] = $master["VCH_NO"];
                $item["PARTICULARS"] = voucherNames::PURCHASE . " : " . $master["VCH_NO"];
                $item["VCH_TYPE"] = voucherNames::PURCHASE;
                $item["VOUCHER_GROUP"] = voucherGroup::PURCHASE;
                $item["CREATE_ON"] = time();
                $item["CREATE_ON"] = time();
                $item["CREATE_ON"] = time();
                $item["IO_TYPE"] = "IN";

                if (!isset($item["GODOWN_NAME"]) || $item["GODOWN_NAME"] == "") {
                    $item["GODOWN_NAME"] = $master["GODOWN_NAME"];
                }

                if (!isset($item["COUNTER_NAME"]) || $item["COUNTER_NAME"] == "") {
                    $item["COUNTER_ID"] = isset($master["COUNTER_ID"]) ? $master["COUNTER_ID"] : 0;
                    $item["COUNTER_NAME"] = isset($master["COUNTER_NAME"]) ? $master["COUNTER_NAME"] : "";
                }

                $item["CREATE_BY"] = $this->create_by;

                $item["UPDATE_ON"] = time();
                $item["UPDATE_BY"] = $this->create_by;



                if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
                    $this->tax_type = "IGST";
                    $item["IGST_AMOUNT"] = $item["TAX_AMOUNT"];
                } else {
                    $this->tax_type = "GST";
                    $item["CGST_AMOUNT"] = $item["TAX_AMOUNT"] / 2;
                    $item["SGST_AMOUNT"] = $item["TAX_AMOUNT"] / 2;
                }



                $db_stock = new DbCompanyLoader($this->database);
                $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                        ->where(["ID" => $item["PRICING_ID"], "GODOWN_ID" => $item["GODOWN_ID"]])
                        ->fetchRow();

                $stock = array();
                $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $item["QNTY_BILLED"] + $item["QNTY_UNBILLED"];
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $item["QNTY_BILLED"] + $item["QNTY_UNBILLED"];
                $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                $dbskt = new DbCompanySave($this->database);
                $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                $save1 = new DbCompanySave($this->database);
                $ok = $save1->set_table("INV_VOUCHER_ITEM")->set_columns($item)->insert();
            }


            $this->summary_update_purchase($newMasterId);
            $this->summary_ledgers_purchases($newMasterId);




            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $newMasterId])->fetchRow();

            $response["SUCCESS"] = $newMasterId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function duplicate($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();



        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();


        if ($isAuth) {


            $this->database = $auth->getDatabase();
            $this->create_by = $auth->getUid();

            $loader = new DbCompanyLoader($this->database);
            $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();


            $loader_item = new DbCompanyLoader($this->database);
            $items = $loader_item->
                    select(["*"], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                    ->fetchAll();

            // Get next SL_NO
            $slData = $loader->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->module])
                    ->fetchRow();
            $newSlNo = $slData["SL_NO"] + 1;

            // Duplicate master
            unset($master["ID"]);
            $master["SL_NO"] = $newSlNo;
            $master["VCH_NO"] = $master["FYEAR"] . "/" . $newSlNo;
            $master["CREATE_ON"] = time();
            $master["CREATE_BY"] = $this->create_by;
            $master["UPDATE_ON"] = time();
            $master["UPDATE_BY"] = $this->create_by;
            $master["ACID_PARTY"] = 0;
            $master["ACID_ACCOUNT"] = 0;
            $master["DISCOUNT_LEDGER"] = 0;
            $master["ACID_TAX"] = 0;
            $master["EXTRA_CHARGE_LEDGER"] = 0;
            $master["ACID_ADJUSTMENT"] = 0;
            $master["ACID_ROFF"] = 0;
            $master["RECEIPT_CASH_VCH_ID"] = 0;
            $master["ACID_CASH_RCPT_CR"] = 0;
            $master["RECEIPT_BANK_VCH_ID"] = 0;
            $master["ACID_BANK_RCPT_CR"] = 0;
            $master["OUTSTANDING_BALANCE"] = 0;
            $master["RECEIPT_TO_CASH"] = 0;
            $master["RECEIPT_TO_BANK"] = 0;
            $master["RECEIPT_TOTAL"] = 0;

            if (!isset($master["GODOWN_NAME"]) || $master["GODOWN_NAME"] == "") {
                $master["GODOWN_NAME"] = $this->get_godown_name($master["GODOWN_ID"]);
            }

            if (!isset($master["COUNTER_NAME"]) || $master["COUNTER_NAME"] == "") {
                $counter = $this->get_counter_details(isset($master["COUNTER_ID"]) ? $master["COUNTER_ID"] : 0);
                $master["COUNTER_ID"] = $counter["ID"];
                $master["COUNTER_NAME"] = $counter["COUNTER_NAME"];
            }


            $save = new DbCompanySave($this->database);

            $newMasterId = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

            // Duplicate items
            foreach ($items as $item) {
                $db_stock = new DbCompanyLoader($this->database);
                $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                        ->where(["ID" => $item["PRICING_ID"], "GODOWN_ID" => $item["GODOWN_ID"]])
                        ->fetchRow();

                $stock = array();
                $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $item["QNTY_BILLED"] + $item["QNTY_UNBILLED"];
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $item["QNTY_BILLED"] + $item["QNTY_UNBILLED"];
                $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                $dbskt = new DbCompanySave($this->database);
                $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                unset($item["ID"]);
                $item["MASTER_ID"] = $newMasterId;
                $item["MODULE_ID"] = $newMasterId;
                $item["VCH_NO"] = $master["VCH_NO"];

                if (!isset($item["GODOWN_NAME"]) || $item["GODOWN_NAME"] == "") {
                    $item["GODOWN_NAME"] = $master["GODOWN_NAME"];
                }

                if (!isset($item["COUNTER_NAME"]) || $item["COUNTER_NAME"] == "") {
                    $item["COUNTER_ID"] = isset($master["COUNTER_ID"]) ? $master["COUNTER_ID"] : 0;
                    $item["COUNTER_NAME"] = isset($master["COUNTER_NAME"]) ? $master["COUNTER_NAME"] : "";
                }

                $item["CREATE_ON"] = time();

                $item["CREATE_BY"] = $this->create_by;
                $item["UPDATE_ON"] = time();
                $item["UPDATE_BY"] = $this->create_by;
                $save->set_table("INV_VOUCHER_ITEM")->set_columns($item)->insert();
            }


            $this->summary_update_purchase($newMasterId);
            $this->summary_ledgers_purchases($newMasterId);



            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $newMasterId])->fetchRow();

            $response["SUCCESS"] = $newMasterId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
