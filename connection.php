<?php

$localConfigFile = __DIR__ . '/connection.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

class Database {

    public static $connection;

    /**
     * Get the PDO database connection instance.
     * @return PDO
     */
    public static function getPDO() {
        if (!isset(self::$connection)) {
            $dbHost = defined('DB_HOST') ? DB_HOST : 'localhost';
            $dbName = defined('DB_NAME') ? DB_NAME : 'vimanago_db';
            $dbPort = defined('DB_PORT') ? DB_PORT : '3306';
            $dbCharset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
            $dbUsername = defined('DB_USER') ? DB_USER : 'root';
            $dbPassword = defined('DB_PASSWORD') ? DB_PASSWORD : '';

            $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset};port={$dbPort}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            self::$connection = new PDO($dsn, $dbUsername, $dbPassword, $options);
        }
        return self::$connection;
    }

    public static function setUpConnection() {
        self::getPDO();
    }

    public static function iud($q) {
        $pdo = self::getPDO();
        return $pdo->exec($q);
    }

    public static function search($q) {
        $pdo = self::getPDO();
        return $pdo->query($q);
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