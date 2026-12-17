<?php

class dashboard_for_saas extends Controller {

    private $database = NULL;

    public function index() {
        
    }

    public function company_stats() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
            return;
        }


        $db = new DbCompanyLoader($this->database);
        $total = $db->select(["COUNT(ID) AS C"], "COMPANY")->fetchRow();
        $active = $db->select(["COUNT(ID) AS C"], "COMPANY")->where(["IS_ACTIVE" => 1])->fetchRow();
        $licensed = $db->select(["COUNT(ID) AS C"], "COMPANY")->where(["IS_LICENCED" => "Y"])->fetchRow();
        $openCompany = $db->select(["COUNT(ID) AS C"], "COMPANY")->where(["IS_LICENCED" => "N"])->fetchRow();

        $monthStart = mktime(0, 0, 0, date("m"), 1, date("Y")) * 1000;
        $now = time() * 1000;
        $monthly = $db->select(["COUNT(ID) AS C"], "COMPANY")
                ->filter(" REGISTER_ON BETWEEN ? AND ? ", [$monthStart, $now])
                ->fetchRow();

        $weekAgo = strtotime("-7 days") * 1000;
        $weekly = $db->select(["COUNT(ID) AS C"], "COMPANY")
                ->filter("( REGISTER_ON BETWEEN ? AND ? )", [$weekAgo, $now])
                ->fetchRow();

        $yesterday = $db->select(["COUNT(ID) AS C"], "COMPANY")
                ->filter(" REGISTER_ON BETWEEN ? AND ? ", [Dates::get_yesterday_duration()[0] * 1000, Dates::get_yesterday_duration()[1] * 1000])
                ->fetchRow();

        echo json_encode([
            "SUCCESS" => 1,
            "TOTAL" => $total['C'],
            "ACTIVE" => $active['C'],
            "LICENSED" => $licensed['C'],
            "UNLICENSED" => $openCompany["C"],
            "COMPANY_MONTH" => $monthly["C"],
            "COMPANY_WEEK" => $weekly["C"],
            "COMPANY_YESTERDAY" => $yesterday["C"]
        ]);
    }

    public function today_signups() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
            return;
        }

        $Date = Dates::get_today_duration();
        $formDate = $Date[0] * 1000;
        $toDate = $Date[1] * 1000;

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select([" * "], "COMPANY")
                        //   ->filter("REGISTER_ON BETWEEN ? AND ?", [$formDate, $toDate])
                        ->order("REGISTER_ON", "DESC")->limit(30)->fetchAll();

        echo json_encode([
            "SUCCESS" => count($rows),
            "MASSAGE" => "TXN_SUCCESS",
            "RS" => $rows
        ]);
    }

    public function today_expiry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
            return;
        }

        // Get today's date start and end in milliseconds
        $Date = Dates::get_today_duration();
        $fromDate = $Date[0] * 1000;
        $toDate = $Date[1] * 1000;

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["*"], "COMPANY")
                ->filter("VALID_TILL BETWEEN ? AND ?", [$fromDate, $toDate])
                ->order("VALID_TILL", "ASC")
                ->fetchAll();

        echo json_encode([
            "SUCCESS" => count($rows),
            "MASSAGE" => "TXN_SUCCESS",
            "RS" => $rows
        ]);
    }

    public function near_expiry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
            return;
        }

        $todayStart = strtotime(date("Y-m-d")) * 1000;
        $sevenDaysLater = strtotime(date("Y-m-d", strtotime("+7 days"))) * 1000;

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["*"], "COMPANY")
                ->filter("VALID_TILL BETWEEN ? AND ?", [$todayStart, $sevenDaysLater])
                ->order("VALID_TILL", "ASC")
                ->fetchAll();

        echo json_encode([
            "SUCCESS" => count($rows),
            "MASSAGE" => "TXN_SUCCESS",
            "RS" => $rows
        ]);
    }

    public function count_lead() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
            return;
        }


        $response = array();
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $count = array();

        $db = new DbCompanyLoader($this->database);
        $ticket = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)->fetchRow();
        $count["TOTAL_LEADS"] = $ticket["TOTAL"];

        $ticket1 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)->where(["CONVERTED" => 1])->fetchRow();
        $count["CLOSED_LEADS"] = $ticket1["TOTAL"];

        $ticket2 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)->where(["CONVERTED" => 0])->fetchRow();
        $count["OPEN_LEADS"] = $ticket2["TOTAL"];

        $ticket3 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)
                ->filter("( CREATE_ON >= ? AND CREATE_ON <= ?)", [mktime(0, 0, 0, date("m"), 1, date("Y"))*1000, time()*1000])
                ->fetchRow();
        $count["LEADS_MONTH"] = $ticket3["TOTAL"];

        $ticket4 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)
                ->filter("( CREATE_ON >= ? AND CREATE_ON <= ?) ", [strtotime("-7 days")*1000, time()*1000])
                ->fetchRow();
        $count["LEADS_WEEK"] = $ticket4["TOTAL"];

        $tickett = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)
                ->filter("( CREATE_ON >= ? AND CREATE_ON <= ?) ", [Dates::get_today_duration()[0]*1000, Dates::get_today_duration()[1]*1000])
                ->fetchRow();
        $count["LEADS_TODAY"] = $tickett["TOTAL"];

        $ticket5 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)
                ->filter("( CREATE_ON >= ? AND CREATE_ON <= ?) ", [Dates::get_yesterday_duration()[0]*1000, Dates::get_yesterday_duration()[1]*1000])
                ->fetchRow();
        $count["LEADS_YESTERDAY"] = $ticket5["TOTAL"];

        $ticket6 = $db->count(" ID ", tableName::SV_VIEW_UILEAD_MASTER)
                ->filter("( CREATE_ON >= ? AND CREATE_ON <= ?) ", [Dates::get_last_month_duration()[0]*1000, Dates::get_last_month_duration()[1]*1000])
                ->fetchRow();
        $count["LEADS_LAST_MONTH"] = $ticket6["TOTAL"];



        echo json_encode($count);

    }

}
