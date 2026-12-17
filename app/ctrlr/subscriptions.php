<?php

class subscriptions extends Controller {

    public function index() {
        if (Session::is_login()) {
            if (class_exists('AccessGuard') && class_exists('Module')) {
                AccessGuard::requireModule(Module::SUBSCRIPTIONS);
            }
            $this->load("subscriptions/index");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function create() {
        if (Session::is_login()) {
            if (class_exists('AccessGuard') && class_exists('Module')) {
                AccessGuard::requireModule(Module::SUBSCRIPTIONS);
            }
            $country_code = system_settings::getSetting(system_settings::COUNTRY_CODE);
            $states = [];
            if (!empty($country_code)) {
                $db = new DbCompanyLoader($this->database);
                $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                        ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [$country_code, "State", 1])
                        ->fetchAll();
            }
            $this->load_data("subscriptions/create", ["STATES" => $states]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
