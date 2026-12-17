<?php

class lang extends Controller {

    public function index() {
        $this->load("settings/language/index");
    }

    public function view($code) {
        $db_load = new DbCompanyLoader(Config::getDatabase());
        $english_keys = $db_load->select([" * "], "TRANSLATIONS")->where(["LANG_CODE" => $code])
                ->fetchAll();
        
        $db_load1 = new DbCompanyLoader(Config::getDatabase());
        $master = $db_load1->select([" * "], "LANGUAGES")->where(["CODE" => $code])->fetchRow();
        $this->load_data("settings/language/lang_view", ["list" => $english_keys, "master" => $master]);
    }

}
