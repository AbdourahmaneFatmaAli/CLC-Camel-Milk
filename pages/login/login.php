<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| LOGIN ACTIVITY LOGGER
|--------------------------------------------------------------------------
*/

function recordLoginActivity($pdo, $userId, $email, $ipAddress, $status)
{
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO login_activity
                (user_id, email, ip_address, status, attempted_at)
             VALUES (?, ?, ?, ?, NOW())"
        );

        $stmt->execute([
            $userId,
            $email,
            $ipAddress,
            $status
        ]);

    } catch (PDOException $e) {
        error_log('C.L.C. Login activity error: ' . $e->getMessage());
    }
}

$error = '';

$success = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$googleError = $_SESSION['google_error'] ?? '';
unset($_SESSION['google_error']);

if ($googleError !== '') {
    $error = $googleError;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| LOGIN RATE LIMIT SETTINGS
|--------------------------------------------------------------------------
*/

$maxEmailAttempts = 5;
$maxIpAttempts = 10;
$lockoutMinutes = 15;

$ipAddress = substr($_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 45);

/*
|--------------------------------------------------------------------------
| LOGIN PROCESSING
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($email)) {
        $email = '';
    }

    if (!is_string($password)) {
        $password = '';
    }

    $email = strtolower(trim($email));

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        recordLoginActivity(
            $pdo,
            null,
            $email !== '' ? substr($email, 0, 150) : 'unknown',
            $ipAddress,
            'blocked'
        );

        $error = 'Your session has expired. Please refresh the page and try again.';

    } elseif ($email === '' || $password === '') {

        recordLoginActivity(
            $pdo,
            null,
            $email !== '' ? substr($email, 0, 150) : 'unknown',
            $ipAddress,
            'failed'
        );

        $error = 'Please enter your email and password.';

    } elseif (
        strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        recordLoginActivity(
            $pdo,
            null,
            substr($email, 0, 150),
            $ipAddress,
            'failed'
        );

        $error = 'Invalid email or password.';

    } else {

        try {

            /*
            |--------------------------------------------------------------------------
            | CHECK EMAIL ATTEMPTS
            |--------------------------------------------------------------------------
            */

            $emailAttemptsStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM login_attempts
                 WHERE email = ?
                 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
            );

            $emailAttemptsStmt->execute([$email]);

            $emailAttempts = (int) $emailAttemptsStmt->fetchColumn();

            /*
            |--------------------------------------------------------------------------
            | CHECK IP ADDRESS ATTEMPTS
            |--------------------------------------------------------------------------
            */

            $ipAttemptsStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM login_attempts
                 WHERE ip_address = ?
                 AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
            );

            $ipAttemptsStmt->execute([$ipAddress]);

            $ipAttempts = (int) $ipAttemptsStmt->fetchColumn();

            /*
            |--------------------------------------------------------------------------
            | BLOCK EXCESSIVE LOGIN ATTEMPTS
            |--------------------------------------------------------------------------
            */

            if (
                $emailAttempts >= $maxEmailAttempts ||
                $ipAttempts >= $maxIpAttempts
            ) {

                recordLoginActivity(
                    $pdo,
                    null,
                    $email,
                    $ipAddress,
                    'blocked'
                );

                $error = 'Too many unsuccessful login attempts. Please wait 15 minutes before trying again.';

            } else {

                /*
                |--------------------------------------------------------------------------
                | FIND USER
                |--------------------------------------------------------------------------
                */

                $stmt = $pdo->prepare(
                    "SELECT
                        user_id,
                        full_name,
                        email,
                        password,
                        role,
                        account_status
                     FROM users
                     WHERE email = ?
                     LIMIT 1"
                );

                $stmt->execute([$email]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                /*
                |--------------------------------------------------------------------------
                | CHECK PASSWORD
                |--------------------------------------------------------------------------
                */

                if (
                    !$user ||
                    !password_verify($password, $user['password'])
                ) {

                    $recordAttempt = $pdo->prepare(
                        "INSERT INTO login_attempts
                            (email, ip_address, attempted_at)
                         VALUES (?, ?, NOW())"
                    );

                    $recordAttempt->execute([
                        $email,
                        $ipAddress
                    ]);

                    recordLoginActivity(
                        $pdo,
                        $user ? (int) $user['user_id'] : null,
                        $email,
                        $ipAddress,
                        'failed'
                    );

                    $error = 'Invalid email or password.';

                } elseif (
                    $user['account_status'] !== 'active' ||
                    (
                        $user['role'] !== 'admin' &&
                        $user['role'] !== 'customer'
                    )
                ) {

                    recordLoginActivity(
                        $pdo,
                        (int) $user['user_id'],
                        $email,
                        $ipAddress,
                        'failed'
                    );

                    $error = 'This account cannot be accessed. Please contact C.L.C. support.';

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | CLEAR FAILED ATTEMPTS AFTER SUCCESSFUL LOGIN
                    |--------------------------------------------------------------------------
                    */

                    $clearAttempts = $pdo->prepare(
                        "DELETE FROM login_attempts
                         WHERE email = ? OR ip_address = ?"
                    );

                    $clearAttempts->execute([
                        $email,
                        $ipAddress
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | CLEAR PREVIOUS LOGIN DATA
                    |--------------------------------------------------------------------------
                    */

                    unset(
                        $_SESSION['admin_id'],
                        $_SESSION['admin_name'],
                        $_SESSION['customer_id'],
                        $_SESSION['customer_name'],
                        $_SESSION['role']
                    );

                    session_regenerate_id(true);

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    /*
                    |--------------------------------------------------------------------------
                    | ADMIN LOGIN
                    |--------------------------------------------------------------------------
                    */

                    if ($user['role'] === 'admin') {

                        clcClearRememberToken($pdo);

                        $_SESSION['admin_id'] = (int) $user['user_id'];
                        $_SESSION['admin_name'] = $user['full_name'];
                        $_SESSION['role'] = 'admin';

                        recordLoginActivity(
                            $pdo,
                            (int) $user['user_id'],
                            $email,
                            $ipAddress,
                            'success'
                        );

                        header('Location: ../dashboard/dashboard.php');
                        exit();
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | CUSTOMER LOGIN
                    |--------------------------------------------------------------------------
                    */

                    if ($user['role'] === 'customer') {

                        $_SESSION['customer_id'] = (int) $user['user_id'];
                        $_SESSION['customer_name'] = $user['full_name'];
                        $_SESSION['role'] = 'customer';

                        /*
                        |--------------------------------------------------------------------------
                        | REMEMBER ME
                        |--------------------------------------------------------------------------
                        */

                        if (
                            isset($_POST['remember']) &&
                            $_POST['remember'] === 'on'
                        ) {

                            clcClearRememberToken($pdo);

                            clcCreateRememberToken(
                                $pdo,
                                (int) $user['user_id']
                            );

                        } else {

                            clcClearRememberToken($pdo);
                        }

                        recordLoginActivity(
                            $pdo,
                            (int) $user['user_id'],
                            $email,
                            $ipAddress,
                            'success'
                        );

                        header('Location: ../home/home.php');
                        exit();
                    }
                }
            }

        } catch (PDOException $e) {

            error_log('C.L.C. Login error: ' . $e->getMessage());

            $error = 'Something went wrong. Please try again.';
        }
    }
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign In | C.L.C. Coopérative Lait de Chamelle</title>

    <link rel="stylesheet" href="../../assets/css/style.css?v=10">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 100%;
            min-height: 100%;
        }

        body {
            overflow-x: hidden;
            font-family: "Times New Roman", Times, serif;
        }

        .login-page {
            display: flex;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            overflow: hidden;
        }

        .brand-panel {
            position: relative;
            flex: 0 0 50%;
            width: 50%;
            min-height: 100vh;
            padding: 45px;
            overflow: hidden;
            background:
                linear-gradient(rgba(35, 24, 15, .42), rgba(35, 24, 15, .62)),
                url('../../assets/Arabian-Camel-sand-dunes-Sahara-Desert.webp');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: stretch;
        }

        /* BRAND AND LOGO */

        .brand-name {
            position: absolute;
            top: 38px;
            left: 45px;
            display: flex;
            align-items: center;
            gap: 17px;
            color: white;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: 1px;
            z-index: 3;
        }

        .brand-logo-frame {
            width: 88px;
            height: 88px;
            flex: 0 0 88px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 11px;
            background: rgba(54, 35, 23, .94);
            border: 1px solid rgba(218, 183, 132, .9);
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .28);
        }

        .brand-logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-name span {
            display: block;
            font-family: Arial, sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            margin-top: 7px;
            font-weight: 500;
        }

        .brand-name small {
            display: block;
            font-family: 'Dancing Script', cursive;
            font-size: 20px;
            font-weight: 600;
            letter-spacing: 0;
            margin-top: 5px;
            color: #f0d7ad;
        }

        .brand-content {
            position: absolute;
            z-index: 2;
            left: 45px;
            right: 45px;
            bottom: 105px;
            width: auto;
            color: white;
        }

        .brand-message {
            width: 100%;
            max-width: 480px;
            margin: 0;
        }

        .small-heading {
            display: block;
            color: #f0d7ad;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 4px;
            margin-bottom: 18px;
        }

        .brand-message h1 {
            color: #fff;
            font-size: clamp(38px, 4vw, 56px);
            font-weight: 700;
            line-height: 1.15;
            margin: 0 0 20px;
        }

        .brand-message p {
            max-width: 400px;
            color: #f4eadb;
            font-size: 15px;
            line-height: 1.9;
            margin: 0;
        }

        .brand-bottom {
            position: absolute;
            bottom: 45px;
            left: 45px;
            color: #f0d7ad;
            font-size: 12px;
            letter-spacing: 1px;
        }

        .form-panel {
            position: relative;
            flex: 0 0 50%;
            width: 50%;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px clamp(30px, 5vw, 75px);
            background: #fffdf8;
            overflow-y: auto;
        }

        .login-content {
            width: 100%;
            max-width: 450px;
            margin: auto;
        }

        .top-label {
            color: #a36c35;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 3px;
            margin-bottom: 13px;
        }

        .form-panel h2 {
            color: #49301d;
            font-family: "Times New Roman", Times, serif;
            font-size: 34px;
            font-weight: 600;
            margin: 0 0 12px;
        }

        .description {
            color: #8b7b6b;
            font-size: 14px;
            margin: 0 0 30px;
        }

        .form-panel form {
            width: 100%;
            max-width: 100%;
            margin: 0;
        }

        .form-group {
            width: 100%;
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            color: #59432f;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .form-panel input:not([type="checkbox"]) {
            display: block;
            width: 100%;
            height: 49px;
            border: 1px solid #e5d9c8;
            border-radius: 7px;
            padding: 0 14px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            background: #fff;
        }

        .form-panel input:not([type="checkbox"]):focus {
            border-color: #a36c35;
            box-shadow: 0 0 0 3px rgba(163, 108, 53, .10);
        }

        .password-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            width: 100%;
        }

        .password-heading a {
            color: #a36c35;
            font-size: 12px;
            text-decoration: none;
            white-space: nowrap;
        }

        .password-heading a:hover {
            text-decoration: underline;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #756452;
            font-size: 13px;
            margin: 4px 0 23px;
            cursor: pointer;
        }

        .remember input {
            width: 15px;
            height: 15px;
            accent-color: #8b5b2d;
        }

        .login-button {
            display: block;
            width: 100%;
            height: 49px;
            border: none;
            border-radius: 7px;
            background: #81532d;
            color: #fff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s ease;
        }

        .login-button:hover {
            background: #5e3b20;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 23px 0;
            color: #a18e7a;
            font-size: 12px;
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e8dfd2;
        }

        .google-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            height: 49px;
            border: 1px solid #ded4c5;
            border-radius: 7px;
            background: #fff;
            color: #493d31;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s ease, border-color .2s ease;
        }

        .google-button:hover {
            background: #f8f4ed;
            border-color: #b9a58d;
        }

        .google-button img {
            width: 19px;
            height: 19px;
        }

        .register-text {
            text-align: center;
            margin-top: 25px;
            color: #8b7b6b;
            font-size: 13px;
        }

        .register-text a {
            color: #a36c35;
            font-weight: 600;
            text-decoration: none;
        }

        .register-text a:hover {
            text-decoration: underline;
        }

        .login-error,
        .login-success {
            border-radius: 6px;
            padding: 11px 13px;
            margin: 0 0 18px;
            font-size: 13px;
        }

        .login-error {
            color: #b00020;
            background: #fff0f2;
            border: 1px solid #f1c4cc;
        }

        .login-success {
            color: #236b42;
            background: #effaf2;
            border: 1px solid #c7e8d0;
        }

        .form-footer {
            width: 100%;
            text-align: center;
            margin-top: 25px;
            color: #a18e7a;
            font-size: 11px;
        }

        /* RESPONSIVE */

        @media(max-width:850px) {
            .login-page {
                flex-direction: column;
                min-height: 100vh;
                overflow: visible;
            }

            .brand-panel {
                flex: none;
                width: 100%;
                min-height: 380px;
                height: 380px;
                padding: 30px;
                background-position: center 55%;
            }

            .brand-name {
                top: 25px;
                left: 30px;
                font-size: 29px;
            }

            .brand-logo-frame {
                width: 76px;
                height: 76px;
                flex-basis: 76px;
                border-radius: 17px;
                padding: 9px;
            }

            .brand-content {
                left: 30px;
                right: 30px;
                bottom: 75px;
            }

            .brand-message h1 {
                font-size: 38px;
            }

            .brand-bottom {
                bottom: 22px;
                left: 30px;
            }

            .form-panel {
                flex: none;
                width: 100%;
                min-height: 550px;
                padding: 45px 25px;
                overflow: visible;
            }

            .login-content {
                max-width: 450px;
            }
        }

        @media(max-width:450px) {
            .brand-panel {
                min-height: 340px;
                height: 340px;
                padding: 25px 22px;
            }

            .brand-name {
                top: 23px;
                left: 22px;
                font-size: 25px;
                gap: 12px;
            }

            .brand-logo-frame {
                width: 65px;
                height: 65px;
                flex-basis: 65px;
                padding: 8px;
                border-radius: 15px;
            }

            .brand-name span {
                font-size: 8px;
                letter-spacing: 1.3px;
            }

            .brand-name small {
                font-size: 17px;
            }

            .brand-content {
                left: 22px;
                right: 22px;
                bottom: 65px;
            }

            .brand-message h1 {
                font-size: 32px;
            }

            .brand-message p {
                font-size: 13px;
                max-width: 310px;
            }

            .brand-bottom {
                left: 22px;
                bottom: 18px;
            }

            .form-panel {
                padding: 40px 22px;
            }

            .form-panel h2 {
                font-size: 30px;
            }
        }
    </style>
