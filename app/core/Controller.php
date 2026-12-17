<?php

class Controller{
    
    public function __construct() {
    }
    
    public function model($model){
        require_once "/app/models/" . $model . ".php";
        return new $model();
    }
    
    public function init_model($model){
        require_once "/app/models/" . $model . ".php";
    }
    

    public function lib($lib){
        require_once "/app/lib/" . $lib . ".php";
        $file   =explode("/", $lib);
        $lib    = end($file);
        return new $lib();
    }
    
    
    public function library($lib, $param){
        require_once "/app/lib/" . $lib . ".php";
        return new $lib( $param );
    }
    
    public function view($view, $data){
        require_once view_path . "/" . $view . ".php";
    }
    
    public function load($view){
        require_once view_path . "/" . $view . ".php";
    }
    
    public function load_data($view, $data){
        require_once view_path . "/" . $view . ".php";
    }
  
}
