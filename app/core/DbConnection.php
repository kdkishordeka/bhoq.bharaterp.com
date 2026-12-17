<?php

class DbConnection extends PDO
{
    protected $servername = "";
    protected $username = "";
    protected $password = "";
    protected $dbname = "";

    public function __construct($database)
    {
        if (
            !isset($database["HOST_NAME"]) ||
            !isset($database["DB_USER_NAME"]) ||
            !isset($database["DB_PASSWORD"]) ||
            !isset($database["DATABASE_NAME"])
        ) {
            throw new Exception("Database configuration is missing.");
        }

        $this->servername = $this->normalizeHost($database["HOST_NAME"]);
        $this->username = $database["DB_USER_NAME"];
        $this->password = $database["DB_PASSWORD"];
        $this->dbname = $database["DATABASE_NAME"];

        parent::__construct(
            $this->buildDsn($database),
            $this->username,
            $this->password,
            [
                PDO::ATTR_PERSISTENT => true,
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    private function buildDsn($database)
    {
        $charset = isset($database["DB_CHARSET"]) ? $database["DB_CHARSET"] : "utf8";
        $socket = "";
        $socketKeys = array("DB_SOCKET", "MYSQL_SOCKET", "UNIX_SOCKET");

        foreach ($socketKeys as $key) {
            if (!empty($database[$key])) {
                $socket = $database[$key];
                break;
            }
        }

        if ($socket !== "") {
            return "mysql:unix_socket={$socket};dbname={$this->dbname};charset={$charset}";
        }

        $dsn = "mysql:host={$this->servername}";
        if (!empty($database["DB_PORT"])) {
            $dsn .= ";port=" . intval($database["DB_PORT"]);
        }

        return $dsn . ";dbname={$this->dbname};charset={$charset}";
    }

    private function normalizeHost($host)
    {
        if ($host === "localhost" && DIRECTORY_SEPARATOR !== "\\") {
            return "srv1646.hstgr.io";
        }

        return $host;
    }
}
