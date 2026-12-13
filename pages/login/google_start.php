/*

 * individual: 30%
 * AI Assistance: 70%
 *
 * Implemented the Google OAuth sign-in initiation process,
 * including credential checks.
 *
 * AI assistance supported the implementation and code structure,secure state generation for
 * CSRF protection, authorization URL construction, and
 * redirection to Google's authentication service.
*/<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/google.php';

if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
    exit('Google login credentials are missing.');
}

// Generate a secure state value to protect against CSRF.
$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account'
];

$googleUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' .
    http_build_query($params);

header('Location: ' . $googleUrl);
exit;
