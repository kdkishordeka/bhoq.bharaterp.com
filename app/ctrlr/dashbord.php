<?php

class dashbord extends Controller {

    private $database = null;

    public function index() {
        

    }


    public function screen_config() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "WINDOW_CONFIG")->where(["CODE" => "DASHBOARD"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/dashboard/enter/screen" : "main/dashboard/enter/screen", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
