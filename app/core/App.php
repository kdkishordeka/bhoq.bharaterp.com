<?php
class App
{
    protected $ctrlr    = "ctrlr";
    protected $control  = "home";
    protected $method   = "index";    
    protected $param    = [];
    protected $language;
    
    public function __construct() {
        Session::init();
        $url = $this->parseUrl();
        error_reporting(0);
        ini_set('display_errors', 0);
        $removedPage = $this->ctrlr === "ctrlr" && isset($url[0], $url[1])
                && in_array(strtolower($url[0] . '/' . $url[1]), ['order/order_dashboard', 'setting/integrations'], true);
        if ($removedPage || (!empty($url[0]) && !is_file("app/{$this->ctrlr}/{$url[0]}.php"))) {
            $this->notFound();
            return;
        }
        if (!empty($url[0])) {
            $this->control = $url[0];
            unset($url[0]);
        }

        require_once "app/{$this->ctrlr}/{$this->control}.php";
        $this->control = new $this->control;

        if (isset($url[1]) && method_exists($this->control, $url[1])) {
            $this->method = $url[1];
            unset($url[1]);
        }

        $handler = [$this->control, $this->method];
        if (!is_callable($handler)) {
            $this->notFound();
            return;
        }

        $this->param = $url ? array_values($url) : [];
        call_user_func_array($handler, $this->param);
    }

    private function notFound() {
        http_response_code(404);
        if ($this->ctrlr === "req") {
            Session::apiHeader();
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "NOT_FOUND"]);
        } else {
            echo "Page not found.";
        }
    }

    public function parseUrl(){
        if(isset($_GET["url"])){
            $this->ctrlr = "ctrlr";
            return explode("/", filter_var(rtrim($_GET["url"] , "/"), FILTER_SANITIZE_URL));
        }
        if(isset($_GET["q"])){
            $this->ctrlr = "req";
            return explode("/", filter_var(rtrim($_GET["q"] , "/"), FILTER_SANITIZE_URL));
        }
    }
    
}
