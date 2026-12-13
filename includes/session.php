/*
 * CONTRIBUTION DECLARATION

 * - 70% Individual contribution
 * - 20% AI-assisted contribution
 *
 * Individual contribution:
 * - Defined the session security requirements for C.L.C.
 * - Integrated session management with the database and Remember Me system.
 * - Reviewed and tested the session handling process.
 * - Implemented secure session cookie options.
 *
 * AI contribution:
 * - Assisted with configuring secure PHP session settings.
 * - Assisted with loading the database and Remember Me functions.
 */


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
