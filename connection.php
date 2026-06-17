<?php

$localConfigFile = __DIR__ . '/connection.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

class DatabaseResult {
    private mysqli_result $result;

    public function __construct(mysqli_result $result) {
        $this->result = $result;
    }

    public function fetch($mode = null) {
        return $this->result->fetch_assoc();
    }

    public function fetchAll($mode = null) {
        return $this->result->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchColumn() {
        $row = $this->result->fetch_row();
        if ($row === null) {
            return false;
        }
        return $row[0];
    }
}

class DatabaseConnection {
    private mysqli $connection;
    private bool $inTransaction = false;

    public function __construct() {
        $dbHost = defined('DB_HOST') ? DB_HOST : 'localhost';
        $dbName = defined('DB_NAME') ? DB_NAME : 'vimanago_db';
        $dbPort = defined('DB_PORT') ? (int) DB_PORT : 3306;
        $dbCharset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
        $dbUsername = defined('DB_USER') ? DB_USER : 'root';
        $dbPassword = defined('DB_PASSWORD') ? DB_PASSWORD : '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($dbHost, $dbUsername, $dbPassword, $dbName, $dbPort);
        $this->connection->set_charset($dbCharset);
    }

    public function query(string $sql) {
        $result = $this->connection->query($sql);
        if ($result instanceof mysqli_result) {
            return new DatabaseResult($result);
        }
        return $result;
    }

    public function exec(string $sql) {
        $this->connection->query($sql);
        return $this->connection->affected_rows;
    }

    public function beginTransaction() {
        $this->connection->begin_transaction();
        $this->inTransaction = true;
    }

    public function commit() {
        $this->connection->commit();
        $this->inTransaction = false;
    }

    public function rollBack() {
        $this->connection->rollback();
        $this->inTransaction = false;
    }

    public function inTransaction() {
        return $this->inTransaction;
    }

    public function lastInsertId() {
        return $this->connection->insert_id;
    }
}

class Database {

    public static $connection;

    public static function getPDO() {
        if (!isset(self::$connection)) {
            self::$connection = new DatabaseConnection();
        }
        return self::$connection;
    }

    public static function setUpConnection() {
        self::getPDO();
    }

    public static function iud($q) {
        $db = self::getPDO();
        return $db->exec($q);
    }

    public static function search($q) {
        $db = self::getPDO();
        return $db->query($q);
    }

}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-login via Remember Me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $parts = explode(':', $_COOKIE['remember_me'], 2);
    if (count($parts) === 2) {
        $cookie_user_id = $parts[0];
        $cookie_token = $parts[1];
        try {
            $result = Database::search("SELECT * FROM users WHERE user_id = '" . $cookie_user_id . "'");
            if ($result && $user = $result->fetch()) {
                if ($user['remember_token'] !== null && hash_equals($user['remember_token'], hash('sha256', $cookie_token))) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role_user_role_id'] = $user['user_role_user_role_id'];
                }
            }
        } catch (Exception $e) {
            // Ignore connection or query failures
        }
    }
}

?>