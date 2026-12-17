<?php

class ledger extends Controller {

    private $database = NULL;

    public function index() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::ACCOUNTING);
            $country_code = system_settings::getSetting(system_settings::COUNTRY_CODE);
            $states = [];
            if (!empty($country_code)) {
                $db = new DbCompanyLoader($this->database);
                $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                        ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [$country_code, "State", 1])
                        ->fetchAll();
            }
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::LEDGER_LIST);
            if (Session::isMobile()) {
                $this->load_data("accounts/ledger/mobile/reports/ledger_list", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
            } else {
                $this->load_data("accounts/ledger/reports/ledger_list", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function debtots_creditors_list() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                    ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [7, "State", 1])
                    ->fetchAll();

            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::DEBTOR_CREDITOR);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/debtots_creditors_list" : "accounts/ledger/reports/debtots_creditors_list", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function ledger_statement($uuid) {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $ledger = $db->select([" * "], tableName::V_LEDGER_LIST)
                    ->where(["UUID" => $uuid])
                    ->fetchRow();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("LEDGER_STATEMENT_LIST");
            $this->load_data("accounts/ledger/reports/ledger_statement", ["ledger" => $ledger, "report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function get_ledger_groups() {
        $db = new DbCompanyLoader($this->database);
        return $db->select([" * "], tableName::T_LEDGER_GROUP)->where(["IS_ACTIVE" => 1])->fetchAll();
    }

    public function trail_balance() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                    ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [7, "State", 1])
                    ->fetchAll();

            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::TRIAL_BALANCE);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/trail_balance" : "accounts/ledger/reports/trail_balance", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function credit_limit() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                    ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [7, "State", 1])
                    ->fetchAll();

            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("LEDGER_LIST");
            $this->load_data("accounts/ledger/reports/ledger_list_credit_limit", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function aging_analysis() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/ledger/mobile/reports/aging_analysis", []);
            } else {
                $this->load_data("accounts/ledger/reports/aging_analysis", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sundry_debtors() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                    ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [7, "State", 1])
                    ->fetchAll();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::SUNDRY_DEBTORS);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/sundry_debtors" : "accounts/ledger/reports/sundry_debtors", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sundry_creditors() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                    ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [7, "State", 1])
                    ->fetchAll();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::SUNDRY_CREDITORS);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/sundry_creditors" : "accounts/ledger/reports/sundry_creditors", ["report_config" => $data, "ledger_groups" => $this->get_ledger_groups(), 'states' => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function group_summary() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::GROUP_SUMMARY);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/group_summary" : "accounts/ledger/reports/group_summary", ["report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function group_trial_balance() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::GROUP_TRIAL_BALANCE);
            $this->load_data(Session::isMobile() ? "accounts/ledger/mobile/reports/group_trial_balance" : "accounts/ledger/reports/group_trial_balance", ["report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function adjusted_trial_balance() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/ledger/mobile/reports/adjusted_trial_balance", []);
            } else {
                $this->load_data("accounts/ledger/reports/adjusted_trial_balance", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cost_centers() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->load_data("accounts/ledger/reports/cost_centers", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cost_center_report() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $cost_centers = $db->select(["ID", "NAME"], tableName::COST_CENTER_MASTER)->filter("IS_ACTIVE = ?", [1])->fetchAll();
            $this->load_data("accounts/ledger/reports/cost_center_report", ["cost_centers" => $cost_centers]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cost_center_summary() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->load_data("accounts/ledger/reports/cost_center_summary", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
