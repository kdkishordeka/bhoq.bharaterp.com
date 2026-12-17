<?php

class admin extends Controller {

    public function index() {
        
    }

    public function company() {
        if (Session::is_login() && ( Session::getUserPhone() == 7002274977 || Session::getUserPhone() == 8811805947 || Session::getUserPhone() == 8638152830)) {
            $this->load("admin/company");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function database() {
        if (Session::is_login() && ( Session::getUserPhone() == 7002274977 || Session::getUserPhone() == 8811805947 || Session::getUserPhone() == 8638152830)) {
            $this->load("admin/database");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
