/*

 * individual: 75%
 * AI Assistance:25%
 *
 * Implemented the Google OAuth callback, including authorization
 * state validation, access token exchange, Google account
 * verification, customer account creation and linking, AI assisted with database
 * transactions, account status checks, and secure session
 * management.
 */

<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/google.php';

function googleLoginError($message)
{
    $_SESSION['google_error'] = $message;

    header('Location: login.php');
    exit;
}

if (isset($_GET['error'])) {
    googleLoginError('Google sign-in was cancelled or could not be completed.');
}

// Verify OAuth state to prevent forged login requests.
$state = $_GET['state'] ?? '';
$storedState = $_SESSION['google_oauth_state'] ?? '';

unset($_SESSION['google_oauth_state']);

if (
    !is_string($state) ||
    !is_string($storedState) ||
    $state === '' ||
    $storedState === '' ||
    !hash_equals($storedState, $state)
) {
    googleLoginError('Invalid Google sign-in request. Please try again.');
}

// Validate authorization code.
$code = $_GET['code'] ?? '';

if (!is_string($code) || $code === '') {
    googleLoginError('Google did not return an authorization code.');
}

// Exchange authorization code for access token.
$ch = curl_init('https://oauth2.googleapis.com/token');

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20
]);

$tokenResponse = curl_exec($ch);
$tokenStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$tokenError = curl_error($ch);

curl_close($ch);

if ($tokenResponse === false || $tokenStatus !== 200) {
    error_log('Google token error: ' . $tokenError);
    googleLoginError('Could not connect to Google. Please try again.');
}

$tokenData = json_decode($tokenResponse, true);

$accessToken = $tokenData['access_token'] ?? '';

if (!is_string($accessToken) || $accessToken === '') {
    googleLoginError('Google did not provide a valid access token.');
}

// Retrieve Google account information.
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $accessToken
    ],
    CURLOPT_TIMEOUT => 20
]);

$userResponse = curl_exec($ch);
$userStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$userError = curl_error($ch);

curl_close($ch);

if ($userResponse === false || $userStatus !== 200) {
    error_log('Google user info error: ' . $userError);
    googleLoginError('Could not retrieve your Google account information.');
}

$googleUser = json_decode($userResponse, true);

if (!is_array($googleUser)) {
    googleLoginError('Google returned invalid account information.');
}

$googleId = $googleUser['sub'] ?? '';
$email = strtolower(trim($googleUser['email'] ?? ''));
$fullName = trim($googleUser['name'] ?? '');
$emailVerified = $googleUser['email_verified'] ?? false;

if (
    !is_string($googleId) ||
    $googleId === '' ||
    !is_string($email) ||
    $email === '' ||
    !is_string($fullName) ||
    $fullName === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !in_array($emailVerified, [true, 1, 'true', '1'], true)
) {
    googleLoginError('Your Google account information could not be verified.');
}

try {

    $pdo->beginTransaction();

    // First, find an account already linked to this Google ID.
    $stmt = $pdo->prepare(
        "SELECT user_id, full_name, email, role, google_id, account_status
         FROM users
         WHERE google_id = ?
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // If no Google ID match exists, find the account by email.
    if (!$user) {

        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, email, role, google_id, account_status
             FROM users
             WHERE email = ?
             LIMIT 1
             FOR UPDATE"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {

            // Google sign-in is only available to customers.
            if ($user['role'] !== 'customer') {
                $pdo->rollBack();

                googleLoginError(
                    'Please use your administrator email and password to sign in.'
                );
            }

            // Prevent linking an account already linked to another Google ID.
            if (
                !empty($user['google_id']) &&
                $user['google_id'] !== $googleId
            ) {
                $pdo->rollBack();

                googleLoginError(
                    'This email is linked to another Google account.'
                );
            }

            // Link the verified Google account to the existing customer.
            if (empty($user['google_id'])) {

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET google_id = ?
                     WHERE user_id = ?
                       AND (google_id IS NULL OR google_id = '')"
                );

                $stmt->execute([
                    $googleId,
                    $user['user_id']
                ]);

                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();

                    googleLoginError(
                        'Could not link your Google account. Please try again.'
                    );
                }

                $user['google_id'] = $googleId;
            }

        } else {

            // Create a new customer account.
            $randomPassword = bin2hex(random_bytes(32));
            $passwordHash = password_hash(
                $randomPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users
                    (full_name, email, phone, password, role, google_id, account_status)
                 VALUES (?, ?, NULL, ?, 'customer', ?, 'active')"
            );

            $stmt->execute([
                $fullName,
                $email,
                $passwordHash,
                $googleId
            ]);

            $newUserId = $pdo->lastInsertId();

            $user = [
                'user_id' => $newUserId,
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'customer',
                'google_id' => $googleId,
                'account_status' => 'active'
            ];
        }
    }

    // Never allow administrator accounts through Google sign-in.
    if ($user['role'] !== 'customer') {
        $pdo->rollBack();

        googleLoginError(
            'Only customer accounts can use Google sign-in.'
        );
    }

    // Reject inactive customer accounts.
    if ($user['account_status'] !== 'active') {
        $pdo->rollBack();

        googleLoginError(
            'Your account is inactive. Please contact the administrator.'
        );
    }

    $pdo->commit();

    // Start a fresh session after successful authentication.
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['customer_id'],
        $_SESSION['customer_name'],
        $_SESSION['role']
    );

    session_regenerate_id(true);

    $_SESSION['customer_id'] = $user['user_id'];
    $_SESSION['customer_name'] = $user['full_name'];
    $_SESSION['role'] = 'customer';

    header('Location: ../home/home.php');
    exit();

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Google login database error: ' . $e->getMessage());

    googleLoginError(
        'Something went wrong while signing in. Please try again.'
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Google login error: ' . $e->getMessage());

    googleLoginError(
        'Something went wrong while signing in. Please try again.'
    );
}
