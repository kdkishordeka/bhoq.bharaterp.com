<?php


class auth extends Controller {

        public function index(){
        if(Session::is_login()){
        $this->load_data("auth/reports/index", ["list" => $row1]);
        }
        
    }
    

}
