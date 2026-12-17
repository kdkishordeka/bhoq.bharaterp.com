<?php

class budget extends Controller {

    private $database = NULL;

    public function index() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->load_data("accounts/budget/list", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function create() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->load_data("accounts/budget/create", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function variance() {
        Session::apiHeader();
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->load_data("accounts/budget/variance", []);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
