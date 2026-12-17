<?php

class purchase_save extends Controller {

    private $database = null;
    private $channel = "";
    private $create_by = 1;
    private $modify_by = 0;
    private $userId = 1;
    private $tax_type = "GST";
    private $module = voucherNames::PURCHASE;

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
                    //AccessGuard::requireModule(Module::PURCHASE);
                    //AccessGuard::requireLimit(Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY);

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
                    $isGodownEnabled = settings::isGodownEnabled();
                    if ($isGodownEnabled) {
                        $godownId = intval(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
                        if ($godownId <= 0 && class_exists('Session')) {
                            $godownId = Session::getActiveGodownId();
                        }
                        if ($godownId <= 0) {
                            $response["SUCCESS"] = 0;
                            $response["MASSAGE"] = "GODOWN_REQUIRED";
                            echo json_encode($response);
                            return;
                        }
                    } else {
                        $godownId = 1;
                    }
                    $data["GODOWN_ID"] = $godownId;
                    $master["GODOWN_ID"] = $godownId;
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

                        $stockMgr = new StockManager($this->database, $this->create_by);
                        $invId = isset($data["ITEM_ID"]) ? $data["ITEM_ID"] : (isset($data["INV_ID"]) ? $data["INV_ID"] : 0);
                        $pricingRow = $stockMgr->resolveOrCreateStockPrice($invId, $godownId, isset($data["BATCH_NO"]) ? $data["BATCH_NO"] : '');
                        if ($pricingRow && isset($pricingRow["ID"])) {
                            $data["PRICING_ID"] = $pricingRow["ID"];
                            $totQty = floatval($data["QNTY_BILLED"]) + floatval(isset($data["QNTY_UNBILLED"]) ? $data["QNTY_UNBILLED"] : 0);
                            $cost = floatval(isset($data["COST_WITHOUT_TAX_SU"]) ? $data["COST_WITHOUT_TAX_SU"] : 0);
                            $stockMgr->addStock($pricingRow["ID"], $totQty, $cost);
                        }

                        $data["MODULE_TYPE"] = $this->module;
                        $data["MODULE_ID"] = $success;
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
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                        $data["IS_ACTIVE"] = 1;


                        $dbxx = new DbCompanySave($this->database);
                        $success111 = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                        $this->summary_update_purchase($success);
                        $this->summary_ledgers_purchases($success);

                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                        //Entitlement::recordUsage(Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY);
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

                    $isGodownEnabled = settings::isGodownEnabled();
                    if ($isGodownEnabled) {
                        $godownId = intval(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
                        if ($godownId <= 0 && class_exists('Session')) {
                            $godownId = Session::getActiveGodownId();
                        }
                        if ($godownId <= 0) {
                            $response["SUCCESS"] = 0;
                            $response["MASSAGE"] = "GODOWN_REQUIRED";
                            echo json_encode($response);
                            return;
                        }
                    } else {
                        $godownId = 1;
                    }
                    $data["GODOWN_ID"] = $godownId;

                    $stockMgr = new StockManager($this->database, $this->create_by);
                    $invId = isset($data["ITEM_ID"]) ? $data["ITEM_ID"] : (isset($data["INV_ID"]) ? $data["INV_ID"] : 0);
                    $pricingRow = $stockMgr->resolveOrCreateStockPrice($invId, $godownId, isset($data["BATCH_NO"]) ? $data["BATCH_NO"] : '');
                    if ($pricingRow && isset($pricingRow["ID"])) {
                        $data["PRICING_ID"] = $pricingRow["ID"];
                        $totQty = floatval($data["QNTY_BILLED"]) + floatval(isset($data["QNTY_UNBILLED"]) ? $data["QNTY_UNBILLED"] : 0);
                        $cost = floatval(isset($data["COST_WITHOUT_TAX_SU"]) ? $data["COST_WITHOUT_TAX_SU"] : 0);
                        $stockMgr->addStock($pricingRow["ID"], $totQty, $cost);
                    }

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


        if (abs(floatval($invMaster["CASH_DISC_AMOUNT"])) > 0.001) {
            $discVal = floatval($invMaster["CASH_DISC_AMOUNT"]);
            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "PURCHASE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "PURCHASE : " . $invMaster["VCH_NO"];
            if ($discVal > 0) {
                $data["DEBIT"] = 0;
                $data["CREDIT"] = $discVal;
                $data["CRDR"] = "Cr";
                $data["BALANCE"] = -$discVal;
            } else {
                $data["DEBIT"] = abs($discVal);
                $data["CREDIT"] = 0;
                $data["CRDR"] = "Dr";
                $data["BALANCE"] = abs($discVal);
            }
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
            $id = isset($data["ID"]) ? (int) $data["ID"] : 0;
            $percentage = isset($data["CASH_DISC_PERCENTAGE"]) ? floatval($data["CASH_DISC_PERCENTAGE"]) : 0.0;
            $percentage_divider = $percentage / 100;

            unset($data["ID"]);

            if ($id > 0) {
                $db_m = new DbCompanyLoader($this->database);
                $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                $datax = array();
                $datax["UPDATE_ON"] = time();
                $datax["UPDATE_BY"] = $this->userId;

                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                                ->where([
                                    "MASTER_ID" => $id,
                                    "MODULE_TYPE" => $this->module,
                                    "IS_ACTIVE" => 1
                                ])->fetchAll();

                foreach ($itemlist as $item) {
                    $qty = (float) $item["QNTY_BILLED"];
                    if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                        $qty = (float) $item["QNTY"];
                    }

                    $price = (float) $item["PRICE"];
                    $priceIncl = (float) $item["PRICE_INCL_TAX"];
                    $priceExcl = (float) $item["PRICE_EXCL_TAX"];

                    $taxPerc = (float) $item["TAX_PERCENTAGE"];
                    $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
                    $cessPerc = (float) $item["CESS_PERCENTAGE"];

                    $treadPerc = (float) $item["TREAD_DISC_PERCENTAGE"];

                    // --- Trade discount (per unit, EXCL TAX) ---
                    // These three should already be correct from original save, but recalc to be safe:
                    $treadDiscPerUnitExcl = round($priceExcl * ($treadPerc / 100), 6);               // TREAD_DISC_AMOUNT
                    $treadPriceExcl = round($priceExcl - $treadDiscPerUnitExcl, 6);            // TREAD_DISCOUNTED_PRICE_EXCL_TAX
                    $treadTaxPerUnit = round($treadPriceExcl * ($taxPerc / 100), 6);
                    $treadVatPerUnit = round($treadPriceExcl * ($vatPerc / 100), 6);
                    $treadCessPerUnit = round($treadPriceExcl * ($cessPerc / 100), 6);
                    $treadPriceIncl = round(
                            $treadPriceExcl + $treadTaxPerUnit + $treadVatPerUnit + $treadCessPerUnit, 6
                    ); // TREAD_DISCOUNTED_PRICE_INCL_TAX
                    // --- Cash discount (per unit, on trade-discounted price EXCL TAX) ---
                    $cashDiscPerUnitExcl = round($percentage_divider * $treadPriceExcl, 6);  // CASH_DISC_AMOUNT
                    $discPriceExcl = round($treadPriceExcl - $cashDiscPerUnitExcl, 6); // DISCOUNTED_PRICE / DISC_PRICE_EXCL_TAX
                    // --- Tax on discounted price (per unit) ---
                    $taxPerUnit = round($discPriceExcl * ($taxPerc / 100), 6);
                    $vatPerUnit = round($discPriceExcl * ($vatPerc / 100), 6);
                    $cessPerUnit = round($discPriceExcl * ($cessPerc / 100), 6);

                    $discPriceIncl = round(
                            $discPriceExcl + $taxPerUnit + $vatPerUnit + $cessPerUnit, 6
                    ); // DISC_PRICE_INCL_TAX
                    // --- Totals (based on quantity) ---
                    $itemTotalIncl = isset($item["ITEM_TOTAL_INCL_TAX"]) ? (float) $item["ITEM_TOTAL_INCL_TAX"] : round($priceIncl * $qty, 6);
                    $itemTotalExcl = isset($item["ITEM_TOTAL_EXCL_TAX"]) ? (float) $item["ITEM_TOTAL_EXCL_TAX"] : round($priceExcl * $qty, 6);

                    // Original invoice totals (before discounts)
                    $billedAmountIncl = round($priceIncl * $qty, 6);
                    $billedAmountExcl = round($priceExcl * $qty, 6);

                    // After trade discount (intermediate totals)
                    $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6); // TOTAL_TREAD_DISC_INCL_TAX (value after trade disc)
                    $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6); // TOTAL_TREAD_DISC_EXCL_TAX (value after trade disc)
                    // Final totals after cash discount
                    $totalDiscPriceIncl = round($discPriceIncl * $qty, 6); // TOTAL_CASH_DISC_INCL_TAX (value after cash disc)
                    $totalDiscPriceExcl = round($discPriceExcl * $qty, 6); // TOTAL_CASH_DISC_EXCL_TAX (value after cash disc)
                    // Discount amounts (NOT values)
                    $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);     // TOTAL_TREAD_DISC
                    $totalCashDiscAmountExcl = round($cashDiscPerUnitExcl * $qty, 6);      // TOTAL_CASH_DISC
                    $totalDiscAmountExcl = round($totalTreadDiscAmountExcl + $totalCashDiscAmountExcl, 6); // TOTAL_DISC_AMOUNT
                    // Discount amounts incl. tax (original - final)
                    $totalDiscAmountIncl = round($itemTotalIncl - $totalDiscPriceIncl, 6);  // TOTAL_DISC_AMOUNT_INCL_TAX
                    $totalDiscAmountExclCheck = round($itemTotalExcl - $totalDiscPriceExcl, 6);

                    // --- Fill dataitem to update row ---
                    $dataitem = array();
                    $dataitem["CASH_DISC_PERCENTAGE"] = $percentage;

                    // Per-unit prices after discounts
                    $dataitem["DISCOUNTED_PRICE"] = $discPriceExcl;
                    $dataitem["DISC_PRICE_EXCL_TAX"] = $discPriceExcl;
                    $dataitem["DISC_PRICE_INCL_TAX"] = $discPriceIncl;

                    // Per-unit discount amounts
                    $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
                    $dataitem["CASH_DISC_AMOUNT"] = $cashDiscPerUnitExcl;

                    // Per-unit taxes
                    $dataitem["TAX_AMOUNT"] = $taxPerUnit;
                    $dataitem["VAT_AMOUNT"] = $vatPerUnit;
                    $dataitem["CESS_AMOUNT"] = $cessPerUnit;

                    // Billed amounts (original price)
                    $dataitem["BILLED_AMOUNT"] = round($price * $qty, 6);
                    $dataitem["BILLED_AMOUNT_INCL_TAX"] = $billedAmountIncl;
                    $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $billedAmountExcl;

                    // Shipped amounts (after all discounts)
                    $dataitem["SHIPPED_AMOUNT"] = $totalDiscPriceExcl;
                    $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                    $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                    // Total discount amounts (excl)
                    $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
                    $dataitem["TOTAL_CASH_DISC"] = $totalCashDiscAmountExcl;
                    $dataitem["TOTAL_DISC_AMOUNT"] = $totalDiscAmountExcl;

                    // Intermediate totals after TRADE discount (matches JS)
                    $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
                    $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;

                    // Final totals after CASH discount (matches JS)
                    $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = $totalDiscPriceIncl;
                    $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = $totalDiscPriceExcl;

                    // Total taxes
                    $totalTaxAmount = round($taxPerUnit * $qty, 6);
                    $totalVatAmount = round($vatPerUnit * $qty, 6);
                    $totalCessAmount = round($cessPerUnit * $qty, 6);

                    $dataitem["TOTAL_TAX_AMOUNT"] = $totalTaxAmount;
                    $dataitem["TOTAL_VAT_AMOUNT"] = $totalVatAmount;
                    $dataitem["TOTAL_CESS_AMOUNT"] = $totalCessAmount;
                    $dataitem["TOTAL_GST_AMOUNT"] = $totalTaxAmount;
                    $dataitem["TOTAL_TAX"] = round($totalTaxAmount + $totalVatAmount + $totalCessAmount, 6);

                    // Final totals
                    $dataitem["TOTAL_AMOUNT"] = $totalDiscPriceIncl;
                    $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                    $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                    // Total discount amounts inclusive/exclusive (for reporting)
                    $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $totalDiscAmountExclCheck;  // or $totalDiscAmountExcl
                    $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $totalDiscAmountIncl;

                    // Profit (based on discounted price excl. tax)
                    $costExcl = (float) $item["COST_EXCL_TAX"];
                    $dataitem["PROFIT_AMOUNT"] = round(($discPriceExcl - $costExcl) * $qty, 6);

                    // Update timestamps
                    $dataitem["UPDATE_ON"] = time();
                    $dataitem["UPDATE_BY"] = $this->userId;

                    // Save line
                    $db_save = new DbCompanySave($this->database);
                    $success = $db_save->set_table(tableName::T_INV_VOUCHER)
                            ->set_columns($dataitem)
                            ->update(["ID" => $item["ID"]]);
                }

