<?php

class product extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function create() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            //AccessGuard::requireModule(Module::INVENTORY);
            //AccessGuard::requireTableLimit(Entitlement::LIMIT_PRODUCTS_TOTAL, tableName::T_INVENTORY_MASTER);

            $data = filter_input_array(INPUT_POST);
            $inv_id = $this->create_product($data);
            $price_id = $this->create_price($inv_id, $data);

            if ($inv_id > 0 && $price_id > 0) {
                $db = new DbCompanyLoader($this->database);
                $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                        ->where(["ID" => $price_id])
                        ->fetchRow();
                if ($row) {
                    $response["SUCCESS"] = $row["ID"];
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $row;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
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
        $inv_master["CREATE_BY"] = $this->userId;


        $db = new DbCompanySave($this->database);
        $save = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($inv_master)->insert();
        return $save;
    }

    private function create_price($inv_id, $data) {
        $inv_price = [];
        $inv_price["INV_ID"] = $inv_id;
        $inv_price["GODOWN_ID"] = settings::resolveGodownId(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
        $inv_price["TAX_CLASS"] = $data["TAX_CLASS"];
        $inv_price["TAX_TYPE"] = $data["TAX_TYPE"];
        $inv_price["TAX_PERCENTAGE"] = $data["TAX_PERCENTAGE"];
        $inv_price["CESS_PERCENTAGE"] = $data["CESS_PERCENTAGE"];
        $inv_price["MRP_SU"] = $data["MRP"];
        $inv_price["MRP"] = $data["UNIT_CONVERSION"] == 1 ? $data["MRP"] : $data["MRP"] * $data["UNIT_CONVERSION"];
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

    public function quick_create_product() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            echo json_encode(array("SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED", "RS" => array()));
            return;
        }

        //AccessGuard::requireModule(Module::INVENTORY);
        //AccessGuard::requireTableLimit(Entitlement::LIMIT_PRODUCTS_TOTAL, tableName::T_INVENTORY_MASTER);
        $arr = filter_input_array(INPUT_POST);
        $isDish = isset($arr["RMS_ADD_DISH"]) && intval($arr["RMS_ADD_DISH"]) === 1;
        $response = $isDish ? $this->create_menu_master_dish($arr) : $this->insert_quick_product($arr);
        echo json_encode($response);
    }

    private function create_menu_master_dish($arr) {
        try {
            $pdo = (new DbCompanyLoader($this->database))->pdo();
            return RmsTransaction::runResponse($pdo, function ($pdo) use ($arr) {
                $requestedMenuId = isset($arr["RMS_MENU_ID"]) ? intval($arr["RMS_MENU_ID"]) : 0;
                if ($requestedMenuId > 0 && !RmsAuthorization::canManage() && RmsMenuService::isManagementEnabled($this->database)) {
                    return array("SUCCESS" => 0, "MASSAGE" => "PERMISSION_DENIED", "MESSAGE" => "PERMISSION_DENIED", "RS" => array());
                }

                $menu = RmsMenuService::resolveDishMenu($this->database, $requestedMenuId);
                DbCompanySave::setStrictWritePdo($pdo);
                try {
                    $response = $this->insert_quick_product($arr, true);
                    if (intval($response["SUCCESS"]) > 0) {
                        $menuId = $menu ? intval($menu["ID"]) : 0;
                        if ($menuId > 0) {
                            RmsMenuService::attachDish($this->database, $this->userId, $menuId, intval($response["SUCCESS"]));
                        }
                        $response["MENU_ID"] = $menuId;
                    }
                    return $response;
                } finally {
                    DbCompanySave::setStrictWritePdo(null);
                }
            });
        } catch (Exception $exception) {
            return $this->menu_master_dish_failure($exception);
        } catch (Throwable $exception) {
            return $this->menu_master_dish_failure($exception);
        }
    }

    private function menu_master_dish_failure($exception) {
        $known = array("MENU_NOT_ACTIVE", "MENU_NOT_FOUND", "MENU_NOT_CONFIGURED", "RMS_MIGRATION_REQUIRED", "MENU_ITEM_SAVE_FAILED");
        $message = $exception->getMessage();
        if (!in_array($message, $known, true)) {
            error_log("RMS Menu Master dish save failed: " . $message);
            $message = "DISH_SAVE_FAILED";
        }
        return array("SUCCESS" => 0, "MASSAGE" => $message, "MESSAGE" => $message, "RS" => array());
    }

    private function insert_quick_product($arr, $isDish = false) {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());

        $item_master = array();
        $item_master["ITEM_CODE"] = $arr["ITEM_CODE"];
        $item_master["SHORT_CODE"] = $arr["SHORT_CODE"];
        $item_master["ITEM_NAME"] = $arr["ITEM_NAME"];
        $item_master["GROUP_ID"] = (isset($arr["GROUP_ID"]) && $arr["GROUP_ID"] !== "") ? $arr["GROUP_ID"] : 1;
        $item_master["GROUP_NAME"] = $arr["GROUP_NAME"];
        $item_master["CATEGORY_ID"] = (isset($arr["CATEGORY_ID"]) && $arr["CATEGORY_ID"] !== "") ? $arr["CATEGORY_ID"] : 2;
        $item_master["CATEGORY_NAME"] = $arr["CATEGORY_NAME"];
        $item_master["BRAND_ID"] = (isset($arr["BRAND_ID"]) && $arr["BRAND_ID"] !== "") ? $arr["BRAND_ID"] : 1;
        $item_master["BRAND_NAME"] = $arr["BRAND_NAME"];
        $item_master["HSN_CODE"] = $arr["HSN_CODE"];
        $item_master["PACKING"] = (isset($arr["PACKING"]) && $arr["PACKING"] !== "") ? $arr["PACKING"] : 0;
        $item_master["PACKING_UNIT"] = isset($arr["PACKING_UNIT"]) ? $arr["PACKING_UNIT"] : "";
        $item_master["DESCRIPTION"] = isset($arr["DESCRIPTION"]) ? $arr["DESCRIPTION"] : "";
        $item_master["RACK_NO"] = isset($arr["RACK_NO"]) ? $arr["RACK_NO"] : "";
        $item_master["SELF_NO"] = isset($arr["SELF_NO"]) ? $arr["SELF_NO"] : "";
        if (isset($arr["MNF_ID"]) && $arr["MNF_ID"] !== "") {
            $item_master["MNF_ID"] = $arr["MNF_ID"];
            $item_master["MNF_NAME"] = $arr["MNF_NAME"];
        }
        $item_master["UNIT"] = $arr["UNIT"];
        $item_master["ALT_UNIT"] = isset($arr["ALT_UNIT"]) ? $arr["ALT_UNIT"] : $arr["UNIT"];
        $item_master["UNIT_CONVERSION"] = (isset($arr["UNIT_CONVERSION"]) && $arr["UNIT_CONVERSION"] !== "") ? $arr["UNIT_CONVERSION"] : 1;
        $item_master["CREATE_ON"] = Dates::get_current_millis();
        $item_master["CREATE_BY"] = $this->userId;

        $db = new DbCompanySave($this->database);
        $sv = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($item_master)->insert();

        if ($sv > 0) {
            $price_master = array();
            $price_master["INV_ID"] = $sv;
            $price_master["GODOWN_ID"] = settings::resolveGodownId(isset($arr["GODOWN_ID"]) ? $arr["GODOWN_ID"] : 0);
            $price_master["TAX_CLASS"] = $arr["TAX_CLASS"];
            $price_master["TAX_TYPE"] = $arr["TAX_TYPE"];
            $price_master["TAX_CAL_TYPE"] = (isset($arr["TAX_CAL_TYPE"]) && strlen($arr["TAX_CAL_TYPE"]) <= 1) ? $arr["TAX_CAL_TYPE"] : "I";
            $price_master["TAX_PERCENTAGE"] = floatval($arr["TAX_PERCENTAGE"]);
            $price_master["GST_PERCENTAGE"] = floatval($arr["GST_PERCENTAGE"]);
            $price_master["VAT_PERCENTAGE"] = floatval($arr["VAT_PERCENTAGE"]);
            $price_master["CESS_PERCENTAGE"] = floatval($arr["CESS_PERCENTAGE"]);
            $price_master["IS_GST_RCM"] = $arr["IS_GST_RCM"];
            $price_master["MRP"] = floatval($arr["MRP_SU"]) * floatval($arr["UNIT_CONVERSION"]);
            $price_master["MRP_SU"] = floatval($arr["MRP_SU"]);
            $price_master["COST_WITH_TAX"] = floatval($arr["COST_WITH_TAX"]);
            $price_master["COST_WITH_TAX_SU"] = floatval($arr["COST_WITH_TAX_SU"]);
            $price_master["COST_WITHOUT_TAX"] = Session::getExclusiveRate(floatval($arr["COST_WITH_TAX"]), floatval($arr["TAX_PERCENTAGE"]));
            $price_master["COST_WITHOUT_TAX_SU"] = Session::getExclusiveRate(floatval($arr["COST_WITH_TAX_SU"]), floatval($arr["TAX_PERCENTAGE"]));
            $price_master["PRICE_WITH_TAX"] = floatval($arr["PRICE_WITH_TAX"]);
            $price_master["PRICE_WITH_TAX_SU"] = floatval($arr["PRICE_WITH_TAX_SU"]);
            $price_master["PRICE_WITHOUT_TAX"] = Session::getExclusiveRate(floatval($arr["PRICE_WITH_TAX"]), floatval($arr["TAX_PERCENTAGE"]));
            $price_master["PRICE_WITHOUT_TAX_SU"] = Session::getExclusiveRate(floatval($arr["PRICE_WITH_TAX_SU"]), floatval($arr["TAX_PERCENTAGE"]));
            $price_master["MIN_MARGIN_P"] = floatval($arr["MIN_MARGIN_P"]);
            $price_master["MIN_MARGIN_A"] = floatval($arr["PRICE_WITH_TAX"]) - floatval($arr["COST_WITH_TAX"]);
            $price_master["CREATE_ON"] = Dates::get_current_millis();
            $price_master["CREATE_BY"] = $this->userId;
            $price_master["BATCH_NO"] = "";

            if (isset($arr["EXP_DATE"])) {
                $price_master["EXP_DATE"] = Dates::get_exp_millis($arr["EXP_DATE"]);
            }

            if (isset($arr["BATCH_NO"])) {
                $price_master["BATCH_NO"] = $arr["BATCH_NO"];
            }

            if (isset($arr["COLOR_NAME"])) {
                $price_master["COLOR_NAME"] = $arr["COLOR_NAME"];
            }

            if (isset($arr["SIZE_NAME"])) {
                $price_master["SIZE_NAME"] = $arr["SIZE_NAME"];
            }

            $db1 = new DbCompanySave($this->database);
            $ps = $db1->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($price_master)->insert();
            if ($ps > 0) {
                $db2 = new DbCompanyLoader($this->database);
                $row = $db2->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $ps])->fetchRow();
                if ($isDish && !$row) {
                    throw new RuntimeException("DISH_STOCK_PRICE_NOT_FOUND");
                }
                $this->voucher_enrty_opening_stock($row);
                $response["SUCCESS"] = $ps;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        }
        return $response;
    }

    public function quick_update_product() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            $inv_id = isset($arr["INV_ID"]) ? intval($arr["INV_ID"]) : 0;

            if ($id <= 0 || $inv_id <= 0) {
                $dbLoad = new DbCompanyLoader($this->database);
                if ($id > 0 && $inv_id <= 0) {
                    $row = $dbLoad->select(["INV_ID"], tableName::T_INVENTORY_STOCK_PRICE)->where(["ID" => $id])->fetchRow();
                    if ($row) {
                        $inv_id = intval($row["INV_ID"]);
                    }
                } else if ($inv_id > 0 && $id <= 0) {
                    $row = $dbLoad->select(["ID"], tableName::T_INVENTORY_STOCK_PRICE)->where(["INV_ID" => $inv_id, "IS_ACTIVE" => 1])->fetchRow();
                    if ($row) {
                        $id = intval($row["ID"]);
                    }
                }
            }

            if ($inv_id > 0 && $id > 0) {
                $item_master = array();
                if (isset($arr["ITEM_NAME"]) && trim($arr["ITEM_NAME"]) !== "") {
                    $item_master["ITEM_NAME"] = trim($arr["ITEM_NAME"]);
                }
                if (isset($arr["DESCRIPTION"])) {
                    $item_master["DESCRIPTION"] = trim($arr["DESCRIPTION"]);
                }

                $categoryName = isset($arr["CATEGORY_NAME"]) ? trim($arr["CATEGORY_NAME"]) : "";
                if (!empty($categoryName)) {
                    $item_master["CATEGORY_NAME"] = $categoryName;
                    $dbCat = new DbCompanyLoader($this->database);
                    $categoryRow = $dbCat->select(["ID"], tableName::T_INVENTORY_CATEGORY)
                            ->filter("TYPE = ? AND NAME = ? AND IS_ACTIVE = ?", ["CATEGORY", $categoryName, 1])
                            ->fetchRow();
                    if ($categoryRow) {
                        $item_master["CATEGORY_ID"] = $categoryRow["ID"];
                    }
                }

                $item_master["UPDATE_ON"] = Dates::get_current_millis();
                $item_master["UPDATE_BY"] = $this->userId;

                $db = new DbCompanySave($this->database);
                $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($item_master)->update(["ID" => $inv_id]);

                $price_master = array();
                if (isset($arr["TAX_CLASS"])) {
                    $price_master["TAX_CLASS"] = $arr["TAX_CLASS"];
                }
                if (isset($arr["TAX_TYPE"])) {
                    $price_master["TAX_TYPE"] = $arr["TAX_TYPE"];
                }
                if (isset($arr["TAX_CAL_TYPE"])) {
                    $price_master["TAX_CAL_TYPE"] = (strlen($arr["TAX_CAL_TYPE"]) <= 1) ? $arr["TAX_CAL_TYPE"] : "I";
                }
                if (isset($arr["TAX_PERCENTAGE"])) {
                    $price_master["TAX_PERCENTAGE"] = floatval($arr["TAX_PERCENTAGE"]);
                }
                if (isset($arr["GST_PERCENTAGE"])) {
                    $price_master["GST_PERCENTAGE"] = floatval($arr["GST_PERCENTAGE"]);
                }
                if (isset($arr["VAT_PERCENTAGE"])) {
                    $price_master["VAT_PERCENTAGE"] = floatval($arr["VAT_PERCENTAGE"]);
                }
                if (isset($arr["CESS_PERCENTAGE"])) {
                    $price_master["CESS_PERCENTAGE"] = floatval($arr["CESS_PERCENTAGE"]);
                }
                if (isset($arr["IS_GST_RCM"])) {
                    $price_master["IS_GST_RCM"] = $arr["IS_GST_RCM"];
                }

                $priceWithTax = isset($arr["PRICE_WITH_TAX"]) ? floatval($arr["PRICE_WITH_TAX"]) : 0;
                $priceWithoutTax = isset($arr["PRICE_WITHOUT_TAX"]) ? floatval($arr["PRICE_WITHOUT_TAX"]) : 0;
                $taxPercentage = isset($arr["TAX_PERCENTAGE"]) ? floatval($arr["TAX_PERCENTAGE"]) : 0;

                if ($priceWithoutTax == 0 && $priceWithTax > 0) {
                    $priceWithoutTax = Session::getExclusiveRate($priceWithTax, $taxPercentage);
                }

                $price_master["PRICE_WITH_TAX"] = $priceWithTax;
                $price_master["PRICE_WITH_TAX_SU"] = $priceWithTax;
                $price_master["PRICE_WITHOUT_TAX"] = $priceWithoutTax;
                $price_master["PRICE_WITHOUT_TAX_SU"] = $priceWithoutTax;
                $price_master["MRP"] = $priceWithTax;
                $price_master["MRP_SU"] = $priceWithTax;
                $price_master["UPDATE_ON"] = Dates::get_current_millis();
                $price_master["UPDATE_BY"] = $this->userId;

                $db1 = new DbCompanySave($this->database);
                $up = $db1->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($price_master)->update(["ID" => $id]);

                $db2 = new DbCompanyLoader($this->database);
                $row = $db2->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            } else {
                $response["MASSAGE"] = $response["MESSAGE"] = "INVALID_ID";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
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

    public function update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            $id_inv = $arr["INV_ID"];
            unset($arr["ID"]);
            unset($arr["INV_ID"]);

            if (isset($arr["PACKING"]) && $arr["PACKING"] === "")
                $arr["PACKING"] = 0;
            if (isset($arr["UNIT_CONVERSION"]) && $arr["UNIT_CONVERSION"] === "")
                $arr["UNIT_CONVERSION"] = 1;
            if (isset($arr["MNF_ID"]) && $arr["MNF_ID"] === "") {
                unset($arr["MNF_ID"]);
                unset($arr["MNF_NAME"]);
            }

            $arr["UPDATE_ON"] = Dates::get_current_millis();
            $arr["UPDATE_BY"] = $this->userId;
            $db = new DbCompanySave($this->database);
            $save = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($arr)->update(["ID" => $id_inv]);
            if ($save > 0) {
                $load = new DbCompanyLoader($this->database);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
                $response["RS"] = $load->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_price() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            $inv_id = $arr["INV_ID"];
            $unit = $arr["UNIT_CONVERSION"];
            unset($arr["ID"]);
            unset($arr["INV_ID"]);
            unset($arr["UNIT_CONVERSION"]);

            if (isset($arr["TAX_CAL_TYPE"])) {
                $arr["TAX_CAL_TYPE"] = (strlen($arr["TAX_CAL_TYPE"]) > 1) ? "I" : $arr["TAX_CAL_TYPE"];
            }

            if (isset($arr["EXP_DATE"]) && $arr["EXP_DATE"] !== "") {
                $arr["EXP_DATE"] = Dates::get_exp_millis($arr["EXP_DATE"]);
            } else {
                unset($arr["EXP_DATE"]);
            }

            $arr["MRP"] = $arr["MRP_SU"] * $unit;
            $arr["COST_WITHOUT_TAX"] = Session::getExclusiveRate($arr["COST_WITH_TAX"], $arr["TAX_PERCENTAGE"]);
            $arr["COST_WITHOUT_TAX_SU"] = Session::getExclusiveRate($arr["COST_WITH_TAX_SU"], $arr["TAX_PERCENTAGE"]);
            $arr["PRICE_WITHOUT_TAX"] = Session::getExclusiveRate($arr["PRICE_WITH_TAX"], $arr["TAX_PERCENTAGE"]);
            $arr["PRICE_WITHOUT_TAX_SU"] = Session::getExclusiveRate($arr["PRICE_WITH_TAX_SU"], $arr["TAX_PERCENTAGE"]);
            $arr["MIN_MARGIN_A"] = $arr["PRICE_WITH_TAX"] - $arr["COST_WITH_TAX"];

            // Sanitize numeric values
            $fields_to_float = ["TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_PERCENTAGE", "CESS_PERCENTAGE", "MRP_SU", "COST_WITH_TAX", "COST_WITH_TAX_SU", "PRICE_WITH_TAX", "PRICE_WITH_TAX_SU", "MIN_MARGIN_P"];
            foreach ($fields_to_float as $field) {
                if (isset($arr[$field]))
                    $arr[$field] = floatval($arr[$field]);
            }

            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;

                $update = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["INV_ID"] = $inv_id;
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;

                $save = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_batch_from_purchase() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            $inv_id = $arr["INV_ID"];
            $unit = $arr["UNIT_CONVERSION"];
            unset($arr["ID"]);
            unset($arr["INV_ID"]);
            unset($arr["UNIT_CONVERSION"]);

            if (isset($arr["TAX_CAL_TYPE"])) {
                $arr["TAX_CAL_TYPE"] = (strlen($arr["TAX_CAL_TYPE"]) > 1) ? "I" : $arr["TAX_CAL_TYPE"];
            }

            if (isset($arr["EXP_DATE"]) && $arr["EXP_DATE"] !== "") {
                $arr["EXP_DATE"] = Dates::get_exp_millis($arr["EXP_DATE"]);
            } else {
                unset($arr["EXP_DATE"]);
            }

            $arr["MRP"] = $arr["MRP_SU"] * $unit;
            $arr["COST_WITHOUT_TAX"] = Session::getExclusiveRate($arr["COST_WITH_TAX"], $arr["TAX_PERCENTAGE"]);
            $arr["COST_WITHOUT_TAX_SU"] = Session::getExclusiveRate($arr["COST_WITH_TAX_SU"], $arr["TAX_PERCENTAGE"]);
            $arr["PRICE_WITHOUT_TAX"] = Session::getExclusiveRate($arr["PRICE_WITH_TAX"], $arr["TAX_PERCENTAGE"]);
            $arr["PRICE_WITHOUT_TAX_SU"] = Session::getExclusiveRate($arr["PRICE_WITH_TAX_SU"], $arr["TAX_PERCENTAGE"]);
            $arr["MIN_MARGIN_A"] = $arr["PRICE_WITH_TAX"] - $arr["COST_WITH_TAX"];

            // Sanitize numeric values
            $fields_to_float = ["TAX_PERCENTAGE", "GST_PERCENTAGE", "VAT_PERCENTAGE", "CESS_PERCENTAGE", "MRP_SU", "COST_WITH_TAX", "COST_WITH_TAX_SU", "PRICE_WITH_TAX", "PRICE_WITH_TAX_SU", "MIN_MARGIN_P"];
            foreach ($fields_to_float as $field) {
                if (isset($arr[$field]))
                    $arr[$field] = floatval($arr[$field]);
            }

            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;

                $update = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["INV_ID"] = $inv_id;
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;

                $save = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->insert();
                if ($save > 0) {
                    $dbl = new DbCompanyLoader($this->database);
                    $rows = $dbl->select([" * "], tableName::V_INVENTORY_MASTER)->filter(" ID = ? AND IS_ACTIVE = ? ", [$save, 1])->fetchRow();
                    $response["RS"] = $rows;
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_INVENTORY_MASTER;
            $array["IMAGE"] = $_POST['IMAGE'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function excel_import_item() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $master = $this->get_item_master($arr);
            if ($master) {
                $price = $this->get_item_price_master($arr, $master);
                if ($price) {
                    $this->voucher_enrty_opening_stock($price);
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $price;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function get_item_master($arr) {
        $result = NULL;

        $itemCode = isset($arr["ITEM_CODE"]) ? trim($arr["ITEM_CODE"]) : '';
        $itemName = isset($arr["ITEM_NAME"]) ? trim($arr["ITEM_NAME"]) : '';
        $shortCode = isset($arr["SHORT_CODE"]) && trim($arr["SHORT_CODE"]) !== '' ? trim($arr["SHORT_CODE"]) : (!empty($itemCode) ? $itemCode : $itemName);

        $groupName = !empty($arr["GROUP_NAME"]) ? trim($arr["GROUP_NAME"]) : 'PRIMARY';
        $categoryName = !empty($arr["CATEGORY"]) ? trim($arr["CATEGORY"]) : 'UNCATEGORISED';

        $dbCheck = new DbCompanyLoader($this->database);
        if (!empty($itemCode)) {
            $existing = $dbCheck->select([" * "], tableName::T_INVENTORY_MASTER)
                    ->filter("ITEM_CODE = ? AND IS_ACTIVE = ?", [$itemCode, 1])
                    ->fetchRow();
            if ($existing) {
                return $existing;
            }
        }
        if (!empty($itemName)) {
            $existing = $dbCheck->select([" * "], tableName::T_INVENTORY_MASTER)
                    ->filter("ITEM_NAME = ? AND IS_ACTIVE = ?", [$itemName, 1])
                    ->fetchRow();
            if ($existing) {
                return $existing;
            }
        }

        $array = array();
        $array["ITEM_CODE"] = mb_substr($itemCode, 0, 40);
        $array["SHORT_CODE"] = mb_substr($shortCode, 0, 30);
        $array["ITEM_NAME"] = $itemName;

        $db = new DbCompanyLoader($this->database);
        $group = $db->select([" ID "], tableName::T_INVENTORY_CATEGORY)
                ->filter(" ( TYPE = ? AND NAME = ? ) AND IS_ACTIVE = ? ", ["CATEGORY", $groupName, 1])
                ->fetchRow();
        if ($group) {
            $array["GROUP_ID"] = $group["ID"];
            $array["GROUP_NAME"] = $groupName;
        } else {
            $g_arr = array();
            $g_arr["NAME"] = $groupName;
            $g_arr["TYPE"] = "CATEGORY";

            $db1 = new DbCompanySave($this->database);
            $save = $db1->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($g_arr)->insert();
            if ($save > 0) {
                $array["GROUP_ID"] = $save;
                $array["GROUP_NAME"] = $groupName;
            }
        }

        $db2 = new DbCompanyLoader($this->database);
        $category = $db2->select([" ID "], tableName::T_INVENTORY_CATEGORY)
                ->filter(" ( TYPE = ? AND P_ID = ? ) AND ( NAME = ? AND IS_ACTIVE = ? ) ", ["SUB CATEGORY", $array["GROUP_ID"], $categoryName, 1])
                ->fetchRow();
        if ($category) {
            $array["CATEGORY_ID"] = $category["ID"];
            $array["CATEGORY_NAME"] = $categoryName;
        } else {
            $c_arr = array();
            $c_arr["P_ID"] = $array["GROUP_ID"];
            $c_arr["P_NAME"] = $array["GROUP_NAME"];
            $c_arr["NAME"] = $categoryName;
            $c_arr["TYPE"] = "SUB CATEGORY";

            $db3 = new DbCompanySave($this->database);
            $c_save = $db3->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($c_arr)->insert();
            if ($c_save > 0) {
                $array["CATEGORY_ID"] = $c_save;
                $array["CATEGORY_NAME"] = $categoryName;
            }
        }
        $array["BRAND_ID"] = 1;
        $array["BRAND_NAME"] = "NONBRAND";
        $array["HSN_CODE"] = mb_substr(trim(isset($arr["HSN"]) ? $arr["HSN"] : ''), 0, 30);
        $array["PACKING"] = mb_substr(trim(isset($arr["PACKING"]) ? $arr["PACKING"] : ''), 0, 30);
        $array["UNIT"] = mb_substr(trim(isset($arr["UNIT"]) ? $arr["UNIT"] : ''), 0, 30);
        $array["ALT_UNIT"] = mb_substr(trim(isset($arr["ALT_UNIT"]) ? $arr["ALT_UNIT"] : ''), 0, 30);
        $array["UNIT_CONVERSION"] = !empty($arr["SUBUNIT_VALUE"]) ? $arr["SUBUNIT_VALUE"] : 1;
        $array["CREATE_ON"] = Dates::get_current_millis();
        $array["CREATE_BY"] = $this->userId;

        $db4 = new DbCompanySave($this->database);
        $save = $db4->set_table(tableName::T_INVENTORY_MASTER)->set_columns($array)->insert();
        if ($save > 0) {
            $db5 = new DbCompanyLoader($this->database);
            $result = $db5->select([" * "], tableName::T_INVENTORY_MASTER)->where(["ID" => $save])->fetchRow();
        }
        return $result;
    }

    private function get_item_price_master($arr, $master) {
        $result = NULL;
        $array = array();
        $array["INV_ID"] = $master["ID"];
        $array["BATCH_NO"] = mb_substr(trim(isset($arr["BATCH_NO"]) ? $arr["BATCH_NO"] : ''), 0, 30);
        $array["GODOWN_ID"] = 1;
        $expDate = trim(isset($arr["EXP_DATE"]) ? $arr["EXP_DATE"] : '');
        if (preg_match('/^(0[1-9]|1[0-2])-\d{4}$/', $expDate)) {
            $array["EXP_DATE"] = Dates::get_exp_millis($expDate);
        }
        if (preg_match('/^(0[1-9]|[12][0-9]|3[01])-(0[1-9]|1[0-2])-\d{4}$/', $expDate)) {
            $array["EXP_DATE"] = Dates::get_last_millis($expDate);
        }
        $taxVal = !empty($arr["TAX"]) ? floatval($arr["TAX"]) : 0;
        $tax_amount = number_format($taxVal, 2);

        $db = new DbCompanyLoader($this->database);
        $tax_class = $db->select([" * "], tableName::T_STATUTORY_MASTER)->filter("( TAX_TYPE = ? AND INTEGRATED_TAX = ? ) AND IS_ACTIVE = ? ", ["GST", $taxVal, 1])->fetchRow();
        if ($tax_class) {
            $array["TAX_CLASS"] = $tax_class["ID"];
            $array["TAX_TYPE"] = $tax_class["TAX_TYPE"];
            $array["TAX_CAL_TYPE"] = "I";
            $array["TAX_PERCENTAGE"] = $tax_class["TOTAL_TAX"];
            $array["GST_PERCENTAGE"] = $tax_class["INTEGRATED_TAX"];
            $array["IS_GST_RCM"] = $tax_class["IS_REVERSE_CHARGE"];
        } else {
            $tax_array = array();
            $tax_array["TAX_TYPE"] = "GST";
            $tax_array["TAX_NAME"] = "GST " . $taxVal;
            $tax_array["TAX_NATURE"] = "Taxable";
            $tax_array["TAXABILITY"] = "Taxable";
            $tax_array["IS_REVERSE_CHARGE"] = "N";
            $tax_array["INTEGRATED_TAX"] = $tax_amount;
            $tax_array["STATE_TAX"] = number_format(($taxVal / 2), 2);
            $tax_array["CENTRAL_TAX"] = number_format(($taxVal / 2), 2);
            $tax_array["TOTAL_TAX"] = $tax_amount;
            $tax_array["CREATE_ON"] = Dates::get_current_millis();
            $tax_array["CREATE_BY"] = $this->userId;

            $db1 = new DbCompanySave($this->database);
            $t_save = $db1->set_table(tableName::T_STATUTORY_MASTER)->set_columns($tax_array)->insert();
            if ($t_save > 0) {
                $array["TAX_CLASS"] = $t_save;
                $array["TAX_TYPE"] = $tax_array["TAX_TYPE"];
                $array["TAX_CAL_TYPE"] = "I";
                $array["TAX_PERCENTAGE"] = $tax_array["TOTAL_TAX"];
                $array["GST_PERCENTAGE"] = $tax_array["INTEGRATED_TAX"];
                $array["IS_GST_RCM"] = $tax_array["IS_REVERSE_CHARGE"];
            }
        }
        $unitConv = (!empty($master["UNIT_CONVERSION"]) && floatval($master["UNIT_CONVERSION"]) > 0) ? floatval($master["UNIT_CONVERSION"]) : 1;

        $cessVal = !empty($arr["CESS"]) ? floatval($arr["CESS"]) : 0;
        $mrpVal = !empty($arr["MRP"]) ? floatval($arr["MRP"]) : 0;
        $purchaseVal = !empty($arr["PURCHASE"]) ? floatval($arr["PURCHASE"]) : 0;
        $saleVal = !empty($arr["SALE"]) ? floatval($arr["SALE"]) : 0;
        $stockVal = !empty($arr["STOCK"]) ? floatval($arr["STOCK"]) : 0;

        $array["CESS_PERCENTAGE"] = $cessVal;
        $array["MRP"] = $mrpVal * $unitConv;
        $array["MRP_SU"] = $mrpVal;
        $array["COST_WITH_TAX"] = $purchaseVal;
        $array["COST_WITH_TAX_SU"] = $purchaseVal / $unitConv;
        $array["COST_WITHOUT_TAX"] = Session::getExclusiveRate($array["COST_WITH_TAX"], $array["GST_PERCENTAGE"]);
        $array["COST_WITHOUT_TAX_SU"] = Session::getExclusiveRate($array["COST_WITH_TAX_SU"], $array["GST_PERCENTAGE"]);
        $array["PRICE_WITH_TAX"] = $saleVal;
        $array["PRICE_WITH_TAX_SU"] = $saleVal / $unitConv;
        $array["PRICE_WITHOUT_TAX"] = Session::getExclusiveRate($array["PRICE_WITH_TAX"], $array["GST_PERCENTAGE"]);
        $array["PRICE_WITHOUT_TAX_SU"] = Session::getExclusiveRate($array["PRICE_WITHOUT_TAX_SU"], $array["GST_PERCENTAGE"]);
        $array["MIN_MARGIN_A"] = $array["PRICE_WITH_TAX"] - $array["COST_WITH_TAX"];
        $array["MIN_MARGIN_P"] = floatval($array["COST_WITH_TAX"]) > 0 ? (($array["MIN_MARGIN_A"] / $array["COST_WITH_TAX"]) * 100) : 0;
        $array["OPENING_STOCK"] = $stockVal;
        $array["OPENING_VALUE"] = $stockVal * $array["COST_WITH_TAX_SU"];
        $array["CLOSING_STOCK"] = $stockVal;
        $array["CLOSING_VALUE"] = $stockVal * $array["COST_WITH_TAX_SU"];
        $array["CREATE_ON"] = Dates::get_current_millis();
        $array["CREATE_BY"] = $this->userId;

        $db3 = new DbCompanySave($this->database);
        $save = $db3->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($array)->insert();

        if ($save > 0) {
            $db4 = new DbCompanyLoader($this->database);
            $result = $db4->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $save])->fetchRow();
        }
        return $result;
    }

    public function load_godown_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_GODOWN)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_category_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_CATEGORY)->filter("TYPE = ? AND IS_ACTIVE = ? ", ["CATEGORY", 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_sub_category_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_CATEGORY)->filter(" TYPE = ? AND IS_ACTIVE = ? ", ["SUB CATEGORY", 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_brand_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_BRANDS)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_tax_class_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_STATUTORY_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_unit_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_UNITS)->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_product_by_id($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->filter(" ID = ? AND IS_ACTIVE = ? ", [$id, 1])->fetchRow();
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

    public function inward_outward_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $formDate = Dates::get_first_millis($arr["START_DATE"]);
            $toDate = Dates::get_last_millis($arr["END_DATE"]);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( PRICING_ID = ? AND IS_ACTIVE = ? )", [$formDate, $toDate, $arr["ID"], 1])
                    ->order("LONGDATE", "DESC")
                    ->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_previous_inward_outward_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $form_date = Dates::get_first_millis($arr["START_DATE"]);
            $db = new DbCompanyLoader($this->database);
            $item = $db->select(["ID",
                        "INV_ID",
                        "UNIT",
                        "ALT_UNIT",
                        "UNIT_CONVERSION",
                        "GODOWN_ID",
                        "OPENING_STOCK",
                        "OPENING_VALUE",
                        "INWARD_STOCK",
                        "INWARD_VALUE",
                        "OUTWARD_STOCK",
                        "OUTWARD_VALUE",
                        "CLOSING_STOCK",
                        "CLOSING_VALUE",
                        "MRP",
                        "MRP_SU",
                        "COST_WITH_TAX",
                        "COST_WITH_TAX_SU",
                        "COST_WITHOUT_TAX",
                        "COST_WITHOUT_TAX_SU",
                        "PRICE_WITH_TAX",
                        "PRICE_WITH_TAX_SU",
                        "PRICE_WITHOUT_TAX",
                        "PRICE_WITHOUT_TAX_SU"], tableName::V_INVENTORY_MASTER)
                    ->filter("ID = ? AND IS_ACTIVE = ?", [$arr["ID"], 1])
                    ->fetchRow();
            if ($item) {
                $item["OPENING_STOCK"] = floatval($item["OPENING_STOCK"]);
                $item["INWARD_STOCK"] = 0;
                $item["OUTWARD_STOCK"] = 0;
                $db1 = new DbCompanyLoader($this->database);
                $rows = $db1->select(["PRICING_ID", "IO_TYPE", "COALESCE(SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE (CASE WHEN QNTY_BILLED > 0 THEN QNTY_BILLED ELSE QNTY END) END),0) AS QNTY_BILLED"], tableName::V_INV_VOUCHER_ITEM)
                        ->filter("( LONGDATE < ? AND PRICING_ID = ? ) AND IS_ACTIVE = ?", [$form_date, $arr["ID"], 1])
                        ->groupBy("IO_TYPE")
                        ->fetchAll();
                if (count($rows) > 0) {
                    foreach ($rows as $row) {
                        $io = strtoupper(trim((string)$row["IO_TYPE"]));
                        $qty = floatval($row["QNTY_BILLED"]);
                        if ($io === "IN" || $io === "I" || $io === "INWARD") {
                            $item["INWARD_STOCK"] += $qty;
                        } elseif ($io === "OUT" || $io === "O" || $io === "OUTWARD") {
                            $item["OUTWARD_STOCK"] += $qty;
                        }
                    }
                }
                $item["CLOSING_STOCK"] = $item["OPENING_STOCK"] + $item["INWARD_STOCK"] - $item["OUTWARD_STOCK"];
                $response["SUCCESS"] = $item["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $item;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_opening_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $arr["UPDATE_BY"] = $this->userId;
            $arr["UPDATE_ON"] = time();

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->update(["ID" => $id]);
            if ($up > 0) {
                $db1 = new DbCompanyLoader($this->database);
                $item = $db1->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
                $this->voucher_enrty_opening_stock($item);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_item($inv_id, $p_id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db11 = new DbCompanyLoader($this->database);
            $rows = $db11->select(["ID"], tableName::T_INVENTORY_STOCK_PRICE)->where(["INV_ID" => $inv_id, "IS_ACTIVE" => 1])->fetchAll();

            $db = new DbCompanySave($this->database);
            $update = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($columns)->update(["ID" => $p_id]);

            if (count($rows) === 1) {
                $db1 = new DbCompanySave($this->database);
                $db1->set_table(tableName::T_INVENTORY_MASTER)->set_columns($columns)->update(["ID" => $inv_id]);
            }

            if ($update > 0) {
                $response["SUCCESS"] = $p_id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function bulk_price_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);

            $db = new DbCompanyLoader($this->database);
            $tax = $db->select([" * "], tableName::T_STATUTORY_MASTER)->where(["ID" => $arr["TAX_CLASS"]])->fetchRow();
            $arr["TAX_TYPE"] = $tax["TAX_TYPE"];
            $arr["TAX_PERCENTAGE"] = $tax["INTEGRATED_TAX"];
            $arr["GST_PERCENTAGE"] = $tax["INTEGRATED_TAX"];
            $arr["VAT_PERCENTAGE"] = $tax["VAT"];
            $arr["CESS_PERCENTAGE"] = $tax["CESS"];
            $arr["IS_GST_RCM"] = $tax["IS_REVERSE_CHARGE"];
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
            $conversion = $row["UNIT_CONVERSION"];
            $arr["MRP"] = $arr["MRP_SU"] * $conversion;
            $arr["COST_WITHOUT_TAX_SU"] = $arr["COST_WITHOUT_TAX"] / $conversion;
            $arr["COST_WITH_TAX_SU"] = $arr["COST_WITH_TAX"] / $conversion;
            $arr["PRICE_WITHOUT_TAX_SU"] = $arr["PRICE_WITHOUT_TAX"] / $conversion;
            $arr["PRICE_WITH_TAX_SU"] = $arr["PRICE_WITH_TAX"] / $conversion;

            if ($arr["COST_WITHOUT_TAX"] > 0) {
                $arr["MIN_MARGIN_P"] = (($arr["PRICE_WITHOUT_TAX"] - $arr["COST_WITHOUT_TAX"]) / $arr["COST_WITHOUT_TAX"]) * 100;
            } else {
                $arr["MIN_MARGIN_P"] = 0; // Avoid division by zero
            }
            $arr["MIN_MARGIN_A"] = $arr["PRICE_WITHOUT_TAX"] - $arr["COST_WITHOUT_TAX"];
            $arr["UPDATE_ON"] = time();
            $arr["UPDATE_BY"] = $this->userId;

            $db3 = new DbCompanySave($this->database);
            $up = $db3->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($arr)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function bulk_rack_self_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $arr["UPDATE_ON"] = time();
            $arr["UPDATE_BY"] = $this->userId;
            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($arr)->update(["ID" => $id]);

            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_mnf_company() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $arr["UPDATE_ON"] = time();
            $arr["UPDATE_BY"] = $this->userId;
            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_MASTER)->set_columns($arr)->update(["ID" => $id]);

            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_sample_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_INVENTORY_MASTER)->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function bulk_min_max_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            if ($id <= 0) {
                $response["MASSAGE"] = "INVALID_ID";
                echo json_encode($response);
                return;
            }
            $rolQnty = isset($arr["ROL_QNTY"]) ? floatval($arr["ROL_QNTY"]) : 0;
            $rolMaxQnty = isset($arr["ROL_MAX_QNTY"]) ? floatval($arr["ROL_MAX_QNTY"]) : 0;
            $rolDays = isset($arr["ROL_DAYS"]) ? intval($arr["ROL_DAYS"]) : 0;

            $updateData = array(
                "ROL_QNTY" => $rolQnty,
                "ROL_MAX_QNTY" => $rolMaxQnty,
                "ROL_DAYS" => $rolDays,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_MASTER)
                    ->set_columns($updateData)
                    ->update(array("ID" => $id));

            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function bulk_mfg_exp_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            // ID here = INVENTORY_STOCK_PRICE.ID (ISP.ID from the view)
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            if ($id <= 0) {
                $response["MASSAGE"] = "INVALID_ID";
                echo json_encode($response);
                return;
            }

            // Convert YYYY-MM-DD → Unix timestamp (midnight)
            $mfgRaw = isset($arr["MFG_DATE"]) ? trim($arr["MFG_DATE"]) : '';
            $expRaw = isset($arr["EXP_DATE"]) ? trim($arr["EXP_DATE"]) : '';

            $mfgTs = (!empty($mfgRaw)) ? strtotime($mfgRaw) : 0;
            $expTs = (!empty($expRaw)) ? strtotime($expRaw) : 0;

            $updateData = array(
                "MFG_DATE" => $mfgTs > 0 ? $mfgTs : null,
                "EXP_DATE" => $expTs > 0 ? $expTs : null,
                "UPDATE_ON" => time(),
            );
            // Remove nulls to avoid overwriting with NULL unintentionally
            if ($updateData["MFG_DATE"] === null)
                unset($updateData["MFG_DATE"]);
            if ($updateData["EXP_DATE"] === null)
                unset($updateData["EXP_DATE"]);

            if (empty($updateData) || (count($updateData) === 1 && isset($updateData["UPDATE_ON"]))) {
                $response["MASSAGE"] = "NO_DATA";
                echo json_encode($response);
                return;
            }

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_STOCK_PRICE)
                    ->set_columns($updateData)
                    ->update(array("ID" => $id));

            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
