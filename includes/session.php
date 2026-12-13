<?php

// Prevent PHP from exposing its version in session-related headers.
ini_set('expose_php', '0');

// Configure secure session settings before starting the session.
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/~fatma.abdourahmane/clc/',
        'secure' => (
            !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        ),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Load the database connection.
require_once __DIR__ . '/../config/db.php';

// Load Remember Me functions.
require_once __DIR__ . '/remember_me.php';

// Restore a customer session if a valid Remember Me cookie exists.
clcRestoreRememberedCustomer($pdo);