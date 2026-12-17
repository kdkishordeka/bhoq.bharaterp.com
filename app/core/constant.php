<?php
$path = $_SERVER["DOCUMENT_ROOT"]."";
define("base_path", $path);
define("view_path", $path. "/app/views");
define("image_path", "/web/assets/img/");
define("css_path", "/web/assets/css/");
define("js_path", "/web/assets/js/");
define("image_path_site", "/web/img/");
define("css_path_site", "/web/css/");
define("js_path_site", "/web/js/");
define("jwt_secret_key", Config::env("JWT_SECRET_KEY"));
define("app_name", "DulonERP");
define("app_phone", "+91 88769 96636");
define("app_email", "info@dulonerp.com");
define("appkey", Config::env("APP_KEY"));
define("authkey", Config::env("APP_AUTH_KEY"));
define("OPENMARKETING_BASE_URL", "https://openmarketing.in");
define("OPENMARKETING_API_KEY", Config::env("OPENMARKETING_API_KEY"));
define("DB_VERSION", 15102025);

define("site_link", "https://appnew.uniqitech.com");
define("industry", "");

date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);


define("IS_PRODUCTION", 0);

if (!defined("RECURRING_CRON_SECRET")) {
    define("RECURRING_CRON_SECRET", Config::env("RECURRING_CRON_SECRET"));
}
