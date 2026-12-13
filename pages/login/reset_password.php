
 * individual: 65%
 * AI Assistance: 25%
 *
 * Implemented the password reset functionality, including token
 * validation, CSRF protection, password validation, secure password
 * hashing, database updates, and invalidation of used reset links
 * and Remember Me tokens.
 *
 * AI assistance was used for the HTML presentation and
 * CSS styling of the password reset page.
 */

<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$submittedToken = $_GET['token'] ?? $_POST['token'] ?? '';
$token = is_string($submittedToken) ? trim($submittedToken) : '';

$error = '';
$success = '';
$validReset = false;
$resetUserId = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $tokenHash = hash('sha256', $token);

    $stmt = $pdo->prepare(
        "SELECT pr.id, pr.user_id
         FROM password_resets pr
         INNER JOIN users u ON u.user_id = pr.user_id
         WHERE pr.token_hash = ?
           AND pr.used_at IS NULL
           AND pr.expires_at > NOW()
           AND u.account_status = 'active'
         LIMIT 1"
    );

    $stmt->execute([$tokenHash]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($reset) {
        $validReset = true;
        $resetUserId = (int) $reset['user_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedCsrf = $_POST['csrf_token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (
        !is_string($submittedCsrf) ||
        !is_string($_SESSION['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $submittedCsrf)
    ) {

        $error = 'Your session expired. Please refresh the page and try again.';

    } elseif (!$validReset) {

        $error = 'This password reset link is invalid, expired, or has already been used.';

    } elseif (!is_string($password) || !is_string($confirmPassword)) {

        $error = 'Please enter a valid password.';

    } elseif (strlen($password) < 8) {

        $error = 'Your password must contain at least 8 characters.';

    } elseif (strlen($password) > 72) {

        $error = 'Your password is too long. Maximum 72 bytes allowed.';

    } elseif (!preg_match('/[A-Z]/', $password)) {

        $error = 'Your password must contain at least one uppercase letter (A-Z).';

    } elseif (!preg_match('/[a-z]/', $password)) {

        $error = 'Your password must contain at least one lowercase letter (a-z).';

    } elseif (!preg_match('/[0-9]/', $password)) {

        $error = 'Your password must contain at least one number (0-9).';

    } elseif (!preg_match('/[^a-zA-Z0-9\s]/', $password)) {

        $error = 'Your password must contain at least one special character (such as @, #, $, or !).';

    } elseif ($password !== $confirmPassword) {

        $error = 'The passwords do not match.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the reset token and retrieve the current password hash.
            $lock = $pdo->prepare(
                "SELECT
                    pr.id,
                    pr.user_id,
                    u.password AS current_password
                 FROM password_resets pr
                 INNER JOIN users u ON u.user_id = pr.user_id
                 WHERE pr.token_hash = ?
                   AND pr.used_at IS NULL
                   AND pr.expires_at > NOW()
                   AND u.account_status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );

            $lock->execute([hash('sha256', $token)]);
            $lockedReset = $lock->fetch(PDO::FETCH_ASSOC);

            if (
                !$lockedReset ||
                (int) $lockedReset['user_id'] !== $resetUserId
            ) {

                $pdo->rollBack();

                $validReset = false;

                $error = 'This password reset link is invalid, expired, or has already been used.';

            } elseif (password_verify($password, $lockedReset['current_password'])) {

                // Reject the customer's current password.
                $pdo->rollBack();

                $error = 'You cannot reuse your current password. Please choose a different password.';

            } else {

                // Hash the new password.
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                if ($passwordHash === false) {
                    throw new RuntimeException('Password hashing failed.');
                }

                // Update the customer's password.
                $update = $pdo->prepare(
                    "UPDATE users
                     SET password = ?
                     WHERE user_id = ?
                       AND account_status = 'active'"
                );

                $update->execute([
                    $passwordHash,
                    $resetUserId
                ]);

                if ($update->rowCount() !== 1) {
                    throw new RuntimeException('Account password could not be updated.');
                }

                // Mark this reset token as used.
                $used = $pdo->prepare(
                    "UPDATE password_resets
                     SET used_at = NOW()
                     WHERE id = ?"
                );

                $used->execute([(int) $lockedReset['id']]);

                // Invalidate all other reset links for this account.
                $deleteResets = $pdo->prepare(
                    "DELETE FROM password_resets
                     WHERE user_id = ? AND id != ?"
                );

                $deleteResets->execute([
                    $resetUserId,
                    (int) $lockedReset['id']
                ]);

                // Revoke all Remember Me tokens for this account.
                $deleteRemember = $pdo->prepare(
                    "DELETE FROM remember_tokens
                     WHERE user_id = ?"
                );

                $deleteRemember->execute([$resetUserId]);

                $pdo->commit();

                // Rotate the CSRF token after successful password reset.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $success = 'Your password has been changed successfully. You can now sign in with your new password.';

                $validReset = false;
            }

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('C.L.C. Password reset error: ' . $e->getMessage());

            $error = 'We could not change your password. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password | C.L.C. Coopérative Lait de Chamelle</title>

    <link rel="stylesheet" href="../../assets/css/style.css?v=10">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background: #fffdf8;
            font-family: "Times New Roman", Times, serif;
        }

        .reset-container {
            width: 100%;
            max-width: 440px;
            padding: 42px;
            background: #fff;
            border: 1px solid #eee4d8;
            border-radius: 12px;
            box-shadow: 0 12px 40px rgba(65, 43, 24, .08);
        }

        .brand {
            color: #81532d;
            font-family: Georgia, serif;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 30px;
        }

        .brand small {
            display: block;
            margin-top: 7px;
            color: #a36c35;
            font-family: Arial, sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
        }

        h1 {
            color: #49301d;
            font-size: 32px;
            margin: 0 0 12px;
        }

        .description {
            color: #8b7b6b;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .password-requirements {
            color: #8b7b6b;
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.7;
            margin: -8px 0 20px;
        }

        label {
            display: block;
            margin-bottom: 9px;
            color: #59432f;
            font-size: 14px;
            font-weight: bold;
        }

        input[type="password"] {
            width: 100%;
            height: 49px;
            padding: 0 14px;
            border: 1px solid #e5d9c8;
            border-radius: 7px;
            font-family: inherit;
            font-size: 14px;
            margin-bottom: 20px;
        }

        input[type="password"]:focus {
            outline: none;
            border-color: #a36c35;
            box-shadow: 0 0 0 3px rgba(163, 108, 53, .10);
        }

        button {
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 7px;
            background: #81532d;
            color: #fff;
            font-family: inherit;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #5e3b20;
        }

        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
            font-size: 13px;
            line-height: 1.6;
        }

        .error {
            color: #b00020;
            background: #fff0f2;
            border: 1px solid #f1c4cc;
        }

        .success {
            color: #236b42;
            background: #effaf2;
            border: 1px solid #c7e8d0;
        }

        .back-link {
            display: block;
            margin-top: 25px;
            text-align: center;
            color: #a36c35;
            font-size: 14px;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <main class="reset-container">

        <div class="brand">
            C.L.C.
            <small>COOPÉRATIVE LAIT DE CHAMELLE</small>
        </div>

        <?php if ($success !== ''): ?>

            <h1>Password changed</h1>

            <div class="message success">
                <?= h($success) ?>
            </div>

            <a class="back-link" href="login.php">
                Go to Sign In
            </a>

        <?php elseif (!$validReset && $error === ''): ?>

            <h1>Invalid reset link</h1>

            <div class="message error">
                This password reset link is invalid, expired, or has already been used.
            </div>

            <a class="back-link" href="forgot_password.php">
                Request a new reset link
            </a>

        <?php else: ?>

            <h1>Reset password</h1>

            <p class="description">
                Choose a new password for your C.L.C. account.
            </p>

            <?php if ($error !== ''): ?>
                <div class="message error">
                    <?= h($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="token" value="<?= h($token) ?>">

                <label for="password">New password</label>

                <input type="password" id="password" name="password" minlength="8" maxlength="72"
                    autocomplete="new-password" placeholder="At least 8 characters" required>

                <p class="password-requirements">
                    Your password must contain:
                    <br>• At least 8 characters
                    <br>• One uppercase letter (A-Z)
                    <br>• One lowercase letter (a-z)
                    <br>• One number (0-9)
                    <br>• One special character (such as @, #, $, !)
                </p>

                <label for="confirm_password">Confirm new password</label>

                <input type="password" id="confirm_password" name="confirm_password" minlength="8" maxlength="72"
                    autocomplete="new-password" placeholder="Enter your password again" required>

                <button type="submit">
                    Update Password
                </button>

            </form>

        <?php endif; ?>

    </main>

</body>

</html>
