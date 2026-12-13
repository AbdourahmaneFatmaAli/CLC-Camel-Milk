/*
 * Contribution:
 * individual: 0%
 * AI Assistance: 100%
 *
 * Implemented the logout functionality, including POST request
 * validation, CSRF token verification, session data clearing,
 * session cookie expiration, session destruction, and redirection
 * to the login page.
 */
<?php

require_once __DIR__ . '/../../includes/session.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Verify the CSRF token
$submitted_token = $_POST['csrf_token'] ?? '';

$valid_tokens = [
    $_SESSION['csrf_token'] ?? '',
    $_SESSION['customers_csrf'] ?? '',
    $_SESSION['orders_csrf'] ?? ''
];

$is_valid = false;

foreach ($valid_tokens as $token) {
    if (
        $submitted_token !== '' &&
        is_string($token) &&
        $token !== '' &&
        hash_equals($token, $submitted_token)
    ) {
        $is_valid = true;
        break;
    }
}

if (!$is_valid) {
    http_response_code(403);
    exit('Invalid logout request.');
}

// Clear all session data
$_SESSION = [];

// Expire the session cookie
if (ini_get('session.use_cookies')) {

    $cookie_params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $cookie_params['path'],
            'domain' => $cookie_params['domain'],
            'secure' => $cookie_params['secure'],
            'httponly' => $cookie_params['httponly'],
            'samesite' => $cookie_params['samesite'] ?? 'Lax'
        ]
    );
}

// Destroy the session
session_destroy();

// Redirect the customer to the login page
header("Location: ../login/login.php");
exit();

?>
