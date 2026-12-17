<?php

class DbManager {

    private static $connections = [];

    public static function pdo($database) {
        $database = self::normalize($database);
        self::validate($database);
        $key = self::connectionKey($database);

        if (!isset(self::$connections[$key])) {
            self::$connections[$key] = self::connectWithFallback($database);
        }

        return self::$connections[$key];
    }

    public static function reset() {
        self::$connections = [];
    }

    private static function connectWithFallback($database) {
        $optionsWithPersistent = [
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $optionsNonPersistent = [
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $candidates = self::buildCandidateConfigs($database);
        $lastException = null;

        foreach ($candidates as $cand) {
            foreach ([$optionsWithPersistent, $optionsNonPersistent] as $opts) {
                try {
                    $dsn = self::dsn($cand);
                    return new PDO(
                            $dsn, $cand["DB_USER_NAME"], $cand["DB_PASSWORD"], $opts
                    );
                } catch (PDOException $e) {
                    $lastException = $e;
                }
            }
        }

        if ($lastException) {
            throw $lastException;
        }

        throw new Exception("Unable to connect to database server.");
    }

    private static function buildCandidateConfigs($database) {
        $candidates = [$database];
        $originalHost = isset($database["HOST_NAME"]) ? trim($database["HOST_NAME"]) : "";
        $hostLower = strtolower($originalHost);

        $hostList = [];
        if ($originalHost !== "") {
            $hostList[] = $originalHost;
        }

        if (in_array($hostLower, ["localhost", "127.0.0.1", "::1"], true)) {
            if ($hostLower !== "127.0.0.1")
                $hostList[] = "127.0.0.1";
            if ($hostLower !== "localhost")
                $hostList[] = "localhost";
            if (class_exists("Config") && defined("Config::HOSTINGER_MYSQL_HOST")) {
                $hostList[] = Config::HOSTINGER_MYSQL_HOST;
            }
        } else {
            $hostList[] = "127.0.0.1";
            $hostList[] = "localhost";
        }

        $hostList = array_unique($hostList);

        foreach ($hostList as $h) {
            $copy = $database;
            $copy["HOST_NAME"] = $h;
            unset($copy["DB_SOCKET"], $copy["MYSQL_SOCKET"], $copy["UNIX_SOCKET"]);
            $candidates[] = $copy;
        }

        if (empty($database["DB_SOCKET"]) && empty($database["MYSQL_SOCKET"]) && empty($database["UNIX_SOCKET"])) {
            $socketPaths = [
                "/tmp/mysql.sock",
                "/var/run/mysqld/mysqld.sock",
                "/var/lib/mysql/mysql.sock"
            ];
            foreach ($socketPaths as $sock) {
                if (@file_exists($sock)) {
                    $copy = $database;
                    $copy["UNIX_SOCKET"] = $sock;
                    $candidates[] = $copy;
                }
            }
        }

        return $candidates;
    }

    private static function normalize($database) {
        if (class_exists("Config") && method_exists("Config", "normalizeDatabase")) {
            return Config::normalizeDatabase($database);
        }

        return $database;
    }

    private static function validate($database) {
        if (!isset($database["HOST_NAME"]) ||
                !isset($database["DB_USER_NAME"]) ||
                !isset($database["DB_PASSWORD"]) ||
                !isset($database["DATABASE_NAME"])) {
            throw new Exception("Database configuration is missing.");
        }
    }

    private static function dsn($database) {
        $charset = isset($database["DB_CHARSET"]) ? $database["DB_CHARSET"] : "utf8";

        foreach (["DB_SOCKET", "MYSQL_SOCKET", "UNIX_SOCKET"] as $key) {
            if (!empty($database[$key])) {
                return "mysql:unix_socket={$database[$key]};dbname={$database["DATABASE_NAME"]};charset={$charset}";
            }
        }

        $dsn = "mysql:host={$database["HOST_NAME"]}";
        if (!empty($database["DB_PORT"])) {
            $dsn .= ";port=" . intval($database["DB_PORT"]);
        }

        return $dsn . ";dbname={$database["DATABASE_NAME"]};charset={$charset}";
    }

    private static function connectionKey($database) {
        return md5(implode("|", [
            isset($database["HOST_NAME"]) ? $database["HOST_NAME"] : "",
            isset($database["DB_PORT"]) ? $database["DB_PORT"] : "",
            isset($database["DB_SOCKET"]) ? $database["DB_SOCKET"] : "",
            isset($database["MYSQL_SOCKET"]) ? $database["MYSQL_SOCKET"] : "",
            isset($database["UNIX_SOCKET"]) ? $database["UNIX_SOCKET"] : "",
            $database["DATABASE_NAME"],
            $database["DB_USER_NAME"],
            $database["DB_PASSWORD"],
            isset($database["DB_CHARSET"]) ? $database["DB_CHARSET"] : "utf8",
        ]));
    }

}
