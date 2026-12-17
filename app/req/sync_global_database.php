<?php

class sync_global_database extends Controller {

    private $globaldb = NULL;
    private $target_database = NULL;

    public function index() {
        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "SYNC_FAILED",
            "DETAILS" => []
        ];

        $this->globaldb = Config::getGlobalDatabase();
        $this->target_database = [
            'HOST_NAME' => Config::env('APP_SYNC_TARGET_DB_HOST'),
            'DB_USER_NAME' => Config::env('APP_SYNC_TARGET_DB_USER'),
            'DB_PASSWORD' => Config::env('APP_SYNC_TARGET_DB_PASSWORD'),
            'DATABASE_NAME' => Config::env('APP_SYNC_TARGET_DB_NAME')
        ];

        if ($this->globaldb['DB_PASSWORD'] === '' || in_array('', $this->target_database, true)) {
            $response['MESSAGE'] = 'Configure the source and target databases before syncing.';
            echo json_encode($response);
            return;
        }

        try {
            $db = new DbHelper($this->target_database);
            $tables = $db->getAllTableNames();
            $droppedTablesCount = 0;

            // Drop tables
            foreach ($tables as $table) {
                if ($this->drop_table($table)) {
                    $droppedTablesCount++;
                    $response['DETAILS'][] = "Table dropped successfully: $table";
                } else {
                    $response['DETAILS'][] = "Failed to drop table: $table";
                }
            }

            if ($droppedTablesCount === count($tables)) {
                $createdTablesCount = 0;
                $db1 = new DbHelper($this->globaldb);
                $global_tables = $db1->getAllTableNames();

                // Create tables
                foreach ($global_tables as $table) {
                    if ($this->create_table($table)) {
                        $createdTablesCount++;
                        $response['DETAILS'][] = "Table created successfully: $table";
                    } else {
                        $response['DETAILS'][] = "Failed to create table: $table";
                    }
                }

                if ($createdTablesCount === count($global_tables)) {
                    if ($this->create_view_tables()) {
                        $response['DETAILS'][] = "Views created successfully";
                        $defaultDataResult = $this->create_default_data();
                        if ($defaultDataResult !== false) {
                            $response['SUCCESS'] = 1;
                            $response['MESSAGE'] = "SYNC_COMPLETED";
                            $response['DATA_RESULTS'] = $defaultDataResult;
                        }
                    } else {
                        $response['DETAILS'][] = "Failed to create views";
                    }
                } else {
                    $response['DETAILS'][] = "Table creation incomplete";
                }
            } else {
                $response['DETAILS'][] = "Table drop incomplete";
            }
        } catch (Exception $exc) {
            $response['DETAILS'][] = "Exception: " . $exc->getMessage();
        }