                // Update Voucher Master Data
                $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns($datax)
                        ->update(["ID" => $id]);

                // Recalculate master & ledgers
                $this->summary_update_purchase($id);
                $this->summary_ledgers_purchases($id);

                if ($success > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }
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
            $id = isset($data["ID"]) ? (int) $data["ID"] : 0;
            $totalDiscountAmount = isset($data["CASH_DISC_AMOUNT"]) ? floatval($data["CASH_DISC_AMOUNT"]) : 0.0; // TOTAL fixed cash discount (EXCL TAX)
            $CASH_DISC_PERCENTAGE = isset($data["CASH_DISC_PERCENTAGE"]) ? floatval($data["CASH_DISC_PERCENTAGE"]) : 0.0;
            unset($data["ID"]);

            if ($id > 0) {
                $db = new DbCompanyLoader($this->database);
                $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                // Load all active items of this invoice
                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                                ->where([
                                    "MASTER_ID" => $id,
                                    "MODULE_TYPE" => $this->module,
                                    "IS_ACTIVE" => 1
                                ])->fetchAll();

                if (!empty($itemlist)) {
                    $totalBaseValue = 0.0;
                    $baseMap = [];

                    foreach ($itemlist as $item) {
                        $qty = (float) $item["QNTY_BILLED"];
                        if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                            $qty = (float) $item["QNTY"];
                        }

                        $priceExcl = (float) $item["PRICE_EXCL_TAX"];
                        $treadPerc = (float) $item["TREAD_DISC_PERCENTAGE"];

                        $treadDiscPerUnitExcl = round($priceExcl * ($treadPerc / 100), 6);
                        $treadPriceExcl = round($priceExcl - $treadDiscPerUnitExcl, 6);

                        $baseValue = round($treadPriceExcl * $qty, 6);

                        $baseMap[$item["ID"]] = [
                            "qty" => $qty,
                            "treadPriceExcl" => $treadPriceExcl,
                            "treadDiscUnit" => $treadDiscPerUnitExcl,
                        ];
                        $totalBaseValue += $baseValue;
                    }

                    foreach ($itemlist as $item) {
                        $itemId = $item["ID"];

                        $qty = $baseMap[$itemId]["qty"];
                        $treadPriceExcl = $baseMap[$itemId]["treadPriceExcl"];
                        $treadDiscPerUnitExcl = $baseMap[$itemId]["treadDiscUnit"];

                        $price = (float) $item["PRICE"];
                        $priceIncl = (float) $item["PRICE_INCL_TAX"];
                        $priceExcl = (float) $item["PRICE_EXCL_TAX"];

                        $taxPerc = (float) $item["TAX_PERCENTAGE"];
                        $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
                        $cessPerc = (float) $item["CESS_PERCENTAGE"];
                        $costExcl = (float) $item["COST_EXCL_TAX"];

                        // --- Trade taxes (for totals) ---
                        $treadTaxPerUnit = round($treadPriceExcl * ($taxPerc / 100), 6);
                        $treadVatPerUnit = round($treadPriceExcl * ($vatPerc / 100), 6);
                        $treadCessPerUnit = round($treadPriceExcl * ($cessPerc / 100), 6);
                        $treadPriceIncl = round(
                                $treadPriceExcl + $treadTaxPerUnit + $treadVatPerUnit + $treadCessPerUnit, 6
                        );

                        // --- Proportional allocation of TOTAL cash discount (EXCL TAX) ---
                        $itemBaseTotal = round($treadPriceExcl * $qty, 6);
                        $allocatedDiscTotalEx = ($totalBaseValue > 0.0) ? ($itemBaseTotal / $totalBaseValue) * $totalDiscountAmount : 0.0;
                        $allocatedDiscTotalEx = round($allocatedDiscTotalEx, 6);

                        // per-unit CASH discount EXCL TAX
                        $cashDiscPerUnitExcl = ($qty > 0.0) ? round($allocatedDiscTotalEx / $qty, 6) : 0.0;

                        // cash discount % relative to trade price (for info)
                        $cashDiscPercentage = ($treadPriceExcl > 0.0) ? round(($cashDiscPerUnitExcl / $treadPriceExcl) * 100, 6) : 0.0;

                        // --- Final discounted price per unit (EXCL TAX) ---
                        $discPriceExcl = round($treadPriceExcl - $cashDiscPerUnitExcl, 6);

                        // --- Tax on discounted price (per unit) ---
                        $taxPerUnit = round($discPriceExcl * ($taxPerc / 100), 6);
                        $vatPerUnit = round($discPriceExcl * ($vatPerc / 100), 6);
                        $cessPerUnit = round($discPriceExcl * ($cessPerc / 100), 6);

                        $discPriceIncl = round(
                                $discPriceExcl + $taxPerUnit + $vatPerUnit + $cessPerUnit, 6
                        );

                        // --- Item totals (original invoice amounts) ---
                        $billedAmountIncl = round($priceIncl * $qty, 6);
                        $billedAmountExcl = round($priceExcl * $qty, 6);

                        // --- After TRADE discount (stage totals) ---
                        $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6);
                        $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6);

