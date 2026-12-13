/*
 * Contribution:
 * individual: 50%
 * AI Assistance: 50%
 *
 * Implemented the HTML structure, password reset functionality, including CSRF
 * protection, email validation, and password reset
 * email delivery.
 *
 * AI assistance was used for the HTML structure, CSS styling,
 * and request rate limiting, secure
 * token generation, database operations,.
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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';
    $submittedEmail = $_POST['email'] ?? '';

    $email = is_string($submittedEmail)
        ? strtolower(trim($submittedEmail))
        : '';

    if (
        !is_string($submittedToken) ||
        !is_string($_SESSION['csrf_token'] ?? null) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        $error = 'Your session expired. Please refresh the page and try again.';

    } elseif (
        $email === '' ||
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = 'Please enter a valid email address.';

    } else {

        try {

            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

            // Maximum requests allowed within one hour.
            $maxEmailRequests = 3;
            $maxIpRequests = 5;

            // Count requests for this email address.
            $emailCount = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM password_reset_attempts
                 WHERE email = ?
                   AND attempted_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
            );

            $emailCount->execute([$email]);
            $emailAttempts = (int) $emailCount->fetchColumn();

            // Count requests from this IP address.
            $ipCount = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM password_reset_attempts
                 WHERE ip_address = ?
                   AND attempted_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
            );

            $ipCount->execute([$ipAddress]);
            $ipAttempts = (int) $ipCount->fetchColumn();

            if (
                $emailAttempts >= $maxEmailRequests ||
                $ipAttempts >= $maxIpRequests
            ) {

                // Keep the response generic to prevent account discovery.
                $success = 'If an active account exists with that email address, a password reset link will be sent. Please check your inbox.';

            } else {

                // Record this request before looking up the account.
                $recordAttempt = $pdo->prepare(
                    "INSERT INTO password_reset_attempts
                        (email, ip_address, attempted_at)
                     VALUES (?, ?, NOW())"
                );

                $recordAttempt->execute([
                    $email,
                    $ipAddress
                ]);

                // Find an active account.
                $stmt = $pdo->prepare(
                    "SELECT user_id, full_name, email
                     FROM users
                     WHERE email = ?
                       AND account_status = 'active'
                     LIMIT 1"
                );

                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {

                    // Invalidate previous reset links.
                    $delete = $pdo->prepare(
                        "DELETE FROM password_resets
                         WHERE user_id = ?"
                    );

                    $delete->execute([(int) $user['user_id']]);

                    // Generate a secure one-time token.
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);

                    $expiresAt = date(
                        'Y-m-d H:i:s',
                        time() + 3600
                    );

                    $insert = $pdo->prepare(
                        "INSERT INTO password_resets
                            (user_id, token_hash, expires_at)
                         VALUES (?, ?, ?)"
                    );

                    $insert->execute([
                        (int) $user['user_id'],
                        $tokenHash,
                        $expiresAt
                    ]);

                    // Local development reset link.
                    // Hosted website reset link.
                    $resetLink =
                        'http://169.239.251.102:442/~fatma.abdourahmane/clc/pages/login/reset_password.php?token=' .
                        urlencode($token);

                    // Load existing C.L.C. email configuration.
                    require_once __DIR__ . '/../../config/event_mail.php';
                    require_once __DIR__ . '/../../vendor/autoload.php';

                    if (
                        !defined('CLC_EVENT_MAIL_ENABLED') ||
                        CLC_EVENT_MAIL_ENABLED !== true ||
                        !class_exists(\PHPMailer\PHPMailer\PHPMailer::class)
                    ) {
                        throw new RuntimeException('Email service is not configured.');
                    }

                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

                    $mail->isSMTP();
                    $mail->Host = CLC_EVENT_SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = CLC_EVENT_SMTP_USERNAME;
                    $mail->Password = CLC_EVENT_SMTP_PASSWORD;
                    $mail->Port = (int) CLC_EVENT_SMTP_PORT;
                    $mail->SMTPSecure = CLC_EVENT_SMTP_ENCRYPTION;

                    // Prevent indefinite SMTP waiting.
                    $mail->Timeout = 10;
                    $mail->Timelimit = 15;
                    $mail->SMTPKeepAlive = false;

                    $mail->CharSet = 'UTF-8';
                    $mail->SMTPDebug = 0;

                    $mail->setFrom(
                        CLC_EVENT_FROM_EMAIL,
                        CLC_EVENT_FROM_NAME
                    );

                    $mail->addAddress(
                        $user['email'],
                        $user['full_name']
                    );

                    $mail->isHTML(true);
                    $mail->Subject = 'Reset your C.L.C. account password';

                    $safeName = h($user['full_name']);
                    $safeLink = h($resetLink);

                    $mail->Body = "
                        <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#333;'>
                            <h2 style='color:#81532d;'>C.L.C. Coopérative Lait de Chamelle</h2>

                            <p>Hello {$safeName},</p>

                            <p>We received a request to reset your C.L.C. account password.</p>

                            <p>
                                <a href='{$safeLink}'
                                   style='display:inline-block;background:#81532d;color:#fff;padding:13px 22px;text-decoration:none;border-radius:6px;'>
                                    Reset My Password
                                </a>
                            </p>

                            <p>This link expires in one hour and can only be used once.</p>

                            <p>If you did not request this reset, you can ignore this email.</p>

                            <p>C.L.C. Coopérative Lait de Chamelle<br>Agadez, Niger</p>
                        </div>
                    ";

                    $mail->AltBody =
                        "Hello {$user['full_name']},\n\n" .
                        "Reset your C.L.C. password using this link:\n" .
                        $resetLink . "\n\n" .
                        "This link expires in one hour and can only be used once.\n\n" .
                        "If you did not request this reset, ignore this email.";

                    $mail->send();
                }

                $success = 'If an active account exists with that email address, a password reset link will be sent. Please check your inbox.';
            }

        } catch (Throwable $e) {

            error_log(
                'C.L.C. Password reset request error: ' . $e->getMessage()
            );

            $error = 'We could not send your reset email. Please try again later.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | C.L.C. Coopérative Lait de Chamelle</title>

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

        label {
            display: block;
            margin-bottom: 9px;
            color: #59432f;
            font-size: 14px;
            font-weight: bold;
        }

        input[type="email"] {
            width: 100%;
            height: 49px;
            padding: 0 14px;
            border: 1px solid #e5d9c8;
            border-radius: 7px;
            font-family: inherit;
            font-size: 14px;
            margin-bottom: 20px;
        }

        input[type="email"]:focus {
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
            transition: background .2s ease;
        }

        button:hover:not(:disabled) {
            background: #5e3b20;
        }

        button:disabled {
            opacity: .7;
            cursor: not-allowed;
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

        .loading-message {
            display: none;
            margin-top: 14px;
            color: #81532d;
            font-size: 13px;
            text-align: center;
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

        <h1>Forgot password?</h1>

        <p class="description">
            Enter the email address associated with your account.
            We will send you a link to reset your password.
        </p>

        <?php if ($error !== ''): ?>
            <div class="message error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="message success">
                <?= h($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="forgotPasswordForm">

            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

            <label for="email">Email address</label>

            <input type="email" id="email" name="email" placeholder="Enter your email" maxlength="150"
                autocomplete="email" required>

            <button type="submit" id="submitButton">
                Send Reset Link
            </button>

            <div class="loading-message" id="loadingMessage">
                Sending your request. Please wait...
            </div>

        </form>

        <a class="back-link" href="login.php">
            Back to Sign In
        </a>

    </main>

    <script>
        const resetForm = document.getElementById('forgotPasswordForm');
        const submitButton = document.getElementById('submitButton');
        const loadingMessage = document.getElementById('loadingMessage');

        resetForm.addEventListener('submit', function () {

            if (!resetForm.checkValidity()) {
                return;
            }

            submitButton.disabled = true;
            submitButton.textContent = 'Sending...';

            loadingMessage.style.display = 'block';
        });
    </script>

</body>

</html>
