<?php

class account extends Controller {

    private $database = NULL;

    public function __construct() {
        OpenAuth::routeMiddleware();
        if (Session::is_login()) {
            OpenAuth::authWithJson(Session::getCompanyId(), Session::getUserId());
            $this->database = OpenAuth::getDatabase();
        }
    }

    public function index() {
        
    }

    public function payment() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("PAYMENT_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/payment", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/payment", $viewData);
        }
    }

    public function receipt() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("PAYMENT_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/receipt", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/receipt", $viewData);
        }
    }

    public function journal() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("JOURNAL_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/journal", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/journal", $viewData);
        }
    }

    public function journal_multiline() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("JOURNAL_LIST");
        $this->load_data("accounts/voucher/reports/journal_multiline", ["ledgers" => $this->get_ledger_list(), "report_config" => $data]);
    }

    public function credit_note() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("CREDIT_NOTE_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/creditnote", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/creditnote", $viewData);
        }
    }

    public function debit_note() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("DEBIT_NOTE_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/debitnote", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/debitnote", $viewData);
        }
    }

    public function contra() {
        $rc = new ReportConfig($this->database);
        $data = $rc->fetchReportConfig("CONTRA_LIST");

        $viewData = [
            "ledgers" => $this->get_ledger_list(),
            "report_config" => $data,
            "cost_centers" => $this->get_cost_centers()
        ];

        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/contra", $viewData);
        } else {
            $this->load_data("accounts/voucher/reports/contra", $viewData);
        }
    }

    public function voucher_register() {
        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/voucher_register", []);
        } else {
            $this->load_data("accounts/voucher/reports/voucher_register", []);
        }
    }

    public function journal_register() {
        if (Session::isMobile()) {
            $this->load_data("accounts/voucher/mobile/reports/journal_register", []);
        } else {
            $this->load_data("accounts/voucher/reports/journal_register", []);
        }
    }

    private function get_ledger_list() {
        $db = new DbCompanyLoader($this->database);
        return $db->select([" * "], tableName::V_LEDGER_LIST)->fetchAll();
    }

    private function get_cost_centers() {
        $db = new DbCompanyLoader($this->database);
        return $db->select(["ID", "NAME"], tableName::COST_CENTER_MASTER)->filter("IS_ACTIVE = ?", [1])->fetchAll();
    }

}
