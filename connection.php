<?php

// mysqli connection
$dbHost = 'localhost';
$dbName = 'vimanago_db';
$dbPort = '3306';
$dbUsername = 'root';
$dbPassword = 'Sansarani@123';

$con = mysqli_connect($dbHost, $dbUsername, $dbPassword, $dbName, $dbPort);
if (!$con) {
    die('Could not connect: ' . mysqli_connect_error());
}


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Remember Me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $parts = explode(':', $_COOKIE['remember_me'], 2);
    if (count($parts) === 2) {
        $cookie_user_id = mysqli_real_escape_string($con, $parts[0]);
        $cookie_token = $parts[1];
        try {
            $result = mysqli_query($con, "SELECT * FROM users WHERE user_id = '" . $cookie_user_id . "'");
            if ($result && $user = mysqli_fetch_assoc($result)) {
                if ($user['remember_token'] !== null && hash_equals($user['remember_token'], hash('sha256', $cookie_token))) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['user_role_user_role_id'] = $user['user_role_user_role_id'];
                }
            }
        } catch (Exception $e) {
            
        }
    }
}

?>