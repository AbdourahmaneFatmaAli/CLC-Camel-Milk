
/*
*Individual: 100%
*/
<?php

require_once __DIR__ . '/includes/session.php';

// Clear the current browser's Remember Me token.
clcClearRememberToken($pdo);

// Clear all session data.
$_SESSION = [];

// Expire the session cookie.
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]
    );
}

// Destroy the session.
session_destroy();

// Redirect to login.
header('Location: pages/login/login.php');
exit();
