<?php

class cupons extends Controller {

    private $database = null;


    public function index() {
        if (Session::is_login()) {
            $this->load("main/cupons/reports/cupons_list");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function usage_report() {
        if (Session::is_login()) {
            $this->load("main/cupons/reports/coupon_usage_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
