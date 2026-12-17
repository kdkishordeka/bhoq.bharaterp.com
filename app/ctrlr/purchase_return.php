<?php

class purchase_return extends Controller {

    private $database = null;

    public function index() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::PURCHASE_RETURN, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::PURCHASE_RETURN_WINDOW);            
            $this->load_data("main/purchase_return/enter/".$current_window, ["MASTER" => NULL, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }


    public function screen_config() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => "PURCHASE RETURN"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/purchase_return/enter/screen" : "main/purchase_return/enter/screen", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase_return_print() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "INVOICE_CONFIG")->where(["MODULE" => "SALE"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/purchase_return/enter/invoice_configure" : "main/purchase_return/enter/invoice_configure", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }



    public function datewise() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PURCHASE_RETURN_DATEWISE");
            
            
            
            
            if(Session::isMobile()){
            $this->load_data("main/purchase_return/mobile/reports/datewise", ["report_config" => $data]);
            } else {
            $this->load_data("main/purchase_return/reports/datewise", ["report_config" => $data]);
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
            $data = $rc->fetchReportConfig("SALE_ITEM_SUMMARY");
            
            
            
            if(Session::isMobile()){
            $this->load_data("main/purchase_return/mobile/reports/item_summary", ["report_config" => $data]);
            } else {
            $this->load_data("main/purchase_return/reports/item_summary", ["report_config" => $data]);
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
            $item = $db1->select([" * "], tableName::V_INVENTORY_MASTER)
                    ->where(["ID" => $pricing_id])
                    ->fetchRow();
            
            
            
            
            if(Session::isMobile()){
            $this->load_data("main/purchase_return/mobile/reports/item_details", ["report_config" => $data, "item" => $item]);
            } else {
            $this->load_data("main/purchase_return/reports/item_details", ["report_config" => $data, "item" => $item]);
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

            if(Session::isMobile()){
            $this->load_data("main/purchase_return/mobile/reports/party_summary", ["report_config" => $data]);
            } else {
            $this->load_data("main/purchase_return/reports/party_summary", ["report_config" => $data]);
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
                
                
            if(Session::isMobile()){
                $this->load_data("main/purchase_return/mobile/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
            } else {
                $this->load_data("main/purchase_return/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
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
                
                
            if(Session::isMobile()){
                $this->load_data("main/purchase_return/mobile/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
            } else {
                $this->load_data("main/purchase_return/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
            }
                
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

  
}
