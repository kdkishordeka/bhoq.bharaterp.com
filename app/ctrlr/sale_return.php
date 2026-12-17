<?php

class sale_return extends Controller {

    private $database = null;

    public function index() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::SALE_RETURN, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::SALE_RETURN_WINDOW);            
            $this->load_data("main/sale_return/enter/".$current_window, ["MASTER" => NULL, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function screen_config() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => "SALE RETURN"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/sale_return/enter/screen" : "main/sale_return/enter/screen", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sale_print() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "INVOICE_CONFIG")->where(["MODULE" => "SALE RETURN"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/sale_return/enter/invoice_configure" : "main/sale_return/enter/invoice_configure", ["row" => $rowm]);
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
            
            
            if(Session::isMobile()){
            $this->load_data("main/sale_return/mobile/reports/datewise", ["report_config" => $data]);
            } else {
            $this->load_data("main/sale_return/reports/datewise", ["report_config" => $data]);
            }
            
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_summary() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SALE_RETURN_ITEM_SUMMARY");
            
            if(Session::isMobile()){
            $this->load_data("main/sale_return/mobile/reports/item_summary", ["report_config" => $data]);
            } else {
            $this->load_data("main/sale_return/reports/item_summary", ["report_config" => $data]);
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
            $data = $rc->fetchReportConfig("SALE_RETURN_ITEM_DETAILS");

            $db1 = new DbCompanyLoader($this->database);
            $item = $db1->select([" * "], tableName::V_INVENTORY_MASTER)
                    ->where(["ID" => $pricing_id])
                    ->fetchRow();
            
            
            
            if(Session::isMobile()){
            $this->load_data("main/sale_return/mobile/reports/item_details", ["report_config" => $data, "item" => $item]);
            } else {
            $this->load_data("main/sale_return/reports/item_details", ["report_config" => $data, "item" => $item]);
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
            $data = $rc->fetchReportConfig("SALE_RETURN_PARTY_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/sale_return/mobile/reports/party_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/sale_return/reports/party_summary", ["report_config" => $data]);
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
            $data = $rc->fetchReportConfig("SALE_RETURN_PARTY_WISE_INVOICE");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {
                if (Session::isMobile()) {
                    $this->load_data("main/sale_return/mobile/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                    $this->load_data("main/sale_return/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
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
            $data = $rc->fetchReportConfig("SALE_RETURN_PARTY_WISE_ITEM");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {
                
                if (Session::isMobile()) {
                $this->load_data("main/sale_return/mobile/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                $this->load_data("main/sale_return/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                }
                
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }


}
