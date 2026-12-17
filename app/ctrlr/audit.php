<?php

class audit extends Controller {
    public function __construct() {
        parent::__construct();
    }

    public function index() {
        $this->view('accounts/audit/index');
    }

    public function trail() {
        $this->view('accounts/audit/trail');
    }

}