</head>

<body>

    <div class="login-page">

        <section class="brand-panel">

            <div class="brand-name">

                <div class="brand-logo-frame">
                    <img src="../../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png"
                        alt="C.L.C. Cooperative Logo" class="brand-logo">
                </div>

                <div class="brand-text">
                    C.L.C.
                    <span>COOPÉRATIVE LAIT DE CHAMELLE</span>
                    <small>Le Goût de l'Air</small>
                </div>

            </div>

            <div class="brand-content">
                <div class="brand-message">

                    <span class="small-heading">
                        FROM THE HEART OF THE SAHARA
                    </span>

                    <h1>
                        The Taste<br>
                        of the Desert.
                    </h1>

                    <p>
                        Discover the natural goodness of camel milk,
                        inspired by the beauty and traditions of the desert.
                    </p>

                </div>
            </div>

            <div class="brand-bottom">
                A TASTE OF THE SAHARA
            </div>

        </section>

        <main class="form-panel">

            <div class="login-content">

                <div class="top-label">WELCOME BACK</div>

                <h2>Sign in</h2>

                <p class="description">
                    Welcome back! Please enter your details.
                </p>

                <?php if ($success !== ''): ?>
                    <p class="login-success">
                        <?= h($success) ?>
                    </p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="login-error">
                        <?= h($error) ?>
                    </p>
                <?php endif; ?>

                <form action="" method="POST">

                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email" maxlength="150"
                            autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">

                        <div class="password-heading">
                            <label for="password">Password</label>
                            <a href="forgot_password.php">Forgot password?</a>
                        </div>

                        <input type="password" id="password" name="password" placeholder="Enter your password"
                            autocomplete="current-password" required>

                    </div>

                    <label class="remember">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>

                    <button type="submit" class="login-button">
                        Sign in
                    </button>

                </form>

                <div class="divider">OR</div>

                <a href="google_start.php" class="google-button">
                    <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google">
                    <span>Continue with Google</span>
                </a>

                <div class="register-text">
                    Don't have an account?
                    <a href="../register/register.php">Create an account</a>
                </div>

            </div>

            <footer class="form-footer">
                © <?= date('Y') ?> C.L.C. Coopérative Lait de Chamelle. All rights reserved.
            </footer>

        </main>

    </div>

</body>

</html>