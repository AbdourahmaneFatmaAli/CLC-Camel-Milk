<?php

/**
 * Remember Me settings for C.L.C.
 */

const CLC_REMEMBER_COOKIE = 'clc_remember';
const CLC_REMEMBER_DAYS = 30;

/**
 * Cookie settings.
 */
function clcRememberCookieOptions($expires)
{
    return [
        'expires' => $expires,
        'path' => '/~fatma.abdourahmane/clc/',
        'secure' => (
            !empty($_SERVER['HTTPS']) &&
            $_SERVER['HTTPS'] !== 'off'
        ),
        'httponly' => true,
        'samesite' => 'Lax'
    ];
}

/**
 * Create a new persistent login token for a customer.
 */
function clcCreateRememberToken(PDO $pdo, int $userId)
{
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $expires = time() + (CLC_REMEMBER_DAYS * 24 * 60 * 60);
    $expiresAt = date('Y-m-d H:i:s', $expires);

    $validatorHash = hash('sha256', $validator);

    $stmt = $pdo->prepare(
        "INSERT INTO remember_tokens
        (user_id, selector, validator_hash, expires_at)
        VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $userId,
        $selector,
        $validatorHash,
        $expiresAt
    ]);

    $cookieValue = $selector . ':' . $validator;

    setcookie(
        CLC_REMEMBER_COOKIE,
        $cookieValue,
        clcRememberCookieOptions($expires)
    );

    // Keep the current request's cookie value synchronized.
    $_COOKIE[CLC_REMEMBER_COOKIE] = $cookieValue;
}

/**
 * Remove the current browser's persistent login token.
 */
function clcClearRememberToken(PDO $pdo)
{
    $cookieValue = $_COOKIE[CLC_REMEMBER_COOKIE] ?? '';

    if (is_string($cookieValue) && strpos($cookieValue, ':') !== false) {

        [$selector] = explode(':', $cookieValue, 2);

        if (preg_match('/^[a-f0-9]{24}$/', $selector)) {

            $stmt = $pdo->prepare(
                "DELETE FROM remember_tokens WHERE selector = ?"
            );

            $stmt->execute([$selector]);
        }
    }

    setcookie(
        CLC_REMEMBER_COOKIE,
        '',
        clcRememberCookieOptions(time() - 3600)
    );

    unset($_COOKIE[CLC_REMEMBER_COOKIE]);
}

/**
 * Restore a customer's login using a valid Remember Me cookie.
 */
function clcRestoreRememberedCustomer(PDO $pdo)
{
    if (
        isset($_SESSION['customer_id']) ||
        isset($_SESSION['admin_id'])
    ) {
        return;
    }

    $cookieValue = $_COOKIE[CLC_REMEMBER_COOKIE] ?? '';

    if (
        !is_string($cookieValue) ||
        strpos($cookieValue, ':') === false
    ) {
        return;
    }

    [$selector, $validator] = explode(':', $cookieValue, 2);

    if (
        !preg_match('/^[a-f0-9]{24}$/', $selector) ||
        !preg_match('/^[a-f0-9]{64}$/', $validator)
    ) {
        clcClearRememberToken($pdo);
        return;
    }

    $stmt = $pdo->prepare(
        "SELECT
            rt.user_id,
            rt.validator_hash,
            rt.expires_at,
            u.full_name,
            u.role,
            u.account_status
        FROM remember_tokens rt
        INNER JOIN users u ON u.user_id = rt.user_id
        WHERE rt.selector = ?
        LIMIT 1"
    );

    $stmt->execute([$selector]);

    $token = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$token) {
        clcClearRememberToken($pdo);
        return;
    }

    $submittedHash = hash('sha256', $validator);

    $isValid = hash_equals(
        $token['validator_hash'],
        $submittedHash
    );

    $isExpired = strtotime($token['expires_at']) <= time();

    $isActiveCustomer =
        $token['role'] === 'customer' &&
        $token['account_status'] === 'active';

    if (!$isValid || $isExpired || !$isActiveCustomer) {
        clcClearRememberToken($pdo);
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | ROTATE TOKEN
    |--------------------------------------------------------------------------
    */

    $delete = $pdo->prepare(
        "DELETE FROM remember_tokens WHERE selector = ?"
    );

    $delete->execute([$selector]);

    /*
    |--------------------------------------------------------------------------
    | RESTORE CUSTOMER SESSION
    |--------------------------------------------------------------------------
    */

    session_regenerate_id(true);

    $_SESSION['customer_id'] = (int) $token['user_id'];
    $_SESSION['customer_name'] = $token['full_name'];
    $_SESSION['role'] = 'customer';

    // Ensure the session has a CSRF token.
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE A NEW REMEMBER TOKEN
    |--------------------------------------------------------------------------
    */

    clcCreateRememberToken(
        $pdo,
        (int) $token['user_id']
    );
}