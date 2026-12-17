<?php

class financial extends Controller {

    private $database = NULL;

    public function index() {
        // Default redirect or dashboard
        header("Location: /financial/profit_loss");
    }

    public function fixed_assets() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/fixed_assets", []);
            } else {
                $this->load_data("accounts/financial/fixed_assets", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function profit_loss() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PROFIT_LOSS"); // Placeholder config
            // We reuse the ledger layout styling or create a new one
            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/profit_loss", ["report_config" => $data]);
            } else {
                $this->load_data("accounts/financial/profit_loss", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function trading_account() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PROFIT_LOSS");

            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/trading_account", ["report_config" => $data]);
            } else {
                $this->load_data("accounts/financial/trading_account", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cash_book() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/cash_book", []);
            } else {
                $this->load_data("accounts/financial/cash_book", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function balance_sheet() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("BALANCE_SHEET"); // Placeholder config

            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/balance_sheet", ["report_config" => $data]);
            } else {
                $this->load_data("accounts/financial/balance_sheet", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cash_flow() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("CASH_FLOW");

            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/cash_flow", ["report_config" => $data]);
            } else {
                $this->load_data("accounts/financial/cash_flow", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function gstr1() {
        header('Location: ' . (Session::is_login() ? '/gst_report/gstr1_summary' : '/user/signin'));
        exit();
    }

    public function day_book() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig(ReportConfig::DAY_BOOK);
            $this->load_data(Session::isMobile() ? "accounts/financial/mobile/day_book" : "accounts/financial/day_book", ["report_config" => $data]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function income_expenditure() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/income_expenditure", []);
            } else {
                $this->load_data("accounts/financial/income_expenditure", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function opening_balance_sheet() {
        Session::apiHeader();
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("accounts/financial/mobile/opening_balance_sheet", []);
            } else {
                $this->load_data("accounts/financial/opening_balance_sheet", []);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function recurring() {
        if (Session::is_login()) {
            $this->load_data("accounts/financial/recurring", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function forex_revaluation() {
        if (Session::is_login()) {
            $this->load_data("accounts/financial/forex_revaluation", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
