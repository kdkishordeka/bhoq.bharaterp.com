<?php

class stock_adj_out extends Controller {

    private $database = null;
    private $reportConfigFallbacks = [
        "STOCK_ADJ_OUT_DATEWISE" => "SALE_DATEWISE",
        "STOCK_ADJ_OUT_ITEM_SUMMARY" => "SALE_RETURN_ITEM_SUMMARY",
        "STOCK_ADJ_OUT_ITEM_DETAILS" => "SALE_RETURN_ITEM_DETAILS",
        "STOCK_ADJ_OUT_PARTY_SUMMARY" => "SALE_RETURN_PARTY_SUMMARY",
        "STOCK_ADJ_OUT_PARTY_WISE_INVOICE" => "SALE_RETURN_PARTY_WISE_INVOICE",
        "STOCK_ADJ_OUT_PARTY_WISE_ITEM" => "SALE_RETURN_PARTY_WISE_ITEM",
    ];

    private function fetchReportConfig($report_id) {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig($report_id);
        if (!$data && isset($this->reportConfigFallbacks[$report_id])) {
            $data = $rc->fetchReportConfig($this->reportConfigFallbacks[$report_id]);
        }
        return $data;
    }

    public function index() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::ADJUSTMENT_OUT, 1])
                    ->fetchRow();

          //  $current_window = system_settings::getSetting(system_settings::S);            
            $current_window = "stock_adjustment_out";            
            $this->load_data("main/stock_adj_out/enter/".$current_window, ["MASTER" => NULL, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function screen_config() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => "STOCK ADJUSTMENT OUT"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/stock_adj_out/enter/screen" : "main/stock_adj_out/enter/screen", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function prints() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "INVOICE_CONFIG")->where(["MODULE" => "STOCK ADJUSTMENT OUT"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/stock_adj_out/enter/invoice_configure" : "main/stock_adj_out/enter/invoice_configure", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sale_print() {
        $this->prints();
    }


    public function datewise() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_DATEWISE");
            
            
            if(Session::isMobile()){
            $this->load_data("main/stock_adj_out/mobile/reports/datewise", ["report_config" => $data]);
            } else {
            $this->load_data("main/stock_adj_out/reports/datewise", ["report_config" => $data]);
            }
            
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_summary() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_ITEM_SUMMARY");
            
            if(Session::isMobile()){
            $this->load_data("main/stock_adj_out/mobile/reports/item_summary", ["report_config" => $data]);
            } else {
            $this->load_data("main/stock_adj_out/reports/item_summary", ["report_config" => $data]);
            }
            
            
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_details($pricing_id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_ITEM_DETAILS");

            $db1 = new DbCompanyLoader($this->database);
            $item = $db1->select([" * "], tableName::V_INVENTORY_MASTER)
                    ->where(["ID" => $pricing_id])
                    ->fetchRow();
            
            
            
            if(Session::isMobile()){
            $this->load_data("main/stock_adj_out/mobile/reports/item_details", ["report_config" => $data, "item" => $item]);
            } else {
            $this->load_data("main/stock_adj_out/reports/item_details", ["report_config" => $data, "item" => $item]);
            }
            
            
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function party_summary() {
        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_PARTY_SUMMARY");
            if (Session::isMobile()) {
                $this->load_data("main/stock_adj_out/mobile/reports/party_summary", ["report_config" => $data]);
            } else {
                $this->load_data("main/stock_adj_out/reports/party_summary", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function partywise_invoice($ledger_id) {

        if (Session::is_login()) {

            $this->database = Config::getDatabase();
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_PARTY_WISE_INVOICE");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {
                if (Session::isMobile()) {
                    $this->load_data("main/stock_adj_out/mobile/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                    $this->load_data("main/stock_adj_out/reports/partywise_invoice", ["report_config" => $data, "ledger" => $ledger]);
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
            $data = $this->fetchReportConfig("STOCK_ADJ_OUT_PARTY_WISE_ITEM");

            $db1 = new DbCompanyLoader($this->database);
            $ledger = $db1->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $ledger_id])->fetchRow();
            if ($ledger) {
                
                if (Session::isMobile()) {
                $this->load_data("main/stock_adj_out/mobile/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                } else {
                $this->load_data("main/stock_adj_out/reports/partywise_item", ["report_config" => $data, "ledger" => $ledger]);
                }
                
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }


}

