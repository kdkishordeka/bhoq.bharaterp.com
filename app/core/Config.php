<?php

class Config {

    const APP_NAME = "ALL_APP_TEST";
    const HOSTINGER_MYSQL_HOST = "193.203.184.147";

    public static function getServerDb() {
        Session::init();
        return self::databaseConfig(
                        "u171488094_tcrm", "u171488094_tcrm", self::env("APP_AUTH_DB_PASSWORD")
        );
    }

    public static function getDatabase() {
        Session::init();
        $com = Session::getArr(Session::COMPANY_DETAIL);

        if (empty($com) || !is_array($com)) {
            if (class_exists('OpenAuth') && !empty(OpenAuth::getResult())) {
                $com = OpenAuth::getResult();
            }
        }

        if (empty($com) || !is_array($com)) {
            return self::getDemoDatabase();
        }

        if (intval(isset($com["IS_DATABASE"]) ? $com["IS_DATABASE"] : 0) == 0) {
            return self::getDemoDatabase();
        }

        if (intval($com["IS_DATABASE"]) > 0) {
            $database = [];
            $database["DATABASE_NAME"] = $com["DATABASE_NAME"];
            $database["HOST_NAME"] = $com["HOST_NAME"];
            $database["DB_USER_NAME"] = $com["DB_USER_NAME"];
            $database["DB_PASSWORD"] = $com["DB_PASSWORD"];
            return self::normalizeDatabase($database);
        }

        return self::getDemoDatabase();
    }

    public static function getGlobalDatabase() {
        return self::databaseConfig(
                        "u171488094_allapp", "u171488094_allapp", self::env("APP_GLOBAL_DB_PASSWORD")
        );
    }

    public static function getDemoDatabase() {
        return self::databaseConfig(
                        "bhar_app_demo", "bhar_app_demo", self::env("APP_DEMO_DB_PASSWORD")
        );
    }

    public static function getAuthDatabase() {
        return self::databaseConfig(
                        "u171488094_tcrm", "u171488094_tcrm", self::env("APP_AUTH_DB_PASSWORD")
        );
    }

    public static function normalizeDatabase($database) {
        if (!is_array($database)) {
            return $database;
        }

        if (isset($database["HOST_NAME"]) && self::shouldReplaceLocalHost($database["HOST_NAME"])) {
            $database["HOST_NAME"] = self::mysqlHost();
        }

        return $database;
    }

    private static function databaseConfig($databaseName, $username, $password, $host = "localhost") {
        $database = array();
        $database["HOST_NAME"] = $host;
        $database["DB_USER_NAME"] = $username;
        $database["DB_PASSWORD"] = $password;
        $database["DATABASE_NAME"] = $databaseName;
        return self::normalizeDatabase($database);
    }

    private static function shouldReplaceLocalHost($host) {
        $host = strtolower(trim($host));
        return self::isHostingerRuntime() && in_array($host, array("localhost", "127.0.0.1", "::1"), true);
    }

    private static function mysqlHost() {
        if (defined("MYSQL_HOST_OVERRIDE") && MYSQL_HOST_OVERRIDE) {
            return MYSQL_HOST_OVERRIDE;
        }

        $envHost = self::env("MYSQL_HOST");
        if (!empty($envHost)) {
            return $envHost;
        }

        return self::HOSTINGER_MYSQL_HOST;
    }

    public static function env($key) {
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== "") {
            return $_SERVER[$key];
        }

        if (isset($_ENV[$key]) && $_ENV[$key] !== "") {
            return $_ENV[$key];
        }

        $value = getenv($key);
        return $value === false ? "" : $value;
    }

    private static function isHostingerRuntime() {
        $serverName = isset($_SERVER["SERVER_NAME"]) ? strtolower($_SERVER["SERVER_NAME"]) : "";
        if (strpos($serverName, "uniqitech.com") !== false) {
            return true;
        }

        $paths = array(
            isset($_SERVER["DOCUMENT_ROOT"]) ? $_SERVER["DOCUMENT_ROOT"] : "",
            isset($_SERVER["SCRIPT_FILENAME"]) ? $_SERVER["SCRIPT_FILENAME"] : "",
            getcwd(),
            __DIR__,
        );

        foreach ($paths as $path) {
            $path = str_replace("\\", "/", strtolower($path));
            if (strpos($path, "/home/u171488094/") !== false) {
                return true;
            }
        }

        return false;
    }

}