        echo json_encode($response);
    }

    private function drop_table($table) {
        $db = new DbHelper($this->target_database);
        return $db->dropTable($table);
    }

    private function create_table($table_name) {
        $resp = FALSE;

        $db = new DbHelper($this->globaldb);
        $columns = $db->getColumns($table_name);

        $db1 = new DbHelper($this->target_database);
        $isDone = $db1->create_table($table_name, $columns);

        if ($isDone) {
            $resp = TRUE;
        }
        return $resp;
    }

    private function create_view_tables() {
        $resp = FALSE;

        $db = new DbHelper($this->globaldb);
        $views = $db->getAllViews();

        $createdViewsCount = 0;

        foreach ($views as $view) {
            try {
                $constantName = "CR_" . strtoupper($view);
                if (defined("tableName::$constantName")) {

                    $db1 = new DbHelper($this->target_database);
                    $resp = $db1->create_view($view, constant("tableName::$constantName"));

                    if ($resp) {
                        $createdViewsCount++;
                    }
                }
            } catch (Exception $exc) {
                echo $exc->getTraceAsString();
            }
        }

        if ($createdViewsCount === count($views)) {
            $resp = TRUE;
        }
        return $resp;
    }

    private function create_default_data() {
        $results = [];
        try {
            $results['company_settings'] = $this->sync_company_settings_data();
            $results['counter_pos'] = $this->sync_counter_pos_data();
            $results['industry_config'] = $this->sync_industry_config_data();
            $results['inventory_brands'] = $this->sync_inventory_brands_data();
            $results['inventory_category'] = $this->sync_inventory_category_data();
            $results['inventory_godown'] = $this->sync_inventory_godown_data();
            $results['inventory_types'] = $this->sync_inventory_types_data();
            $results['inventory_units'] = $this->sync_inventory_units_data();
            $results['languages'] = $this->sync_languages_data();
            $results['ledger_group'] = $this->sync_ledger_group_data();
            $results['ledger_master'] = $this->sync_ledger_master_data();
            $results['modules'] = $this->sync_modules_data();
            $results['place_list'] = $this->sync_palce_list_data();
            $results['statutory_master'] = $this->sync_statutory_master_data();
            $results['type_list'] = $this->sync_type_list_data();
            $results['window_config'] = $this->sync_window_config_data();
            $results['invoice_config'] = $this->sync_invoice_config_data();
            $results['invoice_settings'] = $this->sync_invoice_settings_data();
            $results['system_settings'] = $this->sync_system_settings_data();
            $results['inv_voucher_types'] = $this->sync_inv_voucher_types_data();

            return $results;
        } catch (Exception $e) {
            return false;
        }
    }

    private function sync_company_settings_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "COMPANY_SETTINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("COMPANY_SETTINGS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_counter_pos_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "COUNTER_POS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("COUNTER_POS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_industry_config_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INDUSTRY_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INDUSTRY_CONFIG")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_brands_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_BRANDS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVENTORY_BRANDS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_category_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_CATEGORY")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVENTORY_CATEGORY")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_godown_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_GODOWN")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVENTORY_GODOWN")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_types_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVENTORY_TYPES")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inventory_units_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVENTORY_UNITS")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVENTORY_UNITS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_inv_voucher_types_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INV_VOUCHER_TYPES")->where(["IS_ACTIVE" => 1])->fetchAll();

        $ledger_db = new DbCompanyLoader($this->target_database);
        $ledger_list = $ledger_db->select([" * "], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();

        foreach ($rows as $row) {
            $row["PARTY_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["PARTY_LEDGER_UUID"]);
            $row["AC_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["AC_LEDGER_UUID"]);
            $row["CASH_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["CASH_LEDGER_UUID"]);
            $row["BANK_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["BANK_LEDGER_UUID"]);
            $row["GIFT_CARD_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["GIFT_CARD_LEDGER_UUID"]);
            $row["VAT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["VAT_LEDGER_UUID"]);
            $row["GST_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["GST_LEDGER_UUID"]);
            $row["CESS_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["CESS_LEDGER_UUID"]);
            $row["ADV_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ADV_LEDGER_UUID"]);
            $row["TPF_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["TPF_LEDGER_UUID"]);
            $row["TCS_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["TCS_LEDGER_UUID"]);
            $row["COUNCIL_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["COUNCIL_LEDGER_UUID"]);
            $row["REBATE_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["REBATE_LEDGER_UUID"]);
            $row["EXTRA_CHARGE_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["EXTRA_CHARGE_LEDGER_UUID"]);
            $row["DELIVERY_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["DELIVERY_LEDGER_UUID"]);
            $row["ADJUSTMENT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ADJUSTMENT_LEDGER_UUID"]);
            $row["ROUND_OFF_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["ROUND_OFF_LEDGER_UUID"]);
            $row["DISCOUNT_LEDGER_ID"] = $this->findLedgerById($ledger_list, $row["DISCOUNT_LEDGER_UUID"]);

            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INV_VOUCHER_TYPES")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_languages_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LANGUAGES")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("LANGUAGES")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_ledger_group_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LEDGER_GROUP")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("LEDGER_GROUP")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_ledger_master_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "LEDGER_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("LEDGER_MASTER")->set_columns($row)->insert();
            if ($save > 0) {
                $this->auto_opening_add($save);
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_modules_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "MODULES")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("MODULES")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_palce_list_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "PLACE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("PLACE_LIST")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_statutory_master_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "STATUTORY_MASTER")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("STATUTORY_MASTER")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_type_list_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "TYPE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("TYPE_LIST")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_window_config_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "WINDOW_CONFIG")->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("WINDOW_CONFIG")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_invoice_config_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVOICE_CONFIG")->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVOICE_CONFIG")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_invoice_settings_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("INVOICE_SETTINGS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function sync_system_settings_data() {
        $inserted_count = 0;
        $db = new DbCompanyLoader($this->globaldb);
        $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
        foreach ($rows as $row) {
            $db_save = new DbCompanySave($this->target_database);
            $save = $db_save->set_table("SYSTEM_SETTINGS")->set_columns($row)->insert();
            if ($save > 0) {
                $inserted_count++;
            }
        }
        return $inserted_count;
    }

    private function findLedgerById($ledgerList, $value) {
        foreach ($ledgerList as $item) {
            if ($item['UUID'] === $value) {
                return $item['ID'];
            }
        }
        return 0; // Return 0 if no match is found
    }

    private function auto_opening_add($id) {
        $arr = array();
        $arr["MASTER_ID"] = $id;
        $arr["MODULE_TYPE"] = "LEDGER OPENING";
        $arr["MODULE_ID"] = $id;
        $arr["LEDGER_ID_AC"] = $id;
        $arr["LONGDATE"] = 0;
        $arr["VOUCHER_GROUP"] = 1;
        $arr["VCH_TYPE"] = "OPP. BALANCE";
        $arr["VCH_NO"] = $id;
        $arr["PARTICULARS"] = "OPENING BALANCE";
        $arr["DEBIT"] = 0.00;
        $arr["CREDIT"] = 0.00;
        $arr["CRDR"] = "CR";
        $arr["BALANCE"] = 0.00;

        $db = new DbCompanySave($this->target_database);
        $db->set_table("INV_VOUCHER_ITEM")->set_columns($arr)->insert();
    }

}
