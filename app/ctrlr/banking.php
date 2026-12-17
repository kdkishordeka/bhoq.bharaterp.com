<?php

class banking extends Controller {
    public function __construct() {
        parent::__construct();
    }

    public function reconcile() {
        $this->view('banking/reconcile');
    }
    
    public function summary() {
        $this->view('banking/summary');
    }

    public function brs_report() {
        $this->view('banking/brs_report');
    }

    public function bank_feeds() {
        $this->view('banking/bank_feeds');
    }

    public function cheques() {
        if (Session::is_login()) {
                 $this->load_data("accounts/banking/cheques", []);
         
        } else {
             header("Location: /user/signin");
             exit();
        }
    }
}
