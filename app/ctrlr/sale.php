<?php

class sale extends Controller {

    private $database = null;

    public function index() {
        Session::apiHeader();
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::SALES);
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::SALE, 1])
                    ->fetchRow();

            $country_code = system_settings::getSetting(system_settings::COUNTRY_CODE);
            $states = [];
            if (!empty($country_code)) {
                $db = new DbCompanyLoader($this->database);
                $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                        ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [$country_code, "State", 1])
                        ->fetchAll();
            }

            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/enter/sale", ["MASTER" => NULL, "VCH_SETUP" => $vch, "STATES" => $states]);
            } else {
                $current_window = system_settings::getSetting(system_settings::SALE_WINDOW);
                $this->load_data("main/sale/enter/" . $current_window, ["MASTER" => NULL, "VCH_SETUP" => $vch, "STATES" => $states]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function counter_list() {
        if (Session::is_login()) {
            $this->load("main/sale/enter/counter_list");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function screen_config() {
        if (Session::is_login()) {
            $this->load_data("main/sale/enter/screen", ["row" => $this->saleWindows()]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function set_window() {
        if (Session::is_login()) {
            $this->load_data("main/sale/enter/sale_window_setup", ["row" => $this->saleWindows()]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function saleWindows() {
        $db = new DbCompanyLoader(Config::getDatabase());
        $windows = $db->select([" * "], tableName::WINDOW_CONFIG)->where(["CODE" => "SALE"])->fetchAll() ?: [];

        // Offer the built-in layout even before the company refreshes its window catalog.
        if (!in_array(system_settings::SALE_WITH_FREE_QTY, array_column($windows, "PAGE"), true)) {
            $windows[] = [
                "CODE" => "SALE",
                "NAME" => "Sale with Free Qty",
                "PAGE" => system_settings::SALE_WITH_FREE_QTY,
                "DESCRIPTION" => "Enter billed and free quantities for each item.",
                "IMAGE" => null,
            ];
        }

        return $windows;
    }

    public function sale_print() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "INVOICE_CONFIG")->where(["MODULE" => "SALE"])->fetchAll();

            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/enter/invoice_configure", ["row" => $rowm]);
            } else {
                $this->load_data("main/sale/enter/invoice_configure", ["row" => $rowm]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function screen_config_pos() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => "POS"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/sale/enter/screen" : "main/sale/enter/screen", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function pos($id = 0) {
        Session::apiHeader();
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::POS);
            if ($id > 0) {

                $this->database = Config::getDatabase();

                $dbm = new DbCompanyLoader($this->database);
                $rowm = $dbm->select([" * "], "INV_VOUCHER_MASTER")->where(["ID" => $id])->fetchRow();

                $db1 = new DbCompanyLoader($this->database);
                $row1 = $db1->select([" * "], "LEDGER_MASTER")->where(["NATURE" => "ASSET"])->order("ID", "DESC")->fetchAll();

                $dbg = new DbCompanyLoader($this->database);
                $list = $dbg->select([" * "], "VIEW_INVENTORY_MASTER")->fetchAll();

                $vch_type_db = new DbCompanyLoader($this->database);
                $vch = $vch_type_db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();

                $this->load_data("main/sale/enter/pos", ["product" => $list, "ledger" => $row1, "vch" => $vch, "master" => $rowm]);
            } else {

                $this->database = Config::getDatabase();

                $db1 = new DbCompanyLoader($this->database);
                $row1 = $db1->select([" * "], "LEDGER_MASTER")->where(["NATURE" => "ASSET"])->order("ID", "DESC")->fetchAll();

                $dbg = new DbCompanyLoader($this->database);
                $list = $dbg->select([" * "], "VIEW_INVENTORY_MASTER")->fetchAll();

                $vch_type_db = new DbCompanyLoader($this->database);
                $vch = $vch_type_db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::COUNTER_SALE])->fetchRow();

                $this->load_data("main/sale/enter/pos", ["product" => $list, "ledger" => $row1, "vch" => $vch, "master" => NULL]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function ewaybill() {
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::EWAYBILL);
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_DATEWISE");
            $this->load_data("main/sale/reports/ewaybill", ["report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function einvoice() {
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::EINVOICE);
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("EINVOICE_DATEWISE");
            $this->load_data("main/sale/reports/einvoice", ["report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function datewise() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_DATEWISE");
            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/reports/datewise", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale/reports/datewise", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function create_client($clientId) {
        if (Session::is_login()) {

            $dbc = new Db_Loader_Comp();
            $client = $dbc->select([" * "], "COMPANY")->where(["ID" => $clientId])->fetch_row();

            $db1 = new Db_Loader_Comp();
            $row1 = $db1->select([" * "], "LEDGER_MASTER")->where(["NATURE" => "ASSET"])->order("ID", "DESC")->fetch_all();

            $dbg = new Db_Loader_Comp();
            $list = $dbg->select([" * "], "VIEW_INVENTORY_MASTER")->fetch_all();

            $vch_type_db = new Db_Loader_Comp();
            $vch = $vch_type_db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::SALE])->fetch_row();
            $vch["CLIENT_ID"] = $client["ID"];

            $this->load_data("main/sale/enter/sale", ["product" => $list, "ledger" => $row1, "vch" => $vch, "master" => NULL]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function create_lead($clientId) {
        if (Session::is_login()) {

            $dbc = new Db_Loader_Comp();
            $client = $dbc->select([" * "], "UILEAD_MASTER")->where(["ID" => $clientId])->fetch_row();

            $db1 = new Db_Loader_Comp();
            $row1 = $db1->select([" * "], "LEDGER_MASTER")->where(["NATURE" => "ASSET"])->order("ID", "DESC")->fetch_all();

            $dbg = new Db_Loader_Comp();
            $list = $dbg->select([" * "], "VIEW_INVENTORY_MASTER")->fetch_all();

            $vch_type_db = new Db_Loader_Comp();
            $vch = $vch_type_db->select([" * "], "INV_VOUCHER_TYPES")->where(["ID" => voucherGroup::SALE])->fetch_row();
            $vch["LEAD_ID"] = $client["ID"];

            $this->load_data("main/sale/enter/sale", ["product" => $list, "ledger" => $row1, "vch" => $vch, "master" => NULL]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_summary() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_ITEM_SUMMARY");

            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/reports/item_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale/reports/item_summary", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_details($pricing_id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_ITEM_DETAILS");

            $db1 = new DbCompanyLoader($this->database);
            $item = $db1->select([" * "], "VIEW_INVENTORY_MASTER")->where(["ID" => $pricing_id])->fetchRow();

            if ($item) {
                if (Session::isMobile()) {
                    $this->load_data("main/sale//mobile/reports/item_details", ["report_config" => $data, "item" => $item]);
                } else {
                    $this->load_data("main/sale/reports/item_details", ["report_config" => $data, "item" => $item]);
                }
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_wise_margin() {
        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_ITEM_WISE_MARGIN");


            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/reports/item_wise_margin", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale/reports/item_wise_margin", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function party_summary() {
        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_PARTY_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/reports/party_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale/reports/party_summary", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function partywise_invoice($ledger_id) {

        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_PARTY_WISE_INVOICE");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {


                if (Session::isMobile()) {
                    $this->load_data("main/sale/mobile/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                    $this->load_data("main/sale/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
                }
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function partywise_item($ledger_id) {

        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_PARTY_WISE_ITEM");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {



                if (Session::isMobile()) {
                    $this->load_data("main/sale/mobile/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                    $this->load_data("main/sale/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                }
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function receipt_against_sale() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("RECEIPT_AGAINST_SALE");




            if (Session::isMobile()) {
                $this->load_data("main/sale/mobile/reports/receipt_against_sale", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale/reports/receipt_against_sale", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