                        // --- Final totals after CASH discount ---
                        $totalDiscPriceIncl = round($discPriceIncl * $qty, 6);
                        $totalDiscPriceExcl = round($discPriceExcl * $qty, 6);

                        // --- Discount amounts excl tax (per totals) ---
                        $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);
                        $totalCashDiscAmountExcl = round($cashDiscPerUnitExcl * $qty, 6);
                        $totalDiscAmountExcl = round(
                                $totalTreadDiscAmountExcl + $totalCashDiscAmountExcl, 6
                        );

                        // --- Discount amounts incl tax (original - final totals) ---
                        $itemTotalIncl = $billedAmountIncl;
                        $itemTotalExcl = $billedAmountExcl;

                        $totalDiscAmountIncl = round($itemTotalIncl - $totalDiscPriceIncl, 6);
                        $totalDiscAmountExclCheck = round($itemTotalExcl - $totalDiscPriceExcl, 6);

                        // --- Total taxes (after discount) ---
                        $totalTaxAmount = round($taxPerUnit * $qty, 6);
                        $totalVatAmount = round($vatPerUnit * $qty, 6);
                        $totalCessAmount = round($cessPerUnit * $qty, 6);

                        // --- Fill dataitem (same structure as update_discount_p) ---
                        $dataitem = [];

                        // Percent (per line; we also store master-level % separately)
                        $dataitem["CASH_DISC_PERCENTAGE"] = $cashDiscPercentage;

                        // Per-unit prices after discounts
                        $dataitem["DISCOUNTED_PRICE"] = $discPriceExcl;
                        $dataitem["DISC_PRICE_EXCL_TAX"] = $discPriceExcl;
                        $dataitem["DISC_PRICE_INCL_TAX"] = $discPriceIncl;

                        // Per-unit discount amounts
                        $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
                        $dataitem["CASH_DISC_AMOUNT"] = $cashDiscPerUnitExcl;

                        // Per-unit taxes
                        $dataitem["TAX_AMOUNT"] = $taxPerUnit;
                        $dataitem["VAT_AMOUNT"] = $vatPerUnit;
                        $dataitem["CESS_AMOUNT"] = $cessPerUnit;

                        // Billed amounts (original price)
                        $dataitem["BILLED_AMOUNT"] = round($price * $qty, 6);
                        $dataitem["BILLED_AMOUNT_INCL_TAX"] = $billedAmountIncl;
                        $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $billedAmountExcl;

                        // Shipped amounts (after all discounts)
                        $dataitem["SHIPPED_AMOUNT"] = $totalDiscPriceExcl;
                        $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total discount amounts (EXCL TAX)
                        $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
                        $dataitem["TOTAL_CASH_DISC"] = $totalCashDiscAmountExcl;
                        $dataitem["TOTAL_DISC_AMOUNT"] = $totalDiscAmountExcl;

                        // Intermediate totals after TRADE discount
                        $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
                        $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;

                        // Final totals after CASH discount
                        $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total taxes
                        $dataitem["TOTAL_TAX_AMOUNT"] = $totalTaxAmount;
                        $dataitem["TOTAL_VAT_AMOUNT"] = $totalVatAmount;
                        $dataitem["TOTAL_CESS_AMOUNT"] = $totalCessAmount;
                        $dataitem["TOTAL_GST_AMOUNT"] = $totalTaxAmount;
                        $dataitem["TOTAL_TAX"] = round(
                                $totalTaxAmount + $totalVatAmount + $totalCessAmount, 6
                        );

                        // Final totals
                        $dataitem["TOTAL_AMOUNT"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total discount amounts inclusive/exclusive
                        $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $totalDiscAmountExclCheck;
                        $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $totalDiscAmountIncl;

                        // Profit (based on discounted price excl. tax)
                        $dataitem["PROFIT_AMOUNT"] = round(($discPriceExcl - $costExcl) * $qty, 6);

                        // Audit
                        $dataitem["UPDATE_ON"] = time();
                        $dataitem["UPDATE_BY"] = $this->userId;

                        // Save
                        $db_save = new DbCompanySave($this->database);
                        $success = $db_save->set_table(tableName::T_INV_VOUCHER)
                                ->set_columns($dataitem)
                                ->update(["ID" => $itemId]);
                    }

                    // -------------------------------------------------
                    // 3) Update Master: store TOTAL amount + given %
                    // -------------------------------------------------
                    $masterUpdate = [
                        "CASH_DISC_PERCENTAGE" => $CASH_DISC_PERCENTAGE,
                        "CASH_DISC_AMOUNT" => $totalDiscountAmount,
                        "UPDATE_ON" => time(),
                        "UPDATE_BY" => $this->userId
                    ];
                    $db_master = new DbCompanySave($this->database);
                    $db_master->set_table(tableName::T_INV_VOUCHER_MASTER)
                            ->set_columns($masterUpdate)
                            ->update(["ID" => $id]);

                    // 4) Recalculate summaries and ledgers
                    $this->summary_update_purchase($id);
                    $this->summary_ledgers_purchases($id);

                    $updated = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $updated;
                }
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
        if (empty($arr)) {
            $arr = $_POST;
        }

        if ($isAuth) {
            try {
                if (class_exists('TableMigrator') && class_exists('TableColumns')) {
                    $tableMigrator = new TableMigrator($this->database);
                    $tableMigrator->syncColumns(tableName::T_INV_VOUCHER_MASTER, TableColumns::invVoucherMasterColumns);
                }
            } catch (Exception $e) {
                // Ignore migration errors
            }

            if (class_exists('TableColumns') && !empty(TableColumns::invVoucherMasterColumns)) {
                $validColumns = array_keys(TableColumns::invVoucherMasterColumns);
                $filteredArr = array();
                if (is_array($arr)) {
                    foreach ($arr as $key => $val) {
                        if (in_array($key, $validColumns)) {
                            $filteredArr[$key] = $val;
                        }
                    }
                }
                $arr = $filteredArr;
            }

            if (!empty($arr)) {
                $db2 = new DbCompanySave($this->database);
                $success = $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns($arr)
                        ->update(["ID" => $id]);

                if ($success > 0 || $success === 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }
            } else {
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                $response["SUCCESS"] = 1;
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

    /**
     * Finalize Smart Purchase Import from Verified Review Screen
     */
    public function finalize_smart_import() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid() ? $auth->getUid() : 1;
        $this->userId = $this->create_by;

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $rawPost = file_get_contents("php://input");
        $data = json_decode($rawPost, true);

        if (!$data || !is_array($data) || !isset($data["ITEMS"]) || !is_array($data["ITEMS"]) || count($data["ITEMS"]) === 0) {
            $response["MESSAGE"] = "INVALID_PAYLOAD_OR_EMPTY_ITEMS";
            echo json_encode($response);
            return;
        }

        // Validate that every invoice item is matched to an ERP product
        foreach ($data["ITEMS"] as $line) {
            $lineItemId = isset($line["ITEM_ID"]) ? intval($line["ITEM_ID"]) : 0;
            if ($lineItemId <= 0) {
                $itemName = isset($line["ITEM_NAME"]) && trim($line["ITEM_NAME"]) !== "" ? trim($line["ITEM_NAME"]) : "Item";
                $response["MESSAGE"] = "Final submission not allowed: All invoice items must be matched to an ERP product. Unmatched item: " . $itemName;
                echo json_encode($response);
                return;
            }
        }

        $docId = isset($data["DOCUMENT_ID"]) ? intval($data["DOCUMENT_ID"]) : 0;
        $supplierId = isset($data["SUPPLIER_ID"]) ? intval($data["SUPPLIER_ID"]) : 0;
        $supplierName = isset($data["SUPPLIER_NAME"]) ? trim($data["SUPPLIER_NAME"]) : "";
        $supplierGstin = isset($data["SUPPLIER_GSTIN"]) ? strtoupper(trim($data["SUPPLIER_GSTIN"])) : "";
        $supplierPhone = isset($data["SUPPLIER_PHONE"]) ? trim($data["SUPPLIER_PHONE"]) : "";
        $supplierState = isset($data["SUPPLIER_STATE"]) ? trim($data["SUPPLIER_STATE"]) : "";
        $supplierAddress = isset($data["SUPPLIER_ADDRESS"]) ? trim($data["SUPPLIER_ADDRESS"]) : "";
        $invoiceNumber = isset($data["INVOICE_NUMBER"]) ? trim($data["INVOICE_NUMBER"]) : "";
        $invoiceDate = isset($data["INVOICE_DATE"]) ? trim($data["INVOICE_DATE"]) : date('Y-m-d');
        $godownId = settings::resolveGodownId(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
        $taxType = isset($data["TAX_TYPE"]) ? strtoupper(trim($data["TAX_TYPE"])) : "GST";
        $extraCharge = isset($data["EXTRA_CHARGE"]) ? floatval($data["EXTRA_CHARGE"]) : 0;
        $roundOff = isset($data["ROUND_OFF"]) ? floatval($data["ROUND_OFF"]) : 0;
        $discountAmount = isset($data["DISCOUNT_AMOUNT"]) ? floatval($data["DISCOUNT_AMOUNT"]) : 0;
        $submittedGrandTotal = isset($data["GRAND_TOTAL"]) ? floatval($data["GRAND_TOTAL"]) : 0;
        $fy = $auth->getFy() ? $auth->getFy() : date('Y');

        $dbLoader = new DbCompanyLoader($this->database);
        $dbSave = new DbCompanySave($this->database);
        $resolver = new AiEntityResolver($this->database);

        $pdo = $dbSave->pdo();
        if ($pdo && method_exists($pdo, 'beginTransaction')) {
            try {
                $pdo->beginTransaction();
            } catch (Exception $e) {
            }
        }

        try {
            // 1. Resolve or Create Supplier Ledger
            if ($supplierId <= 0) {
                if ($supplierGstin !== "") {
                    $existingLedger = $dbLoader->select(["*"], "LEDGER_MASTER")->filter("GSTN = ?", [$supplierGstin])->fetchRow();
                    if ($existingLedger && isset($existingLedger["ID"])) {
                        $supplierId = intval($existingLedger["ID"]);
                        $supplierName = $existingLedger["LEDGER_NAME"];
                    }
                }
                if ($supplierId <= 0 && $supplierName !== "") {
                    $existingLedger = $dbLoader->select(["*"], "LEDGER_MASTER")->filter("LEDGER_NAME = ?", [$supplierName])->fetchRow();
                    if ($existingLedger && isset($existingLedger["ID"])) {
                        $supplierId = intval($existingLedger["ID"]);
                    }
                }
                if ($supplierId <= 0 && $supplierName !== "") {
                    $newLedger = [
                        "LEDGER_NAME" => $supplierName,
                        "PARENT_GROUP_ID" => 4,
                        "CHILD_GROUP_ID" => 25,
                        "NATURE" => "LIABILITY",
                        "OPENING_BALANCE" => 0,
                        "GSTN" => $supplierGstin,
                        "PHONE_NO" => $supplierPhone,
                        "STATE" => $supplierState,
                        "ADDRESS" => $supplierAddress,
                        "CREATE_ON" => time(),
                        "CREATE_BY" => $this->create_by,
                        "IS_ACTIVE" => 1
                    ];
                    $supplierId = $dbSave->set_table("LEDGER_MASTER")->set_columns($newLedger)->insert();
                }
            }

            if ($supplierId <= 0) {
                $supplierId = 1;
                $supplierName = "CASH SUPPLIER";
            }

            // Fetch supplier details for GST state checking
            $ledgerRow = $dbLoader->select(["*"], "VIEW_LEDGER_LIST")->where(["ID" => $supplierId])->fetchRow();
            if ($ledgerRow) {
                $supplierName = $ledgerRow["LEDGER_NAME"];
                $supplierGstin = !empty($ledgerRow["GSTN"]) ? $ledgerRow["GSTN"] : $supplierGstin;
                $supplierPhone = !empty($ledgerRow["PHONE_NO"]) ? $ledgerRow["PHONE_NO"] : $supplierPhone;

                $buyerState = isset($ledgerRow["STATE_CODE"]) ? trim($ledgerRow["STATE_CODE"]) : "";
                $sellerState = trim((string)system_settings::getSetting(system_settings::STATE_CODE));
                if (strlen($buyerState) === 2 && strlen($sellerState) === 2 && $buyerState !== $sellerState) {
                    $taxType = "IGST";
                }
            }
            $this->tax_type = $taxType;

            // 2. Determine Next Serial Number
            $lastVoucher = $dbLoader->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["FYEAR" => $fy, "VCH_TYPE" => $this->module])
                                    ->fetchRow();
            $slNo = (isset($lastVoucher["SL_NO"]) && $lastVoucher["SL_NO"] > 0) ? intval($lastVoucher["SL_NO"]) + 1 : 1;
            $vchNo = $fy . "/" . $slNo;

            // Longdate parsing
            $longDate = time();
            if (!empty($invoiceDate)) {
                $ts = strtotime($invoiceDate);
                if ($ts !== false) {
                    $longDate = $ts;
                }
            }

            // 3. Create Voucher Master
            $masterData = [
                "FYEAR" => $fy,
                "VCH_TYPE" => voucherNames::PURCHASE,
                "VCH_GROUP" => voucherGroup::PURCHASE,
                "SL_NO" => $slNo,
                "CATEGORY" => voucherNames::PURCHASE,
                "VCH_NO" => $vchNo,
                "BILL_NO" => $invoiceNumber,
                "BILL_DATE" => $invoiceDate,
                "LONGDATE" => $longDate,
                "LEDGER_NAME" => $supplierName,
                "LEDGER_ID" => $supplierId,
                "GODOWN_ID" => $godownId,
                "BUYER_GSTN" => $supplierGstin,
                "BUYER_NAME" => $supplierName,
                "BUYER_PHONE_NO" => $supplierPhone,
                "TAX_NAME" => $taxType,
                "CASH_DISC_AMOUNT" => $discountAmount,
                "TOTAL_DISC_AMOUNT" => $discountAmount,
                "EXTRA_CHARGE" => $extraCharge,
                "ROUND_OFF" => $roundOff,
                "GRAND_TOTAL" => $submittedGrandTotal,
                "NOTES" => json_encode([
                    "SUPPLIER_INVOICE_NO" => $invoiceNumber,
                    "SUPPLIER_INVOICE_DATE" => $invoiceDate,
                    "DOCUMENT_ID" => $docId,
                    "SOURCE" => "SMART_PURCHASE_IMPORT"
                ]),
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->create_by,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->create_by,
                "IS_ACTIVE" => 1
            ];

            $masterId = $dbSave->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterData)->insert();
            if (!($masterId > 0)) {
                if ($pdo && method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $response["MESSAGE"] = "FAILED_TO_CREATE_PURCHASE_MASTER";
                echo json_encode($response);
                return;
            }

            // 4. Process Line Items
            $itemsProcessed = 0;
            foreach ($data["ITEMS"] as $line) {
                if (!is_array($line)) continue;

                $rawName = isset($line["RAW_NAME"]) ? trim($line["RAW_NAME"]) : (isset($line["ITEM_NAME"]) ? trim($line["ITEM_NAME"]) : "Item");
                $itemName = isset($line["ITEM_NAME"]) && trim($line["ITEM_NAME"]) !== "" ? trim($line["ITEM_NAME"]) : $rawName;
                $itemId = isset($line["ITEM_ID"]) ? intval($line["ITEM_ID"]) : 0;
                $hsnCode = isset($line["HSN_CODE"]) ? trim($line["HSN_CODE"]) : "";
                $batchNo = isset($line["BATCH_NO"]) ? trim($line["BATCH_NO"]) : "";
                $expiryDate = isset($line["EXPIRY_DATE"]) ? trim($line["EXPIRY_DATE"]) : "";
                $unit = isset($line["ITEM_UNIT"]) && !empty($line["ITEM_UNIT"]) ? strtoupper(trim($line["ITEM_UNIT"])) : "NOS";
                $qty = isset($line["QUANTITY"]) ? floatval($line["QUANTITY"]) : 1;
                $freeQty = isset($line["FREE_QUANTITY"]) ? floatval($line["FREE_QUANTITY"]) : 0;
                $totalQty = $qty + $freeQty;
                $unitPrice = isset($line["UNIT_PRICE"]) ? floatval($line["UNIT_PRICE"]) : 0;
                $mrp = isset($line["MRP"]) ? floatval($line["MRP"]) : $unitPrice;
                $discPct = isset($line["DISCOUNT_PERCENT"]) ? floatval($line["DISCOUNT_PERCENT"]) : 0;
                $discAmt = isset($line["DISCOUNT_AMOUNT_PER_ITEM"]) ? floatval($line["DISCOUNT_AMOUNT_PER_ITEM"]) : 0;
                if ($discAmt == 0 && $discPct > 0) {
                    $discAmt = round(($qty * $unitPrice) * $discPct / 100, 2);
                }
                $taxRate = isset($line["TAX_RATE_PERCENT"]) ? floatval($line["TAX_RATE_PERCENT"]) : 0;
                $taxableAmt = isset($line["TAXABLE_AMOUNT"]) ? floatval($line["TAXABLE_AMOUNT"]) : round($qty * $unitPrice, 2);
                $taxAmt = isset($line["TAX_AMOUNT"]) ? floatval($line["TAX_AMOUNT"]) : round($taxableAmt * $taxRate / 100, 2);
                $totalAmt = isset($line["TOTAL_AMOUNT"]) ? floatval($line["TOTAL_AMOUNT"]) : round($taxableAmt + $taxAmt, 2);

                // Create new inventory item if marked new or itemId <= 0
                if ($itemId <= 0) {
                    // Check if existing item matches by exact name
                    $existingItem = $dbLoader->select(["*"], "INVENTORY_MASTER")->filter("ITEM_NAME = ?", [$itemName])->fetchRow();
                    if ($existingItem && isset($existingItem["ID"])) {
                        $itemId = intval($existingItem["ID"]);
                    } else {
                        $newItemData = [
                            "ITEM_CODE" => isset($line["ITEM_CODE"]) ? trim($line["ITEM_CODE"]) : "",
                            "ITEM_NAME" => $itemName,
                            "HSN_CODE" => $hsnCode,
                            "UNIT" => $unit,
                            "ALT_UNIT" => $unit,
                            "UNIT_CONVERSION" => 1,
                            "UNIT_DECIMAL_SCALE" => 2,
                            "UNIT_IS_SIMPLE" => 1,
                            "AI_CREATED" => 1,
                            "CREATE_ON" => time(),
                            "CREATE_BY" => $this->create_by,
                            "IS_ACTIVE" => 1
                        ];
                        $itemId = $dbSave->set_table(tableName::T_INVENTORY_MASTER)->set_columns($newItemData)->insert();
                    }
                }

                // Save vendor mapping for self-learning
                if ($supplierId > 0 && !empty($rawName) && $itemId > 0) {
                    $resolver->saveVendorItemMapping($supplierId, $rawName, $itemId, $hsnCode);
                }

                // Ensure Pricing / Stock record exists
                $pricingRow = $dbLoader->select(["*"], tableName::T_INVENTORY_STOCK_PRICE)
                                       ->filter("INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = 1", [$itemId, $godownId])
                                       ->fetchRow();

                $pricingId = 0;
                if ($pricingRow && isset($pricingRow["ID"])) {
                    $pricingId = intval($pricingRow["ID"]);
                } else {
                    $priceData = [
                        "INV_ID" => $itemId,
                        "GODOWN_ID" => $godownId,
                        "TAX_PERCENTAGE" => $taxRate,
                        "GST_PERCENTAGE" => $taxRate,
                        "MRP" => $mrp,
                        "MRP_SU" => $mrp,
                        "COST_WITH_TAX" => round($unitPrice * (1 + $taxRate / 100), 2),
                        "COST_WITH_TAX_SU" => round($unitPrice * (1 + $taxRate / 100), 2),
                        "COST_WITHOUT_TAX" => $unitPrice,
                        "COST_WITHOUT_TAX_SU" => $unitPrice,
                        "PRICE_WITH_TAX" => round($unitPrice * (1 + $taxRate / 100), 2),
                        "PRICE_WITH_TAX_SU" => round($unitPrice * (1 + $taxRate / 100), 2),
                        "PRICE_WITHOUT_TAX" => $unitPrice,
                        "PRICE_WITHOUT_TAX_SU" => $unitPrice,
                        "OPENING_STOCK" => 0,
                        "CLOSING_STOCK" => 0,
                        "CREATE_ON" => time(),
                        "CREATE_BY" => $this->create_by,
                        "IS_ACTIVE" => 1
                    ];
                    $pricingId = $dbSave->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($priceData)->insert();
                }

                // Insert into INV_VOUCHER_ITEM
                $halfTax = round($taxAmt / 2, 2);
                $itemVoucher = [
                    "MASTER_ID" => $masterId,
                    "MODULE_TYPE" => voucherNames::PURCHASE,
                    "MODULE_ID" => $masterId,
                    "LONGDATE" => $longDate,
                    "LEDGER_ID" => $supplierId,
                    "LEDGER_ID_AC" => 23,
                    "LEDGER_NAME" => $supplierName,
                    "VCH_TYPE" => "PURCHASE",
                    "VCH_NO" => $vchNo,
                    "VOUCHER_GROUP" => 0,
                    "CATEGORY" => "PURCHASE",
                    "ITEM_CURRENCY" => Session::getItem_Currency(),
                    "CONVERSION_RATE" => Session::getCurrency_Conversion(),
                    "FYEAR" => $fy,
                    "ITEM_ID" => $itemId,
                    "PRICING_ID" => $pricingId,
                    "ITEM_NAME" => $itemName,
                    "HSN_CODE" => $hsnCode,
                    "PARTICULARS" => "PURCHASE: " . $vchNo . " - " . $itemName . (!empty($batchNo) ? " (B:" . $batchNo . ")" : ""),
                    "QNTY_BILLED" => $qty,
                    "QNTY" => $qty,
                    "QNTY_CAL" => $qty,
                    "QNTY_SHIPPED" => $totalQty,
                    "QNTY_UNBILLED" => $freeQty,
                    "QNTY_UNIT" => $unit,
                    "UNIT" => $unit,
                    "IO_TYPE" => "IN",
                    "QNTY_STR_BILLED" => strval($qty),
                    "QNTY_STR_SHIPPED" => strval($totalQty),
                    "QNTY_STR_UNBILLED" => strval($freeQty),
                    "MRP" => $mrp,
                    "PRICE" => $unitPrice,
                    "PRICE_EXCL_TAX" => $unitPrice,
                    "PRICE_INCL_TAX" => round($unitPrice * (1 + $taxRate / 100), 2),
                    "BASE_PRICE_BEFORE_ALL_DISCOUNT" => $unitPrice,
                    "TREAD_DISC_PERCENTAGE" => $discPct,
                    "TREAD_DISC_AMOUNT" => $discAmt,
                    "TAX_PERCENTAGE" => $taxRate,
                    "GST_PERCENTAGE" => $taxRate,
                    "TAX_NAME" => $taxType,
                    "TAX_AMOUNT" => $taxAmt,
                    "TOTAL_TAX_AMOUNT" => $taxAmt,
                    "TOTAL_GST_AMOUNT" => $taxAmt,
                    "TOTAL_TAX" => $taxAmt,
                    "CGST_AMOUNT" => ($taxType === "IGST") ? 0 : $halfTax,
                    "SGST_AMOUNT" => ($taxType === "IGST") ? 0 : $halfTax,
                    "IGST_AMOUNT" => ($taxType === "IGST") ? $taxAmt : 0,
                    "TOTAL_CGST_VALUE" => ($taxType === "IGST") ? 0 : $halfTax,
                    "TOTAL_SGST_VALUE" => ($taxType === "IGST") ? 0 : $halfTax,
                    "TOTAL_IGST_VALUE" => ($taxType === "IGST") ? $taxAmt : 0,
                    "BILLED_AMOUNT" => $totalAmt,
                    "BILLED_AMOUNT_EXCL_TAX" => $taxableAmt,
                    "BILLED_AMOUNT_INCL_TAX" => $totalAmt,
                    "ITEM_TOTAL" => $totalAmt,
                    "ITEM_TOTAL_EXCL_TAX" => $taxableAmt,
                    "ITEM_TOTAL_INCL_TAX" => $totalAmt,
                    "TOTAL_AMOUNT" => $totalAmt,
                    "TOTAL_AMOUNT_EXCL_TAX" => $taxableAmt,
                    "TOTAL_AMOUNT_INCL_TAX" => $totalAmt,
                    "COST" => $unitPrice,
                    "COST_EXCL_TAX" => $unitPrice,
                    "COST_TOTAL" => $taxableAmt,
                    "COST_TOTAL_EXCL_TAX" => $taxableAmt,
                    "COST_TOTAL_INCL_TAX" => $totalAmt,
                    "DEBIT" => $taxableAmt,
                    "CREDIT" => 0,
                    "CRDR" => "Dr",
                    "BALANCE" => $taxableAmt,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => $this->create_by,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->create_by,
                    "IS_ACTIVE" => 1
                ];

                $itemInsert = $dbSave->set_table(tableName::T_INV_VOUCHER)->set_columns($itemVoucher)->insert();
                if ($itemInsert > 0) {
                    $itemsProcessed++;

                    // Update stock in INVENTORY_STOCK_PRICE
                    if ($pricingId > 0 && $totalQty > 0) {
                        $stockCheck = $dbLoader->select(["*"], tableName::T_INVENTORY_STOCK_PRICE)->where(["ID" => $pricingId])->fetchRow();
                        if ($stockCheck) {
                            $updStock = [
                                "INWARD_STOCK" => floatval($stockCheck["INWARD_STOCK"]) + $totalQty,
                                "CLOSING_STOCK" => floatval($stockCheck["CLOSING_STOCK"]) + $totalQty,
                                "OUTWARD_VALUE" => (floatval($stockCheck["INWARD_STOCK"]) + $totalQty) * floatval($stockCheck["PRICE_WITHOUT_TAX_SU"]),
                                "CLOSING_VALUE" => (floatval($stockCheck["CLOSING_STOCK"]) + $totalQty) * floatval($stockCheck["COST_WITHOUT_TAX_SU"])
                            ];
                            $dbSave->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($updStock)->update(["ID" => $pricingId]);
                        }
                    }
                }
            }

            // 5. Update Master Voucher Totals and Accounting Ledger Postings
            $this->summary_update_purchase($masterId);

            // Re-apply bill-level discount, extra charges, round-off and reconciled grand total to master
            $currentMaster = $dbLoader->select(["TAXABLE_VALUE", "TAX_AMOUNT"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $masterId])->fetchRow();
            $taxableVal = $currentMaster ? floatval($currentMaster["TAXABLE_VALUE"]) : 0;
            $taxVal = $currentMaster ? floatval($currentMaster["TAX_AMOUNT"]) : 0;

            $calcGrandTotal = ($submittedGrandTotal != 0) ? $submittedGrandTotal : round($taxableVal + $taxVal + $extraCharge - $discountAmount + $roundOff, 2);

            $reconcileMasterData = [
                "CASH_DISC_AMOUNT" => $discountAmount,
                "TOTAL_DISC_AMOUNT" => $discountAmount,
                "EXTRA_CHARGE" => $extraCharge,
                "ROUND_OFF" => $roundOff,
                "GRAND_TOTAL" => $calcGrandTotal,
                "TOTAL_AMOUNT" => round($taxableVal + $taxVal, 2)
            ];
            $dbSave->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($reconcileMasterData)->update(["ID" => $masterId]);

            $this->summary_ledgers_purchases($masterId);

            // 6. Update Document Status to COMPLETED
            if ($docId > 0) {
                $dbSave->set_table("DOCUMENTS")->set_columns([
                    "MASTER_ID" => $masterId,
                    "PROCESSING_STATUS" => "COMPLETED",
                    "LAST_UPDATED" => time()
                ])->update(["ID" => $docId]);
            }

            // Commit atomic transaction
            if ($pdo && method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
                $pdo->commit();
            }

            $finalMaster = $dbLoader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $masterId])->fetchRow();

            $response["SUCCESS"] = $masterId;
            $response["MESSAGE"] = "PURCHASE_POSTED_SUCCESSFULLY";
            $response["VCH_NO"] = $vchNo;
            $response["RS"] = $finalMaster;
            $response["ITEMS_COUNT"] = $itemsProcessed;

            echo json_encode($response);
        } catch (Exception $e) {
            if ($pdo && method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["SUCCESS"] = 0;
            $response["MESSAGE"] = "TRANSACTION_ROLLBACK: " . $e->getMessage();
            echo json_encode($response);
        }
    }

}
